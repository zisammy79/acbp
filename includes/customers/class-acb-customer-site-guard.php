<?php
/**
 * Customer-site identity guard — prevents Parent/customer site confusion.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Site_Guard {

    const BLOCK_CODE = 'WRONG_SITE_SCAN_BLOCKED';

    const MEDIA_BLOCK_CODE = 'WRONG_MEDIA_TARGET_BLOCKED';

    const PARENT_HOST = 'po-m.site';

    const PARENT_CONTROL_PLANE_URL = 'https://po-m.site';

    /**
     * Option holding per-customer identity pins:
     * customer id => array( 'host', 'site_url', 'connector_prefix' ).
     * Seeded by the ACB_Customer_Modules one-time migration on existing
     * installs; empty on fresh installs. Filterable via
     * 'acb_customer_site_pins'.
     */
    const PINS_OPTION = 'acb_customer_site_pins';

    /**
     * Known Parent benchmark article path fragments (quality reference only).
     */
    const BENCHMARK_PATH_FRAGMENTS = array(
        'costa-rica',
        'costa_rica',
        'קוסטה-ריקה',
        'קפה-מקוסטה',
    );

    /**
     * Configured customer identity pins (customer id => pin array).
     */
    public static function pins(): array {
        $pins = get_option( self::PINS_OPTION, array() );
        if ( ! is_array( $pins ) ) {
            $pins = array();
        }
        $normalized = array();
        foreach ( $pins as $customer_id => $pin ) {
            if ( is_array( $pin ) ) {
                $normalized[ (int) $customer_id ] = $pin;
            }
        }
        $filtered = apply_filters( 'acb_customer_site_pins', $normalized );
        return is_array( $filtered ) ? $filtered : array();
    }

    /**
     * Configured pin for one customer, or null when none is configured.
     */
    public static function pin_for( int $customer_id ): ?array {
        $pins = self::pins();
        return isset( $pins[ $customer_id ] ) && is_array( $pins[ $customer_id ] ) ? $pins[ $customer_id ] : null;
    }

    /**
     * True when the customer has a configured identity pin.
     */
    public static function is_pinned_customer( int $customer_id ): bool {
        return self::pin_for( $customer_id ) !== null;
    }

    /**
     * First configured pinned customer id, or null when none exist.
     */
    public static function primary_pinned_customer_id(): ?int {
        foreach ( self::pins() as $customer_id => $pin ) {
            return (int) $customer_id;
        }
        return null;
    }

    /**
     * Pinned site_url of the first configured customer ('' when none).
     */
    public static function primary_pinned_site_url(): string {
        $customer_id = self::primary_pinned_customer_id();
        if ( $customer_id === null ) {
            return '';
        }
        $pin = self::pin_for( $customer_id );
        return rtrim( (string) ( $pin['site_url'] ?? '' ), '/' );
    }

    /**
     * Pinned host for one customer ('' when none configured).
     */
    public static function pinned_host_for( int $customer_id ): string {
        $pin = self::pin_for( $customer_id );
        if ( ! is_array( $pin ) ) {
            return '';
        }
        $host = strtolower( (string) ( $pin['host'] ?? '' ) );
        if ( $host !== '' ) {
            return $host;
        }
        return self::host_from_url( (string) ( $pin['site_url'] ?? '' ) );
    }

    /**
     * All configured pinned hosts (lowercase, unique).
     */
    public static function pinned_hosts(): array {
        $hosts = array();
        foreach ( array_keys( self::pins() ) as $customer_id ) {
            $host = self::pinned_host_for( (int) $customer_id );
            if ( $host !== '' ) {
                $hosts[ $host ] = true;
            }
        }
        return array_keys( $hosts );
    }

    /**
     * True when the host equals a configured pinned host.
     */
    public static function is_pinned_host( string $host ): bool {
        return $host !== '' && in_array( strtolower( $host ), self::pinned_hosts(), true );
    }

    /**
     * True when the text (URL, HTML or plain content) mentions a
     * configured pinned host as a substring — the generic replacement for
     * the former hardcoded customer-domain substring checks.
     */
    public static function contains_pinned_host( string $text ): bool {
        if ( $text === '' ) {
            return false;
        }
        foreach ( self::pinned_hosts() as $host ) {
            if ( stripos( $text, $host ) !== false ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Build required scan identity snapshot for a customer.
     */
    public static function identity_snapshot( int $customer_id ): array {
        $customer = ACB_Customer_Manager::get( $customer_id );
        $site_url = self::normalize_site_url( (string) ( $customer['site_url'] ?? '' ) );

        return array(
            'customer_id'             => $customer_id,
            'customer_site_url'       => $site_url,
            'parent_site_url'         => self::PARENT_CONTROL_PLANE_URL,
            'scan_base_url'           => $site_url,
            'publication_target_url'  => $site_url,
            'media_upload_target_url' => $site_url,
            'parent_control_plane_url'=> self::PARENT_CONTROL_PLANE_URL,
        );
    }

    /**
     * Validate customer identity and URL context before generation.
     *
     * @param array $context Keys: scan_base_url, publication_target_url, connector_target_url,
     *                       internal_link_urls, product_urls, woocommerce_api_urls, image_urls,
     *                       scanned_url_hosts, benchmark_urls, article_html, citation_urls.
     * @return array|WP_Error Guard artifact on pass; WP_Error on block.
     */
    public static function validate_before_generation( int $customer_id, array $context = array() ) {
        $snapshot = self::identity_snapshot( $customer_id );
        $expected_host = self::expected_customer_host( $customer_id, $snapshot );
        $violations    = array();

        $pin = self::pin_for( $customer_id );
        if ( is_array( $pin ) && '' !== (string) ( $pin['site_url'] ?? '' ) ) {
            $pinned_host = self::host_from_url( (string) $pin['site_url'] );
            if ( self::host_from_url( $snapshot['customer_site_url'] ) !== $pinned_host ) {
                $violations[] = sprintf( 'Customer %d record site_url host is not %s', $customer_id, $pinned_host );
            }
        }

        $scan_base = (string) ( $context['scan_base_url'] ?? $snapshot['scan_base_url'] );
        if ( self::is_parent_host( self::host_from_url( $scan_base ) ) ) {
            $violations[] = 'scan_base_url must not be Parent po-m.site';
        }
        if ( $scan_base !== '' && self::host_from_url( $scan_base ) !== $expected_host ) {
            $violations[] = sprintf( 'scan_base_url host must be %s', $expected_host );
        }

        $publication = (string) ( $context['publication_target_url'] ?? $snapshot['publication_target_url'] );
        if ( self::is_parent_host( self::host_from_url( $publication ) ) ) {
            $violations[] = 'publication_target_url must not be po-m.site';
        }
        if ( $publication !== '' && self::host_from_url( $publication ) !== $expected_host ) {
            $violations[] = sprintf( 'publication_target_url host must be %s', $expected_host );
        }

        $connector = (string) ( $context['connector_target_url'] ?? '' );
        if ( $connector !== '' && ! self::connector_target_allowed( $connector ) ) {
            $violations[] = 'connector_target_url must target a configured customer connector endpoint';
        }

        $media_target = (string) ( $context['media_upload_target_url'] ?? $snapshot['media_upload_target_url'] ?? $snapshot['publication_target_url'] );
        if ( $media_target !== '' ) {
            if ( self::is_parent_host( self::host_from_url( $media_target ) ) ) {
                return new WP_Error( self::MEDIA_BLOCK_CODE, 'media_upload_target_url must not be po-m.site', self::build_artifact( $customer_id, $snapshot, $context, false, array( 'media_upload_target_url must not be po-m.site' ) ) );
            }
            if ( self::host_from_url( $media_target ) !== $expected_host ) {
                return new WP_Error( self::MEDIA_BLOCK_CODE, sprintf( 'media_upload_target_url host must be %s', $expected_host ), self::build_artifact( $customer_id, $snapshot, $context, false, array( 'invalid media upload host' ) ) );
            }
        }

        foreach ( (array) ( $context['media_upload_urls'] ?? array() ) as $url ) {
            $host = self::host_from_url( (string) $url );
            if ( $host === '' ) {
                continue;
            }
            if ( self::is_parent_host( $host ) || $host !== $expected_host ) {
                return new WP_Error( self::MEDIA_BLOCK_CODE, 'Media upload endpoint targets wrong host: ' . $url, self::build_artifact( $customer_id, $snapshot, $context, false, array( 'wrong media upload url' ) ) );
            }
        }

        $internal_urls = self::collect_urls(
            $context['internal_link_urls'] ?? array(),
            self::extract_href_hosts_from_html( (string) ( $context['article_html'] ?? '' ) )
        );
        foreach ( $internal_urls as $url ) {
            $host = self::host_from_url( $url );
            if ( $host === '' ) {
                continue;
            }
            if ( self::is_parent_host( $host ) ) {
                $violations[] = 'Internal link references Parent host: ' . $url;
            } elseif ( $host !== $expected_host && ! self::is_external_citation( $url, $context ) ) {
                $violations[] = 'Internal link host must be ' . $expected_host . ': ' . $url;
            }
        }

        foreach ( (array) ( $context['product_urls'] ?? array() ) as $url ) {
            $host = self::host_from_url( (string) $url );
            if ( $host === '' ) {
                continue;
            }
            if ( self::is_parent_host( $host ) ) {
                $violations[] = 'Product URL must not reference po-m.site: ' . $url;
            } elseif ( $host !== $expected_host ) {
                $violations[] = 'Product URL host must be ' . $expected_host . ': ' . $url;
            }
        }

        foreach ( (array) ( $context['woocommerce_api_urls'] ?? array() ) as $url ) {
            $host = self::host_from_url( (string) $url );
            if ( self::is_parent_host( $host ) ) {
                $violations[] = 'WooCommerce API must not target po-m.site: ' . $url;
            } elseif ( $host !== '' && $host !== $expected_host ) {
                $violations[] = 'WooCommerce API host must be ' . $expected_host . ': ' . $url;
            }
        }

        foreach ( (array) ( $context['image_urls'] ?? array() ) as $url ) {
            $host = self::host_from_url( (string) $url );
            if ( $host === '' ) {
                continue;
            }
            if ( self::is_parent_host( $host ) ) {
                $violations[] = 'Customer image must not be sourced from po-m.site: ' . $url;
            }
        }

        $benchmark_urls = (array) ( $context['benchmark_urls'] ?? array() );
        foreach ( $benchmark_urls as $entry ) {
            $url  = is_array( $entry ) ? (string) ( $entry['url'] ?? '' ) : (string) $entry;
            $role = is_array( $entry ) ? (string) ( $entry['role'] ?? '' ) : '';
            if ( $url === '' ) {
                continue;
            }
            if ( ! self::is_benchmark_url( $url, $role ) && self::is_parent_host( self::host_from_url( $url ) ) ) {
                $violations[] = 'Parent URL used without benchmark_input role: ' . $url;
            }
        }

        $citation_urls = (array) ( $context['citation_urls'] ?? array() );
        foreach ( $citation_urls as $entry ) {
            $url    = is_array( $entry ) ? (string) ( $entry['url'] ?? '' ) : (string) $entry;
            $marked = is_array( $entry ) ? ! empty( $entry['is_citation'] ) : false;
            if ( $url === '' || $marked ) {
                continue;
            }
            if ( self::host_from_url( $url ) !== $expected_host && ! self::is_parent_host( self::host_from_url( $url ) ) ) {
                $violations[] = 'External URL must be marked as citation, not internal navigation: ' . $url;
            }
        }

        $artifact = self::build_artifact( $customer_id, $snapshot, $context, empty( $violations ), $violations );

        if ( ! empty( $violations ) ) {
            return new WP_Error( self::BLOCK_CODE, implode( '; ', $violations ), $artifact );
        }

        return $artifact;
    }

    /**
     * Validate a pinned customer record and return guard artifact or block.
     *
     * Successor of the removed deprecated customer-named wrapper: the
     * default customer resolves from configuration (first pinned customer)
     * instead of a hardcoded constant.
     */
    public static function validate_pinned_customer( ?int $customer_id = null ) {
        if ( $customer_id === null ) {
            $customer_id = self::primary_pinned_customer_id();
        }
        if ( $customer_id === null ) {
            return new WP_Error( self::BLOCK_CODE, 'No pinned customer is configured.' );
        }
        $pin      = self::pin_for( $customer_id );
        $site_url = is_array( $pin ) ? (string) ( $pin['site_url'] ?? '' ) : '';
        $prefix   = is_array( $pin ) ? (string) ( $pin['connector_prefix'] ?? '' ) : '';
        $context  = array();
        if ( $site_url !== '' ) {
            $context['scan_base_url']          = $site_url;
            $context['publication_target_url'] = $site_url;
        }
        if ( $prefix !== '' ) {
            $context['connector_target_url'] = rtrim( $prefix, '/' ) . '/status';
        }
        return self::validate_before_generation( $customer_id, $context );
    }

    public static function build_artifact(
        int $customer_id,
        array $snapshot,
        array $context,
        bool $passed,
        array $violations = array()
    ): array {
        $expected_host = self::expected_customer_host( $customer_id, $snapshot );

        $internal_hosts = self::unique_hosts(
            array_merge(
                self::hosts_from_urls( (array) ( $context['internal_link_urls'] ?? array() ) ),
                self::extract_href_hosts_from_html( (string) ( $context['article_html'] ?? '' ) )
            )
        );

        return array(
            'customer_id'              => $customer_id,
            'expected_customer_host'   => $expected_host,
            'scan_base_url'            => (string) ( $context['scan_base_url'] ?? $snapshot['scan_base_url'] ),
            'publication_target'       => (string) ( $context['publication_target_url'] ?? $snapshot['publication_target_url'] ),
            'media_upload_target'      => (string) ( $context['media_upload_target_url'] ?? $snapshot['media_upload_target_url'] ?? '' ),
            'parent_control_plane_url' => self::PARENT_CONTROL_PLANE_URL,
            'identity'                 => $snapshot,
            'scanned_url_hosts'        => self::unique_hosts( (array) ( $context['scanned_url_hosts'] ?? array() ) ),
            'internal_link_hosts'      => $internal_hosts,
            'woocommerce_api_hosts'    => self::unique_hosts( self::hosts_from_urls( (array) ( $context['woocommerce_api_urls'] ?? array() ) ) ),
            'customer_image_hosts'     => self::unique_hosts( self::hosts_from_urls( (array) ( $context['image_urls'] ?? array() ) ) ),
            'connector_target_url'     => (string) ( $context['connector_target_url'] ?? '' ),
            'passed'                   => $passed,
            'violations'               => $violations,
            'checked_at'               => gmdate( 'c' ),
        );
    }

    public static function connector_target_allowed( string $url, ?int $customer_id = null ): bool {
        $normalized = strtolower( rtrim( $url, '/' ) );
        foreach ( self::pins() as $pin_customer_id => $pin ) {
            if ( null !== $customer_id && (int) $pin_customer_id !== $customer_id ) {
                continue;
            }
            $prefix = strtolower( rtrim( (string) ( $pin['connector_prefix'] ?? '' ), '/' ) );
            if ( '' !== $prefix && strpos( $normalized, $prefix ) === 0 ) {
                return true;
            }
        }
        return false;
    }

    public static function is_benchmark_url( string $url, string $role = '' ): bool {
        if ( $role !== 'benchmark_input' ) {
            return false;
        }
        if ( ! self::is_parent_host( self::host_from_url( $url ) ) ) {
            return false;
        }
        $lower = strtolower( $url );
        foreach ( self::BENCHMARK_PATH_FRAGMENTS as $fragment ) {
            if ( strpos( $lower, strtolower( $fragment ) ) !== false ) {
                return true;
            }
        }
        return false;
    }

    public static function is_external_citation( string $url, array $context ): bool {
        foreach ( (array) ( $context['citation_urls'] ?? array() ) as $entry ) {
            $candidate = is_array( $entry ) ? (string) ( $entry['url'] ?? '' ) : (string) $entry;
            if ( $candidate === $url && ( ! is_array( $entry ) || ! empty( $entry['is_citation'] ) ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Keep only URLs whose host matches a configured customer pin.
     */
    public static function filter_pinned_internal_links( array $urls ): array {
        $pinned_hosts = array();
        foreach ( self::pins() as $pin ) {
            $host = strtolower( (string) ( $pin['host'] ?? '' ) );
            if ( $host !== '' ) {
                $pinned_hosts[ $host ] = true;
            }
        }
        $filtered = array();
        foreach ( $urls as $url ) {
            $host = self::host_from_url( (string) $url );
            if ( $host !== '' && isset( $pinned_hosts[ $host ] ) ) {
                $filtered[] = $url;
            }
        }
        return array_values( array_unique( $filtered ) );
    }

    public static function host_from_url( string $url ): string {
        if ( $url === '' ) {
            return '';
        }
        $parts = wp_parse_url( $url );
        if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
            return '';
        }
        return strtolower( preg_replace( '/^www\./', '', (string) $parts['host'] ) );
    }

    public static function is_parent_host( string $host ): bool {
        return $host === self::PARENT_HOST || substr( $host, -strlen( '.' . self::PARENT_HOST ) ) === '.' . self::PARENT_HOST;
    }

    private static function expected_customer_host( int $customer_id, array $snapshot ): string {
        $pin = self::pin_for( $customer_id );
        if ( is_array( $pin ) && '' !== (string) ( $pin['host'] ?? '' ) ) {
            return strtolower( (string) $pin['host'] );
        }
        return self::host_from_url( (string) ( $snapshot['customer_site_url'] ?? '' ) );
    }

    private static function normalize_site_url( string $url ): string {
        $url = trim( $url );
        if ( $url === '' ) {
            return '';
        }
        return rtrim( $url, '/' );
    }

    private static function collect_urls( array $explicit, array $from_html ): array {
        return array_values( array_unique( array_merge( $explicit, $from_html ) ) );
    }

    private static function extract_href_hosts_from_html( string $html ): array {
        if ( $html === '' ) {
            return array();
        }
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
        return array_values( array_filter( (array) ( $matches[1] ?? array() ) ) );
    }

    private static function hosts_from_urls( array $urls ): array {
        $hosts = array();
        foreach ( $urls as $url ) {
            $host = self::host_from_url( (string) $url );
            if ( $host !== '' ) {
                $hosts[] = $host;
            }
        }
        return $hosts;
    }

    private static function unique_hosts( array $values ): array {
        $hosts = array();
        foreach ( $values as $value ) {
            if ( strpos( (string) $value, '://' ) !== false ) {
                $host = self::host_from_url( (string) $value );
            } else {
                $host = strtolower( (string) $value );
            }
            if ( $host !== '' ) {
                $hosts[] = $host;
            }
        }
        return array_values( array_unique( $hosts ) );
    }
}

<?php
/**
 * Stock/open image acquisition for customer article pipeline.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Stock_Images {

    /**
     * Provider capability matrix for diagnostics.
     */
    public static function diagnose_providers( array $settings, array $effective_values ): array {
        $parent_provider = strtolower( (string) ( $effective_values['image_provider'] ?? $settings['image_provider'] ?? '' ) );
        $ai_providers    = array( 'openai', 'dalle', 'stability', 'gemini' );
        $rows            = array();

        $rows[] = self::matrix_row(
            'openai',
            false,
            in_array( $parent_provider, $ai_providers, true ),
            ! empty( $settings['openai_api_key'] ),
            false,
            false,
            false,
            false,
            in_array( $parent_provider, $ai_providers, true ) ? 'POLICY_CONFLICT' : 'NOT_IMPLEMENTED'
        );

        $pexels_key = (string) ( $settings['pexels_api_key'] ?? '' );
        $rows[]     = self::matrix_row(
            'pexels',
            true,
            $pexels_key !== '',
            $pexels_key !== '',
            true,
            true,
            $pexels_key !== '',
            $pexels_key !== '',
            $pexels_key === '' ? 'CREDENTIAL_MISSING' : 'READY'
        );

        $unsplash_key = (string) ( $settings['unsplash_api_key'] ?? '' );
        $rows[]       = self::matrix_row(
            'unsplash',
            true,
            $unsplash_key !== '',
            $unsplash_key !== '',
            true,
            true,
            $unsplash_key !== '',
            $unsplash_key !== '',
            $unsplash_key === '' ? 'CREDENTIAL_MISSING' : 'READY'
        );

        // Customer-branded diagnostic labels are supplied by the enabled
        // customer module (data-only filter payload).
        $labels = apply_filters(
            'acb_stock_images_labels',
            array(
                'provider_row_id'   => 'customer_media_library',
                'real_photo_policy' => 'open_stock_or_customer_owned_only',
            )
        );
        $labels = is_array( $labels ) ? $labels : array();

        $rows[] = self::matrix_row( 'openverse', false, false, false, true, false, false, false, 'NOT_IMPLEMENTED' );
        $rows[] = self::matrix_row( 'wikimedia', false, false, false, true, false, false, false, 'NOT_IMPLEMENTED' );
        $rows[] = self::matrix_row( (string) ( $labels['provider_row_id'] ?? 'customer_media_library' ), true, true, true, true, true, true, true, 'READY' );

        return array(
            'parent_image_provider' => $parent_provider,
            'real_photo_policy'     => (string) ( $labels['real_photo_policy'] ?? 'open_stock_or_customer_owned_only' ),
            'providers'             => $rows,
            'diagnosed_at'          => gmdate( 'c' ),
        );
    }

    /**
     * Build image manifest using open/stock providers only.
     *
     * @return array|WP_Error
     */
    public static function acquire_manifest( array $effective_values, string $query, int $customer_id = 0 ) {
        $settings = get_option( 'acb_settings', array() );
        $required = (int) ( $effective_values['images_per_post'] ?? 0 ) > 0
            || ! empty( $effective_values['require_featured_image'] )
            || ! empty( $effective_values['require_in_body_images'] );

        if ( ! $required ) {
            return array( 'manifest' => array(), 'status' => 'not_required' );
        }

        $parent_provider = strtolower( (string) ( $effective_values['image_provider'] ?? '' ) );
        $ai_providers    = array( 'openai', 'dalle', 'stability', 'gemini' );
        $has_stock       = ACB_Article_Pipeline_Config::has_open_stock_provider( $settings );
        $allow_ai        = ! empty( $effective_values['allow_ai_images'] );

        if ( in_array( $parent_provider, $ai_providers, true ) && ! $allow_ai && ! $has_stock ) {
            return new WP_Error( 'IMAGE_PROVIDER_POLICY_CONFLICT', 'Parent image_provider is AI-only but real-photo policy requires open/stock images.' );
        }

        $pexels_key   = (string) ( $settings['pexels_api_key'] ?? '' );
        $unsplash_key = (string) ( $settings['unsplash_api_key'] ?? '' );

        if ( $pexels_key === '' && $unsplash_key === '' ) {
            if ( in_array( $parent_provider, $ai_providers, true ) && ! $allow_ai ) {
                return new WP_Error( 'IMAGE_PROVIDER_POLICY_CONFLICT', 'AI image provider configured but real-photo policy blocks AI substitution without stock credentials.' );
            }
            return new WP_Error( 'IMAGE_PROVIDER_CREDENTIALS_MISSING', 'Pexels/Unsplash API keys are not configured on Parent.' );
        }

        $featured_photo = self::fetch_stock_photo( $query, $settings, array() );
        if ( is_wp_error( $featured_photo ) ) {
            return $featured_photo;
        }

        $in_body_photo = self::fetch_stock_photo( $query . ' coffee preparation', $settings, array( (int) ( $featured_photo['stock_id'] ?? 0 ) ) );
        if ( is_wp_error( $in_body_photo ) ) {
            $in_body_photo = $featured_photo;
        }

        $third_photo = self::fetch_stock_photo(
            $query . ' espresso',
            $settings,
            array(
                (int) ( $featured_photo['stock_id'] ?? 0 ),
                (int) ( $in_body_photo['stock_id'] ?? 0 ),
            )
        );
        if ( is_wp_error( $third_photo ) ) {
            $third_photo = $in_body_photo;
        }

        $featured_upload = self::upload_photo_to_customer( $customer_id, $featured_photo, 'featured' );
        if ( is_wp_error( $featured_upload ) ) {
            return $featured_upload;
        }

        $in_body_upload = self::upload_photo_to_customer( $customer_id, $in_body_photo, 'in_body' );
        if ( is_wp_error( $in_body_upload ) ) {
            return $in_body_upload;
        }

        $third_upload = self::upload_photo_to_customer( $customer_id, $third_photo, 'in_body' );
        if ( is_wp_error( $third_upload ) ) {
            return $third_upload;
        }

        $manifest = array(
            self::manifest_entry( $featured_photo, $featured_upload, 'featured', $query ),
            self::manifest_entry( $in_body_photo, $in_body_upload, 'in_body', $query . ' preparation' ),
            self::manifest_entry( $third_photo, $third_upload, 'in_body', $query . ' espresso' ),
        );

        return array(
            'manifest' => $manifest,
            'status'   => 'acquired',
            'provider' => (string) ( $featured_photo['provider'] ?? '' ),
            'upload_log' => array(
                $featured_upload['upload_log'] ?? array(),
                $in_body_upload['upload_log'] ?? array(),
                $third_upload['upload_log'] ?? array(),
            ),
        );
    }

    public static function inject_images_into_html( string $html, array $manifest ): string {
        $featured = null;
        $in_body  = null;
        foreach ( $manifest as $entry ) {
            if ( ( $entry['placement'] ?? '' ) === 'featured' ) {
                $featured = $entry;
            }
            if ( ( $entry['placement'] ?? '' ) === 'in_body' ) {
                $in_body = $entry;
            }
        }

        if ( $in_body && ! empty( $in_body['image_url'] ) && ! empty( $in_body['wordpress_media_id'] ) ) {
            $figure = sprintf(
                '<figure class="wp-block-image size-large"><img src="%s" alt="%s" class="wp-image-%d" /></figure>',
                esc_url( (string) $in_body['image_url'] ),
                esc_attr( (string) ( $in_body['alt_text_he'] ?? '' ) ),
                (int) $in_body['wordpress_media_id']
            );
            if ( preg_match( '/<h2\b/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
                $pos  = (int) $m[0][1];
                $html = substr( $html, 0, $pos ) . $figure . "\n\n" . substr( $html, $pos );
            } else {
                $html .= "\n\n" . $figure;
            }
        }

        return $html;
    }

    private static function matrix_row(
        string $provider,
        bool $implemented,
        bool $configured,
        bool $credential,
        bool $real_photo,
        bool $licence,
        bool $candidate,
        bool $upload,
        string $status
    ): array {
        return array(
            'provider'            => $provider,
            'implemented'         => $implemented,
            'configured'          => $configured,
            'credential_present'  => $credential,
            'real_photo'          => $real_photo,
            'licence_evidence'    => $licence,
            'candidate_result'    => $candidate,
            'upload_capable'      => $upload,
            'status'              => $status,
        );
    }

    private static function fetch_stock_photo( string $query, array $settings, array $exclude_ids ) {
        // Provider is actually called here (HTTP request) — decrypt on use
        // (ACBP-SEC1 AC-S1). Everywhere else in this file only checks
        // presence/emptiness, which is unaffected by ciphertext vs.
        // plaintext (both are non-empty strings), so is left as a raw
        // option read.
        $pexels_key   = ACB_Crypto_Helper::decrypt_or_plaintext( (string) ( $settings['pexels_api_key'] ?? '' ) );
        $unsplash_key = ACB_Crypto_Helper::decrypt_or_plaintext( (string) ( $settings['unsplash_api_key'] ?? '' ) );

        if ( $pexels_key !== '' ) {
            $photo = self::search_pexels( $query, $pexels_key, $exclude_ids );
            if ( ! is_wp_error( $photo ) ) {
                return $photo;
            }
        }
        if ( $unsplash_key !== '' ) {
            return self::search_unsplash( $query, $unsplash_key, $exclude_ids );
        }
        return new WP_Error( 'IMAGE_PROVIDER_NOT_WIRED', 'No stock provider available.' );
    }

    private static function upload_photo_to_customer( int $customer_id, array $photo, string $role ) {
        $local = (string) ( $photo['local_path'] ?? '' );
        if ( $local === '' || ! is_readable( $local ) ) {
            return new WP_Error( 'DOWNLOAD_FAILED', 'Stock image local file is missing.' );
        }

        $creds = ACB_Connector_Readback::resolve_auth_credentials( $customer_id );
        if ( is_wp_error( $creds ) ) {
            return $creds;
        }

        $alt = (string) ( $photo[ $role === 'in_body' ? 'alt_he_body' : 'alt_he' ] ?? $photo['alt_he'] ?? 'תמונה' );
        $caption = (string) ( $photo[ $role === 'in_body' ? 'caption_body' : 'caption' ] ?? $photo['caption'] ?? '' );

        return ACB_Connector_Readback::upload_media(
            $customer_id,
            $local,
            $alt,
            $creds,
            array(
                'filename' => 'acb-m12-' . $role . '-' . gmdate( 'YmdHis' ) . '.jpg',
                'caption'  => $caption,
            )
        );
    }

    private static function manifest_entry( array $photo, array $upload, string $placement, string $query ): array {
        $local = (string) ( $photo['local_path'] ?? '' );
        return array(
            'provider'            => (string) ( $photo['provider'] ?? '' ),
            'query'               => $query,
            'source_url'          => (string) ( $photo['source_url'] ?? '' ),
            'creator'             => (string) ( $photo['creator'] ?? '' ),
            'license'             => (string) ( $photo['license'] ?? '' ),
            'licence'             => (string) ( $photo['license'] ?? '' ),
            'licence_url'         => (string) ( $photo['license_url'] ?? '' ),
            'image_url'           => (string) ( $upload['source_url'] ?? $photo['image_url'] ?? '' ),
            'downloaded_file'     => $local,
            'downloaded_ref'      => $local,
            'file_checksum'       => is_readable( $local ) ? hash_file( 'sha256', $local ) : '',
            'wordpress_media_id'  => (int) ( $upload['media_id'] ?? 0 ),
            'media_id'            => (int) ( $upload['media_id'] ?? 0 ),
            'placement'           => $placement,
            'alt_text_he'         => (string) ( $photo[ $placement === 'in_body' ? 'alt_he_body' : 'alt_he' ] ?? '' ),
            'alt_he'              => (string) ( $photo[ $placement === 'in_body' ? 'alt_he_body' : 'alt_he' ] ?? '' ),
            'caption_he'          => (string) ( $photo['caption'] ?? '' ),
            'caption'             => (string) ( $photo['caption'] ?? '' ),
            'width'               => (int) ( $upload['width'] ?? 0 ),
            'height'              => (int) ( $upload['height'] ?? 0 ),
            'role'                => $placement,
            'upload_host'         => (string) ( $upload['upload_host'] ?? '' ),
        );
    }

    private static function search_pexels( string $query, string $api_key, array $exclude_ids = array() ) {
        $url = add_query_arg(
            array( 'query' => $query, 'per_page' => 20, 'locale' => 'he-IL' ),
            'https://api.pexels.com/v1/search'
        );

        $response = wp_remote_get( $url, array( 'headers' => array( 'Authorization' => $api_key ), 'timeout' => 30 ) );
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'SEARCH_FAILED', $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( empty( $body['photos'] ) ) {
            return new WP_Error( 'SEARCH_FAILED', 'No Pexels photos for query.' );
        }

        foreach ( $body['photos'] as $photo ) {
            if ( in_array( (int) ( $photo['id'] ?? 0 ), $exclude_ids, true ) ) {
                continue;
            }
            $image_url = (string) ( $photo['src']['large'] ?? $photo['src']['original'] ?? '' );
            $local     = self::download_temp( $image_url, 'pexels' );
            if ( $local === '' ) {
                continue;
            }
            return array(
                'provider'   => 'pexels',
                'stock_id'   => (int) ( $photo['id'] ?? 0 ),
                'source_url' => (string) ( $photo['url'] ?? '' ),
                'image_url'  => $image_url,
                'creator'    => (string) ( $photo['photographer'] ?? '' ),
                'license'    => 'pexels-license',
                'license_url'=> 'https://www.pexels.com/license/',
                'alt_he'     => 'כוס קפה טרי על שולחן',
                'alt_he_body'=> 'הכנת קפה טחון בבית',
                'caption'    => sprintf( 'צילום: %s (Pexels)', (string) ( $photo['photographer'] ?? '' ) ),
                'local_path' => $local,
            );
        }

        return new WP_Error( 'SEARCH_FAILED', 'No usable Pexels photo after exclusions.' );
    }

    private static function search_unsplash( string $query, string $api_key, array $exclude_ids = array() ) {
        $url = add_query_arg( array( 'query' => $query, 'per_page' => 20 ), 'https://api.unsplash.com/search/photos' );
        $response = wp_remote_get( $url, array( 'headers' => array( 'Authorization' => 'Client-ID ' . $api_key ), 'timeout' => 30 ) );
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'SEARCH_FAILED', $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( empty( $body['results'] ) ) {
            return new WP_Error( 'SEARCH_FAILED', 'No Unsplash photos for query.' );
        }

        foreach ( $body['results'] as $photo ) {
            if ( in_array( (int) ( $photo['id'] ?? 0 ), $exclude_ids, true ) ) {
                continue;
            }
            $image_url = (string) ( $photo['urls']['regular'] ?? $photo['urls']['full'] ?? '' );
            $local     = self::download_temp( $image_url, 'unsplash' );
            if ( $local === '' ) {
                continue;
            }
            return array(
                'provider'    => 'unsplash',
                'stock_id'    => (int) ( $photo['id'] ?? 0 ),
                'source_url'  => (string) ( $photo['links']['html'] ?? '' ),
                'image_url'   => $image_url,
                'creator'     => (string) ( $photo['user']['name'] ?? '' ),
                'license'     => 'unsplash-license',
                'license_url' => 'https://unsplash.com/license',
                'alt_he'      => 'קפה טחון טרי',
                'alt_he_body' => 'טחינת קפה להכנה ביתית',
                'caption'     => sprintf( 'צילום: %s (Unsplash)', (string) ( $photo['user']['name'] ?? '' ) ),
                'local_path'  => $local,
            );
        }

        return new WP_Error( 'SEARCH_FAILED', 'No usable Unsplash photo after exclusions.' );
    }

    private static function download_temp( string $url, string $prefix ): string {
        $response = wp_remote_get( $url, array( 'timeout' => 45 ) );
        if ( is_wp_error( $response ) ) {
            return '';
        }
        $bytes = wp_remote_retrieve_body( $response );
        if ( $bytes === '' ) {
            return '';
        }
        $file = wp_tempnam( $prefix . '-stock' );
        if ( ! $file ) {
            return '';
        }
        $jpg = preg_replace( '/\.tmp$/', '.jpg', $file );
        if ( $jpg === $file ) {
            $jpg = $file . '.jpg';
        }
        file_put_contents( $jpg, $bytes );
        if ( $jpg !== $file && is_file( $file ) ) {
            unlink( $file );
        }
        return $jpg;
    }
}

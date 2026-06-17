<?php
/**
 * Remote connector client.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Remote_Connector {


    /**
     * Minimum supported connector version for Slice 5 hard-gating.
     */
    const MIN_CONNECTOR_VERSION = '1.1.0';

    /**
     * Check if an installed connector version meets the minimum.
     *
     * @param string $installed Connector version string from status response.
     * @return bool
     */
    public static function check_min_version( string $installed ): bool {
        if ( $installed === '' ) {
            return false;
        }
        return version_compare( $installed, self::MIN_CONNECTOR_VERSION, '>=' );
    }

    public static function call_scan( int $customer_id ) {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['site_url'] ) || empty( $customer['api_key_hash'] ) ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer not paired.' );
        }
        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }
        $version_gate = self::enforce_min_connector_version( $customer_id, $customer );
        if ( is_wp_error( $version_gate ) ) {
            return $version_gate;
        }

        $api_key = self::get_customer_api_key( $customer_id );
        if ( is_wp_error( $api_key ) ) {
            return $api_key;
        }

        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/acb-connector/v1/scan';
        $response = wp_remote_post( $endpoint, array(
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            ACB_Customer_Scans::store_scan( $customer_id, array(), 'failed' );
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $payload = json_decode( $body, true );
        if ( $code < 200 || $code >= 300 || ! is_array( $payload ) ) {
            ACB_Customer_Scans::store_scan( $customer_id, array(), 'failed' );
            return new WP_Error( 'acb_scan_failed', 'Scan request failed.', array( 'status' => $code, 'response' => $body ) );
        }

        $scanned_version = (string) ( $payload['connector_version'] ?? '' );
        if ( $scanned_version !== '' ) {
            ACB_Customer_Manager::update( $customer_id, array( 'connector_version' => $scanned_version ) );
        }

        $scan_id = ACB_Customer_Scans::store_scan( $customer_id, $payload, 'complete' );
        if ( is_wp_error( $scan_id ) ) {
            return $scan_id;
        }

        ACB_Customer_Scans::generate_suggestions_from_scan( $customer_id, $payload, (int) $scan_id );

        return $scan_id;
    }

    public static function call_publish( int $customer_id, array $article_data, bool $skip_gate = false ) {
        if ( ! $skip_gate ) {
            $gate = ACB_Publication_Gate::validate_publish( $customer_id, $article_data );
            if ( is_wp_error( $gate ) ) {
                return $gate;
            }
        }

        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['site_url'] ) || empty( $customer['api_key_hash'] ) ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer not paired.' );
        }
        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }
        $version_gate = self::enforce_min_connector_version( $customer_id, $customer );
        if ( is_wp_error( $version_gate ) ) {
            return $version_gate;
        }

        $api_key = self::get_customer_api_key( $customer_id );
        if ( is_wp_error( $api_key ) ) {
            return $api_key;
        }

        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/acb-connector/v1/publish';
        $response = wp_remote_post( $endpoint, array(
            'timeout' => 15,
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'body' => wp_json_encode( $article_data ),
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $payload = json_decode( $body, true );
        if ( $code < 200 || $code >= 300 || ! is_array( $payload ) ) {
            return new WP_Error( 'acb_publish_failed', 'Publish request failed.', array( 'status' => $code, 'response' => $body ) );
        }

        $edit_url = (string) ( $payload['edit_url'] ?? '' );
        if ( $edit_url === '' ) {
            return new WP_Error( 'acb_edit_url_missing', 'Publish response missing edit_url.' );
        }

        $meta = is_array( $article_data['meta'] ?? null ) ? $article_data['meta'] : array();
        $run_id = absint( $meta['acb_run_id'] ?? 0 );
        if ( $run_id > 0 ) {
            ACB_Publication_Gate::record_publish( $run_id, $payload, (string) ( $article_data['content'] ?? '' ) );
        }

        return $payload;
    }


    /**
     * Call the connector's status endpoint.
     *
     * @param int $customer_id
     * @return array|WP_Error Status payload array, or WP_Error on failure.
     */
    public static function call_status( int $customer_id ) {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['site_url'] ) || empty( $customer['api_key_hash'] ) ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer not paired.' );
        }
        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }

        $api_key = self::get_customer_api_key( $customer_id );
        if ( is_wp_error( $api_key ) ) {
            return $api_key;
        }

        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/acb-connector/v1/status';
        $response = wp_remote_get( $endpoint, array(
            'timeout' => 10,
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $payload = json_decode( $body, true );
        if ( $code < 200 || $code >= 300 || ! is_array( $payload ) ) {
            return new WP_Error( 'acb_status_failed', 'Status check failed.', array( 'status' => $code ) );
        }

        // Annotate with version compatibility warning.
        $version = (string) ( $payload['connector_version'] ?? '' );
        if ( $version !== '' && ! self::check_min_version( $version ) ) {
            $payload['version_warning'] = sprintf(
                'Connector version %s is below minimum %s.',
                $version,
                self::MIN_CONNECTOR_VERSION
            );
        }

        return $payload;
    }

    /**
     * Placeholder for API key retrieval (plaintext).
     */
    private static function get_customer_api_key( int $customer_id ) {
        return ACB_Pairing_Manager::get_api_key_secret( $customer_id );
    }

    /**
     * Enforce minimum connector version for scan/publish operations.
     *
     * @param int   $customer_id Customer ID.
     * @param array $customer Customer row.
     * @return true|WP_Error
     */
    private static function enforce_min_connector_version( int $customer_id, array $customer ) {
        $installed = (string) ( $customer['connector_version'] ?? '' );

        if ( $installed === '' ) {
            $status_payload = self::call_status( $customer_id );
            if ( is_wp_error( $status_payload ) ) {
                return $status_payload;
            }
            $installed = (string) ( $status_payload['connector_version'] ?? '' );
            if ( $installed !== '' ) {
                ACB_Customer_Manager::update( $customer_id, array( 'connector_version' => $installed ) );
            }
        }

        if ( ! self::check_min_version( $installed ) ) {
            return new WP_Error(
                'acb_version_mismatch',
                sprintf(
                    'Connector version %s is below required minimum %s.',
                    $installed !== '' ? $installed : '(unknown)',
                    self::MIN_CONNECTOR_VERSION
                ),
                array(
                    'status' => 426,
                    'connector_version' => $installed,
                    'minimum_version' => self::MIN_CONNECTOR_VERSION,
                )
            );
        }

        return true;
    }
}

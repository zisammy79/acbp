<?php
/**
 * Connector pairing flow.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Pairing {

    public static function do_pair( string $parent_url, string $pairing_token ) {
        $parent_url = esc_url_raw( $parent_url );
        $pairing_token = trim( $pairing_token );

        if ( $parent_url === '' ) {
            return new WP_Error( 'acb_missing_parent_url', 'Parent URL is required.' );
        }
        if ( $pairing_token === '' ) {
            return new WP_Error( 'acb_missing_token', 'Pairing token is required.' );
        }

        if ( ! self::is_allowed_https_url( $parent_url ) ) {
            return new WP_Error( 'acb_invalid_parent_url', 'Parent URL must use HTTPS (local dev exceptions allowed).' );
        }

        $endpoint = trailingslashit( $parent_url ) . 'wp-json/acb/v1/pair';
        $response = wp_remote_post( $endpoint, array(
            'timeout' => 15,
            'headers' => array( 'Content-Type' => 'application/json' ),
            'body'    => wp_json_encode( array(
                'pairing_token'    => $pairing_token,
                'site_url'         => site_url(),
                'connector_version'=> ACB_CONNECTOR_VERSION,
            ) ),
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
            return new WP_Error( 'acb_pair_failed', 'Pairing failed.', array( 'status' => $code, 'response' => $body ) );
        }

        $customer_id = absint( $data['customer_id'] ?? 0 );
        $api_key = (string) ( $data['api_key'] ?? '' );
        if ( $customer_id <= 0 || $api_key === '' ) {
            return new WP_Error( 'acb_pair_invalid_response', 'Pairing response invalid.' );
        }

        ACB_Connector_Auth::store_credentials( $parent_url, $customer_id, $api_key );
        return $data;
    }

    /**
     * HTTPS enforcement with local dev exceptions.
     */
    public static function is_allowed_https_url( string $url ): bool {
        $parts = wp_parse_url( $url );
        if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return false;
        }

        $host = strtolower( $parts['host'] );
        $is_local = ( $host === 'localhost' || $host === '127.0.0.1' || substr( $host, -6 ) === '.local' );
        if ( $is_local ) {
            return true;
        }

        return strtolower( $parts['scheme'] ) === 'https';
    }
}

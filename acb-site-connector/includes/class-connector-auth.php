<?php
/**
 * Connector authentication and credential storage.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Auth {

    const OPTION_CREDENTIALS = 'acb_connector_credentials';

    public static function ensure_options(): void {
        if ( get_option( self::OPTION_CREDENTIALS ) === false ) {
            add_option( self::OPTION_CREDENTIALS, array() );
        }
    }

    public static function store_credentials( string $parent_url, int $customer_id, string $api_key ): void {
        update_option( self::OPTION_CREDENTIALS, array(
            'parent_url' => esc_url_raw( $parent_url ),
            'customer_id' => $customer_id,
            'api_key_hash' => hash( 'sha256', $api_key ),
            'connected_at' => current_time( 'mysql' ),
            'last_scan_at' => null,
            'last_article' => null,
        ) );
    }

    public static function get_credentials(): ?array {
        $creds = get_option( self::OPTION_CREDENTIALS, array() );
        if ( ! $creds ) {
            return null;
        }
        if ( empty( $creds['api_key'] ) && empty( $creds['api_key_hash'] ) ) {
            return null;
        }
        if ( empty( $creds['api_key'] ) && ! empty( $creds['api_key_hash'] ) ) {
            // Compatibility: expose paired state without persisting plaintext.
            $creds['api_key'] = '__hashed__';
        }
        return $creds;
    }

    public static function clear_credentials(): void {
        update_option( self::OPTION_CREDENTIALS, array() );
    }

    public static function update_scan_meta( string $scanned_at ): void {
        $creds = get_option( self::OPTION_CREDENTIALS, array() );
        $creds['last_scan_at'] = $scanned_at;
        update_option( self::OPTION_CREDENTIALS, $creds );
    }

    public static function update_article_meta( int $post_id, string $title, string $created_at ): void {
        $creds = get_option( self::OPTION_CREDENTIALS, array() );
        $creds['last_article'] = array(
            'post_id' => $post_id,
            'title' => $title,
            'created_at' => $created_at,
        );
        update_option( self::OPTION_CREDENTIALS, $creds );
    }

    /**
     * Validate Authorization header.
     */
    public static function validate_request( WP_REST_Request $request ) {
        $auth_header = $request->get_header( 'authorization' );
        if ( ! $auth_header || stripos( $auth_header, 'bearer ' ) !== 0 ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        $api_key = trim( substr( $auth_header, 7 ) );
        $creds = self::get_credentials();
        if ( ! $creds ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        // D2: In-place migration from legacy plaintext storage.
        if ( ! empty( $creds['api_key'] ) && empty( $creds['api_key_hash'] ) ) {
            $creds['api_key_hash'] = hash( 'sha256', $creds['api_key'] );
            unset( $creds['api_key'] );
            update_option( self::OPTION_CREDENTIALS, $creds );
        }

        // Inconsistent state: no usable credential stored.
        if ( empty( $creds['api_key_hash'] ) ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        $incoming_hash = hash( 'sha256', $api_key );
        if ( ! hash_equals( $creds['api_key_hash'], $incoming_hash ) ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        return true;
    }
}

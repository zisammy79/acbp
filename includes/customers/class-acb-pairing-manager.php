<?php
/**
 * Customer pairing and API key management.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Pairing_Manager {

    const OPTION_API_KEYS = 'acb_customer_api_keys';

    /**
     * Generate a pairing token for a customer.
     */
    public static function generate_pairing_token( int $customer_id ) {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_customer_not_found', 'Customer not found.' );
        }

        $token = bin2hex( random_bytes( 32 ) );
        $hash = hash( 'sha256', $token );
        $expires_ts = current_time( 'timestamp', true ) + ( 48 * HOUR_IN_SECONDS );
        $expires = gmdate( 'Y-m-d H:i:s', $expires_ts );

        $updated = ACB_Customer_Manager::update( $customer_id, array(
            'pairing_token_hash'    => $hash,
            'pairing_token_expires' => $expires,
        ) );

        if ( is_wp_error( $updated ) ) {
            return $updated;
        }

        return $token;
    }

    /**
     * Exchange pairing token for API key.
     */
    public static function exchange_token( string $pairing_token, string $site_url, string $connector_version ) {
        global $wpdb;

        $pairing_token = trim( $pairing_token );
        $site_url = esc_url_raw( $site_url );
        $connector_version = sanitize_text_field( $connector_version );

        if ( $pairing_token === '' ) {
            return new WP_Error( 'acb_missing_token', 'Pairing token is required.', array( 'status' => 400 ) );
        }
        if ( $site_url === '' ) {
            return new WP_Error( 'acb_missing_site_url', 'Site URL is required.', array( 'status' => 400 ) );
        }
        if ( $connector_version === '' ) {
            return new WP_Error( 'acb_missing_connector_version', 'Connector version is required.', array( 'status' => 400 ) );
        }

        if ( ! self::is_allowed_https_url( $site_url ) ) {
            return new WP_Error( 'acb_invalid_site_url', 'Site URL must use HTTPS (local dev exceptions allowed).', array( 'status' => 400 ) );
        }

        $hash = hash( 'sha256', $pairing_token );
        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $customer = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE pairing_token_hash = %s",
                $hash
            ),
            ARRAY_A
        );

        if ( ! $customer ) {
            return new WP_Error( 'acb_invalid_token', 'Invalid pairing token.', array( 'status' => 400 ) );
        }

        if ( ! empty( $customer['api_key_hash'] ) ) {
            return new WP_Error( 'acb_token_used', 'Pairing token already used.', array( 'status' => 400 ) );
        }

        if ( $customer['status'] !== 'pending' ) {
            return new WP_Error( 'acb_invalid_status', 'Customer status invalid for pairing.', array( 'status' => 400 ) );
        }

        $expires = $customer['pairing_token_expires'];
        if ( $expires && strtotime( $expires ) < current_time( 'timestamp', true ) ) {
            return new WP_Error( 'acb_token_expired', 'Pairing token expired.', array( 'status' => 400 ) );
        }

        $api_key = bin2hex( random_bytes( 32 ) );
        $api_key_hash = hash( 'sha256', $api_key );

        $stored = self::store_api_key_secret( (int) $customer['id'], $api_key );
        if ( is_wp_error( $stored ) ) {
            return $stored;
        }

        $updated = $wpdb->update(
            $table,
            array(
                'api_key_hash'       => $api_key_hash,
                'pairing_token_hash' => null,
                'pairing_token_expires' => null,
                'status'             => 'active',
                'site_url'           => $site_url,
                'connector_version'  => $connector_version,
                'updated_at'         => current_time( 'mysql' ),
            ),
            array( 'id' => (int) $customer['id'] ),
            array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            self::delete_api_key_secret( (int) $customer['id'] );
            return new WP_Error( 'acb_pairing_failed', 'Failed to store API key.', array( 'status' => 500 ) );
        }

        if ( function_exists( 'acb_log' ) ) {
            if ( version_compare( $connector_version, '1.0.0', '<' ) ) {
                acb_log( 'warning', 'Connector version older than expected: ' . $connector_version );
            }
        }

        return array(
            'customer_id' => (int) $customer['id'],
            'api_key'     => $api_key,
        );
    }

    /**
     * Rotate API key for a customer.
     */
    public static function rotate_key( int $customer_id ) {
        global $wpdb;

        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_customer_not_found', 'Customer not found.' );
        }

        $api_key = bin2hex( random_bytes( 32 ) );
        $api_key_hash = hash( 'sha256', $api_key );

        $stored = self::store_api_key_secret( $customer_id, $api_key );
        if ( is_wp_error( $stored ) ) {
            return $stored;
        }

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $updated = $wpdb->update(
            $table,
            array(
                'api_key_hash' => $api_key_hash,
                'updated_at'   => current_time( 'mysql' ),
            ),
            array( 'id' => $customer_id ),
            array( '%s', '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            self::delete_api_key_secret( $customer_id );
            return new WP_Error( 'acb_rotate_failed', 'Failed to rotate API key.' );
        }

        return $api_key;
    }

    /**
     * Revoke a customer's API key. Clears both the encrypted key and the hash.
     * Sets customer status to disconnected. Does not call the connector.
     *
     * @param int $customer_id
     * @return true|WP_Error
     */
    public static function revoke_api_key( int $customer_id ) {
        global $wpdb;

        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_customer_not_found', 'Customer not found.' );
        }

        self::delete_api_key_secret( $customer_id );

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $updated = $wpdb->update(
            $table,
            array(
                'api_key_hash' => null,
                'status'       => 'disconnected',
                'updated_at'   => current_time( 'mysql' ),
            ),
            array( 'id' => $customer_id ),
            array( '%s', '%s', '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            return new WP_Error( 'acb_revoke_failed', 'Failed to revoke API key.' );
        }

        return true;
    }

    /**
     * Validate API key for customer.
     */
    public static function validate_api_key( int $customer_id, string $api_key ): bool {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['api_key_hash'] ) ) {
            return false;
        }

        return hash_equals( $customer['api_key_hash'], hash( 'sha256', $api_key ) );
    }

    /**
     * Find customer by API key.
     */
    public static function find_customer_by_api_key( string $api_key ): ?array {
        global $wpdb;

        if ( $api_key === '' ) {
            return null;
        }

        $hash = hash( 'sha256', $api_key );
        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE api_key_hash = %s",
                $hash
            ),
            ARRAY_A
        );

        return $row ?: null;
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

    /**
     * Store encrypted API key for outbound calls.
     */
    public static function store_api_key_secret( int $customer_id, string $api_key ) {
        $encrypted = self::encrypt_api_key( $api_key );
        if ( is_wp_error( $encrypted ) ) {
            return $encrypted;
        }

        $all = get_option( self::OPTION_API_KEYS, array() );
        $all[ $customer_id ] = $encrypted;
        update_option( self::OPTION_API_KEYS, $all );
        return true;
    }

    /**
     * Retrieve decrypted API key for outbound calls.
     */
    public static function get_api_key_secret( int $customer_id ) {
        $all = get_option( self::OPTION_API_KEYS, array() );
        if ( empty( $all[ $customer_id ] ) ) {
            return new WP_Error( 'acb_api_key_unavailable', 'API key not available in plaintext.' );
        }

        return self::decrypt_api_key( $all[ $customer_id ] );
    }

    /**
     * Remove stored key for customer.
     */
    public static function delete_api_key_secret( int $customer_id ): void {
        $all = get_option( self::OPTION_API_KEYS, array() );
        if ( isset( $all[ $customer_id ] ) ) {
            unset( $all[ $customer_id ] );
            update_option( self::OPTION_API_KEYS, $all );
        }
    }

    private static function encrypt_api_key( string $api_key ) {
        if ( ! function_exists( 'openssl_encrypt' ) ) {
            return new WP_Error( 'acb_crypto_unavailable', 'Encryption unavailable on this server.' );
        }

        $key = self::get_crypto_key();
        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
        $iv = random_bytes( $iv_length );

        $cipher = openssl_encrypt( $api_key, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
        if ( $cipher === false ) {
            return new WP_Error( 'acb_crypto_failed', 'Failed to encrypt API key.' );
        }

        return base64_encode( $iv . $cipher );
    }

    private static function decrypt_api_key( string $payload ) {
        if ( ! function_exists( 'openssl_decrypt' ) ) {
            return new WP_Error( 'acb_crypto_unavailable', 'Decryption unavailable on this server.' );
        }

        $raw = base64_decode( $payload, true );
        if ( $raw === false ) {
            return new WP_Error( 'acb_crypto_failed', 'Failed to decode API key.' );
        }

        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
        $iv = substr( $raw, 0, $iv_length );
        $cipher = substr( $raw, $iv_length );

        $key = self::get_crypto_key();
        $plain = openssl_decrypt( $cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
        if ( $plain === false ) {
            return new WP_Error( 'acb_crypto_failed', 'Failed to decrypt API key.' );
        }

        return $plain;
    }

    private static function get_crypto_key(): string {
        $base = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
        return hash( 'sha256', $base, true );
    }
}

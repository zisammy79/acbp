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
     * Bounded transient-based throttle on failed pairing-token exchange
     * attempts (ACBP-SEC1 AC-S4). /acb/v1/pair is necessarily
     * unauthenticated (bootstrap exchange, no API key exists yet), so this
     * is additive abuse-visibility only — the token/hash/expiry/single-use
     * design itself (exchange_token_attempt()) is unchanged.
     */
    const PAIR_RATE_LIMIT_MAX_ATTEMPTS = 5;
    const PAIR_RATE_LIMIT_WINDOW_SECONDS = 900;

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
     * Exchange pairing token for API key. Rate-limit wrapper around
     * exchange_token_attempt() (ACBP-SEC1 AC-S4): before the token/hash/
     * expiry/single-use checks run at all, rejects with a 429 WP_Error if
     * the calling source has already accrued PAIR_RATE_LIMIT_MAX_ATTEMPTS
     * failed exchanges within the rolling window. A failed attempt
     * increments the counter; a successful exchange resets it. The
     * underlying pairing-flow logic is unchanged (moved verbatim into
     * exchange_token_attempt()).
     */
    public static function exchange_token( string $pairing_token, string $site_url, string $connector_version ) {
        $source = self::pairing_rate_limit_source();

        $throttled = self::pairing_rate_limit_check( $source );
        if ( is_wp_error( $throttled ) ) {
            return $throttled;
        }

        $result = self::exchange_token_attempt( $pairing_token, $site_url, $connector_version );

        if ( is_wp_error( $result ) ) {
            self::pairing_rate_limit_record_failure( $source );
        } else {
            self::pairing_rate_limit_reset( $source );
        }

        return $result;
    }

    /**
     * Original exchange_token() body, unchanged (ACBP-SEC1: additive
     * rate-limiting only, no redesign of the pairing flow itself).
     */
    private static function exchange_token_attempt( string $pairing_token, string $site_url, string $connector_version ) {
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

    /**
     * Best-effort source signal for the pairing rate limiter: the
     * connecting IP. No WP_REST_Request is threaded through this static
     * method, so this reads $_SERVER directly (same directness as this
     * class's existing global $wpdb usage). Falls back to a constant
     * bucket if unavailable rather than skipping the limit entirely.
     */
    private static function pairing_rate_limit_source(): string {
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        return $ip !== '' ? $ip : 'unknown';
    }

    private static function pairing_rate_limit_transient_key( string $source ): string {
        return 'acb_pair_fail_' . md5( $source );
    }

    /**
     * @return true|WP_Error
     */
    private static function pairing_rate_limit_check( string $source ) {
        $count = (int) get_transient( self::pairing_rate_limit_transient_key( $source ) );
        if ( $count >= self::PAIR_RATE_LIMIT_MAX_ATTEMPTS ) {
            return new WP_Error(
                'acb_pair_rate_limited',
                'Too many failed pairing attempts. Please try again later.',
                array( 'status' => 429 )
            );
        }
        return true;
    }

    private static function pairing_rate_limit_record_failure( string $source ): void {
        $key = self::pairing_rate_limit_transient_key( $source );
        $count = (int) get_transient( $key );
        set_transient( $key, $count + 1, self::PAIR_RATE_LIMIT_WINDOW_SECONDS );
    }

    private static function pairing_rate_limit_reset( string $source ): void {
        delete_transient( self::pairing_rate_limit_transient_key( $source ) );
    }

    /**
     * Encrypt/decrypt delegate to the shared ACB_Crypto_Helper
     * (includes/security/class-acb-crypto-helper.php, ACBP-SEC1). This is
     * a pure extraction: encrypt()/decrypt() there are byte-for-byte the
     * same algorithm and envelope (base64(iv + raw AES-256-CBC cipher),
     * key derived from AUTH_KEY/wp_salt('auth') via sha256) that used to
     * live here as private methods — zero behavior change, so already-
     * stored connector-key ciphertext keeps decrypting exactly as before.
     */
    private static function encrypt_api_key( string $api_key ) {
        return ACB_Crypto_Helper::encrypt( $api_key );
    }

    private static function decrypt_api_key( string $payload ) {
        return ACB_Crypto_Helper::decrypt( $payload );
    }

    private static function get_crypto_key(): string {
        return ACB_Crypto_Helper::get_crypto_key();
    }
}

<?php
/**
 * Shared AES-256-CBC encrypt/decrypt helper.
 *
 * Extracted from ACB_Pairing_Manager's private encrypt_api_key()/
 * decrypt_api_key()/get_crypto_key() (connector customer API key
 * storage), which is a working, previously-reviewed pattern: key derived
 * from AUTH_KEY (falling back to wp_salt('auth')) via sha256, random IV
 * per value, base64(iv + raw cipher) envelope.
 *
 * encrypt()/decrypt() are byte-for-byte identical in behavior to the
 * original private methods (ACBP-SEC1 AC-S2: zero behavior change to the
 * pre-existing connector-key path) and are reused as-is by
 * ACB_Pairing_Manager.
 *
 * encrypt_versioned()/decrypt_versioned() add an explicit `enc:v1:`
 * prefix on top of the same envelope. This is required wherever a
 * ciphertext value may coexist with legacy plaintext in the *same*
 * storage location (the LLM/image provider API keys in the `acb_settings`
 * option) and the two must be told apart unambiguously on read: an
 * unprefixed value could not be reliably classified as "plaintext" vs.
 * "ciphertext that happens to look valid" (a plaintext key could in
 * principle base64-decode into bytes that pass openssl_decrypt()'s
 * padding check). A prefix that is never emitted by anything else in this
 * option removes that ambiguity structurally rather than guessing from
 * decode success. See ACBP-SEC1 INTAKE.md "Stop conditions".
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Crypto_Helper {

    /**
     * Prefix marking a value as this helper's versioned ciphertext
     * envelope, as opposed to legacy/foreign plaintext sharing the same
     * storage location. Never emitted by encrypt()/decrypt() (the
     * unversioned pair used by the pre-existing connector-key path).
     */
    const VERSION_PREFIX = 'enc:v1:';

    /**
     * Encrypt a value. Envelope: base64( iv . raw_cipher ), AES-256-CBC.
     * Identical in behavior to the original ACB_Pairing_Manager private
     * method of the same name.
     *
     * @return string|WP_Error
     */
    public static function encrypt( string $plaintext ) {
        if ( ! function_exists( 'openssl_encrypt' ) ) {
            return new WP_Error( 'acb_crypto_unavailable', 'Encryption unavailable on this server.' );
        }

        $key = self::get_crypto_key();
        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
        $iv = random_bytes( $iv_length );

        $cipher = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
        if ( $cipher === false ) {
            return new WP_Error( 'acb_crypto_failed', 'Failed to encrypt value.' );
        }

        return base64_encode( $iv . $cipher );
    }

    /**
     * Decrypt a value produced by encrypt(). Identical in behavior to the
     * original ACB_Pairing_Manager private method of the same name.
     *
     * @return string|WP_Error
     */
    public static function decrypt( string $payload ) {
        if ( ! function_exists( 'openssl_decrypt' ) ) {
            return new WP_Error( 'acb_crypto_unavailable', 'Decryption unavailable on this server.' );
        }

        $raw = base64_decode( $payload, true );
        if ( $raw === false ) {
            return new WP_Error( 'acb_crypto_failed', 'Failed to decode value.' );
        }

        $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
        $iv = substr( $raw, 0, $iv_length );
        $cipher = substr( $raw, $iv_length );

        $key = self::get_crypto_key();
        $plain = openssl_decrypt( $cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
        if ( $plain === false ) {
            return new WP_Error( 'acb_crypto_failed', 'Failed to decrypt value.' );
        }

        return $plain;
    }

    /**
     * Key derivation. Identical in behavior to the original
     * ACB_Pairing_Manager private method of the same name.
     */
    public static function get_crypto_key(): string {
        $base = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
        return hash( 'sha256', $base, true );
    }

    /**
     * Encrypt with the version-tagged envelope. See class docblock.
     *
     * @return string|WP_Error
     */
    public static function encrypt_versioned( string $plaintext ) {
        $encrypted = self::encrypt( $plaintext );
        if ( is_wp_error( $encrypted ) ) {
            return $encrypted;
        }
        return self::VERSION_PREFIX . $encrypted;
    }

    /**
     * Decrypt a value that may be either this helper's version-tagged
     * ciphertext or legacy plaintext sharing the same storage location.
     *
     * Returns array( 'value' => string, 'was_encrypted' => bool ) on
     * success. A value without the version prefix is never treated as an
     * error — it is classified as legacy plaintext and returned as-is.
     * Only a value that *is* tagged as ciphertext but fails to decrypt
     * (corrupt data / wrong key) returns a WP_Error.
     *
     * @return array{value: string, was_encrypted: bool}|WP_Error
     */
    public static function decrypt_versioned( string $payload ) {
        if ( strpos( $payload, self::VERSION_PREFIX ) !== 0 ) {
            return array(
                'value'         => $payload,
                'was_encrypted' => false,
            );
        }

        $stripped = substr( $payload, strlen( self::VERSION_PREFIX ) );
        $plain = self::decrypt( $stripped );
        if ( is_wp_error( $plain ) ) {
            return $plain;
        }

        return array(
            'value'         => $plain,
            'was_encrypted' => true,
        );
    }

    /**
     * Convenience wrapper for storage sites: encrypts a non-empty value
     * with the versioned envelope, returns '' unchanged, and fails open
     * to the original plaintext (rather than silently discarding the
     * operator's key) if encryption is unavailable on this server.
     */
    public static function encrypt_or_empty( string $plaintext ): string {
        if ( $plaintext === '' ) {
            return '';
        }

        $encrypted = self::encrypt_versioned( $plaintext );
        if ( is_wp_error( $encrypted ) ) {
            if ( function_exists( 'acb_log' ) ) {
                acb_log( 'error', 'ACB_Crypto_Helper: failed to encrypt value for storage: ' . $encrypted->get_error_message() );
            }
            return $plaintext;
        }

        return $encrypted;
    }

    /**
     * Convenience wrapper for read sites: decrypts a versioned-ciphertext
     * value or passes through legacy plaintext unchanged. Never returns a
     * WP_Error — a value tagged as ciphertext that fails to decrypt logs
     * and returns '' (fail-closed: an unusable stored secret must not be
     * treated as a usable one).
     */
    public static function decrypt_or_plaintext( string $payload ): string {
        if ( $payload === '' ) {
            return '';
        }

        $result = self::decrypt_versioned( $payload );
        if ( is_wp_error( $result ) ) {
            if ( function_exists( 'acb_log' ) ) {
                acb_log( 'error', 'ACB_Crypto_Helper: failed to decrypt stored value: ' . $result->get_error_message() );
            }
            return '';
        }

        return $result['value'];
    }
}

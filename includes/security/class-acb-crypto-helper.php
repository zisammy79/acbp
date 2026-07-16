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
 * ROLLBACK / FORWARD-MIGRATION RISK (recorded durably here so it does not
 * need re-discovery on every future encrypted-field slice -- flagged by
 * ACBP-SEC1 independent verification, documented in that slice's
 * QA_REPORT.md but not, until ACBP-SEC2, anywhere permanent in this
 * repo): once any field is encrypted via this helper's versioned envelope
 * (encrypt_or_empty()/`enc:v1:` prefix) and saved, a **code-level
 * rollback** to a version of this plugin that predates the slice which
 * encrypted that specific field (i.e. a version with no
 * ACB_Crypto_Helper::decrypt_or_plaintext() call on that field's
 * read/display/consumption path) will read the stored `enc:v1:...`
 * ciphertext blob as if it were the literal credential. This is silent --
 * no error, no warning -- and breaks that integration (wrong API
 * key/token rejected by the provider) until the operator notices and
 * re-enters the credential in plaintext. This is a data/behavior
 * asymmetry, not a git-mechanics problem: git-level rollback itself is
 * clean.
 *
 * Practical implication for anyone rolling back past an encryption
 * slice (ACBP-SEC1: openai/anthropic/google/image/pexels/unsplash API
 * keys; ACBP-SEC2: google_ads_developer_token, google_ads_client_secret,
 * google_ads_refresh_token, twitter_api_secret, twitter_access_secret,
 * linkedin_access_token, facebook_page_access_token; ACBP-SEC3:
 * ga_credentials_json): after the rollback, treat every field that slice
 * encrypted as needing manual re-entry, and verify via a real connection
 * test (e.g. the Settings page / onboarding wizard "test connection"
 * actions) rather than assuming the previously-working value is still
 * usable.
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
     * Idempotency guard (ACBP-JOURNEY2): if the input already carries the
     * VERSION_PREFIX, it is already this helper's ciphertext envelope —
     * return it unchanged instead of encrypting it again. Without this
     * guard, a value that is encrypted more than once (e.g. the
     * onboarding wizard's step-3 AJAX handler encrypting explicitly, then
     * WordPress core's update_option() re-invoking sanitize_settings()
     * via the sanitize_option_{$option} filter registered by
     * register_setting(), which encrypts a second time) becomes wrapped
     * in two ciphertext layers. decrypt_or_plaintext() only ever strips
     * one layer, so the "plaintext" it returns would still start with
     * `enc:v1:` and the real secret becomes unrecoverable. This makes
     * re-encryption of already-tagged input a no-op from every call site,
     * so double-encryption cannot occur regardless of how many times a
     * value passes through this method. Does not change the decrypt
     * path, the envelope format, or key derivation.
     *
     * @return string|WP_Error
     */
    public static function encrypt_versioned( string $plaintext ) {
        if ( strpos( $plaintext, self::VERSION_PREFIX ) === 0 ) {
            return $plaintext;
        }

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
     *
     * Idempotent (ACBP-JOURNEY2): delegates to encrypt_versioned(), which
     * returns already-tagged input unchanged rather than re-encrypting
     * it, so calling this method more than once on the same value (e.g.
     * once from the onboarding wizard's explicit encrypt-before-store and
     * again from sanitize_settings() via update_option()'s
     * sanitize_option_{$option} filter) is safe and never accumulates
     * ciphertext layers.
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

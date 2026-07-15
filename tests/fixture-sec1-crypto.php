<?php
/**
 * Fixture: ACBP-SEC1 provider-API-key encryption at rest.
 *
 * Covers:
 *  - AC-S1: ACB_Crypto_Helper round-trip (unversioned, used by the
 *    pre-existing connector-key path) and versioned-envelope round-trip
 *    (used by the new provider-key path), including the version-prefix
 *    disambiguation between ciphertext and legacy plaintext sharing the
 *    same storage location.
 *  - AC-S1 migration: a legacy plaintext value already present in
 *    `acb_settings` is used correctly as-is (render_api_key_field
 *    decrypt-on-display) and gets re-saved encrypted on the next settings
 *    save (sanitize_settings), exercised through the real plugin
 *    singleton's public methods (not a reimplementation).
 *  - AC-S2: the connector-key path (ACB_Pairing_Manager::
 *    store_api_key_secret/get_api_key_secret) still correctly decrypts a
 *    ciphertext value produced by the exact original (pre-extraction)
 *    algorithm — proves the extraction did not change the envelope
 *    format for already-paired customers.
 *  - Decrypt-on-use: ACB_LLM_Client picks up the decrypted plaintext key
 *    (verified via reflection on the provider's protected $api_key, so a
 *    pass-through of raw ciphertext cannot masquerade as success).
 *
 * Product-owned test infrastructure — never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

// ------------------------------------------------------------------
// Group 1: ACB_Crypto_Helper in isolation (no plugin bootstrap needed).
// ------------------------------------------------------------------

require acb_repo_root() . '/includes/security/class-acb-crypto-helper.php';

// AUTH_KEY is not defined in this harness -> get_crypto_key() falls back
// to wp_salt('auth') (stubbed constant 'test-salt'), so results are
// deterministic within this process.

$plain = 'opaquetest-abcdef0123456789';

// -- unversioned envelope (connector-key path, byte-identical to the
//    pre-extraction private methods) --
$cipher = ACB_Crypto_Helper::encrypt( $plain );
acb_assert( is_string( $cipher ) && $cipher !== '', 'encrypt() returns a non-empty ciphertext string' );
acb_assert( strpos( $cipher, $plain ) === false, 'ciphertext does not contain the plaintext key' );
$decrypted = ACB_Crypto_Helper::decrypt( $cipher );
acb_assert( $decrypted === $plain, 'decrypt(encrypt(x)) === x (round trip)' );

$iv_len = openssl_cipher_iv_length( 'aes-256-cbc' );
// AES-256-CBC with PKCS7 padding pads to the next 16-byte block boundary.
$expected_padded_len = ( intdiv( strlen( $plain ), 16 ) + 1 ) * 16;
acb_assert( strlen( base64_decode( $cipher, true ) ) === $iv_len + $expected_padded_len, 'unversioned envelope is base64(iv . raw AES-256-CBC cipher), matching the original private-method envelope exactly' );

// -- versioned envelope (new provider-key path) --
$versioned = ACB_Crypto_Helper::encrypt_versioned( $plain );
acb_assert( is_string( $versioned ) && strpos( $versioned, ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'encrypt_versioned() prefixes the envelope with the version tag' );
$result = ACB_Crypto_Helper::decrypt_versioned( $versioned );
acb_assert( is_array( $result ) && $result['was_encrypted'] === true && $result['value'] === $plain, 'decrypt_versioned() on a prefixed value decrypts correctly and reports was_encrypted=true' );

// -- legacy plaintext disambiguation (no prefix -> treated as-is) --
$legacy_plain = $plain; // a plaintext value never has the version prefix
$legacy_result = ACB_Crypto_Helper::decrypt_versioned( $legacy_plain );
acb_assert( is_array( $legacy_result ) && $legacy_result['was_encrypted'] === false && $legacy_result['value'] === $legacy_plain, 'decrypt_versioned() on an unprefixed (legacy plaintext) value passes it through unchanged, was_encrypted=false' );

// A plaintext value that happens to look like base64 must still be
// classified as legacy plaintext (not guessed at via decode success) —
// this is exactly the ambiguity the version prefix exists to remove.
$plaintext_that_looks_like_base64 = base64_encode( str_repeat( 'x', $iv_len + 16 ) );
acb_assert( strpos( $plaintext_that_looks_like_base64, ACB_Crypto_Helper::VERSION_PREFIX ) !== 0, 'sanity: a base64-shaped plaintext value has no version prefix' );
$ambiguous_result = ACB_Crypto_Helper::decrypt_versioned( $plaintext_that_looks_like_base64 );
acb_assert( is_array( $ambiguous_result ) && $ambiguous_result['was_encrypted'] === false && $ambiguous_result['value'] === $plaintext_that_looks_like_base64, 'a base64-shaped plaintext value that could be mistaken for ciphertext is still classified as legacy plaintext (structural disambiguation, not decode-success guessing)' );

// -- convenience wrappers --
acb_assert( ACB_Crypto_Helper::encrypt_or_empty( '' ) === '', 'encrypt_or_empty(\'\') === \'\'' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( '' ) === '', 'decrypt_or_plaintext(\'\') === \'\'' );
$wrapped = ACB_Crypto_Helper::encrypt_or_empty( $plain );
acb_assert( strpos( $wrapped, ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'encrypt_or_empty() uses the versioned envelope' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $wrapped ) === $plain, 'decrypt_or_plaintext(encrypt_or_empty(x)) === x' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $plain ) === $plain, 'decrypt_or_plaintext() on a legacy plaintext value returns it unchanged' );

// -- fail-closed: a value tagged as ciphertext that cannot actually
//    decrypt must not be silently treated as usable plaintext --
$tampered = ACB_Crypto_Helper::VERSION_PREFIX . base64_encode( str_repeat( "\x00", $iv_len + 16 ) );
$tampered_result = ACB_Crypto_Helper::decrypt_versioned( $tampered );
acb_assert( is_wp_error( $tampered_result ), 'decrypt_versioned() on a corrupted/tampered prefixed value returns WP_Error (fail-closed)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $tampered ) === '', 'decrypt_or_plaintext() on the same corrupted value safely returns \'\' rather than garbage bytes' );

// ------------------------------------------------------------------
// Group 2: AC-S2 — connector-key path zero behavior change.
// Reproduce the exact pre-extraction private-method algorithm inline
// (independently of ACB_Crypto_Helper) and confirm the refactored
// ACB_Pairing_Manager (which now delegates to ACB_Crypto_Helper) still
// decrypts a value produced that way — i.e. already-paired customers'
// stored connector keys keep working unchanged.
// ------------------------------------------------------------------

function acb_sec1_original_algorithm_encrypt( string $api_key ): string {
    $base = defined( 'AUTH_KEY' ) ? AUTH_KEY : wp_salt( 'auth' );
    $key = hash( 'sha256', $base, true );
    $iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
    $iv = random_bytes( $iv_length );
    $cipher = openssl_encrypt( $api_key, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
    return base64_encode( $iv . $cipher );
}

require acb_repo_root() . '/includes/customers/class-acb-customer-db.php';
require acb_repo_root() . '/includes/customers/class-acb-customer-manager.php';
require acb_repo_root() . '/includes/customers/class-acb-pairing-manager.php';

$pre_refactor_style_cipher = acb_sec1_original_algorithm_encrypt( 'connector-secret-key-123' );
acb_assert( ACB_Crypto_Helper::decrypt( $pre_refactor_style_cipher ) === 'connector-secret-key-123', 'a ciphertext produced by the exact original (pre-extraction) algorithm still decrypts correctly through the refactored ACB_Crypto_Helper::decrypt() — zero envelope-format change (AC-S2)' );

// Full store/get round trip through the refactored ACB_Pairing_Manager.
$GLOBALS['acb_test_options'] = array(); // isolate from Group 1/3 state
$stored = ACB_Pairing_Manager::store_api_key_secret( 42, 'connector-secret-key-456' );
acb_assert( $stored === true, 'ACB_Pairing_Manager::store_api_key_secret() succeeds' );
$all = get_option( ACB_Pairing_Manager::OPTION_API_KEYS, array() );
acb_assert( isset( $all[42] ) && strpos( (string) $all[42], 'connector-secret-key-456' ) === false, 'stored connector-key option value is not plaintext' );
acb_assert( strpos( (string) $all[42], ACB_Crypto_Helper::VERSION_PREFIX ) !== 0, 'connector-key path uses the original unversioned envelope, unchanged by the ACBP-SEC1 extraction (AC-S2)' );
$fetched = ACB_Pairing_Manager::get_api_key_secret( 42 );
acb_assert( $fetched === 'connector-secret-key-456', 'ACB_Pairing_Manager::get_api_key_secret() round-trips correctly after the extraction refactor' );
ACB_Pairing_Manager::delete_api_key_secret( 42 );
acb_assert( is_wp_error( ACB_Pairing_Manager::get_api_key_secret( 42 ) ), 'delete_api_key_secret() removes the stored value' );

// rotate_key() / revoke_api_key() outcome check (AC-S2: unchanged).
$GLOBALS['wpdb']->customers[42] = array( 'id' => 42, 'api_key_hash' => '', 'status' => 'active' );
$rotated = ACB_Pairing_Manager::rotate_key( 42 );
acb_assert( is_string( $rotated ) && strlen( $rotated ) === 64, 'rotate_key() still returns a 64-char hex API key (unchanged behavior)' );
$after_rotate = ACB_Pairing_Manager::get_api_key_secret( 42 );
acb_assert( $after_rotate === $rotated, 'rotate_key() result is retrievable via get_api_key_secret() (unchanged behavior)' );
$revoked = ACB_Pairing_Manager::revoke_api_key( 42 );
acb_assert( $revoked === true, 'revoke_api_key() still returns true (unchanged behavior)' );
acb_assert( $GLOBALS['wpdb']->customers[42]['status'] === 'disconnected', 'revoke_api_key() still sets status=disconnected (unchanged behavior)' );
acb_assert( is_wp_error( ACB_Pairing_Manager::get_api_key_secret( 42 ) ), 'revoke_api_key() still clears the stored secret (unchanged behavior)' );

// ------------------------------------------------------------------
// Group 3: AC-S1 migration, exercised through the real plugin singleton
// (autonomous-content-bot.php sanitize_settings()/render_api_key_field(),
// not a reimplementation).
// ------------------------------------------------------------------

$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks'] = array();

// Seed a pre-existing install with a legacy plaintext provider key,
// BEFORE the plugin singleton is constructed (constructor caches
// $this->options from get_option()).
$legacy_settings = array(
    'openai_api_key'    => 'legacyplaintext-key-789',
    'anthropic_api_key' => '',
    'google_api_key'    => '',
    'image_api_key'     => '',
    'pexels_api_key'    => '',
    'unsplash_api_key'  => '',
    'llm_provider'      => 'openai',
);
update_option( 'acb_settings', $legacy_settings );

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // constructs the singleton (acb_init())

$plugin = Autonomous_Content_Bot::get_instance();

ob_start();
$plugin->render_api_key_field( array( 'key' => 'openai_api_key', 'provider' => 'openai' ) );
$rendered = ob_get_clean();
acb_assert( strpos( $rendered, 'value="legacyplaintext-key-789"' ) !== false, 'render_api_key_field() displays the legacy plaintext value correctly for editing (migration read path, AC-S1)' );
acb_assert( strpos( $rendered, ACB_Crypto_Helper::VERSION_PREFIX ) === false, 'render_api_key_field() never displays raw ciphertext to the operator' );

// Simulate the settings-page round trip: the browser posts back exactly
// what was displayed (existing plugin behavior, unrelated to this
// slice) — sanitize_settings() must now encrypt it on this save.
$post_input = array(
    'openai_api_key'    => 'legacyplaintext-key-789',
    'anthropic_api_key' => '',
    'google_api_key'    => '',
    'image_api_key'     => '',
    'pexels_api_key'    => '',
    'unsplash_api_key'  => '',
    'llm_provider'      => 'openai',
    'images_per_post'   => 3,
    'cron_frequency'    => 'daily',
    'post_type'         => 'post',
    'content_language'  => 'en',
    'log_level'         => 'info',
    'schema_type'       => 'Article',
);
$sanitized = $plugin->sanitize_settings( $post_input );

acb_assert( strpos( (string) $sanitized['openai_api_key'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanitize_settings() re-saves the legacy value encrypted on the next settings save (AC-S1 migration-on-write)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $sanitized['openai_api_key'] ) === 'legacyplaintext-key-789', 'the newly-encrypted stored value still decrypts to the original key' );
acb_assert( $sanitized['anthropic_api_key'] === '', 'an empty provider key field sanitizes to \'\' (never encrypted into a bogus ciphertext of an empty string)' );

// A brand-new key entered for the first time is also encrypted, never
// stored in plaintext.
$post_input['anthropic_api_key'] = 'brandnew-provider-key-001';
$sanitized2 = $plugin->sanitize_settings( $post_input );
acb_assert( strpos( (string) $sanitized2['anthropic_api_key'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'a newly-entered provider key is stored encrypted, never plaintext (AC-S1)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $sanitized2['anthropic_api_key'] ) === 'brandnew-provider-key-001', 'the newly-encrypted new key decrypts correctly' );

// ------------------------------------------------------------------
// Group 4: decrypt-on-use — ACB_LLM_Client picks up the real decrypted
// key (verified via reflection so a raw-ciphertext pass-through cannot
// masquerade as success).
// ------------------------------------------------------------------

$options_with_encrypted_key = array(
    'llm_provider'      => 'openai',
    'openai_api_key'    => $sanitized2['openai_api_key'], // versioned ciphertext
    'anthropic_api_key' => $sanitized2['anthropic_api_key'], // versioned ciphertext
    'google_api_key'    => '',
    'image_api_key'     => '',
);

$llm_client = new ACB_LLM_Client( $options_with_encrypted_key );
$openai_provider = $llm_client->get_provider( 'openai' );
$ref = new ReflectionProperty( $openai_provider, 'api_key' );
$ref->setAccessible( true );
$actual_openai_key = $ref->getValue( $openai_provider );
acb_assert( $actual_openai_key === 'legacyplaintext-key-789', 'ACB_LLM_Client decrypts the stored ciphertext before calling set_api_key() (decrypt-on-use, AC-S1) — provider holds the real plaintext key, not the ciphertext blob' );

$anthropic_provider = $llm_client->get_provider( 'anthropic' );
$ref2 = new ReflectionProperty( $anthropic_provider, 'api_key' );
$ref2->setAccessible( true );
acb_assert( $ref2->getValue( $anthropic_provider ) === 'brandnew-provider-key-001', 'ACB_LLM_Client decrypts the anthropic key too (decrypt-on-use covers every provider registered in register_providers())' );

// A raw plaintext key passed straight through (e.g. the onboarding
// wizard's connection-test path, which never touches storage) must also
// still work unchanged, since decrypt_or_plaintext() falls through
// unprefixed values as-is.
$test_options = array( 'llm_provider' => 'openai', 'openai_api_key' => 'rawtest-key-during-onboarding', 'anthropic_api_key' => '', 'google_api_key' => '' );
$test_llm_client = new ACB_LLM_Client( $test_options );
$test_provider = $test_llm_client->get_provider( 'openai' );
$ref3 = new ReflectionProperty( $test_provider, 'api_key' );
$ref3->setAccessible( true );
acb_assert( $ref3->getValue( $test_provider ) === 'rawtest-key-during-onboarding', 'a raw plaintext key never persisted to storage (e.g. onboarding wizard connection test) still works unchanged (fallback classification, no false-positive re-encryption or corruption)' );

// ------------------------------------------------------------------
// Group 5: onboarding wizard write/display path (independent
// verification finding — this second write path to the same
// acb_settings option originally bypassed sanitize_settings()'s
// encryption entirely; fixed post-verification to reuse
// ACB_Crypto_Helper directly).
// ------------------------------------------------------------------

// ACB_Onboarding_Wizard was already loaded by autonomous-content-bot.php's
// load_dependencies() during the Group 3 bootstrap above — do not
// require it again (would fatal on class redeclaration).

$GLOBALS['acb_test_options'] = array( 'acb_settings' => array() );
$GLOBALS['acb_test_current_user_can'] = true;
$GLOBALS['acb_test_valid_nonce'] = 'test-valid-nonce';

$wizard = ACB_Onboarding_Wizard::instance();

$_POST = array(
    'nonce'             => 'test-valid-nonce',
    'step'              => 3,
    'openai_api_key'    => 'wizard-entered-key-321',
    'anthropic_api_key' => '',
    'google_api_key'    => '',
);

try {
    $wizard->ajax_save_step();
    acb_assert( false, 'ajax_save_step() must call wp_send_json_success/error (unreachable if it did)' );
} catch ( ACB_Test_WP_Send_Json_Exception $e ) {
    acb_assert( $e->success === true, 'ajax_save_step() reports success for a valid step-3 submission' );
}

$stored_settings = get_option( 'acb_settings', array() );
acb_assert( strpos( (string) $stored_settings['openai_api_key'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'ajax_save_step() (the onboarding-wizard write path) now encrypts the provider key before storing it, matching sanitize_settings() — independent verification finding fixed' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $stored_settings['openai_api_key'] ) === 'wizard-entered-key-321', 'the wizard-stored ciphertext decrypts back to the key the operator entered' );
acb_assert( strpos( (string) $stored_settings['openai_api_key'], 'wizard-entered-key-321' ) === false, 'the wizard-stored option value is not plaintext' );

// The wizard's own step-3 redisplay (e.g. navigating back) must decrypt
// for editing, not show raw ciphertext or lose the value.
$render_method = new ReflectionMethod( 'ACB_Onboarding_Wizard', 'render_step_api_keys' );
$render_method->setAccessible( true );
ob_start();
$render_method->invoke( $wizard, $stored_settings );
$wizard_rendered = ob_get_clean();
acb_assert( strpos( $wizard_rendered, 'value="wizard-entered-key-321"' ) !== false, 'the wizard step-3 form redisplays the decrypted key for editing, not the ciphertext' );
acb_assert( strpos( $wizard_rendered, ACB_Crypto_Helper::VERSION_PREFIX ) === false, 'the wizard step-3 form never displays raw ciphertext to the operator' );

// Cross-path consistency: a key entered via the wizard is immediately
// usable by ACB_LLM_Client the same as a key entered via the main
// Settings page (same decrypt-on-use choke point).
$wizard_llm_client = new ACB_LLM_Client( array( 'llm_provider' => 'openai', 'openai_api_key' => $stored_settings['openai_api_key'], 'anthropic_api_key' => '', 'google_api_key' => '' ) );
$wizard_provider = $wizard_llm_client->get_provider( 'openai' );
$ref4 = new ReflectionProperty( $wizard_provider, 'api_key' );
$ref4->setAccessible( true );
acb_assert( $ref4->getValue( $wizard_provider ) === 'wizard-entered-key-321', 'a provider key entered through the onboarding wizard is correctly decrypted at the same ACB_LLM_Client choke point used by the main Settings page' );

$_POST = array();

acb_test_finish( 'fixture-sec1-crypto' );

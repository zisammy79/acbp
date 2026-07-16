<?php
/**
 * Fixture: ACBP-JOURNEY1 issue 1 -- Anthropic + Gemini connection
 * failures (wizard "Test" button and the Settings/Cockpit "Test
 * Provider" path).
 *
 * Covers, all against a STUBBED HTTP layer (tests/stubs/wp-stubs.php's
 * wp_remote_post()/wp_remote_get() -- no real network call, no real
 * provider key):
 *  - The real, director-grounded bug: ajax_test_api() used to read
 *    $result['error'] from test_connection()'s return array, but the
 *    provider layer only ever sets 'message'. On failure this silently
 *    discarded the real, clear, provider-named reason in favor of a
 *    generic fallback string on every single failure. Proven here via a
 *    stubbed 401 (Anthropic) and a stubbed 404 (Google) each producing
 *    the REAL provider-named message, not the generic fallback.
 *  - Decrypt-before-use: a SEC1-3-encrypted stored key
 *    (ACB_Crypto_Helper::encrypt_or_empty()) is usable by
 *    ACB_LLM_Client exactly like a raw plaintext key from the wizard's
 *    own connection-test path (register_providers() decrypts via
 *    decrypt_or_plaintext() either way) -- verified via reflection on
 *    the provider's protected $api_key, so a pass-through of raw
 *    ciphertext cannot masquerade as success.
 *  - Success path: a stubbed 200 with a valid provider response body
 *    reports success=true with a provider-named success message.
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks'] = array();

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // constructs the singleton (acb_init())

$wizard = ACB_Onboarding_Wizard::instance();

function acbp_test_call_ajax_test_api( ACB_Onboarding_Wizard $wizard, string $provider, string $api_key ) {
    $GLOBALS['acb_test_current_user_can'] = true;
    $GLOBALS['acb_test_valid_nonce'] = 'test-valid-nonce';
    $_POST = array(
        'nonce'    => 'test-valid-nonce',
        'provider' => $provider,
        'api_key'  => $api_key,
    );
    try {
        $wizard->ajax_test_api();
        acb_assert( false, 'ajax_test_api() must always call wp_send_json_success/error (unreachable if it did)' );
        return null;
    } catch ( ACB_Test_WP_Send_Json_Exception $e ) {
        $_POST = array();
        return $e;
    }
}

// ------------------------------------------------------------------
// Failure path: Anthropic, stubbed 401.
// ------------------------------------------------------------------

$GLOBALS['acb_test_http_stub'] = array(
    'api.anthropic.com' => array(
        'status' => 401,
        'body'   => wp_json_encode( array( 'error' => array( 'type' => 'authentication_error', 'message' => 'invalid x-api-key' ) ) ),
    ),
);

$e = acbp_test_call_ajax_test_api( $wizard, 'anthropic', 'test-anthropic-invalid-key' );
acb_assert( $e->success === false, 'a stubbed 401 from Anthropic reports failure' );
acb_assert( strpos( $e->data['message'], 'Anthropic' ) !== false, 'the failure message names the provider (Anthropic), not a generic string (AC-1)' );
acb_assert( strpos( $e->data['message'], 'invalid x-api-key' ) !== false, 'the failure message carries the real underlying reason from the stubbed response, not the generic "Connection failed." fallback -- this is the exact bug: ajax_test_api() previously read $result[\'error\'] (never set) instead of $result[\'message\']' );
acb_assert( $e->data['message'] !== 'Connection failed.', 'the generic fallback string is not what gets surfaced when the provider layer supplied a real reason' );

// ------------------------------------------------------------------
// Failure path: Google, stubbed 404 (model not found -- the
// director-grounded "stale model ID" failure shape).
// ------------------------------------------------------------------

$GLOBALS['acb_test_http_stub'] = array(
    'generativelanguage.googleapis.com' => array(
        'status' => 404,
        'body'   => wp_json_encode( array( 'error' => array( 'message' => 'models/gemini-old-deprecated-model is not found for API version v1beta' ) ) ),
    ),
);

$e = acbp_test_call_ajax_test_api( $wizard, 'google', 'AIzaTestInvalidKey1234567890' );
acb_assert( $e->success === false, 'a stubbed 404 from Google AI reports failure' );
acb_assert( strpos( $e->data['message'], 'Google' ) !== false, 'the failure message names the provider (Google AI), not a generic string (AC-1)' );
acb_assert( strpos( $e->data['message'], 'is not found' ) !== false, 'the failure message carries the real underlying reason from the stubbed 404 response' );

// ------------------------------------------------------------------
// Success path: Anthropic, stubbed 200.
// ------------------------------------------------------------------

$GLOBALS['acb_test_http_stub'] = array(
    'api.anthropic.com' => array(
        'status' => 200,
        'body'   => wp_json_encode( array(
            'content' => array( array( 'type' => 'text', 'text' => 'Hello' ) ),
            'model'   => 'claude-haiku-4-5-20251001',
            'usage'   => array( 'input_tokens' => 12, 'output_tokens' => 1 ),
            'stop_reason' => 'end_turn',
        ) ),
    ),
);

$e = acbp_test_call_ajax_test_api( $wizard, 'anthropic', 'test-anthropic-valid-key' );
acb_assert( $e->success === true, 'a stubbed 200 from Anthropic reports success (AC-1)' );
acb_assert( strpos( $e->data['message'], 'Anthropic' ) !== false, 'the success message names the provider' );

// ------------------------------------------------------------------
// Decrypt-before-use: a SEC1-3-encrypted stored key is used correctly
// by ACB_LLM_Client, exactly like the Settings/Cockpit "Test Provider"
// path (ajax_test_provider() in class-acb-content-cockpit.php) does.
// ------------------------------------------------------------------

$plain_key = 'test-anthropic-real-secret-0123456789';
$encrypted_settings = array(
    'llm_provider'      => 'anthropic',
    'anthropic_api_key' => ACB_Crypto_Helper::encrypt_or_empty( $plain_key ),
);
acb_assert( strpos( $encrypted_settings['anthropic_api_key'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'the settings fixture actually stores an encrypted (enc:v1:-prefixed) value, not plaintext, so this is a real decrypt-before-use test' );

$client = new ACB_LLM_Client( $encrypted_settings );
$provider_obj = $client->get_provider( 'anthropic' );
$key_prop = new ReflectionProperty( 'ACB_Base_LLM_Provider', 'api_key' );
$key_prop->setAccessible( true );
acb_assert( $key_prop->getValue( $provider_obj ) === $plain_key, 'ACB_LLM_Client decrypts a stored SEC1-3-encrypted key before handing it to the provider (decrypt-before-use holds at the connection-test choke point)' );
acb_assert( $provider_obj->is_configured() === true, 'the provider reports configured once the decrypted key is set' );

acb_test_finish( 'fixture-journey1-connection-test' );

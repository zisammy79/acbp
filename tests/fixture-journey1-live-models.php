<?php
/**
 * Fixture: ACBP-JOURNEY1 issue 2 -- load models from the connected
 * providers (live /models fetch after a successful connection, with a
 * documented static fallback).
 *
 * Covers, all against a STUBBED HTTP layer (no real network call, no
 * real provider key):
 *  - AC-2 (fetch shape): fetch_available_models() correctly parses each
 *    provider's real /models response shape (Anthropic
 *    { data: [{id, display_name}] }, Google { models: [{name,
 *    displayName, supportedGenerationMethods}] } with the "models/"
 *    prefix stripped and non-generateContent entries excluded, OpenAI
 *    { data: [{id}] } with non-chat model ids filtered out).
 *  - AC-2 (wiring): ajax_test_api() on a stubbed-200 success caches the
 *    live-fetched list in a transient scoped to provider + exact key;
 *    get_configured_providers_with_models() then serves that live list
 *    (models_source = 'live') instead of the static catalog.
 *  - AC-2 (documented static fallback): with no cached live list (fetch
 *    never ran, or failed), get_configured_providers_with_models()
 *    falls back to each provider class's static catalog
 *    (models_source = 'static'), and never returns an empty model set
 *    for a configured provider.
 *  - Live list is split into power/speed buckets by the documented
 *    naming heuristic (mini/flash/haiku/nano/lite/turbo => speed).
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks'] = array();

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' );

$wizard = ACB_Onboarding_Wizard::instance();
$get_models_method = new ReflectionMethod( 'ACB_Onboarding_Wizard', 'get_configured_providers_with_models' );
$get_models_method->setAccessible( true );

// ------------------------------------------------------------------
// fetch_available_models() response-shape parsing, per provider.
// ------------------------------------------------------------------

$GLOBALS['acb_test_http_stub'] = array(
    'api.anthropic.com' => array(
        'status' => 200,
        'body'   => wp_json_encode( array(
            'data' => array(
                array( 'id' => 'claude-sonnet-4-5-20250929', 'display_name' => 'Claude Sonnet 4.5', 'type' => 'model' ),
                array( 'id' => 'claude-haiku-4-5-20251001', 'display_name' => 'Claude Haiku 4.5', 'type' => 'model' ),
            ),
            'has_more' => false,
        ) ),
    ),
);
$anthropic = new ACB_Anthropic_Client();
$anthropic->set_api_key( 'test-anthropic-key' );
$result = $anthropic->fetch_available_models();
acb_assert( $result['success'] === true, 'Anthropic fetch_available_models() succeeds against a stubbed 200 with the real /v1/models shape' );
acb_assert( $result['models']['claude-sonnet-4-5-20250929'] === 'Claude Sonnet 4.5', 'Anthropic model id => display_name parsed correctly from data[].id / data[].display_name' );
acb_assert( count( $result['models'] ) === 2, 'both Anthropic models in the stubbed list are returned' );

$GLOBALS['acb_test_http_stub'] = array(
    'generativelanguage.googleapis.com' => array(
        'status' => 200,
        'body'   => wp_json_encode( array(
            'models' => array(
                array( 'name' => 'models/gemini-2.5-pro', 'displayName' => 'Gemini 2.5 Pro', 'supportedGenerationMethods' => array( 'generateContent' ) ),
                array( 'name' => 'models/gemini-2.5-flash', 'displayName' => 'Gemini 2.5 Flash', 'supportedGenerationMethods' => array( 'generateContent' ) ),
                array( 'name' => 'models/embedding-001', 'displayName' => 'Embedding 001', 'supportedGenerationMethods' => array( 'embedContent' ) ),
            ),
        ) ),
    ),
);
$google = new ACB_Google_Client();
$google->set_api_key( 'test-google-key' );
$result = $google->fetch_available_models();
acb_assert( $result['success'] === true, 'Google fetch_available_models() succeeds against a stubbed 200 with the real /v1beta/models shape' );
acb_assert( array_key_exists( 'gemini-2.5-pro', $result['models'] ), 'the leading "models/" prefix is stripped from the Google model id' );
acb_assert( $result['models']['gemini-2.5-pro'] === 'Gemini 2.5 Pro', 'Google model id => displayName parsed correctly' );
acb_assert( ! array_key_exists( 'embedding-001', $result['models'] ), 'a Google model that does not support generateContent (embedding-001) is excluded -- this provider only ever calls generateContent' );

$GLOBALS['acb_test_http_stub'] = array(
    'api.openai.com' => array(
        'status' => 200,
        'body'   => wp_json_encode( array(
            'object' => 'list',
            'data'   => array(
                array( 'id' => 'gpt-4.1', 'object' => 'model' ),
                array( 'id' => 'gpt-4.1-mini', 'object' => 'model' ),
                array( 'id' => 'text-embedding-3-large', 'object' => 'model' ),
                array( 'id' => 'whisper-1', 'object' => 'model' ),
                array( 'id' => 'dall-e-3', 'object' => 'model' ),
            ),
        ) ),
    ),
);
$openai = new ACB_OpenAI_Client();
$openai->set_api_key( 'test-openai-key' );
$result = $openai->fetch_available_models();
acb_assert( $result['success'] === true, 'OpenAI fetch_available_models() succeeds against a stubbed 200 with the real /v1/models shape' );
acb_assert( array_key_exists( 'gpt-4.1', $result['models'] ) && array_key_exists( 'gpt-4.1-mini', $result['models'] ), 'chat-capable OpenAI model ids are kept' );
acb_assert( ! array_key_exists( 'text-embedding-3-large', $result['models'] ) && ! array_key_exists( 'whisper-1', $result['models'] ) && ! array_key_exists( 'dall-e-3', $result['models'] ), 'non-chat OpenAI model ids (embeddings/whisper/dall-e) are filtered out -- this provider only ever calls chat completions' );

// ------------------------------------------------------------------
// Failure shape: a stubbed 401 is a clean failure, not a fatal error.
// ------------------------------------------------------------------

$GLOBALS['acb_test_http_stub'] = array(
    'api.anthropic.com' => array( 'status' => 401, 'body' => wp_json_encode( array( 'error' => array( 'message' => 'invalid x-api-key' ) ) ) ),
);
$anthropic_bad = new ACB_Anthropic_Client();
$anthropic_bad->set_api_key( 'test-anthropic-bad-key' );
$result = $anthropic_bad->fetch_available_models();
acb_assert( $result['success'] === false, 'a stubbed 401 model-list fetch reports failure cleanly (no fatal, no exception escapes)' );
acb_assert( $result['models'] === array(), 'a failed fetch returns an empty model array, never a partial/garbage one' );

// ------------------------------------------------------------------
// End-to-end wiring: ajax_test_api() success caches the live list;
// get_configured_providers_with_models() then serves it.
// ------------------------------------------------------------------

$GLOBALS['acb_test_http_stub'] = array(
    'api.anthropic.com' => array(
        'status' => 200,
        'body'   => wp_json_encode( array(
            'content' => array( array( 'type' => 'text', 'text' => 'Hello' ) ),
            'model'   => 'claude-haiku-4-5-20251001',
            'usage'   => array( 'input_tokens' => 5, 'output_tokens' => 1 ),
            'stop_reason' => 'end_turn',
        ) ),
    ),
);

// The connection-test probe (test_connection()) hits the /v1/messages
// endpoint; fetch_live_models() then hits /v1/models. Route both
// through the same stub by matching on host only (both URLs contain
// "api.anthropic.com"), returning the /v1/messages-shaped body for the
// probe and a /v1/models-shaped body for the listing call, via a
// callable stub that dispatches on the URL path.
$GLOBALS['acb_test_http_stub'] = function ( $url, $args, $method ) {
    if ( strpos( $url, '/v1/models' ) !== false ) {
        return array(
            'status' => 200,
            'body'   => wp_json_encode( array(
                'data' => array(
                    array( 'id' => 'claude-sonnet-4-5-20250929', 'display_name' => 'Claude Sonnet 4.5', 'type' => 'model' ),
                    array( 'id' => 'claude-haiku-4-5-20251001', 'display_name' => 'Claude Haiku 4.5', 'type' => 'model' ),
                ),
            ) ),
        );
    }
    return array(
        'status' => 200,
        'body'   => wp_json_encode( array(
            'content' => array( array( 'type' => 'text', 'text' => 'Hello' ) ),
            'model'   => 'claude-haiku-4-5-20251001',
            'usage'   => array( 'input_tokens' => 5, 'output_tokens' => 1 ),
            'stop_reason' => 'end_turn',
        ) ),
    );
};

$GLOBALS['acb_test_current_user_can'] = true;
$GLOBALS['acb_test_valid_nonce'] = 'test-valid-nonce';
$_POST = array( 'nonce' => 'test-valid-nonce', 'provider' => 'anthropic', 'api_key' => 'test-anthropic-live-key' );
try {
    $wizard->ajax_test_api();
} catch ( ACB_Test_WP_Send_Json_Exception $e ) {
    acb_assert( $e->success === true, 'the end-to-end wiring test connection itself succeeds (precondition)' );
}
$_POST = array();

// Now the stored (encrypted) settings for this exact key should serve
// the live-fetched list, not the static catalog.
$stored_settings = array(
    'anthropic_api_key' => ACB_Crypto_Helper::encrypt_or_empty( 'test-anthropic-live-key' ),
);
$providers = $get_models_method->invoke( $wizard, $stored_settings );
acb_assert( isset( $providers['anthropic'] ), 'anthropic is reported as a configured provider' );
acb_assert( ( $providers['anthropic']['models_source'] ?? null ) === 'live', 'AC-2: after a successful connection test, the Models step serves the live-fetched list (models_source = live), not the static catalog' );
acb_assert(
    array_key_exists( 'claude-sonnet-4-5-20250929', $providers['anthropic']['power_models'] )
    || array_key_exists( 'claude-sonnet-4-5-20250929', $providers['anthropic']['speed_models'] ),
    'the live-fetched Sonnet 4.5 model is present in one of the two buckets'
);
acb_assert( array_key_exists( 'claude-haiku-4-5-20251001', $providers['anthropic']['speed_models'] ), 'the live-fetched Haiku model (name contains "haiku") is classified into the speed bucket by the naming heuristic' );

// ------------------------------------------------------------------
// Documented static fallback: a DIFFERENT key for the same provider
// (never tested, no cached live list) still gets a non-empty catalog,
// sourced from the static fallback.
// ------------------------------------------------------------------

$untested_settings = array(
    'anthropic_api_key' => ACB_Crypto_Helper::encrypt_or_empty( 'test-anthropic-never-tested-key' ),
);
$providers2 = $get_models_method->invoke( $wizard, $untested_settings );
acb_assert( ( $providers2['anthropic']['models_source'] ?? null ) === 'static', 'AC-2: a configured-but-never-tested key falls back to the documented static catalog (models_source = static)' );
acb_assert( ! empty( $providers2['anthropic']['power_models'] ) && ! empty( $providers2['anthropic']['speed_models'] ), 'the static fallback is never empty for a configured provider' );

acb_test_finish( 'fixture-journey1-live-models' );

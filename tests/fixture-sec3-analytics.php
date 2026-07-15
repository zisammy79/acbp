<?php
/**
 * Fixture: ACBP-SEC3 -- ga_credentials_json (GCP service-account JSON)
 * encryption at rest, dedicated display callback, and decrypt-on-use at
 * ACB_Analytics_Agent's real consumption choke point.
 *
 * No existing test fixture covered ACB_Analytics_Agent before ACBP-SEC3
 * (confirmed via grep, recorded in BUILD_REPORT.md) -- this fixture
 * establishes the baseline and proves the fix simultaneously, same
 * situation ACBP-SEC1/SEC2 faced for their previously-uncovered classes.
 *
 * Covers:
 *  - AC-S16: sanitize_settings() encrypts ga_credentials_json at rest via
 *    the real plugin singleton, round-tripping through the same
 *    ACB_Crypto_Helper versioned envelope as every prior slice. An empty
 *    field sanitizes to '' (never a bogus ciphertext of an empty string).
 *  - AC-S17: a legacy plaintext value already present is displayed
 *    correctly via the new render_ga_credentials_field() callback and is
 *    transparently re-saved encrypted on the next settings save.
 *  - AC-S18: render_textarea_field() itself is provably untouched -- it
 *    still echoes the raw stored value with zero decrypt call, proven by
 *    feeding it the same encrypted ga_credentials_json value and
 *    confirming the ciphertext (not the plaintext) is what comes out --
 *    and competitor_urls (its actual non-secret user) keeps working
 *    exactly as before, plain, no encryption ever applied to it.
 *  - AC-S19: ACB_Analytics_Agent::get_access_token() (private) decrypts
 *    ga_credentials_json before json_decode()-ing it, verified via
 *    ReflectionMethod (the harness's existing precedent for invoking a
 *    private method directly, see fixture-sec1-crypto.php's
 *    render_step_api_keys() coverage) rather than weakening the method's
 *    visibility for testability (INTAKE.md stop condition). A raw-
 *    ciphertext pass-through cannot masquerade as success here: the
 *    undecrypted base64 ciphertext blob is not valid JSON, so
 *    json_decode() would fail and the method would throw -- decrypting
 *    first is what allows the valid-JSON path (and therefore the
 *    cache-hit early return exercised below, which avoids requiring a
 *    wp_remote_post() stub this harness has never had, same judgment call
 *    ACBP-SEC2's BUILD_REPORT.md documented for its own real-HTTP-call
 *    choke point) to be reached at all.
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

// ------------------------------------------------------------------
// Group 1 (AC-S16): round-trip encryption via the real sanitize_settings()
// method on the plugin singleton.
// ------------------------------------------------------------------

$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks'] = array();

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // constructs the singleton (acb_init())

$plugin = Autonomous_Content_Bot::get_instance();

$plain_ga_credentials = '{"type":"service_account","client_email":"bot@project.iam.gserviceaccount.com","private_key":"-----BEGIN PRIVATE KEY-----\nFAKEKEYDATA\n-----END PRIVATE KEY-----\n","project_id":"acbp-test-project"}';

$post_input = array(
    'llm_provider'      => 'openai',
    'openai_api_key'    => '',
    'anthropic_api_key' => '',
    'google_api_key'    => '',
    'image_api_key'     => '',
    'pexels_api_key'    => '',
    'unsplash_api_key'  => '',
    'images_per_post'   => 3,
    'cron_frequency'    => 'daily',
    'post_type'         => 'post',
    'content_language'  => 'English',
    'log_level'         => 'info',
    'schema_type'       => 'Article',
    // Non-secret sibling field on the same analytics section (AC-S22:
    // must round-trip unchanged, plain -- confirms this slice's fix is
    // scoped to ga_credentials_json only).
    'ga_property_id'    => '123456789',
    'ga_credentials_json' => $plain_ga_credentials,
);

$sanitized = $plugin->sanitize_settings( $post_input );

acb_assert(
    is_string( $sanitized['ga_credentials_json'] ) && strpos( $sanitized['ga_credentials_json'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0,
    'sanitize_settings() stores ga_credentials_json encrypted with the versioned envelope (AC-S16)'
);
acb_assert(
    strpos( $sanitized['ga_credentials_json'], 'FAKEKEYDATA' ) === false && strpos( $sanitized['ga_credentials_json'], 'client_email' ) === false,
    'the stored ciphertext for ga_credentials_json does not contain the plaintext JSON'
);
acb_assert(
    ACB_Crypto_Helper::decrypt_or_plaintext( $sanitized['ga_credentials_json'] ) === $plain_ga_credentials,
    'decrypt_or_plaintext(sanitize_settings(ga_credentials_json)) round-trips to the original JSON value (AC-S16)'
);
acb_assert(
    $sanitized['ga_property_id'] === '123456789' && strpos( (string) $sanitized['ga_property_id'], ACB_Crypto_Helper::VERSION_PREFIX ) !== 0,
    'ga_property_id (non-secret sibling field) stays plain, unencrypted (AC-S22)'
);

// An empty field sanitizes to '' (never encrypted into a bogus ciphertext
// of an empty string).
$post_input_empty = $post_input;
$post_input_empty['ga_credentials_json'] = '';
$sanitized_empty = $plugin->sanitize_settings( $post_input_empty );
acb_assert( $sanitized_empty['ga_credentials_json'] === '', 'an empty ga_credentials_json sanitizes to \'\' (AC-S16)' );

// ------------------------------------------------------------------
// Group 2 (AC-S17): legacy-plaintext migration -- display via the new
// dedicated render_ga_credentials_field() callback, then re-save encrypted
// on the next settings save. Same simulation technique as
// fixture-sec2-crypto.php Group 2: the plugin class cannot be
// re-bootstrapped in the same process (class redeclaration), so a
// legacy-plaintext install is simulated by writing directly into the
// already-constructed singleton's cached $options via ReflectionProperty.
// ------------------------------------------------------------------

$plain_legacy_credentials = '{"type":"service_account","client_email":"legacy@project.iam.gserviceaccount.com","private_key":"-----BEGIN PRIVATE KEY-----\nLEGACYKEYDATA\n-----END PRIVATE KEY-----\n","project_id":"acbp-legacy-project"}';

$options_ref = new ReflectionProperty( 'Autonomous_Content_Bot', 'options' );
$options_ref->setAccessible( true );
$current_options = $options_ref->getValue( $plugin );
$current_options['ga_credentials_json'] = $plain_legacy_credentials;
$options_ref->setValue( $plugin, $current_options );

ob_start();
$plugin->render_ga_credentials_field( array( 'key' => 'ga_credentials_json', 'rows' => 6 ) );
$rendered_ga = ob_get_clean();
acb_assert( strpos( $rendered_ga, $plain_legacy_credentials ) !== false, 'render_ga_credentials_field() displays a legacy plaintext ga_credentials_json value correctly for editing (AC-S17 migration read path)' );
acb_assert( strpos( $rendered_ga, ACB_Crypto_Helper::VERSION_PREFIX ) === false, 'render_ga_credentials_field() never displays raw ciphertext to the operator' );

// Simulate the settings-page round trip: the browser posts back exactly
// what was displayed -- sanitize_settings() must now encrypt it on this
// save (same migration-as-side-effect pattern as every prior slice).
$migration_post_input = $post_input;
$migration_post_input['ga_credentials_json'] = $plain_legacy_credentials;
$migrated = $plugin->sanitize_settings( $migration_post_input );

acb_assert( strpos( (string) $migrated['ga_credentials_json'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanitize_settings() re-saves the legacy ga_credentials_json value encrypted on the next settings save (AC-S17 migration-on-write)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $migrated['ga_credentials_json'] ) === $plain_legacy_credentials, 'the newly-encrypted ga_credentials_json still decrypts to the original legacy value' );

// ------------------------------------------------------------------
// Group 3 (AC-S18): render_textarea_field() itself is provably untouched
// -- it still has zero decrypt call and must not be confused for the new
// dedicated callback. Feeding it the currently-encrypted ga_credentials_json
// value proves it echoes the raw ciphertext (does NOT decrypt), and
// competitor_urls (its real non-secret user) keeps rendering plainly,
// completely unaffected by this slice.
// ------------------------------------------------------------------

$current_options['ga_credentials_json'] = $sanitized['ga_credentials_json']; // versioned ciphertext
$current_options['competitor_urls'] = "https://example.com/a\nhttps://example.com/b";
$options_ref->setValue( $plugin, $current_options );

ob_start();
$plugin->render_textarea_field( array( 'key' => 'ga_credentials_json', 'rows' => 6 ) );
$rendered_via_shared = ob_get_clean();
acb_assert( strpos( $rendered_via_shared, ACB_Crypto_Helper::VERSION_PREFIX ) !== false, 'render_textarea_field() (the shared, unmodified function) echoes the raw versioned-ciphertext value with zero decrypt call -- proves it was NOT changed to add decryption (AC-S18)' );

ob_start();
$plugin->render_textarea_field( array( 'key' => 'competitor_urls', 'rows' => 4 ) );
$rendered_competitor_urls = ob_get_clean();
acb_assert( strpos( $rendered_competitor_urls, 'https://example.com/a' ) !== false && strpos( $rendered_competitor_urls, 'https://example.com/b' ) !== false, 'competitor_urls (the non-secret sibling user of render_textarea_field()) keeps rendering plainly, completely unaffected by this slice (AC-S18/AC-S22)' );
acb_assert( strpos( $rendered_competitor_urls, ACB_Crypto_Helper::VERSION_PREFIX ) === false, 'competitor_urls was never encrypted -- no versioned-ciphertext prefix appears in its rendered value' );

// ------------------------------------------------------------------
// Group 4 (AC-S19): decrypt-on-use at ACB_Analytics_Agent::get_access_token()
// (private -- invoked via ReflectionMethod per INTAKE.md's stop condition,
// not by weakening the method's visibility).
// ------------------------------------------------------------------

// ACB_LLM_Client, ACB_Base_Agent, and ACB_Analytics_Agent (plus their own
// llm-providers dependencies) were already loaded by
// autonomous-content-bot.php's load_dependencies() during the Group 1
// bootstrap above -- do not require them again (would fatal on class
// redeclaration).

$llm_client = new ACB_LLM_Client( array( 'llm_provider' => 'openai', 'openai_api_key' => '', 'anthropic_api_key' => '', 'google_api_key' => '' ) );

function acb_sec3_call_get_access_token( ACB_Analytics_Agent $agent ) {
    $method = new ReflectionMethod( 'ACB_Analytics_Agent', 'get_access_token' );
    $method->setAccessible( true );
    return $method->invoke( $agent );
}

// Cache-hit strategy: get_access_token() checks a cached transient token
// *after* decrypting + json_decode()-ing the credentials but *before* ever
// calling wp_remote_post() (this harness has no wp_remote_* stub, same
// documented gap ACBP-SEC2's BUILD_REPORT.md recorded for its own
// real-HTTP-call choke point). Pre-seeding the transient means a
// successful return proves decrypt-then-valid-JSON was reached, without
// needing network stub infrastructure this slice does not add.
set_transient( 'acb_ga_access_token', 'cached-access-token-xyz', 3600 );

// Sanity: the credentials we are about to seed really are versioned
// ciphertext, not plaintext -- otherwise this test would pass even
// without decrypt-on-use.
acb_assert( strpos( $sanitized['ga_credentials_json'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanity: seeded ga_credentials_json is versioned ciphertext, not plaintext' );

$agent_encrypted = new ACB_Analytics_Agent( $llm_client, array(
    'ga_property_id'      => '123456789',
    'ga_credentials_json' => $sanitized['ga_credentials_json'],
) );
$token_from_ciphertext = acb_sec3_call_get_access_token( $agent_encrypted );
acb_assert( $token_from_ciphertext === 'cached-access-token-xyz', 'ACB_Analytics_Agent::get_access_token() decrypts ga_credentials_json before json_decode()-ing it (AC-S19) -- a raw-ciphertext pass-through cannot masquerade as success: undecrypted ciphertext is not valid JSON and would throw before ever reaching the cache-hit return proven here' );

// Legacy plaintext (not-yet-migrated install) is used correctly as-is.
$agent_legacy = new ACB_Analytics_Agent( $llm_client, array(
    'ga_property_id'      => '123456789',
    'ga_credentials_json' => $plain_legacy_credentials,
) );
$token_from_legacy = acb_sec3_call_get_access_token( $agent_legacy );
acb_assert( $token_from_legacy === 'cached-access-token-xyz', 'a legacy plaintext ga_credentials_json (not-yet-migrated install) is used correctly as-is at get_access_token() (AC-S17 decrypt-on-use side)' );

delete_transient( 'acb_ga_access_token' );

// Negative control proving the discriminating power claimed above: the
// raw ciphertext blob is genuinely not valid JSON on its own (this is
// exactly why an undecrypted pass-through would fail rather than silently
// succeed).
$raw_ciphertext = $sanitized['ga_credentials_json'];
json_decode( $raw_ciphertext, true );
acb_assert( json_last_error() !== JSON_ERROR_NONE, 'negative control: the raw versioned-ciphertext blob is not valid JSON on its own -- confirms a missing decrypt-on-use fix would make get_access_token() throw rather than silently succeed (AC-S19 discriminating power)' );

// Unset/empty credentials still throws "not configured" (unaffected
// pre-existing behavior, AC-S22).
$agent_empty = new ACB_Analytics_Agent( $llm_client, array( 'ga_property_id' => '123456789' ) );
try {
    acb_sec3_call_get_access_token( $agent_empty );
    acb_assert( false, 'get_access_token() must throw when ga_credentials_json is unset (unreachable if it did)' );
} catch ( Exception $e ) {
    acb_assert( strpos( $e->getMessage(), 'not configured' ) !== false, 'get_access_token() still throws "not configured" for an unset ga_credentials_json, unchanged pre-existing behavior (AC-S22)' );
}

// is_configured() (non-emptiness only, INTAKE.md non-scope) is unaffected
// -- both ciphertext and plaintext are non-empty strings either way.
$is_configured_method = new ReflectionMethod( 'ACB_Analytics_Agent', 'is_configured' );
$is_configured_method->setAccessible( true );
acb_assert( $is_configured_method->invoke( $agent_encrypted ) === true, 'is_configured() reports true against the still-encrypted ga_credentials_json value (non-emptiness check, unchanged -- AC-S22 non-scope)' );
acb_assert( $is_configured_method->invoke( $agent_empty ) === false, 'is_configured() correctly reports false when ga_credentials_json is missing (unchanged non-emptiness behavior)' );

acb_test_finish( 'fixture-sec3-analytics' );

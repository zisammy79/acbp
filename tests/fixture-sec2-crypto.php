<?php
/**
 * Fixture: ACBP-SEC2 remaining-plaintext-credential-fields encryption at
 * rest (the 7 fields registered via render_password_field(): 3 Google Ads
 * secrets + 4 social-provider secrets).
 *
 * Covers:
 *  - AC-S8: sanitize_settings() encrypts all 7 fields at rest, round trip
 *    via ACB_Crypto_Helper's versioned envelope, reusing ACBP-SEC1's
 *    encrypt_or_empty()/decrypt_or_plaintext() exactly (no new crypto
 *    design). An empty field sanitizes to '' (never a bogus ciphertext of
 *    an empty string).
 *  - AC-S9: legacy-plaintext migration-on-save, exercised through the real
 *    plugin singleton's public render_password_field()/sanitize_settings()
 *    methods (not a reimplementation), for a representative subset (one
 *    Google Ads field, one social field -- the underlying mechanism
 *    (render_password_field()/sanitize_settings()) is identical for all 7,
 *    already proven identical by AC-S8's round-trip coverage of every
 *    field individually, so per-field migration coverage would not
 *    exercise any additional code path).
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/security/class-acb-crypto-helper.php';

// ------------------------------------------------------------------
// Group 1: AC-S8 -- round-trip encryption for all 7 fields via the real
// sanitize_settings() method on the plugin singleton.
// ------------------------------------------------------------------

$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks'] = array();

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // constructs the singleton (acb_init())

$plugin = Autonomous_Content_Bot::get_instance();

$seven_fields = array(
    'google_ads_developer_token' => 'gadstoken-devtok-0001',
    'google_ads_client_secret'   => 'gadssecret-clisec-0002',
    'google_ads_refresh_token'   => 'gadsrefresh-reftok-0003',
    'twitter_api_secret'         => 'twsecret-apisec-0004',
    'twitter_access_secret'      => 'twsecret-accsec-0005',
    'linkedin_access_token'      => 'liaccesstoken-0006',
    'facebook_page_access_token' => 'fbpagetoken-0007',
);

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
    // Non-secret sibling fields (AC-S12: must round-trip unchanged, plain).
    'google_ads_customer_id'       => '1234567890',
    'google_ads_login_customer_id' => '',
    'google_ads_client_id'         => 'oauth-client-id-xyz',
    'twitter_api_key'              => 'twitter-api-key-plain',
    'twitter_access_token'         => 'twitter-access-token-plain',
    'linkedin_person_urn'          => 'urn:li:person:ABC123',
    'facebook_page_id'             => 'fb-page-id-999',
    'instagram_business_id'        => 'ig-business-id-888',
);
foreach ( $seven_fields as $key => $value ) {
    $post_input[ $key ] = $value;
}

$sanitized = $plugin->sanitize_settings( $post_input );

foreach ( $seven_fields as $key => $plaintext ) {
    acb_assert(
        is_string( $sanitized[ $key ] ) && strpos( $sanitized[ $key ], ACB_Crypto_Helper::VERSION_PREFIX ) === 0,
        "sanitize_settings() stores '$key' encrypted with the versioned envelope (AC-S8)"
    );
    acb_assert(
        strpos( $sanitized[ $key ], $plaintext ) === false,
        "the stored ciphertext for '$key' does not contain the plaintext value"
    );
    acb_assert(
        ACB_Crypto_Helper::decrypt_or_plaintext( $sanitized[ $key ] ) === $plaintext,
        "decrypt_or_plaintext(sanitize_settings('$key')) round-trips to the original value (AC-S8)"
    );
}

// An empty field sanitizes to '' (never encrypted into a bogus ciphertext
// of an empty string).
$post_input_empty = $post_input;
foreach ( array_keys( $seven_fields ) as $key ) {
    $post_input_empty[ $key ] = '';
}
$sanitized_empty = $plugin->sanitize_settings( $post_input_empty );
foreach ( array_keys( $seven_fields ) as $key ) {
    acb_assert( $sanitized_empty[ $key ] === '', "an empty '$key' sanitizes to '' (AC-S8)" );
}

// AC-S12: the 8 non-secret sibling identifier fields are untouched --
// still plain sanitize_text_field(), never encrypted.
$non_secret_expected = array(
    'google_ads_customer_id'       => '1234567890',
    'google_ads_login_customer_id' => '',
    'google_ads_client_id'         => 'oauth-client-id-xyz',
    'twitter_api_key'              => 'twitter-api-key-plain',
    'twitter_access_token'         => 'twitter-access-token-plain',
    'linkedin_person_urn'          => 'urn:li:person:ABC123',
    'facebook_page_id'             => 'fb-page-id-999',
    'instagram_business_id'        => 'ig-business-id-888',
);
foreach ( $non_secret_expected as $key => $expected ) {
    acb_assert(
        $sanitized[ $key ] === $expected && strpos( (string) $sanitized[ $key ], ACB_Crypto_Helper::VERSION_PREFIX ) !== 0,
        "non-secret sibling field '$key' stays plain, unencrypted (AC-S12)"
    );
}

// ------------------------------------------------------------------
// Group 2: AC-S9 -- legacy-plaintext migration-on-save, representative
// subset (one Google Ads field, one social field). render_password_field()
// reads $this->options, cached once at singleton construction; the plugin
// class cannot be re-bootstrapped in the same process (class
// redeclaration), so a legacy-plaintext install is simulated by writing
// directly into the already-constructed singleton's cached $options via
// ReflectionProperty -- equivalent to what get_option('acb_settings')
// would have returned for a pre-existing install with these values stored
// as plaintext.
// ------------------------------------------------------------------

$options_ref = new ReflectionProperty( 'Autonomous_Content_Bot', 'options' );
$options_ref->setAccessible( true );
$current_options = $options_ref->getValue( $plugin );
$current_options['google_ads_developer_token'] = 'legacyplaintext-gads-dev-tok';
$current_options['facebook_page_access_token'] = 'legacyplaintext-fb-page-tok';
$options_ref->setValue( $plugin, $current_options );

ob_start();
$plugin->render_password_field( array( 'key' => 'google_ads_developer_token' ) );
$rendered_gads = ob_get_clean();
acb_assert( strpos( $rendered_gads, 'value="legacyplaintext-gads-dev-tok"' ) !== false, 'render_password_field() displays a legacy plaintext Google Ads developer token correctly for editing (AC-S9 migration read path)' );
acb_assert( strpos( $rendered_gads, ACB_Crypto_Helper::VERSION_PREFIX ) === false, 'render_password_field() never displays raw ciphertext to the operator (google_ads_developer_token)' );

ob_start();
$plugin->render_password_field( array( 'key' => 'facebook_page_access_token' ) );
$rendered_fb = ob_get_clean();
acb_assert( strpos( $rendered_fb, 'value="legacyplaintext-fb-page-tok"' ) !== false, 'render_password_field() displays a legacy plaintext Facebook page access token correctly for editing (AC-S9 migration read path)' );
acb_assert( strpos( $rendered_fb, ACB_Crypto_Helper::VERSION_PREFIX ) === false, 'render_password_field() never displays raw ciphertext to the operator (facebook_page_access_token)' );

// Simulate the settings-page round trip: the browser posts back exactly
// what was displayed -- sanitize_settings() must now encrypt it on this
// save (same migration-as-side-effect pattern as ACBP-SEC1, AC-S9).
$migration_post_input = $post_input;
$migration_post_input['google_ads_developer_token'] = 'legacyplaintext-gads-dev-tok';
$migration_post_input['facebook_page_access_token'] = 'legacyplaintext-fb-page-tok';
$migrated = $plugin->sanitize_settings( $migration_post_input );

acb_assert( strpos( (string) $migrated['google_ads_developer_token'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanitize_settings() re-saves the legacy Google Ads developer token encrypted on the next settings save (AC-S9 migration-on-write)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $migrated['google_ads_developer_token'] ) === 'legacyplaintext-gads-dev-tok', 'the newly-encrypted Google Ads developer token still decrypts to the original legacy value' );
acb_assert( strpos( (string) $migrated['facebook_page_access_token'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanitize_settings() re-saves the legacy Facebook page access token encrypted on the next settings save (AC-S9 migration-on-write)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $migrated['facebook_page_access_token'] ) === 'legacyplaintext-fb-page-tok', 'the newly-encrypted Facebook page access token still decrypts to the original legacy value' );

// ------------------------------------------------------------------
// Group 3: AC-S11 -- confirm (in-process) the onboarding wizard has no
// awareness of any of these 7 field names, matching the build-time grep
// sweep recorded in BUILD_REPORT.md.
// ------------------------------------------------------------------

$wizard_source = file_get_contents( acb_repo_root() . '/includes/admin/class-acb-onboarding-wizard.php' );
$seven_field_names = array(
    'google_ads_developer_token',
    'google_ads_client_secret',
    'google_ads_refresh_token',
    'twitter_api_secret',
    'twitter_access_secret',
    'linkedin_access_token',
    'facebook_page_access_token',
);
$found_any = false;
foreach ( $seven_field_names as $field_name ) {
    if ( strpos( $wizard_source, $field_name ) !== false ) {
        $found_any = true;
    }
}
acb_assert( $found_any === false, 'the onboarding wizard source contains none of the 7 ACBP-SEC2 field names (AC-S11: no second write path)' );

acb_test_finish( 'fixture-sec2-crypto' );

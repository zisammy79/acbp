<?php
/**
 * Fixture: ACBP-SEC2 decrypt-on-use at ACB_Google_Ads_Client's real
 * consumption choke point.
 *
 * No existing test fixture covered this class before ACBP-SEC2 (confirmed
 * via grep, recorded in BUILD_REPORT.md) -- this fixture establishes the
 * baseline and proves the fix simultaneously, same situation ACBP-SEC1
 * faced for ACB_Pairing_Manager.
 *
 * Covers AC-S10: ACB_Google_Ads_Client::__construct() decrypts
 * google_ads_developer_token / google_ads_client_secret /
 * google_ads_refresh_token before storing them on $this->options, verified
 * via reflection on the constructed object's internal $options property (a
 * raw-ciphertext pass-through must not be able to masquerade as success).
 * The 5 non-secret sibling fields (customer_id, login_customer_id,
 * client_id, and the unrelated is_configured()/non-emptiness path) are
 * confirmed unaffected.
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/security/class-acb-crypto-helper.php';
require acb_repo_root() . '/includes/class-google-ads-client.php';

// ------------------------------------------------------------------
// Group 1: a versioned-ciphertext value (as sanitize_settings() now
// stores, ACBP-SEC2 AC-S8) is decrypted before the client uses it.
// ------------------------------------------------------------------

$plain_dev_token = 'gads-dev-token-real-plaintext';
$plain_client_secret = 'gads-client-secret-real-plaintext';
$plain_refresh_token = 'gads-refresh-token-real-plaintext';

$options_encrypted = array(
    'google_ads_developer_token'   => ACB_Crypto_Helper::encrypt_or_empty( $plain_dev_token ),
    'google_ads_customer_id'       => '1234567890',
    'google_ads_login_customer_id' => '',
    'google_ads_client_id'         => 'oauth-client-id-plain',
    'google_ads_client_secret'     => ACB_Crypto_Helper::encrypt_or_empty( $plain_client_secret ),
    'google_ads_refresh_token'     => ACB_Crypto_Helper::encrypt_or_empty( $plain_refresh_token ),
);

// Sanity: the options array we constructed actually holds ciphertext, not
// plaintext -- otherwise this test would pass even without decrypt-on-use.
acb_assert( strpos( $options_encrypted['google_ads_developer_token'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanity: seeded google_ads_developer_token is versioned ciphertext, not plaintext' );
acb_assert( strpos( $options_encrypted['google_ads_client_secret'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanity: seeded google_ads_client_secret is versioned ciphertext, not plaintext' );
acb_assert( strpos( $options_encrypted['google_ads_refresh_token'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanity: seeded google_ads_refresh_token is versioned ciphertext, not plaintext' );

$client = new ACB_Google_Ads_Client( $options_encrypted );

$ref = new ReflectionProperty( 'ACB_Google_Ads_Client', 'options' );
$ref->setAccessible( true );
$internal_options = $ref->getValue( $client );

acb_assert( $internal_options['google_ads_developer_token'] === $plain_dev_token, 'ACB_Google_Ads_Client::__construct() decrypts google_ads_developer_token before storing it internally (AC-S10) -- a raw-ciphertext pass-through does not masquerade as success' );
acb_assert( $internal_options['google_ads_client_secret'] === $plain_client_secret, 'ACB_Google_Ads_Client::__construct() decrypts google_ads_client_secret before storing it internally (AC-S10)' );
acb_assert( $internal_options['google_ads_refresh_token'] === $plain_refresh_token, 'ACB_Google_Ads_Client::__construct() decrypts google_ads_refresh_token before storing it internally (AC-S10)' );

// Non-secret sibling fields pass through completely unchanged (AC-S12).
acb_assert( $internal_options['google_ads_customer_id'] === '1234567890', 'google_ads_customer_id passes through ACB_Google_Ads_Client::__construct() unchanged (AC-S12)' );
acb_assert( $internal_options['google_ads_client_id'] === 'oauth-client-id-plain', 'google_ads_client_id passes through ACB_Google_Ads_Client::__construct() unchanged (AC-S12)' );

// is_configured() (non-emptiness only, INTAKE.md non-scope) still reports
// true against the decrypted-in-constructor internal state.
acb_assert( $client->is_configured() === true, 'is_configured() reports true once decrypted values are present internally (non-emptiness check, unchanged -- AC-S12 non-scope)' );

// ------------------------------------------------------------------
// Group 2: a legacy plaintext value (not-yet-migrated install) is used
// correctly as-is -- decrypt_or_plaintext() falls through unprefixed
// values unchanged (AC-S9 read-side of migration).
// ------------------------------------------------------------------

$options_legacy = array(
    'google_ads_developer_token'   => 'legacy-plain-dev-token',
    'google_ads_customer_id'       => '999',
    'google_ads_login_customer_id' => '',
    'google_ads_client_id'         => 'client-id',
    'google_ads_client_secret'     => 'legacy-plain-client-secret',
    'google_ads_refresh_token'     => 'legacy-plain-refresh-token',
);
$client_legacy = new ACB_Google_Ads_Client( $options_legacy );
$internal_legacy = $ref->getValue( $client_legacy );
acb_assert( $internal_legacy['google_ads_developer_token'] === 'legacy-plain-dev-token', 'a legacy plaintext google_ads_developer_token (not-yet-migrated install) is used correctly as-is (AC-S9)' );
acb_assert( $internal_legacy['google_ads_client_secret'] === 'legacy-plain-client-secret', 'a legacy plaintext google_ads_client_secret is used correctly as-is (AC-S9)' );
acb_assert( $internal_legacy['google_ads_refresh_token'] === 'legacy-plain-refresh-token', 'a legacy plaintext google_ads_refresh_token is used correctly as-is (AC-S9)' );

// ------------------------------------------------------------------
// Group 3: an empty/unset secret field does not error and stays empty.
// ------------------------------------------------------------------

$options_empty = array(
    'google_ads_customer_id' => '1234567890',
    'google_ads_client_id'   => 'client-id',
);
$client_empty = new ACB_Google_Ads_Client( $options_empty );
$internal_empty = $ref->getValue( $client_empty );
acb_assert( $internal_empty['google_ads_developer_token'] === '', 'an unset google_ads_developer_token decrypts/passes through as \'\' (no error)' );
acb_assert( $client_empty->is_configured() === false, 'is_configured() correctly reports false when secrets are missing (unchanged non-emptiness behavior)' );

acb_test_finish( 'fixture-sec2-google-ads' );

<?php
/**
 * Fixture: ACBP-SEC2 decrypt-on-use at
 * ACB_Social_Promotion_Agent::init_providers()'s real consumption choke
 * point.
 *
 * No existing test fixture covered this class before ACBP-SEC2 (confirmed
 * via grep, recorded in BUILD_REPORT.md) -- this fixture establishes the
 * baseline and proves the fix simultaneously, same situation ACBP-SEC1
 * faced for ACB_Pairing_Manager.
 *
 * Covers AC-S10: the 4 secret reads inside init_providers()
 * (twitter_api_secret, twitter_access_secret, linkedin_access_token,
 * facebook_page_access_token -- the last one read twice, once for the
 * Facebook provider and once for the Instagram provider, per the
 * product's existing design) are decrypted before being handed to each
 * provider's set_credentials(), verified via reflection on each
 * constructed provider object's private $credentials array (a
 * raw-ciphertext pass-through must not be able to masquerade as success).
 * The non-secret sibling fields (twitter_api_key, twitter_access_token,
 * linkedin_person_urn, facebook_page_id, instagram_business_id) are
 * confirmed unaffected.
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/security/class-acb-crypto-helper.php';

// ACB_Social_Promotion_Agent's constructor requires an ACB_LLM_Client
// instance (never called; only used to satisfy the type hint) and its
// own register_providers() instantiates the 3 LLM provider strategy
// classes, so those must be loaded too.
require acb_repo_root() . '/includes/llm-providers/interface-llm-provider.php';
require acb_repo_root() . '/includes/llm-providers/class-base-llm-provider.php';
require acb_repo_root() . '/includes/llm-providers/class-openai-client.php';
require acb_repo_root() . '/includes/llm-providers/class-anthropic-client.php';
require acb_repo_root() . '/includes/llm-providers/class-google-client.php';
require acb_repo_root() . '/includes/class-llm-client.php';
require acb_repo_root() . '/includes/class-content-state.php';
require acb_repo_root() . '/includes/class-base-agent.php';
require acb_repo_root() . '/includes/agents/class-social-promotion-agent.php';

$llm_client = new ACB_LLM_Client( array( 'llm_provider' => 'openai', 'openai_api_key' => '', 'anthropic_api_key' => '', 'google_api_key' => '' ) );

function acb_sec2_credentials_of( $provider ) {
    $ref = new ReflectionProperty( $provider, 'credentials' );
    $ref->setAccessible( true );
    return $ref->getValue( $provider );
}

function acb_sec2_providers_of( ACB_Social_Promotion_Agent $agent ) {
    $ref = new ReflectionProperty( 'ACB_Social_Promotion_Agent', 'providers' );
    $ref->setAccessible( true );
    return $ref->getValue( $agent );
}

// ------------------------------------------------------------------
// Group 1: versioned-ciphertext values (as sanitize_settings() now
// stores, ACBP-SEC2 AC-S8) are decrypted before being handed to each
// provider (AC-S10).
// ------------------------------------------------------------------

$plain_twitter_api_secret = 'tw-api-secret-real-plaintext';
$plain_twitter_access_secret = 'tw-access-secret-real-plaintext';
$plain_linkedin_token = 'li-access-token-real-plaintext';
$plain_facebook_token = 'fb-page-access-token-real-plaintext';

$options_encrypted = array(
    'enable_twitter_promotion'   => true,
    'twitter_api_key'            => 'twitter-api-key-plain',
    'twitter_api_secret'         => ACB_Crypto_Helper::encrypt_or_empty( $plain_twitter_api_secret ),
    'twitter_access_token'       => 'twitter-access-token-plain',
    'twitter_access_secret'      => ACB_Crypto_Helper::encrypt_or_empty( $plain_twitter_access_secret ),

    'enable_linkedin_promotion'  => true,
    'linkedin_access_token'      => ACB_Crypto_Helper::encrypt_or_empty( $plain_linkedin_token ),
    'linkedin_person_urn'        => 'urn:li:person:PLAIN123',

    'enable_facebook_promotion'  => true,
    'facebook_page_id'           => 'fb-page-id-plain',
    'facebook_page_access_token' => ACB_Crypto_Helper::encrypt_or_empty( $plain_facebook_token ),

    'enable_instagram_promotion' => true,
    'instagram_business_id'      => 'ig-business-id-plain',
);

// Sanity: the options array we constructed actually holds ciphertext, not
// plaintext -- otherwise this test would pass even without decrypt-on-use.
acb_assert( strpos( $options_encrypted['twitter_api_secret'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanity: seeded twitter_api_secret is versioned ciphertext, not plaintext' );
acb_assert( strpos( $options_encrypted['facebook_page_access_token'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanity: seeded facebook_page_access_token is versioned ciphertext, not plaintext' );

$agent = new ACB_Social_Promotion_Agent( $llm_client, $options_encrypted );
$providers = acb_sec2_providers_of( $agent );

acb_assert( isset( $providers['twitter'], $providers['linkedin'], $providers['facebook'], $providers['instagram'] ), 'all 4 providers are registered when their enable_* flags are set and credentials are configured' );

$twitter_creds = acb_sec2_credentials_of( $providers['twitter'] );
acb_assert( $twitter_creds['api_secret'] === $plain_twitter_api_secret, 'ACB_Social_Promotion_Agent::init_providers() decrypts twitter_api_secret before handing it to ACB_Twitter_Provider::set_credentials() (AC-S10) -- a raw-ciphertext pass-through does not masquerade as success' );
acb_assert( $twitter_creds['access_secret'] === $plain_twitter_access_secret, 'ACB_Social_Promotion_Agent::init_providers() decrypts twitter_access_secret before handing it to ACB_Twitter_Provider::set_credentials() (AC-S10)' );
acb_assert( $twitter_creds['api_key'] === 'twitter-api-key-plain', 'twitter_api_key (non-secret) passes through unchanged (AC-S12)' );
acb_assert( $twitter_creds['access_token'] === 'twitter-access-token-plain', 'twitter_access_token (non-secret) passes through unchanged (AC-S12)' );

$linkedin_creds = acb_sec2_credentials_of( $providers['linkedin'] );
acb_assert( $linkedin_creds['access_token'] === $plain_linkedin_token, 'ACB_Social_Promotion_Agent::init_providers() decrypts linkedin_access_token before handing it to ACB_LinkedIn_Provider::set_credentials() (AC-S10)' );
acb_assert( $linkedin_creds['person_urn'] === 'urn:li:person:PLAIN123', 'linkedin_person_urn (non-secret) passes through unchanged (AC-S12)' );

$facebook_creds = acb_sec2_credentials_of( $providers['facebook'] );
acb_assert( $facebook_creds['page_access_token'] === $plain_facebook_token, 'ACB_Social_Promotion_Agent::init_providers() decrypts facebook_page_access_token before handing it to ACB_Facebook_Provider::set_credentials() (AC-S10)' );
acb_assert( $facebook_creds['page_id'] === 'fb-page-id-plain', 'facebook_page_id (non-secret) passes through unchanged (AC-S12)' );

$instagram_creds = acb_sec2_credentials_of( $providers['instagram'] );
acb_assert( $instagram_creds['page_access_token'] === $plain_facebook_token, 'ACB_Social_Promotion_Agent::init_providers() decrypts the shared facebook_page_access_token before handing it to ACB_Instagram_Provider::set_credentials() too (AC-S10, second read of the same stored value)' );
acb_assert( $instagram_creds['ig_business_id'] === 'ig-business-id-plain', 'instagram_business_id (non-secret) passes through unchanged (AC-S12)' );

// ------------------------------------------------------------------
// Group 2: legacy plaintext values (not-yet-migrated install) are used
// correctly as-is -- decrypt_or_plaintext() falls through unprefixed
// values unchanged (AC-S9 read-side of migration).
// ------------------------------------------------------------------

$options_legacy = array(
    'enable_twitter_promotion'   => true,
    'twitter_api_key'            => 'k',
    'twitter_api_secret'         => 'legacy-plain-twitter-api-secret',
    'twitter_access_token'       => 't',
    'twitter_access_secret'      => 'legacy-plain-twitter-access-secret',

    'enable_facebook_promotion'  => true,
    'facebook_page_id'           => 'fb-id',
    'facebook_page_access_token' => 'legacy-plain-facebook-token',
);
$agent_legacy = new ACB_Social_Promotion_Agent( $llm_client, $options_legacy );
$providers_legacy = acb_sec2_providers_of( $agent_legacy );
$twitter_creds_legacy = acb_sec2_credentials_of( $providers_legacy['twitter'] );
acb_assert( $twitter_creds_legacy['api_secret'] === 'legacy-plain-twitter-api-secret', 'a legacy plaintext twitter_api_secret (not-yet-migrated install) is used correctly as-is (AC-S9)' );
$facebook_creds_legacy = acb_sec2_credentials_of( $providers_legacy['facebook'] );
acb_assert( $facebook_creds_legacy['page_access_token'] === 'legacy-plain-facebook-token', 'a legacy plaintext facebook_page_access_token is used correctly as-is (AC-S9)' );

acb_test_finish( 'fixture-sec2-social-promotion' );

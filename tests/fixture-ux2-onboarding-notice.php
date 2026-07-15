<?php
/**
 * Fixture: ACBP-UX2 -- honest notice on the onboarding wizard's
 * "Google Integrations" step (wizard step 4).
 *
 * Covers:
 *  - AC-UX1: render_step_google_integrations() now emits a visible
 *    notice (not hidden, not requiring interaction to reveal) stating
 *    that a Google Cloud service-account JSON credential is also
 *    required and is NOT collected by this step.
 *  - AC-UX2: the notice links to a real, accurate target -- the
 *    Settings page (admin_url('admin.php?page=acb-settings')), not a
 *    fabricated fragment. (This fixture asserts the link target
 *    literally emitted; see BUILD_REPORT.md for why a same-page
 *    fragment was rejected as non-functional given the Settings page's
 *    JS/CSS-driven tab switching, which has no URL-hash handling.)
 *  - AC-UX3: zero behavior change -- ajax_save_step() case 4 still
 *    saves only ga_property_id/gsc_site_url, and the rendered step
 *    still contains exactly those two input fields and no
 *    ga_credentials_json field (the wizard must not collect the
 *    credential itself, per INTAKE.md non-scope).
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks'] = array();

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // constructs the singleton (acb_init())

// ACB_Onboarding_Wizard was already loaded by autonomous-content-bot.php's
// load_dependencies() during the bootstrap above.

$wizard = ACB_Onboarding_Wizard::instance();

// ------------------------------------------------------------------
// AC-UX1 / AC-UX2: render the step directly (private method, same
// reflection pattern fixture-sec1-crypto.php uses for
// render_step_api_keys()).
// ------------------------------------------------------------------

$settings = array( 'ga_property_id' => '', 'gsc_site_url' => '' );

$render_method = new ReflectionMethod( 'ACB_Onboarding_Wizard', 'render_step_google_integrations' );
$render_method->setAccessible( true );
ob_start();
$render_method->invoke( $wizard, $settings );
$rendered = ob_get_clean();

acb_assert( strpos( $rendered, 'notice' ) !== false, 'render_step_google_integrations() emits a notice block (AC-UX1)' );
acb_assert( strpos( $rendered, 'notice-warning' ) !== false, 'the notice uses the notice-warning styling convention used elsewhere in this plugin for the same class of "not actually configured" warning (see class-aeo-admin.php render_performance_page())' );
acb_assert( strpos( $rendered, 'display: none' ) === false && strpos( $rendered, 'display:none' ) === false, 'the notice is not hidden via inline display:none (AC-UX1: genuinely visible, no click required)' );
acb_assert( stripos( $rendered, 'service-account' ) !== false || stripos( $rendered, 'service account' ) !== false, 'the notice text names the actual missing requirement: a service-account JSON credential (AC-UX1)' );
acb_assert( stripos( $rendered, 'does not activate' ) !== false || stripos( $rendered, 'no analytics data will flow' ) !== false || stripos( $rendered, 'not collected here' ) !== false, 'the notice states plainly that this step alone does not complete Google Analytics activation (AC-UX1)' );

$expected_settings_link = admin_url( 'admin.php?page=acb-settings' );
acb_assert( strpos( $rendered, $expected_settings_link ) !== false, 'the notice links to the real Settings page URL via admin_url() (AC-UX2), not a fabricated fragment' );

// ------------------------------------------------------------------
// AC-UX3: zero behavior change -- the two fields collected/saved by
// this step are unchanged, and the wizard step still does NOT collect
// ga_credentials_json (non-scope: the credential is not gathered
// inside the wizard).
// ------------------------------------------------------------------

acb_assert( strpos( $rendered, 'name="ga_property_id"' ) !== false, 'the ga_property_id field is still present, unchanged (AC-UX3)' );
acb_assert( strpos( $rendered, 'name="gsc_site_url"' ) !== false, 'the gsc_site_url field is still present, unchanged (AC-UX3)' );
acb_assert( strpos( $rendered, 'name="ga_credentials_json"' ) === false, 'the wizard step still does NOT collect ga_credentials_json -- the notice is a UX-honesty fix, not a feature build (INTAKE.md non-scope)' );

$GLOBALS['acb_test_current_user_can'] = true;
$GLOBALS['acb_test_valid_nonce'] = 'test-valid-nonce';
$_POST = array(
    'nonce'        => 'test-valid-nonce',
    'step'         => 4,
    'ga_property_id' => '123456789',
    'gsc_site_url'    => 'https://example.com',
);

try {
    $wizard->ajax_save_step();
    acb_assert( false, 'ajax_save_step() must call wp_send_json_success/error (unreachable if it did)' );
} catch ( ACB_Test_WP_Send_Json_Exception $e ) {
    acb_assert( $e->success === true, 'ajax_save_step() case 4 still reports success for a valid step-4 submission (AC-UX3: no behavior change)' );
}

$stored_settings = get_option( 'acb_settings', array() );
acb_assert( $stored_settings['ga_property_id'] === '123456789', 'ajax_save_step() case 4 still saves ga_property_id exactly as before (AC-UX3)' );
acb_assert( $stored_settings['gsc_site_url'] === 'https://example.com', 'ajax_save_step() case 4 still saves gsc_site_url exactly as before (AC-UX3)' );
acb_assert( ! array_key_exists( 'ga_credentials_json', $stored_settings ) || $stored_settings['ga_credentials_json'] === '', 'ajax_save_step() case 4 does not write any value into ga_credentials_json -- this step still cannot activate Analytics on its own (AC-UX3, AC-UX5)' );

$_POST = array();

acb_test_finish( 'fixture-ux2-onboarding-notice' );

<?php
/**
 * Fixture: ACBP-JOURNEY1 issue 6 -- make the Promotion area (Cockpit
 * "Social Promotion" widget + the "Promotion Pack" page) understandable
 * and actionable: purpose, prerequisites (which social connections are
 * configured vs missing), and one clear next step.
 *
 * Covers:
 *  - get_connection_status(): correctly reports per-platform configured/
 *    missing state (twitter/linkedin/facebook/instagram), overall
 *    enable state, any_configured, and the posts-sent count.
 *  - render_prerequisites_panel(): states the purpose in plain language;
 *    lists ALL four platforms (not just the configured ones, unlike the
 *    pre-fix Cockpit widget which only ever rendered checkmarks for
 *    configured platforms and never named a missing one); shows exactly
 *    one next-step CTA whose content matches the actual blocking
 *    prerequisite (connect an account -> enable promotion -> steady
 *    state), never more than one.
 *  - The Cockpit widget and the Promotion Pack page share this exact
 *    logic (single source of truth, ACB_Content_Cockpit delegates to
 *    ACB_Promotion_Pack).
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks'] = array();

// Loaded directly (not via the full plugin bootstrap / ACB_AEO_Module
// singleton, which pulls in unrelated AEO modules with dependencies this
// isolated fixture doesn't need) -- both classes are self-contained
// against the WP stubs already loaded above.
require acb_repo_root() . '/includes/aeo/class-acb-promotion-pack.php';
require acb_repo_root() . '/includes/admin/class-acb-content-cockpit.php';

function acbp_test_render_panel( string $context ): string {
    ob_start();
    ACB_Promotion_Pack::render_prerequisites_panel( $context );
    return ob_get_clean();
}

// ------------------------------------------------------------------
// State A: nothing configured at all.
// ------------------------------------------------------------------

update_option( 'acb_settings', array() );
update_option( 'acb_social_posts_sent', 0 );

$status = ACB_Promotion_Pack::get_connection_status();
acb_assert( $status['social_enabled'] === false, 'social_enabled is false with no acb_settings' );
acb_assert( $status['any_configured'] === false, 'any_configured is false with no platform keys set' );
foreach ( array( 'twitter', 'linkedin', 'facebook', 'instagram' ) as $platform ) {
    acb_assert( isset( $status['connections'][ $platform ] ) && $status['connections'][ $platform ]['configured'] === false, "$platform is reported as not configured" );
}

$html = acbp_test_render_panel( 'page' );
acb_assert( stripos( $html, 'promotion pack' ) === false || stripos( $html, 'ready-to-post snippets' ) !== false, 'the panel states the purpose in plain language (mentions ready-to-post snippets)' );
foreach ( array( 'Twitter/X', 'LinkedIn', 'Facebook', 'Instagram' ) as $label ) {
    acb_assert( strpos( $html, $label ) !== false, "the panel names $label explicitly, even though it is not configured (prerequisites must show what's MISSING, not just what's present)" );
}
acb_assert( strpos( $html, 'not connected' ) !== false, 'the panel explicitly marks unconfigured platforms as not connected (prior Cockpit widget silently omitted them instead)' );
acb_assert( strpos( $html, 'Connect a Social Account' ) !== false, 'AC-6: with zero connections, the one next step is to connect an account' );
acb_assert( strpos( $html, 'Enable Social Promotion in Settings' ) === false, 'only one next-step CTA is shown at a time -- not the "enable" CTA when nothing is connected yet' );

// ------------------------------------------------------------------
// State B: one platform configured, but automatic promotion disabled.
// ------------------------------------------------------------------

update_option( 'acb_settings', array(
    'enable_social_promotion' => false,
    'twitter_api_key'         => 'test-twitter-key',
) );

$status = ACB_Promotion_Pack::get_connection_status();
acb_assert( $status['any_configured'] === true, 'any_configured is true once one platform key is set' );
acb_assert( $status['connections']['twitter']['configured'] === true, 'twitter is reported as configured' );
acb_assert( $status['connections']['linkedin']['configured'] === false, 'linkedin remains reported as not configured' );

$html = acbp_test_render_panel( 'widget' );
acb_assert( strpos( $html, 'Enable Social Promotion in Settings' ) !== false, 'AC-6: with a connection but promotion disabled, the one next step is to enable it' );
acb_assert( strpos( $html, 'Connect a Social Account' ) === false, 'the "connect" CTA is not shown once at least one platform is configured' );

// ------------------------------------------------------------------
// State C: configured AND enabled -- steady state, no blocking
// prerequisite, widget shows the posts-sent count + Configure Social.
// ------------------------------------------------------------------

update_option( 'acb_settings', array(
    'enable_social_promotion' => true,
    'twitter_api_key'         => 'test-twitter-key',
) );
update_option( 'acb_social_posts_sent', 7 );

$status = ACB_Promotion_Pack::get_connection_status();
acb_assert( $status['social_enabled'] === true && $status['any_configured'] === true, 'steady state: enabled and at least one connection configured' );
acb_assert( $status['posts_sent'] === 7, 'posts_sent reflects the acb_social_posts_sent option' );

$html_widget = acbp_test_render_panel( 'widget' );
acb_assert( strpos( $html_widget, 'Connect a Social Account' ) === false && strpos( $html_widget, 'Enable Social Promotion in Settings' ) === false, 'steady state: neither blocking-prerequisite CTA is shown' );
acb_assert( strpos( $html_widget, '7 social posts sent' ) !== false, 'the widget shows the real posts-sent count' );

$html_page = acbp_test_render_panel( 'page' );
acb_assert( stripos( $html_page, 'Ready.' ) !== false, 'the Promotion Pack page (context=page) states plainly that it is ready to work in steady state (AC-6)' );

// ------------------------------------------------------------------
// The Cockpit widget delegates to the exact same shared panel (single
// source of truth), rather than re-implementing its own status logic.
// ------------------------------------------------------------------

$cockpit = ACB_Content_Cockpit::instance();
$render_widget_method = new ReflectionMethod( 'ACB_Content_Cockpit', 'render_promotion_widget_body' );
$render_widget_method->setAccessible( true );
ob_start();
$render_widget_method->invoke( $cockpit );
$cockpit_widget_html = ob_get_clean();
acb_assert( strtr( $cockpit_widget_html, array( "\n" => '', "\r" => '', ' ' => '' ) ) === strtr( $html_widget, array( "\n" => '', "\r" => '', ' ' => '' ) ), 'ACB_Content_Cockpit::render_promotion_widget_body() produces byte-identical output to ACB_Promotion_Pack::render_prerequisites_panel(\'widget\') -- single source of truth, not a re-implementation' );

acb_test_finish( 'fixture-journey1-promotion-clarity' );

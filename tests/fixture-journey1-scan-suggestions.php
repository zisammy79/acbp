<?php
/**
 * Fixture: ACBP-JOURNEY1 issue 3 -- scan-driven suggestions for brand /
 * keywords / voice / organization.
 *
 * Covers:
 *  - generate_from_signals() is pure and deterministic: brand from site
 *    title; keywords from category/tag/title-term frequency (stopwords
 *    filtered, "uncategorized" excluded); voice tone inferred from
 *    prose-shape heuristics (enthusiastic/casual/formal/neutral, each
 *    exercised); organization description/industry derived from
 *    tagline + most common category.
 *  - has_completed_scan() reflects ACB_Background_Crawler's own status
 *    option (true only once state === 'complete').
 *  - apply('brand'|'keywords'|'voice'|'organization') (AC-3: "applying
 *    them writes the expected options") writes to the real
 *    acb_settings / acb_aeo_settings options, never auto-applied.
 *  - ajax_apply(): permission-gated, nonce-gated, unknown field
 *    rejected, valid field succeeds and echoes what was written.
 *  - ACB_Discovery_Dashboard's "Suggested from Your Scan" panel: shows
 *    a "run a scan first" placeholder before any scan has completed,
 *    and the four suggestion rows (with matching data-field attributes
 *    and Apply buttons) once a scan has completed (AC-3: "a scan
 *    produces accept-able ... suggestions").
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/aeo/class-acb-background-crawler.php';
require acb_repo_root() . '/includes/aeo/class-acb-scan-suggestions.php';
require acb_repo_root() . '/includes/aeo/class-acb-discovery-dashboard.php';

// ------------------------------------------------------------------
// generate_from_signals(): brand + keywords.
// ------------------------------------------------------------------

$post_signals = array(
    array( 'title' => 'Managed IT Support for Growing Businesses', 'content' => 'We provide managed IT support.', 'categories' => array( 'IT Services' ), 'tags' => array( 'managed it', 'support' ) ),
    array( 'title' => 'Cloud Solutions and IT Support Explained', 'content' => 'Cloud solutions for every business.', 'categories' => array( 'IT Services' ), 'tags' => array( 'cloud' ) ),
    array( 'title' => 'Uncategorized Ramblings', 'content' => 'Random thoughts.', 'categories' => array( 'Uncategorized' ), 'tags' => array() ),
);

$result = ACB_Scan_Suggestions::generate_from_signals( 'Acme IT Co', 'We help businesses grow with technology.', $post_signals );

acb_assert( $result['brand']['value'] === 'Acme IT Co', 'brand suggestion is the site title' );
acb_assert( strpos( $result['keywords']['value'], 'it services' ) !== false, 'keyword suggestion includes the most common category (it services)' );
acb_assert( strpos( $result['keywords']['value'], 'uncategorized' ) === false, '"Uncategorized" is excluded from keyword suggestions (WordPress default category, never a real signal)' );
acb_assert( strpos( $result['keywords']['value'], 'support' ) !== false, 'keyword suggestion includes a real tag (support)' );
acb_assert( strpos( $result['organization']['description'], 'help businesses grow' ) !== false, 'organization description suggestion uses the site tagline when present' );
acb_assert( $result['organization']['industry'] !== '', 'organization industry guess is non-empty when a common category exists' );
acb_assert( strpos( $result['keywords']['source'], '3' ) !== false, 'the keyword suggestion source states how many posts were scanned' );

// ------------------------------------------------------------------
// generate_from_signals(): no signals at all is still safe (empty
// keywords, neutral voice, no fatal).
// ------------------------------------------------------------------

$empty_result = ACB_Scan_Suggestions::generate_from_signals( 'My Site', '', array() );
acb_assert( $empty_result['keywords']['value'] === '', 'zero scanned posts yields an empty (not fatal, not garbage) keyword suggestion' );
acb_assert( $empty_result['voice']['tone_preset'] === 'neutral', 'zero scanned posts defaults to a neutral voice suggestion' );
acb_assert( $empty_result['organization']['industry'] === '', 'zero scanned posts yields no industry guess' );

// ------------------------------------------------------------------
// Voice tone heuristics: each branch exercised directly.
// ------------------------------------------------------------------

$enthusiastic_signals = array( array( 'title' => 'Big News', 'content' => str_repeat( 'This is amazing! Incredible results! Act now! ', 5 ), 'categories' => array(), 'tags' => array() ) );
acb_assert( ACB_Scan_Suggestions::generate_from_signals( 'X', '', $enthusiastic_signals )['voice']['tone_preset'] === 'enthusiastic', 'frequent exclamation marks -> enthusiastic tone suggestion' );

$casual_signals = array( array( 'title' => 'Quick Tips', 'content' => str_repeat( 'Short bit. Nice one. Cool stuff. ', 8 ), 'categories' => array(), 'tags' => array() ) );
acb_assert( ACB_Scan_Suggestions::generate_from_signals( 'X', '', $casual_signals )['voice']['tone_preset'] === 'casual', 'short average sentence length -> casual tone suggestion' );

$formal_long_sentence = 'In accordance with the applicable regulatory framework governing the provision of managed information technology support services to enterprise clients operating within regulated industries, the organization has established a comprehensive set of procedural guidelines. ';
$formal_signals = array( array( 'title' => 'Policy', 'content' => str_repeat( $formal_long_sentence, 4 ), 'categories' => array(), 'tags' => array() ) );
acb_assert( ACB_Scan_Suggestions::generate_from_signals( 'X', '', $formal_signals )['voice']['tone_preset'] === 'formal', 'long average sentence length -> formal tone suggestion' );

// ------------------------------------------------------------------
// has_completed_scan() reflects the real crawler status option.
// ------------------------------------------------------------------

update_option( ACB_Background_Crawler::STATUS_OPTION, array( 'state' => 'idle', 'offset' => 0, 'total' => 0, 'started' => 0 ) );
acb_assert( ACB_Scan_Suggestions::has_completed_scan() === false, 'has_completed_scan() is false while idle' );

update_option( ACB_Background_Crawler::STATUS_OPTION, array( 'state' => 'running', 'offset' => 1, 'total' => 10, 'started' => time() ) );
acb_assert( ACB_Scan_Suggestions::has_completed_scan() === false, 'has_completed_scan() is false while a scan is running' );

update_option( ACB_Background_Crawler::STATUS_OPTION, array( 'state' => 'complete', 'offset' => 10, 'total' => 10, 'started' => time() ) );
acb_assert( ACB_Scan_Suggestions::has_completed_scan() === true, 'has_completed_scan() is true once the crawler reports state=complete' );

// ------------------------------------------------------------------
// apply(): writes the expected options, never automatically.
// ------------------------------------------------------------------

update_option( 'acb_settings', array() );
update_option( 'acb_aeo_settings', array() );

acb_assert( get_option( 'acb_settings', array() ) === array(), 'precondition: acb_settings starts empty -- nothing was auto-applied by generating suggestions' );

// brand
ACB_Scan_Suggestions::apply( 'brand' );
$aeo = get_option( 'acb_aeo_settings', array() );
acb_assert( ( $aeo['organization_details']['name'] ?? null ) !== null && $aeo['organization_details']['name'] !== '', 'apply(brand) writes acb_aeo_settings.organization_details.name (AC-3)' );

// keywords
ACB_Scan_Suggestions::apply( 'keywords' );
$settings = get_option( 'acb_settings', array() );
acb_assert( array_key_exists( 'targeted_llm_keywords', $settings ), 'apply(keywords) writes acb_settings.targeted_llm_keywords (AC-3)' );

// voice
ACB_Scan_Suggestions::apply( 'voice' );
$aeo = get_option( 'acb_aeo_settings', array() );
acb_assert( ! empty( $aeo['voice_profile']['enabled'] ), 'apply(voice) enables the voice profile' );
acb_assert( in_array( $aeo['voice_profile']['tone_preset'] ?? '', array( 'neutral', 'casual', 'formal', 'enthusiastic' ), true ), 'apply(voice) writes a recognized tone_preset (AC-3)' );

// organization
ACB_Scan_Suggestions::apply( 'organization' );
$aeo = get_option( 'acb_aeo_settings', array() );
acb_assert( array_key_exists( 'description', $aeo['organization_details'] ?? array() ), 'apply(organization) writes acb_aeo_settings.organization_details.description (AC-3)' );
acb_assert( array_key_exists( 'industry', $aeo['organization_details'] ?? array() ), 'apply(organization) writes acb_aeo_settings.organization_details.industry (AC-3)' );

// unknown field
try {
    ACB_Scan_Suggestions::apply( 'not-a-real-field' );
    acb_assert( false, 'apply() must throw for an unknown field (unreachable if it did)' );
} catch ( Exception $e ) {
    acb_assert( strpos( $e->getMessage(), 'Unknown suggestion field' ) !== false, 'apply() throws a clear error for an unknown field' );
}

// ------------------------------------------------------------------
// ajax_apply(): permission + nonce gated, valid field succeeds.
// ------------------------------------------------------------------

$scan_suggestions = ACB_Scan_Suggestions::instance();

$GLOBALS['acb_test_current_user_can'] = false;
$GLOBALS['acb_test_valid_nonce'] = 'test-valid-nonce';
$_POST = array( 'nonce' => 'test-valid-nonce', 'field' => 'brand' );
try {
    $scan_suggestions->ajax_apply();
    acb_assert( false, 'ajax_apply() must call wp_send_json_error/success (unreachable if it did)' );
} catch ( ACB_Test_WP_Send_Json_Exception $e ) {
    acb_assert( $e->success === false, 'ajax_apply() denies without manage_options capability' );
}

$GLOBALS['acb_test_current_user_can'] = true;
update_option( 'acb_aeo_settings', array() );
$_POST = array( 'nonce' => 'test-valid-nonce', 'field' => 'brand' );
try {
    $scan_suggestions->ajax_apply();
    acb_assert( false, 'unreachable' );
} catch ( ACB_Test_WP_Send_Json_Exception $e ) {
    acb_assert( $e->success === true, 'ajax_apply() succeeds for a valid field + capability + nonce' );
    acb_assert( ( $e->data['field'] ?? '' ) === 'organization_details.name', 'ajax_apply() echoes back which concrete option field was written' );
}
$aeo_after = get_option( 'acb_aeo_settings', array() );
acb_assert( ! empty( $aeo_after['organization_details']['name'] ), 'ajax_apply() actually persisted the write to acb_aeo_settings' );

$_POST = array( 'nonce' => 'test-valid-nonce', 'field' => 'not-a-real-field' );
try {
    $scan_suggestions->ajax_apply();
    acb_assert( false, 'unreachable' );
} catch ( ACB_Test_WP_Send_Json_Exception $e ) {
    acb_assert( $e->success === false, 'ajax_apply() rejects an unknown field cleanly (no fatal)' );
}

$_POST = array();

// ------------------------------------------------------------------
// Discovery Hub panel: placeholder before a scan, real suggestions
// (with Apply buttons) once a scan has completed.
// ------------------------------------------------------------------

update_option( ACB_Background_Crawler::STATUS_OPTION, array( 'state' => 'idle', 'offset' => 0, 'total' => 0, 'started' => 0 ) );
$_GET = array( 'page' => 'acb-optimizer', 'subtab' => 'gaps' );
ob_start();
ACB_Discovery_Dashboard::render();
$html_before_scan = ob_get_clean();
acb_assert( strpos( $html_before_scan, 'Run a scan above to get suggestions' ) !== false, 'before any scan has completed, the panel tells the user to scan first, not empty/broken suggestions' );
acb_assert( strpos( $html_before_scan, 'acb-apply-suggestion' ) === false, 'no Apply buttons are rendered before a scan has completed' );

update_option( ACB_Background_Crawler::STATUS_OPTION, array( 'state' => 'complete', 'offset' => 5, 'total' => 5, 'started' => time() ) );
update_option( 'acb_settings', array() );
ob_start();
ACB_Discovery_Dashboard::render();
$html_after_scan = ob_get_clean();
foreach ( array( 'brand', 'keywords', 'voice', 'organization' ) as $field ) {
    acb_assert( strpos( $html_after_scan, 'data-field="' . $field . '"' ) !== false, "AC-3: after a completed scan, a suggestion row for '$field' is rendered" );
}
acb_assert( substr_count( $html_after_scan, 'acb-apply-suggestion' ) >= 4, 'AC-3: all four suggestions are accept-able (each has its own Apply button)' );
acb_assert( strpos( $html_after_scan, 'id="acb-apply-all-suggestions"' ) !== false, 'an "Apply All" control is offered alongside the individual Apply buttons' );

$_GET = array();

acb_test_finish( 'fixture-journey1-scan-suggestions' );

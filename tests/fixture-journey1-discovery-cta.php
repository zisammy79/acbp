<?php
/**
 * Fixture: ACBP-JOURNEY1 issue 4 (+ the routing regression it exposed)
 * -- wizard completion -> clear next-action CTA, and the Discovery Hub
 * page reachable at the documented 'gaps' subtab actually has a working
 * scan control.
 *
 * Root cause (director-grounded against current source, beyond the
 * INTAKE text itself): commit ed74521 ("INC-6: Add Discovery dashboard
 * and async metrics") repointed the 'gaps' subtab from
 * ACB_AEO_Admin::render_content_gaps_page() to
 * ACB_Discovery_Dashboard::render(), but the new page never carried
 * over the #acb-scan-existing-btn control, the "Choose Your Next Step"
 * branching CTA, or the acbGapNonce script var those controls need.
 * Since the wizard's ajax_complete() redirects to exactly
 * `...&subtab=gaps&first_scan=1` (unchanged, still correct) expecting
 * assets/js/admin.js's existing auto-scan-on-first_scan trigger to find
 * and click #acb-scan-existing-btn, the landing page after completing
 * the wizard silently did nothing: no scan control to click, no next
 * step named. USER_JOURNEY.md (Feb 2026, predates the March 3 INC-6
 * commit) still documents the lost behavior as current.
 *
 * Covers:
 *  - AC-4: with ?first_scan=1, a prominent "Setup complete!" banner
 *    naming the concrete next action (scan) is present; absent
 *    otherwise.
 *  - The scan control (#acb-scan-existing-btn and its supporting
 *    elements/nonce) is present on every render of this page, not just
 *    the first_scan=1 case -- restoring the documented Scan Now control
 *    at the documented 'gaps' route.
 *  - The "Choose Your Next Step" branching CTA (Optimize Existing /
 *    Generate New Content) is present and links to the documented
 *    targets.
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/aeo/class-acb-discovery-dashboard.php';

function acbp_test_render_discovery_hub(): string {
    ob_start();
    ACB_Discovery_Dashboard::render();
    return ob_get_clean();
}

// ------------------------------------------------------------------
// AC-4: first_scan=1 shows the completion banner + names the concrete
// next action.
// ------------------------------------------------------------------

$_GET = array( 'page' => 'acb-optimizer', 'subtab' => 'gaps', 'first_scan' => '1' );
$html = acbp_test_render_discovery_hub();
acb_assert( stripos( $html, 'Setup complete' ) !== false, 'AC-4: landing on the Discovery Hub via the wizard-completion redirect (?first_scan=1) shows a "Setup complete" banner' );
acb_assert( stripos( $html, 'scan your existing content' ) !== false, 'AC-4: the banner names the concrete next action (scan your content), not just a generic "welcome"' );

$_GET = array( 'page' => 'acb-optimizer', 'subtab' => 'gaps' );
$html_no_flag = acbp_test_render_discovery_hub();
acb_assert( stripos( $html_no_flag, 'Setup complete' ) === false, 'the completion banner is scoped to ?first_scan=1 -- absent on an ordinary Discovery Hub visit' );

// ------------------------------------------------------------------
// The scan control itself is present (the actual root-cause fix): this
// is what assets/js/admin.js's existing "Auto-scan when first_scan=1
// is present" trigger (jQuery('#acb-scan-existing-btn').trigger('click'))
// needs to find in order to do anything at all.
// ------------------------------------------------------------------

foreach ( array( $html, $html_no_flag ) as $rendered ) {
    acb_assert( strpos( $rendered, 'id="acb-scan-existing-btn"' ) !== false, 'the Scan Now button (#acb-scan-existing-btn) is present on the documented gaps route -- this is the element the wizard-completion auto-scan JS depends on' );
    acb_assert( strpos( $rendered, 'id="acb-scan-existing-status"' ) !== false, 'the scan status container is present' );
    acb_assert( strpos( $rendered, 'id="acb-scan-existing-results"' ) !== false, 'the scan results container is present' );
    acb_assert( strpos( $rendered, 'var acbGapNonce' ) !== false, 'the acb_aeo_nonce-based acbGapNonce JS var is emitted -- without it every scan-related AJAX call in admin.js fails check_ajax_referer() server-side' );
}

// ------------------------------------------------------------------
// Choose Your Next Step branching CTA.
// ------------------------------------------------------------------

acb_assert( strpos( $html_no_flag, 'Choose Your Next Step' ) !== false, 'the branching "what to do next" CTA section is present' );
acb_assert( strpos( $html_no_flag, admin_url( 'admin.php?page=acb-optimizer&subtab=quality' ) ) !== false, 'the "Optimize Existing Content" CTA links to the Quality Gate subtab' );
acb_assert( strpos( $html_no_flag, admin_url( 'admin.php?page=acb-planner' ) ) !== false, 'the "Generate New Content" CTA links to the Planner' );

$_GET = array();

acb_test_finish( 'fixture-journey1-discovery-cta' );

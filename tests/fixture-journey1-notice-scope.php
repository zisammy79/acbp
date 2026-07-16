<?php
/**
 * Fixture: ACBP-JOURNEY1 issue 5 -- suppress foreign admin_notices on
 * ACBP's own admin screens while keeping ACBP's own notices intact.
 *
 * Covers:
 *  - is_acbp_screen(): true only for $_GET['page'] values that are real
 *    ACBP menu slugs; false for any other page (including no page at
 *    all).
 *  - strip_foreign_callbacks() (exercised via the real public entry
 *    point suppress_foreign_notices(), triggered through 'in_admin_header',
 *    exactly as WordPress would fire it): a callback declared on a
 *    non-"ACB_"-prefixed class is removed from 'admin_notices' /
 *    'all_admin_notices'; a callback declared on an "ACB_"-prefixed
 *    class survives.
 *  - Scoping: on a non-ACBP screen, both the foreign and the ACBP
 *    callback are left untouched (never touches other plugins' screens).
 *
 * Product-owned test infrastructure -- never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';
require acb_repo_root() . '/includes/admin/class-acb-notice-scope.php';

class ACBP_Test_Foreign_Notice_Plugin {
    public static $rendered = false;
    public function show_update_nag() {
        self::$rendered = true;
    }
}

class ACB_Test_Fake_Notice {
    public static $rendered = false;
    public function show_onboarding_notice() {
        self::$rendered = true;
    }
}

function acbp_test_seed_notice_hooks() {
    $foreign = new ACBP_Test_Foreign_Notice_Plugin();
    $own     = new ACB_Test_Fake_Notice();

    foreach ( array( 'admin_notices', 'all_admin_notices' ) as $hook ) {
        $hook_obj = new WP_Hook();
        $hook_obj->callbacks[10] = array(
            'foreign-cb' => array( 'function' => array( $foreign, 'show_update_nag' ), 'accepted_args' => 0 ),
            'acbp-cb'    => array( 'function' => array( $own, 'show_onboarding_notice' ), 'accepted_args' => 0 ),
        );
        $GLOBALS['wp_filter'][ $hook ] = $hook_obj;
    }

    return array( $foreign, $own );
}

function acbp_test_hook_ids( $hook ) {
    $ids = array();
    foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks as $priority => $callbacks ) {
        $ids = array_merge( $ids, array_keys( $callbacks ) );
    }
    return $ids;
}

// ------------------------------------------------------------------
// is_acbp_screen()
// ------------------------------------------------------------------

$_GET = array();
acb_assert( ACB_Notice_Scope::is_acbp_screen() === false, 'is_acbp_screen() is false with no page param' );

$_GET = array( 'page' => 'some-other-plugin-settings' );
acb_assert( ACB_Notice_Scope::is_acbp_screen() === false, 'is_acbp_screen() is false for a foreign plugin page slug' );

foreach ( ACB_Notice_Scope::acbp_page_slugs() as $slug ) {
    $_GET = array( 'page' => $slug );
    acb_assert( ACB_Notice_Scope::is_acbp_screen() === true, "is_acbp_screen() is true for ACBP's own page slug '$slug'" );
}

// ------------------------------------------------------------------
// suppress_foreign_notices() on an ACBP screen: foreign callback
// removed, ACBP's own callback survives, on BOTH target hooks.
// ------------------------------------------------------------------

acbp_test_seed_notice_hooks();
$_GET = array( 'page' => 'acb-onboarding' );

$scope = ACB_Notice_Scope::instance();
$scope->suppress_foreign_notices();

foreach ( array( 'admin_notices', 'all_admin_notices' ) as $hook ) {
    $ids = acbp_test_hook_ids( $hook );
    acb_assert( ! in_array( 'foreign-cb', $ids, true ), "on an ACBP screen, the foreign callback is removed from '$hook'" );
    acb_assert( in_array( 'acbp-cb', $ids, true ), "on an ACBP screen, ACBP's own callback survives on '$hook'" );
}

// ------------------------------------------------------------------
// Scoping: on a non-ACBP screen, nothing is touched.
// ------------------------------------------------------------------

acbp_test_seed_notice_hooks();
$_GET = array( 'page' => 'some-other-plugin-settings' );

$scope->suppress_foreign_notices();

foreach ( array( 'admin_notices', 'all_admin_notices' ) as $hook ) {
    $ids = acbp_test_hook_ids( $hook );
    acb_assert( in_array( 'foreign-cb', $ids, true ), "on a non-ACBP screen, the foreign callback on '$hook' is left untouched" );
    acb_assert( in_array( 'acbp-cb', $ids, true ), "on a non-ACBP screen, ACBP's own callback on '$hook' is left untouched" );
}

// ------------------------------------------------------------------
// Real registration point: 'in_admin_header' triggers suppression
// (the same action WordPress fires immediately before admin_notices /
// all_admin_notices), proving the wiring end to end, not just the
// method in isolation.
// ------------------------------------------------------------------

acbp_test_seed_notice_hooks();
$_GET = array( 'page' => 'acb-cockpit' );
do_action( 'in_admin_header' );

foreach ( array( 'admin_notices', 'all_admin_notices' ) as $hook ) {
    $ids = acbp_test_hook_ids( $hook );
    acb_assert( ! in_array( 'foreign-cb', $ids, true ), "do_action('in_admin_header') on an ACBP screen removes the foreign callback from '$hook'" );
    acb_assert( in_array( 'acbp-cb', $ids, true ), "do_action('in_admin_header') on an ACBP screen keeps ACBP's own callback on '$hook'" );
}

$_GET = array();

acb_test_finish( 'fixture-journey1-notice-scope' );

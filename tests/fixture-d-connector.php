<?php
/**
 * Fixture D (connector, second-customer-alone — ACBP-CUST1): the democo
 * customer site (home_url host democo.example.invalid) with only the
 * SYNTHETIC acb-connector-pack-democo installed. Fresco's connector pack
 * is never required. Proves the connector-side registry generalizes to a
 * second customer on its own: democo's presentation loads and self-gates
 * correctly, and zero Fresco classes/filters exist anywhere.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://democo.example.invalid';

// Only the democo connector pack is installed.
require acb_repo_root() . '/acb-connector-pack-democo/acb-connector-pack-democo.php';
require acb_repo_root() . '/acb-site-connector/acb-site-connector.php';

// --- migration -------------------------------------------------------------
acb_assert( get_option( 'acb_connector_customer_modules' ) === array( 'democo' ), 'migration auto-enabled exactly the democo module (not fresco)' );
$audit = get_option( 'acb_connector_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'democo' ), 'migration audit records democo detection only' );
acb_assert( get_option( 'acb_connector_customer_modules_unavailable' ) === false, 'no unavailable-module flag when the democo pack is present' );

// --- democo presentation loads and self-gates correctly ---------------------
acb_assert( class_exists( 'ACB_Democo_Articles_Presentation' ), 'democo presentation class loaded (files list) when the module is enabled' );
acb_assert( isset( $GLOBALS['acb_test_hooks']['get_the_archive_title'] ) && count( $GLOBALS['acb_test_hooks']['get_the_archive_title'] ) === 1, 'democo presentation booted and registered exactly one filter on this democo-hosted site' );
acb_assert( apply_filters( 'get_the_archive_title', 'Unrelated Title' ) === 'DemoCo Articles (synthetic)', 'democo archive-title filter is active on the democo site' );

// --- ADVERSARIAL: zero Fresco anything in the active load set --------------
$root = acb_repo_root() . '/';
$fresco_included = array();
foreach ( get_included_files() as $f ) {
    $rel = substr( $f, strlen( $root ) );
    if ( stripos( $rel, 'fresco' ) !== false ) {
        $fresco_included[] = $rel;
    }
}
acb_assert( $fresco_included === array(), 'zero fresco-named files present in the active load set (democo-alone, connector)' );
acb_assert( ! class_exists( 'ACB_Fresco_Articles_Presentation' ), 'no fresco presentation class loaded without the fresco pack' );

// --- idempotency + activation -----------------------------------------------
$snapshot = $GLOBALS['acb_test_options'];
ACB_Connector_Customer_Modules::maybe_migrate();
acb_assert( $GLOBALS['acb_test_options'] === $snapshot, 'second maybe_migrate() is a no-op (idempotent)' );

ACB_Connector_Auth::ensure_options();
acb_assert( get_option( ACB_Connector_Auth::OPTION_CREDENTIALS, null ) === array(), 'connector activation hook path completes (credentials option initialized)' );
acb_assert( isset( $GLOBALS['acb_test_hooks']['rest_api_init'] ), 'REST routes registered' );

acb_test_finish( 'fixture-d-connector' );

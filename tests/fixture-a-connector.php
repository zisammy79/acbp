<?php
/**
 * Fixture A' (connector): the Fresco customer site (home_url host
 * fresco.cafe) upgrading to the pack-extracted build, with the
 * acb-connector-pack-fresco plugin installed alongside the connector.
 * Asserts one-time auto-enable (definition supplied by the pack via the
 * registry filter), the identical loaded class set under the explicit
 * oldpath->packpath mapping, presentation boot behavior, idempotency,
 * and activation.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://fresco.cafe';

// WP loads every active plugin file, then fires init hooks.
require acb_repo_root() . '/acb-connector-pack-fresco/acb-connector-pack-fresco.php';
require acb_repo_root() . '/acb-site-connector/acb-site-connector.php';

// --- migration ---------------------------------------------------------
acb_assert( get_option( 'acb_connector_customer_modules' ) === array( 'fresco' ), 'migration auto-enabled exactly the fresco module' );
$audit = get_option( 'acb_connector_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'fresco' ), 'migration audit flag records detection' );
acb_assert( get_option( 'acb_connector_customer_modules_unavailable' ) === false, 'no unavailable-module flag when the pack is present' );

// --- load set compat under the path mapping (the contract) --------------
$loaded = acb_loaded_connector_classes_mapped();
$expected = array_merge( acb_baseline_connector_classes(), acb_registry_connector_classes() );
acb_assert_same_set( $expected, $loaded, 'fresco-site loaded connector class set (mapped oldpath<-packpath) == pre-registry baseline + neutral registry core' );
echo "ENUMERATED_CONNECTOR_SET_APRIME count=" . count( $loaded ) . "\n";
foreach ( $loaded as $f ) { echo "  $f\n"; }
acb_assert( class_exists( 'ACB_Fresco_Articles_Presentation' ), 'presentation class present (as today), loaded from the pack' );
acb_assert( isset( $GLOBALS['acb_test_hooks']['get_the_archive_title'] ), 'presentation booted and registered its filters (self-gate passed, as today)' );

// --- idempotency ---------------------------------------------------------
$snapshot = $GLOBALS['acb_test_options'];
ACB_Connector_Customer_Modules::maybe_migrate();
acb_assert( $GLOBALS['acb_test_options'] === $snapshot, 'second maybe_migrate() is a no-op (idempotent)' );

// --- activation path -----------------------------------------------------
ACB_Connector_Auth::ensure_options();
acb_assert( get_option( ACB_Connector_Auth::OPTION_CREDENTIALS, null ) === array(), 'connector activation hook path completes (credentials option initialized)' );
acb_assert( isset( $GLOBALS['acb_test_hooks']['rest_api_init'] ), 'REST routes registered' );

acb_test_finish( 'fixture-a-connector' );

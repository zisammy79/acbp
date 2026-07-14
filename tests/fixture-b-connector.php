<?php
/**
 * Fixture B (connector): connector installed on a second customer's site
 * (home_url host is not fresco.cafe). Asserts the migration enables
 * nothing, zero fresco classes load, and the activation path completes.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://second-customer.example';

require acb_repo_root() . '/acb-site-connector/acb-site-connector.php';

// --- migration: nothing detected, nothing enabled ------------------------
acb_assert( get_option( 'acb_connector_customer_modules', array() ) === array(), 'no modules enabled on non-fresco site' );
$audit = get_option( 'acb_connector_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array(), 'migration ran once, detected nothing, audited' );

// --- zero fresco classes loaded ------------------------------------------
$expected = array_merge(
    array_values( array_diff(
        acb_baseline_connector_classes(),
        array( 'acb-site-connector/includes/class-fresco-articles-presentation.php' )
    ) ),
    acb_registry_connector_classes()
);
$loaded = acb_loaded_connector_classes();
acb_assert_same_set( $expected, $loaded, 'unconfigured loaded connector class set == baseline minus presentation + neutral registry core' );
echo "ENUMERATED_CONNECTOR_SET_B count=" . count( $loaded ) . "\n";
foreach ( $loaded as $f ) { echo "  $f\n"; }
acb_assert( ! class_exists( 'ACB_Fresco_Articles_Presentation' ), 'zero fresco classes loaded: presentation absent' );
acb_assert( ! isset( $GLOBALS['acb_test_hooks']['get_the_archive_title'] ), 'no fresco presentation filters registered' );

// --- zero fresco strings in active configuration -------------------------
$config_dump = strtolower( wp_json_encode( $GLOBALS['acb_test_options'] ) );
acb_assert( strpos( $config_dump, 'fresco' ) === false, 'zero fresco strings in active configuration (all options)' );

// --- activation path completes -------------------------------------------
ACB_Connector_Auth::ensure_options();
acb_assert( isset( $GLOBALS['acb_test_hooks']['rest_api_init'] ), 'REST routes registered; activation path completes' );

acb_test_finish( 'fixture-b-connector' );

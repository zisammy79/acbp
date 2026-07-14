<?php
/**
 * Fixture C (connector): fresco-CONFIGURED connector install (module
 * enabled by the earlier migration) booting the pack-extracted connector
 * WITHOUT the connector pack installed.
 *
 * Asserts the missing-pack contract: no fatal, zero fresco classes or
 * filters, the module surfaced as unavailable (status option + registry
 * API), and the connector keeps operating.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://fresco.cafe';

// State left behind by the ACBP-S2 migration on the fresco site:
update_option( 'acb_connector_customer_modules', array( 'fresco' ) );
update_option( 'acb_connector_customer_modules_migrated', array(
    'schema_version'   => '1.0',
    'migrated_at'      => '2026-07-14T00:00:00+00:00',
    'detected_modules' => array( 'fresco' ),
    'seeded_options'   => array(),
) );

// Boot the connector WITHOUT the pack. Must not fatal.
require acb_repo_root() . '/acb-site-connector/acb-site-connector.php';

// --- no fatal, zero fresco code loaded ------------------------------------
acb_assert( true, 'connector boot completed without fatal (missing pack)' );
acb_assert( ! class_exists( 'ACB_Fresco_Articles_Presentation' ), 'no fresco class loaded without the pack: presentation absent' );
acb_assert( ! isset( $GLOBALS['acb_test_hooks']['get_the_archive_title'] ), 'no fresco presentation filters registered' );

$loaded = acb_loaded_connector_classes_mapped();
$expected = array_merge(
    array_values( array_diff(
        acb_baseline_connector_classes(),
        array( 'acb-site-connector/includes/class-fresco-articles-presentation.php' )
    ) ),
    acb_registry_connector_classes()
);
acb_assert_same_set( $expected, $loaded, 'loaded connector class set == baseline minus the pack-supplied module + registry core' );

// --- unavailable surfaced, never fatal ------------------------------------
acb_assert( ACB_Connector_Customer_Modules::unavailable_modules() === array( 'fresco' ), 'registry reports the enabled-but-undefined module as unavailable' );
$status = get_option( 'acb_connector_customer_modules_unavailable' );
acb_assert( is_array( $status ) && ( $status['modules'] ?? null ) === array( 'fresco' ), 'unavailable-module status option recorded' );
acb_assert( get_option( 'acb_connector_customer_modules' ) === array( 'fresco' ), 'enabled-module configuration is preserved (nothing auto-disabled)' );
$audit = get_option( 'acb_connector_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'fresco' ), 'migration audit untouched (no re-migration)' );

// --- connector keeps operating ---------------------------------------------
ACB_Connector_Auth::ensure_options();
acb_assert( get_option( ACB_Connector_Auth::OPTION_CREDENTIALS, null ) === array(), 'connector activation hook path completes (credentials option initialized)' );
acb_assert( isset( $GLOBALS['acb_test_hooks']['rest_api_init'] ), 'REST routes registered; connector operational without the pack' );

acb_test_finish( 'fixture-c-connector' );

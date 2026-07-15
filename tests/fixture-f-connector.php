<?php
/**
 * Fixture F (connector, isolation under removal — ACBP-CUST1): democo-
 * CONFIGURED connector install (module enabled by an earlier migration)
 * booting the connector WITHOUT the democo connector pack. Mirrors
 * fixture-c-connector's proof for Fresco, but for the second (synthetic)
 * customer.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://democo.example.invalid';

// State left behind by an earlier migration on the democo site:
update_option( 'acb_connector_customer_modules', array( 'democo' ) );
update_option( 'acb_connector_customer_modules_migrated', array(
    'schema_version'   => '1.0',
    'migrated_at'      => '2026-07-15T00:00:00+00:00',
    'detected_modules' => array( 'democo' ),
    'seeded_options'   => array(),
) );

// Boot the connector WITHOUT the democo pack. Must not fatal.
require acb_repo_root() . '/acb-site-connector/acb-site-connector.php';

// --- no fatal, zero democo code loaded --------------------------------------
acb_assert( true, 'connector boot completed without fatal (missing democo pack)' );
acb_assert( ! class_exists( 'ACB_Democo_Articles_Presentation' ), 'no democo class loaded without the pack: presentation absent' );
acb_assert( ! isset( $GLOBALS['acb_test_hooks']['get_the_archive_title'] ), 'no democo presentation filters registered' );

// --- unavailable surfaced, never fatal --------------------------------------
acb_assert( ACB_Connector_Customer_Modules::unavailable_modules() === array( 'democo' ), 'registry reports the enabled-but-undefined democo module as unavailable' );
$status = get_option( 'acb_connector_customer_modules_unavailable' );
acb_assert( is_array( $status ) && ( $status['modules'] ?? null ) === array( 'democo' ), 'unavailable-module status option recorded for democo' );
acb_assert( get_option( 'acb_connector_customer_modules' ) === array( 'democo' ), 'enabled-module configuration is preserved (nothing auto-disabled)' );
$audit = get_option( 'acb_connector_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'democo' ), 'migration audit untouched (no re-migration)' );

// --- connector keeps operating -----------------------------------------------
ACB_Connector_Auth::ensure_options();
acb_assert( get_option( ACB_Connector_Auth::OPTION_CREDENTIALS, null ) === array(), 'connector activation hook path completes (credentials option initialized)' );
acb_assert( isset( $GLOBALS['acb_test_hooks']['rest_api_init'] ), 'REST routes registered; connector operational without the democo pack' );

acb_test_finish( 'fixture-f-connector' );

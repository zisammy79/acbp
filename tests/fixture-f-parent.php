<?php
/**
 * Fixture F (parent, isolation under removal — ACBP-CUST1): democo-
 * CONFIGURED install (module enabled and pins seeded by an earlier
 * migration) booting the product WITHOUT the democo customer pack
 * installed. Mirrors fixture-c-parent's proof for Fresco, but for the
 * second (synthetic) customer — confirming the safe-degradation property
 * is a registry property, not something special-cased for Fresco.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://po-m.site';
$GLOBALS['wpdb']->customers[42] = array(
    'id'       => 42,
    'name'     => 'DemoCo (synthetic)',
    'site_url' => 'https://democo.example.invalid',
    'status'   => 'active',
);

// State left behind by an earlier migration on the democo install:
update_option( 'acb_customer_modules', array( 'democo' ) );
update_option( 'acb_customer_modules_migrated', array(
    'schema_version'   => '1.0',
    'migrated_at'      => '2026-07-15T00:00:00+00:00',
    'detected_modules' => array( 'democo' ),
    'seeded_options'   => array( 'acb_customer_site_pins' ),
) );
update_option( 'acb_customer_site_pins', array(
    42 => array(
        'host'             => 'democo.example.invalid',
        'site_url'         => 'https://democo.example.invalid',
        'connector_prefix' => 'https://democo.example.invalid/wp-json/acb-connector/v1/',
    ),
) );

// Boot the product WITHOUT the democo pack. Must not fatal.
require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // fires acb_init() exactly as WP would

// --- no fatal, zero democo code loaded --------------------------------------
acb_assert( true, 'product boot completed without fatal (missing democo pack)' );
acb_assert( ! class_exists( 'ACB_Democo_Content' ), 'no democo class loaded without the pack: content class absent' );
acb_assert( ! class_exists( 'ACB_Democo_Optional_Widget' ), 'no democo class loaded without the pack: optional widget absent' );

// --- unavailable surfaced, never fatal --------------------------------------
acb_assert( ACB_Customer_Modules::unavailable_modules() === array( 'democo' ), 'registry reports the enabled-but-undefined democo module as unavailable' );
$status = get_option( 'acb_customer_modules_unavailable' );
acb_assert( is_array( $status ) && ( $status['modules'] ?? null ) === array( 'democo' ), 'unavailable-module status option recorded for democo' );
acb_assert( get_option( 'acb_customer_modules' ) === array( 'democo' ), 'enabled-module configuration is preserved (nothing auto-disabled)' );
$audit = get_option( 'acb_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'democo' ), 'migration audit untouched (no re-migration)' );

// --- capability lookups degrade to null/typed-unavailable, never fatal -----
acb_assert( ACB_Customer_Modules::provider_class( 'democo_summary_content' ) === null, 'democo capability unavailable without the pack' );
acb_assert( ACB_Customer_Modules::provider_class( 'democo_optional_widget' ) === null, 'democo optional-widget capability unavailable without the pack' );
acb_assert( ACB_Customer_Modules::load_optional_class( 'ACB_Democo_Optional_Widget' ) === false, 'democo optional class not loadable without the pack' );

// --- rest of the product keeps operating: guard still works from the -------
// --- already-seeded pin option (independent of the pack's presence) --------
$ok = ACB_Customer_Site_Guard::validate_before_generation( 42, array(
    'scan_base_url'          => 'https://democo.example.invalid',
    'publication_target_url' => 'https://democo.example.invalid',
) );
acb_assert( is_array( $ok ) && $ok['passed'] === true, 'site guard still validates customer 42 from the previously-seeded pin configuration even with the pack absent' );
Autonomous_Content_Bot::get_instance()->activate();
acb_assert( is_array( get_option( 'acb_settings' ) ), 'activation path completes without the democo pack' );

acb_test_finish( 'fixture-f-parent' );

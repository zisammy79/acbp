<?php
/**
 * Fixture C (parent): fresco-CONFIGURED install (module enabled and pins
 * seeded by the earlier migration) booting the pack-extracted product
 * WITHOUT the customer pack installed.
 *
 * Asserts the missing-pack contract: no fatal, zero fresco classes
 * loaded, the module surfaced as unavailable (status option + registry
 * API), customer-capability lookups degrade to typed errors, and the
 * rest of the product (guard, activation) keeps operating.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://po-m.site';
$GLOBALS['wpdb']->customers[6] = array(
    'id'       => 6,
    'name'     => 'Customer Six',
    'site_url' => 'https://fresco.cafe',
    'status'   => 'active',
);

// State left behind by the ACBP-S2 migration on the fresco install:
update_option( 'acb_customer_modules', array( 'fresco' ) );
update_option( 'acb_customer_modules_migrated', array(
    'schema_version'   => '1.0',
    'migrated_at'      => '2026-07-14T00:00:00+00:00',
    'detected_modules' => array( 'fresco' ),
    'seeded_options'   => array( 'acb_customer_site_pins' ),
) );
update_option( 'acb_customer_site_pins', acb_expected_seeded_pins() );

// Boot the product WITHOUT the pack. Must not fatal.
require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // fires acb_init() exactly as WP would

// --- no fatal, zero fresco code loaded ------------------------------------
acb_assert( true, 'product boot completed without fatal (missing pack)' );
acb_assert( ! class_exists( 'ACB_Fresco_Month1_Content' ), 'no fresco class loaded without the pack: month1 absent' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'no fresco class loaded without the pack: premium method absent' );
acb_assert( ! class_exists( 'ACB_Fresco_Research_Packet' ), 'no fresco class loaded without the pack: research source absent' );

$loaded = acb_loaded_parent_customer_classes_mapped();
$expected = array_values( array_diff(
    acb_baseline_parent_customer_classes(),
    array( 'includes/customers/class-acb-fresco-month1-content.php' )
) );
acb_assert_same_set( $expected, $loaded, 'loaded customers class set == baseline minus the pack-supplied module (50 generic files)' );

// --- unavailable surfaced, never fatal ------------------------------------
acb_assert( ACB_Customer_Modules::unavailable_modules() === array( 'fresco' ), 'registry reports the enabled-but-undefined module as unavailable' );
$status = get_option( 'acb_customer_modules_unavailable' );
acb_assert( is_array( $status ) && ( $status['modules'] ?? null ) === array( 'fresco' ), 'unavailable-module status option recorded' );
acb_assert( get_option( 'acb_customer_modules' ) === array( 'fresco' ), 'enabled-module configuration is preserved (nothing auto-disabled)' );
$audit = get_option( 'acb_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'fresco' ), 'migration audit untouched (no re-migration)' );

// --- capability lookups degrade to typed errors ----------------------------
acb_assert( ACB_Customer_Modules::provider_class( 'month1_content' ) === null, 'month1 capability unavailable without the pack' );
acb_assert( ACB_Customer_Modules::provider_class( 'premium_content_method' ) === null, 'premium method capability unavailable without the pack' );
acb_assert( ACB_Customer_Modules::load_optional_class( 'ACB_Fresco_Premium_Content_Method' ) === false, 'optional class not loadable without the pack' );
$research = ACB_Customer_Research_Packet::build( 6, 'M1.2', array() );
acb_assert( is_wp_error( $research ) && $research->get_error_code() === 'acb_research_unavailable', 'research packet returns typed unavailable error, no fatal' );
$plan = ACB_Customer_Article_Section_Plan::build( array(), array(), 'M1.2' );
acb_assert( is_wp_error( $plan ) && $plan->get_error_code() === 'acb_section_plan_unavailable', 'section plan returns typed unavailable error, no fatal' );

// --- rest of the product keeps operating -----------------------------------
$ok = ACB_Customer_Site_Guard::validate_before_generation( 6, array(
    'scan_base_url'          => 'https://fresco.cafe',
    'publication_target_url' => 'https://fresco.cafe',
) );
acb_assert( is_array( $ok ) && $ok['passed'] === true, 'site guard still validates from seeded pin configuration' );
Autonomous_Content_Bot::get_instance()->activate();
acb_assert( is_array( get_option( 'acb_settings' ) ), 'activation path completes without the pack' );

acb_test_finish( 'fixture-c-parent' );

<?php
/**
 * Fixture B (parent): fresh, unconfigured install (no Fresco evidence:
 * no customer record 6, no options). Asserts the migration enables
 * nothing, zero customer-module (fresco) classes load, active config
 * contains zero fresco strings, and the activation path completes.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://second-customer-parent.example';
// No customer rows seeded; options empty.

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // fires acb_init() exactly as WP would

// --- migration: nothing detected, nothing enabled ------------------------
acb_assert( get_option( 'acb_customer_modules', array() ) === array(), 'no modules enabled on fresh install' );
$audit = get_option( 'acb_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array(), 'migration ran once, detected nothing, audited' );
acb_assert( get_option( 'acb_customer_site_pins', null ) === null, 'no customer pins seeded on fresh install' );

// --- zero customer-module classes loaded --------------------------------
$expected = array_values( array_diff(
    acb_baseline_parent_customer_classes(),
    array( 'includes/customers/class-acb-fresco-month1-content.php' )
) );
$loaded = acb_loaded_parent_customer_classes();
acb_assert_same_set( $expected, $loaded, 'unconfigured loaded customers class set == baseline minus gated customer module (50 files)' );
echo "ENUMERATED_PARENT_SET_B count=" . count( $loaded ) . "\n";
foreach ( $loaded as $f ) { echo "  $f\n"; }
acb_assert( ! class_exists( 'ACB_Fresco_Month1_Content' ), 'zero fresco classes loaded: month1 absent' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'zero fresco classes loaded: premium method absent' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Quality_Gate' ), 'zero fresco classes loaded: quality gate absent' );
acb_assert( ACB_Customer_Modules::load_optional_class( 'ACB_Fresco_Premium_Content_Method' ) === false, 'optional premium class NOT loadable with module disabled (registry gate holds)' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'optional premium class still absent after gated attempt' );

// --- zero fresco strings in active configuration -------------------------
$config_dump = strtolower( wp_json_encode( $GLOBALS['acb_test_options'] ) );
acb_assert( strpos( $config_dump, 'fresco' ) === false, 'zero fresco strings in active configuration (all options)' );

// --- guard behaves generically without pins ------------------------------
$GLOBALS['wpdb']->customers[9] = array( 'id' => 9, 'name' => 'Second Customer', 'site_url' => 'https://second-customer.example', 'status' => 'active' );
$ok = ACB_Customer_Site_Guard::validate_before_generation( 9, array(
    'scan_base_url'          => 'https://second-customer.example',
    'publication_target_url' => 'https://second-customer.example',
) );
acb_assert( is_array( $ok ) && $ok['passed'] === true && $ok['expected_customer_host'] === 'second-customer.example', 'guard validates a second customer with no pins configured' );
$parent_block = ACB_Customer_Site_Guard::validate_before_generation( 9, array( 'scan_base_url' => 'https://po-m.site' ) );
acb_assert( is_wp_error( $parent_block ), 'parent-host protection intact without pins' );

// --- activation path completes -------------------------------------------
Autonomous_Content_Bot::get_instance()->activate();
acb_assert( is_array( get_option( 'acb_settings' ) ), 'activation path completes on unconfigured install' );

acb_test_finish( 'fixture-b-parent' );

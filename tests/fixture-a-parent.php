<?php
/**
 * Fixture A (parent): existing Fresco-configured install upgrading to the
 * registry build.
 *
 * Seeds the exact evidence the migration keys on (customer record 6 with
 * site_url host fresco.cafe — what ACB_Customer_Site_Guard has validated
 * until now), no module options present, then boots the real plugin
 * loader and asserts:
 *  - migration one-time auto-enable of the fresco module (audited),
 *  - the enumerated loaded customers class set is IDENTICAL to the
 *    pre-registry hardcoded baseline (51 files, incl. month1 content),
 *  - the never-loaded classes stay never-loaded at boot,
 *  - guard pins seeded from config are byte-identical to the former
 *    constants, with identical trigger behavior,
 *  - migration idempotency,
 *  - activation path completes,
 *  - optional premium class stays gated behind the registry.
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

// Existing install: no registry options exist yet (pre-upgrade state).
require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // fires acb_init() exactly as WP would

// --- migration ---------------------------------------------------------
acb_assert( get_option( 'acb_customer_modules' ) === array( 'fresco' ), 'migration auto-enabled exactly the fresco module' );
$audit = get_option( 'acb_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'fresco' ), 'migration audit flag records detection' );
acb_assert( in_array( 'acb_customer_site_pins', (array) ( $audit['seeded_options'] ?? array() ), true ), 'migration audit records seeded pins option' );

// --- load set compat (the contract) ------------------------------------
$loaded = acb_loaded_parent_customer_classes();
acb_assert_same_set( acb_baseline_parent_customer_classes(), $loaded, 'fresco-configured loaded customers class set == pre-registry hardcoded baseline' );
echo "ENUMERATED_PARENT_SET_A count=" . count( $loaded ) . "\n";
foreach ( $loaded as $f ) { echo "  $f\n"; }
acb_assert( class_exists( 'ACB_Fresco_Month1_Content' ), 'month1 content class present (as today)' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'premium content method not loaded at boot (as today)' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Quality_Gate' ), 'premium quality gate never loaded (as today)' );

// --- guard pins identical ----------------------------------------------
acb_assert( get_option( 'acb_customer_site_pins' ) === acb_expected_seeded_pins(), 'seeded pins byte-identical to former hardcoded constants' );

$ok = ACB_Customer_Site_Guard::validate_before_generation( 6, array(
    'scan_base_url'          => 'https://fresco.cafe',
    'publication_target_url' => 'https://fresco.cafe',
    'connector_target_url'   => 'https://fresco.cafe/wp-json/acb-connector/v1/status',
) );
acb_assert( is_array( $ok ) && $ok['passed'] === true && $ok['expected_customer_host'] === 'fresco.cafe', 'pinned customer validation passes with identical expected host' );

$wrong_site = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'scan_base_url' => 'https://evil.example' ) );
acb_assert( is_wp_error( $wrong_site ) && $wrong_site->get_error_code() === ACB_Customer_Site_Guard::BLOCK_CODE, 'wrong scan host still blocked' );

$parent_site = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'publication_target_url' => 'https://po-m.site' ) );
acb_assert( is_wp_error( $parent_site ), 'parent-host publication target still blocked' );

$GLOBALS['wpdb']->customers[6]['site_url'] = 'https://other.example';
$bad_record = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'scan_base_url' => 'https://fresco.cafe' ) );
acb_assert( is_wp_error( $bad_record ), 'pinned-record mismatch still blocked (former FRESCO record check)' );
$GLOBALS['wpdb']->customers[6]['site_url'] = 'https://fresco.cafe';

acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://fresco.cafe/wp-json/acb-connector/v1/status' ) === true, 'pinned connector prefix allowed (as today)' );
acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://other.example/wp-json/acb-connector/v1/status' ) === false, 'foreign connector target rejected (as today)' );
acb_assert(
    ACB_Customer_Site_Guard::filter_fresco_internal_links( array( 'https://fresco.cafe/a', 'https://other.example/b' ) ) === array( 'https://fresco.cafe/a' ),
    'pinned internal-link filter identical to former hardcoded filter'
);

// --- idempotency ---------------------------------------------------------
$snapshot = $GLOBALS['acb_test_options'];
ACB_Customer_Modules::maybe_migrate();
acb_assert( $GLOBALS['acb_test_options'] === $snapshot, 'second maybe_migrate() is a no-op (idempotent)' );
update_option( 'acb_customer_modules', array() ); // operator disables module
ACB_Customer_Modules::maybe_migrate();
acb_assert( get_option( 'acb_customer_modules' ) === array(), 'migration never re-enables after operator disable' );
update_option( 'acb_customer_modules', array( 'fresco' ) );

// --- activation path -----------------------------------------------------
Autonomous_Content_Bot::get_instance()->activate();
acb_assert( is_array( get_option( 'acb_settings' ) ), 'activation path completes (defaults written)' );

// --- optional class gated through registry -------------------------------
acb_assert( ACB_Customer_Modules::load_optional_class( 'ACB_Fresco_Premium_Content_Method' ) === true, 'optional premium class loadable on demand with module enabled' );
acb_assert( class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'optional premium class present after registry load' );

acb_test_finish( 'fixture-a-parent' );

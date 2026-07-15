<?php
/**
 * Fixture D (parent, second-customer-alone — ACBP-CUST1): fresh install
 * with only the SYNTHETIC "democo" second-customer pack installed and its
 * customer record present. Fresco is entirely absent (no pack, no
 * customer record). Proves the registry generalizes to a customer other
 * than Fresco on its own: democo's classes load, its site-guard pin is
 * active, and zero Fresco strings/classes/pins exist anywhere in the
 * active load set or options.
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

// Only the democo pack is installed — Fresco pack is never required.
require acb_repo_root() . '/acb-customer-pack-democo/acb-customer-pack-democo.php';
require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // fires acb_init() exactly as WP would

// --- migration auto-enabled exactly democo, nothing else ------------------
acb_assert( get_option( 'acb_customer_modules' ) === array( 'democo' ), 'migration auto-enabled exactly the democo module (not fresco)' );
$audit = get_option( 'acb_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'democo' ), 'migration audit records democo detection only' );
acb_assert( in_array( 'acb_customer_site_pins', (array) ( $audit['seeded_options'] ?? array() ), true ), 'migration audit records seeded pins option' );
acb_assert( get_option( 'acb_customer_modules_unavailable' ) === false, 'no unavailable-module flag when the democo pack is present' );

// --- democo classes load correctly -----------------------------------------
acb_assert( class_exists( 'ACB_Democo_Content' ), 'democo base class loaded (files list) when the module is enabled' );
acb_assert( ! class_exists( 'ACB_Democo_Optional_Widget' ), 'democo optional class NOT loaded at boot (only on demand, as today for fresco)' );

// --- ADVERSARIAL: zero Fresco anything in the active load set --------------
$root = acb_repo_root() . '/';
$fresco_included = array();
foreach ( get_included_files() as $f ) {
    $rel = substr( $f, strlen( $root ) );
    if ( stripos( $rel, 'fresco' ) !== false ) {
        $fresco_included[] = $rel;
    }
}
acb_assert( $fresco_included === array(), 'zero fresco-named files present in the active load set (democo-alone)' );
acb_assert( ! class_exists( 'ACB_Fresco_Month1_Content' ), 'no fresco class exists: month1 absent' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'no fresco class exists: premium method absent' );
acb_assert( ! class_exists( 'ACB_Fresco_Research_Packet' ), 'no fresco class exists: research packet absent' );
acb_assert( ! class_exists( 'ACB_Fresco_Section_Plan' ), 'no fresco class exists: section plan absent' );

$config_dump = strtolower( wp_json_encode( $GLOBALS['acb_test_options'] ) );
acb_assert( strpos( $config_dump, 'fresco' ) === false, 'zero fresco strings anywhere in active configuration (all options)' );

// --- democo site-guard pin is active, and is NOT fresco's ------------------
$pins = get_option( 'acb_customer_site_pins' );
acb_assert(
    $pins === array(
        42 => array(
            'host'             => 'democo.example.invalid',
            'site_url'         => 'https://democo.example.invalid',
            'connector_prefix' => 'https://democo.example.invalid/wp-json/acb-connector/v1/',
        ),
    ),
    'seeded pins contain exactly the democo pin (customer 42), no fresco pin (customer 6) present'
);
acb_assert( ACB_Customer_Site_Guard::pin_for( 6 ) === null, 'no pin exists for the fresco customer id in a democo-alone install' );
acb_assert( ACB_Customer_Site_Guard::pinned_host_for( 42 ) === 'democo.example.invalid', 'democo pinned host is exactly democo.example.invalid' );
acb_assert( ACB_Customer_Site_Guard::pinned_host_for( 42 ) !== 'fresco.cafe', 'ADVERSARIAL: democo pinned host is NOT fresco.cafe' );
acb_assert( ACB_Customer_Site_Guard::is_pinned_host( 'democo.example.invalid' ) === true, 'democo.example.invalid recognized as a pinned host' );
acb_assert( ACB_Customer_Site_Guard::is_pinned_host( 'fresco.cafe' ) === false, 'ADVERSARIAL: fresco.cafe is NOT recognized as a pinned host in a democo-alone install' );

$ok = ACB_Customer_Site_Guard::validate_before_generation( 42, array(
    'scan_base_url'          => 'https://democo.example.invalid',
    'publication_target_url' => 'https://democo.example.invalid',
    'connector_target_url'   => 'https://democo.example.invalid/wp-json/acb-connector/v1/status',
) );
acb_assert( is_array( $ok ) && $ok['passed'] === true && $ok['expected_customer_host'] === 'democo.example.invalid', 'pinned democo customer validation passes with the correct expected host' );

$wrong_site = ACB_Customer_Site_Guard::validate_before_generation( 42, array( 'scan_base_url' => 'https://fresco.cafe' ) );
acb_assert( is_wp_error( $wrong_site ) && $wrong_site->get_error_code() === ACB_Customer_Site_Guard::BLOCK_CODE, 'ADVERSARIAL: attempting to validate customer 42 against fresco.cafe is blocked' );

// --- capability resolution scoped to democo only ---------------------------
acb_assert( ACB_Customer_Modules::provider_class( 'democo_summary_content' ) === 'ACB_Democo_Content', 'democo capability resolvable via the registry provider map' );
acb_assert( ACB_Customer_Modules::provider_class( 'democo_optional_widget' ) === 'ACB_Democo_Optional_Widget', 'democo optional-class capability resolvable on demand' );
acb_assert( class_exists( 'ACB_Democo_Optional_Widget' ), 'democo optional class present after registry provider load' );
acb_assert( ACB_Customer_Modules::provider_class( 'month1_content' ) === null, 'a fresco-shaped capability id resolves to nothing without the fresco pack' );
acb_assert( ACB_Customer_Modules::provider_class( 'premium_content_method' ) === null, 'fresco premium-method capability unresolvable without the fresco pack' );

// --- idempotency + activation ----------------------------------------------
$snapshot = $GLOBALS['acb_test_options'];
ACB_Customer_Modules::maybe_migrate();
acb_assert( $GLOBALS['acb_test_options'] === $snapshot, 'second maybe_migrate() is a no-op (idempotent)' );

Autonomous_Content_Bot::get_instance()->activate();
acb_assert( is_array( get_option( 'acb_settings' ) ), 'activation path completes (defaults written)' );

acb_test_finish( 'fixture-d-parent' );

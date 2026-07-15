<?php
/**
 * Fixture E (parent, co-existence — ACBP-CUST1): both "fresco" and
 * "democo" enabled simultaneously on the same parent install. Proves both
 * load correctly and each site-guard pin/provider resolves to the correct
 * customer for the correct context, with neither leaking into the
 * other's config/options/content. Genuinely adversarial: actively
 * attempts cross-customer validation (democo's domain against fresco's
 * customer id and vice versa) and asserts it is blocked.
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
$GLOBALS['wpdb']->customers[42] = array(
    'id'       => 42,
    'name'     => 'DemoCo (synthetic)',
    'site_url' => 'https://democo.example.invalid',
    'status'   => 'active',
);

// Both customer packs installed and active together.
require acb_repo_root() . '/acb-customer-pack-fresco/acb-customer-pack-fresco.php';
require acb_repo_root() . '/acb-customer-pack-democo/acb-customer-pack-democo.php';
require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // fires acb_init() exactly as WP would

// --- migration detected + enabled both, independently ----------------------
$enabled = get_option( 'acb_customer_modules' );
sort( $enabled );
acb_assert( $enabled === array( 'democo', 'fresco' ), 'migration auto-enabled both modules' );
$audit = get_option( 'acb_customer_modules_migrated' );
$detected = is_array( $audit ) ? $audit['detected_modules'] : array();
sort( $detected );
acb_assert( $detected === array( 'democo', 'fresco' ), 'migration audit records both detections' );
acb_assert( get_option( 'acb_customer_modules_unavailable' ) === false, 'no unavailable-module flag when both packs are present' );

// --- both classes load --------------------------------------------------
acb_assert( class_exists( 'ACB_Fresco_Month1_Content' ), 'fresco base class loaded' );
acb_assert( class_exists( 'ACB_Democo_Content' ), 'democo base class loaded' );

// --- ADVERSARIAL: pins for both customers co-exist in the SHARED option, ---
// --- neither overwriting the other --------------------------------------
$pins = get_option( 'acb_customer_site_pins' );
acb_assert(
    isset( $pins[6] ) && isset( $pins[42] ),
    'the shared acb_customer_site_pins option contains BOTH customer pins after both packs seed it'
);
acb_assert( $pins[6]['host'] === 'fresco.cafe', "fresco customer's pin host is fresco.cafe" );
acb_assert( $pins[42]['host'] === 'democo.example.invalid', "democo customer's pin host is democo.example.invalid" );
acb_assert( $pins[6]['host'] !== $pins[42]['host'], 'ADVERSARIAL: fresco pin host and democo pin host are not equal' );

acb_assert( ACB_Customer_Site_Guard::pinned_host_for( 6 ) === 'fresco.cafe', 'pinned_host_for(6) resolves to fresco.cafe' );
acb_assert( ACB_Customer_Site_Guard::pinned_host_for( 42 ) === 'democo.example.invalid', 'pinned_host_for(42) resolves to democo.example.invalid' );
acb_assert( ACB_Customer_Site_Guard::pinned_host_for( 6 ) !== 'democo.example.invalid', "ADVERSARIAL: fresco customer's pin is NOT democo's domain" );
acb_assert( ACB_Customer_Site_Guard::pinned_host_for( 42 ) !== 'fresco.cafe', "ADVERSARIAL: democo customer's pin is NOT fresco's domain" );

acb_assert( ACB_Customer_Site_Guard::is_pinned_host( 'fresco.cafe' ) === true, 'fresco.cafe recognized as pinned' );
acb_assert( ACB_Customer_Site_Guard::is_pinned_host( 'democo.example.invalid' ) === true, 'democo.example.invalid recognized as pinned' );
acb_assert( ACB_Customer_Site_Guard::is_pinned_host( 'unrelated-third-site.example' ) === false, 'an unrelated third host is not pinned by either customer' );

// --- each guard context resolves to the correct customer only --------------
$fresco_ok = ACB_Customer_Site_Guard::validate_before_generation( 6, array(
    'scan_base_url'          => 'https://fresco.cafe',
    'publication_target_url' => 'https://fresco.cafe',
) );
acb_assert( is_array( $fresco_ok ) && $fresco_ok['passed'] === true && $fresco_ok['expected_customer_host'] === 'fresco.cafe', 'customer 6 validates correctly against fresco.cafe' );

$democo_ok = ACB_Customer_Site_Guard::validate_before_generation( 42, array(
    'scan_base_url'          => 'https://democo.example.invalid',
    'publication_target_url' => 'https://democo.example.invalid',
) );
acb_assert( is_array( $democo_ok ) && $democo_ok['passed'] === true && $democo_ok['expected_customer_host'] === 'democo.example.invalid', 'customer 42 validates correctly against democo.example.invalid' );

// ADVERSARIAL cross-contamination attempts: each customer's OWN id must be
// rejected when validated against the OTHER customer's domain.
$cross_1 = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'scan_base_url' => 'https://democo.example.invalid' ) );
acb_assert( is_wp_error( $cross_1 ) && $cross_1->get_error_code() === ACB_Customer_Site_Guard::BLOCK_CODE, 'ADVERSARIAL: fresco customer id (6) validated against democo domain is BLOCKED, not silently accepted' );

$cross_2 = ACB_Customer_Site_Guard::validate_before_generation( 42, array( 'scan_base_url' => 'https://fresco.cafe' ) );
acb_assert( is_wp_error( $cross_2 ) && $cross_2->get_error_code() === ACB_Customer_Site_Guard::BLOCK_CODE, 'ADVERSARIAL: democo customer id (42) validated against fresco domain is BLOCKED, not silently accepted' );

// ADVERSARIAL: connector-target allowlist is per-pin, not global — a
// customer's connector prefix must not authorize a different customer id.
acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://fresco.cafe/wp-json/acb-connector/v1/status', 42 ) === false, "ADVERSARIAL: fresco's connector prefix does NOT authorize customer 42 (democo)" );
acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://democo.example.invalid/wp-json/acb-connector/v1/status', 6 ) === false, "ADVERSARIAL: democo's connector prefix does NOT authorize customer 6 (fresco)" );
acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://fresco.cafe/wp-json/acb-connector/v1/status', 6 ) === true, "fresco's own connector prefix authorizes customer 6" );
acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://democo.example.invalid/wp-json/acb-connector/v1/status', 42 ) === true, "democo's own connector prefix authorizes customer 42" );

// ADVERSARIAL: pinned-internal-link filter must keep links to BOTH
// customers' pinned hosts but reject an unrelated third host, proving the
// pin set is a real union, not a last-writer-wins collapse.
$filtered = ACB_Customer_Site_Guard::filter_pinned_internal_links( array(
    'https://fresco.cafe/a',
    'https://democo.example.invalid/b',
    'https://unrelated-third-site.example/c',
) );
sort( $filtered );
$expected_filtered = array( 'https://democo.example.invalid/b', 'https://fresco.cafe/a' );
sort( $expected_filtered );
acb_assert( $filtered === $expected_filtered, 'pinned internal-link filter keeps both pinned hosts and drops the unrelated third host' );

// --- capability resolution: each module's own capability id resolves to ---
// --- its own class, unaffected by the other module being enabled too -----
acb_assert( ACB_Customer_Modules::provider_class( 'month1_content' ) === 'ACB_Fresco_Month1_Content', 'fresco capability resolves to the fresco class with democo also enabled' );
acb_assert( ACB_Customer_Modules::provider_class( 'premium_content_method' ) === 'ACB_Fresco_Premium_Content_Method', 'fresco premium-method capability still resolves correctly' );
acb_assert( ACB_Customer_Modules::provider_class( 'democo_summary_content' ) === 'ACB_Democo_Content', 'democo capability resolves to the democo class with fresco also enabled' );
acb_assert( ACB_Customer_Modules::provider_class( 'democo_optional_widget' ) === 'ACB_Democo_Optional_Widget', 'democo optional-class capability still resolves correctly' );
acb_assert( ACB_Customer_Modules::unavailable_modules() === array(), 'zero unavailable modules with both packs present' );

acb_test_finish( 'fixture-e-parent' );

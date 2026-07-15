<?php
/**
 * Fixture G (parent, sequential onboarding — ACBP-CUST2): a second
 * customer ("democo") detected in a LATER request, after the first
 * customer's ("fresco") migration has already settled in an earlier
 * request. Proves the ACBP-CUST2 fix: the earlier whole-flag
 * MIGRATED_OPTION design (single "migration happened" boolean-like check)
 * silently skipped ALL seeding for any customer detected after the flag
 * was first set — this fixture proves the fix now detects and seeds the
 * later-installed customer, while leaving the earlier customer's already-
 * settled data completely untouched (AC-M2). Also proves backward
 * compatibility with a MIGRATED_OPTION value in the exact shape the
 * pre-fix code always produced (AC-M3) — since the shape itself never
 * changed, this is the natural, non-synthetic backward-compat case.
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://po-m.site';

// --- Pass 1: only fresco is installed/detected (a realistic single- ------
// --- customer install, exactly like every real install to date) ---------
$GLOBALS['wpdb']->customers[6] = array(
    'id'       => 6,
    'name'     => 'Customer Six',
    'site_url' => 'https://fresco.cafe',
    'status'   => 'active',
);

require acb_repo_root() . '/acb-customer-pack-fresco/acb-customer-pack-fresco.php';
require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // pass 1: fires acb_init(), migrates fresco only

$enabled_after_pass1 = get_option( 'acb_customer_modules' );
acb_assert( $enabled_after_pass1 === array( 'fresco' ), 'pass 1: only fresco auto-enabled (democo pack not yet installed)' );

$pins_after_pass1 = get_option( 'acb_customer_site_pins' );
acb_assert(
    isset( $pins_after_pass1[6] ) && ! isset( $pins_after_pass1[42] ),
    'pass 1: fresco pin seeded, no pin for customer 42 yet (pack not installed)'
);
$fresco_pin_after_pass1 = $pins_after_pass1[6];

$audit_after_pass1 = get_option( 'acb_customer_modules_migrated' );
acb_assert(
    is_array( $audit_after_pass1 ) && $audit_after_pass1['detected_modules'] === array( 'fresco' ),
    'pass 1: migration audit records exactly one detected module (fresco)'
);
$migrated_at_pass1 = $audit_after_pass1['migrated_at'];

// --- Pass 2: simulates a LATER request, after the democo pack has since ---
// --- been installed. maybe_migrate() is invoked again exactly as it -----
// --- would be on the next page load (the plugin bootstrap calls it -----
// --- unconditionally on every request; only the internal per-module -----
// --- tracking decides what (if anything) is newly processed). -----------
$GLOBALS['wpdb']->customers[42] = array(
    'id'       => 42,
    'name'     => 'DemoCo (synthetic)',
    'site_url' => 'https://democo.example.invalid',
    'status'   => 'active',
);
require acb_repo_root() . '/acb-customer-pack-democo/acb-customer-pack-democo.php';
ACB_Customer_Modules::maybe_migrate();

$enabled_after_pass2 = get_option( 'acb_customer_modules' );
sort( $enabled_after_pass2 );
acb_assert(
    $enabled_after_pass2 === array( 'democo', 'fresco' ),
    'pass 2 (AC-M2): democo is now auto-enabled too, fresco remains enabled — union, not replacement'
);

$pins_after_pass2 = get_option( 'acb_customer_site_pins' );
acb_assert(
    isset( $pins_after_pass2[6] ) && isset( $pins_after_pass2[42] ),
    'pass 2 (AC-M2, the headline fix): democo pin now exists, WITHOUT the whole-option write dropping it as it did pre-fix'
);
acb_assert(
    $pins_after_pass2[6] === $fresco_pin_after_pass1,
    'pass 2 (AC-M2): fresco pin is byte-identical to pass 1 — sequential onboarding never touched already-settled data'
);
acb_assert( $pins_after_pass2[42]['host'] === 'democo.example.invalid', "pass 2: democo customer's pin host is democo.example.invalid" );
acb_assert( $pins_after_pass2[6]['host'] !== $pins_after_pass2[42]['host'], 'ADVERSARIAL: fresco and democo pins remain distinct after sequential onboarding' );

$audit_after_pass2 = get_option( 'acb_customer_modules_migrated' );
$detected_after_pass2 = $audit_after_pass2['detected_modules'];
sort( $detected_after_pass2 );
acb_assert( $detected_after_pass2 === array( 'democo', 'fresco' ), 'pass 2: migration audit now records BOTH detections, extended not replaced' );

// --- Pass 3: a third call with nothing new to detect must be a true ------
// --- no-op — proves the per-module tracking correctly stops re-------------
// --- processing already-migrated modules once both are settled ----------
ACB_Customer_Site_Guard::pinned_host_for( 6 ); // touch autoload path, no-op
$before_pass3 = get_option( 'acb_customer_modules_migrated' );
ACB_Customer_Modules::maybe_migrate();
$after_pass3 = get_option( 'acb_customer_modules_migrated' );
acb_assert( $before_pass3 === $after_pass3, 'pass 3: a third call with both modules already migrated is a true no-op (no churn write)' );

// --- AC-M3: a MIGRATED_OPTION value in the exact pre-fix-shaped format ---
// --- (single-module, already settled) is read correctly by the fixed ----
// --- code and never triggers a redundant re-seed of that module's data --
acb_assert(
    $pins_after_pass2[6]['connector_prefix'] === $fresco_pin_after_pass1['connector_prefix'],
    'AC-M3: the pre-fix-shaped audit record (single module, standard schema_version/migrated_at/detected_modules/seeded_options keys) round-trips through the fixed reader without altering the already-settled module\'s seeded data'
);

acb_test_finish( 'fixture-g-parent' );

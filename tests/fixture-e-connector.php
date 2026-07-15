<?php
/**
 * Fixture E (connector, co-existence — ACBP-CUST1): both "fresco" and
 * "democo" connector modules enabled simultaneously (operator config, the
 * same shape a single connector install can carry even though a given
 * site's home_url can only ever match one customer's detect()). Proves
 * both module file sets load without conflict, and that presentation
 * boot's own site-context self-gate means only the module matching the
 * CURRENT site actually activates its filters — the other module's
 * filter never leaks onto this site even though it is "enabled".
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

// This connector's own site is fresco's (host fresco.cafe). Operator has
// ALSO enabled the democo module config (e.g. a staging/shared config),
// which must not cause democo's presentation to activate here.
$GLOBALS['acb_test_home_url'] = 'https://fresco.cafe';
update_option( 'acb_connector_customer_modules', array( 'fresco', 'democo' ) );

require acb_repo_root() . '/acb-connector-pack-fresco/acb-connector-pack-fresco.php';
require acb_repo_root() . '/acb-connector-pack-democo/acb-connector-pack-democo.php';
require acb_repo_root() . '/acb-site-connector/acb-site-connector.php';

// --- both modules' file sets load without conflict --------------------------
acb_assert( get_option( 'acb_connector_customer_modules' ) === array( 'fresco', 'democo' ), 'operator-configured enabled-module list is preserved exactly (not migrated over)' );
acb_assert( class_exists( 'ACB_Fresco_Articles_Presentation' ), 'fresco presentation class file loaded (enabled)' );
acb_assert( class_exists( 'ACB_Democo_Articles_Presentation' ), 'democo presentation class file loaded (enabled)' );
acb_assert( ACB_Connector_Customer_Modules::unavailable_modules() === array(), 'zero unavailable modules with both connector packs present' );

// --- ADVERSARIAL: only the module matching THIS site's context activates ---
// --- its filter; the other module's filter must not register at all -------
$hooked = $GLOBALS['acb_test_hooks']['get_the_archive_title'] ?? array();
acb_assert( count( $hooked ) === 1, "exactly one presentation registered 'get_the_archive_title' on this fresco-hosted site (not two)" );
acb_assert( apply_filters( 'get_the_archive_title', 'Unrelated Title' ) === 'Unrelated Title', "on a fresco-hosted site, the archive title is unaffected outside the fresco category gate — proves democo's unconditional title override did NOT leak in" );
acb_assert( apply_filters( 'get_the_archive_title', 'Unrelated Title' ) !== 'DemoCo Articles (synthetic)', "ADVERSARIAL: democo's fixed title string never appears on a fresco-hosted site even though the democo module is enabled" );

acb_test_finish( 'fixture-e-connector' );

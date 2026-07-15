<?php
/**
 * Plugin Name: ACB Connector Pack — DemoCo (SYNTHETIC / VALIDATION ONLY)
 * Plugin URI:  https://po-m.site
 * Description: SYNTHETIC, validation-only second customer pack for the
 *              ACB Site Connector. This is NOT a real customer and is
 *              never intended to ship to or represent an actual
 *              production customer — it exists purely to prove
 *              (ACBP-CUST1) that the connector's config-driven
 *              customer-module registry
 *              (class-acb-connector-customer-modules.php) genuinely
 *              generalizes to a second, independent customer. Registers
 *              the "democo" module purely through the connector's
 *              customer-module registry filter, using a fictitious
 *              reserved test domain (democo.example.invalid) so it can
 *              never be confused with a real customer install. The
 *              connector ships no democo code; this pack is additive and
 *              self-contained.
 * Version: 1.0.0
 * Requires Connector Version: 1.3.0
 * Author: Parent Ops (validation artifact — ACBP-CUST1)
 * License: Proprietary
 * Text Domain: acb-connector-pack-democo
 *
 * @package ACB_Connector_Pack_Democo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'ACB_CONNECTOR_PACK_DEMOCO_DIR' ) ) {
    define( 'ACB_CONNECTOR_PACK_DEMOCO_DIR', plugin_dir_path( __FILE__ ) );
}

/**
 * Register the democo module definition into the connector registry.
 *
 * Runs whether or not the connector plugin is active; without the
 * connector the filter simply never fires and the pack stays inert
 * (standalone-safe) — identical mechanism to acb-connector-pack-fresco.
 *
 * @param mixed $definitions Definitions accumulated so far.
 * @return array
 */
function acb_connector_pack_democo_definitions( $definitions ): array {
    $definitions = is_array( $definitions ) ? $definitions : array();
    $own         = include ACB_CONNECTOR_PACK_DEMOCO_DIR . 'includes/customer-module-definitions.php';
    if ( is_array( $own ) ) {
        $definitions = array_merge( $definitions, $own );
    }
    return $definitions;
}
add_filter( 'acb_connector_customer_module_definitions', 'acb_connector_pack_democo_definitions' );

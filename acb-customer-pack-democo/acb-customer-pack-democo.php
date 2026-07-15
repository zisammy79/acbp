<?php
/**
 * Plugin Name: ACB Customer Pack — DemoCo (SYNTHETIC / VALIDATION ONLY)
 * Plugin URI:  https://po-m.site
 * Description: SYNTHETIC, validation-only second customer pack. This is
 *              NOT a real customer and is never intended to ship to or
 *              represent an actual production customer — it exists purely
 *              to prove (ACBP-CUST1) that the product's config-driven
 *              customer-module registry (class-acb-customer-modules.php)
 *              genuinely generalizes to a second, independent customer,
 *              not merely the one customer (Fresco) it happened to be
 *              extracted from. It registers the "democo" customer module
 *              purely through the product's customer-module registry
 *              filters, using a fictitious reserved test domain
 *              (democo.example.invalid, RFC 2606-style, never routable
 *              and never a real site) so it can never be confused with a
 *              real customer install. The product ships no democo code;
 *              this pack is additive and self-contained.
 * Version: 1.0.0
 * Requires Product Version: 2.2.0
 * Author: Parent Ops (validation artifact — ACBP-CUST1)
 * License: Proprietary
 * Text Domain: acb-customer-pack-democo
 *
 * @package ACB_Customer_Pack_Democo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'ACB_CUSTOMER_PACK_DEMOCO_DIR' ) ) {
    define( 'ACB_CUSTOMER_PACK_DEMOCO_DIR', plugin_dir_path( __FILE__ ) );
}

/**
 * Register the democo module definition into the product registry.
 *
 * Runs whether or not the parent plugin is active; without the parent the
 * filter simply never fires and the pack stays inert (standalone-safe) —
 * identical mechanism to acb-customer-pack-fresco.
 *
 * @param mixed $definitions Definitions accumulated so far.
 * @return array
 */
function acb_customer_pack_democo_definitions( $definitions ): array {
    $definitions = is_array( $definitions ) ? $definitions : array();
    $own         = include ACB_CUSTOMER_PACK_DEMOCO_DIR . 'includes/customer-module-definitions.php';
    if ( is_array( $own ) ) {
        $definitions = array_merge( $definitions, $own );
    }
    return $definitions;
}
add_filter( 'acb_customer_module_definitions', 'acb_customer_pack_democo_definitions' );

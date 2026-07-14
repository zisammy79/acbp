<?php
/**
 * Plugin Name: ACB Customer Pack — Fresco
 * Plugin URI:  https://po-m.site
 * Description: Fresco customer pack for the Autonomous Content Bot parent plugin. Registers the Fresco customer module (content, premium method, research/section-plan sources, campaign knowledge) purely through the product's customer-module registry filters. The product ships no Fresco code; installing this pack alongside it restores identical Fresco behavior.
 * Version: 1.0.0
 * Requires Product Version: 2.2.0
 * Author: Parent Ops
 * License: Proprietary
 * Text Domain: acb-customer-pack-fresco
 *
 * @package ACB_Customer_Pack_Fresco
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'ACB_CUSTOMER_PACK_FRESCO_DIR' ) ) {
    define( 'ACB_CUSTOMER_PACK_FRESCO_DIR', plugin_dir_path( __FILE__ ) );
}

/**
 * Register the Fresco module definition into the product registry.
 *
 * Runs whether or not the parent plugin is active; without the parent the
 * filter simply never fires and the pack stays inert (standalone-safe).
 *
 * @param mixed $definitions Definitions accumulated so far.
 * @return array
 */
function acb_customer_pack_fresco_definitions( $definitions ): array {
    $definitions = is_array( $definitions ) ? $definitions : array();
    $own         = include ACB_CUSTOMER_PACK_FRESCO_DIR . 'includes/customer-module-definitions.php';
    if ( is_array( $own ) ) {
        $definitions = array_merge( $definitions, $own );
    }
    return $definitions;
}
add_filter( 'acb_customer_module_definitions', 'acb_customer_pack_fresco_definitions' );

// Fresco campaign knowledge: data-only filter payloads consumed by the
// product's generic pipeline/gate classes (active only while the fresco
// module is enabled in the product registry).
require_once ACB_CUSTOMER_PACK_FRESCO_DIR . 'includes/class-acb-fresco-knowledge.php';
ACB_Fresco_Knowledge::register();

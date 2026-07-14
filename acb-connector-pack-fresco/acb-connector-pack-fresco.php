<?php
/**
 * Plugin Name: ACB Connector Pack — Fresco
 * Plugin URI:  https://po-m.site
 * Description: Fresco customer pack for the ACB Site Connector. Registers the Fresco articles presentation module purely through the connector's customer-module registry filter. The connector ships no Fresco code; installing this pack alongside it restores identical Fresco behavior.
 * Version: 1.0.0
 * Requires Connector Version: 1.3.0
 * Author: Parent Ops
 * License: Proprietary
 * Text Domain: acb-connector-pack-fresco
 *
 * @package ACB_Connector_Pack_Fresco
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'ACB_CONNECTOR_PACK_FRESCO_DIR' ) ) {
    define( 'ACB_CONNECTOR_PACK_FRESCO_DIR', plugin_dir_path( __FILE__ ) );
}

/**
 * Register the Fresco module definition into the connector registry.
 *
 * Runs whether or not the connector plugin is active; without the
 * connector the filter simply never fires and the pack stays inert
 * (standalone-safe).
 *
 * @param mixed $definitions Definitions accumulated so far.
 * @return array
 */
function acb_connector_pack_fresco_definitions( $definitions ): array {
    $definitions = is_array( $definitions ) ? $definitions : array();
    $own         = include ACB_CONNECTOR_PACK_FRESCO_DIR . 'includes/customer-module-definitions.php';
    if ( is_array( $own ) ) {
        $definitions = array_merge( $definitions, $own );
    }
    return $definitions;
}
add_filter( 'acb_connector_customer_module_definitions', 'acb_connector_pack_fresco_definitions' );

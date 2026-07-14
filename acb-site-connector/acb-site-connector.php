<?php
/**
 * Plugin Name: ACB Site Connector
 * Description: Connector plugin for ACB Customers. Pairs with the parent ACB site and exposes authenticated endpoints.
 * Version: 1.3.0
 * Author: Autonomous Content Bot Team
 * License: GPL v2 or later
 * Text Domain: acb-site-connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'ACB_CONNECTOR_VERSION', '1.3.0' );
define( 'ACB_CONNECTOR_DIR', plugin_dir_path( __FILE__ ) );

require_once ACB_CONNECTOR_DIR . 'includes/class-connector-auth.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-pairing.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-scanner.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-publication-validator.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-publisher.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-rest.php';
// Customer modules: customer-specific presentation loads only via the
// config-driven registry (option acb_connector_customer_modules). Loading
// happens here — the exact position of the former hard require — so the
// load order for an enabled module is unchanged.
require_once ACB_CONNECTOR_DIR . 'includes/class-acb-connector-customer-modules.php';
ACB_Connector_Customer_Modules::maybe_migrate();
ACB_Connector_Customer_Modules::load_enabled();
require_once ACB_CONNECTOR_DIR . 'admin/class-connector-settings-page.php';

add_action( 'rest_api_init', array( 'ACB_Connector_REST', 'register_routes' ) );
add_action( 'admin_menu', array( 'ACB_Connector_Settings_Page', 'register_menu' ) );
add_action( 'admin_post_acb_connector_pair', array( 'ACB_Connector_Settings_Page', 'handle_pair_request' ) );
add_action( 'admin_post_acb_connector_disconnect', array( 'ACB_Connector_Settings_Page', 'handle_disconnect_request' ) );

register_activation_hook( __FILE__, array( 'ACB_Connector_Auth', 'ensure_options' ) );

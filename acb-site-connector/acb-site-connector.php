<?php
/**
 * Plugin Name: ACB Site Connector
 * Description: Connector plugin for ACB Customers. Pairs with the parent ACB site and exposes authenticated endpoints.
 * Version: 1.2.1
 * Author: Autonomous Content Bot Team
 * License: GPL v2 or later
 * Text Domain: acb-site-connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'ACB_CONNECTOR_VERSION', '1.2.1' );
define( 'ACB_CONNECTOR_DIR', plugin_dir_path( __FILE__ ) );

require_once ACB_CONNECTOR_DIR . 'includes/class-connector-auth.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-pairing.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-scanner.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-publication-validator.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-publisher.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-connector-rest.php';
require_once ACB_CONNECTOR_DIR . 'includes/class-fresco-articles-presentation.php';
require_once ACB_CONNECTOR_DIR . 'admin/class-connector-settings-page.php';

add_action( 'rest_api_init', array( 'ACB_Connector_REST', 'register_routes' ) );
add_action( 'admin_menu', array( 'ACB_Connector_Settings_Page', 'register_menu' ) );
add_action( 'admin_post_acb_connector_pair', array( 'ACB_Connector_Settings_Page', 'handle_pair_request' ) );
add_action( 'admin_post_acb_connector_disconnect', array( 'ACB_Connector_Settings_Page', 'handle_disconnect_request' ) );

register_activation_hook( __FILE__, array( 'ACB_Connector_Auth', 'ensure_options' ) );

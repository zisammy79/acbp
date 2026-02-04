<?php
/**
 * Plugin Name: Autonomous Content Bot (Minimal Safe Mode)
 * Plugin URI: https://example.com/autonomous-content-bot
 * Description: Minimal version to test activation - NO FEATURES LOADED
 * Version: 1.0.0-minimal
 * Author: Autonomous Content Bot Team
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Just define constants
define( 'ACB_VERSION', '1.0.0' );
define( 'ACB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

// Add a simple admin notice
add_action( 'admin_notices', function() {
    echo '<div class="notice notice-success is-dismissible">';
    echo '<p><strong>✅ Autonomous Content Bot (Minimal Mode) activated successfully!</strong></p>';
    echo '<p>This is a test version with NO features loaded. It proves your server CAN run the plugin.</p>';
    echo '<p><strong>PHP Version:</strong> ' . PHP_VERSION . '</p>';
    echo '<p><strong>Plugin Directory:</strong> ' . ACB_PLUGIN_DIR . '</p>';
    echo '<p>Now upload the Error Detector plugin to find what\'s wrong with the full version.</p>';
    echo '</div>';
});

// Log successful activation
error_log( 'ACB MINIMAL: Plugin activated successfully on PHP ' . PHP_VERSION );

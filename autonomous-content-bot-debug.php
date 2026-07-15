<?php
/**
 * Plugin Name: Autonomous Content Bot (Debug Mode)
 * Plugin URI: https://example.com/autonomous-content-bot
 * Description: DEBUG VERSION - Helps identify activation errors
 * Version: 1.0.0-debug
 * Author: Autonomous Content Bot Team
 * Requires at least: 5.8
 * Requires PHP: 8.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Enable error logging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Log activation attempt
error_log('ACB: Starting plugin activation...');

// Check PHP version
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
    wp_die( 'Autonomous Content Bot requires PHP 7.4 or higher. Your server is running PHP ' . PHP_VERSION );
}

error_log('ACB: PHP version check passed: ' . PHP_VERSION);

// Define constants
define( 'ACB_VERSION', '1.0.0' );
define( 'ACB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

error_log('ACB: Constants defined');

// Try to load each file individually with error handling
$required_files = array(
    'includes/class-content-state.php',
    'includes/llm-providers/interface-llm-provider.php',
    'includes/llm-providers/class-base-llm-provider.php',
    'includes/llm-providers/class-openai-client.php',
    'includes/llm-providers/class-anthropic-client.php',
    'includes/llm-providers/class-google-client.php',
    'includes/class-llm-client.php',
    'includes/class-base-agent.php',
    'includes/class-orchestrator.php',
    'includes/agents/class-content-analysis-agent.php',
    'includes/agents/class-topic-selection-agent.php',
    'includes/agents/class-seo-analysis-agent.php',
    'includes/agents/class-article-generation-agent.php',
    'includes/agents/class-image-prompt-agent.php',
    'includes/agents/class-image-generation-agent.php',
    'includes/agents/class-wordpress-publisher-agent.php',
    'includes/agents/class-analytics-agent.php',
    'includes/agents/class-content-refresh-agent.php',
    'includes/agents/class-internal-linking-agent.php',
    'includes/agents/class-social-promotion-agent.php',
);

foreach ( $required_files as $file ) {
    $full_path = ACB_PLUGIN_DIR . $file;
    if ( ! file_exists( $full_path ) ) {
        wp_die( "ACB: Required file missing: {$file}" );
    }
    
    error_log("ACB: Loading {$file}...");
    
    try {
        require_once $full_path;
        error_log("ACB: ✓ Loaded {$file}");
    } catch ( Throwable $e ) {
        error_log("ACB: ✗ ERROR loading {$file}: " . $e->getMessage());
        wp_die( "ACB: Error loading {$file}: " . $e->getMessage() );
    }
}

error_log('ACB: All files loaded successfully!');

add_action( 'admin_notices', function() {
    echo '<div class="notice notice-success"><p><strong>Autonomous Content Bot Debug Mode:</strong> All files loaded successfully! Check error log for details. You can now deactivate this and activate the regular plugin.</p></div>';
});

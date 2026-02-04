<?php
/**
 * Script to publish content to WordPress.
 */

// This script is intended to be run from the command line.
if ( defined( 'ABSPATH' ) ) {
    return;
}

// Find and load wp-load.php
$wp_load_path = '';
$path = __DIR__;
for ( $i = 0; $i < 5; $i++ ) {
    if ( file_exists( $path . '/wp-load.php' ) ) {
        $wp_load_path = $path . '/wp-load.php';
        break;
    }
    $path = dirname( $path );
}

if ( ! $wp_load_path ) {
    die( "Failed to find wp-load.php. Please specify the path to your WordPress installation." );
}

require_once $wp_load_path;

// Load plugin dependencies
require_once __DIR__ . '/includes/class-content-state.php';
require_once __DIR__ . '/includes/class-base-agent.php';
require_once __DIR__ . '/includes/agents/class-wordpress-publisher-agent.php';

// Prevent the script from being executed directly from a web browser.
if ( ! defined('WP_CLI') && php_sapi_name() !== 'cli' ) {
    die( 'This script can only be run from the command line.' );
}

// The content to be published
$title = "Supercharge Your Business Growth with Strategic IT";
$content = <<<EOT
In today's fast-paced digital world, technology is more than just a tool – it's a critical driver of business growth. From streamlining your operations to securing your valuable data, a strategic approach to IT can be the key to unlocking your company's full potential.

But managing your IT infrastructure can be a complex and time-consuming task, diverting your focus from what you do best: running your business. This is where a trusted IT partner comes in.

A dedicated team of IT experts can provide you with the peace of mind that comes from knowing your technology is in good hands. They can help you:

*   **Boost Productivity:** By ensuring your systems are running smoothly and your team has the tools they need to collaborate effectively.
*   **Enhance Security:** By implementing robust security measures to protect your business from cyber threats.
*   **Embrace Innovation:** By helping you leverage the latest technologies to gain a competitive edge.

By partnering with the right IT provider, you can transform your technology from a source of stress into a powerful engine for growth.
EOT;

try {
    // 1. Create a Content State
    $state = new ACB_Content_State();
    $state->article_title = $title;
    $state->generated_article_html = $content;

    // 2. Instantiate the Publisher Agent
    $publisher = new ACB_WordPress_Publisher_Agent( array() );

    // 3. Execute the publishing
    $final_state = $publisher->execute( $state );

    if ( $final_state->status === 'published' ) {
        echo "Post published successfully!\n";
        echo "Post ID: " . $final_state->published_post_id . "\n";
        echo "Post URL: " . $final_state->published_post_url . "\n";
    } else {
        echo "Something went wrong during publishing.\n";
    }

} catch ( Exception $e ) {
    echo "An error occurred: " . $e->getMessage() . "\n";
}


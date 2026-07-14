<?php
/**
 * Targeted article pipeline gate tests (no WordPress bootstrap required).
 *
 * Usage: php scripts/test_article_pipeline_gates.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );

if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $data ) {
        return json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
    function wp_strip_all_tags( $text ) {
        return strip_tags( $text );
    }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $text ) {
        return trim( (string) $text );
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';

$failures = 0;
$passes   = 0;

function assert_true( bool $cond, string $label ): void {
    global $failures, $passes;
    if ( $cond ) {
        $passes++;
        echo "PASS {$label}\n";
    } else {
        $failures++;
        echo "FAIL {$label}\n";
    }
}

$values = array(
    'content_language' => 'Hebrew',
    'min_word_count'   => 800,
    'max_word_count'   => 1500,
    'images_per_post'  => 1,
);

$short = '<h1>Test</h1><p>' . str_repeat( 'מילה ', 300 ) . '</p>';
$long  = '<h1>Test</h1><p>' . str_repeat( 'מילה ', 850 ) . '</p>';

$short_gate = ACB_Article_Pipeline_Config::evaluate_word_count( $short, $values );
$long_gate  = ACB_Article_Pipeline_Config::evaluate_word_count( $long, $values );

assert_true( $short_gate['status'] === 'fail', '300-word article fails' );
assert_true( $long_gate['status'] === 'pass', '850-word article passes' );
assert_true( (int) $short_gate['min_word_count'] === 800, 'min_word_count reaches runtime at 800' );

$empty_images = ACB_Article_Pipeline_Config::evaluate_image_manifest( array(), $values, array() );
assert_true( $empty_images['passed'] === false, 'empty image manifest fails when images required' );
assert_true( ( $empty_images['blocker'] ?? '' ) === 'IMAGE_PROVIDER_NOT_WIRED', 'empty manifest reports IMAGE_PROVIDER_NOT_WIRED without stock keys' );

$stock_settings = array( 'pexels_api_key' => 'present-redacted' );
$empty_with_stock = ACB_Article_Pipeline_Config::evaluate_image_manifest( array(), $values, $stock_settings );
assert_true( $empty_with_stock['blocker'] === 'IMAGE_PIPELINE_NOT_WIRED', 'empty manifest with stock keys reports pipeline not wired' );

$valid_manifest = array(
    array(
        'provider'  => 'pexels',
        'source_url'=> 'https://images.pexels.com/photos/12345/photo.jpg',
        'license'   => 'pexels',
        'alt_he'    => 'קפה טרי על שולחן',
        'placement' => 'featured',
        'media_id'  => 123,
    ),
);
$valid_images = ACB_Article_Pipeline_Config::evaluate_image_manifest( $valid_manifest, $values, $stock_settings );
assert_true( $valid_images['passed'] === true, 'valid image manifest passes' );

$placeholder_manifest = array(
    array(
        'provider' => 'placeholder',
        'source_url' => 'https://example.com/placeholder.jpg',
        'license' => 'unknown',
        'alt_he' => 'test',
        'placement' => 'body',
    ),
);
$placeholder_images = ACB_Article_Pipeline_Config::evaluate_image_manifest( $placeholder_manifest, $values, $stock_settings );
assert_true( $placeholder_images['passed'] === false, 'placeholder image manifest fails' );

echo "\nSummary: {$passes} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );

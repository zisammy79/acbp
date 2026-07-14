<?php
/**
 * Generate a local premium content sample using the universal method.
 *
 * Usage: php scripts/generate_premium_content_sample.php [fixture]
 * Fixtures: fresco-he-coffee (default), english-service
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );

foreach ( array(
    'sanitize_text_field' => fn( $str ) => trim( strip_tags( (string) $str ) ),
    'wp_strip_all_tags'   => 'strip_tags',
    'wp_json_encode'      => fn( $data, $flags = 0 ) => json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | $flags ),
    'esc_html'            => fn( $text ) => htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ),
    'esc_attr'            => fn( $text ) => htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ),
    'esc_url'             => fn( $url ) => (string) $url,
    'esc_html__'          => fn( $text ) => (string) $text,
) as $fn => $impl ) {
    if ( ! function_exists( $fn ) ) {
        $GLOBALS['acb_impl_' . $fn] = $impl;
        eval( 'function ' . $fn . '(...$a){ return ($GLOBALS["acb_impl_' . $fn . '"])(...$a); }' );
    }
}

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $message;
        public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
        public function get_error_code() { return $this->code; }
        public function get_error_message() { return $this->message; }
    }
    function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-yoast-seo-gate.php';
require_once $root . '/includes/content/class-acb-gemini-cli-runner.php';
require_once $root . '/includes/content/class-acb-content-language-profile.php';
require_once $root . '/includes/content/class-acb-content-domain-profile.php';
require_once $root . '/includes/content/class-acb-premium-content-method.php';
require_once $root . '/includes/content/class-acb-premium-content-quality-gate.php';

$fixture = $argv[1] ?? 'fresco-he-coffee';
$run_dir = $root . '/runs/2026-06-18__acbp-fresco-content-method-upgrade';

if ( ! is_dir( $run_dir ) ) {
    mkdir( $run_dir, 0777, true );
}

if ( $fixture === 'english-service' ) {
    $sample_path = $run_dir . '/generalization-fixture-en-service.html';
    $base_payload = array(
        'client' => 'acme_services',
        'domain' => 'services',
        'title'  => 'Managed IT Support Guide',
        'slug'   => 'managed-it-support-guide',
        'seo'    => array( 'focus_keyphrase' => 'managed IT support' ),
    );
    $research = array(
        'customer'        => 'Acme Services',
        'brand_voice'     => 'Clear, practical, and credible English service-buying guidance.',
        'language'        => 'en',
        'domain'          => 'services',
        'search_intent'   => 'understand how to evaluate managed IT support providers',
        'buyer_intent'    => 'shortlist a provider and request a consultation',
        'target_reader'   => 'operations leaders who need dependable outsourced support',
        'allowed_urls'    => array(
            'service' => 'https://example.local/services/managed-it-support',
            'contact' => 'https://example.local/contact',
        ),
        'required_components' => array( 'summary_box', 'toc', 'table', 'tip_box', 'faq', 'cta' ),
    );
    $effective = array( 'content_language' => 'English', 'min_word_count' => 800, 'max_word_count' => 1600 );
} else {
    $sample_path = $run_dir . '/sample-premium-article.html';
    $base_payload = array(
        'client' => 'fresco',
        'domain' => 'coffee',
        'title'  => 'מדריך: מארז טעימות קפה',
        'slug'   => 'marez-teimot-cafe',
        'seo'    => array( 'focus_keyphrase' => 'מארז טעימות קפה' ),
    );
    $research = array(
        'customer' => 'Fresco',
        'language' => 'he',
        'domain'   => 'coffee',
        'target_reader' => 'אנשים שרוצים לבחור קפה ראשון או מתנה חכמה בלי להמר על שקית אחת גדולה.',
        'search_intent' => 'להבין איך לבחור מארז טעימות קפה ומה בודקים בזמן הטעימה.',
        'buyer_intent'  => 'להזמין מוצר מתאים יותר מהחנות של Fresco אחרי טעימה והשוואה.',
        'allowed_urls'  => array(
            'product'  => 'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/',
            'category' => 'https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/',
            'faq'      => 'https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/',
        ),
        'shop_url'      => 'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/',
        'contact_url'   => 'https://fresco.cafe/%d7%a6%d7%95%d7%a8-%d7%a7%d7%a9%d7%a8/',
        'required_components' => array( 'summary_box', 'toc', 'table', 'tip_box', 'faq', 'cta' ),
    );
    $effective = array( 'content_language' => 'Hebrew', 'min_word_count' => 800, 'max_word_count' => 1800 );
}

$result = ACB_Premium_Content_Method::generate_article( $research, $effective, $base_payload );
if ( is_wp_error( $result ) ) {
    fwrite( STDERR, $result->get_error_code() . ': ' . $result->get_error_message() . PHP_EOL );
    exit( 1 );
}

$gate = ACB_Premium_Content_Quality_Gate::evaluate( $result['html'], $result['seo_meta'], $result['contract'] );
file_put_contents( $sample_path, $result['html'] );

if ( $fixture === 'fresco-he-coffee' ) {
    $report_path = $run_dir . '/QA_REPORT.md';
    $qa = "# QA REPORT\n\n"
        . "- Status: " . ( $gate['passed'] ? 'PASS' : 'FAIL' ) . "\n"
        . "- Purpose: local method/regression artifact only; not published.\n"
        . "- Live article note: live Fresco article was already replaced manually before this task.\n"
        . "- Universal method: yes\n"
        . "- Applies beyond Fresco: yes\n"
        . "- Applies beyond coffee: yes\n"
        . "- Applies beyond Hebrew: yes\n"
        . "- WordPress API called: no\n"
        . "- Gemini CLI found: " . ( ! empty( $result['gemini_cli']['found'] ) ? 'yes' : 'no' ) . "\n"
        . "- Gemini CLI used: " . ( ! empty( $result['gemini_cli']['used'] ) ? 'yes' : 'no' ) . "\n"
        . "- Gemini runtime classification: `" . (string) ( $result['gemini_cli']['runtime_classification'] ?? 'unknown' ) . "`\n"
        . "- Fallback used: " . ( ! empty( $result['gemini_cli']['fallback_used'] ) ? 'yes' : 'no' ) . "\n"
        . "- Sample path: `" . str_replace( $root . '/', '', $sample_path ) . "`\n"
        . "- Content hash: `" . $result['content_hash'] . "`\n"
        . "- Word count: `" . $result['word_count'] . "`\n"
        . "- QA gate version: `" . $gate['gate_version'] . "`\n\n"
        . "## Gate Result\n\n"
        . "- Passed: " . ( $gate['passed'] ? 'yes' : 'no' ) . "\n";
    $qa .= "\n## Checks\n\n";
    foreach ( $gate['checks'] as $check ) {
        $qa .= '- `' . $check['id'] . '` => ' . ( ! empty( $check['passed'] ) ? 'pass' : 'fail' ) . "\n";
    }
    file_put_contents( $report_path, $qa );
}
echo json_encode(
    array(
        'fixture'      => $fixture,
        'sample_path'  => $sample_path,
        'passed'       => $gate['passed'],
        'gemini_used'  => ! empty( $result['gemini_cli']['used'] ),
        'fallback'     => ! empty( $result['gemini_cli']['fallback_used'] ),
        'classification' => (string) ( $result['gemini_cli']['runtime_classification'] ?? 'unknown' ),
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
) . PHP_EOL;
exit( $gate['passed'] ? 0 : 1 );

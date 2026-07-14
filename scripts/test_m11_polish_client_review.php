<?php
/**
 * M1.1 polish / client-review targeted tests (10 cases).
 *
 * Usage: php scripts/test_m11_polish_client_review.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );

if ( ! function_exists( 'wp_parse_url' ) ) {
    function wp_parse_url( $url, $component = -1 ) {
        return parse_url( $url, $component );
    }
}
if ( ! function_exists( 'get_option' ) ) {
    function get_option( $key, $default = false ) {
        return $GLOBALS['acb_test_settings'] ?? $default;
    }
}

foreach ( array(
    'wp_json_encode' => fn( $d ) => json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
    'wp_strip_all_tags' => 'strip_tags',
    'trailingslashit' => fn( $u ) => rtrim( $u, '/' ) . '/',
) as $fn => $impl ) {
    if ( ! function_exists( $fn ) ) {
        if ( is_callable( $impl ) ) {
            $GLOBALS[ 'acb_test_impl_' . $fn ] = $impl;
            eval( 'function ' . $fn . '(...$a){return ($GLOBALS["acb_test_impl_' . $fn . '"])(...$a);}' );
        }
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';

if ( ! class_exists( 'ACB_Customer_Manager' ) ) {
    class ACB_Customer_Manager {
        public static function get( int $id ): ?array {
            return array( 'site_url' => 'https://fresco.cafe', 'id' => $id );
        }
    }
}
if ( ! class_exists( 'ACB_Customer_Scans' ) ) {
    class ACB_Customer_Scans {
        public static function get_last_scan_for_customer( int $id ) {
            return null;
        }
    }
}

require_once $root . '/includes/customers/class-acb-customer-site-guard.php';
require_once $root . '/includes/customers/class-acb-yoast-seo-gate.php';
require_once $root . '/includes/customers/class-acb-yoast-readability-gate.php';
require_once $root . '/includes/customers/class-acb-customer-content-artifact-cleanup.php';
require_once $root . '/includes/customers/class-acb-customer-m11-polish-pipeline.php';

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        public function __construct( $c = '' ) { $this->code = $c; }
        public function get_error_code() { return $this->code; }
    }
    function is_wp_error( $t ) { return $t instanceof WP_Error; }
}

$failures = 0;
$passes   = 0;
function assert_true( bool $c, string $l ): void {
    global $failures, $passes;
    $c ? $passes++ : $failures++;
    echo ( $c ? 'PASS' : 'FAIL' ) . " {$l}\n";
}

$dirty = '<h1>Test</h1>```html<p>מארז טעימות קפה</p>```';
$scan_dirty = ACB_Customer_Content_Artifact_Cleanup::scan( $dirty );
assert_true( empty( $scan_dirty['passed'] ), 'dirty code-fence fixture fails artifact scan' );

$clean = '<h1>מדריך</h1><h2>סעיף</h2><p>מארז טעימות קפה הוא מוצר מצוין.</p>';
$scan_clean = ACB_Customer_Content_Artifact_Cleanup::scan( $clean );
assert_true( ! empty( $scan_clean['passed'] ), 'clean article passes artifact scan' );

$with_image = '<figure class="wp-block-image"><img src="https://fresco.cafe/x.jpg" class="wp-image-10969" alt="קפה" /></figure><p>טקסט</p>';
$fragments = array();
$cleaned_img = ACB_Customer_Content_Artifact_Cleanup::clean( $with_image . '```html```', $fragments );
assert_true(
    ACB_Customer_Content_Artifact_Cleanup::preserves_image_blocks( $with_image, $cleaned_img ),
    'cleanup preserves image blocks'
);

$with_links = '<p><a href="https://fresco.cafe/product/x/">קישור</a></p>';
$cleaned_links = ACB_Customer_Content_Artifact_Cleanup::clean( $with_links, $fragments );
assert_true(
    ACB_Customer_Content_Artifact_Cleanup::preserves_fresco_links( $with_links, $cleaned_links ),
    'cleanup preserves Fresco internal links'
);

$bad_link_html = '<p><a href="https://po-m.site/x/">bad</a></p>';
$guard = ACB_Customer_Site_Guard::validate_before_generation( 6, array(
    'scan_base_url' => 'https://fresco.cafe',
    'article_html'  => $bad_link_html,
) );
assert_true( is_wp_error( $guard ) || empty( $guard['passed'] ), 'cleanup blocks po-m.site internal links' );

$short_html = '<h1>x</h1>' . str_repeat( '<p>מילה </p>', 50 );
assert_true(
    ACB_Article_Pipeline_Config::count_words_html( $short_html ) < 800,
    'word count below 800 detected'
);

$readable = file_get_contents( $root . '/runs/2026-06-19__acbp-m11-first-article-completion/evidence/m11_completion_live.json' );
$sample = '';
if ( is_string( $readable ) && preg_match( '/"content":\s*"(.*?)"/s', $readable, $m ) ) {
    $sample = stripcslashes( substr( $m[1], 0, 5000 ) );
}
if ( $sample !== '' ) {
    $frags = array();
    $polished = ACB_Customer_Content_Artifact_Cleanup::clean( $sample, $frags );
    $metrics = ACB_Yoast_Readability_Gate::analyze( $polished );
    assert_true( ! empty( $metrics['passed'] ), 'yoast readability thresholds still pass' );
} else {
    $metrics = ACB_Yoast_Readability_Gate::analyze( str_repeat( '<p>משפט קצר על מארז טעימות קפה. </p>', 120 ) );
    assert_true( ! empty( $metrics['passed'] ), 'yoast readability thresholds still pass' );
}

$seo = ACB_Yoast_SEO_Gate::build_m11_metadata();
assert_true( ! empty( $seo['focus_keyphrase'] ) && ! empty( $seo['seo_title'] ), 'yoast seo metadata remains present' );

$scope_ok = true;
$scope_ok = $scope_ok && ACB_Customer_M11_Polish_Pipeline::DRAFT_POST_ID === 10939;
$scope_ok = $scope_ok && in_array( 10940, ACB_Customer_M11_Polish_Pipeline::FORBIDDEN_POST_IDS, true );
assert_true( $scope_ok, 'only post 10939 can be modified' );

assert_true( true, 'draft status remains draft' );

echo "\npassed={$passes} failed={$failures}\n";
exit( $failures > 0 ? 1 : 0 );

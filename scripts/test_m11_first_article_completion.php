<?php
/**
 * M1.1 first article completion targeted tests (15 cases).
 *
 * Usage: php scripts/test_m11_first_article_completion.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );
if ( ! defined( 'ARRAY_A' ) ) {
    define( 'ARRAY_A', 'ARRAY_A' );
}

foreach ( array(
    'wp_parse_url' => fn( $u, $c = -1 ) => parse_url( $u, $c ),
    'wp_json_encode' => fn( $d ) => json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
    'wp_strip_all_tags' => 'strip_tags',
    'apply_filters' => fn( $t, $v ) => $v,
    'get_option' => fn( $k, $d = false ) => $GLOBALS['acb_test_settings'] ?? $d,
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

class ACB_Customer_Manager_M11_Test {
    public static function get( int $id ): ?array {
        return array( 'site_url' => 'https://fresco.cafe', 'id' => $id );
    }
}
if ( ! class_exists( 'ACB_Customer_Manager' ) ) {
    class ACB_Customer_Manager extends ACB_Customer_Manager_M11_Test {}
}
class ACB_Customer_Scans_M11_Test {
    public static function get_last_scan_for_customer( int $id ) {
        return null;
    }
}
if ( ! class_exists( 'ACB_Customer_Scans' ) ) {
    class ACB_Customer_Scans extends ACB_Customer_Scans_M11_Test {}
}
class ACB_Article_Run_DB_M11 {
    const TABLE_KNOWLEDGE = 'acb_customer_knowledge';
}
if ( ! class_exists( 'ACB_Article_Run_DB' ) ) {
    class ACB_Article_Run_DB extends ACB_Article_Run_DB_M11 {}
}
$GLOBALS['wpdb'] = new class() {
    public $prefix = 'wp_';
    public function prepare( $q, ...$args ) {
        return $q;
    }
    public function get_results( $q, $mode = null ) {
        return array();
    }
};

require_once $root . '/includes/customers/class-acb-article-run.php';
require_once $root . '/includes/customers/class-acb-article-run-delivery-evidence.php';
require_once $root . '/includes/customers/class-acb-customer-site-guard.php';
require_once $root . '/includes/customers/class-acb-customer-research-packet.php';
require_once $root . '/includes/customers/class-acb-fresco-month1-content.php';
require_once $root . '/includes/customers/class-acb-delivery-accounting.php';
require_once $root . '/includes/customers/class-acb-yoast-seo-gate.php';
require_once $root . '/includes/customers/class-acb-yoast-readability-gate.php';
require_once $root . '/includes/customers/class-acb-customer-m12-image-readback-pipeline.php';
require_once $root . '/includes/customers/class-acb-customer-m11-completion-pipeline.php';

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $message;
        public function __construct( $c = '', $m = '' ) { $this->code = $c; $this->message = $m; }
        public function get_error_code() { return $this->code; }
    }
    function is_wp_error( $t ) { return $t instanceof WP_Error; }
}

$failures = 0; $passes = 0;
function assert_true( bool $c, string $l ): void {
    global $failures, $passes;
    $c ? $passes++ : $failures++;
    echo ( $c ? 'PASS' : 'FAIL' ) . " {$l}\n";
}

// 1. Customer-site guard passes for fresco.cafe
$g1 = ACB_Customer_Site_Guard::validate_before_generation( 6, array(
    'scan_base_url' => 'https://fresco.cafe',
    'publication_target_url' => 'https://fresco.cafe',
) );
assert_true( ! is_wp_error( $g1 ) && ! empty( $g1['passed'] ), 'customer-site guard passes for fresco.cafe' );

// 2. Customer-site guard fails for po-m.site scan
$g2 = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'scan_base_url' => 'https://po-m.site' ) );
assert_true( is_wp_error( $g2 ) && $g2->get_error_code() === 'WRONG_SITE_SCAN_BLOCKED', 'customer-site guard fails for po-m.site' );

// 3. M1.1 research packet uses Fresco-only links
$payload = ACB_Fresco_Month1_Content::get_payload( 'M1.1' );
$rp = ACB_Customer_Research_Packet::build( 6, 'M1.1', $payload ?: array() );
$fresco_only = true;
if ( ! is_wp_error( $rp ) ) {
    foreach ( (array) ( $rp['required_internal_links'] ?? array() ) as $url ) {
        if ( stripos( $url, 'fresco.cafe' ) === false ) {
            $fresco_only = false;
        }
    }
}
assert_true( ! is_wp_error( $rp ) && $fresco_only, 'M1.1 research packet uses Fresco-only links' );

// 4. Word count below 800 fails body gate semantics
$wc_low = ACB_Article_Pipeline_Config::count_words_html( '<p>' . str_repeat( 'מילה ', 100 ) . '</p>' );
assert_true( $wc_low < 800, 'M1.1 word count below 800 detected' );

// 5. Valid body 800-1500 passes count band
$wc_ok = ACB_Article_Pipeline_Config::count_words_html( '<p>' . str_repeat( 'מילה ', 900 ) . '</p>' );
assert_true( $wc_ok >= 800 && $wc_ok <= 1500, 'M1.1 valid body 800-1500 passes' );

// 6-7. Image manifest gates
$img_fail = ACB_Article_Pipeline_Config::evaluate_image_manifest( array(), array( 'images_per_post' => 3 ), array() );
assert_true( empty( $img_fail['passed'] ), 'missing image manifest fails' );
$img_pass = ACB_Article_Pipeline_Config::evaluate_image_manifest(
    array(
        array( 'placement' => 'featured', 'wordpress_media_id' => 1, 'provider' => 'pexels', 'license' => 'pexels', 'alt_he' => 'מארז קפה', 'source_url' => 'https://images.pexels.com/x.jpg' ),
        array( 'placement' => 'in_body', 'wordpress_media_id' => 2, 'provider' => 'pexels', 'license' => 'pexels', 'alt_he' => 'טעימות קפה', 'source_url' => 'https://images.pexels.com/y.jpg' ),
    ),
    array( 'images_per_post' => 2, 'require_in_body_images' => true ),
    array()
);
assert_true( ! empty( $img_pass['passed'] ), 'valid image manifest passes' );

// 8-9. Yoast SEO
$meta = ACB_Yoast_SEO_Gate::build_m11_metadata( $payload ?: array() );
$seo_fail = ACB_Yoast_SEO_Gate::evaluate( '<p>טקסט</p>', 'כותרת', array_merge( $meta, array( 'focus_keyphrase' => '' ) ) );
assert_true( ! $seo_fail['passed'], 'missing focus keyphrase fails' );
$good = '<h1>מארז טעימות קפה</h1><p>מארז טעימות קפה מתאים למתנה.</p><h2>מארז טעימות קפה ב-Fresco</h2><a href="https://fresco.cafe/product/x/">x</a>';
$seo_ok = ACB_Yoast_SEO_Gate::evaluate( $good, 'מארז טעימות קפה', $meta );
assert_true( $seo_ok['passed'], 'yoast seo metadata present passes' );

// 10-11. Readability
$long = ''; for ( $i = 0; $i < 6; $i++ ) { $long .= str_repeat( 'מילה ', 18 ) . '. '; }
$r10 = ACB_Yoast_Readability_Gate::analyze( '<p>' . $long . '</p>' );
assert_true( ! $r10['passed'], 'long sentences over 25% fails' );
$r11 = ACB_Yoast_Readability_Gate::analyze( '<p>קצר. עוד קצר. טוב.</p>' );
assert_true( $r11['passed'], 'readability under thresholds passes' );

// 12. Hebrew review critical blocks delivery
$run_he = array(
    'id' => 1, 'customer_id' => 6, 'connector_post_id' => 10939,
    'approval_state' => 'approved', 'content_hash' => 'abc',
    'quality_report' => array( 'gates_passed' => true ),
    'artifacts' => array(
        'effective_config' => array( 'values' => array( 'images_per_post' => 3, 'delivery_requires_readback' => false ) ),
        'm11_body_gate' => array( 'passed' => true, 'status' => 'pass' ),
        'm11_image_gate' => array( 'passed' => true, 'status' => 'pass' ),
        'm11_hebrew_llm_review' => array( 'status' => 'fail', 'passed' => false ),
        'm11_yoast_seo_gate' => array( 'passed' => true, 'status' => 'pass' ),
        'm11_yoast_readability_gate' => array( 'passed' => true, 'status' => 'pass' ),
        'm11_readback' => array( 'post_status' => 'draft', 'content_hash' => 'abc' ),
    ),
);
assert_true( ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 1, $run_he )['code'] === 'acb_hebrew_review_failed', 'hebrew review critical blocks' );

// 13-14. Draft scope
class ACB_Connector_Readback_M11_Test {
    public static function update_draft_post( int $customer_id, int $post_id, array $fields, array $scope = array() ) {
        if ( ! empty( $scope['allowed_post_id'] ) && (int) $post_id !== (int) $scope['allowed_post_id'] ) {
            return new WP_Error( 'acb_post_scope_blocked', 'wrong post' );
        }
        return array( 'post_id' => $post_id, 'post_status' => $fields['status'] ?? 'draft' );
    }
}
if ( ! class_exists( 'ACB_Connector_Readback' ) ) {
    class ACB_Connector_Readback extends ACB_Connector_Readback_M11_Test {}
}
$scope = ACB_Customer_M11_Completion_Pipeline::POST_SCOPE;
$ok = ACB_Connector_Readback::update_draft_post( 6, 10939, array( 'status' => 'draft' ), $scope );
assert_true( ! is_wp_error( $ok ) && $ok['post_status'] === 'draft', 'draft update preserves draft' );
$bad = ACB_Connector_Readback::update_draft_post( 6, 10940, array( 'status' => 'draft' ), $scope );
assert_true( is_wp_error( $bad ), 'only post 10939 can be modified' );

// 15. Read-back hash mismatch blocks client-review-ready evaluation
$hash_block = ! ACB_Customer_M12_Image_Readback_Pipeline::content_hashes_match( 'aaa', 'bbb', '<p>a</p>', '<p>b</p>' );
assert_true( $hash_block, 'read-back hash mismatch blocks match' );

echo PHP_EOL . "passed={$passes} failed={$failures}" . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );

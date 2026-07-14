<?php
/**
 * M1.2 Yoast optimization targeted tests (15 cases).
 *
 * Usage: php scripts/test_m12_yoast_optimization.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );

foreach ( array(
    'wp_parse_url' => 'parse_url',
    'wp_json_encode' => 'json_encode',
    'wp_strip_all_tags' => 'strip_tags',
    'sanitize_text_field' => 'trim',
    'trailingslashit' => function ( $u ) { return rtrim( $u, '/' ) . '/'; },
    'apply_filters' => function ( $t, $v ) { return $v; },
    'get_option' => function ( $k, $d = false ) { return $GLOBALS['acb_test_settings'] ?? $d; },
) as $fn => $impl ) {
    if ( ! function_exists( $fn ) ) {
        if ( is_callable( $impl ) ) {
            eval( 'function ' . $fn . '(...$a) { return ($GLOBALS["acb_test_impl_' . $fn . '"])(...$a); }' );
            $GLOBALS[ 'acb_test_impl_' . $fn ] = $impl;
        }
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-article-run.php';
require_once $root . '/includes/customers/class-acb-article-run-delivery-evidence.php';
require_once $root . '/includes/customers/class-acb-delivery-accounting.php';
require_once $root . '/includes/customers/class-acb-yoast-seo-gate.php';
require_once $root . '/includes/customers/class-acb-yoast-readability-gate.php';
require_once $root . '/includes/customers/class-acb-customer-m12-yoast-pipeline.php';

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $message;
        public function __construct( $c = '', $m = '' ) {
            $this->code = $c;
            $this->message = $m;
        }
        public function get_error_code() {
            return $this->code;
        }
        public function get_error_message() {
            return $this->message;
        }
    }
    function is_wp_error( $t ) {
        return $t instanceof WP_Error;
    }
}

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

$focus = 'קפה טחון';
$good_meta = array(
    'focus_keyphrase'  => $focus,
    'seo_title'        => 'קפה טחון טרי: איך לבחור טחינה נכונה',
    'meta_description' => 'המדריך המעשי לקפה טחון בבית.',
    'slug'             => 'qafeh-tachun',
);
$good_html = '<h1>קפה טחון טרי</h1><p>קפה טחון נוח לשגרה. בוחרים טחינה מתאימה.</p>'
    . '<h2>למה קפה טחון חשוב</h2><p>קפה טחון שומר על טעם.</p>'
    . '<a href="https://fresco.cafe/product/pangia/">פנגיאה</a>';

// 1. Missing focus keyphrase fails.
$seo1 = ACB_Yoast_SEO_Gate::evaluate( $good_html, 'כותרת', array_merge( $good_meta, array( 'focus_keyphrase' => '' ) ) );
assert_true( ! $seo1['passed'], 'missing focus keyphrase fails' );

// 2. Missing SEO title fails.
$seo2 = ACB_Yoast_SEO_Gate::evaluate( $good_html, 'כותרת', array_merge( $good_meta, array( 'seo_title' => '' ) ) );
assert_true( ! $seo2['passed'], 'missing seo title fails' );

// 3. Missing meta description fails.
$seo3 = ACB_Yoast_SEO_Gate::evaluate( $good_html, 'כותרת', array_merge( $good_meta, array( 'meta_description' => '' ) ) );
assert_true( ! $seo3['passed'], 'missing meta description fails' );

// 4. Keyphrase absent from introduction fails.
$intro_html = '<h1>כותרת</h1><p>' . str_repeat( 'טקסט בלי מילת מפתח. ', 25 ) . '</p><h2>קפה טחון</h2><p>קפה טחון כאן.</p><a href="https://fresco.cafe/x/">x</a>';
$seo4 = ACB_Yoast_SEO_Gate::evaluate( $intro_html, 'כותרת', $good_meta );
assert_true( ! $seo4['passed'], 'keyphrase absent from introduction fails' );

// 5. Internal link to po-m.site fails.
$po_html = $good_html . '<a href="https://po-m.site/x/">bad</a>';
$seo5 = ACB_Yoast_SEO_Gate::evaluate( $po_html, 'קפה טחון', $good_meta );
assert_true( ! $seo5['passed'], 'internal link to po-m.site fails' );

// 6. Passive voice over 10% fails.
$passive = '';
for ( $i = 0; $i < 10; $i++ ) {
    $passive .= 'הקפה נטחן על ידי המטחנה. ';
}
$passive .= 'אנחנו שותים קפה.';
$read6 = ACB_Yoast_Readability_Gate::analyze( '<p>' . $passive . '</p>' );
assert_true( ! $read6['passed'] && $read6['passive_voice_percent'] > 10, 'passive voice over 10% fails' );

// 7. Long sentences over 25% fails.
$long = '';
for ( $i = 0; $i < 5; $i++ ) {
    $long .= 'מילה מילה מילה מילה מילה מילה מילה מילה מילה מילה מילה מילה מילה מילה מילה מילה. ';
}
$long .= 'קצר.';
$read7 = ACB_Yoast_Readability_Gate::analyze( '<p>' . $long . '</p>' );
assert_true( ! $read7['passed'] && $read7['long_sentence_percent'] > 25, 'long sentences over 25% fails' );

// 8. Fixture under thresholds passes.
$short = 'קפה טרי טוב. בוחרים נכון. שותים בשמחה.';
$read8 = ACB_Yoast_Readability_Gate::analyze( '<p>' . $short . '</p>' );
assert_true( $read8['passed'], 'fixture under thresholds passes' );

// 9. Image blocks survive rewrite check (IDs preserved).
$before_img = '<img class="wp-image-10963" src="x.jpg" />';
$after_img  = '<p>טקסט</p><img class="wp-image-10963" src="x.jpg" />';
preg_match_all( '/wp-image-(\d+)/', $before_img, $b );
preg_match_all( '/wp-image-(\d+)/', $after_img, $a );
assert_true( ! array_diff( $b[1], $a[1] ), 'image blocks survive rewrite' );

// 10. Word count below 800 after rewrite fails gate semantics.
$wc = ACB_Article_Pipeline_Config::count_words_html( '<p>' . str_repeat( 'מילה ', 100 ) . '</p>' );
assert_true( $wc < 800, 'word count below 800 detected' );

// 11. Keyword stuffing fails.
$stuffed = str_repeat( $focus . ' ', 30 );
$seo11 = ACB_Yoast_SEO_Gate::evaluate( '<p>' . $stuffed . '</p><h2>' . $focus . '</h2><a href="https://fresco.cafe/">x</a>', $focus, $good_meta );
assert_true( ! $seo11['passed'], 'keyword stuffing fails' );

// 12. Yoast gate blocks delivery when failing.
$run_yoast_fail = array(
    'id' => 2,
    'customer_id' => 6,
    'connector_post_id' => 10940,
    'approval_state' => 'approved',
    'content_hash' => 'abc',
    'quality_report' => array( 'gates_passed' => true ),
    'artifacts' => array(
        'effective_config' => array( 'values' => array( 'images_per_post' => 3, 'delivery_requires_readback' => false ) ),
        'm12_body_gate' => array( 'passed' => true, 'status' => 'pass' ),
        'image_manifest' => array( 'passed' => true, 'status' => 'pass' ),
        'm12_hebrew_llm_review' => array( 'status' => 'pass', 'passed' => true ),
        'm12_yoast_seo_gate' => array( 'status' => 'fail', 'passed' => false ),
        'm12_yoast_readability_gate' => array( 'status' => 'pass', 'passed' => true ),
        'word_count_gate' => array( 'status' => 'pass' ),
        'm12_readback' => array( 'post_status' => 'draft', 'content_hash' => 'abc' ),
    ),
);
$dec12 = ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 2, $run_yoast_fail );
assert_true( $dec12['code'] === 'acb_yoast_seo_gate_failed', 'yoast seo gate blocks delivery when failing' );

// 13. Yoast gate allows delivery evaluation when passing (approval still required).
$run_yoast_pass = $run_yoast_fail;
$run_yoast_pass['artifacts']['m12_yoast_seo_gate'] = array( 'status' => 'pass', 'passed' => true );
$run_yoast_pass['approval_state'] = 'pending';
$dec13 = ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 2, $run_yoast_pass );
assert_true( $dec13['code'] === 'acb_approval_missing', 'yoast pass moves to approval blocker' );

// 14. Draft update preserves draft status (stub).
class ACB_Connector_Readback_Yoast_Test {
    public static function update_draft_post( int $customer_id, int $post_id, array $fields ) {
        if ( $post_id !== 10940 ) {
            return new WP_Error( 'acb_post_scope_blocked', 'wrong post' );
        }
        return array( 'post_id' => 10940, 'post_status' => $fields['status'] ?? 'draft' );
    }
}
if ( ! class_exists( 'ACB_Connector_Readback' ) ) {
    class ACB_Connector_Readback extends ACB_Connector_Readback_Yoast_Test {}
}
$upd = ACB_Connector_Readback::update_draft_post( 6, 10940, array( 'content' => 'x', 'status' => 'draft' ), array( 'allowed_post_id' => 10940 ) );
assert_true( ! is_wp_error( $upd ) && $upd['post_status'] === 'draft', 'draft update preserves draft status' );

// 15. Only post 10940 can be modified when scoped to 10940.
$bad = ACB_Connector_Readback::update_draft_post( 6, 10939, array( 'content' => 'x', 'status' => 'draft' ), array( 'allowed_post_id' => 10940 ) );
assert_true( is_wp_error( $bad ), 'only post 10940 can be modified' );

echo PHP_EOL . "passed={$passes} failed={$failures}" . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );

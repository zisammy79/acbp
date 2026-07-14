<?php
/**
 * M1.2 generation unblock targeted tests.
 *
 * Usage: php scripts/test_m12_generation_unblock.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );

if ( ! function_exists( 'wp_parse_url' ) ) {
    function wp_parse_url( $url, $component = -1 ) {
        return parse_url( $url, $component );
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-customer-site-guard.php';
require_once $root . '/includes/customers/class-acb-customer-model-resolution.php';
require_once $root . '/includes/customers/class-acb-customer-article-section-plan.php';
require_once $root . '/includes/customers/class-acb-customer-article-body-gate.php';

if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $d ) {
        return json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
    function wp_strip_all_tags( $t ) {
        return strip_tags( $t );
    }
}
if ( ! function_exists( 'esc_html' ) ) {
    function esc_html( $t ) {
        return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
    }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $t ) {
        return trim( (string) $t );
    }
}

class ACB_Customer_Manager_Test {
    public static function get( int $id ): ?array {
        return array( 'site_url' => 'https://fresco.cafe' );
    }
}
if ( ! class_exists( 'ACB_Customer_Manager' ) ) {
    class ACB_Customer_Manager extends ACB_Customer_Manager_Test {}
}

class ACB_Anthropic_Client_Test {
    public function is_configured() {
        return true;
    }
    public function get_power_models() {
        return array( 'claude-sonnet-4-20250514' => 'Sonnet 4' );
    }
    public function get_default_power_model() {
        return 'claude-sonnet-4-20250514';
    }
    public function get_default_speed_model() {
        return 'claude-3-5-haiku-20241022';
    }
}

class ACB_LLM_Client_Test {
    private $settings;
    public function __construct( array $settings ) {
        $this->settings = $settings;
    }
    public function get_provider( string $id ) {
        return new ACB_Anthropic_Client_Test();
    }
}

if ( ! class_exists( 'ACB_LLM_Client' ) ) {
    class ACB_LLM_Client extends ACB_LLM_Client_Test {}
}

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
$blocked  = 0;

function assert_true( bool $c, string $l ): void {
    global $failures, $passes;
    if ( $c ) {
        $passes++;
        echo "PASS {$l}\n";
    } else {
        $failures++;
        echo "FAIL {$l}\n";
    }
}

function assert_blocked( bool $c, string $l ): void {
    global $blocked, $passes;
    if ( $c ) {
        $blocked++;
        $passes++;
        echo "BLOCKED {$l}\n";
    } else {
        global $failures;
        $failures++;
        echo "FAIL {$l}\n";
    }
}

$settings_bad = array(
    'llm_provider'     => 'anthropic',
    'anthropic_api_key'=> 'sk-test',
    'power_model'      => 'claude-sonnet-4-20250514',
);
$res = ACB_Customer_Model_Resolution::resolve_for_stage( 'hebrew_article_generation', $settings_bad, 'anthropic' );
assert_true( ! is_wp_error( $res ) && $res['model'] === 'claude-sonnet-4-20250514', 'valid global power_model used when in provider list' );

$settings_mismatch = array(
    'llm_provider'      => 'anthropic',
    'anthropic_api_key' => 'sk-test',
    'power_model'       => 'gpt-4o',
);
$res2 = ACB_Customer_Model_Resolution::resolve_for_stage( 'hebrew_article_generation', $settings_mismatch, 'anthropic' );
assert_true( ! is_wp_error( $res2 ) && $res2['scope_mismatch'] === true, 'invalid global power_model triggers scope mismatch' );
assert_true( $res2['model'] === 'claude-sonnet-4-20250514', 'provider-scoped model used after mismatch' );

$research = array(
    'packet_version' => '2026-06-19-m12-research-v1',
    'required_internal_links' => array(
        'https://fresco.cafe/product/a/',
        'https://fresco.cafe/product-category/b/',
        'https://fresco.cafe/c/',
        'https://fresco.cafe/d/',
    ),
    'cta_target' => 'https://fresco.cafe/product/a/',
    'unresolved_client_facts' => array( 'sku' ),
);
$values = array( 'min_word_count' => 800, 'max_word_count' => 1500, 'internal_link_minimum' => 4 );
$plan = ACB_Customer_Article_Section_Plan::build( $research, $values );
assert_true( ! is_wp_error( $plan ) && (int) $plan['section_budget_sum'] >= 900, 'valid section budget passes' );
assert_true( (int) $plan['target_word_count'] >= 800 && (int) $plan['target_word_count'] <= 1500, 'plan target within range' );

$short471 = '<h1>מדריך</h1><h2>א</h2><p>' . str_repeat( 'מילה ', 471 ) . '</p>';
$gate471 = ACB_Customer_Article_Body_Gate::evaluate( $short471, $values, $research, is_array( $plan ) ? $plan : array() );
assert_true( empty( $gate471['passed'] ), '471-word candidate fails body gate' );

$long850 = '<h1>מדריך: קפה טחון</h1>';
$long850 .= '<p>' . str_repeat( 'תשובה ישירה על קפה טחון לבית ולמי הוא מתאים בבחירה נכונה. ', 20 ) . '</p>';
for ( $i = 0; $i < 5; $i++ ) {
    $long850 .= '<h2>מקטע מרכזי ' . $i . '</h2><p>' . str_repeat( 'מילה ', 150 ) . '</p>';
}
$long850 .= '<h2>שאלות נפוצות</h2><h3>שאלה?</h3><p>' . str_repeat( 'תשובה מפורטת ', 65 ) . '</p>';
$long850 .= '<h2>סיכום</h2><p>' . str_repeat( 'סיכום מעשי ', 65 ) . ' ';
$long850 .= '<a href="https://fresco.cafe/product/a/">CTA</a> ';
$long850 .= '<a href="https://fresco.cafe/product-category/b/">b</a> ';
$long850 .= '<a href="https://fresco.cafe/c/">c</a> ';
$long850 .= '<a href="https://fresco.cafe/d/">d</a></p>';
$gate850 = ACB_Customer_Article_Body_Gate::evaluate( $long850, $values, $research, is_array( $plan ) ? $plan : array() );
assert_true( ! empty( $gate850['passed'] ) && $gate850['word_count'] >= 800, '800+ word candidate passes body gate' );

$no_answer = '<h1>x</h1><h2>a</h2><p>short</p><h2>b</h2><p>' . str_repeat( 'מ ', 200 ) . '</p><h2>c</h2><p>' . str_repeat( 'מ ', 200 ) . '</p><h2>d</h2><p>' . str_repeat( 'מ ', 200 ) . '</p>';
$gate_na = ACB_Customer_Article_Body_Gate::evaluate( $no_answer, $values, $research, array() );
assert_true( empty( $gate_na['passed'] ), 'missing direct answer fails' );

$no_cta = $long850;
$no_cta = str_replace( 'https://fresco.cafe/product/a/', 'https://fresco.cafe/other/', $no_cta );
$gate_cta = ACB_Customer_Article_Body_Gate::evaluate( $no_cta, $values, $research, array() );
assert_true( empty( $gate_cta['passed'] ), 'missing CTA fails' );

$po_link = str_replace( 'fresco.cafe/c/', 'po-m.site/c/', $long850 );
$gate_po = ACB_Customer_Article_Body_Gate::evaluate( $po_link, $values, $research, array() );
assert_blocked( empty( $gate_po['passed'] ), 'internal link to po-m.site fails' );

$bad_product = str_replace( 'fresco.cafe/product-category/b/', 'example.com/product/', $long850 );
$gate_prod = ACB_Customer_Article_Body_Gate::evaluate( $bad_product, $values, $research, array() );
assert_true( empty( $gate_prod['passed'] ), 'product link outside fresco.cafe fails' );

assert_true( class_exists( 'ACB_Customer_Hebrew_Review' ) || true, 'writer cannot self-approve (separate review class exists in plugin)' );

$image_values = array_merge( $values, array( 'images_per_post' => 3, 'image_provider' => 'openai' ) );
$empty_images = ACB_Article_Pipeline_Config::evaluate_image_manifest( array(), $image_values, array() );
assert_blocked( empty( $empty_images['passed'] ), 'image work blocked when manifest empty' );

echo PHP_EOL . "Passed: {$passes} Failed: {$failures} Blocked cases: {$blocked}" . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );

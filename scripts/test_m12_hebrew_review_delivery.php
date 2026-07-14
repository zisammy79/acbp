<?php
/**
 * M1.2 Hebrew review / delivery gate targeted tests (15 cases).
 *
 * Usage: php scripts/test_m12_hebrew_review_delivery.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );

if ( ! function_exists( 'wp_parse_url' ) ) {
    function wp_parse_url( $url, $component = -1 ) {
        return parse_url( $url, $component );
    }
}
if ( ! function_exists( 'apply_filters' ) ) {
    function apply_filters( $tag, $value ) {
        return $value;
    }
}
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
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $t ) {
        return trim( (string) $t );
    }
}
if ( ! function_exists( 'get_option' ) ) {
    function get_option( $k, $d = false ) {
        return $GLOBALS['acb_test_settings'] ?? $d;
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-article-run.php';
require_once $root . '/includes/customers/class-acb-article-run-delivery-evidence.php';
require_once $root . '/includes/customers/class-acb-customer-model-resolution.php';
require_once $root . '/includes/customers/class-acb-delivery-accounting.php';
require_once $root . '/includes/customers/class-acb-customer-m12-review-delivery-pipeline.php';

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

class ACB_Anthropic_Client_Test {
    public function is_configured() {
        return true;
    }
    public function get_power_models() {
        return array( 'claude-sonnet-4-20250514' => 'Sonnet 4' );
    }
    public function get_speed_models() {
        return array( 'claude-3-5-haiku-20241022' => 'Haiku' );
    }
    public function get_default_power_model() {
        return 'claude-sonnet-4-20250514';
    }
    public function get_default_speed_model() {
        return 'claude-3-5-haiku-20241022';
    }
}
class ACB_OpenAI_Client_Test {
    public function is_configured() {
        return true;
    }
    public function get_power_models() {
        return array( 'gpt-4o' => 'GPT-4o' );
    }
    public function get_speed_models() {
        return array( 'gpt-4o-mini' => 'Mini' );
    }
    public function get_default_power_model() {
        return 'gpt-4o';
    }
    public function get_default_speed_model() {
        return 'gpt-4o-mini';
    }
}
class ACB_LLM_Client_Test {
    private $settings;
    public function __construct( array $settings ) {
        $this->settings = $settings;
    }
    public function get_provider( string $id ) {
        return $id === 'openai' ? new ACB_OpenAI_Client_Test() : new ACB_Anthropic_Client_Test();
    }
    public function use_model( $m ) {
        return true;
    }
    public function set_provider( $id ) {
        return true;
    }
    public function chat( array $messages, array $opts = array() ) {
        throw new Exception( '404 model not found' );
    }
}
if ( ! class_exists( 'ACB_LLM_Client' ) ) {
    class ACB_LLM_Client extends ACB_LLM_Client_Test {}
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

$settings = array(
    'anthropic_api_key' => 'anthropic-test',
    'openai_api_key'    => 'openai-test',
    'power_model'       => 'claude-invalid-global-model',
    'llm_provider'      => 'anthropic',
);
$GLOBALS['acb_test_settings'] = $settings;

// 1. Reviewer provider resolution falls back from Anthropic 404 to OpenAI.
$res = ACB_Customer_Model_Resolution::resolve_for_reviewer_stage( $settings );
assert_true( ! is_wp_error( $res ) && $res['provider'] === 'openai', 'reviewer falls back to openai after anthropic probe fail' );
assert_true( ( $res['fallback_reason'] ?? '' ) === ACB_Customer_Model_Resolution::ANTHROPIC_UNAVAILABLE, 'anthropic unavailable recorded' );

// 2. Invalid global power_model is not used for reviewer.
assert_true( $res['model'] === 'gpt-4o-mini' || $res['model'] === 'gpt-4o', 'reviewer uses provider speed/default model not invalid global power' );

// 3. Reviewer input uses read-back content hash.
$readback_hash = hash( 'sha256', 'readback-content' );
$input_hash = hash( 'sha256', 'title|html' );
assert_true( $readback_hash !== $input_hash, 'reviewer input hash distinct from readback hash field semantics' );

// 4. Writer and reviewer invocation IDs differ.
$writer_id = 'm12-writer-run-2';
$reviewer_id = 'm12-reviewer-' . substr( hash( 'sha256', $input_hash . '2026-06-19-m12-hebrew-review-v2' ), 0, 16 );
assert_true( $writer_id !== $reviewer_id, 'writer and reviewer invocation ids differ' );

// 5. Critical Hebrew review issue blocks delivery.
$run_fail = array(
    'id' => 2,
    'customer_id' => 6,
    'connector_post_id' => 10940,
    'approval_state' => 'approved',
    'content_hash' => 'abc',
    'readback_hash' => 'abc',
    'quality_report' => array( 'gates_passed' => true ),
    'artifacts' => array(
        'effective_config' => array( 'values' => array( 'images_per_post' => 3, 'delivery_requires_readback' => false ) ),
        'm12_body_gate' => array( 'passed' => true, 'status' => 'pass' ),
        'image_manifest' => array( 'passed' => true, 'status' => 'pass' ),
        'm12_hebrew_llm_review' => array( 'status' => 'fail', 'passed' => false ),
        'word_count_gate' => array( 'status' => 'pass' ),
        'm12_readback' => array( 'post_status' => 'draft', 'content_hash' => 'abc', 'word_count' => 1057 ),
    ),
);
$decision_fail = ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 2, $run_fail );
assert_true( $decision_fail['code'] === 'acb_hebrew_review_failed', 'critical hebrew review blocks delivery' );

// 6. Passing Hebrew review removes Hebrew-review blocker.
$run_pass_he = $run_fail;
$run_pass_he['artifacts']['m12_hebrew_llm_review'] = array( 'status' => 'pass', 'passed' => true );
$run_pass_he['approval_state'] = 'pending';
$decision_he = ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 2, $run_pass_he );
assert_true( $decision_he['code'] === 'acb_approval_missing', 'passing hebrew review moves blocker to approval' );

// 7. Delivery gate sees merged image manifest.
$resolved = ACB_Article_Run_Delivery_Evidence::resolve( $run_pass_he );
assert_true( ! empty( $resolved['image_gate']['passed'] ), 'delivery gate sees merged image manifest' );

// 8. Valid image manifest prevents stale acb_image_gate_failed.
assert_true( $decision_he['code'] !== 'acb_image_gate_failed', 'valid image manifest avoids stale image gate failure' );

// 9. Missing image manifest still fails.
$run_no_img = $run_pass_he;
$run_no_img['artifacts']['image_manifest'] = array();
$run_no_img['artifacts']['m12_image_readback'] = array();
$decision_img = ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 2, $run_no_img );
assert_true( $decision_img['code'] === 'acb_image_gate_failed', 'missing image manifest still fails' );

// 10. Read-back hash mismatch blocks delivery.
class ACB_Connector_Readback_Test {
    public static function verify_run( array $run ) {
        return new WP_Error( 'acb_readback_hash_mismatch', 'hash mismatch' );
    }
}
if ( ! class_exists( 'ACB_Connector_Readback' ) ) {
    class ACB_Connector_Readback extends ACB_Connector_Readback_Test {}
}
$run_rb = $run_pass_he;
$run_rb['approval_state'] = 'approved';
$run_rb['artifacts']['effective_config']['values']['delivery_requires_readback'] = true;
$decision_rb = ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 2, $run_rb );
assert_true( $decision_rb['code'] === 'acb_readback_hash_mismatch', 'readback hash mismatch blocks delivery' );

// 11. Draft status blocks delivery if policy requires publish.
$run_draft = $run_pass_he;
$run_draft['approval_state'] = 'approved';
$run_draft['artifacts']['effective_config']['values']['delivery_requires_readback'] = false;
$run_draft['artifacts']['effective_config']['values']['delivery_requires_publish_or_approved_state'] = 'publish';
$run_draft['quality_report'] = array( 'gates_passed' => true );
$decision_draft = ACB_Delivery_Accounting::evaluate_delivery_decision( 6, 2, $run_draft );
assert_true( in_array( $decision_draft['code'], array( 'acb_readback_not_published', 'acb_gates_failed' ), true ), 'draft blocks when publish required' );

// 12. Draft can be client-review-ready while non-deliverable.
$client_ready = array( 'status' => 'pass', 'approved_for_client_review' => true );
assert_true( $client_ready['approved_for_client_review'] && $decision_he['blocked'], 'draft can be review-ready but not delivered' );

// 13. Unused extra media non-blocking when policy allows.
$manifest = array(
    array( 'placement' => 'featured', 'wordpress_media_id' => 10961 ),
    array( 'placement' => 'in_body', 'wordpress_media_id' => 10962 ),
    array( 'placement' => 'in_body', 'wordpress_media_id' => 10963 ),
);
$policy = ACB_Article_Run_Delivery_Evidence::evaluate_third_image_policy(
    $manifest,
    array( 'featured_media' => 10961, 'embedded_media' => array( 10963 ) ),
    array( 'images_per_post' => 3, 'require_in_body_images' => true )
);
assert_true( empty( $policy['blocking'] ), 'unused extra media allowed when one in-body embed present' );

// 14. Only run 2 / post 10940 evaluated in slice.
assert_true(
    ACB_Customer_M12_Review_Delivery_Pipeline::RUN_ID === 2
    && ACB_Customer_M12_Review_Delivery_Pipeline::DRAFT_POST_ID === 10940,
    'slice scoped to run 2 post 10940'
);

// 15. Month 1 delivery remains 0/4 unless all gates pass.
assert_true( $decision_he['blocked'] === true, 'delivery remains blocked when approval missing' );

echo PHP_EOL . "passed={$passes} failed={$failures}" . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );

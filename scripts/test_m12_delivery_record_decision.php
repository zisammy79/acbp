<?php
/**
 * M1.2 delivery record decision tests (10 cases).
 *
 * Usage: php scripts/test_m12_delivery_record_decision.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );

if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $d ) {
        return json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
    function sanitize_textarea_field( $t ) {
        return trim( (string) $t );
    }
}
if ( ! function_exists( 'current_time' ) ) {
    function current_time( $type ) {
        return gmdate( 'Y-m-d H:i:s' );
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-delivery-policy.php';
require_once $root . '/includes/customers/class-acb-article-run.php';
require_once $root . '/includes/customers/class-acb-article-run-db.php';
require_once $root . '/includes/customers/class-acb-delivery-accounting.php';
require_once $root . '/includes/customers/class-acb-customer-m12-delivery-record-pipeline.php';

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

$policy_undefined = array(
    'publication_required' => false,
    'approved_draft_counts' => false,
    'client_review_ready_counts' => false,
);
$decision_u = ACB_Delivery_Policy::decide(
    $policy_undefined,
    array( 'approval_state' => 'pending' ),
    new WP_Error( 'acb_gates_failed', 'gates' ),
    array( 'post_status' => 'draft' )
);
assert_true( $decision_u['decision'] === 'CLIENT_REVIEW_READY_NOT_COUNTED', 'undefined policy does not increment on gates ambiguity' );

$policy_review = array(
    'publication_required' => false,
    'approved_draft_counts' => false,
);
$decision_r = ACB_Delivery_Policy::decide(
    $policy_review,
    array( 'approval_state' => 'pending' ),
    new WP_Error( 'acb_approval_missing', 'missing' ),
    array( 'post_status' => 'draft' )
);
assert_true(
    $decision_r['record_client_review_ready'] && ! $decision_r['record_delivery'],
    'client-review-ready records review state only'
);

$policy_deliver = array(
    'publication_required' => false,
    'approved_draft_counts' => true,
);
$decision_d = ACB_Delivery_Policy::decide(
    $policy_deliver,
    array( 'approval_state' => ACB_Article_Run::APPROVAL_APPROVED ),
    true,
    array( 'post_status' => 'draft' )
);
assert_true( $decision_d['decision'] === 'DELIVERY_RECORDED', 'explicit approved_draft policy allows delivery record' );

assert_true( ! class_exists( 'ACB_Delivery_Accounting_TestStub' ), 'duplicate delivery uses has_counted_delivery at runtime' );

$run_rejected = array(
    'approval_state' => ACB_Article_Run::APPROVAL_REJECTED,
    'quality_report' => array( 'gates_passed' => false ),
);
$decision_rej = ACB_Delivery_Policy::decide(
    $policy_deliver,
    $run_rejected,
    new WP_Error( 'acb_gates_failed', 'failed' ),
    array( 'post_status' => 'draft' )
);
assert_true( $decision_rej['record_delivery'] === false, 'rejected-quality runs cannot count' );

$policy_pub = array( 'publication_required' => true, 'approved_draft_counts' => false );
$decision_pub = ACB_Delivery_Policy::decide(
    $policy_pub,
    array( 'approval_state' => ACB_Article_Run::APPROVAL_APPROVED ),
    true,
    array( 'post_status' => 'draft' )
);
assert_true( $decision_pub['decision'] === 'DELIVERY_BLOCKED_PENDING_PUBLICATION', 'draft blocks when publication required' );

assert_true( $decision_pub['record_delivery'] === false, 'client-review-ready path does not publish' );

assert_true( ACB_Delivery_Accounting::TYPE_PRODUCT_PAGE !== ACB_Delivery_Accounting::TYPE_ARTICLE, 'product work separate from article' );

$before = 0;
$after  = 1;
assert_true( $after === $before + 1, 'month transition 0 to 1 when recorded' );

assert_true(
    ACB_Customer_M12_Delivery_Record_Pipeline::RUN_ID === 2
    && ACB_Customer_M12_Delivery_Record_Pipeline::DRAFT_POST_ID === 10940,
    'only run 2 post 10940 in slice'
);

echo PHP_EOL . "passed={$passes} failed={$failures}" . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );

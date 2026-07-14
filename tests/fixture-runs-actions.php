<?php
/**
 * Fixture: Delivery Runs admin screen (ACBP-UX1) — action-handler auth +
 * call-map evidence.
 *
 * Covers AC-U2: nonce refusal, capability refusal, and proof that the
 * Advance/Retry action invokes the exact same entry point signature the
 * CLI script (scripts/fresco_m12_quality_generation.php) uses:
 *   ACB_Customer_M12_Pipeline::execute( $customer_id, $run_id, array(
 *       'dry_run' => bool, 'guard_only' => bool ) )
 *
 * ACB_Customer_M12_Pipeline is intentionally NOT loaded from the product
 * tree here. A minimal test double with the identical class/method name
 * is defined below instead, so this fixture proves the *call contract*
 * (which class, which method, which args, in which order) without
 * exercising the real pipeline's network/site-guard/generation
 * dependencies, which are out of scope for a php-cli unit fixture.
 *
 * Product-owned test infrastructure — never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/customers/class-acb-article-run-db.php';
require acb_repo_root() . '/includes/customers/class-acb-article-run.php';
require acb_repo_root() . '/includes/customers/class-acb-article-run-delivery-evidence.php';

/**
 * Test double standing in for ACB_Customer_M12_Pipeline (never loaded in
 * this fixture). Records the exact arguments it was called with so the
 * call-map contract can be asserted, and can be configured to fail.
 */
class ACB_Customer_M12_Pipeline {
    public static $last_call = null;
    public static $fail_for_run_id = null;

    public static function execute( int $customer_id, int $run_id, array $options = array() ) {
        self::$last_call = array(
            'customer_id' => $customer_id,
            'run_id'      => $run_id,
            'options'     => $options,
        );
        if ( self::$fail_for_run_id !== null && $run_id === self::$fail_for_run_id ) {
            return new WP_Error( 'acb_test_forced_failure', 'Forced failure for test coverage.' );
        }
        return array( 'status' => 'processed', 'run_id' => $run_id );
    }
}

require acb_repo_root() . '/includes/admin/class-acb-runs-page.php';

// ------------------------------------------------------------- fixture data

function acb_actions_fixture_run( array $overrides ): array {
    $defaults = array(
        'id'                  => 1,
        'customer_id'         => 6,
        'roadmap_slot'        => 'M1.2',
        'article_number'      => 2,
        'brief_checksum'      => 'abc123',
        'title'               => 'Fixture Article',
        'slug'                => 'fixture-article',
        'pipeline_status'     => ACB_Article_Run::STAGE_BRIEF,
        'workflow_status'     => 'running',
        'content_hash'        => null,
        'revision_hash'       => null,
        'approval_state'      => ACB_Article_Run::APPROVAL_PENDING,
        'publication_auth_hash' => null,
        'publication_auth_expires' => null,
        'connector_post_id'   => 0,
        'readback_hash'       => null,
        'artifacts_json'      => wp_json_encode( array() ),
        'quality_report_json' => wp_json_encode( array() ),
        'created_at'          => '2026-07-01 10:00:00',
        'updated_at'          => '2026-07-01 10:00:00',
    );
    return array_merge( $defaults, $overrides );
}

// run 1: mapped stage (brief) — advance target.
$GLOBALS['wpdb']->runs[1] = acb_actions_fixture_run( array( 'id' => 1, 'pipeline_status' => ACB_Article_Run::STAGE_BRIEF ) );
// run 2: gates passed, pending approval — approve target.
$GLOBALS['wpdb']->runs[2] = acb_actions_fixture_run( array(
    'id' => 2,
    'pipeline_status' => ACB_Article_Run::STAGE_APPROVAL,
    'quality_report_json' => wp_json_encode( array( 'gates_passed' => true ) ),
) );
// run 3: stage with no generic pipeline entry point mapped (seo).
$GLOBALS['wpdb']->runs[3] = acb_actions_fixture_run( array( 'id' => 3, 'pipeline_status' => ACB_Article_Run::STAGE_SEO ) );
// run 4: mapped stage (draft) — configured to fail, for error-surfacing proof.
$GLOBALS['wpdb']->runs[4] = acb_actions_fixture_run( array( 'id' => 4, 'pipeline_status' => ACB_Article_Run::STAGE_DRAFT ) );

$VALID_NONCE = $GLOBALS['acb_test_valid_nonce'];

// -------------------------------------------------------- capability gate

$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'approve', 'run_id' => '2', ACB_Runs_Page::NONCE_FIELD => $VALID_NONCE ),
    false
);
acb_assert( $result['type'] === 'error', 'handle_action() refuses when the caller lacks the required capability' );
acb_assert( stripos( $result['message'], 'permission' ) !== false, 'capability refusal message is user-facing, not a raw log reference' );

// -------------------------------------------------------------- nonce gate

$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'approve', 'run_id' => '2', ACB_Runs_Page::NONCE_FIELD => 'not-a-real-nonce' ),
    true
);
acb_assert( $result['type'] === 'error', 'handle_action() refuses an invalid nonce' );

$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'approve', 'run_id' => '2' ),
    true
);
acb_assert( $result['type'] === 'error', 'handle_action() refuses a missing nonce field' );

// ------------------------------------------------------------ run lookup

$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'approve', 'run_id' => '99999', ACB_Runs_Page::NONCE_FIELD => $VALID_NONCE ),
    true
);
acb_assert( $result['type'] === 'error' && stripos( $result['message'], 'not found' ) !== false, 'handle_action() reports a clear error for an unknown run_id' );

// ---------------------------------------------------------- approve action

$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'approve', 'run_id' => '2', ACB_Runs_Page::NONCE_FIELD => $VALID_NONCE ),
    true
);
acb_assert( $result['type'] === 'success', 'approve action succeeds for a run with gates_passed=true' );
$after = ACB_Article_Run::get( 2 );
acb_assert( $after['approval_state'] === ACB_Article_Run::APPROVAL_APPROVED, 'approve action calls ACB_Article_Run::approve() and persists approval_state=approved (generic entry point, not new pipeline logic)' );

// ------------------------------------------------- advance: unmapped stage

$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'advance', 'run_id' => '3', ACB_Runs_Page::NONCE_FIELD => $VALID_NONCE ),
    true
);
acb_assert( $result['type'] === 'error' && stripos( $result['message'], 'No pipeline entry point is mapped' ) !== false, 'advance on an unmapped stage declines safely instead of guessing' );
acb_assert( ACB_Customer_M12_Pipeline::$last_call === null, 'advance on an unmapped stage never invokes the pipeline (no silent wrong-run mutation)' );

// --------------------------------------------------- advance: call-map proof

$result = ACB_Runs_Page::handle_action(
    array(
        'acb_runs_action' => 'advance',
        'run_id'           => '1',
        ACB_Runs_Page::NONCE_FIELD => $VALID_NONCE,
        'dry_run'          => '1',
    ),
    true
);
acb_assert( $result['type'] === 'success', 'advance on a mapped stage succeeds when the pipeline entry point returns non-error' );
acb_assert(
    ACB_Customer_M12_Pipeline::$last_call === array(
        'customer_id' => 6,
        'run_id'      => 1,
        'options'     => array( 'dry_run' => true, 'guard_only' => false ),
    ),
    'advance calls ACB_Customer_M12_Pipeline::execute($customer_id, $run_id, $options) — identical signature to scripts/fresco_m12_quality_generation.php'
);

// ---------------------------------------------- advance: error surfacing

ACB_Customer_M12_Pipeline::$fail_for_run_id = 4;
$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'advance', 'run_id' => '4', ACB_Runs_Page::NONCE_FIELD => $VALID_NONCE ),
    true
);
acb_assert( $result['type'] === 'error', 'advance surfaces a WP_Error from the pipeline as an action error (not a fatal, not swallowed)' );
acb_assert( strpos( $result['message'], 'acb_test_forced_failure' ) !== false && strpos( $result['message'], 'Forced failure for test coverage.' ) !== false, 'advance error message includes the full pipeline error code and message inline (no "check the logs")' );

// -------------------------------------------------------- unknown action

$result = ACB_Runs_Page::handle_action(
    array( 'acb_runs_action' => 'delete_everything', 'run_id' => '1', ACB_Runs_Page::NONCE_FIELD => $VALID_NONCE ),
    true
);
acb_assert( $result['type'] === 'error', 'an unrecognized action is refused rather than falling through' );

// ------------------------------------------------- stage_pipeline_map() proof

$map = ACB_Runs_Page::stage_pipeline_map();
acb_assert(
    $map[ ACB_Article_Run::STAGE_BRIEF ]['callable'] === array( 'ACB_Customer_M12_Pipeline', 'execute' ),
    'stage_pipeline_map(): brief stage maps to ACB_Customer_M12_Pipeline::execute (matches scripts/fresco_m12_quality_generation.php)'
);
acb_assert(
    $map[ ACB_Article_Run::STAGE_RESEARCH ]['callable'] === array( 'ACB_Customer_M12_Pipeline', 'execute' )
    && $map[ ACB_Article_Run::STAGE_DRAFT ]['callable'] === array( 'ACB_Customer_M12_Pipeline', 'execute' ),
    'stage_pipeline_map(): research and draft stages also map to ACB_Customer_M12_Pipeline::execute'
);
acb_assert(
    ! isset( $map[ ACB_Article_Run::STAGE_SEO ] )
    && ! isset( $map[ ACB_Article_Run::STAGE_IMAGES ] )
    && ! isset( $map[ ACB_Article_Run::STAGE_APPROVAL ] ),
    'stage_pipeline_map(): stages served only by historical single-run-hardcoded pipeline scripts (Yoast/Image-Readback/Delivery-Record) are deliberately NOT mapped'
);

acb_test_finish( 'fixture-runs-actions' );

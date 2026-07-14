<?php
/**
 * Fixture: Delivery Runs admin screen (ACBP-UX1) — data-layer + render.
 *
 * Covers AC-U1 (list/filters/detail/empty-state render from fixture data)
 * and the state-badge mapping requirement. Loads only the read-path
 * product classes actually touched by the screen (ACB_Article_Run,
 * ACB_Article_Run_DB, ACB_Article_Run_Delivery_Evidence, ACB_Customer_DB,
 * ACB_Customer_Manager, ACB_Runs_Page) — never the pipeline execute()
 * classes, which are exercised separately (with a test double) in
 * fixture-runs-actions.php.
 *
 * Product-owned test infrastructure — never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/customers/class-acb-article-run-db.php';
require acb_repo_root() . '/includes/customers/class-acb-article-run.php';
require acb_repo_root() . '/includes/customers/class-acb-article-run-delivery-evidence.php';
require acb_repo_root() . '/includes/customers/class-acb-customer-db.php';
require acb_repo_root() . '/includes/customers/class-acb-customer-manager.php';
require acb_repo_root() . '/includes/admin/class-acb-runs-page.php';

// ------------------------------------------------------------- fixture data

$GLOBALS['wpdb']->customers[6] = array(
    'id'       => 6,
    'name'     => 'Customer Six',
    'site_url' => 'https://example-customer-six.test',
    'status'   => 'active',
);
$GLOBALS['wpdb']->customers[7] = array(
    'id'       => 7,
    'name'     => 'Customer Seven',
    'site_url' => 'https://example-customer-seven.test',
    'status'   => 'active',
);

function acb_fixture_run_row( array $overrides ): array {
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

// Run 1: clean in-progress run (Customer Six).
$GLOBALS['wpdb']->runs[1] = acb_fixture_run_row( array(
    'id'          => 1,
    'customer_id' => 6,
    'title'       => 'In-Progress Article',
    'pipeline_status' => ACB_Article_Run::STAGE_DRAFT,
    'workflow_status'  => 'running',
) );

// Run 2: ready for approval, gates passed (Customer Six).
$GLOBALS['wpdb']->runs[2] = acb_fixture_run_row( array(
    'id'          => 2,
    'customer_id' => 6,
    'title'       => 'Ready For Approval Article',
    'pipeline_status'     => ACB_Article_Run::STAGE_APPROVAL,
    'workflow_status'      => 'ready_for_approval',
    'quality_report_json' => wp_json_encode( array( 'gates_passed' => true, 'checked_at' => '2026-07-01T10:05:00Z' ) ),
) );

// Run 3: blocked with recorded gate errors — the invisible-failure case
// the UX assessment flagged (Customer Seven).
$GLOBALS['wpdb']->runs[3] = acb_fixture_run_row( array(
    'id'          => 3,
    'customer_id' => 7,
    'title'       => 'Blocked Article',
    'pipeline_status' => ACB_Article_Run::STAGE_LINKS,
    'workflow_status'  => 'blocked',
    'artifacts_json' => wp_json_encode( array(
        'internal_link_plan' => array(
            'passed' => false,
            'errors' => array( 'Requires at least 4 internal links; found 1.' ),
            'links'  => array( 'https://example-customer-seven.test/product' ),
            'count'  => 1,
        ),
    ) ),
) );

// Run 4: approved (Customer Six).
$GLOBALS['wpdb']->runs[4] = acb_fixture_run_row( array(
    'id'          => 4,
    'customer_id' => 6,
    'title'       => 'Approved Article',
    'pipeline_status'     => ACB_Article_Run::STAGE_APPROVAL,
    'workflow_status'      => 'ready_for_approval',
    'approval_state'       => ACB_Article_Run::APPROVAL_APPROVED,
    'quality_report_json' => wp_json_encode( array( 'gates_passed' => true ) ),
) );

// Run 5: published (Customer Seven).
$GLOBALS['wpdb']->runs[5] = acb_fixture_run_row( array(
    'id'          => 5,
    'customer_id' => 7,
    'title'       => 'Published Article',
    'pipeline_status' => ACB_Article_Run::STAGE_PUBLISHED,
    'workflow_status'  => 'completed',
    'approval_state'   => ACB_Article_Run::APPROVAL_APPROVED,
) );

// -------------------------------------------------------- data-layer tests

$all = ACB_Article_Run::get_all();
acb_assert( count( $all ) === 5, 'get_all() returns every seeded run' );
acb_assert( $all[0]['id'] === 5, 'get_all() orders newest (highest id) first' );
acb_assert( is_array( $all[0]['artifacts'] ) && is_array( $all[0]['quality_report'] ), 'get_all() hydrates artifacts/quality_report from *_json columns' );

// ---------------------------------------------------------- badge mapping

$by_id = array();
foreach ( $all as $r ) { $by_id[ $r['id'] ] = $r; }

$badge1 = ACB_Runs_Page::badge_for_run( $by_id[1] );
acb_assert( $badge1['class'] === 'info' && $badge1['label'] === 'In Progress', 'badge: running/draft -> In Progress (info)' );

$badge2 = ACB_Runs_Page::badge_for_run( $by_id[2] );
acb_assert( $badge2['class'] === 'warning' && $badge2['label'] === 'Ready for Approval', 'badge: ready_for_approval -> Ready for Approval (warning)' );

$badge3 = ACB_Runs_Page::badge_for_run( $by_id[3] );
acb_assert( $badge3['class'] === 'error' && $badge3['label'] === 'Attention', 'badge: workflow_status=blocked -> Attention (error)' );
acb_assert( ACB_Runs_Page::is_attention( $by_id[3] ) === true, 'is_attention() true for blocked run' );

$badge4 = ACB_Runs_Page::badge_for_run( $by_id[4] );
acb_assert( $badge4['class'] === 'success' && $badge4['label'] === 'Approved', 'badge: approval_state=approved -> Approved (success)' );

$badge5 = ACB_Runs_Page::badge_for_run( $by_id[5] );
acb_assert( $badge5['class'] === 'success' && $badge5['label'] === 'Published', 'badge: pipeline_status=published -> Published (success)' );

$unknown_run = acb_fixture_run_row( array( 'id' => 99, 'pipeline_status' => 'brief', 'workflow_status' => 'weird_custom_state' ) );
$unknown_run['artifacts'] = array();
$unknown_run['quality_report'] = array();
$badge_unknown = ACB_Runs_Page::badge_for_run( $unknown_run );
acb_assert( $badge_unknown['class'] === 'neutral' && $badge_unknown['label'] === 'Unknown', 'badge: unrecognized workflow state -> Unknown (neutral), never a false positive/negative' );

// ----------------------------------------------------------------- filters

$only_customer_6 = ACB_Runs_Page::filter_runs( $all, array( 'customer_id' => 6 ) );
acb_assert_same_set( array( 1, 2, 4 ), array_column( $only_customer_6, 'id' ), 'filter_runs(customer_id=6) returns exactly customer 6 runs' );

$only_customer_7 = ACB_Runs_Page::filter_runs( $all, array( 'customer_id' => 7 ) );
acb_assert_same_set( array( 3, 5 ), array_column( $only_customer_7, 'id' ), 'filter_runs(customer_id=7) returns exactly customer 7 runs' );

$attention_only = ACB_Runs_Page::filter_runs( $all, array( 'status' => 'attention' ) );
acb_assert_same_set( array( 3 ), array_column( $attention_only, 'id' ), 'filter_runs(status=attention) surfaces exactly the blocked run' );

$success_only = ACB_Runs_Page::filter_runs( $all, array( 'status' => 'success' ) );
acb_assert_same_set( array( 4, 5 ), array_column( $success_only, 'id' ), 'filter_runs(status=success) returns approved+published runs' );

$no_filter = ACB_Runs_Page::filter_runs( $all, array() );
acb_assert( count( $no_filter ) === 5, 'filter_runs() with no filters returns the full set' );

// ------------------------------------------------------------- error text

$errors3 = ACB_Runs_Page::collect_error_messages( $by_id[3] );
acb_assert( count( $errors3 ) === 1 && strpos( $errors3[0], 'Requires at least 4 internal links; found 1.' ) !== false, 'collect_error_messages() surfaces the persisted gate error text verbatim (no truncation at the data layer)' );

$errors1 = ACB_Runs_Page::collect_error_messages( $by_id[1] );
acb_assert( $errors1 === array(), 'collect_error_messages() empty for a run with no recorded gate errors' );

// ------------------------------------------------------------- render (AC-U1)

$_GET  = array( 'page' => ACB_Runs_Page::MENU_SLUG );
$_POST = array();

ob_start();
ACB_Runs_Page::render_page();
$list_html = ob_get_clean();
acb_assert( strpos( $list_html, 'Delivery Runs' ) !== false, 'render_page() list view renders the screen title' );
acb_assert( strpos( $list_html, 'In-Progress Article' ) !== false, 'render_page() list view renders a seeded run title' );
acb_assert( strpos( $list_html, 'Attention' ) !== false, 'render_page() list view renders the Attention badge for the blocked run' );
acb_assert( strpos( $list_html, 'widefat' ) !== false, 'render_page() list view renders a native WP admin table (no new styling framework)' );
acb_assert( strpos( $list_html, 'Requires at least 4 internal links' ) !== false, 'render_page() list view renders the error excerpt column' );

// filtered list view
$_GET = array( 'page' => ACB_Runs_Page::MENU_SLUG, 'customer_id' => '7' );
ob_start();
ACB_Runs_Page::render_page();
$filtered_html = ob_get_clean();
acb_assert( strpos( $filtered_html, 'Blocked Article' ) !== false, 'filtered list view (customer_id=7) includes customer 7 run' );
acb_assert( strpos( $filtered_html, 'In-Progress Article' ) === false, 'filtered list view (customer_id=7) excludes customer 6 run' );

// detail view
$_GET = array( 'page' => ACB_Runs_Page::MENU_SLUG, 'action' => 'detail', 'run_id' => '3' );
ob_start();
ACB_Runs_Page::render_page();
$detail_html = ob_get_clean();
acb_assert( strpos( $detail_html, 'Blocked Article' ) !== false, 'detail view renders the run title' );
acb_assert( strpos( $detail_html, 'Requires at least 4 internal links; found 1.' ) !== false, 'detail view renders full, untruncated error text' );
acb_assert( strpos( $detail_html, 'Delivery Gate Evidence' ) !== false, 'detail view renders the delivery-gate evidence section' );
acb_assert( strpos( $detail_html, 'Customer Seven' ) !== false, 'detail view resolves and renders the customer name' );

// detail view: run not found
$_GET = array( 'page' => ACB_Runs_Page::MENU_SLUG, 'action' => 'detail', 'run_id' => '9999' );
ob_start();
ACB_Runs_Page::render_page();
$missing_html = ob_get_clean();
acb_assert( strpos( $missing_html, 'Article run not found.' ) !== false, 'detail view for an unknown run_id shows a clear not-found message, not a fatal error' );

// empty state
$GLOBALS['wpdb']->runs = array();
$_GET = array( 'page' => ACB_Runs_Page::MENU_SLUG );
ob_start();
ACB_Runs_Page::render_page();
$empty_html = ob_get_clean();
acb_assert( strpos( $empty_html, 'No delivery runs yet' ) !== false, 'empty state renders helpful first-use copy, not a blank table' );
acb_assert( strpos( $empty_html, '<table' ) === false, 'empty state does not render an empty table shell' );

// capability refusal at the page level (defense in depth alongside the
// action-handler capability check tested in fixture-runs-actions.php)
$GLOBALS['acb_test_current_user_can'] = false;
$threw = false;
try {
    ACB_Runs_Page::render_page();
} catch ( ACB_Test_WP_Die_Exception $e ) {
    $threw = true;
}
acb_assert( $threw === true, 'render_page() refuses (wp_die) for a user without the required capability' );
$GLOBALS['acb_test_current_user_can'] = true;

acb_test_finish( 'fixture-runs-data' );

<?php
/**
 * Tenant authorization matrix (disposable or live).
 *
 * ACB_CUSTOMER_ID=6 ACB_OTHER_CUSTOMER_ID=1 wp eval-file scripts/fresco_tenant_uat.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$other_id    = (int) ( getenv( 'ACB_OTHER_CUSTOMER_ID' ) ?: 1 );
$owner_login = sanitize_user( (string) ( getenv( 'ACB_FRESCO_WP_USER' ) ?: '' ) );

$rows = array();

$owner = $owner_login ? get_user_by( 'login', $owner_login ) : null;
$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
$admin_id = ! empty( $admin ) ? (int) $admin[0]->ID : 0;

if ( $owner ) {
    $rows[] = array(
        'case' => 'owner_access_own_customer',
        'pass' => ACB_Client_Roles::user_can_access_customer( (int) $owner->ID, $customer_id, 'acb_client_view_overview' ),
    );
    $rows[] = array(
        'case' => 'owner_cross_tenant_denied',
        'pass' => ! ACB_Client_Roles::user_can_access_customer( (int) $owner->ID, $other_id, 'acb_client_view_overview' ),
    );
    $rows[] = array(
        'case' => 'owner_no_manage_options',
        'pass' => ! user_can( (int) $owner->ID, 'manage_options' ),
    );
    $rows[] = array(
        'case' => 'owner_can_approve',
        'pass' => ACB_Client_Roles::user_can_access_customer( (int) $owner->ID, $customer_id, 'acb_client_approve' ),
    );
}

if ( $admin_id > 0 ) {
    $rows[] = array(
        'case' => 'admin_access_assigned_customer',
        'pass' => ACB_Client_Roles::user_can_access_customer( $admin_id, $customer_id, 'acb_client_view_overview' ),
    );
}

$runs = ACB_Article_Run::get_for_customer( $customer_id );
$run_id = ! empty( $runs ) ? (int) $runs[0]['id'] : 0;
if ( $owner && $run_id > 0 ) {
    wp_set_current_user( (int) $owner->ID );
    $req = new WP_REST_Request( 'GET', '/acb-client/v1/articles/' . $run_id );
    $req->set_param( 'customer_id', $customer_id );
    $allowed = ACB_Client_REST::authorize_client( $req );
    $rows[] = array( 'case' => 'owner_rest_article_detail', 'pass' => $allowed === true );

    $req_bad = new WP_REST_Request( 'GET', '/acb-client/v1/articles/' . $run_id );
    $req_bad->set_param( 'customer_id', $other_id );
    $denied = ACB_Client_REST::authorize_client( $req_bad );
    $rows[] = array(
        'case' => 'owner_rest_cross_tenant_denied',
        'pass' => is_wp_error( $denied ),
    );
}

wp_set_current_user( 0 );
$unauth = new WP_REST_Request( 'GET', '/acb-client/v1/overview' );
$unauth->set_param( 'customer_id', $customer_id );
$rows[] = array(
    'case' => 'unauthenticated_client_api_denied',
    'pass' => is_wp_error( ACB_Client_REST::authorize_client( $unauth ) ),
);

$passed = count( array_filter( $rows, static function ( $r ) { return ! empty( $r['pass'] ); } ) );
echo wp_json_encode(
    array(
        'total'  => count( $rows ),
        'passed' => $passed,
        'failed' => count( $rows ) - $passed,
        'rows'   => $rows,
    ),
    JSON_UNESCAPED_UNICODE
) . PHP_EOL;
exit( $passed === count( $rows ) ? 0 : 1 );

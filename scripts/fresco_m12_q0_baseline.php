<?php
/**
 * Q0 read-only baseline for M1.2 quality generation slice.
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_q0_baseline.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_id      = 2;
$post_id     = 10940;

$customer = ACB_Customer_Manager::get( $customer_id );
$run      = ACB_Article_Run::get( $run_id );
$status   = ACB_Remote_Connector::call_status( $customer_id );
$delivery = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );
$guard    = ACB_Customer_Site_Guard::identity_snapshot( $customer_id );

$readback = null;
if ( class_exists( 'ACB_Connector_Readback' ) ) {
    $readback = ACB_Connector_Readback::fetch_post( $customer_id, $post_id );
}

echo wp_json_encode(
    array(
        'customer_id'        => $customer_id,
        'customer_site_url'  => $customer['site_url'] ?? null,
        'connector_version'  => is_wp_error( $status ) ? null : ( $status['connector_version'] ?? null ),
        'run_id'             => $run_id,
        'run_workflow'       => $run['workflow_status'] ?? null,
        'run_pipeline'       => $run['pipeline_status'] ?? null,
        'connector_post_id'  => $run['connector_post_id'] ?? null,
        'effective_config'   => $run['artifacts']['effective_config']['values'] ?? null,
        'word_count_gate'    => $run['artifacts']['word_count_gate'] ?? null,
        'draft_readback'     => is_wp_error( $readback )
            ? array( 'error' => $readback->get_error_code() )
            : array(
                'post_id'    => $readback['post_id'] ?? null,
                'word_count' => $readback['word_count'] ?? null,
                'status'     => $readback['post_status'] ?? null,
            ),
        'delivery_june_2026' => $delivery,
        'customer_site_guard_identity' => $guard,
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
) . PHP_EOL;

<?php
/**
 * D0 baseline — delivery record decision (read-only).
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_d0_delivery_baseline.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m12-delivery-record-or-client-approval';

$result = ACB_Customer_M12_Delivery_Record_Pipeline::execute( $customer_id, array( 'baseline_only' => true ) );

$output = array(
    'gate'    => 'D0',
    'read_only' => true,
    'success' => ! is_wp_error( $result ),
    'result'  => is_wp_error( $result ) ? array( 'error' => $result->get_error_code() ) : $result,
);

if ( is_dir( $run_dir ) ) {
    wp_mkdir_p( $run_dir . '/evidence' );
    file_put_contents(
        $run_dir . '/evidence/d0_baseline_' . gmdate( 'YmdHis' ) . '.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

<?php
/**
 * M1.2 delivery recording / client-review decision (no publish).
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_delivery_record_decision.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m12-delivery-record-or-client-approval';

$result = ACB_Customer_M12_Delivery_Record_Pipeline::execute( $customer_id );

$output = array(
    'gate'        => 'D1-D4',
    'success'     => ! is_wp_error( $result ),
    'customer_id' => $customer_id,
    'error_code'  => is_wp_error( $result ) ? $result->get_error_code() : null,
    'result'      => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

if ( is_dir( $run_dir ) ) {
    wp_mkdir_p( $run_dir . '/evidence' );
    file_put_contents(
        $run_dir . '/evidence/m12_delivery_record_decision_' . gmdate( 'YmdHis' ) . '.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

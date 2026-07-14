<?php
/**
 * M1.1 duplicate-H2 micro-fix and final client-review confirmation.
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m11_final_client_confirmation.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m11-final-client-confirmation';

$result = ACB_Customer_M11_Final_Client_Confirmation_Pipeline::execute( $customer_id );

$output = array(
    'success'       => ! is_wp_error( $result ),
    'customer_id'   => $customer_id,
    'draft_post_id' => ACB_Customer_M11_Final_Client_Confirmation_Pipeline::DRAFT_POST_ID,
    'error_code'    => is_wp_error( $result ) ? $result->get_error_code() : null,
    'error_message' => is_wp_error( $result ) ? $result->get_error_message() : null,
    'result'        => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

if ( is_dir( $run_dir ) ) {
    wp_mkdir_p( $run_dir . '/evidence' );
    file_put_contents(
        $run_dir . '/evidence/m11_final_confirmation_live.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

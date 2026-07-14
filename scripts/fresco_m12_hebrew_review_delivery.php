<?php
/**
 * M1.2 Hebrew LLM review, artifact merge, delivery gate re-evaluation.
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_hebrew_review_delivery.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m12-hebrew-review-delivery-gate';

$result = ACB_Customer_M12_Review_Delivery_Pipeline::execute( $customer_id );

$branch = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --abbrev-ref HEAD 2>/dev/null' ) );
$commit = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --short HEAD 2>/dev/null' ) );

$output = array(
    'gate'        => 'H1-H5',
    'success'     => ! is_wp_error( $result ),
    'branch'      => $branch,
    'commit'      => $commit,
    'customer_id' => $customer_id,
    'run_id'      => ACB_Customer_M12_Review_Delivery_Pipeline::RUN_ID,
    'draft_post_id' => ACB_Customer_M12_Review_Delivery_Pipeline::DRAFT_POST_ID,
    'error_code'  => is_wp_error( $result ) ? $result->get_error_code() : null,
    'error_message' => is_wp_error( $result ) ? $result->get_error_message() : null,
    'result'      => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

if ( is_dir( $run_dir ) ) {
    $evidence = $run_dir . '/evidence';
    wp_mkdir_p( $evidence );
    file_put_contents(
        $evidence . '/m12_hebrew_review_delivery_' . gmdate( 'YmdHis' ) . '.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

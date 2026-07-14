<?php
/**
 * M1.2 image upload, draft update, and authenticated read-back.
 *
 * ACB_CUSTOMER_ID=6 ACB_DRY_RUN=0 wp eval-file scripts/fresco_m12_image_readback.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$dry_run     = getenv( 'ACB_DRY_RUN' ) === '1';
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m12-image-readback';

$result = ACB_Customer_M12_Image_Readback_Pipeline::execute(
    $customer_id,
    array( 'dry_run' => $dry_run )
);

$branch = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --abbrev-ref HEAD 2>/dev/null' ) );
$commit = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --short HEAD 2>/dev/null' ) );

$output = array(
    'gate'          => 'I1-I7',
    'success'       => ! is_wp_error( $result ),
    'branch'        => $branch,
    'commit'        => $commit,
    'customer_id'   => $customer_id,
    'dry_run'       => $dry_run,
    'draft_post_id' => ACB_Customer_M12_Image_Readback_Pipeline::DRAFT_POST_ID,
    'error_code'    => is_wp_error( $result ) ? $result->get_error_code() : null,
    'error_message' => is_wp_error( $result ) ? $result->get_error_message() : null,
    'result'        => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

if ( is_dir( $run_dir ) ) {
    $evidence = $run_dir . '/evidence';
    if ( ! is_dir( $evidence ) ) {
        wp_mkdir_p( $evidence );
    }
    $suffix = $dry_run ? 'dry_run' : 'live';
    file_put_contents(
        $evidence . '/m12_image_readback_' . $suffix . '_' . gmdate( 'YmdHis' ) . '.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

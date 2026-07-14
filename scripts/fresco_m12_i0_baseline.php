<?php
/**
 * I0 baseline — read-only M1.2 image/readback state.
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_i0_baseline.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m12-image-readback';

$result = ACB_Customer_M12_Image_Readback_Pipeline::execute(
    $customer_id,
    array( 'baseline_only' => true )
);

$branch = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --abbrev-ref HEAD 2>/dev/null' ) );
$commit = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --short HEAD 2>/dev/null' ) );
$status = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' status --porcelain 2>/dev/null' ) );

$output = array(
    'gate'          => 'I0',
    'read_only'     => true,
    'branch'        => $branch,
    'commit'        => $commit,
    'working_tree'  => $status === '' ? 'clean' : 'dirty',
    'working_tree_porcelain' => $status,
    'success'       => ! is_wp_error( $result ),
    'error_code'    => is_wp_error( $result ) ? $result->get_error_code() : null,
    'error_message' => is_wp_error( $result ) ? $result->get_error_message() : null,
    'connector_version' => '1.2.0',
    'result'        => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

if ( is_dir( $run_dir ) ) {
    $evidence = $run_dir . '/evidence';
    if ( ! is_dir( $evidence ) ) {
        wp_mkdir_p( $evidence );
    }
    file_put_contents(
        $evidence . '/i0_baseline_' . gmdate( 'YmdHis' ) . '.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

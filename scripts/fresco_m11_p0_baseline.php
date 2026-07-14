<?php
/**
 * P0 baseline — read-only M1.1 draft 10939 polish state.
 *
 * ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m11_p0_baseline.php
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_dir     = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m11-final-polish-client-review';

$result = ACB_Customer_M11_Polish_Pipeline::execute( $customer_id, array( 'baseline_only' => true ) );

$branch = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --abbrev-ref HEAD 2>/dev/null' ) );
$commit = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --short HEAD 2>/dev/null' ) );
$status = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' status --porcelain 2>/dev/null' ) );

$output = array(
    'gate'         => 'P0',
    'read_only'    => true,
    'branch'       => $branch,
    'commit'       => $commit,
    'working_tree' => $status === '' ? 'clean' : 'dirty',
    'success'      => ! is_wp_error( $result ),
    'error_code'   => is_wp_error( $result ) ? $result->get_error_code() : null,
    'result'       => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

if ( is_dir( $run_dir ) ) {
    wp_mkdir_p( $run_dir . '/evidence' );
    file_put_contents(
        $run_dir . '/evidence/p0_baseline_live.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

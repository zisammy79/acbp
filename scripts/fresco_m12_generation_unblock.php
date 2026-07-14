<?php
/**
 * M1.2 generation unblock orchestration.
 *
 * ACB_CUSTOMER_ID=6 ACB_RUN_ID=2 wp eval-file scripts/fresco_m12_generation_unblock.php
 * ACB_DRY_RUN=1 — skip draft update
 */

$customer_id = (int) ( getenv( 'ACB_CUSTOMER_ID' ) ?: 6 );
$run_id      = (int) ( getenv( 'ACB_RUN_ID' ) ?: 2 );
$dry_run     = getenv( 'ACB_DRY_RUN' ) === '1';

$result = ACB_Customer_M12_Pipeline::execute(
    $customer_id,
    $run_id,
    array( 'dry_run' => $dry_run )
);

$branch = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --abbrev-ref HEAD 2>/dev/null' ) );
$commit = trim( (string) shell_exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' rev-parse --short HEAD 2>/dev/null' ) );

$output = array(
    'success'       => ! is_wp_error( $result ),
    'branch'        => $branch,
    'commit'        => $commit,
    'customer_id'   => $customer_id,
    'run_id'        => $run_id,
    'dry_run'       => $dry_run,
    'error_code'    => is_wp_error( $result ) ? $result->get_error_code() : null,
    'error_message' => is_wp_error( $result ) ? $result->get_error_message() : null,
    'result'        => is_wp_error( $result ) ? $result->get_error_data() : $result,
);

$evidence_dir = dirname( __DIR__ ) . '/runs/2026-06-19__acbp-m12-generation-unblock/evidence';
if ( is_dir( $evidence_dir ) ) {
    file_put_contents(
        $evidence_dir . '/m12_generation_unblock_' . gmdate( 'YmdHis' ) . '.json',
        wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT )
    );
}

echo wp_json_encode( $output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) . PHP_EOL;
exit( is_wp_error( $result ) ? 1 : 0 );

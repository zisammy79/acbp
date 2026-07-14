<?php
/**
 * Probe Gemini CLI runtime and write compact diagnostic evidence.
 *
 * Usage: php scripts/acbp_gemini_cli_probe.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );

require_once $root . '/includes/content/class-acb-gemini-cli-runner.php';

$probe = ACB_Gemini_CLI_Runner::probe();
$run_dir = $root . '/runs/2026-06-18__acbp-fresco-content-method-upgrade';
$diag = $run_dir . '/GEMINI_CLI_DIAGNOSTIC.md';

if ( ! is_dir( $run_dir ) ) {
    mkdir( $run_dir, 0777, true );
}

$md = "# GEMINI CLI DIAGNOSTIC\n\n"
    . "- Binary path: `" . (string) ( $probe['binary_path'] ?? '' ) . "`\n"
    . "- Available: " . ( ! empty( $probe['available'] ) ? 'yes' : 'no' ) . "\n"
    . "- Non-interactive flag detected: " . ( ! empty( $probe['non_interactive_flag'] ) ? 'yes' : 'no' ) . "\n"
    . "- Classification: `" . (string) ( $probe['classification'] ?? 'unknown' ) . "`\n"
    . "- Message: " . (string) ( $probe['message'] ?? '' ) . "\n"
    . "- Exit status: `" . (string) ( $probe['exit_status'] ?? '' ) . "`\n"
    . "- Timed out: " . ( ! empty( $probe['timed_out'] ) ? 'yes' : 'no' ) . "\n";

file_put_contents( $diag, $md );
echo json_encode(
    array(
        'diagnostic_path' => $diag,
        'classification'  => $probe['classification'] ?? 'unknown',
        'available'       => ! empty( $probe['available'] ),
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
) . PHP_EOL;

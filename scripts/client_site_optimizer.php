<?php
/**
 * Client site optimizer CLI — scan, recommend, optimize (dry-run default).
 *
 * Usage:
 *   php scripts/client_site_optimizer.php scan --customer=fresco --fixture=scripts/fixtures/client_site_scan_fresco.json
 *   php scripts/client_site_optimizer.php recommend --customer=fresco --fixture=...
 *   php scripts/client_site_optimizer.php optimize --customer=fresco --fixture=... [--apply]
 *
 * @package Autonomous_Content_Bot
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );

require_once $root . '/scripts/lib/client_site_optimizer_bootstrap.php';

$args    = array_slice( $argv, 1 );
$command = $args[0] ?? 'scan';
$opts    = acb_cli_parse_options( $args );

$customer = (string) ( $opts['customer'] ?? 'fresco' );
$fixture  = (string) ( $opts['fixture'] ?? '' );
$out_dir  = (string) ( $opts['out'] ?? $root . '/runs/2026-06-25__fresco-article-nav-and-client-site-optimizer/evidence' );

if ( $fixture === '' && $customer === 'fresco' ) {
    $fixture = $root . '/scripts/fixtures/client_site_scan_fresco.json';
}
if ( $fixture === '' && $customer === 'demo_services' ) {
    $fixture = $root . '/scripts/fixtures/client_site_scan_demo_en.json';
}

$profile = ACB_Client_Site_Customer_Profile::resolve( $customer );
$scan_opts = array(
    'customer_key' => $customer,
    'fixture'      => $fixture,
);
if ( ! empty( $opts['live-public'] ) ) {
    $scan_opts['live_public'] = true;
}

$scan = ACB_Client_Site_Scanner::scan( $scan_opts );
if ( is_wp_error( $scan ) ) {
    fwrite( STDERR, 'SCAN_ERROR ' . $scan->get_error_code() . ': ' . $scan->get_error_message() . "\n" );
    exit( 1 );
}

if ( ! is_dir( $out_dir ) ) {
    wp_mkdir_p( $out_dir );
}

$prefix = $customer . '_' . $command;

switch ( $command ) {
    case 'scan':
    case 'scan-client-site':
        $path = $out_dir . '/' . $prefix . '_scan.json';
        file_put_contents( $path, wp_json_encode( $scan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
        echo "WROTE {$path}\n";
        break;

    case 'recommend':
    case 'recommend-client-optimizations':
        $report = ACB_Client_Site_Recommender::recommend( $scan, $profile );
        $json_path = $out_dir . '/' . $prefix . '_recommendations.json';
        $md_path   = $out_dir . '/' . $prefix . '_recommendations.md';
        file_put_contents( $json_path, wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
        file_put_contents( $md_path, ACB_Client_Site_Recommender::to_markdown( $report, $scan, $profile ) );
        echo "WROTE {$json_path}\n";
        echo "WROTE {$md_path}\n";
        break;

    case 'optimize':
    case 'apply-client-optimizations':
        $dry_run = ! isset( $opts['apply'] );
        $report  = ACB_Client_Site_Recommender::recommend( $scan, $profile );
        $result  = ACB_Client_Site_Optimizer::optimize(
            $scan,
            $report['recommendations'],
            $profile,
            array(
                'dry_run'      => $dry_run,
                'apply'        => ! $dry_run,
                'before_state' => array( 'fixture' => $fixture, 'captured_at' => gmdate( 'c' ) ),
            )
        );
        $json_path = $out_dir . '/' . $prefix . '_optimize.json';
        file_put_contents( $json_path, wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
        echo 'MODE ' . ( $dry_run ? 'dry_run' : 'apply_requested' ) . "\n";
        echo "WROTE {$json_path}\n";
        break;

    default:
        fwrite( STDERR, "Unknown command: {$command}\n" );
        exit( 1 );
}

exit( 0 );

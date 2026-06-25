<?php
/**
 * Verification matrix for client-site optimizer capability.
 *
 * Usage: php scripts/test_client_site_optimizer.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );
require_once $root . '/scripts/lib/client_site_optimizer_bootstrap.php';

$failures = 0;
$passes   = 0;

function acb_opt_case( bool $ok, string $label ): void {
    global $failures, $passes;
    if ( $ok ) {
        $passes++;
        echo "PASS {$label}\n";
    } else {
        $failures++;
        echo "FAIL {$label}\n";
    }
}

// Fresco fixture scan (Hebrew / coffee customer — not language-universal by itself).
$fresco_fixture = $root . '/scripts/fixtures/client_site_scan_fresco.json';
$scan_fresco    = ACB_Client_Site_Scanner::scan( array( 'customer_key' => 'fresco', 'fixture' => $fresco_fixture ) );
acb_opt_case( ! is_wp_error( $scan_fresco ), 'Fresco fixture scan runs' );
acb_opt_case(
    (int) ( $scan_fresco['content_architecture']['article_category']['id'] ?? 0 ) === 97,
    'Fresco article category ID 97'
);
acb_opt_case( empty( $scan_fresco['navigation']['article_area_visible'] ), 'Fresco article area not in nav (fixture)' );

$profile_fresco = ACB_Client_Site_Customer_Profile::resolve( 'fresco' );
$rec_fresco     = ACB_Client_Site_Recommender::recommend( $scan_fresco, $profile_fresco );
acb_opt_case( ( $rec_fresco['summary']['total'] ?? 0 ) > 0, 'Fresco recommender produces items' );
acb_opt_case(
    ! empty( array_filter( $rec_fresco['recommendations'], static fn( $r ) => $r['category'] === 'header_navigation_fix' ) ),
    'Fresco nav fix recommendation present'
);

$opt_dry = ACB_Client_Site_Optimizer::optimize( $scan_fresco, $rec_fresco['recommendations'], $profile_fresco );
acb_opt_case( ! empty( $opt_dry['dry_run'] ), 'Optimize defaults to dry_run' );
acb_opt_case(
    ! empty( array_filter( $opt_dry['actions'], static fn( $a ) => $a['status'] === 'proposed' ) ),
    'Dry-run actions marked proposed'
);

$opt_apply_no_flag = ACB_Client_Site_Optimizer::optimize(
    $scan_fresco,
    $rec_fresco['recommendations'],
    $profile_fresco,
    array( 'dry_run' => false, 'apply' => false )
);
acb_opt_case(
    ! empty( array_filter( $opt_apply_no_flag['actions'], static fn( $a ) => $a['status'] === 'skipped' ) ),
    'Without apply flag actions skipped'
);

// Non-Fresco, non-Hebrew fixture proves customer/language agnostic adapters.
$demo_fixture = $root . '/scripts/fixtures/client_site_scan_demo_en.json';
$scan_demo    = ACB_Client_Site_Scanner::scan( array( 'customer_key' => 'demo_services', 'fixture' => $demo_fixture ) );
acb_opt_case( ! is_wp_error( $scan_demo ), 'Demo EN fixture scan runs' );
acb_opt_case( ( $scan_demo['site_identity']['language'] ?? '' ) === 'en', 'Demo site language en' );
acb_opt_case( ( $scan_demo['site_identity']['direction'] ?? '' ) === 'ltr', 'Demo site direction ltr' );

$profile_demo = ACB_Client_Site_Customer_Profile::resolve( 'demo_services' );
$rec_demo     = ACB_Client_Site_Recommender::recommend( $scan_demo, $profile_demo );
acb_opt_case( ( $rec_demo['summary']['total'] ?? 0 ) > 0, 'Demo EN recommender produces items' );
acb_opt_case(
    $profile_demo['domain_profile']['code'] === 'services',
    'Demo domain adapter resolves services profile'
);

$md = ACB_Client_Site_Recommender::to_markdown( $rec_demo, $scan_demo, $profile_demo );
acb_opt_case( str_contains( $md, '# Client Site Optimization Recommendations' ), 'Markdown report generated' );

// Business plan mapping
acb_opt_case( ! empty( $scan_fresco['business_plan_alignment'] ), 'Business plan alignment block present' );

// No destructive auto-apply
$destructive = array_filter(
    $opt_dry['actions'],
    static fn( $a ) => in_array( $a['status'], array( 'applied' ), true )
);
acb_opt_case( count( $destructive ) === 0, 'No actions auto-applied' );

echo "\nSUMMARY passes={$passes} failures={$failures}\n";
exit( $failures > 0 ? 1 : 0 );

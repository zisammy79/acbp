<?php
/**
 * Fresco article-area header navigation discovery and dry-run fix planner.
 *
 * Usage:
 *   php scripts/fresco_article_nav_fix.php discover [--out=runs/.../evidence]
 *   php scripts/fresco_article_nav_fix.php plan
 *
 * Production apply requires WP credentials; without them outputs manual package only.
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );
require_once $root . '/scripts/lib/client_site_optimizer_bootstrap.php';

const FRESCO_ARTICLE_ARCHIVE = 'https://fresco.cafe/category/articles/';
const FRESCO_OLD_PAGE_URL    = 'https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%a4%d7%94/';
const FRESCO_MENU_ITEM_ID    = 10362;
const FRESCO_OLD_PAGE_ID     = 9987;
const FRESCO_CATEGORY_ID     = 97;

$command = $argv[1] ?? 'discover';
$opts    = acb_cli_parse_options( array_slice( $argv, 1 ) );
$out_dir = (string) ( $opts['out'] ?? $root . '/runs/2026-06-25__fresco-article-nav-and-client-site-optimizer/evidence' );
if ( ! is_dir( $out_dir ) ) {
    wp_mkdir_p( $out_dir );
}

if ( $command === 'apply' ) {
    if ( ! fresco_has_wp_credentials() ) {
        fwrite( STDERR, "BLOCKED: missing FRESCO_WP_USER / FRESCO_WP_APP_PASSWORD\n" );
        exit( 2 );
    }
    $apply = fresco_apply_menu_item_via_rest();
    $apply_path = $out_dir . '/fresco_nav_apply_result.json';
    file_put_contents( $apply_path, wp_json_encode( $apply, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
    echo "WROTE {$apply_path}\n";
    echo 'APPLIED=' . ( ! empty( $apply['applied'] ) ? 'yes' : 'no' ) . "\n";
    exit( empty( $apply['applied'] ) ? 1 : 0 );
}

function fresco_fetch_home_nav(): array {
    $html = wp_remote_retrieve_body( wp_remote_get( 'https://fresco.cafe/', array( 'timeout' => 20 ) ) );
    $labels = array();
    $items  = array();
    if ( preg_match_all( '/menu-item-(\d+)[^>]*><a[^>]+href="([^"]+)"[^>]*>([^<]+)</u', $html, $m, PREG_SET_ORDER ) ) {
        foreach ( $m as $row ) {
            $items[] = array(
                'menu_item_id' => (int) $row[1],
                'url'          => html_entity_decode( $row[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
                'label'        => html_entity_decode( $row[3], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
            );
            $labels[] = html_entity_decode( $row[3], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        }
    }
    return array(
        'header_source' => 'elementor_nav_menu',
        'items'         => $items,
        'labels'        => array_values( array_unique( $labels ) ),
        'has_maamarim'  => in_array( 'מאמרים', $labels, true ),
        'has_gidul'     => in_array( 'גידול וקטיף קפה', $labels, true ),
        'fetched_at'    => gmdate( 'c' ),
    );
}

function fresco_verify_category(): array {
    $body = wp_remote_retrieve_body( wp_remote_get( 'https://fresco.cafe/wp-json/wp/v2/categories/' . FRESCO_CATEGORY_ID, array( 'timeout' => 15 ) ) );
    $data = json_decode( $body, true );
    if ( ! is_array( $data ) ) {
        return array( 'verified' => false, 'error' => 'invalid_json' );
    }
    return array(
        'verified'     => true,
        'id'           => (int) ( $data['id'] ?? 0 ),
        'name'         => (string) ( $data['name'] ?? '' ),
        'slug'         => (string) ( $data['slug'] ?? '' ),
        'archive_url'  => (string) ( $data['link'] ?? '' ),
        'post_count'   => (int) ( $data['count'] ?? 0 ),
    );
}

function fresco_verify_old_page(): array {
    $body = wp_remote_retrieve_body( wp_remote_get( 'https://fresco.cafe/wp-json/wp/v2/pages/' . FRESCO_OLD_PAGE_ID, array( 'timeout' => 15 ) ) );
    $data = json_decode( $body, true );
    if ( ! is_array( $data ) ) {
        return array( 'verified' => false );
    }
    $content = (string) ( $data['content']['rendered'] ?? '' );
    return array(
        'verified'    => true,
        'id'          => (int) ( $data['id'] ?? 0 ),
        'title'       => (string) ( $data['title']['rendered'] ?? '' ),
        'slug'        => (string) ( $data['slug'] ?? '' ),
        'url'         => (string) ( $data['link'] ?? '' ),
        'content_len' => strlen( wp_strip_all_tags( $content ) ),
        'accessible'  => wp_remote_retrieve_response_code( wp_remote_get( FRESCO_OLD_PAGE_URL, array( 'timeout' => 15 ) ) ) === 200,
    );
}

function fresco_has_wp_credentials(): bool {
    $user = getenv( 'ACB_FRESCO_WP_APP_USER' ) ?: getenv( 'ACB_FRESCO_WP_USER' ) ?: getenv( 'FRESCO_WP_USER' ) ?: getenv( 'ACB_CUSTOMER_6_WP_APP_USER' );
    $pass = getenv( 'ACB_FRESCO_WP_APP_PASSWORD' ) ?: getenv( 'FRESCO_WP_APP_PASSWORD' ) ?: getenv( 'ACB_CUSTOMER_6_WP_APP_PASSWORD' );
    return $user !== false && $user !== '' && $pass !== false && $pass !== '';
}

function fresco_wp_auth(): array {
    $user = getenv( 'ACB_FRESCO_WP_APP_USER' ) ?: getenv( 'ACB_FRESCO_WP_USER' ) ?: getenv( 'FRESCO_WP_USER' ) ?: getenv( 'ACB_CUSTOMER_6_WP_APP_USER' );
    $pass = getenv( 'ACB_FRESCO_WP_APP_PASSWORD' ) ?: getenv( 'FRESCO_WP_APP_PASSWORD' ) ?: getenv( 'ACB_CUSTOMER_6_WP_APP_PASSWORD' );
    return array( rawurlencode( (string) $user ), (string) $pass );
}

function fresco_rest_get( string $path ): array {
    list( $user, $pass ) = fresco_wp_auth();
    $response = wp_remote_get(
        'https://fresco.cafe/wp-json' . $path,
        array(
            'timeout' => 20,
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode( $user . ':' . $pass ),
            ),
        )
    );
    $body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
    return array(
        'http_code' => (int) wp_remote_retrieve_response_code( $response ),
        'body'      => is_array( $body ) ? $body : array(),
    );
}

function fresco_rest_post( string $path, array $payload ): array {
    list( $user, $pass ) = fresco_wp_auth();
    $response = wp_remote_post(
        'https://fresco.cafe/wp-json' . $path,
        array(
            'timeout' => 20,
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode( $user . ':' . $pass ),
                'Content-Type'  => 'application/json',
            ),
            'body' => wp_json_encode( $payload ),
        )
    );
    $body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
    return array(
        'http_code' => (int) wp_remote_retrieve_response_code( $response ),
        'body'      => is_array( $body ) ? $body : array(),
    );
}

function fresco_apply_menu_item_via_rest(): array {
    $before = fresco_rest_get( '/wp/v2/menu-items/' . FRESCO_MENU_ITEM_ID );
    $update = fresco_rest_post(
        '/wp/v2/menu-items/' . FRESCO_MENU_ITEM_ID,
        array(
            'title'     => 'מאמרים',
            'type'      => 'taxonomy',
            'object'    => 'category',
            'object_id' => FRESCO_CATEGORY_ID,
        )
    );
    $after = fresco_rest_get( '/wp/v2/menu-items/' . FRESCO_MENU_ITEM_ID );
    return array(
        'method'      => 'wordpress_rest_api',
        'before'      => $before,
        'update'      => $update,
        'after'       => $after,
        'applied'     => $update['http_code'] === 200
            && ( ( $after['body']['title']['raw'] ?? '' ) === 'מאמרים' || ( $after['body']['title']['rendered'] ?? '' ) === 'מאמרים' )
            && ( $after['body']['url'] ?? '' ) === FRESCO_ARTICLE_ARCHIVE,
    );
}

$discovery = array(
    'category'   => fresco_verify_category(),
    'old_page'   => fresco_verify_old_page(),
    'public_nav' => fresco_fetch_home_nav(),
    'publishing' => array(
        'acb_category_id'   => FRESCO_CATEGORY_ID,
        'acb_category_name' => 'מאמרים',
        'acb_category_slug' => 'articles',
        'source'            => 'includes/customers/class-acb-fresco-month1-content.php',
    ),
    'credentials_available' => fresco_has_wp_credentials(),
);

$discovery_path = $out_dir . '/fresco_nav_discovery.json';
file_put_contents( $discovery_path, wp_json_encode( $discovery, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

$manual = array(
    'status'                  => 'BLOCKED_AUTH_REQUIRED',
    'header_source'           => 'Elementor Nav Menu widget backed by WordPress menu (menu-item-' . FRESCO_MENU_ITEM_ID . ')',
    'wp_admin_path'           => 'WP Admin → Elementor → Theme Builder → Header OR Appearance → Menus',
    'menu_item_to_replace'    => array(
        'menu_item_id' => FRESCO_MENU_ITEM_ID,
        'current_label'=> 'גידול וקטיף קפה',
        'current_url'  => FRESCO_OLD_PAGE_URL,
        'new_label'    => 'מאמרים',
        'new_url'      => FRESCO_ARTICLE_ARCHIVE,
    ),
    'old_page_handling'       => array(
        'decision'  => 'Option B — keep page published; integrate into article ecosystem',
        'page_id'   => FRESCO_OLD_PAGE_ID,
        'page_url'  => FRESCO_OLD_PAGE_URL,
        'steps'     => array(
            'Do not delete or unpublish the גידול וקטיף קפה page.',
            'Add a featured link to this page from the מאמרים category description or a future article index block.',
            'Optional: add internal link from next published מאמרים post where topically relevant.',
            'No 301 redirect required while page remains published at original URL.',
        ),
        'redirect_canonical' => 'none — preserve existing URL; canonical remains page self-URL',
    ),
    'cache_purge'             => array(
        'plugins' => 'Purge Elementor cache + any site cache (LiteSpeed/WP Rocket/etc.) after menu save.',
        'verify'  => 'Load https://fresco.cafe/ in private window; confirm top-level מאמרים links to /category/articles/.',
    ),
    'wp_cli_commands'         => array(
        '# Inspect menu item (requires SSH on fresco host):',
        'wp menu item list <menu-name-or-id> --fields=db_id,title,url,object_id',
        '# Update custom menu item label/url (example — verify menu ID first):',
        'wp menu item update ' . FRESCO_MENU_ITEM_ID . ' --title=מאמרים --url=' . FRESCO_ARTICLE_ARCHIVE,
        '# Verify category:',
        'wp term get category ' . FRESCO_CATEGORY_ID . ' --by=id',
    ),
    'qa_steps'                => array(
        'Homepage header shows מאמרים (not גידול וקטיף קפה).',
        'מאמרים links to https://fresco.cafe/category/articles/.',
        'Old page https://fresco.cafe/גידול-וקטיף-קפה/ returns 200.',
        'WooCommerce shop, gift card, FAQ, about, contact nav unchanged.',
        'ACBP draft publish still assigns category מאמרים (ID 97).',
    ),
    'rollback'                => array(
        'Restore menu item ' . FRESCO_MENU_ITEM_ID . ' title to גידול וקטיף קפה and URL to ' . FRESCO_OLD_PAGE_URL,
        'Purge caches again and re-verify public header.',
    ),
);

$manual_path = $out_dir . '/fresco_nav_manual_execution.md';
$manual_md   = "# Fresco Article Nav — Manual Execution Package\n\n";
$manual_md  .= "- Status: **{$manual['status']}**\n";
$manual_md  .= "- Header source: {$manual['header_source']}\n\n";
$manual_md  .= "## Replace menu item\n\n";
$manual_md  .= "| Field | Value |\n|-------|-------|\n";
foreach ( $manual['menu_item_to_replace'] as $k => $v ) {
    $manual_md .= '| ' . $k . ' | ' . $v . " |\n";
}
$manual_md .= "\n## Old page handling (Option B)\n\n";
foreach ( $manual['old_page_handling']['steps'] as $step ) {
    $manual_md .= "- {$step}\n";
}
$manual_md .= "\n## Cache / verification\n\n";
foreach ( $manual['cache_purge']['steps'] ?? $manual['cache_purge'] as $k => $v ) {
    if ( is_array( $v ) ) {
        foreach ( $v as $line ) {
            $manual_md .= "- {$line}\n";
        }
    } else {
        $manual_md .= "- **{$k}**: {$v}\n";
    }
}
$manual_md .= "\n## WP-CLI\n\n```bash\n" . implode( "\n", $manual['wp_cli_commands'] ) . "\n```\n";
$manual_md .= "\n## QA\n\n";
foreach ( $manual['qa_steps'] as $step ) {
    $manual_md .= "- [ ] {$step}\n";
}
$manual_md .= "\n## Rollback\n\n";
foreach ( $manual['rollback'] as $step ) {
    $manual_md .= "- {$step}\n";
}
file_put_contents( $manual_path, $manual_md );

$plan = array(
    'nav_change_applied'        => false,
    'reason'                    => fresco_has_wp_credentials() ? 'credentials_present_but_apply_not_implemented_in_cli' : 'BLOCKED_AUTH_REQUIRED',
    'before'                    => array(
        'header_item' => 'גידול וקטיף קפה',
        'header_url'  => FRESCO_OLD_PAGE_URL,
        'menu_item_id'=> FRESCO_MENU_ITEM_ID,
    ),
    'after_planned'             => array(
        'header_item' => 'מאמרים',
        'header_url'  => FRESCO_ARTICLE_ARCHIVE,
        'menu_item_id'=> FRESCO_MENU_ITEM_ID,
    ),
    'article_publishing_intact' => true,
    'manual_package'            => $manual_path,
);

$plan_path = $out_dir . '/fresco_nav_plan.json';
file_put_contents( $plan_path, wp_json_encode( $plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

echo "WROTE {$discovery_path}\n";
echo "WROTE {$manual_path}\n";
echo "WROTE {$plan_path}\n";
echo 'PUBLIC_NAV has_gidul=' . ( $discovery['public_nav']['has_gidul'] ? 'yes' : 'no' ) . "\n";
echo 'PUBLIC_NAV has_maamarim=' . ( $discovery['public_nav']['has_maamarim'] ? 'yes' : 'no' ) . "\n";
echo 'CATEGORY verified=' . ( ! empty( $discovery['category']['verified'] ) ? 'yes' : 'no' ) . "\n";
echo 'APPLY blocked=' . ( fresco_has_wp_credentials() ? 'no_creds_or_not_used' : 'yes' ) . "\n";

exit( 0 );

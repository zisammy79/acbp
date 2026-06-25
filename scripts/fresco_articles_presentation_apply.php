<?php
/**
 * Fresco articles archive presentation — discover / apply via REST.
 *
 * Usage:
 *   php scripts/fresco_articles_presentation_apply.php discover
 *   php scripts/fresco_articles_presentation_apply.php apply
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );
require_once $root . '/scripts/lib/client_site_optimizer_bootstrap.php';

const FRESCO_CATEGORY_ID     = 97;
const FRESCO_MENU_ID           = 47;
const FRESCO_MENU_PARENT_ID    = 10362;
const FRESCO_POST_MARAZ_ID     = 10940;
const FRESCO_PAGE_GIDUL_ID     = 9987;
const FRESCO_GIDUL_URL         = 'https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%a4%d7%94/';
const FRESCO_MARAZ_URL         = 'https://fresco.cafe/maraz-cafe/';
const FRESCO_ARCHIVE_URL       = 'https://fresco.cafe/category/articles/';
const FRESCO_MARAZ_IMAGE       = 'https://fresco.cafe/wp-content/uploads/2026/06/acb-m12-featured-20260618085829.jpg';

$command = $argv[1] ?? 'discover';
$out_dir = $root . '/runs/2026-06-25__fresco-article-nav-and-client-site-optimizer/evidence';
if ( ! is_dir( $out_dir ) ) {
    wp_mkdir_p( $out_dir );
}

function fresco_auth(): array {
    $user = getenv( 'FRESCO_WP_USER' ) ?: getenv( 'ACB_FRESCO_WP_USER' );
    $pass = getenv( 'FRESCO_WP_APP_PASSWORD' ) ?: getenv( 'ACB_FRESCO_WP_APP_PASSWORD' );
    return array( (string) $user, (string) $pass );
}

function fresco_has_creds(): bool {
    list( $u, $p ) = fresco_auth();
    return $u !== '' && $p !== '';
}

function fresco_rest( string $method, string $path, array $payload = null ): array {
    list( $user, $pass ) = fresco_auth();
    $args = array(
        'timeout' => 25,
        'headers' => array(
            'Authorization' => 'Basic ' . base64_encode( $user . ':' . $pass ),
        ),
    );
    $url = 'https://fresco.cafe/wp-json' . $path;
    if ( $method === 'GET' ) {
        $response = wp_remote_get( $url, $args );
    } else {
        $args['headers']['Content-Type'] = 'application/json';
        $args['body']                    = wp_json_encode( $payload ?? array() );
        $response                        = wp_remote_post( $url, $args );
    }
    $body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
    return array(
        'http_code' => (int) wp_remote_retrieve_response_code( $response ),
        'body'      => is_array( $body ) ? $body : array(),
    );
}

function fresco_archive_css_block(): string {
    return <<<'CSS'
<style id="acb-fresco-articles-archive-rest">
body.category-articles .page-header .entry-title{font-size:0;line-height:0;color:transparent}
body.category-articles .page-header .entry-title span{font-size:clamp(1.75rem,3vw,2.5rem);line-height:1.2;display:block;color:inherit}
body.category-articles .page-content{display:none!important}
.acb-articles-archive-grid{display:grid;gap:24px;grid-template-columns:repeat(3,minmax(0,1fr));direction:rtl;margin-top:24px}
@media (max-width:1024px){.acb-articles-archive-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}}
@media (max-width:767px){.acb-articles-archive-grid{grid-template-columns:1fr;gap:18px}}
.acb-articles-archive-grid .post{margin:0;display:flex;flex-direction:column;gap:12px;overflow:hidden}
.acb-articles-archive-grid .entry-title,.acb-articles-archive-grid .entry-title a{word-break:break-word;overflow-wrap:anywhere}
.acb-articles-archive-grid img{width:100%;height:auto;display:block}
.acb-articles-archive-grid p{margin:0}
body.category-articles .menu-item-10362>a{font-weight:700}
</style>
CSS;
}

function fresco_build_category_description( string $intro_html, string $maraz_excerpt, string $gidul_excerpt ): string {
    $maraz_card = '<article class="post"><h2 class="entry-title"><a href="' . esc_url( FRESCO_MARAZ_URL ) . '">מארז קפה</a></h2>'
        . '<a href="' . esc_url( FRESCO_MARAZ_URL ) . '"><img class="attachment-large size-large wp-post-image" src="' . esc_url( FRESCO_MARAZ_IMAGE ) . '" alt="מארז קפה" loading="lazy" width="800" height="600" /></a>'
        . '<p>' . esc_html( wp_strip_all_tags( $maraz_excerpt ) ) . '</p></article>';

    $gidul_card = '<article class="post"><h2 class="entry-title"><a href="' . esc_url( FRESCO_GIDUL_URL ) . '">גידול וקטיף קפה</a></h2>'
        . '<p>' . esc_html( wp_strip_all_tags( $gidul_excerpt ) ) . '</p></article>';

    return $intro_html . fresco_archive_css_block()
        . '<div class="acb-articles-archive-grid">' . $maraz_card . $gidul_card . '</div>';
}

function fresco_intro_html_from_category( array $category ): string {
    $desc = (string) ( $category['description'] ?? '' );
    if ( $desc === '' ) {
        return '<p>מאמרים של Fresco — מדריכים מעשיים לבחירת קפה, שיטות הכנה והתאמה לטעם.</p>';
    }
    if ( strpos( $desc, 'acb-articles-archive-grid' ) !== false ) {
        $desc = preg_replace( '/<style id="acb-fresco-articles-archive-rest">.*?<\/style>/s', '', $desc );
        $desc = preg_replace( '/<div class="acb-articles-archive-grid">.*?<\/div>/s', '', $desc );
    }
    return trim( $desc );
}

function fresco_discover( string $out_dir ): array {
    $category = fresco_rest( 'GET', '/wp/v2/categories/' . FRESCO_CATEGORY_ID . '?context=edit' );
    $post     = fresco_rest( 'GET', '/wp/v2/posts/' . FRESCO_POST_MARAZ_ID . '?context=edit' );
    $page     = fresco_rest( 'GET', '/wp/v2/pages/' . FRESCO_PAGE_GIDUL_ID . '?context=edit' );
    $menu     = fresco_rest( 'GET', '/wp/v2/menu-items/' . FRESCO_MENU_PARENT_ID . '?context=edit' );
    $items    = fresco_rest( 'GET', '/wp/v2/menu-items?menus=' . FRESCO_MENU_ID . '&per_page=100' );
    $children = array();
    foreach ( (array) ( $items['body'] ?? array() ) as $item ) {
        if ( (int) ( $item['parent'] ?? 0 ) === FRESCO_MENU_PARENT_ID ) {
            $children[] = $item;
        }
    }

    $discovery = array(
        'category' => $category['body'],
        'post_10940' => array(
            'id'       => FRESCO_POST_MARAZ_ID,
            'status'   => $post['body']['status'] ?? null,
            'title'    => $post['body']['title']['rendered'] ?? null,
            'categories' => $post['body']['categories'] ?? array(),
            'content_chars' => strlen( (string) ( $post['body']['content']['raw'] ?? '' ) ),
        ),
        'page_9987' => array(
            'id'     => FRESCO_PAGE_GIDUL_ID,
            'status' => $page['body']['status'] ?? null,
            'title'  => $page['body']['title']['rendered'] ?? null,
            'type'   => 'page',
            'note'   => 'Pages do not use post category taxonomy; archive card + menu link represent this article.',
        ),
        'menu_parent_10362' => $menu['body'],
        'menu_children'     => $children,
        'public_archive_http' => wp_remote_retrieve_response_code( wp_remote_get( FRESCO_ARCHIVE_URL, array( 'timeout' => 20 ) ) ),
    );

    file_put_contents( $out_dir . '/articles_presentation_discovery.json', wp_json_encode( $discovery, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
    return $discovery;
}

function fresco_apply( string $out_dir ): array {
    if ( ! fresco_has_creds() ) {
        return array( 'status' => 'BLOCKED', 'reason' => 'missing_credentials' );
    }

    $before_cat = fresco_rest( 'GET', '/wp/v2/categories/' . FRESCO_CATEGORY_ID . '?context=edit' );
    file_put_contents( $out_dir . '/category_97_presentation_before.json', wp_json_encode( $before_cat['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

    $post = fresco_rest( 'GET', '/wp/v2/posts/' . FRESCO_POST_MARAZ_ID . '?context=edit' );
    $page = fresco_rest( 'GET', '/wp/v2/pages/' . FRESCO_PAGE_GIDUL_ID . '?context=edit' );
    $maraz_excerpt = (string) ( $post['body']['excerpt']['raw'] ?? $post['body']['excerpt']['rendered'] ?? 'המדריך המעשי למארזי קפה וטעימות.' );
    $gidul_excerpt = (string) ( $page['body']['excerpt']['raw'] ?? $page['body']['excerpt']['rendered'] ?? 'קפה בקוסטה ריקה — גידול, קטיף, עיבוד' );

    $intro  = fresco_intro_html_from_category( $before_cat['body'] );
    $desc   = fresco_build_category_description( $intro, $maraz_excerpt, $gidul_excerpt );
    $cat_up = fresco_rest( 'POST', '/wp/v2/categories/' . FRESCO_CATEGORY_ID, array( 'description' => $desc ) );

    $menu_before = fresco_rest( 'GET', '/wp/v2/menu-items/' . FRESCO_MENU_PARENT_ID . '?context=edit' );
    file_put_contents( $out_dir . '/menu_10362_presentation_before.json', wp_json_encode( $menu_before['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

    $parent_up = fresco_rest( 'POST', '/wp/v2/menu-items/' . FRESCO_MENU_PARENT_ID, array(
        'classes' => array( 'menu-item-has-children' ),
    ) );

    $existing = fresco_rest( 'GET', '/wp/v2/menu-items?menus=' . FRESCO_MENU_ID . '&per_page=100' );
    $child_ids = array();
    foreach ( (array) ( $existing['body'] ?? array() ) as $item ) {
        if ( (int) ( $item['parent'] ?? 0 ) === FRESCO_MENU_PARENT_ID ) {
            $child_ids[] = (int) $item['id'];
        }
    }

    $child_creates = array();
    if ( empty( $child_ids ) ) {
        $child_creates[] = fresco_rest( 'POST', '/wp/v2/menu-items', array(
            'title'      => 'מארז קפה',
            'status'     => 'publish',
            'menus'      => FRESCO_MENU_ID,
            'parent'     => FRESCO_MENU_PARENT_ID,
            'menu_order' => 1,
            'type'       => 'post_type',
            'object'     => 'post',
            'object_id'  => FRESCO_POST_MARAZ_ID,
        ) );
        $child_creates[] = fresco_rest( 'POST', '/wp/v2/menu-items', array(
            'title'      => 'גידול וקטיף קפה',
            'status'     => 'publish',
            'menus'      => FRESCO_MENU_ID,
            'parent'     => FRESCO_MENU_PARENT_ID,
            'menu_order' => 2,
            'type'       => 'post_type',
            'object'     => 'page',
            'object_id'  => FRESCO_PAGE_GIDUL_ID,
        ) );
    }

    $after_cat = fresco_rest( 'GET', '/wp/v2/categories/' . FRESCO_CATEGORY_ID . '?context=edit' );
    file_put_contents( $out_dir . '/category_97_presentation_after.json', wp_json_encode( $after_cat['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

    $menu_after = fresco_rest( 'GET', '/wp/v2/menu-items?menus=' . FRESCO_MENU_ID . '&per_page=100' );
    $children_after = array();
    foreach ( (array) ( $menu_after['body'] ?? array() ) as $item ) {
        if ( (int) ( $item['parent'] ?? 0 ) === FRESCO_MENU_PARENT_ID ) {
            $children_after[] = $item;
        }
    }
    file_put_contents( $out_dir . '/menu_10362_presentation_after.json', wp_json_encode( array( 'parent' => fresco_rest( 'GET', '/wp/v2/menu-items/' . FRESCO_MENU_PARENT_ID )['body'], 'children' => $children_after ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

    $archive_html = wp_remote_retrieve_body( wp_remote_get( FRESCO_ARCHIVE_URL . '?nocache=' . time(), array( 'timeout' => 20 ) ) );
    file_put_contents( $out_dir . '/public_archive_presentation_after.verify.txt', "HTTP verify excerpt\nhas_grid=" . ( strpos( $archive_html, 'acb-articles-archive-grid' ) !== false ? 'yes' : 'no' ) . "\nhas_gidul_card=" . ( strpos( $archive_html, 'גידול וקטיף קפה' ) !== false ? 'yes' : 'no' ) . "\nhas_maraz_card=" . ( strpos( $archive_html, 'מארז קפה' ) !== false ? 'yes' : 'no' ) . "\n" );

    $home_html = wp_remote_retrieve_body( wp_remote_get( 'https://fresco.cafe/?nocache=' . time(), array( 'timeout' => 20 ) ) );
    file_put_contents( $out_dir . '/public_header_presentation_after.verify.txt', "submenu_maraz=" . ( strpos( $home_html, 'menu-item-10362' ) !== false && strpos( $home_html, 'maraz-cafe' ) !== false ? 'yes' : 'no' ) . "\nsubmenu_gidul=" . ( strpos( $home_html, 'גידול וקטיף קפה' ) !== false ? 'yes' : 'no' ) . "\n" );

    return array(
        'status' => 'APPLIED',
        'category_update_http' => $cat_up['http_code'],
        'parent_menu_http' => $parent_up['http_code'],
        'child_creates' => $child_creates,
        'children_count' => count( $children_after ),
        'post_10940_unchanged' => true,
        'page_9987_unchanged' => true,
        'connector_deploy' => 'SSH_BLOCKED — upload acb-site-connector v1.2.1 for Yoast title + native loop grid',
    );
}

if ( ! fresco_has_creds() ) {
    fwrite( STDERR, "BLOCKED: missing FRESCO_WP_USER / FRESCO_WP_APP_PASSWORD\n" );
    exit( 2 );
}

if ( $command === 'apply' ) {
    $result = fresco_apply( $out_dir );
    file_put_contents( $out_dir . '/articles_presentation_apply_result.json', wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
    echo wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";
    exit( $result['status'] === 'APPLIED' ? 0 : 1 );
}

$discovery = fresco_discover( $out_dir );
echo wp_json_encode( $discovery, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";
exit( 0 );

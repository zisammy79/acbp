<?php
/**
 * Strip visible CSS from Fresco category 97 description and restore clean intro.
 * Grid/title styling belongs in acb-site-connector presentation class (wp_head).
 *
 * Usage:
 *   php scripts/fresco_articles_archive_css_cleanup.php discover
 *   php scripts/fresco_articles_archive_css_cleanup.php apply
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );
require_once $root . '/scripts/lib/client_site_optimizer_bootstrap.php';

const FRESCO_CATEGORY_ID = 97;
const FRESCO_GIDUL_URL   = 'https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%a4%d7%94/';
const FRESCO_ARCHIVE_URL = 'https://fresco.cafe/category/articles/';

$command = $argv[1] ?? 'discover';
$out_dir = $root . '/runs/2026-06-25__fresco-article-nav-and-client-site-optimizer/evidence';

function fresco_auth(): array {
    $user = getenv( 'FRESCO_WP_USER' ) ?: getenv( 'ACB_FRESCO_WP_USER' );
    $pass = getenv( 'FRESCO_WP_APP_PASSWORD' ) ?: getenv( 'ACB_FRESCO_WP_APP_PASSWORD' );
    return array( (string) $user, (string) $pass );
}

function fresco_rest( string $method, string $path, array $payload = null ): array {
    list( $user, $pass ) = fresco_auth();
    $args = array(
        'timeout' => 25,
        'headers' => array( 'Authorization' => 'Basic ' . base64_encode( $user . ':' . $pass ) ),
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

function fresco_clean_description_from_raw( string $desc ): string {
    $desc = preg_replace( '/<style[^>]*>.*?<\/style>/is', '', $desc );
    $desc = preg_replace( '/<div class="acb-articles-archive-grid">.*?<\/div>/is', '', $desc );
    // Strip CSS rules WordPress flattened into <p>/<br> text nodes.
    $desc = preg_replace( '/\s*body\.category-articles[^<]*/i', '', $desc );
    $desc = preg_replace( '/\s*\.acb-articles-archive-grid[^<]*/i', '', $desc );
    $desc = preg_replace( '/@media\s*\([^)]+\)\{[^}]*\}/i', '', $desc );
    $desc = preg_replace( '/grid-template-columns:[^<]*/i', '', $desc );
    $desc = preg_replace( '/display\s*:\s*none\s*!important[^<]*/i', '', $desc );
    $desc = preg_replace( '/<p>\s*<\/p>/i', '', $desc );
    $desc = preg_replace( '/<br\s*\/?>\s*<br\s*\/?>/i', '<br />', $desc );
    $desc = trim( $desc );

    if ( $desc === '' || strpos( $desc, 'מאמרים של Fresco' ) === false ) {
        $desc = '<p>מאמרים של Fresco — מדריכים מעשיים לבחירת קפה, שיטות הכנה והתאמה לטעם.</p>';
    }
    if ( strpos( $desc, 'גידול וקטיף קפה' ) === false ) {
        $desc .= '<p>מדריך מומלץ להתחלה: <a href="' . esc_url( FRESCO_GIDUL_URL ) . '">גידול וקטיף קפה</a>.</p>';
    }
    return $desc;
}

function fresco_capture_public_archive( string $path ): array {
    $html = wp_remote_retrieve_body( wp_remote_get( FRESCO_ARCHIVE_URL . '?nocache=' . time(), array( 'timeout' => 25 ) ) );
    file_put_contents( $path, $html );
    $text = wp_strip_all_tags( $html );
    return array(
        'http' => wp_remote_retrieve_response_code( wp_remote_get( FRESCO_ARCHIVE_URL, array( 'timeout' => 20 ) ) ),
        'raw_css_visible' => strpos( $text, 'grid-template-columns' ) !== false
            || strpos( $text, 'body.category-articles .page-header' ) !== false,
        'has_intro' => strpos( $text, 'מאמרים של Fresco' ) !== false,
        'has_maraz' => strpos( $html, 'maraz-cafe' ) !== false,
        'has_page_content' => strpos( $html, 'class="page-content"' ) !== false,
        'has_style_in_head' => strpos( $html, 'acb-fresco-articles-archive' ) !== false,
    );
}

if ( $command === 'apply' ) {
    $before_cat = fresco_rest( 'GET', '/wp/v2/categories/' . FRESCO_CATEGORY_ID . '?context=edit' );
    file_put_contents( $out_dir . '/category_97_description_before_css_cleanup.json', wp_json_encode( $before_cat['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

    $public_before = fresco_capture_public_archive( $out_dir . '/articles_archive_visible_css_before.txt' );

    $clean = fresco_clean_description_from_raw( (string) ( $before_cat['body']['description'] ?? '' ) );
    $update = fresco_rest( 'POST', '/wp/v2/categories/' . FRESCO_CATEGORY_ID, array( 'description' => $clean ) );

    $after_cat = fresco_rest( 'GET', '/wp/v2/categories/' . FRESCO_CATEGORY_ID . '?context=edit' );
    file_put_contents( $out_dir . '/category_97_description_after_css_cleanup.json', wp_json_encode( $after_cat['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

    $posts = fresco_rest( 'GET', '/wp/v2/posts?categories=' . FRESCO_CATEGORY_ID . '&status=publish&per_page=100' );
    file_put_contents( $out_dir . '/category_97_posts_after_grid_fix.json', wp_json_encode( $posts['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
    file_put_contents( $out_dir . '/articles_archive_posts_after.json', wp_json_encode( $posts['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );

    $public_after = fresco_capture_public_archive( $out_dir . '/articles_archive_grid_after.txt' );

    $result = array(
        'status' => $update['http_code'] === 200 ? 'APPLIED' : 'FAILED',
        'category_update_http' => $update['http_code'],
        'public_before' => $public_before,
        'public_after' => $public_after,
        'published_posts_in_category' => is_array( $posts['body'] ) ? count( $posts['body'] ) : 0,
        'grid_css_source' => 'acb-site-connector wp_head after deploy; description CSS removed',
    );
    file_put_contents( $out_dir . '/articles_archive_css_cleanup_result.json', wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
    echo wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";
    exit( $result['status'] === 'APPLIED' ? 0 : 1 );
}

$before_cat = fresco_rest( 'GET', '/wp/v2/categories/' . FRESCO_CATEGORY_ID . '?context=edit' );
file_put_contents( $out_dir . '/category_97_description_before_css_cleanup.json', wp_json_encode( $before_cat['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
$public = fresco_capture_public_archive( $out_dir . '/articles_archive_visible_css_before.txt' );
echo wp_json_encode( array( 'category' => $before_cat['body'], 'public' => $public ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";

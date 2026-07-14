<?php
/**
 * Fresco category 97 (מאמרים) archive presentation — scoped, minimal.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Fresco_Articles_Presentation {

    public const CATEGORY_ID = 97;
    public const CATEGORY_SLUG = 'articles';
    public const GIDUL_PAGE_ID = 9987;

    public static function boot(): void {
        if ( ! self::is_fresco_site() ) {
            return;
        }

        add_filter( 'get_the_archive_title', array( __CLASS__, 'filter_archive_title' ), 20 );
        add_filter( 'wpseo_title', array( __CLASS__, 'filter_yoast_title' ), 20 );
        add_filter( 'wpseo_opengraph_title', array( __CLASS__, 'filter_yoast_title' ), 20 );
        add_action( 'wp_head', array( __CLASS__, 'print_archive_styles' ), 50 );
        add_action( 'loop_end', array( __CLASS__, 'maybe_render_gidul_archive_card' ), 15 );
        add_filter( 'nav_menu_css_class', array( __CLASS__, 'highlight_maamarim_menu' ), 10, 4 );
    }

    private static function is_fresco_site(): bool {
        $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        return $host === 'fresco.cafe' || $host === 'www.fresco.cafe';
    }

    private static function is_articles_archive(): bool {
        return is_category( self::CATEGORY_ID ) || is_category( self::CATEGORY_SLUG );
    }

    public static function filter_archive_title( string $title ): string {
        if ( ! self::is_articles_archive() ) {
            return $title;
        }
        return 'מאמרים';
    }

    public static function filter_yoast_title( string $title ): string {
        if ( ! self::is_articles_archive() ) {
            return $title;
        }
        $site = get_bloginfo( 'name' );
        return $site ? ( 'מאמרים - ' . $site ) : 'מאמרים';
    }

    public static function print_archive_styles(): void {
        if ( ! self::is_articles_archive() ) {
            return;
        }
        echo "<style id=\"acb-fresco-articles-archive\">\n";
        echo self::archive_css();
        echo "</style>\n";
    }

    public static function archive_css(): string {
        return <<<'CSS'
body.category-articles .page-header .entry-title {
  font-size: 0;
  line-height: 0;
  color: transparent;
}
body.category-articles .page-header .entry-title span {
  font-size: clamp(1.75rem, 3vw, 2.5rem);
  line-height: 1.2;
  display: block;
  color: inherit;
}
body.category-articles .page-content {
  display: grid;
  gap: 24px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  direction: rtl;
}
@media (max-width: 1024px) {
  body.category-articles .page-content { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
}
@media (max-width: 767px) {
  body.category-articles .page-content { grid-template-columns: 1fr; gap: 18px; }
}
@media (min-width: 1440px) {
  body.category-articles .page-content { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
body.category-articles .page-content .post {
  margin: 0;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
body.category-articles .page-content .entry-title,
body.category-articles .page-content .entry-title a {
  word-break: break-word;
  overflow-wrap: anywhere;
}
body.category-articles .page-content img {
  width: 100%;
  height: auto;
  display: block;
}
body.category-articles .page-content p {
  margin: 0;
}
body.category-articles .menu-item-10362 > a {
  font-weight: 700;
}
CSS;
    }

    public static function maybe_render_gidul_archive_card(): void {
        if ( ! self::is_articles_archive() || ! in_the_loop() || ! is_main_query() ) {
            return;
        }

        $page = get_post( self::GIDUL_PAGE_ID );
        if ( ! $page || $page->post_status !== 'publish' || $page->post_type !== 'page' ) {
            return;
        }

        static $rendered = false;
        if ( $rendered ) {
            return;
        }
        $rendered = true;

        $url     = get_permalink( $page );
        $title   = get_the_title( $page );
        $excerpt = has_excerpt( $page ) ? get_the_excerpt( $page ) : wp_trim_words( wp_strip_all_tags( (string) $page->post_content ), 28 );
        $thumb   = get_the_post_thumbnail_url( $page, 'large' );

        echo '<article class="post acb-archive-page-card">';
        echo '<h2 class="entry-title"><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></h2>';
        if ( $thumb ) {
            echo '<a href="' . esc_url( $url ) . '"><img class="attachment-large size-large wp-post-image" src="' . esc_url( $thumb ) . '" alt="' . esc_attr( $title ) . '" loading="lazy" /></a>';
        }
        echo '<p>' . esc_html( wp_strip_all_tags( $excerpt ) ) . '</p>';
        echo '</article>';
    }

    /**
     * @param string[] $classes
     * @param WP_Post  $item
     * @param stdClass $args
     * @param int      $depth
     * @return string[]
     */
    public static function highlight_maamarim_menu( array $classes, $item, $args, $depth ): array {
        if ( (int) $item->ID !== 10362 ) {
            return $classes;
        }
        if ( self::is_articles_archive() || is_singular( 'post' ) && has_category( self::CATEGORY_ID ) ) {
            $classes[] = 'current-menu-parent';
        }
        if ( is_page( self::GIDUL_PAGE_ID ) ) {
            $classes[] = 'current-menu-parent';
        }
        return $classes;
    }
}

ACB_Fresco_Articles_Presentation::boot();

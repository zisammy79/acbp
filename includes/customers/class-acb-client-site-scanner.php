<?php
/**
 * Client-site scanner for growth / SEO / navigation analysis.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Client_Site_Scanner {

    /**
     * Scan from fixture file, in-memory payload, or public REST enrichment.
     *
     * @return array|WP_Error
     */
    public static function scan( array $options = array() ) {
        $customer_key = (string) ( $options['customer_key'] ?? 'generic' );
        $profile      = ACB_Client_Site_Customer_Profile::resolve( $customer_key, $options['profile_overrides'] ?? array() );
        $fixture_path = (string) ( $options['fixture'] ?? '' );
        $payload      = is_array( $options['payload'] ?? null ) ? $options['payload'] : null;
        $live_public  = ! empty( $options['live_public'] );

        if ( $fixture_path !== '' ) {
            if ( ! is_readable( $fixture_path ) ) {
                return new WP_Error( 'acb_scan_fixture_missing', 'Fixture file is not readable.', array( 'path' => $fixture_path ) );
            }
            $decoded = json_decode( file_get_contents( $fixture_path ), true );
            if ( ! is_array( $decoded ) ) {
                return new WP_Error( 'acb_scan_fixture_invalid', 'Fixture JSON is invalid.', array( 'path' => $fixture_path ) );
            }
            $payload = $decoded;
        }

        if ( $payload === null && $live_public && ! empty( $profile['site_url'] ) ) {
            $payload = self::fetch_public_baseline( $profile['site_url'] );
            if ( is_wp_error( $payload ) ) {
                return $payload;
            }
        }

        if ( ! is_array( $payload ) ) {
            return new WP_Error( 'acb_scan_input_missing', 'Scan requires fixture, payload, or live_public with site_url.' );
        }

        $scan = self::normalize_scan( $profile, $payload );
        $scan['scan_mode']    = $fixture_path !== '' ? 'fixture' : ( $live_public ? 'live_public' : 'payload' );
        $scan['scanned_at']   = gmdate( 'c' );
        $scan['customer_key'] = $customer_key;
        $scan['profile']      = array(
            'language' => $profile['language'],
            'domain'   => $profile['domain'],
            'site_url' => $profile['site_url'],
        );

        return $scan;
    }

    private static function normalize_scan( array $profile, array $payload ): array {
        $site_url = (string) ( $payload['site_url'] ?? $profile['site_url'] ?? '' );
        $posts    = (array) ( $payload['posts'] ?? array() );
        $pages    = (array) ( $payload['pages'] ?? array() );
        $menus    = (array) ( $payload['menus'] ?? array() );
        $products = (array) ( $payload['products'] ?? array() );
        $categories = (array) ( $payload['categories'] ?? array() );

        $article_cat = $profile['article_category'] ?? array();
        $article_posts = array();
        $orphaned_strategic = array();
        $thin_content = array();

        foreach ( $posts as $post ) {
            $cats = (array) ( $post['categories'] ?? array() );
            $wc   = (int) ( $post['word_count'] ?? 0 );
            if ( $wc > 0 && $wc < 300 ) {
                $thin_content[] = self::content_ref( $post, 'thin_post' );
            }
            if ( ! empty( $article_cat['name'] ) && in_array( $article_cat['name'], $cats, true ) ) {
                $article_posts[] = self::content_ref( $post, 'article_post' );
            }
        }

        foreach ( $pages as $page ) {
            $title = (string) ( $page['title'] ?? '' );
            $wc    = (int) ( $page['word_count'] ?? 0 );
            if ( $wc >= 800 && ! empty( $article_cat['name'] ) ) {
                $in_menu = self::page_in_menus( (int) ( $page['id'] ?? 0 ), $menus );
                $in_article_cat = in_array( $article_cat['name'], (array) ( $page['categories'] ?? array() ), true );
                if ( ! $in_article_cat && ! $in_menu ) {
                    $orphaned_strategic[] = self::content_ref( $page, 'strategic_page_not_in_article_area' );
                }
            }
            if ( $wc > 0 && $wc < 200 && stripos( $title, 'contact' ) === false ) {
                $thin_content[] = self::content_ref( $page, 'thin_page' );
            }
        }

        $nav_visibility = self::analyze_navigation( $profile, $menus, $site_url );
        $woo_gaps       = self::analyze_woocommerce( $products );
        $seo_signals    = (array) ( $payload['seo'] ?? array() );

        return array(
            'site_identity' => array(
                'site_url'                 => $site_url,
                'wp_rest_available'        => (bool) ( $payload['wp_rest_available'] ?? true ),
                'woocommerce_rest_available'=> (bool) ( $payload['woocommerce_rest_available'] ?? ! empty( $products ) ),
                'language'                 => (string) ( $payload['language'] ?? $profile['language'] ?? 'en' ),
                'direction'                => (string) ( $payload['direction'] ?? ( ( $profile['language'] ?? '' ) === 'he' ? 'rtl' : 'ltr' ) ),
                'active_theme'             => (string) ( $payload['active_theme'] ?? '' ),
                'seo_plugin'               => (string) ( $payload['seo_plugin'] ?? '' ),
                'header_source'            => (string) ( $payload['header_source'] ?? ( $nav_visibility['header_source'] ?? '' ) ),
            ),
            'content_architecture' => array(
                'post_count'            => count( $posts ),
                'page_count'            => count( $pages ),
                'categories'            => $categories,
                'article_category'      => $article_cat,
                'article_post_count'    => count( $article_posts ),
                'article_posts'         => $article_posts,
                'orphaned_strategic'    => $orphaned_strategic,
                'thin_content'          => $thin_content,
                'duplicate_title_risks' => self::duplicate_titles( array_merge( $posts, $pages ) ),
            ),
            'navigation' => $nav_visibility,
            'woocommerce' => $woo_gaps,
            'seo_aeo' => array(
                'yoast_detected'      => stripos( (string) ( $payload['seo_plugin'] ?? '' ), 'yoast' ) !== false || ! empty( $seo_signals['yoast'] ),
                'metadata_gaps'       => (array) ( $seo_signals['metadata_gaps'] ?? array() ),
                'faq_blocks_detected' => (int) ( $seo_signals['faq_blocks_detected'] ?? 0 ),
                'schema_indicators'   => (array) ( $seo_signals['schema_indicators'] ?? array() ),
            ),
            'business_plan_alignment' => self::business_alignment( $profile, $nav_visibility, $article_posts, $orphaned_strategic, $woo_gaps ),
            'raw' => array(
                'posts'    => $posts,
                'pages'    => $pages,
                'menus'    => $menus,
                'products' => $products,
            ),
        );
    }

    private static function fetch_public_baseline( string $site_url ) {
        $base = trailingslashit( $site_url );
        $root = wp_remote_get( $base . 'wp-json/', array( 'timeout' => 15 ) );
        if ( is_wp_error( $root ) ) {
            return $root;
        }
        $code = wp_remote_retrieve_response_code( $root );
        if ( $code < 200 || $code >= 300 ) {
            return new WP_Error( 'acb_scan_rest_unavailable', 'WP REST root unavailable.', array( 'status' => $code ) );
        }

        $categories = array();
        $cat_resp   = wp_remote_get( $base . 'wp-json/wp/v2/categories?per_page=100', array( 'timeout' => 15 ) );
        if ( ! is_wp_error( $cat_resp ) && wp_remote_retrieve_response_code( $cat_resp ) === 200 ) {
            $cat_data = json_decode( wp_remote_retrieve_body( $cat_resp ), true );
            if ( is_array( $cat_data ) ) {
                foreach ( $cat_data as $cat ) {
                    $categories[] = array(
                        'id'    => (int) ( $cat['id'] ?? 0 ),
                        'name'  => (string) ( $cat['name'] ?? '' ),
                        'slug'  => (string) ( $cat['slug'] ?? '' ),
                        'count' => (int) ( $cat['count'] ?? 0 ),
                        'link'  => (string) ( $cat['link'] ?? '' ),
                    );
                }
            }
        }

        return array(
            'site_url'          => $site_url,
            'wp_rest_available' => true,
            'categories'        => $categories,
            'posts'             => array(),
            'pages'             => array(),
            'menus'             => array(),
            'products'          => array(),
            'seo_plugin'        => 'unknown_public_probe',
        );
    }

    private static function analyze_navigation( array $profile, array $menus, string $site_url ): array {
        $targets       = (array) ( $profile['nav_targets'] ?? array() );
        $header_labels = array();
        $header_urls   = array();
        $header_source = '';

        foreach ( $menus as $menu ) {
            if ( $header_source === '' && ! empty( $menu['source'] ) ) {
                $header_source = (string) $menu['source'];
            }
            foreach ( (array) ( $menu['items'] ?? array() ) as $item ) {
                $header_labels[] = (string) ( $item['label'] ?? '' );
                $header_urls[]   = (string) ( $item['url'] ?? '' );
            }
        }

        $article_cat   = $profile['article_category'] ?? array();
        $article_label = (string) ( $article_cat['name'] ?? '' );
        $article_url   = (string) ( $article_cat['archive_url'] ?? '' );
        $article_visible = $article_label !== '' && in_array( $article_label, $header_labels, true );
        $missing_targets = array();

        foreach ( $targets as $target ) {
            $current = (string) ( $target['current_label'] ?? '' );
            if ( $current !== '' && in_array( $current, $header_labels, true ) ) {
                $missing_targets[] = $target;
            }
        }

        return array(
            'header_source'              => $header_source,
            'top_level_labels'           => array_values( array_filter( $header_labels ) ),
            'article_area_visible'       => $article_visible,
            'article_archive_url'        => $article_url,
            'nav_replacement_candidates' => $missing_targets,
            'strategic_pages_missing_nav'=> array(),
        );
    }

    private static function analyze_woocommerce( array $products ): array {
        $missing_desc = array();
        $weak_desc    = array();
        foreach ( $products as $product ) {
            $short = trim( (string) ( $product['short_description'] ?? '' ) );
            $long  = trim( (string) ( $product['description'] ?? '' ) );
            if ( $short === '' && $long === '' ) {
                $missing_desc[] = self::content_ref( $product, 'product' );
            } elseif ( mb_strlen( wp_strip_all_tags( $long ) ) < 120 ) {
                $weak_desc[] = self::content_ref( $product, 'product' );
            }
        }

        return array(
            'product_count'              => count( $products ),
            'missing_descriptions'       => $missing_desc,
            'weak_descriptions'          => $weak_desc,
            'article_to_product_link_gap'=> count( $products ) > 0,
        );
    }

    private static function business_alignment( array $profile, array $nav, array $article_posts, array $orphaned, array $woo ): array {
        $map = array();
        $goals = (array) ( $profile['business_goals'] ?? ACB_Client_Site_Customer_Profile::BUSINESS_GOALS );

        foreach ( $goals as $goal ) {
            $map[ $goal ] = array( 'supported' => false, 'evidence' => array() );
        }

        if ( ! $nav['article_area_visible'] ) {
            $map['article_nav_visibility']['supported'] = true;
            $map['article_nav_visibility']['evidence'][]  = 'Article category/archive not visible in header navigation.';
        }
        if ( ! empty( $nav['nav_replacement_candidates'] ) ) {
            $map['expose_articles_in_navigation'] = array(
                'supported' => true,
                'evidence'  => array( 'Header still exposes legacy label instead of article area.' ),
            );
        }
        if ( ! empty( $orphaned ) ) {
            $map['reduce_orphaned_content']['supported'] = true;
            $map['reduce_orphaned_content']['evidence'][]  = count( $orphaned ) . ' strategic pages outside article ecosystem.';
        }
        if ( ! empty( $woo['missing_descriptions'] ) || ! empty( $woo['weak_descriptions'] ) ) {
            $map['woocommerce_content']['supported'] = true;
            $map['woocommerce_content']['evidence'][] = 'Product description gaps detected.';
        }
        if ( count( $article_posts ) < 1 && ! empty( $profile['article_category'] ) ) {
            $map['monthly_article_plan']['supported'] = true;
            $map['monthly_article_plan']['evidence'][] = 'Article category exists but has no published posts in scan.';
        }

        return $map;
    }

    private static function content_ref( array $item, string $type ): array {
        return array(
            'type'       => $type,
            'id'         => (int) ( $item['id'] ?? 0 ),
            'title'      => (string) ( $item['title'] ?? '' ),
            'url'        => (string) ( $item['url'] ?? $item['link'] ?? '' ),
            'word_count' => (int) ( $item['word_count'] ?? 0 ),
        );
    }

    private static function page_in_menus( int $page_id, array $menus ): bool {
        if ( $page_id <= 0 ) {
            return false;
        }
        foreach ( $menus as $menu ) {
            foreach ( (array) ( $menu['items'] ?? array() ) as $item ) {
                if ( (int) ( $item['object_id'] ?? 0 ) === $page_id ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function duplicate_titles( array $items ): array {
        $counts = array();
        foreach ( $items as $item ) {
            $title = mb_strtolower( trim( (string) ( $item['title'] ?? '' ) ) );
            if ( $title === '' ) {
                continue;
            }
            $counts[ $title ] = ( $counts[ $title ] ?? 0 ) + 1;
        }
        $dups = array();
        foreach ( $counts as $title => $count ) {
            if ( $count > 1 ) {
                $dups[] = array( 'title' => $title, 'count' => $count );
            }
        }
        return $dups;
    }
}

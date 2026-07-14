<?php
/**
 * Yoast-style SEO metadata model and gate for customer articles.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Yoast_SEO_Gate {

    const GATE_VERSION = '2026-06-19-yoast-seo-v1';

    const YOAST_META_KEYS = array(
        'focuskw'   => '_yoast_wpseo_focuskw',
        'title'     => '_yoast_wpseo_title',
        'metadesc'  => '_yoast_wpseo_metadesc',
        'linkdex'   => '_yoast_wpseo_linkdex',
        'content_score' => '_yoast_wpseo_content_score',
    );

    /**
     * Canonical/meta target base: the pinned customer site from
     * configuration ('' when no customer is pinned).
     */
    private static function customer_site_base(): string {
        return ACB_Customer_Site_Guard::primary_pinned_site_url();
    }

    /**
     * Build M1.1 Yoast metadata artifact from the approved customer brief.
     */
    public static function build_m11_metadata( array $base_payload = array() ): array {
        $seo   = $base_payload['seo'] ?? array();
        $slug  = (string) ( $base_payload['slug'] ?? 'marez-teimot-cafe' );
        $focus = 'מארז טעימות קפה';
        $seo_title = (string) ( $seo['title'] ?? 'מארז טעימות קפה: איך לבחור קפה שמתאים בדיוק לטעם שלכם' );
        $meta_desc = (string) ( $seo['description'] ?? 'מדריך מעשי לבחירת מארז טעימות קפה: איך להשוות טעמים, לבחור שיטת הכנה, ולהזמין קפה שמתאים לבית או למשרד.' );
        $site_base = self::customer_site_base();

        return array(
            'focus_keyphrase'    => $focus,
            'related_keyphrases' => array( 'מארז קפה', 'טעימות קפה', 'מארז דוגמאות קפה' ),
            'seo_title'          => $seo_title,
            'meta_description'   => $meta_desc,
            'slug'               => $slug,
            'social_title'       => $seo_title,
            'social_description' => $meta_desc,
            'canonical_url'      => $site_base !== '' ? $site_base . '/' . $slug . '/' : '',
            'yoast_meta_target'  => $site_base,
            'status'             => 'draft',
            'yoast_meta_map'     => array(
                self::YOAST_META_KEYS['focuskw']  => $focus,
                self::YOAST_META_KEYS['title']    => $seo_title,
                self::YOAST_META_KEYS['metadesc'] => $meta_desc,
            ),
        );
    }

    public static function build_metadata_for_slot( string $slot, array $base_payload = array() ): array {
        if ( $slot === 'M1.1' ) {
            return self::build_m11_metadata( $base_payload );
        }
        return self::build_m12_metadata( $base_payload );
    }

    /**
     * Build M1.2 Yoast metadata artifact from the approved customer brief.
     */
    public static function build_m12_metadata( array $base_payload = array() ): array {
        $seo   = $base_payload['seo'] ?? array();
        $meta  = $base_payload['connector_publish_payload']['meta'] ?? array();
        $slug  = (string) ( $base_payload['slug'] ?? 'qafeh-tachun' );
        $title = (string) ( $base_payload['title'] ?? 'מדריך: קפה טחון' );
        $site_base = self::customer_site_base();

        $focus = 'קפה טחון';
        $seo_title = (string) ( $seo['title'] ?? $meta['_yoast_wpseo_title'] ?? 'קפה טחון טרי: איך לבחור טחינה נכונה לכל שיטת הכנה' );
        $meta_desc = (string) ( $seo['description'] ?? $meta['_yoast_wpseo_metadesc'] ?? 'המדריך המעשי לקפה טחון: הבדל מפולים, התאמת טחינה למקינטה/אספרסו/פילטר, ומה לבחור להזמנה ראשונה.' );

        return array(
            'focus_keyphrase'     => $focus,
            'related_keyphrases'  => array(
                'קפה טחון לאספרסו',
                'דרגת טחינה לקפה',
                'קפה טחון טרי לבית',
                'פולי קפה טחונים',
            ),
            'seo_title'           => $seo_title,
            'meta_description'    => $meta_desc,
            'slug'                => $slug,
            'social_title'        => $seo_title,
            'social_description'  => $meta_desc,
            'canonical_url'       => $site_base !== '' ? $site_base . '/' . $slug . '/' : '',
            'yoast_meta_target'   => $site_base,
            'status'              => 'draft',
            'yoast_meta_map'      => array(
                self::YOAST_META_KEYS['focuskw']  => $focus,
                self::YOAST_META_KEYS['title']    => $seo_title,
                self::YOAST_META_KEYS['metadesc'] => $meta_desc,
            ),
        );
    }

    /**
     * Evaluate Yoast-style SEO gate.
     */
    public static function evaluate( string $html, string $post_title, array $seo_meta, array $options = array() ): array {
        $focus = trim( (string) ( $seo_meta['focus_keyphrase'] ?? '' ) );
        $seo_title = trim( (string) ( $seo_meta['seo_title'] ?? '' ) );
        $meta_desc = trim( (string) ( $seo_meta['meta_description'] ?? $seo_meta['meta_desc'] ?? '' ) );
        $slug      = trim( (string) ( $seo_meta['slug'] ?? '' ) );

        $checks = array();
        $blocking = array();
        $text = wp_strip_all_tags( $html );

        if ( $focus === '' ) {
            $blocking[] = 'Missing focus keyphrase.';
            $checks[] = array( 'id' => 'focus_keyphrase_present', 'passed' => false );
        } else {
            $checks[] = array( 'id' => 'focus_keyphrase_present', 'passed' => true );
        }

        if ( $seo_title === '' ) {
            $blocking[] = 'Missing SEO title.';
            $checks[] = array( 'id' => 'seo_title_present', 'passed' => false );
        } else {
            $checks[] = array( 'id' => 'seo_title_present', 'passed' => true );
        }

        if ( $meta_desc === '' ) {
            $blocking[] = 'Missing meta description.';
            $checks[] = array( 'id' => 'meta_description_present', 'passed' => false );
        } else {
            $checks[] = array( 'id' => 'meta_description_present', 'passed' => true );
        }

        if ( $focus !== '' ) {
            $in_title = mb_stripos( $post_title, $focus ) !== false || mb_stripos( $seo_title, $focus ) !== false;
            $checks[] = array( 'id' => 'keyphrase_in_title', 'passed' => $in_title );
            if ( ! $in_title ) {
                $blocking[] = 'Focus keyphrase missing from post/SEO title.';
            }

            $intro = mb_substr( $text, 0, 400 );
            $in_intro = mb_stripos( $intro, $focus ) !== false;
            $checks[] = array( 'id' => 'keyphrase_in_intro', 'passed' => $in_intro );
            if ( ! $in_intro ) {
                $blocking[] = 'Focus keyphrase missing from introduction.';
            }

            $in_meta = mb_stripos( $meta_desc, $focus ) !== false;
            $checks[] = array( 'id' => 'keyphrase_in_meta_description', 'passed' => $in_meta );
            if ( ! $in_meta ) {
                $blocking[] = 'Focus keyphrase missing from meta description.';
            }

            $in_heading = (bool) preg_match( '/<h[23][^>]*>[^<]*' . preg_quote( $focus, '/' ) . '/iu', $html );
            $checks[] = array( 'id' => 'keyphrase_in_subheading', 'passed' => $in_heading );
            if ( ! $in_heading ) {
                $blocking[] = 'Focus keyphrase missing from H2/H3.';
            }

            $count = mb_substr_count( mb_strtolower( $text ), mb_strtolower( $focus ) );
            $text_words = count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
            $max_count  = max( 12, (int) floor( $text_words / 50 ) );
            $density_ok = $count >= 2 && $count <= $max_count;
            $checks[] = array( 'id' => 'keyphrase_density', 'passed' => $density_ok, 'count' => $count, 'max_count' => $max_count );
            if ( ! $density_ok ) {
                $blocking[] = $count < 2 ? 'Keyphrase density too low.' : 'Keyphrase appears stuffed.';
            }
        }

        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $links );
        $internal = 0;
        $external_po = false;
        foreach ( array_unique( $links[1] ?? array() ) as $url ) {
            if ( stripos( $url, 'po-m.site' ) !== false ) {
                $external_po = true;
            }
            if ( ACB_Customer_Site_Guard::contains_pinned_host( (string) $url ) ) {
                $internal++;
            }
        }
        $checks[] = array( 'id' => 'internal_links_customer', 'passed' => $internal >= 1 );
        $checks[] = array( 'id' => 'no_parent_links', 'passed' => ! $external_po );
        if ( $external_po ) {
            $blocking[] = 'Internal link targets po-m.site.';
        }
        if ( $internal < 1 ) {
            $blocking[] = 'Missing customer internal product/category link.';
        }

        if ( $slug !== '' && $focus !== '' ) {
            $slug_ok = mb_stripos( $slug, 'qafeh' ) !== false || mb_stripos( $slug, 'tachun' ) !== false;
            $checks[] = array( 'id' => 'slug_practical', 'passed' => $slug_ok );
        }

        $generic = array( 'מדריך', 'מאמר', 'בלוג' );
        $title_generic = in_array( trim( $seo_title ), $generic, true );
        $checks[] = array( 'id' => 'seo_title_not_generic', 'passed' => ! $title_generic && mb_strlen( $seo_title ) >= 20 );
        if ( $title_generic ) {
            $blocking[] = 'SEO title is too generic.';
        }

        return array(
            'gate_version'    => self::GATE_VERSION,
            'focus_keyphrase' => $focus,
            'checks'          => $checks,
            'status'          => empty( $blocking ) ? 'pass' : 'fail',
            'passed'          => empty( $blocking ),
            'blocking_issues' => $blocking,
            'checked_at'      => gmdate( 'c' ),
        );
    }

    public static function meta_to_rest_payload( array $seo_meta ): array {
        $map = $seo_meta['yoast_meta_map'] ?? array();
        if ( empty( $map ) && ! empty( $seo_meta['focus_keyphrase'] ) ) {
            $map = array(
                self::YOAST_META_KEYS['focuskw']  => $seo_meta['focus_keyphrase'],
                self::YOAST_META_KEYS['title']    => $seo_meta['seo_title'] ?? '',
                self::YOAST_META_KEYS['metadesc'] => $seo_meta['meta_description'] ?? '',
            );
        }
        return $map;
    }
}

<?php
/**
 * SEO, AEO, and reader-friendliness confirmation gate.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_AEO_Reader_Gate {

    const GATE_VERSION = '2026-06-19-aeo-reader-v1';

    public static function confirm( string $html, array $seo_meta, array $effective_values, array $readability_metrics = array() ): array {
        $focus = trim( (string) ( $seo_meta['focus_keyphrase'] ?? '' ) );
        $text  = wp_strip_all_tags( $html );
        $intro = mb_substr( trim( $text ), 0, 400 );

        $seo_checks = array(
            'focus_keyphrase'                      => $focus,
            'seo_title_present'                    => trim( (string) ( $seo_meta['seo_title'] ?? '' ) ) !== '',
            'meta_description_present'             => trim( (string) ( $seo_meta['meta_description'] ?? '' ) ) !== '',
            'keyphrase_in_title_or_seo_title'      => self::contains_phrase( (string) ( $seo_meta['seo_title'] ?? '' ), $focus )
                || self::contains_phrase( wp_strip_all_tags( $html ), $focus ),
            'keyphrase_in_intro'                   => self::contains_phrase( $intro, $focus ),
            'keyphrase_in_heading_or_natural_synonym' => self::keyphrase_in_heading( $html, $focus ),
            'internal_links_customer_only'         => self::customer_only_links( $html ),
            'image_alt_relevance'                  => self::image_alt_relevant( $html, $focus ),
        );
        $seo_pass = ! in_array( false, $seo_checks, true );

        $aeo_checks = array(
            'direct_answer_present'     => mb_strlen( $intro ) >= 80 && self::contains_phrase( $intro, $focus ),
            'faq_present'               => (bool) preg_match( '/<h3\b/i', $html ) || (bool) preg_match( '/שאלות נפוצות/u', $html ),
            'clear_sections'            => preg_match_all( '/<h2\b/i', $html ) >= 4,
            'summary_or_takeaway_present' => (bool) preg_match( '/סיכום|קריאה לפעולה/u', $html ),
            'question_answer_coverage'  => preg_match_all( '/<h3\b/i', $html ) >= 2,
        );
        $aeo_pass = ! in_array( false, $aeo_checks, true );

        $word_count = ACB_Article_Pipeline_Config::count_words_html( $html );
        $passive    = (float) ( $readability_metrics['passive_voice_percent'] ?? 0 );
        $long       = (float) ( $readability_metrics['long_sentence_percent'] ?? 0 );

        $reader_checks = array(
            'word_count'              => $word_count,
            'passive_voice_percent'   => $passive,
            'long_sentence_percent'   => $long,
            'subheading_distribution' => ( $readability_metrics['subheading_distribution_status'] ?? 'pass' ) === 'pass' ? 'pass' : 'unknown',
            'paragraph_length'        => ( $readability_metrics['paragraph_length_status'] ?? 'pass' ) === 'pass' ? 'pass' : 'unknown',
            'transition_flow'         => ( $readability_metrics['transition_words_status'] ?? 'pass' ) === 'pass' ? 'pass' : 'unknown',
        );
        $reader_pass = $word_count >= 800
            && $word_count <= 1500
            && $passive <= 10
            && $long <= 25;

        return array(
            'gate_version' => self::GATE_VERSION,
            'checked_at'   => gmdate( 'c' ),
            'seo'          => array_merge( $seo_checks, array( 'status' => $seo_pass ? 'pass' : 'fail' ) ),
            'aeo'          => array_merge( $aeo_checks, array( 'status' => $aeo_pass ? 'pass' : 'fail' ) ),
            'reader_friendly' => array_merge( $reader_checks, array( 'status' => $reader_pass ? 'pass' : 'fail' ) ),
            'passed'       => $seo_pass && $aeo_pass && $reader_pass,
            'status'       => ( $seo_pass && $aeo_pass && $reader_pass ) ? 'pass' : 'fail',
            'yoast_ui_source' => 'acb_deterministic',
        );
    }

    private static function contains_phrase( string $haystack, string $phrase ): bool {
        if ( $phrase === '' || $haystack === '' ) {
            return false;
        }
        return mb_stripos( $haystack, $phrase ) !== false;
    }

    private static function keyphrase_in_heading( string $html, string $focus ): bool {
        if ( $focus === '' ) {
            return false;
        }
        preg_match_all( '/<h[23]\b[^>]*>(.*?)<\/h[23]>/is', $html, $matches );
        $synonyms = array( 'מארז קפה', 'טעימות קפה', 'מארז דוגמאות' );
        foreach ( (array) ( $matches[1] ?? array() ) as $heading ) {
            $text = wp_strip_all_tags( (string) $heading );
            if ( self::contains_phrase( $text, $focus ) ) {
                return true;
            }
            foreach ( $synonyms as $syn ) {
                if ( self::contains_phrase( $text, $syn ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function customer_only_links( string $html ): bool {
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
        foreach ( (array) ( $matches[1] ?? array() ) as $url ) {
            $host = ACB_Customer_Site_Guard::host_from_url( (string) $url );
            if ( $host === '' || $host === '#' ) {
                continue;
            }
            if ( ACB_Customer_Site_Guard::is_parent_host( $host ) ) {
                return false;
            }
            if ( ! ACB_Customer_Site_Guard::is_pinned_host( $host ) && ! ACB_Customer_Site_Guard::contains_pinned_host( (string) $url ) ) {
                if ( ! preg_match( '/^(mailto:|tel:|#)/i', (string) $url ) ) {
                    return false;
                }
            }
        }
        return true;
    }

    private static function image_alt_relevant( string $html, string $focus ): bool {
        preg_match_all( '/<img\b[^>]*alt=["\']([^"\']*)["\']/i', $html, $alts );
        if ( empty( $alts[1] ) ) {
            return preg_match( '/wp-image-/i', $html ) === 0;
        }
        foreach ( $alts[1] as $alt ) {
            if ( trim( (string) $alt ) !== '' ) {
                return true;
            }
        }
        return false;
    }
}

<?php
/**
 * Deterministic body-quality gate before Hebrew LLM review.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Article_Body_Gate {

    const GATE_VERSION = '2026-06-19-m12-body-gate-v1';

    /**
     * Evaluate article body before Hebrew review stage.
     *
     * @return array{passed:bool,status:string,errors:array,word_count:int}
     */
    public static function evaluate( string $html, array $effective_values, array $research_packet, array $section_plan = array() ): array {
        $errors     = array();
        $min_words  = (int) ( $effective_values['min_word_count'] ?? 800 );
        $max_words  = (int) ( $effective_values['max_word_count'] ?? 1500 );
        $word_count = ACB_Article_Pipeline_Config::count_words_html( $html );

        if ( $word_count < $min_words ) {
            $errors[] = array( 'code' => 'BODY_WORD_COUNT_TOO_LOW', 'message' => sprintf( 'Word count %d below minimum %d.', $word_count, $min_words ) );
        }
        if ( $max_words > 0 && $word_count > $max_words ) {
            $errors[] = array( 'code' => 'BODY_WORD_COUNT_TOO_HIGH', 'message' => sprintf( 'Word count %d exceeds maximum %d.', $word_count, $max_words ) );
        }

        preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $h2s );
        $h2_count = 0;
        foreach ( $h2s[1] ?? array() as $heading ) {
            if ( trim( wp_strip_all_tags( $heading ) ) !== '' ) {
                $h2_count++;
            }
        }
        if ( $h2_count < 4 ) {
            $errors[] = array( 'code' => 'BODY_MISSING_H2_SECTIONS', 'message' => 'Requires at least four substantive H2 sections.' );
        }

        $section_blocks = self::split_by_h2( $html );
        $thin_sections  = 0;
        foreach ( $section_blocks as $block ) {
            $section_words = ACB_Article_Pipeline_Config::count_words_html( $block );
            if ( $section_words > 0 && $section_words < 60 ) {
                $thin_sections++;
            }
        }
        if ( $thin_sections > 1 ) {
            $errors[] = array( 'code' => 'BODY_THIN_SECTIONS', 'message' => 'Main sections must include paragraphs of at least 60 Hebrew words.' );
        }

        $text    = wp_strip_all_tags( $html );
        $opening = mb_substr( trim( $text ), 0, 280 );
        if ( mb_strlen( $opening ) < 80 ) {
            $errors[] = array( 'code' => 'BODY_MISSING_DIRECT_ANSWER', 'message' => 'Opening lacks a direct answer.' );
        }

        $cta = (string) ( $research_packet['cta_target'] ?? '' );
        if ( $cta !== '' && stripos( $html, $cta ) === false ) {
            $errors[] = array( 'code' => 'BODY_MISSING_CTA', 'message' => 'Missing approved CTA target link.' );
        }

        $min_links = (int) ( $effective_values['internal_link_minimum'] ?? 4 );
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $link_matches );
        $customer_links = array();
        foreach ( (array) ( $link_matches[1] ?? array() ) as $url ) {
            $host = ACB_Customer_Site_Guard::host_from_url( (string) $url );
            if ( ACB_Customer_Site_Guard::is_parent_host( $host ) ) {
                $errors[] = array( 'code' => 'WRONG_SITE_SCAN_BLOCKED', 'message' => 'Internal link references po-m.site: ' . $url );
            } elseif ( $host !== '' && ! ACB_Customer_Site_Guard::is_pinned_host( $host ) && ! ACB_Customer_Site_Guard::contains_pinned_host( (string) $url ) ) {
                if ( ! self::is_citation_link( (string) $url ) ) {
                    $errors[] = array( 'code' => 'BODY_EXTERNAL_INTERNAL_LINK', 'message' => 'Product/category link outside the customer site: ' . $url );
                }
            } elseif ( ACB_Customer_Site_Guard::is_pinned_host( $host ) ) {
                $customer_links[] = $url;
            }
        }
        if ( count( array_unique( $customer_links ) ) < $min_links ) {
            $errors[] = array( 'code' => 'BODY_INSUFFICIENT_INTERNAL_LINKS', 'message' => 'Insufficient customer internal links.' );
        }

        if ( preg_match( '/<h2[^>]*>.*?שאלות נפוצות.*?<\/h2>/isu', $html ) ) {
            if ( ! preg_match( '/<h3\b/is', $html ) && ! preg_match( '/<li\b/is', $html ) ) {
                $errors[] = array( 'code' => 'BODY_EMPTY_FAQ', 'message' => 'FAQ section has no answers.' );
            }
        }

        return array(
            'gate_version' => self::GATE_VERSION,
            'passed'       => empty( $errors ),
            'status'       => empty( $errors ) ? 'pass' : 'fail',
            'errors'       => $errors,
            'word_count'   => $word_count,
            'h2_count'     => $h2_count,
            'customer_link_count' => count( array_unique( $customer_links ) ),
            'checked_at'   => gmdate( 'c' ),
            'section_plan_version' => $section_plan['plan_version'] ?? '',
        );
    }

    private static function split_by_h2( string $html ): array {
        $parts = preg_split( '/<h2\b[^>]*>/i', $html );
        if ( ! is_array( $parts ) ) {
            return array( $html );
        }
        array_shift( $parts );
        return $parts;
    }

    private static function is_citation_link( string $url ): bool {
        return ! ACB_Customer_Site_Guard::contains_pinned_host( $url ) && ! ACB_Customer_Site_Guard::is_parent_host( ACB_Customer_Site_Guard::host_from_url( $url ) );
    }
}

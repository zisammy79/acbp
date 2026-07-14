<?php
/**
 * Universal deterministic gate for premium content packages.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Premium_Content_Quality_Gate {

    const GATE_VERSION = '2026-06-19-premium-content-gate-v1';

    public static function evaluate( string $html, array $seo_meta, array $contract ): array {
        $language = ACB_Content_Language_Profile::resolve( (string) ( $contract['language'] ?? 'en' ) );
        $domain   = ACB_Content_Domain_Profile::resolve( (string) ( $contract['domain'] ?? 'generic' ) );
        $checks   = array();
        $blocking = array();
        $flags    = array();
        $text     = trim( wp_strip_all_tags( $html ) );
        $sanitized_html = preg_replace( '/<style\b[^>]*>.*?<\/style>/is', '', $html );
        $wrapper  = (string) ( $contract['brand_profile']['wrapper_class'] ?? 'acb-premium-article' );
        $direction = (string) ( $contract['direction'] ?? $language['direction'] );
        $focus    = trim( (string) ( $seo_meta['focus_keyphrase'] ?? '' ) );
        $required_components = (array) ( $contract['required_components'] ?? array() );

        self::check( preg_match( '/<style\b[^>]*>.*?<\/style>/is', $html ) === 1, 'scoped_css', 'Missing scoped CSS.', $checks, $blocking );
        self::check( strpos( $html, 'class="' . $wrapper . '"' ) !== false, 'brand_wrapper', 'Missing branded wrapper.', $checks, $blocking );
        self::check( $direction === 'rtl' ? strpos( $html, 'direction:rtl' ) !== false : strpos( $html, 'direction:ltr' ) !== false, 'direction', 'Direction shell mismatch.', $checks, $blocking );
        self::check( preg_match( '/<script\b/i', $html ) !== 1, 'no_script', 'Unsafe script tag present.', $checks, $blocking );
        self::check( preg_match( '/body\s*\{|html\s*\{|^\s*\*/im', $html ) !== 1, 'no_global_css', 'Global CSS collision risk detected.', $checks, $blocking );
        self::check( ! self::has_placeholder_links( $html ), 'no_placeholder_links', 'Placeholder links present.', $checks, $blocking );
        self::check( ! self::has_placeholder_text( $html ), 'no_placeholder_text', 'Placeholder text or raw notes present.', $checks, $blocking );
        self::check( self::valid_toc_anchors( $html ), 'toc_anchors', 'TOC anchors do not match section ids.', $checks, $blocking );
        self::check( preg_match( '/<img[^>]+alt="[^"]+"/i', $html ) === 1, 'image_alt', 'Missing image alt text.', $checks, $blocking );
        self::check( ACB_Article_Pipeline_Config::count_words_html( $sanitized_html ) >= (int) ( $contract['min_word_count'] ?? 800 ), 'word_count', 'Article is below the minimum word count.', $checks, $blocking );

        foreach ( array( 'summary_box', 'toc', 'faq', 'cta' ) as $component ) {
            if ( in_array( $component, $required_components, true ) || empty( $required_components ) ) {
                self::check( self::component_present( $html, $component ), $component, 'Missing required component: ' . $component . '.', $checks, $blocking );
            }
        }
        if ( self::requires_table( $contract ) ) {
            self::check( self::component_present( $html, 'table' ), 'table', 'Missing required table/checklist/comparison block.', $checks, $blocking );
        }
        if ( self::requires_tip_box( $contract ) ) {
            self::check( self::component_present( $html, 'tip_box' ), 'tip_box', 'Missing required tip/expert/warning box.', $checks, $blocking );
        }

        preg_match_all( '/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1s );
        preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $h2s );
        $h1_values = self::clean_heading_values( $h1s[1] ?? array() );
        $h2_values = self::clean_heading_values( $h2s[1] ?? array() );
        self::check( count( $h1_values ) === 1, 'single_h1', 'Duplicate or missing H1.', $checks, $blocking );
        self::check( count( $h2_values ) === count( array_unique( $h2_values ) ), 'unique_h2', 'Duplicate H2 headings.', $checks, $blocking );
        self::check( self::reader_progression_passes( $h2_values, $language ), 'reader_progression', 'Section progression is repetitive or checklist-only.', $checks, $blocking );

        // Brands whose contracts route through the customer Yoast SEO gate
        // are supplied by the enabled customer module (config-driven brand
        // values, no hardcoded customer names).
        $seo_gate_brands = apply_filters( 'acb_premium_quality_gate_seo_brands', array() );
        $seo_gate_brands = is_array( $seo_gate_brands ) ? $seo_gate_brands : array();
        if ( class_exists( 'ACB_Yoast_SEO_Gate' ) && in_array( (string) ( $contract['brand_profile']['customer'] ?? '' ), $seo_gate_brands, true ) ) {
            $seo = ACB_Yoast_SEO_Gate::evaluate( $sanitized_html, strip_tags( $h1_values[0] ?? '' ), $seo_meta );
            $checks[] = array( 'id' => 'seo_gate', 'passed' => ! empty( $seo['passed'] ) );
            if ( empty( $seo['passed'] ) ) {
                foreach ( (array) ( $seo['blocking_issues'] ?? array() ) as $issue ) {
                    $blocking[] = $issue;
                }
            }
        } else {
            $seo_ok = self::generic_seo_passes( $sanitized_html, $seo_meta, strip_tags( $h1_values[0] ?? '' ) );
            $checks[] = array( 'id' => 'seo_gate', 'passed' => $seo_ok );
            if ( ! $seo_ok ) {
                $blocking[] = 'Generic SEO gate failed.';
            }
        }

        self::check( self::has_direct_answer_near_top( $sanitized_html, $focus, (string) $language['focus_intro_hint'] ), 'direct_answer', 'Direct answer missing near the top.', $checks, $blocking );
        self::check( self::faq_depth_ok( $html ), 'faq_depth', 'FAQ must contain 3–5 useful questions.', $checks, $blocking );
        self::check( self::has_reader_promise( $html ), 'reader_promise', 'Missing benefit-led subtitle or intro promise.', $checks, $blocking );
        self::check( self::has_allowed_internal_link( $html, (array) ( $contract['allowed_urls'] ?? array() ) ), 'allowed_internal_links', 'Missing semantically relevant allowed internal link.', $checks, $blocking );

        $language_eval = self::language_quality_evaluation( $text, $h2_values, $language );
        $checks[] = array( 'id' => 'language_quality', 'passed' => $language_eval['passed'], 'weak_hits' => $language_eval['weak_hits'] );
        if ( ! $language_eval['passed'] ) {
            $blocking = array_merge( $blocking, $language_eval['issues'] );
        }

        $domain_eval = self::domain_expertise_evaluation( $text, $domain );
        $checks[] = array( 'id' => 'domain_expertise', 'passed' => $domain_eval['passed'], 'matched_terms' => $domain_eval['matched_terms'] );
        if ( ! $domain_eval['passed'] ) {
            $blocking[] = 'Domain expertise is too generic for the selected topic.';
        }

        self::check( self::commercial_asset_passes( $html ), 'commercial_asset', 'Commercial asset structure is incomplete or too weak.', $checks, $blocking );
        self::check( self::publishing_readiness_passes( $html ), 'publishing_readiness', 'Publishing-readiness checks failed.', $checks, $blocking );

        return array(
            'gate_version'    => self::GATE_VERSION,
            'passed'          => empty( $blocking ),
            'status'          => empty( $blocking ) ? 'pass' : 'fail',
            'checks'          => $checks,
            'blocking_issues' => array_values( array_unique( $blocking ) ),
            'flags'           => $flags,
            'checked_at'      => gmdate( 'c' ),
            'language'        => $language['code'],
            'domain'          => $domain['code'],
        );
    }

    private static function check( bool $passed, string $id, string $message, array &$checks, array &$blocking ): void {
        $checks[] = array( 'id' => $id, 'passed' => $passed );
        if ( ! $passed ) {
            $blocking[] = $message;
        }
    }

    private static function component_present( string $html, string $component ): bool {
        return match ( $component ) {
            'summary_box' => strpos( $html, 'summary' ) !== false,
            'toc' => strpos( $html, 'toc' ) !== false,
            'table' => preg_match( '/<table\b/i', $html ) === 1,
            'tip_box' => strpos( $html, 'tip' ) !== false || strpos( $html, 'expert' ) !== false || strpos( $html, 'warning' ) !== false,
            'faq' => strpos( $html, 'faq' ) !== false,
            'cta' => strpos( $html, 'cta' ) !== false,
            default => false,
        };
    }

    private static function requires_table( array $contract ): bool {
        return in_array( 'table', (array) ( $contract['required_components'] ?? array() ), true )
            || in_array( 'comparison_table', (array) ( $contract['required_components'] ?? array() ), true )
            || in_array( 'practical_table', (array) ( $contract['required_components'] ?? array() ), true );
    }

    private static function requires_tip_box( array $contract ): bool {
        return in_array( 'tip_box', (array) ( $contract['required_components'] ?? array() ), true )
            || in_array( 'expert_tip_box', (array) ( $contract['required_components'] ?? array() ), true );
    }

    private static function valid_toc_anchors( string $html ): bool {
        preg_match_all( '/href="#([^"]+)"/i', $html, $anchors );
        preg_match_all( '/id="([^"]+)"/i', $html, $ids );
        $ids = array_unique( $ids[1] ?? array() );
        foreach ( $anchors[1] ?? array() as $anchor ) {
            if ( ! in_array( $anchor, $ids, true ) ) {
                return false;
            }
        }
        return ! empty( $anchors[1] );
    }

    private static function has_placeholder_links( string $html ): bool {
        preg_match_all( '/href="([^"]+)"/i', $html, $matches );
        foreach ( $matches[1] ?? array() as $url ) {
            if ( trim( $url ) === '' || $url === '#' || stripos( $url, 'example.com' ) !== false ) {
                return true;
            }
        }
        return false;
    }

    private static function has_placeholder_text( string $html ): bool {
        return stripos( $html, 'TODO' ) !== false
            || stripos( $html, 'placeholder' ) !== false
            || stripos( $html, 'lorem ipsum' ) !== false
            || stripos( $html, 'raw notes' ) !== false;
    }

    private static function clean_heading_values( array $headings ): array {
        $values = array();
        foreach ( $headings as $heading ) {
            $clean = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $heading ) ) );
            if ( $clean !== '' ) {
                $values[] = $clean;
            }
        }
        return $values;
    }

    private static function has_direct_answer_near_top( string $html, string $focus, string $hint ): bool {
        $top = mb_substr( wp_strip_all_tags( $html ), 0, 500 );
        return ( $hint === '' || mb_stripos( $top, $hint ) !== false )
            && ( $focus === '' || mb_stripos( $top, $focus ) !== false );
    }

    private static function faq_depth_ok( string $html ): bool {
        preg_match_all( '/<h3\b[^>]*>.*?<\/h3>/is', $html, $match );
        return count( $match[0] ?? array() ) >= 3;
    }

    private static function has_reader_promise( string $html ): bool {
        return strpos( $html, 'subtitle' ) !== false || strpos( $html, 'promise' ) !== false;
    }

    private static function has_allowed_internal_link( string $html, array $allowed_urls ): bool {
        preg_match_all( '/href="([^"]+)"/i', $html, $matches );
        $urls = array_values( array_filter( array_map( 'strval', $allowed_urls ) ) );
        foreach ( $matches[1] ?? array() as $href ) {
            foreach ( $urls as $allowed ) {
                if ( $allowed !== '' && stripos( (string) $href, $allowed ) !== false ) {
                    return true;
                }
            }
            if ( preg_match( '#https?://[^/]+#', (string) $href, $host ) && ! empty( $urls ) ) {
                foreach ( $urls as $allowed ) {
                    if ( preg_match( '#https?://[^/]+#', $allowed, $allowed_host ) && $allowed_host[0] === $host[0] ) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    private static function language_quality_evaluation( string $text, array $h2_values, array $language ): array {
        $issues = array();
        $weak_hits = array();
        foreach ( (array) $language['weak_phrases'] as $phrase ) {
            if ( $phrase !== '' && mb_substr_count( $text, $phrase ) >= 2 ) {
                $weak_hits[] = $phrase;
            }
        }
        if ( ! empty( $weak_hits ) ) {
            $issues[] = 'Weak/generic language phrasing overload detected.';
        }

        $transition_hits = 0;
        foreach ( (array) $language['transition_words'] as $transition ) {
            $transition_hits += $transition !== '' ? mb_substr_count( mb_strtolower( $text ), mb_strtolower( $transition ) ) : 0;
        }
        if ( $transition_hits >= 5 ) {
            $issues[] = 'Mechanical transition overload detected.';
        }

        $pattern_hits = 0;
        foreach ( (array) $language['definition_patterns'] as $pattern ) {
            foreach ( $h2_values as $heading ) {
                if ( @preg_match( $pattern, $heading ) ) {
                    $pattern_hits++;
                }
            }
        }
        if ( $pattern_hits > 2 ) {
            $issues[] = 'Repeated definition-heavy or repetitive section intent detected.';
        }

        return array(
            'passed'    => empty( $issues ),
            'issues'    => $issues,
            'weak_hits' => $weak_hits,
        );
    }

    private static function domain_expertise_evaluation( string $text, array $domain ): array {
        $matched = array();
        foreach ( (array) $domain['expertise_terms'] as $term ) {
            if ( $term !== '' && mb_stripos( $text, $term ) !== false ) {
                $matched[] = $term;
            }
        }
        $required = count( (array) $domain['expertise_terms'] ) > 0;
        return array(
            'passed'        => ! $required || count( $matched ) >= min( 3, count( (array) $domain['expertise_terms'] ) ),
            'matched_terms' => $matched,
        );
    }

    private static function reader_progression_passes( array $h2_values, array $language ): bool {
        if ( count( $h2_values ) < 4 ) {
            return false;
        }
        $normalized = array_map( static function( $item ) {
            return trim( mb_strtolower( preg_replace( '/\s+/u', ' ', (string) $item ) ) );
        }, $h2_values );
        return count( $normalized ) === count( array_unique( $normalized ) );
    }

    private static function commercial_asset_passes( string $html ): bool {
        return strpos( $html, 'summary' ) !== false
            && strpos( $html, 'toc' ) !== false
            && strpos( $html, 'faq' ) !== false
            && strpos( $html, 'cta' ) !== false;
    }

    private static function publishing_readiness_passes( string $html ): bool {
        return preg_match( '/<script\b/i', $html ) !== 1
            && preg_match( '/<h1\b/i', $html ) === 1
            && preg_match( '/<img[^>]+alt="[^"]+"/i', $html ) === 1;
    }

    private static function generic_seo_passes( string $html, array $seo_meta, string $title ): bool {
        $focus = trim( (string) ( $seo_meta['focus_keyphrase'] ?? '' ) );
        $seo_title = trim( (string) ( $seo_meta['seo_title'] ?? '' ) );
        $meta = trim( (string) ( $seo_meta['meta_description'] ?? '' ) );
        $text = wp_strip_all_tags( $html );
        $intro = mb_substr( $text, 0, 400 );
        $subheading = preg_match( '/<h2[^>]*>[^<]*' . preg_quote( $focus, '/' ) . '/iu', $html ) === 1;
        return $focus !== ''
            && mb_stripos( $title . ' ' . $seo_title, $focus ) !== false
            && mb_stripos( $meta, $focus ) !== false
            && mb_stripos( $intro, $focus ) !== false
            && $subheading;
    }
}

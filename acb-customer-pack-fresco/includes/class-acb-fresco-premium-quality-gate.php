<?php
/**
 * Deterministic premium-quality gate for Fresco commercial article packages.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Fresco_Premium_Quality_Gate {

    const GATE_VERSION = '2026-06-18-fresco-premium-gate-v1';

    public static function evaluate( string $html, array $seo_meta, array $options = array() ): array {
        $file = defined( 'ACB_PLUGIN_DIR' ) ? ACB_PLUGIN_DIR . 'includes/content/class-acb-premium-content-quality-gate.php' : '';
        if ( $file !== '' && is_readable( $file ) ) {
            require_once $file;
        }
        if ( class_exists( 'ACB_Premium_Content_Quality_Gate' ) ) {
            $contract = array(
                'language' => 'he',
                'domain'   => 'coffee',
                'direction'=> 'rtl',
                'min_word_count' => 800,
                'brand_profile' => array( 'wrapper_class' => 'fresco-guide-container' ),
                'allowed_urls' => array(
                    'product'  => 'https://fresco.cafe/product/',
                    'category' => 'https://fresco.cafe/product-category/',
                    'faq'      => 'https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/',
                    'shop'     => 'https://fresco.cafe/',
                    'contact'  => 'https://fresco.cafe/%d7%a6%d7%95%d7%a8-%d7%a7%d7%a9%d7%a8/',
                ),
                'required_components' => array( 'summary_box', 'toc', 'table', 'tip_box', 'faq', 'cta' ),
            );
            return ACB_Premium_Content_Quality_Gate::evaluate( $html, $seo_meta, $contract );
        }
        $checks   = array();
        $blocking = array();
        $flags    = array();
        $text     = trim( wp_strip_all_tags( $html ) );
        $sanitized_html = preg_replace( '/<style\b[^>]*>.*?<\/style>/is', '', $html );

        self::require_check( preg_match( '/<style>.*?\.fresco-guide-container.*?<\/style>/is', $html ) === 1, 'scoped_css', 'Missing scoped Fresco CSS.', $checks, $blocking );
        self::require_check( strpos( $html, 'class="fresco-guide-container"' ) !== false, 'branded_container', 'Missing branded outer container.', $checks, $blocking );
        self::require_check( strpos( $html, 'class="fresco-summary"' ) !== false, 'summary_box', 'Missing summary/direct-answer box.', $checks, $blocking );
        self::require_check( strpos( $html, 'class="fresco-toc"' ) !== false, 'toc', 'Missing TOC.', $checks, $blocking );
        self::require_check( preg_match( '/<table\b/i', $html ) === 1 || strpos( $html, 'comparison-table' ) !== false, 'table_block', 'Missing practical table/checklist.', $checks, $blocking );
        self::require_check( strpos( $html, 'class="fresco-tip"' ) !== false, 'tip_box', 'Missing tip/expert/warning box.', $checks, $blocking );
        self::require_check( strpos( $html, 'class="fresco-faq-card"' ) !== false, 'faq_cards', 'Missing FAQ cards.', $checks, $blocking );
        self::require_check( strpos( $html, 'class="fresco-cta"' ) !== false, 'cta_section', 'Missing CTA section.', $checks, $blocking );
        self::require_check( strpos( $html, 'class="fresco-button"' ) !== false, 'cta_buttons', 'Missing CTA buttons.', $checks, $blocking );
        self::require_check( preg_match( '/<img[^>]+alt="[^"]+"/i', $html ) === 1, 'image_alt', 'Missing image alt text.', $checks, $blocking );
        self::require_check( preg_match( '/<script\b/i', $html ) !== 1, 'no_script', 'Unsafe script tag present.', $checks, $blocking );
        self::require_check( stripos( $html, 'TODO' ) === false && stripos( $html, 'placeholder' ) === false && stripos( $html, 'lorem ipsum' ) === false, 'no_placeholders', 'Placeholder text present.', $checks, $blocking );

        preg_match_all( '/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1s );
        preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $h2s );
        $h1_values = self::clean_heading_values( $h1s[1] ?? array() );
        $h2_values = self::clean_heading_values( $h2s[1] ?? array() );

        self::require_check( count( $h1_values ) === 1, 'single_h1', 'Duplicate or missing H1.', $checks, $blocking );
        self::require_check( count( $h2_values ) === count( array_unique( $h2_values ) ), 'unique_h2', 'Duplicate H2 headings.', $checks, $blocking );
        self::require_check( self::valid_toc_anchors( $html ), 'toc_anchors', 'TOC anchors do not match section ids.', $checks, $blocking );

        $focus = trim( (string) ( $seo_meta['focus_keyphrase'] ?? '' ) );
        $seo   = class_exists( 'ACB_Yoast_SEO_Gate' )
            ? ACB_Yoast_SEO_Gate::evaluate( $sanitized_html, strip_tags( $h1_values[0] ?? '' ), $seo_meta )
            : array( 'passed' => true, 'blocking_issues' => array() );
        $checks[] = array( 'id' => 'seo_gate', 'passed' => ! empty( $seo['passed'] ) );
        if ( empty( $seo['passed'] ) ) {
            foreach ( (array) ( $seo['blocking_issues'] ?? array() ) as $issue ) {
                $blocking[] = $issue;
            }
        }

        self::require_check( self::has_direct_answer_near_top( $sanitized_html, $focus ), 'direct_answer', 'Direct answer missing near the top.', $checks, $blocking );
        self::require_check( count( self::extract_faq_questions( $html ) ) >= 3, 'faq_depth', 'FAQ must contain 3–5 useful questions.', $checks, $blocking );
        self::require_check( self::has_reader_promise( $html ), 'reader_promise', 'Missing benefit-led subtitle or reader promise.', $checks, $blocking );
        self::require_check( self::has_fresco_link( $html ), 'internal_fresco_link', 'Missing semantically relevant Fresco internal link.', $checks, $blocking );
        self::require_check( ! self::has_placeholder_links( $html ), 'no_placeholder_links', 'Placeholder or empty links present.', $checks, $blocking );
        self::require_check( ACB_Article_Pipeline_Config::count_words_html( $sanitized_html ) >= 800, 'word_count', 'Premium article is below the 800-word minimum.', $checks, $blocking );

        $weak_phrase_issues = self::detect_weak_hebrew_phrases( $text );
        $checks[] = array( 'id' => 'hebrew_weak_phrases', 'passed' => empty( $weak_phrase_issues ), 'count' => count( $weak_phrase_issues ) );
        if ( ! empty( $weak_phrase_issues ) ) {
            $blocking[] = 'Weak/generic Hebrew phrasing overload detected.';
        }

        if ( self::has_repeated_definition_intent( $h2_values ) ) {
            $checks[]  = array( 'id' => 'duplicate_definition_intent', 'passed' => false );
            $blocking[] = 'Repeated “מהו...” or duplicate definition-heavy section intent detected.';
        } else {
            $checks[] = array( 'id' => 'duplicate_definition_intent', 'passed' => true );
        }

        if ( self::has_transition_overload( $text ) ) {
            $checks[] = array( 'id' => 'transition_overload', 'passed' => false );
            $blocking[] = 'Mechanical transition overload detected.';
        } else {
            $checks[] = array( 'id' => 'transition_overload', 'passed' => true );
        }

        if ( self::has_long_paragraphs( $html ) ) {
            $checks[] = array( 'id' => 'paragraph_length', 'passed' => false );
            $flags[]  = 'One or more paragraphs are too long.';
        } else {
            $checks[] = array( 'id' => 'paragraph_length', 'passed' => true );
        }

        $expertise = self::coffee_expertise_evaluation( $text, $focus );
        $checks[] = array( 'id' => 'coffee_expertise', 'passed' => $expertise['passed'], 'matched_terms' => $expertise['matched_terms'] );
        if ( ! $expertise['passed'] ) {
            $blocking[] = 'Coffee expertise is too generic for this topic.';
        }

        $checks[] = array( 'id' => 'reader_experience', 'passed' => self::reader_experience_passes( $html ) );
        if ( ! self::reader_experience_passes( $html ) ) {
            $blocking[] = 'SEO-only article structure without premium reader journey/commercial asset packaging.';
        }

        return array(
            'gate_version'    => self::GATE_VERSION,
            'passed'          => empty( $blocking ),
            'status'          => empty( $blocking ) ? 'pass' : 'fail',
            'checks'          => $checks,
            'blocking_issues' => array_values( array_unique( $blocking ) ),
            'flags'           => $flags,
            'checked_at'      => gmdate( 'c' ),
        );
    }

    private static function require_check( bool $passed, string $id, string $message, array &$checks, array &$blocking ): void {
        $checks[] = array( 'id' => $id, 'passed' => $passed );
        if ( ! $passed ) {
            $blocking[] = $message;
        }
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

    private static function has_direct_answer_near_top( string $html, string $focus ): bool {
        $top = mb_substr( wp_strip_all_tags( $html ), 0, 500 );
        return mb_stripos( $top, 'תשובה קצרה' ) !== false
            && ( $focus === '' || mb_stripos( $top, $focus ) !== false );
    }

    private static function extract_faq_questions( string $html ): array {
        preg_match_all( '/<div class="fresco-faq-card"><h3>(.*?)<\/h3>/is', $html, $matches );
        return self::clean_heading_values( $matches[1] ?? array() );
    }

    private static function has_reader_promise( string $html ): bool {
        return strpos( $html, 'fresco-subtitle' ) !== false && strpos( $html, 'fresco-promise' ) !== false;
    }

    private static function has_fresco_link( string $html ): bool {
        preg_match_all( '/href="([^"]+)"/i', $html, $matches );
        foreach ( $matches[1] ?? array() as $url ) {
            if ( stripos( $url, 'fresco.cafe' ) !== false ) {
                return true;
            }
        }
        return false;
    }

    private static function has_placeholder_links( string $html ): bool {
        preg_match_all( '/href="([^"]+)"/i', $html, $matches );
        foreach ( $matches[1] ?? array() as $url ) {
            if ( $url === '#' || stripos( $url, 'example.com' ) !== false || trim( $url ) === '' ) {
                return true;
            }
        }
        return false;
    }

    private static function detect_weak_hebrew_phrases( string $text ): array {
        $phrases = array(
            'מגוון רחב',
            'חוויה ייחודית',
            'מתנה מושלמת',
            'לכל חובב קפה',
            'אל תחמיצו',
            'פתרון אידיאלי',
            'איכותי במיוחד',
        );
        $hits = array();
        foreach ( $phrases as $phrase ) {
            if ( mb_substr_count( $text, $phrase ) >= 2 ) {
                $hits[] = $phrase;
            }
        }
        return $hits;
    }

    private static function has_repeated_definition_intent( array $h2_values ): bool {
        $count = 0;
        foreach ( $h2_values as $heading ) {
            if ( preg_match( '/^מהו|^מה כול|^למי .* מתאים/u', $heading ) ) {
                $count++;
            }
        }
        return $count > 2;
    }

    private static function has_transition_overload( string $text ): bool {
        $transitions = array( 'בנוסף', 'כמו כן', 'ראשית', 'שנית', 'לבסוף' );
        $hits = 0;
        foreach ( $transitions as $transition ) {
            $hits += mb_substr_count( $text, $transition );
        }
        return $hits >= 5;
    }

    private static function has_long_paragraphs( string $html ): bool {
        preg_match_all( '/<p\b[^>]*>(.*?)<\/p>/is', $html, $paragraphs );
        foreach ( $paragraphs[1] ?? array() as $paragraph ) {
            if ( ACB_Article_Pipeline_Config::count_words_html( '<p>' . $paragraph . '</p>' ) > 120 ) {
                return true;
            }
        }
        return false;
    }

    private static function coffee_expertise_evaluation( string $text, string $focus ): array {
        $terms = array( 'ארומה', 'חומציות', 'גוף', 'סיומת', 'דרגת קלייה', 'שיטת חליטה', 'טריות', 'תערובת', 'תווים שוקולדיים', 'פירותיות', 'תווים פרחוניים', 'זמן מיצוי', 'יחס קפה-מים' );
        $matched = array();
        foreach ( $terms as $term ) {
            if ( mb_stripos( $text, $term ) !== false ) {
                $matched[] = $term;
            }
        }

        $required = mb_stripos( $focus, 'קפה' ) !== false;
        return array(
            'passed'        => ! $required || count( $matched ) >= 3,
            'matched_terms' => $matched,
        );
    }

    private static function reader_experience_passes( string $html ): bool {
        return strpos( $html, 'fresco-summary' ) !== false
            && strpos( $html, 'fresco-toc' ) !== false
            && strpos( $html, 'fresco-table-wrap' ) !== false
            && strpos( $html, 'fresco-tip' ) !== false
            && strpos( $html, 'fresco-faq-grid' ) !== false
            && strpos( $html, 'fresco-cta' ) !== false;
    }
}

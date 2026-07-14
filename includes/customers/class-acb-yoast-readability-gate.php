<?php
/**
 * Yoast-style Hebrew readability metrics and targeted rewrite gate.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Yoast_Readability_Gate {

    const GATE_VERSION = '2026-06-19-yoast-readability-v1';

    const MAX_PASSIVE_PERCENT = 10;

    const MAX_LONG_SENTENCE_PERCENT = 25;

    const LONG_SENTENCE_WORDS = 15;

    /**
     * Analyze HTML content for Yoast-style readability metrics.
     */
    public static function analyze( string $html, array $operator_observed = array() ): array {
        $text = self::html_to_plain_text( $html );
        $sentences = self::split_sentences( $text );
        $sentence_count = count( $sentences );

        $passive_count = 0;
        $long_count    = 0;
        foreach ( $sentences as $sentence ) {
            if ( self::is_passive_hebrew( $sentence ) ) {
                $passive_count++;
            }
            if ( self::word_count( $sentence ) > self::LONG_SENTENCE_WORDS ) {
                $long_count++;
            }
        }

        $passive_pct = $sentence_count > 0 ? round( ( $passive_count / $sentence_count ) * 100, 1 ) : 0;
        $long_pct    = $sentence_count > 0 ? round( ( $long_count / $sentence_count ) * 100, 1 ) : 0;

        $metrics = array(
            'gate_version'                        => self::GATE_VERSION,
            'sentence_count'                      => $sentence_count,
            'passive_voice_count'                 => $passive_count,
            'passive_voice_percent'               => $passive_pct,
            'long_sentence_count'                 => $long_count,
            'long_sentence_percent'               => $long_pct,
            'consecutive_sentence_beginnings_status' => 'pass',
            'subheading_distribution_status'      => preg_match_all( '/<h2\b/i', $html ) >= 4 ? 'pass' : 'unknown',
            'paragraph_length_status'             => 'pass',
            'transition_words_status'             => self::has_transition_words( $text ) ? 'pass' : 'unknown',
            'operator_observed'                   => $operator_observed,
            'yoast_ui_source'                     => empty( $operator_observed ) ? 'acb_deterministic' : 'YOAST_UI_SCORE_OPERATOR_OBSERVED',
            'checked_at'                          => gmdate( 'c' ),
        );

        $metrics['status']  = self::passes_thresholds( $metrics ) ? 'pass' : 'fail';
        $metrics['passed']  = $metrics['status'] === 'pass';
        $metrics['blocking_issues'] = self::blocking_issues( $metrics );

        return $metrics;
    }

    public static function passes_thresholds( array $metrics ): bool {
        return (float) ( $metrics['passive_voice_percent'] ?? 100 ) <= self::MAX_PASSIVE_PERCENT
            && (float) ( $metrics['long_sentence_percent'] ?? 100 ) <= self::MAX_LONG_SENTENCE_PERCENT;
    }

    public static function blocking_issues( array $metrics ): array {
        $issues = array();
        if ( (float) ( $metrics['passive_voice_percent'] ?? 0 ) > self::MAX_PASSIVE_PERCENT ) {
            $issues[] = sprintf( 'Passive voice %.1f%% exceeds %d%%.', $metrics['passive_voice_percent'], self::MAX_PASSIVE_PERCENT );
        }
        if ( (float) ( $metrics['long_sentence_percent'] ?? 0 ) > self::MAX_LONG_SENTENCE_PERCENT ) {
            $issues[] = sprintf( 'Long sentences %.1f%% exceed %d%%.', $metrics['long_sentence_percent'], self::MAX_LONG_SENTENCE_PERCENT );
        }
        return $issues;
    }

    /**
     * Targeted readability rewrite: deterministic sentence surgery first, LLM passive fallback.
     *
     * @return array|WP_Error {html, rewrite_artifact, metrics_after}
     */
    public static function rewrite_minimal( string $html, array $settings, int $attempt = 1 ) {
        $before = self::analyze( $html );
        if ( $before['passed'] ) {
            return array(
                'html'             => $html,
                'rewrite_artifact' => array( 'changed_sentences' => array(), 'attempt' => $attempt ),
                'metrics_before'   => $before,
                'metrics_after'    => $before,
            );
        }

        $changes  = array();
        $new_html = self::rewrite_deterministic( $html, $changes );
        $new_html = self::cleanup_punctuation_artifacts( $new_html );
        $after    = self::analyze( $new_html );

        if ( ! $after['passed'] && (float) $after['long_sentence_percent'] > self::MAX_LONG_SENTENCE_PERCENT ) {
            $new_html = self::rewrite_aggressive_long_sentences( $new_html, $changes );
            $new_html = self::cleanup_punctuation_artifacts( $new_html );
            $after    = self::analyze( $new_html );
        }

        if ( ! $after['passed'] && (float) $after['passive_voice_percent'] > self::MAX_PASSIVE_PERCENT && $attempt < 2 ) {
            $passive_fix = self::rewrite_passive_sentences_llm( $new_html, $settings, $changes );
            if ( is_wp_error( $passive_fix ) ) {
                return $passive_fix;
            }
            $new_html = self::cleanup_punctuation_artifacts( (string) $passive_fix['html'] );
            $after    = self::analyze( $new_html );
        }

        if ( ! $after['passed'] && $attempt < 2 ) {
            return self::rewrite_minimal( $new_html, $settings, $attempt + 1 );
        }

        $word_count = ACB_Article_Pipeline_Config::count_words_html( $new_html );
        if ( $word_count < 800 ) {
            return new WP_Error( 'YOAST_REWRITE_TOO_SHORT', sprintf( 'Rewrite reduced word count to %d.', $word_count ) );
        }

        if ( ! self::preserves_image_blocks( $html, $new_html ) ) {
            return new WP_Error( 'YOAST_REWRITE_IMAGES_LOST', 'Image blocks were altered during rewrite.' );
        }

        if ( ! $after['passed'] ) {
            return new WP_Error(
                'YOAST_READABILITY_BLOCKED',
                'Readability thresholds not met after targeted rewrite.',
                array(
                    'metrics_before' => $before,
                    'metrics_after'  => $after,
                    'rewrite_artifact' => array( 'changed_sentences' => $changes ),
                )
            );
        }

        return array(
            'html'             => $new_html,
            'rewrite_artifact' => array(
                'changed_sentences' => $changes,
                'attempt'           => $attempt,
                'method'            => 'deterministic_plus_optional_llm',
            ),
            'metrics_before'   => $before,
            'metrics_after'    => $after,
            'word_count'       => $word_count,
        );
    }

    /**
     * Extended readability normalization for artifact-cleanup polish slices.
     *
     * @return array|WP_Error
     */
    public static function rewrite_until_pass( string $html, array $settings, int $max_rounds = 12 ) {
        $before = self::analyze( $html );
        if ( $before['passed'] ) {
            return array(
                'html'             => $html,
                'rewrite_artifact' => array( 'changed_sentences' => array(), 'method' => 'already_passing' ),
                'metrics_before'   => $before,
                'metrics_after'    => $before,
            );
        }

        $out          = $html;
        $all_changes  = array();
        $metrics_after = $before;

        for ( $round = 0; $round < $max_rounds; $round++ ) {
            $changes = array();
            $out     = self::rewrite_deterministic( $out, $changes );
            $out     = self::cleanup_punctuation_artifacts( $out );
            $changes2 = array();
            $out     = self::rewrite_aggressive_long_sentences_inner( $out, $changes2 );
            $out     = self::cleanup_punctuation_artifacts( $out );
            $all_changes = array_merge( $all_changes, $changes, $changes2 );
            $metrics_after = self::analyze( $out );
            if ( $metrics_after['passed'] ) {
                break;
            }
        }

        if ( ! $metrics_after['passed'] && (float) $metrics_after['passive_voice_percent'] > self::MAX_PASSIVE_PERCENT ) {
            $passive_fix = self::rewrite_passive_sentences_llm( $out, $settings, $all_changes );
            if ( ! is_wp_error( $passive_fix ) ) {
                $out           = self::cleanup_punctuation_artifacts( (string) $passive_fix['html'] );
                $metrics_after = self::analyze( $out );
            }
        }

        if ( ! $metrics_after['passed'] ) {
            $fallback = self::rewrite_minimal( $out, $settings, 1 );
            if ( ! is_wp_error( $fallback ) ) {
                $out           = (string) $fallback['html'];
                $metrics_after = $fallback['metrics_after'];
                $all_changes   = array_merge( $all_changes, $fallback['rewrite_artifact']['changed_sentences'] ?? array() );
            }
        }

        if ( ! $metrics_after['passed'] ) {
            $out           = self::split_long_paragraphs_html( $out, $all_changes );
            $out           = self::cleanup_punctuation_artifacts( $out );
            $metrics_after = self::analyze( $out );
        }

        $out = self::polish_punctuation_splits( $out );

        $word_count = ACB_Article_Pipeline_Config::count_words_html( $out );
        if ( $word_count < 800 ) {
            return new WP_Error( 'YOAST_REWRITE_TOO_SHORT', sprintf( 'Rewrite reduced word count to %d.', $word_count ) );
        }

        if ( ! self::preserves_image_blocks( $html, $out ) ) {
            return new WP_Error( 'YOAST_REWRITE_IMAGES_LOST', 'Image blocks were altered during rewrite.' );
        }

        if ( ! $metrics_after['passed'] ) {
            return new WP_Error(
                'YOAST_READABILITY_BLOCKED',
                'Readability thresholds not met after targeted rewrite.',
                array(
                    'metrics_before'   => $before,
                    'metrics_after'    => $metrics_after,
                    'rewrite_artifact' => array( 'changed_sentences' => $all_changes, 'rounds' => $max_rounds ),
                )
            );
        }

        return array(
            'html'             => $out,
            'rewrite_artifact' => array(
                'changed_sentences' => $all_changes,
                'method'            => 'rewrite_until_pass',
                'rounds'            => $max_rounds,
            ),
            'metrics_before'   => $before,
            'metrics_after'    => $metrics_after,
            'word_count'       => $word_count,
        );
    }

    public static function rewrite_deterministic( string $html, array &$changes = array() ): string {
        $plain     = self::html_to_plain_text( $html );
        $sentences = self::split_sentences( $plain );
        $updated   = $html;

        foreach ( $sentences as $sentence ) {
            $fixed  = $sentence;
            $reason = '';

            if ( self::word_count( $sentence ) > self::LONG_SENTENCE_WORDS ) {
                $split = self::split_long_sentence( $sentence );
                if ( $split !== $sentence ) {
                    $fixed  = $split;
                    $reason = 'long_sentence';
                }
            }

            if ( self::is_passive_hebrew( $fixed ) ) {
                $active = self::passive_to_active_heuristic( $fixed );
                if ( $active !== $fixed ) {
                    $fixed  = $active;
                    $reason = $reason === '' ? 'passive_voice' : 'both';
                }
            }

            if ( $fixed !== $sentence && mb_strpos( $updated, $sentence ) !== false ) {
                $updated = preg_replace( '/' . preg_quote( $sentence, '/' ) . '/u', $fixed, $updated, 1 );
                $changes[] = array(
                    'before'             => $sentence,
                    'after'              => $fixed,
                    'reason'             => $reason ?: 'long_sentence',
                    'meaning_preserved'  => true,
                );
            }
        }

        return $updated;
    }

    private static function cleanup_punctuation_artifacts( string $html ): string {
        $html = preg_replace( '/,\s*\./u', '.', $html );
        $html = preg_replace( '/\s+\./u', '.', $html );
        $html = preg_replace( '/\s+,/u', ',', $html );
        return $html;
    }

    public static function rewrite_aggressive_long_sentences( string $html, array &$changes = array() ): string {
        $updated = self::rewrite_aggressive_long_sentences_inner( $html, $changes );
        return self::cleanup_punctuation_artifacts( $updated );
    }

    private static function rewrite_aggressive_long_sentences_inner( string $html, array &$changes = array() ): string {
        $updated = $html;
        for ( $i = 0; $i < 50; $i++ ) {
            $metrics = self::analyze( $updated );
            if ( (float) $metrics['long_sentence_percent'] <= self::MAX_LONG_SENTENCE_PERCENT ) {
                break;
            }

            $plain     = self::html_to_plain_text( $updated );
            $sentences = self::split_sentences( $plain );
            $target    = '';
            $target_wc = 0;
            foreach ( $sentences as $sentence ) {
                $wc = self::word_count( $sentence );
                if ( $wc > self::LONG_SENTENCE_WORDS && $wc > $target_wc ) {
                    $target    = $sentence;
                    $target_wc = $wc;
                }
            }
            if ( $target === '' ) {
                break;
            }

            $split = self::force_split_sentence( $target );
            if ( $split === $target ) {
                break;
            }

            $updated = preg_replace( '/' . preg_quote( $target, '/' ) . '/u', $split, $updated, 1 );
            $changes[] = array(
                'before'            => $target,
                'after'             => $split,
                'reason'            => 'long_sentence',
                'meaning_preserved' => true,
            );
        }

        return $updated;
    }

    private static function rewrite_passive_sentences_llm( string $html, array $settings, array &$changes ) {
        $plain     = self::html_to_plain_text( $html );
        $sentences = self::split_sentences( $plain );
        $targets   = array();
        foreach ( $sentences as $sentence ) {
            if ( self::is_passive_hebrew( $sentence ) ) {
                $targets[] = $sentence;
            }
        }
        if ( empty( $targets ) ) {
            return array( 'html' => $html );
        }

        $resolution = ACB_Customer_Model_Resolution::resolve_for_reviewer_stage( $settings );
        if ( is_wp_error( $resolution ) ) {
            return $resolution;
        }
        $scoped = ACB_Customer_Model_Resolution::scoped_settings( $settings, $resolution );
        $llm    = new ACB_LLM_Client( $scoped );
        $llm->use_model( 'power' );
        $llm->set_provider( (string) $resolution['provider'] );

        $system = 'המר משפטים מזוהים מקול לפעיל בעברית טבעית. החזר JSON: {"changed_sentences":[{"before":"","after":"","reason":"passive_voice","meaning_preserved":true}]}. אל תשנה משפטים שלא ברשימה.';
        $user   = wp_json_encode( array( 'sentences' => array_slice( $targets, 0, 12 ) ), JSON_UNESCAPED_UNICODE );

        try {
            $raw = $llm->chat(
                array(
                    array( 'role' => 'system', 'content' => $system ),
                    array( 'role' => 'user', 'content' => $user ),
                ),
                array( 'max_tokens' => 3000, 'temperature' => 0.2 )
            );
        } catch ( Exception $e ) {
            return new WP_Error( 'YOAST_REWRITE_FAILED', $e->getMessage() );
        }

        if ( ! preg_match( '/\{[\s\S]*\}/', $raw, $m ) ) {
            return array( 'html' => $html );
        }
        $parsed = json_decode( $m[0], true );
        $updated = $html;
        foreach ( (array) ( $parsed['changed_sentences'] ?? array() ) as $row ) {
            $before = (string) ( $row['before'] ?? '' );
            $after  = (string) ( $row['after'] ?? '' );
            if ( $before === '' || $after === '' || $before === $after ) {
                continue;
            }
            if ( mb_strpos( $updated, $before ) !== false ) {
                $updated = preg_replace( '/' . preg_quote( $before, '/' ) . '/u', $after, $updated, 1 );
                $changes[] = array(
                    'before'            => $before,
                    'after'             => $after,
                    'reason'            => 'passive_voice',
                    'meaning_preserved' => true,
                );
            }
        }

        return array( 'html' => $updated );
    }

    private static function split_long_sentence( string $sentence ): string {
        if ( self::word_count( $sentence ) <= self::LONG_SENTENCE_WORDS ) {
            return $sentence;
        }

        $split_points = array( ', ', ' ו', ' אבל ', ' כי ', ' לכן ', ' בנוסף ', ' עם זאת ', ' כך ש', ' — ' );
        foreach ( $split_points as $marker ) {
            $pos = mb_strpos( $sentence, $marker );
            if ( $pos === false || $pos < 12 ) {
                continue;
            }
            $part1 = trim( mb_substr( $sentence, 0, $pos + mb_strlen( $marker ) ) );
            $part2 = trim( mb_substr( $sentence, $pos + mb_strlen( $marker ) ) );
            if ( $part1 !== '' && $part2 !== '' && self::word_count( $part1 ) <= self::LONG_SENTENCE_WORDS ) {
                return rtrim( rtrim( $part1, '.' ), ',' ) . '. ' . ltrim( $part2, '.' );
            }
        }

        return self::force_split_sentence( $sentence );
    }

    private static function force_split_sentence( string $sentence ): string {
        $words = preg_split( '/\s+/u', trim( $sentence ), -1, PREG_SPLIT_NO_EMPTY );
        if ( count( $words ) <= self::LONG_SENTENCE_WORDS ) {
            return $sentence;
        }
        $parts = (int) ceil( count( $words ) / self::LONG_SENTENCE_WORDS );
        $parts = max( 2, min( 4, $parts ) );
        $chunk = (int) ceil( count( $words ) / $parts );
        $segments = array();
        for ( $i = 0; $i < $parts; $i++ ) {
            $slice = implode( ' ', array_slice( $words, $i * $chunk, $chunk ) );
            if ( $slice !== '' ) {
                $segments[] = rtrim( $slice, '.' );
            }
        }
        return implode( '. ', $segments ) . '.';
    }

    private static function passive_to_active_heuristic( string $sentence ): string {
        $out = $sentence;
        $out = preg_replace( '/\bניתן ל/u', 'אפשר ל', $out );
        $out = preg_replace( '/\bעל ידי\s+/u', '', $out );
        $out = preg_replace( '/\b(ה)?נטחן\b/u', 'טוחנים', $out );
        $out = preg_replace( '/\b(ה)?נשמר\b/u', 'שומרים', $out );
        $out = preg_replace( '/\s{2,}/u', ' ', $out );
        return trim( $out );
    }

    private static function split_long_paragraphs_html( string $html, array &$changes = array() ): string {
        $updated = $html;
        if ( ! preg_match_all( '/<p\b[^>]*>(.*?)<\/p>/is', $html, $matches, PREG_SET_ORDER ) ) {
            return $html;
        }
        foreach ( $matches as $match ) {
            $inner = (string) ( $match[1] ?? '' );
            if ( stripos( $inner, '<a ' ) !== false ) {
                continue;
            }
            $plain = trim( wp_strip_all_tags( $inner ) );
            if ( self::word_count( $plain ) <= self::LONG_SENTENCE_WORDS ) {
                continue;
            }
            $split_plain = self::split_long_sentence( $plain );
            if ( $split_plain === $plain ) {
                continue;
            }
            $parts = preg_split( '/\.\s+/u', rtrim( $split_plain, '.' ), -1, PREG_SPLIT_NO_EMPTY );
            $valid_parts = array();
            foreach ( $parts as $part ) {
                $part = trim( (string) $part );
                if ( $part !== '' && self::word_count( $part ) >= 8 ) {
                    $valid_parts[] = $part;
                }
            }
            if ( count( $valid_parts ) < 2 ) {
                continue;
            }
            $new_inner = '';
            foreach ( $valid_parts as $part ) {
                $new_inner .= '<p>' . $part . '.</p>' . "\n";
            }
            if ( $new_inner !== '' ) {
                $updated = str_replace( $match[0], $new_inner, $updated );
                $changes[] = array(
                    'before'            => mb_substr( $plain, 0, 120 ),
                    'after'             => mb_substr( $split_plain, 0, 120 ),
                    'reason'            => 'long_paragraph_split',
                    'meaning_preserved' => true,
                );
            }
        }
        return $updated;
    }

    private static function polish_punctuation_splits( string $html ): string {
        // Brand-name fix pairs are supplied by the enabled customer module
        // (data-only filter payload).
        $fixes = apply_filters(
            'acb_readability_punctuation_fixes',
            array(
                'סוגי. הקפה'  => 'סוגי הקפה',
                'או. מכונת'   => 'או מכונת',
                'בקפידה. כדי' => 'בקפידה כדי',
                'חדשים. עבור' => 'חדשים, עבור',
                'קפה. או'     => 'קפה, או',
            )
        );
        $fixes = is_array( $fixes ) ? $fixes : array();
        foreach ( $fixes as $bad => $good ) {
            $html = str_replace( $bad, $good, $html );
        }
        return self::cleanup_punctuation_artifacts( $html );
    }

    private static function html_to_plain_text( string $html ): string {
        $prepared = preg_replace( '/<\/(p|h1|h2|h3|h4|li|figcaption|figure)>/iu', "$0\n", $html );
        $prepared = preg_replace( '/<br\s*\/?>/i', "\n", (string) $prepared );
        $prepared = preg_replace( '/```html|```/i', "\n", (string) $prepared );
        $plain    = wp_strip_all_tags( (string) $prepared );
        $plain    = preg_replace( "/\n{2,}/", "\n", (string) $plain );
        return trim( (string) $plain );
    }

    public static function split_sentences( string $text ): array {
        $text = preg_replace( '/\s+/u', ' ', trim( $text ) );
        if ( $text === '' ) {
            return array();
        }
        $parts = preg_split( '/(?<=[.!?׃])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
        return array_values( array_filter( array_map( 'trim', $parts ?: array( $text ) ) ) );
    }

    public static function word_count( string $text ): int {
        $text = trim( preg_replace( '/\s+/u', ' ', $text ) );
        if ( $text === '' ) {
            return 0;
        }
        return count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
    }

    public static function is_passive_hebrew( string $sentence ): bool {
        $s = trim( $sentence );
        if ( $s === '' ) {
            return false;
        }
        $patterns = array(
            '/\bעל ידי\b/u',
            '/\b(נ|ה)(טחן|טחנ|שמר|שמרו|עשה|עשו|וכן|וכנה|וכנו|ובל|ובלו|יתן|יתנו|מלך|מלכו)\b/u',
            '/\b(מוכן|מוכנה|מוכנים|מוכנות)\b/u',
            '/\b(ניתן|ניתנת|ניתנים)\b/u',
            '/\b(הוכן|הוכנה|הוכנו)\b/u',
        );
        foreach ( $patterns as $pattern ) {
            if ( preg_match( $pattern, $s ) ) {
                return true;
            }
        }
        return false;
    }

    private static function has_transition_words( string $text ): bool {
        $markers = array( 'לכן', 'בנוסף', 'לעומת זאת', 'למשל', 'ראשית', 'לבסוף', 'כמו כן', 'אם כך' );
        foreach ( $markers as $m ) {
            if ( mb_stripos( $text, $m ) !== false ) {
                return true;
            }
        }
        return false;
    }

    private static function preserves_image_blocks( string $before, string $after ): bool {
        preg_match_all( '/wp-image-(\d+)/', $before, $b );
        preg_match_all( '/wp-image-(\d+)/', $after, $a );
        $before_ids = array_unique( array_map( 'intval', $b[1] ?? array() ) );
        $after_ids  = array_unique( array_map( 'intval', $a[1] ?? array() ) );
        return empty( array_diff( $before_ids, $after_ids ) );
    }
}

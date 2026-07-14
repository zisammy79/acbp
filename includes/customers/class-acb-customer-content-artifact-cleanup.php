<?php
/**
 * Minimal content artifact scan and cleanup for client-review polish.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Content_Artifact_Cleanup {

    const SCAN_VERSION = '2026-06-19-m11-artifact-cleanup-v2';

    /**
     * Explicit bad fragments produced by prior readability sentence
     * splitting. Brand-name fragments are supplied by the enabled customer
     * module (data-only filter payload).
     *
     * @return array<int,string>
     */
    private static function known_bad_splits(): array {
        $splits = apply_filters(
            'acb_artifact_bad_splits',
            array(
                'סוגי. הקפה',
                'או. מכונת',
                'פרנץ\' פרס או. מכונת',
                'קפה. או',
                'בקפידה. כדי',
                'חדשים. עבור',
                'סוגי. הקפה האהובים',
            )
        );
        return is_array( $splits ) ? array_values( $splits ) : array();
    }

    /**
     * Tag-tolerant regex handling for specific splits (bad fragment =>
     * array{pattern,replacement}); supplied by the enabled customer module.
     *
     * @return array<string,array{pattern:string,replacement:string}>
     */
    private static function regex_splits(): array {
        $map = apply_filters( 'acb_artifact_regex_splits', array() );
        return is_array( $map ) ? $map : array();
    }

    /**
     * Scan raw HTML and plain text for visible artifacts.
     *
     * @return array{passed:bool,status:string,findings:array,artifact_count:int}
     */
    public static function scan( string $html ): array {
        $plain    = self::normalize_plain_text( $html );
        $findings = array();

        if ( preg_match( '/```html/i', $html ) ) {
            $findings[] = array( 'type' => 'code_fence_html', 'severity' => 'blocking' );
        }
        if ( preg_match( '/```/', $html ) ) {
            $findings[] = array( 'type' => 'code_fence', 'severity' => 'blocking' );
        }
        if ( preg_match( '/`/', $html ) ) {
            $findings[] = array( 'type' => 'stray_backtick', 'severity' => 'blocking' );
        }
        if ( preg_match( '/<!--\s*-->/', $html ) ) {
            $findings[] = array( 'type' => 'empty_html_comment', 'severity' => 'blocking' );
        }
        if ( preg_match( '/,\s*\./u', $html ) || preg_match( '/\.\s*\./u', $plain ) ) {
            $findings[] = array( 'type' => 'doubled_punctuation', 'severity' => 'blocking' );
        }

        foreach ( self::known_bad_splits() as $bad ) {
            if ( self::html_contains_bad_split( $html, $bad ) ) {
                $findings[] = array(
                    'type'     => 'sentence_split_artifact',
                    'severity' => 'blocking',
                    'sample'   => $bad,
                );
            }
        }

        if ( preg_match( '/\b```\b|\b```html\b/i', $plain ) ) {
            $findings[] = array( 'type' => 'tool_remnant', 'severity' => 'blocking' );
        }

        $dup_h2 = self::duplicate_headings( $html );
        if ( ! empty( $dup_h2 ) ) {
            $findings[] = array( 'type' => 'duplicated_heading', 'severity' => 'warning', 'headings' => $dup_h2 );
        }

        $blocking = array_filter(
            $findings,
            static function ( $f ) {
                return ( $f['severity'] ?? '' ) === 'blocking';
            }
        );

        return array(
            'scan_version'   => self::SCAN_VERSION,
            'passed'         => empty( $blocking ),
            'status'         => empty( $blocking ) ? 'clean' : 'artifacts_present',
            'findings'       => $findings,
            'artifact_count' => count( $blocking ),
            'checked_at'     => gmdate( 'c' ),
        );
    }

    /**
     * Minimal artifact cleanup preserving meaning, images, and links.
     *
     * @param array<int,array<string,mixed>> $changed_fragments
     */
    public static function clean( string $html, ?array &$changed_fragments = null ): string {
        if ( $changed_fragments === null ) {
            $changed_fragments = array();
        }
        $before = $html;
        $out    = $html;

        if ( preg_match( '/```html/i', $out ) ) {
            $next = preg_replace( '/```html\s*/i', '', $out );
            if ( is_string( $next ) && $next !== $out ) {
                $changed_fragments[] = array(
                    'before'             => substr( $out, 0, 120 ),
                    'after'              => substr( $next, 0, 120 ),
                    'reason'             => 'code_fence',
                    'meaning_preserved'  => true,
                );
                $out = $next;
            }
        }

        if ( preg_match( '/```/', $out ) ) {
            $next = preg_replace( '/\s*```\s*/', "\n", $out );
            if ( is_string( $next ) && $next !== $out ) {
                $changed_fragments[] = array(
                    'before'             => '```',
                    'after'              => '',
                    'reason'             => 'code_fence',
                    'meaning_preserved'  => true,
                );
                $out = $next;
            }
        }

        if ( preg_match( '/`/', $out ) ) {
            $next = str_replace( '`', '', $out );
            if ( $next !== $out ) {
                $changed_fragments[] = array(
                    'before'             => '`',
                    'after'              => '',
                    'reason'             => 'markdown_leftover',
                    'meaning_preserved'  => true,
                );
                $out = $next;
            }
        }

        // Brand-name fix pairs are supplied by the enabled customer module
        // (data-only filter payload).
        $split_fixes = apply_filters(
            'acb_artifact_split_fixes',
            array(
                'סוגי. הקפה'           => 'סוגי הקפה',
                'או. מכונת'            => 'או מכונת',
                'פרנץ\' פרס או. מכונת' => 'פרנץ\' פרס או מכונת',
                'קפה. או'              => 'קפה, או',
                'בקפידה. כדי'          => 'בקפידה כדי',
                'חדשים. עבור'          => 'חדשים, עבור',
                'סוגי. הקפה האהובים'   => 'סוגי הקפה האהובים',
            )
        );
        $split_fixes = is_array( $split_fixes ) ? $split_fixes : array();
        foreach ( $split_fixes as $bad => $good ) {
            if ( self::html_contains_bad_split( $out, $bad ) ) {
                $changed_fragments[] = array(
                    'before'             => $bad,
                    'after'              => $good,
                    'reason'             => 'punctuation',
                    'meaning_preserved'  => true,
                );
                $out = self::apply_bad_split_fix( $out, $bad, $good );
            }
        }

        $next = self::cleanup_punctuation( $out );
        if ( $next !== $out ) {
            $changed_fragments[] = array(
                'before'             => 'punctuation_noise',
                'after'              => 'normalized',
                'reason'             => 'punctuation',
                'meaning_preserved'  => true,
            );
            $out = $next;
        }

        $out = preg_replace( "/\n{3,}/", "\n\n", $out );
        $out = trim( $out );
        $out = self::repair_orphan_paragraphs( $out );

        if ( $out !== $before && empty( $changed_fragments ) ) {
            $changed_fragments[] = array(
                'before'             => substr( $before, 0, 80 ),
                'after'              => substr( $out, 0, 80 ),
                'reason'             => 'html_artifact',
                'meaning_preserved'  => true,
            );
        }

        return $out;
    }

    public static function cleanup_punctuation( string $html ): string {
        $html = preg_replace( '/,\s*\./u', '.', $html );
        $html = preg_replace( '/\s+\./u', '.', $html );
        $html = preg_replace( '/\s+,/u', ',', $html );
        $html = preg_replace( '/\.\s*\./u', '.', $html );
        return is_string( $html ) ? $html : '';
    }

    private static function normalize_plain_text( string $html ): string {
        $plain = wp_strip_all_tags( $html );
        $plain = html_entity_decode( $plain, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $plain = preg_replace( '/\s+/u', ' ', (string) $plain );
        return trim( (string) $plain );
    }

    private static function html_contains_bad_split( string $html, string $bad ): bool {
        if ( strpos( $html, $bad ) !== false ) {
            return true;
        }
        $regex = self::regex_splits()[ $bad ] ?? null;
        if ( is_array( $regex ) && ! empty( $regex['pattern'] ) ) {
            return (bool) preg_match( (string) $regex['pattern'], $html );
        }
        $plain = self::normalize_plain_text( $html );
        return strpos( $plain, $bad ) !== false;
    }

    private static function apply_bad_split_fix( string $html, string $bad, string $good ): string {
        if ( strpos( $html, $bad ) !== false ) {
            return str_replace( $bad, $good, $html );
        }
        $regex = self::regex_splits()[ $bad ] ?? null;
        if ( is_array( $regex ) && ! empty( $regex['pattern'] ) ) {
            $fixed = preg_replace( (string) $regex['pattern'], (string) ( $regex['replacement'] ?? $good ), $html );
            return is_string( $fixed ) ? $fixed : $html;
        }
        return str_replace( $bad, $good, $html );
    }

    /**
     * @return array<int,string>
     */
    private static function duplicate_headings( string $html ): array {
        preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $matches );
        $seen = array();
        $dups = array();
        foreach ( (array) ( $matches[1] ?? array() ) as $heading ) {
            $text = trim( wp_strip_all_tags( (string) $heading ) );
            if ( $text === '' ) {
                continue;
            }
            if ( isset( $seen[ $text ] ) ) {
                $dups[] = $text;
            }
            $seen[ $text ] = true;
        }
        return array_values( array_unique( $dups ) );
    }

    public static function repair_orphan_paragraphs( string $html ): string {
        if ( ! preg_match_all( '/<p\b[^>]*>(.*?)<\/p>/is', $html, $matches, PREG_SET_ORDER ) ) {
            return $html;
        }
        foreach ( $matches as $match ) {
            $inner = trim( wp_strip_all_tags( (string) ( $match[1] ?? '' ) ) );
            if ( $inner === '' ) {
                continue;
            }
            if ( ACB_Article_Pipeline_Config::count_words_html( $inner ) <= 3 && preg_match( '/[.!?]$/u', $inner ) ) {
                $html = str_replace( $match[0], '', $html );
            }
        }
        $normalized = preg_replace( "/\n{3,}/", "\n\n", $html );
        return is_string( $normalized ) ? $normalized : $html;
    }

    public static function preserves_image_blocks( string $before, string $after ): bool {
        preg_match_all( '/<figure\b[^>]*>.*?<\/figure>/is', $before, $b );
        preg_match_all( '/<figure\b[^>]*>.*?<\/figure>/is', $after, $a );
        preg_match_all( '/wp-image-(\d+)/', $before, $bm );
        preg_match_all( '/wp-image-(\d+)/', $after, $am );
        $before_ids = array_map( 'intval', (array) ( $bm[1] ?? array() ) );
        $after_ids  = array_map( 'intval', (array) ( $am[1] ?? array() ) );
        sort( $before_ids );
        sort( $after_ids );
        return $before_ids === $after_ids && count( $b[0] ?? array() ) === count( $a[0] ?? array() );
    }

    public static function preserves_customer_links( string $before, string $after ): bool {
        $before_links = self::pinned_hrefs( $before );
        $after_links  = self::pinned_hrefs( $after );
        sort( $before_links );
        sort( $after_links );
        return $before_links === $after_links;
    }

    /**
     * Unique href targets whose URL mentions a configured pinned host.
     *
     * @return array<int,string>
     */
    private static function pinned_hrefs( string $html ): array {
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
        $links = array();
        foreach ( (array) ( $matches[1] ?? array() ) as $url ) {
            if ( ACB_Customer_Site_Guard::contains_pinned_host( (string) $url ) ) {
                $links[] = (string) $url;
            }
        }
        return array_values( array_unique( $links ) );
    }
}

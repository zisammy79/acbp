<?php
/**
 * Detect and fix duplicate H2 headings in customer article HTML.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Duplicate_H2_Guard {

    const VERSION = '2026-06-19-duplicate-h2-v1';

    /**
     * @return array{passed:bool,headings:array<int,string>,duplicates:array<int,string>,exact_duplicates:array<int,string>}
     */
    public static function scan( string $html ): array {
        preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $matches );
        $headings = array();
        foreach ( (array) ( $matches[1] ?? array() ) as $heading ) {
            $text = trim( wp_strip_all_tags( (string) $heading ) );
            if ( $text !== '' ) {
                $headings[] = $text;
            }
        }

        $counts = array_count_values( $headings );
        $exact_duplicates = array();
        foreach ( $counts as $heading => $count ) {
            if ( $count > 1 ) {
                $exact_duplicates[] = (string) $heading;
            }
        }

        $normalized = array();
        foreach ( $headings as $heading ) {
            $key = self::normalize_heading( $heading );
            $normalized[ $key ] = ( $normalized[ $key ] ?? 0 ) + 1;
        }
        $duplicates = array();
        foreach ( $normalized as $key => $count ) {
            if ( $count > 1 && $key !== '' ) {
                $duplicates[] = $key;
            }
        }

        return array(
            'passed'           => empty( $exact_duplicates ),
            'headings'         => $headings,
            'duplicates'       => $duplicates,
            'exact_duplicates' => $exact_duplicates,
        );
    }

    public static function normalize_heading( string $heading ): string {
        $text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $heading ) ) );
        return mb_strtolower( $text );
    }
}

class ACB_Customer_M11_Duplicate_H2_Fix {

    const TARGET_HEADING = 'מהו מארז טעימות קפה';

    const REPLACEMENT_HEADING = 'איך להשתמש במארז טעימות כדי לבחור נכון';

    /**
     * Rename the redundant exact H2 when a similar earlier heading already exists.
     *
     * @return array{html:string,changed:bool,duplicate_found:bool,heading_changed:string,from:string,to:string}
     */
    public static function apply( string $html, array $headings = array() ): array {
        if ( empty( $headings ) ) {
            $headings = ACB_Customer_Duplicate_H2_Guard::scan( $html )['headings'] ?? array();
        }

        $needle      = '<h2>' . self::TARGET_HEADING . '</h2>';
        $replacement = '<h2>' . self::REPLACEMENT_HEADING . '</h2>';
        $has_exact   = strpos( $html, $needle ) !== false;
        $has_similar = self::has_similar_pair( $headings );

        if ( ! $has_exact || ! $has_similar ) {
            return array(
                'html'            => $html,
                'changed'         => false,
                'duplicate_found' => $has_similar || ! empty( ACB_Customer_Duplicate_H2_Guard::scan( $html )['exact_duplicates'] ),
                'heading_changed' => '',
                'from'            => self::TARGET_HEADING,
                'to'              => '',
            );
        }

        $html = str_replace( $needle, $replacement, $html );

        return array(
            'html'            => $html,
            'changed'         => true,
            'duplicate_found' => true,
            'heading_changed' => self::REPLACEMENT_HEADING,
            'from'            => self::TARGET_HEADING,
            'to'              => self::REPLACEMENT_HEADING,
        );
    }

    /**
     * @param array<int,string> $headings
     */
    public static function has_similar_pair( array $headings ): bool {
        $target = ACB_Customer_Duplicate_H2_Guard::normalize_heading( self::TARGET_HEADING );
        $exact  = false;
        $prefix = false;
        foreach ( $headings as $heading ) {
            $normalized = ACB_Customer_Duplicate_H2_Guard::normalize_heading( $heading );
            if ( $normalized === $target ) {
                $exact = true;
            }
            if ( $normalized !== $target && str_starts_with( $normalized, $target ) ) {
                $prefix = true;
            }
        }
        return $exact && $prefix;
    }
}

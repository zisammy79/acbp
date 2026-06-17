<?php
/**
 * Hebrew editorial validation stage.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Hebrew_Editorial_Agent extends ACB_Base_Agent {

    public function get_name(): string {
        return 'Hebrew Editorial';
    }

    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $html = (string) ( $state->generated_article_html ?? '' );
        if ( $html === '' ) {
            throw new Exception( 'No article HTML available for Hebrew editorial review.' );
        }

        $result = self::evaluate_hebrew_html( $html );
        $state->hebrew_editorial_result = $result;

        if ( ! $result['passed'] ) {
            throw new Exception( 'Hebrew editorial review failed: ' . implode( '; ', $result['errors'] ) );
        }

        if ( ! empty( $result['edited_html'] ) && $result['edited_html'] !== $html ) {
            $state->generated_article_html = $result['edited_html'];
        }

        return $state;
    }

    /**
     * Deterministic Hebrew editorial checks without translation fallback.
     */
    public static function evaluate_hebrew_html( string $html ): array {
        $errors  = array();
        $text    = wp_strip_all_tags( $html );
        $hebrew  = preg_match_all( '/[\x{0590}-\x{05FF}]/u', $text, $m );
        $latin   = preg_match_all( '/[A-Za-z]{4,}/', $text, $m2 );
        $total   = max( 1, mb_strlen( $text ) );
        $hebrew_ratio = $hebrew / $total;

        if ( $hebrew_ratio < 0.35 ) {
            $errors[] = 'Content does not appear to be native Hebrew (low Hebrew character ratio).';
        }

        if ( preg_match( '/\b(the|and|with|for|this|that|which)\b/i', $text ) ) {
            $errors[] = 'English function words detected; native Hebrew drafting required.';
        }

        if ( preg_match( '/(\bתרגום\b|\bמתורגם\b|Google Translate|machine translation)/iu', $text ) ) {
            $errors[] = 'Translation-route markers detected.';
        }

        $phrase_count = substr_count( $text, 'מארז טעימות' );
        if ( $phrase_count > 25 ) {
            $errors[] = 'Excessive keyword repetition detected.';
        }

        if ( ! preg_match( '/<h1\b/i', $html ) ) {
            $errors[] = 'Missing H1 heading.';
        }

        return array(
            'passed'      => empty( $errors ),
            'errors'      => $errors,
            'hebrew_ratio'=> round( $hebrew_ratio, 3 ),
            'edited_html' => $html,
            'reviewed_at' => gmdate( 'c' ),
        );
    }
}

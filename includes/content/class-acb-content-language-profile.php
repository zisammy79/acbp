<?php
/**
 * Language profiles for universal premium content generation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Content_Language_Profile {

    public static function resolve( string $language ): array {
        $language = strtolower( trim( $language ) );
        return match ( $language ) {
            'he', 'hebrew' => self::hebrew(),
            'en', 'english' => self::english(),
            default => self::generic( $language ),
        };
    }

    private static function hebrew(): array {
        return array(
            'code'                 => 'he',
            'label'                => 'Hebrew',
            'direction'            => 'rtl',
            'native_style'         => 'native Israeli Hebrew, warm and credible',
            'weak_phrases'         => array( 'מגוון רחב', 'חוויה ייחודית', 'מתנה מושלמת', 'לכל חובב', 'אל תחמיצו', 'פתרון אידיאלי', 'איכותי במיוחד' ),
            'transition_words'     => array( 'בנוסף', 'כמו כן', 'ראשית', 'שנית', 'לבסוף' ),
            'definition_patterns'  => array( '/^מהו/u', '/^מה כול/u', '/^למי .* מתאים/u' ),
            'needs_rtl_shell'      => true,
            'cta_style'            => 'specific, helpful, non-pushy Hebrew CTA',
            'focus_intro_hint'     => 'תשובה קצרה',
        );
    }

    private static function english(): array {
        return array(
            'code'                 => 'en',
            'label'                => 'English',
            'direction'            => 'ltr',
            'native_style'         => 'native editorial English, direct and credible',
            'weak_phrases'         => array( 'wide range', 'unique experience', 'perfect solution', 'don’t miss', 'high quality', 'ideal choice' ),
            'transition_words'     => array( 'furthermore', 'moreover', 'firstly', 'secondly', 'finally' ),
            'definition_patterns'  => array( '/^what is/i', '/^who is .* for/i', '/^why .* matters/i' ),
            'needs_rtl_shell'      => false,
            'cta_style'            => 'specific, practical English CTA',
            'focus_intro_hint'     => 'Quick answer',
        );
    }

    private static function generic( string $language ): array {
        return array(
            'code'                 => $language !== '' ? $language : 'generic',
            'label'                => strtoupper( $language !== '' ? $language : 'generic' ),
            'direction'            => 'ltr',
            'native_style'         => 'native target-language commercial/editorial style',
            'weak_phrases'         => array(),
            'transition_words'     => array(),
            'definition_patterns'  => array(),
            'needs_rtl_shell'      => false,
            'cta_style'            => 'specific localized CTA',
            'focus_intro_hint'     => 'Quick answer',
        );
    }
}

<?php
/**
 * Parent/customer brand persona resolution for article pipelines.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Brand_Persona_Config {

    const VERSION = '2026-06-19-brand-persona-v1';

    /**
     * Resolve brand persona into effective-config-ready values.
     */
    public static function resolve( int $customer_id, string $article_slot = '', array $overrides = array() ): array {
        $settings = get_option( 'acb_settings', array() );
        $aeo      = get_option( 'acb_aeo_settings', array() );
        $voice    = is_array( $aeo['voice'] ?? null ) ? $aeo['voice'] : array();

        $defaults = self::default_values();
        if ( $customer_id === ACB_Customer_Site_Guard::FRESCO_CUSTOMER_ID && $article_slot === 'M1.1' ) {
            $defaults = array_merge( $defaults, self::fresco_m11_profile() );
        }

        if ( ! empty( $voice['enabled'] ) ) {
            if ( ! empty( $voice['persona'] ) ) {
                $defaults['brand_voice_profile'] = (string) $voice['persona'];
            }
            if ( ! empty( $voice['dos'] ) ) {
                $defaults['persona_dos'] = (string) $voice['dos'];
            }
            if ( ! empty( $voice['donts'] ) ) {
                $extra = array_filter( array_map( 'trim', explode( "\n", (string) $voice['donts'] ) ) );
                $defaults['avoid'] = array_values( array_unique( array_merge( $defaults['avoid'], $extra ) ) );
            }
        }

        $customer_persona = (string) ( $settings['brand_voice_profile'] ?? '' );
        if ( $customer_persona !== '' ) {
            $defaults['brand_voice_profile'] = $customer_persona;
        }

        foreach ( $overrides as $key => $value ) {
            if ( $value !== null && $value !== '' ) {
                $defaults[ $key ] = $value;
            }
        }

        return array(
            'persona_config_version' => self::VERSION,
            'resolved_at'            => gmdate( 'c' ),
            'customer_id'            => $customer_id,
            'article_slot'           => $article_slot,
            'sources'                => array(
                'global'   => 'acb_settings',
                'aeo_voice'=> ! empty( $voice['enabled'] ) ? 'acb_aeo_settings.voice' : 'none',
                'slot'     => $article_slot !== '' ? 'slot_profile:' . $article_slot : 'none',
            ),
            'values'                 => $defaults,
            'checksum'               => hash( 'sha256', wp_json_encode( $defaults ) ),
        );
    }

    public static function default_values(): array {
        return array(
            'brand_persona_required'        => true,
            'brand_voice_profile'           => '',
            'point_of_view'                 => '',
            'emotional_register'             => '',
            'sensory_language_required'     => true,
            'human_context_required'        => true,
            'reader_empathy_required'       => true,
            'brand_opinion_required'        => true,
            'persona_minimum_score'         => 55,
            'persona_blocking_threshold'    => 55,
            'avoid_fake_emotion'            => true,
            'avoid_unverified_brand_claims' => true,
            'avoid_generic_ai_tone'         => true,
            'brand_opinion'                 => '',
            'sensory_language'              => '',
            'avoid'                         => array(
                'התרגשות מלאכותית',
                'סופרלטיבים ריקים',
                'הבטחות שלא מופיעות במידע של Fresco',
                'סיפורים מומצאים על הלקוח או על Fresco',
            ),
        );
    }

    public static function fresco_m11_profile(): array {
        return array(
            'brand_voice_profile'   => 'מומחה קפה ישראלי נגיש, חם, מעשי ולא מתנשא',
            'point_of_view'         => 'לעזור לקורא לבחור קפה שמתאים לטעם, להרגלים ולרגע שבו הוא שותה קפה',
            'emotional_register'    => 'חם, רגוע, אמין, אישי במידה',
            'brand_opinion'         => 'מארז טעימות טוב לא נועד להרשים בכמות, אלא לעזור למישהו לגלות מה באמת טעים לו',
            'sensory_language'      => 'ריח, טריות, מרירות, חמיצות, גוף, תחושת בוקר/אירוח/מתנה',
            'persona_minimum_score' => 55,
            'persona_blocking_threshold' => 55,
        );
    }

    public static function merge_into_effective( array $effective, int $customer_id, string $article_slot = '' ): array {
        $persona = self::resolve( $customer_id, $article_slot );
        $effective['values'] = array_merge( $effective['values'] ?? array(), $persona['values'] );
        $effective['persona_config'] = $persona;
        $effective['checksum'] = ACB_Article_Pipeline_Config::checksum_values( $effective['values'] );
        return $effective;
    }
}

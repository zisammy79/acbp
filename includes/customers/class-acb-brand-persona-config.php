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
        // Customer/slot persona profiles are supplied by the enabled
        // customer module (data-only filter payload).
        $slot_profile = apply_filters( 'acb_brand_persona_slot_profile', array(), $customer_id, $article_slot );
        if ( is_array( $slot_profile ) && ! empty( $slot_profile ) ) {
            $defaults = array_merge( $defaults, $slot_profile );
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
            // Brand-specific avoid phrases are appended by the enabled
            // customer module (data-only filter payload).
            'avoid'                         => (array) apply_filters(
                'acb_brand_persona_default_avoid',
                array(
                    'התרגשות מלאכותית',
                    'סופרלטיבים ריקים',
                )
            ),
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

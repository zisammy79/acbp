<?php
/**
 * Brand persona / soul gate for customer articles.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Brand_Persona_Gate {

    const GATE_VERSION = '2026-06-19-brand-persona-v1';

    const REGRESSION_LESSONS = array(
        array(
            'source'  => 'costa_rica_reference_article_expert_feedback',
            'lesson'  => 'תוכן עובדתי בלבד ללא נשמה/פרסונה מורגש כגנרי; נדרשת נקודת מבט מותגית ואמפתיה לקורא.',
            'recorded_at' => '2026-06-19',
        ),
    );

    /**
     * Diagnose persona quality and classify tone.
     */
    public static function diagnose( string $html, array $persona_values, array $options = array() ): array {
        $text = wp_strip_all_tags( $html );
        $score = 0;
        $blocking = array();
        $recommended = array();
        $signals = array();

        $sensory_terms = array( 'ריח', 'ארומה', 'טריות', 'טרי', 'מרירות', 'חמיצות', 'גוף', 'אפטרטייסט', 'ניחוח' );
        $sensory_hits = 0;
        foreach ( $sensory_terms as $term ) {
            if ( mb_stripos( $text, $term ) !== false ) {
                $sensory_hits++;
            }
        }
        if ( $sensory_hits >= 2 ) {
            $score += 20;
            $signals[] = 'sensory_language_present';
        } elseif ( ! empty( $persona_values['sensory_language_required'] ) ) {
            $recommended[] = array(
                'location'       => 'brewing_or_tasting_section',
                'current_problem'=> 'חסרה שפה חושית מעשית',
                'edit_intent'    => 'הוספת ריח, טריות, מרירות או גוף בצורה שימושית',
                'risk'           => 'low',
            );
        }

        $empathy_markers = array( 'אם אתם', 'לפני ש', 'לא תמיד ברור', 'מתנה', 'בית', 'משרד', 'לגלות מה', 'מה שמתאים לכם' );
        $empathy_hits = 0;
        foreach ( $empathy_markers as $marker ) {
            if ( mb_stripos( $text, $marker ) !== false ) {
                $empathy_hits++;
            }
        }
        if ( $empathy_hits >= 2 ) {
            $score += 20;
            $signals[] = 'reader_empathy_present';
        } elseif ( ! empty( $persona_values['reader_empathy_required'] ) ) {
            $recommended[] = array(
                'location'       => 'opening_or_audience_section',
                'current_problem'=> 'חסרה הכרה במצב הקורא',
                'edit_intent'    => 'הוספת הקשר מתנה/היכרות/בית',
                'risk'           => 'low',
            );
        }

        $brand_opinion = trim( (string) ( $persona_values['brand_opinion'] ?? '' ) );
        $has_brand_pov = false;
        if ( $brand_opinion !== '' && mb_stripos( $text, mb_substr( $brand_opinion, 0, 24 ) ) !== false ) {
            $has_brand_pov = true;
        }
        if ( ! $has_brand_pov ) {
            foreach ( array( 'לא נועד להרשים', 'לעזור לכם לגלות', 'באמת עובד לכם', 'בכוס', 'מה שמתאים' ) as $needle ) {
                if ( mb_stripos( $text, $needle ) !== false ) {
                    $has_brand_pov = true;
                    break;
                }
            }
        }
        if ( $has_brand_pov ) {
            $score += 25;
            $signals[] = 'brand_point_of_view_present';
        } elseif ( ! empty( $persona_values['brand_opinion_required'] ) ) {
            // Brand-specific edit recommendation wording is supplied by the
            // enabled customer module (data-only filter payload).
            $recommended[] = (array) apply_filters(
                'acb_persona_gate_brand_recommendation',
                array(
                    'location'       => 'customer_buying_guidance',
                    'current_problem'=> 'חסרה נקודת מבט מותגית',
                    'edit_intent'    => 'הוספת עמדת המותג על המוצר',
                    'risk'           => 'low',
                )
            );
        }

        $generic_ai = array( 'בעולם של', 'חשוב לציין', 'ללא ספק', 'בסופו של דבר', 'מגוון רחב של אפשרויות' );
        $generic_hits = 0;
        foreach ( $generic_ai as $phrase ) {
            if ( mb_stripos( $text, $phrase ) !== false ) {
                $generic_hits++;
            }
        }
        if ( $generic_hits >= 3 && ! empty( $persona_values['avoid_generic_ai_tone'] ) ) {
            $score -= 15;
            $blocking[] = 'GENERIC_AI_TONE';
        } else {
            $score += 10;
        }

        $fake_emotion = array( 'מדהים!', 'פשוט מושלם!', 'הפתיעו אותנו', 'בלתי נתפס', 'הכי טוב בעולם' );
        foreach ( $fake_emotion as $phrase ) {
            if ( mb_stripos( $text, $phrase ) !== false && ! empty( $persona_values['avoid_fake_emotion'] ) ) {
                $blocking[] = 'FAKE_PERSONA';
                $score -= 30;
            }
        }

        $salesy = array( 'אל תחמיצו', 'הזדמנות חד פעמית', 'מבצע בלעדי', 'רק היום' );
        $salesy_hits = 0;
        foreach ( $salesy as $phrase ) {
            if ( mb_stripos( $text, $phrase ) !== false ) {
                $salesy_hits++;
            }
        }
        if ( $salesy_hits >= 2 ) {
            $blocking[] = 'OVERLY_SALESY';
            $score -= 20;
        }

        if ( preg_match( '/<h2\b/i', $html ) && $sensory_hits === 0 && $empathy_hits <= 1 && ! $has_brand_pov ) {
            $classification = 'FACTUAL_BUT_FLAT';
            if ( ! in_array( 'BRAND_VOICE_MISSING', $blocking, true ) ) {
                $blocking[] = 'BRAND_VOICE_MISSING';
            }
        } elseif ( in_array( 'FAKE_PERSONA', $blocking, true ) ) {
            $classification = 'FAKE_PERSONA';
        } elseif ( in_array( 'OVERLY_SALESY', $blocking, true ) ) {
            $classification = 'OVERLY_SALESY';
        } elseif ( $has_brand_pov && $empathy_hits >= 1 ) {
            $classification = 'PERSONA_PRESENT';
        } else {
            $classification = 'READER_CONTEXT_MISSING';
        }

        $threshold = (int) ( $persona_values['persona_blocking_threshold'] ?? 55 );
        $score = max( 0, min( 100, $score ) );
        $passed = empty( $blocking ) && $score >= $threshold && $classification === 'PERSONA_PRESENT';

        if ( $classification === 'FACTUAL_BUT_FLAT' && empty( $options['after_persona_edit'] ) ) {
            $passed = false;
        }

        return array(
            'gate_version'            => self::GATE_VERSION,
            'status'                  => $passed ? 'pass' : 'fail',
            'passed'                  => $passed,
            'persona_score'           => $score,
            'classification'          => $classification,
            'blocking_issues'         => array_values( array_unique( $blocking ) ),
            'recommended_micro_edits' => $recommended,
            'signals'                 => $signals,
            'regression_lessons'      => self::REGRESSION_LESSONS,
            'answers'                 => array(
                'clear_point_of_view'        => $has_brand_pov,
                'knowledgeable_brand_voice' => $has_brand_pov || $empathy_hits >= 1,
                'reader_situation_acknowledged' => $empathy_hits >= 1,
                'sensory_language'         => $sensory_hits >= 1,
                'emotional_practical_guidance' => $has_brand_pov && $empathy_hits >= 1,
                'human_without_invented_stories' => ! in_array( 'FAKE_PERSONA', $blocking, true ),
                'avoids_fake_enthusiasm'   => ! in_array( 'FAKE_PERSONA', $blocking, true ),
                'avoids_generic_ai_tone'   => $generic_hits < 3,
                'preserves_seo_aeo'        => true,
            ),
            'checked_at'              => gmdate( 'c' ),
        );
    }

    public static function evaluate( string $html, array $persona_values, array $options = array() ): array {
        return self::diagnose( $html, $persona_values, $options );
    }
}

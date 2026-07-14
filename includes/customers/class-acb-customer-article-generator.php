<?php
/**
 * Customer article Hebrew generation via section-budget LLM calls.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Article_Generator {

    const WRITER_PROMPT_VERSION = '2026-06-19-m12-section-writer-v2';

    const MAX_EXPANSION_ATTEMPTS = 2;

    /**
     * Generate Hebrew HTML article from research packet and section plan.
     *
     * @return array|WP_Error
     */
    public static function generate_hebrew_article(
        array $research_packet,
        array $effective_values,
        array $base_payload,
        ?array $section_plan = null
    ): array|WP_Error {
        foreach ( array(
            ACB_PLUGIN_DIR . 'includes/content/class-acb-gemini-cli-runner.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-content-language-profile.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-content-domain-profile.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-premium-content-method.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-premium-content-quality-gate.php',
        ) as $file ) {
            if ( is_readable( $file ) ) {
                require_once $file;
            }
        }
        if ( class_exists( 'ACB_Premium_Content_Method' )
            && ACB_Premium_Content_Method::supports( $base_payload, $effective_values, $research_packet ) ) {
            $premium = ACB_Premium_Content_Method::generate_article(
                $research_packet,
                $effective_values,
                $base_payload
            );
            if ( ! is_wp_error( $premium ) ) {
                return $premium;
            }
        } else {
            // Customer-supplied premium method, resolved through the module
            // registry capability map (no customer class names here).
            $premium_provider = class_exists( 'ACB_Customer_Modules' )
                ? ACB_Customer_Modules::provider_class( 'premium_content_method' )
                : null;
            if ( $premium_provider !== null
                && is_callable( array( $premium_provider, 'supports' ) )
                && $premium_provider::supports( $base_payload, $effective_values ) ) {
                $premium = $premium_provider::generate_article( $research_packet, $effective_values, $base_payload );
                if ( ! is_wp_error( $premium ) ) {
                    return $premium;
                }
            }
        }

        $settings = get_option( 'acb_settings', array() );
        $min_words = (int) ( $effective_values['min_word_count'] ?? 800 );
        $max_words = (int) ( $effective_values['max_word_count'] ?? 1500 );
        $title     = (string) ( $base_payload['title'] ?? 'מדריך: קפה טחון' );

        if ( $section_plan === null ) {
            $section_plan = ACB_Customer_Article_Section_Plan::build( $research_packet, $effective_values );
            if ( is_wp_error( $section_plan ) ) {
                return $section_plan;
            }
        }

        $providers = self::configured_writer_providers( $settings );
        if ( empty( $providers ) ) {
            return new WP_Error( 'GENERATION_PROVIDER_UNAVAILABLE', 'No LLM API credentials configured on Parent.' );
        }

        $last_error = null;
        foreach ( $providers as $provider_id ) {
            $attempt = self::attempt_with_provider(
                $settings,
                $provider_id,
                $section_plan,
                $research_packet,
                $base_payload,
                $title,
                $min_words,
                $max_words
            );
            if ( ! is_wp_error( $attempt ) ) {
                return $attempt;
            }
            $last_error = $attempt;
        }

        return $last_error ?? new WP_Error( 'GENERATION_PROVIDER_UNAVAILABLE', 'All configured providers failed.' );
    }

    private static function attempt_with_provider(
        array $settings,
        string $provider_id,
        array $section_plan,
        array $research_packet,
        array $base_payload,
        string $title,
        int $min_words,
        int $max_words
    ) {
        $resolution = ACB_Customer_Model_Resolution::resolve_for_stage(
            ACB_Customer_Model_Resolution::STAGE_HEBREW_ARTICLE,
            $settings,
            $provider_id
        );
        if ( is_wp_error( $resolution ) ) {
            return $resolution;
        }

        $scoped      = ACB_Customer_Model_Resolution::scoped_settings( $settings, $resolution );
        $invocations = array();
        $attempts    = 0;
        $model_used  = (string) ( $resolution['model'] ?? '' );

        try {
            $html = self::generate_from_plan( $scoped, $resolution, $section_plan, $research_packet, $title, $min_words, $max_words, $invocations, $attempts, $model_used );
        } catch ( Exception $e ) {
            return new WP_Error( 'GENERATION_PROVIDER_UNAVAILABLE', $provider_id . ': ' . $e->getMessage() );
        }

        $word_count         = ACB_Article_Pipeline_Config::count_words_html( $html );
        $expansion_attempts = 0;

        while ( $word_count < $min_words && $expansion_attempts < self::MAX_EXPANSION_ATTEMPTS ) {
            $expansion_attempts++;
            $short_sections = self::find_short_sections( $html, $section_plan );
            $missing        = $min_words - $word_count;
            $expand_prompt  = self::build_expansion_prompt( $html, $word_count, $missing, $short_sections, $min_words, $max_words );

            try {
                $expanded = self::invoke_llm(
                    $scoped,
                    $resolution,
                    self::system_prompt( $min_words, $max_words ),
                    $expand_prompt,
                    (int) ( $resolution['max_output_tokens'] ?? 12000 ),
                    $model_used
                );
                $invocations[] = array(
                    'type'              => 'expansion',
                    'attempt'           => $expansion_attempts,
                    'word_count_before' => $word_count,
                    'invoked_at'        => gmdate( 'c' ),
                );
                $html       = self::normalize_html( $expanded, $title );
                $word_count = ACB_Article_Pipeline_Config::count_words_html( $html );
                $attempts++;
            } catch ( Exception $e ) {
                if ( $expansion_attempts < self::MAX_EXPANSION_ATTEMPTS ) {
                    continue;
                }
                return new WP_Error(
                    'GENERATION_TOO_SHORT_AFTER_EXPANSION',
                    sprintf( 'Expansion attempt %d failed: %s', $expansion_attempts, $e->getMessage() ),
                    array(
                        'word_count'       => $word_count,
                        'model_resolution' => $resolution,
                        'invocations'      => $invocations,
                    )
                );
            }
        }

        if ( $word_count < $min_words ) {
            return new WP_Error(
                'GENERATION_TOO_SHORT_AFTER_EXPANSION',
                sprintf( 'Generated article has %d words after %d expansion attempts; minimum is %d.', $word_count, $expansion_attempts, $min_words ),
                array(
                    'word_count'            => $word_count,
                    'generation_attempts'   => $attempts + $expansion_attempts,
                    'model_resolution'      => $resolution,
                    'section_plan'          => $section_plan,
                    'invocations'           => $invocations,
                    'html_preview_hash'     => hash( 'sha256', mb_substr( $html, 0, 500 ) ),
                )
            );
        }

        if ( $max_words > 0 && $word_count > $max_words ) {
            return new WP_Error(
                'acb_generation_too_long',
                sprintf( 'Generated article has %d words; maximum is %d.', $word_count, $max_words )
            );
        }

        return array(
            'provider'            => (string) $resolution['provider'],
            'model'               => $model_used !== '' ? $model_used : (string) $resolution['model'],
            'model_resolution'    => array_merge( $resolution, array( 'runtime_model' => $model_used ) ),
            'section_plan'        => $section_plan,
            'prompt_version'      => self::WRITER_PROMPT_VERSION,
            'output_budget'       => (int) ( $resolution['max_output_tokens'] ?? 12000 ),
            'generation_attempts' => $attempts + $expansion_attempts,
            'expansion_attempts'  => $expansion_attempts,
            'invocations'         => $invocations,
            'input_refs'          => array(
                'research_packet_version' => $research_packet['packet_version'] ?? '',
                'section_plan_version'    => $section_plan['plan_version'] ?? '',
                'brief_checksum'          => $base_payload['brief_checksum'] ?? '',
            ),
            'content_hash'        => hash( 'sha256', $html ),
            'word_count'          => $word_count,
            'html'                => $html,
            'invoked_at'          => gmdate( 'c' ),
        );
    }

    private static function configured_writer_providers( array $settings ): array {
        $preferred = sanitize_text_field( (string) ( $settings['llm_provider'] ?? 'anthropic' ) );
        $map       = array(
            'anthropic' => 'anthropic_api_key',
            'openai'    => 'openai_api_key',
            'google'    => 'google_api_key',
        );
        $ordered   = array_values( array_unique( array_merge( array( $preferred ), array_keys( $map ) ) ) );
        $providers = array();
        foreach ( $ordered as $name ) {
            if ( ! empty( $settings[ $map[ $name ] ?? '' ] ) ) {
                $providers[] = $name;
            }
        }
        return $providers;
    }

    private static function generate_from_plan(
        array $scoped,
        array $resolution,
        array $section_plan,
        array $research_packet,
        string $title,
        int $min_words,
        int $max_words,
        array &$invocations,
        int &$attempts,
        string &$model_used
    ): string {
        $sections = (array) ( $section_plan['sections'] ?? array() );
        $parts    = array( '<h1>' . esc_html( $title ) . '</h1>' );

        foreach ( $sections as $index => $section ) {
            $heading      = (string) ( $section['heading'] ?? '' );
            $target_words = (int) ( $section['target_words'] ?? 120 );
            $user_prompt  = self::build_section_prompt( $section, $research_packet, $min_words, $max_words, $title );

            try {
                $section_html = self::invoke_llm(
                    $scoped,
                    $resolution,
                    self::system_prompt( $min_words, $max_words ),
                    $user_prompt,
                    max( 1200, $target_words * 5 ),
                    $model_used
                );
                $attempts++;
                $invocations[] = array(
                    'type'          => 'section',
                    'section_index' => $index,
                    'heading'       => $heading,
                    'target_words'  => $target_words,
                    'invoked_at'    => gmdate( 'c' ),
                );
                $section_html = trim( $section_html );
                if ( ! preg_match( '/<h2\b/i', $section_html ) ) {
                    $section_html = '<h2>' . esc_html( $heading ) . '</h2>' . "\n" . $section_html;
                }
                $parts[] = $section_html;
            } catch ( Exception $e ) {
                $invocations[] = array(
                    'type'   => 'section_error',
                    'index'  => $index,
                    'error'  => $e->getMessage(),
                );
                throw $e;
            }
        }

        return self::normalize_html( implode( "\n\n", $parts ), $title );
    }

    /**
     * Customer-facing prompt strings; brand/site wording is supplied by the
     * enabled customer module (data-only filter payload).
     */
    private static function prompt_strings(): array {
        $strings = apply_filters( 'acb_customer_prompt_strings', array() );
        return is_array( $strings ) ? $strings : array();
    }

    private static function system_prompt( int $min_words, int $max_words ): string {
        $strings   = self::prompt_strings();
        $site_line = (string) ( $strings['writer_system_site_line'] ?? 'אתה כותב מאמר מלא בעברית טבעית עבור אתר הלקוח בלבד.' );
        return $site_line . "\n" . <<<PROMPT
כתוב HTML נקי: h2, h3, p, ul, ol, li, a.
כתוב את המאמר המלא — לא סיכום, לא הערות ולא מתווה.
אין תרגום מאנגלית. אין claims שלא מופיעים במחקר.
אסור: "חשוב לציין", "במאמר זה נסקור", "לסיכום ניתן לומר".
אל תמציא עובדות. אם אין חומר — כתוב הכוונה כללית בלבד.
טווח כולל של המאמר: {$min_words}–{$max_words} מילים שימושיות.
PROMPT;
    }

    private static function build_section_prompt( array $section, array $research_packet, int $min_words, int $max_words, string $title ): string {
        $target = (int) ( $section['target_words'] ?? 120 );
        $links  = implode( "\n", (array) ( $section['internal_links'] ?? array() ) );
        $facts  = implode( '; ', (array) ( $section['required_facts'] ?? array() ) );
        $label  = (string) ( self::prompt_strings()['writer_research_label'] ?? 'מחקר (אתר הלקוח בלבד):' );

        return <<<PROMPT
כותרת המאמר: {$title}

מקטע: {$section['heading']}
מטרה: {$section['purpose']}
יעד מילים למקטע זה בלבד: {$target} מילים עברית (לא פחות).

עובדות מותרות: {$facts}
קישורים פנימיים למקטע (הטמע באופן טבעי): 
{$links}

{$label}
PROMPT
            . wp_json_encode( $research_packet, JSON_UNESCAPED_UNICODE )
            . <<<PROMPT2


כתוב רק את המקטע הנוכחי ב-HTML. התחל ב-<h2>. כתוב פסקאות מלאות — לא סיכום.
PROMPT2;
    }

    private static function build_expansion_prompt( string $html, int $current, int $missing, array $short_sections, int $min_words, int $max_words ): string {
        $section_report = '';
        foreach ( $short_sections as $item ) {
            $section_report .= sprintf(
                "- %s: %d מילים (יעד %d, חסר ~%d)\n",
                $item['heading'],
                $item['actual_words'],
                $item['target_words'],
                max( 0, $item['target_words'] - $item['actual_words'] )
            );
        }

        return <<<PROMPT
המאמר הנוכחי הוא {$current} מילים. חסרות לפחות {$missing} מילים כדי להגיע למינימום {$min_words} (מקסימום {$max_words}).

מקטעים קצרים מדי:
{$section_report}

הרחב רק מקטעים שחסרים בהם מילים. אל תוסיף מילוי ריק. שמור על עובדות וקישורים קיימים.
החזר את המאמר המלא ב-HTML (כולל h1 וכל המקטעים), לא סיכום.

מאמר נוכחי:
{$html}
PROMPT;
    }

    private static function find_short_sections( string $html, array $section_plan ): array {
        $short = array();
        $blocks = preg_split( '/<h2\b[^>]*>/i', $html );
        $headings = array();
        if ( preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $m ) ) {
            $headings = array_map( 'wp_strip_all_tags', $m[1] );
        }
        $sections = (array) ( $section_plan['sections'] ?? array() );
        foreach ( $sections as $i => $section ) {
            $target = (int) ( $section['target_words'] ?? 0 );
            $block  = $blocks[ $i + 1 ] ?? '';
            $actual = ACB_Article_Pipeline_Config::count_words_html( '<h2>' . ( $headings[ $i ] ?? '' ) . '</h2>' . $block );
            if ( $actual < (int) ( $target * 0.75 ) ) {
                $short[] = array(
                    'heading'      => (string) ( $section['heading'] ?? '' ),
                    'target_words' => $target,
                    'actual_words' => $actual,
                );
            }
        }
        if ( empty( $short ) && ! empty( $sections ) ) {
            $short[] = array(
                'heading'      => 'כללי',
                'target_words' => (int) ( $section_plan['target_word_count'] ?? 1000 ),
                'actual_words' => ACB_Article_Pipeline_Config::count_words_html( $html ),
            );
        }
        return $short;
    }

    private static function invoke_llm( array $scoped, array $resolution, string $system, string $user, int $max_tokens, string &$model_used = '' ): string {
        $provider_id = (string) $resolution['provider'];
        $llm         = new ACB_LLM_Client( $scoped );
        $client      = $llm->get_provider( $provider_id );
        $models      = array( (string) ( $resolution['model'] ?? '' ) );
        if ( $client ) {
            $models = array_values( array_unique( array_merge( $models, array_keys( $client->get_power_models() ) ) ) );
        }

        $last_error = '';
        foreach ( $models as $model ) {
            if ( $model === '' ) {
                continue;
            }
            $attempt_settings = $scoped;
            $attempt_settings['power_model'] = $model;
            $llm = new ACB_LLM_Client( $attempt_settings );
            $llm->use_model( 'power' );
            if ( ! $llm->set_provider( $provider_id ) ) {
                continue;
            }
            try {
                $content = $llm->chat(
                    array(
                        array( 'role' => 'system', 'content' => $system ),
                        array( 'role' => 'user', 'content' => $user ),
                    ),
                    array(
                        'max_tokens'  => min( (int) ( $resolution['max_output_tokens'] ?? 12000 ), max( 800, $max_tokens ) ),
                        'temperature' => (float) ( $resolution['temperature'] ?? 0.55 ),
                    )
                );
                $model_used = $model;
                return $content;
            } catch ( Exception $e ) {
                $last_error = $e->getMessage();
                if ( strpos( $last_error, '404' ) === false && strpos( $last_error, 'not found' ) === false ) {
                    throw $e;
                }
            }
        }

        throw new Exception( $last_error !== '' ? $last_error : 'No usable model for provider.' );
    }

    private static function normalize_html( string $response, string $title ): string {
        $html = trim( $response );
        $html = preg_replace( '/^```html\s*/i', '', $html );
        $html = preg_replace( '/```\s*$/', '', $html );
        if ( ! preg_match( '/<h1\b/i', $html ) ) {
            $html = '<h1>' . esc_html( $title ) . '</h1>' . "\n" . $html;
        }
        return $html;
    }
}

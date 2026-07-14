<?php
/**
 * Stage-scoped LLM model resolution for customer article generation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Model_Resolution {

    const STAGE_HEBREW_ARTICLE = 'hebrew_article_generation';

    const STAGE_HEBREW_QUALITY_REVIEW = 'hebrew_quality_review';

    const ANTHROPIC_UNAVAILABLE = 'ANTHROPIC_MODEL_UNAVAILABLE';

    const DEFAULT_TEMPERATURE = 0.55;

    const DEFAULT_RETRY_LIMIT = 3;

    /**
     * Resolve model settings for a generation stage.
     *
     * @return array|WP_Error
     */
    const MISMATCH_CODE = 'MODEL_PROVIDER_SCOPE_MISMATCH';

    /**
     * Resolve reviewer-stage model with Anthropic-first and OpenAI fallback.
     *
     * @return array|WP_Error
     */
    public static function resolve_for_reviewer_stage( array $settings ) {
        $anthropic_key = (string) ( $settings['anthropic_api_key'] ?? '' );
        $openai_key    = (string) ( $settings['openai_api_key'] ?? '' );

        if ( $anthropic_key === '' && $openai_key === '' ) {
            return new WP_Error( 'REVIEW_PROVIDER_UNAVAILABLE', 'No reviewer LLM credentials configured on Parent.' );
        }

        $fallback_from   = null;
        $fallback_reason = null;
        $provider_id     = 'anthropic';
        $model           = '';

        if ( $anthropic_key !== '' ) {
            $resolved = self::resolve_provider_for_stage(
                self::STAGE_HEBREW_QUALITY_REVIEW,
                $settings,
                'anthropic',
                true
            );
            if ( ! is_wp_error( $resolved ) ) {
                $probe = self::probe_anthropic_model( $settings, (string) $resolved['model'] );
                if ( ! is_wp_error( $probe ) ) {
                    return $resolved;
                }
                $fallback_from   = 'anthropic';
                $fallback_reason = self::ANTHROPIC_UNAVAILABLE;
            } else {
                $fallback_from   = 'anthropic';
                $fallback_reason = $resolved->get_error_code();
            }
        }

        if ( $openai_key === '' ) {
            return new WP_Error( 'REVIEW_PROVIDER_UNAVAILABLE', 'Anthropic reviewer unavailable and OpenAI is not configured.' );
        }

        $openai = self::resolve_provider_for_stage(
            self::STAGE_HEBREW_QUALITY_REVIEW,
            $settings,
            'openai',
            true
        );
        if ( is_wp_error( $openai ) ) {
            return $openai;
        }

        if ( $fallback_from ) {
            $openai['fallback_from']   = $fallback_from;
            $openai['fallback_reason'] = $fallback_reason;
        }

        return $openai;
    }

    /**
     * Lightweight Anthropic model availability probe.
     *
     * @return true|WP_Error
     */
    public static function probe_anthropic_model( array $settings, string $model ) {
        $scoped = $settings;
        $scoped['llm_provider'] = 'anthropic';
        $scoped['power_model']  = $model;
        $llm = new ACB_LLM_Client( $scoped );
        if ( ! $llm->set_provider( 'anthropic' ) ) {
            return new WP_Error( self::ANTHROPIC_UNAVAILABLE, 'Anthropic provider is not configured.' );
        }
        $llm->use_model( 'power' );
        try {
            $llm->chat(
                array(
                    array( 'role' => 'user', 'content' => 'החזר JSON: {"ok":true}' ),
                ),
                array( 'max_tokens' => 32, 'temperature' => 0 )
            );
            return true;
        } catch ( Exception $e ) {
            $msg = $e->getMessage();
            if ( stripos( $msg, '404' ) !== false || stripos( $msg, 'not found' ) !== false ) {
                return new WP_Error( self::ANTHROPIC_UNAVAILABLE, 'Configured Anthropic model is unavailable.' );
            }
            return new WP_Error( 'REVIEW_PROVIDER_PROBE_FAILED', $msg );
        }
    }

    private static function resolve_provider_for_stage( string $stage, array $settings, string $provider_id, bool $reviewer = false ) {
        $map = array(
            'anthropic' => 'anthropic_api_key',
            'openai'    => 'openai_api_key',
            'google'    => 'google_api_key',
        );

        if ( empty( $settings[ $map[ $provider_id ] ?? '' ] ) ) {
            return new WP_Error( 'REVIEW_PROVIDER_UNAVAILABLE', 'Provider credentials missing.' );
        }

        $llm    = new ACB_LLM_Client( $settings );
        $client = $llm->get_provider( $provider_id );
        if ( ! $client || ! $client->is_configured() ) {
            return new WP_Error( 'REVIEW_PROVIDER_UNAVAILABLE', 'Provider is not configured.' );
        }

        $valid_models = $reviewer
            ? array_values( array_unique( array_merge(
                array_keys( $client->get_power_models() ),
                array_keys( $client->get_speed_models() )
            ) ) )
            : array_keys( $client->get_power_models() );

        $global_power = (string) ( $settings['power_model'] ?? '' );
        $scoped_model = $reviewer ? $client->get_default_power_model() : $client->get_default_power_model();
        $mismatch     = false;

        if ( ! $reviewer && $global_power !== '' && in_array( $global_power, $valid_models, true ) ) {
            $scoped_model = $global_power;
        } elseif ( ! $reviewer && $global_power !== '' && $global_power !== $scoped_model ) {
            $mismatch = true;
        }

        $max_output_tokens = $reviewer ? 2500 : (int) ( $settings['m12_max_output_tokens'] ?? 12000 );
        if ( ! $reviewer && $max_output_tokens < 8000 ) {
            $max_output_tokens = 12000;
        }

        return array(
            'stage'               => $stage,
            'provider'            => $provider_id,
            'model'               => $scoped_model,
            'global_power_model'  => self::redact_model_ref( $global_power ),
            'scope_mismatch'      => $mismatch,
            'scope_mismatch_code' => $mismatch ? self::MISMATCH_CODE : null,
            'max_output_tokens'   => $max_output_tokens,
            'temperature'         => $reviewer ? 0.2 : (float) ( $settings['m12_generation_temperature'] ?? self::DEFAULT_TEMPERATURE ),
            'retry_limit'         => (int) ( $settings['m12_generation_retry_limit'] ?? self::DEFAULT_RETRY_LIMIT ),
            'resolved_at'         => gmdate( 'c' ),
            'reviewer_stage'      => $reviewer,
        );
    }

    public static function resolve_for_stage( string $stage, array $settings, string $preferred_provider = '' ) {
        $provider_id = $preferred_provider !== ''
            ? sanitize_text_field( $preferred_provider )
            : sanitize_text_field( (string) ( $settings['llm_provider'] ?? 'anthropic' ) );

        $map = array(
            'anthropic' => 'anthropic_api_key',
            'openai'    => 'openai_api_key',
            'google'    => 'google_api_key',
        );

        if ( empty( $settings[ $map[ $provider_id ] ?? '' ] ) ) {
            foreach ( $map as $name => $key ) {
                if ( ! empty( $settings[ $key ] ) ) {
                    $provider_id = $name;
                    break;
                }
            }
        }

        if ( empty( $settings[ $map[ $provider_id ] ?? '' ] ) ) {
            return new WP_Error( 'GENERATION_PROVIDER_UNAVAILABLE', 'No LLM API credentials configured on Parent.' );
        }

        $resolved = self::resolve_provider_for_stage( $stage, $settings, $provider_id, false );
        if ( is_wp_error( $resolved ) ) {
            return $resolved;
        }

        $llm    = new ACB_LLM_Client( $settings );
        $client = $llm->get_provider( $provider_id );
        if ( ! $client || ! $client->is_configured() ) {
            return new WP_Error( 'GENERATION_PROVIDER_UNAVAILABLE', 'Selected provider is not configured.' );
        }

        return $resolved;
    }

    /**
     * Build scoped settings array for ACB_LLM_Client.
     */
    public static function scoped_settings( array $settings, array $resolution ): array {
        $provider_id = (string) ( $resolution['provider'] ?? '' );
        $scoped      = $settings;
        $llm         = new ACB_LLM_Client( $settings );
        $client      = $llm->get_provider( $provider_id );
        if ( $client ) {
            $scoped['power_model'] = (string) ( $resolution['model'] ?? $client->get_default_power_model() );
            $scoped['speed_model'] = $client->get_default_speed_model();
            $scoped['llm_provider'] = $provider_id;
        }
        return $scoped;
    }

    private static function redact_model_ref( string $model ): string {
        if ( $model === '' ) {
            return '';
        }
        if ( strlen( $model ) <= 12 ) {
            return $model;
        }
        return substr( $model, 0, 8 ) . '…' . substr( $model, -4 );
    }
}

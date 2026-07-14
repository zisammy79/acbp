<?php
/**
 * Independent Hebrew quality review for customer articles.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Hebrew_Review {

    const REVIEW_PROMPT_VERSION = '2026-06-19-m12-hebrew-review-v3-persona';

    /**
     * Review generated Hebrew HTML independently from the writer.
     *
     * @return array|WP_Error
     */
    public static function review( string $html, array $effective_values, array $research_packet, array $options = array() ): array|WP_Error {
        $body_gate_passed = ! empty( $options['body_gate_passed'] );
        $deterministic    = $body_gate_passed
            ? array( 'passed' => true, 'errors' => array(), 'quoted_examples' => array(), 'word_count' => ACB_Article_Pipeline_Config::count_words_html( $html ) )
            : self::deterministic_review( $html, $effective_values, $research_packet );
        $llm_review       = self::llm_review( $html, $research_packet, $effective_values, $options );

        $errors = $deterministic['errors'];
        if ( ! is_wp_error( $llm_review ) && ! empty( $llm_review['blocking_issues'] ) ) {
            foreach ( $llm_review['blocking_issues'] as $issue ) {
                if ( is_array( $issue ) ) {
                    $errors[] = (string) ( $issue['reason'] ?? $issue['category'] ?? 'Hebrew review issue' );
                } else {
                    $errors[] = (string) $issue;
                }
            }
        }

        return array(
            'passed'          => empty( $errors ),
            'status'          => empty( $errors ) ? 'pass' : 'fail',
            'blocking_issues' => $errors,
            'quoted_examples' => $deterministic['quoted_examples'],
            'revision_recommendation' => empty( $errors ) ? 'approve' : 'revise_depth_and_naturalness',
            'deterministic'   => $deterministic,
            'llm_review'      => is_wp_error( $llm_review ) ? array( 'status' => 'skipped', 'reason' => $llm_review->get_error_code() ) : $llm_review,
            'reviewed_at'     => gmdate( 'c' ),
            'review_prompt_version' => self::REVIEW_PROMPT_VERSION,
        );
    }

    /**
     * Independent Hebrew LLM review on authenticated read-back content.
     *
     * @return array|WP_Error
     */
    public static function review_readback(
        array $readback,
        array $effective_values,
        array $research_packet,
        array $body_gate,
        array $image_manifest_summary,
        array $options = array()
    ): array|WP_Error {
        $html  = (string) ( $readback['content'] ?? '' );
        $title = (string) ( $readback['title'] ?? '' );
        if ( $html === '' ) {
            return new WP_Error( 'acb_readback_empty', 'Read-back content is empty.' );
        }

        $input_hash = hash( 'sha256', $title . '|' . $html );
        $writer_invocation_id = (string) ( $options['writer_invocation_id'] ?? 'm12-writer-run-2' );

        $llm_review = self::llm_quality_review(
            $html,
            $title,
            $research_packet,
            $effective_values,
            $body_gate,
            $image_manifest_summary,
            array_merge( $options, array( 'input_hash' => $input_hash ) )
        );

        if ( is_wp_error( $llm_review ) ) {
            return $llm_review;
        }

        $blocking = array();
        foreach ( (array) ( $llm_review['blocking_issues'] ?? array() ) as $issue ) {
            if ( ! is_array( $issue ) ) {
                continue;
            }
            if ( ( $issue['severity'] ?? '' ) === 'critical' ) {
                $blocking[] = $issue;
            }
        }

        $passed = ( $llm_review['status'] ?? '' ) === 'pass' && empty( $blocking );

        return array(
            'passed'                   => $passed,
            'status'                   => $passed ? 'pass' : 'fail',
            'blocking'                 => true,
            'score'                    => (int) ( $llm_review['score'] ?? 0 ),
            'summary'                  => (string) ( $llm_review['summary'] ?? '' ),
            'blocking_issues'          => (array) ( $llm_review['blocking_issues'] ?? array() ),
            'non_blocking_issues'      => (array) ( $llm_review['non_blocking_issues'] ?? array() ),
            'approved_for_client_review' => ! empty( $llm_review['approved_for_client_review'] ),
            'llm_review'               => $llm_review,
            'review_prompt_version'    => self::REVIEW_PROMPT_VERSION,
            'input_hash'               => $input_hash,
            'readback_content_hash'    => (string) ( $readback['content_hash'] ?? '' ),
            'writer_invocation_id'     => $writer_invocation_id,
            'reviewer_invocation_id'   => (string) ( $llm_review['invocation_id'] ?? '' ),
            'reviewed_at'              => gmdate( 'c' ),
            'source'                   => 'authenticated_readback',
        );
    }

    public static function deterministic_review( string $html, array $effective_values, array $research_packet ): array {
        $errors = array();
        $quotes = array();
        $min_words = (int) ( $effective_values['min_word_count'] ?? 800 );

        $word_count = ACB_Article_Pipeline_Config::count_words_html( $html );
        if ( $word_count < $min_words ) {
            $errors[] = sprintf( 'Word count %d below minimum %d.', $word_count, $min_words );
        }

        if ( ! preg_match( '/<h1\b/i', $html ) ) {
            $errors[] = 'Missing H1.';
        }

        preg_match_all( '/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $h2s );
        $substantive_sections = 0;
        foreach ( $h2s[1] ?? array() as $heading ) {
            if ( trim( wp_strip_all_tags( $heading ) ) !== '' ) {
                $substantive_sections++;
            }
        }
        if ( $substantive_sections < 4 ) {
            $errors[] = 'Requires at least four substantive H2 sections.';
        }

        $text = wp_strip_all_tags( $html );
        if ( ! ACB_Customer_Site_Guard::contains_pinned_host( $html ) ) {
            $errors[] = 'Missing customer internal links.';
        } else {
            preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $links );
            $internal = array();
            foreach ( (array) ( $links[1] ?? array() ) as $link_url ) {
                if ( ACB_Customer_Site_Guard::contains_pinned_host( (string) $link_url ) ) {
                    $internal[] = (string) $link_url;
                }
            }
            if ( count( array_unique( $internal ) ) < (int) ( $effective_values['internal_link_minimum'] ?? 4 ) ) {
                $errors[] = 'Insufficient internal links.';
            }
        }

        $cta_target = (string) ( $research_packet['cta_target'] ?? '' );
        if ( $cta_target !== '' && stripos( $html, $cta_target ) === false ) {
            $errors[] = 'Missing approved CTA target link.';
        }

        $hebrew = ACB_Hebrew_Editorial_Agent::evaluate_hebrew_html( $html );
        if ( ! $hebrew['passed'] ) {
            $errors = array_merge( $errors, $hebrew['errors'] );
        }

        return array(
            'passed' => empty( $errors ),
            'errors' => $errors,
            'quoted_examples' => $quotes,
            'word_count' => $word_count,
        );
    }

    private static function llm_review( string $html, array $research_packet, array $effective_values, array $options = array() ) {
        return self::llm_quality_review(
            $html,
            (string) ( $options['title'] ?? '' ),
            $research_packet,
            $effective_values,
            array( 'passed' => ! empty( $options['body_gate_passed'] ) ),
            array(),
            $options
        );
    }

    private static function llm_quality_review(
        string $html,
        string $title,
        array $research_packet,
        array $effective_values,
        array $body_gate,
        array $image_manifest_summary,
        array $options = array()
    ) {
        $settings   = get_option( 'acb_settings', array() );
        $resolution = ACB_Customer_Model_Resolution::resolve_for_reviewer_stage( $settings );
        if ( is_wp_error( $resolution ) ) {
            return $resolution;
        }

        $scoped = ACB_Customer_Model_Resolution::scoped_settings( $settings, $resolution );
        $scoped['power_model'] = (string) ( $resolution['model'] ?? $scoped['power_model'] ?? '' );

        $input_hash    = (string) ( $options['input_hash'] ?? hash( 'sha256', $title . '|' . $html ) );
        $invocation_id = 'm12-reviewer-' . substr( hash( 'sha256', $input_hash . self::REVIEW_PROMPT_VERSION ), 0, 16 );

        // Customer-facing prompt wording is supplied by the enabled
        // customer module (data-only filter payload).
        $prompt_strings = apply_filters( 'acb_customer_prompt_strings', array() );
        $prompt_strings = is_array( $prompt_strings ) ? $prompt_strings : array();
        $system = (string) ( $prompt_strings['reviewer_system_intro'] ?? 'אתה עורך עברית עצמאי עבור אתר הלקוח.' )
            . ' החזר JSON בלבד לפי הסכמה: '
            . '{"status":"pass|fail","blocking":true,"score":0,"summary":"","blocking_issues":[{"category":"","severity":"critical|major|minor","quote":"","reason":"","required_fix":""}],"non_blocking_issues":[],"approved_for_client_review":false}. '
            . (string) ( $prompt_strings['reviewer_links_line'] ?? 'קישורים פנימיים לאתר הלקוח מותרים ונדרשים. אל תסמן אותם כקישורי צד שלישי. ' )
            . 'אל תכתוב מחדש את המאמר. כל critical חוסם.';

        if ( ! empty( $options['persona_review_required'] ) ) {
            $system .= ' בדוק גם נשמה/פרסונה: האם יש נקודת מבט מותגית אמיתית, אמפתיה לקורא, שפה חושית מעשית, וטון חם ללא התרגשות מלאכותית או סיפורים מומצאים.';
        }

        $user_payload = array(
            'title'              => $title,
            'effective_config'   => array(
                'language'             => $effective_values['content_language'] ?? 'Hebrew',
                'min_word_count'       => (int) ( $effective_values['min_word_count'] ?? 800 ),
                'max_word_count'       => (int) ( $effective_values['max_word_count'] ?? 1500 ),
                'internal_link_minimum'=> (int) ( $effective_values['internal_link_minimum'] ?? 4 ),
                'images_expected'      => (int) ( $effective_values['images_per_post'] ?? 0 ) > 0,
            ),
            'body_gate'          => $body_gate,
            'image_manifest'     => $image_manifest_summary,
            'customer_context'   => apply_filters(
                'acb_customer_review_context',
                array(
                    'site'     => ACB_Customer_Site_Guard::primary_pinned_site_url(),
                    'customer' => '',
                )
            ),
            'prohibited_patterns'=> array( 'AI filler', 'English calques', 'po-m.site links' ),
            'research_packet'    => array(
                'primary_keyword' => $research_packet['primary_keyword'] ?? '',
                'cta_target'      => $research_packet['cta_target'] ?? '',
            ),
            'yoast_context'      => array(
                'seo_meta'            => $options['yoast_seo_meta'] ?? array(),
                'readability_metrics' => $options['readability_metrics'] ?? array(),
            ),
            'persona_context'    => ! empty( $options['persona_review_required'] )
                ? array(
                    'required'       => true,
                    'brand_profile'  => $options['persona_values']['brand_voice_profile'] ?? '',
                    'point_of_view'  => $options['persona_values']['point_of_view'] ?? '',
                    'brand_opinion'  => $options['persona_values']['brand_opinion'] ?? '',
                    'checks'         => array(
                        'more_soul_than_before',
                        'no_fake_emotion',
                        'coffee_brand_tone',
                        'reader_friendliness',
                    ),
                )
                : null,
            'article_html'       => $html,
        );

        $user = wp_json_encode( $user_payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

        $raw = self::invoke_reviewer( $scoped, $resolution, $system, $user );
        if ( is_wp_error( $raw ) ) {
            return $raw;
        }

        $parsed = self::parse_review_json( (string) $raw['content'], true );
        if ( is_wp_error( $parsed ) ) {
            return $parsed;
        }

        $parsed['provider']         = (string) ( $resolution['provider'] ?? '' );
        $parsed['model']            = (string) ( $raw['model'] ?? $resolution['model'] ?? '' );
        $parsed['stage']            = ACB_Customer_Model_Resolution::STAGE_HEBREW_QUALITY_REVIEW;
        $parsed['prompt_version']   = self::REVIEW_PROMPT_VERSION;
        $parsed['input_hash']       = $input_hash;
        $parsed['output_hash']      = hash( 'sha256', wp_json_encode( $parsed ) );
        $parsed['invocation_id']    = $invocation_id;
        $parsed['model_resolution'] = $resolution;
        $parsed['invoked_at']       = gmdate( 'c' );

        return $parsed;
    }

    private static function invoke_reviewer( array $scoped, array $resolution, string $system, string $user ) {
        $provider_id = (string) ( $resolution['provider'] ?? '' );
        $models      = array( (string) ( $resolution['model'] ?? '' ) );
        $llm         = new ACB_LLM_Client( $scoped );
        $client      = $llm->get_provider( $provider_id );
        if ( $client ) {
            $models = array_values( array_unique( array_merge( $models, array_keys( $client->get_speed_models() ) ) ) );
        }

        $last_error = '';
        foreach ( $models as $model ) {
            if ( $model === '' ) {
                continue;
            }
            $attempt = $scoped;
            $attempt['power_model'] = $model;
            $llm = new ACB_LLM_Client( $attempt );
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
                        'max_tokens'  => (int) ( $resolution['max_output_tokens'] ?? 2500 ),
                        'temperature' => (float) ( $resolution['temperature'] ?? 0.2 ),
                    )
                );
                return array( 'content' => $content, 'model' => $model );
            } catch ( Exception $e ) {
                $last_error = $e->getMessage();
                if ( $provider_id === 'anthropic' && ( stripos( $last_error, '404' ) !== false || stripos( $last_error, 'not found' ) !== false ) ) {
                    $settings = get_option( 'acb_settings', array() );
                    $fallback = ACB_Customer_Model_Resolution::resolve_for_reviewer_stage( array_merge( $settings, array( 'anthropic_api_key' => '' ) ) );
                    if ( ! is_wp_error( $fallback ) ) {
                        $fb_scoped = ACB_Customer_Model_Resolution::scoped_settings( $settings, $fallback );
                        return self::invoke_reviewer( $fb_scoped, $fallback, $system, $user );
                    }
                    return new WP_Error( ACB_Customer_Model_Resolution::ANTHROPIC_UNAVAILABLE, $last_error );
                }
                if ( stripos( $last_error, '404' ) === false && stripos( $last_error, 'not found' ) === false ) {
                    return new WP_Error( 'REVIEW_PROVIDER_UNAVAILABLE', $last_error );
                }
            }
        }

        return new WP_Error( 'REVIEW_PROVIDER_UNAVAILABLE', $last_error !== '' ? $last_error : 'Reviewer invocation failed.' );
    }

    private static function parse_review_json( string $raw, bool $allow_repair ) {
        if ( preg_match( '/\{[\s\S]*\}/', $raw, $m ) ) {
            $parsed = json_decode( $m[0], true );
            if ( is_array( $parsed ) && isset( $parsed['status'] ) ) {
                return self::normalize_review_schema( $parsed );
            }
        }

        if ( $allow_repair ) {
            $repaired = preg_replace( '/[\x00-\x1F\x7F]/u', '', $raw );
            if ( preg_match( '/\{[\s\S]*\}/', $repaired, $m2 ) ) {
                $parsed = json_decode( $m2[0], true );
                if ( is_array( $parsed ) && isset( $parsed['status'] ) ) {
                    return self::normalize_review_schema( $parsed );
                }
            }
        }

        return new WP_Error( 'REVIEW_PARSE_FAILED', 'Reviewer response was not valid JSON.' );
    }

    private static function normalize_review_schema( array $parsed ): array {
        $parsed['blocking_issues']     = array_values( (array) ( $parsed['blocking_issues'] ?? array() ) );
        $parsed['non_blocking_issues'] = array_values( (array) ( $parsed['non_blocking_issues'] ?? array() ) );
        $parsed['blocking']            = true;
        $parsed['approved_for_client_review'] = ! empty( $parsed['approved_for_client_review'] );
        if ( ! isset( $parsed['score'] ) ) {
            $parsed['score'] = 0;
        }
        return $parsed;
    }
}

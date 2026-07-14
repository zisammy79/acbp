<?php
/**
 * Canonical delivery-gate evidence resolver for article runs.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Article_Run_Delivery_Evidence {

    /**
     * Resolve merged gate evidence from run artifacts (newest canonical keys win).
     */
    public static function resolve( array $run ): array {
        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $canonical   = is_array( $artifacts['delivery_gate_evidence'] ?? null ) ? $artifacts['delivery_gate_evidence'] : array();

        $body_gate = self::first_array(
            $canonical['body_gate'] ?? null,
            $artifacts['m11_body_gate'] ?? null,
            $artifacts['m12_body_gate'] ?? null,
            self::normalize_body_gate( $artifacts['word_count_gate'] ?? null )
        );

        $image_gate = self::first_array(
            $canonical['image_gate'] ?? null,
            $artifacts['m11_image_gate'] ?? null,
            $artifacts['m12_image_readback']['image_gate'] ?? null,
            self::normalize_image_gate( $artifacts['image_manifest'] ?? null )
        );

        $readback = self::first_array(
            $canonical['readback'] ?? null,
            $artifacts['m11_readback'] ?? null,
            $artifacts['m12_readback'] ?? null,
            $artifacts['m12_image_readback']['readback'] ?? null
        );

        $hebrew_review = self::first_array(
            $canonical['hebrew_llm_review'] ?? null,
            $artifacts['m11_hebrew_llm_review'] ?? null,
            $artifacts['m12_hebrew_llm_review'] ?? null,
            $artifacts['hebrew_review'] ?? null
        );

        $yoast_seo_gate = self::first_array(
            $canonical['yoast_seo_gate'] ?? null,
            $artifacts['m11_yoast_seo_gate'] ?? null,
            $artifacts['m12_yoast_seo_gate'] ?? null,
            $artifacts['yoast_seo_gate'] ?? null
        );

        $yoast_readability_gate = self::first_array(
            $canonical['yoast_readability_gate'] ?? null,
            $artifacts['m11_yoast_readability_gate'] ?? null,
            $artifacts['m12_yoast_readability_gate'] ?? null,
            $artifacts['yoast_readability_gate'] ?? null
        );

        $effective = $artifacts['effective_config'] ?? array();
        if ( empty( $effective ) && ! empty( $canonical['effective_config'] ) ) {
            $effective = $canonical['effective_config'];
        }

        $config_values = $effective['values'] ?? array();
        if ( empty( $config_values ) && ! empty( $canonical['effective_config']['values'] ) ) {
            $config_values = $canonical['effective_config']['values'];
        }

        return array(
            'run_id'              => (int) ( $run['id'] ?? 0 ),
            'post_id'             => (int) ( $run['connector_post_id'] ?? 0 ),
            'body_gate'           => $body_gate,
            'image_gate'          => $image_gate,
            'readback'            => $readback,
            'hebrew_llm_review'   => $hebrew_review,
            'yoast_seo_gate'      => $yoast_seo_gate,
            'yoast_readability_gate' => $yoast_readability_gate,
            'yoast_seo_meta'      => $artifacts['m12_yoast_seo_meta'] ?? ( $canonical['yoast_seo_meta'] ?? array() ),
            'effective_config'    => $effective,
            'effective_values'    => $config_values,
            'customer_site_guard' => $artifacts['customer_site_guard'] ?? ( $canonical['customer_site_guard'] ?? array() ),
            'image_manifest'      => $artifacts['m12_image_manifest'] ?? ( $image_gate['images'] ?? array() ),
            'draft_update'        => $artifacts['m12_draft_update'] ?? ( $canonical['draft_update'] ?? array() ),
            'third_image_policy'  => $artifacts['m12_third_image_policy'] ?? ( $canonical['third_image_policy'] ?? array() ),
            'content_hash'        => (string) ( $run['content_hash'] ?? $run['readback_hash'] ?? '' ),
            'readback_hash'       => (string) ( $run['readback_hash'] ?? '' ),
        );
    }

    /**
     * Merge M1.2 slice evidence into run artifacts and persist delivery_gate_evidence.
     */
    public static function merge_m12_slice( int $run_id, array $slice ): array {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return array( 'merged' => false, 'error' => 'acb_run_missing' );
        }

        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();

        if ( ! empty( $slice['body_gate'] ) ) {
            $artifacts['m12_body_gate'] = $slice['body_gate'];
            $artifacts['word_count_gate'] = array(
                'status'         => ! empty( $slice['body_gate']['passed'] ) ? 'pass' : 'fail',
                'word_count'     => (int) ( $slice['body_gate']['word_count'] ?? 0 ),
                'min_word_count' => (int) ( $slice['effective_values']['min_word_count'] ?? 800 ),
                'passed'         => ! empty( $slice['body_gate']['passed'] ),
                'blocking'       => true,
            );
        }

        if ( ! empty( $slice['image_gate'] ) ) {
            $artifacts['image_manifest'] = $slice['image_gate'];
            $artifacts['m12_image_manifest'] = $slice['image_manifest'] ?? ( $slice['image_gate']['images'] ?? array() );
        }

        if ( ! empty( $slice['readback'] ) ) {
            $artifacts['m12_readback'] = $slice['readback'];
        }

        if ( ! empty( $slice['draft_update'] ) ) {
            $artifacts['m12_draft_update'] = $slice['draft_update'];
        }

        if ( ! empty( $slice['hebrew_llm_review'] ) ) {
            $artifacts['m12_hebrew_llm_review'] = $slice['hebrew_llm_review'];
            $artifacts['hebrew_review']         = $slice['hebrew_llm_review'];
        }

        if ( ! empty( $slice['third_image_policy'] ) ) {
            $artifacts['m12_third_image_policy'] = $slice['third_image_policy'];
        }

        if ( ! empty( $slice['effective_config'] ) ) {
            $artifacts['effective_config'] = $slice['effective_config'];
        }

        if ( ! empty( $slice['customer_site_guard'] ) ) {
            $artifacts['customer_site_guard'] = $slice['customer_site_guard'];
        }

        $update = array( 'artifacts' => $artifacts );
        if ( ! empty( $slice['readback']['content_hash'] ) ) {
            $update['content_hash']  = (string) $slice['readback']['content_hash'];
            $update['readback_hash'] = (string) $slice['readback']['content_hash'];
        }

        ACB_Article_Run::update( $run_id, $update );

        $evidence = self::build_delivery_gate_evidence( $run_id, array() );
        $gates_passed = self::all_quality_gates_passed( $evidence );

        ACB_Article_Run::update(
            $run_id,
            array(
                'quality_report' => array(
                    'gates_passed' => $gates_passed,
                    'checked_at'   => gmdate( 'c' ),
                    'stages'       => array(
                        'body_gate'     => ( $evidence['body_gate'] ?? '' ) === 'pass',
                        'image_gate'    => ( $evidence['image_gate'] ?? '' ) === 'pass',
                        'readback_gate' => ( $evidence['readback_gate'] ?? '' ) === 'pass',
                        'hebrew_review' => ( $evidence['hebrew_llm_review'] ?? '' ) === 'pass',
                    ),
                    'policy_versions' => array(
                        'delivery_evidence' => '2026-06-19-m12-delivery-v1',
                    ),
                ),
                'artifacts' => array_merge( $artifacts, array( 'delivery_gate_evidence' => $evidence ) ),
            )
        );

        return array(
            'merged'                => true,
            'delivery_gate_evidence'=> $evidence,
            'quality_gates_passed'  => $gates_passed,
        );
    }

    /**
     * Merge M1.2 Yoast slice evidence into run artifacts.
     */
    public static function merge_m12_yoast_slice( int $run_id, array $slice ): array {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return array( 'merged' => false, 'error' => 'acb_run_missing' );
        }

        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();

        if ( ! empty( $slice['readback'] ) ) {
            $artifacts['m12_readback'] = $slice['readback'];
        }
        if ( ! empty( $slice['yoast_seo_meta'] ) ) {
            $artifacts['m12_yoast_seo_meta'] = $slice['yoast_seo_meta'];
        }
        if ( ! empty( $slice['yoast_seo_gate'] ) ) {
            $artifacts['m12_yoast_seo_gate'] = $slice['yoast_seo_gate'];
            $artifacts['yoast_seo_gate']     = $slice['yoast_seo_gate'];
        }
        if ( ! empty( $slice['yoast_readability_gate'] ) ) {
            $artifacts['m12_yoast_readability_gate'] = $slice['yoast_readability_gate'];
            $artifacts['yoast_readability_gate']     = $slice['yoast_readability_gate'];
        }
        if ( ! empty( $slice['yoast_rewrite'] ) ) {
            $artifacts['m12_yoast_rewrite'] = $slice['yoast_rewrite'];
        }
        if ( ! empty( $slice['hebrew_llm_review'] ) ) {
            $artifacts['m12_hebrew_llm_review'] = $slice['hebrew_llm_review'];
            $artifacts['hebrew_review']         = $slice['hebrew_llm_review'];
        }
        if ( ! empty( $slice['draft_update'] ) ) {
            $artifacts['m12_yoast_draft_update'] = $slice['draft_update'];
        }
        if ( ! empty( $slice['effective_config'] ) ) {
            $artifacts['effective_config'] = $slice['effective_config'];
        }
        if ( ! empty( $slice['customer_site_guard'] ) ) {
            $artifacts['customer_site_guard'] = $slice['customer_site_guard'];
        }

        $update = array( 'artifacts' => $artifacts );
        if ( ! empty( $slice['readback']['content_hash'] ) ) {
            $update['content_hash']  = (string) $slice['readback']['content_hash'];
            $update['readback_hash'] = (string) $slice['readback']['content_hash'];
        }

        ACB_Article_Run::update( $run_id, $update );

        $evidence = self::build_delivery_gate_evidence( $run_id, array() );
        $gates_passed = self::all_quality_gates_passed( $evidence );

        ACB_Article_Run::update(
            $run_id,
            array(
                'quality_report' => array(
                    'gates_passed' => $gates_passed,
                    'checked_at'   => gmdate( 'c' ),
                    'stages'       => array(
                        'body_gate'            => ( $evidence['body_gate'] ?? '' ) === 'pass',
                        'image_gate'           => ( $evidence['image_gate'] ?? '' ) === 'pass',
                        'readback_gate'        => ( $evidence['readback_gate'] ?? '' ) === 'pass',
                        'hebrew_review'        => ( $evidence['hebrew_llm_review'] ?? '' ) === 'pass',
                        'yoast_seo_gate'       => ( $evidence['yoast_seo_gate'] ?? '' ) === 'pass',
                        'yoast_readability_gate'=> ( $evidence['yoast_readability_gate'] ?? '' ) === 'pass',
                    ),
                    'policy_versions' => array(
                        'delivery_evidence' => '2026-06-19-m12-yoast-v1',
                    ),
                ),
                'artifacts' => array_merge( $artifacts, array( 'delivery_gate_evidence' => $evidence ) ),
            )
        );

        return array(
            'merged'                => true,
            'delivery_gate_evidence'=> $evidence,
            'quality_gates_passed'  => $gates_passed,
        );
    }

    /**
     * Merge M1.1 completion slice evidence into run artifacts.
     */
    public static function merge_m11_slice( int $run_id, array $slice ): array {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return array( 'merged' => false, 'error' => 'acb_run_missing' );
        }

        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $map = array(
            'm11_body_gate'          => 'body_gate',
            'm11_image_manifest'     => 'image_manifest',
            'm11_readback'           => 'readback',
            'm11_hebrew_llm_review'  => 'hebrew_llm_review',
            'm11_yoast_seo_meta'     => 'yoast_seo_meta',
            'm11_yoast_seo_gate'     => 'yoast_seo_gate',
            'm11_yoast_readability_gate' => 'yoast_readability_gate',
            'm11_yoast_rewrite'      => 'yoast_rewrite',
            'm11_draft_update'       => 'draft_update',
            'm11_generation'         => 'generation',
            'm11_research_packet'    => 'research_packet',
            'm11_section_plan'       => 'section_plan',
        );
        foreach ( $map as $artifact_key => $slice_key ) {
            if ( ! empty( $slice[ $slice_key ] ) ) {
                $artifacts[ $artifact_key ] = $slice[ $slice_key ];
            }
        }
        if ( ! empty( $slice['image_gate'] ) ) {
            $artifacts['image_manifest'] = $slice['image_gate'];
            $artifacts['m11_image_gate'] = $slice['image_gate'];
        }
        if ( ! empty( $slice['effective_config'] ) ) {
            $artifacts['effective_config'] = $slice['effective_config'];
        }
        if ( ! empty( $slice['customer_site_guard'] ) ) {
            $artifacts['customer_site_guard'] = $slice['customer_site_guard'];
        }

        $update = array( 'artifacts' => $artifacts );
        if ( ! empty( $slice['readback']['content_hash'] ) ) {
            $update['content_hash']  = (string) $slice['readback']['content_hash'];
            $update['readback_hash'] = (string) $slice['readback']['content_hash'];
        }

        ACB_Article_Run::update( $run_id, $update );

        $evidence = self::build_delivery_gate_evidence( $run_id, array() );
        $gates_passed = self::all_quality_gates_passed( $evidence );

        ACB_Article_Run::update(
            $run_id,
            array(
                'quality_report' => array(
                    'gates_passed' => $gates_passed,
                    'checked_at'   => gmdate( 'c' ),
                    'policy_versions' => array( 'delivery_evidence' => '2026-06-19-m11-completion-v1' ),
                ),
                'artifacts' => array_merge( $artifacts, array( 'delivery_gate_evidence' => $evidence ) ),
            )
        );

        return array(
            'merged'                => true,
            'delivery_gate_evidence'=> $evidence,
            'quality_gates_passed'  => $gates_passed,
        );
    }

    /**
     * Merge M1.1 polish / client-review lock slice evidence.
     */
    public static function merge_m11_polish_slice( int $run_id, array $slice ): array {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return array( 'merged' => false, 'error' => 'acb_run_missing' );
        }

        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $map = array(
            'm11_polish_artifact_scan_before'  => 'artifact_scan_before',
            'm11_polish_artifact_scan_after'   => 'artifact_scan_after',
            'm11_polish_artifact_scan_final' => 'artifact_scan_final',
            'm11_polish_cleanup_diff'          => 'artifact_cleanup_diff',
            'm11_polish_artifact_result'       => 'artifact_result',
            'm11_polish_body_gate'             => 'body_gate',
            'm11_polish_image_gate'            => 'image_gate',
            'm11_polish_readback'              => 'readback',
            'm11_polish_hebrew_review'         => 'hebrew_llm_review',
            'm11_polish_yoast_seo_meta'        => 'yoast_seo_meta',
            'm11_polish_yoast_seo_gate'        => 'yoast_seo_gate',
            'm11_polish_yoast_readability_gate'=> 'yoast_readability_gate',
            'm11_polish_draft_update'          => 'draft_update',
            'm11_client_review_lock'           => 'client_review_lock',
            'm11_yoast_ui_confirmation'        => 'yoast_ui_confirmation',
        );
        foreach ( $map as $artifact_key => $slice_key ) {
            if ( array_key_exists( $slice_key, $slice ) && $slice[ $slice_key ] !== null && $slice[ $slice_key ] !== '' ) {
                $artifacts[ $artifact_key ] = $slice[ $slice_key ];
            }
        }

        $update = array( 'artifacts' => $artifacts );
        if ( ! empty( $slice['readback']['content_hash'] ) ) {
            $update['content_hash']  = (string) $slice['readback']['content_hash'];
            $update['readback_hash'] = (string) $slice['readback']['content_hash'];
        }
        if ( ! empty( $slice['client_review_lock'] ) ) {
            $update['client_review_ready'] = true;
            $update['client_review_status'] = 'M1.1_CLIENT_REVIEW_READY';
        }

        ACB_Article_Run::update( $run_id, $update );

        return array(
            'merged'               => true,
            'client_review_lock'   => $slice['client_review_lock'] ?? array(),
            'client_review_ready'  => ! empty( $slice['client_review_lock'] ),
        );
    }

    /**
     * Merge M1.1 persona / soul layer slice evidence.
     */
    public static function merge_m11_persona_slice( int $run_id, array $slice ): array {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return array( 'merged' => false, 'error' => 'acb_run_missing' );
        }

        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $map = array(
            'm11_persona_baseline'            => 'baseline',
            'm11_seo_aeo_reader_before'       => 'seo_aeo_reader_before',
            'm11_seo_aeo_reader_after'        => 'seo_aeo_reader_after',
            'm11_persona_diagnosis'           => 'persona_diagnosis',
            'm11_persona_diff'                => 'persona_diff',
            'm11_persona_gate'                => 'persona_gate',
            'm11_persona_body_gate'           => 'body_gate',
            'm11_persona_image_gate'          => 'image_gate',
            'm11_persona_readback'            => 'readback',
            'm11_persona_hebrew_review'       => 'hebrew_llm_review',
            'm11_persona_yoast_seo_meta'      => 'yoast_seo_meta',
            'm11_persona_yoast_seo_gate'      => 'yoast_seo_gate',
            'm11_persona_yoast_readability_gate' => 'yoast_readability_gate',
            'm11_persona_draft_update'        => 'draft_update',
            'm11_persona_client_review_lock'  => 'client_review_lock',
            'm11_persona_yoast_ui_confirmation' => 'yoast_ui_confirmation',
            'm11_persona_effective_config'    => 'effective_config',
            'm11_persona_config'              => 'persona_config',
        );
        foreach ( $map as $artifact_key => $slice_key ) {
            if ( array_key_exists( $slice_key, $slice ) && $slice[ $slice_key ] !== null && $slice[ $slice_key ] !== '' ) {
                $artifacts[ $artifact_key ] = $slice[ $slice_key ];
            }
        }

        $update = array( 'artifacts' => $artifacts );
        if ( ! empty( $slice['readback']['content_hash'] ) ) {
            $update['content_hash']  = (string) $slice['readback']['content_hash'];
            $update['readback_hash'] = (string) $slice['readback']['content_hash'];
        }
        if ( ! empty( $slice['client_review_lock'] ) ) {
            $update['client_review_ready'] = true;
            $update['client_review_status'] = 'M1.1_CLIENT_REVIEW_READY';
        }
        if ( ! empty( $slice['persona_gate']['persona_score'] ) ) {
            $update['persona_gate_score'] = (int) $slice['persona_gate']['persona_score'];
        }

        ACB_Article_Run::update( $run_id, $update );

        return array(
            'merged'              => true,
            'persona_gate_status'=> $slice['persona_gate']['status'] ?? 'unknown',
        );
    }

    /**
     * Merge M1.1 final client-confirmation slice evidence.
     */
    public static function merge_m11_final_confirmation_slice( int $run_id, array $slice ): array {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return array( 'merged' => false, 'error' => 'acb_run_missing' );
        }

        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $map = array(
            'm11_final_h2_scan_before'        => 'h2_scan_before',
            'm11_final_h2_fix'                => 'h2_fix',
            'm11_final_h2_scan_after'         => 'h2_scan_after',
            'm11_final_readback'              => 'readback',
            'm11_final_hebrew_review'         => 'hebrew_llm_review',
            'm11_final_persona_gate'          => 'persona_gate',
            'm11_final_readability'           => 'readability',
            'm11_final_seo_aeo_reader'        => 'seo_aeo_reader',
            'm11_final_draft_update'          => 'draft_update',
            'm11_final_client_review_lock'    => 'client_review_lock',
            'm11_final_yoast_ui_confirmation' => 'yoast_ui_confirmation',
        );
        foreach ( $map as $artifact_key => $slice_key ) {
            if ( array_key_exists( $slice_key, $slice ) && $slice[ $slice_key ] !== null && $slice[ $slice_key ] !== '' ) {
                $artifacts[ $artifact_key ] = $slice[ $slice_key ];
            }
        }

        $update = array( 'artifacts' => $artifacts );
        if ( ! empty( $slice['readback']['content_hash'] ) ) {
            $update['content_hash']  = (string) $slice['readback']['content_hash'];
            $update['readback_hash'] = (string) $slice['readback']['content_hash'];
        }
        if ( ! empty( $slice['client_review_lock'] ) ) {
            $update['client_review_ready'] = true;
            $update['client_review_status'] = 'M1.1_CLIENT_REVIEW_READY';
        }

        ACB_Article_Run::update( $run_id, $update );

        return array(
            'merged'               => true,
            'client_review_ready'  => ! empty( $slice['client_review_lock'] ),
        );
    }

    public static function build_delivery_gate_evidence( int $run_id, array $slice = array() ): array {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return array();
        }

        $overlay = array_filter( array(
            'm12_body_gate'          => $slice['body_gate'] ?? null,
            'image_manifest'         => $slice['image_gate'] ?? null,
            'm12_readback'           => $slice['readback'] ?? null,
            'm12_hebrew_llm_review'  => $slice['hebrew_llm_review'] ?? null,
            'm12_third_image_policy' => $slice['third_image_policy'] ?? null,
            'effective_config'       => $slice['effective_config'] ?? null,
        ) );

        $merged = self::resolve( empty( $overlay ) ? $run : array_merge( $run, array(
            'artifacts' => array_merge( $run['artifacts'] ?? array(), $overlay ),
        ) ) );

        $config          = $merged['effective_values'];
        $readback_status = (string) ( $merged['readback']['post_status'] ?? '' );
        $hebrew_status   = self::hebrew_review_status( $merged['hebrew_llm_review'] );
        $decision        = ACB_Delivery_Accounting::evaluate_delivery_decision( (int) $run['customer_id'], $run_id, $run );

        return array(
            'run_id'             => (int) ( $run['id'] ?? 0 ),
            'body_gate'          => self::gate_label( $merged['body_gate'] ),
            'image_gate'         => self::gate_label( $merged['image_gate'] ),
            'readback_gate'      => ! empty( $merged['readback']['content_hash'] ) ? 'pass' : 'fail',
            'hebrew_llm_review'  => $hebrew_status,
            'yoast_seo_gate'     => self::gate_label( $merged['yoast_seo_gate'] ),
            'yoast_readability_gate' => self::gate_label( $merged['yoast_readability_gate'] ),
            'delivery_policy'    => (string) ( $config['delivery_requires_publish_or_approved_state'] ?? 'approved_draft' ),
            'post_id'            => (int) ( $run['connector_post_id'] ?? 0 ),
            'post_status'        => $readback_status,
            'third_image_policy' => $merged['third_image_policy']['decision'] ?? '',
            'delivery_decision'  => $decision['code'] ?? '',
            'delivery_message'   => $decision['message'] ?? '',
            'merged_at'          => gmdate( 'c' ),
        );
    }

    public static function evaluate_third_image_policy( array $image_manifest, array $readback, array $effective_values ): array {
        $images_per_post = (int) ( $effective_values['images_per_post'] ?? 0 );
        $embedded        = array_map( 'intval', (array) ( $readback['embedded_media'] ?? array() ) );
        $featured        = (int) ( $readback['featured_media'] ?? 0 );
        $manifest_ids    = array();
        $in_body_manifest = array();

        foreach ( $image_manifest as $entry ) {
            if ( ! is_array( $entry ) ) {
                continue;
            }
            $id = (int) ( $entry['wordpress_media_id'] ?? $entry['media_id'] ?? 0 );
            if ( $id > 0 ) {
                $manifest_ids[] = $id;
            }
            if ( ( $entry['placement'] ?? '' ) === 'in_body' && $id > 0 ) {
                $in_body_manifest[] = $id;
            }
        }

        $unused = array_values( array_diff( $manifest_ids, $embedded, array( $featured ) ) );
        $embedded_in_body = array_values( array_intersect( $embedded, $in_body_manifest ) );
        $required_in_body_embeds = ! empty( $effective_values['require_in_body_images'] ) ? 1 : 0;

        if ( $required_in_body_embeds > 0 && empty( $embedded_in_body ) ) {
            return array(
                'decision'              => 'block_missing_in_body_embed',
                'blocking'              => true,
                'required_in_body_embeds' => $required_in_body_embeds,
                'embedded_in_body'      => $embedded_in_body,
                'unused_uploaded_media' => $unused,
            );
        }

        return array(
            'decision'              => 'uploaded_extra_unused_allowed',
            'blocking'              => false,
            'images_per_post'       => $images_per_post,
            'manifest_count'        => count( $manifest_ids ),
            'embedded_in_body'      => $embedded_in_body,
            'unused_uploaded_media' => $unused,
            'note'                  => 'Policy requires manifest entries and at least one in-body embed; extra uploads are non-blocking.',
        );
    }

    private static function all_quality_gates_passed( array $evidence ): bool {
        return ( $evidence['body_gate'] ?? '' ) === 'pass'
            && ( $evidence['image_gate'] ?? '' ) === 'pass'
            && ( $evidence['readback_gate'] ?? '' ) === 'pass'
            && ( $evidence['hebrew_llm_review'] ?? '' ) === 'pass'
            && ( $evidence['yoast_seo_gate'] ?? '' ) === 'pass'
            && ( $evidence['yoast_readability_gate'] ?? '' ) === 'pass';
    }

    private static function gate_label( ?array $gate ): string {
        if ( ! is_array( $gate ) ) {
            return 'fail';
        }
        if ( ! empty( $gate['passed'] ) || ( $gate['status'] ?? '' ) === 'pass' ) {
            return 'pass';
        }
        return 'fail';
    }

    private static function hebrew_review_status( ?array $review ): string {
        if ( ! is_array( $review ) ) {
            return 'fail';
        }
        if ( ( $review['status'] ?? '' ) === 'pass' || ! empty( $review['passed'] ) ) {
            return 'pass';
        }
        if ( ! empty( $review['llm_review']['status'] ) && $review['llm_review']['status'] === 'pass' ) {
            return 'pass';
        }
        return 'fail';
    }

    private static function normalize_body_gate( ?array $word_gate ): ?array {
        if ( ! is_array( $word_gate ) || empty( $word_gate ) ) {
            return null;
        }
        return array(
            'passed'     => ( $word_gate['status'] ?? '' ) === 'pass' || ! empty( $word_gate['passed'] ),
            'status'     => ( $word_gate['status'] ?? '' ) === 'pass' ? 'pass' : 'fail',
            'word_count' => (int) ( $word_gate['word_count'] ?? 0 ),
        );
    }

    private static function normalize_image_gate( ?array $image ): ?array {
        if ( ! is_array( $image ) || empty( $image ) ) {
            return null;
        }
        if ( isset( $image['passed'] ) || isset( $image['status'] ) ) {
            return $image;
        }
        return null;
    }

    private static function first_array( ...$candidates ): array {
        foreach ( $candidates as $candidate ) {
            if ( is_array( $candidate ) && ! empty( $candidate ) ) {
                return $candidate;
            }
        }
        return array();
    }
}

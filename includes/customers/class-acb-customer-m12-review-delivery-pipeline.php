<?php
/**
 * M1.2 Hebrew LLM review, artifact merge, and delivery gate re-evaluation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M12_Review_Delivery_Pipeline {

    const RUN_ID = 2;

    const DRAFT_POST_ID = 10940;

    const EXPECTED_READBACK_HASH = '0c8f3d489a765dc5ea544c5daeb87810941990b8c02db6ccc371f75ee08ceb59';

    const SLOT = 'M1.2';

    /**
     * @return array|WP_Error
     */
    public static function execute( int $customer_id, array $options = array() ) {
        $baseline_only = ! empty( $options['baseline_only'] );

        if ( ! ACB_Customer_Site_Guard::is_pinned_customer( $customer_id ) ) {
            return new WP_Error( 'acb_m12_scope', 'This pipeline is scoped to a pinned campaign customer.' );
        }

        $run = ACB_Article_Run::get( self::RUN_ID );
        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_run_missing', 'M1.2 run 2 not found for customer.' );
        }

        if ( (int) ( $run['connector_post_id'] ?? 0 ) !== self::DRAFT_POST_ID ) {
            return new WP_Error( 'acb_post_scope', 'Run 2 connector post is not draft 10940.' );
        }

        $site_url = rtrim( (string) ( ACB_Customer_Manager::get( $customer_id )['site_url'] ?? '' ), '/' );
        $guard    = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'           => $site_url,
                'publication_target_url'  => $site_url,
                'media_upload_target_url' => $site_url,
            )
        );
        if ( is_wp_error( $guard ) ) {
            return $guard;
        }

        $candidate = ACB_M12_Candidate_Loader::load( $options['candidate_artifact'] ?? null );
        if ( is_wp_error( $candidate ) ) {
            return $candidate;
        }

        $slice_evidence = self::load_prior_slice_evidence( $options['prior_evidence_path'] ?? null );
        $image_manifest = (array) ( $slice_evidence['image_manifest'] ?? array() );
        $image_gate     = (array) ( $slice_evidence['image_gate'] ?? array() );
        $body_gate      = (array) ( $slice_evidence['body_gate'] ?? array() );
        $draft_update   = (array) ( $slice_evidence['draft_update'] ?? array() );

        $readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $readback ) ) {
            return $readback;
        }

        $effective        = ACB_Article_Pipeline_Config::resolve( $customer_id );
        $effective_values = $effective['values'];
        $settings         = get_option( 'acb_settings', array() );

        if ( empty( $body_gate ) ) {
            $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
            $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( self::SLOT ) : null;
            $research     = ACB_Customer_Research_Packet::build( $customer_id, self::SLOT, $base_payload );
            $section_plan = is_wp_error( $research ) ? array() : ACB_Customer_Article_Section_Plan::build( $research, $effective_values );
            $body_gate    = ACB_Customer_Article_Body_Gate::evaluate(
                (string) $candidate['html'],
                $effective_values,
                is_wp_error( $research ) ? array() : $research,
                is_wp_error( $section_plan ) ? array() : $section_plan
            );
        }

        if ( empty( $image_gate ) && ! empty( $image_manifest ) ) {
            $image_gate = ACB_Article_Pipeline_Config::evaluate_image_manifest( $image_manifest, $effective_values, $settings );
        }

        $hash_match = hash_equals( self::EXPECTED_READBACK_HASH, (string) ( $readback['content_hash'] ?? '' ) )
            || hash_equals( (string) $candidate['content_hash'], (string) ( $readback['content_hash'] ?? '' ) );

        $third_image_policy = ACB_Article_Run_Delivery_Evidence::evaluate_third_image_policy(
            $image_manifest,
            $readback,
            $effective_values
        );

        $delivery_summary = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );

        $baseline = array(
            'status'               => 'baseline',
            'candidate_checksum'   => $candidate['artifact_checksum'],
            'candidate_word_count' => $candidate['word_count'],
            'body_gate'            => $body_gate,
            'image_manifest_count' => count( $image_manifest ),
            'image_gate'           => $image_gate,
            'readback'             => array(
                'post_id'      => $readback['post_id'],
                'post_status'  => $readback['post_status'],
                'word_count'   => $readback['word_count'],
                'content_hash' => $readback['content_hash'],
                'featured_media' => $readback['featured_media'],
                'embedded_media' => $readback['embedded_media'],
            ),
            'hash_match'           => $hash_match,
            'third_image_policy'   => $third_image_policy,
            'delivery_summary'     => $delivery_summary,
            'customer_site_guard'  => $guard,
        );

        if ( $baseline_only ) {
            return $baseline;
        }

        if ( ! $hash_match ) {
            return new WP_Error( 'acb_readback_hash_mismatch', 'Read-back content no longer matches expected candidate hash.' );
        }

        if ( ( $readback['post_status'] ?? '' ) !== 'draft' ) {
            return new WP_Error( 'acb_draft_not_draft', 'Draft 10940 is not in draft status.' );
        }

        $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
        $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( self::SLOT ) : null;
        $research     = ACB_Customer_Research_Packet::build( $customer_id, self::SLOT, $base_payload );
        if ( is_wp_error( $research ) ) {
            return $research;
        }

        $manifest_summary = self::summarize_manifest( $image_manifest );
        $writer_id        = (string) ( $run['artifacts']['m12_generation']['writer']['invocation_id'] ?? 'm12-writer-run-2' );

        $hebrew_review = ACB_Customer_Hebrew_Review::review_readback(
            $readback,
            $effective_values,
            $research,
            $body_gate,
            $manifest_summary,
            array( 'writer_invocation_id' => $writer_id )
        );
        if ( is_wp_error( $hebrew_review ) ) {
            return $hebrew_review;
        }

        $merge_payload = array(
            'body_gate'            => $body_gate,
            'image_gate'           => $image_gate,
            'image_manifest'       => $image_manifest,
            'readback'             => $readback,
            'draft_update'         => $draft_update,
            'hebrew_llm_review'    => $hebrew_review,
            'third_image_policy'   => $third_image_policy,
            'effective_config'     => $effective,
            'effective_values'     => $effective_values,
            'customer_site_guard'  => $guard,
        );

        $merge_result = ACB_Article_Run_Delivery_Evidence::merge_m12_slice( self::RUN_ID, $merge_payload );

        $run_after = ACB_Article_Run::get( self::RUN_ID );
        $delivery_decision = ACB_Delivery_Accounting::evaluate_delivery_decision( $customer_id, self::RUN_ID, $run_after );
        $delivery_check    = ACB_Delivery_Accounting::can_record_delivery( $customer_id, self::RUN_ID );

        $reviewer_resolution = $hebrew_review['llm_review']['model_resolution'] ?? array();

        return array(
            'status'                 => 'completed',
            'customer_site_guard'    => $guard,
            'candidate'              => array(
                'artifact_checksum' => $candidate['artifact_checksum'],
                'word_count'        => $candidate['word_count'],
            ),
            'readback'               => $readback,
            'readback_hash_match'    => $hash_match,
            'body_gate'              => $body_gate,
            'image_gate'             => $image_gate,
            'third_image_policy'     => $third_image_policy,
            'reviewer_resolution'    => $reviewer_resolution,
            'hebrew_llm_review'      => $hebrew_review,
            'artifact_merge'         => $merge_result,
            'delivery_gate_evidence' => $merge_result['delivery_gate_evidence'] ?? array(),
            'delivery_decision'      => $delivery_decision,
            'delivery_check'         => is_wp_error( $delivery_check ) ? array( 'error' => $delivery_check->get_error_code() ) : array( 'passed' => true ),
            'delivery_summary'       => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
            'draft_post_id'          => self::DRAFT_POST_ID,
            'run_id'                 => self::RUN_ID,
        );
    }

    private static function load_prior_slice_evidence( ?string $path ): array {
        $path = $path ?: ACB_PLUGIN_DIR . 'scripts/evidence/m12_image_readback_slice.json';
        if ( ! is_readable( $path ) ) {
            return array();
        }
        $data = json_decode( file_get_contents( $path ), true );
        if ( ! is_array( $data ) ) {
            return array();
        }
        $result = $data['result'] ?? $data;
        return array(
            'image_manifest' => (array) ( $result['image_manifest'] ?? array() ),
            'image_gate'     => (array) ( $result['image_gate'] ?? array() ),
            'body_gate'      => (array) ( $result['body_gate'] ?? array() ),
            'draft_update'   => (array) ( $result['draft_update'] ?? array() ),
        );
    }

    private static function summarize_manifest( array $manifest ): array {
        $summary = array();
        foreach ( $manifest as $entry ) {
            if ( ! is_array( $entry ) ) {
                continue;
            }
            $summary[] = array(
                'provider'  => $entry['provider'] ?? '',
                'placement' => $entry['placement'] ?? '',
                'media_id'  => (int) ( $entry['wordpress_media_id'] ?? $entry['media_id'] ?? 0 ),
                'alt_he'    => $entry['alt_he'] ?? $entry['alt_text_he'] ?? '',
                'license'   => $entry['license'] ?? $entry['licence'] ?? '',
            );
        }
        return $summary;
    }
}

<?php
/**
 * M1.1 first article completion pipeline (F0–F10).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M11_Completion_Pipeline {

    const RUN_ID = 1;

    const DRAFT_POST_ID = 10939;

    const FORBIDDEN_POST_IDS = array( 10940, 10941, 10942 );

    const SLOT = 'M1.1';

    const POST_SCOPE = array(
        'allowed_post_id'    => 10939,
        'forbidden_post_ids' => array( 10940, 10941, 10942 ),
    );

    /**
     * @return array|WP_Error
     */
    public static function execute( int $customer_id, array $options = array() ) {
        $baseline_only = ! empty( $options['baseline_only'] );
        $dry_run       = ! empty( $options['dry_run'] ) || getenv( 'ACB_DRY_RUN' ) === '1';

        if ( ! ACB_Customer_Site_Guard::is_pinned_customer( $customer_id ) ) {
            return new WP_Error( 'acb_m11_scope', 'This pipeline is scoped to a pinned campaign customer.' );
        }

        $run = ACB_Article_Run::get( self::RUN_ID );
        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_run_missing', 'M1.1 run 1 not found for customer.' );
        }

        $site_url = rtrim( (string) ( ACB_Customer_Manager::get( $customer_id )['site_url'] ?? '' ), '/' );
        $guard    = self::customer_guard( $customer_id, $site_url );
        if ( is_wp_error( $guard ) ) {
            return $guard;
        }

        $readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $readback ) ) {
            if ( $readback->get_error_code() === 'acb_readback_failed' || stripos( $readback->get_error_message(), '404' ) !== false ) {
                return new WP_Error( 'M11_DRAFT_NOT_FOUND', 'Draft 10939 could not be read.', $readback->get_error_data() );
            }
            return $readback;
        }

        $yoast_read = ACB_Connector_Readback::fetch_yoast_meta( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $yoast_read ) ) {
            $yoast_read = array();
        }

        $baseline = array(
            'gate'              => 'F0',
            'status'            => 'baseline',
            'run_id'            => self::RUN_ID,
            'post_id'           => self::DRAFT_POST_ID,
            'post_status'       => $readback['post_status'],
            'post_status_note'  => ( $readback['post_status'] ?? '' ) !== 'draft' ? 'revert_to_draft_on_update' : 'already_draft',
            'title'             => $readback['title'],
            'slug'              => $readback['slug'],
            'content_hash'      => $readback['content_hash'],
            'word_count'        => $readback['word_count'],
            'featured_media'    => $readback['featured_media'],
            'embedded_media'    => $readback['embedded_media'],
            'yoast_meta_read'   => $yoast_read,
            'customer_site_guard' => $guard,
            'delivery_summary'  => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
            'connector_version' => '1.2.0',
        );

        if ( $baseline_only ) {
            return $baseline;
        }

        if ( ! in_array( (string) ( $readback['post_status'] ?? '' ), array( 'draft', 'publish', 'pending', 'private' ), true ) ) {
            return new WP_Error( 'M11_DRAFT_NOT_FOUND', 'Post 10939 is not readable as an updatable customer article.' );
        }

        $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
        $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( self::SLOT ) : null;
        if ( ! $base_payload ) {
            return new WP_Error( 'acb_payload_missing', 'M1.1 base payload not found.' );
        }

        $effective        = ACB_Article_Pipeline_Config::resolve( $customer_id );
        $effective_values = $effective['values'];
        $effective_snapshot = array_merge(
            $effective_values,
            array(
                'customer_id'                 => $customer_id,
                'customer_site_url'           => $site_url,
                'article_slot'                => self::SLOT,
                'topic'                       => 'מארז טעימות קפה',
                'yoast_required'              => true,
                'hebrew_llm_review_required'  => true,
                'readback_required'           => true,
                'publication_state'           => 'draft',
            )
        );
        $effective['values'] = $effective_snapshot;
        $effective['checksum'] = hash( 'sha256', wp_json_encode( $effective_snapshot ) );

        $research = ACB_Customer_Research_Packet::build( $customer_id, self::SLOT, $base_payload );
        if ( is_wp_error( $research ) ) {
            return $research;
        }

        $research_guard = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'          => $site_url,
                'publication_target_url' => $site_url,
                'internal_link_urls'     => (array) ( $research['required_internal_links'] ?? array() ),
            )
        );
        if ( is_wp_error( $research_guard ) ) {
            return $research_guard;
        }

        $section_plan = ACB_Customer_Article_Section_Plan::build( $research, $effective_values, self::SLOT );
        if ( is_wp_error( $section_plan ) ) {
            return $section_plan;
        }

        $generated = ACB_Customer_Article_Generator::generate_hebrew_article(
            $research,
            $effective_values,
            $base_payload,
            $section_plan
        );
        if ( is_wp_error( $generated ) ) {
            return $generated;
        }

        $html = (string) $generated['html'];
        $body_gate = ACB_Customer_Article_Body_Gate::evaluate( $html, $effective_values, $research, $section_plan );
        if ( empty( $body_gate['passed'] ) ) {
            return new WP_Error( 'BODY_QUALITY_FAILED', 'M1.1 body gate failed.', array( 'body_gate' => $body_gate ) );
        }

        $settings = get_option( 'acb_settings', array() );
        $rewrite_result = ACB_Yoast_Readability_Gate::rewrite_minimal( $html, $settings );
        if ( is_wp_error( $rewrite_result ) ) {
            return $rewrite_result;
        }
        $html = (string) $rewrite_result['html'];
        $readability = (array) ( $rewrite_result['metrics_after'] ?? ACB_Yoast_Readability_Gate::analyze( $html ) );

        $seo_meta = ACB_Yoast_SEO_Gate::build_m11_metadata( $base_payload );
        $seo_gate = ACB_Yoast_SEO_Gate::evaluate( $html, (string) $base_payload['title'], $seo_meta );
        if ( empty( $seo_gate['passed'] ) ) {
            return new WP_Error( 'YOAST_SEO_BLOCKED', 'SEO gate failed.', array( 'seo_gate' => $seo_gate ) );
        }

        $image_query = 'coffee tasting gift box hebrew';
        $images = ACB_Customer_Stock_Images::acquire_manifest( $effective_values, $image_query, $customer_id );
        if ( is_wp_error( $images ) ) {
            return $images;
        }
        $image_manifest = (array) ( $images['manifest'] ?? array() );
        $image_gate     = ACB_Article_Pipeline_Config::evaluate_image_manifest( $image_manifest, $effective_values, $settings );
        if ( empty( $image_gate['passed'] ) ) {
            return new WP_Error( 'acb_image_gate_failed', 'Image manifest gate failed.', array( 'image_gate' => $image_gate ) );
        }

        $html = ACB_Customer_Stock_Images::inject_images_into_html( $html, $image_manifest );
        $featured_media_id = 0;
        foreach ( $image_manifest as $entry ) {
            if ( ( $entry['placement'] ?? '' ) === 'featured' ) {
                $featured_media_id = (int) ( $entry['wordpress_media_id'] ?? $entry['media_id'] ?? 0 );
                break;
            }
        }

        $manifest_summary = self::summarize_manifest( $image_manifest );
        $review_readback  = array_merge( $readback, array( 'content' => $html, 'title' => (string) $base_payload['title'] ) );
        $hebrew_review = ACB_Customer_Hebrew_Review::review_readback(
            $review_readback,
            $effective_values,
            $research,
            $body_gate,
            $manifest_summary,
            array(
                'writer_invocation_id' => (string) ( $generated['invocation_id'] ?? 'm11-writer-run-1' ),
                'yoast_seo_meta'       => $seo_meta,
                'readability_metrics'  => $readability,
            )
        );
        if ( is_wp_error( $hebrew_review ) ) {
            return $hebrew_review;
        }
        if ( empty( $hebrew_review['passed'] ) ) {
            return new WP_Error( 'HEBREW_REVIEW_BLOCKED', 'Hebrew review failed.', array( 'review' => $hebrew_review ) );
        }

        $meta_map = ACB_Yoast_SEO_Gate::meta_to_rest_payload( $seo_meta );
        $draft_update = null;
        if ( ! $dry_run ) {
            $draft_update = ACB_Connector_Readback::update_draft_post(
                $customer_id,
                self::DRAFT_POST_ID,
                array(
                    'title'          => (string) $base_payload['title'],
                    'content'        => $html,
                    'status'         => 'draft',
                    'slug'           => $seo_meta['slug'] ?? 'marez-teimot-cafe',
                    'featured_media' => $featured_media_id,
                    'meta'           => $meta_map,
                ),
                self::POST_SCOPE
            );
            if ( is_wp_error( $draft_update ) ) {
                return $draft_update;
            }
            if ( (int) ( $draft_update['post_id'] ?? 0 ) !== self::DRAFT_POST_ID ) {
                return new WP_Error( 'acb_post_scope_violation', 'Draft update returned wrong post ID.' );
            }
            if ( ( $draft_update['post_status'] ?? '' ) !== 'draft' ) {
                return new WP_Error( 'acb_draft_publish_blocked', 'Draft update did not preserve draft status.' );
            }
        } else {
            $draft_update = array( 'status' => 'skipped', 'reason' => 'ACB_DRY_RUN' );
        }

        $final_hash = ACB_Article_Run::hash_content( $html );
        $readback_after = $dry_run
            ? array_merge( $review_readback, array(
                'content_hash' => $final_hash,
                'word_count'   => ACB_Article_Pipeline_Config::count_words_html( $html ),
                'post_status'  => 'draft',
                'post_id'      => self::DRAFT_POST_ID,
                'featured_media' => $featured_media_id,
            ) )
            : ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );

        if ( is_wp_error( $readback_after ) ) {
            return $readback_after;
        }

        $hash_match = ACB_Customer_M12_Image_Readback_Pipeline::content_hashes_match(
            $final_hash,
            (string) ( $readback_after['content_hash'] ?? '' ),
            $html,
            (string) ( $readback_after['content'] ?? '' )
        );

        $readability_verify = ACB_Yoast_Readability_Gate::analyze( (string) ( $readback_after['content'] ?? $html ) );
        $seo_verify = ACB_Yoast_SEO_Gate::evaluate(
            (string) ( $readback_after['content'] ?? $html ),
            (string) ( $readback_after['title'] ?? $base_payload['title'] ),
            $seo_meta
        );

        $merge_payload = array(
            'body_gate'              => $body_gate,
            'image_gate'             => $image_gate,
            'image_manifest'         => $image_manifest,
            'readback'               => $readback_after,
            'hebrew_llm_review'      => $hebrew_review,
            'yoast_seo_meta'         => $seo_meta,
            'yoast_seo_gate'         => $seo_verify,
            'yoast_readability_gate' => $readability_verify,
            'yoast_rewrite'          => $rewrite_result,
            'draft_update'           => $draft_update,
            'effective_config'       => $effective,
            'customer_site_guard'    => $guard,
            'generation'             => $generated,
            'research_packet'        => $research,
            'section_plan'           => $section_plan,
        );
        $merge_result = ACB_Article_Run_Delivery_Evidence::merge_m11_slice( self::RUN_ID, $merge_payload );

        $image_provider = '';
        foreach ( $image_manifest as $entry ) {
            if ( ! empty( $entry['provider'] ) ) {
                $image_provider = (string) $entry['provider'];
                break;
            }
        }

        $media_ids = array();
        foreach ( $image_manifest as $entry ) {
            $id = (int) ( $entry['wordpress_media_id'] ?? $entry['media_id'] ?? 0 );
            if ( $id > 0 ) {
                $media_ids[] = $id;
            }
        }

        return array(
            'status'                  => 'completed',
            'gate'                    => 'F1-F10',
            'article_slot'            => self::SLOT,
            'draft_post_id'           => self::DRAFT_POST_ID,
            'draft_edit_url'          => ACB_Customer_Site_Guard::primary_pinned_site_url() . '/wp-admin/post.php?post=' . self::DRAFT_POST_ID . '&action=edit',
            'title'                   => (string) $base_payload['title'],
            'focus_keyphrase'         => $seo_meta['focus_keyphrase'],
            'seo_title'               => $seo_meta['seo_title'],
            'meta_description'        => $seo_meta['meta_description'],
            'word_count'              => (int) ( $readback_after['word_count'] ?? 0 ),
            'image_provider'          => $image_provider,
            'image_media_ids'         => $media_ids,
            'baseline'                => $baseline,
            'effective_config'        => $effective,
            'research_packet'         => $research,
            'section_plan'            => $section_plan,
            'generation'              => $generated,
            'body_gate'               => $body_gate,
            'rewrite'                 => $rewrite_result,
            'readability'             => $readability_verify,
            'seo_gate'                => $seo_verify,
            'hebrew_llm_review'       => $hebrew_review,
            'draft_update'            => $draft_update,
            'readback_after'          => $readback_after,
            'readback_hash_match'     => $hash_match,
            'artifact_merge'          => $merge_result,
            'client_review_ready'     => ! empty( $hebrew_review['approved_for_client_review'] ) || ! empty( $hebrew_review['passed'] ),
            'delivery_accounting'     => array(
                'recorded' => false,
                'reason'   => 'not_authorized_in_m11_slice',
            ),
            'delivery_summary'        => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
            'yoast_ui_confirmation'   => array(
                'status' => 'YOAST_UI_SCORE_OPERATOR_OBSERVED',
                'note'   => 'Operator should confirm Yoast readability in WP editor.',
            ),
            'dry_run'                 => $dry_run,
        );
    }

    private static function customer_guard( int $customer_id, string $site_url ) {
        return ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'           => $site_url,
                'publication_target_url'  => $site_url,
                'media_upload_target_url' => $site_url,
            )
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
            );
        }
        return $summary;
    }
}

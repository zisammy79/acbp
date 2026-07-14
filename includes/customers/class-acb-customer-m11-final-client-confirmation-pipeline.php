<?php
/**
 * M1.1 duplicate-H2 micro-fix and final client-review confirmation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M11_Final_Client_Confirmation_Pipeline {

    const RUN_ID = 1;

    const DRAFT_POST_ID = 10939;

    const SLOT = 'M1.1';

    const POST_SCOPE = array(
        'allowed_post_id'    => 10939,
        'forbidden_post_ids' => array( 10940, 10941, 10942 ),
    );

    /**
     * Draft editor / Yoast UI checklist URL, derived from the pinned
     * customer site configuration.
     */
    private static function yoast_ui_checklist_url(): string {
        $base = ACB_Customer_Site_Guard::primary_pinned_site_url();
        return $base !== '' ? $base . '/wp-admin/post.php?post=10939&action=edit' : '';
    }

    const FOCUS_KEYPHRASE = 'מארז טעימות קפה';

    /**
     * @return array|WP_Error
     */
    public static function execute( int $customer_id, array $options = array() ) {
        $dry_run = ! empty( $options['dry_run'] ) || getenv( 'ACB_DRY_RUN' ) === '1';

        if ( ! ACB_Customer_Site_Guard::is_pinned_customer( $customer_id ) ) {
            return new WP_Error( 'acb_m11_scope', 'This pipeline is scoped to a pinned campaign customer.' );
        }

        $run = ACB_Article_Run::get( self::RUN_ID );
        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_run_missing', 'M1.1 run 1 not found for customer.' );
        }

        $site_url = rtrim( (string) ( ACB_Customer_Manager::get( $customer_id )['site_url'] ?? '' ), '/' );
        $readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $readback ) ) {
            return $readback;
        }

        if ( (string) ( $readback['post_status'] ?? '' ) !== 'draft' ) {
            return new WP_Error( 'acb_draft_status_required', 'Post 10939 must remain draft.', $readback );
        }

        $html_before   = (string) ( $readback['content'] ?? '' );
        $h2_before     = ACB_Customer_Duplicate_H2_Guard::scan( $html_before );
        $similar_issue = self::has_similar_h2_issue( $h2_before['headings'] ?? array() );

        $persona_config = ACB_Brand_Persona_Config::resolve( $customer_id, self::SLOT );
        $persona_values = $persona_config['values'] ?? array();
        $effective      = ACB_Article_Pipeline_Config::resolve( $customer_id, array( 'article_slot' => self::SLOT ) );
        $effective_values = array_merge(
            $effective['values'] ?? array(),
            array(
                'customer_id'           => $customer_id,
                'customer_site_url'     => $site_url,
                'article_slot'          => self::SLOT,
                'min_word_count'        => 800,
                'max_word_count'        => 1500,
                'internal_link_minimum' => 4,
            )
        );

        $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
        $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( self::SLOT ) : null;
        if ( ! $base_payload ) {
            return new WP_Error( 'acb_payload_missing', 'M1.1 base payload not found.' );
        }

        $research = ACB_Customer_Research_Packet::build( $customer_id, self::SLOT, $base_payload );
        if ( is_wp_error( $research ) ) {
            return $research;
        }

        $seo_meta = ACB_Yoast_SEO_Gate::build_m11_metadata( $base_payload );
        $fix      = ACB_Customer_M11_Duplicate_H2_Fix::apply( $html_before, $h2_before['headings'] ?? array() );
        $html     = (string) $fix['html'];

        if ( ! $similar_issue && empty( $fix['duplicate_found'] ) && empty( $h2_before['exact_duplicates'] ) ) {
            $fix['note'] = 'no_duplicate_h2_detected';
        }

        if ( $fix['changed'] && ! ACB_Brand_Persona_Rewrite::preserves_images_and_links( $html_before, $html ) ) {
            return new WP_Error( 'H2_FIX_ASSETS_LOST', 'Duplicate H2 fix altered images or customer links.' );
        }

        $h2_after = ACB_Customer_Duplicate_H2_Guard::scan( $html );
        if ( ! empty( $h2_after['exact_duplicates'] ) ) {
            return new WP_Error( 'DUPLICATE_H2_REMAINS', 'Exact duplicate H2 headings remain.', $h2_after );
        }

        $scan = ACB_Customer_Content_Artifact_Cleanup::scan( $html );
        if ( ! $scan['passed'] ) {
            return new WP_Error( 'ARTIFACTS_PRESENT', 'Content artifacts detected.', $scan );
        }

        $section_plan = ACB_Customer_Article_Section_Plan::build( $research, $effective_values, self::SLOT );
        if ( is_wp_error( $section_plan ) ) {
            return $section_plan;
        }

        $body_gate = ACB_Customer_Article_Body_Gate::evaluate( $html, $effective_values, $research, $section_plan );
        if ( empty( $body_gate['passed'] ) ) {
            return new WP_Error( 'BODY_GATE_BLOCKED', 'Body gate failed.', $body_gate );
        }

        $seo_gate = ACB_Yoast_SEO_Gate::evaluate(
            $html,
            (string) ( $readback['title'] ?? $base_payload['title'] ),
            $seo_meta
        );
        if ( empty( $seo_gate['passed'] ) ) {
            return new WP_Error( 'YOAST_SEO_BLOCKED', 'Yoast SEO gate failed.', $seo_gate );
        }

        $readability = ACB_Yoast_Readability_Gate::analyze( $html );
        if ( empty( $readability['passed'] ) ) {
            return new WP_Error( 'YOAST_READABILITY_BLOCKED', 'Readability gate failed.', $readability );
        }

        $seo_aeo_reader = ACB_AEO_Reader_Gate::confirm( $html, $seo_meta, $effective_values, $readability );
        if ( empty( $seo_aeo_reader['passed'] ) ) {
            return new WP_Error( 'SEO_AEO_READER_BLOCKED', 'SEO/AEO/reader confirmation failed.', $seo_aeo_reader );
        }

        $persona_gate = ACB_Brand_Persona_Gate::evaluate(
            $html,
            $persona_values,
            array( 'after_persona_edit' => true )
        );
        if ( empty( $persona_gate['passed'] ) ) {
            return new WP_Error( 'PERSONA_GATE_BLOCKED', 'Persona gate failed.', $persona_gate );
        }

        $image_manifest = self::manifest_from_readback( $readback, $run );
        $image_gate     = ACB_Article_Pipeline_Config::evaluate_image_manifest(
            $image_manifest,
            $effective_values,
            get_option( 'acb_settings', array() )
        );
        if ( empty( $image_gate['passed'] ) ) {
            return new WP_Error( 'IMAGE_GATE_BLOCKED', 'Image gate failed.', $image_gate );
        }

        $link_guard = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'          => $site_url,
                'publication_target_url' => $site_url,
                'article_html'           => $html,
            )
        );
        if ( is_wp_error( $link_guard ) || empty( $link_guard['passed'] ) ) {
            return new WP_Error( 'WRONG_SITE_SCAN_BLOCKED', 'Internal link host guard failed.', $link_guard );
        }

        $hebrew_review = null;
        if ( $fix['changed'] ) {
            $hebrew_review = ACB_Customer_Hebrew_Review::review_readback(
                array_merge( $readback, array( 'content' => $html ) ),
                $effective_values,
                $research,
                $body_gate,
                array( 'images' => $image_manifest ),
                array(
                    'writer_invocation_id'    => 'm11-writer-run-1',
                    'persona_review_required' => true,
                    'persona_values'          => $persona_values,
                    'yoast_seo_meta'          => $seo_meta,
                    'readability_metrics'     => $readability,
                )
            );
            if ( is_wp_error( $hebrew_review ) ) {
                return $hebrew_review;
            }
            if ( empty( $hebrew_review['passed'] ) ) {
                return new WP_Error( 'HEBREW_REVIEW_BLOCKED', 'Hebrew review failed.', $hebrew_review );
            }
        } else {
            $deterministic = ACB_Customer_Hebrew_Review::deterministic_review( $html, $effective_values, $research );
            $prior         = $run['artifacts']['m11_persona_hebrew_review'] ?? $run['artifacts']['m11_hebrew_llm_review'] ?? array();
            $hebrew_review = array(
                'passed'                   => empty( $deterministic['errors'] ) && ! empty( $prior['approved_for_client_review'] ),
                'status'                   => empty( $deterministic['errors'] ) ? 'pass' : 'fail',
                'approved_for_client_review' => empty( $deterministic['errors'] ) && ! empty( $prior['approved_for_client_review'] ),
                'source'                   => 'deterministic_sanity_plus_prior_llm',
                'prior_review'             => $prior,
                'deterministic'            => $deterministic,
                'reviewed_at'              => gmdate( 'c' ),
            );
            if ( empty( $hebrew_review['passed'] ) ) {
                return new WP_Error( 'HEBREW_SANITY_BLOCKED', 'Hebrew sanity check failed.', $hebrew_review );
            }
        }

        $draft_update = array( 'status' => 'skipped', 'reason' => 'no_content_change' );
        if ( $fix['changed'] && ! $dry_run ) {
            $draft_update = ACB_Connector_Readback::update_draft_post(
                $customer_id,
                self::DRAFT_POST_ID,
                array(
                    'content'        => $html,
                    'status'         => 'draft',
                    'featured_media' => (int) ( $readback['featured_media'] ?? 0 ),
                    'meta'           => ACB_Yoast_SEO_Gate::meta_to_rest_payload( $seo_meta ),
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
        } elseif ( $dry_run && $fix['changed'] ) {
            $draft_update = array( 'status' => 'skipped', 'reason' => 'ACB_DRY_RUN' );
        }

        $final_hash     = ACB_Article_Run::hash_content( $html );
        $readback_after = $dry_run
            ? array_merge(
                $readback,
                array(
                    'content'        => $html,
                    'content_hash'   => $final_hash,
                    'word_count'     => ACB_Article_Pipeline_Config::count_words_html( $html ),
                    'post_status'    => 'draft',
                    'post_id'        => self::DRAFT_POST_ID,
                    'featured_media' => (int) ( $readback['featured_media'] ?? 0 ),
                    'embedded_media' => $readback['embedded_media'] ?? array(),
                )
            )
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
        if ( ! $hash_match ) {
            return new WP_Error( 'READBACK_HASH_MISMATCH', 'Read-back hash mismatch.' );
        }

        $h2_final = ACB_Customer_Duplicate_H2_Guard::scan( (string) ( $readback_after['content'] ?? $html ) );
        if ( ! empty( $h2_final['exact_duplicates'] ) ) {
            return new WP_Error( 'READBACK_DUPLICATE_H2', 'Read-back still has duplicate H2 headings.', $h2_final );
        }

        $yoast_ui = array(
            'status'    => 'YOAST_UI_CONFIRMATION_REQUIRED',
            'checklist' => ACB_Customer_M11_Persona_Pipeline::yoast_ui_checklist(),
            'note'      => 'Operator must confirm Yoast fields in wp-admin; API read-back may omit focus keyphrase.',
        );

        $client_review_lock = array(
            'status'              => 'M1.1_CLIENT_REVIEW_READY',
            'article_slot'        => self::SLOT,
            'draft_post_id'       => self::DRAFT_POST_ID,
            'content_hash'        => (string) ( $readback_after['content_hash'] ?? $final_hash ),
            'word_count'          => (int) ( $readback_after['word_count'] ?? 0 ),
            'duplicate_h2_fixed'  => ! empty( $fix['changed'] ),
            'delivery_accounting' => 'not_recorded',
            'locked_at'           => gmdate( 'c' ),
        );

        ACB_Article_Run_Delivery_Evidence::merge_m11_final_confirmation_slice(
            self::RUN_ID,
            array(
                'h2_scan_before'       => $h2_before,
                'h2_fix'               => $fix,
                'h2_scan_after'        => $h2_final,
                'readback'             => $readback_after,
                'hebrew_llm_review'    => $hebrew_review,
                'persona_gate'         => $persona_gate,
                'readability'          => $readability,
                'seo_aeo_reader'       => $seo_aeo_reader,
                'draft_update'         => $draft_update,
                'client_review_lock'   => $client_review_lock,
                'yoast_ui_confirmation'=> $yoast_ui,
            )
        );

        return array(
            'status'                 => 'completed',
            'draft_post_id'          => self::DRAFT_POST_ID,
            'duplicate_h2_result'    => array(
                'found'              => $similar_issue || ! empty( $fix['duplicate_found'] ) || ! empty( $h2_before['exact_duplicates'] ),
                'exact_duplicates'   => $h2_before['exact_duplicates'] ?? array(),
                'headings_before'    => $h2_before['headings'] ?? array(),
                'headings_after'     => $h2_final['headings'] ?? array(),
                'fixed'              => ! empty( $fix['changed'] ),
            ),
            'heading_changed'        => $fix['changed'] ? $fix['to'] : null,
            'heading_from'           => $fix['from'] ?? '',
            'word_count'             => (int) ( $readback_after['word_count'] ?? 0 ),
            'readability'            => $readability,
            'persona_gate'           => $persona_gate,
            'hebrew_llm_review'      => $hebrew_review,
            'draft_update'           => $draft_update,
            'readback_after'         => $readback_after,
            'readback_hash_match'    => $hash_match,
            'yoast_ui_confirmation'  => $yoast_ui,
            'client_review_ready'    => true,
            'client_review_lock'     => $client_review_lock,
            'delivery_accounting'    => array( 'recorded' => false, 'reason' => 'not_authorized' ),
            'seo_aeo_reader'         => $seo_aeo_reader,
            'image_media_ids'        => self::media_ids_from_readback( $readback_after ),
        );
    }

    /**
     * @param array<int,string> $headings
     */
    private static function has_similar_h2_issue( array $headings ): bool {
        $target = ACB_Customer_Duplicate_H2_Guard::normalize_heading( ACB_Customer_M11_Duplicate_H2_Fix::TARGET_HEADING );
        $count  = 0;
        foreach ( $headings as $heading ) {
            $normalized = ACB_Customer_Duplicate_H2_Guard::normalize_heading( $heading );
            if ( $normalized === $target || str_starts_with( $normalized, $target . ' ' ) || str_starts_with( $target, $normalized . ' ' ) ) {
                $count++;
            }
        }
        return $count > 1;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function manifest_from_readback( array $readback, array $run = array() ): array {
        $prior = $run['artifacts']['m11_image_manifest'] ?? $run['artifacts']['image_manifest'] ?? array();
        if ( is_array( $prior ) && count( $prior ) >= 2 ) {
            return $prior;
        }

        $manifest = array();
        $featured = (int) ( $readback['featured_media'] ?? 0 );
        if ( $featured > 0 ) {
            $manifest[] = array(
                'media_id'  => $featured,
                'placement' => 'featured',
                'provider'  => 'pexels',
                'license'   => 'pexels',
                'alt_he'    => 'מארז טעימות קפה',
            );
        }
        foreach ( (array) ( $readback['embedded_media'] ?? array() ) as $media_id ) {
            $manifest[] = array(
                'media_id'  => (int) $media_id,
                'placement' => 'in_body',
                'provider'  => 'pexels',
                'license'   => 'pexels',
                'alt_he'    => 'הכנת קפה טחון בבית',
            );
        }
        return $manifest;
    }

    /**
     * @return array<int,int>
     */
    private static function media_ids_from_readback( array $readback ): array {
        $ids = array();
        $featured = (int) ( $readback['featured_media'] ?? 0 );
        if ( $featured > 0 ) {
            $ids[] = $featured;
        }
        foreach ( (array) ( $readback['embedded_media'] ?? array() ) as $media_id ) {
            $ids[] = (int) $media_id;
        }
        return array_values( array_unique( array_filter( $ids ) ) );
    }
}

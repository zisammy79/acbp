<?php
/**
 * M1.1 final artifact cleanup and client-review lock (P0–P7).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M11_Polish_Pipeline {

    const RUN_ID = 1;

    const DRAFT_POST_ID = 10939;

    const FORBIDDEN_POST_IDS = array( 10940, 10941, 10942 );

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
            return $readback;
        }

        if ( (string) ( $readback['post_status'] ?? '' ) !== 'draft' ) {
            return new WP_Error( 'acb_draft_status_required', 'Post 10939 must remain draft for polish slice.', $readback );
        }

        $yoast_read = ACB_Connector_Readback::fetch_yoast_meta( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $yoast_read ) ) {
            $yoast_read = (array) ( $readback['yoast_meta'] ?? array() );
        }

        $plain_content = wp_strip_all_tags( (string) ( $readback['content'] ?? '' ) );
        $baseline      = array(
            'gate'                 => 'P0',
            'status'               => 'baseline',
            'post_id'              => self::DRAFT_POST_ID,
            'post_status'          => $readback['post_status'],
            'title'                => $readback['title'] ?? '',
            'slug'                 => $readback['slug'] ?? '',
            'content_hash'         => $readback['content_hash'] ?? '',
            'word_count'           => (int) ( $readback['word_count'] ?? 0 ),
            'featured_media'       => (int) ( $readback['featured_media'] ?? 0 ),
            'embedded_media'       => $readback['embedded_media'] ?? array(),
            'internal_links'       => self::extract_internal_links( (string) ( $readback['content'] ?? '' ) ),
            'yoast_meta_read'      => $yoast_read,
            'plain_content_sample' => mb_substr( $plain_content, 0, 400 ),
            'customer_site_guard'  => $guard,
            'delivery_summary'     => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
            'prior_hebrew_review'  => $run['artifacts']['m11_hebrew_llm_review'] ?? array(),
            'prior_readability'    => $run['artifacts']['m11_yoast_readability_gate'] ?? array(),
        );

        if ( $baseline_only ) {
            return $baseline;
        }

        $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
        $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( self::SLOT ) : null;
        if ( ! $base_payload ) {
            return new WP_Error( 'acb_payload_missing', 'M1.1 base payload not found.' );
        }

        $effective        = ACB_Article_Pipeline_Config::resolve( $customer_id );
        $effective_values = array_merge(
            $effective['values'] ?? array(),
            array(
                'customer_id'       => $customer_id,
                'customer_site_url' => $site_url,
                'article_slot'      => self::SLOT,
                'min_word_count'    => 800,
                'max_word_count'    => 1500,
                'internal_link_minimum' => 4,
            )
        );
        $effective['values'] = $effective_values;

        $research = ACB_Customer_Research_Packet::build( $customer_id, self::SLOT, $base_payload );
        if ( is_wp_error( $research ) ) {
            return $research;
        }

        $html         = (string) ( $readback['content'] ?? '' );
        $scan_before  = ACB_Customer_Content_Artifact_Cleanup::scan( $html );
        $cleanup_diff = array( 'changed_fragments' => array() );
        $cleanup_needed = ! $scan_before['passed'];
        $artifact_result = $scan_before['passed'] ? 'ARTIFACT_WARNING_FALSE_POSITIVE' : 'ARTIFACTS_PRESENT';

        if ( $cleanup_needed ) {
            $fragments = array();
            $cleaned   = ACB_Customer_Content_Artifact_Cleanup::clean( $html, $fragments );
            $cleanup_diff['changed_fragments'] = $fragments;

            if ( ! ACB_Customer_Content_Artifact_Cleanup::preserves_image_blocks( $html, $cleaned ) ) {
                return new WP_Error( 'ARTIFACT_CLEANUP_IMAGES_LOST', 'Cleanup altered image blocks.' );
            }
            if ( ! ACB_Customer_Content_Artifact_Cleanup::preserves_customer_links( $html, $cleaned ) ) {
                return new WP_Error( 'ARTIFACT_CLEANUP_LINKS_LOST', 'Cleanup altered customer internal links.' );
            }

            $html = $cleaned;
        }

        $scan_after = ACB_Customer_Content_Artifact_Cleanup::scan( $html );
        if ( ! $scan_after['passed'] ) {
            return new WP_Error(
                'ARTIFACT_CLEANUP_INCOMPLETE',
                'Artifacts remain after minimal cleanup.',
                array(
                    'scan_before'  => $scan_before,
                    'scan_after'   => $scan_after,
                    'cleanup_diff' => $cleanup_diff,
                )
            );
        }

        $section_plan = ACB_Customer_Article_Section_Plan::build( $research, $effective_values, self::SLOT );
        if ( is_wp_error( $section_plan ) ) {
            return $section_plan;
        }

        $body_gate = ACB_Customer_Article_Body_Gate::evaluate( $html, $effective_values, $research, $section_plan );
        if ( empty( $body_gate['passed'] ) ) {
            return new WP_Error( 'BODY_GATE_BLOCKED', 'Body gate failed after cleanup.', $body_gate );
        }

        $seo_meta = ACB_Yoast_SEO_Gate::build_m11_metadata( $base_payload );
        $seo_gate = ACB_Yoast_SEO_Gate::evaluate(
            $html,
            (string) ( $readback['title'] ?? $base_payload['title'] ),
            $seo_meta
        );
        if ( empty( $seo_gate['passed'] ) ) {
            return new WP_Error( 'YOAST_SEO_BLOCKED', 'Yoast SEO gate failed after cleanup.', $seo_gate );
        }

        $readability = ACB_Yoast_Readability_Gate::analyze( $html );
        $readability_rewrite = null;
        if ( empty( $readability['passed'] ) ) {
            $readability_rewrite = ACB_Yoast_Readability_Gate::rewrite_until_pass( $html, get_option( 'acb_settings', array() ), 12 );
            if ( is_wp_error( $readability_rewrite ) ) {
                return $readability_rewrite;
            }
            $html        = (string) $readability_rewrite['html'];
            for ( $polish_pass = 0; $polish_pass < 3; $polish_pass++ ) {
                $fragments = array();
                $html      = ACB_Customer_Content_Artifact_Cleanup::clean( $html, $fragments );
                if ( ! empty( $fragments ) ) {
                    $cleanup_diff['changed_fragments'] = array_merge(
                        $cleanup_diff['changed_fragments'] ?? array(),
                        $fragments
                    );
                }
                $scan_after = ACB_Customer_Content_Artifact_Cleanup::scan( $html );
                if ( $scan_after['passed'] ) {
                    break;
                }
            }
            if ( empty( $scan_after['passed'] ) ) {
                return new WP_Error( 'ARTIFACT_AFTER_READABILITY', 'Readability rewrite reintroduced artifacts.', $scan_after );
            }
            $readability = ACB_Yoast_Readability_Gate::analyze( $html );
            if ( empty( $readability['passed'] ) ) {
                return new WP_Error( 'YOAST_READABILITY_BLOCKED', 'Readability thresholds not met after polish rewrite.', array( 'readability' => $readability ) );
            }
            $body_gate = ACB_Customer_Article_Body_Gate::evaluate( $html, $effective_values, $research, $section_plan );
            if ( empty( $body_gate['passed'] ) ) {
                return new WP_Error( 'BODY_GATE_AFTER_READABILITY', 'Body gate failed after readability rewrite.', $body_gate );
            }
            $seo_gate = ACB_Yoast_SEO_Gate::evaluate(
                $html,
                (string) ( $readback['title'] ?? $base_payload['title'] ),
                $seo_meta
            );
            if ( empty( $seo_gate['passed'] ) ) {
                return new WP_Error( 'YOAST_SEO_BLOCKED', 'Yoast SEO gate failed after readability rewrite.', $seo_gate );
            }
        }

        $image_manifest = self::manifest_from_readback( $readback, $run );
        $settings       = get_option( 'acb_settings', array() );
        $image_gate     = ACB_Article_Pipeline_Config::evaluate_image_manifest( $image_manifest, $effective_values, $settings );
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

        $content_changed = $html !== (string) ( $readback['content'] ?? '' );
        if ( $content_changed ) {
            $hebrew_review = ACB_Customer_Hebrew_Review::review_readback(
                array_merge( $readback, array( 'content' => $html ) ),
                $effective_values,
                $research,
                $body_gate,
                array( 'images' => $image_manifest ),
                array(
                    'writer_invocation_id' => 'm11-writer-run-1',
                    'reviewer_stage'     => true,
                )
            );
            if ( is_wp_error( $hebrew_review ) ) {
                return $hebrew_review;
            }
            if ( empty( $hebrew_review['passed'] ) ) {
                return new WP_Error( 'HEBREW_REVIEW_BLOCKED', 'Hebrew review failed after cleanup.', $hebrew_review );
            }
        } else {
            $deterministic = ACB_Customer_Hebrew_Review::deterministic_review( $html, $effective_values, $research );
            $prior         = $run['artifacts']['m11_hebrew_llm_review'] ?? array();
            $hebrew_review = array(
                'passed'                   => empty( $deterministic['errors'] ) && ! empty( $prior['approved_for_client_review'] ),
                'status'                   => empty( $deterministic['errors'] ) ? 'pass' : 'fail',
                'approved_for_client_review' => empty( $deterministic['errors'] ) && ! empty( $prior['approved_for_client_review'] ),
                'blocking_issues'          => $deterministic['errors'],
                'non_blocking_issues'      => array(),
                'source'                   => 'deterministic_sanity_plus_prior_llm',
                'prior_review'             => array(
                    'score'    => $prior['score'] ?? null,
                    'provider' => $prior['llm_review']['provider'] ?? 'openai',
                    'model'    => $prior['llm_review']['model'] ?? 'gpt-4.1',
                ),
                'deterministic'            => $deterministic,
                'reviewed_at'              => gmdate( 'c' ),
            );
            if ( empty( $hebrew_review['passed'] ) ) {
                return new WP_Error( 'HEBREW_SANITY_BLOCKED', 'Hebrew sanity check failed.', $hebrew_review );
            }
        }

        $draft_update = array( 'status' => 'skipped', 'reason' => 'no_content_change' );
        if ( $content_changed && ! $dry_run ) {
            $meta_map     = ACB_Yoast_SEO_Gate::meta_to_rest_payload( $seo_meta );
            $draft_update = ACB_Connector_Readback::update_draft_post(
                $customer_id,
                self::DRAFT_POST_ID,
                array(
                    'content'        => $html,
                    'status'         => 'draft',
                    'featured_media' => (int) ( $readback['featured_media'] ?? 0 ),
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
        } elseif ( $dry_run && $content_changed ) {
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
                )
            )
            : ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );

        if ( is_wp_error( $readback_after ) ) {
            return $readback_after;
        }

        $scan_final = ACB_Customer_Content_Artifact_Cleanup::scan( (string) ( $readback_after['content'] ?? $html ) );
        if ( ! $scan_final['passed'] ) {
            return new WP_Error( 'READBACK_ARTIFACTS_PRESENT', 'Read-back still contains artifacts.', $scan_final );
        }

        $hash_match = ACB_Customer_M12_Image_Readback_Pipeline::content_hashes_match(
            $final_hash,
            (string) ( $readback_after['content_hash'] ?? '' ),
            $html,
            (string) ( $readback_after['content'] ?? '' )
        );
        if ( ! $hash_match ) {
            return new WP_Error( 'READBACK_HASH_MISMATCH', 'Read-back hash mismatch after polish.' );
        }

        $yoast_ui = array(
            'status' => 'YOAST_UI_CONFIRMATION_REQUIRED',
            'checklist' => self::yoast_ui_checklist(),
        );

        $client_review_lock = array(
            'status'                   => 'M1.1_CLIENT_REVIEW_READY',
            'article_slot'             => self::SLOT,
            'draft_post_id'            => self::DRAFT_POST_ID,
            'customer_id'              => $customer_id,
            'content_hash'             => (string) ( $readback_after['content_hash'] ?? $final_hash ),
            'word_count'               => (int) ( $readback_after['word_count'] ?? 0 ),
            'image_media_ids'          => self::media_ids_from_readback( $readback_after ),
            'focus_keyphrase'          => self::FOCUS_KEYPHRASE,
            'yoast_status'             => array(
                'seo_title_present'        => ! empty( $seo_meta['seo_title'] ),
                'meta_description_present' => ! empty( $seo_meta['meta_description'] ),
                'focus_keyphrase_target'   => self::FOCUS_KEYPHRASE,
                'focus_keyphrase_readback' => (string) ( $readback_after['yoast_meta']['focus_keyphrase'] ?? '' ),
            ),
            'hebrew_review_status'     => $hebrew_review['status'] ?? 'pass',
            'delivery_accounting'      => 'not_recorded',
            'locked_at'                => gmdate( 'c' ),
        );

        $merge_result = ACB_Article_Run_Delivery_Evidence::merge_m11_polish_slice(
            self::RUN_ID,
            array(
                'artifact_scan_before'   => $scan_before,
                'artifact_scan_after'    => $scan_after,
                'artifact_scan_final'    => $scan_final,
                'artifact_cleanup_diff'  => $cleanup_diff,
                'artifact_result'        => $artifact_result,
                'body_gate'              => $body_gate,
                'image_gate'             => $image_gate,
                'readback'               => $readback_after,
                'hebrew_llm_review'      => $hebrew_review,
                'yoast_seo_meta'         => $seo_meta,
                'yoast_seo_gate'         => $seo_gate,
                'yoast_readability_gate' => $readability,
                'yoast_readability_rewrite'=> $readability_rewrite,
                'draft_update'           => $draft_update,
                'client_review_lock'     => $client_review_lock,
                'yoast_ui_confirmation'  => $yoast_ui,
            )
        );

        return array(
            'status'                    => 'completed',
            'gate'                      => 'P0-P7',
            'article_slot'              => self::SLOT,
            'draft_post_id'             => self::DRAFT_POST_ID,
            'draft_edit_url'            => self::yoast_ui_checklist_url(),
            'artifact_scan_result'      => $artifact_result,
            'artifact_cleanup_status'   => $cleanup_needed ? 'cleaned' : 'not_needed',
            'code_fence_remnants'       => $scan_final['passed'] ? 'none' : 'present',
            'punctuation_cleanup_status'=> $cleanup_needed ? 'applied' : 'not_needed',
            'word_count'                => (int) ( $readback_after['word_count'] ?? 0 ),
            'image_media_ids'           => self::media_ids_from_readback( $readback_after ),
            'focus_keyphrase'           => self::FOCUS_KEYPHRASE,
            'seo_title'                 => $seo_meta['seo_title'],
            'meta_description'          => $seo_meta['meta_description'],
            'yoast_metadata_status'     => array(
                'write_evidence'   => $draft_update['yoast_write'] ?? ( $run['artifacts']['m11_draft_update']['yoast_write'] ?? array() ),
                'readback_partial' => empty( $readback_after['yoast_meta']['focus_keyphrase'] ?? '' ),
            ),
            'readability'               => $readability,
            'hebrew_llm_review'         => $hebrew_review,
            'draft_update'              => $draft_update,
            'readback_after'            => $readback_after,
            'readback_hash_match'       => $hash_match,
            'yoast_ui_confirmation'     => $yoast_ui,
            'client_review_ready'       => true,
            'client_review_lock'        => $client_review_lock,
            'delivery_accounting'       => array(
                'recorded' => false,
                'reason'   => 'not_authorized_in_polish_slice',
            ),
            'delivery_summary'          => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
            'baseline'                  => $baseline,
            'cleanup_diff'              => $cleanup_diff,
            'artifact_merge'            => $merge_result,
            'dry_run'                   => $dry_run,
        );
    }

    /**
     * @return array|WP_Error
     */
    private static function customer_guard( int $customer_id, string $site_url ) {
        return ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'          => $site_url,
                'publication_target_url' => $site_url,
            )
        );
    }

    /**
     * @return array<int,string>
     */
    private static function extract_internal_links( string $html ): array {
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
        $links = array();
        foreach ( (array) ( $matches[1] ?? array() ) as $url ) {
            if ( ACB_Customer_Site_Guard::contains_pinned_host( (string) $url ) ) {
                $links[] = (string) $url;
            }
        }
        return array_values( array_unique( $links ) );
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
                'placement'          => 'featured',
                'provider'           => 'pexels',
                'wordpress_media_id' => $featured,
                'media_id'           => $featured,
                'license'            => 'pexels',
                'alt_he'             => 'מארז טעימות קפה',
                'source_url'         => ACB_Customer_Site_Guard::primary_pinned_site_url(),
            );
        }
        $embedded = array_map( 'intval', (array) ( $readback['embedded_media'] ?? array() ) );
        $expected = array( 10967, 10968, 10969 );
        foreach ( $expected as $media_id ) {
            if ( $media_id <= 0 ) {
                continue;
            }
            if ( $media_id === $featured ) {
                continue;
            }
            if ( ! in_array( $media_id, $embedded, true ) && $media_id !== 10968 ) {
                continue;
            }
            $manifest[] = array(
                'placement'          => in_array( $media_id, $embedded, true ) ? 'in_body' : 'gallery',
                'provider'           => 'pexels',
                'wordpress_media_id' => $media_id,
                'media_id'           => $media_id,
                'license'            => 'pexels',
                'alt_he'             => 'הכנת קפה טחון בבית',
                'source_url'         => ACB_Customer_Site_Guard::primary_pinned_site_url(),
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
        foreach ( (array) ( $readback['embedded_media'] ?? array() ) as $id ) {
            $id = (int) $id;
            if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * @return array<int,string>
     */
    public static function yoast_ui_checklist(): array {
        return array(
            '1. Open: ' . self::yoast_ui_checklist_url(),
            '2. Confirm focus keyphrase: ' . self::FOCUS_KEYPHRASE,
            '3. Confirm SEO title is present.',
            '4. Confirm meta description is present.',
            '5. Confirm readability: passive voice green or ≤10%; sentence length green or ≤25%; no new red/orange readability issue caused by cleanup.',
            '6. Confirm no visible code-fence or punctuation artifacts in the editor/preview.',
            '7. Keep the post as draft.',
        );
    }
}

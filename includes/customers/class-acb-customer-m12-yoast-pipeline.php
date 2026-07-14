<?php
/**
 * M1.2 Yoast SEO + readability optimization gate pipeline.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M12_Yoast_Pipeline {

    const RUN_ID = 2;

    const DRAFT_POST_ID = 10940;

    const SLOT = 'M1.2';

    const OPERATOR_BASELINE = array(
        'passive_voice_percent'   => 15.6,
        'long_sentence_percent' => 28.9,
    );

    /**
     * @return array|WP_Error
     */
    public static function execute( int $customer_id, array $options = array() ) {
        $baseline_only = ! empty( $options['baseline_only'] );
        $dry_run       = ! empty( $options['dry_run'] ) || getenv( 'ACB_DRY_RUN' ) === '1';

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

        $readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $readback ) ) {
            return $readback;
        }

        $yoast_read = ACB_Connector_Readback::fetch_yoast_meta( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $yoast_read ) ) {
            $yoast_read = array();
        }

        $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
        $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( self::SLOT ) : null;
        $seo_meta     = ACB_Yoast_SEO_Gate::build_m12_metadata( $base_payload ?: array() );

        $internal_links = array();
        preg_match_all( '/href=["\']([^"\']+)["\']/i', (string) $readback['content'], $link_matches );
        foreach ( array_unique( $link_matches[1] ?? array() ) as $url ) {
            if ( ACB_Customer_Site_Guard::contains_pinned_host( (string) $url ) ) {
                $internal_links[] = $url;
            }
        }

        $baseline_readability = ACB_Yoast_Readability_Gate::analyze(
            (string) $readback['content'],
            self::OPERATOR_BASELINE
        );

        $baseline_seo = ACB_Yoast_SEO_Gate::evaluate(
            (string) $readback['content'],
            (string) $readback['title'],
            array_merge(
                $seo_meta,
                array(
                    'focus_keyphrase'  => (string) ( $yoast_read['focus_keyphrase'] ?? '' ),
                    'seo_title'        => (string) ( $yoast_read['seo_title'] ?? '' ),
                    'meta_description' => (string) ( $yoast_read['meta_description'] ?? '' ),
                    'slug'             => (string) ( $readback['slug'] ?? '' ),
                )
            )
        );

        $baseline = array(
            'gate'                 => 'Y0',
            'status'               => 'baseline',
            'post_id'              => self::DRAFT_POST_ID,
            'post_status'          => $readback['post_status'],
            'title'                => $readback['title'],
            'slug'                 => $readback['slug'],
            'content_hash'         => $readback['content_hash'],
            'word_count'           => $readback['word_count'],
            'featured_media'       => $readback['featured_media'],
            'embedded_media'       => $readback['embedded_media'],
            'internal_links'       => $internal_links,
            'yoast_meta_read'      => $yoast_read,
            'seo_meta_artifact'    => $seo_meta,
            'baseline_seo_gate'    => $baseline_seo,
            'baseline_readability' => $baseline_readability,
            'operator_observed'    => self::OPERATOR_BASELINE,
            'customer_site_guard'  => $guard,
            'host'                 => ACB_Customer_Site_Guard::host_from_url( $site_url ),
            'delivery_summary'     => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
        );

        if ( $baseline_only ) {
            return $baseline;
        }

        if ( ( $readback['post_status'] ?? '' ) !== 'draft' ) {
            return new WP_Error( 'acb_draft_not_draft', 'Draft 10940 is not in draft status.' );
        }

        if ( $baseline['host'] !== ACB_Customer_Site_Guard::pinned_host_for( $customer_id ) ) {
            return new WP_Error( 'WRONG_SITE_TARGET', 'Read-back host is not the pinned customer host.' );
        }

        $settings         = get_option( 'acb_settings', array() );
        $effective        = ACB_Article_Pipeline_Config::resolve( $customer_id );
        $effective_values = $effective['values'];
        $research         = ACB_Customer_Research_Packet::build( $customer_id, self::SLOT, $base_payload );
        if ( is_wp_error( $research ) ) {
            return $research;
        }

        $html = (string) $readback['content'];
        $rewrite_result = null;
        if ( ! $baseline_readability['passed'] ) {
            $rewrite_result = ACB_Yoast_Readability_Gate::rewrite_minimal( $html, $settings );
            if ( is_wp_error( $rewrite_result ) ) {
                return $rewrite_result;
            }
            $html = (string) $rewrite_result['html'];
        }

        $readability_after = ACB_Yoast_Readability_Gate::analyze( $html );
        if ( ! $readability_after['passed'] ) {
            return new WP_Error(
                'YOAST_READABILITY_BLOCKED',
                'Readability thresholds not met after rewrite.',
                array(
                    'metrics_before' => $baseline_readability,
                    'metrics_after'  => $readability_after,
                    'rewrite'        => $rewrite_result,
                )
            );
        }

        $seo_gate_after = ACB_Yoast_SEO_Gate::evaluate( $html, (string) $readback['title'], $seo_meta );
        if ( ! $seo_gate_after['passed'] ) {
            return new WP_Error(
                'YOAST_SEO_BLOCKED',
                'SEO gate failed on candidate content.',
                array( 'seo_gate' => $seo_gate_after )
            );
        }

        $prior_evidence = self::load_prior_slice_evidence( $options['prior_evidence_path'] ?? null );
        $image_manifest = (array) ( $prior_evidence['image_manifest'] ?? array() );
        $body_gate      = (array) ( $prior_evidence['body_gate'] ?? array() );
        $manifest_summary = self::summarize_manifest( $image_manifest );
        $writer_id = (string) ( $run['artifacts']['m12_generation']['writer']['invocation_id'] ?? 'm12-writer-run-2' );

        $review_readback = array_merge( $readback, array( 'content' => $html ) );
        $hebrew_review = ACB_Customer_Hebrew_Review::review_readback(
            $review_readback,
            $effective_values,
            $research,
            $body_gate,
            $manifest_summary,
            array(
                'writer_invocation_id' => $writer_id,
                'yoast_seo_meta'       => $seo_meta,
                'readability_metrics'  => $readability_after,
            )
        );
        if ( is_wp_error( $hebrew_review ) ) {
            return $hebrew_review;
        }
        if ( empty( $hebrew_review['passed'] ) ) {
            return new WP_Error( 'HEBREW_REVIEW_BLOCKED', 'Hebrew SEO review failed.', array( 'review' => $hebrew_review ) );
        }

        $meta_map = ACB_Yoast_SEO_Gate::meta_to_rest_payload( $seo_meta );
        $draft_update = null;
        if ( ! $dry_run ) {
            $draft_update = ACB_Connector_Readback::update_draft_post(
                $customer_id,
                self::DRAFT_POST_ID,
                array(
                    'content' => $html,
                    'status'  => 'draft',
                    'slug'    => $seo_meta['slug'] ?? $readback['slug'],
                    'meta'    => $meta_map,
                ),
                array(
                    'allowed_post_id'    => self::DRAFT_POST_ID,
                    'forbidden_post_ids' => array( 10939, 10941, 10942 ),
                )
            );
            if ( is_wp_error( $draft_update ) ) {
                return $draft_update;
            }
            if ( ( $draft_update['post_id'] ?? 0 ) !== self::DRAFT_POST_ID ) {
                return new WP_Error( 'acb_post_scope_violation', 'Draft update targeted wrong post ID.' );
            }
            if ( ( $draft_update['post_status'] ?? '' ) !== 'draft' ) {
                return new WP_Error( 'acb_draft_publish_blocked', 'Draft update did not preserve draft status.' );
            }
        } else {
            $draft_update = array( 'status' => 'skipped', 'reason' => 'ACB_DRY_RUN' );
        }

        $readback_after = $dry_run
            ? array_merge( $review_readback, array(
                'content_hash' => ACB_Article_Run::hash_content( $html ),
                'word_count'   => ACB_Article_Pipeline_Config::count_words_html( $html ),
            ) )
            : ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $readback_after ) ) {
            return $readback_after;
        }

        $yoast_after = $dry_run ? $seo_meta : ACB_Connector_Readback::fetch_yoast_meta( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $yoast_after ) ) {
            $yoast_after = array( 'status' => 'read_failed' );
        }

        $readability_verify = ACB_Yoast_Readability_Gate::analyze( (string) $readback_after['content'] );
        $seo_verify         = ACB_Yoast_SEO_Gate::evaluate(
            (string) $readback_after['content'],
            (string) ( $readback_after['title'] ?? $readback['title'] ),
            $seo_meta
        );

        $merge_payload = array(
            'readback'               => $readback_after,
            'yoast_seo_meta'         => $seo_meta,
            'yoast_seo_gate'         => $seo_verify,
            'yoast_readability_gate' => $readability_verify,
            'yoast_rewrite'          => $rewrite_result,
            'hebrew_llm_review'      => $hebrew_review,
            'draft_update'           => $draft_update,
            'effective_config'       => $effective,
            'customer_site_guard'    => $guard,
        );
        $merge_result = ACB_Article_Run_Delivery_Evidence::merge_m12_yoast_slice( self::RUN_ID, $merge_payload );

        $run_after         = ACB_Article_Run::get( self::RUN_ID );
        $delivery_decision = ACB_Delivery_Accounting::evaluate_delivery_decision( $customer_id, self::RUN_ID, $run_after );

        return array(
            'status'                   => 'completed',
            'gate'                     => 'Y1-Y8',
            'focus_keyphrase'          => $seo_meta['focus_keyphrase'],
            'seo_title'                => $seo_meta['seo_title'],
            'meta_description'         => $seo_meta['meta_description'],
            'seo_meta_artifact'        => $seo_meta,
            'baseline'                 => $baseline,
            'rewrite'                  => $rewrite_result,
            'readability_before'       => $baseline_readability,
            'readability_after'        => $readability_verify,
            'seo_gate_before'          => $baseline_seo,
            'seo_gate_after'           => $seo_verify,
            'hebrew_llm_review'        => $hebrew_review,
            'draft_update'             => $draft_update,
            'readback_after'           => $readback_after,
            'yoast_meta_after'         => $yoast_after,
            'yoast_ui_confirmation'    => array(
                'status' => 'YOAST_UI_SCORE_OPERATOR_OBSERVED',
                'note'   => 'Operator should confirm Passive voice <= 10% and Sentence length <= 25% in Yoast UI.',
            ),
            'artifact_merge'           => $merge_result,
            'delivery_decision'        => $delivery_decision,
            'delivery_accounting'      => array(
                'recorded' => false,
                'reason'   => 'not_authorized_in_yoast_slice',
            ),
            'delivery_summary'         => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
            'draft_post_id'            => self::DRAFT_POST_ID,
            'run_id'                   => self::RUN_ID,
            'dry_run'                  => $dry_run,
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
            'body_gate'      => (array) ( $result['body_gate'] ?? array() ),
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

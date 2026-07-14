<?php
/**
 * M1.2 image upload, draft update, and authenticated read-back slice.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M12_Image_Readback_Pipeline {

    const SLOT = 'M1.2';

    const RUN_ID = 2;

    const DRAFT_POST_ID = 10940;

    const FORBIDDEN_POST_IDS = array( 10939, 10941, 10942 );

    const HEBREW_REVIEW_STATUS = 'HEBREW_REVIEW_DETERMINISTIC_PASS_WITH_LLM_REVIEW_SKIPPED';

    /**
     * @return array|WP_Error
     */
    public static function execute( int $customer_id, array $options = array() ) {
        $dry_run         = ! empty( $options['dry_run'] );
        $baseline_only   = ! empty( $options['baseline_only'] );
        $allowed_post_id = self::DRAFT_POST_ID;

        if ( ! ACB_Customer_Site_Guard::is_pinned_customer( $customer_id ) ) {
            return new WP_Error( 'acb_m12_scope', 'This pipeline is scoped to a pinned campaign customer.' );
        }

        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer not found.' );
        }

        $site_url = rtrim( (string) ( $customer['site_url'] ?? '' ), '/' );
        $media_endpoint = $site_url . '/wp-json/wp/v2/media';

        $connector_prefix = (string) ( ACB_Customer_Site_Guard::pin_for( $customer_id )['connector_prefix'] ?? '' );
        $guard = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'            => $site_url,
                'publication_target_url'   => $site_url,
                'media_upload_target_url'  => $site_url,
                'media_upload_urls'        => array( $media_endpoint ),
                'connector_target_url'     => $connector_prefix !== '' ? $connector_prefix . 'status' : '',
            )
        );
        if ( is_wp_error( $guard ) ) {
            return $guard;
        }

        $candidate = ACB_M12_Candidate_Loader::load( $options['candidate_artifact'] ?? null );
        if ( is_wp_error( $candidate ) ) {
            return $candidate;
        }

        $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
        $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( self::SLOT ) : null;
        if ( ! $base_payload ) {
            return new WP_Error( 'acb_payload_missing', 'M1.2 base payload not found.' );
        }

        $effective        = ACB_Article_Pipeline_Config::resolve( $customer_id );
        $effective_values = $effective['values'];
        $settings         = get_option( 'acb_settings', array() );

        $research = ACB_Customer_Research_Packet::build( $customer_id, self::SLOT, $base_payload );
        if ( is_wp_error( $research ) ) {
            return $research;
        }

        $section_plan = ACB_Customer_Article_Section_Plan::build( $research, $effective_values );
        if ( is_wp_error( $section_plan ) ) {
            return $section_plan;
        }

        $body_gate = ACB_Customer_Article_Body_Gate::evaluate(
            (string) $candidate['html'],
            $effective_values,
            $research,
            $section_plan
        );

        $provider_matrix = ACB_Customer_Stock_Images::diagnose_providers( $settings, $effective_values );

        $prior_readback = null;
        $creds          = ACB_Connector_Readback::resolve_auth_credentials( $customer_id );
        if ( ! is_wp_error( $creds ) ) {
            $prior_readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, $allowed_post_id, $creds );
        }

        $delivery_summary = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );

        if ( $baseline_only ) {
            return array(
                'status'              => 'baseline',
                'customer_site_guard' => $guard,
                'candidate'           => array(
                    'artifact_checksum' => $candidate['artifact_checksum'],
                    'content_hash'      => $candidate['content_hash'],
                    'word_count'          => $candidate['word_count'],
                ),
                'body_gate'           => $body_gate,
                'provider_matrix'     => $provider_matrix,
                'prior_readback'      => is_wp_error( $prior_readback ) ? array( 'error' => $prior_readback->get_error_code() ) : $prior_readback,
                'delivery_summary'    => $delivery_summary,
                'draft_post_id'       => $allowed_post_id,
            );
        }

        if ( empty( $body_gate['passed'] ) ) {
            return new WP_Error( 'BODY_QUALITY_FAILED', 'Candidate body gate failed.', array( 'body_gate' => $body_gate ) );
        }

        $images = ACB_Customer_Stock_Images::acquire_manifest( $effective_values, 'ground coffee hebrew', $customer_id );
        if ( is_wp_error( $images ) ) {
            return new WP_Error(
                $images->get_error_code(),
                $images->get_error_message(),
                array(
                    'provider_matrix' => $provider_matrix,
                    'upload_log'      => $images->get_error_data(),
                )
            );
        }

        $image_manifest = (array) ( $images['manifest'] ?? array() );
        $image_hosts    = array();
        foreach ( $image_manifest as $img ) {
            foreach ( array( 'image_url', 'source_url' ) as $key ) {
                if ( ! empty( $img[ $key ] ) ) {
                    $image_hosts[] = (string) $img[ $key ];
                }
            }
        }

        $image_guard = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'           => $site_url,
                'publication_target_url'  => $site_url,
                'media_upload_target_url' => $site_url,
                'image_urls'              => $image_hosts,
            )
        );
        if ( is_wp_error( $image_guard ) ) {
            return $image_guard;
        }

        $image_gate = ACB_Article_Pipeline_Config::evaluate_image_manifest( $image_manifest, $effective_values, $settings );

        $html_with_images = ACB_Customer_Stock_Images::inject_images_into_html( (string) $candidate['html'], $image_manifest );
        $final_content_hash = ACB_Article_Run::hash_content( $html_with_images );

        $featured_media_id = 0;
        foreach ( $image_manifest as $entry ) {
            if ( ( $entry['placement'] ?? '' ) === 'featured' ) {
                $featured_media_id = (int) ( $entry['wordpress_media_id'] ?? $entry['media_id'] ?? 0 );
                break;
            }
        }

        $draft_update = null;
        $readback     = null;
        $hash_match   = false;

        if ( ! $dry_run ) {
            if ( in_array( $allowed_post_id, self::FORBIDDEN_POST_IDS, true ) ) {
                return new WP_Error( 'acb_forbidden_post', 'Configured draft ID is forbidden for this slice.' );
            }

            $draft_update = ACB_Connector_Readback::update_draft_post(
                $customer_id,
                $allowed_post_id,
                array(
                    'title'          => (string) ( $base_payload['title'] ?? '' ),
                    'content'        => $html_with_images,
                    'status'         => 'draft',
                    'featured_media' => $featured_media_id,
                ),
                array(
                    'allowed_post_id'    => self::DRAFT_POST_ID,
                    'forbidden_post_ids' => self::FORBIDDEN_POST_IDS,
                )
            );

            if ( is_wp_error( $draft_update ) ) {
                return new WP_Error(
                    $draft_update->get_error_code(),
                    $draft_update->get_error_message(),
                    array(
                        'provider_matrix' => $provider_matrix,
                        'image_manifest'  => $image_manifest,
                        'image_gate'      => $image_gate,
                    )
                );
            }

            if ( ( $draft_update['post_status'] ?? '' ) !== 'draft' ) {
                return new WP_Error( 'acb_draft_not_draft', 'Draft update did not preserve draft status.', $draft_update );
            }

            $readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, $allowed_post_id );
            if ( is_wp_error( $readback ) ) {
                return $readback;
            }

            $hash_match = self::content_hashes_match( $final_content_hash, (string) ( $readback['content_hash'] ?? '' ), $html_with_images, (string) ( $readback['content'] ?? '' ) );
        }

        $delivery_blocker = self::delivery_blocker( $body_gate, $image_gate, $hash_match, $readback );
        $delivery_check   = ACB_Delivery_Accounting::can_record_delivery( $customer_id, self::RUN_ID );

        return array(
            'status'               => $dry_run ? 'dry_run_complete' : 'completed',
            'customer_site_guard'  => $guard,
            'candidate'            => array(
                'artifact_checksum' => $candidate['artifact_checksum'],
                'content_hash'      => $candidate['content_hash'],
                'word_count'        => $candidate['word_count'],
                'provider'          => $candidate['provider'],
                'model'             => $candidate['model'],
            ),
            'body_gate'            => $body_gate,
            'hebrew_review_status' => self::HEBREW_REVIEW_STATUS,
            'provider_matrix'      => $provider_matrix,
            'image_result'       => $images,
            'image_manifest'     => $image_manifest,
            'image_gate'         => $image_gate,
            'final_content_hash' => $final_content_hash,
            'draft_update'       => $draft_update,
            'readback'           => is_wp_error( $readback ) ? array( 'error' => $readback->get_error_code() ) : $readback,
            'readback_hash_match'=> $hash_match,
            'delivery_blocker'   => $delivery_blocker,
            'delivery_check'     => is_wp_error( $delivery_check ) ? array( 'error' => $delivery_check->get_error_code() ) : array( 'passed' => true ),
            'delivery_summary'   => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
            'draft_post_id'      => $allowed_post_id,
            'forbidden_post_ids' => self::FORBIDDEN_POST_IDS,
        );
    }

    public static function normalize_for_hash_compare( string $html ): string {
        $html = trim( $html );
        $html = str_replace( array( "\r\n", "\r" ), "\n", $html );
        $html = preg_replace( '/\n{3,}/', "\n\n", $html );
        return $html;
    }

    public static function content_hashes_match( string $expected_hash, string $readback_hash, string $expected_html, string $readback_html ): bool {
        if ( $expected_hash === $readback_hash ) {
            return true;
        }
        $norm_expected = self::normalize_for_hash_compare( $expected_html );
        $norm_readback = self::normalize_for_hash_compare( $readback_html );
        return ACB_Article_Run::hash_content( $norm_expected ) === ACB_Article_Run::hash_content( $norm_readback );
    }

    public static function delivery_blocker( array $body_gate, array $image_gate, bool $hash_match, $readback ): string {
        if ( self::HEBREW_REVIEW_STATUS !== 'HEBREW_REVIEW_DETERMINISTIC_PASS_WITH_LLM_REVIEW_SKIPPED' ) {
            return 'DELIVERY_BLOCKED_PENDING_HEBREW_LLM_REVIEW';
        }
        if ( empty( $body_gate['passed'] ) ) {
            return 'DELIVERY_BLOCKED_PENDING_BODY_GATE';
        }
        if ( empty( $image_gate['passed'] ) ) {
            return 'DELIVERY_BLOCKED_PENDING_IMAGE_GATE';
        }
        if ( is_array( $readback ) && (int) ( $readback['word_count'] ?? 0 ) < 800 ) {
            return 'DELIVERY_BLOCKED_PENDING_WORD_COUNT';
        }
        if ( is_array( $readback ) && ! $hash_match ) {
            return 'DELIVERY_BLOCKED_PENDING_READBACK_HASH';
        }
        return 'DELIVERY_BLOCKED_PENDING_HEBREW_LLM_REVIEW';
    }
}

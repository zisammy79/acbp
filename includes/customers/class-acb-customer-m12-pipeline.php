<?php
/**
 * M1.2 quality generation pipeline with customer-site guard gate.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M12_Pipeline {

    /**
     * Execute M1.2 generation slice for a customer run.
     *
     * @return array|WP_Error
     */
    public static function execute( int $customer_id, int $run_id, array $options = array() ) {
        $dry_run       = ! empty( $options['dry_run'] );
        $skip_generate = ! empty( $options['guard_only'] );
        $slot          = 'M1.2';

        if ( ! ACB_Customer_Site_Guard::is_pinned_customer( $customer_id ) ) {
            return new WP_Error( 'acb_m12_scope', 'This pipeline is scoped to a pinned campaign customer.' );
        }

        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer not found.' );
        }

        $site_url         = rtrim( (string) ( $customer['site_url'] ?? '' ), '/' );
        $connector_prefix = (string) ( ACB_Customer_Site_Guard::pin_for( $customer_id )['connector_prefix'] ?? '' );
        $guard            = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'          => $site_url,
                'publication_target_url' => $site_url,
                'connector_target_url'   => $connector_prefix !== '' ? $connector_prefix . 'status' : '',
            )
        );
        if ( is_wp_error( $guard ) ) {
            return $guard;
        }

        $month1_provider = ACB_Customer_Modules::provider_class( 'month1_content' );
        $base_payload    = $month1_provider !== null ? $month1_provider::get_payload( $slot ) : null;
        if ( ! $base_payload ) {
            return new WP_Error( 'acb_payload_missing', 'M1.2 base payload not found.' );
        }

        $seed_links = ACB_Customer_Site_Guard::filter_pinned_internal_links(
            self::extract_links_from_html( (string) ( $base_payload['connector_publish_payload']['content'] ?? '' ) )
        );
        $link_guard = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'          => $site_url,
                'publication_target_url' => $site_url,
                'internal_link_urls'     => $seed_links,
            )
        );
        if ( is_wp_error( $link_guard ) ) {
            return $link_guard;
        }

        if ( $skip_generate ) {
            return array(
                'status'            => 'guard_pass',
                'customer_site_guard' => $guard,
                'link_guard'        => $link_guard,
            );
        }

        $effective = ACB_Article_Pipeline_Config::resolve( $customer_id );
        $effective_values = $effective['values'];

        $research = ACB_Customer_Research_Packet::build( $customer_id, $slot, $base_payload );
        if ( is_wp_error( $research ) ) {
            return $research;
        }

        $research_guard = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'          => $site_url,
                'publication_target_url' => $site_url,
                'internal_link_urls'     => (array) ( $research['required_internal_links'] ?? array() ),
                'product_urls'           => self::product_urls_from_research( $research ),
            )
        );
        if ( is_wp_error( $research_guard ) ) {
            return $research_guard;
        }

        $section_plan = ACB_Customer_Article_Section_Plan::build( $research, $effective_values );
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
            return self::package_blocker( $guard, $research, null, null, null, $generated, $section_plan );
        }

        $content_guard = ACB_Customer_Site_Guard::validate_before_generation(
            $customer_id,
            array(
                'scan_base_url'          => $site_url,
                'publication_target_url' => $site_url,
                'article_html'           => (string) ( $generated['html'] ?? '' ),
                'internal_link_urls'     => (array) ( $research['required_internal_links'] ?? array() ),
            )
        );
        if ( is_wp_error( $content_guard ) ) {
            return $content_guard;
        }

        $body_gate = ACB_Customer_Article_Body_Gate::evaluate(
            (string) $generated['html'],
            $effective_values,
            $research,
            $section_plan
        );
        if ( empty( $body_gate['passed'] ) ) {
            $codes = array_column( (array) ( $body_gate['errors'] ?? array() ), 'code' );
            return new WP_Error(
                $codes[0] ?? 'BODY_QUALITY_FAILED',
                implode( '; ', array_column( (array) ( $body_gate['errors'] ?? array() ), 'message' ) ),
                array(
                    'body_gate' => $body_gate,
                    'generation' => $generated,
                    'section_plan' => $section_plan,
                )
            );
        }

        $review = ACB_Customer_Hebrew_Review::review(
            (string) $generated['html'],
            $effective_values,
            $research,
            array( 'body_gate_passed' => true )
        );
        if ( is_wp_error( $review ) ) {
            return $review;
        }
        if ( empty( $review['passed'] ) ) {
            return new WP_Error(
                'acb_hebrew_review_failed',
                implode( '; ', (array) ( $review['blocking_issues'] ?? array() ) ),
                array( 'hebrew_review' => $review, 'body_gate' => $body_gate )
            );
        }

        $images = ACB_Customer_Stock_Images::acquire_manifest( $effective_values, 'ground coffee hebrew', $customer_id );
        $image_manifest = array();
        $image_status   = 'not_run';
        if ( is_wp_error( $images ) ) {
            $image_status = $images->get_error_code();
        } else {
            $image_manifest = (array) ( $images['manifest'] ?? array() );
            $image_status   = (string) ( $images['status'] ?? 'acquired' );
            $image_hosts    = array();
            foreach ( $image_manifest as $img ) {
                if ( ! empty( $img['image_url'] ) ) {
                    $image_hosts[] = (string) $img['image_url'];
                }
                if ( ! empty( $img['source_url'] ) ) {
                    $image_hosts[] = (string) $img['source_url'];
                }
            }
            $image_guard = ACB_Customer_Site_Guard::validate_before_generation(
                $customer_id,
                array(
                    'scan_base_url'          => $site_url,
                    'publication_target_url' => $site_url,
                    'image_urls'             => $image_hosts,
                )
            );
            if ( is_wp_error( $image_guard ) ) {
                return $image_guard;
            }
        }

        $article_meta = $base_payload['connector_publish_payload']['meta'] ?? array();
        $pipeline_payload = array(
            'title'            => (string) ( $base_payload['title'] ?? '' ),
            'content'          => (string) $generated['html'],
            'meta'             => $article_meta,
            'seo'              => $base_payload['seo'] ?? array(),
            'brief'            => array( 'roadmap_slot' => $slot, 'brief_checksum' => $base_payload['brief_checksum'] ?? '' ),
            'claim_ledger'     => $base_payload['claim_ledger'] ?? array(),
            'research_packet'  => $research,
            'hebrew_review'    => $review,
            'generation'       => $generated,
            'min_internal_links' => 4,
            'image_manifest'   => $image_manifest,
        );

        $processed = ACB_Article_Pipeline::process_run( $run_id, $pipeline_payload );
        if ( is_wp_error( $processed ) ) {
            return self::package_blocker( $guard, $research, $generated, $review, $images, $processed );
        }

        $run = ACB_Article_Run::get( $run_id );
        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $artifacts['customer_site_guard'] = $content_guard;
        $artifacts['m12_section_plan']    = $section_plan;
        $artifacts['m12_body_gate']       = $body_gate;
        $artifacts['m12_model_resolution']  = $generated['model_resolution'] ?? array();
        $artifacts['m12_generation'] = array(
            'writer' => array(
                'provider'            => $generated['provider'] ?? '',
                'model'               => $generated['model'] ?? '',
                'prompt_version'      => $generated['prompt_version'] ?? '',
                'output_budget'       => $generated['output_budget'] ?? 0,
                'word_count'          => $generated['word_count'] ?? 0,
                'content_hash'        => $generated['content_hash'] ?? '',
                'generation_attempts' => $generated['generation_attempts'] ?? 0,
                'invocations'         => $generated['invocations'] ?? array(),
            ),
            'reviewer' => array(
                'prompt_version' => $review['review_prompt_version'] ?? '',
                'llm_review'     => $review['llm_review'] ?? array(),
            ),
            'research_packet_version' => $research['packet_version'] ?? '',
            'image_status'            => $image_status,
        );
        ACB_Article_Run::merge_artifacts( $run_id, $artifacts );

        $readback = null;
        $draft_update = null;
        $post_id = (int) ( $run['connector_post_id'] ?? 10940 );

        if ( ! $dry_run && $post_id > 0 && ! is_wp_error( $images ) && ! empty( $body_gate['passed'] ) ) {
            $draft_update = ACB_Connector_Readback::update_draft_post(
                $customer_id,
                $post_id,
                array(
                    'title'   => (string) ( $processed['title'] ?? $base_payload['title'] ?? '' ),
                    'content' => (string) ( $processed['content'] ?? '' ),
                    'status'  => 'draft',
                    'featured_media' => (int) ( $image_manifest[0]['media_id'] ?? 0 ),
                )
            );
            if ( ! is_wp_error( $draft_update ) ) {
                ACB_Article_Run::update(
                    $run_id,
                    array(
                        'readback_hash' => (string) ( $processed['content_hash'] ?? ACB_Article_Run::hash_content( (string) $processed['content'] ) ),
                    )
                );
                $run = ACB_Article_Run::get( $run_id );
                $readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, $post_id );
            }
        }

        $delivery = ACB_Delivery_Accounting::can_record_delivery( $customer_id, $run_id );

        return array(
            'status'              => is_wp_error( $processed ) ? 'blocked' : 'processed',
            'run_id'              => $run_id,
            'customer_site_guard' => $content_guard,
            'research_packet'     => $research,
            'section_plan'        => $section_plan,
            'body_gate'           => $body_gate,
            'generation'          => $generated,
            'hebrew_review'       => $review,
            'image_result'        => is_wp_error( $images ) ? array( 'error' => $images->get_error_code() ) : $images,
            'pipeline'            => $processed,
            'draft_update'        => is_wp_error( $draft_update ) ? array( 'error' => $draft_update->get_error_code() ) : $draft_update,
            'readback'            => is_wp_error( $readback ) ? array( 'error' => $readback->get_error_code() ) : $readback,
            'delivery'            => is_wp_error( $delivery ) ? array( 'error' => $delivery->get_error_code() ) : array( 'passed' => true ),
            'month_summary'       => ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' ),
        );
    }

    private static function extract_links_from_html( string $html ): array {
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
        return array_values( array_unique( (array) ( $matches[1] ?? array() ) ) );
    }

    private static function product_urls_from_research( array $research ): array {
        $urls = (array) ( $research['required_internal_links'] ?? array() );
        $cta  = (string) ( $research['cta_target'] ?? '' );
        if ( $cta !== '' ) {
            $urls[] = $cta;
        }
        return array_values( array_unique( $urls ) );
    }

    private static function package_blocker( $guard, $research, $generated, $review, $images, WP_Error $error, $section_plan = null ): WP_Error {
        $data = array(
            'customer_site_guard' => is_array( $guard ) ? $guard : null,
            'research_packet'     => is_array( $research ) ? $research : null,
            'section_plan'        => is_array( $section_plan ) ? $section_plan : null,
            'generation'          => is_array( $generated ) ? $generated : null,
            'hebrew_review'       => is_array( $review ) ? $review : null,
            'image_result'        => is_wp_error( $images ) ? $images->get_error_code() : $images,
        );
        return new WP_Error( $error->get_error_code(), $error->get_error_message(), $data );
    }
}

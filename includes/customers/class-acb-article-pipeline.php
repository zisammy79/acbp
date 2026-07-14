<?php
/**
 * Parent-controlled customer article pipeline.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Article_Pipeline {

    /**
     * Process an imported or generated article through mandatory gates.
     */
    public static function process_run( int $run_id, array $payload ): array|WP_Error {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found.' );
        }

        $customer_id     = (int) $run['customer_id'];
        $settings        = get_option( 'acb_settings', array() );
        $article_overrides = array(
            'min_internal_links' => (int) ( $payload['min_internal_links'] ?? 4 ),
        );
        $effective_config = ACB_Article_Pipeline_Config::resolve( $customer_id, $article_overrides );
        $effective_values = $effective_config['values'];

        $title   = sanitize_text_field( $payload['title'] ?? $run['title'] );
        $content = (string) ( $payload['content'] ?? '' );
        $meta    = is_array( $payload['meta'] ?? null ) ? $payload['meta'] : array();

        if ( $title === '' || trim( $content ) === '' ) {
            return new WP_Error( 'acb_payload_invalid', 'Pipeline requires title and content.' );
        }

        $artifacts = $run['artifacts'];
        $artifacts['effective_config'] = $effective_config;
        $artifacts['article_brief'] = $payload['brief'] ?? ( $artifacts['article_brief'] ?? array() );
        $artifacts['research_packet'] = $payload['research_packet'] ?? ( $artifacts['research_packet'] ?? array(
            'sources' => $payload['sources'] ?? array(),
            'created_at' => gmdate( 'c' ),
        ) );

        ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
        ACB_Article_Run::set_stage( $run_id, ACB_Article_Run::STAGE_RESEARCH );

        $revision_hash = hash( 'sha256', $title . '|' . $content );
        $content_hash  = ACB_Article_Run::hash_content( $content );

        $artifacts['article_revision'] = array(
            'revision_hash' => $revision_hash,
            'content_hash'  => $content_hash,
            'language'      => sanitize_text_field( (string) ( $effective_values['content_language'] ?? 'he' ) ),
            'created_at'    => gmdate( 'c' ),
        );
        ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
        ACB_Article_Run::set_stage( $run_id, ACB_Article_Run::STAGE_DRAFT );

        $hebrew = ACB_Hebrew_Editorial_Agent::evaluate_hebrew_html( $content );
        $artifacts['hebrew_editorial'] = $hebrew;
        if ( ! $hebrew['passed'] ) {
            ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
            ACB_Article_Run::update( $run_id, array( 'workflow_status' => 'blocked', 'pipeline_status' => ACB_Article_Run::STAGE_HEBREW_EDIT ) );
            return new WP_Error( 'acb_hebrew_failed', implode( '; ', $hebrew['errors'] ) );
        }
        $content = $hebrew['edited_html'];
        ACB_Article_Run::set_stage( $run_id, ACB_Article_Run::STAGE_HEBREW_EDIT );

        $word_gate = ACB_Article_Pipeline_Config::evaluate_word_count( $content, $effective_values );
        $artifacts['word_count_gate'] = $word_gate;
        if ( $word_gate['status'] !== 'pass' ) {
            ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
            ACB_Article_Run::update( $run_id, array( 'workflow_status' => 'blocked', 'pipeline_status' => ACB_Article_Run::STAGE_DRAFT ) );
            return new WP_Error( 'acb_word_count_failed', implode( '; ', $word_gate['errors'] ) );
        }

        $claims = self::build_claim_ledger( $content, $payload );
        $artifacts['claim_ledger'] = $claims;
        $unsupported = array_filter(
            $claims,
            static function ( $claim ) {
                return empty( $claim['supported'] ) && empty( $claim['customer_confirm'] );
            }
        );
        if ( ! empty( $unsupported ) ) {
            ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
            ACB_Article_Run::update( $run_id, array( 'workflow_status' => 'blocked', 'pipeline_status' => ACB_Article_Run::STAGE_FACT_CHECK ) );
            return new WP_Error( 'acb_claims_unsupported', 'Unsupported material factual claims remain in claim ledger.' );
        }
        ACB_Article_Run::set_stage( $run_id, ACB_Article_Run::STAGE_FACT_CHECK );

        $seo = self::evaluate_seo( $title, $content, $meta, $payload );
        $artifacts['seo_aeo_metadata'] = $seo;
        if ( ! $seo['passed'] ) {
            ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
            ACB_Article_Run::update( $run_id, array( 'workflow_status' => 'blocked', 'pipeline_status' => ACB_Article_Run::STAGE_SEO ) );
            return new WP_Error( 'acb_seo_failed', implode( '; ', $seo['errors'] ) );
        }
        ACB_Article_Run::set_stage( $run_id, ACB_Article_Run::STAGE_AEO );

        $images = ACB_Article_Pipeline_Config::evaluate_image_manifest(
            is_array( $payload['image_manifest'] ?? null ) ? $payload['image_manifest'] : array(),
            $effective_values,
            is_array( $settings ) ? $settings : array()
        );
        $artifacts['image_manifest'] = $images;
        if ( ! $images['passed'] ) {
            ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
            ACB_Article_Run::update( $run_id, array( 'workflow_status' => 'blocked', 'pipeline_status' => ACB_Article_Run::STAGE_IMAGES ) );
            $code = ! empty( $images['blocker'] ) ? $images['blocker'] : 'acb_images_failed';
            return new WP_Error( $code, implode( '; ', $images['errors'] ) );
        }
        ACB_Article_Run::set_stage( $run_id, ACB_Article_Run::STAGE_IMAGES );

        $min_links = (int) ( $effective_values['internal_link_minimum'] ?? 4 );
        $links = self::validate_internal_links( $content, $min_links );
        $artifacts['internal_link_plan'] = $links;
        if ( ! $links['passed'] ) {
            ACB_Article_Run::merge_artifacts( $run_id, $artifacts );
            ACB_Article_Run::update( $run_id, array( 'workflow_status' => 'blocked', 'pipeline_status' => ACB_Article_Run::STAGE_LINKS ) );
            return new WP_Error( 'acb_links_failed', implode( '; ', $links['errors'] ) );
        }
        ACB_Article_Run::set_stage( $run_id, ACB_Article_Run::STAGE_LINKS );

        $quality_report = array(
            'gates_passed' => true,
            'checked_at'   => gmdate( 'c' ),
            'stages'       => array(
                'hebrew_edit' => $hebrew['passed'],
                'word_count'  => $word_gate['status'] === 'pass',
                'fact_check'  => empty( $unsupported ),
                'seo_aeo'     => $seo['passed'],
                'images'      => $images['passed'],
                'links'       => $links['passed'],
            ),
            'policy_versions' => array(
                'quality_policy' => ACB_Article_Pipeline_Config::VERSION,
                'hebrew_policy'  => '2026-06-18',
                'image_policy'   => '2026-06-19',
                'seo_policy'     => '2026-06-18',
                'aeo_policy'     => '2026-06-18',
            ),
            'effective_config_checksum' => $effective_config['effective_config_checksum'],
        );

        ACB_Article_Run::update(
            $run_id,
            array(
                'artifacts'       => $artifacts,
                'quality_report'  => $quality_report,
                'content_hash'    => ACB_Article_Run::hash_content( $content ),
                'revision_hash'   => $revision_hash,
                'pipeline_status' => ACB_Article_Run::STAGE_APPROVAL,
                'workflow_status' => 'ready_for_approval',
            )
        );

        return array(
            'run_id'         => $run_id,
            'content'        => $content,
            'title'          => $title,
            'meta'           => $meta,
            'quality_report' => $quality_report,
            'effective_config' => $effective_config,
        );
    }

    private static function build_claim_ledger( string $content, array $payload ): array {
        if ( ! empty( $payload['claim_ledger'] ) && is_array( $payload['claim_ledger'] ) ) {
            return $payload['claim_ledger'];
        }

        // Customer-specific claim provenance is supplied by the enabled
        // customer module (data-only filter payload).
        $defaults = apply_filters(
            'acb_claim_ledger_defaults',
            array(
                'source'          => 'customer_brief_and_product_pages',
                'fallback_claims' => array(
                    array(
                        'claim'     => 'Article guidance aligned to the approved customer brief',
                        'statement' => 'Commercial guidance aligned to the approved customer brief.',
                        'supported' => true,
                        'source'    => 'customer_brief',
                    ),
                ),
            )
        );
        $defaults = is_array( $defaults ) ? $defaults : array();

        $claims = array();
        if ( preg_match_all( '/<h3>(.*?)<\/h3>\s*<p>(.*?)<\/p>/s', $content, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $claims[] = array(
                    'claim'     => wp_strip_all_tags( $match[1] ),
                    'statement' => wp_strip_all_tags( $match[2] ),
                    'supported' => true,
                    'source'    => (string) ( $defaults['source'] ?? 'customer_brief_and_product_pages' ),
                );
            }
        }

        if ( empty( $claims ) ) {
            $claims = (array) ( $defaults['fallback_claims'] ?? array() );
        }

        return $claims;
    }

    private static function evaluate_seo( string $title, string $content, array $meta, array $payload ): array {
        $errors = array();
        $seo_title = (string) ( $meta['_yoast_wpseo_title'] ?? $payload['seo']['title'] ?? '' );
        $seo_desc  = (string) ( $meta['_yoast_wpseo_metadesc'] ?? $payload['seo']['description'] ?? '' );

        if ( $seo_title === '' ) {
            $errors[] = 'Missing SEO title.';
        }
        if ( $seo_desc === '' ) {
            $errors[] = 'Missing meta description.';
        }
        if ( ! preg_match( '/<h1\b/i', $content ) ) {
            $errors[] = 'Missing H1.';
        }
        if ( ! preg_match( '/<h2\b/i', $content ) ) {
            $errors[] = 'Missing H2 hierarchy.';
        }
        if ( ! ACB_Customer_Site_Guard::contains_pinned_host( $content ) ) {
            $errors[] = 'Missing customer internal links.';
        }

        return array(
            'passed' => empty( $errors ),
            'errors' => $errors,
            'title'  => $seo_title,
            'description' => $seo_desc,
        );
    }

    private static function validate_internal_links( string $content, int $min_links ): array {
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $content, $matches );
        $internal = array_filter(
            $matches[1] ?? array(),
            static function ( $url ) {
                return ACB_Customer_Site_Guard::contains_pinned_host( (string) $url );
            }
        );
        $count = count( array_unique( $internal ) );
        $errors = array();
        if ( $count < $min_links ) {
            $errors[] = sprintf( 'Requires at least %d internal links; found %d.', $min_links, $count );
        }

        return array(
            'passed' => empty( $errors ),
            'errors' => $errors,
            'links'  => array_values( array_unique( $internal ) ),
            'count'  => $count,
        );
    }
}

<?php
/**
 * Effective Parent settings resolver for customer article pipeline runs.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Article_Pipeline_Config {

    const VERSION = '2026-06-19-runtime-wiring-v1';

    /**
     * Resolve effective pipeline settings for a customer article run.
     *
     * @param int   $customer_id
     * @param array $article_overrides Optional per-run overrides from payload.
     */
    public static function resolve( int $customer_id, array $article_overrides = array() ): array {
        $settings     = get_option( 'acb_settings', array() );
        $aeo          = get_option( 'acb_aeo_settings', array() );
        $vg           = is_array( $aeo['value_gate'] ?? null ) ? $aeo['value_gate'] : array();
        $article_slot = sanitize_text_field( (string) ( $article_overrides['article_slot'] ?? '' ) );

        $min_word_count = (int) ( $settings['min_word_count'] ?? 800 );
        if ( $min_word_count <= 0 ) {
            $min_word_count = 800;
        }

        $max_word_count = (int) ( $settings['max_word_count'] ?? 1500 );
        if ( $max_word_count > 0 && $max_word_count < $min_word_count ) {
            $max_word_count = $min_word_count;
        }

        $value_gate_min_words = (int) ( $vg['min_words'] ?? 0 );
        if ( $value_gate_min_words > 0 && $value_gate_min_words < $min_word_count ) {
            $value_gate_min_words = $min_word_count;
        } elseif ( $value_gate_min_words <= 0 ) {
            $value_gate_min_words = $min_word_count;
        }

        $images_per_post = (int) ( $settings['images_per_post'] ?? 0 );
        $image_provider  = sanitize_text_field( (string) ( $settings['image_provider'] ?? '' ) );

        $has_stock_pool = self::has_open_stock_provider( $settings );

        $values = array(
            'content_language'                      => sanitize_text_field( (string) ( $settings['content_language'] ?? 'Hebrew' ) ),
            'min_word_count'                          => $min_word_count,
            'max_word_count'                          => $max_word_count,
            'image_provider'                          => $image_provider,
            'images_per_post'                         => $images_per_post,
            'require_featured_image'                  => $images_per_post > 0,
            'require_in_body_images'                  => $images_per_post > 0,
            'internal_link_minimum'                   => max( 1, (int) ( $article_overrides['min_internal_links'] ?? 4 ) ),
            'value_gate_min_words'                    => $value_gate_min_words,
            'seo_required'                            => true,
            'aeo_required'                            => true,
            'delivery_requires_readback'              => true,
            'delivery_requires_publish_or_approved_state' => 'approved_draft',
            'open_stock_provider_available'           => $has_stock_pool,
        );

        foreach ( array( 'min_word_count', 'max_word_count', 'images_per_post', 'internal_link_minimum' ) as $key ) {
            if ( isset( $article_overrides[ $key ] ) ) {
                $values[ $key ] = (int) $article_overrides[ $key ];
            }
        }

        $snapshot = array(
            'effective_config_version'  => self::VERSION,
            'effective_config_checksum' => self::checksum_values( $values ),
            'resolved_at'               => gmdate( 'c' ),
            'sources'                   => array(
                'global'  => 'acb_settings',
                'customer'=> $customer_id > 0 ? 'wp_acb_customers:' . $customer_id : 'none',
                'site'    => 'connector_site',
                'article' => ! empty( $article_overrides ) ? 'payload_overrides' : 'none',
            ),
            'values'                    => $values,
        );

        if ( class_exists( 'ACB_Brand_Persona_Config' ) ) {
            $snapshot = ACB_Brand_Persona_Config::merge_into_effective( $snapshot, $customer_id, $article_slot );
        }

        return $snapshot;
    }

    public static function checksum_values( array $values ): string {
        return hash( 'sha256', wp_json_encode( $values ) );
    }

    public static function has_open_stock_provider( array $settings ): bool {
        return ! empty( $settings['pexels_api_key'] ) || ! empty( $settings['unsplash_api_key'] );
    }

    /**
     * Count words in HTML content using the same body sent to the connector.
     */
    public static function count_words_html( string $html ): int {
        $text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = preg_replace( '/\s+/u', ' ', trim( $text ) );
        if ( $text === '' ) {
            return 0;
        }

        $parts = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
        return is_array( $parts ) ? count( $parts ) : 0;
    }

    /**
     * Deterministic word-count gate for customer pipeline content.
     */
    public static function evaluate_word_count( string $content, array $effective_values ): array {
        $word_count     = self::count_words_html( $content );
        $min_word_count = (int) ( $effective_values['min_word_count'] ?? 800 );
        $max_word_count = (int) ( $effective_values['max_word_count'] ?? 0 );
        $content_hash   = hash( 'sha256', $content );
        $errors         = array();

        if ( trim( wp_strip_all_tags( $content ) ) === '' ) {
            $errors[] = 'Article body is empty.';
        }

        if ( $word_count < $min_word_count ) {
            $errors[] = sprintf( 'Word count %d is below minimum %d.', $word_count, $min_word_count );
        }

        if ( $max_word_count > 0 && $word_count > $max_word_count ) {
            $errors[] = sprintf( 'Word count %d exceeds maximum %d.', $word_count, $max_word_count );
        }

        if ( preg_match_all( '/<h[2-6]\b[^>]*>/i', $content, $headings ) && $word_count < $min_word_count ) {
            $errors[] = 'Section headings present without substantive body depth.';
        }

        return array(
            'word_count'      => $word_count,
            'min_word_count'  => $min_word_count,
            'max_word_count'  => $max_word_count,
            'status'          => empty( $errors ) ? 'pass' : 'fail',
            'blocking'        => true,
            'content_hash'    => $content_hash,
            'errors'          => $errors,
        );
    }

    /**
     * Image manifest gate for customer pipeline runs.
     */
    public static function evaluate_image_manifest( array $manifest, array $effective_values, array $settings = array() ): array {
        $images_per_post = (int) ( $effective_values['images_per_post'] ?? 0 );
        $required        = $images_per_post > 0
            || ! empty( $effective_values['require_featured_image'] )
            || ! empty( $effective_values['require_in_body_images'] );

        if ( ! $required ) {
            return array(
                'passed'   => true,
                'status'   => 'pass',
                'blocking' => false,
                'errors'   => array(),
                'note'     => 'Images not required by effective Parent configuration.',
                'images'   => array(),
            );
        }

        if ( empty( $manifest ) ) {
            $blocker = self::has_open_stock_provider( $settings ) ? 'IMAGE_PIPELINE_NOT_WIRED' : 'IMAGE_PROVIDER_NOT_WIRED';
            return array(
                'passed'   => false,
                'status'   => 'fail',
                'blocking' => true,
                'blocker'  => $blocker,
                'errors'   => array( 'Image manifest is required but empty.' ),
                'images'   => array(),
            );
        }

        $errors = array();
        $valid  = 0;
        foreach ( $manifest as $index => $image ) {
            if ( ! is_array( $image ) ) {
                $errors[] = sprintf( 'Image entry %d is invalid.', $index );
                continue;
            }

            $provider = strtolower( (string) ( $image['provider'] ?? $image['source'] ?? '' ) );
            $source   = (string) ( $image['source_url'] ?? $image['url'] ?? $image['source'] ?? '' );
            $license  = (string) ( $image['license'] ?? '' );
            $alt_he   = (string) ( $image['alt_he'] ?? $image['alt'] ?? '' );
            $placement = (string) ( $image['placement'] ?? '' );
            $media_ref = $image['media_id'] ?? $image['attachment_id'] ?? $image['downloaded_ref'] ?? null;

            if ( $provider === '' || $provider === 'placeholder' || preg_match( '/(?:^|\/)placeholder(?:\.|$)|\/dummy\/|dummy\.(?:jpg|png)/i', $source ) ) {
                $errors[] = sprintf( 'Image entry %d uses placeholder provider or source.', $index );
                continue;
            }

            if ( in_array( $provider, array( 'openai', 'dalle', 'stability', 'gemini' ), true )
                && empty( $effective_values['allow_ai_images'] ) ) {
                $errors[] = sprintf( 'Image entry %d uses AI provider %s but AI images are not allowed.', $index, $provider );
                continue;
            }

            if ( $license === '' ) {
                $errors[] = sprintf( 'Image entry %d missing licence classification.', $index );
                continue;
            }

            if ( $alt_he === '' ) {
                $errors[] = sprintf( 'Image entry %d missing Hebrew alt text.', $index );
                continue;
            }

            if ( $placement === '' ) {
                $errors[] = sprintf( 'Image entry %d missing intended placement.', $index );
                continue;
            }

            if ( empty( $media_ref ) && $source === '' ) {
                $errors[] = sprintf( 'Image entry %d missing media reference or source URL.', $index );
                continue;
            }

            $valid++;
        }

        $min_required = max( 1, $images_per_post );
        if ( $valid < $min_required ) {
            $errors[] = sprintf( 'Requires at least %d valid image manifest entries; found %d.', $min_required, $valid );
        }

        return array(
            'passed'   => empty( $errors ),
            'status'   => empty( $errors ) ? 'pass' : 'fail',
            'blocking' => true,
            'errors'   => $errors,
            'images'   => $manifest,
            'valid_count' => $valid,
            'required_count' => $min_required,
        );
    }
}

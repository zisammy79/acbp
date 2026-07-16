<?php
/**
 * Scan-driven suggestions for brand / keywords / voice / organization
 * (ACBP-JOURNEY1 issue 3).
 *
 * The Discovery Hub scans content and computes AEO audit scores, but
 * never turned that scan into proposed values for the four onboarding
 * fields a first-time user is most likely to still have unset:
 * organization/brand name, targeted keywords, voice/tone, and
 * organization details. This turns a completed scan into deterministic,
 * accept-able suggestions the user reviews and applies (never written
 * automatically) -- no LLM call, no network call, purely derived from
 * already-scanned site + content signals (site title/tagline, category
 * and tag frequency across published content, title-term frequency,
 * and simple prose-shape heuristics for tone).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Scan_Suggestions {

    protected static $instance = null;

    /** Suggestion fields this class knows how to generate/apply. */
    const FIELDS = array( 'brand', 'keywords', 'voice', 'organization' );

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_acb_apply_scan_suggestion', array( $this, 'ajax_apply' ) );
    }

    /**
     * True once a content scan has actually completed at least once
     * (ACB_Background_Crawler's own status option) -- suggestions are
     * only offered after real scanned-content signals exist, never
     * against zero data.
     *
     * @return bool
     */
    public static function has_completed_scan(): bool {
        if ( ! class_exists( 'ACB_Background_Crawler' ) ) {
            return false;
        }
        $status = ACB_Background_Crawler::get_status();
        return ( 'complete' === ( $status['state'] ?? '' ) ) && ! empty( $status['started'] );
    }

    /**
     * Gather real WP data (site info + up to 50 most recent published
     * posts/pages with their categories/tags) and delegate to the pure,
     * directly-testable generate_from_signals().
     *
     * @return array See generate_from_signals() for shape.
     */
    public static function generate(): array {
        $posts = get_posts( array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $post_signals = array();
        foreach ( $posts as $post ) {
            $categories = array();
            foreach ( (array) get_the_category( $post->ID ) as $term ) {
                if ( ! empty( $term->name ) ) {
                    $categories[] = $term->name;
                }
            }
            $tags = array();
            $post_tags = get_the_tags( $post->ID );
            if ( is_array( $post_tags ) ) {
                foreach ( $post_tags as $term ) {
                    if ( ! empty( $term->name ) ) {
                        $tags[] = $term->name;
                    }
                }
            }
            $post_signals[] = array(
                'title'      => (string) $post->post_title,
                'content'    => (string) $post->post_content,
                'categories' => $categories,
                'tags'       => $tags,
            );
        }

        return self::generate_from_signals(
            get_bloginfo( 'name' ),
            get_bloginfo( 'description' ),
            $post_signals
        );
    }

    /**
     * Pure, deterministic suggestion computation -- no WordPress data
     * access, directly unit-testable.
     *
     * @param string $site_title   get_bloginfo('name')
     * @param string $tagline      get_bloginfo('description')
     * @param array  $post_signals array of array('title','content','categories','tags')
     * @return array{
     *   brand: array{value:string, source:string},
     *   keywords: array{value:string, source:string},
     *   voice: array{tone_preset:string, persona:string, source:string},
     *   organization: array{name:string, description:string, industry:string, source:string},
     * }
     */
    public static function generate_from_signals( string $site_title, string $tagline, array $post_signals ): array {
        $category_freq = array();
        $tag_freq = array();
        $title_word_freq = array();

        foreach ( $post_signals as $signal ) {
            foreach ( $signal['categories'] ?? array() as $name ) {
                $key = strtolower( trim( (string) $name ) );
                if ( $key === '' || $key === 'uncategorized' ) {
                    continue;
                }
                $category_freq[ $key ] = ( $category_freq[ $key ] ?? 0 ) + 1;
            }
            foreach ( $signal['tags'] ?? array() as $name ) {
                $key = strtolower( trim( (string) $name ) );
                if ( $key === '' ) {
                    continue;
                }
                $tag_freq[ $key ] = ( $tag_freq[ $key ] ?? 0 ) + 1;
            }
            foreach ( preg_split( '/[^a-zA-Z0-9]+/', strtolower( (string) ( $signal['title'] ?? '' ) ) ) as $word ) {
                if ( strlen( $word ) < 4 || in_array( $word, self::stopwords(), true ) ) {
                    continue;
                }
                $title_word_freq[ $word ] = ( $title_word_freq[ $word ] ?? 0 ) + 1;
            }
        }

        arsort( $category_freq );
        arsort( $tag_freq );
        arsort( $title_word_freq );

        $top_categories = array_slice( array_keys( $category_freq ), 0, 8 );
        $top_tags = array_slice( array_keys( $tag_freq ), 0, 8 );
        $top_title_words = array_slice( array_keys( $title_word_freq ), 0, 10 );

        $keywords = array_values( array_unique( array_merge( $top_categories, $top_tags, $top_title_words ) ) );
        $keywords = array_slice( $keywords, 0, 15 );

        $tone = self::infer_tone( $post_signals );

        $industry_guess = ! empty( $top_categories ) ? ucwords( $top_categories[0] ) : '';
        $description = $tagline !== '' ? $tagline : self::first_nonempty_excerpt( $post_signals );

        return array(
            'brand' => array(
                'value'  => $site_title,
                'source' => __( 'your site title', 'autonomous-content-bot' ),
            ),
            'keywords' => array(
                'value'  => implode( ', ', $keywords ),
                'source' => sprintf(
                    /* translators: %d: number of scanned posts */
                    __( '%d scanned posts/pages: category, tag, and title terms', 'autonomous-content-bot' ),
                    count( $post_signals )
                ),
            ),
            'voice' => array(
                'tone_preset' => $tone['preset'],
                'persona'     => $tone['persona'],
                'source'      => $tone['rationale'],
            ),
            'organization' => array(
                'name'        => $site_title,
                'description' => $description,
                'industry'    => $industry_guess,
                'source'      => __( 'your site tagline and most common content category', 'autonomous-content-bot' ),
            ),
        );
    }

    /**
     * Simple, deterministic prose-shape heuristic for a starting tone
     * suggestion: exclamation-mark density -> enthusiastic; short
     * average sentence length -> casual; long average sentence length
     * -> formal; otherwise neutral. Intentionally coarse -- this is a
     * reviewable starting point, not a claim of stylistic analysis.
     *
     * @param array $post_signals
     * @return array{preset:string, persona:string, rationale:string}
     */
    private static function infer_tone( array $post_signals ): array {
        $sample = '';
        foreach ( array_slice( $post_signals, 0, 10 ) as $signal ) {
            $sample .= ' ' . wp_strip_all_tags( (string) ( $signal['content'] ?? '' ) );
        }
        $sample = trim( $sample );

        if ( $sample === '' ) {
            return array(
                'preset'    => 'neutral',
                'persona'   => '',
                'rationale' => __( 'no scanned content available; defaulted to neutral professional', 'autonomous-content-bot' ),
            );
        }

        $sentence_count = max( 1, preg_match_all( '/[.!?]+/', $sample ) );
        $exclamations = substr_count( $sample, '!' );
        $word_count = str_word_count( $sample );
        $avg_sentence_len = $word_count / $sentence_count;
        $exclaim_ratio = $exclamations / $sentence_count;

        if ( $exclaim_ratio > 0.15 ) {
            return array(
                'preset'    => 'enthusiastic',
                'persona'   => __( 'an energetic, motivating voice', 'autonomous-content-bot' ),
                'rationale' => __( 'frequent exclamation marks in your scanned content', 'autonomous-content-bot' ),
            );
        }
        if ( $avg_sentence_len <= 12 ) {
            return array(
                'preset'    => 'casual',
                'persona'   => __( 'a friendly, conversational voice', 'autonomous-content-bot' ),
                'rationale' => __( 'short average sentence length in your scanned content', 'autonomous-content-bot' ),
            );
        }
        if ( $avg_sentence_len >= 24 ) {
            return array(
                'preset'    => 'formal',
                'persona'   => __( 'a formal, structured voice', 'autonomous-content-bot' ),
                'rationale' => __( 'long average sentence length in your scanned content', 'autonomous-content-bot' ),
            );
        }
        return array(
            'preset'    => 'neutral',
            'persona'   => __( 'a clear, professional voice', 'autonomous-content-bot' ),
            'rationale' => __( 'balanced average sentence length in your scanned content', 'autonomous-content-bot' ),
        );
    }

    private static function first_nonempty_excerpt( array $post_signals ): string {
        foreach ( $post_signals as $signal ) {
            $text = trim( wp_strip_all_tags( (string) ( $signal['content'] ?? '' ) ) );
            if ( $text !== '' ) {
                return mb_substr( $text, 0, 160 );
            }
        }
        return '';
    }

    private static function stopwords(): array {
        return array(
            'this', 'that', 'with', 'from', 'your', 'have', 'will',
            'what', 'when', 'where', 'which', 'about', 'their', 'there',
            'here', 'they', 'them', 'then', 'than', 'into', 'over',
            'more', 'most', 'some', 'such', 'only', 'just', 'like',
            'best', 'guide', 'part', 'uncategorized',
        );
    }

    /**
     * Apply one suggestion field, writing the expected options.
     * Never called automatically -- only from an explicit user action
     * (the AJAX handler below, gated on manage_options + nonce).
     *
     * @param string $field One of self::FIELDS
     * @return array Summary of what was written (option name + value)
     * @throws Exception On an unknown field
     */
    public static function apply( string $field ): array {
        if ( ! in_array( $field, self::FIELDS, true ) ) {
            throw new Exception( 'Unknown suggestion field: ' . $field );
        }

        $suggestions = self::generate();

        switch ( $field ) {
            case 'brand':
                $aeo = get_option( 'acb_aeo_settings', array() );
                $details = $aeo['organization_details'] ?? array();
                $details['name'] = $suggestions['brand']['value'];
                $aeo['organization_details'] = $details;
                update_option( 'acb_aeo_settings', $aeo );
                return array( 'option' => 'acb_aeo_settings', 'field' => 'organization_details.name', 'value' => $details['name'] );

            case 'keywords':
                $settings = get_option( 'acb_settings', array() );
                $settings['targeted_llm_keywords'] = $suggestions['keywords']['value'];
                update_option( 'acb_settings', $settings );
                return array( 'option' => 'acb_settings', 'field' => 'targeted_llm_keywords', 'value' => $settings['targeted_llm_keywords'] );

            case 'voice':
                $aeo = get_option( 'acb_aeo_settings', array() );
                $voice = $aeo['voice_profile'] ?? array();
                $voice['enabled'] = true;
                $voice['tone_preset'] = $suggestions['voice']['tone_preset'];
                $voice['persona'] = $suggestions['voice']['persona'];
                $aeo['voice_profile'] = $voice;
                update_option( 'acb_aeo_settings', $aeo );
                return array( 'option' => 'acb_aeo_settings', 'field' => 'voice_profile', 'value' => $voice );

            case 'organization':
                $aeo = get_option( 'acb_aeo_settings', array() );
                $details = $aeo['organization_details'] ?? array();
                $details['name'] = $details['name'] ?? $suggestions['organization']['name'];
                $details['description'] = $suggestions['organization']['description'];
                $details['industry'] = $suggestions['organization']['industry'];
                $aeo['organization_details'] = $details;
                update_option( 'acb_aeo_settings', $aeo );
                return array( 'option' => 'acb_aeo_settings', 'field' => 'organization_details', 'value' => $details );
        }

        throw new Exception( 'Unreachable' ); // FIELDS guard above makes this unreachable; satisfies static analysis.
    }

    /**
     * AJAX: apply one suggestion field.
     */
    public function ajax_apply() {
        check_ajax_referer( 'acb_aeo_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $field = sanitize_key( $_POST['field'] ?? '' );

        try {
            $result = self::apply( $field );
            wp_send_json_success( $result );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'message' => $e->getMessage() ) );
        }
    }
}

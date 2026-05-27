<?php
/**
 * Content Gap Analyzer
 *
 * Identifies content gaps by analyzing existing site content and suggesting
 * new topics with rationale and internal linking opportunities.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once ACB_PLUGIN_DIR . 'includes/class-google-ads-client.php';

/**
 * Class ACB_Content_Gap_Analyzer
 */
class ACB_Content_Gap_Analyzer {

    /**
     * Cache key for gap suggestions.
     */
    const CACHE_KEY = 'acb_content_gap_suggestions';

    /**
     * Cache duration (24 hours).
     */
    const CACHE_DURATION = DAY_IN_SECONDS;

    /**
     * GSC queries option key.
     */
    const GSC_QUERIES_KEY = 'acb_gsc_imported_queries';

    /**
     * Get content gap suggestions (cached).
     *
     * @param bool $force_refresh Force regeneration.
     * @return array Gap suggestions.
     */
    public static function get_suggestions( bool $force_refresh = false ): array {
        if ( ! $force_refresh ) {
            $cached = get_transient( self::CACHE_KEY );
            if ( false !== $cached ) {
                return $cached;
            }
        }

        $suggestions = self::analyze_content_gaps();
        set_transient( self::CACHE_KEY, $suggestions, self::CACHE_DURATION );

        return $suggestions;
    }

    /**
     * Analyze content gaps for external site data.
     *
     * @param array $site_data Site data in gather_site_data() shape.
     * @param array $gsc_queries Optional GSC queries.
     * @return array Analysis results.
     */
    public static function analyze_external_site( array $site_data, array $gsc_queries = array() ): array {
        $gsc_queries = ! empty( $gsc_queries ) ? $gsc_queries : self::get_gsc_queries();

        $llm_suggestions = self::generate_llm_suggestions( $site_data, $gsc_queries );
        if ( ! empty( $llm_suggestions ) ) {
            $llm_suggestions = self::maybe_enrich_suggestions_with_metrics( $llm_suggestions );
            return array(
                'method'      => 'llm',
                'generated'   => current_time( 'mysql' ),
                'suggestions' => $llm_suggestions,
                'site_stats'  => $site_data['stats'] ?? array(),
            );
        }

        $rule_suggestions = self::generate_rule_based_suggestions( $site_data, $gsc_queries );
        $rule_suggestions = self::maybe_enrich_suggestions_with_metrics( $rule_suggestions );

        return array(
            'method'      => 'rule_based',
            'generated'   => current_time( 'mysql' ),
            'suggestions' => $rule_suggestions,
            'site_stats'  => $site_data['stats'] ?? array(),
        );
    }

    /**
     * Analyze content gaps.
     *
     * @return array Analysis results.
     */
    private static function analyze_content_gaps(): array {
        $site_data = self::gather_site_data();
        $gsc_queries = self::get_gsc_queries();

        // Try LLM-based analysis first
        $llm_suggestions = self::generate_llm_suggestions( $site_data, $gsc_queries );

        if ( ! empty( $llm_suggestions ) ) {
            $llm_suggestions = self::maybe_enrich_suggestions_with_metrics( $llm_suggestions );
            return array(
                'method'      => 'llm',
                'generated'   => current_time( 'mysql' ),
                'suggestions' => $llm_suggestions,
                'site_stats'  => $site_data['stats'],
            );
        }

        // Fallback to rule-based analysis
        $rule_suggestions = self::generate_rule_based_suggestions( $site_data, $gsc_queries );
        $rule_suggestions = self::maybe_enrich_suggestions_with_metrics( $rule_suggestions );

        return array(
            'method'      => 'rule_based',
            'generated'   => current_time( 'mysql' ),
            'suggestions' => $rule_suggestions,
            'site_stats'  => $site_data['stats'],
        );
    }

    /**
     * Enrich suggestions with Google Ads keyword metrics and rank them.
     *
     * @param array $suggestions Suggestions array.
     * @return array Enriched suggestions.
     */
    private static function maybe_enrich_suggestions_with_metrics( array $suggestions ): array {
        $options = get_option( 'acb_settings', array() );
        if ( empty( $options['enable_keyword_intelligence'] ) ) {
            return $suggestions;
        }

        $client = new ACB_Google_Ads_Client( $options );
        if ( ! $client->is_configured() ) {
            return $suggestions;
        }

        $keywords = array();
        foreach ( $suggestions as $suggestion ) {
            if ( ! empty( $suggestion['topic'] ) ) {
                $keywords[] = $suggestion['topic'];
            }
        }
        $keywords = array_values( array_unique( array_filter( $keywords ) ) );
        if ( empty( $keywords ) ) {
            return $suggestions;
        }

        $metrics = $client->get_keyword_metrics( $keywords );
        return self::rank_keywords_by_metrics( $suggestions, $metrics );
    }

    /**
     * Rank suggestions by keyword metrics.
     *
     * @param array $suggestions Suggestions array.
     * @param array $metrics Keyword metrics keyed by lowercase keyword.
     * @return array Ranked suggestions.
     */
    private static function rank_keywords_by_metrics( array $suggestions, array $metrics ): array {
        foreach ( $suggestions as $index => $suggestion ) {
            $key = strtolower( $suggestion['topic'] ?? '' );
            $metric = $metrics[ $key ] ?? null;

            if ( $metric ) {
                $volume = (int) ( $metric['avg_monthly_searches'] ?? 0 );
                $competition = (int) ( $metric['competition_index'] ?? 0 );
                $score = $volume * ( 1 + ( ( 100 - $competition ) / 100 ) );

                $suggestions[ $index ]['keyword_metrics'] = $metric;
                $suggestions[ $index ]['keyword_score'] = round( $score, 2 );
            }
        }

        usort( $suggestions, function( $a, $b ) {
            $score_a = $a['keyword_score'] ?? 0;
            $score_b = $b['keyword_score'] ?? 0;
            if ( $score_a === $score_b ) {
                return 0;
            }
            return ( $score_a < $score_b ) ? 1 : -1;
        } );

        return $suggestions;
    }

    /**
     * Gather site content data.
     *
     * @return array Site data.
     */
    private static function gather_site_data(): array {
        global $wpdb;

        // Get all published posts/pages
        $posts = $wpdb->get_results(
            "SELECT ID, post_title, post_type, post_date
             FROM {$wpdb->posts}
             WHERE post_type IN ('post', 'page')
             AND post_status = 'publish'
             ORDER BY post_date DESC
             LIMIT 200"
        );

        $titles = array();
        $post_ids = array();
        foreach ( $posts as $post ) {
            $titles[] = $post->post_title;
            $post_ids[] = $post->ID;
        }

        // Get categories
        $categories = get_categories( array(
            'hide_empty' => false,
            'number'     => 50,
        ) );
        $category_data = array();
        foreach ( $categories as $cat ) {
            $category_data[] = array(
                'name'  => $cat->name,
                'slug'  => $cat->slug,
                'count' => $cat->count,
            );
        }

        // Get tags
        $tags = get_tags( array(
            'hide_empty' => false,
            'number'     => 100,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ) );
        $tag_data = array();
        foreach ( $tags as $tag ) {
            $tag_data[] = array(
                'name'  => $tag->name,
                'slug'  => $tag->slug,
                'count' => $tag->count,
            );
        }

        // Get cornerstone pages
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $cornerstone_ids = $aeo_options['cornerstone_pages'] ?? array();
        $cornerstone_pages = array();
        foreach ( $cornerstone_ids as $id ) {
            $page = get_post( $id );
            if ( $page ) {
                $cornerstone_pages[] = array(
                    'id'    => $id,
                    'title' => $page->post_title,
                    'url'   => get_permalink( $id ),
                );
            }
        }

        // Calculate stats
        $posts_this_month = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts}
             WHERE post_type = 'post' AND post_status = 'publish'
             AND post_date >= %s",
            date( 'Y-m-01 00:00:00' )
        ) );

        $categories_with_few_posts = array_filter( $category_data, function( $c ) {
            return $c['count'] > 0 && $c['count'] < 3;
        } );

        return array(
            'titles'           => $titles,
            'categories'       => $category_data,
            'tags'             => $tag_data,
            'cornerstone'      => $cornerstone_pages,
            'stats'            => array(
                'total_posts'           => count( $posts ),
                'total_categories'      => count( $categories ),
                'total_tags'            => count( $tags ),
                'posts_this_month'      => (int) $posts_this_month,
                'sparse_categories'     => count( $categories_with_few_posts ),
                'cornerstone_count'     => count( $cornerstone_pages ),
            ),
        );
    }

    /**
     * Get imported GSC queries.
     *
     * @return array GSC queries.
     */
    public static function get_gsc_queries(): array {
        return get_option( self::GSC_QUERIES_KEY, array() );
    }

    /**
     * Import GSC queries from text.
     *
     * @param string $text Raw text (one query per line or CSV).
     * @return int Number of queries imported.
     */
    public static function import_gsc_queries( string $text ): int {
        $lines = preg_split( '/[\r\n]+/', trim( $text ) );
        $queries = array();

        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) ) {
                continue;
            }

            // Handle CSV format (query, clicks, impressions, ctr, position)
            if ( strpos( $line, ',' ) !== false ) {
                $parts = str_getcsv( $line );
                $query = trim( $parts[0] ?? '' );
                $clicks = isset( $parts[1] ) ? (int) $parts[1] : 0;
                $impressions = isset( $parts[2] ) ? (int) $parts[2] : 0;
            } else {
                $query = $line;
                $clicks = 0;
                $impressions = 0;
            }

            if ( ! empty( $query ) && strlen( $query ) > 2 ) {
                $queries[] = array(
                    'query'       => sanitize_text_field( $query ),
                    'clicks'      => $clicks,
                    'impressions' => $impressions,
                );
            }
        }

        // Keep only top 100 queries
        $queries = array_slice( $queries, 0, 100 );

        update_option( self::GSC_QUERIES_KEY, $queries );

        // Clear cache to regenerate with new queries
        delete_transient( self::CACHE_KEY );

        return count( $queries );
    }

    /**
     * Clear imported GSC queries.
     */
    public static function clear_gsc_queries(): void {
        delete_option( self::GSC_QUERIES_KEY );
        delete_transient( self::CACHE_KEY );
    }

    /**
     * Generate suggestions using LLM.
     *
     * @param array $site_data  Site data.
     * @param array $gsc_queries GSC queries.
     * @return array|null Suggestions or null on failure.
     */
    private static function generate_llm_suggestions( array $site_data, array $gsc_queries ): ?array {
        // Check if LLM is available
        $acb_options = get_option( 'acb_settings', array() );
        if ( empty( $acb_options['primary_llm'] ) ) {
            return null;
        }

        try {
            $llm_client = new ACB_LLM_Client( $acb_options );
            $llm_client->use_model( 'speed' );

            $system_prompt = self::build_system_prompt();
            $user_prompt = self::build_user_prompt( $site_data, $gsc_queries );

            $response = $llm_client->call( $system_prompt, $user_prompt );
            $content = $response['content'] ?? '';

            return self::parse_llm_response( $content, $site_data );

        } catch ( Exception $e ) {
            acb_log( 'warning', 'Content gap LLM analysis failed: ' . $e->getMessage() );
            return null;
        }
    }

    /**
     * Build system prompt.
     *
     * @return string System prompt.
     */
    private static function build_system_prompt(): string {
        return <<<'PROMPT'
You are a content strategist analyzing a website to identify content gaps. Based on the existing content, categories, and search queries, suggest new topics that would:

1. Fill gaps in topic coverage
2. Answer user questions not currently addressed
3. Strengthen internal linking opportunities
4. Target underserved categories

Output JSON array of 5-8 suggestions:
[
  {
    "topic": "Suggested article topic/title",
    "rationale": "Why this topic is needed (1-2 sentences)",
    "target_category": "Best category for this content",
    "link_from": ["Existing page title that should link TO this new content"],
    "link_to": ["Existing page title this new content should link TO"],
    "priority": "high|medium|low",
    "type": "gap|question|expansion|cluster"
  }
]

Types:
- gap: Missing topic in a category
- question: Answers a search query
- expansion: Expands on existing popular content
- cluster: Creates topic cluster around cornerstone

Return ONLY valid JSON array.
PROMPT;
    }

    /**
     * Build user prompt.
     *
     * @param array $site_data   Site data.
     * @param array $gsc_queries GSC queries.
     * @return string User prompt.
     */
    private static function build_user_prompt( array $site_data, array $gsc_queries ): string {
        $prompt = "## Existing Content (recent titles)\n";
        $prompt .= implode( "\n", array_slice( $site_data['titles'], 0, 30 ) ) . "\n\n";

        $prompt .= "## Categories (name: post count)\n";
        foreach ( array_slice( $site_data['categories'], 0, 15 ) as $cat ) {
            $prompt .= "- {$cat['name']}: {$cat['count']} posts\n";
        }
        $prompt .= "\n";

        if ( ! empty( $site_data['tags'] ) ) {
            $prompt .= "## Popular Tags\n";
            $top_tags = array_slice( $site_data['tags'], 0, 20 );
            $prompt .= implode( ', ', array_column( $top_tags, 'name' ) ) . "\n\n";
        }

        if ( ! empty( $site_data['cornerstone'] ) ) {
            $prompt .= "## Cornerstone Pages (priority for linking)\n";
            foreach ( $site_data['cornerstone'] as $page ) {
                $prompt .= "- {$page['title']}\n";
            }
            $prompt .= "\n";
        }

        if ( ! empty( $gsc_queries ) ) {
            $prompt .= "## Search Queries Users Are Finding This Site With\n";
            foreach ( array_slice( $gsc_queries, 0, 25 ) as $q ) {
                $prompt .= "- {$q['query']}";
                if ( $q['impressions'] > 0 ) {
                    $prompt .= " ({$q['impressions']} impressions)";
                }
                $prompt .= "\n";
            }
            $prompt .= "\n";
        }

        $prompt .= "Analyze and suggest 5-8 new content topics. Return JSON array only.";

        return $prompt;
    }

    /**
     * Parse LLM response.
     *
     * @param string $response  LLM response.
     * @param array  $site_data Site data for enrichment.
     * @return array|null Parsed suggestions.
     */
    private static function parse_llm_response( string $response, array $site_data ): ?array {
        // Remove markdown code blocks
        if ( preg_match( '/```(?:json)?\s*([\s\S]*?)\s*```/', $response, $matches ) ) {
            $response = $matches[1];
        }

        // Extract JSON array
        if ( preg_match( '/\[[\s\S]*\]/', $response, $matches ) ) {
            $response = $matches[0];
        }

        $suggestions = json_decode( $response, true );

        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $suggestions ) ) {
            return null;
        }

        // Validate and enrich suggestions
        $valid = array();
        foreach ( $suggestions as $s ) {
            if ( empty( $s['topic'] ) ) {
                continue;
            }

            $valid[] = array(
                'topic'           => sanitize_text_field( $s['topic'] ),
                'rationale'       => sanitize_text_field( $s['rationale'] ?? '' ),
                'target_category' => sanitize_text_field( $s['target_category'] ?? '' ),
                'link_from'       => array_map( 'sanitize_text_field', (array) ( $s['link_from'] ?? array() ) ),
                'link_to'         => array_map( 'sanitize_text_field', (array) ( $s['link_to'] ?? array() ) ),
                'priority'        => in_array( $s['priority'] ?? '', array( 'high', 'medium', 'low' ), true ) ? $s['priority'] : 'medium',
                'type'            => in_array( $s['type'] ?? '', array( 'gap', 'question', 'expansion', 'cluster' ), true ) ? $s['type'] : 'gap',
            );
        }

        return $valid;
    }

    /**
     * Generate rule-based suggestions (fallback).
     *
     * @param array $site_data   Site data.
     * @param array $gsc_queries GSC queries.
     * @return array Suggestions.
     */
    private static function generate_rule_based_suggestions( array $site_data, array $gsc_queries ): array {
        $suggestions = array();

        // 1. Find sparse categories (have posts but few)
        foreach ( $site_data['categories'] as $cat ) {
            if ( $cat['count'] > 0 && $cat['count'] < 3 ) {
                $suggestions[] = array(
                    'topic'           => sprintf( 'Expand content in "%s" category', $cat['name'] ),
                    'rationale'       => sprintf( 'Category "%s" has only %d post(s). Adding more content strengthens topic authority.', $cat['name'], $cat['count'] ),
                    'target_category' => $cat['name'],
                    'link_from'       => array(),
                    'link_to'         => array(),
                    'priority'        => 'medium',
                    'type'            => 'gap',
                );
            }
        }

        // 2. Find question-based queries from GSC
        foreach ( $gsc_queries as $q ) {
            $query = strtolower( $q['query'] );
            if ( preg_match( '/^(how|what|why|when|where|can|do|does|is|are|should)\b/i', $query ) ) {
                // Check if this question is already covered
                $covered = false;
                foreach ( $site_data['titles'] as $title ) {
                    similar_text( strtolower( $title ), $query, $percent );
                    if ( $percent > 60 ) {
                        $covered = true;
                        break;
                    }
                }

                if ( ! $covered ) {
                    $suggestions[] = array(
                        'topic'           => ucfirst( $q['query'] ),
                        'rationale'       => 'Users are searching for this question but no dedicated content exists.',
                        'target_category' => '',
                        'link_from'       => array(),
                        'link_to'         => array(),
                        'priority'        => $q['impressions'] > 100 ? 'high' : 'medium',
                        'type'            => 'question',
                    );
                }
            }
        }

        // 3. Suggest cornerstone cluster content
        foreach ( $site_data['cornerstone'] as $page ) {
            $suggestions[] = array(
                'topic'           => sprintf( 'Supporting article for "%s"', $page['title'] ),
                'rationale'       => 'Create supporting content that links to and from this cornerstone page.',
                'target_category' => '',
                'link_from'       => array(),
                'link_to'         => array( $page['title'] ),
                'priority'        => 'high',
                'type'            => 'cluster',
            );
        }

        // 4. Suggest FAQ roundup if enough posts exist
        if ( count( $site_data['titles'] ) > 20 ) {
            $suggestions[] = array(
                'topic'           => 'Frequently Asked Questions About [Your Main Topic]',
                'rationale'       => 'Consolidate common questions into a comprehensive FAQ page for better featured snippet capture.',
                'target_category' => '',
                'link_from'       => array(),
                'link_to'         => array(),
                'priority'        => 'medium',
                'type'            => 'expansion',
            );
        }

        // Limit to 8 suggestions
        return array_slice( $suggestions, 0, 8 );
    }

    /**
     * Cache key for existing content scan.
     */
    const SCAN_CACHE_KEY = 'acb_existing_content_scan';

    /**
     * Scan existing published content for keyword and AEO opportunities.
     *
     * @param bool $force_refresh Force rescan.
     * @return array Scan results per post.
     */
    public static function scan_existing_content( bool $force_refresh = false ): array {
        if ( ! $force_refresh ) {
            $cached = get_transient( self::SCAN_CACHE_KEY );
            if ( false !== $cached ) {
                return $cached;
            }
        }

        // Batch-fetch posts and pages (50 per batch, up to 200 total).
        $all_posts  = array();
        $page       = 1;
        $batch_size = 50;
        $max_items  = 200;

        do {
            $batch = get_posts( array(
                'post_type'      => array( 'post', 'page' ),
                'post_status'    => 'publish',
                'posts_per_page' => $batch_size,
                'paged'          => $page,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'meta_query'     => array(
                    'relation' => 'OR',
                    array( 'key' => ACB_Lifecycle::META_KEY, 'compare' => 'NOT EXISTS' ),
                    array(
                        'key'     => ACB_Lifecycle::META_KEY,
                        'value'   => ACB_Lifecycle::STAGE_IN_REVIEW,
                        'compare' => '!=',
                        'type'    => 'NUMERIC',
                    ),
                ),
            ) );
            if ( empty( $batch ) ) {
                break;
            }
            $all_posts = array_merge( $all_posts, $batch );
            $page++;
        } while ( count( $all_posts ) < $max_items && count( $batch ) === $batch_size );

        $all_posts = array_slice( $all_posts, 0, $max_items );

        if ( empty( $all_posts ) ) {
            return array();
        }

        // Try LLM analysis first
        $llm_results = self::scan_with_llm( $all_posts );
        if ( ! empty( $llm_results ) ) {
            $results = $llm_results;
        } else {
            // Rule-based fallback
            $results = self::scan_rule_based( $all_posts );
        }

        $results = self::maybe_enrich_scan_results( $results );

        // Compute per-page AEO score for each result.
        $post_map = array();
        foreach ( $all_posts as $p ) {
            $post_map[ $p->ID ] = $p;
        }
        foreach ( $results as $i => $item ) {
            $pid = $item['post_id'] ?? 0;
            if ( $pid && isset( $post_map[ $pid ] ) ) {
                $results[ $i ]['aeo_score'] = self::compute_page_score( $post_map[ $pid ] );
            }
        }

        set_transient( self::SCAN_CACHE_KEY, $results, 12 * HOUR_IN_SECONDS );
        return $results;
    }

    /**
     * Enrich scan results with keyword metrics.
     *
     * @param array $results Scan results.
     * @return array Enriched results.
     */
    private static function maybe_enrich_scan_results( array $results ): array {
        $options = get_option( 'acb_settings', array() );
        if ( empty( $options['enable_keyword_intelligence'] ) ) {
            return $results;
        }

        $client = new ACB_Google_Ads_Client( $options );
        if ( ! $client->is_configured() ) {
            return $results;
        }

        $keywords = array();
        foreach ( $results as $item ) {
            foreach ( (array) ( $item['suggested_keywords'] ?? array() ) as $keyword ) {
                $keywords[] = $keyword;
            }
        }

        $keywords = array_values( array_unique( array_filter( $keywords ) ) );
        if ( empty( $keywords ) ) {
            return $results;
        }

        $metrics = $client->get_keyword_metrics( $keywords );
        foreach ( $results as $index => $item ) {
            $keyword_metrics = array();
            $max_volume = 0;
            $trend = 'stable';

            foreach ( (array) ( $item['suggested_keywords'] ?? array() ) as $keyword ) {
                $metric = $metrics[ strtolower( $keyword ) ] ?? null;
                if ( $metric ) {
                    $keyword_metrics[ $keyword ] = $metric;
                    $volume = (int) ( $metric['avg_monthly_searches'] ?? 0 );
                    if ( $volume > $max_volume ) {
                        $max_volume = $volume;
                        $trend = $metric['trend_direction'] ?? 'stable';
                    }
                }
            }

            if ( ! empty( $keyword_metrics ) ) {
                $results[ $index ]['keyword_metrics'] = $keyword_metrics;
                $results[ $index ]['keyword_volume'] = $max_volume;
                $results[ $index ]['trend_direction'] = $trend;
            }
        }

        return $results;
    }

    /**
     * Compute a per-page AEO readiness score (0-100) from available signals.
     *
     * @param WP_Post $post Post object.
     * @param string  $keyword Optional keyword for keyword-specific scoring.
     * @return int Score 0-100.
     */
    public static function compute_page_score( WP_Post $post, string $keyword = '' ): int {
        $score   = 0;
        $content = $post->post_content;

        // Word count (weight 15).
        $word_count = str_word_count( wp_strip_all_tags( $content ) );
        if ( $word_count >= 500 ) {
            $score += 15;
        } elseif ( $word_count >= 300 ) {
            $score += 9;
        } else {
            $score += 3;
        }

        // Headings (weight 10).
        $heading_count = preg_match_all( '/<h[23][^>]*>/i', $content );
        if ( $heading_count >= 3 ) {
            $score += 10;
        } elseif ( $heading_count >= 1 ) {
            $score += 5;
        }

        // Stored quality score (weight 15).
        $quality = (int) get_post_meta( $post->ID, '_acb_quality_score', true );
        if ( $quality > 0 ) {
            $score += (int) round( $quality * 0.15 ); // scale 0-100 → 0-15
        }

        // FAQ schema (weight 10).
        $faq = get_post_meta( $post->ID, '_acb_faq_items', true );
        if ( ! empty( $faq ) && is_array( $faq ) ) {
            $score += 10;
        }

        // Freshness (weight 8).
        $modified  = strtotime( $post->post_modified_gmt );
        $days_old  = $modified ? (int) floor( ( time() - $modified ) / DAY_IN_SECONDS ) : 999;
        if ( $days_old < 30 ) {
            $score += 8;
        } elseif ( $days_old < 90 ) {
            $score += 4;
        } else {
            $score += 1;
        }

        // TL;DR / Summary presence (weight 7).
        if ( preg_match( '/TL;DR|TLDR|<strong>\s*Summary/i', $content ) ) {
            $score += 7;
        }

        // Internal links (weight 8).
        $site_host    = wp_parse_url( home_url(), PHP_URL_HOST );
        $link_count   = 0;
        if ( $site_host && preg_match_all( '/href=["\']([^"\']+)["\']/i', $content, $matches ) ) {
            foreach ( $matches[1] as $href ) {
                $href_host = wp_parse_url( $href, PHP_URL_HOST );
                if ( $href_host === $site_host || ( empty( $href_host ) && str_starts_with( $href, '/' ) ) ) {
                    $link_count++;
                }
            }
        }
        if ( $link_count >= 3 ) {
            $score += 8;
        } elseif ( $link_count >= 1 ) {
            $score += 4;
        }

        // Schema/JSON-LD presence (weight 12).
        $has_schema = (bool) get_post_meta( $post->ID, '_acb_schema_markup', true )
            || (bool) preg_match( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>/i', $content );
        $score += $has_schema ? 12 : 0;

        // Keyword in H1/H2 + first 100 words (weight 10, keyword-only).
        if ( $keyword !== '' ) {
            $kw_lower  = strtolower( $keyword );
            $h1h2_text = '';
            preg_match_all( '/<h[12][^>]*>(.*?)<\/h[12]>/is', $content, $hm );
            foreach ( $hm[1] as $ht ) {
                $h1h2_text .= ' ' . wp_strip_all_tags( $ht );
            }
            $words_100 = implode( ' ', array_slice(
                str_word_count( wp_strip_all_tags( $content ), 1 ),
                0,
                100
            ) );
            $score += ( stripos( $h1h2_text, $kw_lower ) !== false ) ? 5 : 0;
            $score += ( stripos( $words_100, $kw_lower ) !== false ) ? 5 : 0;
        }

        // AE-friendly format (weight 5).
        $paras = preg_split( '/<\/?p[^>]*>/i', $content );
        $short = 0;
        foreach ( $paras as $p ) {
            $wc = str_word_count( wp_strip_all_tags( $p ) );
            if ( $wc > 0 && $wc <= 60 ) {
                $short++;
            }
        }
        $score += ( $short >= 3 ) ? 2 : 0;
        $q_headings = 0;
        preg_match_all( '/<h[23][^>]*>(.*?)<\/h[23]>/is', $content, $qm );
        foreach ( $qm[1] as $ht ) {
            $text = trim( wp_strip_all_tags( $ht ) );
            if ( $text !== '' && substr( $text, -1 ) === '?' ) {
                $q_headings++;
            }
        }
        $score += ( $q_headings >= 2 ) ? 3 : ( ( $q_headings >= 1 ) ? 1 : 0 );

        return min( 100, $score );
    }

    /**
     * LLM-based scan of existing content.
     *
     * @param array $posts Posts to scan.
     * @return array|null Results or null on failure.
     */
    private static function scan_with_llm( array $posts ): ?array {
        $acb_options = get_option( 'acb_settings', array() );
        if ( empty( $acb_options['primary_llm'] ) ) {
            return null;
        }

        try {
            $llm_client = new ACB_LLM_Client( $acb_options );
            $llm_client->use_model( 'speed' );

            $post_data = array();
            foreach ( $posts as $post ) {
                $cats = wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) );
                $tags = wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) );
                $post_data[] = array(
                    'id'         => $post->ID,
                    'title'      => $post->post_title,
                    'content'    => wp_trim_words( wp_strip_all_tags( $post->post_content ), 500 ),
                    'categories' => is_array( $cats ) ? $cats : array(),
                    'tags'       => is_array( $tags ) ? $tags : array(),
                );
            }

            $system = <<<'PROMPT'
You are an SEO analyst. Analyze each blog post and suggest improvements.
For each post, return:
- suggested_keywords: 3-5 SEO keywords the post should target but likely doesn't
- suggested_aeo_questions: 2-3 questions the content could answer (for featured snippets/AEO)
- priority: high/medium/low based on improvement potential

Return JSON array:
[{"post_id": 123, "post_title": "...", "suggested_keywords": [...], "suggested_aeo_questions": [...], "priority": "high|medium|low"}]

Return ONLY valid JSON array.
PROMPT;

            $user = "Analyze these posts:\n\n";
            foreach ( array_slice( $post_data, 0, 15 ) as $pd ) {
                $user .= sprintf(
                    "## Post %d: %s\nCategories: %s | Tags: %s\n%s\n\n",
                    $pd['id'],
                    $pd['title'],
                    implode( ', ', $pd['categories'] ) ?: 'none',
                    implode( ', ', $pd['tags'] ) ?: 'none',
                    wp_trim_words( $pd['content'], 200 )
                );
            }

            $response = $llm_client->call( $system, $user );
            $content = $response['content'] ?? '';

            if ( preg_match( '/```(?:json)?\s*([\s\S]*?)\s*```/', $content, $matches ) ) {
                $content = $matches[1];
            }
            if ( preg_match( '/\[[\s\S]*\]/', $content, $matches ) ) {
                $content = $matches[0];
            }

            $parsed = json_decode( $content, true );
            if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $parsed ) ) {
                return null;
            }

            $results = array();
            foreach ( $parsed as $item ) {
                if ( empty( $item['post_id'] ) ) {
                    continue;
                }
                $results[] = array(
                    'post_id'                => (int) $item['post_id'],
                    'post_title'             => sanitize_text_field( $item['post_title'] ?? '' ),
                    'suggested_keywords'     => array_map( 'sanitize_text_field', (array) ( $item['suggested_keywords'] ?? array() ) ),
                    'suggested_aeo_questions' => array_map( 'sanitize_text_field', (array) ( $item['suggested_aeo_questions'] ?? array() ) ),
                    'priority'               => in_array( $item['priority'] ?? '', array( 'high', 'medium', 'low' ), true ) ? $item['priority'] : 'medium',
                );
            }

            return $results;

        } catch ( Exception $e ) {
            acb_log( 'warning', 'Existing content scan LLM failed: ' . $e->getMessage() );
            return null;
        }
    }

    /**
     * Rule-based scan of existing content (fallback).
     *
     * @param array $posts Posts to scan.
     * @return array Results.
     */
    private static function scan_rule_based( array $posts ): array {
        $results = array();

        foreach ( $posts as $post ) {
            $title = strtolower( $post->post_title );
            $content = wp_strip_all_tags( $post->post_content );
            $tags = wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) );
            $cats = wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) );

            $issues = array();
            $keywords = array();
            $questions = array();
            $priority = 'low';

            // Check: Does the title contain a keyword-like pattern?
            if ( strlen( $title ) < 30 ) {
                $issues[] = 'short_title';
                $priority = 'medium';
            }

            // Check: Low tag coverage
            if ( empty( $tags ) || ! is_array( $tags ) ) {
                $issues[] = 'no_tags';
                $keywords[] = 'Add relevant tags for SEO';
                $priority = 'medium';
            }

            // Check: Low heading density
            $heading_count = preg_match_all( '/<h[2-4][^>]*>/i', $post->post_content );
            $word_count = str_word_count( $content );
            if ( $word_count > 300 && $heading_count < 2 ) {
                $issues[] = 'low_heading_density';
                $questions[] = 'Add subheadings to improve scannability';
                $priority = 'high';
            }

            // Check: No FAQ-style content
            $has_questions = preg_match( '/\b(what|how|why|when|where|can|do|does|is|are|should)\b.*\?/i', $content );
            if ( ! $has_questions ) {
                $questions[] = 'Add FAQ section for AEO visibility';
            }

            // Suggest keywords from categories
            if ( is_array( $cats ) ) {
                foreach ( $cats as $cat ) {
                    if ( stripos( $title, $cat ) === false ) {
                        $keywords[] = $cat;
                    }
                }
            }

            if ( ! empty( $issues ) || ! empty( $keywords ) || ! empty( $questions ) ) {
                $results[] = array(
                    'post_id'                => $post->ID,
                    'post_title'             => $post->post_title,
                    'suggested_keywords'     => array_slice( $keywords, 0, 5 ),
                    'suggested_aeo_questions' => array_slice( $questions, 0, 3 ),
                    'priority'               => $priority,
                );
            }
        }

        return $results;
    }

    /**
     * Clear cached suggestions.
     */
    public static function clear_cache(): void {
        delete_transient( self::CACHE_KEY );
    }

    /**
     * Get suggestion type label.
     *
     * @param string $type Type key.
     * @return string Label.
     */
    public static function get_type_label( string $type ): string {
        $labels = array(
            'gap'       => __( 'Content Gap', 'autonomous-content-bot' ),
            'question'  => __( 'User Question', 'autonomous-content-bot' ),
            'expansion' => __( 'Content Expansion', 'autonomous-content-bot' ),
            'cluster'   => __( 'Topic Cluster', 'autonomous-content-bot' ),
        );
        return $labels[ $type ] ?? ucfirst( $type );
    }

    /**
     * Get priority badge HTML.
     *
     * @param string $priority Priority level.
     * @return string HTML badge.
     */
    public static function get_priority_badge( string $priority ): string {
        $colors = array(
            'high'   => '#d63638',
            'medium' => '#dba617',
            'low'    => '#50575e',
        );
        $color = $colors[ $priority ] ?? '#50575e';
        return sprintf(
            '<span style="background: %s; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 11px;">%s</span>',
            $color,
            esc_html( ucfirst( $priority ) )
        );
    }

    /**
     * Analyze per-post data from a connector scan for SEO/AEO opportunities.
     *
     * @param array $posts Per-post items from connector scan payload.
     * @return array Opportunity objects.
     */
    public static function analyze_scan_posts( array $posts ): array {
        $opportunities = array();

        foreach ( $posts as $post ) {
            $word_count     = (int) ( $post['word_count'] ?? 0 );
            $title          = (string) ( $post['title'] ?? '' );
            $excerpt        = (string) ( $post['excerpt'] ?? '' );
            $categories     = (array) ( $post['categories'] ?? array() );
            $tags           = (array) ( $post['tags'] ?? array() );
            $modified_at    = (string) ( $post['modified_at'] ?? '' );
            $source_url     = (string) ( $post['url'] ?? '' );
            $source_post_id = (int) ( $post['id'] ?? 0 );
            $source_type    = (string) ( $post['type'] ?? 'post' );

            $gaps    = array();
            $actions = array();
            $seo     = 0;
            $aeo     = 0;

            if ( $word_count >= 800 ) {
                $seo += 20;
                $aeo += 20;
            } elseif ( $word_count >= 400 ) {
                $seo += 12;
                $aeo += 12;
            } elseif ( $word_count >= 200 ) {
                $seo += 6;
                $aeo += 6;
            } else {
                $gaps[]    = 'thin_content';
                $actions[] = 'expand_content';
            }

            $months_old = 9999;
            if ( $modified_at !== '' ) {
                $ts = strtotime( $modified_at );
                if ( $ts ) {
                    $months_old = (int) floor( ( time() - $ts ) / ( 30 * DAY_IN_SECONDS ) );
                }
            }
            if ( $months_old < 3 ) {
                $seo += 15;
            } elseif ( $months_old < 6 ) {
                $seo += 8;
            } elseif ( $months_old > 12 ) {
                $gaps[]    = 'stale_content';
                $actions[] = 'refresh_existing_article';
            }

            if ( ! empty( $categories ) ) {
                $seo += 10;
            } else {
                $gaps[]    = 'no_categories';
                $actions[] = 'categorize_content';
            }

            if ( ! empty( $tags ) ) {
                $seo += 10;
                $aeo += 10;
            } else {
                $gaps[]    = 'no_tags';
                $actions[] = 'add_tags';
            }

            $title_len = (int) mb_strlen( $title );
            if ( $title_len >= 30 && $title_len <= 70 ) {
                $seo += 15;
            } elseif ( $title_len > 70 ) {
                $seo += 8;
            } else {
                $gaps[]    = 'short_title';
                $actions[] = 'optimize_title';
            }

            if ( $excerpt !== '' ) {
                $seo += 10;
                $aeo += 10;
            }

            if ( $excerpt !== '' && preg_match( '/\b(what|how|why|when|where|can|do|does|is|are|should)\b.*[.?!]/i', $excerpt ) ) {
                $aeo += 20;
            } else {
                $gaps[]    = 'missing_faq';
                $actions[] = 'add_faq_section';
            }

            if ( $title !== '' && substr( rtrim( $title ), -1 ) === '?' ) {
                $aeo += 15;
            }

            $seo = min( 100, $seo );
            $aeo = min( 100, $aeo );

            if ( empty( $gaps ) ) {
                continue;
            }

            if ( $seo < 40 || $aeo < 40 || ( in_array( 'thin_content', $gaps, true ) && in_array( 'stale_content', $gaps, true ) ) ) {
                $priority = 'high';
            } elseif ( $seo < 65 || count( $gaps ) >= 2 ) {
                $priority = 'medium';
            } else {
                $priority = 'low';
            }

            $labels = array(
                'thin_content'  => 'thin content',
                'stale_content' => 'stale content',
                'no_categories' => 'no categories',
                'no_tags'       => 'no tags',
                'missing_faq'   => 'no answer-style structure',
                'short_title'   => 'short title',
            );
            $gap_descriptions = array_map(
                static function ( $gap ) use ( $labels ) {
                    return $labels[ $gap ] ?? $gap;
                },
                $gaps
            );
            $reason = 'Existing content has: ' . implode( ', ', $gap_descriptions ) . '.';

            $opportunities[] = array(
                'opportunity_type'  => 'refresh',
                'source_post_id'    => $source_post_id,
                'source_url'        => esc_url_raw( $source_url ),
                'source_type'       => sanitize_text_field( $source_type ),
                'title'             => sanitize_text_field( $title ),
                'word_count'        => $word_count,
                'modified_at'       => $modified_at,
                'seo_score_basic'   => $seo,
                'aeo_score_basic'   => $aeo,
                'gaps'              => $gaps,
                'suggested_actions' => array_values( array_unique( $actions ) ),
                'priority'          => $priority,
                'reason'            => $reason,
            );
        }

        usort(
            $opportunities,
            static function ( $a, $b ) {
                $order = array( 'high' => 0, 'medium' => 1, 'low' => 2 );
                return ( $order[ $a['priority'] ] ?? 2 ) <=> ( $order[ $b['priority'] ] ?? 2 );
            }
        );

        return $opportunities;
    }
}

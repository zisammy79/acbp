<?php
/**
 * Competitor Content Analysis Agent
 *
 * Analyzes competitor URLs to extract content patterns and insights.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Competitor_Analysis_Agent
 *
 * Fetches and analyzes competitor content to inform article generation.
 * NO SERP scraping - uses user-provided URLs only.
 */
class ACB_Competitor_Analysis_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Competitor_Analysis_Agent';

    /**
     * Maximum URLs to analyze per run (rate limiting)
     *
     * @var int
     */
    const MAX_URLS_PER_RUN = 3;

    /**
     * Delay between requests in seconds (rate limiting)
     *
     * @var int
     */
    const REQUEST_DELAY = 2;

    /**
     * Cache duration in seconds (1 hour)
     *
     * @var int
     */
    const CACHE_DURATION = 3600;

    /**
     * Execute the competitor analysis
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting competitor content analysis' );

        // Get competitor URLs from settings
        $competitor_urls = $this->get_competitor_urls( $state->chosen_topic );

        if ( empty( $competitor_urls ) ) {
            $this->info( 'No competitor URLs configured, skipping analysis' );
            $state->competitor_analysis = null;
            return $state;
        }

        // Limit URLs per run
        $urls_to_analyze = array_slice( $competitor_urls, 0, self::MAX_URLS_PER_RUN );
        $this->info( sprintf( 'Analyzing %d competitor URL(s)', count( $urls_to_analyze ) ) );

        try {
            // Fetch and analyze each URL
            $analyses = array();
            foreach ( $urls_to_analyze as $index => $url ) {
                // Rate limiting delay (skip first)
                if ( $index > 0 ) {
                    sleep( self::REQUEST_DELAY );
                }

                $analysis = $this->analyze_url( $url );
                if ( $analysis ) {
                    $analyses[] = $analysis;
                }
            }

            if ( empty( $analyses ) ) {
                $this->warning( 'No competitor content could be analyzed' );
                $state->competitor_analysis = null;
                return $state;
            }

            // Generate insights using LLM
            $insights = $this->generate_insights( $state, $analyses );

            $state->competitor_analysis = array(
                'analyzed_urls' => count( $analyses ),
                'analyses'      => $analyses,
                'insights'      => $insights,
                'generated_at'  => current_time( 'mysql' ),
            );

            $this->info( sprintf(
                'Competitor analysis complete: %d URLs analyzed',
                count( $analyses )
            ) );

        } catch ( Exception $e ) {
            $this->error( 'Competitor analysis error: ' . $e->getMessage() );
            $state->competitor_analysis = null;
        }

        $state->status = 'competitor_analyzed';
        return $state;
    }

    /**
     * Get competitor URLs from settings.
     *
     * @param string $topic Current topic for context-specific URLs.
     * @return array Array of URLs to analyze.
     */
    private function get_competitor_urls( string $topic ): array {
        $urls = array();

        // Get global competitor URLs from settings
        $global_urls = $this->options['competitor_urls'] ?? '';
        if ( ! empty( $global_urls ) ) {
            $lines = explode( "\n", $global_urls );
            foreach ( $lines as $line ) {
                $url = trim( $line );
                if ( filter_var( $url, FILTER_VALIDATE_URL ) ) {
                    $urls[] = $url;
                }
            }
        }

        // Filter valid URLs
        $urls = array_filter( $urls, function( $url ) {
            return $this->is_valid_competitor_url( $url );
        } );

        return array_unique( $urls );
    }

    /**
     * Validate competitor URL.
     *
     * @param string $url URL to validate.
     * @return bool True if valid.
     */
    private function is_valid_competitor_url( string $url ): bool {
        // Must be HTTP/HTTPS
        if ( ! preg_match( '/^https?:\/\//', $url ) ) {
            return false;
        }

        // Don't analyze our own site
        $site_host = wp_parse_url( home_url(), PHP_URL_HOST );
        $url_host = wp_parse_url( $url, PHP_URL_HOST );
        if ( $site_host === $url_host ) {
            return false;
        }

        return true;
    }

    /**
     * Analyze a single competitor URL.
     *
     * @param string $url URL to analyze.
     * @return array|null Analysis results or null on failure.
     */
    private function analyze_url( string $url ): ?array {
        $this->debug( 'Analyzing: ' . $url );

        // Check cache first
        $cache_key = 'acb_competitor_' . md5( $url );
        $cached = get_transient( $cache_key );
        if ( false !== $cached ) {
            $this->debug( 'Using cached analysis for: ' . $url );
            return $cached;
        }

        // Fetch content
        $content = $this->fetch_url_content( $url );
        if ( ! $content ) {
            $this->warning( 'Failed to fetch: ' . $url );
            return null;
        }

        // Extract data
        $analysis = array(
            'url'            => $url,
            'domain'         => wp_parse_url( $url, PHP_URL_HOST ),
            'title'          => $this->extract_title( $content ),
            'headings'       => $this->extract_headings( $content ),
            'word_count'     => $this->count_words( $content ),
            'faq_patterns'   => $this->detect_faq_patterns( $content ),
            'schema_types'   => $this->detect_schema_types( $content ),
            'media_count'    => $this->count_media( $content ),
            'content_sections' => $this->extract_sections( $content ),
            'has_toc'        => $this->has_table_of_contents( $content ),
            'list_count'     => $this->count_lists( $content ),
        );

        // Cache for 1 hour
        set_transient( $cache_key, $analysis, self::CACHE_DURATION );

        return $analysis;
    }

    /**
     * Fetch URL content with proper headers.
     *
     * @param string $url URL to fetch.
     * @return string|null HTML content or null on failure.
     */
    private function fetch_url_content( string $url ): ?string {
        $response = wp_remote_get( $url, array(
            'timeout'     => 15,
            'redirection' => 3,
            'user-agent'  => 'Mozilla/5.0 (compatible; WordPress/' . get_bloginfo( 'version' ) . ')',
            'headers'     => array(
                'Accept'          => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'en-US,en;q=0.9',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            $this->debug( 'Fetch error: ' . $response->get_error_message() );
            return null;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( $status_code !== 200 ) {
            $this->debug( 'HTTP error: ' . $status_code );
            return null;
        }

        return wp_remote_retrieve_body( $response );
    }

    /**
     * Extract page title.
     *
     * @param string $html HTML content.
     * @return string Title or empty string.
     */
    private function extract_title( string $html ): string {
        if ( preg_match( '/<title[^>]*>([^<]+)<\/title>/i', $html, $matches ) ) {
            return trim( html_entity_decode( $matches[1], ENT_QUOTES, 'UTF-8' ) );
        }
        if ( preg_match( '/<h1[^>]*>([^<]+)<\/h1>/i', $html, $matches ) ) {
            return trim( strip_tags( $matches[1] ) );
        }
        return '';
    }

    /**
     * Extract headings structure.
     *
     * @param string $html HTML content.
     * @return array Headings with levels.
     */
    private function extract_headings( string $html ): array {
        $headings = array();

        preg_match_all( '/<h([1-6])[^>]*>(.*?)<\/h\1>/is', $html, $matches, PREG_SET_ORDER );

        foreach ( array_slice( $matches, 0, 20 ) as $match ) {
            $headings[] = array(
                'level' => (int) $match[1],
                'text'  => trim( strip_tags( $match[2] ) ),
            );
        }

        return $headings;
    }

    /**
     * Count words in content.
     *
     * @param string $html HTML content.
     * @return int Word count.
     */
    private function count_words( string $html ): int {
        // Remove scripts, styles, and nav
        $text = preg_replace( '/<(script|style|nav|header|footer)[^>]*>.*?<\/\1>/is', '', $html );
        $text = wp_strip_all_tags( $text );
        $text = preg_replace( '/\s+/', ' ', $text );
        return str_word_count( $text );
    }

    /**
     * Detect FAQ patterns in content.
     *
     * @param string $html HTML content.
     * @return array FAQ detection results.
     */
    private function detect_faq_patterns( string $html ): array {
        $patterns = array(
            'has_faq_section'   => (bool) preg_match( '/faq|frequently\s+asked|questions\s*(and\s*)?answers/i', $html ),
            'has_question_headings' => (bool) preg_match( '/<h[2-4][^>]*>[^<]*\?[^<]*<\/h[2-4]>/i', $html ),
            'question_count'    => preg_match_all( '/<h[2-4][^>]*>[^<]*\?[^<]*<\/h[2-4]>/i', $html ),
            'has_accordion'     => (bool) preg_match( '/accordion|collaps|expand|toggle/i', $html ),
            'has_faq_schema'    => (bool) preg_match( '/FAQPage|mainEntity.*Question/i', $html ),
        );

        return $patterns;
    }

    /**
     * Detect schema types in content.
     *
     * @param string $html HTML content.
     * @return array Schema types found.
     */
    private function detect_schema_types( string $html ): array {
        $types = array();

        // Check JSON-LD
        if ( preg_match_all( '/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches ) ) {
            foreach ( $matches[1] as $json_str ) {
                $data = json_decode( $json_str, true );
                if ( $data ) {
                    $this->extract_schema_types_recursive( $data, $types );
                }
            }
        }

        // Check microdata
        if ( preg_match_all( '/itemtype=["\']https?:\/\/schema\.org\/(\w+)["\']/i', $html, $matches ) ) {
            foreach ( $matches[1] as $type ) {
                $types[] = $type;
            }
        }

        return array_unique( $types );
    }

    /**
     * Recursively extract @type values from schema data.
     *
     * @param mixed $data  JSON-LD data.
     * @param array &$types Array to collect types.
     */
    private function extract_schema_types_recursive( $data, array &$types ): void {
        if ( is_array( $data ) ) {
            if ( isset( $data['@type'] ) ) {
                $type = $data['@type'];
                if ( is_array( $type ) ) {
                    $types = array_merge( $types, $type );
                } else {
                    $types[] = $type;
                }
            }
            foreach ( $data as $value ) {
                if ( is_array( $value ) ) {
                    $this->extract_schema_types_recursive( $value, $types );
                }
            }
        }
    }

    /**
     * Count media elements.
     *
     * @param string $html HTML content.
     * @return array Media counts.
     */
    private function count_media( string $html ): array {
        return array(
            'images' => preg_match_all( '/<img[^>]+>/i', $html ),
            'videos' => preg_match_all( '/<video[^>]*>|<iframe[^>]*(?:youtube|vimeo)[^>]*>/i', $html ),
            'tables' => preg_match_all( '/<table[^>]*>/i', $html ),
        );
    }

    /**
     * Extract content sections summary.
     *
     * @param string $html HTML content.
     * @return array Section summaries.
     */
    private function extract_sections( string $html ): array {
        $sections = array();

        preg_match_all( '/<h2[^>]*>(.*?)<\/h2>/is', $html, $matches );

        foreach ( array_slice( $matches[1], 0, 10 ) as $heading ) {
            $sections[] = trim( strip_tags( $heading ) );
        }

        return $sections;
    }

    /**
     * Check for table of contents.
     *
     * @param string $html HTML content.
     * @return bool True if TOC detected.
     */
    private function has_table_of_contents( string $html ): bool {
        $patterns = array(
            '/table\s*of\s*contents/i',
            '/toc|contents-list/i',
            '/<nav[^>]*>.*?<a[^>]*href=["\']#/is',
            '/class=["\'][^"\']*toc[^"\']*["\']/i',
        );

        foreach ( $patterns as $pattern ) {
            if ( preg_match( $pattern, $html ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Count lists in content.
     *
     * @param string $html HTML content.
     * @return array List counts.
     */
    private function count_lists( string $html ): array {
        return array(
            'unordered' => preg_match_all( '/<ul[^>]*>/i', $html ),
            'ordered'   => preg_match_all( '/<ol[^>]*>/i', $html ),
        );
    }

    /**
     * Generate insights from competitor analyses using LLM.
     *
     * @param ACB_Content_State $state    Content state.
     * @param array             $analyses Competitor analyses.
     * @return array Insights.
     */
    private function generate_insights( ACB_Content_State $state, array $analyses ): array {
        $this->llm_client->use_model( 'speed' );

        // Prepare analysis summary for LLM
        $summary = $this->format_analyses_for_prompt( $analyses );

        $system_prompt = <<<PROMPT
You are a content strategist analyzing competitor content to inform article creation.

Based on the competitor analysis data provided, generate actionable insights for creating better content.

## Your Output Must Include:

1. **What to Cover** (topics/sections competitors address that we should include)
2. **What to Do Differently** (gaps, weaknesses, or areas to stand out)
3. **Structure Recommendations** (based on competitor patterns)
4. **Content Enhancements** (FAQs, media, schema they use that we should consider)

## Output Format
Return a JSON object:
{
  "what_to_cover": ["topic 1", "topic 2", ...],
  "differentiators": ["unique angle 1", "gap to fill", ...],
  "structure_recommendations": ["use TOC", "add FAQ section", ...],
  "content_enhancements": ["add video", "include comparison table", ...],
  "avg_word_count": 1500,
  "common_schema_types": ["Article", "FAQPage"],
  "summary": "Brief 2-3 sentence summary of key insights"
}

Return ONLY valid JSON.
PROMPT;

        $user_prompt = sprintf(
            "Topic: %s\n\nCompetitor Analysis Data:\n%s\n\nGenerate insights:",
            $state->chosen_topic,
            $summary
        );

        try {
            $response = $this->llm_call( $state, $system_prompt, $user_prompt );
            $insights = $this->parse_json( $response );

            if ( $insights && isset( $insights['what_to_cover'] ) ) {
                return $insights;
            }
        } catch ( Exception $e ) {
            $this->warning( 'Failed to generate insights: ' . $e->getMessage() );
        }

        // Fallback: basic insights from raw data
        return $this->generate_basic_insights( $analyses );
    }

    /**
     * Format analyses for LLM prompt.
     *
     * @param array $analyses Competitor analyses.
     * @return string Formatted summary.
     */
    private function format_analyses_for_prompt( array $analyses ): string {
        $output = '';

        foreach ( $analyses as $i => $analysis ) {
            $output .= sprintf( "\n--- Competitor %d: %s ---\n", $i + 1, $analysis['domain'] );
            $output .= sprintf( "Title: %s\n", $analysis['title'] );
            $output .= sprintf( "Word Count: %d\n", $analysis['word_count'] );

            if ( ! empty( $analysis['content_sections'] ) ) {
                $output .= "H2 Sections: " . implode( ' | ', array_slice( $analysis['content_sections'], 0, 8 ) ) . "\n";
            }

            $faq = $analysis['faq_patterns'];
            $output .= sprintf(
                "FAQ: %s (questions: %d, schema: %s)\n",
                $faq['has_faq_section'] ? 'yes' : 'no',
                $faq['question_count'],
                $faq['has_faq_schema'] ? 'yes' : 'no'
            );

            if ( ! empty( $analysis['schema_types'] ) ) {
                $output .= "Schema: " . implode( ', ', $analysis['schema_types'] ) . "\n";
            }

            $media = $analysis['media_count'];
            $output .= sprintf( "Media: %d images, %d videos, %d tables\n", $media['images'], $media['videos'], $media['tables'] );
            $output .= sprintf( "Has TOC: %s\n", $analysis['has_toc'] ? 'yes' : 'no' );
        }

        return $output;
    }

    /**
     * Generate basic insights without LLM (fallback).
     *
     * @param array $analyses Competitor analyses.
     * @return array Basic insights.
     */
    private function generate_basic_insights( array $analyses ): array {
        $total_words = 0;
        $all_sections = array();
        $all_schema = array();
        $faq_count = 0;
        $toc_count = 0;

        foreach ( $analyses as $analysis ) {
            $total_words += $analysis['word_count'];
            $all_sections = array_merge( $all_sections, $analysis['content_sections'] );
            $all_schema = array_merge( $all_schema, $analysis['schema_types'] );
            if ( $analysis['faq_patterns']['has_faq_section'] ) {
                $faq_count++;
            }
            if ( $analysis['has_toc'] ) {
                $toc_count++;
            }
        }

        $avg_words = count( $analyses ) > 0 ? round( $total_words / count( $analyses ) ) : 1000;

        return array(
            'what_to_cover'            => array_unique( array_slice( $all_sections, 0, 10 ) ),
            'differentiators'          => array( 'Add unique perspective', 'Include more recent data', 'Better visual examples' ),
            'structure_recommendations' => array_filter( array(
                $toc_count > 0 ? 'Include table of contents' : null,
                $faq_count > 0 ? 'Add FAQ section' : null,
                'Use clear H2/H3 structure',
            ) ),
            'content_enhancements'     => array( 'Add relevant images', 'Consider comparison tables' ),
            'avg_word_count'           => $avg_words,
            'common_schema_types'      => array_unique( $all_schema ),
            'summary'                  => sprintf(
                'Analyzed %d competitors. Average word count: %d. %d/%d have FAQ sections.',
                count( $analyses ),
                $avg_words,
                $faq_count,
                count( $analyses )
            ),
        );
    }

    /**
     * Format competitor analysis for display.
     *
     * @param array $analysis Competitor analysis data.
     * @return string HTML formatted analysis.
     */
    public static function format_analysis_for_display( array $analysis ): string {
        if ( empty( $analysis ) || empty( $analysis['insights'] ) ) {
            return '<p>No competitor analysis available.</p>';
        }

        $insights = $analysis['insights'];
        $html = '<div class="acb-competitor-analysis">';

        $html .= sprintf(
            '<p><strong>Analyzed:</strong> %d competitor(s) on %s</p>',
            $analysis['analyzed_urls'] ?? 0,
            $analysis['generated_at'] ?? 'unknown date'
        );

        if ( ! empty( $insights['summary'] ) ) {
            $html .= '<p><em>' . esc_html( $insights['summary'] ) . '</em></p>';
        }

        if ( ! empty( $insights['what_to_cover'] ) ) {
            $html .= '<h4>Topics to Cover</h4><ul>';
            foreach ( array_slice( $insights['what_to_cover'], 0, 8 ) as $topic ) {
                $html .= '<li>' . esc_html( $topic ) . '</li>';
            }
            $html .= '</ul>';
        }

        if ( ! empty( $insights['differentiators'] ) ) {
            $html .= '<h4>Differentiation Opportunities</h4><ul>';
            foreach ( $insights['differentiators'] as $diff ) {
                $html .= '<li>' . esc_html( $diff ) . '</li>';
            }
            $html .= '</ul>';
        }

        if ( ! empty( $insights['structure_recommendations'] ) ) {
            $html .= '<h4>Structure Recommendations</h4><ul>';
            foreach ( $insights['structure_recommendations'] as $rec ) {
                $html .= '<li>' . esc_html( $rec ) . '</li>';
            }
            $html .= '</ul>';
        }

        $html .= '</div>';

        return $html;
    }
}

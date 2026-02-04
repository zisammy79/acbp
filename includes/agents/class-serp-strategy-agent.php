<?php
/**
 * SERP Feature Strategy Agent
 *
 * Generates snippet-ready content structures for SERP features.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_SERP_Strategy_Agent
 *
 * Transforms content brief + competitor patterns into snippet-ready structures:
 * - Featured snippet paragraph (Position 0)
 * - List snippet (steps/bullets)
 * - Table snippet (comparison/data)
 * - FAQ expansions
 */
class ACB_SERP_Strategy_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'SERP_Strategy_Agent';

    /**
     * Execute the SERP strategy generation
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Generating SERP feature strategy' );

        // Validate prerequisites
        if ( empty( $state->chosen_topic ) ) {
            $this->warning( 'No topic available, skipping SERP strategy' );
            $state->serp_strategy = null;
            return $state;
        }

        // Use Speed model for efficiency
        $this->llm_client->use_model( 'speed' );

        try {
            $strategy = $this->generate_strategy( $state );

            if ( ! empty( $strategy ) ) {
                $state->serp_strategy = $strategy;
                $this->info( 'SERP strategy generated successfully' );
                $this->log_strategy_summary( $strategy );
            } else {
                $this->warning( 'Failed to generate SERP strategy, continuing without it' );
                $state->serp_strategy = null;
            }

        } catch ( Exception $e ) {
            $this->error( 'SERP strategy error: ' . $e->getMessage() );
            $state->serp_strategy = null;
        }

        $state->status = 'serp_strategy_generated';
        return $state;
    }

    /**
     * Generate SERP feature strategy.
     *
     * @param ACB_Content_State $state Content state.
     * @return array|null Strategy data or null on failure.
     */
    private function generate_strategy( ACB_Content_State $state ): ?array {
        $topic = $state->chosen_topic;
        $brief = $state->content_brief;
        $competitor = $state->competitor_analysis;

        // Determine snippet types to generate
        $snippet_hints = $this->analyze_snippet_potential( $topic, $brief, $competitor );

        $system_prompt = $this->build_system_prompt();
        $user_prompt = $this->build_user_prompt( $topic, $brief, $competitor, $snippet_hints );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt );
        $strategy = $this->parse_strategy_response( $response );

        if ( $strategy ) {
            $strategy['meta'] = array(
                'generated_at'  => current_time( 'mysql' ),
                'topic'         => $topic,
                'snippet_types' => $snippet_hints['types'],
            );
        }

        return $strategy;
    }

    /**
     * Analyze what snippet types are relevant.
     *
     * @param string     $topic      Topic string.
     * @param array|null $brief      Content brief.
     * @param array|null $competitor Competitor analysis.
     * @return array Snippet hints.
     */
    private function analyze_snippet_potential( string $topic, ?array $brief, ?array $competitor ): array {
        $topic_lower = strtolower( $topic );
        $types = array( 'featured_paragraph' );
        $hints = array();

        // List/how-to indicators
        $list_indicators = array( 'how to', 'steps', 'ways to', 'tips', 'guide', 'tutorial', 'process' );
        foreach ( $list_indicators as $indicator ) {
            if ( strpos( $topic_lower, $indicator ) !== false ) {
                $types[] = 'list_snippet';
                $hints[] = 'Topic suggests step-by-step format';
                break;
            }
        }

        // Table/comparison indicators
        $table_indicators = array( 'vs', 'comparison', 'difference', 'compare', 'best', 'top', 'alternatives' );
        foreach ( $table_indicators as $indicator ) {
            if ( strpos( $topic_lower, $indicator ) !== false ) {
                $types[] = 'table_snippet';
                $hints[] = 'Topic suggests comparison table';
                break;
            }
        }

        // FAQ from brief PAA questions
        if ( ! empty( $brief['paa_questions'] ) && count( $brief['paa_questions'] ) >= 2 ) {
            $types[] = 'faq_expansion';
            $hints[] = 'PAA questions available for FAQ expansion';
        }

        // Competitor schema patterns
        if ( ! empty( $competitor['insights']['common_schema_types'] ) ) {
            $schemas = $competitor['insights']['common_schema_types'];
            if ( in_array( 'FAQPage', $schemas, true ) && ! in_array( 'faq_expansion', $types, true ) ) {
                $types[] = 'faq_expansion';
                $hints[] = 'Competitors use FAQ schema';
            }
            if ( in_array( 'HowTo', $schemas, true ) && ! in_array( 'list_snippet', $types, true ) ) {
                $types[] = 'list_snippet';
                $hints[] = 'Competitors use HowTo schema';
            }
        }

        // Always include FAQ expansion
        if ( ! in_array( 'faq_expansion', $types, true ) ) {
            $types[] = 'faq_expansion';
        }

        return array(
            'types' => array_unique( $types ),
            'hints' => $hints,
        );
    }

    /**
     * Build system prompt.
     *
     * @return string System prompt.
     */
    private function build_system_prompt(): string {
        return <<<'PROMPT'
You are a SERP optimization specialist. Generate snippet-ready content structures for Google Featured Snippets.

Output JSON with these keys (include all that apply):

1. "featured_paragraph": 40-60 word direct answer starting with the key entity. Factual, quotable.

2. "list_snippet": Array of 5-8 clear steps/items, each 10-20 words. For processes or lists.

3. "table_snippet": {"headers": ["Col1", "Col2", "Col3"], "rows": [["a","b","c"]]}. 3-5 columns, 4-6 rows for comparisons.

4. "faq_expansion": Array of 3-5 {"question": "...", "answer": "..."} objects. Answers 30-50 words. Different from provided PAA.

5. "snippet_instructions": Array of 3-5 specific instructions for content placement.

Return ONLY valid JSON, no explanation.
PROMPT;
    }

    /**
     * Build user prompt with context.
     *
     * @param string     $topic         Topic.
     * @param array|null $brief         Content brief.
     * @param array|null $competitor    Competitor analysis.
     * @param array      $snippet_hints Hints.
     * @return string User prompt.
     */
    private function build_user_prompt( string $topic, ?array $brief, ?array $competitor, array $snippet_hints ): string {
        $prompt = "Topic: {$topic}\n\n";
        $prompt .= "Generate these snippet types: " . implode( ', ', $snippet_hints['types'] ) . "\n\n";

        if ( ! empty( $brief['keyword_intent']['primary_intent'] ) ) {
            $prompt .= "Intent: " . $brief['keyword_intent']['primary_intent'] . "\n";
        }

        if ( ! empty( $brief['outline'] ) ) {
            $prompt .= "Outline sections: ";
            $sections = array_map( function( $s ) { return $s['h2'] ?? ''; }, array_slice( $brief['outline'], 0, 5 ) );
            $prompt .= implode( ', ', array_filter( $sections ) ) . "\n";
        }

        if ( ! empty( $brief['paa_questions'] ) ) {
            $prompt .= "Existing PAA (generate DIFFERENT questions): ";
            $questions = array_map( function( $q ) {
                return is_array( $q ) ? ( $q['question'] ?? '' ) : $q;
            }, array_slice( $brief['paa_questions'], 0, 3 ) );
            $prompt .= implode( '; ', array_filter( $questions ) ) . "\n";
        }

        if ( ! empty( $competitor['insights']['what_to_cover'] ) ) {
            $prompt .= "Topics to cover: " . implode( ', ', array_slice( $competitor['insights']['what_to_cover'], 0, 5 ) ) . "\n";
        }

        if ( ! empty( $snippet_hints['hints'] ) ) {
            $prompt .= "Notes: " . implode( '; ', $snippet_hints['hints'] ) . "\n";
        }

        $prompt .= "\nGenerate SERP strategy JSON:";
        return $prompt;
    }

    /**
     * Parse LLM response into strategy.
     *
     * @param string $response LLM response.
     * @return array|null Parsed strategy.
     */
    private function parse_strategy_response( string $response ): ?array {
        $json_str = $response;

        // Remove markdown code blocks
        if ( preg_match( '/```(?:json)?\s*([\s\S]*?)\s*```/', $response, $matches ) ) {
            $json_str = $matches[1];
        }

        // Extract JSON object
        if ( preg_match( '/\{[\s\S]*\}/', $json_str, $matches ) ) {
            $json_str = $matches[0];
        }

        $strategy = json_decode( $json_str, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            $this->warning( 'Failed to parse strategy JSON: ' . json_last_error_msg() );
            return null;
        }

        if ( empty( $strategy['featured_paragraph'] ) && empty( $strategy['snippet_instructions'] ) ) {
            $this->warning( 'Strategy missing required fields' );
            return null;
        }

        return $strategy;
    }

    /**
     * Log strategy summary.
     *
     * @param array $strategy Strategy data.
     */
    private function log_strategy_summary( array $strategy ): void {
        $components = array();

        if ( ! empty( $strategy['featured_paragraph'] ) ) {
            $components[] = 'featured paragraph';
        }
        if ( ! empty( $strategy['list_snippet'] ) ) {
            $components[] = count( $strategy['list_snippet'] ) . '-step list';
        }
        if ( ! empty( $strategy['table_snippet']['rows'] ) ) {
            $components[] = count( $strategy['table_snippet']['rows'] ) . '-row table';
        }
        if ( ! empty( $strategy['faq_expansion'] ) ) {
            $components[] = count( $strategy['faq_expansion'] ) . ' FAQs';
        }

        $this->info( 'Strategy: ' . implode( ', ', $components ) );
    }

    /**
     * Format strategy for admin display.
     *
     * @param array $strategy Strategy data.
     * @return string HTML.
     */
    public static function format_strategy_for_display( array $strategy ): string {
        if ( empty( $strategy ) ) {
            return '<p>No SERP strategy available.</p>';
        }

        $html = '<div class="acb-serp-strategy">';

        if ( ! empty( $strategy['featured_paragraph'] ) ) {
            $html .= '<h4>Featured Snippet Paragraph</h4>';
            $html .= '<blockquote>' . esc_html( $strategy['featured_paragraph'] ) . '</blockquote>';
        }

        if ( ! empty( $strategy['list_snippet'] ) ) {
            $html .= '<h4>List Snippet</h4><ol>';
            foreach ( $strategy['list_snippet'] as $step ) {
                $html .= '<li>' . esc_html( $step ) . '</li>';
            }
            $html .= '</ol>';
        }

        if ( ! empty( $strategy['table_snippet']['headers'] ) ) {
            $html .= '<h4>Table Snippet</h4><table class="widefat striped"><thead><tr>';
            foreach ( $strategy['table_snippet']['headers'] as $h ) {
                $html .= '<th>' . esc_html( $h ) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ( $strategy['table_snippet']['rows'] ?? array() as $row ) {
                $html .= '<tr>';
                foreach ( $row as $cell ) {
                    $html .= '<td>' . esc_html( $cell ) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';
        }

        if ( ! empty( $strategy['faq_expansion'] ) ) {
            $html .= '<h4>FAQ Expansions</h4><dl>';
            foreach ( $strategy['faq_expansion'] as $faq ) {
                $html .= '<dt><strong>' . esc_html( $faq['question'] ?? '' ) . '</strong></dt>';
                $html .= '<dd>' . esc_html( $faq['answer'] ?? '' ) . '</dd>';
            }
            $html .= '</dl>';
        }

        $html .= '</div>';
        return $html;
    }
}

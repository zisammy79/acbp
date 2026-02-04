<?php
/**
 * Content Brief Agent
 *
 * Generates comprehensive content briefs before article writing.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Content_Brief_Agent
 *
 * Produces structured content briefs including:
 * - Target keyword intent analysis
 * - Detailed article outline with H2/H3 structure
 * - PAA-style questions (People Also Ask)
 * - Internal link plan
 * - Schema plan
 * - Voice profile reference
 */
class ACB_Content_Brief_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Content_Brief_Agent';

    /**
     * Execute the content brief generation
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Generating advanced content brief' );

        // Validate prerequisites
        $this->validate_state( $state, array( 'chosen_topic', 'seo_keywords' ) );

        // Use Speed model for efficiency
        $this->llm_client->use_model( 'speed' );

        try {
            // Generate the comprehensive brief
            $brief = $this->generate_brief( $state );

            if ( ! empty( $brief ) ) {
                $state->content_brief = $brief;
                $this->info( 'Content brief generated successfully' );
                $this->log_brief_summary( $brief );
            } else {
                $this->warning( 'Failed to generate content brief, continuing without it' );
                $state->content_brief = null;
            }

        } catch ( Exception $e ) {
            $this->error( 'Content brief generation error: ' . $e->getMessage() );
            $state->content_brief = null;
        }

        $state->status = 'brief_generated';
        return $state;
    }

    /**
     * Generate comprehensive content brief.
     *
     * @param ACB_Content_State $state Content state.
     * @return array|null Structured brief or null on failure.
     */
    private function generate_brief( ACB_Content_State $state ): ?array {
        // Gather context for brief generation
        $topic = $state->chosen_topic;
        $keywords = array_slice( $state->seo_keywords, 0, 10 );
        $questions = array_slice( $state->related_questions ?? array(), 0, 5 );
        $language = $state->content_language ?? 'English';

        // Get internal link targets
        $link_targets = $this->get_internal_link_targets();

        // Get voice profile summary
        $voice_summary = $this->get_voice_profile_summary();

        // Get schema recommendations
        $schema_plan = $this->determine_schema_plan( $topic );

        $system_prompt = $this->build_system_prompt();
        $user_prompt = $this->build_user_prompt(
            $topic,
            $keywords,
            $questions,
            $language,
            $link_targets,
            $voice_summary,
            $schema_plan
        );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt );
        $brief = $this->parse_brief_response( $response );

        if ( $brief ) {
            // Enrich with additional data
            $brief['meta'] = array(
                'generated_at' => current_time( 'mysql' ),
                'topic'        => $topic,
                'language'     => $language,
            );
            $brief['voice_profile'] = $voice_summary;
            $brief['schema_plan'] = $schema_plan;
        }

        return $brief;
    }

    /**
     * Build system prompt for brief generation.
     *
     * @return string System prompt.
     */
    private function build_system_prompt(): string {
        return <<<PROMPT
You are an expert content strategist and SEO specialist. Your task is to create comprehensive content briefs that guide article writers to produce high-quality, SEO-optimized content.

## Your Brief Must Include:

1. **Keyword Intent Analysis**
   - Primary intent: informational, transactional, navigational, or commercial
   - Search intent explanation (what the searcher wants to accomplish)
   - Content angle recommendation

2. **Article Outline**
   - Suggested title (engaging, includes primary keyword)
   - H2 sections (main topics to cover, 4-6 sections)
   - H3 subsections under each H2 where appropriate
   - Brief description of what each section should cover

3. **PAA Questions (People Also Ask)**
   - 5-8 questions that users commonly ask about this topic
   - These should be directly answerable in the article
   - Mix of basic and advanced questions

4. **Internal Linking Opportunities**
   - Suggest which provided internal pages to link to
   - Recommend anchor text for each link
   - Place suggestions within the outline

5. **Content Specifications**
   - Recommended word count range
   - Tone and style notes
   - Key points that MUST be covered
   - Unique angle or differentiator

## Output Format
Return a valid JSON object with this structure:
{
  "keyword_intent": {
    "primary_intent": "informational|transactional|navigational|commercial",
    "explanation": "...",
    "content_angle": "..."
  },
  "title_suggestion": "...",
  "outline": [
    {
      "h2": "Section Title",
      "description": "What to cover",
      "subsections": [
        {"h3": "Subsection Title", "description": "..."}
      ],
      "internal_links": [
        {"anchor": "suggested anchor text", "target_title": "Page Title"}
      ]
    }
  ],
  "paa_questions": [
    {"question": "...", "priority": "high|medium|low"}
  ],
  "specifications": {
    "word_count_min": 1200,
    "word_count_max": 2000,
    "tone_notes": "...",
    "must_cover": ["point 1", "point 2"],
    "unique_angle": "..."
  }
}

Return ONLY valid JSON, no markdown code blocks or explanation.
PROMPT;
    }

    /**
     * Build user prompt with all context.
     *
     * @param string $topic        Chosen topic.
     * @param array  $keywords     SEO keywords.
     * @param array  $questions    Related questions.
     * @param string $language     Content language.
     * @param array  $link_targets Internal link targets.
     * @param array  $voice        Voice profile summary.
     * @param array  $schema_plan  Schema recommendations.
     * @return string User prompt.
     */
    private function build_user_prompt(
        string $topic,
        array $keywords,
        array $questions,
        string $language,
        array $link_targets,
        array $voice,
        array $schema_plan
    ): string {
        $keywords_str = implode( ', ', $keywords );
        $questions_str = ! empty( $questions ) ? implode( "\n- ", $questions ) : 'None provided';

        $links_str = '';
        if ( ! empty( $link_targets ) ) {
            foreach ( array_slice( $link_targets, 0, 10 ) as $target ) {
                $links_str .= sprintf( "- %s (%s)\n", $target['title'], $target['url'] );
            }
        } else {
            $links_str = 'No internal pages available';
        }

        $voice_str = '';
        if ( ! empty( $voice['enabled'] ) ) {
            $voice_str = sprintf(
                "Tone: %s\nPersona: %s\nDo's: %s\nDon'ts: %s",
                $voice['tone'] ?? 'neutral',
                $voice['persona'] ?? 'not specified',
                $voice['dos'] ?? 'none',
                $voice['donts'] ?? 'none'
            );
        } else {
            $voice_str = 'Default neutral professional tone';
        }

        $schema_str = implode( ', ', $schema_plan['recommended'] ?? array( 'Article' ) );

        return <<<PROMPT
## Topic to Brief
{$topic}

## Target Language
{$language}

## SEO Keywords
{$keywords_str}

## Related Questions Already Identified
- {$questions_str}

## Available Internal Pages for Linking
{$links_str}

## Brand Voice Guidelines
{$voice_str}

## Schema Types to Consider
{$schema_str}

---

Generate a comprehensive content brief for this topic. Return ONLY valid JSON.
PROMPT;
    }

    /**
     * Parse the LLM response into a structured brief.
     *
     * @param string $response LLM response.
     * @return array|null Parsed brief or null.
     */
    private function parse_brief_response( string $response ): ?array {
        // Try to extract JSON from response
        $json_str = $response;

        // Remove markdown code blocks if present
        if ( preg_match( '/```(?:json)?\s*([\s\S]*?)\s*```/', $response, $matches ) ) {
            $json_str = $matches[1];
        }

        // Try to find JSON object
        if ( preg_match( '/\{[\s\S]*\}/', $json_str, $matches ) ) {
            $json_str = $matches[0];
        }

        $brief = json_decode( $json_str, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            $this->warning( 'Failed to parse brief JSON: ' . json_last_error_msg() );
            return null;
        }

        // Validate required fields
        if ( empty( $brief['outline'] ) || empty( $brief['keyword_intent'] ) ) {
            $this->warning( 'Brief missing required fields' );
            return null;
        }

        return $brief;
    }

    /**
     * Get internal link targets (Truth Pack + Cornerstone pages).
     *
     * @return array Link targets.
     */
    private function get_internal_link_targets(): array {
        $targets = array();
        $aeo_options = get_option( 'acb_aeo_settings', array() );

        // Truth Pack / About page
        $about_page_id = absint( $aeo_options['about_page_id'] ?? 0 );
        if ( $about_page_id && 'publish' === get_post_status( $about_page_id ) ) {
            $targets[] = array(
                'title'    => get_the_title( $about_page_id ),
                'url'      => get_permalink( $about_page_id ),
                'priority' => 'high',
                'type'     => 'about',
            );
        }

        // Cornerstone pages
        $cornerstone_ids = $aeo_options['cornerstone_pages'] ?? array();
        if ( ! empty( $cornerstone_ids ) && is_array( $cornerstone_ids ) ) {
            foreach ( array_slice( $cornerstone_ids, 0, 10 ) as $page_id ) {
                $page_id = absint( $page_id );
                if ( $page_id && 'publish' === get_post_status( $page_id ) && $page_id !== $about_page_id ) {
                    $targets[] = array(
                        'title'    => get_the_title( $page_id ),
                        'url'      => get_permalink( $page_id ),
                        'priority' => 'medium',
                        'type'     => 'cornerstone',
                    );
                }
            }
        }

        // Recent popular posts (if analytics available)
        $recent_posts = get_posts( array(
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 5,
            'orderby'        => 'comment_count',
            'order'          => 'DESC',
        ) );

        foreach ( $recent_posts as $post ) {
            $targets[] = array(
                'title'    => $post->post_title,
                'url'      => get_permalink( $post->ID ),
                'priority' => 'low',
                'type'     => 'related',
            );
        }

        return $targets;
    }

    /**
     * Get voice profile summary.
     *
     * @return array Voice profile data.
     */
    private function get_voice_profile_summary(): array {
        if ( ! class_exists( 'ACB_AEO_Admin' ) ) {
            return array( 'enabled' => false );
        }

        $voice = ACB_AEO_Admin::get_voice_profile();

        if ( empty( $voice ) || empty( $voice['enabled'] ) ) {
            return array( 'enabled' => false );
        }

        return array(
            'enabled' => true,
            'tone'    => $voice['tone_preset'] ?? 'neutral',
            'persona' => $voice['persona'] ?? '',
            'dos'     => $voice['vocabulary_do'] ?? '',
            'donts'   => $voice['vocabulary_dont'] ?? '',
        );
    }

    /**
     * Determine recommended schema types based on topic.
     *
     * @param string $topic Article topic.
     * @return array Schema plan.
     */
    private function determine_schema_plan( string $topic ): array {
        $topic_lower = strtolower( $topic );
        $recommended = array( 'Article' );

        // Detect HowTo content
        $howto_indicators = array( 'how to', 'guide', 'tutorial', 'steps to', 'way to', 'instructions' );
        foreach ( $howto_indicators as $indicator ) {
            if ( strpos( $topic_lower, $indicator ) !== false ) {
                $recommended[] = 'HowTo';
                break;
            }
        }

        // Detect FAQ potential
        $faq_indicators = array( 'faq', 'questions', 'answers', 'what is', 'why', 'when' );
        foreach ( $faq_indicators as $indicator ) {
            if ( strpos( $topic_lower, $indicator ) !== false ) {
                $recommended[] = 'FAQPage';
                break;
            }
        }

        // Detect review content
        $review_indicators = array( 'review', 'comparison', 'best', 'top', 'vs' );
        foreach ( $review_indicators as $indicator ) {
            if ( strpos( $topic_lower, $indicator ) !== false ) {
                $recommended[] = 'Review';
                break;
            }
        }

        return array(
            'recommended' => array_unique( $recommended ),
            'notes'       => 'Schema types based on topic analysis',
        );
    }

    /**
     * Log a summary of the generated brief.
     *
     * @param array $brief Generated brief.
     */
    private function log_brief_summary( array $brief ): void {
        $outline_count = count( $brief['outline'] ?? array() );
        $paa_count = count( $brief['paa_questions'] ?? array() );
        $intent = $brief['keyword_intent']['primary_intent'] ?? 'unknown';

        $this->info( sprintf(
            'Brief: %s intent, %d sections, %d PAA questions, %d-%d words recommended',
            ucfirst( $intent ),
            $outline_count,
            $paa_count,
            $brief['specifications']['word_count_min'] ?? 1000,
            $brief['specifications']['word_count_max'] ?? 2000
        ) );

        if ( ! empty( $brief['title_suggestion'] ) ) {
            $this->debug( 'Suggested title: ' . $brief['title_suggestion'] );
        }
    }

    /**
     * Format brief for display in admin UI.
     *
     * @param array $brief Content brief.
     * @return string HTML formatted brief.
     */
    public static function format_brief_for_display( array $brief ): string {
        if ( empty( $brief ) ) {
            return '<p>No content brief available.</p>';
        }

        $html = '<div class="acb-content-brief">';

        // Keyword Intent
        if ( ! empty( $brief['keyword_intent'] ) ) {
            $intent = $brief['keyword_intent'];
            $html .= '<h4>Keyword Intent</h4>';
            $html .= '<p><strong>Type:</strong> ' . esc_html( ucfirst( $intent['primary_intent'] ?? 'Unknown' ) ) . '</p>';
            if ( ! empty( $intent['explanation'] ) ) {
                $html .= '<p>' . esc_html( $intent['explanation'] ) . '</p>';
            }
        }

        // Title Suggestion
        if ( ! empty( $brief['title_suggestion'] ) ) {
            $html .= '<h4>Suggested Title</h4>';
            $html .= '<p><code>' . esc_html( $brief['title_suggestion'] ) . '</code></p>';
        }

        // Outline
        if ( ! empty( $brief['outline'] ) ) {
            $html .= '<h4>Article Outline</h4>';
            $html .= '<ol>';
            foreach ( $brief['outline'] as $section ) {
                $html .= '<li><strong>' . esc_html( $section['h2'] ?? 'Section' ) . '</strong>';
                if ( ! empty( $section['description'] ) ) {
                    $html .= '<br><small>' . esc_html( $section['description'] ) . '</small>';
                }
                if ( ! empty( $section['subsections'] ) ) {
                    $html .= '<ul>';
                    foreach ( $section['subsections'] as $sub ) {
                        $html .= '<li>' . esc_html( $sub['h3'] ?? '' ) . '</li>';
                    }
                    $html .= '</ul>';
                }
                $html .= '</li>';
            }
            $html .= '</ol>';
        }

        // PAA Questions
        if ( ! empty( $brief['paa_questions'] ) ) {
            $html .= '<h4>PAA Questions to Answer</h4>';
            $html .= '<ul>';
            foreach ( $brief['paa_questions'] as $q ) {
                $question = is_array( $q ) ? ( $q['question'] ?? '' ) : $q;
                $html .= '<li>' . esc_html( $question ) . '</li>';
            }
            $html .= '</ul>';
        }

        // Specifications
        if ( ! empty( $brief['specifications'] ) ) {
            $specs = $brief['specifications'];
            $html .= '<h4>Specifications</h4>';
            $html .= '<ul>';
            if ( isset( $specs['word_count_min'], $specs['word_count_max'] ) ) {
                $html .= '<li>Word count: ' . esc_html( $specs['word_count_min'] ) . '-' . esc_html( $specs['word_count_max'] ) . '</li>';
            }
            if ( ! empty( $specs['tone_notes'] ) ) {
                $html .= '<li>Tone: ' . esc_html( $specs['tone_notes'] ) . '</li>';
            }
            if ( ! empty( $specs['unique_angle'] ) ) {
                $html .= '<li>Angle: ' . esc_html( $specs['unique_angle'] ) . '</li>';
            }
            $html .= '</ul>';
        }

        $html .= '</div>';

        return $html;
    }
}

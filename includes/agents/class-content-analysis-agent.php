<?php
/**
 * Content Analysis Agent
 *
 * Analyzes source content and generates candidate topics.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Content_Analysis_Agent
 *
 * Uses the Speed Model to:
 * - Summarize long posts (>2000 words)
 * - Generate a list of 10 related topic ideas
 */
class ACB_Content_Analysis_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Content_Analysis_Agent';

    /**
     * Word count threshold for summarization
     *
     * @var int
     */
    const SUMMARIZATION_THRESHOLD = 2000;

    /**
     * Number of topics to generate
     *
     * @var int
     */
    const TOPIC_COUNT = 10;

    /**
     * Execute the content analysis
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting content analysis' );

        // Validate we have source content
        $this->validate_state( $state, array( 'source_post_content', 'source_post_title' ) );

        // Use Speed Model for all operations
        $this->llm_client->use_model( 'speed' );

        // Check if we need to summarize first
        $context_content = $this->prepare_context( $state );

        // Generate candidate topics
        $state->candidate_topics = $this->brainstorm_topics( $state, $context_content );

        $this->info( sprintf(
            'Generated %d candidate topics',
            count( $state->candidate_topics )
        ) );

        $state->status = 'topics_generated';

        return $state;
    }

    /**
     * Prepare context content, summarizing if necessary
     *
     * @param ACB_Content_State $state Content state
     * @return string Context content for brainstorming
     */
    private function prepare_context( ACB_Content_State $state ) {
        $this->debug( sprintf(
            'Source content word count: %d (threshold: %d)',
            $state->source_word_count,
            self::SUMMARIZATION_THRESHOLD
        ) );

        // If content is short enough, use it directly
        if ( $state->source_word_count <= self::SUMMARIZATION_THRESHOLD ) {
            return $state->source_post_text;
        }

        // Summarize long content
        $this->info( 'Summarizing long content before brainstorming' );

        $summary = $this->summarize_content( $state );
        $state->source_summary = $summary;

        return $summary;
    }

    /**
     * Summarize long content using Speed Model
     *
     * @param ACB_Content_State $state Content state
     * @return string Summarized content
     */
    private function summarize_content( ACB_Content_State $state ) {
        $system_prompt = <<<PROMPT
You are a content summarizer. Create a concise summary of the provided article.
Focus on:
- Main topic and thesis
- Key points and arguments
- Target audience and tone
- Important keywords and themes

Keep the summary under 500 words. Be factual and preserve the essence of the content.
PROMPT;

        // Truncate content to avoid token limits (approx 4000 words max input)
        $content = $this->truncate_text( $state->source_post_text, 16000 );

        $user_prompt = sprintf(
            "Article Title: %s\n\nArticle Content:\n%s\n\nProvide a concise summary:",
            $state->source_post_title,
            $content
        );

        $summary = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 800,
            'temperature' => 0.3,
        ) );

        $this->debug( sprintf( 'Generated summary (%d words)', str_word_count( $summary ) ) );

        return trim( $summary );
    }

    /**
     * Brainstorm candidate topics based on context
     *
     * @param ACB_Content_State $state   Content state
     * @param string            $context Context content (full or summarized)
     * @return array List of topic strings
     */
    private function brainstorm_topics( ACB_Content_State $state, string $context ) {
        $system_prompt = $this->get_brainstorm_system_prompt();

        $user_prompt = sprintf(
            "Source Article Title: %s\n\nSource Content Summary:\n%s\n\nGenerate %d unique, related article topic ideas:",
            $state->source_post_title,
            $this->truncate_text( $context, 4000 ),
            self::TOPIC_COUNT
        );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 1000,
            'temperature' => 0.8, // Higher temperature for creative variety
        ) );

        $topics = $this->parse_topics_response( $response );

        // Ensure we have at least some topics
        if ( empty( $topics ) ) {
            $this->warning( 'Failed to parse topics, attempting fallback parsing' );
            $topics = $this->fallback_parse_topics( $response );
        }

        // Deduplicate and clean
        $topics = $this->clean_topics( $topics );

        return $topics;
    }

    /**
     * Get system prompt for topic brainstorming
     *
     * @return string
     */
    private function get_brainstorm_system_prompt() {
        return <<<PROMPT
You are a creative content strategist. Based on the source article, generate unique article topic ideas that:

1. Are related to the source topic but explore different angles
2. Would appeal to a similar audience
3. Provide fresh perspectives or complementary information
4. Are specific and actionable (not vague or generic)
5. Have strong headline potential

IMPORTANT: Return the topics as a valid JSON array of strings, like this:
["Topic 1: A specific angle on the subject", "Topic 2: Another interesting perspective", "Topic 3: A how-to guide related to the topic"]

Rules:
- Each topic should be a complete article title or headline idea
- Avoid generic topics like "Introduction to X" or "Everything about X"
- Include a mix of how-to guides, listicles, deep-dives, and opinion pieces
- Each topic must be distinct and not overlap significantly with others
- Do NOT include numbering in the topic titles themselves
PROMPT;
    }

    /**
     * Parse topics from LLM response
     *
     * @param string $response Raw LLM response
     * @return array List of topics
     */
    private function parse_topics_response( string $response ) {
        // Primary method: parse as list (handles JSON, numbered lists, etc.)
        $topics = $this->parse_list( $response );

        if ( ! empty( $topics ) ) {
            return $topics;
        }

        return array();
    }

    /**
     * Fallback topic parsing for unusual formats
     *
     * @param string $response Raw LLM response
     * @return array List of topics
     */
    private function fallback_parse_topics( string $response ) {
        $topics = array();

        // Try to extract anything that looks like a topic
        // Pattern: lines that are 10-200 characters and don't look like meta-text
        $lines = preg_split( '/[\r\n]+/', $response );

        foreach ( $lines as $line ) {
            $line = trim( $line );

            // Skip empty lines
            if ( empty( $line ) ) {
                continue;
            }

            // Skip lines that are too short or too long
            if ( strlen( $line ) < 10 || strlen( $line ) > 200 ) {
                continue;
            }

            // Skip lines that look like instructions or meta-text
            if ( preg_match( '/^(here|note|remember|please|sure|i would|i can|based on)/i', $line ) ) {
                continue;
            }

            // Clean up the line
            $line = preg_replace( '/^\d+[\.\)\:]\s*/', '', $line );
            $line = preg_replace( '/^[\-\*\+]\s+/', '', $line );
            $line = trim( $line, '"\'`[]{}' );

            if ( strlen( $line ) >= 10 ) {
                $topics[] = $line;
            }
        }

        return $topics;
    }

    /**
     * Clean and deduplicate topics
     *
     * @param array $topics Raw topics list
     * @return array Cleaned topics
     */
    private function clean_topics( array $topics ) {
        $cleaned = array();
        $seen = array();

        foreach ( $topics as $topic ) {
            // Normalize
            $topic = trim( $topic );
            $topic = preg_replace( '/\s+/', ' ', $topic );

            // Skip empty
            if ( empty( $topic ) ) {
                continue;
            }

            // Skip duplicates (case-insensitive)
            $normalized = strtolower( $topic );
            if ( isset( $seen[ $normalized ] ) ) {
                continue;
            }

            // Skip topics that are just numbers or very short
            if ( preg_match( '/^\d+$/', $topic ) || strlen( $topic ) < 15 ) {
                continue;
            }

            $seen[ $normalized ] = true;
            $cleaned[] = $topic;
        }

        // Limit to expected count
        return array_slice( $cleaned, 0, self::TOPIC_COUNT );
    }
}

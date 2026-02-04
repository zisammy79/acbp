<?php
/**
 * SEO Analysis Agent
 *
 * Generates SEO keywords and user questions for the chosen topic.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_SEO_Analysis_Agent
 *
 * Uses the Speed Model to analyze the chosen topic and generate:
 * - Relevant SEO keywords for optimization
 * - Common user questions to answer in the article
 */
class ACB_SEO_Analysis_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'SEO_Analysis_Agent';

    /**
     * Execute the SEO analysis
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting SEO analysis' );

        // Validate we have a chosen topic - this is the ONLY context we need
        $this->validate_state( $state, array( 'chosen_topic' ) );

        // Load user-defined targeted LLM keywords
        $state->targeted_llm_keywords = $this->get_targeted_llm_keywords();

        if ( ! empty( $state->targeted_llm_keywords ) ) {
            $this->info( sprintf(
                'Loaded %d targeted LLM keywords for AI search optimization',
                count( $state->targeted_llm_keywords )
            ) );
        }

        // Use Speed Model for this analysis task
        $this->llm_client->use_model( 'speed' );

        // Generate SEO data
        $seo_data = $this->analyze_topic( $state );

        $state->seo_keywords = $seo_data['keywords'] ?? array();
        $state->related_questions = $seo_data['questions'] ?? array();

        // Merge targeted LLM keywords with generated SEO keywords (prioritizing user-defined)
        if ( ! empty( $state->targeted_llm_keywords ) ) {
            $state->seo_keywords = $this->merge_keywords_with_priority(
                $state->targeted_llm_keywords,
                $state->seo_keywords
            );
        }

        $this->info( sprintf(
            'Generated %d SEO keywords and %d related questions',
            count( $state->seo_keywords ),
            count( $state->related_questions )
        ) );

        $state->status = 'seo_analyzed';

        return $state;
    }

    /**
     * Get targeted LLM keywords from plugin settings
     *
     * @return array Parsed and processed keywords
     */
    private function get_targeted_llm_keywords() {
        $raw_keywords = $this->options['targeted_llm_keywords'] ?? '';

        if ( empty( $raw_keywords ) ) {
            return array();
        }

        // Parse comma-separated keywords
        $keywords = array_map( 'trim', explode( ',', $raw_keywords ) );

        // Filter empty values and normalize
        $keywords = array_filter( $keywords, function( $keyword ) {
            return strlen( $keyword ) >= 2;
        } );

        // Process long keywords into smaller chunks for token efficiency
        $processed_keywords = array();
        foreach ( $keywords as $keyword ) {
            $processed_keywords[] = strtolower( trim( $keyword ) );

            // If keyword is a long phrase (>50 chars), also extract key terms
            if ( strlen( $keyword ) > 50 ) {
                $chunks = $this->extract_keyword_chunks( $keyword );
                foreach ( $chunks as $chunk ) {
                    if ( ! in_array( $chunk, $processed_keywords, true ) ) {
                        $processed_keywords[] = $chunk;
                    }
                }
            }
        }

        return array_unique( $processed_keywords );
    }

    /**
     * Extract smaller keyword chunks from long phrases
     *
     * @param string $phrase Long keyword phrase
     * @return array Extracted chunks
     */
    private function extract_keyword_chunks( string $phrase ) {
        $chunks = array();
        $words = explode( ' ', strtolower( trim( $phrase ) ) );

        // Remove common stop words
        $stop_words = array( 'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'is', 'are', 'was', 'were', 'be', 'been', 'being' );
        $filtered_words = array_filter( $words, function( $word ) use ( $stop_words ) {
            return strlen( $word ) > 2 && ! in_array( $word, $stop_words, true );
        } );

        // Create 2-3 word combinations from the filtered words
        $filtered_words = array_values( $filtered_words );
        $word_count = count( $filtered_words );

        // Add individual meaningful words (4+ characters)
        foreach ( $filtered_words as $word ) {
            if ( strlen( $word ) >= 4 ) {
                $chunks[] = $word;
            }
        }

        // Add 2-word combinations
        for ( $i = 0; $i < $word_count - 1; $i++ ) {
            $combo = $filtered_words[ $i ] . ' ' . $filtered_words[ $i + 1 ];
            if ( strlen( $combo ) >= 6 ) {
                $chunks[] = $combo;
            }
        }

        return array_slice( array_unique( $chunks ), 0, 5 ); // Limit to 5 chunks per phrase
    }

    /**
     * Merge user-defined keywords with generated keywords, prioritizing user-defined
     *
     * @param array $priority_keywords User-defined keywords (higher priority)
     * @param array $generated_keywords LLM-generated keywords
     * @return array Merged keywords array
     */
    private function merge_keywords_with_priority( array $priority_keywords, array $generated_keywords ) {
        // Start with user-defined keywords
        $merged = $priority_keywords;

        // Add generated keywords that don't overlap
        foreach ( $generated_keywords as $keyword ) {
            $is_duplicate = false;
            foreach ( $priority_keywords as $priority ) {
                // Check if generated keyword is a substring or superset of priority keyword
                if (
                    stripos( $keyword, $priority ) !== false ||
                    stripos( $priority, $keyword ) !== false
                ) {
                    $is_duplicate = true;
                    break;
                }
            }

            if ( ! $is_duplicate && ! in_array( $keyword, $merged, true ) ) {
                $merged[] = $keyword;
            }
        }

        // Limit total keywords to prevent prompt bloat
        return array_slice( $merged, 0, 20 );
    }

    /**
     * Analyze the topic for SEO optimization
     *
     * @param ACB_Content_State $state Content state
     * @return array Array with 'keywords' and 'questions'
     */
    private function analyze_topic( ACB_Content_State $state ) {
        $system_prompt = $this->get_system_prompt( $state );
        $content_language = $state->content_language ?? 'English';

        // Build user prompt with targeted keywords context if available
        $user_prompt = sprintf(
            "Analyze this article topic for SEO optimization:\n\n**%s**\n\n",
            $state->chosen_topic
        );

        // Add targeted LLM keywords context for better analysis
        if ( ! empty( $state->targeted_llm_keywords ) ) {
            $priority_keywords = array_slice( $state->targeted_llm_keywords, 0, 10 );
            $user_prompt .= sprintf(
                "## Priority LLM Keywords (must be central to analysis):\n%s\n\n",
                implode( ', ', $priority_keywords )
            );
            $user_prompt .= "Ensure the generated keywords and questions align with and expand upon these priority terms for optimal LLM discoverability.\n\n";
        }

        // Add language instruction if not English
        if ( strcasecmp( $content_language, 'English' ) !== 0 ) {
            $user_prompt .= sprintf(
                "## CRITICAL LANGUAGE REQUIREMENT:\nYou MUST generate ALL keywords and questions natively in %s. Do NOT write in English and translate. Think and write directly in %s.\n\n",
                $content_language,
                $content_language
            );
        }

        $user_prompt .= "Generate SEO keywords and related user questions:";

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 800,
            'temperature' => 0.5,
        ) );

        return $this->parse_seo_response( $response );
    }

    /**
     * Get the system prompt for SEO analysis
     *
     * @param ACB_Content_State $state Content state for context
     * @return string
     */
    private function get_system_prompt( ACB_Content_State $state = null ) {
        $has_llm_keywords = ! empty( $state ) && ! empty( $state->targeted_llm_keywords );
        $content_language = ! empty( $state ) ? ( $state->content_language ?? 'English' ) : 'English';
        $is_non_english = strcasecmp( $content_language, 'English' ) !== 0;

        $base_prompt = <<<PROMPT
You are an expert SEO analyst and content strategist specializing in optimization for BOTH traditional search engines AND Large Language Models (LLMs) like ChatGPT, Gemini, and Claude.

## Your Analysis Must Include:

1. **SEO Keywords (10-15 keywords)**:
   - Primary keyword (the main topic)
   - Secondary keywords (related terms)
   - Long-tail keywords (specific phrases users search for)
   - LSI keywords (semantically related terms)
   - Include a mix of high-volume and low-competition terms

2. **Related User Questions (3-5 questions)**:
   - Questions users commonly search for about this topic
   - "People Also Ask" style questions
   - Questions that indicate search intent (informational, transactional, etc.)
   - Questions that can be answered in the article for featured snippet optimization
   - **Questions that LLMs would need to answer about this topic** (AI search queries)

## LLM Optimization Focus:
When analyzing keywords and questions, prioritize:
- **Direct Answer Potential**: Terms that lead to clear, concise definitions LLMs can extract
- **Entity Recognition**: Named entities, specific concepts, and proper nouns that LLMs can identify
- **Contextual Clarity**: Keywords that establish clear topical context for AI summarization
- **Question-Answer Alignment**: Questions that match how users query AI assistants

PROMPT;

        if ( $has_llm_keywords ) {
            $base_prompt .= <<<PROMPT

## Priority Targeted Keywords:
The user has specified priority keywords for LLM visibility. Your analysis MUST:
- Ensure generated keywords semantically support and expand upon these priority terms
- Generate questions that would lead LLMs to reference content containing these terms
- Consider how AI systems would connect these terms to user queries

PROMPT;
        }

        // Add language-specific instructions if not English
        if ( $is_non_english ) {
            $base_prompt .= <<<PROMPT

## CRITICAL: Content Language Requirement
**You MUST generate ALL output natively in {$content_language}.**
- Think and write directly in {$content_language} - do NOT write in English and translate
- Keywords must be actual {$content_language} search terms that native speakers would use
- Questions must be phrased naturally in {$content_language}
- Consider {$content_language}-speaking market search behavior and terminology

PROMPT;
        }

        $base_prompt .= <<<PROMPT

## Output Format:
Return a valid JSON object containing two keys: 'keywords' (an array of 10-15 related SEO keywords) and 'questions' (an array of 3-5 common user questions), like this:

{
    "keywords": ["primary keyword", "secondary keyword 1", "long-tail keyword phrase", "related term", "lsi keyword"],
    "questions": ["What is the best way to..?", "How do I..?", "Why is..important?"]
}

## Guidelines:
- Keywords should be realistic search terms people actually use
- Questions should be natural language queries (both for Google AND AI assistants)
- Focus on search intent and user needs
- Consider both Google and AI search engines (Gemini, ChatGPT, Claude)
- Include entity-based keywords when relevant (brands, concepts, techniques)
- Prioritize terms that help LLMs provide accurate, direct answers

Return ONLY the JSON object, no additional text.
PROMPT;

        return $base_prompt;
    }

    /**
     * Parse the SEO analysis response
     *
     * @param string $response Raw LLM response
     * @return array Parsed data with 'keywords' and 'questions'
     */
    private function parse_seo_response( string $response ) {
        $default = array(
            'keywords'  => array(),
            'questions' => array(),
        );

        try {
            $data = $this->parse_json( $response );

            if ( ! is_array( $data ) ) {
                throw new Exception( 'Response is not an array' );
            }

            // Validate and clean keywords
            $keywords = array();
            if ( isset( $data['keywords'] ) && is_array( $data['keywords'] ) ) {
                foreach ( $data['keywords'] as $keyword ) {
                    if ( is_string( $keyword ) && strlen( trim( $keyword ) ) > 1 ) {
                        $keywords[] = trim( strtolower( $keyword ) );
                    }
                }
            }

            // Validate and clean questions
            $questions = array();
            if ( isset( $data['questions'] ) && is_array( $data['questions'] ) ) {
                foreach ( $data['questions'] as $question ) {
                    if ( is_string( $question ) && strlen( trim( $question ) ) > 10 ) {
                        $questions[] = trim( $question );
                    }
                }
            }

            // Ensure we have at least some data
            if ( empty( $keywords ) ) {
                $this->warning( 'No valid keywords parsed, using fallback' );
                $keywords = $this->fallback_keywords( $response );
            }

            if ( empty( $questions ) ) {
                $this->warning( 'No valid questions parsed, using fallback' );
                $questions = $this->fallback_questions( $response );
            }

            return array(
                'keywords'  => array_slice( array_unique( $keywords ), 0, 15 ),
                'questions' => array_slice( $questions, 0, 5 ),
            );

        } catch ( Exception $e ) {
            $this->warning( 'Failed to parse SEO response: ' . $e->getMessage() );
            return array(
                'keywords'  => $this->fallback_keywords( $response ),
                'questions' => $this->fallback_questions( $response ),
            );
        }
    }

    /**
     * Fallback keyword extraction
     *
     * @param string $response Raw response
     * @return array
     */
    private function fallback_keywords( string $response ) {
        $keywords = array();

        // Try to find quoted strings that look like keywords
        if ( preg_match_all( '/"([^"]{2,50})"/', $response, $matches ) ) {
            foreach ( $matches[1] as $match ) {
                // Filter out things that look like questions
                if ( strpos( $match, '?' ) === false && strlen( $match ) < 50 ) {
                    $keywords[] = strtolower( trim( $match ) );
                }
            }
        }

        return array_slice( array_unique( $keywords ), 0, 15 );
    }

    /**
     * Fallback question extraction
     *
     * @param string $response Raw response
     * @return array
     */
    private function fallback_questions( string $response ) {
        $questions = array();

        // Try to find strings that look like questions
        if ( preg_match_all( '/"([^"]*\?)"/', $response, $matches ) ) {
            foreach ( $matches[1] as $match ) {
                if ( strlen( $match ) > 10 && strlen( $match ) < 200 ) {
                    $questions[] = trim( $match );
                }
            }
        }

        return array_slice( $questions, 0, 5 );
    }
}

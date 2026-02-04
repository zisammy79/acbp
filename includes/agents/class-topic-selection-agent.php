<?php
/**
 * Topic Selection Agent
 *
 * Selects the best topic from candidates using local PHP logic.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Topic_Selection_Agent
 *
 * Filters candidate topics against existing content using local similarity checks.
 * Only uses LLM as a last resort for tie-breaking between final candidates.
 */
class ACB_Topic_Selection_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Topic_Selection_Agent';

    /**
     * Similarity threshold for considering topics as duplicates
     *
     * @var float
     */
    const SIMILARITY_THRESHOLD = 0.5;

    /**
     * Number of top candidates to consider for final selection
     *
     * @var int
     */
    const TOP_CANDIDATES = 3;

    /**
     * Execute the topic selection
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     * @throws ACB_Stop_Pipeline_Exception When no unique topics available
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting topic selection' );

        // Check for planned topic override
        $planned_topic = apply_filters( 'acb_override_chosen_topic', null );
        if ( $planned_topic ) {
            $this->info( sprintf( 'Using planned topic: %s', $planned_topic ) );
            $state->chosen_topic = $planned_topic;
            $state->status = 'topic_selected';
            return $state;
        }

        // Validate we have candidate topics
        $this->validate_state( $state, array( 'candidate_topics' ) );

        // Load existing titles if not already loaded
        if ( empty( $state->existing_titles ) ) {
            $state->load_existing_titles();
            $this->debug( sprintf( 'Loaded %d existing titles', count( $state->existing_titles ) ) );
        }

        // Filter topics using local similarity check
        $state->filtered_topics = $this->filter_similar_topics(
            $state->candidate_topics,
            $state->existing_titles
        );

        $this->info( sprintf(
            'Filtered topics: %d/%d passed similarity check',
            count( $state->filtered_topics ),
            count( $state->candidate_topics )
        ) );

        // Check if we have any unique topics
        if ( empty( $state->filtered_topics ) ) {
            $this->warning( 'No unique topics remaining after similarity check' );
            $state->add_warning( $this->name, 'All candidate topics were too similar to existing content' );
            throw new ACB_Stop_Pipeline_Exception( 'No unique topics available' );
        }

        // Select the best topic
        $state->chosen_topic = $this->select_best_topic( $state );

        $this->info( sprintf( 'Selected topic: %s', $state->chosen_topic ) );

        $state->status = 'topic_selected';

        return $state;
    }

    /**
     * Filter topics that are too similar to existing content
     *
     * @param array $candidates      Candidate topic list
     * @param array $existing_titles Existing post titles
     * @return array Filtered topics with similarity scores
     */
    private function filter_similar_topics( array $candidates, array $existing_titles ) {
        $filtered = array();

        foreach ( $candidates as $topic ) {
            $max_similarity = $this->find_max_similarity( $topic, $existing_titles );

            $this->debug( sprintf(
                'Topic "%s" - max similarity: %.2f',
                $this->truncate_text( $topic, 50 ),
                $max_similarity
            ) );

            if ( $max_similarity < self::SIMILARITY_THRESHOLD ) {
                $filtered[] = array(
                    'topic'      => $topic,
                    'similarity' => $max_similarity,
                    'uniqueness' => 1 - $max_similarity,
                );
            }
        }

        // Sort by uniqueness (most unique first)
        usort( $filtered, function( $a, $b ) {
            return $b['uniqueness'] <=> $a['uniqueness'];
        } );

        return $filtered;
    }

    /**
     * Find maximum similarity between a topic and existing titles
     *
     * @param string $topic    Topic to check
     * @param array  $existing Existing titles
     * @return float Maximum similarity score
     */
    private function find_max_similarity( string $topic, array $existing ) {
        $max_similarity = 0.0;
        $topic_lower = strtolower( $topic );

        // Extract significant words from topic
        $topic_words = $this->extract_significant_words( $topic_lower );

        foreach ( $existing as $title ) {
            $title_lower = is_string( $title ) ? $title : strtolower( $title );

            // Quick exact match check
            if ( $topic_lower === $title_lower ) {
                return 1.0;
            }

            // Check for significant substring overlap
            if ( strpos( $topic_lower, $title_lower ) !== false ||
                 strpos( $title_lower, $topic_lower ) !== false ) {
                $max_similarity = max( $max_similarity, 0.9 );
                continue;
            }

            // Word-based similarity
            $similarity = $this->calculate_similarity( $topic, $title );
            $max_similarity = max( $max_similarity, $similarity );

            // Also check significant word overlap
            $title_words = $this->extract_significant_words( $title_lower );
            $word_overlap = $this->calculate_word_overlap( $topic_words, $title_words );
            $max_similarity = max( $max_similarity, $word_overlap );
        }

        return $max_similarity;
    }

    /**
     * Extract significant words (remove stop words and short words)
     *
     * @param string $text Text to process
     * @return array Significant words
     */
    private function extract_significant_words( string $text ) {
        $stop_words = array(
            'the', 'a', 'an', 'is', 'are', 'was', 'were', 'be', 'been', 'being',
            'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should',
            'may', 'might', 'must', 'shall', 'can', 'need', 'dare', 'ought', 'used',
            'to', 'of', 'in', 'for', 'on', 'with', 'at', 'by', 'from', 'as', 'into',
            'through', 'during', 'before', 'after', 'above', 'below', 'between',
            'and', 'but', 'or', 'nor', 'so', 'yet', 'both', 'either', 'neither',
            'not', 'only', 'own', 'same', 'than', 'too', 'very', 'just', 'also',
            'how', 'what', 'why', 'when', 'where', 'which', 'who', 'whom', 'whose',
            'this', 'that', 'these', 'those', 'it', 'its', 'you', 'your', 'yours',
            'he', 'him', 'his', 'she', 'her', 'hers', 'we', 'us', 'our', 'ours',
            'they', 'them', 'their', 'theirs', 'i', 'me', 'my', 'mine',
            'all', 'any', 'each', 'every', 'few', 'more', 'most', 'other', 'some',
            'such', 'no', 'about', 'up', 'out', 'one', 'two', 'first', 'new', 'now',
            'way', 'ways', 'thing', 'things', 'get', 'got', 'make', 'made', 'like',
            'best', 'top', 'guide', 'ultimate', 'complete', 'essential', 'simple',
        );

        $words = preg_split( '/\W+/', $text, -1, PREG_SPLIT_NO_EMPTY );
        $significant = array();

        foreach ( $words as $word ) {
            // Skip short words and stop words
            if ( strlen( $word ) < 3 || in_array( $word, $stop_words, true ) ) {
                continue;
            }
            $significant[] = $word;
        }

        return array_unique( $significant );
    }

    /**
     * Calculate word overlap between two word sets
     *
     * @param array $words1 First word set
     * @param array $words2 Second word set
     * @return float Overlap score (0-1)
     */
    private function calculate_word_overlap( array $words1, array $words2 ) {
        if ( empty( $words1 ) || empty( $words2 ) ) {
            return 0.0;
        }

        $intersection = array_intersect( $words1, $words2 );
        $smaller_set = min( count( $words1 ), count( $words2 ) );

        // Use smaller set as denominator for higher sensitivity
        return count( $intersection ) / $smaller_set;
    }

    /**
     * Select the best topic from filtered candidates
     *
     * @param ACB_Content_State $state Content state
     * @return string Chosen topic
     */
    private function select_best_topic( ACB_Content_State $state ) {
        $filtered = $state->filtered_topics;

        // If only one topic, return it
        if ( count( $filtered ) === 1 ) {
            return $filtered[0]['topic'];
        }

        // Get top candidates
        $top_candidates = array_slice( $filtered, 0, self::TOP_CANDIDATES );

        // If top candidates have similar uniqueness scores, use LLM for tie-break
        if ( $this->need_llm_tiebreak( $top_candidates ) ) {
            return $this->llm_tiebreak( $state, $top_candidates );
        }

        // Otherwise, return the most unique topic
        return $top_candidates[0]['topic'];
    }

    /**
     * Check if we need LLM for tie-breaking
     *
     * @param array $candidates Top candidates
     * @return bool
     */
    private function need_llm_tiebreak( array $candidates ) {
        if ( count( $candidates ) < 2 ) {
            return false;
        }

        // Check if top candidates have very similar uniqueness scores
        $first_score = $candidates[0]['uniqueness'];
        $second_score = $candidates[1]['uniqueness'];

        // If scores are within 0.1, consider it a tie
        return abs( $first_score - $second_score ) < 0.1;
    }

    /**
     * Use LLM to break tie between similar candidates
     *
     * @param ACB_Content_State $state      Content state
     * @param array             $candidates Top candidates
     * @return string Chosen topic
     */
    private function llm_tiebreak( ACB_Content_State $state, array $candidates ) {
        $this->info( 'Using LLM for tie-break between similar candidates' );

        // Use speed model for this simple task
        $this->llm_client->use_model( 'speed' );

        $topic_list = array_map( function( $c, $i ) {
            return sprintf( '%d. %s', $i + 1, $c['topic'] );
        }, $candidates, array_keys( $candidates ) );

        $system_prompt = <<<PROMPT
You are a content strategist. From the given topics, select the ONE that:
1. Would generate the most reader interest
2. Has the best headline appeal
3. Offers unique value

Reply with ONLY the number (1, 2, or 3) of your chosen topic. Nothing else.
PROMPT;

        $user_prompt = sprintf(
            "Original article topic: %s\n\nCandidate topics:\n%s\n\nWhich topic number do you choose?",
            $state->source_post_title,
            implode( "\n", $topic_list )
        );

        try {
            $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
                'max_tokens'  => 5,
                'temperature' => 0.3,
            ) );

            // Extract number from response
            if ( preg_match( '/(\d+)/', trim( $response ), $matches ) ) {
                $choice = (int) $matches[1];
                if ( $choice >= 1 && $choice <= count( $candidates ) ) {
                    return $candidates[ $choice - 1 ]['topic'];
                }
            }

            $this->warning( 'LLM returned unexpected response, using first candidate' );

        } catch ( Exception $e ) {
            $this->warning( 'LLM tie-break failed: ' . $e->getMessage() );
        }

        // Fallback to first (most unique) candidate
        return $candidates[0]['topic'];
    }
}

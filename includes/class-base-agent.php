<?php
/**
 * Base Agent Class
 *
 * Abstract base class for all specialized agents.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Abstract Class ACB_Base_Agent
 *
 * All specialized agents must extend this class.
 */
abstract class ACB_Base_Agent {

    /**
     * Agent name for identification
     *
     * @var string
     */
    protected $name = 'base';

    /**
     * LLM Client instance
     *
     * @var ACB_LLM_Client
     */
    protected $llm_client;

    /**
     * Plugin options
     *
     * @var array
     */
    protected $options;

    /**
     * Constructor
     *
     * @param ACB_LLM_Client $llm_client LLM client instance
     * @param array          $options    Plugin options
     */
    public function __construct( ACB_LLM_Client $llm_client, array $options ) {
        $this->llm_client = $llm_client;
        $this->options = $options;
    }

    /**
     * Execute the agent's task
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    abstract public function execute( ACB_Content_State $state ): ACB_Content_State;

    /**
     * Get agent name
     *
     * @return string
     */
    public function get_name() {
        return $this->name;
    }

    /**
     * Log a message with agent context
     *
     * @param string $level   Log level (debug, info, warning, error)
     * @param string $message Message to log
     */
    protected function log( string $level, string $message ) {
        acb_log( $level, sprintf( '[%s] %s', $this->name, $message ) );
    }

    /**
     * Log debug message
     *
     * @param string $message Message to log
     */
    protected function debug( string $message ) {
        $this->log( 'debug', $message );
    }

    /**
     * Log info message
     *
     * @param string $message Message to log
     */
    protected function info( string $message ) {
        $this->log( 'info', $message );
    }

    /**
     * Log warning message
     *
     * @param string $message Message to log
     */
    protected function warning( string $message ) {
        $this->log( 'warning', $message );
    }

    /**
     * Log error message
     *
     * @param string $message Message to log
     */
    protected function error( string $message ) {
        $this->log( 'error', $message );
    }

    /**
     * Validate that required state properties are set
     *
     * @param ACB_Content_State $state      Content state
     * @param array             $properties Required property names
     * @throws Exception If validation fails
     */
    protected function validate_state( ACB_Content_State $state, array $properties ) {
        foreach ( $properties as $property ) {
            if ( ! property_exists( $state, $property ) ) {
                throw new Exception( sprintf(
                    'State property "%s" does not exist',
                    $property
                ) );
            }

            $value = $state->$property;

            // Check if empty (excluding 0 and false which may be valid)
            if ( is_string( $value ) && trim( $value ) === '' ) {
                throw new Exception( sprintf(
                    'Required state property "%s" is empty',
                    $property
                ) );
            }

            if ( is_array( $value ) && empty( $value ) ) {
                throw new Exception( sprintf(
                    'Required state property "%s" is empty array',
                    $property
                ) );
            }
        }
    }

    /**
     * Make an LLM call and track token usage
     *
     * @param ACB_Content_State $state         Content state for token tracking
     * @param string            $system_prompt System prompt
     * @param string            $user_prompt   User prompt
     * @param array             $extra_params  Extra parameters
     * @return string Response content
     * @throws Exception On API failure
     */
    protected function llm_call(
        ACB_Content_State $state,
        string $system_prompt,
        string $user_prompt,
        array $extra_params = array()
    ) {
        $response = $this->llm_client->call( $system_prompt, $user_prompt, $extra_params );

        // Track token usage
        if ( ! empty( $response['usage'] ) ) {
            $state->track_tokens( $this->name, $response['usage'] );
        }

        return $response['content'];
    }

    /**
     * Parse JSON from LLM response
     *
     * Handles common LLM output quirks like markdown code blocks.
     *
     * @param string $content Raw LLM output
     * @return mixed Decoded JSON
     * @throws Exception On parse failure
     */
    protected function parse_json( string $content ) {
        // Remove markdown code blocks if present
        $content = preg_replace( '/^```(?:json)?\s*/i', '', $content );
        $content = preg_replace( '/\s*```$/i', '', $content );

        // Trim whitespace
        $content = trim( $content );

        $decoded = json_decode( $content, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            throw new Exception( sprintf(
                'Failed to parse JSON: %s. Content: %s',
                json_last_error_msg(),
                substr( $content, 0, 200 )
            ) );
        }

        return $decoded;
    }

    /**
     * Parse a list from various formats
     *
     * Handles JSON arrays, comma-separated, numbered lists, and markdown lists.
     *
     * @param string $content Raw content
     * @return array Array of items
     */
    protected function parse_list( string $content ) {
        $content = trim( $content );

        // Try JSON first
        if ( strpos( $content, '[' ) !== false ) {
            // Extract JSON array if embedded in text
            if ( preg_match( '/\[[\s\S]*?\]/', $content, $matches ) ) {
                $json_content = $matches[0];
                $decoded = json_decode( $json_content, true );
                if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
                    return array_values( array_filter( array_map( 'trim', $decoded ) ) );
                }
            }
        }

        // Remove markdown code blocks
        $content = preg_replace( '/^```(?:json)?\s*/im', '', $content );
        $content = preg_replace( '/\s*```$/im', '', $content );

        // Split by newlines first
        $lines = preg_split( '/[\r\n]+/', $content );
        $items = array();

        foreach ( $lines as $line ) {
            $line = trim( $line );

            if ( empty( $line ) ) {
                continue;
            }

            // Remove common list prefixes
            // Numbered: "1.", "1)", "1:"
            $line = preg_replace( '/^\d+[\.\)\:]\s*/', '', $line );

            // Markdown bullets: "- ", "* ", "+ "
            $line = preg_replace( '/^[\-\*\+]\s+/', '', $line );

            // Quoted strings
            $line = trim( $line, '"\'`' );

            if ( ! empty( $line ) ) {
                $items[] = $line;
            }
        }

        // If only one line, try comma-separated
        if ( count( $items ) === 1 && strpos( $items[0], ',' ) !== false ) {
            $items = array_map( 'trim', explode( ',', $items[0] ) );
            $items = array_map( function( $item ) {
                return trim( $item, '"\'`' );
            }, $items );
        }

        return array_values( array_filter( $items ) );
    }

    /**
     * Truncate text to specified length while preserving word boundaries
     *
     * @param string $text       Text to truncate
     * @param int    $max_length Maximum character length
     * @param string $suffix     Suffix to append if truncated
     * @return string
     */
    protected function truncate_text( string $text, int $max_length, string $suffix = '...' ) {
        if ( strlen( $text ) <= $max_length ) {
            return $text;
        }

        $truncated = substr( $text, 0, $max_length - strlen( $suffix ) );
        $last_space = strrpos( $truncated, ' ' );

        if ( $last_space !== false ) {
            $truncated = substr( $truncated, 0, $last_space );
        }

        return $truncated . $suffix;
    }

    /**
     * Calculate similarity between two strings (0-1)
     *
     * Uses a combination of Levenshtein distance and common words.
     *
     * @param string $str1 First string
     * @param string $str2 Second string
     * @return float Similarity score (0-1)
     */
    protected function calculate_similarity( string $str1, string $str2 ) {
        $str1 = strtolower( trim( $str1 ) );
        $str2 = strtolower( trim( $str2 ) );

        if ( $str1 === $str2 ) {
            return 1.0;
        }

        // Word-based Jaccard similarity
        $words1 = preg_split( '/\W+/', $str1, -1, PREG_SPLIT_NO_EMPTY );
        $words2 = preg_split( '/\W+/', $str2, -1, PREG_SPLIT_NO_EMPTY );

        // Remove common stop words
        $stop_words = array( 'the', 'a', 'an', 'is', 'are', 'was', 'were', 'to', 'of', 'in', 'for', 'on', 'with', 'and', 'or', 'how', 'what', 'why', 'when', 'where', 'your', 'our', 'their' );
        $words1 = array_diff( $words1, $stop_words );
        $words2 = array_diff( $words2, $stop_words );

        if ( empty( $words1 ) || empty( $words2 ) ) {
            return 0.0;
        }

        $intersection = array_intersect( $words1, $words2 );
        $union = array_unique( array_merge( $words1, $words2 ) );

        $jaccard = count( $intersection ) / count( $union );

        // Also check for substring containment
        $substring_score = 0;
        if ( strpos( $str1, $str2 ) !== false || strpos( $str2, $str1 ) !== false ) {
            $substring_score = 0.5;
        }

        return max( $jaccard, $substring_score );
    }
}

/**
 * Exception thrown when an agent should stop the pipeline gracefully
 */
class ACB_Stop_Pipeline_Exception extends Exception {
    /**
     * Reason for stopping
     *
     * @var string
     */
    public $reason;

    /**
     * Constructor
     *
     * @param string $reason Reason for stopping
     */
    public function __construct( string $reason ) {
        $this->reason = $reason;
        parent::__construct( 'Pipeline stopped: ' . $reason );
    }
}

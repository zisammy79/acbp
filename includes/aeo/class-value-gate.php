<?php
/**
 * AEO - Value Gate (Quality Scanner)
 *
 * Post-generation quality scoring to ensure content meets AEO standards.
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Value_Gate
 *
 * Performs quality checks on generated content before publishing.
 */
class ACB_Value_Gate {

    /**
     * Default settings.
     *
     * @var array
     */
    private $defaults = array(
        'min_words'               => 500,
        'max_duplicate_ratio'     => 0.15,
        'require_tldr'            => true,
        'require_lists'           => true,
        'min_headings'            => 3,
        'min_lists'               => 2,
        'enable_llm_check'        => false,
        'enable_originality_check' => false,
        'readability_strict_mode' => false,
        'readability_min_ease'    => 50,
        'readability_weight'      => 10,
    );

    /**
     * Settings.
     *
     * @var array
     */
    private $settings;

    /**
     * LLM Client for optional quality check.
     *
     * @var ACB_LLM_Client|null
     */
    private $llm_client;

    /**
     * Constructor.
     *
     * @param array              $options    Plugin options.
     * @param ACB_LLM_Client|null $llm_client LLM client for optional checks.
     */
    public function __construct( array $options = array(), $llm_client = null ) {
        // Check AEO settings first, then fall back to main plugin options
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $gate_settings = $aeo_options['value_gate'] ?? ( $options['value_gate'] ?? array() );

        $this->settings = wp_parse_args( $gate_settings, $this->defaults );
        $this->llm_client = $llm_client;
    }

    /**
     * Run all quality checks on generated content.
     *
     * @param ACB_Content_State $state Content state with generated article.
     * @return array Results with 'passed', 'score', 'checks', 'errors'.
     */
    public function evaluate( ACB_Content_State $state ): array {
        $content = $state->generated_article_html ?? '';
        $checks = array();
        $errors = array();
        $score = 0;
        $max_score = 0;

        // 1. Word count check (weight: 30)
        $max_score += 30;
        $word_count = str_word_count( wp_strip_all_tags( $content ) );
        $min_words = (int) $this->settings['min_words'];

        if ( $word_count >= $min_words ) {
            $checks['word_count'] = array(
                'status'  => 'pass',
                'message' => sprintf( 'Word count: %d (min: %d)', $word_count, $min_words ),
                'score'   => 30,
            );
            $score += 30;
        } else {
            $checks['word_count'] = array(
                'status'  => 'fail',
                'message' => sprintf( 'Word count too low: %d (min: %d)', $word_count, $min_words ),
                'score'   => 0,
            );
            $errors[] = sprintf( 'Word count below minimum: %d < %d', $word_count, $min_words );
        }

        // 2. Duplication check (weight: 20)
        $max_score += 20;
        $duplicate_ratio = $this->check_duplication( $content );
        $max_ratio = (float) $this->settings['max_duplicate_ratio'];

        if ( $duplicate_ratio <= $max_ratio ) {
            $checks['duplication'] = array(
                'status'  => 'pass',
                'message' => sprintf( 'Duplicate ratio: %.1f%% (max: %.0f%%)', $duplicate_ratio * 100, $max_ratio * 100 ),
                'score'   => 20,
            );
            $score += 20;
        } else {
            $checks['duplication'] = array(
                'status'  => 'fail',
                'message' => sprintf( 'High duplication: %.1f%% (max: %.0f%%)', $duplicate_ratio * 100, $max_ratio * 100 ),
                'score'   => 0,
            );
            $errors[] = sprintf( 'Content has high duplication ratio: %.1f%%', $duplicate_ratio * 100 );
        }

        // 2b. Site-wide originality check (weight: 15) - optional
        if ( $this->settings['enable_originality_check'] && class_exists( 'ACB_Originality_Checker' ) ) {
            $max_score += 15;
            $originality = new ACB_Originality_Checker();
            $originality_result = $originality->check( $content, $state->published_post_id ?? null );

            if ( $originality_result['passed'] ) {
                $checks['originality'] = array(
                    'status'  => 'pass',
                    'message' => sprintf( 'Originality score: %d%%', $originality_result['score'] ),
                    'score'   => 15,
                    'details' => $originality_result,
                );
                $score += 15;
            } else {
                $match_count = count( $originality_result['matches'] );
                $checks['originality'] = array(
                    'status'  => 'fail',
                    'message' => sprintf( 'Low originality: %d%% (%d similar posts found)', $originality_result['score'], $match_count ),
                    'score'   => 0,
                    'details' => $originality_result,
                );
                $errors[] = sprintf( 'Content too similar to %d existing posts', $match_count );
            }
        }

        // 3. TL;DR presence (weight: 15)
        $max_score += 15;
        $has_tldr = $this->check_tldr_present( $content );

        if ( $has_tldr || ! $this->settings['require_tldr'] ) {
            $checks['tldr'] = array(
                'status'  => $has_tldr ? 'pass' : 'skip',
                'message' => $has_tldr ? 'TL;DR section found' : 'TL;DR not required',
                'score'   => $has_tldr ? 15 : 10,
            );
            $score += $has_tldr ? 15 : 10;
        } else {
            $checks['tldr'] = array(
                'status'  => 'warn',
                'message' => 'TL;DR section missing',
                'score'   => 5,
            );
            $score += 5;
            $errors[] = 'Missing TL;DR section';
        }

        // 4. Headings check (weight: 15)
        $max_score += 15;
        $heading_count = $this->count_headings( $content );
        $min_headings = (int) $this->settings['min_headings'];

        if ( $heading_count >= $min_headings ) {
            $checks['headings'] = array(
                'status'  => 'pass',
                'message' => sprintf( 'Headings: %d (min: %d)', $heading_count, $min_headings ),
                'score'   => 15,
            );
            $score += 15;
        } else {
            $checks['headings'] = array(
                'status'  => 'warn',
                'message' => sprintf( 'Few headings: %d (min: %d)', $heading_count, $min_headings ),
                'score'   => 8,
            );
            $score += 8;
            $errors[] = sprintf( 'Only %d headings found (recommended: %d+)', $heading_count, $min_headings );
        }

        // 5. Lists check (weight: 10)
        $max_score += 10;
        $list_count = $this->count_lists( $content );
        $min_lists = (int) $this->settings['min_lists'];

        if ( $list_count >= $min_lists ) {
            $checks['lists'] = array(
                'status'  => 'pass',
                'message' => sprintf( 'Lists: %d (min: %d)', $list_count, $min_lists ),
                'score'   => 10,
            );
            $score += 10;
        } else {
            $status = $this->settings['require_lists'] ? 'warn' : 'skip';
            $checks['lists'] = array(
                'status'  => $status,
                'message' => sprintf( 'Lists: %d (min: %d)', $list_count, $min_lists ),
                'score'   => 5,
            );
            $score += 5;
            if ( $this->settings['require_lists'] ) {
                $errors[] = sprintf( 'Only %d lists found (recommended: %d+)', $list_count, $min_lists );
            }
        }

        // 6. Callout boxes bonus (weight: 10)
        $max_score += 10;
        $callout_count = $this->count_callouts( $content );

        if ( $callout_count >= 2 ) {
            $checks['callouts'] = array(
                'status'  => 'pass',
                'message' => sprintf( 'Callout boxes: %d', $callout_count ),
                'score'   => 10,
            );
            $score += 10;
        } elseif ( $callout_count >= 1 ) {
            $checks['callouts'] = array(
                'status'  => 'warn',
                'message' => sprintf( 'Callout boxes: %d (recommended: 2+)', $callout_count ),
                'score'   => 5,
            );
            $score += 5;
        } else {
            $checks['callouts'] = array(
                'status'  => 'warn',
                'message' => 'No callout boxes found',
                'score'   => 0,
            );
        }

        // 7. Readability check (configurable weight)
        $readability_weight = (int) $this->settings['readability_weight'];
        if ( $readability_weight > 0 && class_exists( 'ACB_Readability_Checker' ) ) {
            $max_score += $readability_weight;
            $readability = ACB_Readability_Checker::instance()->analyze( $content );
            $reading_ease = $readability['reading_ease'] ?? 0;
            $min_ease = (int) $this->settings['readability_min_ease'];

            if ( $reading_ease >= $min_ease ) {
                $checks['readability'] = array(
                    'status'  => 'pass',
                    'message' => sprintf( 'Reading ease: %.0f (min: %d)', $reading_ease, $min_ease ),
                    'score'   => $readability_weight,
                );
                $score += $readability_weight;
            } else {
                // Check strict mode for failure vs warning
                $strict_mode = ! empty( $this->settings['readability_strict_mode'] );
                $checks['readability'] = array(
                    'status'  => $strict_mode ? 'fail' : 'warn',
                    'message' => sprintf( 'Reading ease: %.0f (min: %d)', $reading_ease, $min_ease ),
                    'score'   => 0,
                );
                if ( $strict_mode ) {
                    $errors[] = sprintf( 'Reading ease %.0f below minimum %d', $reading_ease, $min_ease );
                }
            }

            // Check accessibility failures in strict mode
            if ( ! empty( $this->settings['readability_strict_mode'] ) ) {
                $a11y_issues = $readability['accessibility'] ?? array();
                $a11y_failures = array_filter( $a11y_issues, function( $check ) {
                    return 'fail' === $check['status'];
                } );
                if ( ! empty( $a11y_failures ) ) {
                    $checks['accessibility'] = array(
                        'status'  => 'fail',
                        'message' => sprintf( '%d accessibility issue(s)', count( $a11y_failures ) ),
                        'score'   => 0,
                    );
                    foreach ( $a11y_failures as $failure ) {
                        $errors[] = 'Accessibility: ' . $failure['message'];
                    }
                }
            }
        }

        // Calculate final score percentage
        $score_percent = $max_score > 0 ? round( ( $score / $max_score ) * 100 ) : 0;

        // Determine pass/fail (70% threshold)
        $passed = $score_percent >= 70 && empty( array_filter( $checks, function( $c ) {
            return 'fail' === $c['status'];
        } ) );

        $result = array(
            'passed'        => $passed,
            'score'         => $score,
            'max_score'     => $max_score,
            'score_percent' => $score_percent,
            'checks'        => $checks,
            'errors'        => $errors,
            'word_count'    => $word_count,
        );

        // Optional LLM quality check
        if ( $this->settings['enable_llm_check'] && $this->llm_client && $passed ) {
            $llm_result = $this->run_llm_quality_check( $content, $state );
            $result['llm_check'] = $llm_result;
            if ( ! $llm_result['passed'] ) {
                $result['passed'] = false;
                $result['errors'][] = 'LLM quality check failed: ' . $llm_result['reason'];
            }
        }

        return $result;
    }

    /**
     * Check for duplicate content/paragraphs.
     *
     * @param string $content HTML content.
     * @return float Ratio of duplicate content (0-1).
     */
    private function check_duplication( string $content ): float {
        // Extract paragraphs
        preg_match_all( '/<p[^>]*>(.*?)<\/p>/is', $content, $matches );
        $paragraphs = array_filter( $matches[1], function( $p ) {
            return strlen( wp_strip_all_tags( $p ) ) > 50;
        } );

        if ( count( $paragraphs ) < 2 ) {
            return 0;
        }

        // Check for similar paragraphs
        $unique = array();
        $duplicates = 0;

        foreach ( $paragraphs as $para ) {
            $normalized = strtolower( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $para ) ) );
            $is_duplicate = false;

            foreach ( $unique as $existing ) {
                similar_text( $normalized, $existing, $percent );
                if ( $percent > 80 ) {
                    $is_duplicate = true;
                    $duplicates++;
                    break;
                }
            }

            if ( ! $is_duplicate ) {
                $unique[] = $normalized;
            }
        }

        return count( $paragraphs ) > 0 ? $duplicates / count( $paragraphs ) : 0;
    }

    /**
     * Check if TL;DR section is present.
     *
     * @param string $content HTML content.
     * @return bool
     */
    private function check_tldr_present( string $content ): bool {
        return (
            stripos( $content, 'TL;DR' ) !== false ||
            stripos( $content, 'TLDR' ) !== false ||
            stripos( $content, 'acb-callout-tldr' ) !== false ||
            stripos( $content, 'In Summary' ) !== false ||
            stripos( $content, 'Key Takeaway' ) !== false
        );
    }

    /**
     * Count H2 and H3 headings.
     *
     * @param string $content HTML content.
     * @return int
     */
    private function count_headings( string $content ): int {
        preg_match_all( '/<h[23][^>]*>/i', $content, $matches );
        return count( $matches[0] );
    }

    /**
     * Count lists (ul and ol).
     *
     * @param string $content HTML content.
     * @return int
     */
    private function count_lists( string $content ): int {
        preg_match_all( '/<[ou]l[^>]*>/i', $content, $matches );
        return count( $matches[0] );
    }

    /**
     * Count callout boxes.
     *
     * @param string $content HTML content.
     * @return int
     */
    private function count_callouts( string $content ): int {
        preg_match_all( '/acb-callout|wp-block-quote|acb-highlight-box/i', $content, $matches );
        return count( $matches[0] );
    }

    /**
     * Run optional LLM quality check (uses cheap/fast model).
     *
     * @param string            $content Generated content.
     * @param ACB_Content_State $state   Content state.
     * @return array Result with 'passed', 'score', 'reason'.
     */
    private function run_llm_quality_check( string $content, ACB_Content_State $state ): array {
        $prompt = <<<PROMPT
Rate the quality of this article on a scale of 1-10 based on:
- Clarity and readability
- Logical structure and flow
- Value and actionable insights
- Grammar and professionalism

Article title: {$state->article_title}

Article content (first 2000 chars):
%s

Respond with ONLY a JSON object: {"score": X, "passed": true/false, "reason": "brief explanation"}
A score of 7+ passes. Be concise.
PROMPT;

        try {
            $this->llm_client->use_model( 'speed' );
            $response = $this->llm_client->prompt(
                sprintf( $prompt, substr( wp_strip_all_tags( $content ), 0, 2000 ) )
            );

            if ( ! $response['success'] ) {
                return array( 'passed' => true, 'score' => 0, 'reason' => 'LLM check skipped: API error' );
            }

            // Parse JSON response
            $json_str = $response['data'];
            if ( preg_match( '/\{[^}]+\}/', $json_str, $matches ) ) {
                $result = json_decode( $matches[0], true );
                if ( $result && isset( $result['score'] ) ) {
                    return array(
                        'passed' => $result['passed'] ?? ( $result['score'] >= 7 ),
                        'score'  => (int) $result['score'],
                        'reason' => $result['reason'] ?? 'No reason provided',
                    );
                }
            }

            return array( 'passed' => true, 'score' => 0, 'reason' => 'Could not parse LLM response' );

        } catch ( Exception $e ) {
            return array( 'passed' => true, 'score' => 0, 'reason' => 'LLM check error: ' . $e->getMessage() );
        }
    }

    /**
     * Log quality gate result.
     *
     * @param array $result Evaluation result.
     * @param int   $post_id Post ID (if available).
     */
    public function log_result( array $result, int $post_id = 0 ): void {
        $status = $result['passed'] ? 'PASSED' : 'FAILED';
        $log_level = $result['passed'] ? 'info' : 'warning';

        acb_log( $log_level, sprintf(
            'Value Gate %s: Score %d/%d (%d%%)%s',
            $status,
            $result['score'],
            $result['max_score'],
            $result['score_percent'],
            $post_id ? " for post ID {$post_id}" : ''
        ) );

        if ( ! empty( $result['errors'] ) ) {
            foreach ( $result['errors'] as $error ) {
                acb_log( 'warning', 'Value Gate issue: ' . $error );
            }
        }
    }

    /**
     * Store quality result in post meta.
     *
     * @param int   $post_id Post ID.
     * @param array $result  Evaluation result.
     */
    public function save_to_post_meta( int $post_id, array $result ): void {
        update_post_meta( $post_id, '_acb_quality_score', $result['score_percent'] );
        update_post_meta( $post_id, '_acb_quality_passed', $result['passed'] ? 1 : 0 );
        update_post_meta( $post_id, '_acb_quality_checks', $result['checks'] );

        if ( ! $result['passed'] ) {
            update_post_meta( $post_id, '_acb_quality_errors', $result['errors'] );
        }
    }
}

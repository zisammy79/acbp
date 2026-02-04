<?php
/**
 * AEO - Readability & Accessibility Checker
 *
 * Lightweight content quality checks for readability and accessibility.
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Readability_Checker
 *
 * Computes readability scores and accessibility hints for content.
 */
class ACB_Readability_Checker {

    /**
     * Singleton instance.
     *
     * @var ACB_Readability_Checker|null
     */
    protected static $_instance = null;

    /**
     * Get singleton instance.
     *
     * @return ACB_Readability_Checker
     */
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_readability_metabox' ) );
    }

    /**
     * Add readability meta box to post editor.
     */
    public function add_readability_metabox() {
        $post_types = array( 'post', 'page' );

        foreach ( $post_types as $post_type ) {
            add_meta_box(
                'acb-readability-checker',
                __( 'AEO - Readability & Accessibility', 'autonomous-content-bot' ),
                array( $this, 'render_metabox' ),
                $post_type,
                'side',
                'default'
            );
        }
    }

    /**
     * Render the readability meta box.
     *
     * @param WP_Post $post Current post.
     */
    public function render_metabox( $post ) {
        $results = get_post_meta( $post->ID, '_acb_readability_results', true );

        if ( empty( $results ) ) {
            // Calculate on the fly if not stored
            $results = $this->analyze( $post->post_content );
        }

        $reading_ease = $results['reading_ease'] ?? 0;
        $grade_level = $results['grade_level'] ?? 0;
        $accessibility = $results['accessibility'] ?? array();

        // Determine reading ease color/status
        $ease_color = '#00a32a'; // green
        $ease_label = __( 'Easy', 'autonomous-content-bot' );
        if ( $reading_ease < 30 ) {
            $ease_color = '#d63638';
            $ease_label = __( 'Very Difficult', 'autonomous-content-bot' );
        } elseif ( $reading_ease < 50 ) {
            $ease_color = '#dba617';
            $ease_label = __( 'Difficult', 'autonomous-content-bot' );
        } elseif ( $reading_ease < 60 ) {
            $ease_color = '#dba617';
            $ease_label = __( 'Fairly Difficult', 'autonomous-content-bot' );
        } elseif ( $reading_ease < 70 ) {
            $ease_color = '#72aee6';
            $ease_label = __( 'Standard', 'autonomous-content-bot' );
        } elseif ( $reading_ease < 80 ) {
            $ease_color = '#00a32a';
            $ease_label = __( 'Fairly Easy', 'autonomous-content-bot' );
        }

        ?>
        <div style="padding: 5px 0;">
            <h4 style="margin: 0 0 10px;"><?php esc_html_e( 'Readability Scores', 'autonomous-content-bot' ); ?></h4>

            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                <div style="flex: 1; text-align: center; padding: 10px; background: #f0f0f1; border-radius: 4px;">
                    <div style="font-size: 24px; font-weight: bold; color: <?php echo esc_attr( $ease_color ); ?>;">
                        <?php echo esc_html( round( $reading_ease ) ); ?>
                    </div>
                    <div style="font-size: 11px; color: #666;"><?php esc_html_e( 'Reading Ease', 'autonomous-content-bot' ); ?></div>
                    <div style="font-size: 10px; color: <?php echo esc_attr( $ease_color ); ?>;"><?php echo esc_html( $ease_label ); ?></div>
                </div>
                <div style="flex: 1; text-align: center; padding: 10px; background: #f0f0f1; border-radius: 4px;">
                    <div style="font-size: 24px; font-weight: bold;">
                        <?php echo esc_html( round( $grade_level, 1 ) ); ?>
                    </div>
                    <div style="font-size: 11px; color: #666;"><?php esc_html_e( 'Grade Level', 'autonomous-content-bot' ); ?></div>
                </div>
            </div>

            <h4 style="margin: 15px 0 10px;"><?php esc_html_e( 'Accessibility', 'autonomous-content-bot' ); ?></h4>

            <?php if ( ! empty( $accessibility ) ) : ?>
                <ul style="margin: 0; padding-left: 15px; font-size: 12px;">
                    <?php foreach ( $accessibility as $check ) :
                        $icon = 'pass' === $check['status'] ? '✓' : ( 'warn' === $check['status'] ? '⚠' : '✗' );
                        $color = 'pass' === $check['status'] ? '#00a32a' : ( 'warn' === $check['status'] ? '#dba617' : '#d63638' );
                    ?>
                        <li style="color: <?php echo esc_attr( $color ); ?>; margin-bottom: 5px;">
                            <?php echo esc_html( $icon . ' ' . $check['message'] ); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else : ?>
                <p style="color: #666; font-size: 12px; margin: 0;">
                    <?php esc_html_e( 'No accessibility issues detected.', 'autonomous-content-bot' ); ?>
                </p>
            <?php endif; ?>

            <p style="font-size: 11px; color: #666; margin: 15px 0 0; border-top: 1px solid #ddd; padding-top: 10px;">
                <?php esc_html_e( 'Flesch Reading Ease: 0-30 (very difficult) to 90-100 (very easy). Target: 60-70 for general audiences.', 'autonomous-content-bot' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Analyze content for readability and accessibility.
     *
     * @param string $content HTML content to analyze.
     * @return array Analysis results.
     */
    public function analyze( string $content ): array {
        $text = wp_strip_all_tags( $content );
        $text = preg_replace( '/<!--.*?-->/s', '', $text ); // Remove HTML comments
        $text = preg_replace( '/\s+/', ' ', $text );
        $text = trim( $text );

        // Calculate readability
        $sentences = $this->count_sentences( $text );
        $words = $this->count_words( $text );
        $syllables = $this->count_syllables( $text );

        $reading_ease = $this->calculate_flesch_reading_ease( $words, $sentences, $syllables );
        $grade_level = $this->calculate_flesch_kincaid_grade( $words, $sentences, $syllables );

        // Check accessibility
        $accessibility = $this->check_accessibility( $content );

        return array(
            'reading_ease'   => $reading_ease,
            'grade_level'    => $grade_level,
            'word_count'     => $words,
            'sentence_count' => $sentences,
            'syllable_count' => $syllables,
            'accessibility'  => $accessibility,
        );
    }

    /**
     * Count sentences in text.
     *
     * @param string $text Plain text.
     * @return int Sentence count.
     */
    private function count_sentences( string $text ): int {
        // Count sentence-ending punctuation
        $count = preg_match_all( '/[.!?]+/', $text, $matches );
        return max( 1, $count );
    }

    /**
     * Count words in text.
     *
     * @param string $text Plain text.
     * @return int Word count.
     */
    private function count_words( string $text ): int {
        return str_word_count( $text );
    }

    /**
     * Count syllables in text (simplified English approximation).
     *
     * @param string $text Plain text.
     * @return int Syllable count.
     */
    private function count_syllables( string $text ): int {
        $text = strtolower( $text );
        $words = str_word_count( $text, 1 );
        $total = 0;

        foreach ( $words as $word ) {
            $total += $this->count_word_syllables( $word );
        }

        return max( 1, $total );
    }

    /**
     * Count syllables in a single word.
     *
     * @param string $word Single word.
     * @return int Syllable count.
     */
    private function count_word_syllables( string $word ): int {
        $word = preg_replace( '/[^a-z]/', '', strtolower( $word ) );

        if ( strlen( $word ) <= 3 ) {
            return 1;
        }

        // Remove silent 'e' at end
        $word = preg_replace( '/e$/', '', $word );

        // Count vowel groups
        preg_match_all( '/[aeiouy]+/', $word, $matches );
        $count = count( $matches[0] );

        return max( 1, $count );
    }

    /**
     * Calculate Flesch Reading Ease score.
     *
     * Formula: 206.835 - (1.015 * ASL) - (84.6 * ASW)
     * ASL = Average Sentence Length (words/sentences)
     * ASW = Average Syllables per Word (syllables/words)
     *
     * @param int $words     Word count.
     * @param int $sentences Sentence count.
     * @param int $syllables Syllable count.
     * @return float Reading ease score (0-100+).
     */
    private function calculate_flesch_reading_ease( int $words, int $sentences, int $syllables ): float {
        if ( $words === 0 || $sentences === 0 ) {
            return 0;
        }

        $asl = $words / $sentences;
        $asw = $syllables / $words;

        $score = 206.835 - ( 1.015 * $asl ) - ( 84.6 * $asw );

        return max( 0, min( 100, $score ) );
    }

    /**
     * Calculate Flesch-Kincaid Grade Level.
     *
     * Formula: (0.39 * ASL) + (11.8 * ASW) - 15.59
     *
     * @param int $words     Word count.
     * @param int $sentences Sentence count.
     * @param int $syllables Syllable count.
     * @return float Grade level (US school grades).
     */
    private function calculate_flesch_kincaid_grade( int $words, int $sentences, int $syllables ): float {
        if ( $words === 0 || $sentences === 0 ) {
            return 0;
        }

        $asl = $words / $sentences;
        $asw = $syllables / $words;

        $grade = ( 0.39 * $asl ) + ( 11.8 * $asw ) - 15.59;

        return max( 0, $grade );
    }

    /**
     * Check accessibility issues in content.
     *
     * @param string $content HTML content.
     * @return array Array of accessibility check results.
     */
    private function check_accessibility( string $content ): array {
        $checks = array();

        // 1. Check heading hierarchy
        $heading_check = $this->check_heading_hierarchy( $content );
        if ( $heading_check ) {
            $checks[] = $heading_check;
        }

        // 2. Check images have alt text
        $alt_check = $this->check_image_alt_text( $content );
        if ( $alt_check ) {
            $checks[] = $alt_check;
        }

        // 3. Check for empty links
        $link_check = $this->check_empty_links( $content );
        if ( $link_check ) {
            $checks[] = $link_check;
        }

        // 4. Check for sufficient contrast hints (lists, formatting)
        $formatting_check = $this->check_content_formatting( $content );
        if ( $formatting_check ) {
            $checks[] = $formatting_check;
        }

        return $checks;
    }

    /**
     * Check heading hierarchy (H1 -> H2 -> H3, no skipping).
     *
     * @param string $content HTML content.
     * @return array|null Check result or null if passed.
     */
    private function check_heading_hierarchy( string $content ): ?array {
        preg_match_all( '/<h([1-6])[^>]*>/i', $content, $matches );

        if ( empty( $matches[1] ) ) {
            return null; // No headings to check
        }

        $levels = array_map( 'intval', $matches[1] );
        $has_h1_in_content = in_array( 1, $levels, true );
        $prev_level = 0;
        $issues = array();

        foreach ( $levels as $level ) {
            if ( $prev_level > 0 && $level > $prev_level + 1 ) {
                $issues[] = "H{$prev_level} → H{$level}";
            }
            $prev_level = $level;
        }

        if ( $has_h1_in_content ) {
            return array(
                'status'  => 'warn',
                'message' => __( 'Content has H1 (should only be in title)', 'autonomous-content-bot' ),
            );
        }

        if ( ! empty( $issues ) ) {
            return array(
                'status'  => 'warn',
                'message' => sprintf(
                    __( 'Heading hierarchy skipped: %s', 'autonomous-content-bot' ),
                    implode( ', ', array_slice( $issues, 0, 2 ) )
                ),
            );
        }

        return array(
            'status'  => 'pass',
            'message' => __( 'Heading hierarchy is correct', 'autonomous-content-bot' ),
        );
    }

    /**
     * Check that images have alt text.
     *
     * @param string $content HTML content.
     * @return array|null Check result or null if no images.
     */
    private function check_image_alt_text( string $content ): ?array {
        preg_match_all( '/<img[^>]*>/i', $content, $matches );

        if ( empty( $matches[0] ) ) {
            return null;
        }

        $total = count( $matches[0] );
        $missing_alt = 0;

        foreach ( $matches[0] as $img ) {
            // Check if alt attribute exists and is not empty
            if ( ! preg_match( '/alt\s*=\s*["\'][^"\']+["\']/i', $img ) ) {
                $missing_alt++;
            }
        }

        if ( $missing_alt === 0 ) {
            return array(
                'status'  => 'pass',
                'message' => sprintf(
                    __( 'All %d images have alt text', 'autonomous-content-bot' ),
                    $total
                ),
            );
        }

        return array(
            'status'  => 'fail',
            'message' => sprintf(
                __( '%d of %d images missing alt text', 'autonomous-content-bot' ),
                $missing_alt,
                $total
            ),
        );
    }

    /**
     * Check for empty or non-descriptive links.
     *
     * @param string $content HTML content.
     * @return array|null Check result.
     */
    private function check_empty_links( string $content ): ?array {
        preg_match_all( '/<a[^>]*>(.*?)<\/a>/is', $content, $matches, PREG_SET_ORDER );

        if ( empty( $matches ) ) {
            return null;
        }

        $empty_links = 0;
        foreach ( $matches as $match ) {
            $link_text = trim( wp_strip_all_tags( $match[1] ) );
            if ( empty( $link_text ) ) {
                // Check for aria-label
                if ( ! preg_match( '/aria-label\s*=\s*["\'][^"\']+["\']/i', $match[0] ) ) {
                    $empty_links++;
                }
            }
        }

        if ( $empty_links > 0 ) {
            return array(
                'status'  => 'warn',
                'message' => sprintf(
                    __( '%d link(s) have no visible text', 'autonomous-content-bot' ),
                    $empty_links
                ),
            );
        }

        return null;
    }

    /**
     * Check content formatting for accessibility.
     *
     * @param string $content HTML content.
     * @return array|null Check result.
     */
    private function check_content_formatting( string $content ): ?array {
        // Check for lists (good for accessibility)
        $has_lists = preg_match( '/<[ou]l[^>]*>/i', $content );

        // Check for tables without headers
        if ( preg_match( '/<table[^>]*>/i', $content ) ) {
            if ( ! preg_match( '/<th[^>]*>/i', $content ) ) {
                return array(
                    'status'  => 'warn',
                    'message' => __( 'Table found without header cells (th)', 'autonomous-content-bot' ),
                );
            }
        }

        // Check paragraph length (very long paragraphs are hard to read)
        preg_match_all( '/<p[^>]*>(.*?)<\/p>/is', $content, $paragraphs );
        $long_paragraphs = 0;
        foreach ( $paragraphs[1] as $para ) {
            if ( str_word_count( wp_strip_all_tags( $para ) ) > 150 ) {
                $long_paragraphs++;
            }
        }

        if ( $long_paragraphs > 2 ) {
            return array(
                'status'  => 'warn',
                'message' => sprintf(
                    __( '%d paragraphs exceed 150 words', 'autonomous-content-bot' ),
                    $long_paragraphs
                ),
            );
        }

        return null;
    }

    /**
     * Run analysis and save results to post meta.
     *
     * @param int    $post_id Post ID.
     * @param string $content HTML content.
     * @return array Analysis results.
     */
    public function analyze_and_save( int $post_id, string $content ): array {
        $results = $this->analyze( $content );

        update_post_meta( $post_id, '_acb_readability_results', $results );
        update_post_meta( $post_id, '_acb_reading_ease', round( $results['reading_ease'] ) );
        update_post_meta( $post_id, '_acb_grade_level', round( $results['grade_level'], 1 ) );

        return $results;
    }

    /**
     * Log readability results during generation.
     *
     * @param array $results Analysis results.
     */
    public function log_results( array $results ): void {
        $reading_ease = round( $results['reading_ease'] );
        $grade_level = round( $results['grade_level'], 1 );

        acb_log( 'info', sprintf(
            'Readability: Flesch Reading Ease %d, Grade Level %.1f',
            $reading_ease,
            $grade_level
        ) );

        // Log accessibility issues
        $issues = array_filter( $results['accessibility'], function( $check ) {
            return in_array( $check['status'], array( 'warn', 'fail' ), true );
        } );

        if ( ! empty( $issues ) ) {
            foreach ( $issues as $issue ) {
                acb_log( 'info', 'Accessibility: ' . $issue['message'] );
            }
        } else {
            acb_log( 'info', 'Accessibility: All checks passed' );
        }
    }

    /**
     * Check if content passes strict mode requirements.
     *
     * @param array $results Analysis results.
     * @return bool True if passes, false if fails.
     */
    public function passes_strict_mode( array $results ): bool {
        $options = get_option( 'acb_aeo_settings', array() );

        if ( empty( $options['readability_strict_mode'] ) ) {
            return true; // Strict mode not enabled
        }

        $min_reading_ease = $options['readability_min_ease'] ?? 50;

        // Check reading ease threshold
        if ( $results['reading_ease'] < $min_reading_ease ) {
            return false;
        }

        // Check for accessibility failures
        $failures = array_filter( $results['accessibility'], function( $check ) {
            return 'fail' === $check['status'];
        } );

        if ( ! empty( $failures ) ) {
            return false;
        }

        return true;
    }

    /**
     * Get interpretation of reading ease score.
     *
     * @param float $score Reading ease score.
     * @return string Human-readable interpretation.
     */
    public static function interpret_reading_ease( float $score ): string {
        if ( $score >= 90 ) {
            return __( 'Very Easy (5th grade)', 'autonomous-content-bot' );
        } elseif ( $score >= 80 ) {
            return __( 'Easy (6th grade)', 'autonomous-content-bot' );
        } elseif ( $score >= 70 ) {
            return __( 'Fairly Easy (7th grade)', 'autonomous-content-bot' );
        } elseif ( $score >= 60 ) {
            return __( 'Standard (8th-9th grade)', 'autonomous-content-bot' );
        } elseif ( $score >= 50 ) {
            return __( 'Fairly Difficult (10th-12th grade)', 'autonomous-content-bot' );
        } elseif ( $score >= 30 ) {
            return __( 'Difficult (College)', 'autonomous-content-bot' );
        } else {
            return __( 'Very Difficult (Graduate)', 'autonomous-content-bot' );
        }
    }
}

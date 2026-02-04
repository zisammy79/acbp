<?php
/**
 * Originality Checker
 *
 * Checks content for plagiarism/similarity against existing site content
 * and optionally external APIs.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Originality_Checker
 */
class ACB_Originality_Checker {

    /**
     * Fingerprint meta key.
     */
    const FINGERPRINT_META_KEY = '_acb_content_fingerprint';

    /**
     * Default shingle size for fingerprinting.
     */
    const SHINGLE_SIZE = 5;

    /**
     * Number of hash functions for MinHash.
     */
    const NUM_HASHES = 100;

    /**
     * Default similarity threshold (0-1).
     */
    const DEFAULT_THRESHOLD = 0.3;

    /**
     * Settings.
     *
     * @var array
     */
    private $settings;

    /**
     * Constructor.
     *
     * @param array $settings Optional settings override.
     */
    public function __construct( array $settings = array() ) {
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $default_settings = array(
            'enable_site_check'      => true,
            'similarity_threshold'   => self::DEFAULT_THRESHOLD,
            'enable_external_api'    => false,
            'external_api_provider'  => 'copyscape',
            'external_api_key'       => '',
            'min_words_for_check'    => 100,
        );

        $saved_settings = $aeo_options['originality'] ?? array();
        $this->settings = wp_parse_args( $settings, wp_parse_args( $saved_settings, $default_settings ) );
    }

    /**
     * Check content originality.
     *
     * @param string   $content     Content to check.
     * @param int|null $exclude_id  Post ID to exclude (when checking own content).
     * @return array Results with 'passed', 'score', 'matches', 'details'.
     */
    public function check( string $content, ?int $exclude_id = null ): array {
        $text = wp_strip_all_tags( $content );
        $word_count = str_word_count( $text );

        // Skip check for very short content
        if ( $word_count < $this->settings['min_words_for_check'] ) {
            return array(
                'passed'  => true,
                'score'   => 100,
                'matches' => array(),
                'details' => array(
                    'method'  => 'skipped',
                    'reason'  => sprintf( 'Content too short (%d words, min: %d)', $word_count, $this->settings['min_words_for_check'] ),
                ),
            );
        }

        $results = array(
            'passed'  => true,
            'score'   => 100,
            'matches' => array(),
            'details' => array(),
        );

        // 1. Site-wide check
        if ( $this->settings['enable_site_check'] ) {
            $site_check = $this->check_against_site( $text, $exclude_id );
            $results['details']['site_check'] = $site_check;

            if ( ! empty( $site_check['matches'] ) ) {
                $results['matches'] = array_merge( $results['matches'], $site_check['matches'] );
                $max_similarity = max( array_column( $site_check['matches'], 'similarity' ) );
                $results['score'] = min( $results['score'], round( ( 1 - $max_similarity ) * 100 ) );

                if ( $max_similarity > $this->settings['similarity_threshold'] ) {
                    $results['passed'] = false;
                }
            }
        }

        // 2. External API check (if enabled and configured)
        if ( $this->settings['enable_external_api'] && ! empty( $this->settings['external_api_key'] ) ) {
            $external_check = $this->check_external_api( $text );
            $results['details']['external_check'] = $external_check;

            if ( ! empty( $external_check['matches'] ) ) {
                $results['matches'] = array_merge( $results['matches'], $external_check['matches'] );
                if ( ! $external_check['passed'] ) {
                    $results['passed'] = false;
                    $results['score'] = min( $results['score'], $external_check['score'] ?? 50 );
                }
            }
        }

        return $results;
    }

    /**
     * Check content against existing site posts.
     *
     * @param string   $text       Plain text to check.
     * @param int|null $exclude_id Post ID to exclude.
     * @return array Site check results.
     */
    private function check_against_site( string $text, ?int $exclude_id = null ): array {
        $fingerprint = $this->generate_fingerprint( $text );
        $matches = array();

        // Get posts with fingerprints
        global $wpdb;

        $exclude_clause = $exclude_id ? $wpdb->prepare( ' AND post_id != %d', $exclude_id ) : '';

        $posts_with_fingerprints = $wpdb->get_results( $wpdb->prepare(
            "SELECT pm.post_id, pm.meta_value, p.post_title
             FROM {$wpdb->postmeta} pm
             JOIN {$wpdb->posts} p ON pm.post_id = p.ID
             WHERE pm.meta_key = %s
             AND p.post_status = 'publish'
             AND p.post_type IN ('post', 'page')
             {$exclude_clause}
             LIMIT 500",
            self::FINGERPRINT_META_KEY
        ) );

        foreach ( $posts_with_fingerprints as $row ) {
            $existing_fingerprint = maybe_unserialize( $row->meta_value );
            if ( ! is_array( $existing_fingerprint ) ) {
                continue;
            }

            $similarity = $this->calculate_similarity( $fingerprint, $existing_fingerprint );

            if ( $similarity > 0.1 ) { // Only report meaningful similarities
                $matches[] = array(
                    'post_id'    => (int) $row->post_id,
                    'title'      => $row->post_title,
                    'similarity' => round( $similarity, 3 ),
                    'source'     => 'site',
                );
            }
        }

        // Sort by similarity descending
        usort( $matches, function( $a, $b ) {
            return $b['similarity'] <=> $a['similarity'];
        } );

        // Keep top 5 matches
        $matches = array_slice( $matches, 0, 5 );

        return array(
            'checked'   => count( $posts_with_fingerprints ),
            'matches'   => $matches,
            'threshold' => $this->settings['similarity_threshold'],
        );
    }

    /**
     * Check content against external API.
     *
     * @param string $text Plain text to check.
     * @return array External check results.
     */
    private function check_external_api( string $text ): array {
        $provider = $this->settings['external_api_provider'];
        $api_key = $this->settings['external_api_key'];

        if ( 'copyscape' === $provider ) {
            return $this->check_copyscape( $text, $api_key );
        }

        // Placeholder for other providers
        return array(
            'passed'  => true,
            'score'   => 100,
            'matches' => array(),
            'error'   => 'Unknown API provider: ' . $provider,
        );
    }

    /**
     * Check content against Copyscape API.
     *
     * @param string $text    Plain text.
     * @param string $api_key API key.
     * @return array Results.
     */
    private function check_copyscape( string $text, string $api_key ): array {
        // Truncate to first 25000 characters (Copyscape limit)
        $text = substr( $text, 0, 25000 );

        $username = explode( ':', $api_key )[0] ?? '';
        $key = explode( ':', $api_key )[1] ?? $api_key;

        $response = wp_remote_post( 'https://www.copyscape.com/api/', array(
            'timeout' => 30,
            'body'    => array(
                'u' => $username,
                'o' => 'csearch',
                'f' => 'json',
                'k' => $key,
                't' => $text,
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return array(
                'passed'  => true, // Don't block on API errors
                'score'   => 100,
                'matches' => array(),
                'error'   => 'API request failed: ' . $response->get_error_message(),
            );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! empty( $data['error'] ) ) {
            return array(
                'passed'  => true,
                'score'   => 100,
                'matches' => array(),
                'error'   => 'Copyscape error: ' . $data['error'],
            );
        }

        $matches = array();
        $results = $data['result'] ?? array();

        foreach ( array_slice( $results, 0, 5 ) as $result ) {
            $matches[] = array(
                'url'        => $result['url'] ?? '',
                'title'      => $result['title'] ?? 'External page',
                'similarity' => isset( $result['percentmatched'] ) ? $result['percentmatched'] / 100 : 0,
                'source'     => 'copyscape',
            );
        }

        $max_percent = 0;
        foreach ( $results as $r ) {
            $max_percent = max( $max_percent, $r['percentmatched'] ?? 0 );
        }

        return array(
            'passed'  => $max_percent < 30, // 30% threshold for external
            'score'   => max( 0, 100 - $max_percent ),
            'matches' => $matches,
        );
    }

    /**
     * Generate fingerprint for text using MinHash.
     *
     * @param string $text Plain text.
     * @return array MinHash signature.
     */
    public function generate_fingerprint( string $text ): array {
        // Normalize text
        $text = strtolower( $text );
        $text = preg_replace( '/[^\w\s]/', '', $text );
        $text = preg_replace( '/\s+/', ' ', $text );
        $words = explode( ' ', trim( $text ) );

        // Generate shingles (n-grams)
        $shingles = array();
        for ( $i = 0; $i <= count( $words ) - self::SHINGLE_SIZE; $i++ ) {
            $shingle = implode( ' ', array_slice( $words, $i, self::SHINGLE_SIZE ) );
            $shingles[] = crc32( $shingle );
        }

        if ( empty( $shingles ) ) {
            return array();
        }

        // Generate MinHash signature
        $signature = array();
        for ( $i = 0; $i < self::NUM_HASHES; $i++ ) {
            $min_hash = PHP_INT_MAX;
            foreach ( $shingles as $shingle ) {
                // Simple hash function: (a * x + b) mod p
                $hash = abs( ( ( $i * 31 + 17 ) * $shingle + ( $i * 13 + 7 ) ) % 2147483647 );
                $min_hash = min( $min_hash, $hash );
            }
            $signature[] = $min_hash;
        }

        return $signature;
    }

    /**
     * Calculate Jaccard similarity between two MinHash signatures.
     *
     * @param array $sig1 First signature.
     * @param array $sig2 Second signature.
     * @return float Similarity (0-1).
     */
    private function calculate_similarity( array $sig1, array $sig2 ): float {
        if ( empty( $sig1 ) || empty( $sig2 ) || count( $sig1 ) !== count( $sig2 ) ) {
            return 0;
        }

        $matches = 0;
        for ( $i = 0; $i < count( $sig1 ); $i++ ) {
            if ( $sig1[ $i ] === $sig2[ $i ] ) {
                $matches++;
            }
        }

        return $matches / count( $sig1 );
    }

    /**
     * Update fingerprint for a post.
     *
     * @param int $post_id Post ID.
     * @return bool Success.
     */
    public function update_post_fingerprint( int $post_id ): bool {
        $post = get_post( $post_id );
        if ( ! $post || ! in_array( $post->post_status, array( 'publish', 'draft' ), true ) ) {
            return false;
        }

        $text = wp_strip_all_tags( $post->post_content );
        if ( str_word_count( $text ) < 50 ) {
            delete_post_meta( $post_id, self::FINGERPRINT_META_KEY );
            return false;
        }

        $fingerprint = $this->generate_fingerprint( $text );
        update_post_meta( $post_id, self::FINGERPRINT_META_KEY, $fingerprint );

        return true;
    }

    /**
     * Rebuild fingerprints for all posts.
     *
     * @param int $batch_size Batch size.
     * @param int $offset     Offset.
     * @return array Progress info.
     */
    public function rebuild_fingerprints( int $batch_size = 50, int $offset = 0 ): array {
        global $wpdb;

        $total = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts}
             WHERE post_type IN ('post', 'page')
             AND post_status = 'publish'"
        );

        $posts = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type IN ('post', 'page')
             AND post_status = 'publish'
             ORDER BY ID ASC
             LIMIT %d OFFSET %d",
            $batch_size,
            $offset
        ) );

        $processed = 0;
        foreach ( $posts as $post_id ) {
            $this->update_post_fingerprint( (int) $post_id );
            $processed++;
        }

        return array(
            'total'     => $total,
            'processed' => $offset + $processed,
            'remaining' => max( 0, $total - $offset - $processed ),
            'complete'  => ( $offset + $processed ) >= $total,
        );
    }

    /**
     * Get settings.
     *
     * @return array Settings.
     */
    public function get_settings(): array {
        return $this->settings;
    }

    /**
     * Format results for display.
     *
     * @param array $results Check results.
     * @return string HTML.
     */
    public static function format_results_html( array $results ): string {
        $html = '<div class="acb-originality-results">';

        $status_color = $results['passed'] ? '#00a32a' : '#d63638';
        $status_text = $results['passed'] ? __( 'Passed', 'autonomous-content-bot' ) : __( 'Failed', 'autonomous-content-bot' );

        $html .= sprintf(
            '<p><strong>%s:</strong> <span style="color: %s;">%s</span> (Score: %d%%)</p>',
            esc_html__( 'Originality Check', 'autonomous-content-bot' ),
            $status_color,
            esc_html( $status_text ),
            $results['score']
        );

        if ( ! empty( $results['matches'] ) ) {
            $html .= '<h4>' . esc_html__( 'Similar Content Found', 'autonomous-content-bot' ) . '</h4>';
            $html .= '<ul>';
            foreach ( $results['matches'] as $match ) {
                $similarity_pct = round( $match['similarity'] * 100 );
                $color = $similarity_pct > 30 ? '#d63638' : ( $similarity_pct > 15 ? '#dba617' : '#50575e' );

                if ( ! empty( $match['post_id'] ) ) {
                    $html .= sprintf(
                        '<li><a href="%s" target="_blank">%s</a> - <span style="color: %s;">%d%% similar</span></li>',
                        esc_url( get_edit_post_link( $match['post_id'] ) ),
                        esc_html( $match['title'] ),
                        $color,
                        $similarity_pct
                    );
                } else {
                    $html .= sprintf(
                        '<li><a href="%s" target="_blank">%s</a> - <span style="color: %s;">%d%% similar</span> (external)</li>',
                        esc_url( $match['url'] ?? '#' ),
                        esc_html( $match['title'] ),
                        $color,
                        $similarity_pct
                    );
                }
            }
            $html .= '</ul>';
        } else {
            $html .= '<p style="color: #00a32a;">' . esc_html__( 'No significant similarities found.', 'autonomous-content-bot' ) . '</p>';
        }

        if ( ! empty( $results['details']['site_check'] ) ) {
            $html .= sprintf(
                '<p style="font-size: 12px; color: #50575e;">%s</p>',
                sprintf( esc_html__( 'Checked against %d existing posts. Threshold: %d%%', 'autonomous-content-bot' ),
                    $results['details']['site_check']['checked'],
                    $results['details']['site_check']['threshold'] * 100
                )
            );
        }

        $html .= '</div>';
        return $html;
    }
}

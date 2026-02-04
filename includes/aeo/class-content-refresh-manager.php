<?php
/**
 * Smart Content Refresh Manager
 *
 * Automated content refresh and update system with intelligent scheduling.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Content_Refresh_Manager
 *
 * Manages smart content refresh with multiple detection criteria,
 * scheduling, and tracking.
 */
class ACB_Content_Refresh_Manager {

    /**
     * Singleton instance.
     *
     * @var ACB_Content_Refresh_Manager
     */
    protected static $_instance = null;

    /**
     * Option key for refresh queue.
     */
    const QUEUE_OPTION = 'acb_smart_refresh_queue';

    /**
     * Option key for refresh history.
     */
    const HISTORY_OPTION = 'acb_refresh_history';

    /**
     * Option key for refresh settings.
     */
    const SETTINGS_OPTION = 'acb_refresh_settings';

    /**
     * Meta key for last refresh date.
     */
    const META_LAST_REFRESH = '_acb_last_refresh';

    /**
     * Meta key for refresh count.
     */
    const META_REFRESH_COUNT = '_acb_refresh_count';

    /**
     * Meta key for refresh score.
     */
    const META_REFRESH_SCORE = '_acb_refresh_score';

    /**
     * Settings.
     *
     * @var array
     */
    private $settings;

    /**
     * Get singleton instance.
     *
     * @return ACB_Content_Refresh_Manager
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
        $this->load_settings();
        $this->init_hooks();
    }

    /**
     * Load settings.
     */
    private function load_settings() {
        $defaults = array(
            'enable_smart_refresh'     => false,
            'auto_detect_stale'        => true,
            'stale_threshold_days'     => 180,      // 6 months
            'min_age_days'             => 30,       // Don't refresh content younger than this
            'traffic_decline_threshold' => 30,     // % decline triggers refresh
            'enable_scheduled_refresh' => false,
            'refresh_frequency'        => 'weekly', // daily, weekly, monthly
            'max_refreshes_per_run'    => 3,
            'refresh_types'            => array(
                'seo_update'    => true,
                'content_expand' => true,
                'fact_check'    => true,
                'full_rewrite'  => false,
            ),
            'notify_on_refresh'        => true,
            'require_review'           => true,     // Require human review after refresh
        );

        $saved = get_option( self::SETTINGS_OPTION, array() );
        $this->settings = wp_parse_args( $saved, $defaults );
    }

    /**
     * Initialize hooks.
     */
    private function init_hooks() {
        // Cron hook for scheduled refreshes
        add_action( 'acb_scheduled_content_refresh', array( $this, 'run_scheduled_refresh' ) );

        // Schedule cron if enabled
        if ( $this->settings['enable_scheduled_refresh'] && ! wp_next_scheduled( 'acb_scheduled_content_refresh' ) ) {
            $frequency = $this->settings['refresh_frequency'];
            $schedule = 'weekly';
            if ( 'daily' === $frequency ) {
                $schedule = 'daily';
            } elseif ( 'monthly' === $frequency ) {
                $schedule = 'monthly';
            }
            wp_schedule_event( time() + DAY_IN_SECONDS, $schedule, 'acb_scheduled_content_refresh' );
        }
    }

    /**
     * Scan site for content needing refresh.
     *
     * @param bool $force_rescan Force rescan even if recent scan exists.
     * @return array Results with candidates.
     */
    public function scan_for_refresh_candidates( bool $force_rescan = false ): array {
        $cache_key = 'acb_refresh_scan_results';
        $cached = get_transient( $cache_key );

        if ( ! $force_rescan && $cached ) {
            return $cached;
        }

        global $wpdb;

        $candidates = array();
        $now = time();
        $min_age_seconds = $this->settings['min_age_days'] * DAY_IN_SECONDS;
        $stale_seconds = $this->settings['stale_threshold_days'] * DAY_IN_SECONDS;

        // Get published posts older than min age
        $posts = $wpdb->get_results( $wpdb->prepare(
            "SELECT ID, post_title, post_date, post_modified, post_content
             FROM {$wpdb->posts}
             WHERE post_type IN ('post', 'page')
             AND post_status = 'publish'
             AND post_date < %s
             ORDER BY post_modified ASC
             LIMIT 200",
            gmdate( 'Y-m-d H:i:s', $now - $min_age_seconds )
        ) );

        foreach ( $posts as $post ) {
            $score = $this->calculate_refresh_score( $post );

            if ( $score['total'] >= 30 ) { // Minimum threshold
                $candidates[] = array(
                    'post_id'       => $post->ID,
                    'title'         => $post->post_title,
                    'post_date'     => $post->post_date,
                    'last_modified' => $post->post_modified,
                    'score'         => $score,
                    'reasons'       => $score['reasons'],
                    'suggested_type' => $this->suggest_refresh_type( $score ),
                    'priority'      => $this->calculate_priority( $score ),
                );

                // Update post meta with score
                update_post_meta( $post->ID, self::META_REFRESH_SCORE, $score['total'] );
            }
        }

        // Sort by priority
        usort( $candidates, function( $a, $b ) {
            return $b['priority'] - $a['priority'];
        } );

        $results = array(
            'candidates'  => $candidates,
            'total_found' => count( $candidates ),
            'scanned_at'  => current_time( 'mysql' ),
        );

        set_transient( $cache_key, $results, 6 * HOUR_IN_SECONDS );

        return $results;
    }

    /**
     * Calculate refresh score for a post.
     *
     * @param object $post Post object.
     * @return array Score breakdown.
     */
    private function calculate_refresh_score( $post ): array {
        $score = array(
            'total'   => 0,
            'age'     => 0,
            'traffic' => 0,
            'content' => 0,
            'seo'     => 0,
            'reasons' => array(),
        );

        $now = time();
        $post_date = strtotime( $post->post_date );
        $modified_date = strtotime( $post->post_modified );
        $days_since_modified = ( $now - $modified_date ) / DAY_IN_SECONDS;
        $days_since_published = ( $now - $post_date ) / DAY_IN_SECONDS;

        // Age score (0-30 points)
        $stale_days = $this->settings['stale_threshold_days'];
        if ( $days_since_modified > $stale_days * 2 ) {
            $score['age'] = 30;
            $score['reasons'][] = sprintf( __( 'Not updated in %d days', 'autonomous-content-bot' ), round( $days_since_modified ) );
        } elseif ( $days_since_modified > $stale_days ) {
            $score['age'] = 20;
            $score['reasons'][] = sprintf( __( 'Content is %d days old', 'autonomous-content-bot' ), round( $days_since_modified ) );
        } elseif ( $days_since_modified > $stale_days / 2 ) {
            $score['age'] = 10;
        }

        // Content quality score (0-25 points)
        $content = wp_strip_all_tags( $post->post_content );
        $word_count = str_word_count( $content );

        if ( $word_count < 300 ) {
            $score['content'] += 15;
            $score['reasons'][] = __( 'Short content (< 300 words)', 'autonomous-content-bot' );
        } elseif ( $word_count < 500 ) {
            $score['content'] += 8;
        }

        // Check for outdated patterns
        $current_year = (int) gmdate( 'Y' );
        $outdated_years = array();
        for ( $y = $current_year - 3; $y < $current_year - 1; $y++ ) {
            if ( strpos( $content, (string) $y ) !== false ) {
                $outdated_years[] = $y;
            }
        }
        if ( ! empty( $outdated_years ) ) {
            $score['content'] += 10;
            $score['reasons'][] = sprintf( __( 'Contains outdated year references: %s', 'autonomous-content-bot' ), implode( ', ', $outdated_years ) );
        }

        // SEO score (0-25 points)
        // Check meta description
        $meta_desc = get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
        if ( empty( $meta_desc ) ) {
            $meta_desc = get_post_meta( $post->ID, 'rank_math_description', true );
        }
        if ( empty( $meta_desc ) ) {
            $score['seo'] += 10;
            $score['reasons'][] = __( 'Missing meta description', 'autonomous-content-bot' );
        }

        // Check for images
        if ( strpos( $post->post_content, '<img' ) === false && strpos( $post->post_content, 'wp:image' ) === false ) {
            $score['seo'] += 8;
            $score['reasons'][] = __( 'No images in content', 'autonomous-content-bot' );
        }

        // Check for internal links
        $internal_links = preg_match_all( '/<a[^>]+href=["\'][^"\']*' . preg_quote( home_url(), '/' ) . '[^"\']*["\'][^>]*>/i', $post->post_content );
        if ( $internal_links < 2 ) {
            $score['seo'] += 7;
            $score['reasons'][] = __( 'Few internal links', 'autonomous-content-bot' );
        }

        // Traffic decline score (0-20 points) - placeholder for analytics integration
        $traffic_decline = $this->check_traffic_decline( $post->ID );
        if ( $traffic_decline > 50 ) {
            $score['traffic'] = 20;
            $score['reasons'][] = sprintf( __( 'Traffic declined %d%%', 'autonomous-content-bot' ), $traffic_decline );
        } elseif ( $traffic_decline > 30 ) {
            $score['traffic'] = 15;
            $score['reasons'][] = sprintf( __( 'Traffic declined %d%%', 'autonomous-content-bot' ), $traffic_decline );
        } elseif ( $traffic_decline > 15 ) {
            $score['traffic'] = 8;
        }

        $score['total'] = $score['age'] + $score['traffic'] + $score['content'] + $score['seo'];

        return $score;
    }

    /**
     * Check traffic decline for a post.
     *
     * @param int $post_id Post ID.
     * @return int Decline percentage (0-100).
     */
    private function check_traffic_decline( int $post_id ): int {
        // Check for stored analytics data
        $analytics = get_post_meta( $post_id, '_acb_analytics_data', true );

        if ( empty( $analytics ) ) {
            return 0;
        }

        $current_views = $analytics['current_period_views'] ?? 0;
        $previous_views = $analytics['previous_period_views'] ?? 0;

        if ( $previous_views <= 0 ) {
            return 0;
        }

        $decline = ( ( $previous_views - $current_views ) / $previous_views ) * 100;

        return max( 0, (int) $decline );
    }

    /**
     * Suggest refresh type based on score.
     *
     * @param array $score Score breakdown.
     * @return string Refresh type.
     */
    private function suggest_refresh_type( array $score ): string {
        if ( $score['content'] >= 20 || $score['total'] >= 70 ) {
            return 'full_rewrite';
        }

        if ( $score['content'] >= 10 ) {
            return 'content_expand';
        }

        if ( $score['seo'] >= 15 ) {
            return 'seo_update';
        }

        if ( $score['age'] >= 20 ) {
            return 'fact_check';
        }

        return 'seo_update';
    }

    /**
     * Calculate priority (0-100).
     *
     * @param array $score Score breakdown.
     * @return int Priority.
     */
    private function calculate_priority( array $score ): int {
        return min( 100, $score['total'] );
    }

    /**
     * Add post to refresh queue.
     *
     * @param int    $post_id      Post ID.
     * @param string $refresh_type Type of refresh.
     * @param array  $options      Additional options.
     * @return bool Success.
     */
    public function add_to_queue( int $post_id, string $refresh_type = 'seo_update', array $options = array() ): bool {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }

        $queue = $this->get_queue();

        // Check if already in queue
        foreach ( $queue as $item ) {
            if ( $item['post_id'] === $post_id && $item['status'] === 'pending' ) {
                return false; // Already queued
            }
        }

        $score = get_post_meta( $post_id, self::META_REFRESH_SCORE, true ) ?: 50;

        $queue[] = array(
            'post_id'       => $post_id,
            'title'         => $post->post_title,
            'refresh_type'  => $refresh_type,
            'priority'      => $score,
            'status'        => 'pending',
            'queued_at'     => current_time( 'mysql' ),
            'queued_by'     => get_current_user_id(),
            'options'       => $options,
            'scheduled_for' => $options['scheduled_for'] ?? null,
        );

        // Sort by priority
        usort( $queue, function( $a, $b ) {
            return $b['priority'] - $a['priority'];
        } );

        update_option( self::QUEUE_OPTION, $queue );

        return true;
    }

    /**
     * Get refresh queue.
     *
     * @return array Queue items.
     */
    public function get_queue(): array {
        return get_option( self::QUEUE_OPTION, array() );
    }

    /**
     * Get pending queue count.
     *
     * @return int Count.
     */
    public function get_pending_count(): int {
        $queue = $this->get_queue();
        return count( array_filter( $queue, function( $item ) {
            return 'pending' === $item['status'];
        } ) );
    }

    /**
     * Remove item from queue.
     *
     * @param int $post_id Post ID.
     * @return bool Success.
     */
    public function remove_from_queue( int $post_id ): bool {
        $queue = $this->get_queue();
        $original_count = count( $queue );

        $queue = array_filter( $queue, function( $item ) use ( $post_id ) {
            return $item['post_id'] !== $post_id;
        } );

        if ( count( $queue ) !== $original_count ) {
            update_option( self::QUEUE_OPTION, array_values( $queue ) );
            return true;
        }

        return false;
    }

    /**
     * Execute a content refresh.
     *
     * @param int    $post_id      Post ID.
     * @param string $refresh_type Type of refresh.
     * @return array Result.
     */
    public function execute_refresh( int $post_id, string $refresh_type = 'seo_update' ): array {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return array( 'success' => false, 'error' => 'Post not found' );
        }

        $original_content = $post->post_content;
        $original_title = $post->post_title;

        // Store snapshot for history
        $snapshot = array(
            'title'      => $original_title,
            'content'    => $original_content,
            'word_count' => str_word_count( wp_strip_all_tags( $original_content ) ),
        );

        $result = array(
            'success'      => false,
            'post_id'      => $post_id,
            'refresh_type' => $refresh_type,
            'changes'      => array(),
        );

        try {
            switch ( $refresh_type ) {
                case 'seo_update':
                    $result = $this->refresh_seo( $post );
                    break;
                case 'content_expand':
                    $result = $this->refresh_content_expand( $post );
                    break;
                case 'fact_check':
                    $result = $this->refresh_fact_check( $post );
                    break;
                case 'full_rewrite':
                    $result = $this->refresh_full_rewrite( $post );
                    break;
                default:
                    $result['error'] = 'Unknown refresh type';
            }

            if ( $result['success'] ) {
                // Update post meta
                update_post_meta( $post_id, self::META_LAST_REFRESH, current_time( 'mysql' ) );
                $refresh_count = (int) get_post_meta( $post_id, self::META_REFRESH_COUNT, true );
                update_post_meta( $post_id, self::META_REFRESH_COUNT, $refresh_count + 1 );

                // Add to history
                $this->add_to_history( $post_id, $refresh_type, $snapshot, $result );

                // Update queue status
                $this->update_queue_status( $post_id, 'completed' );

                // Submit for review if required
                if ( $this->settings['require_review'] && class_exists( 'ACB_Review_Workflow' ) ) {
                    $workflow = ACB_Review_Workflow::instance();
                    if ( $workflow->is_enabled() ) {
                        $workflow->submit_for_review( $post_id, array(), 'Content refresh: ' . $refresh_type );
                    }
                }

                // Send notification
                if ( $this->settings['notify_on_refresh'] ) {
                    $this->send_refresh_notification( $post_id, $refresh_type, $result );
                }
            }

        } catch ( Exception $e ) {
            $result['success'] = false;
            $result['error'] = $e->getMessage();
            $this->update_queue_status( $post_id, 'failed', $e->getMessage() );
        }

        return $result;
    }

    /**
     * SEO-focused refresh.
     *
     * @param WP_Post $post Post object.
     * @return array Result.
     */
    private function refresh_seo( WP_Post $post ): array {
        $changes = array();

        // Generate/update meta description
        $content_excerpt = wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 );
        $meta_desc = sprintf(
            '%s. Learn more about %s in this comprehensive guide.',
            $content_excerpt,
            strtolower( $post->post_title )
        );

        if ( strlen( $meta_desc ) > 160 ) {
            $meta_desc = substr( $meta_desc, 0, 157 ) . '...';
        }

        update_post_meta( $post->ID, '_yoast_wpseo_metadesc', $meta_desc );
        update_post_meta( $post->ID, 'rank_math_description', $meta_desc );
        $changes[] = 'Updated meta description';

        // Update modified date to signal freshness
        wp_update_post( array(
            'ID'            => $post->ID,
            'post_modified' => current_time( 'mysql' ),
            'post_modified_gmt' => current_time( 'mysql', true ),
        ) );
        $changes[] = 'Updated modification date';

        return array(
            'success' => true,
            'post_id' => $post->ID,
            'refresh_type' => 'seo_update',
            'changes' => $changes,
        );
    }

    /**
     * Content expansion refresh.
     *
     * @param WP_Post $post Post object.
     * @return array Result.
     */
    private function refresh_content_expand( WP_Post $post ): array {
        $changes = array();

        // Get LLM client
        $options = get_option( 'acb_settings', array() );
        $llm_client = new ACB_LLM_Client( $options );
        $llm_client->use_model( 'power' );

        $prompt = sprintf(
            "Expand this article with additional valuable content. Add 2-3 new paragraphs with fresh insights, examples, or data. Maintain the existing Gutenberg block format.\n\nCurrent content:\n%s\n\nProvide the expanded content only, no explanations.",
            $post->post_content
        );

        try {
            $expanded = $llm_client->chat( array(
                array( 'role' => 'user', 'content' => $prompt ),
            ), array( 'max_tokens' => 4000 ) );

            if ( ! empty( $expanded ) ) {
                wp_update_post( array(
                    'ID'           => $post->ID,
                    'post_content' => $expanded,
                    'post_status'  => $this->settings['require_review'] ? 'draft' : $post->post_status,
                ) );
                $changes[] = 'Expanded content with new paragraphs';

                $old_words = str_word_count( wp_strip_all_tags( $post->post_content ) );
                $new_words = str_word_count( wp_strip_all_tags( $expanded ) );
                $changes[] = sprintf( 'Word count: %d → %d', $old_words, $new_words );
            }
        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'error'   => 'LLM expansion failed: ' . $e->getMessage(),
            );
        }

        return array(
            'success'      => true,
            'post_id'      => $post->ID,
            'refresh_type' => 'content_expand',
            'changes'      => $changes,
        );
    }

    /**
     * Fact check refresh.
     *
     * @param WP_Post $post Post object.
     * @return array Result.
     */
    private function refresh_fact_check( WP_Post $post ): array {
        $changes = array();

        $options = get_option( 'acb_settings', array() );
        $llm_client = new ACB_LLM_Client( $options );
        $llm_client->use_model( 'speed' );

        $prompt = sprintf(
            "Review this article for outdated information, statistics, or facts. Update any outdated year references to current (%d). Maintain format.\n\nContent:\n%s\n\nProvide updated content only.",
            (int) gmdate( 'Y' ),
            $post->post_content
        );

        try {
            $updated = $llm_client->chat( array(
                array( 'role' => 'user', 'content' => $prompt ),
            ), array( 'max_tokens' => 4000 ) );

            if ( ! empty( $updated ) && $updated !== $post->post_content ) {
                wp_update_post( array(
                    'ID'           => $post->ID,
                    'post_content' => $updated,
                    'post_status'  => $this->settings['require_review'] ? 'draft' : $post->post_status,
                ) );
                $changes[] = 'Updated outdated information';
            } else {
                $changes[] = 'No outdated facts detected';
            }
        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'error'   => 'Fact check failed: ' . $e->getMessage(),
            );
        }

        return array(
            'success'      => true,
            'post_id'      => $post->ID,
            'refresh_type' => 'fact_check',
            'changes'      => $changes,
        );
    }

    /**
     * Full rewrite refresh.
     *
     * @param WP_Post $post Post object.
     * @return array Result.
     */
    private function refresh_full_rewrite( WP_Post $post ): array {
        $changes = array();

        $options = get_option( 'acb_settings', array() );
        $llm_client = new ACB_LLM_Client( $options );
        $llm_client->use_model( 'power' );

        $prompt = sprintf(
            "Completely rewrite this article to be more engaging, comprehensive, and up-to-date. Maintain the same topic and key points but improve structure, add examples, and ensure all information is current for %d. Use Gutenberg block format.\n\nOriginal title: %s\n\nOriginal content:\n%s\n\nProvide the rewritten content only.",
            (int) gmdate( 'Y' ),
            $post->post_title,
            $post->post_content
        );

        try {
            $rewritten = $llm_client->chat( array(
                array( 'role' => 'user', 'content' => $prompt ),
            ), array( 'max_tokens' => 6000 ) );

            if ( ! empty( $rewritten ) ) {
                wp_update_post( array(
                    'ID'           => $post->ID,
                    'post_content' => $rewritten,
                    'post_status'  => 'draft', // Always draft for full rewrite
                ) );
                $changes[] = 'Complete content rewrite';

                $old_words = str_word_count( wp_strip_all_tags( $post->post_content ) );
                $new_words = str_word_count( wp_strip_all_tags( $rewritten ) );
                $changes[] = sprintf( 'Word count: %d → %d', $old_words, $new_words );
            }
        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'error'   => 'Full rewrite failed: ' . $e->getMessage(),
            );
        }

        return array(
            'success'      => true,
            'post_id'      => $post->ID,
            'refresh_type' => 'full_rewrite',
            'changes'      => $changes,
        );
    }

    /**
     * Update queue item status.
     *
     * @param int    $post_id Post ID.
     * @param string $status  New status.
     * @param string $error   Error message if failed.
     */
    private function update_queue_status( int $post_id, string $status, string $error = '' ) {
        $queue = $this->get_queue();

        foreach ( $queue as &$item ) {
            if ( $item['post_id'] === $post_id && $item['status'] === 'pending' ) {
                $item['status'] = $status;
                $item['completed_at'] = current_time( 'mysql' );
                if ( $error ) {
                    $item['error'] = $error;
                }
                break;
            }
        }

        update_option( self::QUEUE_OPTION, $queue );
    }

    /**
     * Add refresh to history.
     *
     * @param int    $post_id      Post ID.
     * @param string $refresh_type Type.
     * @param array  $before       Before snapshot.
     * @param array  $result       Result data.
     */
    private function add_to_history( int $post_id, string $refresh_type, array $before, array $result ) {
        $history = get_option( self::HISTORY_OPTION, array() );

        $entry = array(
            'post_id'       => $post_id,
            'refresh_type'  => $refresh_type,
            'refreshed_at'  => current_time( 'mysql' ),
            'refreshed_by'  => get_current_user_id(),
            'before'        => array(
                'word_count' => $before['word_count'],
            ),
            'after'         => array(
                'word_count' => str_word_count( wp_strip_all_tags( get_post( $post_id )->post_content ) ),
            ),
            'changes'       => $result['changes'] ?? array(),
        );

        array_unshift( $history, $entry );

        // Keep last 100 entries
        $history = array_slice( $history, 0, 100 );

        update_option( self::HISTORY_OPTION, $history );
    }

    /**
     * Get refresh history.
     *
     * @param int $limit Max entries.
     * @return array History entries.
     */
    public function get_history( int $limit = 50 ): array {
        $history = get_option( self::HISTORY_OPTION, array() );
        return array_slice( $history, 0, $limit );
    }

    /**
     * Send refresh notification.
     *
     * @param int    $post_id      Post ID.
     * @param string $refresh_type Type.
     * @param array  $result       Result.
     */
    private function send_refresh_notification( int $post_id, string $refresh_type, array $result ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return;
        }

        $admin_email = get_option( 'admin_email' );
        $site_name = get_bloginfo( 'name' );

        $subject = sprintf( '[%s] Content Refreshed: %s', $site_name, $post->post_title );

        $body = sprintf(
            "A content refresh has been completed.\n\n" .
            "Post: %s\n" .
            "Refresh Type: %s\n" .
            "Changes:\n- %s\n\n" .
            "Edit: %s\n",
            $post->post_title,
            ucwords( str_replace( '_', ' ', $refresh_type ) ),
            implode( "\n- ", $result['changes'] ?? array( 'Updated' ) ),
            admin_url( 'post.php?post=' . $post_id . '&action=edit' )
        );

        wp_mail( $admin_email, $subject, $body );
    }

    /**
     * Run scheduled refresh.
     */
    public function run_scheduled_refresh() {
        if ( ! $this->settings['enable_scheduled_refresh'] ) {
            return;
        }

        $queue = $this->get_queue();
        $max = $this->settings['max_refreshes_per_run'];
        $processed = 0;

        foreach ( $queue as $item ) {
            if ( $processed >= $max ) {
                break;
            }

            if ( $item['status'] !== 'pending' ) {
                continue;
            }

            // Check scheduled time
            if ( ! empty( $item['scheduled_for'] ) && strtotime( $item['scheduled_for'] ) > time() ) {
                continue;
            }

            $this->execute_refresh( $item['post_id'], $item['refresh_type'] );
            $processed++;
        }

        // Auto-detect and queue new candidates if enabled
        if ( $this->settings['auto_detect_stale'] && $processed < $max ) {
            $scan = $this->scan_for_refresh_candidates();
            foreach ( $scan['candidates'] as $candidate ) {
                if ( $processed >= $max ) {
                    break;
                }

                $this->add_to_queue( $candidate['post_id'], $candidate['suggested_type'] );
                $processed++;
            }
        }

        acb_log( 'info', sprintf( 'Scheduled content refresh completed: %d posts processed', $processed ) );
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
     * Save settings.
     *
     * @param array $new_settings New settings.
     */
    public function save_settings( array $new_settings ) {
        $this->settings = wp_parse_args( $new_settings, $this->settings );
        update_option( self::SETTINGS_OPTION, $this->settings );
    }

    /**
     * Get refresh type labels.
     *
     * @return array Labels.
     */
    public static function get_refresh_type_labels(): array {
        return array(
            'seo_update'     => __( 'SEO Update', 'autonomous-content-bot' ),
            'content_expand' => __( 'Content Expansion', 'autonomous-content-bot' ),
            'fact_check'     => __( 'Fact Check & Update', 'autonomous-content-bot' ),
            'full_rewrite'   => __( 'Full Rewrite', 'autonomous-content-bot' ),
        );
    }

    /**
     * Clear the refresh queue.
     */
    public function clear_queue() {
        update_option( self::QUEUE_OPTION, array() );
    }

    /**
     * Get statistics.
     *
     * @return array Stats.
     */
    public function get_stats(): array {
        $queue = $this->get_queue();
        $history = $this->get_history( 100 );

        $pending = count( array_filter( $queue, function( $i ) { return 'pending' === $i['status']; } ) );
        $completed = count( array_filter( $queue, function( $i ) { return 'completed' === $i['status']; } ) );

        // Recent refreshes (last 30 days)
        $thirty_days_ago = strtotime( '-30 days' );
        $recent_refreshes = count( array_filter( $history, function( $h ) use ( $thirty_days_ago ) {
            return strtotime( $h['refreshed_at'] ) > $thirty_days_ago;
        } ) );

        return array(
            'queue_pending'     => $pending,
            'queue_completed'   => $completed,
            'recent_refreshes'  => $recent_refreshes,
            'total_in_history'  => count( $history ),
        );
    }
}

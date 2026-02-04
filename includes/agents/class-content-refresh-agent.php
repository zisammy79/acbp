<?php
/**
 * Content Refresh Agent
 *
 * Identifies and queues underperforming content for refresh based on analytics data.
 * Works in conjunction with the Analytics Agent.
 *
 * @package Autonomous_Content_Bot
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-base-agent.php';

/**
 * Class ACB_Content_Refresh_Agent
 *
 * Manages content refresh queue based on analytics insights.
 */
class ACB_Content_Refresh_Agent extends ACB_Base_Agent {
	/**
	 * Agent name.
	 *
	 * @var string
	 */
	protected $agent_name = 'Content Refresh Agent';

	/**
	 * Refresh queue option name.
	 *
	 * @var string
	 */
	private $queue_option = 'acb_content_refresh_queue';

	/**
	 * Execute the content refresh agent (required by base class).
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function execute( ACB_Content_State $state ): ACB_Content_State {
		return $this->run( $state );
	}

	/**
	 * Run the content refresh agent.
	 *
	 * Analyzes underperforming pages and adds them to refresh queue.
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function run( ACB_Content_State $state ) {
		$this->info( 'Analyzing content for refresh opportunities...' );

		// Check if re-optimization is enabled
		if ( ! empty( $this->options['enable_reoptimization'] ) ) {
			return $this->run_reoptimization( $state );
		}

		// Check if analytics data is available
		if ( empty( $state->analytics_data['underperforming_pages'] ) ) {
			$this->debug( 'No analytics data available. Skipping refresh analysis.' );
			return $state;
		}

		$underperforming = $state->analytics_data['underperforming_pages'];
		$this->info( sprintf( 'Found %d underperforming pages', count( $underperforming ) ) );

		// Process each underperforming page
		$added_to_queue = 0;
		foreach ( $underperforming as $page ) {
			if ( $this->should_queue_for_refresh( $page ) ) {
				$this->add_to_refresh_queue( $page );
				$added_to_queue++;
			}
		}

		$this->info( sprintf( 'Added %d pages to refresh queue', $added_to_queue ) );

		// Store refresh recommendations in state
		$state->refresh_recommendations = $this->get_refresh_queue();

		return $state;
	}

	/**
	 * Run re-optimization logic
	 *
	 * @param ACB_Content_State $state Content state
	 * @return ACB_Content_State Updated state
	 */
	private function run_reoptimization( ACB_Content_State $state ) {
		$this->info( 'Starting content re-optimization' );

		if ( empty( $state->analytics_data['underperforming_pages'] ) ) {
			$this->debug( 'No underperforming pages found' );
			return $state;
		}

		$underperforming = $state->analytics_data['underperforming_pages'];
		$this->info( sprintf( 'Found %d underperforming pages', count( $underperforming ) ) );

		if ( ! empty( $underperforming ) ) {
			$target_post = $underperforming[0];
			$auto_rewrite = ! empty( $this->options['reopt_auto_rewrite'] );

			if ( $auto_rewrite ) {
				$this->reoptimize_post( $target_post, $state );
			} else {
				$state->reoptimization_suggestion = $this->generate_suggestions( $target_post );
			}
		}

		$state->status = 'content_refresh_complete';
		return $state;
	}

	/**
	 * Generate improvement suggestions for a post
	 *
	 * @param array $post_data Post data with analytics
	 * @return array Suggestions
	 */
	private function generate_suggestions( array $post_data ) {
		$post = get_post( $post_data['post_id'] );
		if ( ! $post ) {
			return array();
		}

		$this->llm_client->use_model( 'speed' );

		$prompt = sprintf(
			"Analyze this underperforming article and suggest improvements:\n\nTitle: %s\n\nIssues: %s\n\nContent: %s\n\nProvide JSON: {\"suggestions\":[{\"type\":\"content|structure|seo\",\"priority\":\"high|medium|low\",\"description\":\"...\"}]}",
			$post->post_title,
			implode( ', ', $post_data['flags'] ?? array() ),
			wp_trim_words( wp_strip_all_tags( $post->post_content ), 200 )
		);

		try {
			$response = $this->llm_client->chat( array(
				array( 'role' => 'user', 'content' => $prompt ),
			), array( 'max_tokens' => 1000 ) );

			$suggestions = json_decode( $response, true );
			if ( json_last_error() === JSON_ERROR_NONE ) {
				return $suggestions;
			}
		} catch ( Exception $e ) {
			$this->error( 'Failed to generate suggestions: ' . $e->getMessage() );
		}

		return array();
	}

	/**
	 * Automatically re-optimize a post
	 *
	 * @param array             $post_data Post data
	 * @param ACB_Content_State $state     Content state
	 */
	private function reoptimize_post( array $post_data, ACB_Content_State $state ) {
		$post = get_post( $post_data['post_id'] );
		if ( ! $post ) {
			return;
		}

		$this->llm_client->use_model( 'power' );

		$prompt = sprintf(
			"Rewrite this underperforming article to improve engagement:\n\n%s\n\nMaintain Gutenberg block format. Improve SEO and readability.",
			$post->post_content
		);

		try {
			$rewritten = $this->llm_client->chat( array(
				array( 'role' => 'user', 'content' => $prompt ),
			), array( 'max_tokens' => 4000 ) );

			wp_update_post( array(
				'ID'           => $post_data['post_id'],
				'post_content' => $rewritten,
				'post_status'  => 'draft',
			));

			update_post_meta( $post_data['post_id'], '_acb_reoptimized', current_time( 'mysql' ) );
			$this->info( 'Post re-optimized and saved as draft' );
		} catch ( Exception $e ) {
			$this->error( 'Re-optimization failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Determine if a page should be queued for refresh.
	 *
	 * @param array $page Page analytics data.
	 * @return bool
	 */
	private function should_queue_for_refresh( $page ) {
		// Must have a valid post ID
		if ( empty( $page['post_id'] ) ) {
			return false;
		}

		$post_id = $page['post_id'];

		// Check if post exists and is published
		$post = get_post( $post_id );
		if ( ! $post || $post->post_status !== 'publish' ) {
			return false;
		}

		// Don't queue if already in queue
		if ( $this->is_in_refresh_queue( $post_id ) ) {
			$this->debug( "Post {$post_id} already in refresh queue" );
			return false;
		}

		// Don't queue if recently updated (within last 30 days)
		$last_modified = strtotime( $post->post_modified );
		$days_since_update = ( time() - $last_modified ) / DAY_IN_SECONDS;
		if ( $days_since_update < 30 ) {
			$this->debug( "Post {$post_id} recently updated ({$days_since_update} days ago)" );
			return false;
		}

		// Check performance thresholds using configurable values
		$bounce_rate = $page['bounce_rate'] ?? 0;
		$avg_session = $page['avg_session_duration'] ?? 0;
		$max_bounce = ( (int) ( $this->options['reopt_max_bounce_rate'] ?? 70 ) ) / 100;

		// Queue if bounce rate exceeds threshold OR average session < 20 seconds
		return ( $bounce_rate > $max_bounce || $avg_session < 20 );
	}

	/**
	 * Add a page to the refresh queue.
	 *
	 * @param array $page Page data.
	 * @return bool Success.
	 */
	private function add_to_refresh_queue( $page ) {
		$queue = $this->get_refresh_queue();

		$queue_item = array(
			'post_id'           => $page['post_id'],
			'title'             => $page['title'],
			'path'              => $page['path'],
			'page_views'        => $page['page_views'],
			'bounce_rate'       => $page['bounce_rate'],
			'avg_session_duration' => $page['avg_session_duration'],
			'queued_at'         => time(),
			'priority'          => $this->calculate_priority( $page ),
			'status'            => 'pending',
		);

		$queue[] = $queue_item;

		// Sort by priority (highest first)
		usort( $queue, function ( $a, $b ) {
			return $b['priority'] - $a['priority'];
		} );

		update_option( $this->queue_option, $queue );

		$this->debug( sprintf(
			'Added post %d to refresh queue (priority: %d)',
			$page['post_id'],
			$queue_item['priority']
		) );

		return true;
	}

	/**
	 * Calculate refresh priority for a page.
	 *
	 * Higher score = higher priority for refresh.
	 *
	 * @param array $page Page data.
	 * @return int Priority score (0-100).
	 */
	private function calculate_priority( $page ) {
		$score = 0;

		// Page views contribute to priority (more traffic = higher priority)
		$page_views = $page['page_views'] ?? 0;
		if ( $page_views > 1000 ) {
			$score += 50;
		} elseif ( $page_views > 500 ) {
			$score += 40;
		} elseif ( $page_views > 100 ) {
			$score += 30;
		} else {
			$score += 20;
		}

		// Bounce rate penalty
		$bounce_rate = $page['bounce_rate'] ?? 0;
		if ( $bounce_rate > 0.9 ) {
			$score += 30;
		} elseif ( $bounce_rate > 0.8 ) {
			$score += 20;
		} elseif ( $bounce_rate > 0.7 ) {
			$score += 10;
		}

		// Average session duration penalty
		$avg_session = $page['avg_session_duration'] ?? 0;
		if ( $avg_session < 10 ) {
			$score += 20;
		} elseif ( $avg_session < 20 ) {
			$score += 15;
		} elseif ( $avg_session < 30 ) {
			$score += 10;
		}

		return min( $score, 100 );
	}

	/**
	 * Get the refresh queue.
	 *
	 * @return array Queue items.
	 */
	public function get_refresh_queue() {
		$queue = get_option( $this->queue_option, array() );
		return is_array( $queue ) ? $queue : array();
	}

	/**
	 * Check if a post is in the refresh queue.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private function is_in_refresh_queue( $post_id ) {
		$queue = $this->get_refresh_queue();

		foreach ( $queue as $item ) {
			if ( $item['post_id'] === $post_id && $item['status'] === 'pending' ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Mark a queue item as processed.
	 *
	 * @param int $post_id Post ID.
	 * @return bool Success.
	 */
	public function mark_as_processed( $post_id ) {
		$queue = $this->get_refresh_queue();
		$updated = false;

		foreach ( $queue as &$item ) {
			if ( $item['post_id'] === $post_id && $item['status'] === 'pending' ) {
				$item['status'] = 'processed';
				$item['processed_at'] = time();
				$updated = true;
			}
		}

		if ( $updated ) {
			update_option( $this->queue_option, $queue );
		}

		return $updated;
	}

	/**
	 * Get next item from refresh queue.
	 *
	 * @return array|null Queue item or null if queue is empty.
	 */
	public function get_next_refresh_item() {
		$queue = $this->get_refresh_queue();

		foreach ( $queue as $item ) {
			if ( $item['status'] === 'pending' ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * Clear old processed items from queue.
	 *
	 * Removes items processed more than 90 days ago.
	 *
	 * @return int Number of items removed.
	 */
	public function cleanup_queue() {
		$queue = $this->get_refresh_queue();
		$cutoff_time = time() - ( 90 * DAY_IN_SECONDS );
		$original_count = count( $queue );

		$queue = array_filter( $queue, function ( $item ) use ( $cutoff_time ) {
			if ( $item['status'] === 'pending' ) {
				return true; // Keep all pending items
			}

			$processed_at = $item['processed_at'] ?? 0;
			return $processed_at > $cutoff_time; // Keep recent processed items
		} );

		// Re-index array
		$queue = array_values( $queue );

		update_option( $this->queue_option, $queue );

		$removed = $original_count - count( $queue );
		if ( $removed > 0 ) {
			$this->info( "Cleaned up {$removed} old items from refresh queue" );
		}

		return $removed;
	}

	/**
	 * Get refresh statistics.
	 *
	 * @return array Statistics.
	 */
	public function get_stats() {
		$queue = $this->get_refresh_queue();

		$stats = array(
			'total'     => count( $queue ),
			'pending'   => 0,
			'processed' => 0,
		);

		foreach ( $queue as $item ) {
			if ( $item['status'] === 'pending' ) {
				$stats['pending']++;
			} else {
				$stats['processed']++;
			}
		}

		return $stats;
	}
}

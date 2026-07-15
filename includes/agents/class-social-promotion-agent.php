<?php
/**
 * Social Promotion Agent
 *
 * Automatically promotes published content on configured social media platforms.
 * Generates multiple unique snippets and schedules posts.
 *
 * @package Autonomous_Content_Bot
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-base-agent.php';

/**
 * Class ACB_Social_Promotion_Agent
 *
 * Handles social media promotion of generated content.
 */
class ACB_Social_Promotion_Agent extends ACB_Base_Agent {
	/**
	 * Agent name.
	 *
	 * @var string
	 */
	protected $agent_name = 'Social Promotion Agent';

	/**
	 * Social media providers.
	 *
	 * @var array
	 */
	private $providers = array();

	/**
	 * Number of snippets to generate.
	 *
	 * @var int
	 */
	private $snippets_count = 3;

	/**
	 * Constructor.
	 *
	 * @param ACB_LLM_Client $llm_client LLM client instance.
	 * @param array          $options    Plugin options.
	 */
	public function __construct( ACB_LLM_Client $llm_client, array $options ) {
		parent::__construct( $llm_client, $options );
		$this->init_providers();
	}

	/**
	 * Initialize social media providers.
	 */
	private function init_providers() {
		// Load provider classes
		require_once __DIR__ . '/../social-providers/interface-social-provider.php';
		require_once __DIR__ . '/../social-providers/class-twitter-provider.php';
		require_once __DIR__ . '/../social-providers/class-linkedin-provider.php';
		require_once __DIR__ . '/../social-providers/class-facebook-provider.php';
		require_once __DIR__ . '/../social-providers/class-instagram-provider.php';

		// Initialize Twitter provider
		if ( ! empty( $this->options['enable_twitter_promotion'] ) ) {
			$twitter = new ACB_Twitter_Provider();
			$twitter->set_credentials( array(
				// twitter_api_secret / twitter_access_secret may be
				// versioned ciphertext (ACBP-SEC2 AC-S8) or legacy
				// plaintext; decrypt_or_plaintext() handles both
				// (ACBP-SEC2 AC-S10). twitter_api_key / _access_token are
				// non-secret, left as-is.
				'api_key'       => $this->options['twitter_api_key'] ?? '',
				'api_secret'    => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['twitter_api_secret'] ?? '' ),
				'access_token'  => $this->options['twitter_access_token'] ?? '',
				'access_secret' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['twitter_access_secret'] ?? '' ),
			) );

			if ( $twitter->is_configured() ) {
				$this->providers['twitter'] = $twitter;
			}
		}

		// Initialize LinkedIn provider
		if ( ! empty( $this->options['enable_linkedin_promotion'] ) ) {
			$linkedin = new ACB_LinkedIn_Provider();
			$linkedin->set_credentials( array(
				// linkedin_access_token may be versioned ciphertext
				// (ACBP-SEC2 AC-S8/AC-S10); linkedin_person_urn is
				// non-secret, left as-is.
				'access_token' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['linkedin_access_token'] ?? '' ),
				'person_urn'   => $this->options['linkedin_person_urn'] ?? '',
			) );

			if ( $linkedin->is_configured() ) {
				$this->providers['linkedin'] = $linkedin;
			}
		}

		// Initialize Facebook provider
		if ( ! empty( $this->options['enable_facebook_promotion'] ) ) {
			$facebook = new ACB_Facebook_Provider();
			$facebook->set_credentials( array(
				// facebook_page_access_token may be versioned ciphertext
				// (ACBP-SEC2 AC-S8/AC-S10); facebook_page_id is
				// non-secret, left as-is.
				'page_id'           => $this->options['facebook_page_id'] ?? '',
				'page_access_token' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['facebook_page_access_token'] ?? '' ),
			) );

			if ( $facebook->is_configured() ) {
				$this->providers['facebook'] = $facebook;
			}
		}

		// Initialize Instagram provider
		if ( ! empty( $this->options['enable_instagram_promotion'] ) ) {
			$instagram = new ACB_Instagram_Provider();
			$instagram->set_credentials( array(
				// Reuses the same facebook_page_access_token stored value
				// (pre-existing product design, unchanged by this slice --
				// this is a straight decrypt of the existing read, not a
				// new design decision; see ACBP-SEC2 INTAKE.md's second
				// stop condition). Decrypted identically to the Facebook
				// provider's read above.
				'ig_business_id'    => $this->options['instagram_business_id'] ?? '',
				'page_access_token' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['facebook_page_access_token'] ?? '' ),
			) );

			if ( $instagram->is_configured() ) {
				$this->providers['instagram'] = $instagram;
			}
		}

		$this->snippets_count = max( 1, count( $this->providers ) );
	}

	/**
	 * Execute the social promotion agent (required by base class).
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function execute( ACB_Content_State $state ): ACB_Content_State {
		return $this->run( $state );
	}

	/**
	 * Run the social promotion agent.
	 *
	 * Promotes the published content on configured social platforms.
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function run( ACB_Content_State $state ) {
		$this->info( 'Starting social media promotion...' );

		// Check if we have a published post
		if ( empty( $state->published_post_id ) ) {
			$this->warning( 'No published post found. Skipping social promotion.' );
			return $state;
		}

		// Check if social promotion is enabled
		if ( empty( $this->providers ) ) {
			$this->debug( 'No social media providers configured. Skipping promotion.' );
			return $state;
		}

		$this->info( sprintf(
			'Promoting post #%d on %d platform(s)',
			$state->published_post_id,
			count( $this->providers )
		) );

		try {
			// Generate promotional snippets
			$snippets = $this->generate_snippets( $state );

			if ( empty( $snippets ) ) {
				$this->warning( 'Failed to generate promotional snippets.' );
				return $state;
			}

			// Post to configured platforms
			$promotion_results = $this->promote_to_platforms( $state, $snippets );

			// Store results in state
			$state->social_promotion_results = $promotion_results;

			// Log results
			$this->log_promotion_results( $promotion_results );

		} catch ( Exception $e ) {
			$this->error( 'Social promotion failed: ' . $e->getMessage() );
			$state->add_error( 'Social promotion error: ' . $e->getMessage() );
		}

		return $state;
	}

	/**
	 * Generate promotional snippets using LLM.
	 *
	 * @param ACB_Content_State $state Content state.
	 * @return array Array of snippets.
	 */
	private function generate_snippets( ACB_Content_State $state ) {
		$this->debug( 'Generating promotional snippets...' );

		$system_prompt = "You are a social media marketing expert. Your task is to create engaging, compelling social media posts that will drive traffic to blog articles.

Guidelines for social media snippets:
1. Be concise and attention-grabbing
2. Include a hook that creates curiosity or addresses a pain point
3. Use conversational, engaging tone
4. Each snippet should be unique with a different angle
5. Don't use hashtags unless specifically requested (except for Instagram)
6. End with a clear call-to-action (implied or explicit)
7. For Twitter: Max 260 characters (leaving room for URL)
8. For LinkedIn: Can be longer (up to 300 characters), more professional tone
9. For Facebook: Can be longer (up to 500 characters), conversational, include a question or CTA
10. For Instagram: Up to 2200 characters, include line breaks, add 3-5 relevant hashtags at the end

Return a JSON array of {$this->snippets_count} unique snippets with this format:
[
  {
    \"text\": \"The snippet text\",
    \"platform\": \"twitter\" or \"linkedin\" or \"all\",
    \"angle\": \"brief description of the angle used\"
  }
]";

		$article_preview = $this->truncate_text( $state->article_excerpt, 300 );

		$user_prompt = "Article Title: {$state->article_title}

Article Excerpt:
{$article_preview}

Generate {$this->snippets_count} unique, engaging social media snippets to promote this article. Each should use a different angle or hook. Return ONLY a JSON array.";

		try {
			// Use speed model for snippet generation
			$this->llm_client->use_model( 'speed' );

			$response = $this->llm_call( $state, $system_prompt, $user_prompt );
			$snippets = $this->parse_json( $response );

			if ( ! is_array( $snippets ) || empty( $snippets ) ) {
				throw new Exception( 'Invalid snippets format from LLM' );
			}

			$this->info( sprintf( 'Generated %d promotional snippets', count( $snippets ) ) );
			return $snippets;

		} catch ( Exception $e ) {
			$this->error( 'Failed to generate snippets: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * Generate promotional snippets for a published post (public convenience wrapper).
	 *
	 * @param WP_Post $post WordPress post object.
	 * @return array Array of snippet arrays.
	 */
	public function generate_preview_for_post( WP_Post $post ): array {
		$state = new ACB_Content_State();
		$state->article_title      = $post->post_title;
		$state->article_excerpt    = wp_trim_words( wp_strip_all_tags( $post->post_content ), 100 );
		$state->published_post_id  = $post->ID;
		$state->published_post_url = get_permalink( $post );
		return $this->generate_snippets( $state );
	}

	/**
	 * Generate snippets and promote a published post (public convenience wrapper).
	 *
	 * @param WP_Post $post WordPress post object.
	 * @return array Per-platform promotion results.
	 */
	public function promote_post( WP_Post $post ): array {
		$state = new ACB_Content_State();
		$state->article_title      = $post->post_title;
		$state->article_excerpt    = wp_trim_words( wp_strip_all_tags( $post->post_content ), 100 );
		$state->published_post_id  = $post->ID;
		$state->published_post_url = get_permalink( $post );
		$snippets = $this->generate_snippets( $state );
		return $this->promote_to_platforms( $state, $snippets );
	}

	/**
	 * Promote content to configured platforms.
	 *
	 * @param ACB_Content_State $state    Content state.
	 * @param array             $snippets Generated snippets.
	 * @return array Promotion results.
	 */
	private function promote_to_platforms( ACB_Content_State $state, $snippets ) {
		$results = array();
		$post_url = $state->published_post_url ?? get_permalink( $state->published_post_id );

		foreach ( $this->providers as $platform_id => $provider ) {
			$this->debug( "Promoting to {$platform_id}..." );

			// Find snippet for this platform
			$snippet = $this->select_snippet_for_platform( $snippets, $platform_id );

			if ( empty( $snippet ) ) {
				$this->warning( "No suitable snippet found for {$platform_id}" );
				continue;
			}

			// Append URL to snippet
			$post_text = $this->format_post_text( $snippet['text'], $post_url, $provider );

			$options = array();
			if ( $platform_id === 'linkedin' || $platform_id === 'facebook' ) {
				$options['link_url'] = $post_url;
			}
			if ( $platform_id === 'instagram' ) {
				$image_url = $this->get_instagram_image_url( $state->published_post_id );
				if ( empty( $image_url ) ) {
					$this->warning( 'Instagram post skipped: missing image. Add a featured image or site icon.' );
					$results[ $platform_id ] = array(
						'success'   => false,
						'error'     => 'Instagram requires an image. Add a featured image or site icon.',
						'platform'  => $platform_id,
						'scheduled' => false,
					);
					continue;
				}
				$options['image_url'] = $image_url;
			}

			// Check if we should schedule or post immediately
			$schedule_delay = $this->get_schedule_delay( $platform_id );

			if ( $schedule_delay > 0 ) {
				// Schedule for later
				$results[ $platform_id ] = $this->schedule_post(
					$platform_id,
					$post_text,
					$state->published_post_id,
					$schedule_delay,
					$options
				);
			} else {
				// Post immediately
				$results[ $platform_id ] = $this->post_immediately(
					$provider,
					$platform_id,
					$post_text,
					$post_url,
					$options
				);
			}
		}

		return $results;
	}

	/**
	 * Select the best snippet for a platform.
	 *
	 * @param array  $snippets   Generated snippets.
	 * @param string $platform_id Platform identifier.
	 * @return array|null Selected snippet.
	 */
	private function select_snippet_for_platform( $snippets, $platform_id ) {
		// First, look for platform-specific snippet
		foreach ( $snippets as $snippet ) {
			if ( ( $snippet['platform'] ?? 'all' ) === $platform_id ) {
				return $snippet;
			}
		}

		// Fall back to 'all' platform snippet
		foreach ( $snippets as $snippet ) {
			if ( ( $snippet['platform'] ?? 'all' ) === 'all' ) {
				return $snippet;
			}
		}

		// Use first snippet as last resort
		return $snippets[0] ?? null;
	}

	/**
	 * Format post text with URL.
	 *
	 * @param string              $text     Snippet text.
	 * @param string              $url      Post URL.
	 * @param ACB_Social_Provider $provider Social provider.
	 * @return string Formatted text.
	 */
	private function format_post_text( $text, $url, $provider ) {
		$char_limit = $provider->get_character_limit();

		// For LinkedIn, include URL in structured way
		if ( $provider->get_provider_id() === 'linkedin' ) {
			// LinkedIn will auto-preview the URL, so we can be more verbose
			$formatted = $text . "\n\n" . $url;
		} else {
			// For Twitter, append URL
			$formatted = $text . ' ' . $url;
		}

		// Truncate if needed
		if ( strlen( $formatted ) > $char_limit ) {
			$available = $char_limit - strlen( $url ) - 4; // 4 for ' ' and '...'
			$text = substr( $text, 0, $available ) . '...';
			$formatted = $text . ' ' . $url;
		}

		return $formatted;
	}

	/**
	 * Get an image URL for Instagram posts.
	 *
	 * @param int $post_id Post ID.
	 * @return string Image URL or empty string.
	 */
	private function get_instagram_image_url( int $post_id ): string {
		$image_id = get_post_thumbnail_id( $post_id );
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';

		if ( empty( $image_url ) ) {
			$image_url = get_site_icon_url();
		}

		return $image_url ?: '';
	}

	/**
	 * Post immediately to platform.
	 *
	 * @param ACB_Social_Provider $provider    Social provider.
	 * @param string              $platform_id Platform identifier.
	 * @param string              $post_text   Text to post.
	 * @param string              $post_url    Article URL.
	 * @return array Result.
	 */
	private function post_immediately( $provider, $platform_id, $post_text, $post_url, $options = array() ) {
		// LinkedIn-specific options
		if ( $platform_id === 'linkedin' ) {
			$options['link_url'] = $post_url;
		}

		$result = $provider->post( $post_text, $options );

		if ( $result['success'] ) {
			$this->info( "Successfully posted to {$platform_id}: {$result['url']}" );
		} else {
			$this->error( "Failed to post to {$platform_id}: {$result['error']}" );
		}

		$result['platform'] = $platform_id;
		$result['scheduled'] = false;
		$result['post_text'] = $post_text;

		return $result;
	}

	/**
	 * Schedule a post for later.
	 *
	 * @param string $platform_id Platform identifier.
	 * @param string $post_text   Text to post.
	 * @param int    $post_id     WordPress post ID.
	 * @param int    $delay       Delay in seconds.
	 * @return array Result.
	 */
	private function schedule_post( $platform_id, $post_text, $post_id, $delay, $options = array() ) {
		$schedule_time = time() + $delay;

		// Store scheduled post
		$scheduled_posts = get_option( 'acb_scheduled_social_posts', array() );

		$scheduled_posts[] = array(
			'platform'      => $platform_id,
			'post_text'     => $post_text,
			'post_id'       => $post_id,
			'options'       => $options,
			'scheduled_for' => $schedule_time,
			'status'        => 'pending',
			'created_at'    => time(),
		);

		update_option( 'acb_scheduled_social_posts', $scheduled_posts );

		// Schedule WordPress cron event
		wp_schedule_single_event(
			$schedule_time,
			'acb_process_scheduled_social_post',
			array( count( $scheduled_posts ) - 1 ) // Index of the scheduled post
		);

		$this->info( sprintf(
			'Scheduled post to %s for %s',
			$platform_id,
			gmdate( 'Y-m-d H:i:s', $schedule_time )
		) );

		return array(
			'success'   => true,
			'platform'  => $platform_id,
			'scheduled' => true,
			'scheduled_for' => $schedule_time,
			'post_text' => $post_text,
		);
	}

	/**
	 * Get schedule delay for a platform.
	 *
	 * @param string $platform_id Platform identifier.
	 * @return int Delay in seconds (0 for immediate posting).
	 */
	private function get_schedule_delay( $platform_id ) {
		$delay_option = "social_promotion_{$platform_id}_delay";
		$delay_minutes = (int) ( $this->options[ $delay_option ] ?? 0 );

		return $delay_minutes * 60;
	}

	/**
	 * Log promotion results.
	 *
	 * @param array $results Promotion results.
	 */
	private function log_promotion_results( $results ) {
		$total = count( $results );
		$successful = 0;
		$failed = 0;
		$scheduled = 0;

		foreach ( $results as $result ) {
			if ( ! empty( $result['scheduled'] ) ) {
				$scheduled++;
			} elseif ( ! empty( $result['success'] ) ) {
				$successful++;
			} else {
				$failed++;
			}
		}

		$this->info( sprintf(
			'Promotion complete: %d total, %d posted, %d scheduled, %d failed',
			$total,
			$successful,
			$scheduled,
			$failed
		) );
	}

	/**
	 * Process a scheduled social post.
	 *
	 * Called by WordPress cron.
	 *
	 * @param int $post_index Index of the scheduled post.
	 */
	public static function process_scheduled_post( $post_index ) {
		$scheduled_posts = get_option( 'acb_scheduled_social_posts', array() );

		if ( ! isset( $scheduled_posts[ $post_index ] ) ) {
			return;
		}

		$scheduled_post = $scheduled_posts[ $post_index ];

		// Re-initialize agent with current options
		$options = get_option( 'acb_options', array() );
		require_once __DIR__ . '/../class-llm-client.php';
		$llm_client = new ACB_LLM_Client( $options );
		$agent = new self( $llm_client, $options );

		// Get provider
		$platform_id = $scheduled_post['platform'];
		if ( ! isset( $agent->providers[ $platform_id ] ) ) {
			error_log( "ACB: Provider {$platform_id} not configured for scheduled post" );
			return;
		}

		$provider = $agent->providers[ $platform_id ];

		// Post to platform
		$post_url = get_permalink( $scheduled_post['post_id'] );
		$options = $scheduled_post['options'] ?? array();
		if ( $platform_id === 'instagram' && empty( $options['image_url'] ) ) {
			$options['image_url'] = $agent->get_instagram_image_url( $scheduled_post['post_id'] );
		}
		$result = $agent->post_immediately(
			$provider,
			$platform_id,
			$scheduled_post['post_text'],
			$post_url,
			$options
		);

		// Update status
		$scheduled_posts[ $post_index ]['status'] = $result['success'] ? 'posted' : 'failed';
		$scheduled_posts[ $post_index ]['posted_at'] = time();
		$scheduled_posts[ $post_index ]['result'] = $result;

		update_option( 'acb_scheduled_social_posts', $scheduled_posts );
	}
}

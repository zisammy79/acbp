<?php
/**
 * Internal Linking Agent
 *
 * Automatically adds strategic internal links to generated content.
 * Links to high-value pages identified by analytics.
 *
 * @package Autonomous_Content_Bot
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-base-agent.php';

/**
 * Class ACB_Internal_Linking_Agent
 *
 * Manages strategic internal linking in generated content.
 */
class ACB_Internal_Linking_Agent extends ACB_Base_Agent {
	/**
	 * Agent name.
	 *
	 * @var string
	 */
	protected $agent_name = 'Internal Linking Agent';

	/**
	 * Maximum links to add per article.
	 *
	 * @var int
	 */
	private $max_links_per_article = 5;

	/**
	 * Track used URLs to avoid linking to same target twice.
	 *
	 * @var array
	 */
	private $used_urls = array();

	/**
	 * Track used anchor texts to avoid repetition.
	 *
	 * @var array
	 */
	private $used_anchors = array();

	/**
	 * Execute the internal linking agent (required by base class).
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function execute( ACB_Content_State $state ): ACB_Content_State {
		return $this->run( $state );
	}

	/**
	 * Run the internal linking agent.
	 *
	 * Adds contextual internal links to the generated article.
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function run( ACB_Content_State $state ) {
		$this->info( 'Adding strategic internal links...' );

		// Load configurable max links from AEO settings
		$aeo_options = get_option( 'acb_aeo_settings', array() );
		$this->max_links_per_article = absint( $aeo_options['max_internal_links'] ?? 5 );
		if ( $this->max_links_per_article < 1 ) {
			$this->max_links_per_article = 5;
		}

		// Validate we have generated content
		if ( empty( $state->generated_article_html ) ) {
			$this->warning( 'No generated article content found. Skipping internal linking.' );
			return $state;
		}

		// Get target pages for linking
		$link_targets = $this->get_link_targets( $state );

		if ( empty( $link_targets ) ) {
			$this->debug( 'No suitable link targets found.' );
			return $state;
		}

		$this->info( sprintf( 'Found %d potential link targets', count( $link_targets ) ) );

		// Add internal links to content
		$updated_content = $this->add_internal_links(
			$state,
			$state->generated_article_html,
			$state->article_title,
			$link_targets
		);

		if ( $updated_content !== $state->generated_article_html ) {
			$state->generated_article_html = $updated_content;
			$this->info( 'Internal links added successfully' );
		} else {
			$this->debug( 'No suitable anchor points found for internal links' );
		}

		return $state;
	}

	/**
	 * Get target pages for internal linking.
	 *
	 * Prioritizes Truth Pack, cornerstone pages, then analytics/related.
	 *
	 * @param ACB_Content_State $state Content state.
	 * @return array Link targets.
	 */
	private function get_link_targets( $state ) {
		$targets = array();
		$aeo_options = get_option( 'acb_aeo_settings', array() );

		// Priority 0: About/LLM page (Truth Pack) - highest priority
		$about_page_id = absint( $aeo_options['about_page_id'] ?? 0 );
		if ( $about_page_id && 'publish' === get_post_status( $about_page_id ) ) {
			$targets[] = array(
				'post_id'  => $about_page_id,
				'title'    => get_the_title( $about_page_id ),
				'url'      => get_permalink( $about_page_id ),
				'priority' => 'critical',
				'keywords' => array_merge(
					array( 'about', 'company', 'who we are', 'our story' ),
					$this->extract_keywords_from_title( get_the_title( $about_page_id ) )
				),
			);
			$this->debug( 'Added Truth Pack (About) page as priority link target' );
		}

		// Priority 1: Admin-marked cornerstone pages
		$cornerstone_ids = $aeo_options['cornerstone_pages'] ?? array();
		if ( ! empty( $cornerstone_ids ) && is_array( $cornerstone_ids ) ) {
			foreach ( $cornerstone_ids as $page_id ) {
				$page_id = absint( $page_id );
				if ( $page_id && 'publish' === get_post_status( $page_id ) && $page_id !== $about_page_id ) {
					$targets[] = array(
						'post_id'  => $page_id,
						'title'    => get_the_title( $page_id ),
						'url'      => get_permalink( $page_id ),
						'priority' => 'high',
						'keywords' => $this->extract_keywords_from_title( get_the_title( $page_id ) ),
					);
				}
			}
			$this->debug( sprintf( 'Added %d cornerstone pages as priority link targets', count( $cornerstone_ids ) ) );
		}

		// Priority 2: High-value pages from analytics
		if ( ! empty( $state->analytics_data['high_value_pages'] ) ) {
			foreach ( $state->analytics_data['high_value_pages'] as $page ) {
				if ( ! empty( $page['post_id'] ) ) {
					$targets[] = array(
						'post_id'  => $page['post_id'],
						'title'    => $page['title'],
						'url'      => get_permalink( $page['post_id'] ),
						'priority' => 'medium',
						'keywords' => $this->extract_keywords_from_title( $page['title'] ),
					);
				}
			}
		}

		// Priority 3: Related posts based on SEO keywords
		if ( ! empty( $state->seo_keywords ) ) {
			$related_posts = $this->find_related_posts( $state->seo_keywords, 10 );
			foreach ( $related_posts as $post ) {
				$targets[] = array(
					'post_id'  => $post->ID,
					'title'    => $post->post_title,
					'url'      => get_permalink( $post->ID ),
					'priority' => 'low',
					'keywords' => $this->extract_keywords_from_title( $post->post_title ),
				);
			}
		}

		// Remove duplicates and limit
		$targets = $this->deduplicate_targets( $targets );
		return array_slice( $targets, 0, 20 ); // Max 20 candidates
	}

	/**
	 * Add internal links to content.
	 *
	 * @param ACB_Content_State $state         Content state for token tracking.
	 * @param string            $content       Article HTML content.
	 * @param string            $article_title Current article title.
	 * @param array             $link_targets  Link target pages.
	 * @return string Updated content.
	 */
	private function add_internal_links( $state, $content, $article_title, $link_targets ) {
		$links_added = 0;

		// Reset tracking arrays for this article
		$this->used_urls = array();
		$this->used_anchors = array();

		// Use LLM to intelligently identify link opportunities
		$link_suggestions = $this->get_link_suggestions( $state, $content, $article_title, $link_targets );

		if ( empty( $link_suggestions ) ) {
			return $content;
		}

		// Apply link suggestions
		foreach ( $link_suggestions as $suggestion ) {
			if ( $links_added >= $this->max_links_per_article ) {
				break;
			}

			$anchor_text = $suggestion['anchor_text'] ?? '';
			$target_url  = $suggestion['url'] ?? '';

			if ( empty( $anchor_text ) || empty( $target_url ) ) {
				continue;
			}

			// Skip if we already linked to this URL (avoid repeated targets)
			$url_normalized = trailingslashit( strtolower( $target_url ) );
			if ( in_array( $url_normalized, $this->used_urls, true ) ) {
				$this->debug( "Skipping duplicate URL: {$target_url}" );
				continue;
			}

			// Skip if anchor text is too similar to one already used (avoid repeated anchors)
			$anchor_normalized = strtolower( trim( $anchor_text ) );
			if ( $this->is_anchor_too_similar( $anchor_normalized ) ) {
				$this->debug( "Skipping similar anchor: '{$anchor_text}'" );
				continue;
			}

			// Only link the first occurrence to avoid over-linking
			$pattern = '/\b' . preg_quote( $anchor_text, '/' ) . '\b/i';
			$replacement = '<a href="' . esc_url( $target_url ) . '">' . $anchor_text . '</a>';

			// Check if this text is already linked
			if ( preg_match( '/<a[^>]*>' . preg_quote( $anchor_text, '/' ) . '<\/a>/i', $content ) ) {
				continue;
			}

			// Don't link inside existing anchor tags or headings
			if ( $this->is_in_protected_context( $content, $anchor_text ) ) {
				continue;
			}

			$updated_content = preg_replace( $pattern, $replacement, $content, 1 );

			if ( $updated_content !== $content ) {
				$content = $updated_content;
				$links_added++;
				$this->used_urls[] = $url_normalized;
				$this->used_anchors[] = $anchor_normalized;
				$this->debug( "Added link: '{$anchor_text}' -> {$target_url}" );
			}
		}

		$this->info( "Added {$links_added} internal links" );
		return $content;
	}

	/**
	 * Check if anchor text is too similar to already used anchors.
	 *
	 * @param string $anchor Normalized anchor text.
	 * @return bool True if too similar.
	 */
	private function is_anchor_too_similar( string $anchor ): bool {
		foreach ( $this->used_anchors as $used ) {
			// Exact match
			if ( $anchor === $used ) {
				return true;
			}
			// One contains the other (e.g., "SEO" vs "SEO services")
			if ( strpos( $anchor, $used ) !== false || strpos( $used, $anchor ) !== false ) {
				// Allow if significantly different length
				if ( abs( strlen( $anchor ) - strlen( $used ) ) < 5 ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Check if anchor text appears in a protected context (links, headings).
	 *
	 * @param string $content     Full content.
	 * @param string $anchor_text Anchor text to check.
	 * @return bool True if in protected context.
	 */
	private function is_in_protected_context( string $content, string $anchor_text ): bool {
		$escaped = preg_quote( $anchor_text, '/' );

		// Check if inside an existing link
		if ( preg_match( '/<a[^>]*>[^<]*' . $escaped . '[^<]*<\/a>/i', $content ) ) {
			return true;
		}

		// Check if inside a heading (h1-h6)
		if ( preg_match( '/<h[1-6][^>]*>[^<]*' . $escaped . '[^<]*<\/h[1-6]>/i', $content ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Use LLM to suggest optimal internal links.
	 *
	 * @param ACB_Content_State $state         Content state for token tracking.
	 * @param string            $content       Article content.
	 * @param string            $article_title Article title.
	 * @param array             $link_targets  Available link targets.
	 * @return array Link suggestions.
	 */
	private function get_link_suggestions( $state, $content, $article_title, $link_targets ) {
		$this->debug( 'Requesting link suggestions from LLM...' );

		// Prepare content preview (first 2000 chars)
		$content_text = wp_strip_all_tags( $content );
		$content_preview = $this->truncate_text( $content_text, 2000 );

		// Prepare target list
		$targets_list = '';
		foreach ( $link_targets as $i => $target ) {
			$targets_list .= sprintf(
				"%d. Title: %s\n   URL: %s\n   Keywords: %s\n\n",
				$i + 1,
				$target['title'],
				$target['url'],
				implode( ', ', $target['keywords'] )
			);
		}

		$system_prompt = "You are an SEO expert specializing in internal linking strategy. Your task is to identify the best opportunities for adding internal links to content.

Rules for internal linking:
1. Links should be contextually relevant and natural
2. Anchor text should be descriptive and match the linked content
3. Avoid over-optimization (no exact-match keyword stuffing)
4. Maximum " . $this->max_links_per_article . " links per article
5. Prioritize high-value target pages
6. Use varied anchor text
7. Don't link to pages about the exact same topic (avoid cannibalization)

Return your suggestions as a JSON array with this format:
[
  {
    \"anchor_text\": \"exact phrase from the article to link\",
    \"url\": \"target URL from the provided list\",
    \"reason\": \"brief explanation of why this link is valuable\"
  }
]";

		$user_prompt = "Article Title: {$article_title}

Article Content Preview:
{$content_preview}

Available Link Targets:
{$targets_list}

Analyze the article and suggest the best internal linking opportunities. Return ONLY a JSON array of link suggestions.";

		try {
			// Use speed model for this task
			$this->llm_client->use_model( 'speed' );

			$response = $this->llm_call( $state, $system_prompt, $user_prompt );
			$suggestions = $this->parse_json( $response );

			if ( ! is_array( $suggestions ) ) {
				$this->warning( 'LLM returned invalid link suggestions format' );
				return array();
			}

			$this->debug( sprintf( 'LLM suggested %d links', count( $suggestions ) ) );
			return $suggestions;

		} catch ( Exception $e ) {
			$this->error( 'Failed to get link suggestions: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * Find related posts based on keywords.
	 *
	 * @param array $keywords Keywords to search for.
	 * @param int   $limit    Maximum posts to return.
	 * @return array WP_Post objects.
	 */
	private function find_related_posts( $keywords, $limit = 10 ) {
		// Build search query from keywords
		$search_terms = implode( ' ', array_slice( $keywords, 0, 5 ) );

		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			's'              => $search_terms,
			'orderby'        => 'relevance',
			'no_found_rows'  => true,
		);

		$query = new WP_Query( $args );
		return $query->posts;
	}

	/**
	 * Extract keywords from a post title.
	 *
	 * @param string $title Post title.
	 * @return array Keywords.
	 */
	private function extract_keywords_from_title( $title ) {
		// Remove common stop words
		$stop_words = array(
			'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for',
			'of', 'with', 'by', 'from', 'as', 'is', 'was', 'are', 'were', 'be',
			'been', 'being', 'have', 'has', 'had', 'do', 'does', 'did', 'will',
			'would', 'should', 'could', 'may', 'might', 'must', 'can', 'this',
			'that', 'these', 'those', 'how', 'what', 'when', 'where', 'why', 'which',
		);

		// Convert to lowercase and split into words
		$words = preg_split( '/\s+/', strtolower( $title ) );

		// Filter out stop words and short words
		$keywords = array_filter( $words, function ( $word ) use ( $stop_words ) {
			$word = trim( $word, '.,!?;:\'"()[]{}' );
			return strlen( $word ) > 3 && ! in_array( $word, $stop_words, true );
		} );

		return array_values( $keywords );
	}

	/**
	 * Remove duplicate targets.
	 *
	 * @param array $targets Link targets.
	 * @return array Deduplicated targets.
	 */
	private function deduplicate_targets( $targets ) {
		$seen = array();
		$unique = array();

		foreach ( $targets as $target ) {
			$post_id = $target['post_id'];

			if ( ! isset( $seen[ $post_id ] ) ) {
				$seen[ $post_id ] = true;
				$unique[] = $target;
			}
		}

		return $unique;
	}
}

<?php
/**
 * Analytics Agent
 *
 * Integrates with Google Analytics to provide data-driven insights for content strategy.
 * Identifies high-traffic pages, low-engagement content, and ranking opportunities.
 *
 * @package Autonomous_Content_Bot
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../class-base-agent.php';

/**
 * Class ACB_Analytics_Agent
 *
 * Provides analytics-driven insights for content optimization.
 */
class ACB_Analytics_Agent extends ACB_Base_Agent {
	/**
	 * Google Analytics API endpoint.
	 *
	 * @var string
	 */
	private $ga_endpoint = 'https://analyticsdata.googleapis.com/v1beta';

	/**
	 * Agent name.
	 *
	 * @var string
	 */
	protected $agent_name = 'Analytics Agent';

	/**
	 * Execute the analytics agent (required by base class).
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function execute( ACB_Content_State $state ): ACB_Content_State {
		return $this->run( $state );
	}

	/**
	 * Run the analytics agent.
	 *
	 * Fetches analytics data and enriches the content state with insights.
	 *
	 * @param ACB_Content_State $state Current content state.
	 * @return ACB_Content_State Updated state.
	 */
	public function run( ACB_Content_State $state ) {
		$this->info( 'Starting analytics data collection...' );

		if ( ! $this->is_configured() ) {
			$this->warning( 'Google Analytics not configured. Skipping analytics insights.' );
			return $state;
		}

		try {
			// Fetch analytics insights
			$insights = $this->fetch_analytics_insights();

			// Store insights in state for other agents to use
			$state->analytics_data = $insights;

			$this->info( sprintf(
				'Analytics data collected: %d underperforming pages, %d keyword opportunities',
				count( $insights['underperforming_pages'] ?? array() ),
				count( $insights['keyword_opportunities'] ?? array() )
			) );

		} catch ( Exception $e ) {
			$this->error( 'Analytics fetch failed: ' . $e->getMessage() );
			$state->add_warning( 'Could not fetch analytics data: ' . $e->getMessage() );
		}

		return $state;
	}

	/**
	 * Check if Google Analytics is configured.
	 *
	 * @return bool
	 */
	private function is_configured() {
		$property_id = $this->options['ga_property_id'] ?? '';
		$credentials = $this->options['ga_credentials_json'] ?? '';

		return ! empty( $property_id ) && ! empty( $credentials );
	}

	/**
	 * Fetch analytics insights.
	 *
	 * @return array Analytics insights.
	 * @throws Exception If API request fails.
	 */
	private function fetch_analytics_insights() {
		$insights = array(
			'underperforming_pages' => array(),
			'high_value_pages'      => array(),
			'keyword_opportunities' => array(),
		);

		// Get underperforming pages (high traffic, low engagement)
		$insights['underperforming_pages'] = $this->get_underperforming_pages();

		// Get high-value pages (high conversions/engagement)
		$insights['high_value_pages'] = $this->get_high_value_pages();

		// Get keyword opportunities from Google Search Console
		if ( $this->is_search_console_configured() ) {
			$insights['keyword_opportunities'] = $this->get_keyword_opportunities();
		}

		return $insights;
	}

	/**
	 * Get underperforming pages.
	 *
	 * Pages with high traffic but low engagement (high bounce rate, low time on page).
	 *
	 * @return array List of underperforming pages.
	 */
	private function get_underperforming_pages() {
		$this->debug( 'Fetching underperforming pages...' );

		try {
			$response = $this->make_ga_request( array(
				'dimensions' => array(
					array( 'name' => 'pagePath' ),
					array( 'name' => 'pageTitle' ),
				),
				'metrics'    => array(
					array( 'name' => 'screenPageViews' ),
					array( 'name' => 'bounceRate' ),
					array( 'name' => 'averageSessionDuration' ),
				),
				'dateRanges' => array(
					array(
						'startDate' => '30daysAgo',
						'endDate'   => 'today',
					),
				),
				'orderBys'   => array(
					array(
						'metric' => array( 'metricName' => 'screenPageViews' ),
						'desc'   => true,
					),
				),
				'limit'      => 50,
			) );

			return $this->parse_underperforming_pages( $response );

		} catch ( Exception $e ) {
			$this->error( 'Failed to fetch underperforming pages: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * Get high-value pages.
	 *
	 * Pages with high engagement or conversion metrics.
	 *
	 * @return array List of high-value pages.
	 */
	private function get_high_value_pages() {
		$this->debug( 'Fetching high-value pages...' );

		try {
			$response = $this->make_ga_request( array(
				'dimensions' => array(
					array( 'name' => 'pagePath' ),
					array( 'name' => 'pageTitle' ),
				),
				'metrics'    => array(
					array( 'name' => 'screenPageViews' ),
					array( 'name' => 'averageSessionDuration' ),
					array( 'name' => 'engagementRate' ),
				),
				'dateRanges' => array(
					array(
						'startDate' => '30daysAgo',
						'endDate'   => 'today',
					),
				),
				'orderBys'   => array(
					array(
						'metric' => array( 'metricName' => 'engagementRate' ),
						'desc'   => true,
					),
				),
				'limit'      => 20,
			) );

			return $this->parse_high_value_pages( $response );

		} catch ( Exception $e ) {
			$this->error( 'Failed to fetch high-value pages: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * Get keyword opportunities from Google Search Console.
	 *
	 * Keywords ranking on page 2-3 that could be pushed to page 1.
	 *
	 * @return array List of keyword opportunities.
	 */
	private function get_keyword_opportunities() {
		$this->debug( 'Fetching keyword opportunities from Search Console...' );

		try {
			$response = $this->make_search_console_request( array(
				'startDate'  => date( 'Y-m-d', strtotime( '-90 days' ) ),
				'endDate'    => date( 'Y-m-d' ),
				'dimensions' => array( 'query', 'page' ),
				'rowLimit'   => 1000,
			) );

			return $this->parse_keyword_opportunities( $response );

		} catch ( Exception $e ) {
			$this->error( 'Failed to fetch keyword opportunities: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * Get before/after performance for a specific post.
	 *
	 * @param int    $post_id     Post ID.
	 * @param string $before_date Start date for the before window (YYYY-MM-DD).
	 * @param string $after_date  Start date for the after window (YYYY-MM-DD).
	 * @return array Performance data.
	 */
	public function get_post_performance( int $post_id, string $before_date, string $after_date ): array {
		$page_path = wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH );
		if ( empty( $page_path ) ) {
			return array();
		}

		$before_start = $before_date;
		$before_end = date( 'Y-m-d', strtotime( $before_date . ' +29 days' ) );
		$after_start = $after_date;
		$after_end = date( 'Y-m-d', strtotime( $after_date . ' +29 days' ) );

		$before = $this->fetch_ga_metrics_for_path( $page_path, $before_start, $before_end );
		$after = $this->fetch_ga_metrics_for_path( $page_path, $after_start, $after_end );

		return array(
			'before' => $before,
			'after'  => $after,
			'change' => array(
				'pageviews'   => $this->percent_change( $before['pageviews'] ?? 0, $after['pageviews'] ?? 0 ),
				'engagement'  => $this->percent_change( $before['engagement_rate'] ?? 0, $after['engagement_rate'] ?? 0 ),
				'bounce_rate' => $this->percent_change( $before['bounce_rate'] ?? 0, $after['bounce_rate'] ?? 0 ),
			),
		);
	}

	/**
	 * Get aggregate performance summary for ACB-generated content.
	 *
	 * @return array Summary data.
	 */
	public function get_acb_content_performance_summary(): array {
		if ( ! $this->is_configured() ) {
			return array(
				'configured' => false,
				'posts'      => array(),
				'summary'    => array(),
			);
		}

		$posts = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'draft', 'pending' ),
			'posts_per_page' => 50,
			'meta_key'       => '_acb_generated_by',
			'meta_value'     => 'acb',
			'fields'         => 'ids',
		) );

		if ( empty( $posts ) ) {
			return array(
				'configured' => true,
				'posts'      => array(),
				'summary'    => array(
					'total_posts' => 0,
				),
			);
		}

		$summary = array(
			'total_posts'            => count( $posts ),
			'optimized_posts'        => 0,
			'avg_pageview_change'    => 0,
			'avg_engagement_change'  => 0,
			'best_post_id'           => 0,
			'best_post_title'        => '',
			'best_pageview_change'   => 0,
		);

		$posts_data = array();
		$pageview_changes = array();
		$engagement_changes = array();

		foreach ( $posts as $post_id ) {
			$optimized_at = get_post_meta( $post_id, '_acb_optimized_at', true );
			if ( empty( $optimized_at ) ) {
				continue;
			}

			$summary['optimized_posts']++;

			$before_start = date( 'Y-m-d', strtotime( $optimized_at . ' -30 days' ) );
			$after_start = date( 'Y-m-d', strtotime( $optimized_at ) );

			$performance = $this->get_post_performance( $post_id, $before_start, $after_start );
			if ( empty( $performance ) ) {
				continue;
			}

			$pageview_change = $performance['change']['pageviews'] ?? 0;
			$engagement_change = $performance['change']['engagement'] ?? 0;

			$pageview_changes[] = $pageview_change;
			$engagement_changes[] = $engagement_change;

			if ( $pageview_change > $summary['best_pageview_change'] ) {
				$summary['best_pageview_change'] = $pageview_change;
				$summary['best_post_id'] = $post_id;
				$summary['best_post_title'] = get_the_title( $post_id );
			}

			$posts_data[] = array(
				'post_id'           => $post_id,
				'title'             => get_the_title( $post_id ),
				'generated_at'      => get_post_meta( $post_id, '_acb_generated_at', true ),
				'optimized_at'      => $optimized_at,
				'before'            => $performance['before'] ?? array(),
				'after'             => $performance['after'] ?? array(),
				'change'            => $performance['change'] ?? array(),
			);
		}

		if ( ! empty( $pageview_changes ) ) {
			$summary['avg_pageview_change'] = round( array_sum( $pageview_changes ) / count( $pageview_changes ), 2 );
		}
		if ( ! empty( $engagement_changes ) ) {
			$summary['avg_engagement_change'] = round( array_sum( $engagement_changes ) / count( $engagement_changes ), 2 );
		}

		return array(
			'configured' => true,
			'posts'      => $posts_data,
			'summary'    => $summary,
		);
	}

	/**
	 * Fetch GA metrics for a page path and date range.
	 *
	 * @param string $page_path Page path.
	 * @param string $start_date Start date (YYYY-MM-DD).
	 * @param string $end_date End date (YYYY-MM-DD).
	 * @return array Metrics array.
	 */
	private function fetch_ga_metrics_for_path( string $page_path, string $start_date, string $end_date ): array {
		try {
			$response = $this->make_ga_request( array(
				'dimensions' => array(
					array( 'name' => 'pagePath' ),
				),
				'metrics'    => array(
					array( 'name' => 'screenPageViews' ),
					array( 'name' => 'engagementRate' ),
					array( 'name' => 'bounceRate' ),
				),
				'dateRanges' => array(
					array(
						'startDate' => $start_date,
						'endDate'   => $end_date,
					),
				),
				'dimensionFilter' => array(
					'filter' => array(
						'fieldName' => 'pagePath',
						'stringFilter' => array(
							'matchType' => 'EXACT',
							'value'     => $page_path,
						),
					),
				),
				'limit' => 1,
			) );

			$rows = $response['rows'] ?? array();
			$row = $rows[0] ?? array();
			$metrics = $row['metricValues'] ?? array();

			return array(
				'pageviews'       => (float) ( $metrics[0]['value'] ?? 0 ),
				'engagement_rate' => (float) ( $metrics[1]['value'] ?? 0 ),
				'bounce_rate'     => (float) ( $metrics[2]['value'] ?? 0 ),
			);
		} catch ( Exception $e ) {
			$this->error( 'Performance fetch failed: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * Calculate percent change from before to after.
	 *
	 * @param float $before Before value.
	 * @param float $after After value.
	 * @return float Percent change.
	 */
	private function percent_change( float $before, float $after ): float {
		if ( $before == 0.0 ) {
			return $after > 0 ? 100.0 : 0.0;
		}

		return round( ( ( $after - $before ) / $before ) * 100, 2 );
	}

	/**
	 * Make a Google Analytics Data API request.
	 *
	 * @param array $request_data Request parameters.
	 * @return array API response.
	 * @throws Exception If request fails.
	 */
	private function make_ga_request( $request_data ) {
		$property_id  = $this->options['ga_property_id'] ?? '';
		$access_token = $this->get_access_token();

		$url = "{$this->ga_endpoint}/properties/{$property_id}:runReport";

		$response = wp_remote_post(
			$url,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $request_data ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new Exception( 'GA API request failed: ' . $response->get_error_message() );
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code !== 200 ) {
			$error_msg = $body['error']['message'] ?? 'Unknown error';
			throw new Exception( "GA API error ({$status_code}): {$error_msg}" );
		}

		return $body;
	}

	/**
	 * Make a Google Search Console API request.
	 *
	 * @param array $request_data Request parameters.
	 * @return array API response.
	 * @throws Exception If request fails.
	 */
	private function make_search_console_request( $request_data ) {
		$site_url     = $this->options['gsc_site_url'] ?? get_site_url();
		$access_token = $this->get_access_token();

		$url = 'https://searchconsole.googleapis.com/v1/sites/' . rawurlencode( $site_url ) . '/searchAnalytics/query';

		$response = wp_remote_post(
			$url,
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $request_data ),
				'timeout' => 30,
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new Exception( 'Search Console API request failed: ' . $response->get_error_message() );
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code !== 200 ) {
			$error_msg = $body['error']['message'] ?? 'Unknown error';
			throw new Exception( "Search Console API error ({$status_code}): {$error_msg}" );
		}

		return $body;
	}

	/**
	 * Get OAuth 2.0 access token from service account credentials.
	 *
	 * @return string Access token.
	 * @throws Exception If token generation fails.
	 */
	private function get_access_token() {
		// ga_credentials_json may be versioned ciphertext (ACBP-SEC3 AC-S16)
		// or, for a not-yet-migrated install, legacy plaintext;
		// decrypt_or_plaintext() returns the usable plaintext JSON either
		// way. is_configured() (non-emptiness only) deliberately stays
		// untouched -- both ciphertext and plaintext are non-empty strings.
		$credentials_json = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['ga_credentials_json'] ?? '' );

		if ( empty( $credentials_json ) ) {
			throw new Exception( 'Google Analytics credentials not configured' );
		}

		$credentials = json_decode( $credentials_json, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			throw new Exception( 'Invalid credentials JSON format' );
		}

		// Check for cached token
		$cache_key    = 'acb_ga_access_token';
		$cached_token = get_transient( $cache_key );
		if ( $cached_token ) {
			return $cached_token;
		}

		// Generate JWT for service account
		$now = time();
		$jwt = $this->create_jwt(
			array(
				'iss'   => $credentials['client_email'],
				'scope' => 'https://www.googleapis.com/auth/analytics.readonly https://www.googleapis.com/auth/webmasters.readonly',
				'aud'   => 'https://oauth2.googleapis.com/token',
				'exp'   => $now + 3600,
				'iat'   => $now,
			),
			$credentials['private_key']
		);

		// Exchange JWT for access token
		$response = wp_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'body' => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $jwt,
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new Exception( 'Token request failed: ' . $response->get_error_message() );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['access_token'] ) ) {
			throw new Exception( 'Failed to obtain access token' );
		}

		$access_token = $body['access_token'];
		$expires_in   = $body['expires_in'] ?? 3600;

		// Cache token (expire 5 minutes before actual expiry)
		set_transient( $cache_key, $access_token, $expires_in - 300 );

		return $access_token;
	}

	/**
	 * Create a JWT for Google service account authentication.
	 *
	 * @param array  $claims Payload claims.
	 * @param string $private_key RSA private key.
	 * @return string JWT token.
	 */
	private function create_jwt( $claims, $private_key ) {
		$header = array(
			'alg' => 'RS256',
			'typ' => 'JWT',
		);

		$segments = array();
		$segments[] = $this->base64url_encode( wp_json_encode( $header ) );
		$segments[] = $this->base64url_encode( wp_json_encode( $claims ) );

		$signing_input = implode( '.', $segments );

		$signature = '';
		openssl_sign( $signing_input, $signature, $private_key, OPENSSL_ALGO_SHA256 );

		$segments[] = $this->base64url_encode( $signature );

		return implode( '.', $segments );
	}

	/**
	 * Base64 URL-safe encoding.
	 *
	 * @param string $data Data to encode.
	 * @return string Encoded string.
	 */
	private function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * Parse underperforming pages from GA response.
	 *
	 * @param array $response GA API response.
	 * @return array Parsed pages.
	 */
	private function parse_underperforming_pages( $response ) {
		$pages = array();

		if ( empty( $response['rows'] ) ) {
			return $pages;
		}

		foreach ( $response['rows'] as $row ) {
			$page_path   = $row['dimensionValues'][0]['value'] ?? '';
			$page_title  = $row['dimensionValues'][1]['value'] ?? '';
			$page_views  = (int) ( $row['metricValues'][0]['value'] ?? 0 );
			$bounce_rate = (float) ( $row['metricValues'][1]['value'] ?? 0 );
			$avg_session = (float) ( $row['metricValues'][2]['value'] ?? 0 );

			// Identify underperformers using configurable thresholds
			$min_sessions = (int) ( $this->options['reopt_min_sessions'] ?? 100 );
			$max_bounce = ( (int) ( $this->options['reopt_max_bounce_rate'] ?? 70 ) ) / 100;
			if ( $page_views > $min_sessions && ( $bounce_rate > $max_bounce || $avg_session < 30 ) ) {
				$pages[] = array(
					'path'              => $page_path,
					'title'             => $page_title,
					'page_views'        => $page_views,
					'bounce_rate'       => $bounce_rate,
					'avg_session_duration' => $avg_session,
					'post_id'           => $this->get_post_id_from_path( $page_path ),
				);
			}
		}

		return $pages;
	}

	/**
	 * Parse high-value pages from GA response.
	 *
	 * @param array $response GA API response.
	 * @return array Parsed pages.
	 */
	private function parse_high_value_pages( $response ) {
		$pages = array();

		if ( empty( $response['rows'] ) ) {
			return $pages;
		}

		foreach ( $response['rows'] as $row ) {
			$page_path       = $row['dimensionValues'][0]['value'] ?? '';
			$page_title      = $row['dimensionValues'][1]['value'] ?? '';
			$page_views      = (int) ( $row['metricValues'][0]['value'] ?? 0 );
			$avg_session     = (float) ( $row['metricValues'][1]['value'] ?? 0 );
			$engagement_rate = (float) ( $row['metricValues'][2]['value'] ?? 0 );

			$pages[] = array(
				'path'              => $page_path,
				'title'             => $page_title,
				'page_views'        => $page_views,
				'avg_session_duration' => $avg_session,
				'engagement_rate'   => $engagement_rate,
				'post_id'           => $this->get_post_id_from_path( $page_path ),
			);
		}

		return $pages;
	}

	/**
	 * Parse keyword opportunities from Search Console response.
	 *
	 * @param array $response Search Console API response.
	 * @return array Parsed keywords.
	 */
	private function parse_keyword_opportunities( $response ) {
		$keywords = array();

		if ( empty( $response['rows'] ) ) {
			return $keywords;
		}

		foreach ( $response['rows'] as $row ) {
			$query    = $row['keys'][0] ?? '';
			$page     = $row['keys'][1] ?? '';
			$clicks   = $row['clicks'] ?? 0;
			$impressions = $row['impressions'] ?? 0;
			$position = $row['position'] ?? 0;

			// Find keywords ranking on page 2-3 (positions 11-30) with decent impressions
			if ( $position >= 11 && $position <= 30 && $impressions > 50 ) {
				$keywords[] = array(
					'keyword'     => $query,
					'page'        => $page,
					'position'    => $position,
					'clicks'      => $clicks,
					'impressions' => $impressions,
					'ctr'         => $impressions > 0 ? $clicks / $impressions : 0,
					'post_id'     => $this->get_post_id_from_path( $page ),
				);
			}
		}

		// Sort by impressions (highest opportunity)
		usort( $keywords, function ( $a, $b ) {
			return $b['impressions'] - $a['impressions'];
		} );

		return array_slice( $keywords, 0, 20 ); // Top 20 opportunities
	}

	/**
	 * Get WordPress post ID from URL path.
	 *
	 * @param string $path URL path.
	 * @return int|null Post ID or null.
	 */
	private function get_post_id_from_path( $path ) {
		$url     = trailingslashit( get_site_url() ) . ltrim( $path, '/' );
		$post_id = url_to_postid( $url );

		return $post_id ? $post_id : null;
	}

	/**
	 * Check if Search Console is configured.
	 *
	 * @return bool
	 */
	private function is_search_console_configured() {
		// Search Console uses the same credentials as GA
		$site_url = $this->options['gsc_site_url'] ?? '';
		return ! empty( $site_url ) && $this->is_configured();
	}
}

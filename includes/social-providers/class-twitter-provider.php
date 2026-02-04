<?php
/**
 * X (Twitter) Social Provider
 *
 * Handles posting content to X (formerly Twitter) using OAuth 1.0a.
 * Supports Twitter API v2.
 *
 * @package Autonomous_Content_Bot
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/interface-social-provider.php';

/**
 * Class ACB_Twitter_Provider
 *
 * Implementation of X (Twitter) social posting.
 */
class ACB_Twitter_Provider implements ACB_Social_Provider {
	/**
	 * API credentials.
	 *
	 * @var array
	 */
	private $credentials = array(
		'api_key'        => '',
		'api_secret'     => '',
		'access_token'   => '',
		'access_secret'  => '',
		'bearer_token'   => '', // Optional: for API v2
	);

	/**
	 * API endpoint.
	 *
	 * @var string
	 */
	private $api_endpoint = 'https://api.twitter.com/2/tweets';

	/**
	 * Character limit for tweets.
	 *
	 * @var int
	 */
	private $character_limit = 280;

	/**
	 * Get provider ID.
	 *
	 * @return string
	 */
	public function get_provider_id() {
		return 'twitter';
	}

	/**
	 * Get display name.
	 *
	 * @return string
	 */
	public function get_display_name() {
		return 'X (Twitter)';
	}

	/**
	 * Set credentials.
	 *
	 * @param array $credentials Authentication credentials.
	 */
	public function set_credentials( array $credentials ) {
		$this->credentials = array_merge( $this->credentials, $credentials );
	}

	/**
	 * Check if configured.
	 *
	 * @return bool
	 */
	public function is_configured() {
		// OAuth 1.0a requires all four credentials
		return ! empty( $this->credentials['api_key'] ) &&
		       ! empty( $this->credentials['api_secret'] ) &&
		       ! empty( $this->credentials['access_token'] ) &&
		       ! empty( $this->credentials['access_secret'] );
	}

	/**
	 * Post to Twitter.
	 *
	 * @param string $text    Tweet text.
	 * @param array  $options Additional options.
	 * @return array Response array.
	 */
	public function post( $text, $options = array() ) {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'error'   => 'Twitter provider is not properly configured.',
			);
		}

		// Truncate text if needed
		if ( strlen( $text ) > $this->character_limit ) {
			$text = substr( $text, 0, $this->character_limit - 3 ) . '...';
		}

		// Prepare request body
		$body = array(
			'text' => $text,
		);

		// Add media if provided
		if ( ! empty( $options['media_ids'] ) ) {
			$body['media'] = array(
				'media_ids' => (array) $options['media_ids'],
			);
		}

		// Make OAuth 1.0a signed request
		$response = $this->make_oauth_request(
			$this->api_endpoint,
			'POST',
			$body
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body_data   = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code !== 201 ) {
			$error_message = 'Failed to post tweet';
			if ( ! empty( $body_data['errors'][0]['message'] ) ) {
				$error_message = $body_data['errors'][0]['message'];
			} elseif ( ! empty( $body_data['detail'] ) ) {
				$error_message = $body_data['detail'];
			}

			return array(
				'success' => false,
				'error'   => $error_message,
			);
		}

		// Extract tweet ID and URL
		$tweet_id  = $body_data['data']['id'] ?? '';
		$tweet_url = '';

		if ( $tweet_id ) {
			// Get username for URL construction (make an authenticated user request)
			$username  = $this->get_authenticated_username();
			$tweet_url = $username ? "https://twitter.com/{$username}/status/{$tweet_id}" : '';
		}

		return array(
			'success' => true,
			'post_id' => $tweet_id,
			'url'     => $tweet_url,
		);
	}

	/**
	 * Test connection.
	 *
	 * @return array Test result.
	 */
	public function test_connection() {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'message' => 'Missing required credentials.',
			);
		}

		// Use GET /2/users/me to verify credentials
		$response = $this->make_oauth_request(
			'https://api.twitter.com/2/users/me',
			'GET'
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => 'Connection failed: ' . $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		if ( $status_code === 200 ) {
			$body_data = json_decode( wp_remote_retrieve_body( $response ), true );
			$username  = $body_data['data']['username'] ?? 'Unknown';

			return array(
				'success' => true,
				'message' => "Connected successfully as @{$username}",
			);
		}

		return array(
			'success' => false,
			'message' => 'Authentication failed. Please check your credentials.',
		);
	}

	/**
	 * Get character limit.
	 *
	 * @return int
	 */
	public function get_character_limit() {
		return $this->character_limit;
	}

	/**
	 * Get credential fields.
	 *
	 * @return array
	 */
	public function get_credential_fields() {
		return array(
			'api_key'        => array(
				'label'       => 'API Key',
				'type'        => 'text',
				'description' => 'Your Twitter App API Key (Consumer Key)',
				'required'    => true,
			),
			'api_secret'     => array(
				'label'       => 'API Secret',
				'type'        => 'password',
				'description' => 'Your Twitter App API Secret (Consumer Secret)',
				'required'    => true,
			),
			'access_token'   => array(
				'label'       => 'Access Token',
				'type'        => 'text',
				'description' => 'Your Twitter App Access Token',
				'required'    => true,
			),
			'access_secret'  => array(
				'label'       => 'Access Token Secret',
				'type'        => 'password',
				'description' => 'Your Twitter App Access Token Secret',
				'required'    => true,
			),
		);
	}

	/**
	 * Make an OAuth 1.0a signed request.
	 *
	 * @param string $url    API endpoint URL.
	 * @param string $method HTTP method (GET, POST, etc.).
	 * @param array  $data   Request data.
	 * @return array|WP_Error Response or error.
	 */
	private function make_oauth_request( $url, $method = 'GET', $data = array() ) {
		// OAuth 1.0a parameters
		$oauth_params = array(
			'oauth_consumer_key'     => $this->credentials['api_key'],
			'oauth_nonce'            => md5( microtime() . wp_rand() ),
			'oauth_signature_method' => 'HMAC-SHA1',
			'oauth_timestamp'        => time(),
			'oauth_token'            => $this->credentials['access_token'],
			'oauth_version'          => '1.0',
		);

		// Generate signature
		$oauth_params['oauth_signature'] = $this->generate_signature(
			$method,
			$url,
			$oauth_params,
			array() // For POST, body is sent as JSON, not in signature
		);

		// Build Authorization header
		$auth_header = 'OAuth ' . implode(
			', ',
			array_map(
				function ( $key, $value ) {
					return rawurlencode( $key ) . '="' . rawurlencode( $value ) . '"';
				},
				array_keys( $oauth_params ),
				$oauth_params
			)
		);

		// Prepare request arguments
		$args = array(
			'method'  => $method,
			'headers' => array(
				'Authorization' => $auth_header,
				'Content-Type'  => 'application/json',
			),
			'timeout' => 30,
		);

		if ( $method === 'POST' && ! empty( $data ) ) {
			$args['body'] = wp_json_encode( $data );
		}

		return wp_remote_request( $url, $args );
	}

	/**
	 * Generate OAuth 1.0a signature.
	 *
	 * @param string $method      HTTP method.
	 * @param string $url         API endpoint URL.
	 * @param array  $oauth_params OAuth parameters.
	 * @param array  $request_params Request parameters.
	 * @return string Signature.
	 */
	private function generate_signature( $method, $url, $oauth_params, $request_params = array() ) {
		// Combine and sort parameters
		$params = array_merge( $oauth_params, $request_params );
		ksort( $params );

		// Build parameter string
		$param_string = implode(
			'&',
			array_map(
				function ( $key, $value ) {
					return rawurlencode( $key ) . '=' . rawurlencode( $value );
				},
				array_keys( $params ),
				$params
			)
		);

		// Build signature base string
		$base_string = strtoupper( $method ) . '&' .
		               rawurlencode( $url ) . '&' .
		               rawurlencode( $param_string );

		// Build signing key
		$signing_key = rawurlencode( $this->credentials['api_secret'] ) . '&' .
		               rawurlencode( $this->credentials['access_secret'] );

		// Generate signature
		return base64_encode( hash_hmac( 'sha1', $base_string, $signing_key, true ) );
	}

	/**
	 * Get the authenticated user's username.
	 *
	 * @return string|false Username or false on failure.
	 */
	private function get_authenticated_username() {
		$response = $this->make_oauth_request(
			'https://api.twitter.com/2/users/me',
			'GET'
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		if ( $status_code !== 200 ) {
			return false;
		}

		$body_data = json_decode( wp_remote_retrieve_body( $response ), true );
		return $body_data['data']['username'] ?? false;
	}
}

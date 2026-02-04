<?php
/**
 * LinkedIn Social Provider
 *
 * Handles posting content to LinkedIn using OAuth 2.0.
 * Supports LinkedIn API v2.
 *
 * @package Autonomous_Content_Bot
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/interface-social-provider.php';

/**
 * Class ACB_LinkedIn_Provider
 *
 * Implementation of LinkedIn social posting.
 */
class ACB_LinkedIn_Provider implements ACB_Social_Provider {
	/**
	 * API credentials.
	 *
	 * @var array
	 */
	private $credentials = array(
		'access_token' => '',
		'person_urn'   => '', // LinkedIn person URN (urn:li:person:XXXXX)
	);

	/**
	 * API endpoint for posts.
	 *
	 * @var string
	 */
	private $api_endpoint = 'https://api.linkedin.com/v2/ugcPosts';

	/**
	 * Character limit for LinkedIn posts.
	 *
	 * @var int
	 */
	private $character_limit = 3000;

	/**
	 * Get provider ID.
	 *
	 * @return string
	 */
	public function get_provider_id() {
		return 'linkedin';
	}

	/**
	 * Get display name.
	 *
	 * @return string
	 */
	public function get_display_name() {
		return 'LinkedIn';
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
		return ! empty( $this->credentials['access_token'] ) &&
		       ! empty( $this->credentials['person_urn'] );
	}

	/**
	 * Post to LinkedIn.
	 *
	 * @param string $text    Post text.
	 * @param array  $options Additional options.
	 * @return array Response array.
	 */
	public function post( $text, $options = array() ) {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'error'   => 'LinkedIn provider is not properly configured.',
			);
		}

		// Truncate text if needed
		if ( strlen( $text ) > $this->character_limit ) {
			$text = substr( $text, 0, $this->character_limit - 3 ) . '...';
		}

		// Build post data
		$post_data = array(
			'author'         => $this->credentials['person_urn'],
			'lifecycleState' => 'PUBLISHED',
			'specificContent' => array(
				'com.linkedin.ugc.ShareContent' => array(
					'shareCommentary' => array(
						'text' => $text,
					),
					'shareMediaCategory' => 'NONE',
				),
			),
			'visibility' => array(
				'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
			),
		);

		// Add link if provided
		if ( ! empty( $options['link_url'] ) ) {
			$post_data['specificContent']['com.linkedin.ugc.ShareContent']['shareMediaCategory'] = 'ARTICLE';
			$post_data['specificContent']['com.linkedin.ugc.ShareContent']['media'] = array(
				array(
					'status'      => 'READY',
					'originalUrl' => $options['link_url'],
				),
			);
		}

		// Make request
		$response = wp_remote_post(
			$this->api_endpoint,
			array(
				'headers' => array(
					'Authorization'         => 'Bearer ' . $this->credentials['access_token'],
					'Content-Type'          => 'application/json',
					'X-Restli-Protocol-Version' => '2.0.0',
				),
				'body'    => wp_json_encode( $post_data ),
				'timeout' => 30,
			)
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
			$error_message = 'Failed to post to LinkedIn';
			if ( ! empty( $body_data['message'] ) ) {
				$error_message = $body_data['message'];
			}

			return array(
				'success' => false,
				'error'   => $error_message,
			);
		}

		// Extract post ID from response header
		$post_id  = '';
		$post_url = '';
		$headers  = wp_remote_retrieve_headers( $response );

		if ( ! empty( $headers['x-restli-id'] ) ) {
			$post_id = $headers['x-restli-id'];
			// LinkedIn post URLs follow pattern: https://www.linkedin.com/feed/update/{urn}
			$post_url = 'https://www.linkedin.com/feed/update/' . $post_id;
		}

		return array(
			'success' => true,
			'post_id' => $post_id,
			'url'     => $post_url,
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

		// Use GET /v2/me to verify credentials
		$response = wp_remote_get(
			'https://api.linkedin.com/v2/me',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->credentials['access_token'],
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => 'Connection failed: ' . $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		if ( $status_code === 200 ) {
			$body_data  = json_decode( wp_remote_retrieve_body( $response ), true );
			$first_name = $body_data['localizedFirstName'] ?? '';
			$last_name  = $body_data['localizedLastName'] ?? '';
			$name       = trim( $first_name . ' ' . $last_name );

			return array(
				'success' => true,
				'message' => 'Connected successfully' . ( $name ? " as {$name}" : '' ),
			);
		}

		return array(
			'success' => false,
			'message' => 'Authentication failed. Please check your access token.',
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
			'access_token' => array(
				'label'       => 'Access Token',
				'type'        => 'password',
				'description' => 'Your LinkedIn OAuth 2.0 Access Token (requires w_member_social scope)',
				'required'    => true,
			),
			'person_urn'   => array(
				'label'       => 'Person URN',
				'type'        => 'text',
				'description' => 'Your LinkedIn Person URN (e.g., urn:li:person:ABC123). Get this from the /v2/me endpoint.',
				'required'    => true,
			),
		);
	}

	/**
	 * Helper method to get Person URN from access token.
	 *
	 * Can be called to auto-populate the person_urn field.
	 *
	 * @param string $access_token Access token.
	 * @return string|false Person URN or false on failure.
	 */
	public static function get_person_urn( $access_token ) {
		$response = wp_remote_get(
			'https://api.linkedin.com/v2/me',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $access_token,
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		if ( $status_code !== 200 ) {
			return false;
		}

		$body_data = json_decode( wp_remote_retrieve_body( $response ), true );
		return $body_data['id'] ?? false;
	}
}

<?php
/**
 * Instagram Social Provider
 *
 * Posts to Instagram Business accounts via Meta Graph API.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/interface-social-provider.php';

class ACB_Instagram_Provider implements ACB_Social_Provider {
	public const GRAPH_API_VERSION = 'v23.0';

	private $credentials = array(
		'ig_business_id'    => '',
		'page_access_token' => '',
	);

	public function get_provider_id() {
		return 'instagram';
	}

	public function get_display_name() {
		return 'Instagram';
	}

	public function set_credentials( array $credentials ) {
		$this->credentials = array_merge( $this->credentials, $credentials );
	}

	public function is_configured() {
		return ! empty( $this->credentials['ig_business_id'] ) && ! empty( $this->credentials['page_access_token'] );
	}

	public function post( $text, $options = array() ) {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'error'   => 'Instagram provider is not properly configured.',
			);
		}

		$image_url = $options['image_url'] ?? '';
		if ( empty( $image_url ) ) {
			return array(
				'success' => false,
				'error'   => 'Instagram requires an image. Add a featured image or site icon.',
			);
		}

		$ig_user_id = $this->credentials['ig_business_id'];
		$access_token = $this->credentials['page_access_token'];

		$caption = $text;
		if ( strlen( $caption ) > $this->get_character_limit() ) {
			$caption = substr( $caption, 0, $this->get_character_limit() - 3 ) . '...';
		}

		// Step 1: Create media container
		$create_url = 'https://graph.facebook.com/' . self::GRAPH_API_VERSION . "/{$ig_user_id}/media";
		$create_response = wp_remote_post( $create_url, array(
			'timeout' => 20,
			'body'    => array(
				'image_url'    => $image_url,
				'caption'      => $caption,
				'access_token' => $access_token,
			),
		) );

		if ( is_wp_error( $create_response ) ) {
			return array(
				'success' => false,
				'error'   => $create_response->get_error_message(),
			);
		}

		$create_body = json_decode( wp_remote_retrieve_body( $create_response ), true );
		$creation_id = $create_body['id'] ?? '';
		if ( empty( $creation_id ) ) {
			$error_message = $create_body['error']['message'] ?? 'Failed to create Instagram media container.';
			return array(
				'success' => false,
				'error'   => $error_message,
			);
		}

		// Step 2: Publish media
		$publish_url = 'https://graph.facebook.com/' . self::GRAPH_API_VERSION . "/{$ig_user_id}/media_publish";
		$publish_response = wp_remote_post( $publish_url, array(
			'timeout' => 20,
			'body'    => array(
				'creation_id' => $creation_id,
				'access_token' => $access_token,
			),
		) );

		if ( is_wp_error( $publish_response ) ) {
			return array(
				'success' => false,
				'error'   => $publish_response->get_error_message(),
			);
		}

		$publish_body = json_decode( wp_remote_retrieve_body( $publish_response ), true );
		$post_id = $publish_body['id'] ?? '';
		if ( empty( $post_id ) ) {
			$error_message = $publish_body['error']['message'] ?? 'Failed to publish Instagram media.';
			return array(
				'success' => false,
				'error'   => $error_message,
			);
		}

		return array(
			'success' => true,
			'post_id' => $post_id,
			'url'     => '',
		);
	}

	public function test_connection() {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'message' => 'Missing required credentials.',
			);
		}

		$ig_user_id = $this->credentials['ig_business_id'];
		$access_token = $this->credentials['page_access_token'];
		$url = 'https://graph.facebook.com/' . self::GRAPH_API_VERSION . "/{$ig_user_id}?fields=username&access_token=" . rawurlencode( $access_token );
		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => 'Connection failed: ' . $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		if ( $status_code !== 200 ) {
			return array(
				'success' => false,
				'message' => 'Connection failed. Check your Instagram Business ID and token.',
			);
		}

		return array(
			'success' => true,
			'message' => 'Instagram connection successful.',
		);
	}

	public function get_character_limit() {
		return 2200;
	}

	public function get_credential_fields() {
		return array(
			'ig_business_id' => array(
				'label'       => 'Instagram Business ID',
				'type'        => 'text',
				'description' => 'Instagram Business Account ID linked to your Facebook Page.',
				'required'    => true,
			),
			'page_access_token' => array(
				'label'       => 'Facebook Page Access Token',
				'type'        => 'password',
				'description' => 'Long-lived Page Access Token.',
				'required'    => true,
			),
		);
	}
}

<?php
/**
 * Facebook Social Provider
 *
 * Posts to Facebook Pages via Meta Graph API.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/interface-social-provider.php';

class ACB_Facebook_Provider implements ACB_Social_Provider {
	public const GRAPH_API_VERSION = 'v23.0';

	private $credentials = array(
		'page_id'           => '',
		'page_access_token' => '',
	);

	public function get_provider_id() {
		return 'facebook';
	}

	public function get_display_name() {
		return 'Facebook';
	}

	public function set_credentials( array $credentials ) {
		$this->credentials = array_merge( $this->credentials, $credentials );
	}

	public function is_configured() {
		return ! empty( $this->credentials['page_id'] ) && ! empty( $this->credentials['page_access_token'] );
	}

	public function post( $text, $options = array() ) {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'error'   => 'Facebook provider is not properly configured.',
			);
		}

		$page_id = $this->credentials['page_id'];
		$access_token = $this->credentials['page_access_token'];
		$image_url = $options['image_url'] ?? '';

		$endpoint = $image_url ? "/{$page_id}/photos" : "/{$page_id}/feed";
		$url = 'https://graph.facebook.com/' . self::GRAPH_API_VERSION . $endpoint;

		$body = array(
			'access_token' => $access_token,
			'message'      => $text,
		);

		if ( ! empty( $options['link_url'] ) ) {
			$body['link'] = $options['link_url'];
		}

		if ( $image_url ) {
			$body['url'] = $image_url;
		}

		$response = wp_remote_post( $url, array(
			'timeout' => 20,
			'body'    => $body,
		) );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body_data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code < 200 || $status_code >= 300 ) {
			$error_message = $body_data['error']['message'] ?? 'Failed to post to Facebook.';
			return array(
				'success' => false,
				'error'   => $error_message,
			);
		}

		$post_id = $body_data['id'] ?? '';
		$post_url = $post_id ? "https://facebook.com/{$post_id}" : '';

		return array(
			'success' => true,
			'post_id' => $post_id,
			'url'     => $post_url,
		);
	}

	public function test_connection() {
		if ( ! $this->is_configured() ) {
			return array(
				'success' => false,
				'message' => 'Missing required credentials.',
			);
		}

		$url = 'https://graph.facebook.com/' . self::GRAPH_API_VERSION . '/me?access_token=' . rawurlencode( $this->credentials['page_access_token'] );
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
				'message' => 'Connection failed. Check your Page Access Token.',
			);
		}

		return array(
			'success' => true,
			'message' => 'Facebook connection successful.',
		);
	}

	public function get_character_limit() {
		return 63206;
	}

	public function get_credential_fields() {
		return array(
			'page_id' => array(
				'label'       => 'Facebook Page ID',
				'type'        => 'text',
				'description' => 'Your Facebook Page ID.',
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

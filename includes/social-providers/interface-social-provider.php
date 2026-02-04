<?php
/**
 * Social Media Provider Interface
 *
 * Defines the contract that all social media providers must implement.
 * This ensures consistent behavior across different social platforms.
 *
 * @package Autonomous_Content_Bot
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface ACB_Social_Provider
 *
 * Contract for all social media provider implementations.
 */
interface ACB_Social_Provider {
	/**
	 * Get the unique identifier for this provider.
	 *
	 * @return string Provider ID (e.g., 'twitter', 'linkedin').
	 */
	public function get_provider_id();

	/**
	 * Get the human-readable display name.
	 *
	 * @return string Display name (e.g., 'X (Twitter)', 'LinkedIn').
	 */
	public function get_display_name();

	/**
	 * Set authentication credentials.
	 *
	 * @param array $credentials Associative array of credentials.
	 * @return void
	 */
	public function set_credentials( array $credentials );

	/**
	 * Check if the provider is properly configured.
	 *
	 * @return bool True if all required credentials are set.
	 */
	public function is_configured();

	/**
	 * Post content to the social platform.
	 *
	 * @param string $text    The text content to post.
	 * @param array  $options Optional. Additional options like media URLs, scheduling.
	 * @return array {
	 *     Response array.
	 *
	 *     @type bool   $success Whether the post was successful.
	 *     @type string $post_id The ID of the created post (if successful).
	 *     @type string $url     The URL to the post (if available).
	 *     @type string $error   Error message (if failed).
	 * }
	 */
	public function post( $text, $options = array() );

	/**
	 * Test the connection to the social platform.
	 *
	 * @return array {
	 *     Test result.
	 *
	 *     @type bool   $success Whether the connection test passed.
	 *     @type string $message Result message.
	 * }
	 */
	public function test_connection();

	/**
	 * Get the maximum character limit for posts.
	 *
	 * @return int Maximum characters allowed.
	 */
	public function get_character_limit();

	/**
	 * Get the required credential fields for this provider.
	 *
	 * @return array Array of credential field definitions.
	 * [
	 *     'field_name' => [
	 *         'label' => 'Field Label',
	 *         'type' => 'text|password|textarea',
	 *         'description' => 'Field description',
	 *         'required' => true|false,
	 *     ]
	 * ]
	 */
	public function get_credential_fields();
}

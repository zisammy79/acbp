<?php
/**
 * LLM Provider Interface
 *
 * Defines the contract for all LLM provider implementations.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Interface ACB_LLM_Provider
 *
 * All LLM provider implementations must implement this interface.
 */
interface ACB_LLM_Provider {

    /**
     * Get the provider identifier
     *
     * @return string Provider name (e.g., 'openai', 'anthropic', 'google')
     */
    public function get_provider_id();

    /**
     * Get the display name for admin UI
     *
     * @return string Human-readable provider name
     */
    public function get_display_name();

    /**
     * Set the API key for this provider
     *
     * @param string $api_key The API key
     * @return void
     */
    public function set_api_key( string $api_key );

    /**
     * Check if the provider is properly configured
     *
     * @return bool True if API key is set and valid format
     */
    public function is_configured();

    /**
     * Make a chat completion request
     *
     * @param string $system_prompt System prompt/instructions
     * @param string $user_prompt   User message
     * @param string $model         Model ID to use
     * @param array  $params        Additional parameters (temperature, max_tokens, etc.)
     * @return array Response array with 'content', 'model', 'usage', 'finish_reason'
     * @throws ACB_Retryable_Exception On retryable errors (rate limits, server errors)
     * @throws Exception On non-retryable errors (auth, bad request)
     */
    public function chat_completion(
        string $system_prompt,
        string $user_prompt,
        string $model,
        array $params = array()
    );

    /**
     * Get available models for this provider
     *
     * @return array Associative array of model_id => display_name
     */
    public function get_available_models();

    /**
     * Get recommended power models (high quality, more expensive)
     *
     * @return array Associative array of model_id => display_name
     */
    public function get_power_models();

    /**
     * Get recommended speed models (fast, cheaper)
     *
     * @return array Associative array of model_id => display_name
     */
    public function get_speed_models();

    /**
     * Get the default power model ID
     *
     * @return string Model ID
     */
    public function get_default_power_model();

    /**
     * Get the default speed model ID
     *
     * @return string Model ID
     */
    public function get_default_speed_model();

    /**
     * Test the connection to this provider
     *
     * @return array Result with 'success' and 'message' keys
     */
    public function test_connection();

    /**
     * Live-fetch the models actually available to the configured API
     * key from the provider's real /models endpoint (ACBP-JOURNEY1
     * issue 2: replaces the static catalog with what the account can
     * really use, when the provider supports listing and the fetch
     * succeeds).
     *
     * @return array array( 'success' => bool, 'models' => array<string,string>, 'error' => string|null )
     */
    public function fetch_available_models();
}

<?php
/**
 * Anthropic LLM Provider
 *
 * Implementation for Anthropic's Claude models.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Anthropic_Client
 *
 * Handles API communication with Anthropic.
 */
class ACB_Anthropic_Client extends ACB_Base_LLM_Provider {

    /**
     * API base URL
     *
     * @var string
     */
    private $api_url = 'https://api.anthropic.com/v1/messages';

    /**
     * API version
     *
     * @var string
     */
    private $api_version = '2023-06-01';

    /**
     * Get provider identifier
     *
     * @return string
     */
    public function get_provider_id() {
        return 'anthropic';
    }

    /**
     * Get display name
     *
     * @return string
     */
    public function get_display_name() {
        return 'Anthropic (Claude)';
    }

    /**
     * Get power models
     *
     * @return array
     */
    public function get_power_models() {
        return array(
            'claude-opus-4-20250514'     => 'Claude Opus 4 (Most Capable)',
            'claude-sonnet-4-20250514'   => 'Claude Sonnet 4 (Recommended)',
            'claude-3-opus-20240229'     => 'Claude 3 Opus',
            'claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet',
        );
    }

    /**
     * Get speed models
     *
     * @return array
     */
    public function get_speed_models() {
        return array(
            'claude-3-5-haiku-20241022' => 'Claude 3.5 Haiku (Recommended)',
            'claude-3-haiku-20240307'   => 'Claude 3 Haiku',
        );
    }

    /**
     * Get default power model
     *
     * @return string
     */
    public function get_default_power_model() {
        return 'claude-sonnet-4-20250514';
    }

    /**
     * Get default speed model
     *
     * @return string
     */
    public function get_default_speed_model() {
        return 'claude-3-5-haiku-20241022';
    }

    /**
     * Make a chat completion request
     *
     * @param string $system_prompt System prompt
     * @param string $user_prompt   User prompt
     * @param string $model         Model ID
     * @param array  $params        Additional parameters
     * @return array
     * @throws Exception
     */
    public function chat_completion(
        string $system_prompt,
        string $user_prompt,
        string $model,
        array $params = array()
    ) {

        $headers = array(
            'x-api-key'         => $this->api_key,
            'anthropic-version' => $this->api_version,
            'Content-Type'      => 'application/json',
        );

        $body = array(
            'model'      => $model,
            'system'     => $system_prompt,
            'messages'   => array(
                array(
                    'role'    => 'user',
                    'content' => $user_prompt,
                ),
            ),
            'max_tokens' => $params['max_tokens'] ?? 4096,
        );

        // Anthropic temperature is optional
        if ( isset( $params['temperature'] ) ) {
            $body['temperature'] = $params['temperature'];
        }

        $response = $this->make_request( $this->api_url, $headers, $body );

        if ( empty( $response['content'][0]['text'] ) ) {
            throw new Exception( 'Invalid response from Anthropic: missing content' );
        }

        return array(
            'content'       => $response['content'][0]['text'],
            'model'         => $response['model'] ?? $model,
            'usage'         => $this->normalize_usage( $response['usage'] ?? array() ),
            'finish_reason' => $response['stop_reason'] ?? 'unknown',
        );
    }

    /**
     * Extract error message from Anthropic response
     *
     * @param array|null $data        Response data
     * @param int        $status_code HTTP status
     * @return string
     */
    protected function extract_error_message( array $data, int $status_code ) {
        // Anthropic error format
        if ( ! empty( $data['error']['message'] ) ) {
            return sprintf( 'Anthropic Error (%d): %s', $status_code, $data['error']['message'] );
        }

        // Type-based error
        if ( ! empty( $data['error']['type'] ) ) {
            return sprintf( 'Anthropic Error (%d): %s', $status_code, $data['error']['type'] );
        }

        return parent::extract_error_message( $data, $status_code );
    }
}

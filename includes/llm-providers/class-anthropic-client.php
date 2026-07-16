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
     * ACBP-JOURNEY1 issue 1: the connection-test probe (test_connection()
     * in the base provider) always calls chat_completion() with
     * get_default_speed_model(), and the wizard's/settings' "Test"
     * button surfaces whatever that call returns. A default model ID
     * naming an Anthropic snapshot that has since been retired 404s the
     * probe with a confusing generic-looking error. claude-sonnet-4-5-*
     * / claude-haiku-4-5-* are added as the current generation and made
     * the new defaults below; the prior generation (Opus 4 / Sonnet 4 /
     * 3.5 Sonnet / 3 Opus / 3.5 Haiku / 3 Haiku) is kept, unchanged, so
     * existing installs with an already-selected power/speed model in
     * `acb_settings` keep working exactly as before (this list only
     * changes what a *new* selection defaults to). Real-key
     * confirmation against Anthropic's live catalog is reserved to the
     * operator (see BUILD_REPORT.md) — no real provider key is available
     * to this remediation.
     *
     * @return array
     */
    public function get_power_models() {
        return array(
            'claude-opus-4-1-20250805'   => 'Claude Opus 4.1 (Most Capable)',
            'claude-sonnet-4-5-20250929' => 'Claude Sonnet 4.5 (Recommended)',
            'claude-opus-4-20250514'     => 'Claude Opus 4',
            'claude-sonnet-4-20250514'   => 'Claude Sonnet 4',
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
            'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5 (Recommended)',
            'claude-3-5-haiku-20241022' => 'Claude 3.5 Haiku',
            'claude-3-haiku-20240307'   => 'Claude 3 Haiku',
        );
    }

    /**
     * Get default power model
     *
     * @return string
     */
    public function get_default_power_model() {
        return 'claude-sonnet-4-5-20250929';
    }

    /**
     * Get default speed model
     *
     * @return string
     */
    public function get_default_speed_model() {
        return 'claude-haiku-4-5-20251001';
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

    /**
     * Live-fetch models from Anthropic's real /v1/models endpoint
     * (ACBP-JOURNEY1 issue 2). Response shape:
     * { "data": [ { "id": "claude-...", "display_name": "Claude ...", "type": "model" }, ... ], "has_more": bool }
     *
     * @return array array( 'success' => bool, 'models' => array<string,string>, 'error' => string|null )
     */
    public function fetch_available_models() {
        if ( ! $this->is_configured() ) {
            return array(
                'success' => false,
                'models'  => array(),
                'error'   => sprintf( '%s API key not configured.', $this->get_display_name() ),
            );
        }

        $headers = array(
            'x-api-key'         => $this->api_key,
            'anthropic-version' => $this->api_version,
        );

        try {
            $response = $this->make_get_request( 'https://api.anthropic.com/v1/models?limit=100', $headers );
        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'models'  => array(),
                'error'   => sprintf( '%s model listing failed: %s', $this->get_display_name(), $e->getMessage() ),
            );
        }

        $models = array();
        foreach ( (array) ( $response['data'] ?? array() ) as $entry ) {
            $id = $entry['id'] ?? '';
            if ( $id === '' ) {
                continue;
            }
            $models[ $id ] = $entry['display_name'] ?? $id;
        }

        if ( empty( $models ) ) {
            return array(
                'success' => false,
                'models'  => array(),
                'error'   => sprintf( '%s returned an empty model list.', $this->get_display_name() ),
            );
        }

        return array( 'success' => true, 'models' => $models, 'error' => null );
    }
}

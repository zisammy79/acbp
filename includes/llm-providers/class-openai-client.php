<?php
/**
 * OpenAI LLM Provider
 *
 * Implementation for OpenAI's GPT models.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_OpenAI_Client
 *
 * Handles API communication with OpenAI.
 */
class ACB_OpenAI_Client extends ACB_Base_LLM_Provider {

    /**
     * API base URL
     *
     * @var string
     */
    private $api_url = 'https://api.openai.com/v1/chat/completions';

    /**
     * Get provider identifier
     *
     * @return string
     */
    public function get_provider_id() {
        return 'openai';
    }

    /**
     * Get display name
     *
     * @return string
     */
    public function get_display_name() {
        return 'OpenAI';
    }

    /**
     * Get power models
     *
     * ACBP-JOURNEY1 issue 1: this catalog is now the single source of
     * truth (get_configured_providers_with_models() in the onboarding
     * wizard previously carried its own hardcoded second copy that had
     * already drifted from this one in both directions — this list
     * merges both, keeping every previously-offered entry so an
     * already-selected model ID in `acb_settings` still round-trips).
     *
     * @return array
     */
    public function get_power_models() {
        return array(
            'gpt-4.1'       => 'GPT-4.1 (Recommended)',
            'gpt-4o'        => 'GPT-4o',
            'o3'            => 'o3 (Reasoning)',
            'o4-mini'       => 'o4-mini (Reasoning)',
            'o1'            => 'o1 (Reasoning)',
            'o1-mini'       => 'o1-mini (Reasoning)',
            'gpt-4-turbo'   => 'GPT-4 Turbo',
            'gpt-4'         => 'GPT-4',
        );
    }

    /**
     * Get speed models
     *
     * @return array
     */
    public function get_speed_models() {
        return array(
            'gpt-4.1-mini'  => 'GPT-4.1 Mini (Recommended)',
            'gpt-4.1-nano'  => 'GPT-4.1 Nano',
            'gpt-4o-mini'   => 'GPT-4o Mini',
            'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
        );
    }

    /**
     * Get default power model
     *
     * @return string
     */
    public function get_default_power_model() {
        return 'gpt-4.1';
    }

    /**
     * Get default speed model
     *
     * @return string
     */
    public function get_default_speed_model() {
        return 'gpt-4.1-mini';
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
            'Authorization' => 'Bearer ' . $this->api_key,
            'Content-Type'  => 'application/json',
        );

        $body = array(
            'model'       => $model,
            'messages'    => array(
                array(
                    'role'    => 'system',
                    'content' => $system_prompt,
                ),
                array(
                    'role'    => 'user',
                    'content' => $user_prompt,
                ),
            ),
            'temperature' => $params['temperature'] ?? 0.7,
            'max_tokens'  => $params['max_tokens'] ?? 4096,
        );

        // Handle o1 models which don't support system messages the same way
        if ( strpos( $model, 'o1' ) === 0 ) {
            $body['messages'] = array(
                array(
                    'role'    => 'user',
                    'content' => $system_prompt . "\n\n" . $user_prompt,
                ),
            );
            // o1 models don't support temperature
            unset( $body['temperature'] );
        }

        $response = $this->make_request( $this->api_url, $headers, $body );

        if ( empty( $response['choices'][0]['message']['content'] ) ) {
            throw new Exception( 'Invalid response from OpenAI: missing content' );
        }

        return array(
            'content'       => $response['choices'][0]['message']['content'],
            'model'         => $response['model'] ?? $model,
            'usage'         => $this->normalize_usage( $response['usage'] ?? array() ),
            'finish_reason' => $response['choices'][0]['finish_reason'] ?? 'unknown',
        );
    }

    /**
     * Live-fetch models from OpenAI's real /v1/models endpoint
     * (ACBP-JOURNEY1 issue 2). Response shape:
     * { "object": "list", "data": [ { "id": "gpt-4o", "object": "model", ... }, ... ] }
     * OpenAI's /v1/models lists every model on the account, including
     * non-chat models (embeddings, tts, whisper, dall-e, moderation,
     * realtime/audio, ...) that this provider's chat_completion() could
     * never use; only chat-capable-looking IDs are kept.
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
            'Authorization' => 'Bearer ' . $this->api_key,
        );

        try {
            $response = $this->make_get_request( 'https://api.openai.com/v1/models', $headers );
        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'models'  => array(),
                'error'   => sprintf( '%s model listing failed: %s', $this->get_display_name(), $e->getMessage() ),
            );
        }

        $exclude_substrings = array( 'audio', 'realtime', 'transcribe', 'tts', 'embedding', 'moderation', 'dall-e', 'whisper', 'image', 'search' );
        $models = array();
        foreach ( (array) ( $response['data'] ?? array() ) as $entry ) {
            $id = $entry['id'] ?? '';
            if ( $id === '' || ! preg_match( '/^(gpt-|o[0-9])/i', $id ) ) {
                continue;
            }
            $id_lower = strtolower( $id );
            $excluded = false;
            foreach ( $exclude_substrings as $needle ) {
                if ( strpos( $id_lower, $needle ) !== false ) {
                    $excluded = true;
                    break;
                }
            }
            if ( $excluded ) {
                continue;
            }
            $models[ $id ] = $id;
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

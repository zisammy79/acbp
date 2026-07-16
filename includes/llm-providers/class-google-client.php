<?php
/**
 * Google AI LLM Provider
 *
 * Implementation for Google's Gemini models.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Google_Client
 *
 * Handles API communication with Google AI.
 */
class ACB_Google_Client extends ACB_Base_LLM_Provider {

    /**
     * API base URL template
     *
     * @var string
     */
    private $api_url_template = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s';

    /**
     * Get provider identifier
     *
     * @return string
     */
    public function get_provider_id() {
        return 'google';
    }

    /**
     * Get display name
     *
     * @return string
     */
    public function get_display_name() {
        return 'Google AI (Gemini)';
    }

    /**
     * Get power models
     *
     * @return array
     */
    public function get_power_models() {
        return array(
            'gemini-2.5-pro'        => 'Gemini 2.5 Pro (Recommended)',
            'gemini-2.0-pro'        => 'Gemini 2.0 Pro',
            'gemini-1.5-pro'        => 'Gemini 1.5 Pro',
            'gemini-1.5-pro-latest' => 'Gemini 1.5 Pro (Latest)',
        );
    }

    /**
     * Get speed models
     *
     * ACBP-JOURNEY1 issue 1: the connection-test probe uses
     * get_default_speed_model(); gemini-2.5-flash is added as the
     * current generation and made the new default (kept ahead of the
     * 2.0/1.5 entries, which remain as documented fallback choices for
     * existing installs). Real-key confirmation against Google's live
     * catalog is reserved to the operator — see BUILD_REPORT.md.
     *
     * @return array
     */
    public function get_speed_models() {
        return array(
            'gemini-2.5-flash'      => 'Gemini 2.5 Flash (Recommended)',
            'gemini-2.5-flash-lite' => 'Gemini 2.5 Flash Lite',
            'gemini-2.0-flash'      => 'Gemini 2.0 Flash',
            'gemini-2.0-flash-lite' => 'Gemini 2.0 Flash Lite',
            'gemini-1.5-flash'      => 'Gemini 1.5 Flash',
        );
    }

    /**
     * Get default power model
     *
     * @return string
     */
    public function get_default_power_model() {
        return 'gemini-2.5-pro';
    }

    /**
     * Get default speed model
     *
     * @return string
     */
    public function get_default_speed_model() {
        return 'gemini-2.5-flash';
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

        $url = sprintf( $this->api_url_template, $model, $this->api_key );

        $headers = array(
            'Content-Type' => 'application/json',
        );

        $body = array(
            'contents' => array(
                array(
                    'role'  => 'user',
                    'parts' => array(
                        array( 'text' => $user_prompt ),
                    ),
                ),
            ),
            'systemInstruction' => array(
                'parts' => array(
                    array( 'text' => $system_prompt ),
                ),
            ),
            'generationConfig' => array(
                'temperature'     => $params['temperature'] ?? 0.7,
                'maxOutputTokens' => $params['max_tokens'] ?? 4096,
            ),
        );

        // Safety settings to allow most content
        $body['safetySettings'] = array(
            array(
                'category'  => 'HARM_CATEGORY_HARASSMENT',
                'threshold' => 'BLOCK_ONLY_HIGH',
            ),
            array(
                'category'  => 'HARM_CATEGORY_HATE_SPEECH',
                'threshold' => 'BLOCK_ONLY_HIGH',
            ),
            array(
                'category'  => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                'threshold' => 'BLOCK_ONLY_HIGH',
            ),
            array(
                'category'  => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                'threshold' => 'BLOCK_ONLY_HIGH',
            ),
        );

        $response = $this->make_request( $url, $headers, $body );

        if ( empty( $response['candidates'][0]['content']['parts'][0]['text'] ) ) {
            // Check for safety block
            if ( ! empty( $response['candidates'][0]['finishReason'] ) &&
                 $response['candidates'][0]['finishReason'] === 'SAFETY' ) {
                throw new Exception( 'Google AI blocked the response due to safety filters.' );
            }
            throw new Exception( 'Invalid response from Google AI: missing content' );
        }

        return array(
            'content'       => $response['candidates'][0]['content']['parts'][0]['text'],
            'model'         => $model,
            'usage'         => $this->normalize_google_usage( $response['usageMetadata'] ?? array() ),
            'finish_reason' => $response['candidates'][0]['finishReason'] ?? 'unknown',
        );
    }

    /**
     * Generate image using Google Gemini (Imagen)
     *
     * @param string $prompt Image generation prompt
     * @param array  $params Additional parameters (e.g., size, number of images)
     * @return array Array with 'url' and 'filepath'
     * @throws Exception On API failure
     */
    public function generate_image( string $prompt, array $params = array() ) {
        if ( empty( $this->api_key ) ) {
            throw new Exception( 'Google AI API key not configured for image generation.' );
        }

        // Use a specific Imagen model for generation
        $model = $params['model'] ?? 'gemini-2.0-flash-exp-image-generation'; // Example Imagen model

        $url = sprintf( $this->api_url_template, $model, $this->api_key );

        $headers = array(
            'Content-Type'  => 'application/json',
            'x-goog-api-key' => $this->api_key,
        );

        $body = array(
            'contents' => array(
                array(
                    'role'  => 'user',
                    'parts' => array(
                        array( 'text' => $prompt ),
                    ),
                ),
            ),
            'generationConfig' => array(
                'responseMimeType' => 'image/png', // Request image as PNG
            ),
            // You might add more image-specific parameters here from $params
            // e.g., 'imageConfig' with 'aspectRatio', 'size', 'numberOfImages' if supported
        );

        $response = wp_remote_post( $url, array(
            'headers' => $headers,
            'body'    => wp_json_encode( $body ),
            'timeout' => $this->timeout,
        ) );

        $status_code = wp_remote_retrieve_response_code( $response );
        $body_content = wp_remote_retrieve_body( $response );
        $data = json_decode( $body_content, true );

        if ( is_wp_error( $response ) ) {
            throw new Exception( 'Network error during Gemini image generation: ' . $response->get_error_message() );
        }

        if ( $status_code !== 200 ) {
            $error_message = $this->extract_error_message( $data, $status_code );
            throw new Exception( 'Gemini image generation failed: ' . $error_message );
        }

        if ( empty( $data['candidates'][0]['content']['parts'][0]['inlineData']['data'] ) ) {
            throw new Exception( 'Invalid response from Google AI: missing image data.' );
        }

        $base64_image = $data['candidates'][0]['content']['parts'][0]['inlineData']['data'];

        // Save the image
        $upload_dir = wp_upload_dir();
        $filename = 'acb-gemini-image-' . uniqid() . '.png';
        $filepath = $upload_dir['path'] . '/' . $filename;

        $decoded_image = base64_decode( $base64_image );
        if ( $decoded_image === false ) {
            throw new Exception( 'Failed to decode base64 image data from Gemini.' );
        }

        if ( file_put_contents( $filepath, $decoded_image ) === false ) {
            throw new Exception( 'Failed to save Gemini image to file system.' );
        }

        return array(
            'url'      => $upload_dir['url'] . '/' . $filename,
            'filepath' => $filepath,
            'source'   => 'gemini',
        );
    }

    /**
     * Normalize Google's usage metadata format
     *
     * @param array $usage Raw usage metadata
     * @return array Normalized usage
     */
    private function normalize_google_usage( array $usage ) {
        return array(
            'prompt_tokens'     => $usage['promptTokenCount'] ?? 0,
            'completion_tokens' => $usage['candidatesTokenCount'] ?? 0,
            'total_tokens'      => $usage['totalTokenCount'] ?? (
                ( $usage['promptTokenCount'] ?? 0 ) + ( $usage['candidatesTokenCount'] ?? 0 )
            ),
        );
    }

    /**
     * Extract error message from Google response
     *
     * @param array|null $data        Response data
     * @param int        $status_code HTTP status
     * @return string
     */
    protected function extract_error_message( array $data, int $status_code ) {
        // Google error format
        if ( ! empty( $data['error']['message'] ) ) {
            return sprintf( 'Google AI Error (%d): %s', $status_code, $data['error']['message'] );
        }

        // Check for safety block in error format
        if ( ! empty( $data['promptFeedback']['blockReason'] ) ) {
            return sprintf(
                'Google AI Error (%d): Prompt blocked - %s',
                $status_code,
                $data['promptFeedback']['blockReason']
            );
        }

        return parent::extract_error_message( $data, $status_code );
    }

    /**
     * Live-fetch models from Google's real /v1beta/models endpoint
     * (ACBP-JOURNEY1 issue 2). Response shape:
     * { "models": [ { "name": "models/gemini-2.5-pro", "displayName": "Gemini 2.5 Pro", "supportedGenerationMethods": [...] }, ... ] }
     * Only models that support 'generateContent' (the method this
     * provider actually uses -- see chat_completion() above) are
     * included, and the leading "models/" prefix is stripped so the IDs
     * are directly usable as the %s in $this->api_url_template.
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

        $url = 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=200&key=' . rawurlencode( $this->api_key );

        try {
            $response = $this->make_get_request( $url, array() );
        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'models'  => array(),
                'error'   => sprintf( '%s model listing failed: %s', $this->get_display_name(), $e->getMessage() ),
            );
        }

        $models = array();
        foreach ( (array) ( $response['models'] ?? array() ) as $entry ) {
            $name = $entry['name'] ?? '';
            if ( $name === '' ) {
                continue;
            }
            $methods = (array) ( $entry['supportedGenerationMethods'] ?? array() );
            if ( ! empty( $methods ) && ! in_array( 'generateContent', $methods, true ) ) {
                continue;
            }
            $id = ( strpos( $name, 'models/' ) === 0 ) ? substr( $name, strlen( 'models/' ) ) : $name;
            $models[ $id ] = $entry['displayName'] ?? $id;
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

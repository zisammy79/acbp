<?php
/**
 * Base LLM Provider Class
 *
 * Abstract base class with common functionality for all LLM providers.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Abstract class ACB_Base_LLM_Provider
 *
 * Provides common functionality for LLM provider implementations.
 */
abstract class ACB_Base_LLM_Provider implements ACB_LLM_Provider {

    /**
     * API key for authentication
     *
     * @var string
     */
    protected $api_key = '';

    /**
     * Request timeout in seconds
     *
     * @var int
     */
    protected $timeout = 120;

    /**
     * HTTP status codes that should trigger a retry
     *
     * @var array
     */
    protected static $retryable_codes = array( 429, 500, 502, 503, 504 );

    /**
     * Set the API key
     *
     * @param string $api_key The API key
     */
    public function set_api_key( string $api_key ) {
        $this->api_key = $api_key;
    }

    /**
     * Check if provider is configured
     *
     * @return bool
     */
    public function is_configured() {
        return ! empty( $this->api_key );
    }

    /**
     * Get all available models (power + speed)
     *
     * @return array
     */
    public function get_available_models() {
        return array_merge(
            $this->get_power_models(),
            $this->get_speed_models()
        );
    }

    /**
     * Test the connection
     *
     * @return array
     */
    public function test_connection() {
        if ( ! $this->is_configured() ) {
            return array(
                'success' => false,
                'message' => sprintf( '%s API key not configured.', $this->get_display_name() ),
            );
        }

        try {
            $response = $this->chat_completion(
                'You are a helpful assistant.',
                'Say "Hello" and nothing else.',
                $this->get_default_speed_model(),
                array(
                    'max_tokens'  => 10,
                    'temperature' => 0,
                )
            );

            return array(
                'success' => true,
                'message' => sprintf(
                    'Successfully connected to %s using %s model.',
                    $this->get_display_name(),
                    $response['model'] ?? $this->get_default_speed_model()
                ),
            );

        } catch ( Exception $e ) {
            return array(
                'success' => false,
                'message' => sprintf( '%s connection failed: %s', $this->get_display_name(), $e->getMessage() ),
            );
        }
    }

    /**
     * Make HTTP POST request
     *
     * @param string $url     API endpoint URL
     * @param array  $headers HTTP headers
     * @param array  $body    Request body
     * @return array Decoded response body
     * @throws ACB_Retryable_Exception On retryable errors
     * @throws Exception On non-retryable errors
     */
    protected function make_request( string $url, array $headers, array $body ) {
        $response = wp_remote_post( $url, array(
            'headers' => $headers,
            'body'    => wp_json_encode( $body ),
            'timeout' => $this->timeout,
        ) );

        return $this->handle_response( $response );
    }

    /**
     * Make HTTP GET request (ACBP-JOURNEY1 issue 2: used by
     * fetch_available_models() to call the provider's real /models
     * listing endpoint).
     *
     * @param string $url     API endpoint URL
     * @param array  $headers HTTP headers
     * @return array Decoded response body
     * @throws ACB_Retryable_Exception On retryable errors
     * @throws Exception On non-retryable errors
     */
    protected function make_get_request( string $url, array $headers ) {
        $response = wp_remote_get( $url, array(
            'headers' => $headers,
            'timeout' => $this->timeout,
        ) );

        return $this->handle_response( $response );
    }

    /**
     * Live-fetch the models actually available to the configured API
     * key from the provider's real /models endpoint (ACBP-JOURNEY1
     * issue 2). Default: not supported by this provider; overridden by
     * each concrete provider that has a real listing endpoint.
     *
     * @return array array( 'success' => bool, 'models' => array<string,string> id => display_name, 'error' => string|null )
     */
    public function fetch_available_models() {
        return array(
            'success' => false,
            'models'  => array(),
            'error'   => sprintf( '%s does not support live model listing.', $this->get_display_name() ),
        );
    }

    /**
     * Handle HTTP response
     *
     * @param array|WP_Error $response HTTP response
     * @return array Decoded response body
     * @throws ACB_Retryable_Exception On retryable errors
     * @throws Exception On non-retryable errors
     */
    protected function handle_response( $response ) {
        if ( is_wp_error( $response ) ) {
            // Network errors are retryable
            throw new ACB_Retryable_Exception(
                'Network error: ' . $response->get_error_message()
            );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( $status_code >= 200 && $status_code < 300 ) {
            return $data;
        }

        // Extract error message
        $error_message = $this->extract_error_message( $data, $status_code );

        // Check if retryable
        if ( in_array( $status_code, self::$retryable_codes, true ) ) {
            throw new ACB_Retryable_Exception( $error_message );
        }

        throw new Exception( $error_message );
    }

    /**
     * Extract error message from response
     *
     * @param array|null $data        Decoded response body
     * @param int        $status_code HTTP status code
     * @return string Error message
     */
    protected function extract_error_message( array $data, int $status_code ) {
        // Common error message locations
        if ( ! empty( $data['error']['message'] ) ) {
            return sprintf( 'API Error (%d): %s', $status_code, $data['error']['message'] );
        }

        if ( ! empty( $data['message'] ) ) {
            return sprintf( 'API Error (%d): %s', $status_code, $data['message'] );
        }

        return sprintf( 'HTTP Error %d', $status_code );
    }

    /**
     * Normalize token usage data to common format
     *
     * @param array $usage Raw usage data from provider
     * @return array Normalized usage with prompt_tokens, completion_tokens, total_tokens
     */
    protected function normalize_usage( array $usage ) {
        return array(
            'prompt_tokens'     => $usage['prompt_tokens'] ?? $usage['input_tokens'] ?? $usage['promptTokenCount'] ?? 0,
            'completion_tokens' => $usage['completion_tokens'] ?? $usage['output_tokens'] ?? $usage['candidatesTokenCount'] ?? 0,
            'total_tokens'      => $usage['total_tokens'] ?? $usage['totalTokenCount'] ?? (
                ( $usage['prompt_tokens'] ?? $usage['input_tokens'] ?? 0 ) +
                ( $usage['completion_tokens'] ?? $usage['output_tokens'] ?? 0 )
            ),
        );
    }
}

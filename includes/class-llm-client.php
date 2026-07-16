<?php
/**
 * LLM Client Class
 *
 * Factory and facade for LLM provider implementations.
 * Uses the Strategy pattern to support multiple providers.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_LLM_Client
 *
 * Factory class that manages LLM provider strategies and provides
 * a unified interface for making API calls with retry logic.
 */
class ACB_LLM_Client {

    /**
     * Plugin options
     *
     * @var array
     */
    private $options;

    /**
     * Current model type (power/speed)
     *
     * @var string
     */
    private $current_model_type = 'speed';

    /**
     * Registered provider instances
     *
     * @var array<string, ACB_LLM_Provider>
     */
    private $providers = array();

    /**
     * Current active provider
     *
     * @var ACB_LLM_Provider|null
     */
    private $current_provider = null;

    /**
     * Maximum retry attempts
     *
     * @var int
     */
    const MAX_RETRIES = 3;

    /**
     * Retry delays in seconds (exponential backoff)
     *
     * @var array
     */
    const RETRY_DELAYS = array( 1, 3, 5 );

    /**
     * Constructor
     *
     * @param array $options Plugin options
     */
    public function __construct( array $options ) {
        $this->options = $options;
        $this->register_providers();
        $this->initialize_provider();
    }

    /**
     * Register all available providers
     */
    private function register_providers() {
        // Register OpenAI provider. decrypt_or_plaintext() handles both
        // the versioned ciphertext written by sanitize_settings() (ACBP-
        // SEC1 AC-S1) and a raw plaintext key passed in directly (e.g. the
        // onboarding wizard's connection-test path, which never went
        // through storage) — either way this yields the usable key.
        $openai = new ACB_OpenAI_Client();
        $openai_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['openai_api_key'] ?? '' );
        if ( ! empty( $openai_key ) ) {
            $openai->set_api_key( $openai_key );
        }
        $this->providers['openai'] = $openai;

        // Register Anthropic provider
        $anthropic = new ACB_Anthropic_Client();
        $anthropic_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['anthropic_api_key'] ?? '' );
        if ( ! empty( $anthropic_key ) ) {
            $anthropic->set_api_key( $anthropic_key );
        }
        $this->providers['anthropic'] = $anthropic;

        // Register Google provider
        $google = new ACB_Google_Client();
        $google_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['google_api_key'] ?? '' );
        if ( ! empty( $google_key ) ) {
            $google->set_api_key( $google_key );
        }
        $this->providers['google'] = $google;
    }

    /**
     * Initialize the current provider based on settings
     */
    private function initialize_provider() {
        $provider_id = $this->options['llm_provider'] ?? 'openai';

        if ( isset( $this->providers[ $provider_id ] ) ) {
            $this->current_provider = $this->providers[ $provider_id ];
        } else {
            // Fallback to first configured provider
            foreach ( $this->providers as $provider ) {
                if ( $provider->is_configured() ) {
                    $this->current_provider = $provider;
                    break;
                }
            }
        }
    }

    /**
     * Get a specific provider by ID
     *
     * @param string $provider_id Provider identifier
     * @return ACB_LLM_Provider|null
     */
    public function get_provider( string $provider_id ) {
        return $this->providers[ $provider_id ] ?? null;
    }

    /**
     * Get all registered providers
     *
     * @return array<string, ACB_LLM_Provider>
     */
    public function get_all_providers() {
        return $this->providers;
    }

    /**
     * Get all configured (ready to use) providers
     *
     * @return array<string, ACB_LLM_Provider>
     */
    public function get_configured_providers() {
        return array_filter( $this->providers, function( $provider ) {
            return $provider->is_configured();
        } );
    }

    /**
     * Set the current provider
     *
     * @param string $provider_id Provider identifier
     * @return bool True if provider was set successfully
     */
    public function set_provider( string $provider_id ) {
        if ( isset( $this->providers[ $provider_id ] ) && $this->providers[ $provider_id ]->is_configured() ) {
            $this->current_provider = $this->providers[ $provider_id ];
            return true;
        }
        return false;
    }

    /**
     * Set the model type to use for subsequent calls
     *
     * @param string $type Model type: 'power' or 'speed'
     * @return $this
     */
    public function use_model( string $type ): self {
        if ( ! in_array( $type, array( 'power', 'speed' ), true ) ) {
            throw new InvalidArgumentException( 'Model type must be "power" or "speed"' );
        }
        $this->current_model_type = $type;
        return $this;
    }

    /**
     * Get the current provider
     *
     * @return string Provider ID
     */
    public function get_provider_id() {
        return $this->current_provider ? $this->current_provider->get_provider_id() : 'openai';
    }

    /**
     * Get the current model ID based on type
     *
     * @return string
     */
    public function get_current_model() {
        $key = $this->current_model_type . '_model';
        if ( ! empty( $this->options[ $key ] ) ) {
            return $this->options[ $key ];
        }

        // Use provider's default
        if ( $this->current_provider ) {
            return $this->current_model_type === 'power'
                ? $this->current_provider->get_default_power_model()
                : $this->current_provider->get_default_speed_model();
        }

        return '';
    }

    /**
     * Make an LLM API call with retry logic
     *
     * @param string $system_prompt System prompt/instructions
     * @param string $user_prompt   User message/prompt
     * @param array  $extra_params  Additional parameters (temperature, max_tokens, etc.)
     * @return array Response array with 'content' key
     * @throws Exception On API failure after all retries
     */
    public function call( string $system_prompt, string $user_prompt, array $extra_params = array() ) {
        if ( ! $this->current_provider || ! $this->current_provider->is_configured() ) {
            throw new Exception( 'No LLM provider configured. Please set up an API key in the plugin settings.' );
        }

        $model = $this->get_current_model();
        $last_error = null;

        for ( $attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++ ) {
            try {
                acb_log( 'debug', sprintf(
                    'LLM API call attempt %d/%d to %s using model %s',
                    $attempt,
                    self::MAX_RETRIES,
                    $this->current_provider->get_display_name(),
                    $model
                ) );

                $result = $this->current_provider->chat_completion(
                    $system_prompt,
                    $user_prompt,
                    $model,
                    $extra_params
                );

                acb_log( 'debug', 'LLM API call successful' );

                return $result;

            } catch ( ACB_Retryable_Exception $e ) {
                $last_error = $e;
                acb_log( 'warning', sprintf(
                    'LLM API call failed (attempt %d/%d): %s',
                    $attempt,
                    self::MAX_RETRIES,
                    $e->getMessage()
                ) );

                if ( $attempt < self::MAX_RETRIES ) {
                    $delay = self::RETRY_DELAYS[ $attempt - 1 ] ?? 5;
                    acb_log( 'debug', sprintf( 'Waiting %d seconds before retry...', $delay ) );
                    sleep( $delay );
                }

            } catch ( Exception $e ) {
                // Non-retryable error
                acb_log( 'error', 'LLM API call failed (non-retryable): ' . $e->getMessage() );
                throw $e;
            }
        }

        // All retries exhausted
        throw new Exception( sprintf(
            'LLM API call failed after %d attempts. Last error: %s',
            self::MAX_RETRIES,
            $last_error ? $last_error->getMessage() : 'Unknown error'
        ) );
    }

    /**
     * Make a conversation-style chat call.
     *
     * @param mixed $messages Array of messages with ['role' => 'system'|'user', 'content' => '...'] or a raw prompt string.
     * @param array $params   Extra API parameters.
     * @return string Chat response content.
     * @throws Exception On failure.
     */
    public function chat( $messages, $params = array() ) {
        if ( is_string( $messages ) ) {
            if ( is_string( $params ) ) {
                $messages = array(
                    array(
                        'role'    => 'system',
                        'content' => $messages,
                    ),
                    array(
                        'role'    => 'user',
                        'content' => $params,
                    ),
                );
                $params = array();
            } else {
                $messages = array(
                    array(
                        'role'    => 'user',
                        'content' => $messages,
                    ),
                );
            }
        } elseif ( ! is_array( $messages ) ) {
            throw new Exception( 'Invalid chat messages: expected string or array.' );
        }
        if ( ! is_array( $params ) ) {
            throw new Exception( 'Invalid chat params: expected array.' );
        }

        $system_chunks = array();
        $user_chunks   = array();

        foreach ( $messages as $message ) {
            if ( empty( $message['content'] ) ) {
                continue;
            }

            $role = strtolower( $message['role'] ?? 'user' );
            $content = trim( $message['content'] );

            if ( 'system' === $role ) {
                $system_chunks[] = $content;
                continue;
            }

            $user_chunks[] = $content;
        }

        $system_prompt = implode( "\n", array_filter( $system_chunks ) );
        $user_prompt = implode( "\n", array_filter( $user_chunks ) );

        if ( empty( $user_prompt ) ) {
            if ( empty( $system_prompt ) ) {
                throw new Exception( 'No prompt content provided for chat call.' );
            }

            $user_prompt = $system_prompt;
            $system_prompt = '';
        }

        $result = $this->call( $system_prompt, $user_prompt, $params );

        return $result['content'] ?? '';
    }

    /**
     * Test connection to the configured provider
     *
     * @return array Result array with 'success' and 'message' keys
     */
    public function test_connection() {
        if ( ! $this->current_provider ) {
            return array(
                'success' => false,
                'message' => 'No LLM provider configured.',
            );
        }

        // Use speed model for testing to minimize cost
        $this->use_model( 'speed' );

        return $this->current_provider->test_connection();
    }

    /**
     * Live-fetch the models actually available for $provider_id
     * (ACBP-JOURNEY1 issue 2). Convenience wrapper around
     * ACB_LLM_Provider::fetch_available_models() that also handles an
     * unknown/unregistered provider id gracefully.
     *
     * @param string $provider_id Provider identifier ('openai' | 'anthropic' | 'google')
     * @return array array( 'success' => bool, 'models' => array<string,string>, 'error' => string|null )
     */
    public function fetch_live_models( string $provider_id ) {
        $provider = $this->get_provider( $provider_id );
        if ( ! $provider ) {
            return array(
                'success' => false,
                'models'  => array(),
                'error'   => 'Unknown provider: ' . $provider_id,
            );
        }

        return $provider->fetch_available_models();
    }

    /**
     * Generate image using configured image provider
     *
     * @param string $prompt Image generation prompt
     * @param array  $params Additional parameters
     * @return array Array with 'url' key
     * @throws Exception On failure
     */
    public function generate_image( string $prompt, array $params = array() ) {
        $provider = $this->options['image_provider'] ?? 'openai';
        $api_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['image_api_key'] ?? '' );

        // Fall back to main OpenAI key if image key not set
        if ( empty( $api_key ) && $provider === 'openai' ) {
            $api_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['openai_api_key'] ?? '' );
        }

        if ( empty( $api_key ) ) {
            throw new Exception( 'Image API key not configured' );
        }

        $last_error = null;

        for ( $attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++ ) {
            try {
                acb_log( 'debug', sprintf( 'Image generation attempt %d/%d', $attempt, self::MAX_RETRIES ) );

                switch ( $provider ) {
                    case 'openai':
                        return $this->generate_image_openai( $api_key, $prompt, $params );
                    case 'stability':
                        return $this->generate_image_stability( $api_key, $prompt, $params );
                    case 'gemini':
                        return $this->generate_image_gemini( $api_key, $prompt, $params );
                    default:
                        throw new Exception( sprintf( 'Unsupported image provider: %s', $provider ) );
                }

            } catch ( ACB_Retryable_Exception $e ) {
                $last_error = $e;
                acb_log( 'warning', sprintf( 'Image generation failed (attempt %d): %s', $attempt, $e->getMessage() ) );

                if ( $attempt < self::MAX_RETRIES ) {
                    sleep( self::RETRY_DELAYS[ $attempt - 1 ] ?? 5 );
                }

            } catch ( Exception $e ) {
                throw $e; // Non-retryable
            }
        }

        throw new Exception( sprintf(
            'Image generation failed after %d attempts. Last error: %s',
            self::MAX_RETRIES,
            $last_error ? $last_error->getMessage() : 'Unknown'
        ) );
    }

    /**
     * Generate image using OpenAI DALL-E
     *
     * @param string $api_key API key
     * @param string $prompt  Image prompt
     * @param array  $params  Additional parameters
     * @return array
     */
    private function generate_image_openai( string $api_key, string $prompt, array $params ) {
        $url = 'https://api.openai.com/v1/images/generations';

        $model = $this->options['image_model'] ?? 'dall-e-3';

        $body = array(
            'model'  => $model,
            'prompt' => $prompt,
            'n'      => 1,
            'size'   => $params['size'] ?? '1024x1024',
        );

        if ( $model === 'dall-e-3' ) {
            $body['quality'] = $params['quality'] ?? 'standard';
        }

        $response = wp_remote_post( $url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 120,
        ) );

        $this->handle_image_response_errors( $response );

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( empty( $body['data'][0]['url'] ) ) {
            throw new Exception( 'Invalid response from DALL-E: missing image URL' );
        }

        return array(
            'url'            => $body['data'][0]['url'],
            'revised_prompt' => $body['data'][0]['revised_prompt'] ?? $prompt,
            'source'         => 'openai',
        );
    }

    /**
     * Generate image using Stability AI
     *
     * @param string $api_key API key
     * @param string $prompt  Image prompt
     * @param array  $params  Additional parameters
     * @return array
     */
    private function generate_image_stability( string $api_key, string $prompt, array $params ) {
        $url = 'https://api.stability.ai/v1/generation/stable-diffusion-xl-1024-v1-0/text-to-image';

        $body = array(
            'text_prompts' => array(
                array(
                    'text'   => $prompt,
                    'weight' => 1,
                ),
            ),
            'cfg_scale' => $params['cfg_scale'] ?? 7,
            'height'    => $params['height'] ?? 1024,
            'width'     => $params['width'] ?? 1024,
            'samples'   => 1,
            'steps'     => $params['steps'] ?? 30,
        );

        $response = wp_remote_post( $url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 120,
        ) );

        $this->handle_image_response_errors( $response );

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( empty( $body['artifacts'][0]['base64'] ) ) {
            throw new Exception( 'Invalid response from Stability AI: missing image data' );
        }

        // Stability returns base64, save it and return URL
        $upload_dir = wp_upload_dir();
        $filename = 'acb-image-' . uniqid() . '.png';
        $filepath = $upload_dir['path'] . '/' . $filename;

        $image_data = base64_decode( $body['artifacts'][0]['base64'] );
        file_put_contents( $filepath, $image_data );

        return array(
            'url'      => $upload_dir['url'] . '/' . $filename,
            'filepath' => $filepath,
            'source'   => 'stability',
        );
    }

    /**
     * Generate image using Google Gemini
     *
     * @param string $api_key API key
     * @param string $prompt  Image prompt
     * @param array  $params  Additional parameters
     * @return array
     */
    private function generate_image_gemini( string $api_key, string $prompt, array $params ) {
        // Find the Google client instance
        $google_client = $this->get_provider( 'google' );

        if ( ! $google_client || ! $google_client->is_configured() ) {
            throw new Exception( 'Google AI client not configured for image generation.' );
        }

        return $google_client->generate_image( $prompt, $params );
    }

    /**
     * Handle HTTP response errors for image generation
     *
     * @param array|WP_Error $response HTTP response
     * @throws ACB_Retryable_Exception On retryable errors
     * @throws Exception On non-retryable errors
     */
    private function handle_image_response_errors( $response ) {
        if ( is_wp_error( $response ) ) {
            throw new ACB_Retryable_Exception( 'Network error: ' . $response->get_error_message() );
        }

        $status_code = wp_remote_retrieve_response_code( $response );

        if ( $status_code >= 200 && $status_code < 300 ) {
            return;
        }

        $body = wp_remote_retrieve_body( $response );
        $error_data = json_decode( $body, true );
        $error_message = $error_data['error']['message'] ?? sprintf( 'HTTP Error %d', $status_code );

        if ( in_array( $status_code, array( 429, 500, 502, 503, 504 ), true ) ) {
            throw new ACB_Retryable_Exception( $error_message );
        }

        throw new Exception( $error_message );
    }

    /**
     * Get available models for a specific provider and type
     *
     * @param string $provider_id Provider identifier
     * @param string $type        Model type (power/speed)
     * @return array Model options
     */
    public static function get_models_for_provider( string $provider_id, string $type ) {
        // Create temporary instance to get models
        $providers = array(
            'openai'    => new ACB_OpenAI_Client(),
            'anthropic' => new ACB_Anthropic_Client(),
            'google'    => new ACB_Google_Client(),
        );

        if ( ! isset( $providers[ $provider_id ] ) ) {
            return array();
        }

        $provider = $providers[ $provider_id ];

        return $type === 'power'
            ? $provider->get_power_models()
            : $provider->get_speed_models();
    }
}

/**
 * Custom exception for retryable errors
 */
class ACB_Retryable_Exception extends Exception {}

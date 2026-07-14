<?php
/**
 * Image Generation Agent
 *
 * Generates images using AI image generation APIs with fallback to stock photos.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Image_Generation_Agent
 *
 * Calls image generation APIs to create images from prompts.
 * Supports multiple providers: OpenAI DALL-E, Stability AI, Google Gemini.
 * Falls back to Pexels/Unsplash for royalty-free images if generation fails.
 */
class ACB_Image_Generation_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Image_Generation_Agent';

    /**
     * Option name for tracking used images
     *
     * @var string
     */
    const USED_IMAGES_OPTION = 'acb_used_image_ids';

    /**
     * Get list of previously used image identifiers
     *
     * @return array Array of used image IDs/URLs
     */
    private function get_used_images(): array {
        return get_option( self::USED_IMAGES_OPTION, array() );
    }

    /**
     * Mark an image as used
     *
     * @param string $image_id Unique identifier for the image (URL, Pexels ID, Unsplash ID, etc.)
     * @param string $source   Image source (pexels, unsplash, gemini, openai, etc.)
     */
    private function mark_image_used( string $image_id, string $source ): void {
        $used_images = $this->get_used_images();

        // Create a unique key combining source and ID
        $key = $source . ':' . $image_id;

        // Add to used images with timestamp
        $used_images[ $key ] = array(
            'source'    => $source,
            'image_id'  => $image_id,
            'used_at'   => current_time( 'mysql' ),
        );

        // Keep only last 1000 entries to prevent option bloat
        if ( count( $used_images ) > 1000 ) {
            $used_images = array_slice( $used_images, -1000, 1000, true );
        }

        update_option( self::USED_IMAGES_OPTION, $used_images, false );
    }

    /**
     * Check if an image has been used before
     *
     * @param string $image_id Image identifier
     * @param string $source   Image source
     * @return bool True if image was previously used
     */
    private function is_image_used( string $image_id, string $source ): bool {
        $used_images = $this->get_used_images();
        $key = $source . ':' . $image_id;
        return isset( $used_images[ $key ] );
    }

    /**
     * Execute the image generation
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting image generation' );

        // Validate we have image prompts
        if ( empty( $state->image_prompts ) ) {
            $this->warning( 'No image prompts available, skipping image generation' );
            $state->status = 'images_skipped';
            return $state;
        }

        $state->image_urls = array();
        $errors = array();

        // Limit image prompts to configured images_per_post
        $images_per_post = (int) ( $this->options['images_per_post'] ?? 3 );
        $image_prompts = array_slice( $state->image_prompts, 0, $images_per_post );

        foreach ( $image_prompts as $index => $prompt_data ) {
            // Handle both old format (string) and new format (array with metadata)
            $prompt = is_array( $prompt_data ) ? $prompt_data['prompt'] : $prompt_data;
            $section_type = is_array( $prompt_data ) ? ( $prompt_data['section_type'] ?? 'body' ) : 'body';
            $position = is_array( $prompt_data ) ? ( $prompt_data['position'] ?? $index + 1 ) : $index + 1;

            $this->info( sprintf( 'Generating image %d/%d (section: %s)', $index + 1, count( $state->image_prompts ), $section_type ) );

            try {
                $result = $this->generate_image_with_fallback( $prompt, $state );
                $state->image_urls[] = array(
                    'url'            => $result['url'],
                    'prompt'         => $prompt,
                    'revised_prompt' => $result['revised_prompt'] ?? $prompt,
                    'placeholder'    => sprintf( 'PLACEHOLDER_IMAGE_%d', $position ),
                    'section_type'   => $section_type,
                    'source'         => $result['source'] ?? 'generated',
                    'attribution'    => $result['attribution'] ?? null,
                    'filepath'       => $result['filepath'] ?? null,
                );

                $this->debug( sprintf( 'Image generated from %s: %s', $result['source'] ?? 'unknown', $result['url'] ) );

            } catch ( Exception $e ) {
                $this->error( sprintf( 'Image generation failed completely: %s', $e->getMessage() ) );
                $errors[] = $e->getMessage();
                $state->add_warning( $this->name, sprintf( 'Failed to generate image %d: %s', $index + 1, $e->getMessage() ) );
            }
        }

        if ( empty( $state->image_urls ) && ! empty( $errors ) ) {
            $this->warning( 'All image generations failed' );
            $state->add_warning( $this->name, 'All image generations failed, article will have no images' );
        }

        $this->info( sprintf(
            'Image generation complete: %d/%d successful',
            count( $state->image_urls ),
            count( $image_prompts )
        ) );

        $state->status = 'images_generated';

        return $state;
    }

    /**
     * Generate image with fallback to stock photos
     *
     * @param string            $prompt Image prompt
     * @param ACB_Content_State $state  Content state for context
     * @return array Result with 'url' and 'source' keys
     * @throws Exception On complete failure
     */
    private function generate_image_with_fallback( string $prompt, ACB_Content_State $state ) {
        $prompt = $this->sanitize_prompt( $prompt );
        $prefer_stock = ! empty( $this->options['prefer_stock_photos'] );

        if ( $prefer_stock ) {
            // Try stock photos first, then fall back to AI generation
            try {
                $this->debug( 'Prioritizing open source stock photos' );
                return $this->get_stock_photo_fallback( $prompt, $state );
            } catch ( Exception $e ) {
                $this->warning( sprintf( 'Stock photo search failed: %s. Trying AI generation...', $e->getMessage() ) );
            }

            return $this->generate_image_ai( $prompt );
        }

        // Default: try AI generation first, then fall back to stock photos
        try {
            return $this->generate_image_ai( $prompt );
        } catch ( Exception $e ) {
            $this->warning( sprintf( 'Primary image generation failed: %s. Trying fallback...', $e->getMessage() ) );
        }

        return $this->get_stock_photo_fallback( $prompt, $state );
    }

    /**
     * Generate image using the configured AI provider
     *
     * @param string $prompt Sanitized image prompt
     * @return array Result with 'url' key
     * @throws Exception On failure
     */
    private function generate_image_ai( string $prompt ) {
        $image_provider = $this->options['image_provider'] ?? 'openai';
        $this->debug( sprintf( 'Attempting image generation with provider: %s', $image_provider ) );

        switch ( $image_provider ) {
            case 'gemini':
                return $this->generate_image_gemini( $prompt );
            case 'stability':
                $result = $this->llm_client->generate_image( $prompt, array(
                    'size' => '1024x1024',
                ) );
                // Track generated image to prevent reuse
                $image_id = $this->extract_image_id_from_result( $result, 'stability' );
                if ( $image_id ) {
                    $this->mark_image_used( $image_id, 'stability' );
                    $this->debug( sprintf( 'Marked Stability image as used: %s', $image_id ) );
                }
                $result['source'] = 'stability';
                return $result;
            case 'openai':
            default:
                $result = $this->llm_client->generate_image( $prompt, array(
                    'size'    => '1024x1024',
                    'quality' => 'standard',
                ) );
                // Track generated image to prevent reuse
                $image_id = $this->extract_image_id_from_result( $result, 'openai' );
                if ( $image_id ) {
                    $this->mark_image_used( $image_id, 'openai' );
                    $this->debug( sprintf( 'Marked OpenAI image as used: %s', $image_id ) );
                }
                $result['source'] = 'openai';
                return $result;
        }
    }

    /**
     * Extract unique image identifier from generation result
     *
     * @param array  $result   Generation result with url/filepath
     * @param string $provider Provider name
     * @return string|null Image identifier or null
     */
    private function extract_image_id_from_result( array $result, string $provider ): ?string {
        // Use filepath basename if available (most unique)
        if ( ! empty( $result['filepath'] ) ) {
            return basename( $result['filepath'] );
        }
        // Fall back to URL hash for uniqueness
        if ( ! empty( $result['url'] ) ) {
            return md5( $result['url'] );
        }
        // Generate unique ID as last resort
        return uniqid( $provider . '_', true );
    }

    /**
     * Generate image using Google Gemini Imagen API
     *
     * @param string $prompt Image prompt
     * @return array Result with 'url' key
     * @throws Exception On failure
     */
    private function generate_image_gemini( string $prompt ) {
        $api_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['google_api_key'] ?? '' );

        if ( empty( $api_key ) ) {
            throw new Exception( 'Google API key not configured for Gemini image generation' );
        }

        // Use Imagen 3 model for image generation
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/imagen-3.0-generate-002:predict?key=%s',
            $api_key
        );

        $body = array(
            'instances' => array(
                array( 'prompt' => $prompt ),
            ),
            'parameters' => array(
                'sampleCount'         => 1,
                'aspectRatio'         => '1:1',
                'personGeneration'    => 'DONT_ALLOW',
                'safetySetting'       => 'BLOCK_MEDIUM_AND_ABOVE',
            ),
        );

        $response = wp_remote_post( $url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
            ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 120,
        ) );

        if ( is_wp_error( $response ) ) {
            throw new Exception( 'Gemini API request failed: ' . $response->get_error_message() );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $response_body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $status_code !== 200 ) {
            $error_message = $response_body['error']['message'] ?? 'Unknown error';
            throw new Exception( sprintf( 'Gemini API error (%d): %s', $status_code, $error_message ) );
        }

        if ( empty( $response_body['predictions'][0]['bytesBase64Encoded'] ) ) {
            throw new Exception( 'Invalid response from Gemini: missing image data' );
        }

        // Save base64 image to file
        $upload_dir = wp_upload_dir();
        $unique_id = uniqid();
        $filename = 'acb-gemini-' . $unique_id . '.png';
        $filepath = $upload_dir['path'] . '/' . $filename;

        $image_data = base64_decode( $response_body['predictions'][0]['bytesBase64Encoded'] );
        file_put_contents( $filepath, $image_data );

        // Mark this generated image as used (using unique ID)
        $this->mark_image_used( $unique_id, 'gemini' );

        return array(
            'url'      => $upload_dir['url'] . '/' . $filename,
            'filepath' => $filepath,
            'source'   => 'gemini',
        );
    }

    /**
     * Get stock photo from Pexels or Unsplash as fallback
     *
     * @param string            $prompt Image prompt
     * @param ACB_Content_State $state  Content state for keywords
     * @return array Result with 'url', 'source', and 'attribution' keys
     * @throws Exception On failure
     */
    private function get_stock_photo_fallback( string $prompt, ACB_Content_State $state ) {
        // Extract search keywords from prompt
        $search_query = $this->extract_search_keywords( $prompt, $state );

        // Try Pexels first
        $pexels_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['pexels_api_key'] ?? '' );
        if ( ! empty( $pexels_key ) ) {
            try {
                $this->debug( 'Trying Pexels API fallback' );
                return $this->search_pexels( $search_query, $pexels_key );
            } catch ( Exception $e ) {
                $this->warning( sprintf( 'Pexels fallback failed: %s', $e->getMessage() ) );
            }
        }

        // Try Unsplash as second fallback
        $unsplash_key = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['unsplash_api_key'] ?? '' );
        if ( ! empty( $unsplash_key ) ) {
            try {
                $this->debug( 'Trying Unsplash API fallback' );
                return $this->search_unsplash( $search_query, $unsplash_key );
            } catch ( Exception $e ) {
                $this->warning( sprintf( 'Unsplash fallback failed: %s', $e->getMessage() ) );
            }
        }

        throw new Exception( 'All image generation methods failed. Configure Pexels or Unsplash API keys for fallback support.' );
    }

    /**
     * Extract search keywords from prompt and state
     *
     * @param string            $prompt Image prompt
     * @param ACB_Content_State $state  Content state
     * @return string Search query
     */
    private function extract_search_keywords( string $prompt, ACB_Content_State $state ) {
        // Remove common AI image prompt words
        $clean_prompt = preg_replace(
            '/\b(photorealistic|illustration|minimalist|aesthetic|digital art|style|mood|lighting|composition|warm|cool|tones?|colors?|background|foreground|detailed|high quality|professional|modern)\b/i',
            '',
            $prompt
        );

        // Get key nouns and concepts
        $words = preg_split( '/\s+/', $clean_prompt );
        $keywords = array();

        // Filter to meaningful words
        $stop_words = array( 'a', 'an', 'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by', 'from', 'as', 'is', 'was', 'are', 'were', 'been', 'be', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should', 'may', 'might', 'must', 'shall' );

        foreach ( $words as $word ) {
            $word = strtolower( trim( $word, '.,;:!?"\'()[]{}' ) );
            if ( strlen( $word ) > 3 && ! in_array( $word, $stop_words, true ) ) {
                $keywords[] = $word;
            }
        }

        // Add SEO keywords from state if available
        if ( ! empty( $state->seo_keywords ) ) {
            $keywords = array_merge( array_slice( $state->seo_keywords, 0, 3 ), $keywords );
        }

        // Take first 5 unique keywords
        $keywords = array_unique( $keywords );
        $keywords = array_slice( $keywords, 0, 5 );

        return implode( ' ', $keywords );
    }

    /**
     * Search Pexels for a stock photo
     *
     * @param string $query   Search query
     * @param string $api_key Pexels API key
     * @return array Result with 'url', 'source', and 'attribution' keys
     * @throws Exception On failure
     */
    private function search_pexels( string $query, string $api_key ) {
        $url = add_query_arg(
            array(
                'query'    => urlencode( $query ),
                'per_page' => 30, // Request more to have options after filtering used ones
                'size'     => 'large',
            ),
            'https://api.pexels.com/v1/search'
        );

        $response = wp_remote_get( $url, array(
            'headers' => array(
                'Authorization' => $api_key,
            ),
            'timeout' => 30,
        ) );

        if ( is_wp_error( $response ) ) {
            throw new Exception( 'Pexels API request failed: ' . $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( empty( $body['photos'] ) ) {
            throw new Exception( 'No photos found on Pexels for query: ' . $query );
        }

        // Filter out previously used images
        $available_photos = array_filter( $body['photos'], function( $photo ) {
            $photo_id = (string) $photo['id'];
            return ! $this->is_image_used( $photo_id, 'pexels' );
        } );

        if ( empty( $available_photos ) ) {
            $this->warning( 'All Pexels results were previously used, selecting from full results' );
            $available_photos = $body['photos'];
        }

        // Pick a random photo from available results
        $available_photos = array_values( $available_photos );
        $photo = $available_photos[ array_rand( $available_photos ) ];

        // Mark this image as used
        $this->mark_image_used( (string) $photo['id'], 'pexels' );
        $this->debug( sprintf( 'Using Pexels photo ID: %d (marked as used)', $photo['id'] ) );

        // Download the image to local storage
        $image_url = $photo['src']['large'] ?? $photo['src']['original'];
        $local_result = $this->download_stock_photo( $image_url, 'pexels' );

        return array(
            'url'         => $local_result['url'],
            'filepath'    => $local_result['filepath'],
            'source'      => 'pexels',
            'attribution' => sprintf(
                'Photo by <a href="%s" target="_blank" rel="noopener">%s</a> on <a href="https://www.pexels.com" target="_blank" rel="noopener">Pexels</a>',
                esc_url( $photo['photographer_url'] ),
                esc_html( $photo['photographer'] )
            ),
        );
    }

    /**
     * Search Unsplash for a stock photo
     *
     * @param string $query   Search query
     * @param string $api_key Unsplash API key
     * @return array Result with 'url', 'source', and 'attribution' keys
     * @throws Exception On failure
     */
    private function search_unsplash( string $query, string $api_key ) {
        $url = add_query_arg(
            array(
                'query'    => urlencode( $query ),
                'per_page' => 30, // Request more to have options after filtering used ones
            ),
            'https://api.unsplash.com/search/photos'
        );

        $response = wp_remote_get( $url, array(
            'headers' => array(
                'Authorization' => 'Client-ID ' . $api_key,
            ),
            'timeout' => 30,
        ) );

        if ( is_wp_error( $response ) ) {
            throw new Exception( 'Unsplash API request failed: ' . $response->get_error_message() );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( empty( $body['results'] ) ) {
            throw new Exception( 'No photos found on Unsplash for query: ' . $query );
        }

        // Filter out previously used images
        $available_photos = array_filter( $body['results'], function( $photo ) {
            return ! $this->is_image_used( $photo['id'], 'unsplash' );
        } );

        if ( empty( $available_photos ) ) {
            $this->warning( 'All Unsplash results were previously used, selecting from full results' );
            $available_photos = $body['results'];
        }

        // Pick a random photo from available results
        $available_photos = array_values( $available_photos );
        $photo = $available_photos[ array_rand( $available_photos ) ];

        // Mark this image as used
        $this->mark_image_used( $photo['id'], 'unsplash' );
        $this->debug( sprintf( 'Using Unsplash photo ID: %s (marked as used)', $photo['id'] ) );

        // Trigger download endpoint (required by Unsplash API guidelines)
        if ( ! empty( $photo['links']['download_location'] ) ) {
            wp_remote_get( $photo['links']['download_location'], array(
                'headers' => array(
                    'Authorization' => 'Client-ID ' . $api_key,
                ),
                'timeout' => 5,
            ) );
        }

        // Download the image to local storage
        $image_url = $photo['urls']['regular'] ?? $photo['urls']['full'];
        $local_result = $this->download_stock_photo( $image_url, 'unsplash' );

        return array(
            'url'         => $local_result['url'],
            'filepath'    => $local_result['filepath'],
            'source'      => 'unsplash',
            'attribution' => sprintf(
                'Photo by <a href="%s?utm_source=autonomous_content_bot&utm_medium=referral" target="_blank" rel="noopener">%s</a> on <a href="https://unsplash.com?utm_source=autonomous_content_bot&utm_medium=referral" target="_blank" rel="noopener">Unsplash</a>',
                esc_url( $photo['user']['links']['html'] ),
                esc_html( $photo['user']['name'] )
            ),
        );
    }

    /**
     * Download stock photo to local storage
     *
     * @param string $url    Image URL
     * @param string $source Source name (pexels/unsplash)
     * @return array Result with 'url' and 'filepath' keys
     * @throws Exception On failure
     */
    private function download_stock_photo( string $url, string $source ) {
        $tmp_file = download_url( $url, 60 );

        if ( is_wp_error( $tmp_file ) ) {
            throw new Exception( 'Failed to download stock photo: ' . $tmp_file->get_error_message() );
        }

        $upload_dir = wp_upload_dir();
        $filename = sprintf( 'acb-%s-%s.jpg', $source, uniqid() );
        $filepath = $upload_dir['path'] . '/' . $filename;

        if ( ! rename( $tmp_file, $filepath ) ) {
            @unlink( $tmp_file );
            throw new Exception( 'Failed to move downloaded image to uploads directory' );
        }

        return array(
            'url'      => $upload_dir['url'] . '/' . $filename,
            'filepath' => $filepath,
        );
    }

    /**
     * Sanitize prompt for image API
     *
     * @param string $prompt Raw prompt
     * @return string Sanitized prompt
     */
    private function sanitize_prompt( string $prompt ) {
        // Remove any potentially problematic content
        $prompt = trim( $prompt );

        // Limit length (DALL-E has a 4000 char limit, others vary)
        if ( strlen( $prompt ) > 1000 ) {
            $prompt = substr( $prompt, 0, 1000 );
            // Try to end at a sentence
            $last_period = strrpos( $prompt, '.' );
            if ( $last_period !== false && $last_period > 500 ) {
                $prompt = substr( $prompt, 0, $last_period + 1 );
            }
        }

        // Remove any control characters
        $prompt = preg_replace( '/[\x00-\x1F\x7F]/', '', $prompt );

        return $prompt;
    }
}

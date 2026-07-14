<?php
/**
 * Connector post read-back verification for delivery accounting.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Readback {

    /**
     * Fetch connector post content via customer site REST (read-only).
     *
     * @return array{post_id:int,post_status:string,content:string,featured_media:int,word_count:int}|WP_Error
     */
    public static function fetch_post( int $customer_id, int $post_id ) {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['site_url'] ) ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer site URL missing.' );
        }

        if ( $post_id <= 0 ) {
            return new WP_Error( 'acb_post_missing', 'Connector post ID missing.' );
        }

        $creds = self::resolve_auth_credentials( $customer_id );
        if ( ! is_wp_error( $creds ) ) {
            return self::fetch_post_authenticated( $customer_id, $post_id, $creds );
        }

        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/wp/v2/posts/' . $post_id;
        $response = wp_remote_get(
            $endpoint,
            array(
                'timeout' => 15,
                'headers' => array( 'Accept' => 'application/json' ),
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( $code === 401 || $code === 403 ) {
            return new WP_Error( 'acb_readback_auth_required', 'Connector read-back requires authenticated access for this post.', array( 'status' => $code ) );
        }

        if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
            return new WP_Error( 'acb_readback_failed', 'Connector read-back request failed.', array( 'status' => $code ) );
        }

        $content = (string) ( $data['content']['raw'] ?? $data['content']['rendered'] ?? '' );

        return array(
            'post_id'         => (int) ( $data['id'] ?? $post_id ),
            'post_status'     => (string) ( $data['status'] ?? '' ),
            'content'         => $content,
            'featured_media'  => (int) ( $data['featured_media'] ?? 0 ),
            'word_count'      => ACB_Article_Pipeline_Config::count_words_html( $content ),
            'content_hash'    => ACB_Article_Run::hash_content( $content ),
        );
    }

    /**
     * Verify a run against connector read-back and effective policy.
     *
     * @return array|WP_Error
     */
    public static function verify_run( array $run ) {
        $run_id      = (int) ( $run['id'] ?? 0 );
        $customer_id = (int) ( $run['customer_id'] ?? 0 );
        $post_id     = (int) ( $run['connector_post_id'] ?? 0 );
        $artifacts   = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $config      = $artifacts['effective_config']['values'] ?? array();
        $word_gate   = $artifacts['word_count_gate'] ?? array();

        if ( $post_id <= 0 ) {
            return new WP_Error( 'acb_readback_missing_post', 'Connector post ID is not set on article run.' );
        }

        if ( empty( $run['content_hash'] ) && empty( $run['readback_hash'] ) ) {
            return new WP_Error( 'acb_readback_missing_hash', 'Final content hash is missing on article run.' );
        }

        $fetch = self::fetch_post( $customer_id, $post_id );
        if ( is_wp_error( $fetch ) ) {
            return $fetch;
        }

        $allowed_states = array( 'draft', 'pending', 'publish', 'future', 'private' );
        $required_state = (string) ( $config['delivery_requires_publish_or_approved_state'] ?? 'approved_draft' );
        $post_status    = (string) $fetch['post_status'];

        if ( ! in_array( $post_status, $allowed_states, true ) ) {
            return new WP_Error( 'acb_readback_bad_status', 'Connector post status is not allowed for delivery.' );
        }

        if ( $required_state === 'publish' && $post_status !== 'publish' ) {
            return new WP_Error( 'acb_readback_not_published', 'Delivery policy requires published post state.' );
        }

        $expected_hash = (string) ( $run['readback_hash'] ?: $run['content_hash'] );
        if ( $expected_hash !== '' && ! hash_equals( $expected_hash, (string) $fetch['content_hash'] ) ) {
            return new WP_Error( 'acb_readback_hash_mismatch', 'Connector read-back content hash does not match approved content.' );
        }

        $min_words = (int) ( $word_gate['min_word_count'] ?? $config['min_word_count'] ?? 800 );
        if ( (int) $fetch['word_count'] < $min_words ) {
            return new WP_Error(
                'acb_readback_word_count',
                sprintf( 'Connector read-back word count %d is below minimum %d.', (int) $fetch['word_count'], $min_words )
            );
        }

        if ( ! empty( $config['require_featured_image'] ) && (int) $fetch['featured_media'] <= 0 ) {
            return new WP_Error( 'acb_readback_featured_image', 'Featured image requirement not met on connector post.' );
        }

        return array(
            'passed'          => true,
            'run_id'          => $run_id,
            'post_id'         => $post_id,
            'post_status'     => $post_status,
            'word_count'      => (int) $fetch['word_count'],
            'content_hash'    => (string) $fetch['content_hash'],
            'featured_media'  => (int) $fetch['featured_media'],
            'delivery_policy' => $required_state,
        );
    }

    /**
     * Resolve WordPress application-password credentials for customer-site REST.
     *
     * @return array{user:string,password:string,site_url:string}|WP_Error
     */
    public static function resolve_auth_credentials( int $customer_id ) {
        $filtered = apply_filters( 'acb_connector_readback_credentials', array(), $customer_id );
        if ( ! empty( $filtered['user'] ) && ! empty( $filtered['password'] ) ) {
            return array(
                'user'     => (string) $filtered['user'],
                'password' => (string) $filtered['password'],
                'site_url' => (string) ( $filtered['site_url'] ?? '' ),
            );
        }

        // Legacy customer-specific credential env var names are supplied by
        // the enabled customer module (data-only filter payload); the
        // generic per-customer names always work as fallback.
        $env_names = apply_filters( 'acb_customer_credentials_env', array(), $customer_id );
        $env_names = is_array( $env_names ) ? $env_names : array();
        $env_user  = ( ! empty( $env_names['user'] ) ? getenv( (string) $env_names['user'] ) : false )
            ?: getenv( 'ACB_CUSTOMER_' . $customer_id . '_WP_USER' );
        $env_pass  = ( ! empty( $env_names['pass'] ) ? getenv( (string) $env_names['pass'] ) : false )
            ?: getenv( 'ACB_CUSTOMER_' . $customer_id . '_WP_APP_PASSWORD' );
        if ( $env_user && $env_pass ) {
            $customer = ACB_Customer_Manager::get( $customer_id );
            return array(
                'user'     => (string) $env_user,
                'password' => (string) $env_pass,
                'site_url' => (string) ( $customer['site_url'] ?? '' ),
            );
        }

        return new WP_Error( 'acb_readback_auth_missing', 'Authenticated read-back credentials are not configured.' );
    }

    /**
     * Fetch a post via authenticated WordPress REST.
     */
    public static function fetch_post_authenticated( int $customer_id, int $post_id, ?array $creds = null ) {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['site_url'] ) ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer site URL missing.' );
        }
        if ( $post_id <= 0 ) {
            return new WP_Error( 'acb_post_missing', 'Connector post ID missing.' );
        }
        if ( $creds === null ) {
            $creds = self::resolve_auth_credentials( $customer_id );
            if ( is_wp_error( $creds ) ) {
                return $creds;
            }
        }

        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/wp/v2/posts/' . $post_id . '?context=edit';
        $response = wp_remote_get(
            $endpoint,
            array(
                'timeout' => 20,
                'headers' => array(
                    'Accept'        => 'application/json',
                    'Authorization' => self::basic_auth_header( $creds ),
                ),
            )
        );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
            return new WP_Error( 'acb_readback_failed', 'Authenticated read-back request failed.', array( 'status' => $code ) );
        }

        $content = (string) ( $data['content']['raw'] ?? $data['content']['rendered'] ?? '' );
        preg_match_all( '/wp-image-(\d+)/', $content, $embedded );
        $embedded_ids = array_map( 'intval', array_unique( (array) ( $embedded[1] ?? array() ) ) );

        $yoast = self::extract_yoast_from_post_response( $data );

        return array(
            'post_id'         => (int) ( $data['id'] ?? $post_id ),
            'post_status'     => (string) ( $data['status'] ?? '' ),
            'title'           => (string) ( $data['title']['raw'] ?? $data['title']['rendered'] ?? '' ),
            'content'         => $content,
            'slug'            => (string) ( $data['slug'] ?? '' ),
            'modified'        => (string) ( $data['modified_gmt'] ?? $data['modified'] ?? '' ),
            'featured_media'  => (int) ( $data['featured_media'] ?? 0 ),
            'embedded_media'  => $embedded_ids,
            'word_count'      => ACB_Article_Pipeline_Config::count_words_html( $content ),
            'content_hash'    => ACB_Article_Run::hash_content( $content ),
            'yoast_meta'      => $yoast,
            'authenticated'   => true,
        );
    }

    /**
     * Fetch Yoast SEO meta for a customer post (read-only).
     */
    public static function fetch_yoast_meta( int $customer_id, int $post_id ) {
        $creds = self::resolve_auth_credentials( $customer_id );
        if ( is_wp_error( $creds ) ) {
            return $creds;
        }

        $customer = ACB_Customer_Manager::get( $customer_id );
        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/wp/v2/posts/' . $post_id . '?context=edit&_fields=id,slug,status,yoast_head_json,meta';
        $response = wp_remote_get(
            $endpoint,
            array(
                'timeout' => 20,
                'headers' => array(
                    'Accept'        => 'application/json',
                    'Authorization' => self::basic_auth_header( $creds ),
                ),
            )
        );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
            return new WP_Error( 'acb_yoast_read_failed', 'Yoast meta read failed.', array( 'status' => $code ) );
        }

        return self::extract_yoast_from_post_response( $data );
    }

    /**
     * Update an existing draft post on the customer site via authenticated REST.
     */
    public static function update_draft_post( int $customer_id, int $post_id, array $fields, array $scope = array() ) {
        if ( ! empty( $scope['allowed_post_id'] ) && (int) $post_id !== (int) $scope['allowed_post_id'] ) {
            return new WP_Error( 'acb_post_scope_blocked', 'Draft update targeted wrong post ID for this slice.' );
        }
        if ( ! empty( $scope['forbidden_post_ids'] ) && in_array( (int) $post_id, array_map( 'intval', $scope['forbidden_post_ids'] ), true ) ) {
            return new WP_Error( 'acb_post_scope_blocked', 'Draft update targeted a forbidden post ID.' );
        }

        $creds = self::resolve_auth_credentials( $customer_id );
        if ( is_wp_error( $creds ) ) {
            return $creds;
        }

        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( (int) $post_id <= 0 ) {
            return new WP_Error( 'acb_post_missing', 'Connector post ID missing.' );
        }

        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/wp/v2/posts/' . $post_id;
        $body     = array();
        foreach ( array( 'title', 'content', 'status', 'featured_media', 'excerpt', 'slug' ) as $key ) {
            if ( array_key_exists( $key, $fields ) ) {
                $body[ $key ] = $fields[ $key ];
            }
        }
        if ( ! empty( $fields['meta'] ) && is_array( $fields['meta'] ) ) {
            $body['meta'] = $fields['meta'];
        }

        $response = wp_remote_request(
            $endpoint,
            array(
                'method'  => 'POST',
                'timeout' => 30,
                'headers' => array(
                    'Content-Type'  => 'application/json',
                    'Authorization' => self::basic_auth_header( $creds ),
                ),
                'body'    => wp_json_encode( $body ),
            )
        );
        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
            return new WP_Error( 'acb_draft_update_failed', 'Draft update failed.', array( 'status' => $code ) );
        }

        $yoast_write = array();
        if ( ! empty( $fields['meta'] ) && is_array( $fields['meta'] ) ) {
            $yoast_write = self::write_yoast_meta_fallback( $customer_id, $post_id, $fields['meta'], $creds );
        }

        return array(
            'post_id'      => (int) ( $data['id'] ?? $post_id ),
            'post_status'  => (string) ( $data['status'] ?? '' ),
            'modified'     => (string) ( $data['modified_gmt'] ?? '' ),
            'yoast_write'  => $yoast_write,
        );
    }

    /**
     * Write Yoast meta keys when REST meta field is not exposed in primary update.
     */
    public static function write_yoast_meta_fallback( int $customer_id, int $post_id, array $meta_map, ?array $creds = null ) {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['site_url'] ) ) {
            return array( 'status' => 'failed', 'reason' => 'customer_missing' );
        }
        if ( $creds === null ) {
            $creds = self::resolve_auth_credentials( $customer_id );
            if ( is_wp_error( $creds ) ) {
                return array( 'status' => 'failed', 'reason' => $creds->get_error_code() );
            }
        }

        $results = array();
        foreach ( $meta_map as $key => $value ) {
            if ( strpos( (string) $key, '_yoast_wpseo_' ) !== 0 ) {
                continue;
            }
            $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/wp/v2/posts/' . $post_id;
            $response = wp_remote_request(
                $endpoint,
                array(
                    'method'  => 'POST',
                    'timeout' => 20,
                    'headers' => array(
                        'Content-Type'  => 'application/json',
                        'Authorization' => self::basic_auth_header( $creds ),
                    ),
                    'body'    => wp_json_encode( array( 'meta' => array( $key => $value ) ) ),
                )
            );
            $code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
            $results[ $key ] = array(
                'http_code' => $code,
                'ok'        => ! is_wp_error( $response ) && $code >= 200 && $code < 300,
            );
        }

        $all_ok = ! empty( $results ) && ! in_array( false, array_column( $results, 'ok' ), true );
        return array(
            'status'  => $all_ok ? 'written' : 'partial_or_failed',
            'results' => $results,
        );
    }

    private static function extract_yoast_from_post_response( array $data ): array {
        $meta = is_array( $data['meta'] ?? null ) ? $data['meta'] : array();
        $head = is_array( $data['yoast_head_json'] ?? null ) ? $data['yoast_head_json'] : array();

        $focus = (string) ( $meta['_yoast_wpseo_focuskw'] ?? $meta['yoast_wpseo_focuskw'] ?? '' );
        $title = (string) ( $meta['_yoast_wpseo_title'] ?? $meta['yoast_wpseo_title'] ?? ( $head['title'] ?? '' ) );
        $desc  = (string) ( $meta['_yoast_wpseo_metadesc'] ?? $meta['yoast_wpseo_metadesc'] ?? ( $head['description'] ?? '' ) );

        return array(
            'focus_keyphrase' => $focus,
            'seo_title'       => $title,
            'meta_description'=> $desc,
            'linkdex'         => (string) ( $meta['_yoast_wpseo_linkdex'] ?? '' ),
            'content_score'   => (string) ( $meta['_yoast_wpseo_content_score'] ?? '' ),
            'yoast_head_json' => $head,
            'raw_meta_keys'   => array_keys( $meta ),
        );
    }

    /**
     * Upload media to customer WordPress via REST.
     */
    public static function upload_media( int $customer_id, string $local_path, string $alt_text, ?array $creds = null, array $options = array() ) {
        if ( ! is_readable( $local_path ) ) {
            return new WP_Error( 'acb_media_unreadable', 'Local image file is not readable.' );
        }

        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer || empty( $customer['site_url'] ) ) {
            return new WP_Error( 'acb_customer_invalid', 'Customer site URL missing.' );
        }
        if ( $creds === null ) {
            $creds = self::resolve_auth_credentials( $customer_id );
            if ( is_wp_error( $creds ) ) {
                return $creds;
            }
        }

        $bytes    = file_get_contents( $local_path );
        $filename = (string) ( $options['filename'] ?? basename( $local_path ) );
        if ( ! preg_match( '/\.(jpe?g|png|gif|webp)$/i', $filename ) ) {
            $filename .= '.jpg';
        }
        $mime = function_exists( 'wp_get_image_mime' ) ? wp_get_image_mime( $local_path ) : '';
        if ( ! $mime ) {
            $mime = 'image/jpeg';
        }

        $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/wp/v2/media';
        $target_host = ACB_Customer_Site_Guard::host_from_url( $endpoint );
        $pinned_host = ACB_Customer_Site_Guard::pinned_host_for( $customer_id );
        if ( $pinned_host !== '' && $target_host !== $pinned_host ) {
            return new WP_Error( 'WRONG_MEDIA_TARGET_BLOCKED', 'Media upload endpoint is not the pinned customer host.' );
        }

        $response = wp_remote_post(
            $endpoint,
            array(
                'timeout' => 90,
                'headers' => array(
                    'Authorization'       => self::basic_auth_header( $creds ),
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                    'Content-Type'        => $mime,
                ),
                'body' => $bytes,
            )
        );

        $upload_log = array(
            'http_code'    => is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response ),
            'target_host'  => $target_host,
            'mime'         => $mime,
            'file_size'    => strlen( $bytes ),
            'filename'     => $filename,
            'auth_accepted'=> ! is_wp_error( $response ),
        );

        if ( is_wp_error( $response ) ) {
            $upload_log['error'] = $response->get_error_message();
            return new WP_Error( 'IMAGE_UPLOAD_FAILED', $response->get_error_message(), $upload_log );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $raw_body = wp_remote_retrieve_body( $response );
        $data = json_decode( $raw_body, true );
        $upload_log['response_excerpt'] = substr( preg_replace( '/\s+/', ' ', $raw_body ), 0, 300 );

        if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
            return new WP_Error(
                'IMAGE_UPLOAD_FAILED',
                sprintf( 'Media upload failed with HTTP %d.', $code ),
                $upload_log
            );
        }

        $media_id = (int) ( $data['id'] ?? 0 );
        $meta     = array( 'alt_text' => $alt_text );
        if ( ! empty( $options['caption'] ) ) {
            $meta['caption'] = (string) $options['caption'];
        }
        if ( $media_id > 0 ) {
            wp_remote_post(
                trailingslashit( $customer['site_url'] ) . 'wp-json/wp/v2/media/' . $media_id,
                array(
                    'method'  => 'POST',
                    'timeout' => 20,
                    'headers' => array(
                        'Content-Type'  => 'application/json',
                        'Authorization' => self::basic_auth_header( $creds ),
                    ),
                    'body'    => wp_json_encode( $meta ),
                )
            );
        }

        return array(
            'media_id'    => $media_id,
            'source_url'  => (string) ( $data['source_url'] ?? '' ),
            'upload_host' => $target_host,
            'width'       => (int) ( $data['media_details']['width'] ?? 0 ),
            'height'      => (int) ( $data['media_details']['height'] ?? 0 ),
            'upload_log'  => $upload_log,
        );
    }

    private static function basic_auth_header( array $creds ): string {
        return 'Basic ' . base64_encode( (string) $creds['user'] . ':' . (string) $creds['password'] );
    }
}

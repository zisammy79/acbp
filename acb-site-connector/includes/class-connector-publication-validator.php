<?php
/**
 * Validates publish requests against Parent authorization API.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Publication_Validator {

    /**
     * Validate article data with Parent before draft creation.
     *
     * @param array $article_data
     * @return true|WP_Error
     */
    public static function validate_with_parent( array $article_data, string $auth_header = '' ) {
        $meta = is_array( $article_data['meta'] ?? null ) ? $article_data['meta'] : array();

        $run_id = absint( $meta['acb_run_id'] ?? 0 );
        $token  = (string) ( $meta['acb_publication_auth'] ?? '' );

        if ( $run_id <= 0 || $token === '' ) {
            return new WP_Error(
                'acb_parent_run_required',
                'Connector publish requires Parent article run authorization metadata.',
                array( 'status' => 403 )
            );
        }

        $creds = ACB_Connector_Auth::get_credentials();
        if ( ! $creds || empty( $creds['parent_url'] ) || empty( $creds['customer_id'] ) ) {
            return new WP_Error( 'acb_not_paired', 'Connector is not paired with Parent.', array( 'status' => 403 ) );
        }

        $api_key = self::resolve_bearer_token( $auth_header, $creds );
        if ( is_wp_error( $api_key ) ) {
            return $api_key;
        }

        $endpoint = trailingslashit( $creds['parent_url'] ) . 'wp-json/acb/v1/publication/validate';
        $body     = array(
            'run_id'           => $run_id,
            'publication_auth' => $token,
            'title'            => (string) ( $article_data['title'] ?? '' ),
            'content'          => (string) ( $article_data['content'] ?? '' ),
            'brief_checksum'   => (string) ( $meta['acb_brief_checksum'] ?? '' ),
        );

        $response = wp_remote_post(
            $endpoint,
            array(
                'timeout' => 15,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $api_key,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $body ),
            )
        );

        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'acb_parent_unreachable', 'Parent validation request failed.', array( 'status' => 502 ) );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $payload = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code < 200 || $code >= 300 || empty( $payload['valid'] ) ) {
            $message = is_array( $payload ) ? ( $payload['message'] ?? 'Parent rejected publication authorization.' ) : 'Parent rejected publication authorization.';
            $error_code = is_array( $payload ) ? ( $payload['code'] ?? 'acb_parent_validation_failed' ) : 'acb_parent_validation_failed';
            return new WP_Error( $error_code, $message, array( 'status' => $code >= 400 ? $code : 403 ) );
        }

        $content_hash = ACB_Connector_Publication_Validator::hash_content( (string) ( $article_data['content'] ?? '' ) );
        if ( ! empty( $payload['content_hash'] ) && ! hash_equals( (string) $payload['content_hash'], $content_hash ) ) {
            return new WP_Error( 'acb_hash_mismatch', 'Published content does not match approved revision hash.', array( 'status' => 403 ) );
        }

        $stored_customer = (int) ( $creds['customer_id'] ?? 0 );
        if ( ! empty( $payload['customer_id'] ) && (int) $payload['customer_id'] !== $stored_customer ) {
            return new WP_Error( 'acb_customer_mismatch', 'Parent customer identity mismatch.', array( 'status' => 403 ) );
        }

        return true;
    }

    private static function resolve_bearer_token( string $auth_header, array $creds ) {
        if ( $auth_header !== '' && stripos( $auth_header, 'bearer ' ) === 0 ) {
            return trim( substr( $auth_header, 7 ) );
        }

        if ( ! empty( $creds['api_key'] ) && $creds['api_key'] !== '__hashed__' ) {
            return (string) $creds['api_key'];
        }

        return new WP_Error( 'acb_api_key_unavailable', 'Connector cannot validate with Parent without bearer token.', array( 'status' => 403 ) );
    }

    public static function hash_content( string $content ): string {
        return hash( 'sha256', $content );
    }
}

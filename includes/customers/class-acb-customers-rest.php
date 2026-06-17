<?php
/**
 * Customers REST API routes.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customers_REST {

    /**
     * Register REST routes.
     */
    public static function register_routes(): void {
        register_rest_route( 'acb/v1', '/pair', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'handle_pair' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'acb/v1', '/ping', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'handle_ping' ),
            'permission_callback' => array( __CLASS__, 'validate_customer_request' ),
        ) );

        register_rest_route( 'acb/v1', '/publication/validate', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'handle_publication_validate' ),
            'permission_callback' => array( __CLASS__, 'validate_customer_request' ),
        ) );
    }

    /**
     * Validate bearer token and attach customer to request.
     */
    public static function validate_customer_request( WP_REST_Request $request ) {
        $auth_header = $request->get_header( 'authorization' );
        if ( ! $auth_header ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        if ( stripos( $auth_header, 'bearer ' ) !== 0 ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        $api_key = trim( substr( $auth_header, 7 ) );
        if ( $api_key === '' ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        $customer = ACB_Pairing_Manager::find_customer_by_api_key( $api_key );
        if ( ! $customer ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }

        $request->set_param( 'acb_customer_id', (int) $customer['id'] );
        return true;
    }

    /**
     * Handle pairing exchange.
     */
    public static function handle_pair( WP_REST_Request $request ) {
        $params = (array) $request->get_json_params();

        $pairing_token = (string) ( $params['pairing_token'] ?? '' );
        $site_url = (string) ( $params['site_url'] ?? '' );
        $connector_version = (string) ( $params['connector_version'] ?? '' );

        $result = ACB_Pairing_Manager::exchange_token( $pairing_token, $site_url, $connector_version );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return rest_ensure_response( array(
            'customer_id' => (int) $result['customer_id'],
            'api_key'     => $result['api_key'],
        ) );
    }

    /**
     * Handle ping.
     */
    public static function handle_ping( WP_REST_Request $request ) {
        $customer_id = (int) $request->get_param( 'acb_customer_id' );
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_unauthorized', 'Invalid or missing API key.', array( 'status' => 401 ) );
        }

        return rest_ensure_response( array(
            'status'        => 'ok',
            'customer_id'   => (int) $customer['id'],
            'customer_name' => (string) $customer['name'],
            'site_url'      => (string) $customer['site_url'],
            'checked_at'    => gmdate( 'c' ),
        ) );
    }

    /**
     * Validate publication authorization for connector-side enforcement.
     */
    public static function handle_publication_validate( WP_REST_Request $request ) {
        $customer_id = (int) $request->get_param( 'acb_customer_id' );
        $params      = (array) $request->get_json_params();

        $article_data = array(
            'title'   => (string) ( $params['title'] ?? '' ),
            'content' => (string) ( $params['content'] ?? '' ),
            'meta'    => array(
                'acb_run_id'             => absint( $params['run_id'] ?? 0 ),
                'acb_publication_auth'   => (string) ( $params['publication_auth'] ?? '' ),
                'acb_brief_checksum'     => (string) ( $params['brief_checksum'] ?? '' ),
            ),
        );

        $gate = ACB_Publication_Gate::validate_publish( $customer_id, $article_data );
        if ( is_wp_error( $gate ) ) {
            return $gate;
        }

        $run_id = absint( $params['run_id'] ?? 0 );
        $run    = ACB_Article_Run::get( $run_id );

        return rest_ensure_response( array(
            'valid'         => true,
            'customer_id'   => $customer_id,
            'run_id'        => $run_id,
            'content_hash'  => (string) ( $run['content_hash'] ?? '' ),
            'revision_hash' => (string) ( $run['revision_hash'] ?? '' ),
            'validated_at'  => gmdate( 'c' ),
        ) );
    }
}

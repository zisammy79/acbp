<?php
/**
 * Connector REST routes (skeleton).
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_REST {

    public static function register_routes(): void {
        register_rest_route( 'acb-connector/v1', '/scan', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'handle_scan' ),
            'permission_callback' => array( 'ACB_Connector_Auth', 'validate_request' ),
        ) );

        register_rest_route( 'acb-connector/v1', '/publish', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'handle_publish' ),
            'permission_callback' => array( 'ACB_Connector_Auth', 'validate_request' ),
        ) );

        register_rest_route( 'acb-connector/v1', '/status', array(
            'methods'             => 'GET',
            'callback'            => array( __CLASS__, 'handle_status' ),
            'permission_callback' => array( 'ACB_Connector_Auth', 'validate_request' ),
        ) );

        register_rest_route( 'acb-connector/v1', '/disconnect', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'handle_disconnect' ),
            'permission_callback' => array( 'ACB_Connector_Auth', 'validate_request' ),
        ) );
    }

    public static function handle_scan( WP_REST_Request $request ) {
        $max_posts = (int) $request->get_param( 'max_posts' );
        if ( $max_posts <= 0 ) {
            $max_posts = 500;
        }

        $payload = ACB_Connector_Scanner::scan_site( $max_posts );
        return rest_ensure_response( $payload );
    }

    public static function handle_publish( WP_REST_Request $request ) {
        $data = (array) $request->get_json_params();
        $auth = (string) $request->get_header( 'authorization' );
        $result = ACB_Connector_Publisher::create_draft( $data, $auth );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return rest_ensure_response( $result );
    }


    public static function handle_status( WP_REST_Request $request ) {
        $creds = ACB_Connector_Auth::get_credentials();
        $last_article_at = null;
        if ( ! empty( $creds['last_article'] ) && is_array( $creds['last_article'] ) ) {
            $last_article_at = $creds['last_article']['created_at'] ?? null;
        }

        return rest_ensure_response( array(
            'paired'            => ! empty( $creds['api_key'] ),
            'customer_id'       => isset( $creds['customer_id'] ) ? (int) $creds['customer_id'] : null,
            'connector_version' => ACB_CONNECTOR_VERSION,
            'last_scan_at'      => $creds['last_scan_at'] ?? null,
            'last_article_at'   => $last_article_at,
        ) );
    }

    public static function handle_disconnect( WP_REST_Request $request ) {
        ACB_Connector_Auth::clear_credentials();
        return rest_ensure_response( array( 'disconnected' => true ) );
    }
}

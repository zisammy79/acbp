<?php
/**
 * Tenant-scoped client REST API.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Client_REST {

    public static function register_routes(): void {
        $routes = array(
            '/overview'  => array( 'GET', 'overview' ),
            '/sprint'    => array( 'GET', 'sprint' ),
            '/articles'  => array( 'GET', 'articles' ),
            '/articles/(?P<id>\d+)' => array( 'GET', 'article_detail' ),
            '/articles/(?P<id>\d+)/approve' => array( 'POST', 'approve_article' ),
            '/articles/(?P<id>\d+)/revision' => array( 'POST', 'request_revision' ),
            '/knowledge' => array( 'GET', 'knowledge_list' ),
            '/calendar'  => array( 'GET', 'calendar' ),
            '/performance' => array( 'GET', 'performance' ),
        );

        foreach ( $routes as $route => $config ) {
            register_rest_route(
                'acb-client/v1',
                $route,
                array(
                    'methods'             => $config[0],
                    'callback'            => array( __CLASS__, $config[1] ),
                    'permission_callback' => array( __CLASS__, 'authorize_client' ),
                    'args'                => array(
                        'customer_id' => array(
                            'required' => true,
                            'type'     => 'integer',
                        ),
                    ),
                )
            );
        }
    }

    public static function authorize_client( WP_REST_Request $request ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'acb_unauthorized', 'Authentication required.', array( 'status' => 401 ) );
        }

        $customer_id = absint( $request->get_param( 'customer_id' ) );
        if ( $customer_id <= 0 ) {
            return new WP_Error( 'acb_customer_required', 'customer_id is required.', array( 'status' => 400 ) );
        }

        if ( ! ACB_Client_Roles::user_can_access_customer( get_current_user_id(), $customer_id, 'acb_client_view_overview' ) ) {
            return new WP_Error( 'acb_forbidden', 'Cross-tenant access denied.', array( 'status' => 403 ) );
        }

        return true;
    }

    public static function overview( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        $customer    = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_customer_missing', 'Customer not found.', array( 'status' => 404 ) );
        }

        $summary = ACB_Delivery_Accounting::month_summary( $customer_id );
        return rest_ensure_response( array(
            'customer' => array(
                'id'   => $customer_id,
                'name' => $customer['name'],
                'site_url' => $customer['site_url'],
            ),
            'annual_plan' => array(
                'articles_per_month' => 4,
                'articles_per_year'  => 48,
                'current_quarter'    => (int) ceil( (int) gmdate( 'n' ) / 3 ),
                'quarter_phase'      => self::quarter_phase_label(),
            ),
            'month_summary' => $summary,
        ) );
    }

    public static function sprint( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        $runs = ACB_Article_Run::get_for_customer( $customer_id );
        $month_slots = array( 'M1.1', 'M1.2', 'M1.3', 'M1.4' );
        $articles = array();

        foreach ( $month_slots as $slot ) {
            $match = null;
            foreach ( $runs as $run ) {
                if ( $run['roadmap_slot'] === $slot ) {
                    $match = $run;
                    break;
                }
            }
            $articles[] = array(
                'roadmap_slot'    => $slot,
                'title'           => $match['title'] ?? null,
                'pipeline_status' => $match['pipeline_status'] ?? 'not_started',
                'approval_state'  => $match['approval_state'] ?? 'pending',
                'run_id'          => $match['id'] ?? null,
            );
        }

        return rest_ensure_response( array(
            'month'    => gmdate( 'Y-m' ),
            'articles' => $articles,
            'summary'  => ACB_Delivery_Accounting::month_summary( $customer_id ),
        ) );
    }

    public static function articles( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        $runs = ACB_Article_Run::get_for_customer( $customer_id );
        $safe = array_map( array( __CLASS__, 'sanitize_run_for_client' ), $runs );
        return rest_ensure_response( array( 'articles' => $safe ) );
    }

    public static function article_detail( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        $run_id      = absint( $request['id'] );
        $run         = ACB_Article_Run::get( $run_id );

        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_forbidden', 'Article not found for tenant.', array( 'status' => 403 ) );
        }

        return rest_ensure_response( self::sanitize_run_for_client( $run, true ) );
    }

    public static function approve_article( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        $run_id      = absint( $request['id'] );

        if ( ! ACB_Client_Roles::user_can_access_customer( get_current_user_id(), $customer_id, 'acb_client_approve' ) ) {
            return new WP_Error( 'acb_forbidden', 'Approval not permitted for this role.', array( 'status' => 403 ) );
        }

        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_forbidden', 'Article not found for tenant.', array( 'status' => 403 ) );
        }

        $approved = ACB_Article_Run::approve( $run_id, get_current_user_id() );
        if ( is_wp_error( $approved ) ) {
            return $approved;
        }

        return rest_ensure_response( self::sanitize_run_for_client( $approved, true ) );
    }

    public static function request_revision( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        $run_id      = absint( $request['id'] );
        $note        = sanitize_textarea_field( $request->get_param( 'note' ) ?? '' );

        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_forbidden', 'Article not found for tenant.', array( 'status' => 403 ) );
        }

        $artifacts = $run['artifacts'];
        $artifacts['revision_request'] = array(
            'requested_by' => get_current_user_id(),
            'requested_at' => gmdate( 'c' ),
            'note' => $note,
        );

        ACB_Article_Run::update(
            $run_id,
            array(
                'approval_state'  => ACB_Article_Run::APPROVAL_REJECTED,
                'workflow_status' => 'revision_requested',
                'artifacts'       => $artifacts,
            )
        );

        return rest_ensure_response( array( 'success' => true, 'run_id' => $run_id ) );
    }

    public static function knowledge_list( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        global $wpdb;
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_KNOWLEDGE;
        $rows  = $wpdb->get_results(
            $wpdb->prepare( "SELECT category, item_key, value_json, updated_at FROM {$table} WHERE customer_id = %d ORDER BY updated_at DESC", $customer_id ),
            ARRAY_A
        );

        $items = array();
        foreach ( $rows ?: array() as $row ) {
            $items[] = array(
                'category' => $row['category'],
                'key'      => $row['item_key'],
                'value'    => json_decode( $row['value_json'], true ),
                'updated_at' => $row['updated_at'],
            );
        }

        return rest_ensure_response( array( 'items' => $items ) );
    }

    public static function calendar( WP_REST_Request $request ) {
        $customer_id = absint( $request->get_param( 'customer_id' ) );
        $runs = ACB_Article_Run::get_for_customer( $customer_id );
        $events = array_map(
            static function ( $run ) {
                return array(
                    'run_id' => $run['id'],
                    'title'  => $run['title'],
                    'slot'   => $run['roadmap_slot'],
                    'status' => $run['pipeline_status'],
                    'approval_state' => $run['approval_state'],
                    'connector_post_id' => $run['connector_post_id'],
                );
            },
            $runs
        );

        return rest_ensure_response( array( 'events' => $events ) );
    }

    public static function performance( WP_REST_Request $request ) {
        return rest_ensure_response( array(
            'impressions' => array( 'status' => 'unavailable', 'reason' => 'Search Console integration not wired in this slice.' ),
            'clicks'      => array( 'status' => 'unavailable' ),
            'ctr'         => array( 'status' => 'unavailable' ),
            'rankings'    => array( 'status' => 'insufficient_data' ),
            'organic_landing_traffic' => array( 'status' => 'unavailable' ),
            'article_to_product_clicks' => array( 'status' => 'unavailable' ),
            'assisted_conversions' => array( 'status' => 'unavailable' ),
            'revenue' => array( 'status' => 'unavailable', 'note' => 'No measured revenue path configured.' ),
            'readiness' => 'layer_ready',
        ) );
    }

    private static function quarter_phase_label(): string {
        $month = (int) gmdate( 'n' );
        if ( $month <= 3 ) {
            return 'product_commercial_intent';
        }
        if ( $month <= 6 ) {
            return 'education_and_guidance';
        }
        if ( $month <= 9 ) {
            return 'category_authority';
        }
        return 'seasonality_and_retention';
    }

    private static function sanitize_run_for_client( array $run, bool $include_artifacts = false ): array {
        $out = array(
            'id'              => (int) $run['id'],
            'roadmap_slot'    => $run['roadmap_slot'],
            'title'           => $run['title'],
            'pipeline_status' => $run['pipeline_status'],
            'approval_state'  => $run['approval_state'],
            'connector_post_id' => $run['connector_post_id'],
            'quality_passed'  => ! empty( $run['quality_report']['gates_passed'] ),
        );

        if ( $include_artifacts ) {
            $artifacts = $run['artifacts'];
            unset( $artifacts['publication_auth'] );
            $out['artifacts'] = array(
                'claim_ledger'      => $artifacts['claim_ledger'] ?? array(),
                'image_manifest'    => $artifacts['image_manifest'] ?? array(),
                'internal_link_plan'=> $artifacts['internal_link_plan'] ?? array(),
                'hebrew_editorial'  => $artifacts['hebrew_editorial'] ?? array(),
                'revision_request'  => $artifacts['revision_request'] ?? null,
            );
            $out['quality_report'] = array(
                'gates_passed' => ! empty( $run['quality_report']['gates_passed'] ),
                'stages'       => $run['quality_report']['stages'] ?? array(),
            );
        }

        return $out;
    }
}

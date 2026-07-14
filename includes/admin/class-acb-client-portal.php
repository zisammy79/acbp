<?php
/**
 * Minimal tenant client portal (Parent-hosted, tenant-scoped).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Client_Portal {

    public static function register_menu(): void {
        add_menu_page(
            __( 'ACBP Client', 'autonomous-content-bot' ),
            __( 'ACBP Client', 'autonomous-content-bot' ),
            'acb_client_view_overview',
            'acb-client-portal',
            array( __CLASS__, 'render_page' ),
            'dashicons-welcome-view-site',
            58
        );
    }

    public static function render_page(): void {
        if ( ! current_user_can( 'acb_client_view_overview' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'autonomous-content-bot' ) );
        }

        $customer_ids = ACB_Client_Roles::get_customer_ids_for_user( get_current_user_id() );
        if ( current_user_can( 'manage_options' ) ) {
            $all = ACB_Customer_Manager::get_all();
            $customer_ids = array_map( static function ( $row ) {
                return (int) $row['id'];
            }, $all );
        }

        $selected = isset( $_GET['customer_id'] ) ? absint( $_GET['customer_id'] ) : ( $customer_ids[0] ?? 0 );
        if ( $selected > 0 && ! ACB_Client_Roles::user_can_access_customer( get_current_user_id(), $selected ) ) {
            wp_die( esc_html__( 'Cross-tenant access denied.', 'autonomous-content-bot' ) );
        }

        // Customer-branded workspace title is supplied by the enabled
        // customer module (data-only filter payload).
        $portal_title = (string) apply_filters( 'acb_client_portal_title', __( 'Client Workspace (Alpha)', 'autonomous-content-bot' ) );
        echo '<div class="wrap"><h1>' . esc_html( $portal_title ) . '</h1>';

        if ( empty( $customer_ids ) ) {
            echo '<p>' . esc_html__( 'No tenant membership configured for this user.', 'autonomous-content-bot' ) . '</p></div>';
            return;
        }

        echo '<form method="get"><input type="hidden" name="page" value="acb-client-portal" />';
        echo '<label>' . esc_html__( 'Customer', 'autonomous-content-bot' ) . ' ';
        echo '<select name="customer_id">';
        foreach ( $customer_ids as $cid ) {
            $customer = ACB_Customer_Manager::get( $cid );
            printf(
                '<option value="%d"%s>%s</option>',
                $cid,
                selected( $selected, $cid, false ),
                esc_html( $customer['name'] ?? (string) $cid )
            );
        }
        echo '</select> <button class="button">' . esc_html__( 'View', 'autonomous-content-bot' ) . '</button></form>';

        if ( $selected <= 0 ) {
            echo '</div>';
            return;
        }

        $overview = rest_do_request( new WP_REST_Request( 'GET', '/acb-client/v1/overview?customer_id=' . $selected ) );
        $sprint   = rest_do_request( new WP_REST_Request( 'GET', '/acb-client/v1/sprint?customer_id=' . $selected ) );
        $overview_data = $overview->get_data();
        $sprint_data   = $sprint->get_data();

        echo '<h2>' . esc_html__( 'Overview', 'autonomous-content-bot' ) . '</h2>';
        echo '<ul>';
        printf( '<li>%s: %d / %d</li>', esc_html__( 'Articles this month', 'autonomous-content-bot' ), (int) ( $overview_data['month_summary']['articles_completed'] ?? 0 ), 4 );
        printf( '<li>%s: %s</li>', esc_html__( 'Quarter phase', 'autonomous-content-bot' ), esc_html( $overview_data['annual_plan']['quarter_phase'] ?? '' ) );
        echo '</ul>';

        echo '<h2>' . esc_html__( 'Monthly Sprint', 'autonomous-content-bot' ) . '</h2><table class="widefat"><thead><tr><th>Slot</th><th>Title</th><th>Status</th><th>Approval</th></tr></thead><tbody>';
        foreach ( $sprint_data['articles'] ?? array() as $article ) {
            printf(
                '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                esc_html( $article['roadmap_slot'] ),
                esc_html( $article['title'] ?? '—' ),
                esc_html( $article['pipeline_status'] ),
                esc_html( $article['approval_state'] )
            );
        }
        echo '</tbody></table>';

        echo '<h2>' . esc_html__( 'Performance Readiness', 'autonomous-content-bot' ) . '</h2>';
        echo '<p>' . esc_html__( 'Measurement integrations are not yet connected. Status fields distinguish measured vs unavailable data.', 'autonomous-content-bot' ) . '</p>';
        echo '</div>';
    }
}

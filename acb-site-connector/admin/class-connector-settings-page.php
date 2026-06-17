<?php
/**
 * Connector settings page (minimal).
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Settings_Page {

    public static function register_menu(): void {
        add_options_page(
            __( 'ACB Site Connector', 'acb-site-connector' ),
            __( 'ACB Site Connector', 'acb-site-connector' ),
            'manage_options',
            'acb-site-connector',
            array( __CLASS__, 'render_page' )
        );
    }

    public static function handle_pair_request(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'acb-site-connector' ) );
        }

        check_admin_referer( 'acb_connector_pair' );

        $parent_url = isset( $_POST['parent_url'] ) ? sanitize_text_field( wp_unslash( $_POST['parent_url'] ) ) : '';
        $pairing_token = isset( $_POST['pairing_token'] ) ? sanitize_text_field( wp_unslash( $_POST['pairing_token'] ) ) : '';

        $result = ACB_Connector_Pairing::do_pair( $parent_url, $pairing_token );
        if ( is_wp_error( $result ) ) {
            set_transient( 'acb_connector_notice', array(
                'type' => 'error',
                'message' => $result->get_error_message(),
            ), 30 );
        } else {
            set_transient( 'acb_connector_notice', array(
                'type' => 'success',
                'message' => __( 'Connected successfully.', 'acb-site-connector' ),
            ), 30 );
        }

        wp_safe_redirect( admin_url( 'options-general.php?page=acb-site-connector' ) );
        exit;
    }

    public static function handle_disconnect_request(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'acb-site-connector' ) );
        }

        check_admin_referer( 'acb_connector_disconnect' );

        ACB_Connector_Auth::clear_credentials();
        set_transient( 'acb_connector_notice', array(
            'type' => 'success',
            'message' => __( 'Disconnected successfully.', 'acb-site-connector' ),
        ), 30 );

        wp_safe_redirect( admin_url( 'options-general.php?page=acb-site-connector' ) );
        exit;
    }

    public static function render_page(): void {
        $notice = get_transient( 'acb_connector_notice' );
        if ( $notice ) {
            delete_transient( 'acb_connector_notice' );
            printf(
                '<div class="notice notice-%1$s"><p>%2$s</p></div>',
                esc_attr( $notice['type'] ),
                esc_html( $notice['message'] )
            );
        }

        $creds = ACB_Connector_Auth::get_credentials();
        $parent_url = $creds['parent_url'] ?? '';
        $customer_id = $creds['customer_id'] ?? '';
        $last_scan = $creds['last_scan_at'] ?? '';
        $last_article = $creds['last_article'] ?? null;
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'ACB Site Connector', 'acb-site-connector' ); ?></h1>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'acb_connector_pair' ); ?>
                <input type="hidden" name="action" value="acb_connector_pair" />
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="parent_url"><?php esc_html_e( 'Parent Site URL', 'acb-site-connector' ); ?></label></th>
                        <td><input name="parent_url" id="parent_url" type="text" class="regular-text" value="<?php echo esc_attr( $parent_url ); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="pairing_token"><?php esc_html_e( 'Pairing Token', 'acb-site-connector' ); ?></label></th>
                        <td><input name="pairing_token" id="pairing_token" type="text" class="regular-text" value="" /></td>
                    </tr>
                </table>
                <?php submit_button( __( 'Connect', 'acb-site-connector' ) ); ?>
            </form>
            <?php if ( $creds ) : ?>
                <p><?php echo esc_html( sprintf( 'Connected as customer #%d', (int) $customer_id ) ); ?></p>
                <?php if ( $last_scan ) : ?>
                    <p><?php echo esc_html( sprintf( 'Last scan: %s', $last_scan ) ); ?></p>
                <?php endif; ?>
                <?php if ( is_array( $last_article ) ) : ?>
                    <p><?php echo esc_html( sprintf( 'Last article: %s', $last_article['title'] ?? '' ) ); ?></p>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;">
                    <?php wp_nonce_field( 'acb_connector_disconnect' ); ?>
                    <input type="hidden" name="action" value="acb_connector_disconnect" />
                    <?php submit_button( __( 'Disconnect', 'acb-site-connector' ), 'delete' ); ?>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }
}

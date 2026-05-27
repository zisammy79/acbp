<?php
/**
 * Admin UI for ACB Customers.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customers_Page {

    const MENU_SLUG = 'acb-customers';

    public static function register_menu(): void {
        add_menu_page(
            __( 'ACB Customers', 'autonomous-content-bot' ),
            __( 'ACB Customers', 'autonomous-content-bot' ),
            'manage_options',
            self::MENU_SLUG,
            array( __CLASS__, 'render_page' ),
            'dashicons-groups',
            31
        );
    }

    public static function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
        }

        self::handle_post_actions();

        $action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '';
        $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__( 'ACB Customers', 'autonomous-content-bot' ) . '</h1>';

        if ( $action === 'add' ) {
            self::render_add_form();
        } elseif ( $action === 'edit' && $id > 0 ) {
            self::render_edit_form( $id );
        } elseif ( $action === 'provision' && $id > 0 ) {
            self::render_provision( $id );
        } else {
            self::render_list();
        }

        echo '</div>';
    }

    private static function handle_post_actions(): void {
        if ( empty( $_POST['acb_customers_action'] ) ) {
            return;
        }

        if ( ! isset( $_POST['acb_customers_nonce'] ) || ! wp_verify_nonce( $_POST['acb_customers_nonce'], 'acb_customers_action' ) ) {
            return;
        }

        $action = sanitize_text_field( wp_unslash( $_POST['acb_customers_action'] ) );

        if ( $action === 'create' ) {
            $name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
            $limit = isset( $_POST['monthly_limit'] ) ? wp_unslash( $_POST['monthly_limit'] ) : null;
            $customer_id = ACB_Customer_Manager::create( array(
                'name' => $name,
                'monthly_limit' => $limit,
            ) );
            if ( is_wp_error( $customer_id ) ) {
                add_settings_error( 'acb_customers', 'acb_customers_create', $customer_id->get_error_message(), 'error' );
                return;
            }
            add_settings_error( 'acb_customers', 'acb_customers_create', __( 'Customer created.', 'autonomous-content-bot' ), 'success' );
        }

        if ( $action === 'update' ) {
            $customer_id = absint( $_POST['customer_id'] ?? 0 );
            $data = array(
                'name' => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
                'monthly_limit' => isset( $_POST['monthly_limit'] ) ? wp_unslash( $_POST['monthly_limit'] ) : null,
                'status' => sanitize_text_field( wp_unslash( $_POST['status'] ?? '' ) ),
            );
            $updated = ACB_Customer_Manager::update( $customer_id, $data );
            if ( is_wp_error( $updated ) ) {
                add_settings_error( 'acb_customers', 'acb_customers_update', $updated->get_error_message(), 'error' );
                return;
            }
            add_settings_error( 'acb_customers', 'acb_customers_update', __( 'Customer updated.', 'autonomous-content-bot' ), 'success' );
        }

        if ( $action === 'generate_token' ) {
            $customer_id = absint( $_POST['customer_id'] ?? 0 );
            $token = ACB_Pairing_Manager::generate_pairing_token( $customer_id );
            if ( is_wp_error( $token ) ) {
                add_settings_error( 'acb_customers', 'acb_customers_token', $token->get_error_message(), 'error' );
                return;
            }
            set_transient( 'acb_customers_pairing_token_' . $customer_id, $token, 300 );
            add_settings_error( 'acb_customers', 'acb_customers_token', __( 'Pairing token generated.', 'autonomous-content-bot' ), 'success' );
        }

        if ( $action === 'rotate_key' ) {
            $customer_id = absint( $_POST['customer_id'] ?? 0 );
            $new_key = ACB_Pairing_Manager::rotate_key( $customer_id );
            if ( is_wp_error( $new_key ) ) {
                add_settings_error( 'acb_customers', 'acb_customers_rotate', $new_key->get_error_message(), 'error' );
                return;
            }
            set_transient( 'acb_customers_rotated_key_' . $customer_id, $new_key, 300 );
            add_settings_error( 'acb_customers', 'acb_customers_rotate', __( 'API key rotated.', 'autonomous-content-bot' ), 'success' );
        }

        if ( $action === 'revoke' ) {
            $customer_id = absint( $_POST['customer_id'] ?? 0 );
            $result = ACB_Pairing_Manager::revoke_api_key( $customer_id );
            if ( is_wp_error( $result ) ) {
                add_settings_error( 'acb_customers', 'acb_customers_revoke', $result->get_error_message(), 'error' );
                return;
            }
            add_settings_error(
                'acb_customers',
                'acb_customers_revoke',
                __( 'API key revoked. Customer status set to disconnected.', 'autonomous-content-bot' ),
                'success'
            );
        }

        if ( $action === 'check_connection' ) {
            $customer_id = absint( $_POST['customer_id'] ?? 0 );
            $result = ACB_Remote_Connector::call_status( $customer_id );
            if ( is_wp_error( $result ) ) {
                add_settings_error(
                    'acb_customers',
                    'acb_customers_check',
                    $result->get_error_message(),
                    'error'
                );
                return;
            }
            $version = esc_html( $result['connector_version'] ?? 'unknown' );
            $last_scan = esc_html( $result['last_scan_at'] ?? __( 'never', 'autonomous-content-bot' ) );
            $message = sprintf(
                /* translators: 1: connector version, 2: last scan time */
                __( 'Connector is live. Version: %1$s. Last scan: %2$s.', 'autonomous-content-bot' ),
                $version,
                $last_scan
            );
            if ( ! empty( $result['version_warning'] ) ) {
                $message .= ' ' . esc_html( $result['version_warning'] );
            }
            add_settings_error( 'acb_customers', 'acb_customers_check', $message, 'success' );
        }

        if ( $action === 'run_scan' ) {
            $customer_id = absint( $_POST['customer_id'] ?? 0 );
            $result      = ACB_Remote_Connector::call_scan( $customer_id );
            if ( is_wp_error( $result ) ) {
                add_settings_error( 'acb_customers', 'acb_customers_scan', $result->get_error_message(), 'error' );
                return;
            }
            add_settings_error(
                'acb_customers',
                'acb_customers_scan',
                sprintf(
                    /* translators: %d: scan ID */
                    __( 'Scan complete (scan #%d). Suggestions have been generated.', 'autonomous-content-bot' ),
                    (int) $result
                ),
                'success'
            );
        }

        if ( $action === 'approve_suggestion' ) {
            $suggestion_id = absint( $_POST['suggestion_id'] ?? 0 );
            ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_APPROVED );
            add_settings_error( 'acb_customers', 'acb_customers_suggestion', __( 'Suggestion approved.', 'autonomous-content-bot' ), 'success' );
        }

        if ( $action === 'dismiss_suggestion' ) {
            $suggestion_id = absint( $_POST['suggestion_id'] ?? 0 );
            ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_DISMISSED );
            add_settings_error( 'acb_customers', 'acb_customers_suggestion', __( 'Suggestion dismissed.', 'autonomous-content-bot' ), 'success' );
        }
    }

    private static function render_list(): void {
        settings_errors( 'acb_customers' );

        echo '<a class="page-title-action" href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&action=add' ) ) . '">' . esc_html__( 'Add Customer', 'autonomous-content-bot' ) . '</a>';

        $customers = ACB_Customer_Manager::get_all();
        echo '<table class="widefat striped" style="margin-top:12px;">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__( 'Name', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Site URL', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Status', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Usage', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Last Scan', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Actions', 'autonomous-content-bot' ) . '</th>';
        echo '</tr></thead><tbody>';

        if ( empty( $customers ) ) {
            echo '<tr><td colspan="6">' . esc_html__( 'No customers found.', 'autonomous-content-bot' ) . '</td></tr>';
        } else {
            foreach ( $customers as $customer ) {
                $usage = ACB_Quota_Manager::get_usage( (int) $customer['id'] );
                $limit = $customer['monthly_limit'];
                $usage_label = $limit === null ? $usage . ' / ∞' : $usage . ' / ' . (int) $limit;
                if ( $limit !== null && $usage >= (int) $limit ) {
                    $usage_label .= ' (' . esc_html__( 'Over limit', 'autonomous-content-bot' ) . ')';
                }

                $last_scan = ACB_Customer_Scans::get_last_scan_for_customer( (int) $customer['id'] );
                $last_scan_at = $last_scan['scanned_at'] ?? '';

                echo '<tr>';
                echo '<td>' . esc_html( $customer['name'] ) . '</td>';
                echo '<td>' . esc_html( $customer['site_url'] ?? '' ) . '</td>';
                echo '<td>' . esc_html( $customer['status'] ) . '</td>';
                echo '<td>' . esc_html( $usage_label ) . '</td>';
                echo '<td>' . esc_html( $last_scan_at ) . '</td>';
                echo '<td>';
                echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&action=edit&id=' . (int) $customer['id'] ) ) . '">' . esc_html__( 'View', 'autonomous-content-bot' ) . '</a>';
                echo ' | ';
                echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&action=provision&id=' . (int) $customer['id'] ) ) . '">' . esc_html__( 'Provision', 'autonomous-content-bot' ) . '</a>';
                echo '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
    }

    private static function render_add_form(): void {
        settings_errors( 'acb_customers' );
        ?>
        <form method="post">
            <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
            <input type="hidden" name="acb_customers_action" value="create" />
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="name"><?php esc_html_e( 'Name', 'autonomous-content-bot' ); ?></label></th>
                    <td><input name="name" id="name" type="text" class="regular-text" required /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="monthly_limit"><?php esc_html_e( 'Monthly Limit', 'autonomous-content-bot' ); ?></label></th>
                    <td><input name="monthly_limit" id="monthly_limit" type="number" min="0" class="small-text" /></td>
                </tr>
            </table>
            <?php submit_button( __( 'Create Customer', 'autonomous-content-bot' ) ); ?>
        </form>
        <?php
    }

    private static function render_edit_form( int $customer_id ): void {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            echo '<p>' . esc_html__( 'Customer not found.', 'autonomous-content-bot' ) . '</p>';
            return;
        }

        $usage = ACB_Quota_Manager::get_usage( $customer_id );
        $limit = $customer['monthly_limit'];
        $usage_label = $limit === null ? $usage . ' / ∞' : $usage . ' / ' . (int) $limit;

        settings_errors( 'acb_customers' );
        ?>
        <form method="post">
            <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
            <input type="hidden" name="acb_customers_action" value="update" />
            <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="name"><?php esc_html_e( 'Name', 'autonomous-content-bot' ); ?></label></th>
                    <td><input name="name" id="name" type="text" class="regular-text" value="<?php echo esc_attr( $customer['name'] ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Site URL', 'autonomous-content-bot' ); ?></th>
                    <td><code><?php echo esc_html( $customer['site_url'] ?? '' ); ?></code></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Connector Version', 'autonomous-content-bot' ); ?></th>
                    <td><code><?php echo esc_html( $customer['connector_version'] ?? '' ); ?></code></td>
                </tr>
                <tr>
                    <th scope="row"><label for="monthly_limit"><?php esc_html_e( 'Monthly Limit', 'autonomous-content-bot' ); ?></label></th>
                    <td><input name="monthly_limit" id="monthly_limit" type="number" min="0" class="small-text" value="<?php echo esc_attr( $customer['monthly_limit'] ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Usage', 'autonomous-content-bot' ); ?></th>
                    <td><?php echo esc_html( $usage_label ); ?></td>
                </tr>
                <tr>
                    <th scope="row"><label for="status"><?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <select name="status" id="status">
                            <?php foreach ( array( 'pending', 'active', 'suspended', 'disconnected' ) as $status ) : ?>
                                <option value="<?php echo esc_attr( $status ); ?>" <?php selected( $customer['status'], $status ); ?>><?php echo esc_html( $status ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>
            <?php submit_button( __( 'Save Changes', 'autonomous-content-bot' ) ); ?>
        </form>
        <?php
    }

    private static function render_provision( int $customer_id ): void {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            echo '<p>' . esc_html__( 'Customer not found.', 'autonomous-content-bot' ) . '</p>';
            return;
        }

        $token = get_transient( 'acb_customers_pairing_token_' . $customer_id );
        $rotated_key = get_transient( 'acb_customers_rotated_key_' . $customer_id );

        settings_errors( 'acb_customers' );
        ?>
        <p><?php esc_html_e( 'Parent URL:', 'autonomous-content-bot' ); ?> <code><?php echo esc_html( site_url() ); ?></code></p>
        <p><?php esc_html_e( 'Pairing Token (shown once):', 'autonomous-content-bot' ); ?>
            <code><?php echo esc_html( $token ? $token : __( 'Generate a token', 'autonomous-content-bot' ) ); ?></code>
        </p>
        <?php if ( $rotated_key ) : ?>
            <p><?php esc_html_e( 'New API Key (shown once):', 'autonomous-content-bot' ); ?>
                <code><?php echo esc_html( $rotated_key ); ?></code>
            </p>
        <?php endif; ?>
        <form method="post">
            <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
            <input type="hidden" name="acb_customers_action" value="generate_token" />
            <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
            <?php submit_button( __( 'Generate Pairing Token', 'autonomous-content-bot' ), 'secondary' ); ?>
        </form>
        <form method="post" style="margin-top:12px;">
            <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
            <input type="hidden" name="acb_customers_action" value="revoke" />
            <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
            <?php submit_button( __( 'Revoke API Key', 'autonomous-content-bot' ), 'delete' ); ?>
        </form>
        <?php if ( ! empty( $customer['site_url'] ) ) : ?>
            <form method="post" style="margin-top:12px;">
                <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
                <input type="hidden" name="acb_customers_action" value="check_connection" />
                <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
                <?php submit_button( __( 'Check Connection', 'autonomous-content-bot' ), 'secondary' ); ?>
            </form>
        <?php endif; ?>
        <?php if ( ! empty( $customer['site_url'] ) ) : ?>
            <form method="post" style="margin-top:12px;">
                <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
                <input type="hidden" name="acb_customers_action" value="run_scan" />
                <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
                <?php submit_button( __( 'Run Scan', 'autonomous-content-bot' ), 'primary', 'submit', false ); ?>
            </form>
        <?php endif; ?>
        <h2><?php esc_html_e( 'Content Suggestions', 'autonomous-content-bot' ); ?></h2>
        <?php self::render_suggestions( $customer_id ); ?>
        <?php
    }

    private static function render_suggestions( int $customer_id ): void {
        $suggestions = ACB_Customer_Suggestions::get_by_customer( $customer_id );

        if ( empty( $suggestions ) ) {
            echo '<p><em>' . esc_html__( 'No suggestions yet. Run a scan to generate suggestions.', 'autonomous-content-bot' ) . '</em></p>';
            return;
        }

        $triageable = array( ACB_Customer_Suggestions::STATUS_SUGGESTED );

        echo '<table class="widefat striped" style="margin-top:12px;">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__( 'Title', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Type', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Priority', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Scores', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Summary', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Status', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Actions', 'autonomous-content-bot' ) . '</th>';
        echo '</tr></thead><tbody>';

        foreach ( $suggestions as $row ) {
            $payload    = ! empty( $row['source_payload'] ) ? json_decode( $row['source_payload'], true ) : array();
            $payload    = is_array( $payload ) ? $payload : array();
            $priority   = (string) ( $payload['priority'] ?? 'medium' );
            $opp_type   = (string) ( $payload['opportunity_type'] ?? 'new_content' );
            $source_url = (string) ( $payload['source_url'] ?? '' );
            $seo        = isset( $payload['seo_score_basic'] ) ? (int) $payload['seo_score_basic'] : null;
            $aeo        = isset( $payload['aeo_score_basic'] ) ? (int) $payload['aeo_score_basic'] : null;
            $status     = (string) $row['status'];

            $score_html = '';
            if ( null !== $seo ) {
                $score_html = esc_html( "SEO {$seo} / AEO {$aeo}" );
            }

            $title_html = esc_html( $row['title'] );
            if ( $source_url !== '' ) {
                $title_html .= ' <a href="' . esc_url( $source_url ) . '" target="_blank" rel="noopener noreferrer">[view]</a>';
            }

            echo '<tr>';
            echo '<td>' . $title_html . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<td>' . esc_html( $opp_type ) . '</td>';
            echo '<td>' . ACB_Content_Gap_Analyzer::get_priority_badge( $priority ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '<td>' . esc_html( $score_html ) . '</td>';
            echo '<td>' . esc_html( wp_trim_words( (string) ( $row['summary'] ?? '' ), 20 ) ) . '</td>';
            echo '<td>' . esc_html( $status ) . '</td>';
            echo '<td>';

            if ( in_array( $status, $triageable, true ) ) {
                ?>
                <form method="post" style="display:inline;">
                    <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
                    <input type="hidden" name="acb_customers_action" value="approve_suggestion" />
                    <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
                    <input type="hidden" name="suggestion_id" value="<?php echo esc_attr( $row['id'] ); ?>" />
                    <?php submit_button( __( 'Approve', 'autonomous-content-bot' ), 'small', 'submit', false ); ?>
                </form>
                <form method="post" style="display:inline;margin-left:4px;">
                    <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
                    <input type="hidden" name="acb_customers_action" value="dismiss_suggestion" />
                    <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
                    <input type="hidden" name="suggestion_id" value="<?php echo esc_attr( $row['id'] ); ?>" />
                    <?php submit_button( __( 'Dismiss', 'autonomous-content-bot' ), 'small delete', 'submit', false ); ?>
                </form>
                <?php
            }

            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }
}

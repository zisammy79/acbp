<?php
/**
 * Delivery Runs admin screen — hub-operator view over ACB_Article_Run.
 *
 * Read-mostly list + detail UI for the customer delivery pipeline
 * (ACBP-UX1: `runs/acbp/2026-07-15__acbp-ux1-delivery-runs-dashboard`).
 * Reads exclusively via ACB_Article_Run / ACB_Article_Run_Delivery_Evidence
 * (no new table, no new query surface beyond the read-all accessor added
 * alongside this screen). Actions call the exact same pipeline entry
 * points the CLI ops scripts under scripts/ call — no new pipeline logic
 * is introduced by this file.
 *
 * Only ACB_Customer_M12_Pipeline::execute() is generically parameterized
 * by run_id; the other M1.1/M1.2 stage scripts are single-run historical
 * baselines hardcoded to a specific RUN_ID/DRAFT_POST_ID (see BUILD_REPORT
 * for the full call-map). Wiring those to arbitrary UI-selected runs would
 * silently operate on the wrong run, so only the M1.2 slice (stages
 * brief/research/draft) exposes a generic Advance/Retry action here; this
 * is a pre-existing product limitation (UX_ASSESSMENT.md §4), not
 * introduced by this screen.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Runs_Page {

    const MENU_SLUG    = 'acb-runs';
    const CAPABILITY   = 'manage_options';
    const NONCE_ACTION = 'acb_runs_action';
    const NONCE_FIELD  = 'acb_runs_nonce';

    /**
     * Register as a submenu of the ACB Customers top-level menu.
     * Delivery runs are per-customer delivery-pipeline records;
     * UX_ASSESSMENT.md Slice UX-1 recommends "under ACB Customers (or
     * submenu)" — recorded choice, ACB Customers is the plugin's
     * customer-operations top-level menu.
     */
    public static function register_menu(): void {
        if ( ! class_exists( 'ACB_Customers_Page' ) ) {
            return;
        }

        add_submenu_page(
            ACB_Customers_Page::MENU_SLUG,
            __( 'Delivery Runs', 'autonomous-content-bot' ),
            __( 'Delivery Runs', 'autonomous-content-bot' ),
            self::CAPABILITY,
            self::MENU_SLUG,
            array( __CLASS__, 'render_page' )
        );
    }

    public static function render_page(): void {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'autonomous-content-bot' ) );
        }

        if ( ! empty( $_POST['acb_runs_action'] ) ) {
            $outcome = self::handle_action( wp_unslash( $_POST ), current_user_can( self::CAPABILITY ) );
            add_settings_error( 'acb_runs', 'acb_runs_action', $outcome['message'], $outcome['type'] );
        }

        $action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '';
        $run_id = isset( $_GET['run_id'] ) ? absint( $_GET['run_id'] ) : 0;

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__( 'Delivery Runs', 'autonomous-content-bot' ) . '</h1>';
        settings_errors( 'acb_runs' );

        if ( $action === 'detail' && $run_id > 0 ) {
            self::render_detail( $run_id );
        } else {
            self::render_list();
        }

        echo '</div>';
    }

    // ------------------------------------------------------------- list

    private static function render_list(): void {
        $runs = class_exists( 'ACB_Article_Run' ) ? ACB_Article_Run::get_all() : array();

        $customer_filter = isset( $_GET['customer_id'] ) ? absint( $_GET['customer_id'] ) : 0;
        $status_filter    = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';

        $filtered = self::filter_runs(
            $runs,
            array(
                'customer_id' => $customer_filter,
                'status'      => $status_filter,
            )
        );

        $customers = array();
        if ( class_exists( 'ACB_Customer_Manager' ) ) {
            foreach ( ACB_Customer_Manager::get_all() as $c ) {
                $customers[ (int) $c['id'] ] = (string) ( $c['name'] ?? ( '#' . $c['id'] ) );
            }
        }

        echo '<form method="get" style="margin:12px 0;">';
        echo '<input type="hidden" name="page" value="' . esc_attr( self::MENU_SLUG ) . '" />';
        echo '<label>' . esc_html__( 'Customer', 'autonomous-content-bot' ) . ' ';
        echo '<select name="customer_id"><option value="0">' . esc_html__( 'All customers', 'autonomous-content-bot' ) . '</option>';
        foreach ( $customers as $cid => $cname ) {
            printf( '<option value="%d"%s>%s</option>', $cid, selected( $customer_filter, $cid, false ), esc_html( $cname ) );
        }
        echo '</select></label> ';

        echo '<label>' . esc_html__( 'Status', 'autonomous-content-bot' ) . ' ';
        echo '<select name="status">';
        foreach ( self::status_filter_options() as $value => $label ) {
            printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $status_filter, $value, false ), esc_html( $label ) );
        }
        echo '</select></label> ';
        echo '<button class="button">' . esc_html__( 'Filter', 'autonomous-content-bot' ) . '</button>';
        echo '</form>';

        if ( empty( $runs ) ) {
            echo '<p>' . esc_html__( 'No delivery runs yet. Create a customer and provision the delivery pipeline from the ACB Customers screen, then start the first article brief.', 'autonomous-content-bot' ) . '</p>';
            return;
        }

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__( 'Customer', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Article / Topic', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Stage', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Status', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Last Updated', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Gate Outcome', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Error', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Actions', 'autonomous-content-bot' ) . '</th>';
        echo '</tr></thead><tbody>';

        if ( empty( $filtered ) ) {
            echo '<tr><td colspan="8">' . esc_html__( 'No runs match the current filters.', 'autonomous-content-bot' ) . '</td></tr>';
        }

        foreach ( $filtered as $run ) {
            $badge         = self::badge_for_run( $run );
            $customer_name = $customers[ (int) $run['customer_id'] ] ?? ( '#' . (int) $run['customer_id'] );
            $gate_summary  = self::gate_summary_label( $run );
            $error_excerpt = self::error_excerpt( $run );
            $detail_url    = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&action=detail&run_id=' . (int) $run['id'] );

            echo '<tr>';
            echo '<td>' . esc_html( $customer_name ) . '</td>';
            echo '<td><a href="' . esc_url( $detail_url ) . '">' . esc_html( (string) ( $run['title'] ?? '' ) ) . '</a><br /><code>' . esc_html( (string) ( $run['roadmap_slot'] ?? '' ) ) . '</code></td>';
            echo '<td>' . esc_html( (string) ( $run['pipeline_status'] ?? '' ) ) . '</td>';
            echo '<td><span class="acb-run-badge" style="' . esc_attr( self::badge_style( $badge['class'] ) ) . '">' . esc_html( $badge['label'] ) . '</span></td>';
            echo '<td>' . esc_html( (string) ( $run['updated_at'] ?? '' ) ) . '</td>';
            echo '<td>' . esc_html( $gate_summary ) . '</td>';
            echo '<td>' . ( $error_excerpt !== '' ? esc_html( $error_excerpt ) : '&#8212;' ) . '</td>';
            echo '<td><a href="' . esc_url( $detail_url ) . '">' . esc_html__( 'View', 'autonomous-content-bot' ) . '</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    // ----------------------------------------------------------- detail

    private static function render_detail( int $run_id ): void {
        $run = class_exists( 'ACB_Article_Run' ) ? ACB_Article_Run::get( $run_id ) : null;
        $back_url = admin_url( 'admin.php?page=' . self::MENU_SLUG );

        if ( ! $run ) {
            echo '<p>' . esc_html__( 'Article run not found.', 'autonomous-content-bot' ) . '</p>';
            echo '<p><a href="' . esc_url( $back_url ) . '">' . esc_html__( 'Back to Delivery Runs', 'autonomous-content-bot' ) . '</a></p>';
            return;
        }

        $customer = class_exists( 'ACB_Customer_Manager' ) ? ACB_Customer_Manager::get( (int) $run['customer_id'] ) : null;
        $badge    = self::badge_for_run( $run );

        echo '<p><a href="' . esc_url( $back_url ) . '">&larr; ' . esc_html__( 'Back to Delivery Runs', 'autonomous-content-bot' ) . '</a></p>';

        echo '<h2>' . esc_html( (string) ( $run['title'] ?? '' ) ) . ' <span class="acb-run-badge" style="' . esc_attr( self::badge_style( $badge['class'] ) ) . '">' . esc_html( $badge['label'] ) . '</span></h2>';

        echo '<table class="form-table" role="presentation"><tbody>';
        self::detail_row( __( 'Customer', 'autonomous-content-bot' ), $customer['name'] ?? ( '#' . (int) $run['customer_id'] ) );
        self::detail_row( __( 'Roadmap Slot', 'autonomous-content-bot' ), $run['roadmap_slot'] ?? '' );
        self::detail_row( __( 'Pipeline Stage', 'autonomous-content-bot' ), $run['pipeline_status'] ?? '' );
        self::detail_row( __( 'Workflow Status', 'autonomous-content-bot' ), $run['workflow_status'] ?? '' );
        self::detail_row( __( 'Approval State', 'autonomous-content-bot' ), $run['approval_state'] ?? '' );
        self::detail_row( __( 'Created', 'autonomous-content-bot' ), $run['created_at'] ?? '' );
        self::detail_row( __( 'Last Updated', 'autonomous-content-bot' ), $run['updated_at'] ?? '' );
        echo '</tbody></table>';

        echo '<h3>' . esc_html__( 'Recorded Gate Results', 'autonomous-content-bot' ) . '</h3>';
        echo '<p class="description">' . esc_html__( 'Best-effort reconstruction from the stored quality report; the pipeline does not persist a timestamped stage-by-stage log.', 'autonomous-content-bot' ) . '</p>';
        $report = is_array( $run['quality_report'] ?? null ) ? $run['quality_report'] : array();
        if ( empty( $report ) ) {
            echo '<p>' . esc_html__( 'No quality-gate report recorded yet for this run.', 'autonomous-content-bot' ) . '</p>';
        } else {
            echo '<pre class="acb-run-evidence">' . esc_html( (string) wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
        }

        echo '<h3>' . esc_html__( 'Errors (full text)', 'autonomous-content-bot' ) . '</h3>';
        $errors = self::collect_error_messages( $run );
        if ( empty( $errors ) ) {
            echo '<p>' . esc_html__( 'No recorded gate errors for this run.', 'autonomous-content-bot' ) . '</p>';
        } else {
            echo '<ul>';
            foreach ( $errors as $err ) {
                echo '<li>' . esc_html( $err ) . '</li>';
            }
            echo '</ul>';
        }

        echo '<h3>' . esc_html__( 'Delivery Gate Evidence', 'autonomous-content-bot' ) . '</h3>';
        if ( class_exists( 'ACB_Article_Run_Delivery_Evidence' ) ) {
            $evidence = ACB_Article_Run_Delivery_Evidence::resolve( $run );
            echo '<pre class="acb-run-evidence">' . esc_html( (string) wp_json_encode( $evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre>';
        } else {
            echo '<p>' . esc_html__( 'Delivery evidence resolver unavailable.', 'autonomous-content-bot' ) . '</p>';
        }

        self::render_actions( $run );
    }

    private static function detail_row( string $label, $value ): void {
        echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
    }

    private static function render_actions( array $run ): void {
        echo '<h3>' . esc_html__( 'Actions', 'autonomous-content-bot' ) . '</h3>';

        $map   = self::stage_pipeline_map();
        $stage = (string) ( $run['pipeline_status'] ?? '' );

        if ( isset( $map[ $stage ] ) ) {
            $entry = $map[ $stage ];
            echo '<form method="post" style="margin-bottom:12px;">';
            wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
            echo '<input type="hidden" name="acb_runs_action" value="advance" />';
            echo '<input type="hidden" name="run_id" value="' . esc_attr( (int) $run['id'] ) . '" />';
            echo '<p>' . sprintf(
                /* translators: %s: pipeline entry point label */
                esc_html__( 'Run %s. This calls the exact same pipeline entry point the CLI ops scripts use for this stage.', 'autonomous-content-bot' ),
                esc_html( $entry['label'] )
            ) . '</p>';
            echo '<label><input type="checkbox" name="dry_run" value="1" /> ' . esc_html__( 'Dry run (skip draft update)', 'autonomous-content-bot' ) . '</label> ';
            echo '<label><input type="checkbox" name="guard_only" value="1" /> ' . esc_html__( 'Guard validation only', 'autonomous-content-bot' ) . '</label> ';
            submit_button( __( 'Advance / Retry Stage', 'autonomous-content-bot' ), 'primary', 'submit', false );
            echo '</form>';
        } else {
            echo '<p>' . esc_html__( 'No generic pipeline entry point is wired for this stage in the current product (the corresponding pipeline class is hardcoded to a single historical run and is not safely callable for an arbitrary run here); this operation remains CLI-only. See the CLI-vs-UI coverage evidence for detail.', 'autonomous-content-bot' ) . '</p>';
        }

        $report      = is_array( $run['quality_report'] ?? null ) ? $run['quality_report'] : array();
        $approval    = (string) ( $run['approval_state'] ?? '' );
        $can_approve = ! empty( $report['gates_passed'] ) && $approval !== ACB_Article_Run::APPROVAL_APPROVED;

        if ( $can_approve ) {
            echo '<form method="post">';
            wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
            echo '<input type="hidden" name="acb_runs_action" value="approve" />';
            echo '<input type="hidden" name="run_id" value="' . esc_attr( (int) $run['id'] ) . '" />';
            submit_button( __( 'Approve Run', 'autonomous-content-bot' ), 'secondary', 'submit', false );
            echo '</form>';
        } elseif ( $approval === ACB_Article_Run::APPROVAL_APPROVED ) {
            echo '<p>' . esc_html__( 'This run is already approved.', 'autonomous-content-bot' ) . '</p>';
        } else {
            echo '<p>' . esc_html__( 'Approval is unavailable until mandatory quality gates have passed.', 'autonomous-content-bot' ) . '</p>';
        }
    }

    // ------------------------------------------------------------ actions

    /**
     * Handle a submitted admin-screen action. Pure of $_POST access so it
     * is directly unit-testable (auth-refusal + call-map assertions).
     *
     * @param array $post    Unslashed $_POST data.
     * @param bool  $capable Whether the current user holds self::CAPABILITY.
     * @return array{type:string,message:string}
     */
    public static function handle_action( array $post, bool $capable ): array {
        if ( ! $capable ) {
            return array(
                'type'    => 'error',
                'message' => __( 'You do not have permission to perform this action.', 'autonomous-content-bot' ),
            );
        }

        $nonce = (string) ( $post[ self::NONCE_FIELD ] ?? '' );
        if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
            return array(
                'type'    => 'error',
                'message' => __( 'Security check failed. Please reload the page and try again.', 'autonomous-content-bot' ),
            );
        }

        $action = sanitize_text_field( (string) ( $post['acb_runs_action'] ?? '' ) );
        $run_id = absint( $post['run_id'] ?? 0 );

        $run = ( $run_id > 0 && class_exists( 'ACB_Article_Run' ) ) ? ACB_Article_Run::get( $run_id ) : null;
        if ( ! $run ) {
            return array(
                'type'    => 'error',
                'message' => __( 'Article run not found.', 'autonomous-content-bot' ),
            );
        }

        switch ( $action ) {
            case 'approve':
                return self::do_approve( $run );
            case 'advance':
                return self::do_advance( $run, $post );
            default:
                return array(
                    'type'    => 'error',
                    'message' => __( 'Unknown action.', 'autonomous-content-bot' ),
                );
        }
    }

    private static function do_approve( array $run ): array {
        $result = ACB_Article_Run::approve( (int) $run['id'], get_current_user_id() );
        if ( is_wp_error( $result ) ) {
            return array(
                'type'    => 'error',
                'message' => sprintf(
                    /* translators: 1: error code, 2: error message */
                    __( 'Approval failed: [%1$s] %2$s', 'autonomous-content-bot' ),
                    $result->get_error_code(),
                    $result->get_error_message()
                ),
            );
        }
        return array(
            'type'    => 'success',
            'message' => __( 'Run approved.', 'autonomous-content-bot' ),
        );
    }

    private static function do_advance( array $run, array $post ): array {
        $map   = self::stage_pipeline_map();
        $stage = (string) ( $run['pipeline_status'] ?? '' );

        if ( ! isset( $map[ $stage ] ) ) {
            return array(
                'type'    => 'error',
                'message' => sprintf(
                    /* translators: %s: pipeline stage key */
                    __( 'No pipeline entry point is mapped for stage "%s".', 'autonomous-content-bot' ),
                    $stage
                ),
            );
        }

        $entry       = $map[ $stage ];
        $customer_id = (int) $run['customer_id'];
        $run_id      = (int) $run['id'];
        $options     = array(
            'dry_run'    => ! empty( $post['dry_run'] ),
            'guard_only' => ! empty( $post['guard_only'] ),
        );

        $result = call_user_func( $entry['callable'], $customer_id, $run_id, $options );

        if ( is_wp_error( $result ) ) {
            return array(
                'type'    => 'error',
                'message' => sprintf(
                    /* translators: 1: pipeline label, 2: error code, 3: error message */
                    __( '%1$s failed: [%2$s] %3$s', 'autonomous-content-bot' ),
                    $entry['label'],
                    $result->get_error_code(),
                    $result->get_error_message()
                ),
            );
        }

        return array(
            'type'    => 'success',
            'message' => sprintf(
                /* translators: %s: pipeline entry point label */
                __( '%s completed.', 'autonomous-content-bot' ),
                $entry['label']
            ),
        );
    }

    /**
     * Stage => pipeline entry point map for the generic Advance/Retry
     * action. Deliberately limited to ACB_Customer_M12_Pipeline::execute()
     * — the only M1.1/M1.2 pipeline class genuinely parameterized by
     * run_id (the M1.2 quality-generation CLI ops script under scripts/
     * calls it with the identical signature: `execute( $customer_id,
     * $run_id, array( 'dry_run' => ..., 'guard_only' => ... ) )`).
     */
    public static function stage_pipeline_map(): array {
        $callable = array( 'ACB_Customer_M12_Pipeline', 'execute' );
        $label    = __( 'M1.2 Quality Generation', 'autonomous-content-bot' );

        return array(
            ACB_Article_Run::STAGE_BRIEF    => array( 'label' => $label, 'callable' => $callable ),
            ACB_Article_Run::STAGE_RESEARCH => array( 'label' => $label, 'callable' => $callable ),
            ACB_Article_Run::STAGE_DRAFT    => array( 'label' => $label, 'callable' => $callable ),
        );
    }

    // -------------------------------------------------------- pure helpers

    public static function status_filter_options(): array {
        return array(
            ''          => __( 'All statuses', 'autonomous-content-bot' ),
            'attention' => __( 'Attention', 'autonomous-content-bot' ),
            'success'   => __( 'Completed / Approved', 'autonomous-content-bot' ),
            'warning'   => __( 'Ready for Approval', 'autonomous-content-bot' ),
            'info'      => __( 'In Progress', 'autonomous-content-bot' ),
            'neutral'   => __( 'Unknown', 'autonomous-content-bot' ),
        );
    }

    /**
     * Filter a run list by customer_id and/or badge status. Pure —
     * no I/O, directly testable with fixture arrays.
     */
    public static function filter_runs( array $runs, array $filters ): array {
        $customer_id = (int) ( $filters['customer_id'] ?? 0 );
        $status      = (string) ( $filters['status'] ?? '' );

        return array_values(
            array_filter(
                $runs,
                static function ( $run ) use ( $customer_id, $status ) {
                    if ( $customer_id > 0 && (int) ( $run['customer_id'] ?? 0 ) !== $customer_id ) {
                        return false;
                    }
                    if ( $status === '' ) {
                        return true;
                    }
                    if ( $status === 'attention' ) {
                        return ACB_Runs_Page::is_attention( $run );
                    }
                    return ACB_Runs_Page::badge_for_run( $run )['class'] === $status;
                }
            )
        );
    }

    /**
     * Whether a run needs operator attention. Pure — no I/O.
     */
    public static function is_attention( array $run ): bool {
        if ( ( $run['workflow_status'] ?? '' ) === 'blocked' ) {
            return true;
        }
        if ( ( $run['pipeline_status'] ?? '' ) === ACB_Article_Run::STAGE_FAILED ) {
            return true;
        }
        if ( ( $run['approval_state'] ?? '' ) === ACB_Article_Run::APPROVAL_REJECTED ) {
            return true;
        }
        $report = is_array( $run['quality_report'] ?? null ) ? $run['quality_report'] : array();
        if ( array_key_exists( 'gates_passed', $report ) && empty( $report['gates_passed'] ) ) {
            return true;
        }
        return false;
    }

    /**
     * State-badge mapping for a run. Pure — no I/O, directly testable.
     *
     * @return array{label:string,class:string} class is one of
     *         error|success|warning|info|neutral.
     */
    public static function badge_for_run( array $run ): array {
        if ( self::is_attention( $run ) ) {
            return array(
                'label' => __( 'Attention', 'autonomous-content-bot' ),
                'class' => 'error',
            );
        }

        $pipeline = (string) ( $run['pipeline_status'] ?? '' );
        $workflow = (string) ( $run['workflow_status'] ?? '' );
        $approval = (string) ( $run['approval_state'] ?? '' );

        if ( $pipeline === ACB_Article_Run::STAGE_PUBLISHED ) {
            return array( 'label' => __( 'Published', 'autonomous-content-bot' ), 'class' => 'success' );
        }
        if ( $pipeline === ACB_Article_Run::STAGE_AUTHORIZED ) {
            return array( 'label' => __( 'Authorized', 'autonomous-content-bot' ), 'class' => 'success' );
        }
        if ( $approval === ACB_Article_Run::APPROVAL_APPROVED ) {
            return array( 'label' => __( 'Approved', 'autonomous-content-bot' ), 'class' => 'success' );
        }
        if ( $workflow === 'ready_for_approval' ) {
            return array( 'label' => __( 'Ready for Approval', 'autonomous-content-bot' ), 'class' => 'warning' );
        }
        if ( $workflow === 'running' ) {
            return array( 'label' => __( 'In Progress', 'autonomous-content-bot' ), 'class' => 'info' );
        }

        return array( 'label' => __( 'Unknown', 'autonomous-content-bot' ), 'class' => 'neutral' );
    }

    private static function badge_style( string $class ): string {
        $colors = array(
            'error'   => 'background:#f8d7da;color:#842029;padding:2px 8px;border-radius:3px;',
            'warning' => 'background:#fff3cd;color:#664d03;padding:2px 8px;border-radius:3px;',
            'success' => 'background:#d1e7dd;color:#0f5132;padding:2px 8px;border-radius:3px;',
            'info'    => 'background:#cfe2ff;color:#084298;padding:2px 8px;border-radius:3px;',
            'neutral' => 'background:#e2e3e5;color:#41464b;padding:2px 8px;border-radius:3px;',
        );
        return $colors[ $class ] ?? $colors['neutral'];
    }

    /**
     * Compact best-effort gate summary for the list view (full evidence is
     * in the detail view via ACB_Article_Run_Delivery_Evidence::resolve()).
     */
    private static function gate_summary_label( array $run ): string {
        if ( ! class_exists( 'ACB_Article_Run_Delivery_Evidence' ) ) {
            return '';
        }
        $evidence = ACB_Article_Run_Delivery_Evidence::resolve( $run );
        $parts    = array();
        foreach ( array( 'body_gate', 'image_gate', 'hebrew_llm_review', 'yoast_seo_gate', 'yoast_readability_gate' ) as $key ) {
            $gate = $evidence[ $key ] ?? array();
            if ( empty( $gate ) || ! is_array( $gate ) ) {
                continue;
            }
            $passed    = ! empty( $gate['passed'] ) || ( ( $gate['status'] ?? '' ) === 'pass' );
            $parts[]   = $key . ':' . ( $passed ? 'pass' : 'fail' );
        }
        return empty( $parts ) ? __( 'not run', 'autonomous-content-bot' ) : implode( ' ', $parts );
    }

    /**
     * Persisted gate-error messages for a run (from artifacts already
     * stored by the pipeline — no new pipeline logic, this only reads
     * existing artifact keys).
     */
    public static function collect_error_messages( array $run ): array {
        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $messages  = array();
        foreach ( array( 'hebrew_editorial', 'word_count_gate', 'seo_aeo_metadata', 'image_manifest', 'internal_link_plan' ) as $key ) {
            $gate = $artifacts[ $key ] ?? array();
            if ( is_array( $gate ) && ! empty( $gate['errors'] ) && is_array( $gate['errors'] ) ) {
                foreach ( $gate['errors'] as $err ) {
                    $messages[] = $key . ': ' . ( is_string( $err ) ? $err : (string) wp_json_encode( $err ) );
                }
            }
        }
        return $messages;
    }

    private static function error_excerpt( array $run ): string {
        $errors = self::collect_error_messages( $run );
        if ( empty( $errors ) ) {
            return '';
        }
        $joined = implode( '; ', $errors );
        return mb_strlen( $joined ) > 140 ? mb_substr( $joined, 0, 137 ) . '...' : $joined;
    }
}

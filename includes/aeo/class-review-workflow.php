<?php
/**
 * Human Review & Approval Workflow
 *
 * Manages the review queue for AI-generated content before publishing.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Review_Workflow
 *
 * Handles human review queue, approval/rejection, and notifications.
 */
class ACB_Review_Workflow {

    /**
     * Post meta key for review status.
     */
    const META_REVIEW_STATUS = '_acb_review_status';

    /**
     * Post meta key for review history.
     */
    const META_REVIEW_HISTORY = '_acb_review_history';

    /**
     * Post meta key for reviewer ID.
     */
    const META_REVIEWER_ID = '_acb_reviewer_id';

    /**
     * Post meta key for review notes.
     */
    const META_REVIEW_NOTES = '_acb_review_notes';

    /**
     * Review statuses.
     */
    const STATUS_PENDING = 'pending_review';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_REVISION_REQUESTED = 'revision_requested';

    /**
     * Singleton instance.
     *
     * @var ACB_Review_Workflow
     */
    protected static $_instance = null;

    /**
     * Settings.
     *
     * @var array
     */
    private $settings;

    /**
     * Get singleton instance.
     *
     * @return ACB_Review_Workflow
     */
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->load_settings();
        $this->init_hooks();
    }

    /**
     * Load settings.
     */
    private function load_settings() {
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $defaults = array(
            'enable_review_workflow'    => false,
            'require_review_quality_fail' => true,  // Require review if quality gate fails
            'require_review_all'        => false,   // Require review for all content
            'auto_approve_score'        => 90,      // Auto-approve if quality score >= this
            'notify_on_pending'         => true,
            'notify_on_approval'        => true,
            'reviewer_emails'           => '',      // Comma-separated emails
            'review_capability'         => 'edit_others_posts',
        );
        $this->settings = wp_parse_args( $aeo_options['review_workflow'] ?? array(), $defaults );
        $cap = $this->settings['review_capability'] ?? 'edit_others_posts';
        $allowed_caps = array( 'edit_others_posts', 'manage_options', 'publish_posts' );
        $this->settings['review_capability'] = in_array( $cap, $allowed_caps, true )
            ? $cap
            : 'edit_others_posts';
    }

    /**
     * Initialize hooks.
     */
    private function init_hooks() {
        // Admin post actions
        add_action( 'admin_post_acb_approve_post', array( $this, 'handle_approve_post' ) );
        add_action( 'admin_post_acb_reject_post', array( $this, 'handle_reject_post' ) );
        add_action( 'admin_post_acb_request_revision', array( $this, 'handle_request_revision' ) );

        // Add review status column to posts list
        add_filter( 'manage_posts_columns', array( $this, 'add_review_column' ) );
        add_action( 'manage_posts_custom_column', array( $this, 'render_review_column' ), 10, 2 );

        // Add post row actions
        add_filter( 'post_row_actions', array( $this, 'add_row_actions' ), 10, 2 );

        // Add meta box on post edit screen
        add_action( 'add_meta_boxes', array( $this, 'add_review_meta_box' ) );

        // AJAX handlers
        add_action( 'wp_ajax_acb_quick_approve', array( $this, 'ajax_quick_approve' ) );
        add_action( 'wp_ajax_acb_quick_reject', array( $this, 'ajax_quick_reject' ) );
    }

    /**
     * Check if review is required for a post.
     *
     * @param int   $post_id       Post ID.
     * @param array $quality_result Quality gate result.
     * @return bool
     */
    public function requires_review( int $post_id, array $quality_result = array() ): bool {
        if ( ! $this->settings['enable_review_workflow'] ) {
            return false;
        }

        // Always require review for all content
        if ( $this->settings['require_review_all'] ) {
            return true;
        }

        // Require review if quality gate failed
        if ( $this->settings['require_review_quality_fail'] ) {
            $quality_passed = $quality_result['passed'] ?? true;
            if ( ! $quality_passed ) {
                return true;
            }
        }

        // Auto-approve if score is high enough
        $score = $quality_result['score_percent'] ?? 0;
        if ( $score >= $this->settings['auto_approve_score'] ) {
            return false;
        }

        return false;
    }

    /**
     * Submit post for review.
     *
     * @param int    $post_id       Post ID.
     * @param array  $quality_result Quality gate result.
     * @param string $notes         Optional notes.
     * @return bool
     */
    public function submit_for_review( int $post_id, array $quality_result = array(), string $notes = '' ): bool {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }

        // Set review status
        update_post_meta( $post_id, self::META_REVIEW_STATUS, self::STATUS_PENDING );

        // Add to history
        $this->add_history_entry( $post_id, 'submitted', array(
            'quality_score' => $quality_result['score_percent'] ?? null,
            'quality_passed' => $quality_result['passed'] ?? null,
            'notes' => $notes,
        ) );

        // Store quality result for reviewer reference
        if ( ! empty( $quality_result ) ) {
            update_post_meta( $post_id, '_acb_review_quality_result', $quality_result );
        }

        // Send notification
        if ( $this->settings['notify_on_pending'] ) {
            $this->send_pending_notification( $post_id );
        }

        acb_log( 'info', sprintf( 'Post %d submitted for human review', $post_id ) );

        return true;
    }

    /**
     * Approve a post.
     *
     * @param int    $post_id     Post ID.
     * @param int    $reviewer_id Reviewer user ID.
     * @param string $notes       Approval notes.
     * @param bool   $publish     Whether to publish immediately.
     * @return bool
     */
    public function approve_post( int $post_id, int $reviewer_id, string $notes = '', bool $publish = true ): bool {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }

        // Update review status
        update_post_meta( $post_id, self::META_REVIEW_STATUS, self::STATUS_APPROVED );
        update_post_meta( $post_id, self::META_REVIEWER_ID, $reviewer_id );
        if ( ! empty( $notes ) ) {
            update_post_meta( $post_id, self::META_REVIEW_NOTES, $notes );
        }

        // Add to history
        $this->add_history_entry( $post_id, 'approved', array(
            'reviewer_id' => $reviewer_id,
            'notes' => $notes,
            'published' => $publish,
        ) );

        // Publish if requested
        if ( $publish ) {
            wp_update_post( array(
                'ID'          => $post_id,
                'post_status' => 'publish',
            ) );
        }

        // Send notification
        if ( $this->settings['notify_on_approval'] ) {
            $this->send_approval_notification( $post_id, $reviewer_id );
        }

        acb_log( 'info', sprintf( 'Post %d approved by user %d', $post_id, $reviewer_id ) );

        return true;
    }

    /**
     * Reject a post.
     *
     * @param int    $post_id     Post ID.
     * @param int    $reviewer_id Reviewer user ID.
     * @param string $reason      Rejection reason.
     * @param bool   $trash       Whether to trash the post.
     * @return bool
     */
    public function reject_post( int $post_id, int $reviewer_id, string $reason = '', bool $trash = false ): bool {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }

        // Update review status
        update_post_meta( $post_id, self::META_REVIEW_STATUS, self::STATUS_REJECTED );
        update_post_meta( $post_id, self::META_REVIEWER_ID, $reviewer_id );
        update_post_meta( $post_id, self::META_REVIEW_NOTES, $reason );

        // Add to history
        $this->add_history_entry( $post_id, 'rejected', array(
            'reviewer_id' => $reviewer_id,
            'reason' => $reason,
            'trashed' => $trash,
        ) );

        // Trash if requested
        if ( $trash ) {
            wp_trash_post( $post_id );
        }

        acb_log( 'info', sprintf( 'Post %d rejected by user %d: %s', $post_id, $reviewer_id, $reason ) );

        return true;
    }

    /**
     * Request revision for a post.
     *
     * @param int    $post_id     Post ID.
     * @param int    $reviewer_id Reviewer user ID.
     * @param string $feedback    Revision feedback.
     * @return bool
     */
    public function request_revision( int $post_id, int $reviewer_id, string $feedback ): bool {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return false;
        }

        // Update review status
        update_post_meta( $post_id, self::META_REVIEW_STATUS, self::STATUS_REVISION_REQUESTED );
        update_post_meta( $post_id, self::META_REVIEWER_ID, $reviewer_id );
        update_post_meta( $post_id, self::META_REVIEW_NOTES, $feedback );

        // Add to history
        $this->add_history_entry( $post_id, 'revision_requested', array(
            'reviewer_id' => $reviewer_id,
            'feedback' => $feedback,
        ) );

        acb_log( 'info', sprintf( 'Revision requested for post %d by user %d', $post_id, $reviewer_id ) );

        return true;
    }

    /**
     * Get posts pending review.
     *
     * @param int $limit Max posts to return.
     * @return array
     */
    public function get_pending_posts( int $limit = 50 ): array {
        $args = array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'draft',
            'posts_per_page' => $limit,
            'meta_query'     => array(
                array(
                    'key'   => self::META_REVIEW_STATUS,
                    'value' => self::STATUS_PENDING,
                ),
                array(
                    'key'   => '_acb_generated',
                    'value' => '1',
                ),
            ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        $query = new WP_Query( $args );
        return $query->posts;
    }

    /**
     * Get review queue count.
     *
     * @return int
     */
    public function get_pending_count(): int {
        global $wpdb;

        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id
             INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id
             WHERE p.post_status = 'draft'
             AND pm1.meta_key = %s AND pm1.meta_value = %s
             AND pm2.meta_key = '_acb_generated' AND pm2.meta_value = '1'",
            self::META_REVIEW_STATUS,
            self::STATUS_PENDING
        ) );
    }

    /**
     * Get review status for a post.
     *
     * @param int $post_id Post ID.
     * @return string|null
     */
    public function get_review_status( int $post_id ): ?string {
        return get_post_meta( $post_id, self::META_REVIEW_STATUS, true ) ?: null;
    }

    /**
     * Get review history for a post.
     *
     * @param int $post_id Post ID.
     * @return array
     */
    public function get_review_history( int $post_id ): array {
        return get_post_meta( $post_id, self::META_REVIEW_HISTORY, true ) ?: array();
    }

    /**
     * Add entry to review history.
     *
     * @param int    $post_id Post ID.
     * @param string $action  Action taken.
     * @param array  $data    Additional data.
     */
    private function add_history_entry( int $post_id, string $action, array $data = array() ) {
        $history = $this->get_review_history( $post_id );
        $history[] = array_merge( array(
            'action'    => $action,
            'timestamp' => current_time( 'mysql' ),
            'user_id'   => get_current_user_id(),
        ), $data );
        update_post_meta( $post_id, self::META_REVIEW_HISTORY, $history );
    }

    /**
     * Send pending review notification.
     *
     * @param int $post_id Post ID.
     */
    private function send_pending_notification( int $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            return;
        }

        $recipients = $this->get_reviewer_emails();
        if ( empty( $recipients ) ) {
            return;
        }

        $site_name = get_bloginfo( 'name' );
        $subject = sprintf( '[%s] New Content Pending Review: %s', $site_name, $post->post_title );

        $quality_result = get_post_meta( $post_id, '_acb_review_quality_result', true );
        $quality_score = $quality_result['score_percent'] ?? 'N/A';

        $edit_link = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
        $review_link = add_query_arg( array( 'page' => 'acb-optimizer', 'subtab' => 'review', 'post_id' => $post_id ), admin_url( 'admin.php' ) );

        $body = sprintf(
            "A new AI-generated article is pending your review.\n\n" .
            "Title: %s\n" .
            "Quality Score: %s%%\n\n" .
            "Edit Post: %s\n" .
            "Review Queue: %s\n\n" .
            "Please review and approve or reject this content.",
            $post->post_title,
            $quality_score,
            $edit_link,
            $review_link
        );

        wp_mail( $recipients, $subject, $body );
    }

    /**
     * Send approval notification.
     *
     * @param int $post_id     Post ID.
     * @param int $reviewer_id Reviewer ID.
     */
    private function send_approval_notification( int $post_id, int $reviewer_id ) {
        $admin_email = get_option( 'admin_email' );
        $post = get_post( $post_id );
        $reviewer = get_user_by( 'id', $reviewer_id );

        if ( ! $post || ! $reviewer ) {
            return;
        }

        $site_name = get_bloginfo( 'name' );
        $subject = sprintf( '[%s] Content Approved: %s', $site_name, $post->post_title );

        $body = sprintf(
            "The following AI-generated content has been approved and published.\n\n" .
            "Title: %s\n" .
            "Approved by: %s\n" .
            "View: %s\n",
            $post->post_title,
            $reviewer->display_name,
            get_permalink( $post_id )
        );

        wp_mail( $admin_email, $subject, $body );
    }

    /**
     * Get reviewer email addresses.
     *
     * @return array
     */
    private function get_reviewer_emails(): array {
        $emails = array();

        // Custom reviewer emails
        if ( ! empty( $this->settings['reviewer_emails'] ) ) {
            $custom_emails = array_map( 'trim', explode( ',', $this->settings['reviewer_emails'] ) );
            $emails = array_merge( $emails, array_filter( $custom_emails, 'is_email' ) );
        }

        // Fall back to admin email
        if ( empty( $emails ) ) {
            $emails[] = get_option( 'admin_email' );
        }

        return array_unique( $emails );
    }

    /**
     * Handle approve post action.
     */
    public function handle_approve_post() {
        check_admin_referer( 'acb_approve_post' );
        if ( ! current_user_can( $this->settings['review_capability'] ) ) {
            wp_die( __( 'You do not have permission to approve content.', 'autonomous-content-bot' ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $notes = sanitize_textarea_field( $_POST['review_notes'] ?? '' );
        $publish = ! empty( $_POST['publish_immediately'] );

        if ( ! $post_id ) {
            wp_die( __( 'Invalid post ID.', 'autonomous-content-bot' ) );
        }

        $this->approve_post( $post_id, get_current_user_id(), $notes, $publish );

        wp_redirect( add_query_arg( array(
            'page'   => 'acb-optimizer',
            'subtab' => 'review',
            'status' => 'approved',
        ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle reject post action.
     */
    public function handle_reject_post() {
        check_admin_referer( 'acb_reject_post' );
        if ( ! current_user_can( $this->settings['review_capability'] ) ) {
            wp_die( __( 'You do not have permission to reject content.', 'autonomous-content-bot' ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $reason = sanitize_textarea_field( $_POST['rejection_reason'] ?? '' );
        $trash = ! empty( $_POST['trash_post'] );

        if ( ! $post_id ) {
            wp_die( __( 'Invalid post ID.', 'autonomous-content-bot' ) );
        }

        $this->reject_post( $post_id, get_current_user_id(), $reason, $trash );

        wp_redirect( add_query_arg( array(
            'page'   => 'acb-optimizer',
            'subtab' => 'review',
            'status' => 'rejected',
        ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Handle request revision action.
     */
    public function handle_request_revision() {
        check_admin_referer( 'acb_request_revision' );
        if ( ! current_user_can( $this->settings['review_capability'] ) ) {
            wp_die( __( 'You do not have permission to request revisions.', 'autonomous-content-bot' ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $feedback = sanitize_textarea_field( $_POST['revision_feedback'] ?? '' );

        if ( ! $post_id || empty( $feedback ) ) {
            wp_die( __( 'Invalid request. Post ID and feedback are required.', 'autonomous-content-bot' ) );
        }

        $this->request_revision( $post_id, get_current_user_id(), $feedback );

        wp_redirect( add_query_arg( array(
            'page'   => 'acb-optimizer',
            'subtab' => 'review',
            'status' => 'revision_requested',
        ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * AJAX quick approve.
     */
    public function ajax_quick_approve() {
        check_ajax_referer( 'acb_review_nonce', 'nonce' );

        if ( ! current_user_can( $this->settings['review_capability'] ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied' ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => 'Invalid post ID' ) );
        }

        $result = $this->approve_post( $post_id, get_current_user_id(), 'Quick approved', true );

        if ( $result ) {
            wp_send_json_success( array(
                'message'  => 'Post approved and published',
                'post_url' => get_permalink( $post_id ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to approve post' ) );
        }
    }

    /**
     * AJAX quick reject.
     */
    public function ajax_quick_reject() {
        check_ajax_referer( 'acb_review_nonce', 'nonce' );

        if ( ! current_user_can( $this->settings['review_capability'] ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied' ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $reason = sanitize_text_field( $_POST['reason'] ?? 'Quick rejected' );

        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => 'Invalid post ID' ) );
        }

        $result = $this->reject_post( $post_id, get_current_user_id(), $reason, false );

        if ( $result ) {
            wp_send_json_success( array( 'message' => 'Post rejected' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to reject post' ) );
        }
    }

    /**
     * Add review column to posts list.
     *
     * @param array $columns Existing columns.
     * @return array
     */
    public function add_review_column( array $columns ): array {
        $new_columns = array();
        foreach ( $columns as $key => $value ) {
            $new_columns[ $key ] = $value;
            if ( 'title' === $key ) {
                $new_columns['acb_review'] = __( 'Review Status', 'autonomous-content-bot' );
            }
        }
        return $new_columns;
    }

    /**
     * Render review column content.
     *
     * @param string $column  Column name.
     * @param int    $post_id Post ID.
     */
    public function render_review_column( string $column, int $post_id ) {
        if ( 'acb_review' !== $column ) {
            return;
        }

        $is_generated = get_post_meta( $post_id, '_acb_generated', true );
        if ( ! $is_generated ) {
            echo '—';
            return;
        }

        $status = $this->get_review_status( $post_id );
        if ( ! $status ) {
            echo '<span style="color: #50575e;">—</span>';
            return;
        }

        $status_labels = array(
            self::STATUS_PENDING            => array( 'label' => __( 'Pending', 'autonomous-content-bot' ), 'color' => '#dba617' ),
            self::STATUS_APPROVED           => array( 'label' => __( 'Approved', 'autonomous-content-bot' ), 'color' => '#00a32a' ),
            self::STATUS_REJECTED           => array( 'label' => __( 'Rejected', 'autonomous-content-bot' ), 'color' => '#d63638' ),
            self::STATUS_REVISION_REQUESTED => array( 'label' => __( 'Revision', 'autonomous-content-bot' ), 'color' => '#2271b1' ),
        );

        $info = $status_labels[ $status ] ?? array( 'label' => $status, 'color' => '#50575e' );
        printf(
            '<span style="color: %s; font-weight: 500;">%s</span>',
            esc_attr( $info['color'] ),
            esc_html( $info['label'] )
        );
    }

    /**
     * Add row actions for review.
     *
     * @param array   $actions Existing actions.
     * @param WP_Post $post    Post object.
     * @return array
     */
    public function add_row_actions( array $actions, WP_Post $post ): array {
        $is_generated = get_post_meta( $post->ID, '_acb_generated', true );
        $status = $this->get_review_status( $post->ID );

        if ( $is_generated && self::STATUS_PENDING === $status && current_user_can( $this->settings['review_capability'] ) ) {
            $review_url = add_query_arg( array( 'page' => 'acb-optimizer', 'subtab' => 'review', 'post_id' => $post->ID ), admin_url( 'admin.php' ) );
            $actions['acb_review'] = sprintf(
                '<a href="%s" style="color: #2271b1; font-weight: 500;">%s</a>',
                esc_url( $review_url ),
                __( 'Review', 'autonomous-content-bot' )
            );
        }

        return $actions;
    }

    /**
     * Add review meta box.
     */
    public function add_review_meta_box() {
        $screen = get_current_screen();
        if ( ! $screen || ! in_array( $screen->post_type, array( 'post', 'page' ), true ) ) {
            return;
        }

        global $post;
        if ( ! $post ) {
            return;
        }

        $is_generated = get_post_meta( $post->ID, '_acb_generated', true );
        if ( ! $is_generated ) {
            return;
        }

        add_meta_box(
            'acb_review_status',
            __( 'ACB Review Status', 'autonomous-content-bot' ),
            array( $this, 'render_review_meta_box' ),
            array( 'post', 'page' ),
            'side',
            'high'
        );
    }

    /**
     * Render review meta box.
     *
     * @param WP_Post $post Post object.
     */
    public function render_review_meta_box( WP_Post $post ) {
        $status = $this->get_review_status( $post->ID );
        $history = $this->get_review_history( $post->ID );
        $quality_result = get_post_meta( $post->ID, '_acb_review_quality_result', true );

        $status_labels = array(
            self::STATUS_PENDING            => __( 'Pending Review', 'autonomous-content-bot' ),
            self::STATUS_APPROVED           => __( 'Approved', 'autonomous-content-bot' ),
            self::STATUS_REJECTED           => __( 'Rejected', 'autonomous-content-bot' ),
            self::STATUS_REVISION_REQUESTED => __( 'Revision Requested', 'autonomous-content-bot' ),
        );

        echo '<div class="acb-review-meta-box">';

        // Current status
        if ( $status ) {
            printf(
                '<p><strong>%s:</strong> %s</p>',
                esc_html__( 'Status', 'autonomous-content-bot' ),
                esc_html( $status_labels[ $status ] ?? $status )
            );
        }

        // Quality score
        if ( ! empty( $quality_result['score_percent'] ) ) {
            printf(
                '<p><strong>%s:</strong> %d%%</p>',
                esc_html__( 'Quality Score', 'autonomous-content-bot' ),
                $quality_result['score_percent']
            );
        }

        // Review notes
        $notes = get_post_meta( $post->ID, self::META_REVIEW_NOTES, true );
        if ( $notes ) {
            printf(
                '<p><strong>%s:</strong><br>%s</p>',
                esc_html__( 'Notes', 'autonomous-content-bot' ),
                esc_html( $notes )
            );
        }

        // Quick actions for pending posts
        if ( self::STATUS_PENDING === $status && current_user_can( $this->settings['review_capability'] ) ) {
            ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="acb_approve_post">
                <input type="hidden" name="post_id" value="<?php echo esc_attr( (int) $post->ID ); ?>">
                <input type="hidden" name="publish_immediately" value="1">
                <?php wp_nonce_field( 'acb_approve_post' ); ?>
                <p>
                    <button type="submit" class="button button-primary">
                        <?php esc_html_e( 'Approve & Publish', 'autonomous-content-bot' ); ?>
                    </button>
                </p>
            </form>
            <?php
        }

        // History
        if ( ! empty( $history ) ) {
            echo '<hr><p><strong>' . esc_html__( 'History', 'autonomous-content-bot' ) . ':</strong></p>';
            echo '<ul style="font-size: 12px; margin: 0; padding-left: 15px;">';
            foreach ( array_slice( array_reverse( $history ), 0, 5 ) as $entry ) {
                $user = get_user_by( 'id', $entry['user_id'] ?? 0 );
                $user_name = $user ? $user->display_name : __( 'System', 'autonomous-content-bot' );
                printf(
                    '<li>%s - %s (%s)</li>',
                    esc_html( ucfirst( str_replace( '_', ' ', $entry['action'] ) ) ),
                    esc_html( $user_name ),
                    esc_html( $entry['timestamp'] )
                );
            }
            echo '</ul>';
        }

        echo '</div>';
    }

    /**
     * Get settings.
     *
     * @return array
     */
    public function get_settings(): array {
        return $this->settings;
    }

    /**
     * Check if workflow is enabled.
     *
     * @return bool
     */
    public function is_enabled(): bool {
        return ! empty( $this->settings['enable_review_workflow'] );
    }
}

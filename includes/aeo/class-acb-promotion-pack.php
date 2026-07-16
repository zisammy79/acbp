<?php
/**
 * Promotion Pack (Async)
 *
 * Generates social promotion snippets asynchronously on publish.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Promotion_Pack {

    const GENERATE_HOOK = 'acb_generate_promotion_pack';
    const META_PACK     = '_acb_promotion_pack';
    const META_STATUS   = '_acb_promotion_pack_generated'; // 'pending' | '1' | 'failed'

    protected static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'transition_post_status', array( $this, 'on_publish' ), 20, 3 );
        add_action( self::GENERATE_HOOK, array( $this, 'generate_pack' ) );
        add_action( 'wp_ajax_acb_regenerate_promotion_pack', array( $this, 'ajax_regenerate' ) );
        add_action( 'wp_ajax_acb_generate_promotion_pack_now', array( $this, 'ajax_generate_now' ) );
    }

    public function on_publish( string $new_status, string $old_status, WP_Post $post ): void {
        if ( $new_status !== 'publish' || $old_status === 'publish' ) {
            return;
        }
        if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
            return;
        }

        $existing = get_post_meta( $post->ID, self::META_STATUS, true );
        if ( $existing === '1' || $existing === 'pending' ) {
            return;
        }
        if ( wp_next_scheduled( self::GENERATE_HOOK, array( $post->ID ) ) ) {
            return;
        }

        update_post_meta( $post->ID, self::META_STATUS, 'pending' );
        wp_schedule_single_event( time() + 5, self::GENERATE_HOOK, array( $post->ID ) );
    }

    public function generate_pack( int $post_id ): void {
        $post = get_post( $post_id );
        if ( ! $post || $post->post_status !== 'publish' ) {
            return;
        }

        $options = get_option( 'acb_settings', array() );
        $llm_client = new ACB_LLM_Client( $options );
        $agent = new ACB_Social_Promotion_Agent( $llm_client, $options );

        try {
            $snippets = $agent->generate_preview_for_post( $post );
            if ( ! empty( $snippets ) ) {
                update_post_meta( $post_id, self::META_PACK, wp_json_encode( $snippets ) );
                update_post_meta( $post_id, self::META_STATUS, '1' );
            } else {
                update_post_meta( $post_id, self::META_STATUS, 'failed' );
                acb_log( 'warning', "Promotion pack empty for post {$post_id}" );
            }
        } catch ( Exception $e ) {
            update_post_meta( $post_id, self::META_STATUS, 'failed' );
            acb_log( 'error', 'Promotion pack failed for post ' . $post_id . ': ' . $e->getMessage() );
        }
    }

    public function ajax_regenerate(): void {
        check_ajax_referer( 'acb_promo_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid post.', 'autonomous-content-bot' ) ) );
        }

        delete_post_meta( $post_id, self::META_PACK );
        update_post_meta( $post_id, self::META_STATUS, 'pending' );
        if ( ! wp_next_scheduled( self::GENERATE_HOOK, array( $post_id ) ) ) {
            wp_schedule_single_event( time() + 5, self::GENERATE_HOOK, array( $post_id ) );
        }

        wp_send_json_success();
    }

    public function ajax_generate_now(): void {
        check_ajax_referer( 'acb_promo_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid post.', 'autonomous-content-bot' ) ) );
        }

        wp_clear_scheduled_hook( self::GENERATE_HOOK, array( $post_id ) );
        $this->generate_pack( $post_id );
        $status = get_post_meta( $post_id, self::META_STATUS, true );

        wp_send_json_success( array( 'status' => $status ) );
    }

    /**
     * Which social connections are configured vs missing, plus overall
     * enable state and the running "posts sent" count. Single source of
     * truth shared by the Cockpit "Social Promotion" widget and this
     * page's own prerequisites panel (ACBP-JOURNEY1 issue 6).
     *
     * @return array{
     *   social_enabled: bool,
     *   connections: array<string, array{label: string, configured: bool}>,
     *   any_configured: bool,
     *   posts_sent: int,
     * }
     */
    public static function get_connection_status(): array {
        $options = get_option( 'acb_settings', array() );

        $connections = array(
            'twitter'   => array(
                'label'      => __( 'Twitter/X', 'autonomous-content-bot' ),
                'configured' => ! empty( $options['twitter_api_key'] ),
            ),
            'linkedin'  => array(
                'label'      => __( 'LinkedIn', 'autonomous-content-bot' ),
                'configured' => ! empty( $options['linkedin_access_token'] ),
            ),
            'facebook'  => array(
                'label'      => __( 'Facebook', 'autonomous-content-bot' ),
                'configured' => ! empty( $options['facebook_page_id'] ) && ! empty( $options['facebook_page_access_token'] ),
            ),
            'instagram' => array(
                'label'      => __( 'Instagram', 'autonomous-content-bot' ),
                'configured' => ! empty( $options['instagram_business_id'] ) && ! empty( $options['facebook_page_access_token'] ),
            ),
        );

        $any_configured = false;
        foreach ( $connections as $connection ) {
            if ( $connection['configured'] ) {
                $any_configured = true;
                break;
            }
        }

        return array(
            'social_enabled' => ! empty( $options['enable_social_promotion'] ),
            'connections'    => $connections,
            'any_configured' => $any_configured,
            'posts_sent'     => (int) get_option( 'acb_social_posts_sent', 0 ),
        );
    }

    /**
     * Render the shared "purpose + prerequisites + one next step" panel
     * (ACBP-JOURNEY1 issue 6). Used at the top of this page and by the
     * Cockpit "Social Promotion" widget, so the two entry points to the
     * same feature explain it identically.
     *
     * @param string $context 'widget' (compact, Cockpit widget) or 'page' (full Promotion Pack page)
     */
    public static function render_prerequisites_panel( string $context = 'page' ): void {
        $status = self::get_connection_status();
        $settings_url = admin_url( 'admin.php?page=acb-settings' );
        ?>
        <p style="color: #50575e;">
            <?php esc_html_e( 'Promotion turns each published article into ready-to-post snippets for your social accounts -- sent automatically when a connected account is configured and enabled, or copied manually otherwise.', 'autonomous-content-bot' ); ?>
        </p>
        <div style="margin: 10px 0;">
            <?php foreach ( $status['connections'] as $connection ) : ?>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <?php if ( $connection['configured'] ) : ?>
                        <span style="color: #00a32a;" title="<?php esc_attr_e( 'Configured', 'autonomous-content-bot' ); ?>">&#10003;</span>
                    <?php else : ?>
                        <span style="color: #d63638;" title="<?php esc_attr_e( 'Not configured', 'autonomous-content-bot' ); ?>">&#10007;</span>
                    <?php endif; ?>
                    <span><?php echo esc_html( $connection['label'] ); ?></span>
                    <span style="color: #999; font-size: 12px;">
                        <?php echo $connection['configured'] ? esc_html__( 'connected', 'autonomous-content-bot' ) : esc_html__( 'not connected', 'autonomous-content-bot' ); ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <?php
        // One clear next step, in priority order: nothing connected yet,
        // then not enabled, then (once both are true) the steady-state
        // action for this $context.
        if ( ! $status['any_configured'] ) :
            ?>
            <div style="background: #fff3cd; padding: 12px 15px; border-radius: 4px; border-left: 4px solid #ffc107; margin: 10px 0;">
                <p style="margin: 0;"><strong><?php esc_html_e( 'Next step: connect at least one social account.', 'autonomous-content-bot' ); ?></strong></p>
                <p style="margin: 8px 0 0;"><a href="<?php echo esc_url( $settings_url ); ?>" class="button button-primary button-small"><?php esc_html_e( 'Connect a Social Account', 'autonomous-content-bot' ); ?></a></p>
            </div>
        <?php elseif ( ! $status['social_enabled'] ) : ?>
            <div style="background: #fff3cd; padding: 12px 15px; border-radius: 4px; border-left: 4px solid #ffc107; margin: 10px 0;">
                <p style="margin: 0;"><strong><?php esc_html_e( 'Next step: turn on automatic social promotion.', 'autonomous-content-bot' ); ?></strong> <?php esc_html_e( 'You have a connected account, but automatic posting is currently off -- snippets can still be copied manually below.', 'autonomous-content-bot' ); ?></p>
                <p style="margin: 8px 0 0;"><a href="<?php echo esc_url( $settings_url ); ?>" class="button button-primary button-small"><?php esc_html_e( 'Enable Social Promotion in Settings', 'autonomous-content-bot' ); ?></a></p>
            </div>
        <?php elseif ( 'widget' === $context ) : ?>
            <p class="acb-stat-label"><?php printf( esc_html__( '%d social posts sent', 'autonomous-content-bot' ), $status['posts_sent'] ); ?></p>
            <p><a href="<?php echo esc_url( $settings_url ); ?>" class="button button-small"><?php esc_html_e( 'Configure Social', 'autonomous-content-bot' ); ?></a></p>
        <?php else : ?>
            <p style="color: #00a32a;"><strong><?php esc_html_e( 'Ready.', 'autonomous-content-bot' ); ?></strong> <?php printf( esc_html__( 'Publishing an article automatically generates and sends its promotion pack. %d sent so far.', 'autonomous-content-bot' ), $status['posts_sent'] ); ?></p>
        <?php endif; ?>
        <?php
    }

    public static function render_admin_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            echo '<div class="wrap"><h1>' . esc_html__( 'Promotion Pack', 'autonomous-content-bot' ) . '</h1>';
            echo '<p>' . esc_html__( 'Permission denied.', 'autonomous-content-bot' ) . '</p></div>';
            return;
        }

        $nonce = wp_create_nonce( 'acb_promo_nonce' );
        $posts = get_posts( array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'meta_query'     => array(
                array(
                    'key'     => self::META_STATUS,
                    'compare' => 'EXISTS',
                ),
            ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Promotion Pack', 'autonomous-content-bot' ); ?></h1>
            <input type="hidden" id="acb-promo-nonce" value="<?php echo esc_attr( $nonce ); ?>">

            <?php
            // ACBP-JOURNEY1 issue 6: state plainly what this page does,
            // which social connections are configured vs missing, and
            // one clear next action -- before the (potentially empty or
            // pending-only) post list below.
            self::render_prerequisites_panel( 'page' );
            ?>

            <?php if ( empty( $posts ) ) : ?>
                <p><?php esc_html_e( 'No promotion packs found yet. Publish a post to generate one.', 'autonomous-content-bot' ); ?></p>
            <?php else : ?>
                <div class="acb-promotion-pack">
                    <?php foreach ( $posts as $post ) : ?>
                        <?php
                        $status = get_post_meta( $post->ID, self::META_STATUS, true );
                        $status = $status ?: 'pending';
                        $pack_raw = get_post_meta( $post->ID, self::META_PACK, true );
                        $pack = is_string( $pack_raw ) ? json_decode( $pack_raw, true ) : $pack_raw;
                        $pack = is_array( $pack ) ? $pack : array();
                        $stage = self::get_stage_badge( $post->ID );
                        ?>
                        <div class="acb-promotion-row" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
                            <div class="acb-promotion-header">
                                <div>
                                    <strong><?php echo esc_html( $post->post_title ); ?></strong>
                                    <a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>" class="acb-promotion-edit">
                                        <?php esc_html_e( 'Edit', 'autonomous-content-bot' ); ?>
                                    </a>
                                </div>
                                <div class="acb-promotion-meta">
                                    <span class="acb-lifecycle-badge acb-lifecycle-badge--<?php echo esc_attr( $stage['class'] ); ?>">
                                        <?php echo esc_html( $stage['label'] ); ?>
                                    </span>
                                    <span class="acb-promotion-status acb-promotion-status--<?php echo esc_attr( $status ); ?>">
                                        <?php echo esc_html( $status === '1' ? __( 'Ready', 'autonomous-content-bot' ) : ucfirst( $status ) ); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="acb-promotion-actions">
                                <?php if ( 'pending' === $status ) : ?>
                                    <button type="button" class="button acb-generate-now"><?php esc_html_e( 'Generate Now', 'autonomous-content-bot' ); ?></button>
                                <?php elseif ( 'failed' === $status ) : ?>
                                    <button type="button" class="button acb-regenerate-pack"><?php esc_html_e( 'Regenerate', 'autonomous-content-bot' ); ?></button>
                                    <button type="button" class="button acb-generate-now"><?php esc_html_e( 'Generate Now', 'autonomous-content-bot' ); ?></button>
                                <?php else : ?>
                                    <button type="button" class="button acb-regenerate-pack"><?php esc_html_e( 'Regenerate', 'autonomous-content-bot' ); ?></button>
                                <?php endif; ?>
                            </div>

                            <div class="acb-promotion-body">
                                <?php if ( 'pending' === $status ) : ?>
                                    <div class="acb-promotion-pending">
                                        <span class="spinner is-active"></span>
                                        <?php esc_html_e( 'Generating promotion pack…', 'autonomous-content-bot' ); ?>
                                    </div>
                                <?php elseif ( 'failed' === $status ) : ?>
                                    <div class="acb-promotion-error">
                                        <?php esc_html_e( 'Generation failed. Try Regenerate or Generate Now.', 'autonomous-content-bot' ); ?>
                                    </div>
                                <?php else : ?>
                                    <div class="acb-snippet-grid">
                                        <?php foreach ( $pack as $network => $snippet ) : ?>
                                            <?php
                                            $text = is_array( $snippet ) ? ( $snippet['text'] ?? '' ) : (string) $snippet;
                                            $count = strlen( $text );
                                            ?>
                                            <div class="acb-snippet-card">
                                                <div class="acb-snippet-header">
                                                    <span class="acb-snippet-network acb-snippet-network--<?php echo esc_attr( sanitize_html_class( $network ) ); ?>">
                                                        <?php echo esc_html( ucfirst( (string) $network ) ); ?>
                                                    </span>
                                                    <span class="acb-snippet-count"><?php echo esc_html( $count ); ?> <?php esc_html_e( 'chars', 'autonomous-content-bot' ); ?></span>
                                                </div>
                                                <textarea readonly><?php echo esc_textarea( $text ); ?></textarea>
                                                <button type="button" class="button button-small acb-copy-snippet" data-snippet="<?php echo esc_attr( $text ); ?>">
                                                    <?php esc_html_e( 'Copy', 'autonomous-content-bot' ); ?>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function get_stage_badge( int $post_id ): array {
        $stage = (int) get_post_meta( $post_id, '_acbp_lifecycle_stage', true );
        switch ( $stage ) {
            case 0:
                return array( 'label' => __( 'Discovered', 'autonomous-content-bot' ), 'class' => 'discovered' );
            case 1:
                return array( 'label' => __( 'Recommended', 'autonomous-content-bot' ), 'class' => 'recommended' );
            case 2:
                return array( 'label' => __( 'In Review', 'autonomous-content-bot' ), 'class' => 'in-review' );
            case 3:
                return array( 'label' => __( 'Published', 'autonomous-content-bot' ), 'class' => 'published' );
            default:
                return array( 'label' => __( 'Unknown', 'autonomous-content-bot' ), 'class' => 'unknown' );
        }
    }
}

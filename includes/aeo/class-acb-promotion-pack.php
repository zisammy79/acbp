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

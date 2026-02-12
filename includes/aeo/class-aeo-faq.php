<?php
/**
 * AEO - FAQ Module
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 * @author     Autonomous Content Bot Team
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_AEO_FAQ {

    protected static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_faq_metabox' ) );
        add_action( 'save_post', array( $this, 'save_faq_data' ) );
        add_shortcode( 'acb_faq', array( $this, 'render_faq_shortcode' ) );
        add_shortcode( 'acb_tldr', array( $this, 'render_tldr_shortcode' ) );
        add_action( 'init', array( $this, 'register_faq_block' ) );
        add_action( 'init', array( $this, 'register_tldr_block' ) );
        add_action( 'wp_ajax_acb_aeo_generate_faq', array( $this, 'handle_ajax_generate_faq' ) );
        add_action( 'wp_ajax_acb_aeo_generate_tldr', array( $this, 'handle_ajax_generate_tldr' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
    }

    public function enqueue_scripts( $hook ) {
        if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
            return;
        }
        wp_enqueue_style( 'acb-aeo-admin', ACB_PLUGIN_URL . 'assets/css/aeo-admin.css', array(), ACB_VERSION );
        wp_enqueue_script( 'acb-aeo-admin', ACB_PLUGIN_URL . 'assets/js/aeo-admin.js', array( 'jquery' ), ACB_VERSION, true );
        wp_localize_script( 'acb-aeo-admin', 'acbAeoFaq', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'acb_aeo_faq_nonce' ),
            'post_id'  => get_the_ID(),
            'faq_sets' => ACB_AEO_Admin::get_faq_sets(),
            'i18n'     => array(
                'question'       => __( 'Question', 'autonomous-content-bot' ),
                'answer'         => __( 'Answer', 'autonomous-content-bot' ),
                'remove'         => __( 'Remove', 'autonomous-content-bot' ),
                'set_loaded'     => __( 'FAQ set loaded into editor.', 'autonomous-content-bot' ),
                'select_set'     => __( 'Please select an FAQ set first.', 'autonomous-content-bot' ),
                'tldr_generated' => __( 'TL;DR generated successfully.', 'autonomous-content-bot' ),
                'tldr_error'     => __( 'Failed to generate TL;DR.', 'autonomous-content-bot' ),
                'word_count'     => __( 'Word count:', 'autonomous-content-bot' ),
            ),
        ) );
    }

    public function add_faq_metabox() {
        add_meta_box(
            'acb-aeo-faq',
            __( 'AEO - FAQ Generator', 'autonomous-content-bot' ),
            array( $this, 'render_faq_metabox' ),
            array( 'post', 'page' ),
            'advanced',
            'default'
        );
    }

    public function render_faq_metabox( $post ) {
        wp_nonce_field( 'acb_aeo_save_faq', 'acb_aeo_faq_nonce' );
        $faq_items = get_post_meta( $post->ID, '_acb_faq_items', true );
        $selected_set = get_post_meta( $post->ID, '_acb_faq_set_id', true );
        $tldr = get_post_meta( $post->ID, '_acb_tldr', true );
        $faq_sets = ACB_AEO_Admin::get_faq_sets();
        $word_count = $tldr ? str_word_count( $tldr ) : 0;
        ?>

        <!-- TL;DR / Quick Answer Section -->
        <div style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-left: 4px solid #00a32a;">
            <h4 style="margin-top: 0;"><?php esc_html_e( 'TL;DR / Quick Answer', 'autonomous-content-bot' ); ?></h4>
            <p class="description"><?php esc_html_e( 'A concise 40-70 word summary that directly answers the main question or topic. This appears at the top of your content and is optimized for AI answer engines.', 'autonomous-content-bot' ); ?></p>

            <textarea name="acb_tldr" id="acb_tldr" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Enter a 40-70 word summary that directly answers the main topic of this post...', 'autonomous-content-bot' ); ?>"><?php echo esc_textarea( $tldr ); ?></textarea>

            <div style="display: flex; align-items: center; gap: 10px; margin-top: 8px;">
                <button type="button" id="acb-generate-tldr-btn" class="button"><?php esc_html_e( 'Generate TL;DR with AI', 'autonomous-content-bot' ); ?></button>
                <span class="spinner" id="acb-tldr-spinner"></span>
                <span id="acb-tldr-word-count" style="color: <?php echo ( $word_count >= 40 && $word_count <= 70 ) ? '#00a32a' : '#d63638'; ?>;">
                    <?php printf( esc_html__( 'Word count: %d', 'autonomous-content-bot' ), $word_count ); ?>
                    <?php if ( $word_count > 0 && ( $word_count < 40 || $word_count > 70 ) ) : ?>
                        <span style="font-size: 11px;">(<?php esc_html_e( 'aim for 40-70 words', 'autonomous-content-bot' ); ?>)</span>
                    <?php endif; ?>
                </span>
            </div>
            <div id="acb-tldr-status" style="margin-top: 5px;"></div>

            <p class="description" style="margin-top: 10px;">
                <?php esc_html_e( 'Use shortcode [acb_tldr] or the TL;DR block to display this in your content.', 'autonomous-content-bot' ); ?>
            </p>
        </div>

        <hr style="margin: 20px 0;">

        <h4><?php esc_html_e( 'Frequently Asked Questions', 'autonomous-content-bot' ); ?></h4>
        <p><?php esc_html_e( 'Generate FAQs based on the post content, select an existing FAQ set, or add manually.', 'autonomous-content-bot' ); ?></p>

        <?php if ( ! empty( $faq_sets ) ) : ?>
        <div style="margin-bottom: 15px; padding: 10px; background: #f0f0f1; border-left: 4px solid #2271b1;">
            <label for="acb_faq_set_select"><strong><?php esc_html_e( 'Use FAQ Set:', 'autonomous-content-bot' ); ?></strong></label>
            <select name="acb_faq_set_id" id="acb_faq_set_select" style="margin-left: 10px;">
                <option value=""><?php esc_html_e( '— None (use custom FAQs below) —', 'autonomous-content-bot' ); ?></option>
                <?php foreach ( $faq_sets as $set_id => $set ) : ?>
                    <option value="<?php echo esc_attr( $set_id ); ?>" <?php selected( $selected_set, $set_id ); ?>>
                        <?php echo esc_html( $set['title'] ); ?> (<?php echo count( $set['items'] ); ?> Q&A)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="button" id="acb-load-faq-set-btn" class="button"><?php esc_html_e( 'Load into Editor', 'autonomous-content-bot' ); ?></button>
            <p class="description"><?php esc_html_e( 'Select a set to use its FAQs. "Load into Editor" copies them below for customization.', 'autonomous-content-bot' ); ?></p>
        </div>
        <?php endif; ?>

        <div id="acb-faq-list-container">
            <?php /* Populated by JS */ ?>
        </div>
        <textarea name="acb_faq_items_json" id="acb_faq_items_json" style="display:none;"><?php echo esc_textarea( wp_json_encode( $faq_items ?: array() ) ); ?></textarea>
        <div class="acb-faq-actions">
            <button type="button" id="acb-generate-faq-btn" class="button button-primary"><?php esc_html_e( 'Generate FAQs with AI', 'autonomous-content-bot' ); ?></button>
            <button type="button" id="acb-add-faq-btn" class="button"><?php esc_html_e( 'Add Manually', 'autonomous-content-bot' ); ?></button>
            <span class="spinner"></span>
        </div>
        <div id="acb-faq-status"></div>
        <?php
    }

    public function save_faq_data( $post_id ) {
        if ( ! isset( $_POST['acb_aeo_faq_nonce'] ) || ! wp_verify_nonce( $_POST['acb_aeo_faq_nonce'], 'acb_aeo_save_faq' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $updated = false;

        // Save TL;DR
        if ( isset( $_POST['acb_tldr'] ) ) {
            $tldr = sanitize_textarea_field( $_POST['acb_tldr'] );
            update_post_meta( $post_id, '_acb_tldr', $tldr );
            $updated = true;
        }

        // Save FAQ set selection
        if ( isset( $_POST['acb_faq_set_id'] ) ) {
            $set_id = sanitize_key( $_POST['acb_faq_set_id'] );
            update_post_meta( $post_id, '_acb_faq_set_id', $set_id );
            $updated = true;
        }

        if ( isset( $_POST['acb_faq_items_json'] ) ) {
            $faq_data = json_decode( stripslashes( $_POST['acb_faq_items_json'] ), true );
            $sanitized_data = array();
            if ( is_array( $faq_data ) ) {
                foreach ( $faq_data as $item ) {
                    if ( ! empty( $item['question'] ) && ! empty( $item['answer'] ) ) {
                        $sanitized_data[] = array(
                            'question' => sanitize_text_field( $item['question'] ),
                            'answer'   => sanitize_textarea_field( $item['answer'] ),
                        );
                    }
                }
            }
            update_post_meta( $post_id, '_acb_faq_items', $sanitized_data );
            $updated = true;
        }

        if ( $updated ) {
            update_post_meta( $post_id, '_acb_optimized_at', current_time( 'mysql' ) );
        }
    }

    public function render_faq_shortcode( $atts ) {
        $atts = shortcode_atts( array(
            'set' => '',
        ), $atts, 'acb_faq' );

        $faq_items = array();

        // If set attribute provided, use that FAQ set
        if ( ! empty( $atts['set'] ) ) {
            $faq_items = $this->get_faq_set_items( sanitize_key( $atts['set'] ) );
        } else {
            // Check post meta for custom FAQs or selected set
            $post_id = get_the_ID();
            if ( $post_id ) {
                $faq_items = get_post_meta( $post_id, '_acb_faq_items', true );

                // If no custom items, check for selected FAQ set
                if ( empty( $faq_items ) || ! is_array( $faq_items ) ) {
                    $set_id = get_post_meta( $post_id, '_acb_faq_set_id', true );
                    if ( ! empty( $set_id ) ) {
                        $faq_items = $this->get_faq_set_items( $set_id );
                    }
                }
            }
        }

        if ( empty( $faq_items ) || ! is_array( $faq_items ) ) {
            return '';
        }

        $output = '<div class="acb-faq-container" itemscope itemtype="https://schema.org/FAQPage">';
        foreach ( $faq_items as $item ) {
            $output .= '<div class="acb-faq-item" itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">';
            $output .= '<h4 itemprop="name">' . esc_html( $item['question'] ) . '</h4>';
            $output .= '<div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">';
            $output .= '<p itemprop="text">' . wp_kses_post( nl2br( $item['answer'] ) ) . '</p>';
            $output .= '</div></div>';
        }
        $output .= '</div>';

        return $output;
    }

    /**
     * Get FAQ items from a FAQ set.
     *
     * @param string $set_id FAQ set ID.
     * @return array
     */
    private function get_faq_set_items( string $set_id ): array {
        $faq_sets = ACB_AEO_Admin::get_faq_sets();
        if ( isset( $faq_sets[ $set_id ] ) && ! empty( $faq_sets[ $set_id ]['items'] ) ) {
            return $faq_sets[ $set_id ]['items'];
        }
        return array();
    }

    /**
     * Get FAQ items for a specific post (checks custom items first, then FAQ set).
     *
     * @param int $post_id Post ID.
     * @return array
     */
    public static function get_post_faq_items( int $post_id ): array {
        $faq_items = get_post_meta( $post_id, '_acb_faq_items', true );

        if ( ! empty( $faq_items ) && is_array( $faq_items ) ) {
            return $faq_items;
        }

        // Check for FAQ set
        $set_id = get_post_meta( $post_id, '_acb_faq_set_id', true );
        if ( ! empty( $set_id ) ) {
            $faq_sets = ACB_AEO_Admin::get_faq_sets();
            if ( isset( $faq_sets[ $set_id ] ) && ! empty( $faq_sets[ $set_id ]['items'] ) ) {
                return $faq_sets[ $set_id ]['items'];
            }
        }

        return array();
    }

    /**
     * Render FAQ block as Gutenberg HTML for appending to generated articles.
     *
     * @param array $faq_items FAQ items array.
     * @return string Gutenberg block HTML.
     */
    public static function render_faq_gutenberg_block( array $faq_items ): string {
        if ( empty( $faq_items ) ) {
            return '';
        }

        $output = "\n\n<!-- wp:heading -->\n<h2>" . esc_html__( 'Frequently Asked Questions', 'autonomous-content-bot' ) . "</h2>\n<!-- /wp:heading -->\n\n";
        $output .= "<!-- wp:shortcode -->\n[acb_faq]\n<!-- /wp:shortcode -->\n";

        return $output;
    }

    /**
     * Get the first available FAQ set for auto-append feature.
     *
     * @return array|null FAQ set items or null if none available.
     */
    public static function get_default_faq_set(): ?array {
        $faq_sets = ACB_AEO_Admin::get_faq_sets();
        if ( empty( $faq_sets ) ) {
            return null;
        }
        $first_set = reset( $faq_sets );
        return $first_set['items'] ?? null;
    }

    /**
     * Check if auto-append FAQ is enabled.
     *
     * @return bool
     */
    public static function is_auto_append_enabled(): bool {
        $options = get_option( 'acb_aeo_settings', array() );
        return ! empty( $options['auto_append_faq'] );
    }

    public function register_faq_block() {
        register_block_type( 'acb/faq-block', array(
            'render_callback' => array( $this, 'render_faq_shortcode' ),
            'attributes' => array(),
        ) );
    }

    public function handle_ajax_generate_faq() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'acb_aeo_faq_nonce' ) ) {
            wp_send_json_error( 'Security check failed', 403 );
        }
        
        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( 'Invalid post or permissions.', 400 );
        }

        $post = get_post( $post_id );
        $content = wp_strip_all_tags( $post->post_content );
        
        if ( empty( $content ) || strlen( $content ) < 100 ) {
            wp_send_json_error( 'Post content is too short to generate FAQs.', 400 );
        }

        try {
            $options = get_option( 'acb_settings', array() );
            $llm_client = new ACB_LLM_Client( $options );

            $prompt = sprintf(
                "Based on the following article content, generate 3-5 relevant frequently asked questions (FAQs) and their answers. Return the output as a valid JSON array of objects, where each object has a 'question' key and an 'answer' key. Do not include any text outside of the JSON array.\n\nArticle Content:\n%s",
                substr( $content, 0, 4000 )
            );

            $result = $llm_client->prompt( $prompt, 'speed' );

            if ( ! $result['success'] ) {
                throw new Exception( $result['message'] );
            }

            $faq_data = $this->parse_faq_from_response( $result['data'] );
            
            if ( empty( $faq_data ) ) {
                throw new Exception( 'The AI returned an invalid or empty response. Please try again.' );
            }

            wp_send_json_success( $faq_data );

        } catch ( Exception $e ) {
            acb_log( 'error', 'FAQ generation failed: ' . $e->getMessage() );
            wp_send_json_error( __( 'Failed to generate FAQs. Check the plugin logs for details.', 'autonomous-content-bot' ), 500 );
        }
    }

    private function parse_faq_from_response( $response ) {
        $json_part = stristr( $response, '[' );
        if ( $json_part === false ) {
            $json_part = stristr( $response, '{' );
        }
        if ( $json_part === false ) {
            return null;
        }

        $last_brace = strrpos( $json_part, ']' );
        if ( $last_brace !== false ) {
            $json_part = substr( $json_part, 0, $last_brace + 1 );
        }

        $data = json_decode( $json_part, true );

        if ( json_last_error() === JSON_ERROR_NONE && is_array( $data ) ) {
            // Ensure format is correct
            $validated = array();
            foreach( $data as $item ) {
                if( isset( $item['question'] ) && isset( $item['answer'] ) ) {
                    $validated[] = $item;
                }
            }
            return $validated;
        }

        return null;
    }

    /**
     * Render the TL;DR shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    public function render_tldr_shortcode( $atts ) {
        $atts = shortcode_atts( array(
            'title' => __( 'TL;DR', 'autonomous-content-bot' ),
        ), $atts, 'acb_tldr' );

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return '';
        }

        $tldr = get_post_meta( $post_id, '_acb_tldr', true );

        // Fallback to excerpt if no TL;DR stored
        if ( empty( $tldr ) ) {
            $post = get_post( $post_id );
            if ( $post && ! empty( $post->post_excerpt ) ) {
                $tldr = $post->post_excerpt;
            }
        }

        if ( empty( $tldr ) ) {
            return '';
        }

        $output = '<div class="acb-callout acb-callout-tldr">';
        $output .= '<p><strong>' . esc_html( $atts['title'] ) . ':</strong> ';
        $output .= wp_kses_post( $tldr );
        $output .= '</p></div>';

        return $output;
    }

    /**
     * Register the TL;DR Gutenberg block.
     */
    public function register_tldr_block() {
        register_block_type( 'acb/tldr-block', array(
            'render_callback' => array( $this, 'render_tldr_shortcode' ),
            'attributes'      => array(
                'title' => array(
                    'type'    => 'string',
                    'default' => __( 'TL;DR', 'autonomous-content-bot' ),
                ),
            ),
        ) );
    }

    /**
     * Handle AJAX request to generate TL;DR with AI.
     */
    public function handle_ajax_generate_tldr() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'acb_aeo_faq_nonce' ) ) {
            wp_send_json_error( 'Security check failed', 403 );
        }

        $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( 'Invalid post or permissions.', 400 );
        }

        $post = get_post( $post_id );
        $content = wp_strip_all_tags( $post->post_content );
        $title = $post->post_title;

        if ( empty( $content ) || strlen( $content ) < 100 ) {
            wp_send_json_error( 'Post content is too short to generate a TL;DR.', 400 );
        }

        try {
            $options = get_option( 'acb_settings', array() );
            $llm_client = new ACB_LLM_Client( $options );

            $prompt = sprintf(
                "Write a TL;DR summary for the following article. The summary must be exactly 40-70 words and should directly answer the main question or topic of the article. Be concise, informative, and include the most important takeaway.\n\nTitle: %s\n\nContent:\n%s\n\nRespond with ONLY the TL;DR text, no labels or prefixes.",
                $title,
                substr( $content, 0, 4000 )
            );

            $result = $llm_client->prompt( $prompt, 'speed' );

            if ( ! $result['success'] ) {
                throw new Exception( $result['message'] );
            }

            $tldr = trim( $result['data'] );

            // Remove any "TL;DR:" prefix the model might add
            $tldr = preg_replace( '/^(TL;?DR:?\s*)/i', '', $tldr );
            $tldr = trim( $tldr );

            if ( empty( $tldr ) ) {
                throw new Exception( 'The AI returned an empty response. Please try again.' );
            }

            // Save to post meta
            update_post_meta( $post_id, '_acb_tldr', sanitize_textarea_field( $tldr ) );
            update_post_meta( $post_id, '_acb_optimized_at', current_time( 'mysql' ) );

            wp_send_json_success( array(
                'tldr'       => $tldr,
                'word_count' => str_word_count( $tldr ),
            ) );

        } catch ( Exception $e ) {
            acb_log( 'error', 'TL;DR generation failed: ' . $e->getMessage() );
            wp_send_json_error( __( 'Failed to generate summary. Check the plugin logs for details.', 'autonomous-content-bot' ), 500 );
        }
    }

    /**
     * Get TL;DR for a specific post.
     *
     * @param int $post_id Post ID.
     * @return string
     */
    public static function get_post_tldr( int $post_id ): string {
        $tldr = get_post_meta( $post_id, '_acb_tldr', true );
        return $tldr ?: '';
    }

    /**
     * Render TL;DR as Gutenberg HTML for appending to generated articles.
     *
     * @param string $tldr TL;DR text.
     * @return string Gutenberg block HTML.
     */
    public static function render_tldr_gutenberg_block( string $tldr ): string {
        if ( empty( $tldr ) ) {
            return '';
        }

        $output = "\n<!-- wp:group {\"className\":\"acb-callout acb-callout-tldr\",\"layout\":{\"type\":\"constrained\"}} -->\n";
        $output .= "<div class=\"wp-block-group acb-callout acb-callout-tldr\">\n";
        $output .= "<!-- wp:paragraph -->\n";
        $output .= "<p><strong>" . esc_html__( 'TL;DR:', 'autonomous-content-bot' ) . "</strong> " . esc_html( $tldr ) . "</p>\n";
        $output .= "<!-- /wp:paragraph -->\n";
        $output .= "</div>\n<!-- /wp:group -->\n\n";

        return $output;
    }
}

<?php
/**
 * AEO - Sources/Citations Block
 *
 * Manual sources management for posts with optional schema.org citation markup.
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_AEO_Sources
 *
 * Manages manual sources/citations for posts.
 */
class ACB_AEO_Sources {

    /**
     * Singleton instance.
     *
     * @var ACB_AEO_Sources|null
     */
    protected static $_instance = null;

    /**
     * Get singleton instance.
     *
     * @return ACB_AEO_Sources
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
        add_action( 'add_meta_boxes', array( $this, 'add_sources_metabox' ) );
        add_action( 'save_post', array( $this, 'save_sources_data' ) );
        add_shortcode( 'acb_sources', array( $this, 'render_sources_shortcode' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
    }

    /**
     * Enqueue admin scripts for sources metabox.
     *
     * @param string $hook Current admin page.
     */
    public function enqueue_admin_scripts( $hook ) {
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }

        wp_add_inline_script( 'jquery', $this->get_inline_js() );
    }

    /**
     * Get inline JavaScript for sources management.
     *
     * @return string JavaScript code.
     */
    private function get_inline_js() {
        return <<<'JS'
jQuery(document).ready(function($) {
    var $container = $('#acb-sources-list');
    var $jsonField = $('#acb_sources_json');

    function renderSources() {
        var sources = [];
        try {
            sources = JSON.parse($jsonField.val()) || [];
        } catch(e) {
            sources = [];
        }

        $container.empty();

        if (sources.length === 0) {
            $container.html('<p class="acb-no-sources" style="color: #666; font-style: italic;">No sources added yet. Click "Add Source" to add citations.</p>');
            return;
        }

        sources.forEach(function(source, index) {
            var html = '<div class="acb-source-item" data-index="' + index + '" style="background: #f9f9f9; padding: 12px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 4px;">' +
                '<div style="display: flex; gap: 10px; margin-bottom: 8px;">' +
                '<input type="text" class="acb-source-label regular-text" placeholder="Source label (e.g., Wikipedia)" value="' + escapeHtml(source.label || '') + '" style="flex: 1;">' +
                '<button type="button" class="button acb-remove-source" title="Remove">&times;</button>' +
                '</div>' +
                '<input type="url" class="acb-source-url large-text" placeholder="https://example.com/article" value="' + escapeHtml(source.url || '') + '">' +
                '</div>';
            $container.append(html);
        });
    }

    function updateJson() {
        var sources = [];
        $container.find('.acb-source-item').each(function() {
            var label = $(this).find('.acb-source-label').val().trim();
            var url = $(this).find('.acb-source-url').val().trim();
            if (label || url) {
                sources.push({ label: label, url: url });
            }
        });
        $jsonField.val(JSON.stringify(sources));
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML.replace(/"/g, '&quot;');
    }

    // Add source button
    $('#acb-add-source-btn').on('click', function() {
        var sources = [];
        try {
            sources = JSON.parse($jsonField.val()) || [];
        } catch(e) {
            sources = [];
        }
        sources.push({ label: '', url: '' });
        $jsonField.val(JSON.stringify(sources));
        renderSources();
        $container.find('.acb-source-item:last .acb-source-label').focus();
    });

    // Remove source button
    $container.on('click', '.acb-remove-source', function() {
        $(this).closest('.acb-source-item').remove();
        updateJson();
        if ($container.find('.acb-source-item').length === 0) {
            renderSources();
        }
    });

    // Update JSON on input change
    $container.on('input', '.acb-source-label, .acb-source-url', function() {
        updateJson();
    });

    // Initial render
    renderSources();
});
JS;
    }

    /**
     * Add sources metabox to post editor.
     */
    public function add_sources_metabox() {
        $post_types = array( 'post', 'page' );

        foreach ( $post_types as $post_type ) {
            add_meta_box(
                'acb-aeo-sources',
                __( 'AEO - Sources & Citations', 'autonomous-content-bot' ),
                array( $this, 'render_sources_metabox' ),
                $post_type,
                'advanced',
                'default'
            );
        }
    }

    /**
     * Render the sources metabox.
     *
     * @param WP_Post $post Current post.
     */
    public function render_sources_metabox( $post ) {
        wp_nonce_field( 'acb_aeo_save_sources', 'acb_aeo_sources_nonce' );
        $sources = get_post_meta( $post->ID, '_acb_sources', true );
        $enable_schema = get_post_meta( $post->ID, '_acb_sources_schema', true );
        ?>
        <p class="description">
            <?php esc_html_e( 'Add sources and citations to improve content credibility. Sources are displayed at the bottom of your content and can include schema.org citation markup for search engines.', 'autonomous-content-bot' ); ?>
        </p>

        <div id="acb-sources-list" style="margin: 15px 0;">
            <!-- Populated by JS -->
        </div>

        <textarea name="acb_sources_json" id="acb_sources_json" style="display: none;"><?php echo esc_textarea( wp_json_encode( $sources ?: array() ) ); ?></textarea>

        <div style="margin: 15px 0;">
            <button type="button" id="acb-add-source-btn" class="button">
                <?php esc_html_e( '+ Add Source', 'autonomous-content-bot' ); ?>
            </button>
        </div>

        <hr style="margin: 20px 0;">

        <h4><?php esc_html_e( 'Display Options', 'autonomous-content-bot' ); ?></h4>

        <p>
            <label>
                <input type="checkbox" name="acb_sources_schema" value="1" <?php checked( $enable_schema, '1' ); ?>>
                <?php esc_html_e( 'Include schema.org citation markup (improves SEO)', 'autonomous-content-bot' ); ?>
            </label>
        </p>

        <p class="description">
            <?php
            printf(
                esc_html__( 'Use shortcode %s to display sources in your content. Sources are also automatically appended if the post was generated by ACB.', 'autonomous-content-bot' ),
                '<code>[acb_sources]</code>'
            );
            ?>
        </p>
        <?php
    }

    /**
     * Save sources data on post save.
     *
     * @param int $post_id Post ID.
     */
    public function save_sources_data( $post_id ) {
        if ( ! isset( $_POST['acb_aeo_sources_nonce'] ) || ! wp_verify_nonce( $_POST['acb_aeo_sources_nonce'], 'acb_aeo_save_sources' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Save sources
        if ( isset( $_POST['acb_sources_json'] ) ) {
            $sources_data = json_decode( stripslashes( $_POST['acb_sources_json'] ), true );
            $sanitized_sources = array();

            if ( is_array( $sources_data ) ) {
                foreach ( $sources_data as $source ) {
                    $label = sanitize_text_field( $source['label'] ?? '' );
                    $url = esc_url_raw( $source['url'] ?? '' );

                    // Only save if we have at least a URL
                    if ( ! empty( $url ) ) {
                        $sanitized_sources[] = array(
                            'label' => $label ?: $this->extract_domain( $url ),
                            'url'   => $url,
                        );
                    }
                }
            }

            update_post_meta( $post_id, '_acb_sources', $sanitized_sources );
        }

        // Save schema option
        $enable_schema = ! empty( $_POST['acb_sources_schema'] ) ? '1' : '';
        update_post_meta( $post_id, '_acb_sources_schema', $enable_schema );
        update_post_meta( $post_id, '_acb_optimized_at', current_time( 'mysql' ) );
    }

    /**
     * Extract domain name from URL for default label.
     *
     * @param string $url URL to extract domain from.
     * @return string Domain name.
     */
    private function extract_domain( string $url ): string {
        $parsed = wp_parse_url( $url );
        $host = $parsed['host'] ?? '';

        // Remove www. prefix
        $host = preg_replace( '/^www\./', '', $host );

        return $host ?: 'Source';
    }

    /**
     * Render sources shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string Rendered HTML.
     */
    public function render_sources_shortcode( $atts = array() ) {
        $atts = shortcode_atts( array(
            'title'  => __( 'Sources', 'autonomous-content-bot' ),
            'style'  => 'list', // list, compact
            'schema' => 'auto', // auto, yes, no
        ), $atts, 'acb_sources' );

        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return '';
        }

        $sources = get_post_meta( $post_id, '_acb_sources', true );
        if ( empty( $sources ) || ! is_array( $sources ) ) {
            return '';
        }

        // Determine if schema should be included
        $include_schema = false;
        if ( 'yes' === $atts['schema'] ) {
            $include_schema = true;
        } elseif ( 'auto' === $atts['schema'] ) {
            $include_schema = (bool) get_post_meta( $post_id, '_acb_sources_schema', true );
        }

        return $this->render_sources_html( $sources, $atts['title'], $atts['style'], $include_schema );
    }

    /**
     * Render sources HTML.
     *
     * @param array  $sources        Array of sources.
     * @param string $title          Section title.
     * @param string $style          Display style (list, compact).
     * @param bool   $include_schema Whether to include schema markup.
     * @return string Rendered HTML.
     */
    public function render_sources_html( array $sources, string $title = 'Sources', string $style = 'list', bool $include_schema = false ): string {
        if ( empty( $sources ) ) {
            return '';
        }

        $html = '<!-- wp:group {"className":"acb-sources-block"} -->' . "\n";
        $html .= '<div class="wp-block-group acb-sources-block">' . "\n";

        if ( ! empty( $title ) ) {
            $html .= '<!-- wp:heading {"level":2,"className":"acb-sources-title"} -->' . "\n";
            $html .= '<h2 class="acb-sources-title">' . esc_html( $title ) . '</h2>' . "\n";
            $html .= '<!-- /wp:heading -->' . "\n";
        }

        if ( 'compact' === $style ) {
            // Compact inline style
            $html .= '<p class="acb-sources-compact">';
            $links = array();
            foreach ( $sources as $index => $source ) {
                $links[] = sprintf(
                    '<a href="%s" target="_blank" rel="noopener noreferrer">[%d] %s</a>',
                    esc_url( $source['url'] ),
                    $index + 1,
                    esc_html( $source['label'] )
                );
            }
            $html .= implode( ' | ', $links );
            $html .= '</p>' . "\n";
        } else {
            // List style (default)
            $html .= '<!-- wp:list {"ordered":true,"className":"acb-sources-list"} -->' . "\n";
            $html .= '<ol class="acb-sources-list">' . "\n";

            foreach ( $sources as $source ) {
                $html .= sprintf(
                    '<li><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></li>' . "\n",
                    esc_url( $source['url'] ),
                    esc_html( $source['label'] )
                );
            }

            $html .= '</ol>' . "\n";
            $html .= '<!-- /wp:list -->' . "\n";
        }

        $html .= '</div>' . "\n";
        $html .= '<!-- /wp:group -->';

        // Add schema markup if enabled
        if ( $include_schema ) {
            $html .= "\n" . $this->get_citation_schema( $sources );
        }

        return $html;
    }

    /**
     * Get citation schema markup.
     *
     * @param array $sources Array of sources.
     * @return string JSON-LD script tag.
     */
    public function get_citation_schema( array $sources ): string {
        if ( empty( $sources ) ) {
            return '';
        }

        $citations = array();
        foreach ( $sources as $source ) {
            $citations[] = array(
                '@type' => 'CreativeWork',
                'name'  => $source['label'],
                'url'   => $source['url'],
            );
        }

        $schema = array(
            '@context' => 'https://schema.org',
            '@type'    => 'ItemList',
            'name'     => 'Sources and Citations',
            'itemListElement' => array_map( function( $citation, $index ) {
                return array(
                    '@type'    => 'ListItem',
                    'position' => $index + 1,
                    'item'     => $citation,
                );
            }, $citations, array_keys( $citations ) ),
        );

        return '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
    }

    /**
     * Get sources for a post.
     *
     * @param int $post_id Post ID.
     * @return array Sources array.
     */
    public static function get_sources( int $post_id ): array {
        $sources = get_post_meta( $post_id, '_acb_sources', true );
        return is_array( $sources ) ? $sources : array();
    }

    /**
     * Add sources to a post programmatically.
     *
     * @param int   $post_id Post ID.
     * @param array $sources Array of sources (each with 'label' and 'url').
     * @param bool  $append  Whether to append to existing sources.
     */
    public static function set_sources( int $post_id, array $sources, bool $append = false ): void {
        $sanitized = array();

        foreach ( $sources as $source ) {
            $url = esc_url_raw( $source['url'] ?? '' );
            if ( ! empty( $url ) ) {
                $sanitized[] = array(
                    'label' => sanitize_text_field( $source['label'] ?? '' ),
                    'url'   => $url,
                );
            }
        }

        if ( $append ) {
            $existing = self::get_sources( $post_id );
            $sanitized = array_merge( $existing, $sanitized );

            // Remove duplicates by URL
            $seen = array();
            $sanitized = array_filter( $sanitized, function( $s ) use ( &$seen ) {
                if ( in_array( $s['url'], $seen, true ) ) {
                    return false;
                }
                $seen[] = $s['url'];
                return true;
            } );
        }

        update_post_meta( $post_id, '_acb_sources', array_values( $sanitized ) );
    }

    /**
     * Check if post has sources.
     *
     * @param int $post_id Post ID.
     * @return bool True if post has sources.
     */
    public static function has_sources( int $post_id ): bool {
        $sources = self::get_sources( $post_id );
        return ! empty( $sources );
    }
}

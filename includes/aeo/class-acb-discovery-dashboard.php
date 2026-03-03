<?php
/**
 * Discovery dashboard (AEO).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Discovery_Dashboard {

    public static function render(): void {
        $settings = get_option( 'acb_settings', array() );
        $raw = $settings['targeted_llm_keywords'] ?? '';
        $keywords = self::parse_keywords( $raw );
        ?>
        <div class="wrap acb-discovery">
            <h1><?php esc_html_e( 'Discovery Dashboard', 'autonomous-content-bot' ); ?></h1>

            <div class="acb-discovery-metrics">
                <div class="acb-metric-card">
                    <div class="acb-metric-label"><?php esc_html_e( 'Readiness', 'autonomous-content-bot' ); ?></div>
                    <div class="acb-metric-value acb-metrics-skeleton">—</div>
                </div>
                <div class="acb-metric-card">
                    <div class="acb-metric-label"><?php esc_html_e( 'Posts Scored', 'autonomous-content-bot' ); ?></div>
                    <div class="acb-metric-value acb-metrics-skeleton">—</div>
                </div>
                <div class="acb-metric-card">
                    <div class="acb-metric-label"><?php esc_html_e( 'Posts w/ Schema', 'autonomous-content-bot' ); ?></div>
                    <div class="acb-metric-value acb-metrics-skeleton">—</div>
                </div>
                <div class="acb-metric-card">
                    <div class="acb-metric-label"><?php esc_html_e( 'Avg Score', 'autonomous-content-bot' ); ?></div>
                    <div class="acb-metric-value acb-metrics-skeleton">—</div>
                </div>
            </div>

            <div class="acb-discovery-keywords">
                <h2><?php esc_html_e( 'Targeted Keywords', 'autonomous-content-bot' ); ?></h2>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="acb_save_discovery_keywords">
                    <?php wp_nonce_field( 'acb_save_discovery_keywords_nonce' ); ?>
                    <textarea name="targeted_llm_keywords" class="acb-keywords-hidden" id="acb-keywords-hidden"><?php echo esc_textarea( $raw ); ?></textarea>
                    <div class="acb-pill-list" id="acb-pill-list"></div>
                    <input type="text" class="acb-pill-input" placeholder="<?php esc_attr_e( 'Add keyword, press Enter', 'autonomous-content-bot' ); ?>">
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Keywords', 'autonomous-content-bot' ); ?></button>
                </form>
            </div>

            <div class="acb-discovery-strategy">
                <h2><?php esc_html_e( 'Strategy', 'autonomous-content-bot' ); ?></h2>
                <?php if ( empty( $keywords ) ) : ?>
                    <p><?php esc_html_e( 'No targeted keywords set. Add keywords above to see strategy recommendations.', 'autonomous-content-bot' ); ?></p>
                <?php else : ?>
                    <table class="acb-strategy-table widefat">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Keyword', 'autonomous-content-bot' ); ?></th>
                                <th><?php esc_html_e( 'Strategy', 'autonomous-content-bot' ); ?></th>
                                <th><?php esc_html_e( 'AEO Score', 'autonomous-content-bot' ); ?></th>
                                <th><?php esc_html_e( 'Volume', 'autonomous-content-bot' ); ?></th>
                                <th><?php esc_html_e( 'Trend', 'autonomous-content-bot' ); ?></th>
                                <th><?php esc_html_e( 'Competition', 'autonomous-content-bot' ); ?></th>
                                <th><?php esc_html_e( 'Action', 'autonomous-content-bot' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $keywords as $kw ) : ?>
                                <tr data-keyword="<?php echo esc_attr( $kw ); ?>">
                                    <td><?php echo esc_html( $kw ); ?></td>
                                    <td><?php echo self::render_strategy_label( $kw ); ?></td>
                                    <td><?php echo esc_html( self::get_keyword_aeo_score( $kw ) ); ?></td>
                                    <td class="acb-skeleton-cell acb-kw-volume">—</td>
                                    <td class="acb-skeleton-cell acb-kw-trend">—</td>
                                    <td class="acb-skeleton-cell acb-kw-competition">—</td>
                                    <td><?php echo self::render_strategy_action( $kw ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <script>
            var acbDiscoveryNonce = '<?php echo esc_js( wp_create_nonce( 'acb_discovery_metrics' ) ); ?>';
            var acbKeywordNonce = '<?php echo esc_js( wp_create_nonce( 'acb_keyword_metrics' ) ); ?>';
            </script>
        </div>
        <?php
    }

    private static function parse_keywords( string $raw ): array {
        $terms = array_values( array_unique( array_filter(
            array_map( 'trim', preg_split( '/[\n,]+/', strtolower( $raw ) ) )
        ) ) );

        return $terms;
    }

    private static function get_keyword_row( string $keyword ) {
        global $wpdb;
        $table = $wpdb->prefix . 'acb_aeo_audits';
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT post_id, MAX(aeo_score) AS max_score FROM {$table}
             WHERE target_keyword = %s GROUP BY post_id ORDER BY max_score DESC LIMIT 1",
            strtolower( $keyword )
        ) );
    }

    private static function render_strategy_label( string $keyword ): string {
        $row = self::get_keyword_row( $keyword );
        if ( ! $row ) {
            return '<span class="acb-strategy-label acb-strategy-label--generate">' . esc_html__( 'Generate New', 'autonomous-content-bot' ) . '</span>';
        }
        if ( (int) $row->max_score < 60 ) {
            return '<span class="acb-strategy-label acb-strategy-label--optimize">' . esc_html__( 'Optimize Existing', 'autonomous-content-bot' ) . '</span>';
        }
        return '<span class="acb-strategy-label acb-strategy-label--optimized">' . esc_html__( 'Well Optimized', 'autonomous-content-bot' ) . '</span>';
    }

    private static function render_strategy_action( string $keyword ): string {
        $row = self::get_keyword_row( $keyword );
        if ( ! $row ) {
            $url = add_query_arg(
                array(
                    'page'    => 'acb-wizard',
                    'keyword' => rawurlencode( $keyword ),
                ),
                admin_url( 'admin.php' )
            );
            return '<a href="' . esc_url( $url ) . '" class="button button-small">' . esc_html__( 'Generate Content', 'autonomous-content-bot' ) . '</a>';
        }
        if ( (int) $row->max_score < 60 ) {
            $edit_url = get_edit_post_link( (int) $row->post_id, 'raw' );
            $nonce = wp_create_nonce( 'acb_mark_recommended_' . (int) $row->post_id );
            return sprintf(
                '<button class="button button-small acb-mark-recommended" data-post-id="%d" data-nonce="%s" data-edit-url="%s">%s</button>',
                (int) $row->post_id,
                esc_attr( $nonce ),
                esc_url( $edit_url ),
                esc_html__( 'Optimize Existing', 'autonomous-content-bot' )
            );
        }
        return '—';
    }

    private static function get_keyword_aeo_score( string $keyword ): string {
        $row = self::get_keyword_row( $keyword );
        if ( ! $row ) {
            return '—';
        }
        return (string) (int) $row->max_score;
    }
}

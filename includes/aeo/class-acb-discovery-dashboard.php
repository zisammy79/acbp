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
        $first_scan = isset( $_GET['first_scan'] ) && '1' === $_GET['first_scan'];
        ?>
        <div class="wrap acb-discovery">
            <h1><?php esc_html_e( 'Discovery Dashboard', 'autonomous-content-bot' ); ?></h1>

            <?php if ( $first_scan ) : ?>
                <!-- ACBP-JOURNEY1 issue 4: wizard completion lands here with
                     ?first_scan=1; make the next action unmistakable rather
                     than relying solely on the silent auto-click of
                     #acb-scan-existing-btn below. -->
                <div style="background: #eafaf1; border: 1px solid #b8e6c9; border-left: 4px solid #00a32a; padding: 16px 20px; border-radius: 4px; margin-bottom: 20px; display: flex; align-items: center; gap: 14px;">
                    <span class="dashicons dashicons-yes-alt" style="color: #00a32a; font-size: 28px; width: 28px; height: 28px;"></span>
                    <div>
                        <strong><?php esc_html_e( 'Setup complete!', 'autonomous-content-bot' ); ?></strong>
                        <?php esc_html_e( 'Your next step: scan your existing content so ACBP can suggest keywords and content opportunities. Scanning now automatically -- or press "Scan Now" below at any time.', 'autonomous-content-bot' ); ?>
                    </div>
                </div>
            <?php endif; ?>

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

            <!-- Scan Existing Content Card (ACBP-JOURNEY1 issues 3/4: this
                 page is the documented Discovery Hub landing target
                 (USER_JOURNEY.md, wizard's ?first_scan=1 redirect,
                 assets/js/admin.js's auto-scan-on-first_scan trigger) --
                 the scan control itself must live here for any of that to
                 actually work; it was lost when this page replaced
                 render_content_gaps_page() at the 'gaps' subtab route. -->
            <div style="margin-top: 20px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h2 style="margin: 0;"><?php esc_html_e( 'Scan Existing Content', 'autonomous-content-bot' ); ?></h2>
                        <p style="color: #50575e; margin: 5px 0 0 0;"><?php esc_html_e( 'Analyze your published posts to find missing SEO keywords and AEO question opportunities, and generate suggestions below.', 'autonomous-content-bot' ); ?></p>
                    </div>
                    <div style="display:flex; gap:8px; align-items:center;">
                        <button type="button" id="acb-scan-existing-btn" class="button button-primary"><?php esc_html_e( 'Scan Now', 'autonomous-content-bot' ); ?></button>
                        <button type="button" id="acb-run-now-btn" class="button"><?php esc_html_e( 'Run Now', 'autonomous-content-bot' ); ?></button>
                        <button type="button" id="acb-cancel-scan-btn" class="button"><?php esc_html_e( 'Cancel Scan', 'autonomous-content-bot' ); ?></button>
                    </div>
                </div>
                <div id="acb-scan-existing-status" style="display: none; margin-bottom: 15px;"></div>
                <div class="acb-scan-progress" style="display:none; margin-bottom:12px; background:#f0f0f1; border-radius:6px; overflow:hidden; height:12px;">
                    <div class="acb-scan-progress-bar" style="height:12px; width:0; background:#2271b1; color:#fff; font-size:10px; line-height:12px; text-align:center;"></div>
                </div>
                <div id="acb-scan-existing-results" class="acb-scan-results"></div>
            </div>

            <?php self::render_scan_suggestions_panel(); ?>

            <!-- Choose Your Next Step (ACBP-JOURNEY1 issue 4) -->
            <div style="margin-top: 20px; background: #f6f7f7; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                <h3 style="margin-top: 0;"><?php esc_html_e( 'Choose Your Next Step', 'autonomous-content-bot' ); ?></h3>
                <p style="color: #50575e;"><?php esc_html_e( 'Decide whether to optimize existing content or generate new articles based on gaps.', 'autonomous-content-bot' ); ?></p>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=quality' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Optimize Existing Content', 'autonomous-content-bot' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-planner' ) ); ?>" class="button"><?php esc_html_e( 'Generate New Content', 'autonomous-content-bot' ); ?></a>
                </div>
            </div>

            <script>
            var acbDiscoveryNonce = '<?php echo esc_js( wp_create_nonce( 'acb_discovery_metrics' ) ); ?>';
            var acbKeywordNonce = '<?php echo esc_js( wp_create_nonce( 'acb_keyword_metrics' ) ); ?>';
            var acbGapNonce = '<?php echo esc_js( wp_create_nonce( 'acb_aeo_nonce' ) ); ?>';
            </script>
        </div>
        <?php
    }

    /**
     * "Suggested from Your Scan" panel (ACBP-JOURNEY1 issue 3): once a
     * content scan has completed, turn it into deterministic, accept-
     * able suggestions for brand / keywords / voice / organization.
     * Never written automatically -- shown for review, applied only on
     * explicit user action (Apply / Apply All).
     */
    private static function render_scan_suggestions_panel(): void {
        if ( ! class_exists( 'ACB_Scan_Suggestions' ) ) {
            return;
        }

        if ( ! ACB_Scan_Suggestions::has_completed_scan() ) {
            ?>
            <div style="margin-top: 20px; background: #f6f7f7; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                <h2 style="margin: 0 0 8px 0;"><?php esc_html_e( 'Suggested from Your Scan', 'autonomous-content-bot' ); ?></h2>
                <p style="color: #50575e; margin: 0;"><?php esc_html_e( 'Run a scan above to get suggestions for your brand, keywords, voice, and organization details.', 'autonomous-content-bot' ); ?></p>
            </div>
            <?php
            return;
        }

        $suggestions = ACB_Scan_Suggestions::generate();
        ?>
        <div id="acb-scan-suggestions" style="margin-top: 20px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; flex-wrap: wrap; gap: 10px;">
                <h2 style="margin: 0;"><?php esc_html_e( 'Suggested from Your Scan', 'autonomous-content-bot' ); ?></h2>
                <button type="button" id="acb-apply-all-suggestions" class="button button-primary"><?php esc_html_e( 'Apply All', 'autonomous-content-bot' ); ?></button>
            </div>
            <p style="color: #50575e; margin: 0 0 15px 0;"><?php esc_html_e( 'Derived from your scanned content. Review each suggestion, then Apply the ones you want -- nothing is changed until you do.', 'autonomous-content-bot' ); ?></p>

            <div class="acb-suggestion-row" data-field="brand" style="display:flex; justify-content:space-between; align-items:flex-start; gap:15px; padding:12px 0; border-top:1px solid #f0f0f1;">
                <div>
                    <strong><?php esc_html_e( 'Brand', 'autonomous-content-bot' ); ?></strong>
                    <div><?php echo esc_html( $suggestions['brand']['value'] ); ?></div>
                    <p style="color:#999; font-size:12px; margin:4px 0 0;"><?php echo esc_html( sprintf( __( 'Based on: %s', 'autonomous-content-bot' ), $suggestions['brand']['source'] ) ); ?></p>
                </div>
                <button type="button" class="button acb-apply-suggestion" data-field="brand"><?php esc_html_e( 'Apply', 'autonomous-content-bot' ); ?></button>
            </div>

            <div class="acb-suggestion-row" data-field="keywords" style="display:flex; justify-content:space-between; align-items:flex-start; gap:15px; padding:12px 0; border-top:1px solid #f0f0f1;">
                <div>
                    <strong><?php esc_html_e( 'Targeted Keywords', 'autonomous-content-bot' ); ?></strong>
                    <div><?php echo esc_html( $suggestions['keywords']['value'] ?: __( '(no keyword signals found in scanned content)', 'autonomous-content-bot' ) ); ?></div>
                    <p style="color:#999; font-size:12px; margin:4px 0 0;"><?php echo esc_html( sprintf( __( 'Based on: %s', 'autonomous-content-bot' ), $suggestions['keywords']['source'] ) ); ?></p>
                </div>
                <button type="button" class="button acb-apply-suggestion" data-field="keywords" <?php disabled( $suggestions['keywords']['value'] === '' ); ?>><?php esc_html_e( 'Apply', 'autonomous-content-bot' ); ?></button>
            </div>

            <div class="acb-suggestion-row" data-field="voice" style="display:flex; justify-content:space-between; align-items:flex-start; gap:15px; padding:12px 0; border-top:1px solid #f0f0f1;">
                <div>
                    <strong><?php esc_html_e( 'Voice / Tone', 'autonomous-content-bot' ); ?></strong>
                    <div><?php echo esc_html( ucfirst( $suggestions['voice']['tone_preset'] ) ); ?><?php echo $suggestions['voice']['persona'] ? ' -- ' . esc_html( $suggestions['voice']['persona'] ) : ''; ?></div>
                    <p style="color:#999; font-size:12px; margin:4px 0 0;"><?php echo esc_html( sprintf( __( 'Based on: %s', 'autonomous-content-bot' ), $suggestions['voice']['source'] ) ); ?></p>
                </div>
                <button type="button" class="button acb-apply-suggestion" data-field="voice"><?php esc_html_e( 'Apply', 'autonomous-content-bot' ); ?></button>
            </div>

            <div class="acb-suggestion-row" data-field="organization" style="display:flex; justify-content:space-between; align-items:flex-start; gap:15px; padding:12px 0; border-top:1px solid #f0f0f1;">
                <div>
                    <strong><?php esc_html_e( 'Organization Details', 'autonomous-content-bot' ); ?></strong>
                    <div><?php echo esc_html( $suggestions['organization']['description'] ?: __( '(no description signal found)', 'autonomous-content-bot' ) ); ?></div>
                    <?php if ( $suggestions['organization']['industry'] ) : ?>
                        <div style="color:#50575e; font-size:13px;"><?php echo esc_html( sprintf( __( 'Industry: %s', 'autonomous-content-bot' ), $suggestions['organization']['industry'] ) ); ?></div>
                    <?php endif; ?>
                    <p style="color:#999; font-size:12px; margin:4px 0 0;"><?php echo esc_html( sprintf( __( 'Based on: %s', 'autonomous-content-bot' ), $suggestions['organization']['source'] ) ); ?></p>
                </div>
                <button type="button" class="button acb-apply-suggestion" data-field="organization"><?php esc_html_e( 'Apply', 'autonomous-content-bot' ); ?></button>
            </div>

            <div id="acb-suggestions-status" style="margin-top: 10px;"></div>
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

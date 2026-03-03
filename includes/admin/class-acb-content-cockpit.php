<?php
/**
 * Content AI Cockpit Hub
 *
 * Unified dashboard with tabbed navigation for content generation, optimization,
 * planning, and monitoring. Integrates AEO features into a single interface.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Content_Cockpit {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_acb_quick_generate', array( $this, 'ajax_quick_generate' ) );
        add_action( 'wp_ajax_acb_gap_analysis', array( $this, 'ajax_gap_analysis' ) );
        add_action( 'wp_ajax_acb_test_provider', array( $this, 'ajax_test_provider' ) );
    }

    /**
     * Static render method for Dashboard page
     */
    public static function render_page() {
        self::instance()->render_cockpit();
    }

    /**
     * Static render method for Optimizer page (AEO integration)
     */
    public static function render_optimizer_page() {
        self::instance()->render_optimizer();
    }

    /**
     * Static render method for Planner page
     */
    public static function render_planner_page() {
        self::instance()->render_planner();
    }

    /**
     * Static render method for Settings page
     */
    public static function render_settings_page() {
        self::instance()->render_settings();
    }

    /**
     * Static render method for Logs page
     */
    public static function render_logs_page() {
        self::instance()->render_logs();
    }

    /**
     * Get current tab from URL
     */
    private function get_current_tab() {
        $page = $_GET['page'] ?? 'acb-cockpit';
        $tab_map = array(
            'acb-cockpit'   => 'dashboard',
            'acb-optimizer' => 'optimizer',
            'acb-planner'   => 'planner',
            'acb-settings'  => 'settings',
            'acb-logs'      => 'logs',
        );
        return $tab_map[ $page ] ?? 'dashboard';
    }

    /**
     * Render tab navigation header
     */
    private function render_header( $title = '' ) {
        $current_tab = $this->get_current_tab();
        $tabs = array(
            'dashboard' => array(
                'label' => __( 'Dashboard', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-cockpit' ),
                'icon'  => 'dashicons-dashboard',
            ),
            'optimizer' => array(
                'label' => __( 'Optimizer', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-optimizer' ),
                'icon'  => 'dashicons-superhero',
            ),
            'planner' => array(
                'label' => __( 'Planner', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-planner' ),
                'icon'  => 'dashicons-calendar-alt',
            ),
            'settings' => array(
                'label' => __( 'Settings', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-settings' ),
                'icon'  => 'dashicons-admin-generic',
            ),
            'logs' => array(
                'label' => __( 'Logs', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-logs' ),
                'icon'  => 'dashicons-list-view',
            ),
        );
        ?>
        <div class="wrap acb-cockpit-wrap">
            <h1 style="display: flex; align-items: center; gap: 10px;">
                <span class="dashicons dashicons-robot" style="font-size: 28px; width: 28px; height: 28px;"></span>
                <?php esc_html_e( 'Content AI', 'autonomous-content-bot' ); ?>
                <?php if ( $title ) : ?>
                    <span style="color: #646970; font-weight: normal;"> / <?php echo esc_html( $title ); ?></span>
                <?php endif; ?>
            </h1>

            <nav class="nav-tab-wrapper" style="margin-bottom: 20px;">
                <?php foreach ( $tabs as $tab_id => $tab ) : ?>
                    <a href="<?php echo esc_url( $tab['url'] ); ?>"
                       class="nav-tab <?php echo $current_tab === $tab_id ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>" style="margin-right: 4px;"></span>
                        <?php echo esc_html( $tab['label'] ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php
    }

    /**
     * Close the wrap div
     */
    private function render_footer() {
        echo '</div>';
    }

    /**
     * Render Dashboard (main cockpit)
     */
    public function render_cockpit() {
        $this->render_header( __( 'Dashboard', 'autonomous-content-bot' ) );

        $planner_stats = class_exists( 'ACB_Content_Planner' ) ? ACB_Content_Planner::get_stats() : array();
        $run_status = get_transient( 'acb_run_status' );
        $recent_posts = $this->get_generated_posts( 5 );
        $performance = $this->get_performance_summary();
        $ga_performance = $this->get_ga_performance_summary();
        $impact_data = $this->get_impact_data();
        ?>

        <!-- Workflow Banner -->
        <?php
        $current_page = $_GET['page'] ?? '';
        $workflow_steps = array(
            array( 'id' => 'discover',  'label' => __( 'Discover', 'autonomous-content-bot' ),  'icon' => 'dashicons-search',       'url' => admin_url( 'admin.php?page=acb-optimizer&subtab=gaps' ) ),
            array( 'id' => 'plan',      'label' => __( 'Plan', 'autonomous-content-bot' ),      'icon' => 'dashicons-calendar-alt',  'url' => admin_url( 'admin.php?page=acb-planner' ) ),
            array( 'id' => 'generate',  'label' => __( 'Generate', 'autonomous-content-bot' ),  'icon' => 'dashicons-edit',          'url' => admin_url( 'admin.php?page=acb-cockpit' ) ),
            array( 'id' => 'optimize',  'label' => __( 'Optimize', 'autonomous-content-bot' ),  'icon' => 'dashicons-superhero',     'url' => admin_url( 'admin.php?page=acb-optimizer' ) ),
            array( 'id' => 'promote',   'label' => __( 'Promote', 'autonomous-content-bot' ),   'icon' => 'dashicons-share',         'url' => '#acb-promote-widget' ),
        );
        $active_map = array(
            'acb-cockpit'   => 'generate',
            'acb-planner'   => 'plan',
            'acb-optimizer' => ( isset( $_GET['subtab'] ) && 'gaps' === $_GET['subtab'] ) ? 'discover' : 'optimize',
        );
        $active_step = $active_map[ $current_page ] ?? '';
        ?>
        <div class="acb-workflow-banner">
            <div class="acb-workflow-banner__steps">
                <span class="acb-workflow-banner__label"><?php esc_html_e( 'Workflow:', 'autonomous-content-bot' ); ?></span>
                <div class="acb-workflow-banner__nav">
                    <?php foreach ( $workflow_steps as $i => $step ) : ?>
                        <?php if ( $i > 0 ) : ?>
                            <span class="acb-workflow-banner__arrow">→</span>
                        <?php endif; ?>
                        <a href="<?php echo esc_url( $step['url'] ); ?>" class="acb-workflow-banner__step <?php echo $active_step === $step['id'] ? 'is-active' : ''; ?>">
                            <span class="dashicons <?php echo esc_attr( $step['icon'] ); ?>"></span>
                            <?php echo esc_html( $step['label'] ); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ( ! empty( $impact_data['next_action'] ) ) : ?>
                <a href="<?php echo esc_url( $impact_data['next_action']['url'] ); ?>" class="button acb-workflow-banner__cta">
                    <?php echo esc_html( $impact_data['next_action']['label'] ); ?> →
                </a>
            <?php endif; ?>
        </div>

        <!-- Impact & Next Step Panels -->
        <div class="acb-impact-panels acb-grid-4">
            <!-- Schema % Panel -->
            <div class="acb-impact-card acb-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h4 class="acb-impact-label"><?php esc_html_e( 'Schema Coverage', 'autonomous-content-bot' ); ?></h4>
                        <div class="acb-stat-number" style="color: <?php echo $impact_data['schema_percent'] >= 80 ? '#00a32a' : ( $impact_data['schema_percent'] >= 50 ? '#dba617' : '#d63638' ); ?>;">
                            <?php echo esc_html( $impact_data['schema_percent'] ); ?>%
                        </div>
                    </div>
                    <span class="dashicons dashicons-code-standards" style="font-size: 24px; color: #2271b1; opacity: 0.5;"></span>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=schema' ) ); ?>" class="acb-card-cta">
                    <?php echo esc_html( __( 'Add Schema Markup', 'autonomous-content-bot' ) . ' →' ); ?>
                </a>
            </div>

            <!-- Freshness Panel -->
            <div class="acb-impact-card acb-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h4 class="acb-impact-label"><?php esc_html_e( 'Content Freshness', 'autonomous-content-bot' ); ?></h4>
                        <div class="acb-stat-number" style="color: <?php echo $impact_data['stale_count'] <= 5 ? '#00a32a' : ( $impact_data['stale_count'] <= 15 ? '#dba617' : '#d63638' ); ?>;">
                            <?php echo esc_html( $impact_data['stale_count'] ); ?>
                        </div>
                        <span class="acb-stat-label"><?php esc_html_e( 'posts need refresh', 'autonomous-content-bot' ); ?></span>
                    </div>
                    <span class="dashicons dashicons-update" style="font-size: 24px; color: #dba617; opacity: 0.5;"></span>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=refresh' ) ); ?>" class="acb-card-cta">
                    <?php echo esc_html( __( 'Refresh stale content', 'autonomous-content-bot' ) . ' →' ); ?>
                </a>
            </div>

            <!-- Internal Links Panel -->
            <div class="acb-impact-card acb-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h4 class="acb-impact-label"><?php esc_html_e( 'Internal Links', 'autonomous-content-bot' ); ?></h4>
                        <div class="acb-stat-number" style="color: <?php echo $impact_data['orphan_count'] <= 3 ? '#00a32a' : ( $impact_data['orphan_count'] <= 10 ? '#dba617' : '#d63638' ); ?>;">
                            <?php echo esc_html( $impact_data['orphan_count'] ); ?>
                        </div>
                        <span class="acb-stat-label"><?php esc_html_e( 'orphan pages', 'autonomous-content-bot' ); ?></span>
                    </div>
                    <span class="dashicons dashicons-admin-links" style="font-size: 24px; color: #8c6bb1; opacity: 0.5;"></span>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=visibility' ) ); ?>" class="acb-card-cta">
                    <?php echo esc_html( __( 'Improve linking', 'autonomous-content-bot' ) . ' →' ); ?>
                </a>
            </div>

            <!-- Quality Score Panel -->
            <div class="acb-impact-card acb-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h4 class="acb-impact-label"><?php esc_html_e( 'Avg Quality Score', 'autonomous-content-bot' ); ?></h4>
                        <div class="acb-stat-number" style="color: <?php echo $performance['avg_quality'] >= 70 ? '#00a32a' : ( $performance['avg_quality'] >= 50 ? '#dba617' : '#d63638' ); ?>;">
                            <?php echo esc_html( $performance['avg_quality'] ); ?>%
                        </div>
                    </div>
                    <span class="dashicons dashicons-awards" style="font-size: 24px; color: #00a32a; opacity: 0.5;"></span>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=quality' ) ); ?>" class="acb-card-cta">
                    <?php echo esc_html( __( 'Review quality gate', 'autonomous-content-bot' ) . ' →' ); ?>
                </a>
            </div>
        </div>

        <!-- Discover Content Opportunities CTA -->
        <div class="acb-discover-cta">
            <span class="dashicons dashicons-search" style="font-size: 36px; width: 36px; height: 36px; color: #667eea;"></span>
            <div class="acb-discover-cta__content">
                <h3><?php esc_html_e( 'Discover Content Opportunities', 'autonomous-content-bot' ); ?></h3>
                <p><?php esc_html_e( 'Scan existing content or analyze competitors to find keyword gaps and new topic ideas.', 'autonomous-content-bot' ); ?></p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=gaps' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Find Keyword Gaps', 'autonomous-content-bot' ); ?>
                </a>
            </div>
        </div>

        <div class="acb-cockpit-grid">

            <!-- Quick Generate Widget -->
            <div class="acb-widget">
                <h2 class="acb-heading-icon">
                    <span class="dashicons dashicons-edit" style="color: #2271b1;"></span>
                    <?php esc_html_e( 'Quick Generate', 'autonomous-content-bot' ); ?>
                </h2>
                <p class="description"><?php esc_html_e( 'Generate an article instantly from a topic.', 'autonomous-content-bot' ); ?></p>
                <div style="margin-top: 15px;">
                    <input type="text" id="acb-quick-topic" class="large-text" placeholder="<?php esc_attr_e( 'Enter a topic...', 'autonomous-content-bot' ); ?>">
                    <button type="button" id="acb-quick-generate-btn" class="button button-primary" style="margin-top: 10px;">
                        <?php esc_html_e( 'Generate Now', 'autonomous-content-bot' ); ?>
                    </button>
                    <button type="button" class="button button-secondary acb-test-provider-btn" data-nonce="<?php echo esc_attr( wp_create_nonce( 'acb_cockpit_nonce' ) ); ?>" style="margin-top: 10px; margin-left: 6px;">
                        <?php esc_html_e( 'Test Provider', 'autonomous-content-bot' ); ?>
                    </button>
                </div>
                <div id="acb-quick-status" style="margin-top: 15px;"></div>
                <div id="acb-test-provider-status" style="margin-top: 10px;"></div>
            </div>

            <!-- Generation Status Widget -->
            <div class="acb-widget">
                <h2 class="acb-heading-icon">
                    <span class="dashicons dashicons-update" style="color: <?php echo $run_status && isset( $run_status['status'] ) && $run_status['status'] === 'running' ? '#dba617' : '#00a32a'; ?>;"></span>
                    <?php esc_html_e( 'Generation Status', 'autonomous-content-bot' ); ?>
                </h2>
                <?php if ( $run_status && isset( $run_status['status'] ) ) : ?>
                    <div style="padding: 15px; background: <?php echo $run_status['status'] === 'running' ? '#fff8e5' : ( $run_status['status'] === 'error' ? '#fcf0f1' : '#f0f6fc' ); ?>; border-radius: 4px;">
                        <strong><?php echo esc_html( ucfirst( $run_status['status'] ) ); ?></strong>
                        <p style="margin: 5px 0 0 0; color: #50575e;"><?php echo esc_html( $run_status['message'] ?? '' ); ?></p>
                        <?php if ( ! empty( $run_status['timestamp'] ) ) : ?>
                            <p style="margin: 5px 0 0 0; font-size: 11px; color: #999;">
                                <?php echo esc_html( human_time_diff( $run_status['timestamp'], time() ) . ' ' . __( 'ago', 'autonomous-content-bot' ) ); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php else : ?>
                    <p style="color: #50575e;"><?php esc_html_e( 'No active generation. Ready to create content.', 'autonomous-content-bot' ); ?></p>
                <?php endif; ?>
                <p style="margin-top: 15px;">
                    <?php
                    $next_run = wp_next_scheduled( 'acb_generation_cron' );
                    if ( $next_run ) {
                        printf(
                            esc_html__( 'Next scheduled: %s', 'autonomous-content-bot' ),
                            '<strong>' . esc_html( wp_date( 'M j, g:i a', $next_run ) ) . '</strong>'
                        );
                    } else {
                        esc_html_e( 'No scheduled runs configured.', 'autonomous-content-bot' );
                    }
                    ?>
                </p>
            </div>

            <!-- Planner Stats Widget -->
            <div class="acb-widget">
                <h2 class="acb-heading-icon">
                    <span class="dashicons dashicons-calendar-alt" style="color: #8c6bb1;"></span>
                    <?php esc_html_e( 'Content Planner', 'autonomous-content-bot' ); ?>
                </h2>
                <div style="display: flex; gap: 20px; margin: 15px 0;">
                    <div style="text-align: center;">
                        <div style="font-size: 28px; font-weight: bold; color: #2271b1;"><?php echo (int) ( $planner_stats['total'] ?? 0 ); ?></div>
                        <div class="acb-stat-label"><?php esc_html_e( 'Total', 'autonomous-content-bot' ); ?></div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 28px; font-weight: bold; color: #00a32a;"><?php echo (int) ( $planner_stats['pending'] ?? 0 ); ?></div>
                        <div class="acb-stat-label"><?php esc_html_e( 'Pending', 'autonomous-content-bot' ); ?></div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 28px; font-weight: bold; color: #d63638;"><?php echo (int) ( $planner_stats['overdue'] ?? 0 ); ?></div>
                        <div class="acb-stat-label"><?php esc_html_e( 'Overdue', 'autonomous-content-bot' ); ?></div>
                    </div>
                </div>
                <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-planner' ) ); ?>" class="button button-small"><?php esc_html_e( 'View Planner', 'autonomous-content-bot' ); ?></a></p>
            </div>

            <!-- Content Performance Widget -->
            <div class="acb-widget">
                <h2 class="acb-heading-icon">
                    <span class="dashicons dashicons-chart-bar" style="color: #2271b1;"></span>
                    <?php esc_html_e( 'Content Performance', 'autonomous-content-bot' ); ?>
                </h2>
                <?php if ( ! empty( $ga_performance['configured'] ) ) : ?>
                    <?php $summary = $ga_performance['summary'] ?? array(); ?>
                    <div class="acb-grid-2" style="margin: 15px 0;">
                        <div class="acb-stat-card acb-stat-card--green">
                            <div class="acb-stat-number"><?php echo esc_html( $summary['avg_engagement_change'] ?? 0 ); ?>%</div>
                            <div class="acb-stat-label"><?php esc_html_e( 'Avg. Engagement Change', 'autonomous-content-bot' ); ?></div>
                        </div>
                        <div class="acb-stat-card acb-stat-card--blue">
                            <div class="acb-stat-number"><?php echo esc_html( $summary['avg_pageview_change'] ?? 0 ); ?>%</div>
                            <div class="acb-stat-label"><?php esc_html_e( 'Avg. Pageview Change', 'autonomous-content-bot' ); ?></div>
                        </div>
                    </div>
                    <p class="acb-card-cta">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=performance' ) ); ?>">
                            <?php esc_html_e( 'View Details →', 'autonomous-content-bot' ); ?>
                        </a>
                    </p>
                <?php else : ?>
                    <p><?php esc_html_e( 'Connect Google Analytics to track content performance.', 'autonomous-content-bot' ); ?></p>
                    <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-settings' ) ); ?>" class="button button-small"><?php esc_html_e( 'Configure Analytics', 'autonomous-content-bot' ); ?></a></p>
                <?php endif; ?>
            </div>

            <!-- Recent Articles Widget -->
            <div class="acb-widget" style="grid-column: span 2;">
                <h2 class="acb-heading-icon">
                    <span class="dashicons dashicons-media-text" style="color: #135e96;"></span>
                    <?php esc_html_e( 'Recent Generated Articles', 'autonomous-content-bot' ); ?>
                </h2>
                <?php if ( ! empty( $recent_posts ) ) : ?>
                    <table class="wp-list-table widefat fixed striped" style="margin-top: 10px;">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Title', 'autonomous-content-bot' ); ?></th>
                                <th style="width: 100px;"><?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?></th>
                                <th style="width: 100px;"><?php esc_html_e( 'Quality', 'autonomous-content-bot' ); ?></th>
                                <th style="width: 120px;"><?php esc_html_e( 'Date', 'autonomous-content-bot' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $recent_posts as $post ) :
                                $quality = get_post_meta( $post->ID, '_acb_quality_score', true );
                            ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>">
                                            <?php echo esc_html( $post->post_title ); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span style="color: <?php echo $post->post_status === 'publish' ? '#00a32a' : '#dba617'; ?>;">
                                            <?php echo esc_html( ucfirst( $post->post_status ) ); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ( $quality ) : ?>
                                            <span style="color: <?php echo $quality >= 70 ? '#00a32a' : ( $quality >= 50 ? '#dba617' : '#d63638' ); ?>;">
                                                <?php echo esc_html( $quality ); ?>%
                                            </span>
                                        <?php else : ?>
                                            <span style="color: #50575e;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( get_the_date( 'M j, Y', $post ) ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p style="color: #50575e;"><?php esc_html_e( 'No generated articles yet. Use Quick Generate to create your first!', 'autonomous-content-bot' ); ?></p>
                <?php endif; ?>
            </div>

            <!-- Social Promotion Widget -->
            <div class="acb-widget" id="acb-promote-widget">
                <h2 class="acb-heading-icon">
                    <span class="dashicons dashicons-share" style="color: #1da1f2;"></span>
                    <?php esc_html_e( 'Social Promotion', 'autonomous-content-bot' ); ?>
                </h2>
                <?php
                $acb_options = get_option( 'acb_settings', array() );
                $social_enabled = ! empty( $acb_options['enable_social_promotion'] );
                $twitter_configured = ! empty( $acb_options['twitter_api_key'] );
                $linkedin_configured = ! empty( $acb_options['linkedin_access_token'] );
                $facebook_configured = ! empty( $acb_options['facebook_page_id'] ) && ! empty( $acb_options['facebook_page_access_token'] );
                $instagram_configured = ! empty( $acb_options['instagram_business_id'] ) && ! empty( $acb_options['facebook_page_access_token'] );
                $social_posts_count = (int) get_option( 'acb_social_posts_sent', 0 );
                ?>
                <?php if ( $social_enabled && ( $twitter_configured || $linkedin_configured || $facebook_configured || $instagram_configured ) ) : ?>
                    <div style="margin: 10px 0;">
                        <?php if ( $twitter_configured ) : ?>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                                <span style="color: #00a32a;">&#10003;</span>
                                <span><?php esc_html_e( 'Twitter/X connected', 'autonomous-content-bot' ); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ( $linkedin_configured ) : ?>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                                <span style="color: #00a32a;">&#10003;</span>
                                <span><?php esc_html_e( 'LinkedIn connected', 'autonomous-content-bot' ); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ( $facebook_configured ) : ?>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                                <span style="color: #00a32a;">&#10003;</span>
                                <span><?php esc_html_e( 'Facebook connected', 'autonomous-content-bot' ); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ( $instagram_configured ) : ?>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                                <span style="color: #00a32a;">&#10003;</span>
                                <span><?php esc_html_e( 'Instagram connected', 'autonomous-content-bot' ); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <p class="acb-stat-label">
                        <?php printf( esc_html__( '%d social posts sent', 'autonomous-content-bot' ), $social_posts_count ); ?>
                    </p>
                    <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-settings' ) ); ?>" class="button button-small"><?php esc_html_e( 'Configure Social', 'autonomous-content-bot' ); ?></a></p>
                    <?php if ( $social_posts_count > 0 ) : ?>
                        <p><a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=gaps' ) ); ?>" class="button button-small"><?php esc_html_e( 'Discover More Topics →', 'autonomous-content-bot' ); ?></a></p>
                    <?php endif; ?>
                <?php else : ?>
                    <p style="color: #50575e;"><?php esc_html_e( 'Automatically share new articles to social media after publishing.', 'autonomous-content-bot' ); ?></p>
                    <p>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-settings' ) ); ?>" class="button button-small">
                            <?php esc_html_e( 'Set Up Social Sharing', 'autonomous-content-bot' ); ?>
                        </a>
                    </p>
                <?php endif; ?>
            </div>

        </div>

        <script>
        jQuery(document).ready(function($) {
            // Quick Generate
            $('#acb-quick-generate-btn').on('click', function() {
                var topic = $('#acb-quick-topic').val().trim();
                if (!topic) {
                    alert('<?php esc_html_e( 'Please enter a topic.', 'autonomous-content-bot' ); ?>');
                    return;
                }

                var $btn = $(this);
                var $status = $('#acb-quick-status');

                $btn.prop('disabled', true).text('<?php esc_html_e( 'Generating...', 'autonomous-content-bot' ); ?>');
                $status.html('<p><span class="spinner is-active" style="float: none;"></span> <?php esc_html_e( 'Running content pipeline...', 'autonomous-content-bot' ); ?></p>');

                $.post(ajaxurl, {
                    action: 'acb_quick_generate',
                    nonce: '<?php echo wp_create_nonce( 'acb_cockpit_nonce' ); ?>',
                    topic: topic
                }, function(response) {
                    $btn.prop('disabled', false).text('<?php esc_html_e( 'Generate Now', 'autonomous-content-bot' ); ?>');
                    if (response.success) {
                        $status.html('<p style="color: #00a32a;">&#10003; ' + response.data.message + '</p>' +
                            '<p><a href="' + response.data.edit_url + '" class="button button-small" target="_blank"><?php esc_html_e( 'Edit Post', 'autonomous-content-bot' ); ?></a> <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer' ) ); ?>" class="button button-small"><?php esc_html_e( 'Optimize with AEO →', 'autonomous-content-bot' ); ?></a></p>');
                        $('#acb-quick-topic').val('');
                    } else {
                        $status.html('<p style="color: #d63638;">&#10007; ' + response.data.message + '</p>');
                    }
                }).fail(function() {
                    $btn.prop('disabled', false).text('<?php esc_html_e( 'Generate Now', 'autonomous-content-bot' ); ?>');
                    $status.html('<p style="color: #d63638;"><?php esc_html_e( 'Request failed. Please try again.', 'autonomous-content-bot' ); ?></p>');
                });
            });
        });
        </script>
        <?php
        $this->render_footer();
    }

    /**
     * Render Optimizer page (AEO integration with subtabs)
     * AEO pages have their own wrap div, so we render a navigation bar above them
     */
    public function render_optimizer() {
        $subtab = $_GET['subtab'] ?? 'gaps';
        $subtab_groups = array(
            ''         => array( 'dashboard' => __( 'Overview', 'autonomous-content-bot' ) ),
            'Discover' => array(
                'gaps'   => __( 'Discovery', 'autonomous-content-bot' ),
                'review' => __( 'Review Queue', 'autonomous-content-bot' ),
            ),
            'Quality'  => array(
                'quality'  => __( 'Quality Gate', 'autonomous-content-bot' ),
                'voice'    => __( 'Voice', 'autonomous-content-bot' ),
                'pipeline' => __( 'Pipeline', 'autonomous-content-bot' ),
            ),
            'Optimize' => array(
                'schema'       => __( 'Schema', 'autonomous-content-bot' ),
                'faq'          => __( 'FAQ Sets', 'autonomous-content-bot' ),
                'organization' => __( 'Organization', 'autonomous-content-bot' ),
                'visibility'   => __( 'Visibility', 'autonomous-content-bot' ),
                'llms'         => __( 'llms.txt', 'autonomous-content-bot' ),
                'humans'       => __( 'humans.txt', 'autonomous-content-bot' ),
                'performance'  => __( 'Performance', 'autonomous-content-bot' ),
            ),
            'Promote' => array(
                'promotion' => __( 'Promotion Pack', 'autonomous-content-bot' ),
            ),
            'Maintain' => array(
                'refresh' => __( 'Content Refresh', 'autonomous-content-bot' ),
            ),
        );

        $base_url = admin_url( 'admin.php?page=acb-optimizer' );
        ?>
        <div style="margin: 10px 20px 15px 0;" class="acb-card">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 15px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-cockpit' ) ); ?>" class="button button-secondary">
                        <span class="dashicons dashicons-arrow-left-alt" style="vertical-align: middle;"></span>
                    </a>
                    <h2 class="acb-heading-icon" style="margin: 0;">
                        <span class="dashicons dashicons-robot" style="color: #667eea;"></span>
                        <?php esc_html_e( 'Content AI', 'autonomous-content-bot' ); ?>
                        <span style="color: #646970; font-weight: normal;"> / <?php esc_html_e( 'Optimizer', 'autonomous-content-bot' ); ?></span>
                    </h2>
                </div>
            </div>
            <div class="acb-optimizer-subtabs">
                <?php foreach ( $subtab_groups as $group_label => $tabs ) : ?>
                    <?php if ( '' !== $group_label ) : ?>
                        <span class="acb-subtab-group-label"><?php echo esc_html( $group_label ); ?></span>
                    <?php endif; ?>
                    <?php foreach ( $tabs as $tab_id => $tab_label ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( 'subtab', $tab_id, $base_url ) ); ?>"
                           class="button <?php echo $subtab === $tab_id ? 'button-primary' : 'button-secondary'; ?>">
                            <?php echo esc_html( $tab_label ); ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        // Map subtab to AEO admin render method
        $aeo_admin = ACB_AEO_Admin::instance();
        switch ( $subtab ) {
            case 'organization':
                $aeo_admin->render_organization_page();
                break;
            case 'voice':
                $aeo_admin->render_voice_page();
                break;
            case 'schema':
                $aeo_admin->render_schema_page();
                break;
            case 'faq':
                $aeo_admin->render_faq_sets_page();
                break;
            case 'visibility':
                $aeo_admin->render_visibility_page();
                break;
            case 'llms':
                $aeo_admin->render_llms_txt_page();
                break;
            case 'humans':
                $aeo_admin->render_humans_txt_page();
                break;
            case 'performance':
                $aeo_admin->render_performance_page();
                break;
            case 'quality':
                $aeo_admin->render_quality_gate_page();
                break;
            case 'gaps':
                ACB_Discovery_Dashboard::render();
                break;
            case 'review':
                $aeo_admin->render_review_queue_page();
                break;
            case 'pipeline':
                $aeo_admin->render_pipeline_config_page();
                break;
            case 'refresh':
                $aeo_admin->render_content_refresh_page();
                break;
            case 'promotion':
                if ( class_exists( 'ACB_Promotion_Pack' ) ) {
                    ACB_Promotion_Pack::render_admin_page();
                } else {
                    echo '<div class="wrap"><h1>' . esc_html__( 'Promotion Pack', 'autonomous-content-bot' ) . '</h1>';
                    echo '<p>' . esc_html__( 'Promotion Pack module not loaded.', 'autonomous-content-bot' ) . '</p></div>';
                }
                break;
            default:
                $aeo_admin->render_dashboard_page();
                break;
        }
    }

    /**
     * Render Planner page
     */
    public function render_planner() {
        ?>
        <div style="margin: 10px 20px 0 0;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-cockpit' ) ); ?>" class="button button-secondary" style="margin-bottom: 10px;">
                <span class="dashicons dashicons-arrow-left-alt" style="vertical-align: middle; margin-right: 4px;"></span>
                <?php esc_html_e( 'Back to Content AI Dashboard', 'autonomous-content-bot' ); ?>
            </a>
        </div>
        <?php
        if ( class_exists( 'ACB_Content_Planner_Page' ) ) {
            ACB_Content_Planner_Page::render();
        } else {
            echo '<p>' . esc_html__( 'Content Planner not available.', 'autonomous-content-bot' ) . '</p>';
        }
    }

    /**
     * Render Settings page
     * Settings and Logs have their own full page structure, so we just render
     * a breadcrumb link back to Content AI and then render the original page
     */
    public function render_settings() {
        ?>
        <div style="margin: 10px 20px 0 0;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-cockpit' ) ); ?>" class="button button-secondary" style="margin-bottom: 10px;">
                <span class="dashicons dashicons-arrow-left-alt" style="vertical-align: middle; margin-right: 4px;"></span>
                <?php esc_html_e( 'Back to Content AI Dashboard', 'autonomous-content-bot' ); ?>
            </a>
        </div>
        <?php
        $acb = Autonomous_Content_Bot::get_instance();
        $acb->render_admin_page();
    }

    /**
     * Render Logs page
     */
    public function render_logs() {
        ?>
        <div style="margin: 10px 20px 0 0;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-cockpit' ) ); ?>" class="button button-secondary" style="margin-bottom: 10px;">
                <span class="dashicons dashicons-arrow-left-alt" style="vertical-align: middle; margin-right: 4px;"></span>
                <?php esc_html_e( 'Back to Content AI Dashboard', 'autonomous-content-bot' ); ?>
            </a>
        </div>
        <?php
        $acb = Autonomous_Content_Bot::get_instance();
        $acb->render_logs_page();
    }

    /**
     * Get impact data for dashboard panels
     */
    private function get_impact_data() {
        global $wpdb;

        $data = array(
            'schema_percent' => 0,
            'stale_count'    => 0,
            'orphan_count'   => 0,
            'next_action'    => null,
        );

        // Calculate schema coverage %
        if ( class_exists( 'ACB_AEO_Admin' ) ) {
            $schema_coverage = ACB_AEO_Admin::get_canonical_schema_coverage();
            $data['schema_percent'] = $schema_coverage['percent'];
        }

        // Count stale posts (older than 6 months, not refreshed)
        $six_months_ago = date( 'Y-m-d H:i:s', strtotime( '-6 months' ) );
        $data['stale_count'] = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_acb_last_refresh'
             WHERE p.post_type = 'post' AND p.post_status = 'publish'
             AND p.post_modified < %s
             AND (pm.meta_value IS NULL OR pm.meta_value < %s)",
            $six_months_ago,
            $six_months_ago
        ) );

        // Count orphan pages (posts with no internal links pointing to them)
        $data['orphan_count'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_acb_inbound_links'
             WHERE p.post_type = 'post' AND p.post_status = 'publish'
             AND (pm.meta_value IS NULL OR pm.meta_value = '0' OR pm.meta_value = '')"
        );

        // Determine next best action
        if ( $data['schema_percent'] < 50 ) {
            $data['next_action'] = array(
                'label' => __( 'Add Schema Markup', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-optimizer&subtab=schema' ),
            );
        } elseif ( $data['stale_count'] > 10 ) {
            $data['next_action'] = array(
                'label' => __( 'Refresh Stale Content', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-optimizer&subtab=refresh' ),
            );
        } elseif ( $data['orphan_count'] > 5 ) {
            $data['next_action'] = array(
                'label' => __( 'Fix Internal Links', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-optimizer&subtab=visibility' ),
            );
        } else {
            $data['next_action'] = array(
                'label' => __( 'Review Quality', 'autonomous-content-bot' ),
                'url'   => admin_url( 'admin.php?page=acb-optimizer&subtab=quality' ),
            );
        }

        return $data;
    }

    private function get_generated_posts( $limit = 5 ) {
        return get_posts( array(
            'post_type'      => 'post',
            'posts_per_page' => $limit,
            'post_status'    => array( 'publish', 'draft', 'pending' ),
            'meta_key'       => '_acb_generated',
            'meta_value'     => '1',
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
    }

    private function get_performance_summary() {
        global $wpdb;

        $total = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_acb_generated' AND meta_value = '1'"
        );

        $published = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE pm.meta_key = '_acb_generated' AND pm.meta_value = '1'
             AND p.post_status = %s",
            'publish'
        ) );

        $avg_quality = (int) $wpdb->get_var(
            "SELECT AVG(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta}
             WHERE meta_key = '_acb_quality_score' AND meta_value != ''"
        );

        return array(
            'total_generated' => $total,
            'published'       => $published,
            'avg_quality'     => $avg_quality ?: 0,
        );
    }

    private function get_ga_performance_summary() {
        $options = get_option( 'acb_settings', array() );
        $configured = ! empty( $options['enable_analytics'] )
            && ! empty( $options['ga_property_id'] )
            && ! empty( $options['ga_credentials_json'] );

        if ( ! $configured ) {
            return array( 'configured' => false );
        }

        $cached = get_transient( 'acb_perf_summary' );
        if ( is_array( $cached ) ) {
            $cached['configured'] = true;
            return $cached;
        }

        require_once ACB_PLUGIN_DIR . 'includes/class-llm-client.php';
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-analytics-agent.php';
        $llm_client = new ACB_LLM_Client( $options );
        $agent = new ACB_Analytics_Agent( $llm_client, $options );
        $data = $agent->get_acb_content_performance_summary();

        set_transient( 'acb_perf_summary', $data, HOUR_IN_SECONDS );
        $data['configured'] = true;

        return $data;
    }

    public function ajax_quick_generate() {
        check_ajax_referer( 'acb_cockpit_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 300 );
        }

        // Set run status
        set_transient( 'acb_run_status', array(
            'status'    => 'running',
            'message'   => __( 'Generating content...', 'autonomous-content-bot' ),
            'timestamp' => time(),
        ), 600 );

        $topic = sanitize_text_field( $_POST['topic'] ?? '' );
        if ( empty( $topic ) ) {
            wp_send_json_error( array( 'message' => __( 'Topic is required.', 'autonomous-content-bot' ) ) );
        }

        try {
            $options = get_option( 'acb_settings', array() );

            $source_posts = get_posts( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'orderby'        => 'rand',
            ) );

            if ( empty( $source_posts ) ) {
                set_transient( 'acb_run_status', array(
                    'status'    => 'error',
                    'message'   => __( 'No source posts available.', 'autonomous-content-bot' ),
                    'timestamp' => time(),
                ), 600 );
                wp_send_json_error( array( 'message' => __( 'No published posts available as source.', 'autonomous-content-bot' ) ) );
            }

            add_filter( 'acb_override_chosen_topic', function() use ( $topic ) {
                return $topic;
            } );

            $orchestrator = new ACB_Orchestrator( $options );
            $result = $orchestrator->run_generation_cycle( $source_posts[0] );

            if ( $result['success'] && ! empty( $result['post_id'] ) ) {
                set_transient( 'acb_run_status', array(
                    'status'    => 'complete',
                    'message'   => sprintf( __( 'Created: %s', 'autonomous-content-bot' ), get_the_title( $result['post_id'] ) ),
                    'timestamp' => time(),
                    'post_id'   => $result['post_id'],
                ), 600 );

                wp_send_json_success( array(
                    'message'  => sprintf( __( 'Created: %s', 'autonomous-content-bot' ), get_the_title( $result['post_id'] ) ),
                    'edit_url' => get_edit_post_link( $result['post_id'], 'raw' ),
                    'post_id'  => $result['post_id'],
                ) );
            } else {
                set_transient( 'acb_run_status', array(
                    'status'    => 'error',
                    'message'   => $result['message'] ?? __( 'Generation failed.', 'autonomous-content-bot' ),
                    'timestamp' => time(),
                ), 600 );
                wp_send_json_error( array( 'message' => $result['message'] ?? __( 'Generation failed.', 'autonomous-content-bot' ) ) );
            }
        } catch ( Exception $e ) {
            acb_log( 'error', 'Quick generate failed: ' . $e->getMessage() );
            $admin_message = sanitize_text_field( mb_substr( $e->getMessage(), 0, 300 ) );
            set_transient( 'acb_run_status', array(
                'status'        => 'error',
                'message'       => __( 'Content generation failed.', 'autonomous-content-bot' ),
                'message_admin' => $admin_message,
                'timestamp'     => time(),
            ), 600 );
            wp_send_json_error( array( 'message' => __( 'Content generation failed. Check the plugin logs for details.', 'autonomous-content-bot' ) ) );
        }
    }

    public function ajax_test_provider() {
        check_ajax_referer( 'acb_cockpit_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        try {
            $options = get_option( 'acb_settings', array() );
            $llm_client = new ACB_LLM_Client( $options );
            $result = $llm_client->test_connection();

            $message = $result['message'] ?? '';
            $message = sanitize_text_field( mb_substr( $message, 0, 300 ) );

            if ( ! empty( $result['success'] ) ) {
                wp_send_json_success( array( 'message' => $message ?: __( 'Connected.', 'autonomous-content-bot' ) ) );
            }

            wp_send_json_error( array( 'message' => $message ?: __( 'Connection failed.', 'autonomous-content-bot' ) ) );
        } catch ( Exception $e ) {
            $message = sanitize_text_field( mb_substr( $e->getMessage(), 0, 300 ) );
            wp_send_json_error( array( 'message' => $message ?: __( 'Connection failed.', 'autonomous-content-bot' ) ) );
        }
    }

    public function ajax_gap_analysis() {
        check_ajax_referer( 'acb_cockpit_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 120 );
        }

        $url = esc_url_raw( $_POST['url'] ?? '' );
        if ( empty( $url ) ) {
            wp_send_json_error( array( 'message' => __( 'URL is required.', 'autonomous-content-bot' ) ) );
        }

        try {
            $options = get_option( 'acb_settings', array() );
            $orchestrator = new ACB_Orchestrator( $options );
            $result = $orchestrator->run_gap_analysis( $url );

            if ( $result['success'] ) {
                wp_send_json_success( array(
                    'topics'   => $result['topics'] ?? array(),
                    'keywords' => $result['keywords'] ?? array(),
                ) );
            } else {
                wp_send_json_error( array( 'message' => $result['message'] ?? __( 'Analysis failed.', 'autonomous-content-bot' ) ) );
            }
        } catch ( Exception $e ) {
            acb_log( 'error', 'Gap analysis failed: ' . $e->getMessage() );
            wp_send_json_error( array( 'message' => __( 'Gap analysis failed. Check the plugin logs for details.', 'autonomous-content-bot' ) ) );
        }
    }
}

<?php
/**
 * AEO - Admin UI
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 * @author     Autonomous Content Bot Team
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACB_AEO_Admin {

    protected static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'save_post', array( $this, 'mark_quality_stale' ), 10, 2 );
        add_action( 'admin_post_acb_save_organization_settings', array( $this, 'handle_save_organization_settings' ) );
        add_action( 'admin_post_acb_save_schema_settings', array( $this, 'handle_save_schema_settings' ) );
        add_action( 'admin_post_acb_generate_about_page', array( $this, 'handle_generate_about_page' ) );
        add_action( 'admin_post_acb_save_faq_set', array( $this, 'handle_save_faq_set' ) );
        add_action( 'admin_post_acb_delete_faq_set', array( $this, 'handle_delete_faq_set' ) );
        add_action( 'admin_post_acb_save_cornerstone_pages', array( $this, 'handle_save_cornerstone_pages' ) );
        add_action( 'admin_post_acb_save_virtual_robots', array( $this, 'handle_save_virtual_robots' ) );
        add_action( 'admin_post_acb_save_voice_profile', array( $this, 'handle_save_voice_profile' ) );
        add_action( 'admin_post_acb_save_quality_gate', array( $this, 'handle_save_quality_gate' ) );
        add_action( 'admin_post_acb_generate_llms_txt', array( $this, 'handle_generate_llms_txt' ) );
        add_action( 'admin_post_acb_save_llms_txt', array( $this, 'handle_save_llms_txt' ) );
        add_action( 'admin_post_acb_write_llms_txt_file', array( $this, 'handle_write_llms_txt_file' ) );
        add_action( 'admin_post_acb_generate_humans_txt', array( $this, 'handle_generate_humans_txt' ) );
        add_action( 'admin_post_acb_save_humans_txt', array( $this, 'handle_save_humans_txt' ) );
        add_action( 'admin_post_acb_write_humans_txt_file', array( $this, 'handle_write_humans_txt_file' ) );
        add_action( 'admin_post_acb_refresh_content_gaps', array( $this, 'handle_refresh_content_gaps' ) );
        add_action( 'admin_post_acb_import_gsc_queries', array( $this, 'handle_import_gsc_queries' ) );
        add_action( 'admin_post_acb_clear_gsc_queries', array( $this, 'handle_clear_gsc_queries' ) );
        add_action( 'admin_post_acb_save_review_workflow', array( $this, 'handle_save_review_workflow' ) );
        add_action( 'admin_post_acb_save_pipeline_config', array( $this, 'handle_save_pipeline_config' ) );
        add_action( 'admin_post_acb_apply_pipeline_preset', array( $this, 'handle_apply_pipeline_preset' ) );
        add_action( 'admin_post_acb_save_refresh_settings', array( $this, 'handle_save_refresh_settings' ) );
        add_action( 'admin_post_acb_scan_refresh_candidates', array( $this, 'handle_scan_refresh_candidates' ) );
        add_action( 'admin_post_acb_queue_refresh', array( $this, 'handle_queue_refresh' ) );
        add_action( 'admin_post_acb_execute_refresh', array( $this, 'handle_execute_refresh' ) );
        add_action( 'admin_post_acb_remove_from_refresh_queue', array( $this, 'handle_remove_from_refresh_queue' ) );
        add_action( 'admin_post_acb_save_discovery_keywords', array( $this, 'handle_save_discovery_keywords' ) );
        add_action( 'admin_post_acb_recheck_quality', array( $this, 'handle_recheck_quality' ) );
        add_action( 'wp_ajax_acb_preview_promotion_snippets', array( $this, 'ajax_preview_promotion_snippets' ) );
        add_action( 'wp_ajax_acb_manual_promote', array( $this, 'ajax_manual_promote' ) );
        add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );
        add_action( 'wp_ajax_acb_scan_existing_content', array( $this, 'ajax_scan_existing_content' ) );
        add_action( 'wp_ajax_acb_refresh_performance', array( $this, 'ajax_refresh_performance' ) );
        add_action( 'wp_ajax_acb_load_dashboard_metrics', array( $this, 'ajax_load_dashboard_metrics' ) );
        add_action( 'wp_ajax_acb_load_keyword_metrics', array( $this, 'ajax_load_keyword_metrics' ) );
        add_action( 'wp_ajax_acb_mark_recommended', array( $this, 'ajax_mark_recommended' ) );
        add_action( 'wp_ajax_acb_apply_improvements', array( $this, 'ajax_apply_improvements' ) );
        add_action( 'wp_ajax_acb_confirm_and_publish', array( $this, 'ajax_confirm_and_publish' ) );
    }

    public function add_admin_menu() {
        // AEO pages are now rendered inside Content AI Optimizer tab
        // Register hidden pages to maintain URL compatibility for admin_post handlers
        add_submenu_page( null, __( 'AEO Dashboard', 'autonomous-content-bot' ), __( 'Dashboard', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo', array( $this, 'render_dashboard_page' ) );
        add_submenu_page( null, __( 'Organization', 'autonomous-content-bot' ), __( 'Organization', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-organization', array( $this, 'render_organization_page' ) );
        add_submenu_page( null, __( 'Voice', 'autonomous-content-bot' ), __( 'Voice', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-voice', array( $this, 'render_voice_page' ) );
        add_submenu_page( null, __( 'Schema', 'autonomous-content-bot' ), __( 'Schema', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-schema', array( $this, 'render_schema_page' ) );
        add_submenu_page( null, __( 'FAQ Sets', 'autonomous-content-bot' ), __( 'FAQ Sets', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-faq-sets', array( $this, 'render_faq_sets_page' ) );
        add_submenu_page( null, __( 'Visibility', 'autonomous-content-bot' ), __( 'Visibility', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-visibility', array( $this, 'render_visibility_page' ) );
        add_submenu_page( null, __( 'llms.txt', 'autonomous-content-bot' ), __( 'llms.txt', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-llms-txt', array( $this, 'render_llms_txt_page' ) );
        add_submenu_page( null, __( 'humans.txt', 'autonomous-content-bot' ), __( 'humans.txt', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-humans-txt', array( $this, 'render_humans_txt_page' ) );
        add_submenu_page( null, __( 'Quality Gate', 'autonomous-content-bot' ), __( 'Quality Gate', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-quality-gate', array( $this, 'render_quality_gate_page' ) );
        add_submenu_page( null, __( 'Content Gaps', 'autonomous-content-bot' ), __( 'Content Gaps', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-content-gaps', array( $this, 'render_content_gaps_page' ) );
        add_submenu_page( null, __( 'Review Queue', 'autonomous-content-bot' ), __( 'Review Queue', 'autonomous-content-bot' ), 'edit_others_posts', 'acb-aeo-review-queue', array( $this, 'render_review_queue_page' ) );
        add_submenu_page( null, __( 'Pipeline Config', 'autonomous-content-bot' ), __( 'Pipeline Config', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-pipeline', array( $this, 'render_pipeline_config_page' ) );
        add_submenu_page( null, __( 'Content Refresh', 'autonomous-content-bot' ), __( 'Content Refresh', 'autonomous-content-bot' ), 'manage_options', 'acb-aeo-content-refresh', array( $this, 'render_content_refresh_page' ) );
    }

    public function register_settings() {
        register_setting( 'acb_aeo_settings_group', 'acb_aeo_settings' );
    }

    /**
     * Build a URL pointing to an Optimizer subtab.
     *
     * @param string $subtab Subtab slug.
     * @param array  $args   Extra query args.
     * @return string Admin URL.
     */
    private function optimizer_url( string $subtab, array $args = array() ): string {
        return add_query_arg(
            array_merge( array( 'page' => 'acb-optimizer', 'subtab' => $subtab ), $args ),
            admin_url( 'admin.php' )
        );
    }

    public function show_admin_notices() {
        $page = $_GET['page'] ?? '';
        $subtab = $_GET['subtab'] ?? '';

        // Support both old URLs (acb-aeo-*) and new URLs (acb-optimizer&subtab=*)
        $is_organization = ( 'acb-aeo-organization' === $page ) || ( 'acb-optimizer' === $page && 'organization' === $subtab );
        $is_visibility = ( 'acb-aeo-visibility' === $page ) || ( 'acb-optimizer' === $page && 'visibility' === $subtab );
        $is_schema = ( 'acb-aeo-schema' === $page ) || ( 'acb-optimizer' === $page && 'schema' === $subtab );
        $is_voice = ( 'acb-aeo-voice' === $page ) || ( 'acb-optimizer' === $page && 'voice' === $subtab );
        $is_quality = ( 'acb-aeo-quality-gate' === $page ) || ( 'acb-optimizer' === $page && 'quality' === $subtab );
        $is_llms = ( 'acb-aeo-llms-txt' === $page ) || ( 'acb-optimizer' === $page && 'llms' === $subtab );
        $is_humans = ( 'acb-aeo-humans-txt' === $page ) || ( 'acb-optimizer' === $page && 'humans' === $subtab );

        if ( $is_organization ) {
            if ( isset( $_GET['status'] ) && 'updated' === $_GET['status'] ) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Organization settings saved successfully.', 'autonomous-content-bot' ); ?></p>
                </div>
                <?php
            } elseif ( isset( $_GET['about_page_status'] ) && 'generated' === $_GET['about_page_status'] && isset( $_GET['about_page_id'] ) ) {
                $page_id = absint( $_GET['about_page_id'] );
                $edit_link = get_edit_post_link( $page_id );
                ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <?php
                        printf(
                            esc_html__( 'About Us page generated/updated successfully! It is saved as a draft with noindex. %s', 'autonomous-content-bot' ),
                            '<a href="' . esc_url( $edit_link ) . '" target="_blank">' . esc_html__( 'Edit Page', 'autonomous-content-bot' ) . '</a>'
                        );
                        ?>
                    </p>
                </div>
                <?php
            } elseif ( isset( $_GET['about_page_status'] ) && 'error' === $_GET['about_page_status'] ) {
                ?>
                <div class="notice notice-error is-dismissible">
                    <p><?php esc_html_e( 'Error generating/updating About Us page.', 'autonomous-content-bot' ); ?></p>
                </div>
                <?php
            }
        }

        if ( $is_visibility ) {
            if ( isset( $_GET['status'] ) && 'cornerstone_saved' === $_GET['status'] ) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Cornerstone pages and internal linking settings saved successfully.', 'autonomous-content-bot' ); ?></p>
                </div>
                <?php
            } elseif ( isset( $_GET['status'] ) && 'virtual_robots_saved' === $_GET['status'] ) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Virtual robots.txt settings saved. Rules will be applied to WordPress virtual robots.txt.', 'autonomous-content-bot' ); ?></p>
                </div>
                <?php
            }
        }

        if ( $is_schema ) {
            if ( isset( $_GET['status'] ) && 'saved' === $_GET['status'] ) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Schema settings saved successfully.', 'autonomous-content-bot' ); ?></p>
                </div>
                <?php
            }
        }

        if ( $is_voice ) {
            if ( isset( $_GET['status'] ) && 'saved' === $_GET['status'] ) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Voice profile saved successfully. New content will use this voice.', 'autonomous-content-bot' ); ?></p>
                </div>
                <?php
            }
        }

        if ( $is_quality ) {
            if ( isset( $_GET['status'] ) && 'saved' === $_GET['status'] ) {
                ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Quality Gate settings saved successfully.', 'autonomous-content-bot' ); ?></p>
                </div>
                <?php
            }
        }

        // Show notice for posts that failed quality gate (on Posts list screen)
        $screen = get_current_screen();
        if ( $screen && 'edit-post' === $screen->id ) {
            $failed_posts = get_posts( array(
                'post_status'    => 'draft',
                'meta_key'       => '_acb_quality_passed',
                'meta_value'     => '0',
                'posts_per_page' => 5,
                'fields'         => 'ids',
            ) );
            if ( ! empty( $failed_posts ) ) {
                ?>
                <div class="notice notice-warning is-dismissible">
                    <p>
                        <strong><?php esc_html_e( 'Quality Gate:', 'autonomous-content-bot' ); ?></strong>
                        <?php
                        printf(
                            esc_html( _n(
                                '%d AI-generated post failed quality checks and remains as draft.',
                                '%d AI-generated posts failed quality checks and remain as drafts.',
                                count( $failed_posts ),
                                'autonomous-content-bot'
                            ) ),
                            count( $failed_posts )
                        );
                        ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=quality' ) ); ?>"><?php esc_html_e( 'View details', 'autonomous-content-bot' ); ?></a>
                    </p>
                </div>
                <?php
            }
        }

        if ( $is_llms && isset( $_GET['status'] ) ) {
            $status = sanitize_key( $_GET['status'] );
            $notices = array(
                'generated'    => array( 'success', __( 'llms.txt content regenerated from site data.', 'autonomous-content-bot' ) ),
                'saved'        => array( 'success', __( 'llms.txt content saved successfully.', 'autonomous-content-bot' ) ),
                'file_written' => array( 'success', __( 'llms.txt file written to site root successfully.', 'autonomous-content-bot' ) ),
                'no_content'   => array( 'warning', __( 'No content to write. Please generate or enter content first.', 'autonomous-content-bot' ) ),
                'write_error'  => array( 'error', __( 'Failed to write llms.txt file. Check file permissions.', 'autonomous-content-bot' ) ),
            );
            if ( isset( $notices[ $status ] ) ) {
                printf(
                    '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
                    esc_attr( $notices[ $status ][0] ),
                    esc_html( $notices[ $status ][1] )
                );
            }
        }

        if ( $is_humans && isset( $_GET['status'] ) ) {
            $status = sanitize_key( $_GET['status'] );
            $notices = array(
                'generated'    => array( 'success', __( 'humans.txt content regenerated from site authors.', 'autonomous-content-bot' ) ),
                'saved'        => array( 'success', __( 'humans.txt content saved successfully.', 'autonomous-content-bot' ) ),
                'file_written' => array( 'success', __( 'humans.txt file written to site root successfully.', 'autonomous-content-bot' ) ),
                'no_content'   => array( 'warning', __( 'No content to write. Please generate or enter content first.', 'autonomous-content-bot' ) ),
                'write_error'  => array( 'error', __( 'Failed to write humans.txt file. Check file permissions.', 'autonomous-content-bot' ) ),
            );
            if ( isset( $notices[ $status ] ) ) {
                printf(
                    '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
                    esc_attr( $notices[ $status ][0] ),
                    esc_html( $notices[ $status ][1] )
                );
            }
        }
    }

    /**
     * Render the AEO Dashboard page.
     * Displays comprehensive AEO overview with readiness score, stats, recommendations, and activity.
     */
    public function render_dashboard_page() {
        $stats = $this->gather_dashboard_stats();
        $diagnostics = $this->run_crawlability_diagnostics();
        $readiness = $this->calculate_aeo_readiness_score( $stats, $diagnostics );
        $recommendations = $this->generate_recommendations( $stats, $diagnostics );
        $activity = $this->get_recent_activity( 8 );
        $feature_status = $this->get_feature_status();
        $quality_metrics = $this->get_content_quality_metrics();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO Dashboard', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Answer Engine Optimization overview - monitor your site\'s AI/LLM visibility at a glance.', 'autonomous-content-bot' ); ?></p>

            <!-- Hero Section: AEO Readiness Score -->
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 25px 0;">
                <!-- Readiness Score Card -->
                <div style="flex: 0 0 280px; background: linear-gradient(135deg, <?php echo esc_attr( $readiness['grade_color'] ); ?> 0%, <?php echo esc_attr( $readiness['grade_color'] ); ?>cc 100%); color: #fff; padding: 30px; border-radius: 8px; text-align: center;">
                    <h2 style="margin: 0 0 10px 0; font-size: 16px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.9;"><?php esc_html_e( 'AEO Readiness Score', 'autonomous-content-bot' ); ?></h2>
                    <div style="font-size: 72px; font-weight: bold; line-height: 1;"><?php echo esc_html( $readiness['score'] ); ?></div>
                    <div style="font-size: 24px; font-weight: 600; margin-top: 5px;"><?php esc_html_e( 'Grade:', 'autonomous-content-bot' ); ?> <?php echo esc_html( $readiness['grade'] ); ?></div>
                    <p style="margin: 15px 0 0 0; opacity: 0.9; font-size: 13px;">
                        <?php
                        if ( $readiness['score'] >= 80 ) {
                            esc_html_e( 'Excellent! Your site is well optimized for AI engines.', 'autonomous-content-bot' );
                        } elseif ( $readiness['score'] >= 60 ) {
                            esc_html_e( 'Good progress. Review recommendations to improve further.', 'autonomous-content-bot' );
                        } else {
                            esc_html_e( 'Needs attention. Follow recommendations below to improve.', 'autonomous-content-bot' );
                        }
                        ?>
                    </p>
                </div>

                <!-- Score Breakdown -->
                <div style="flex: 1; min-width: 400px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                    <h3 style="margin: 0 0 15px 0;"><?php esc_html_e( 'Score Breakdown', 'autonomous-content-bot' ); ?></h3>
                    <?php foreach ( $readiness['breakdown'] as $key => $item ) :
                        $bar_color = $item['score'] >= 70 ? '#00a32a' : ( $item['score'] >= 50 ? '#dba617' : '#d63638' );
                    ?>
                        <div style="margin-bottom: 12px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                                <span style="font-size: 13px;"><?php echo esc_html( $item['label'] ); ?> <span style="color: #50575e; font-size: 11px;">(<?php echo esc_html( $item['weight'] ); ?>%)</span></span>
                                <span style="font-size: 13px; font-weight: 600;"><?php echo esc_html( $item['score'] ); ?>%</span>
                            </div>
                            <div style="background: #e0e0e0; height: 8px; border-radius: 4px; overflow: hidden;">
                                <div style="background: <?php echo esc_attr( $bar_color ); ?>; width: <?php echo esc_attr( $item['score'] ); ?>%; height: 100%; border-radius: 4px;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Feature Status -->
                <div style="flex: 0 0 220px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                    <h3 style="margin: 0 0 15px 0;"><?php esc_html_e( 'Features', 'autonomous-content-bot' ); ?></h3>
                    <?php foreach ( $feature_status as $key => $feature ) : ?>
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                            <?php if ( $feature['enabled'] ) : ?>
                                <span style="color: #00a32a; font-size: 16px;">&#10003;</span>
                            <?php else : ?>
                                <span style="color: #c3c4c7; font-size: 16px;">&#9675;</span>
                            <?php endif; ?>
                            <a href="<?php echo esc_url( $feature['link'] ); ?>" style="text-decoration: none; color: <?php echo $feature['enabled'] ? '#1d2327' : '#50575e'; ?>; font-size: 13px;">
                                <?php echo esc_html( $feature['label'] ); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Recommendations Panel -->
            <?php if ( ! empty( $recommendations ) ) : ?>
            <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px; margin: 25px 0;">
                <h2 style="margin: 0 0 15px 0; display: flex; align-items: center; gap: 10px;">
                    <span class="dashicons dashicons-lightbulb" style="color: #dba617;"></span>
                    <?php esc_html_e( 'Recommendations', 'autonomous-content-bot' ); ?>
                    <span style="background: #f0f0f1; padding: 2px 10px; border-radius: 10px; font-size: 13px; font-weight: normal;"><?php echo count( $recommendations ); ?></span>
                </h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;">
                    <?php foreach ( array_slice( $recommendations, 0, 6 ) as $rec ) :
                        $priority_colors = array( 'high' => '#d63638', 'medium' => '#dba617', 'low' => '#50575e' );
                        $priority_color = $priority_colors[ $rec['priority'] ] ?? '#50575e';
                    ?>
                        <div style="border: 1px solid #c3c4c7; border-left: 4px solid <?php echo esc_attr( $priority_color ); ?>; padding: 15px; border-radius: 4px; display: flex; gap: 12px;">
                            <span class="dashicons dashicons-<?php echo esc_attr( $rec['icon'] ); ?>" style="color: <?php echo esc_attr( $priority_color ); ?>; flex-shrink: 0;"></span>
                            <div style="flex: 1;">
                                <strong style="display: block; margin-bottom: 4px;"><?php echo esc_html( $rec['title'] ); ?></strong>
                                <p style="margin: 0 0 10px 0; font-size: 13px; color: #50575e;"><?php echo esc_html( $rec['detail'] ); ?></p>
                                <a href="<?php echo esc_url( $rec['link'] ); ?>" class="button button-small"><?php echo esc_html( $rec['action'] ); ?></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else : ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 20px; border-radius: 4px; margin: 25px 0; color: #155724;">
                <span class="dashicons dashicons-yes-alt" style="margin-right: 10px;"></span>
                <strong><?php esc_html_e( 'All caught up!', 'autonomous-content-bot' ); ?></strong>
                <?php esc_html_e( 'Your AEO setup is complete. Keep monitoring for new opportunities.', 'autonomous-content-bot' ); ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-settings' ) ); ?>" class="button button-small" style="margin-left: 10px;"><?php esc_html_e( 'Share Your Content →', 'autonomous-content-bot' ); ?></a>
            </div>
            <?php endif; ?>

            <!-- Summary Cards Row 1 -->
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 25px 0;">
                <!-- Schema Coverage -->
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid #2271b1; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Schema Coverage', 'autonomous-content-bot' ); ?></h3>
                    <div style="font-size: 32px; font-weight: bold; color: #2271b1;"><?php echo esc_html( $stats['schema']['coverage_percent'] ); ?>%</div>
                    <p style="margin-bottom: 5px;">
                        <?php printf( esc_html__( '%d posts with FAQ schema', 'autonomous-content-bot' ), $stats['schema']['posts_with_faq'] ); ?>
                    </p>
                    <p style="margin-bottom: 0; color: #50575e;">
                        <?php printf( esc_html__( 'Organization: %s', 'autonomous-content-bot' ), $stats['schema']['has_org'] ? '✓' : '✗' ); ?>
                    </p>
                    <p style="margin-top: 15px;"><a href="<?php echo esc_url( $this->optimizer_url( 'schema' ) ); ?>" class="button button-small"><?php esc_html_e( 'Configure Schema', 'autonomous-content-bot' ); ?></a></p>
                </div>

                <!-- Crawl Health -->
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo $diagnostics['summary']['fail'] > 0 ? '#d63638' : ( $diagnostics['summary']['warn'] > 0 ? '#dba617' : '#00a32a' ); ?>; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Crawl Health', 'autonomous-content-bot' ); ?></h3>
                    <div style="display: flex; gap: 15px;">
                        <div style="text-align: center;">
                            <div style="font-size: 24px; font-weight: bold; color: #00a32a;"><?php echo (int) $diagnostics['summary']['pass']; ?></div>
                            <div style="font-size: 11px; color: #50575e;"><?php esc_html_e( 'Pass', 'autonomous-content-bot' ); ?></div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 24px; font-weight: bold; color: #dba617;"><?php echo (int) $diagnostics['summary']['warn']; ?></div>
                            <div style="font-size: 11px; color: #50575e;"><?php esc_html_e( 'Warn', 'autonomous-content-bot' ); ?></div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 24px; font-weight: bold; color: #d63638;"><?php echo (int) $diagnostics['summary']['fail']; ?></div>
                            <div style="font-size: 11px; color: #50575e;"><?php esc_html_e( 'Fail', 'autonomous-content-bot' ); ?></div>
                        </div>
                    </div>
                    <p style="margin-top: 15px;"><a href="<?php echo esc_url( $this->optimizer_url( 'visibility' ) ); ?>" class="button button-small"><?php esc_html_e( 'View Details', 'autonomous-content-bot' ); ?></a></p>
                </div>

                <!-- FAQ Coverage -->
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid #8c6bb1; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'FAQ Coverage', 'autonomous-content-bot' ); ?></h3>
                    <div style="font-size: 32px; font-weight: bold; color: #8c6bb1;"><?php echo (int) $stats['faq']['posts_with_faq']; ?></div>
                    <p style="margin-bottom: 5px;">
                        <?php esc_html_e( 'posts/pages with FAQs', 'autonomous-content-bot' ); ?>
                    </p>
                    <p style="margin-bottom: 0; color: #50575e;">
                        <?php printf( esc_html__( '%d FAQ sets available', 'autonomous-content-bot' ), $stats['faq']['faq_sets_count'] ); ?>
                    </p>
                    <p style="margin-top: 15px;"><a href="<?php echo esc_url( $this->optimizer_url( 'faq' ) ); ?>" class="button button-small"><?php esc_html_e( 'Manage FAQs', 'autonomous-content-bot' ); ?></a></p>
                </div>

                <!-- Quality Gate -->
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo $stats['quality']['pass_rate'] >= 80 ? '#00a32a' : ( $stats['quality']['pass_rate'] >= 60 ? '#dba617' : '#d63638' ); ?>; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Quality Gate', 'autonomous-content-bot' ); ?></h3>
                    <div style="font-size: 32px; font-weight: bold;"><?php echo esc_html( $stats['quality']['pass_rate'] ); ?>%</div>
                    <p style="margin-bottom: 5px;">
                        <?php printf( esc_html__( '%d/%d posts passed', 'autonomous-content-bot' ), $stats['quality']['passed'], $stats['quality']['total'] ); ?>
                    </p>
                    <p style="margin-bottom: 0; color: #50575e;">
                        <?php printf( esc_html__( 'Avg score: %d%%', 'autonomous-content-bot' ), $stats['quality']['avg_score'] ); ?>
                    </p>
                </div>
            </div>

            <!-- Second Row: Refresh Stats & LLM Files -->
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 25px 0;">
                <!-- Content Refresh -->
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo $stats['refresh']['queue_count'] > 0 ? '#dba617' : '#00a32a'; ?>; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Content Refresh', 'autonomous-content-bot' ); ?></h3>
                    <p>
                        <?php printf( esc_html__( 'Recently refreshed: %d posts (last 30 days)', 'autonomous-content-bot' ), $stats['refresh']['recently_refreshed'] ); ?>
                    </p>
                    <?php if ( $stats['refresh']['queue_count'] > 0 ) : ?>
                        <p style="color: #dba617; font-weight: 500;">
                            <?php printf( esc_html__( 'Queued for refresh: %d', 'autonomous-content-bot' ), $stats['refresh']['queue_count'] ); ?>
                        </p>
                    <?php else : ?>
                        <p style="color: #50575e;">
                            <?php esc_html_e( 'Queue is empty', 'autonomous-content-bot' ); ?>
                        </p>
                    <?php endif; ?>
                    <p style="margin-top: 10px;">
                        <a href="<?php echo esc_url( $this->optimizer_url( 'refresh' ) ); ?>" class="button button-small"><?php esc_html_e( 'Manage Refresh', 'autonomous-content-bot' ); ?></a>
                    </p>
                </div>

                <!-- LLM Files Status -->
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'LLM Files', 'autonomous-content-bot' ); ?></h3>
                    <p>
                        <strong>llms.txt:</strong>
                        <?php if ( $stats['files']['llms_txt'] ) : ?>
                            <span style="color: #00a32a;">✓ <?php esc_html_e( 'Configured', 'autonomous-content-bot' ); ?></span>
                        <?php else : ?>
                            <span style="color: #dba617;">✗ <?php esc_html_e( 'Not set', 'autonomous-content-bot' ); ?></span>
                        <?php endif; ?>
                    </p>
                    <p>
                        <strong>humans.txt:</strong>
                        <?php if ( $stats['files']['humans_txt'] ) : ?>
                            <span style="color: #00a32a;">✓ <?php esc_html_e( 'Configured', 'autonomous-content-bot' ); ?></span>
                        <?php else : ?>
                            <span style="color: #dba617;">✗ <?php esc_html_e( 'Not set', 'autonomous-content-bot' ); ?></span>
                        <?php endif; ?>
                    </p>
                    <p style="margin-top: 10px;">
                        <a href="<?php echo esc_url( $this->optimizer_url( 'llms' ) ); ?>" class="button button-small"><?php esc_html_e( 'llms.txt', 'autonomous-content-bot' ); ?></a>
                        <a href="<?php echo esc_url( $this->optimizer_url( 'humans' ) ); ?>" class="button button-small"><?php esc_html_e( 'humans.txt', 'autonomous-content-bot' ); ?></a>
                    </p>
                </div>

                <!-- About Page Status -->
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Truth Pack (About Page)', 'autonomous-content-bot' ); ?></h3>
                    <?php if ( $stats['about']['exists'] ) : ?>
                        <p>
                            <span style="color: #00a32a;">✓</span>
                            <a href="<?php echo esc_url( get_edit_post_link( $stats['about']['page_id'] ) ); ?>"><?php echo esc_html( $stats['about']['title'] ); ?></a>
                        </p>
                        <p style="color: #50575e;">
                            <?php printf( esc_html__( 'Status: %s', 'autonomous-content-bot' ), esc_html( $stats['about']['status'] ) ); ?>
                        </p>
                    <?php else : ?>
                        <p style="color: #dba617;">✗ <?php esc_html_e( 'Not created yet', 'autonomous-content-bot' ); ?></p>
                    <?php endif; ?>
                    <p style="margin-top: 10px;"><a href="<?php echo esc_url( $this->optimizer_url( 'organization' ) ); ?>" class="button button-small"><?php esc_html_e( 'Configure', 'autonomous-content-bot' ); ?></a></p>
                </div>

                <!-- Content Gaps -->
                <?php $gap_data = ACB_Content_Gap_Analyzer::get_suggestions(); ?>
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid #135e96; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Content Gaps', 'autonomous-content-bot' ); ?></h3>
                    <div style="font-size: 32px; font-weight: bold; color: #135e96;"><?php echo count( $gap_data['suggestions'] ?? array() ); ?></div>
                    <p style="margin-bottom: 5px;"><?php esc_html_e( 'topic suggestions', 'autonomous-content-bot' ); ?></p>
                    <?php
                    $high_priority = array_filter( $gap_data['suggestions'] ?? array(), function( $s ) { return 'high' === $s['priority']; } );
                    if ( count( $high_priority ) > 0 ) : ?>
                        <p style="margin-bottom: 0; color: #d63638;">
                            <?php printf( esc_html__( '%d high priority', 'autonomous-content-bot' ), count( $high_priority ) ); ?>
                        </p>
                    <?php endif; ?>
                    <p style="margin-top: 15px;"><a href="<?php echo esc_url( $this->optimizer_url( 'gaps' ) ); ?>" class="button button-small"><?php esc_html_e( 'View Gaps', 'autonomous-content-bot' ); ?></a></p>
                </div>

                <!-- Review Queue -->
                <?php
                $pending_review_count = 0;
                $review_enabled = false;
                if ( class_exists( 'ACB_Review_Workflow' ) ) {
                    $review_workflow = ACB_Review_Workflow::instance();
                    $pending_review_count = $review_workflow->get_pending_count();
                    $review_enabled = $review_workflow->is_enabled();
                }
                $review_color = $pending_review_count > 0 ? '#dba617' : '#00a32a';
                ?>
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo esc_attr( $review_color ); ?>; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Review Queue', 'autonomous-content-bot' ); ?></h3>
                    <div style="font-size: 32px; font-weight: bold; color: <?php echo esc_attr( $review_color ); ?>;"><?php echo esc_html( $pending_review_count ); ?></div>
                    <p style="margin-bottom: 5px;"><?php esc_html_e( 'posts pending review', 'autonomous-content-bot' ); ?></p>
                    <p style="margin-bottom: 0; color: #50575e;">
                        <?php if ( $review_enabled ) : ?>
                            <span style="color: #00a32a;">✓</span> <?php esc_html_e( 'Workflow enabled', 'autonomous-content-bot' ); ?>
                        <?php else : ?>
                            <span style="color: #50575e;">—</span> <?php esc_html_e( 'Workflow disabled', 'autonomous-content-bot' ); ?>
                        <?php endif; ?>
                    </p>
                    <p style="margin-top: 15px;"><a href="<?php echo esc_url( $this->optimizer_url( 'review' ) ); ?>" class="button button-small"><?php echo $pending_review_count > 0 ? esc_html__( 'Review Now', 'autonomous-content-bot' ) : esc_html__( 'Configure', 'autonomous-content-bot' ); ?></a></p>
                </div>

                <!-- Pipeline Config -->
                <?php
                $pipeline_summary = array( 'enabled' => 0, 'total' => 0 );
                if ( class_exists( 'ACB_Pipeline_Config' ) ) {
                    $pipeline_config = ACB_Pipeline_Config::instance();
                    $pipeline_summary = $pipeline_config->get_pipeline_summary();
                }
                ?>
                <div style="flex: 1; min-width: 200px; background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid #2271b1; padding: 20px; border-radius: 4px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Pipeline Config', 'autonomous-content-bot' ); ?></h3>
                    <div style="font-size: 32px; font-weight: bold; color: #2271b1;"><?php echo esc_html( $pipeline_summary['enabled'] ); ?>/<?php echo esc_html( $pipeline_summary['total'] ); ?></div>
                    <p style="margin-bottom: 5px;"><?php esc_html_e( 'stages active', 'autonomous-content-bot' ); ?></p>
                    <p style="margin-bottom: 0; color: #50575e;">
                        <?php printf( esc_html__( '%d optional enabled', 'autonomous-content-bot' ), $pipeline_summary['optional_enabled'] ?? 0 ); ?>
                    </p>
                    <p style="margin-top: 15px;"><a href="<?php echo esc_url( $this->optimizer_url( 'pipeline' ) ); ?>" class="button button-small"><?php esc_html_e( 'Configure', 'autonomous-content-bot' ); ?></a></p>
                </div>
            </div>

            <!-- Bottom Row: Activity, Quality Metrics, Schema Test -->
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 25px 0;">
                <!-- Recent Activity -->
                <div style="flex: 1; min-width: 350px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                    <h3 style="margin: 0 0 15px 0; display: flex; align-items: center; gap: 8px;">
                        <span class="dashicons dashicons-clock" style="color: #2271b1;"></span>
                        <?php esc_html_e( 'Recent Activity', 'autonomous-content-bot' ); ?>
                    </h3>
                    <?php if ( ! empty( $activity ) ) : ?>
                        <div style="max-height: 300px; overflow-y: auto;">
                            <?php foreach ( $activity as $item ) : ?>
                                <div style="display: flex; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f0f0f1;">
                                    <span class="dashicons dashicons-<?php echo esc_attr( $item['icon'] ); ?>" style="color: <?php echo esc_attr( $item['color'] ); ?>; flex-shrink: 0;"></span>
                                    <div style="flex: 1; min-width: 0;">
                                        <a href="<?php echo esc_url( $item['link'] ); ?>" style="text-decoration: none; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?php echo esc_html( $item['title'] ); ?>
                                        </a>
                                        <span style="font-size: 12px; color: #50575e;"><?php echo esc_html( $item['time_ago'] ); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <p style="color: #50575e; margin: 0;"><?php esc_html_e( 'No recent activity yet. Start generating content to see activity here.', 'autonomous-content-bot' ); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Content Quality Metrics -->
                <div style="flex: 1; min-width: 280px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                    <h3 style="margin: 0 0 15px 0; display: flex; align-items: center; gap: 8px;">
                        <span class="dashicons dashicons-chart-area" style="color: #8c6bb1;"></span>
                        <?php esc_html_e( 'Content Quality Metrics', 'autonomous-content-bot' ); ?>
                    </h3>

                    <!-- Readability -->
                    <div style="margin-bottom: 20px;">
                        <h4 style="margin: 0 0 8px 0; font-size: 13px; color: #50575e;"><?php esc_html_e( 'Readability', 'autonomous-content-bot' ); ?></h4>
                        <?php if ( $quality_metrics['readability']['total'] > 0 ) : ?>
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <div style="font-size: 28px; font-weight: bold; color: <?php echo $quality_metrics['readability']['average'] >= 60 ? '#00a32a' : '#dba617'; ?>;">
                                    <?php echo esc_html( $quality_metrics['readability']['average'] ); ?>
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-size: 12px; color: #50575e;">
                                        <?php printf( esc_html__( '%d posts analyzed', 'autonomous-content-bot' ), $quality_metrics['readability']['total'] ); ?>
                                    </div>
                                    <div style="display: flex; gap: 15px; margin-top: 4px;">
                                        <span style="font-size: 12px; color: #00a32a;">&#10003; <?php echo esc_html( $quality_metrics['readability']['good'] ); ?> <?php esc_html_e( 'good', 'autonomous-content-bot' ); ?></span>
                                        <span style="font-size: 12px; color: #dba617;">&#9888; <?php echo esc_html( $quality_metrics['readability']['needs_work'] ); ?> <?php esc_html_e( 'needs work', 'autonomous-content-bot' ); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php else : ?>
                            <p style="color: #50575e; font-size: 13px; margin: 0;"><?php esc_html_e( 'No readability data yet', 'autonomous-content-bot' ); ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Originality -->
                    <div>
                        <h4 style="margin: 0 0 8px 0; font-size: 13px; color: #50575e;"><?php esc_html_e( 'Originality', 'autonomous-content-bot' ); ?></h4>
                        <?php if ( $quality_metrics['originality']['total'] > 0 ) : ?>
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <div style="font-size: 28px; font-weight: bold; color: <?php echo $quality_metrics['originality']['average'] >= 70 ? '#00a32a' : '#dba617'; ?>;">
                                    <?php echo esc_html( $quality_metrics['originality']['average'] ); ?>%
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-size: 12px; color: #50575e;">
                                        <?php printf( esc_html__( '%d posts checked', 'autonomous-content-bot' ), $quality_metrics['originality']['total'] ); ?>
                                    </div>
                                    <div style="display: flex; gap: 15px; margin-top: 4px;">
                                        <span style="font-size: 12px; color: #00a32a;">&#10003; <?php echo esc_html( $quality_metrics['originality']['unique'] ); ?> <?php esc_html_e( 'unique', 'autonomous-content-bot' ); ?></span>
                                        <span style="font-size: 12px; color: #dba617;">&#9888; <?php echo esc_html( $quality_metrics['originality']['similar'] ); ?> <?php esc_html_e( 'similar', 'autonomous-content-bot' ); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php else : ?>
                            <p style="color: #50575e; font-size: 13px; margin: 0;"><?php esc_html_e( 'No originality data yet', 'autonomous-content-bot' ); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Schema Self-Test -->
                <div style="flex: 1; min-width: 280px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                    <h3 style="margin: 0 0 15px 0; display: flex; align-items: center; gap: 8px;">
                        <span class="dashicons dashicons-yes-alt" style="color: #2271b1;"></span>
                        <?php esc_html_e( 'Schema Validation', 'autonomous-content-bot' ); ?>
                    </h3>
                    <?php
                    $schema_test = array( 'pass' => false, 'errors' => array( 'Schema module not loaded' ) );
                    if ( class_exists( 'ACB_AEO_Schema' ) ) {
                        $schema_test = ACB_AEO_Schema::instance()->self_test();
                    }
                    ?>
                    <?php if ( $schema_test['pass'] ) : ?>
                        <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 4px; color: #155724;">
                            <strong>&#10003; <?php esc_html_e( 'All tests passed', 'autonomous-content-bot' ); ?></strong>
                            <p style="margin: 8px 0 0 0; font-size: 13px;"><?php esc_html_e( 'JSON-LD encoding and required fields are valid.', 'autonomous-content-bot' ); ?></p>
                        </div>
                    <?php else : ?>
                        <div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 4px; color: #721c24;">
                            <strong>&#10007; <?php esc_html_e( 'Issues found', 'autonomous-content-bot' ); ?></strong>
                            <ul style="margin: 8px 0 0 0; padding-left: 20px; font-size: 13px;">
                                <?php foreach ( array_slice( $schema_test['errors'], 0, 3 ) as $error ) : ?>
                                    <li><?php echo esc_html( $error ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <p style="margin: 15px 0 0 0;">
                        <a href="<?php echo esc_url( $this->optimizer_url( 'schema' ) ); ?>" class="button button-small"><?php esc_html_e( 'Configure Schema', 'autonomous-content-bot' ); ?></a>
                    </p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div style="background: #f0f6fc; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                <h3 style="margin-top: 0; display: flex; align-items: center; gap: 8px;">
                    <span class="dashicons dashicons-performance" style="color: #2271b1;"></span>
                    <?php esc_html_e( 'Quick Actions', 'autonomous-content-bot' ); ?>
                </h3>
                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <a href="<?php echo esc_url( $this->optimizer_url( 'organization' ) ); ?>" class="button">
                        <span class="dashicons dashicons-building" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'Organization', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( $this->optimizer_url( 'faq' ) ); ?>" class="button">
                        <span class="dashicons dashicons-editor-help" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'FAQ Sets', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( $this->optimizer_url( 'pipeline' ) ); ?>" class="button">
                        <span class="dashicons dashicons-admin-tools" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'Pipeline', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( $this->optimizer_url( 'visibility' ) ); ?>" class="button">
                        <span class="dashicons dashicons-visibility" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'Visibility Audit', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( $this->optimizer_url( 'refresh' ) ); ?>" class="button">
                        <span class="dashicons dashicons-update" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'Content Refresh', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( $this->optimizer_url( 'review' ) ); ?>" class="button">
                        <span class="dashicons dashicons-welcome-write-blog" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'Review Queue', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" class="button" target="_blank">
                        <span class="dashicons dashicons-external" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'View llms.txt', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/humans.txt' ) ); ?>" class="button" target="_blank">
                        <span class="dashicons dashicons-external" style="vertical-align: middle; margin-right: 5px;"></span>
                        <?php esc_html_e( 'View humans.txt', 'autonomous-content-bot' ); ?>
                    </a>
                </div>
            </div>

            <!-- Version & Help -->
            <div style="margin-top: 25px; padding: 15px; background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; display: flex; justify-content: space-between; align-items: center;">
                <div style="color: #50575e; font-size: 13px;">
                    <?php esc_html_e( 'AEO Module', 'autonomous-content-bot' ); ?> &mdash;
                    <?php esc_html_e( 'Part of Autonomous Content Bot', 'autonomous-content-bot' ); ?>
                </div>
                <div>
                    <a href="https://github.com/your-repo/autonomous-content-bot/wiki/AEO" target="_blank" class="button button-link" style="text-decoration: none;">
                        <span class="dashicons dashicons-book" style="vertical-align: middle;"></span>
                        <?php esc_html_e( 'Documentation', 'autonomous-content-bot' ); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Gather statistics for the AEO dashboard.
     *
     * @return array Dashboard stats.
     */
    private function gather_dashboard_stats(): array {
        global $wpdb;
        $options = get_option( 'acb_aeo_settings', array() );

        // Schema coverage
        $schema_coverage = self::get_canonical_schema_coverage();
        $posts_with_faq = $schema_coverage['covered'];
        $total_posts = $schema_coverage['total'];
        $has_org = ! empty( $options['organization_details']['name'] );

        // FAQ stats
        $faq_sets = $options['faq_sets'] ?? array();

        // Quality gate stats
        $quality_results = $wpdb->get_results(
            "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_acb_quality_score'"
        );
        $quality_passed = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_acb_quality_passed' AND meta_value = '1'"
        );
        $quality_total = count( $quality_results );
        $quality_scores = array_map( 'intval', wp_list_pluck( $quality_results, 'meta_value' ) );
        $avg_score = $quality_total > 0 ? round( array_sum( $quality_scores ) / $quality_total ) : 0;
        $pass_rate = $quality_total > 0 ? round( ( $quality_passed / $quality_total ) * 100 ) : 100;

        // Content refresh stats - use the new manager if available
        $refresh_queue_count = 0;
        $recently_refreshed = 0;
        if ( class_exists( 'ACB_Content_Refresh_Manager' ) ) {
            $refresh_manager = ACB_Content_Refresh_Manager::instance();
            $refresh_queue = $refresh_manager->get_queue();
            $refresh_queue_count = count( $refresh_queue );
            $refresh_history = $refresh_manager->get_history( 30 );
            $recently_refreshed = count( $refresh_history );
        } else {
            // Fallback to legacy query
            $thirty_days_ago = gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) );
            $recently_refreshed = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta}
                 WHERE meta_key = '_acb_last_refresh_date' AND meta_value > %s",
                $thirty_days_ago
            ) );
        }

        // LLM files status
        $llms_content = class_exists( 'ACB_AEO_LLMS_TXT' ) ? ACB_AEO_LLMS_TXT::instance()->get_content() : '';
        $humans_content = class_exists( 'ACB_AEO_Humans_TXT' ) ? ACB_AEO_Humans_TXT::instance()->get_content() : '';
        $llms_physical = file_exists( trailingslashit( get_home_path() ) . 'llms.txt' );
        $humans_physical = file_exists( trailingslashit( get_home_path() ) . 'humans.txt' );

        // About page status
        $about_page_id = absint( $options['about_page_id'] ?? 0 );
        $about_exists = $about_page_id && get_post_status( $about_page_id );

        return array(
            'schema' => array(
                'posts_with_faq'   => $posts_with_faq,
                'total_posts'      => $total_posts,
                'coverage_percent' => $schema_coverage,
                'has_org'          => $has_org,
            ),
            'faq' => array(
                'posts_with_faq'  => $posts_with_faq,
                'faq_sets_count'  => count( $faq_sets ),
            ),
            'quality' => array(
                'passed'     => $quality_passed,
                'total'      => $quality_total,
                'pass_rate'  => $pass_rate,
                'avg_score'  => $avg_score,
            ),
            'refresh' => array(
                'recently_refreshed' => $recently_refreshed,
                'queue_count'        => $refresh_queue_count,
            ),
            'files' => array(
                'llms_txt'   => ! empty( $llms_content ) || $llms_physical,
                'humans_txt' => ! empty( $humans_content ) || $humans_physical,
            ),
            'about' => array(
                'exists'  => $about_exists,
                'page_id' => $about_page_id,
                'title'   => $about_exists ? get_the_title( $about_page_id ) : '',
                'status'  => $about_exists ? get_post_status( $about_page_id ) : '',
            ),
        );
    }

    public function ajax_load_dashboard_metrics(): void {
        check_ajax_referer( 'acb_discovery_metrics', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $stats = $this->gather_dashboard_stats();
        $diagnostics = $this->run_crawlability_diagnostics();
        $readiness = $this->calculate_aeo_readiness_score( $stats, $diagnostics );

        wp_send_json_success( array(
            'readiness'         => (int) ( $readiness['score'] ?? 0 ),
            'posts_scored'      => (int) ( $stats['quality']['total'] ?? 0 ),
            'posts_with_schema' => (int) ( $stats['schema']['posts_with_faq'] ?? 0 ),
            'avg_score'         => (int) ( $stats['quality']['avg_score'] ?? 0 ),
        ) );
    }

    public function ajax_load_keyword_metrics(): void {
        check_ajax_referer( 'acb_keyword_metrics', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $keywords = array_map( 'sanitize_text_field', (array) ( $_POST['keywords'] ?? array() ) );
        $keywords = array_values( array_filter( $keywords ) );

        $results = array();
        $misses = array();
        foreach ( $keywords as $kw ) {
            $cached = get_transient( 'acb_kw_metrics_' . md5( $kw ) );
            if ( false !== $cached ) {
                $results[ $kw ] = $cached;
            } else {
                $misses[] = $kw;
            }
        }

        if ( ! empty( $misses ) && class_exists( 'ACB_Google_Ads_Client' ) ) {
            $options = get_option( 'acb_settings', array() );
            $client = new ACB_Google_Ads_Client( $options );
            if ( $client->is_configured() ) {
                $metrics = $client->get_keyword_metrics( $misses );
                foreach ( $misses as $kw ) {
                    $metric = $metrics[ strtolower( $kw ) ] ?? array();
                    $data = array(
                        'volume'      => $metric['avg_monthly_searches'] ?? null,
                        'trend'       => $metric['trend_direction'] ?? null,
                        'competition' => $metric['competition'] ?? null,
                    );
                    $results[ $kw ] = $data;
                    set_transient( 'acb_kw_metrics_' . md5( $kw ), $data, 12 * HOUR_IN_SECONDS );
                }
            }
        }

        foreach ( $misses as $kw ) {
            if ( isset( $results[ $kw ] ) ) {
                continue;
            }
            $data = array(
                'volume'      => null,
                'trend'       => null,
                'competition' => null,
            );
            $results[ $kw ] = $data;
            set_transient( 'acb_kw_metrics_' . md5( $kw ), $data, 12 * HOUR_IN_SECONDS );
        }

        wp_send_json_success( $results );
    }

    public function ajax_mark_recommended(): void {
        $post_id = (int) ( $_POST['post_id'] ?? 0 );
        check_ajax_referer( 'acb_mark_recommended_' . $post_id, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        ACB_Lifecycle::set_stage( $post_id, ACB_Lifecycle::STAGE_RECOMMENDED );
        wp_send_json_success( array( 'post_id' => $post_id ) );
    }

    /**
     * Calculate Truth Pack completeness percentage and missing fields.
     *
     * @param array $details Organization details.
     * @return array Array with 'percentage', 'filled', 'total', 'missing' keys.
     */
    public function calculate_truth_pack_completeness( array $details ): array {
        // Define recommended fields with labels
        $recommended_fields = array(
            'name'           => __( 'Organization Name', 'autonomous-content-bot' ),
            'description'    => __( 'Description', 'autonomous-content-bot' ),
            'phone'          => __( 'Phone Number', 'autonomous-content-bot' ),
            'email'          => __( 'Email Address', 'autonomous-content-bot' ),
            'address'        => __( 'Address', 'autonomous-content-bot' ),
            'logo'           => __( 'Logo URL', 'autonomous-content-bot' ),
        );

        // Optional but valuable fields
        $optional_fields = array(
            'legal_name'     => __( 'Legal Name', 'autonomous-content-bot' ),
            'hours'          => __( 'Hours of Operation', 'autonomous-content-bot' ),
            'service_areas'  => __( 'Service Areas', 'autonomous-content-bot' ),
            'founding_date'  => __( 'Founded Year', 'autonomous-content-bot' ),
        );

        $filled = 0;
        $total = count( $recommended_fields );
        $missing = array();
        $missing_optional = array();

        foreach ( $recommended_fields as $key => $label ) {
            if ( ! empty( $details[ $key ] ) ) {
                $filled++;
            } else {
                $missing[] = $label;
            }
        }

        foreach ( $optional_fields as $key => $label ) {
            if ( empty( $details[ $key ] ) ) {
                $missing_optional[] = $label;
            }
        }

        $percentage = $total > 0 ? round( ( $filled / $total ) * 100 ) : 0;

        return array(
            'percentage'       => $percentage,
            'filled'           => $filled,
            'total'            => $total,
            'missing'          => $missing,
            'missing_optional' => $missing_optional,
        );
    }

    /**
     * Calculate the overall AEO Readiness Score (0-100).
     *
     * Weighs multiple factors:
     * - Organization/Truth Pack completeness (15%)
     * - Schema coverage (15%)
     * - LLM files configured (10%)
     * - Crawl health (15%)
     * - Quality gate performance (15%)
     * - Content freshness (10%)
     * - FAQ coverage (10%)
     * - Review workflow health (10%)
     *
     * @param array $stats Dashboard stats from gather_dashboard_stats().
     * @param array $diagnostics Crawl diagnostics from run_crawlability_diagnostics().
     * @return array Score details with 'score', 'grade', 'breakdown'.
     */
    public function calculate_aeo_readiness_score( array $stats, array $diagnostics ): array {
        $breakdown = array();
        $total_weight = 0;
        $weighted_score = 0;

        // 1. Truth Pack Completeness (15%)
        $options = get_option( 'acb_aeo_settings', array() );
        $org_details = $options['organization_details'] ?? array();
        $truth_pack = $this->calculate_truth_pack_completeness( $org_details );
        $breakdown['truth_pack'] = array(
            'label'  => __( 'Truth Pack', 'autonomous-content-bot' ),
            'score'  => $truth_pack['percentage'],
            'weight' => 15,
            'detail' => sprintf( __( '%d/%d fields completed', 'autonomous-content-bot' ), $truth_pack['filled'], $truth_pack['total'] ),
        );
        $weighted_score += $truth_pack['percentage'] * 0.15;
        $total_weight += 15;

        // 2. Schema Coverage (15%)
        $schema_score = min( 100, $stats['schema']['coverage_percent'] );
        if ( $stats['schema']['has_org'] ) {
            $schema_score = min( 100, $schema_score + 20 ); // Bonus for org schema
        }
        $breakdown['schema'] = array(
            'label'  => __( 'Schema Coverage', 'autonomous-content-bot' ),
            'score'  => $schema_score,
            'weight' => 15,
            'detail' => sprintf( __( '%d%% posts have FAQ schema', 'autonomous-content-bot' ), $stats['schema']['coverage_percent'] ),
        );
        $weighted_score += $schema_score * 0.15;
        $total_weight += 15;

        // 3. LLM Files (10%)
        $llm_score = 0;
        if ( $stats['files']['llms_txt'] ) {
            $llm_score += 50;
        }
        if ( $stats['files']['humans_txt'] ) {
            $llm_score += 50;
        }
        $breakdown['llm_files'] = array(
            'label'  => __( 'LLM Files', 'autonomous-content-bot' ),
            'score'  => $llm_score,
            'weight' => 10,
            'detail' => sprintf(
                'llms.txt: %s, humans.txt: %s',
                $stats['files']['llms_txt'] ? '✓' : '✗',
                $stats['files']['humans_txt'] ? '✓' : '✗'
            ),
        );
        $weighted_score += $llm_score * 0.10;
        $total_weight += 10;

        // 4. Crawl Health (15%)
        $total_checks = $diagnostics['summary']['pass'] + $diagnostics['summary']['warn'] + $diagnostics['summary']['fail'];
        $crawl_score = $total_checks > 0
            ? round( ( ( $diagnostics['summary']['pass'] + ( $diagnostics['summary']['warn'] * 0.5 ) ) / $total_checks ) * 100 )
            : 50;
        $breakdown['crawl_health'] = array(
            'label'  => __( 'Crawl Health', 'autonomous-content-bot' ),
            'score'  => $crawl_score,
            'weight' => 15,
            'detail' => sprintf( __( '%d pass, %d warn, %d fail', 'autonomous-content-bot' ), $diagnostics['summary']['pass'], $diagnostics['summary']['warn'], $diagnostics['summary']['fail'] ),
        );
        $weighted_score += $crawl_score * 0.15;
        $total_weight += 15;

        // 5. Quality Gate Performance (15%)
        $quality_score = $stats['quality']['pass_rate'];
        $breakdown['quality'] = array(
            'label'  => __( 'Quality Gate', 'autonomous-content-bot' ),
            'score'  => $quality_score,
            'weight' => 15,
            'detail' => sprintf( __( '%d%% pass rate, avg %d%%', 'autonomous-content-bot' ), $stats['quality']['pass_rate'], $stats['quality']['avg_score'] ),
        );
        $weighted_score += $quality_score * 0.15;
        $total_weight += 15;

        // 6. Content Freshness (10%)
        $freshness_score = 50; // Base score
        if ( $stats['refresh']['recently_refreshed'] > 0 ) {
            $freshness_score = min( 100, 50 + ( $stats['refresh']['recently_refreshed'] * 5 ) );
        }
        if ( $stats['refresh']['queue_count'] > 5 ) {
            $freshness_score = max( 0, $freshness_score - 20 ); // Penalty for large queue
        }
        $breakdown['freshness'] = array(
            'label'  => __( 'Content Freshness', 'autonomous-content-bot' ),
            'score'  => $freshness_score,
            'weight' => 10,
            'detail' => sprintf( __( '%d refreshed, %d queued', 'autonomous-content-bot' ), $stats['refresh']['recently_refreshed'], $stats['refresh']['queue_count'] ),
        );
        $weighted_score += $freshness_score * 0.10;
        $total_weight += 10;

        // 7. FAQ Coverage (10%)
        $faq_score = min( 100, $stats['faq']['posts_with_faq'] * 2 ); // 2 points per FAQ post, max 100
        if ( $stats['faq']['faq_sets_count'] > 0 ) {
            $faq_score = min( 100, $faq_score + 20 ); // Bonus for FAQ sets
        }
        $breakdown['faq'] = array(
            'label'  => __( 'FAQ Coverage', 'autonomous-content-bot' ),
            'score'  => $faq_score,
            'weight' => 10,
            'detail' => sprintf( __( '%d posts with FAQ, %d sets', 'autonomous-content-bot' ), $stats['faq']['posts_with_faq'], $stats['faq']['faq_sets_count'] ),
        );
        $weighted_score += $faq_score * 0.10;
        $total_weight += 10;

        // 8. Review Workflow Health (10%)
        $review_score = 70; // Base if no workflow
        if ( class_exists( 'ACB_Review_Workflow' ) ) {
            $workflow = ACB_Review_Workflow::instance();
            if ( $workflow->is_enabled() ) {
                $pending = $workflow->get_pending_count();
                $review_score = $pending > 10 ? 50 : ( $pending > 5 ? 70 : 100 );
            }
        }
        $breakdown['review'] = array(
            'label'  => __( 'Review Workflow', 'autonomous-content-bot' ),
            'score'  => $review_score,
            'weight' => 10,
            'detail' => $review_score >= 70 ? __( 'Healthy', 'autonomous-content-bot' ) : __( 'Needs attention', 'autonomous-content-bot' ),
        );
        $weighted_score += $review_score * 0.10;
        $total_weight += 10;

        // Calculate final score
        $final_score = round( $weighted_score );

        // Determine grade
        $grade = 'F';
        $grade_color = '#d63638';
        if ( $final_score >= 90 ) {
            $grade = 'A';
            $grade_color = '#00a32a';
        } elseif ( $final_score >= 80 ) {
            $grade = 'B';
            $grade_color = '#00a32a';
        } elseif ( $final_score >= 70 ) {
            $grade = 'C';
            $grade_color = '#dba617';
        } elseif ( $final_score >= 60 ) {
            $grade = 'D';
            $grade_color = '#dba617';
        }

        return array(
            'score'       => $final_score,
            'grade'       => $grade,
            'grade_color' => $grade_color,
            'breakdown'   => $breakdown,
        );
    }

    /**
     * Get recent AEO-related activity.
     *
     * @param int $limit Maximum items to return.
     * @return array Recent activity items.
     */
    public function get_recent_activity( int $limit = 10 ): array {
        global $wpdb;
        $activity = array();

        // Recent AI-generated posts
        $recent_generated = $wpdb->get_results( $wpdb->prepare(
            "SELECT p.ID, p.post_title, p.post_date, pm.meta_value as generation_source
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_acb_generated'
             WHERE p.post_type = 'post' AND p.post_status IN ('publish', 'draft', 'pending')
             ORDER BY p.post_date DESC
             LIMIT %d",
            $limit
        ), ARRAY_A );

        foreach ( $recent_generated as $post ) {
            $activity[] = array(
                'type'      => 'generated',
                'icon'      => 'admin-post',
                'color'     => '#2271b1',
                'title'     => sprintf( __( 'Generated: %s', 'autonomous-content-bot' ), $post['post_title'] ),
                'link'      => get_edit_post_link( $post['ID'] ),
                'timestamp' => strtotime( $post['post_date'] ),
                'time_ago'  => human_time_diff( strtotime( $post['post_date'] ) ) . ' ' . __( 'ago', 'autonomous-content-bot' ),
            );
        }

        // Recent reviews (if workflow enabled)
        if ( class_exists( 'ACB_Review_Workflow' ) ) {
            $review_history = $wpdb->get_results( $wpdb->prepare(
                "SELECT post_id, meta_value FROM {$wpdb->postmeta}
                 WHERE meta_key = '_acb_review_history'
                 ORDER BY meta_id DESC
                 LIMIT %d",
                $limit
            ), ARRAY_A );

            foreach ( $review_history as $row ) {
                $history = maybe_unserialize( $row['meta_value'] );
                if ( is_array( $history ) && ! empty( $history ) ) {
                    $last_action = end( $history );
                    $post_title = get_the_title( $row['post_id'] );
                    $action_label = '';
                    $color = '#50575e';
                    switch ( $last_action['action'] ?? '' ) {
                        case 'approved':
                            $action_label = __( 'Approved', 'autonomous-content-bot' );
                            $color = '#00a32a';
                            break;
                        case 'rejected':
                            $action_label = __( 'Rejected', 'autonomous-content-bot' );
                            $color = '#d63638';
                            break;
                        case 'revision_requested':
                            $action_label = __( 'Revision Requested', 'autonomous-content-bot' );
                            $color = '#dba617';
                            break;
                        default:
                            continue 2; // Skip unknown actions
                    }
                    $activity[] = array(
                        'type'      => 'review',
                        'icon'      => 'visibility',
                        'color'     => $color,
                        'title'     => sprintf( '%s: %s', $action_label, $post_title ),
                        'link'      => get_edit_post_link( $row['post_id'] ),
                        'timestamp' => $last_action['timestamp'] ?? 0,
                        'time_ago'  => human_time_diff( $last_action['timestamp'] ?? time() ) . ' ' . __( 'ago', 'autonomous-content-bot' ),
                    );
                }
            }
        }

        // Recent content refreshes
        if ( class_exists( 'ACB_Content_Refresh_Manager' ) ) {
            $refresh_history = ACB_Content_Refresh_Manager::instance()->get_history( $limit );
            foreach ( $refresh_history as $refresh ) {
                $activity[] = array(
                    'type'      => 'refresh',
                    'icon'      => 'update',
                    'color'     => '#135e96',
                    'title'     => sprintf( __( 'Refreshed: %s (%s)', 'autonomous-content-bot' ), get_the_title( $refresh['post_id'] ), $refresh['refresh_type'] ),
                    'link'      => get_edit_post_link( $refresh['post_id'] ),
                    'timestamp' => $refresh['timestamp'] ?? 0,
                    'time_ago'  => human_time_diff( $refresh['timestamp'] ?? time() ) . ' ' . __( 'ago', 'autonomous-content-bot' ),
                );
            }
        }

        // Sort by timestamp descending
        usort( $activity, function( $a, $b ) {
            return ( $b['timestamp'] ?? 0 ) - ( $a['timestamp'] ?? 0 );
        } );

        return array_slice( $activity, 0, $limit );
    }

    /**
     * Generate actionable AEO recommendations.
     *
     * @param array $stats Dashboard stats.
     * @param array $diagnostics Crawl diagnostics.
     * @return array Recommendations with priority, action, and link.
     */
    public function generate_recommendations( array $stats, array $diagnostics ): array {
        $recommendations = array();
        $options = get_option( 'acb_aeo_settings', array() );

        // Check Truth Pack completeness
        $org_details = $options['organization_details'] ?? array();
        $truth_pack = $this->calculate_truth_pack_completeness( $org_details );
        if ( $truth_pack['percentage'] < 100 ) {
            $recommendations[] = array(
                'priority' => $truth_pack['percentage'] < 50 ? 'high' : 'medium',
                'icon'     => 'building',
                'title'    => __( 'Complete Your Truth Pack', 'autonomous-content-bot' ),
                'detail'   => sprintf( __( 'Missing: %s', 'autonomous-content-bot' ), implode( ', ', array_slice( $truth_pack['missing'], 0, 3 ) ) ),
                'action'   => __( 'Add Details', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'organization' ),
            );
        }

        // Check LLM files
        if ( ! $stats['files']['llms_txt'] ) {
            $recommendations[] = array(
                'priority' => 'high',
                'icon'     => 'media-text',
                'title'    => __( 'Configure llms.txt', 'autonomous-content-bot' ),
                'detail'   => __( 'Help AI understand your site by providing structured information', 'autonomous-content-bot' ),
                'action'   => __( 'Set Up', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'llms' ),
            );
        }

        if ( ! $stats['files']['humans_txt'] ) {
            $recommendations[] = array(
                'priority' => 'low',
                'icon'     => 'groups',
                'title'    => __( 'Add humans.txt', 'autonomous-content-bot' ),
                'detail'   => __( 'Credit your team and establish human authorship', 'autonomous-content-bot' ),
                'action'   => __( 'Create', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'humans' ),
            );
        }

        // Check crawl health failures
        if ( $diagnostics['summary']['fail'] > 0 ) {
            $recommendations[] = array(
                'priority' => 'high',
                'icon'     => 'warning',
                'title'    => __( 'Fix Crawl Health Issues', 'autonomous-content-bot' ),
                'detail'   => sprintf( __( '%d critical issues affecting AI visibility', 'autonomous-content-bot' ), $diagnostics['summary']['fail'] ),
                'action'   => __( 'Review', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'visibility' ),
            );
        }

        // Check schema coverage
        if ( $stats['schema']['coverage_percent'] < 30 ) {
            $recommendations[] = array(
                'priority' => 'medium',
                'icon'     => 'code-standards',
                'title'    => __( 'Increase Schema Coverage', 'autonomous-content-bot' ),
                'detail'   => sprintf( __( 'Only %d%% of posts have FAQ schema', 'autonomous-content-bot' ), $stats['schema']['coverage_percent'] ),
                'action'   => __( 'Configure', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'schema' ),
            );
        }

        // Check About page
        if ( ! $stats['about']['exists'] ) {
            $recommendations[] = array(
                'priority' => 'medium',
                'icon'     => 'info-outline',
                'title'    => __( 'Create About Page', 'autonomous-content-bot' ),
                'detail'   => __( 'Establish E-E-A-T signals with a comprehensive About page', 'autonomous-content-bot' ),
                'action'   => __( 'Generate', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'organization' ),
            );
        }

        // Check quality gate
        if ( $stats['quality']['pass_rate'] < 70 && $stats['quality']['total'] > 0 ) {
            $recommendations[] = array(
                'priority' => 'medium',
                'icon'     => 'yes-alt',
                'title'    => __( 'Improve Content Quality', 'autonomous-content-bot' ),
                'detail'   => sprintf( __( '%d%% pass rate is below target', 'autonomous-content-bot' ), $stats['quality']['pass_rate'] ),
                'action'   => __( 'Review Settings', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'quality' ),
            );
        }

        // Check content refresh queue
        if ( $stats['refresh']['queue_count'] > 5 ) {
            $recommendations[] = array(
                'priority' => 'medium',
                'icon'     => 'update',
                'title'    => __( 'Process Refresh Queue', 'autonomous-content-bot' ),
                'detail'   => sprintf( __( '%d posts waiting for refresh', 'autonomous-content-bot' ), $stats['refresh']['queue_count'] ),
                'action'   => __( 'Process', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'refresh' ),
            );
        }

        // Check review queue
        if ( class_exists( 'ACB_Review_Workflow' ) ) {
            $workflow = ACB_Review_Workflow::instance();
            if ( $workflow->is_enabled() ) {
                $pending = $workflow->get_pending_count();
                if ( $pending > 5 ) {
                    $recommendations[] = array(
                        'priority' => 'high',
                        'icon'     => 'visibility',
                        'title'    => __( 'Review Pending Posts', 'autonomous-content-bot' ),
                        'detail'   => sprintf( __( '%d posts awaiting review', 'autonomous-content-bot' ), $pending ),
                        'action'   => __( 'Review Now', 'autonomous-content-bot' ),
                        'link'     => $this->optimizer_url( 'review' ),
                    );
                }
            }
        }

        // Check FAQ sets
        if ( $stats['faq']['faq_sets_count'] === 0 ) {
            $recommendations[] = array(
                'priority' => 'low',
                'icon'     => 'editor-help',
                'title'    => __( 'Create FAQ Sets', 'autonomous-content-bot' ),
                'detail'   => __( 'Reusable FAQ sets improve schema coverage', 'autonomous-content-bot' ),
                'action'   => __( 'Create', 'autonomous-content-bot' ),
                'link'     => $this->optimizer_url( 'faq' ),
            );
        }

        // Check content gaps
        if ( class_exists( 'ACB_Content_Gap_Analyzer' ) ) {
            $gap_data = ACB_Content_Gap_Analyzer::get_suggestions();
            $high_priority_gaps = array_filter( $gap_data['suggestions'] ?? array(), function( $s ) {
                return 'high' === $s['priority'];
            } );
            if ( count( $high_priority_gaps ) > 3 ) {
                $recommendations[] = array(
                    'priority' => 'medium',
                    'icon'     => 'chart-bar',
                    'title'    => __( 'Address Content Gaps', 'autonomous-content-bot' ),
                    'detail'   => sprintf( __( '%d high-priority topics identified', 'autonomous-content-bot' ), count( $high_priority_gaps ) ),
                    'action'   => __( 'View Gaps', 'autonomous-content-bot' ),
                    'link'     => $this->optimizer_url( 'gaps' ),
                );
            }
        }

        // Sort by priority
        $priority_order = array( 'high' => 0, 'medium' => 1, 'low' => 2 );
        usort( $recommendations, function( $a, $b ) use ( $priority_order ) {
            return ( $priority_order[ $a['priority'] ] ?? 3 ) - ( $priority_order[ $b['priority'] ] ?? 3 );
        } );

        return $recommendations;
    }

    /**
     * Get feature enablement status for dashboard.
     *
     * @return array Feature status with enabled state and links.
     */
    public function get_feature_status(): array {
        $options = get_option( 'acb_aeo_settings', array() );
        $acb_options = get_option( 'acb_options', array() );

        $features = array(
            'organization_schema' => array(
                'label'   => __( 'Organization Schema', 'autonomous-content-bot' ),
                'enabled' => ! empty( $options['organization_details']['name'] ),
                'link'    => $this->optimizer_url( 'organization' ),
            ),
            'faq_schema' => array(
                'label'   => __( 'FAQ Schema', 'autonomous-content-bot' ),
                'enabled' => ! empty( $options['auto_faq_enabled'] ) || ! empty( $options['faq_sets'] ),
                'link'    => $this->optimizer_url( 'faq' ),
            ),
            'schema_coverage' => array(
                'label'   => __( 'Schema Coverage', 'autonomous-content-bot' ),
                'enabled' => $this->get_schema_coverage_percent() >= 50,
                'link'    => $this->optimizer_url( 'schema' ),
            ),
            'llms_txt' => array(
                'label'   => __( 'llms.txt', 'autonomous-content-bot' ),
                'enabled' => class_exists( 'ACB_AEO_LLMS_TXT' ) && ! empty( ACB_AEO_LLMS_TXT::instance()->get_content() ),
                'link'    => $this->optimizer_url( 'llms' ),
            ),
            'humans_txt' => array(
                'label'   => __( 'humans.txt', 'autonomous-content-bot' ),
                'enabled' => class_exists( 'ACB_AEO_Humans_TXT' ) && ! empty( ACB_AEO_Humans_TXT::instance()->get_content() ),
                'link'    => $this->optimizer_url( 'humans' ),
            ),
            'virtual_robots' => array(
                'label'   => __( 'Virtual robots.txt', 'autonomous-content-bot' ),
                'enabled' => ! empty( $options['virtual_robots_txt']['enabled'] ),
                'link'    => $this->optimizer_url( 'visibility' ),
            ),
            'quality_gate' => array(
                'label'   => __( 'Quality Gate', 'autonomous-content-bot' ),
                'enabled' => ! empty( $acb_options['enable_value_gate'] ) || ! empty( $acb_options['enable_quality_gate'] ),
                'link'    => $this->optimizer_url( 'quality' ),
            ),
            'review_workflow' => array(
                'label'   => __( 'Review Workflow', 'autonomous-content-bot' ),
                'enabled' => class_exists( 'ACB_Review_Workflow' ) && ACB_Review_Workflow::instance()->is_enabled(),
                'link'    => $this->optimizer_url( 'review', array( 'tab' => 'settings' ) ),
            ),
            'content_refresh' => array(
                'label'   => __( 'Smart Refresh', 'autonomous-content-bot' ),
                'enabled' => ! empty( $options['content_refresh']['auto_scan_enabled'] ),
                'link'    => $this->optimizer_url( 'refresh', array( 'tab' => 'settings' ) ),
            ),
        );

        return $features;
    }

    /**
     * Get schema coverage percentage.
     *
     * @return int Coverage percentage (0-100).
     */
    private function get_schema_coverage_percent(): int {
        $schema_coverage = self::get_canonical_schema_coverage();
        return $schema_coverage['percent'];
    }

    /**
     * Get canonical schema coverage data for posts and pages.
     *
     * @return array{covered:int,total:int,percent:int}
     */
    public static function get_canonical_schema_coverage(): array {
        global $wpdb;

        $total_posts = (int) $wpdb->get_var(
            "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_status = 'publish'"
        );

        $covered_posts = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT pm.post_id)
             FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
             WHERE p.post_status = 'publish'
               AND p.post_type IN ('post','page')
               AND (
                    (pm.meta_key = '_acb_faq_items' AND pm.meta_value != '' AND pm.meta_value != 'a:0:{}')
                 OR (pm.meta_key = '_acb_faq_set_id' AND pm.meta_value != '')
                 OR (pm.meta_key = '_acb_schema_type' AND pm.meta_value != '')
               )"
        );

        $percent = $total_posts > 0 ? (int) round( ( $covered_posts / $total_posts ) * 100 ) : 0;

        return array(
            'covered' => $covered_posts,
            'total'   => $total_posts,
            'percent' => $percent,
        );
    }

    /**
     * Get originality and readability stats for dashboard.
     *
     * @param int $limit Number of recent posts to check.
     * @return array Stats array with averages and recent scores.
     */
    public function get_content_quality_metrics( int $limit = 50 ): array {
        global $wpdb;

        $metrics = array(
            'readability' => array(
                'average'     => 0,
                'total'       => 0,
                'good'        => 0,
                'needs_work'  => 0,
            ),
            'originality' => array(
                'average'     => 0,
                'total'       => 0,
                'unique'      => 0,
                'similar'     => 0,
            ),
        );

        // Readability scores
        $readability_scores = $wpdb->get_col( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
             WHERE pm.meta_key = '_acb_readability_score'
             AND p.post_status = 'publish'
             ORDER BY p.post_date DESC
             LIMIT %d",
            $limit
        ) );

        if ( ! empty( $readability_scores ) ) {
            $scores = array_map( 'floatval', $readability_scores );
            $metrics['readability']['total'] = count( $scores );
            $metrics['readability']['average'] = round( array_sum( $scores ) / count( $scores ) );
            $metrics['readability']['good'] = count( array_filter( $scores, function( $s ) { return $s >= 60; } ) );
            $metrics['readability']['needs_work'] = count( array_filter( $scores, function( $s ) { return $s < 60; } ) );
        }

        // Originality scores
        $originality_scores = $wpdb->get_col( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
             WHERE pm.meta_key = '_acb_originality_score'
             AND p.post_status = 'publish'
             ORDER BY p.post_date DESC
             LIMIT %d",
            $limit
        ) );

        if ( ! empty( $originality_scores ) ) {
            $scores = array_map( 'floatval', $originality_scores );
            $metrics['originality']['total'] = count( $scores );
            $metrics['originality']['average'] = round( array_sum( $scores ) / count( $scores ) );
            $metrics['originality']['unique'] = count( array_filter( $scores, function( $s ) { return $s >= 70; } ) );
            $metrics['originality']['similar'] = count( array_filter( $scores, function( $s ) { return $s < 70; } ) );
        }

        return $metrics;
    }

    public function render_organization_page() {
        $options = get_option( 'acb_aeo_settings', array() );

        // Multilingual support
        $multilingual = class_exists( 'ACB_AEO_Multilingual' ) ? ACB_AEO_Multilingual::instance() : null;
        $is_multilingual = $multilingual && $multilingual->is_multilingual_active();
        $languages = $is_multilingual ? $multilingual->get_languages() : array();
        $current_edit_lang = isset( $_GET['lang'] ) ? sanitize_key( $_GET['lang'] ) : '';
        $default_lang = $is_multilingual ? $multilingual->get_default_language() : '';

        // Get details for the current editing language
        if ( $is_multilingual && ! empty( $current_edit_lang ) ) {
            $details = $multilingual->get_organization_details( $current_edit_lang );
        } else {
            $details = wp_parse_args( $options['organization_details'] ?? array(), array(
                'name'           => get_bloginfo( 'name' ),
                'legal_name'     => '',
                'description'    => get_bloginfo( 'description' ),
                'logo'           => get_site_icon_url(),
                'phone'          => '',
                'email'          => '',
                'address'        => '',
                'hours'          => '',
                'service_areas'  => '',
                'founding_date'  => '',
                'price_range'    => '',
                'facebook'       => '',
                'twitter'        => '',
                'linkedin'       => '',
                'instagram'      => '',
                'youtube'        => '',
            ) );
        }

        $use_local_business = ! empty( $options['use_local_business'] );
        $about_page_id = absint( $options['about_page_id'] ?? 0 );
        $about_page_title = '';
        if ( $about_page_id ) {
            $about_page_title = get_the_title( $about_page_id );
        }

        // Calculate Truth Pack completeness
        $completeness = $this->calculate_truth_pack_completeness( $details );
        $completeness_color = $completeness['percentage'] >= 80 ? '#00a32a' : ( $completeness['percentage'] >= 50 ? '#dba617' : '#d63638' );

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - Organization Information', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Manage the information about your organization for schema markup and the "About Us" page.', 'autonomous-content-bot' ); ?></p>

            <!-- Truth Pack Completeness Indicator -->
            <div style="background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo esc_attr( $completeness_color ); ?>; padding: 15px; margin: 15px 0; display: flex; align-items: center; gap: 20px;">
                <div style="text-align: center;">
                    <div style="font-size: 32px; font-weight: bold; color: <?php echo esc_attr( $completeness_color ); ?>;"><?php echo esc_html( $completeness['percentage'] ); ?>%</div>
                    <div style="font-size: 11px; color: #666;"><?php esc_html_e( 'Truth Pack', 'autonomous-content-bot' ); ?></div>
                </div>
                <div style="flex: 1;">
                    <strong><?php esc_html_e( 'Truth Pack Completeness', 'autonomous-content-bot' ); ?></strong>
                    <span style="color: #666;">(<?php printf( esc_html__( '%d of %d recommended fields', 'autonomous-content-bot' ), $completeness['filled'], $completeness['total'] ); ?>)</span>
                    <?php if ( ! empty( $completeness['missing'] ) ) : ?>
                        <p style="margin: 5px 0 0; color: #d63638; font-size: 12px;">
                            <strong><?php esc_html_e( 'Missing:', 'autonomous-content-bot' ); ?></strong>
                            <?php echo esc_html( implode( ', ', $completeness['missing'] ) ); ?>
                        </p>
                    <?php endif; ?>
                    <?php if ( ! empty( $completeness['missing_optional'] ) && $completeness['percentage'] >= 80 ) : ?>
                        <p style="margin: 5px 0 0; color: #666; font-size: 12px;">
                            <strong><?php esc_html_e( 'Optional:', 'autonomous-content-bot' ); ?></strong>
                            <?php echo esc_html( implode( ', ', $completeness['missing_optional'] ) ); ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ( $is_multilingual ) : ?>
            <!-- Multilingual Notice -->
            <div style="background: #f0f6fc; border: 1px solid #c3c4c7; border-left: 4px solid #2271b1; padding: 12px 15px; margin: 15px 0;">
                <strong><?php echo esc_html( $multilingual->get_status_info()['plugin_name'] ); ?> <?php esc_html_e( 'detected', 'autonomous-content-bot' ); ?></strong> -
                <?php esc_html_e( 'You can set different organization details for each language. Fields left empty will inherit from the default language.', 'autonomous-content-bot' ); ?>
            </div>

            <!-- Language Tabs -->
            <h2 class="nav-tab-wrapper" style="margin-bottom: 20px;">
                <a href="<?php echo esc_url( $this->optimizer_url( 'dashboard' ) ); ?>"
                   class="nav-tab <?php echo empty( $current_edit_lang ) ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Default', 'autonomous-content-bot' ); ?>
                    <?php if ( $default_lang ) : ?>
                        <small>(<?php echo esc_html( strtoupper( $default_lang ) ); ?>)</small>
                    <?php endif; ?>
                </a>
                <?php foreach ( $languages as $lang ) : ?>
                    <?php if ( $lang['code'] === $default_lang ) continue; // Skip default in tabs ?>
                    <a href="<?php echo esc_url( $this->optimizer_url( 'dashboard', array( 'lang' => $lang['code'] ) ) ); ?>"
                       class="nav-tab <?php echo $current_edit_lang === $lang['code'] ? 'nav-tab-active' : ''; ?>">
                        <?php if ( ! empty( $lang['flag'] ) ) : ?>
                            <img src="<?php echo esc_url( $lang['flag'] ); ?>" alt="" style="height: 12px; margin-right: 5px; vertical-align: middle;">
                        <?php endif; ?>
                        <?php echo esc_html( $lang['name'] ); ?>
                        <?php if ( $multilingual->has_language_details( $lang['code'] ) ) : ?>
                            <span style="color: #00a32a;" title="<?php esc_attr_e( 'Has custom content', 'autonomous-content-bot' ); ?>">*</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </h2>

            <?php if ( ! empty( $current_edit_lang ) ) : ?>
            <p class="description" style="margin-bottom: 20px;">
                <?php
                printf(
                    esc_html__( 'Editing organization details for: %s. Empty fields will use values from the Default tab.', 'autonomous-content-bot' ),
                    '<strong>' . esc_html( $current_edit_lang ) . '</strong>'
                );
                ?>
            </p>
            <?php endif; ?>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="acb_save_organization_settings">
                <input type="hidden" name="edit_language" value="<?php echo esc_attr( $current_edit_lang ); ?>">
                <?php wp_nonce_field( 'acb_aeo_org_settings' ); ?>
                
                <h2><?php esc_html_e( 'Organization Details', 'autonomous-content-bot' ); ?></h2>
                <p><?php esc_html_e( 'These details are used for the Organization JSON-LD schema sitewide.', 'autonomous-content-bot' ); ?></p>
                
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="org_name"><?php esc_html_e( 'Organization/Brand Name', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[name]" type="text" id="org_name" value="<?php echo esc_attr( $details['name'] ); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e( 'The public-facing brand name.', 'autonomous-content-bot' ); ?></p></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_legal_name"><?php esc_html_e( 'Legal Name', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[legal_name]" type="text" id="org_legal_name" value="<?php echo esc_attr( $details['legal_name'] ); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e( 'Official registered business name (e.g., "Acme Corp LLC"). Optional.', 'autonomous-content-bot' ); ?></p></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_desc"><?php esc_html_e( 'Description', 'autonomous-content-bot' ); ?></label></th>
                            <td><textarea name="org_details[description]" id="org_desc" rows="3" class="large-text"><?php echo esc_textarea( $details['description'] ); ?></textarea></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_logo"><?php esc_html_e( 'Logo URL', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[logo]" type="url" id="org_logo" value="<?php echo esc_attr( $details['logo'] ); ?>" class="regular-text"></td>
                        </tr>
                         <tr>
                            <th scope="row"><label for="org_phone"><?php esc_html_e( 'Phone Number', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[phone]" type="text" id="org_phone" value="<?php echo esc_attr( $details['phone'] ); ?>" class="regular-text"></td>
                        </tr>
                         <tr>
                            <th scope="row"><label for="org_address"><?php esc_html_e( 'Address', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[address]" type="text" id="org_address" value="<?php echo esc_attr( $details['address'] ); ?>" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_email"><?php esc_html_e( 'Email', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[email]" type="email" id="org_email" value="<?php echo esc_attr( $details['email'] ); ?>" class="regular-text"></td>
                        </tr>
                    </tbody>
                </table>

                <h2><?php esc_html_e( 'Business Details (Truth Pack)', 'autonomous-content-bot' ); ?></h2>
                <p><?php esc_html_e( 'Additional details for AI crawlers and the About/LLM page. These help LLMs provide accurate information about your business.', 'autonomous-content-bot' ); ?></p>
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="org_hours"><?php esc_html_e( 'Hours of Operation', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[hours]" type="text" id="org_hours" value="<?php echo esc_attr( $details['hours'] ); ?>" class="large-text">
                            <p class="description"><?php esc_html_e( 'e.g., "Mon-Fri 9AM-5PM, Sat 10AM-2PM" or "24/7"', 'autonomous-content-bot' ); ?></p></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_service_areas"><?php esc_html_e( 'Service Areas', 'autonomous-content-bot' ); ?></label></th>
                            <td><textarea name="org_details[service_areas]" id="org_service_areas" rows="2" class="large-text"><?php echo esc_textarea( $details['service_areas'] ); ?></textarea>
                            <p class="description"><?php esc_html_e( 'Regions/cities you serve. e.g., "New York, New Jersey, Connecticut" or "Worldwide"', 'autonomous-content-bot' ); ?></p></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_founding_date"><?php esc_html_e( 'Founded Year', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[founding_date]" type="text" id="org_founding_date" value="<?php echo esc_attr( $details['founding_date'] ); ?>" class="small-text" placeholder="2020">
                            <p class="description"><?php esc_html_e( 'Year the business was established.', 'autonomous-content-bot' ); ?></p></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_price_range"><?php esc_html_e( 'Price Range', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <select name="org_details[price_range]" id="org_price_range">
                                    <option value=""><?php esc_html_e( '— Not specified —', 'autonomous-content-bot' ); ?></option>
                                    <option value="$" <?php selected( $details['price_range'], '$' ); ?>><?php esc_html_e( '$ - Budget-friendly', 'autonomous-content-bot' ); ?></option>
                                    <option value="$$" <?php selected( $details['price_range'], '$$' ); ?>><?php esc_html_e( '$$ - Moderate', 'autonomous-content-bot' ); ?></option>
                                    <option value="$$$" <?php selected( $details['price_range'], '$$$' ); ?>><?php esc_html_e( '$$$ - Premium', 'autonomous-content-bot' ); ?></option>
                                    <option value="$$$$" <?php selected( $details['price_range'], '$$$$' ); ?>><?php esc_html_e( '$$$$ - Luxury', 'autonomous-content-bot' ); ?></option>
                                </select>
                                <p class="description"><?php esc_html_e( 'For LocalBusiness schema. Helps users understand pricing tier.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <h2><?php esc_html_e( 'Schema Type', 'autonomous-content-bot' ); ?></h2>
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Use LocalBusiness Schema', 'autonomous-content-bot' ); ?></th>
                            <td>
                                <label>
                                    <input name="use_local_business" type="checkbox" value="1" <?php checked( $use_local_business ); ?>>
                                    <?php esc_html_e( 'Enable LocalBusiness schema instead of Organization (recommended for local businesses with physical locations)', 'autonomous-content-bot' ); ?>
                                </label>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <h2><?php esc_html_e( 'Social Profiles', 'autonomous-content-bot' ); ?></h2>
                 <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="org_facebook"><?php esc_html_e( 'Facebook URL', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[facebook]" type="url" id="org_facebook" value="<?php echo esc_attr( $details['facebook'] ); ?>" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_twitter"><?php esc_html_e( 'Twitter (X) URL', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[twitter]" type="url" id="org_twitter" value="<?php echo esc_attr( $details['twitter'] ); ?>" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_linkedin"><?php esc_html_e( 'LinkedIn URL', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[linkedin]" type="url" id="org_linkedin" value="<?php echo esc_attr( $details['linkedin'] ); ?>" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_instagram"><?php esc_html_e( 'Instagram URL', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[instagram]" type="url" id="org_instagram" value="<?php echo esc_attr( $details['instagram'] ); ?>" class="regular-text"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="org_youtube"><?php esc_html_e( 'YouTube URL', 'autonomous-content-bot' ); ?></label></th>
                            <td><input name="org_details[youtube]" type="url" id="org_youtube" value="<?php echo esc_attr( $details['youtube'] ); ?>" class="regular-text"></td>
                        </tr>
                    </tbody>
                </table>

                <?php submit_button( __( 'Save Organization Details', 'autonomous-content-bot' ) ); ?>
            </form>
            
            <hr>

            <h2><?php esc_html_e( 'About Us Page Generator', 'autonomous-content-bot' ); ?></h2>
            <p><?php esc_html_e( 'Generate or update a dedicated "About Us" page using your organization details. The page includes internal anchors for easy AI navigation.', 'autonomous-content-bot' ); ?></p>
            <?php if ( $about_page_id ) : ?>
                <p>
                    <?php
                    printf(
                        esc_html__( 'Current About Us page: %s', 'autonomous-content-bot' ),
                        '<a href="' . esc_url( get_edit_post_link( $about_page_id ) ) . '" target="_blank">' . esc_html( $about_page_title ) . '</a>'
                    );
                    $page_status = get_post_status( $about_page_id );
                    echo ' <span style="color: ' . ( 'publish' === $page_status ? '#00a32a' : '#d63638' ) . ';">(' . esc_html( ucfirst( $page_status ) ) . ')</span>';
                    ?>
                </p>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="acb_generate_about_page">
                <?php wp_nonce_field( 'acb_generate_about_page_nonce' ); ?>

                <table class="form-table" style="margin-bottom: 0;">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Search Engine Indexing', 'autonomous-content-bot' ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="about_page_allow_indexing" value="1" <?php checked( ! empty( $options['about_page_allow_indexing'] ) ); ?>>
                                <?php esc_html_e( 'Allow search engines to index the About page', 'autonomous-content-bot' ); ?>
                            </label>
                            <p class="description"><?php esc_html_e( 'When unchecked, the page is set to noindex. For AI visibility, enable this after reviewing the page content.', 'autonomous-content-bot' ); ?></p>
                        </td>
                    </tr>
                </table>

                <?php submit_button( __( 'Generate/Update About Us Page', 'autonomous-content-bot' ), 'secondary', 'generate_about_page_submit' ); ?>
            </form>

        </div>
        <?php
    }

    /**
     * Render the Voice Profile settings page.
     */
    public function render_voice_page() {
        $options = get_option( 'acb_aeo_settings', array() );
        $voice = $options['voice_profile'] ?? array();

        // Defaults
        $tone_preset = $voice['tone_preset'] ?? 'neutral';
        $persona = $voice['persona'] ?? '';
        $dos = $voice['dos'] ?? '';
        $donts = $voice['donts'] ?? '';
        $vocabulary = $voice['vocabulary'] ?? '';
        $enabled = ! empty( $voice['enabled'] );

        // Tone presets
        $tone_presets = array(
            'neutral'       => __( 'Neutral Professional (Default)', 'autonomous-content-bot' ),
            'friendly'      => __( 'Friendly & Approachable', 'autonomous-content-bot' ),
            'authoritative' => __( 'Authoritative & Expert', 'autonomous-content-bot' ),
            'casual'        => __( 'Casual & Conversational', 'autonomous-content-bot' ),
            'formal'        => __( 'Formal & Corporate', 'autonomous-content-bot' ),
            'enthusiastic'  => __( 'Enthusiastic & Energetic', 'autonomous-content-bot' ),
            'empathetic'    => __( 'Empathetic & Supportive', 'autonomous-content-bot' ),
            'custom'        => __( 'Custom (Define Below)', 'autonomous-content-bot' ),
        );

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - Brand Voice & Tone', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Define your brand voice profile. This will be applied to all AI-generated content to ensure consistency.', 'autonomous-content-bot' ); ?></p>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="acb_save_voice_profile">
                <?php wp_nonce_field( 'acb_save_voice_profile_nonce' ); ?>

                <!-- Enable Toggle -->
                <div style="background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo $enabled ? '#00a32a' : '#72aee6'; ?>; padding: 15px 20px; margin: 20px 0;">
                    <label style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox" name="voice_enabled" value="1" <?php checked( $enabled ); ?>>
                        <strong><?php esc_html_e( 'Enable Custom Voice Profile', 'autonomous-content-bot' ); ?></strong>
                    </label>
                    <p class="description" style="margin: 10px 0 0 28px;">
                        <?php esc_html_e( 'When disabled, content uses a neutral professional tone. Enable to apply your custom voice settings.', 'autonomous-content-bot' ); ?>
                    </p>
                </div>

                <table class="form-table">
                    <tbody>
                        <!-- Tone Preset -->
                        <tr>
                            <th scope="row">
                                <label for="tone_preset"><?php esc_html_e( 'Tone Preset', 'autonomous-content-bot' ); ?></label>
                            </th>
                            <td>
                                <select name="tone_preset" id="tone_preset" style="min-width: 300px;">
                                    <?php foreach ( $tone_presets as $key => $label ) : ?>
                                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $tone_preset, $key ); ?>>
                                            <?php echo esc_html( $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description"><?php esc_html_e( 'Select a base tone or choose "Custom" to fully define your own.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>

                        <!-- Persona -->
                        <tr>
                            <th scope="row">
                                <label for="persona"><?php esc_html_e( 'Brand Persona', 'autonomous-content-bot' ); ?></label>
                            </th>
                            <td>
                                <input type="text" name="persona" id="persona" value="<?php echo esc_attr( $persona ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'e.g., a trusted industry expert, a helpful friend, a seasoned professional', 'autonomous-content-bot' ); ?>">
                                <p class="description"><?php esc_html_e( 'Describe who the content should sound like. Example: "a knowledgeable guide who explains complex topics simply"', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>

                        <!-- Do's -->
                        <tr>
                            <th scope="row">
                                <label for="dos"><?php esc_html_e( "Do's (Writing Guidelines)", 'autonomous-content-bot' ); ?></label>
                            </th>
                            <td>
                                <textarea name="dos" id="dos" rows="4" class="large-text" placeholder="<?php esc_attr_e( "Use active voice\nInclude practical examples\nAddress the reader directly (you/your)\nBe encouraging and positive", 'autonomous-content-bot' ); ?>"><?php echo esc_textarea( $dos ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'One guideline per line. What should the content always do?', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>

                        <!-- Don'ts -->
                        <tr>
                            <th scope="row">
                                <label for="donts"><?php esc_html_e( "Don'ts (What to Avoid)", 'autonomous-content-bot' ); ?></label>
                            </th>
                            <td>
                                <textarea name="donts" id="donts" rows="4" class="large-text" placeholder="<?php esc_attr_e( "Avoid jargon without explanation\nDon't use passive voice excessively\nNever make promises we can't keep\nAvoid negative or fear-based language", 'autonomous-content-bot' ); ?>"><?php echo esc_textarea( $donts ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'One guideline per line. What should the content never do?', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>

                        <!-- Vocabulary -->
                        <tr>
                            <th scope="row">
                                <label for="vocabulary"><?php esc_html_e( 'Brand Vocabulary', 'autonomous-content-bot' ); ?></label>
                            </th>
                            <td>
                                <textarea name="vocabulary" id="vocabulary" rows="3" class="large-text" placeholder="<?php esc_attr_e( "Use 'customers' not 'users'\nSay 'solutions' not 'products'\nOur tagline: 'Empowering Your Success'", 'autonomous-content-bot' ); ?>"><?php echo esc_textarea( $vocabulary ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Brand-specific terms, preferred words, taglines, or terminology rules.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <?php submit_button( __( 'Save Voice Profile', 'autonomous-content-bot' ) ); ?>
            </form>

            <!-- Preview Panel -->
            <div style="background: #f0f6fc; border: 1px solid #c3c4c7; padding: 20px; margin-top: 30px; border-radius: 4px;">
                <h2 style="margin-top: 0;"><?php esc_html_e( 'Voice Profile Preview', 'autonomous-content-bot' ); ?></h2>
                <p><?php esc_html_e( 'This is how your voice profile will be communicated to the AI:', 'autonomous-content-bot' ); ?></p>
                <pre style="background: #fff; padding: 15px; border: 1px solid #ddd; border-radius: 4px; white-space: pre-wrap; font-size: 13px;"><?php
                    echo esc_html( $this->format_voice_profile_for_preview( $voice ) );
                ?></pre>
            </div>

            <!-- Tone Preset Descriptions -->
            <div style="margin-top: 30px;">
                <h2><?php esc_html_e( 'Tone Preset Descriptions', 'autonomous-content-bot' ); ?></h2>
                <table class="wp-list-table widefat striped" style="max-width: 800px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Preset', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Description', 'autonomous-content-bot' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td><strong><?php esc_html_e( 'Neutral Professional', 'autonomous-content-bot' ); ?></strong></td><td><?php esc_html_e( 'Clear, balanced, informative. No strong personality. Suitable for most business content.', 'autonomous-content-bot' ); ?></td></tr>
                        <tr><td><strong><?php esc_html_e( 'Friendly & Approachable', 'autonomous-content-bot' ); ?></strong></td><td><?php esc_html_e( 'Warm, welcoming, uses "you" frequently. Good for B2C, lifestyle, and service businesses.', 'autonomous-content-bot' ); ?></td></tr>
                        <tr><td><strong><?php esc_html_e( 'Authoritative & Expert', 'autonomous-content-bot' ); ?></strong></td><td><?php esc_html_e( 'Confident, knowledgeable, data-driven. Best for technical, financial, or professional services.', 'autonomous-content-bot' ); ?></td></tr>
                        <tr><td><strong><?php esc_html_e( 'Casual & Conversational', 'autonomous-content-bot' ); ?></strong></td><td><?php esc_html_e( 'Relaxed, informal, like talking to a friend. Great for blogs, lifestyle, and creative industries.', 'autonomous-content-bot' ); ?></td></tr>
                        <tr><td><strong><?php esc_html_e( 'Formal & Corporate', 'autonomous-content-bot' ); ?></strong></td><td><?php esc_html_e( 'Professional, structured, traditional business tone. Suitable for enterprise, legal, government.', 'autonomous-content-bot' ); ?></td></tr>
                        <tr><td><strong><?php esc_html_e( 'Enthusiastic & Energetic', 'autonomous-content-bot' ); ?></strong></td><td><?php esc_html_e( 'Upbeat, motivating, action-oriented. Perfect for fitness, events, startups, and marketing.', 'autonomous-content-bot' ); ?></td></tr>
                        <tr><td><strong><?php esc_html_e( 'Empathetic & Supportive', 'autonomous-content-bot' ); ?></strong></td><td><?php esc_html_e( 'Understanding, caring, reassuring. Ideal for healthcare, counseling, and support services.', 'autonomous-content-bot' ); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    /**
     * Format voice profile for preview display.
     *
     * @param array $voice Voice profile settings.
     * @return string Formatted preview text.
     */
    private function format_voice_profile_for_preview( array $voice ): string {
        if ( empty( $voice['enabled'] ) ) {
            return __( '[Voice profile disabled - using neutral professional tone]', 'autonomous-content-bot' );
        }

        $lines = array();
        $tone = $voice['tone_preset'] ?? 'neutral';

        // Tone description
        $tone_descriptions = array(
            'neutral'       => 'Write in a clear, professional tone.',
            'friendly'      => 'Write in a warm, friendly, and approachable tone. Use "you" frequently.',
            'authoritative' => 'Write with confidence and authority. Be data-driven and knowledgeable.',
            'casual'        => 'Write in a relaxed, conversational tone like talking to a friend.',
            'formal'        => 'Write in a formal, professional corporate tone. Be structured and traditional.',
            'enthusiastic'  => 'Write with energy and enthusiasm. Be upbeat and motivating.',
            'empathetic'    => 'Write with empathy and understanding. Be supportive and reassuring.',
            'custom'        => 'Follow the custom guidelines below.',
        );

        $lines[] = '## Brand Voice Instructions';
        $lines[] = $tone_descriptions[ $tone ] ?? $tone_descriptions['neutral'];

        if ( ! empty( $voice['persona'] ) ) {
            $lines[] = '';
            $lines[] = 'Persona: Write as ' . $voice['persona'] . '.';
        }

        if ( ! empty( $voice['dos'] ) ) {
            $lines[] = '';
            $lines[] = "Do's:";
            foreach ( explode( "\n", $voice['dos'] ) as $do ) {
                $do = trim( $do );
                if ( ! empty( $do ) ) {
                    $lines[] = '- ' . $do;
                }
            }
        }

        if ( ! empty( $voice['donts'] ) ) {
            $lines[] = '';
            $lines[] = "Don'ts:";
            foreach ( explode( "\n", $voice['donts'] ) as $dont ) {
                $dont = trim( $dont );
                if ( ! empty( $dont ) ) {
                    $lines[] = '- ' . $dont;
                }
            }
        }

        if ( ! empty( $voice['vocabulary'] ) ) {
            $lines[] = '';
            $lines[] = 'Brand Vocabulary:';
            foreach ( explode( "\n", $voice['vocabulary'] ) as $term ) {
                $term = trim( $term );
                if ( ! empty( $term ) ) {
                    $lines[] = '- ' . $term;
                }
            }
        }

        return implode( "\n", $lines );
    }

    /**
     * Render the Quality Gate settings page.
     */
    public function render_quality_gate_page() {
        $options = get_option( 'acb_aeo_settings', array() );
        $gate = $options['value_gate'] ?? array();
        $plugin_options = get_option( 'acb_settings', array() );
        $is_enabled = ! empty( $plugin_options['enable_value_gate'] );

        // Defaults
        $min_words = $gate['min_words'] ?? 500;
        $max_duplicate_ratio = $gate['max_duplicate_ratio'] ?? 0.15;
        $require_tldr = $gate['require_tldr'] ?? true;
        $require_lists = $gate['require_lists'] ?? true;
        $min_headings = $gate['min_headings'] ?? 3;
        $min_lists = $gate['min_lists'] ?? 2;
        $enable_llm_check = $gate['enable_llm_check'] ?? false;

        // Get recent failed posts
        global $wpdb;
        $failed_posts = $wpdb->get_results(
            "SELECT p.ID, p.post_title, p.post_date, pm.meta_value as score
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_acb_quality_score'
             INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_acb_quality_passed' AND pm2.meta_value = '0'
             WHERE p.post_status = 'draft'
             ORDER BY p.post_date DESC
             LIMIT 10"
        );

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - Quality Gate (Value Gate)', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Configure quality thresholds for AI-generated content. Content that fails these checks stays as draft and skips social promotion.', 'autonomous-content-bot' ); ?></p>

            <!-- Status Panel -->
            <div style="background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo $is_enabled ? '#00a32a' : '#dba617'; ?>; padding: 15px 20px; margin: 20px 0;">
                <h3 style="margin-top: 0;">
                    <?php if ( $is_enabled ) : ?>
                        <span style="color: #00a32a;">✓</span> <?php esc_html_e( 'Quality Gate is ENABLED', 'autonomous-content-bot' ); ?>
                    <?php else : ?>
                        <span style="color: #dba617;">○</span> <?php esc_html_e( 'Quality Gate is DISABLED', 'autonomous-content-bot' ); ?>
                    <?php endif; ?>
                </h3>
                <p class="description">
                    <?php if ( ! $is_enabled ) : ?>
                        <?php
                        printf(
                            esc_html__( 'Enable Quality Gate in %sACB Settings → Analytics & Optimization%s to activate quality checks.', 'autonomous-content-bot' ),
                            '<a href="' . esc_url( admin_url( 'admin.php?page=autonomous-content-bot' ) ) . '">',
                            '</a>'
                        );
                        ?>
                    <?php else : ?>
                        <?php esc_html_e( 'Generated content will be scored before publishing. Configure thresholds below.', 'autonomous-content-bot' ); ?>
                    <?php endif; ?>
                </p>
            </div>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="acb_save_quality_gate">
                <?php wp_nonce_field( 'acb_save_quality_gate_nonce' ); ?>

                <h2><?php esc_html_e( 'Quality Thresholds', 'autonomous-content-bot' ); ?></h2>
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="min_words"><?php esc_html_e( 'Minimum Word Count', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="number" name="min_words" id="min_words" value="<?php echo esc_attr( $min_words ); ?>" min="100" max="2000" class="small-text">
                                <p class="description"><?php esc_html_e( 'Articles below this word count will fail. (Weight: 30 points)', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="max_duplicate_ratio"><?php esc_html_e( 'Max Duplicate Ratio', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="number" name="max_duplicate_ratio" id="max_duplicate_ratio" value="<?php echo esc_attr( $max_duplicate_ratio * 100 ); ?>" min="5" max="50" class="small-text"> %
                                <p class="description"><?php esc_html_e( 'Maximum allowed duplicate/similar paragraph ratio. (Weight: 20 points)', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="min_headings"><?php esc_html_e( 'Minimum Headings (H2/H3)', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="number" name="min_headings" id="min_headings" value="<?php echo esc_attr( $min_headings ); ?>" min="1" max="10" class="small-text">
                                <p class="description"><?php esc_html_e( 'Minimum number of section headings. (Weight: 15 points)', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="min_lists"><?php esc_html_e( 'Minimum Lists', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="number" name="min_lists" id="min_lists" value="<?php echo esc_attr( $min_lists ); ?>" min="0" max="10" class="small-text">
                                <p class="description"><?php esc_html_e( 'Minimum bullet or numbered lists for scannability. (Weight: 10 points)', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Require TL;DR Section', 'autonomous-content-bot' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="require_tldr" value="1" <?php checked( $require_tldr ); ?>>
                                    <?php esc_html_e( 'Warn if TL;DR/summary section is missing', 'autonomous-content-bot' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( '(Weight: 15 points if present)', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Require Lists', 'autonomous-content-bot' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="require_lists" value="1" <?php checked( $require_lists ); ?>>
                                    <?php esc_html_e( 'Warn if minimum list count is not met', 'autonomous-content-bot' ); ?>
                                </label>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <h2><?php esc_html_e( 'Originality Check', 'autonomous-content-bot' ); ?></h2>
                <?php
                $originality = $options['originality'] ?? array();
                $enable_originality = $gate['enable_originality_check'] ?? false;
                $enable_site_check = $originality['enable_site_check'] ?? true;
                $similarity_threshold = $originality['similarity_threshold'] ?? 0.3;
                $enable_external_api = $originality['enable_external_api'] ?? false;
                $external_api_key = $originality['external_api_key'] ?? '';
                ?>
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Enable Originality Check', 'autonomous-content-bot' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="enable_originality_check" value="1" <?php checked( $enable_originality ); ?>>
                                    <?php esc_html_e( 'Check content against existing site posts for similarity', 'autonomous-content-bot' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( 'Uses fingerprinting to detect duplicate content across your site. (Weight: 15 points)', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="similarity_threshold"><?php esc_html_e( 'Similarity Threshold', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="number" name="similarity_threshold" id="similarity_threshold" value="<?php echo esc_attr( $similarity_threshold * 100 ); ?>" min="10" max="70" class="small-text"> %
                                <p class="description"><?php esc_html_e( 'Content above this similarity percentage will fail the check.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'External Plagiarism API (Optional)', 'autonomous-content-bot' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="enable_external_api" value="1" <?php checked( $enable_external_api ); ?>>
                                    <?php esc_html_e( 'Enable external plagiarism check (Copyscape)', 'autonomous-content-bot' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( 'Requires API key. Checks against web content. Has per-query costs.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="external_api_key"><?php esc_html_e( 'Copyscape API Key', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="text" name="external_api_key" id="external_api_key" value="<?php echo esc_attr( $external_api_key ); ?>" class="regular-text" placeholder="username:apikey">
                                <p class="description"><?php esc_html_e( 'Format: username:apikey. Get from copyscape.com/apiconfigure.php', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <h2><?php esc_html_e( 'Readability & Accessibility', 'autonomous-content-bot' ); ?></h2>
                <?php
                $readability_strict = $gate['readability_strict_mode'] ?? false;
                $readability_min_ease = $gate['readability_min_ease'] ?? 50;
                $readability_weight = $gate['readability_weight'] ?? 10;
                ?>
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Enable Strict Mode', 'autonomous-content-bot' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="readability_strict_mode" value="1" <?php checked( $readability_strict ); ?>>
                                    <?php esc_html_e( 'Block publish if readability or accessibility checks fail', 'autonomous-content-bot' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( 'When enabled, content below the minimum reading ease or with accessibility failures will remain as draft.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="readability_min_ease"><?php esc_html_e( 'Minimum Reading Ease', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="number" name="readability_min_ease" id="readability_min_ease" value="<?php echo esc_attr( $readability_min_ease ); ?>" min="20" max="80" class="small-text">
                                <p class="description"><?php esc_html_e( 'Flesch Reading Ease threshold (0-100). Recommended: 50-60 for general audiences. Only enforced if strict mode is enabled.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="readability_weight"><?php esc_html_e( 'Quality Gate Weight', 'autonomous-content-bot' ); ?></label></th>
                            <td>
                                <input type="number" name="readability_weight" id="readability_weight" value="<?php echo esc_attr( $readability_weight ); ?>" min="0" max="20" class="small-text"> <?php esc_html_e( 'points', 'autonomous-content-bot' ); ?>
                                <p class="description"><?php esc_html_e( 'Bonus points added to Quality Gate score for passing readability (0 to disable).', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p class="description" style="margin-top: 10px;">
                    <strong><?php esc_html_e( 'Accessibility checks:', 'autonomous-content-bot' ); ?></strong>
                    <?php esc_html_e( 'Heading hierarchy, image alt text, empty links, paragraph length, table headers.', 'autonomous-content-bot' ); ?>
                </p>

                <h2><?php esc_html_e( 'Optional LLM Quality Check', 'autonomous-content-bot' ); ?></h2>
                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Enable LLM QA Check', 'autonomous-content-bot' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="enable_llm_check" value="1" <?php checked( $enable_llm_check ); ?>>
                                    <?php esc_html_e( 'Run additional AI quality assessment (uses Speed model)', 'autonomous-content-bot' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( 'Uses the configured Speed model to score content for clarity, structure, and value. Adds minor token cost.', 'autonomous-content-bot' ); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <h2><?php esc_html_e( 'Scoring Summary', 'autonomous-content-bot' ); ?></h2>
                <div style="background: #f0f6fc; padding: 15px 20px; border-radius: 4px; max-width: 500px;">
                    <table class="widefat">
                        <tr><td><?php esc_html_e( 'Word Count', 'autonomous-content-bot' ); ?></td><td style="text-align: right;"><strong>30 points</strong></td></tr>
                        <tr><td><?php esc_html_e( 'Low Duplication', 'autonomous-content-bot' ); ?></td><td style="text-align: right;"><strong>20 points</strong></td></tr>
                        <tr><td><?php esc_html_e( 'TL;DR Present', 'autonomous-content-bot' ); ?></td><td style="text-align: right;"><strong>15 points</strong></td></tr>
                        <tr><td><?php esc_html_e( 'Headings', 'autonomous-content-bot' ); ?></td><td style="text-align: right;"><strong>15 points</strong></td></tr>
                        <tr><td><?php esc_html_e( 'Lists', 'autonomous-content-bot' ); ?></td><td style="text-align: right;"><strong>10 points</strong></td></tr>
                        <tr><td><?php esc_html_e( 'Callout Boxes', 'autonomous-content-bot' ); ?></td><td style="text-align: right;"><strong>10 points</strong></td></tr>
                        <tr><td><?php esc_html_e( 'Readability (bonus)', 'autonomous-content-bot' ); ?></td><td style="text-align: right;"><strong><?php echo esc_html( $readability_weight ); ?> points</strong></td></tr>
                        <tr style="border-top: 1px solid #ccc;"><td><strong><?php esc_html_e( 'Total', 'autonomous-content-bot' ); ?></strong></td><td style="text-align: right;"><strong><?php echo esc_html( 100 + (int) $readability_weight ); ?> points</strong></td></tr>
                        <tr><td colspan="2" style="padding-top: 10px; color: #666;"><?php esc_html_e( 'Pass threshold: 70% (no critical failures)', 'autonomous-content-bot' ); ?></td></tr>
                    </table>
                </div>

                <?php submit_button( __( 'Save Quality Gate Settings', 'autonomous-content-bot' ) ); ?>
            </form>

            <?php if ( ! empty( $failed_posts ) ) : ?>
            <hr style="margin: 40px 0;">
            <h2><?php esc_html_e( 'Recent Failed Content', 'autonomous-content-bot' ); ?></h2>
            <p><?php esc_html_e( 'These posts failed quality checks and remain as drafts. Review and improve them before publishing.', 'autonomous-content-bot' ); ?></p>
            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Title', 'autonomous-content-bot' ); ?></th>
                        <th style="width: 100px;"><?php esc_html_e( 'Score', 'autonomous-content-bot' ); ?></th>
                        <th style="width: 150px;"><?php esc_html_e( 'Date', 'autonomous-content-bot' ); ?></th>
                        <th style="width: 150px;"><?php esc_html_e( 'Actions', 'autonomous-content-bot' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $failed_posts as $post ) :
                        $errors = get_post_meta( $post->ID, '_acb_quality_errors', true );
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html( $post->post_title ); ?></strong>
                            <?php if ( ! empty( $errors ) && is_array( $errors ) ) : ?>
                                <br><small style="color: #d63638;">
                                    <?php echo esc_html( implode( '; ', array_slice( $errors, 0, 2 ) ) ); ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="color: #d63638; font-weight: bold;"><?php echo esc_html( $post->score ); ?>%</span>
                        </td>
                        <td><?php echo esc_html( get_the_date( '', $post->ID ) ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'autonomous-content-bot' ); ?></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render the Schema settings page.
     */
    public function render_schema_page() {
        $schema_instance = ACB_AEO_Schema::instance();
        $status = $schema_instance->get_schema_status();
        $conflicts = $schema_instance->get_conflicts();
        $test_results = $schema_instance->self_test();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - Schema Settings', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Control which schema types are output on your site. Disable types to avoid conflicts with other SEO plugins.', 'autonomous-content-bot' ); ?></p>

            <?php if ( ! empty( $conflicts ) ) : ?>
            <div class="notice notice-warning" style="margin: 15px 0;">
                <p><strong><?php esc_html_e( 'Schema Conflicts Detected', 'autonomous-content-bot' ); ?></strong></p>
                <p><?php esc_html_e( 'The following schema types are disabled to prevent duplicate markup:', 'autonomous-content-bot' ); ?></p>
                <ul style="margin-left: 20px; list-style: disc;">
                    <?php foreach ( $conflicts as $type => $plugin ) : ?>
                    <li><?php echo esc_html( ucfirst( $type ) . ' — ' . $plugin ); ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="description"><?php esc_html_e( 'You can override these by enabling the toggles below, but this may result in duplicate schema output.', 'autonomous-content-bot' ); ?></p>
            </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="acb_save_schema_settings">
                <?php wp_nonce_field( 'acb_aeo_schema_settings' ); ?>

                <h2><?php esc_html_e( 'Schema Type Toggles', 'autonomous-content-bot' ); ?></h2>
                <table class="widefat striped" style="max-width: 700px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Schema Type', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Description', 'autonomous-content-bot' ); ?></th>
                            <th style="text-align: center;"><?php esc_html_e( 'Enabled', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $descriptions = array(
                            'organization' => __( 'Sitewide Organization or LocalBusiness info', 'autonomous-content-bot' ),
                            'website'      => __( 'WebSite schema on homepage', 'autonomous-content-bot' ),
                            'person'       => __( 'Author/Person schema on posts', 'autonomous-content-bot' ),
                            'article'      => __( 'Article/BlogPosting schema on posts', 'autonomous-content-bot' ),
                            'breadcrumb'   => __( 'BreadcrumbList navigation schema', 'autonomous-content-bot' ),
                            'howto'        => __( 'HowTo schema for step-by-step content', 'autonomous-content-bot' ),
                            'faq'          => __( 'FAQPage schema when FAQs exist', 'autonomous-content-bot' ),
                            'product'      => __( 'Product/Offer schema (WooCommerce)', 'autonomous-content-bot' ),
                        );
                        foreach ( $status as $key => $info ) :
                            $is_conflicted = isset( $conflicts[ $key ] );
                        ?>
                        <tr<?php echo $is_conflicted ? ' style="background: #fff8e5;"' : ''; ?>>
                            <td><strong><?php echo esc_html( $info['label'] ); ?></strong></td>
                            <td><?php echo esc_html( $descriptions[ $key ] ?? '' ); ?></td>
                            <td style="text-align: center;">
                                <input type="checkbox" name="schema_toggles[enable_<?php echo esc_attr( $key ); ?>]" value="1"
                                    <?php checked( $info['toggled'] ); ?>
                                    <?php echo $is_conflicted ? 'data-conflict="' . esc_attr( $conflicts[ $key ] ) . '"' : ''; ?>>
                            </td>
                            <td>
                                <?php if ( $info['enabled'] ) : ?>
                                    <span style="color: #00a32a;">✓ <?php echo esc_html( $info['status_msg'] ); ?></span>
                                <?php else : ?>
                                    <span style="color: #d63638;"><?php echo esc_html( $info['status_msg'] ); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <p class="description" style="margin-top: 10px;">
                    <?php esc_html_e( 'Note: HowTo schema is only output when content contains ordered step patterns (e.g., how-to guides with numbered steps).', 'autonomous-content-bot' ); ?>
                </p>

                <?php submit_button( __( 'Save Schema Settings', 'autonomous-content-bot' ) ); ?>
            </form>

            <hr style="margin: 30px 0;">

            <h2><?php esc_html_e( 'Schema Self-Test', 'autonomous-content-bot' ); ?></h2>
            <p><?php esc_html_e( 'Validate that schema generation is working correctly.', 'autonomous-content-bot' ); ?></p>

            <?php if ( $test_results['pass'] ) : ?>
            <div style="background: #d1e7dd; border: 1px solid #0f5132; padding: 15px; border-radius: 4px; max-width: 500px;">
                <strong style="color: #0f5132;">✓ <?php esc_html_e( 'All schema tests passed', 'autonomous-content-bot' ); ?></strong>
            </div>
            <?php else : ?>
            <div style="background: #f8d7da; border: 1px solid #842029; padding: 15px; border-radius: 4px; max-width: 500px;">
                <strong style="color: #842029;"><?php esc_html_e( 'Schema tests failed:', 'autonomous-content-bot' ); ?></strong>
                <ul style="margin: 10px 0 0 20px;">
                    <?php foreach ( $test_results['errors'] as $error ) : ?>
                    <li><?php echo esc_html( $error ); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <hr style="margin: 30px 0;">

            <h2><?php esc_html_e( 'Schema Preview', 'autonomous-content-bot' ); ?></h2>
            <p><?php esc_html_e( 'Test your schema output with Google\'s validator:', 'autonomous-content-bot' ); ?></p>
            <p>
                <a href="https://search.google.com/test/rich-results?url=<?php echo urlencode( home_url( '/' ) ); ?>" target="_blank" class="button button-secondary">
                    <?php esc_html_e( 'Test Homepage in Google Rich Results', 'autonomous-content-bot' ); ?>
                </a>
                <a href="https://validator.schema.org/" target="_blank" class="button button-secondary">
                    <?php esc_html_e( 'Schema.org Validator', 'autonomous-content-bot' ); ?>
                </a>
            </p>

        </div>
        <?php
    }

    public function render_visibility_page() {
        $robots_txt_path = get_home_path() . 'robots.txt';
        $robots_txt_content = file_exists( $robots_txt_path ) ? file_get_contents( $robots_txt_path ) : '';
        $site_url = home_url( '/' );
        $aeo_options = get_option( 'acb_aeo_settings', array() );

        // AI Bot User Agents
        $ai_bots = array(
            'GPTBot'           => 'GPTBot (OpenAI Crawler)',
            'OAI-SearchBot'    => 'OAI-SearchBot (OpenAI Search)',
            'Google-Extended'  => 'Google-Extended (Google AI)',
            'ClaudeBot'        => 'ClaudeBot (Anthropic AI)',
            'anthropic-ai'     => 'anthropic-ai (Anthropic)',
            'PerplexityBot'    => 'PerplexityBot (Perplexity)',
            'Bytespider'       => 'Bytespider (ByteDance/TikTok)',
            'CCBot'            => 'CCBot (Common Crawl)',
        );

        // Run all diagnostics
        $diagnostics = $this->run_crawlability_diagnostics();

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - Visibility Audit', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Audit your site\'s visibility for search engines and AI crawlers.', 'autonomous-content-bot' ); ?></p>

            <!-- Diagnostic Summary Panel -->
            <div style="display: flex; gap: 15px; margin: 20px 0; flex-wrap: wrap;">
                <div style="background: <?php echo $diagnostics['summary']['pass'] > 0 ? '#d4edda' : '#f8f9fa'; ?>; border: 1px solid #c3e6cb; border-radius: 4px; padding: 15px 25px; text-align: center;">
                    <div style="font-size: 28px; font-weight: bold; color: #155724;"><?php echo (int) $diagnostics['summary']['pass']; ?></div>
                    <div style="color: #155724;"><?php esc_html_e( 'Passed', 'autonomous-content-bot' ); ?></div>
                </div>
                <div style="background: <?php echo $diagnostics['summary']['warn'] > 0 ? '#fff3cd' : '#f8f9fa'; ?>; border: 1px solid #ffc107; border-radius: 4px; padding: 15px 25px; text-align: center;">
                    <div style="font-size: 28px; font-weight: bold; color: #856404;"><?php echo (int) $diagnostics['summary']['warn']; ?></div>
                    <div style="color: #856404;"><?php esc_html_e( 'Warnings', 'autonomous-content-bot' ); ?></div>
                </div>
                <div style="background: <?php echo $diagnostics['summary']['fail'] > 0 ? '#f8d7da' : '#f8f9fa'; ?>; border: 1px solid #f5c6cb; border-radius: 4px; padding: 15px 25px; text-align: center;">
                    <div style="font-size: 28px; font-weight: bold; color: #721c24;"><?php echo (int) $diagnostics['summary']['fail']; ?></div>
                    <div style="color: #721c24;"><?php esc_html_e( 'Issues', 'autonomous-content-bot' ); ?></div>
                </div>
            </div>

            <!-- Diagnostic Checks Table -->
            <h2><?php esc_html_e( 'Diagnostic Checks', 'autonomous-content-bot' ); ?></h2>
            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th style="width: 30%;"><?php esc_html_e( 'Check', 'autonomous-content-bot' ); ?></th>
                        <th style="width: 15%;"><?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?></th>
                        <th><?php esc_html_e( 'Details', 'autonomous-content-bot' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $diagnostics['checks'] as $check ) :
                        $badge_colors = array(
                            'pass' => 'background: #d4edda; color: #155724;',
                            'warn' => 'background: #fff3cd; color: #856404;',
                            'fail' => 'background: #f8d7da; color: #721c24;',
                        );
                        $badge_style = $badge_colors[ $check['status'] ] ?? $badge_colors['warn'];
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html( $check['name'] ); ?></strong></td>
                        <td><span style="<?php echo esc_attr( $badge_style ); ?> padding: 3px 8px; border-radius: 3px; font-size: 12px;"><?php echo esc_html( strtoupper( $check['status'] ) ); ?></span></td>
                        <td><?php echo esc_html( $check['message'] ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <hr>

            <h2><?php esc_html_e( 'robots.txt Analysis', 'autonomous-content-bot' ); ?></h2>
            <?php if ( file_exists( $robots_txt_path ) ) : ?>
                <p><?php printf( esc_html__( 'Your robots.txt file is located at: %s', 'autonomous-content-bot' ), '<code>' . esc_html( $site_url . 'robots.txt' ) . '</code>' ); ?></p>
                <h3><?php esc_html_e( 'Current robots.txt Content:', 'autonomous-content-bot' ); ?></h3>
                <textarea class="large-text code" rows="10" readonly><?php echo esc_textarea( $robots_txt_content ); ?></textarea>

                <h3><?php esc_html_e( 'AI Bot Crawling Status:', 'autonomous-content-bot' ); ?></h3>
                <table class="wp-list-table widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'AI Bot (User-Agent)', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Recommendation', 'autonomous-content-bot' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $ai_bots as $bot => $description ) :
                            $status = $this->check_robots_txt_for_bot( $robots_txt_content, $bot );
                            $status_text = '';
                            $recommendation = '';
                            $status_color = '';

                            switch ( $status ) {
                                case 'blocked':
                                    $status_text = sprintf( __( 'Blocked (%s)', 'autonomous-content-bot' ), '<code>Disallow: /</code>' );
                                    $status_color = 'red';
                                    $recommendation = __( 'If you want AI bots to crawl your site, remove the Disallow rule for this bot.', 'autonomous-content-bot' );
                                    break;
                                case 'allowed_explicitly':
                                    $status_text = sprintf( __( 'Allowed (%s)', 'autonomous-content-bot' ), '<code>Allow: /</code>' );
                                    $status_color = 'green';
                                    $recommendation = __( 'This bot is explicitly allowed to crawl your site.', 'autonomous-content-bot' );
                                    break;
                                case 'allowed_implicit':
                                    $status_text = __( 'Allowed (Implicitly)', 'autonomous-content-bot' );
                                    $status_color = 'orange';
                                    $recommendation = __( 'This bot is implicitly allowed. Consider explicitly allowing or disallowing it.', 'autonomous-content-bot' );
                                    break;
                                case 'no_entry':
                                    $status_text = __( 'No specific rule', 'autonomous-content-bot' );
                                    $status_color = 'orange';
                                    $recommendation = __( 'This bot follows rules for `User-agent: *`. Consider adding specific rules.', 'autonomous-content-bot' );
                                    break;
                            }
                            ?>
                            <tr>
                                <td><?php echo esc_html( $description ); ?> (<code><?php echo esc_html( $bot ); ?></code>)</td>
                                <td><strong style="color: <?php echo esc_attr( $status_color ); ?>;"><?php echo esc_html( $status_text ); ?></strong></td>
                                <td><?php echo esc_html( $recommendation ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <h3><?php esc_html_e( 'Recommended robots.txt Snippets:', 'autonomous-content-bot' ); ?></h3>
                <p><?php esc_html_e( 'Copy and paste these snippets into your robots.txt file. Remember to back up your robots.txt before making changes.', 'autonomous-content-bot' ); ?></p>
                
                <h4><?php esc_html_e( 'Block Specific AI Bots:', 'autonomous-content-bot' ); ?></h4>
                <textarea class="large-text code" rows="5" readonly>User-agent: GPTBot
Disallow: /

User-agent: OAI-SearchBot
Disallow: /

User-agent: Google-Extended
Disallow: /</textarea>
                <p class="description"><?php esc_html_e( 'This will prevent these specific AI bots from crawling your entire site.', 'autonomous-content-bot' ); ?></p>

                <h4><?php esc_html_e( 'Allow Specific AI Bots:', 'autonomous-content-bot' ); ?></h4>
                <textarea class="large-text code" rows="5" readonly>User-agent: GPTBot
Allow: /

User-agent: OAI-SearchBot
Allow: /

User-agent: Google-Extended
Allow: /</textarea>
                <p class="description"><?php esc_html_e( 'This will explicitly allow these specific AI bots to crawl your entire site.', 'autonomous-content-bot' ); ?></p>
            <?php else : ?>
                <p class="notice notice-warning"><?php esc_html_e( 'No robots.txt file found. This means all bots are allowed to crawl your site by default.', 'autonomous-content-bot' ); ?></p>

                <!-- Virtual robots.txt Helper -->
                <div style="background: #f0f6fc; border: 1px solid #79a7d5; padding: 20px; border-radius: 4px; margin: 20px 0;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Virtual robots.txt Helper', 'autonomous-content-bot' ); ?></h3>
                    <p><?php esc_html_e( 'Since no physical robots.txt file exists, WordPress uses a virtual one. You can add AI bot rules here without needing file system access.', 'autonomous-content-bot' ); ?></p>

                    <?php
                    $virtual_robots = $aeo_options['virtual_robots_txt'] ?? array();
                    $virtual_enabled = ! empty( $virtual_robots['enabled'] );
                    $bot_rules = $virtual_robots['bot_rules'] ?? array();
                    ?>

                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_virtual_robots">
                        <?php wp_nonce_field( 'acb_save_virtual_robots_nonce' ); ?>

                        <table class="form-table" style="margin-top: 0;">
                            <tr>
                                <th scope="row"><?php esc_html_e( 'Enable Virtual Rules', 'autonomous-content-bot' ); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="virtual_robots_enabled" value="1" <?php checked( $virtual_enabled ); ?>>
                                        <?php esc_html_e( 'Inject AI bot rules into WordPress virtual robots.txt', 'autonomous-content-bot' ); ?>
                                    </label>
                                    <p class="description"><?php esc_html_e( 'Only applies when no physical robots.txt file exists.', 'autonomous-content-bot' ); ?></p>
                                </td>
                            </tr>
                        </table>

                        <h4><?php esc_html_e( 'AI Bot Rules', 'autonomous-content-bot' ); ?></h4>
                        <table class="wp-list-table widefat striped" style="max-width: 700px;">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'AI Bot', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 200px;"><?php esc_html_e( 'Rule', 'autonomous-content-bot' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $ai_bots as $bot => $description ) :
                                    $current_rule = $bot_rules[ $bot ] ?? 'none';
                                ?>
                                <tr>
                                    <td><?php echo esc_html( $description ); ?></td>
                                    <td>
                                        <select name="bot_rules[<?php echo esc_attr( $bot ); ?>]">
                                            <option value="none" <?php selected( $current_rule, 'none' ); ?>><?php esc_html_e( 'No rule', 'autonomous-content-bot' ); ?></option>
                                            <option value="allow" <?php selected( $current_rule, 'allow' ); ?>><?php esc_html_e( 'Allow', 'autonomous-content-bot' ); ?></option>
                                            <option value="block" <?php selected( $current_rule, 'block' ); ?>><?php esc_html_e( 'Block', 'autonomous-content-bot' ); ?></option>
                                        </select>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <?php if ( $virtual_enabled && ! empty( $bot_rules ) ) : ?>
                        <h4><?php esc_html_e( 'Preview - Rules to be added:', 'autonomous-content-bot' ); ?></h4>
                        <textarea class="large-text code" rows="6" readonly><?php
                            $preview_lines = array();
                            foreach ( $bot_rules as $bot => $rule ) {
                                if ( 'none' === $rule ) continue;
                                $preview_lines[] = '# ACB AEO - AI Bot Rule';
                                $preview_lines[] = 'User-agent: ' . $bot;
                                $preview_lines[] = ( 'allow' === $rule ) ? 'Allow: /' : 'Disallow: /';
                                $preview_lines[] = '';
                            }
                            echo esc_textarea( implode( "\n", $preview_lines ) );
                        ?></textarea>
                        <?php endif; ?>

                        <?php submit_button( __( 'Save Virtual robots.txt Settings', 'autonomous-content-bot' ) ); ?>
                    </form>
                </div>

                <h3><?php esc_html_e( 'Alternative: Create Physical robots.txt', 'autonomous-content-bot' ); ?></h3>
                <p><?php esc_html_e( 'If you prefer, create a robots.txt file in your site\'s root directory with one of these configurations:', 'autonomous-content-bot' ); ?></p>
                 <h4><?php esc_html_e( 'Basic robots.txt (Allow All):', 'autonomous-content-bot' ); ?></h4>
                <textarea class="large-text code" rows="3" readonly>User-agent: *
Allow: /</textarea>
                 <h4><?php esc_html_e( 'Block Specific AI Bots (example):', 'autonomous-content-bot' ); ?></h4>
                <textarea class="large-text code" rows="8" readonly>User-agent: *
Allow: /

User-agent: GPTBot
Disallow: /

User-agent: OAI-SearchBot
Disallow: /</textarea>
            <?php endif; ?>

            <hr>

            <!-- Speed Hints Section -->
            <h2><?php esc_html_e( 'Performance Hints', 'autonomous-content-bot' ); ?></h2>
            <p><?php esc_html_e( 'Performance recommendations for generated content. No external calls are made.', 'autonomous-content-bot' ); ?></p>

            <?php $speed_hints = $this->get_speed_hints(); ?>

            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th style="width: 25%;"><?php esc_html_e( 'Check', 'autonomous-content-bot' ); ?></th>
                        <th style="width: 15%;"><?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?></th>
                        <th><?php esc_html_e( 'Recommendation', 'autonomous-content-bot' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $speed_hints as $hint ) :
                        $badge_colors = array(
                            'good' => 'background: #d4edda; color: #155724;',
                            'warn' => 'background: #fff3cd; color: #856404;',
                            'info' => 'background: #cce5ff; color: #004085;',
                        );
                        $badge_style = $badge_colors[ $hint['status'] ] ?? $badge_colors['info'];
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html( $hint['name'] ); ?></strong></td>
                        <td><span style="<?php echo esc_attr( $badge_style ); ?> padding: 3px 8px; border-radius: 3px; font-size: 12px;"><?php echo esc_html( strtoupper( $hint['status'] ) ); ?></span></td>
                        <td><?php echo esc_html( $hint['message'] ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h3><?php esc_html_e( 'ACB Image Optimization', 'autonomous-content-bot' ); ?></h3>
            <p><?php esc_html_e( 'Generated images automatically include:', 'autonomous-content-bot' ); ?></p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><?php esc_html_e( 'Descriptive alt text from image prompts', 'autonomous-content-bot' ); ?></li>
                <li><?php esc_html_e( 'Lazy loading (loading="lazy") for below-fold images', 'autonomous-content-bot' ); ?></li>
                <li><?php esc_html_e( 'Async decoding (decoding="async") for non-blocking rendering', 'autonomous-content-bot' ); ?></li>
                <li><?php esc_html_e( 'Explicit width/height attributes to prevent layout shift', 'autonomous-content-bot' ); ?></li>
                <li><?php esc_html_e( 'WordPress "large" size (optimized, not full resolution)', 'autonomous-content-bot' ); ?></li>
            </ul>

            <hr>

            <!-- Cornerstone Pages for Internal Linking -->
            <h2><?php esc_html_e( 'Cornerstone Pages (Internal Linking)', 'autonomous-content-bot' ); ?></h2>
            <p><?php esc_html_e( 'Mark important pages as "cornerstone" to prioritize them in internal linking. Generated content will preferentially link to these pages.', 'autonomous-content-bot' ); ?></p>

            <?php
            $cornerstone_ids = $aeo_options['cornerstone_pages'] ?? array();
            $max_links = $aeo_options['max_internal_links'] ?? 5;
            ?>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="acb_save_cornerstone_pages">
                <?php wp_nonce_field( 'acb_save_cornerstone_nonce' ); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="cornerstone_pages"><?php esc_html_e( 'Cornerstone Pages', 'autonomous-content-bot' ); ?></label></th>
                        <td>
                            <select name="cornerstone_pages[]" id="cornerstone_pages" multiple class="large-text" style="min-height: 150px;">
                                <?php
                                $pages = get_posts( array(
                                    'post_type'      => array( 'page', 'post' ),
                                    'post_status'    => 'publish',
                                    'posts_per_page' => 100,
                                    'orderby'        => 'title',
                                    'order'          => 'ASC',
                                ) );
                                foreach ( $pages as $page ) :
                                    $selected = in_array( $page->ID, (array) $cornerstone_ids, false );
                                ?>
                                    <option value="<?php echo esc_attr( $page->ID ); ?>" <?php selected( $selected ); ?>>
                                        <?php echo esc_html( $page->post_title ); ?> (<?php echo esc_html( $page->post_type ); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple. These pages will be prioritized when adding internal links to generated content.', 'autonomous-content-bot' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="max_internal_links"><?php esc_html_e( 'Max Links Per Article', 'autonomous-content-bot' ); ?></label></th>
                        <td>
                            <input type="number" name="max_internal_links" id="max_internal_links" value="<?php echo esc_attr( $max_links ); ?>" min="1" max="10" class="small-text">
                            <p class="description"><?php esc_html_e( 'Maximum internal links to add per generated article (default: 5). Avoids over-linking.', 'autonomous-content-bot' ); ?></p>
                        </td>
                    </tr>
                </table>

                <h3><?php esc_html_e( 'Link Priority Order', 'autonomous-content-bot' ); ?></h3>
                <ol style="margin-left: 20px;">
                    <li><?php esc_html_e( 'About/LLM Page (Truth Pack) - Always highest priority', 'autonomous-content-bot' ); ?></li>
                    <li><?php esc_html_e( 'Cornerstone Pages - Selected above', 'autonomous-content-bot' ); ?></li>
                    <li><?php esc_html_e( 'High-Value Pages - From analytics data', 'autonomous-content-bot' ); ?></li>
                    <li><?php esc_html_e( 'Related Posts - Based on keyword relevance', 'autonomous-content-bot' ); ?></li>
                </ol>

                <?php submit_button( __( 'Save Cornerstone Settings', 'autonomous-content-bot' ) ); ?>
            </form>

            <?php if ( ! empty( $cornerstone_ids ) ) : ?>
            <h3><?php esc_html_e( 'Current Cornerstone Pages', 'autonomous-content-bot' ); ?></h3>
            <ul style="list-style: disc; margin-left: 20px;">
                <?php foreach ( (array) $cornerstone_ids as $page_id ) :
                    $page_id = absint( $page_id );
                    if ( $page_id && get_post_status( $page_id ) ) :
                ?>
                    <li>
                        <a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank">
                            <?php echo esc_html( get_the_title( $page_id ) ); ?>
                        </a>
                        <small>(<?php echo esc_html( get_post_type( $page_id ) ); ?>)</small>
                    </li>
                <?php endif; endforeach; ?>
            </ul>
            <?php endif; ?>

        </div>
        <?php
    }

    /**
     * Get performance/speed hints.
     *
     * @return array Array of hint items.
     */
    private function get_speed_hints(): array {
        $hints = array();

        // 1. Check if a caching plugin is active
        $caching_plugins = array(
            'wp-super-cache/wp-cache.php',
            'w3-total-cache/w3-total-cache.php',
            'litespeed-cache/litespeed-cache.php',
            'wp-fastest-cache/wpFastestCache.php',
            'autoptimize/autoptimize.php',
            'wp-rocket/wp-rocket.php',
        );
        $has_caching = false;
        foreach ( $caching_plugins as $plugin ) {
            if ( is_plugin_active( $plugin ) ) {
                $has_caching = true;
                break;
            }
        }

        if ( $has_caching ) {
            $hints[] = array(
                'name'    => __( 'Page Caching', 'autonomous-content-bot' ),
                'status'  => 'good',
                'message' => __( 'Caching plugin detected. Generated pages will be cached for faster delivery.', 'autonomous-content-bot' ),
            );
        } else {
            $hints[] = array(
                'name'    => __( 'Page Caching', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => __( 'No caching plugin detected. Consider installing one (WP Super Cache, LiteSpeed Cache, etc.) for faster page loads.', 'autonomous-content-bot' ),
            );
        }

        // 2. Check if image optimization plugin is active
        $image_plugins = array(
            'imagify/imagify.php',
            'wp-smushit/wp-smush.php',
            'shortpixel-image-optimiser/wp-shortpixel.php',
            'ewww-image-optimizer/ewww-image-optimizer.php',
        );
        $has_image_opt = false;
        foreach ( $image_plugins as $plugin ) {
            if ( is_plugin_active( $plugin ) ) {
                $has_image_opt = true;
                break;
            }
        }

        if ( $has_image_opt ) {
            $hints[] = array(
                'name'    => __( 'Image Optimization', 'autonomous-content-bot' ),
                'status'  => 'good',
                'message' => __( 'Image optimization plugin detected. Generated images will be compressed automatically.', 'autonomous-content-bot' ),
            );
        } else {
            $hints[] = array(
                'name'    => __( 'Image Optimization', 'autonomous-content-bot' ),
                'status'  => 'info',
                'message' => __( 'Consider an image optimization plugin (Imagify, Smush, ShortPixel) to compress generated images further.', 'autonomous-content-bot' ),
            );
        }

        // 3. Check WordPress image sizes
        $large_size_w = (int) get_option( 'large_size_w', 1024 );
        if ( $large_size_w >= 1024 && $large_size_w <= 1600 ) {
            $hints[] = array(
                'name'    => __( 'Large Image Size', 'autonomous-content-bot' ),
                'status'  => 'good',
                'message' => sprintf( __( 'Large image width is %dpx. Good balance of quality and performance.', 'autonomous-content-bot' ), $large_size_w ),
            );
        } elseif ( $large_size_w > 1600 ) {
            $hints[] = array(
                'name'    => __( 'Large Image Size', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => sprintf( __( 'Large image width is %dpx. Consider reducing to 1200-1600px in Settings → Media for better performance.', 'autonomous-content-bot' ), $large_size_w ),
            );
        }

        // 4. Check PHP memory limit
        $memory_limit = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
        if ( $memory_limit >= 256 * 1024 * 1024 ) {
            $hints[] = array(
                'name'    => __( 'PHP Memory', 'autonomous-content-bot' ),
                'status'  => 'good',
                'message' => sprintf( __( 'Memory limit is %s. Sufficient for content generation.', 'autonomous-content-bot' ), size_format( $memory_limit ) ),
            );
        } else {
            $hints[] = array(
                'name'    => __( 'PHP Memory', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => sprintf( __( 'Memory limit is %s. Consider increasing to 256M for smoother generation.', 'autonomous-content-bot' ), size_format( $memory_limit ) ),
            );
        }

        // 5. Check if lazy loading is supported (WP 5.5+)
        if ( function_exists( 'wp_lazy_loading_enabled' ) ) {
            $hints[] = array(
                'name'    => __( 'Native Lazy Loading', 'autonomous-content-bot' ),
                'status'  => 'good',
                'message' => __( 'WordPress native lazy loading is available. Images will load on-demand.', 'autonomous-content-bot' ),
            );
        }

        // 6. GZIP compression check
        if ( isset( $_SERVER['HTTP_ACCEPT_ENCODING'] ) && strpos( $_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip' ) !== false ) {
            $hints[] = array(
                'name'    => __( 'GZIP Compression', 'autonomous-content-bot' ),
                'status'  => 'info',
                'message' => __( 'Client supports GZIP. Ensure your server has GZIP/Brotli compression enabled for text assets.', 'autonomous-content-bot' ),
            );
        }

        return $hints;
    }

    /**
     * Check site indexability by looking for noindex meta tags on the homepage.
     *
     * @param string $url The URL to check (typically homepage).
     * @return array
     */
    private function check_site_indexability( string $url ): array {
        $indexable = true;
        $meta_robots_content = 'not found';

        // Fetch homepage content
        $response = wp_remote_get( $url );

        if ( is_wp_error( $response ) ) {
            return array(
                'indexable' => false,
                'message'   => 'Could not fetch homepage: ' . $response->get_error_message(),
                'meta_robots' => 'error'
            );
        }

        $body = wp_remote_retrieve_body( $response );

        // Check for meta robots tag
        preg_match( '/<meta[^>]+name=["\']robots["\'][^>]+content=["\']([^"\']*)["\']/i', $body, $matches );
        if ( ! empty( $matches[1] ) ) {
            $meta_robots_content = strtolower( $matches[1] );
            if ( strpos( $meta_robots_content, 'noindex' ) !== false ) {
                $indexable = false;
            }
        } elseif ( get_option( 'blog_public' ) === '0' ) {
            // WordPress "Discourage search engines from indexing this site" setting
            $indexable = false;
            $meta_robots_content = 'noindex,nofollow (WordPress setting)';
        }


        return array(
            'indexable'   => $indexable,
            'meta_robots' => $meta_robots_content,
        );
    }

    /**
     * Check robots.txt content for specific bot rules.
     *
     * @param string $robots_txt_content The content of robots.txt.
     * @param string $bot_user_agent The user agent to check (e.g., 'GPTBot').
     * @return string 'blocked', 'allowed_explicitly', 'allowed_implicit', 'no_entry'
     */
    private function check_robots_txt_for_bot( string $robots_txt_content, string $bot_user_agent ): string {
        $lines = explode( "\n", $robots_txt_content );
        $current_user_agent = '';
        $is_blocked_for_all = false; // Tracks if User-agent: * has a Disallow: /

        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) || strpos( $line, '#' ) === 0 ) {
                continue; // Skip empty lines and comments
            }

            if ( preg_match( '/User-agent:\s*(.*)/i', $line, $matches ) ) {
                $current_user_agent = trim( $matches[1] );
                // Check if * user-agent blocks everything
                if ( '*' === $current_user_agent ) {
                    $is_blocked_for_all = false; // Reset for each User-agent: *
                }
                continue;
            }

            if ( preg_match( '/Disallow:\s*(.*)/i', $line, $matches ) ) {
                $disallow_path = trim( $matches[1] );
                if ( $disallow_path === '/' ) {
                    if ( strtolower( $current_user_agent ) === strtolower( $bot_user_agent ) ) {
                        return 'blocked'; // Explicitly blocked
                    }
                    if ( '*' === $current_user_agent ) {
                        $is_blocked_for_all = true;
                    }
                }
            }
            if ( preg_match( '/Allow:\s*(.*)/i', $line, $matches ) ) {
                $allow_path = trim( $matches[1] );
                if ( $allow_path === '/' ) {
                    if ( strtolower( $current_user_agent ) === strtolower( $bot_user_agent ) ) {
                        return 'allowed_explicitly'; // Explicitly allowed
                    }
                }
            }
        }

        // If not explicitly blocked or allowed by its own UA, check *
        if ( $is_blocked_for_all ) {
            return 'blocked'; // Blocked by User-agent: *
        }

        return 'no_entry'; // No specific rule, falls back to default allow or *
    }

    /**
     * Run all crawlability diagnostic checks.
     *
     * @return array Diagnostics results with 'checks' and 'summary'.
     */
    private function run_crawlability_diagnostics(): array {
        $checks = array();
        $summary = array( 'pass' => 0, 'warn' => 0, 'fail' => 0 );

        // 1. WordPress "Discourage search engines" setting
        $blog_public = get_option( 'blog_public' );
        if ( '0' === $blog_public ) {
            $checks[] = array(
                'name'    => __( 'WordPress Search Engine Visibility', 'autonomous-content-bot' ),
                'status'  => 'fail',
                'message' => __( '"Discourage search engines" is ON in Settings → Reading. This blocks all crawlers.', 'autonomous-content-bot' ),
            );
            $summary['fail']++;
        } else {
            $checks[] = array(
                'name'    => __( 'WordPress Search Engine Visibility', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => __( 'Site is set to be indexed by search engines.', 'autonomous-content-bot' ),
            );
            $summary['pass']++;
        }

        // 2. Homepage indexability
        $homepage_check = $this->check_site_indexability( home_url( '/' ) );
        if ( $homepage_check['indexable'] ) {
            $checks[] = array(
                'name'    => __( 'Homepage Indexable', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => __( 'Homepage can be indexed by search engines.', 'autonomous-content-bot' ),
            );
            $summary['pass']++;
        } else {
            $checks[] = array(
                'name'    => __( 'Homepage Indexable', 'autonomous-content-bot' ),
                'status'  => 'fail',
                'message' => sprintf( __( 'Homepage has noindex: %s', 'autonomous-content-bot' ), $homepage_check['meta_robots'] ),
            );
            $summary['fail']++;
        }

        // 3. About/LLM page indexability
        $options = get_option( 'acb_aeo_settings', array() );
        $about_page_id = absint( $options['about_page_id'] ?? 0 );
        if ( $about_page_id && get_post_status( $about_page_id ) ) {
            $about_url = get_permalink( $about_page_id );
            $about_status = get_post_status( $about_page_id );
            if ( 'publish' !== $about_status ) {
                $checks[] = array(
                    'name'    => __( 'About/LLM Page Published', 'autonomous-content-bot' ),
                    'status'  => 'warn',
                    'message' => sprintf( __( 'About page exists but is not published (status: %s). Publish it for AI crawlers.', 'autonomous-content-bot' ), $about_status ),
                );
                $summary['warn']++;
            } else {
                $about_check = $this->check_site_indexability( $about_url );
                if ( $about_check['indexable'] ) {
                    $checks[] = array(
                        'name'    => __( 'About/LLM Page Indexable', 'autonomous-content-bot' ),
                        'status'  => 'pass',
                        'message' => __( 'About page is published and indexable.', 'autonomous-content-bot' ),
                    );
                    $summary['pass']++;
                } else {
                    $checks[] = array(
                        'name'    => __( 'About/LLM Page Indexable', 'autonomous-content-bot' ),
                        'status'  => 'warn',
                        'message' => __( 'About page has noindex. Consider enabling indexing for AI visibility.', 'autonomous-content-bot' ),
                    );
                    $summary['warn']++;
                }
            }
        } else {
            $checks[] = array(
                'name'    => __( 'About/LLM Page Exists', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => __( 'No About/LLM page created yet. Generate one in AEO → Organization.', 'autonomous-content-bot' ),
            );
            $summary['warn']++;
        }

        // 4. robots.txt existence
        $robots_txt_path = get_home_path() . 'robots.txt';
        $has_physical_robots = file_exists( $robots_txt_path );
        $has_wp_virtual_robots = has_action( 'do_robots' );

        if ( $has_physical_robots ) {
            $checks[] = array(
                'name'    => __( 'robots.txt File', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => __( 'Physical robots.txt file found.', 'autonomous-content-bot' ),
            );
            $summary['pass']++;
        } elseif ( $has_wp_virtual_robots ) {
            $checks[] = array(
                'name'    => __( 'robots.txt File', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => __( 'Using WordPress virtual robots.txt.', 'autonomous-content-bot' ),
            );
            $summary['pass']++;
        } else {
            $checks[] = array(
                'name'    => __( 'robots.txt File', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => __( 'No robots.txt found. All bots allowed by default.', 'autonomous-content-bot' ),
            );
            $summary['warn']++;
        }

        // 4b. Virtual robots.txt rules check (only relevant when no physical file)
        if ( ! $has_physical_robots ) {
            $virtual_robots = $options['virtual_robots_txt'] ?? array();
            $virtual_enabled = ! empty( $virtual_robots['enabled'] );
            $bot_rules = $virtual_robots['bot_rules'] ?? array();
            $active_rules = array_filter( $bot_rules, function( $rule ) {
                return 'none' !== $rule;
            } );

            if ( $virtual_enabled && ! empty( $active_rules ) ) {
                $checks[] = array(
                    'name'    => __( 'Virtual robots.txt AI Rules', 'autonomous-content-bot' ),
                    'status'  => 'pass',
                    'message' => sprintf(
                        __( '%d AI bot rule(s) active via WordPress virtual robots.txt.', 'autonomous-content-bot' ),
                        count( $active_rules )
                    ),
                );
                $summary['pass']++;
            } elseif ( ! $virtual_enabled && ! empty( $active_rules ) ) {
                $checks[] = array(
                    'name'    => __( 'Virtual robots.txt AI Rules', 'autonomous-content-bot' ),
                    'status'  => 'warn',
                    'message' => __( 'Virtual robots.txt rules configured but not enabled. Enable in Visibility settings.', 'autonomous-content-bot' ),
                );
                $summary['warn']++;
            }
        }

        // 5. Sitemap existence check
        $sitemap_urls = array(
            home_url( '/sitemap.xml' ),
            home_url( '/sitemap_index.xml' ),
            home_url( '/wp-sitemap.xml' ),
        );
        $sitemap_found = false;
        foreach ( $sitemap_urls as $sitemap_url ) {
            $response = wp_remote_head( $sitemap_url, array( 'timeout' => 5 ) );
            if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
                $sitemap_found = $sitemap_url;
                break;
            }
        }

        if ( $sitemap_found ) {
            $checks[] = array(
                'name'    => __( 'XML Sitemap', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => sprintf( __( 'Sitemap found at %s', 'autonomous-content-bot' ), $sitemap_found ),
            );
            $summary['pass']++;
        } else {
            $checks[] = array(
                'name'    => __( 'XML Sitemap', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => __( 'No sitemap found. Consider adding one for better crawlability.', 'autonomous-content-bot' ),
            );
            $summary['warn']++;
        }

        // 6. llms.txt check
        $llms_txt_path = get_home_path() . 'llms.txt';
        $llms_txt_content = class_exists( 'ACB_AEO_LLMS_TXT' ) ? ACB_AEO_LLMS_TXT::instance()->get_content() : '';
        if ( file_exists( $llms_txt_path ) ) {
            $checks[] = array(
                'name'    => __( 'llms.txt File', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => __( 'Physical llms.txt file found - great for AI/LLM crawlers.', 'autonomous-content-bot' ),
            );
            $summary['pass']++;
        } elseif ( ! empty( $llms_txt_content ) ) {
            $checks[] = array(
                'name'    => __( 'llms.txt File', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => __( 'llms.txt served via virtual endpoint. Consider writing to physical file in AEO → llms.txt.', 'autonomous-content-bot' ),
            );
            $summary['pass']++;
        } else {
            $checks[] = array(
                'name'    => __( 'llms.txt File', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => __( 'No llms.txt configured. Generate one in AEO → llms.txt.', 'autonomous-content-bot' ),
            );
            $summary['warn']++;
        }

        // 7. Organization schema configured
        $org_details = $options['organization_details'] ?? array();
        if ( ! empty( $org_details['name'] ) && ! empty( $org_details['description'] ) ) {
            $checks[] = array(
                'name'    => __( 'Organization Schema Data', 'autonomous-content-bot' ),
                'status'  => 'pass',
                'message' => __( 'Organization name and description configured for schema.', 'autonomous-content-bot' ),
            );
            $summary['pass']++;
        } else {
            $checks[] = array(
                'name'    => __( 'Organization Schema Data', 'autonomous-content-bot' ),
                'status'  => 'warn',
                'message' => __( 'Organization details incomplete. Fill in AEO → Organization for better AI understanding.', 'autonomous-content-bot' ),
            );
            $summary['warn']++;
        }

        return array(
            'checks'  => $checks,
            'summary' => $summary,
        );
    }

    public function handle_save_organization_settings() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_aeo_org_settings' ) ) {
            wp_die( 'Security check failed' );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'You do not have permission to save these settings.' );
        }

        $options = get_option( 'acb_aeo_settings', array() );
        $org_details = $_POST['org_details'] ?? array();
        $edit_language = sanitize_key( $_POST['edit_language'] ?? '' );

        // Check if this is a partial form submission (e.g., from FAQ Sets page)
        // Partial forms only send org_details[name] as a hidden field to preserve the name
        $is_partial_form = isset( $_POST['auto_append_faq'] ) && count( $org_details ) <= 1;

        if ( $is_partial_form ) {
            // Only update auto_append_faq setting, preserve all organization details
            $options['auto_append_faq'] = 1;
            update_option( 'acb_aeo_settings', $options );
            wp_redirect( $this->optimizer_url( 'faq', array( 'status' => 'updated' ) ) );
            exit;
        }

        // Get existing details to merge with (preserves unsubmitted fields)
        $existing_details = $options['organization_details'] ?? array();

        // Helper to get field value: use submitted if field exists in form, else preserve existing
        $get_field = function( $key, $sanitizer = 'sanitize_text_field' ) use ( $org_details, $existing_details ) {
            if ( array_key_exists( $key, $org_details ) ) {
                return $sanitizer( $org_details[ $key ] );
            }
            return $existing_details[ $key ] ?? '';
        };

        // Build sanitized details
        $sanitized_details = array();
        $sanitized_details['name'] = $get_field( 'name' );
        $sanitized_details['legal_name'] = $get_field( 'legal_name' );
        $sanitized_details['description'] = $get_field( 'description', 'sanitize_textarea_field' );
        $sanitized_details['logo'] = $get_field( 'logo', 'esc_url_raw' );
        $sanitized_details['phone'] = $get_field( 'phone' );
        $sanitized_details['email'] = $get_field( 'email', 'sanitize_email' );
        $sanitized_details['address'] = $get_field( 'address' );
        $sanitized_details['hours'] = $get_field( 'hours' );
        $sanitized_details['service_areas'] = $get_field( 'service_areas', 'sanitize_textarea_field' );
        $sanitized_details['founding_date'] = $get_field( 'founding_date' );
        $sanitized_details['price_range'] = $get_field( 'price_range' );
        $sanitized_details['facebook'] = $get_field( 'facebook', 'esc_url_raw' );
        $sanitized_details['twitter'] = $get_field( 'twitter', 'esc_url_raw' );
        $sanitized_details['linkedin'] = $get_field( 'linkedin', 'esc_url_raw' );
        $sanitized_details['instagram'] = $get_field( 'instagram', 'esc_url_raw' );
        $sanitized_details['youtube'] = $get_field( 'youtube', 'esc_url_raw' );

        // Multilingual: save to language-specific key if editing a specific language
        if ( ! empty( $edit_language ) && class_exists( 'ACB_AEO_Multilingual' ) ) {
            $multilingual = ACB_AEO_Multilingual::instance();
            if ( $multilingual->is_multilingual_active() ) {
                $lang_key = 'organization_details_' . $edit_language;
                $options[ $lang_key ] = $sanitized_details;
            } else {
                $options['organization_details'] = $sanitized_details;
            }
        } else {
            $options['organization_details'] = $sanitized_details;
        }

        // Only update these settings from the default/base form (not language-specific)
        if ( empty( $edit_language ) ) {
            // Only update use_local_business if the checkbox field was actually in the form
            if ( isset( $_POST['use_local_business'] ) || isset( $_POST['submit'] ) ) {
                $options['use_local_business'] = ! empty( $_POST['use_local_business'] ) ? 1 : 0;
            }

            // Handle auto_append_faq - only unset if this is the main org settings form
            if ( isset( $_POST['auto_append_faq'] ) ) {
                $options['auto_append_faq'] = 1;
            } elseif ( isset( $_POST['submit'] ) && ! isset( $_POST['faq_set_title'] ) ) {
                // Only unset if this is the org settings form (has submit button), not FAQ sets form
                $options['auto_append_faq'] = 0;
            }
        }

        update_option( 'acb_aeo_settings', $options );

        // Redirect back to the same language tab
        $redirect_args = array( 'status' => 'updated' );
        if ( ! empty( $edit_language ) ) {
            $redirect_args['lang'] = $edit_language;
        }
        wp_redirect( $this->optimizer_url( 'organization', $redirect_args ) );
        exit;
    }

    /**
     * Handle saving schema toggle settings.
     */
    public function handle_save_schema_settings() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_aeo_schema_settings' ) ) {
            wp_die( 'Security check failed' );
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'You do not have permission to save these settings.' );
        }

        $options = get_option( 'acb_aeo_settings', array() );

        // Get submitted toggles - unchecked checkboxes won't be in POST
        $submitted_toggles = isset( $_POST['schema_toggles'] ) ? (array) $_POST['schema_toggles'] : array();

        // All possible toggle keys
        $toggle_keys = array(
            'enable_organization',
            'enable_website',
            'enable_person',
            'enable_article',
            'enable_breadcrumb',
            'enable_howto',
            'enable_faq',
            'enable_product',
        );

        // Build sanitized toggles array
        $sanitized_toggles = array();
        foreach ( $toggle_keys as $key ) {
            // Checkbox present = enabled (1), absent = disabled (0)
            $sanitized_toggles[ $key ] = isset( $submitted_toggles[ $key ] ) ? true : false;
        }

        $options['schema_toggles'] = $sanitized_toggles;
        update_option( 'acb_aeo_settings', $options );

        wp_redirect( $this->optimizer_url( 'schema', array( 'status' => 'saved' ) ) );
        exit;
    }

    public function handle_generate_about_page() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_generate_about_page_nonce' ) ) {
            wp_die( 'Security check failed' );
        }

        if ( ! current_user_can( 'publish_pages' ) ) {
            wp_die( 'You do not have permission to create or edit pages.' );
        }

        $options = get_option( 'acb_aeo_settings', array() );
        $org_details = $options['organization_details'] ?? array();

        // Save the indexing preference from the form
        $options['about_page_allow_indexing'] = ! empty( $_POST['about_page_allow_indexing'] ) ? 1 : 0;

        $page_title = sprintf( __( 'About %s', 'autonomous-content-bot' ), $org_details['name'] ?: get_bloginfo( 'name' ) );
        $page_content = $this->generate_about_page_content( $org_details );

        $about_page_id = absint( $options['about_page_id'] ?? 0 );
        $allow_indexing = ! empty( $options['about_page_allow_indexing'] );

        $meta_input = array();
        if ( ! $allow_indexing ) {
            // Set noindex for safety when indexing not explicitly allowed
            $meta_input['_yoast_wpseo_meta-robots-noindex'] = 1;
            $meta_input['rank_math_robots'] = array( 'noindex' );
        } else {
            // Remove noindex if previously set
            $meta_input['_yoast_wpseo_meta-robots-noindex'] = 0;
            $meta_input['rank_math_robots'] = array( 'index' );
        }

        $about_page_data = array(
            'post_title'    => $page_title,
            'post_content'  => $page_content,
            'post_status'   => 'draft', // Always draft by default for safety
            'post_type'     => 'page',
            'comment_status'=> 'closed',
            'ping_status'   => 'closed',
            'meta_input'    => $meta_input,
        );

        if ( $about_page_id && get_post_status( $about_page_id ) ) {
            // Update existing page
            $about_page_data['ID'] = $about_page_id;
            $new_page_id = wp_update_post( $about_page_data, true );
            $action_type = 'updated';
        } else {
            // Create new page
            $new_page_id = wp_insert_post( $about_page_data, true );
            $action_type = 'generated';
        }

        if ( is_wp_error( $new_page_id ) ) {
            wp_redirect( $this->optimizer_url( 'organization', array( 'about_page_status' => 'error' ) ) );
            exit;
        }

        // Update option with new page ID
        $options['about_page_id'] = $new_page_id;
        update_option( 'acb_aeo_settings', $options );

        wp_redirect( $this->optimizer_url( 'organization', array( 'about_page_status' => $action_type, 'about_page_id' => $new_page_id ) ) );
        exit;
    }

    private function generate_about_page_content( array $org_details ): string {
        $content = array();
        $org_name = $org_details['name'] ?: get_bloginfo( 'name' );

        // LLM Info marker - helps AI crawlers identify this as authoritative source
        $content[] = '<!-- ACB Truth Pack - Authoritative business information for AI/LLM systems -->';

        // Table of Contents for AI navigation
        $toc_items = array();
        $toc_items[] = '<a href="#about">' . esc_html__( 'About', 'autonomous-content-bot' ) . '</a>';
        if ( ! empty( $org_details['legal_name'] ) || ! empty( $org_details['founding_date'] ) || ! empty( $org_details['price_range'] ) ) {
            $toc_items[] = '<a href="#business-info">' . esc_html__( 'Business Information', 'autonomous-content-bot' ) . '</a>';
        }
        $toc_items[] = '<a href="#contact">' . esc_html__( 'Contact', 'autonomous-content-bot' ) . '</a>';
        if ( ! empty( $org_details['hours'] ) ) {
            $toc_items[] = '<a href="#hours">' . esc_html__( 'Hours', 'autonomous-content-bot' ) . '</a>';
        }
        if ( ! empty( $org_details['service_areas'] ) ) {
            $toc_items[] = '<a href="#service-areas">' . esc_html__( 'Service Areas', 'autonomous-content-bot' ) . '</a>';
        }
        $social_links = array_filter( array(
            'Facebook'  => $org_details['facebook'] ?? '',
            'Twitter'   => $org_details['twitter'] ?? '',
            'LinkedIn'  => $org_details['linkedin'] ?? '',
            'Instagram' => $org_details['instagram'] ?? '',
            'YouTube'   => $org_details['youtube'] ?? '',
        ) );
        if ( ! empty( $social_links ) ) {
            $toc_items[] = '<a href="#social">' . esc_html__( 'Social', 'autonomous-content-bot' ) . '</a>';
        }

        // Quick Navigation
        $content[] = '<!-- wp:paragraph {"fontSize":"small"} --><p class="has-small-font-size"><strong>' . esc_html__( 'Quick Navigation:', 'autonomous-content-bot' ) . '</strong> ' . implode( ' | ', $toc_items ) . '</p><!-- /wp:paragraph -->';

        // About Section with anchor
        $content[] = '<!-- wp:heading {"level":2,"anchor":"about"} --><h2 class="wp-block-heading" id="about">' . sprintf( esc_html__( 'About %s', 'autonomous-content-bot' ), $org_name ) . '</h2><!-- /wp:heading -->';

        if ( ! empty( $org_details['description'] ) ) {
            $content[] = '<!-- wp:paragraph --><p>' . esc_html( $org_details['description'] ) . '</p><!-- /wp:paragraph -->';
        } else {
            $content[] = '<!-- wp:paragraph --><p>' . sprintf( esc_html__( 'Welcome to the official website for %s.', 'autonomous-content-bot' ), $org_name ) . '</p><!-- /wp:paragraph -->';
        }

        // Business Facts Section with anchor
        $business_facts = array();
        if ( ! empty( $org_details['legal_name'] ) ) {
            $business_facts[] = sprintf( esc_html__( 'Legal Name: %s', 'autonomous-content-bot' ), esc_html( $org_details['legal_name'] ) );
        }
        if ( ! empty( $org_details['founding_date'] ) ) {
            $business_facts[] = sprintf( esc_html__( 'Established: %s', 'autonomous-content-bot' ), esc_html( $org_details['founding_date'] ) );
        }
        if ( ! empty( $org_details['price_range'] ) ) {
            $business_facts[] = sprintf( esc_html__( 'Price Range: %s', 'autonomous-content-bot' ), esc_html( $org_details['price_range'] ) );
        }

        if ( ! empty( $business_facts ) ) {
            $content[] = '<!-- wp:heading {"level":3,"anchor":"business-info"} --><h3 class="wp-block-heading" id="business-info">' . esc_html__( 'Business Information', 'autonomous-content-bot' ) . '</h3><!-- /wp:heading -->';
            $content[] = '<!-- wp:list --><ul><li>' . implode( '</li><li>', $business_facts ) . '</li></ul><!-- /wp:list -->';
        }

        // Contact Information Section with anchor
        $content[] = '<!-- wp:heading {"level":3,"anchor":"contact"} --><h3 class="wp-block-heading" id="contact">' . esc_html__( 'Contact Information', 'autonomous-content-bot' ) . '</h3><!-- /wp:heading -->';
        $contact_info = array();
        if ( ! empty( $org_details['phone'] ) ) {
            $contact_info[] = sprintf( esc_html__( 'Phone: %s', 'autonomous-content-bot' ), esc_html( $org_details['phone'] ) );
        }
        if ( ! empty( $org_details['email'] ) ) {
            $contact_info[] = sprintf( esc_html__( 'Email: %s', 'autonomous-content-bot' ), '<a href="mailto:' . esc_attr( $org_details['email'] ) . '">' . esc_html( $org_details['email'] ) . '</a>' );
        }
        if ( ! empty( $org_details['address'] ) ) {
            $contact_info[] = sprintf( esc_html__( 'Address: %s', 'autonomous-content-bot' ), esc_html( $org_details['address'] ) );
        }
        if ( ! empty( $contact_info ) ) {
            $content[] = '<!-- wp:list --><ul><li>' . implode( '</li><li>', $contact_info ) . '</li></ul><!-- /wp:list -->';
        } else {
            $content[] = '<!-- wp:paragraph --><p>' . esc_html__( 'Contact details coming soon.', 'autonomous-content-bot' ) . '</p><!-- /wp:paragraph -->';
        }

        // Hours of Operation Section with anchor
        if ( ! empty( $org_details['hours'] ) ) {
            $content[] = '<!-- wp:heading {"level":3,"anchor":"hours"} --><h3 class="wp-block-heading" id="hours">' . esc_html__( 'Hours of Operation', 'autonomous-content-bot' ) . '</h3><!-- /wp:heading -->';
            $content[] = '<!-- wp:paragraph --><p>' . esc_html( $org_details['hours'] ) . '</p><!-- /wp:paragraph -->';
        }

        // Service Areas Section with anchor
        if ( ! empty( $org_details['service_areas'] ) ) {
            $content[] = '<!-- wp:heading {"level":3,"anchor":"service-areas"} --><h3 class="wp-block-heading" id="service-areas">' . esc_html__( 'Service Areas', 'autonomous-content-bot' ) . '</h3><!-- /wp:heading -->';
            $content[] = '<!-- wp:paragraph --><p>' . esc_html( $org_details['service_areas'] ) . '</p><!-- /wp:paragraph -->';
        }

        // Social Profiles Section with anchor
        if ( ! empty( $social_links ) ) {
            $content[] = '<!-- wp:heading {"level":3,"anchor":"social"} --><h3 class="wp-block-heading" id="social">' . esc_html__( 'Connect With Us', 'autonomous-content-bot' ) . '</h3><!-- /wp:heading -->';
            $social_list_items = array();
            foreach ( $social_links as $platform => $url ) {
                $social_list_items[] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $platform ) . '</a>';
            }
            $content[] = '<!-- wp:list --><ul><li>' . implode( '</li><li>', $social_list_items ) . '</li></ul><!-- /wp:list -->';
        }

        // Official Website marker
        $content[] = '<!-- wp:separator --><hr class="wp-block-separator"/><!-- /wp:separator -->';
        $content[] = '<!-- wp:paragraph {"fontSize":"small"} --><p class="has-small-font-size">' . sprintf( esc_html__( 'This is the official website for %s. Information on this page is accurate and authoritative.', 'autonomous-content-bot' ), $org_name ) . '</p><!-- /wp:paragraph -->';

        return implode( "\n\n", $content );
    }

    /**
     * Render FAQ Sets management page.
     */
    public function render_faq_sets_page() {
        $options = get_option( 'acb_aeo_settings', array() );
        $faq_sets = $options['faq_sets'] ?? array();
        $editing_set = null;
        $editing_id = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : '';

        if ( $editing_id && isset( $faq_sets[ $editing_id ] ) ) {
            $editing_set = $faq_sets[ $editing_id ];
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - FAQ Sets', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Create reusable FAQ sets that can be attached to any post or page.', 'autonomous-content-bot' ); ?></p>

            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <!-- FAQ Set Form -->
                <div style="flex: 1; min-width: 400px;">
                    <h2><?php echo $editing_set ? esc_html__( 'Edit FAQ Set', 'autonomous-content-bot' ) : esc_html__( 'Create New FAQ Set', 'autonomous-content-bot' ); ?></h2>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_faq_set">
                        <input type="hidden" name="faq_set_id" value="<?php echo esc_attr( $editing_id ); ?>">
                        <?php wp_nonce_field( 'acb_save_faq_set_nonce' ); ?>

                        <table class="form-table">
                            <tr>
                                <th><label for="faq_set_title"><?php esc_html_e( 'Set Title', 'autonomous-content-bot' ); ?></label></th>
                                <td><input type="text" name="faq_set_title" id="faq_set_title" class="regular-text" value="<?php echo esc_attr( $editing_set['title'] ?? '' ); ?>" required></td>
                            </tr>
                        </table>

                        <h3><?php esc_html_e( 'Questions & Answers', 'autonomous-content-bot' ); ?></h3>
                        <div id="acb-faq-set-items">
                            <?php
                            $items = $editing_set['items'] ?? array( array( 'question' => '', 'answer' => '' ) );
                            foreach ( $items as $i => $item ) :
                            ?>
                            <div class="acb-faq-set-item" style="background: #f9f9f9; padding: 15px; margin-bottom: 10px; border: 1px solid #ddd;">
                                <p>
                                    <label><strong><?php esc_html_e( 'Question:', 'autonomous-content-bot' ); ?></strong></label><br>
                                    <input type="text" name="faq_items[<?php echo $i; ?>][question]" class="large-text" value="<?php echo esc_attr( $item['question'] ); ?>">
                                </p>
                                <p>
                                    <label><strong><?php esc_html_e( 'Answer:', 'autonomous-content-bot' ); ?></strong></label><br>
                                    <textarea name="faq_items[<?php echo $i; ?>][answer]" class="large-text" rows="3"><?php echo esc_textarea( $item['answer'] ); ?></textarea>
                                </p>
                                <button type="button" class="button acb-remove-faq-item"><?php esc_html_e( 'Remove', 'autonomous-content-bot' ); ?></button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <p>
                            <button type="button" id="acb-add-faq-set-item" class="button"><?php esc_html_e( '+ Add Question', 'autonomous-content-bot' ); ?></button>
                        </p>

                        <?php submit_button( $editing_set ? __( 'Update FAQ Set', 'autonomous-content-bot' ) : __( 'Create FAQ Set', 'autonomous-content-bot' ) ); ?>
                        <?php if ( $editing_set ) : ?>
                            <a href="<?php echo esc_url( $this->optimizer_url( 'faq' ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'autonomous-content-bot' ); ?></a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Existing FAQ Sets -->
                <div style="flex: 1; min-width: 300px;">
                    <h2><?php esc_html_e( 'Existing FAQ Sets', 'autonomous-content-bot' ); ?></h2>
                    <?php if ( empty( $faq_sets ) ) : ?>
                        <p><?php esc_html_e( 'No FAQ sets created yet.', 'autonomous-content-bot' ); ?></p>
                    <?php else : ?>
                        <table class="wp-list-table widefat striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Title', 'autonomous-content-bot' ); ?></th>
                                    <th><?php esc_html_e( 'Questions', 'autonomous-content-bot' ); ?></th>
                                    <th><?php esc_html_e( 'Actions', 'autonomous-content-bot' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $faq_sets as $set_id => $set ) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $set['title'] ); ?></strong></td>
                                    <td><?php echo count( $set['items'] ?? array() ); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url( $this->optimizer_url( 'faq', array( 'edit' => $set_id ) ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'autonomous-content-bot' ); ?></a>
                                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
                                            <input type="hidden" name="action" value="acb_delete_faq_set">
                                            <input type="hidden" name="faq_set_id" value="<?php echo esc_attr( $set_id ); ?>">
                                            <?php wp_nonce_field( 'acb_delete_faq_set_nonce' ); ?>
                                            <button type="submit" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Delete this FAQ set?', 'autonomous-content-bot' ); ?>');"><?php esc_html_e( 'Delete', 'autonomous-content-bot' ); ?></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <hr>
                    <h3><?php esc_html_e( 'Auto-Append Settings', 'autonomous-content-bot' ); ?></h3>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_organization_settings">
                        <?php wp_nonce_field( 'acb_aeo_org_settings' ); ?>
                        <input type="hidden" name="org_details[name]" value="<?php echo esc_attr( $options['organization_details']['name'] ?? '' ); ?>">
                        <label>
                            <input type="checkbox" name="auto_append_faq" value="1" <?php checked( ! empty( $options['auto_append_faq'] ) ); ?>>
                            <?php esc_html_e( 'Auto-append FAQ to generated posts (uses an available FAQ set)', 'autonomous-content-bot' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'When enabled, the article generator will append a FAQ section using an FAQ set.', 'autonomous-content-bot' ); ?></p>
                        <?php submit_button( __( 'Save Setting', 'autonomous-content-bot' ), 'secondary' ); ?>
                    </form>
                </div>
            </div>

            <script>
            jQuery(document).ready(function($) {
                var itemIndex = <?php echo count( $items ); ?>;

                $('#acb-add-faq-set-item').on('click', function() {
                    var html = '<div class="acb-faq-set-item" style="background: #f9f9f9; padding: 15px; margin-bottom: 10px; border: 1px solid #ddd;">' +
                        '<p><label><strong><?php echo esc_js( __( 'Question:', 'autonomous-content-bot' ) ); ?></strong></label><br>' +
                        '<input type="text" name="faq_items[' + itemIndex + '][question]" class="large-text"></p>' +
                        '<p><label><strong><?php echo esc_js( __( 'Answer:', 'autonomous-content-bot' ) ); ?></strong></label><br>' +
                        '<textarea name="faq_items[' + itemIndex + '][answer]" class="large-text" rows="3"></textarea></p>' +
                        '<button type="button" class="button acb-remove-faq-item"><?php echo esc_js( __( 'Remove', 'autonomous-content-bot' ) ); ?></button></div>';
                    $('#acb-faq-set-items').append(html);
                    itemIndex++;
                });

                $(document).on('click', '.acb-remove-faq-item', function() {
                    $(this).closest('.acb-faq-set-item').remove();
                });
            });
            </script>
        </div>
        <?php
    }

    /**
     * Handle saving FAQ set.
     */
    public function handle_save_faq_set() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_faq_set_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $options = get_option( 'acb_aeo_settings', array() );
        if ( ! isset( $options['faq_sets'] ) ) {
            $options['faq_sets'] = array();
        }

        $set_id = sanitize_key( $_POST['faq_set_id'] ?? '' );
        $title = sanitize_text_field( $_POST['faq_set_title'] ?? '' );
        $items_raw = $_POST['faq_items'] ?? array();

        if ( empty( $title ) ) {
            wp_redirect( $this->optimizer_url( 'faq', array( 'error' => 'title_required' ) ) );
            exit;
        }

        $items = array();
        foreach ( $items_raw as $item ) {
            $q = sanitize_text_field( $item['question'] ?? '' );
            $a = sanitize_textarea_field( $item['answer'] ?? '' );
            if ( ! empty( $q ) && ! empty( $a ) ) {
                $items[] = array( 'question' => $q, 'answer' => $a );
            }
        }

        if ( empty( $set_id ) ) {
            $set_id = 'faq_' . time() . '_' . wp_rand( 100, 999 );
        }

        $options['faq_sets'][ $set_id ] = array(
            'title' => $title,
            'items' => $items,
        );

        update_option( 'acb_aeo_settings', $options );
        wp_redirect( $this->optimizer_url( 'faq', array( 'status' => 'saved' ) ) );
        exit;
    }

    /**
     * Handle deleting FAQ set.
     */
    public function handle_delete_faq_set() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_delete_faq_set_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $set_id = sanitize_key( $_POST['faq_set_id'] ?? '' );
        if ( empty( $set_id ) ) {
            wp_redirect( $this->optimizer_url( 'faq' ) );
            exit;
        }

        $options = get_option( 'acb_aeo_settings', array() );
        if ( isset( $options['faq_sets'][ $set_id ] ) ) {
            unset( $options['faq_sets'][ $set_id ] );
            update_option( 'acb_aeo_settings', $options );
        }

        wp_redirect( $this->optimizer_url( 'faq', array( 'status' => 'deleted' ) ) );
        exit;
    }

    /**
     * Get all FAQ sets for use in dropdowns.
     *
     * @return array
     */
    public static function get_faq_sets(): array {
        $options = get_option( 'acb_aeo_settings', array() );
        return $options['faq_sets'] ?? array();
    }

    /**
     * Handle saving cornerstone pages settings.
     */
    public function handle_save_cornerstone_pages() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_cornerstone_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $options = get_option( 'acb_aeo_settings', array() );

        // Sanitize cornerstone page IDs
        $cornerstone_pages = array();
        if ( ! empty( $_POST['cornerstone_pages'] ) && is_array( $_POST['cornerstone_pages'] ) ) {
            foreach ( $_POST['cornerstone_pages'] as $page_id ) {
                $page_id = absint( $page_id );
                if ( $page_id && get_post_status( $page_id ) ) {
                    $cornerstone_pages[] = $page_id;
                }
            }
        }
        $options['cornerstone_pages'] = $cornerstone_pages;

        // Sanitize max internal links
        $max_links = absint( $_POST['max_internal_links'] ?? 5 );
        $options['max_internal_links'] = max( 1, min( 10, $max_links ) );

        update_option( 'acb_aeo_settings', $options );

        wp_redirect( $this->optimizer_url( 'visibility', array( 'status' => 'cornerstone_saved' ) ) );
        exit;
    }

    /**
     * Handle saving virtual robots.txt settings.
     */
    public function handle_save_virtual_robots() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_virtual_robots_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $options = get_option( 'acb_aeo_settings', array() );

        // Initialize virtual robots settings
        $virtual_robots = array(
            'enabled'   => ! empty( $_POST['virtual_robots_enabled'] ),
            'bot_rules' => array(),
        );

        // Allowed bot identifiers
        $allowed_bots = array(
            'GPTBot', 'OAI-SearchBot', 'Google-Extended', 'ClaudeBot',
            'anthropic-ai', 'PerplexityBot', 'Bytespider', 'CCBot',
        );

        // Sanitize bot rules
        if ( ! empty( $_POST['bot_rules'] ) && is_array( $_POST['bot_rules'] ) ) {
            foreach ( $_POST['bot_rules'] as $bot => $rule ) {
                $bot = sanitize_text_field( $bot );
                $rule = sanitize_key( $rule );

                // Only allow known bots and valid rules
                if ( in_array( $bot, $allowed_bots, true ) && in_array( $rule, array( 'none', 'allow', 'block' ), true ) ) {
                    $virtual_robots['bot_rules'][ $bot ] = $rule;
                }
            }
        }

        $options['virtual_robots_txt'] = $virtual_robots;
        update_option( 'acb_aeo_settings', $options );

        wp_redirect( $this->optimizer_url( 'visibility', array( 'status' => 'virtual_robots_saved' ) ) );
        exit;
    }

    /**
     * Handle saving voice profile settings.
     */
    public function handle_save_voice_profile() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_voice_profile_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $options = get_option( 'acb_aeo_settings', array() );

        // Sanitize voice profile
        $voice_profile = array(
            'enabled'     => ! empty( $_POST['voice_enabled'] ),
            'tone_preset' => sanitize_key( $_POST['tone_preset'] ?? 'neutral' ),
            'persona'     => sanitize_text_field( $_POST['persona'] ?? '' ),
            'dos'         => sanitize_textarea_field( $_POST['dos'] ?? '' ),
            'donts'       => sanitize_textarea_field( $_POST['donts'] ?? '' ),
            'vocabulary'  => sanitize_textarea_field( $_POST['vocabulary'] ?? '' ),
        );

        // Validate tone preset
        $valid_tones = array( 'neutral', 'friendly', 'authoritative', 'casual', 'formal', 'enthusiastic', 'empathetic', 'custom' );
        if ( ! in_array( $voice_profile['tone_preset'], $valid_tones, true ) ) {
            $voice_profile['tone_preset'] = 'neutral';
        }

        $options['voice_profile'] = $voice_profile;
        update_option( 'acb_aeo_settings', $options );

        wp_redirect( $this->optimizer_url( 'voice', array( 'status' => 'saved' ) ) );
        exit;
    }

    /**
     * Handle saving Quality Gate settings.
     */
    public function handle_save_quality_gate() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_quality_gate_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $options = get_option( 'acb_aeo_settings', array() );

        // Sanitize quality gate settings
        $value_gate = array(
            'min_words'              => max( 100, min( 2000, absint( $_POST['min_words'] ?? 500 ) ) ),
            'max_duplicate_ratio'    => max( 0.05, min( 0.50, floatval( $_POST['max_duplicate_ratio'] ?? 15 ) / 100 ) ),
            'require_tldr'           => ! empty( $_POST['require_tldr'] ),
            'require_lists'          => ! empty( $_POST['require_lists'] ),
            'min_headings'           => max( 1, min( 10, absint( $_POST['min_headings'] ?? 3 ) ) ),
            'min_lists'              => max( 0, min( 10, absint( $_POST['min_lists'] ?? 2 ) ) ),
            'enable_llm_check'       => ! empty( $_POST['enable_llm_check'] ),
            'enable_originality_check' => ! empty( $_POST['enable_originality_check'] ),
            // Readability settings
            'readability_strict_mode' => ! empty( $_POST['readability_strict_mode'] ),
            'readability_min_ease'    => max( 20, min( 80, absint( $_POST['readability_min_ease'] ?? 50 ) ) ),
            'readability_weight'      => max( 0, min( 20, absint( $_POST['readability_weight'] ?? 10 ) ) ),
        );

        // Originality settings (separate from value_gate for modularity)
        $originality = array(
            'enable_site_check'     => true, // Always on when originality is enabled
            'similarity_threshold'  => max( 0.10, min( 0.70, floatval( $_POST['similarity_threshold'] ?? 30 ) / 100 ) ),
            'enable_external_api'   => ! empty( $_POST['enable_external_api'] ),
            'external_api_provider' => 'copyscape',
            'external_api_key'      => sanitize_text_field( $_POST['external_api_key'] ?? '' ),
        );

        $options['value_gate'] = $value_gate;
        $options['originality'] = $originality;
        update_option( 'acb_aeo_settings', $options );

        wp_redirect( $this->optimizer_url( 'quality', array( 'status' => 'saved' ) ) );
        exit;
    }

    /**
     * Get the active voice profile for content generation.
     *
     * @return array|null Voice profile array or null if disabled/default.
     */
    public static function get_voice_profile(): ?array {
        $options = get_option( 'acb_aeo_settings', array() );
        $voice = $options['voice_profile'] ?? array();

        // Return null if not enabled (use default neutral tone)
        if ( empty( $voice['enabled'] ) ) {
            return null;
        }

        return $voice;
    }

    /**
     * Format voice profile as a prompt block for LLM injection.
     *
     * @param array|null $voice Voice profile array.
     * @return string Formatted prompt block or empty string.
     */
    public static function format_voice_profile_prompt( ?array $voice ): string {
        if ( empty( $voice ) || empty( $voice['enabled'] ) ) {
            return '';
        }

        $lines = array();
        $tone = $voice['tone_preset'] ?? 'neutral';

        // Tone descriptions (compact)
        $tone_instructions = array(
            'neutral'       => 'Use a clear, professional tone.',
            'friendly'      => 'Use a warm, friendly tone. Address the reader as "you" frequently.',
            'authoritative' => 'Use a confident, authoritative tone. Be data-driven and knowledgeable.',
            'casual'        => 'Use a relaxed, conversational tone like talking to a friend.',
            'formal'        => 'Use a formal, corporate tone. Be structured and professional.',
            'enthusiastic'  => 'Use an energetic, enthusiastic tone. Be upbeat and motivating.',
            'empathetic'    => 'Use an empathetic, supportive tone. Be understanding and reassuring.',
            'custom'        => '',
        );

        $lines[] = '## Brand Voice (IMPORTANT - Apply Throughout):';
        if ( ! empty( $tone_instructions[ $tone ] ) ) {
            $lines[] = $tone_instructions[ $tone ];
        }

        if ( ! empty( $voice['persona'] ) ) {
            $lines[] = 'Write as ' . trim( $voice['persona'] ) . '.';
        }

        // Compact do's
        if ( ! empty( $voice['dos'] ) ) {
            $dos_items = array_filter( array_map( 'trim', explode( "\n", $voice['dos'] ) ) );
            if ( ! empty( $dos_items ) ) {
                $lines[] = "DO: " . implode( '; ', array_slice( $dos_items, 0, 5 ) ) . '.';
            }
        }

        // Compact don'ts
        if ( ! empty( $voice['donts'] ) ) {
            $donts_items = array_filter( array_map( 'trim', explode( "\n", $voice['donts'] ) ) );
            if ( ! empty( $donts_items ) ) {
                $lines[] = "DON'T: " . implode( '; ', array_slice( $donts_items, 0, 5 ) ) . '.';
            }
        }

        // Vocabulary (compact)
        if ( ! empty( $voice['vocabulary'] ) ) {
            $vocab_items = array_filter( array_map( 'trim', explode( "\n", $voice['vocabulary'] ) ) );
            if ( ! empty( $vocab_items ) ) {
                $lines[] = "Vocabulary: " . implode( '; ', array_slice( $vocab_items, 0, 5 ) ) . '.';
            }
        }

        return implode( "\n", $lines );
    }

    /**
     * Get cornerstone page IDs.
     *
     * @return array
     */
    public static function get_cornerstone_pages(): array {
        $options = get_option( 'acb_aeo_settings', array() );
        return $options['cornerstone_pages'] ?? array();
    }

    /**
     * Get max internal links setting.
     *
     * @return int
     */
    public static function get_max_internal_links(): int {
        $options = get_option( 'acb_aeo_settings', array() );
        return absint( $options['max_internal_links'] ?? 5 );
    }

    /**
     * Render llms.txt management page.
     */
    public function render_llms_txt_page() {
        if ( ! class_exists( 'ACB_AEO_LLMS_TXT' ) ) {
            echo '<div class="wrap"><h1>llms.txt</h1><p>' . esc_html__( 'llms.txt module not loaded.', 'autonomous-content-bot' ) . '</p></div>';
            return;
        }

        $llms_txt = ACB_AEO_LLMS_TXT::instance();
        $status = $llms_txt->get_status();
        $current_content = $llms_txt->get_content();
        $can_write = $llms_txt->can_write_to_root();
        $file_exists = $llms_txt->physical_file_exists();
        $llms_url = $llms_txt->get_llms_txt_url();

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - llms.txt Generator', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Generate and manage your llms.txt file. This file helps AI systems understand your website content and structure.', 'autonomous-content-bot' ); ?></p>

            <!-- Status Panel -->
            <div style="background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo 'good' === $status['status'] ? '#00a32a' : '#dba617'; ?>; padding: 15px; margin: 20px 0;">
                <h3 style="margin-top: 0;"><?php esc_html_e( 'Current Status', 'autonomous-content-bot' ); ?></h3>
                <p><strong><?php echo esc_html( $status['message'] ); ?></strong></p>
                <p>
                    <?php esc_html_e( 'URL:', 'autonomous-content-bot' ); ?>
                    <a href="<?php echo esc_url( $llms_url ); ?>" target="_blank"><?php echo esc_url( $llms_url ); ?></a>
                    <span class="dashicons dashicons-external" style="font-size: 16px;"></span>
                </p>
                <?php if ( $file_exists ) : ?>
                    <p style="color: #00a32a;">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php esc_html_e( 'Physical file exists at site root.', 'autonomous-content-bot' ); ?>
                    </p>
                <?php elseif ( ! empty( $current_content ) ) : ?>
                    <p style="color: #2271b1;">
                        <span class="dashicons dashicons-cloud"></span>
                        <?php esc_html_e( 'Served via virtual endpoint (no physical file).', 'autonomous-content-bot' ); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <!-- Editor Section -->
                <div style="flex: 2; min-width: 500px;">
                    <h2><?php esc_html_e( 'Edit llms.txt Content', 'autonomous-content-bot' ); ?></h2>

                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_llms_txt">
                        <?php wp_nonce_field( 'acb_save_llms_txt_nonce' ); ?>

                        <textarea name="llms_txt_content" id="llms_txt_content" rows="25" class="large-text code" style="font-family: monospace; font-size: 13px;"><?php echo esc_textarea( $current_content ); ?></textarea>

                        <p class="description">
                            <?php esc_html_e( 'Edit the content above or click "Regenerate" to auto-generate from your site data.', 'autonomous-content-bot' ); ?>
                        </p>

                        <p class="submit">
                            <?php submit_button( __( 'Save Content', 'autonomous-content-bot' ), 'primary', 'submit', false ); ?>
                        </p>
                    </form>

                    <!-- Generate Button -->
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline-block; margin-right: 10px;">
                        <input type="hidden" name="action" value="acb_generate_llms_txt">
                        <?php wp_nonce_field( 'acb_generate_llms_txt_nonce' ); ?>
                        <?php submit_button( __( 'Regenerate from Site Data', 'autonomous-content-bot' ), 'secondary', 'submit', false ); ?>
                    </form>

                    <!-- Write to File Button -->
                    <?php if ( $can_write ) : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline-block;">
                        <input type="hidden" name="action" value="acb_write_llms_txt_file">
                        <?php wp_nonce_field( 'acb_write_llms_txt_file_nonce' ); ?>
                        <?php submit_button( __( 'Write to Physical File', 'autonomous-content-bot' ), 'secondary', 'submit', false ); ?>
                    </form>
                    <?php else : ?>
                    <p class="description" style="color: #996800;">
                        <span class="dashicons dashicons-warning"></span>
                        <?php esc_html_e( 'Root directory is not writable. Content will be served via virtual endpoint.', 'autonomous-content-bot' ); ?>
                    </p>
                    <?php endif; ?>
                </div>

                <!-- Info Section -->
                <div style="flex: 1; min-width: 250px;">
                    <h2><?php esc_html_e( 'About llms.txt', 'autonomous-content-bot' ); ?></h2>
                    <div style="background: #f0f6fc; padding: 15px; border-radius: 4px;">
                        <p><?php esc_html_e( 'llms.txt is a standard file that helps AI language models understand your website. It includes:', 'autonomous-content-bot' ); ?></p>
                        <ul style="list-style: disc; margin-left: 20px;">
                            <li><?php esc_html_e( 'Organization information', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Key pages (About, Services)', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Policy pages (Privacy, Terms)', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'FAQs', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Popular content', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Social media links', 'autonomous-content-bot' ); ?></li>
                        </ul>
                    </div>

                    <h3><?php esc_html_e( 'How It Works', 'autonomous-content-bot' ); ?></h3>
                    <ol style="margin-left: 20px;">
                        <li><?php esc_html_e( 'Click "Regenerate" to create content from your site data', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Review and edit as needed', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Save to store the content', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Optionally write to physical file', 'autonomous-content-bot' ); ?></li>
                    </ol>

                    <h3><?php esc_html_e( 'Data Sources', 'autonomous-content-bot' ); ?></h3>
                    <ul style="list-style: disc; margin-left: 20px;">
                        <li><?php esc_html_e( 'AEO → Organization settings', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Cornerstone pages (from Visibility)', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'FAQ Sets', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Auto-detected policy pages', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Popular posts', 'autonomous-content-bot' ); ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Handle generating llms.txt content.
     */
    public function handle_generate_llms_txt() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_generate_llms_txt_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $llms_txt = ACB_AEO_LLMS_TXT::instance();
        $content = $llms_txt->generate_content();
        $llms_txt->save_content( $content );

        wp_redirect( $this->optimizer_url( 'llms', array( 'status' => 'generated' ) ) );
        exit;
    }

    /**
     * Handle saving llms.txt content.
     */
    public function handle_save_llms_txt() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_llms_txt_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $content = isset( $_POST['llms_txt_content'] ) ? sanitize_textarea_field( $_POST['llms_txt_content'] ) : '';

        $llms_txt = ACB_AEO_LLMS_TXT::instance();
        $llms_txt->save_content( $content );

        wp_redirect( $this->optimizer_url( 'llms', array( 'status' => 'saved' ) ) );
        exit;
    }

    /**
     * Handle writing llms.txt to physical file.
     */
    public function handle_write_llms_txt_file() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_write_llms_txt_file_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $llms_txt = ACB_AEO_LLMS_TXT::instance();
        $content = $llms_txt->get_content();

        if ( empty( $content ) ) {
            wp_redirect( $this->optimizer_url( 'llms', array( 'status' => 'no_content' ) ) );
            exit;
        }

        $result = $llms_txt->save_to_file( $content );

        if ( is_wp_error( $result ) ) {
            wp_redirect( $this->optimizer_url( 'llms', array( 'status' => 'write_error' ) ) );
        } elseif ( $result ) {
            // Flush rewrite rules since we now have a physical file
            ACB_AEO_LLMS_TXT::flush_rewrite_rules();
            wp_redirect( $this->optimizer_url( 'llms', array( 'status' => 'file_written' ) ) );
        } else {
            wp_redirect( $this->optimizer_url( 'llms', array( 'status' => 'write_error' ) ) );
        }
        exit;
    }

    /**
     * Render humans.txt management page.
     */
    public function render_humans_txt_page() {
        if ( ! class_exists( 'ACB_AEO_HUMANS_TXT' ) ) {
            echo '<div class="wrap"><h1>humans.txt</h1><p>' . esc_html__( 'humans.txt module not loaded.', 'autonomous-content-bot' ) . '</p></div>';
            return;
        }

        $humans_txt = ACB_AEO_HUMANS_TXT::instance();
        $status = $humans_txt->get_status();
        $current_content = $humans_txt->get_content();
        $can_write = $humans_txt->can_write_to_root();
        $file_exists = $humans_txt->physical_file_exists();
        $humans_url = $humans_txt->get_humans_txt_url();

        // Get all users for multi-select
        $all_users = get_users( array(
            'orderby' => 'display_name',
            'order'   => 'ASC',
        ) );
        $aeo_options = get_option( 'acb_aeo_settings', array() );
        $selected_authors = $aeo_options['humans_txt_authors'] ?? array();

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'AEO - humans.txt Generator', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Generate and manage your humans.txt file. This file credits the people behind your website.', 'autonomous-content-bot' ); ?></p>

            <!-- Status Panel -->
            <div style="background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid <?php echo 'good' === $status['status'] ? '#00a32a' : '#dba617'; ?>; padding: 15px; margin: 20px 0;">
                <h3 style="margin-top: 0;"><?php esc_html_e( 'Current Status', 'autonomous-content-bot' ); ?></h3>
                <p><strong><?php echo esc_html( $status['message'] ); ?></strong></p>
                <p>
                    <?php esc_html_e( 'URL:', 'autonomous-content-bot' ); ?>
                    <a href="<?php echo esc_url( $humans_url ); ?>" target="_blank"><?php echo esc_url( $humans_url ); ?></a>
                </p>
            </div>

            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <!-- Editor Section -->
                <div style="flex: 2; min-width: 500px;">
                    <h2><?php esc_html_e( 'Edit humans.txt Content', 'autonomous-content-bot' ); ?></h2>

                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_humans_txt">
                        <?php wp_nonce_field( 'acb_save_humans_txt_nonce' ); ?>

                        <textarea name="humans_txt_content" id="humans_txt_content" rows="20" class="large-text code" style="font-family: monospace; font-size: 13px;"><?php echo esc_textarea( $current_content ); ?></textarea>

                        <p class="submit">
                            <?php submit_button( __( 'Save Content', 'autonomous-content-bot' ), 'primary', 'submit', false ); ?>
                        </p>
                    </form>

                    <!-- Generate Button -->
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline-block; margin-right: 10px;">
                        <input type="hidden" name="action" value="acb_generate_humans_txt">
                        <?php wp_nonce_field( 'acb_generate_humans_txt_nonce' ); ?>
                        <?php submit_button( __( 'Regenerate from Authors', 'autonomous-content-bot' ), 'secondary', 'submit', false ); ?>
                    </form>

                    <?php if ( $can_write ) : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline-block;">
                        <input type="hidden" name="action" value="acb_write_humans_txt_file">
                        <?php wp_nonce_field( 'acb_write_humans_txt_file_nonce' ); ?>
                        <?php submit_button( __( 'Write to Physical File', 'autonomous-content-bot' ), 'secondary', 'submit', false ); ?>
                    </form>
                    <?php else : ?>
                    <p class="description" style="color: #996800;">
                        <span class="dashicons dashicons-warning"></span>
                        <?php esc_html_e( 'Root directory is not writable. Content will be served via virtual endpoint.', 'autonomous-content-bot' ); ?>
                    </p>
                    <?php endif; ?>

                    <hr style="margin: 30px 0;">

                    <!-- Author Selection -->
                    <h2><?php esc_html_e( 'Select Authors to Include', 'autonomous-content-bot' ); ?></h2>
                    <p><?php esc_html_e( 'Choose which users to include in humans.txt. Leave empty to auto-include users with published posts.', 'autonomous-content-bot' ); ?></p>

                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_humans_txt">
                        <input type="hidden" name="save_authors_only" value="1">
                        <?php wp_nonce_field( 'acb_save_humans_txt_nonce' ); ?>

                        <select name="humans_txt_authors[]" multiple class="large-text" style="min-height: 150px;">
                            <?php foreach ( $all_users as $user ) : ?>
                            <option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( in_array( $user->ID, (array) $selected_authors, false ) ); ?>>
                                <?php echo esc_html( $user->display_name ); ?> (<?php echo esc_html( implode( ', ', $user->roles ) ); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple.', 'autonomous-content-bot' ); ?></p>

                        <?php submit_button( __( 'Save Author Selection', 'autonomous-content-bot' ), 'secondary' ); ?>
                    </form>
                </div>

                <!-- Info Section -->
                <div style="flex: 1; min-width: 250px;">
                    <h2><?php esc_html_e( 'About humans.txt', 'autonomous-content-bot' ); ?></h2>
                    <div style="background: #f0f6fc; padding: 15px; border-radius: 4px;">
                        <p><?php esc_html_e( 'humans.txt is a standard file that credits the people behind your website:', 'autonomous-content-bot' ); ?></p>
                        <ul style="list-style: disc; margin-left: 20px;">
                            <li><?php esc_html_e( 'Team members/authors', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Roles and titles', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Social profiles', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Site information', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Technology credits', 'autonomous-content-bot' ); ?></li>
                        </ul>
                    </div>

                    <h3><?php esc_html_e( 'Author Meta Fields', 'autonomous-content-bot' ); ?></h3>
                    <p><?php esc_html_e( 'humans.txt pulls from these user profile fields:', 'autonomous-content-bot' ); ?></p>
                    <ul style="list-style: disc; margin-left: 20px; font-size: 13px;">
                        <li><code>display_name</code> - Name</li>
                        <li><code>acb_job_title</code> or <code>job_title</code> - Role</li>
                        <li><code>acb_location</code> or <code>location</code> - Location</li>
                        <li><code>user_url</code> - Website</li>
                        <li><code>twitter</code>, <code>linkedin</code>, <code>github</code> - Social</li>
                    </ul>

                    <h3><?php esc_html_e( 'Person Schema', 'autonomous-content-bot' ); ?></h3>
                    <p><?php esc_html_e( 'Author schema is automatically added to posts with:', 'autonomous-content-bot' ); ?></p>
                    <ul style="list-style: disc; margin-left: 20px; font-size: 13px;">
                        <li><?php esc_html_e( 'Name and URL', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Bio (from profile)', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Avatar image', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Job title', 'autonomous-content-bot' ); ?></li>
                        <li><?php esc_html_e( 'Social sameAs links', 'autonomous-content-bot' ); ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Handle generating humans.txt content.
     */
    public function handle_generate_humans_txt() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_generate_humans_txt_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $humans_txt = ACB_AEO_HUMANS_TXT::instance();
        $content = $humans_txt->generate_content();
        $humans_txt->save_content( $content );

        wp_redirect( $this->optimizer_url( 'humans', array( 'status' => 'generated' ) ) );
        exit;
    }

    /**
     * Handle saving humans.txt content.
     */
    public function handle_save_humans_txt() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_humans_txt_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        // Handle author selection save
        if ( isset( $_POST['save_authors_only'] ) ) {
            $options = get_option( 'acb_aeo_settings', array() );
            $authors = isset( $_POST['humans_txt_authors'] ) ? array_map( 'absint', $_POST['humans_txt_authors'] ) : array();
            $options['humans_txt_authors'] = $authors;
            update_option( 'acb_aeo_settings', $options );

            wp_redirect( $this->optimizer_url( 'humans', array( 'status' => 'saved' ) ) );
            exit;
        }

        // Handle content save
        $content = isset( $_POST['humans_txt_content'] ) ? sanitize_textarea_field( $_POST['humans_txt_content'] ) : '';

        $humans_txt = ACB_AEO_HUMANS_TXT::instance();
        $humans_txt->save_content( $content );

        wp_redirect( $this->optimizer_url( 'humans', array( 'status' => 'saved' ) ) );
        exit;
    }

    /**
     * Handle writing humans.txt to physical file.
     */
    public function handle_write_humans_txt_file() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_write_humans_txt_file_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $humans_txt = ACB_AEO_HUMANS_TXT::instance();
        $content = $humans_txt->get_content();

        if ( empty( $content ) ) {
            wp_redirect( $this->optimizer_url( 'humans', array( 'status' => 'no_content' ) ) );
            exit;
        }

        $result = $humans_txt->save_to_file( $content );

        if ( is_wp_error( $result ) ) {
            wp_redirect( $this->optimizer_url( 'humans', array( 'status' => 'write_error' ) ) );
        } elseif ( $result ) {
            ACB_AEO_HUMANS_TXT::flush_rewrite_rules();
            wp_redirect( $this->optimizer_url( 'humans', array( 'status' => 'file_written' ) ) );
        } else {
            wp_redirect( $this->optimizer_url( 'humans', array( 'status' => 'write_error' ) ) );
        }
        exit;
    }

    /**
     * Render Content Gaps page.
     */
    public function render_content_gaps_page() {
        $gap_data = ACB_Content_Gap_Analyzer::get_suggestions();
        $gsc_queries = ACB_Content_Gap_Analyzer::get_gsc_queries();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Content Gap Identification', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Discover missing content opportunities based on your existing site structure and search queries.', 'autonomous-content-bot' ); ?></p>

            <?php if ( isset( $_GET['status'] ) ) : ?>
                <?php if ( 'refreshed' === $_GET['status'] ) : ?>
                    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Content gap analysis refreshed.', 'autonomous-content-bot' ); ?></p></div>
                <?php elseif ( 'imported' === $_GET['status'] ) : ?>
                    <div class="notice notice-success is-dismissible"><p><?php printf( esc_html__( '%d search queries imported.', 'autonomous-content-bot' ), absint( $_GET['count'] ?? 0 ) ); ?></p></div>
                <?php elseif ( 'cleared' === $_GET['status'] ) : ?>
                    <div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'GSC queries cleared.', 'autonomous-content-bot' ); ?></p></div>
                <?php elseif ( 'keywords_saved' === $_GET['status'] ) : ?>
                    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Keywords saved.', 'autonomous-content-bot' ); ?></p></div>
                <?php endif; ?>
            <?php endif; ?>

            <?php
            $stats = $this->gather_dashboard_stats();
            $diagnostics = $this->run_crawlability_diagnostics();
            $readiness = $this->calculate_aeo_readiness_score( $stats, $diagnostics );
            ?>
            <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2 style="margin: 0;"><?php esc_html_e( 'AEO Readiness Score', 'autonomous-content-bot' ); ?></h2>
                        <p style="margin: 6px 0 0 0; color: #50575e;"><?php esc_html_e( 'Overall readiness based on site signals and crawlability.', 'autonomous-content-bot' ); ?></p>
                    </div>
                    <a href="<?php echo esc_url( $this->optimizer_url( 'dashboard' ) ); ?>" class="button"><?php esc_html_e( 'View Dashboard', 'autonomous-content-bot' ); ?></a>
                </div>
                <div style="display: flex; gap: 20px; align-items: center; margin-top: 15px;">
                    <div style="font-size: 32px; font-weight: 700; color: <?php echo esc_attr( $readiness['grade_color'] ?? '#2271b1' ); ?>;">
                        <?php echo esc_html( $readiness['grade'] ?? 'B' ); ?>
                    </div>
                    <div style="font-size: 20px; font-weight: 600;">
                        <?php echo esc_html( $readiness['score'] ?? 0 ); ?>%
                    </div>
                </div>
                <?php
                // Top issues: components scoring below 50%.
                $top_issues = array();
                if ( ! empty( $readiness['breakdown'] ) ) {
                    foreach ( $readiness['breakdown'] as $comp ) {
                        if ( isset( $comp['score'] ) && $comp['score'] < 50 ) {
                            $top_issues[] = $comp;
                        }
                    }
                }
                if ( ! empty( $top_issues ) ) : ?>
                <div style="margin-top: 10px; padding: 10px 15px; background: #fcf0f1; border-left: 4px solid #d63638; border-radius: 2px;">
                    <strong style="font-size: 12px; text-transform: uppercase; color: #50575e;"><?php esc_html_e( 'Top Issues', 'autonomous-content-bot' ); ?></strong>
                    <ul style="margin: 6px 0 0 16px; padding: 0;">
                        <?php foreach ( $top_issues as $issue ) : ?>
                            <li style="margin-bottom: 2px; font-size: 13px;">
                                <?php echo esc_html( $issue['label'] ?? '' ); ?> &mdash; <?php echo esc_html( $issue['score'] ?? 0 ); ?>%
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>

            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                <!-- Main suggestions panel -->
                <div style="flex: 2; min-width: 500px;">
                    <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <h2 style="margin: 0;"><?php esc_html_e( 'Content Suggestions', 'autonomous-content-bot' ); ?></h2>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 0;">
                                <input type="hidden" name="action" value="acb_refresh_content_gaps">
                                <?php wp_nonce_field( 'acb_refresh_content_gaps' ); ?>
                                <button type="submit" class="button"><?php esc_html_e( 'Refresh Analysis', 'autonomous-content-bot' ); ?></button>
                            </form>
                        </div>

                        <?php if ( ! empty( $gap_data['generated'] ) ) : ?>
                            <p style="color: #50575e; font-size: 12px; margin-bottom: 15px;">
                                <?php printf(
                                    esc_html__( 'Generated: %s | Method: %s', 'autonomous-content-bot' ),
                                    esc_html( $gap_data['generated'] ),
                                    esc_html( 'llm' === $gap_data['method'] ? 'AI Analysis' : 'Rule-based' )
                                ); ?>
                            </p>
                        <?php endif; ?>

                        <?php if ( empty( $gap_data['suggestions'] ) ) : ?>
                            <p><?php esc_html_e( 'No suggestions yet. Click "Refresh Analysis" to generate content gap suggestions.', 'autonomous-content-bot' ); ?></p>
                        <?php else : ?>
                            <table class="wp-list-table widefat striped">
                                <thead>
                                    <tr>
                                        <th style="width: 35%;"><?php esc_html_e( 'Suggested Topic', 'autonomous-content-bot' ); ?></th>
                                        <th style="width: 10%;"><?php esc_html_e( 'Type', 'autonomous-content-bot' ); ?></th>
                                        <th style="width: 10%;"><?php esc_html_e( 'Priority', 'autonomous-content-bot' ); ?></th>
                                        <th style="width: 10%;"><?php esc_html_e( 'Impact', 'autonomous-content-bot' ); ?></th>
                                        <th><?php esc_html_e( 'Rationale & Links', 'autonomous-content-bot' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $gap_data['suggestions'] as $s ) : ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo esc_html( $s['topic'] ); ?></strong>
                                                <?php if ( ! empty( $s['target_category'] ) ) : ?>
                                                    <br><small style="color: #50575e;">Category: <?php echo esc_html( $s['target_category'] ); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><span style="background: #f0f0f1; padding: 2px 6px; border-radius: 3px; font-size: 11px;"><?php echo esc_html( ACB_Content_Gap_Analyzer::get_type_label( $s['type'] ) ); ?></span></td>
                                            <td><?php echo ACB_Content_Gap_Analyzer::get_priority_badge( $s['priority'] ); ?></td>
                                            <?php
                                            $impact = 0;
                                            if ( ! empty( $s['keyword_score'] ) ) {
                                                $impact = min( 100, round( $s['keyword_score'] / 50 ) );
                                            } else {
                                                $pmap = array( 'high' => 80, 'medium' => 50, 'low' => 20 );
                                                $impact = $pmap[ $s['priority'] ] ?? 30;
                                            }
                                            $impact_color = $impact >= 70 ? '#00a32a' : ( $impact >= 40 ? '#dba617' : '#d63638' );
                                            ?>
                                            <td>
                                                <span style="color: <?php echo esc_attr( $impact_color ); ?>; font-weight: 500;"
                                                      title="<?php esc_attr_e( 'Based on search volume, competition, and content priority.', 'autonomous-content-bot' ); ?>">
                                                    <?php echo esc_html( $impact ); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <em><?php echo esc_html( $s['rationale'] ); ?></em>
                                                <?php if ( ! empty( $s['link_to'] ) ) : ?>
                                                    <br><small><strong><?php esc_html_e( 'Link to:', 'autonomous-content-bot' ); ?></strong> <?php echo esc_html( implode( ', ', $s['link_to'] ) ); ?></small>
                                                <?php endif; ?>
                                                <?php if ( ! empty( $s['link_from'] ) ) : ?>
                                                    <br><small><strong><?php esc_html_e( 'Link from:', 'autonomous-content-bot' ); ?></strong> <?php echo esc_html( implode( ', ', $s['link_from'] ) ); ?></small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>

                    <!-- Site Stats -->
                    <?php if ( ! empty( $gap_data['site_stats'] ) ) : $stats = $gap_data['site_stats']; ?>
                        <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                            <h3 style="margin-top: 0;"><?php esc_html_e( 'Site Content Overview', 'autonomous-content-bot' ); ?></h3>
                            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                                <div>
                                    <div style="font-size: 24px; font-weight: bold; color: #2271b1;"><?php echo (int) $stats['total_posts']; ?></div>
                                    <div style="color: #50575e; font-size: 12px;"><?php esc_html_e( 'Published Posts', 'autonomous-content-bot' ); ?></div>
                                </div>
                                <div>
                                    <div style="font-size: 24px; font-weight: bold; color: #8c6bb1;"><?php echo (int) $stats['total_categories']; ?></div>
                                    <div style="color: #50575e; font-size: 12px;"><?php esc_html_e( 'Categories', 'autonomous-content-bot' ); ?></div>
                                </div>
                                <div>
                                    <div style="font-size: 24px; font-weight: bold; color: #dba617;"><?php echo (int) $stats['sparse_categories']; ?></div>
                                    <div style="color: #50575e; font-size: 12px;"><?php esc_html_e( 'Sparse Categories', 'autonomous-content-bot' ); ?></div>
                                </div>
                                <div>
                                    <div style="font-size: 24px; font-weight: bold; color: #00a32a;"><?php echo (int) $stats['posts_this_month']; ?></div>
                                    <div style="color: #50575e; font-size: 12px;"><?php esc_html_e( 'Posts This Month', 'autonomous-content-bot' ); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- GSC Import Sidebar -->
                <div style="flex: 1; min-width: 300px;">
                    <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                        <h3 style="margin-top: 0;"><?php esc_html_e( 'Import Search Queries', 'autonomous-content-bot' ); ?></h3>
                        <p style="color: #50575e; font-size: 13px;">
                            <?php esc_html_e( 'Paste search queries from Google Search Console to improve gap analysis. One query per line, or CSV format (query, clicks, impressions).', 'autonomous-content-bot' ); ?>
                        </p>

                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <input type="hidden" name="action" value="acb_import_gsc_queries">
                            <?php wp_nonce_field( 'acb_import_gsc_queries' ); ?>
                            <textarea name="gsc_queries" rows="8" class="large-text" placeholder="<?php esc_attr_e( "how to optimize content\nwhat is AEO\nbest SEO practices, 150, 2000", 'autonomous-content-bot' ); ?>"></textarea>
                            <p>
                                <button type="submit" class="button button-primary"><?php esc_html_e( 'Import Queries', 'autonomous-content-bot' ); ?></button>
                            </p>
                        </form>

                        <?php if ( ! empty( $gsc_queries ) ) : ?>
                            <hr>
                            <h4><?php printf( esc_html__( 'Imported Queries (%d)', 'autonomous-content-bot' ), count( $gsc_queries ) ); ?></h4>
                            <ul style="max-height: 200px; overflow-y: auto; font-size: 12px; margin: 0; padding-left: 15px;">
                                <?php foreach ( array_slice( $gsc_queries, 0, 20 ) as $q ) : ?>
                                    <li><?php echo esc_html( $q['query'] ); ?></li>
                                <?php endforeach; ?>
                                <?php if ( count( $gsc_queries ) > 20 ) : ?>
                                    <li><em><?php printf( esc_html__( '...and %d more', 'autonomous-content-bot' ), count( $gsc_queries ) - 20 ); ?></em></li>
                                <?php endif; ?>
                            </ul>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 10px;">
                                <input type="hidden" name="action" value="acb_clear_gsc_queries">
                                <?php wp_nonce_field( 'acb_clear_gsc_queries' ); ?>
                                <button type="submit" class="button button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Clear all imported queries?', 'autonomous-content-bot' ); ?>');"><?php esc_html_e( 'Clear Queries', 'autonomous-content-bot' ); ?></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div style="background: #f6f7f7; border: 1px solid #c3c4c7; padding: 15px; border-radius: 4px; margin-top: 20px;">
                        <h4 style="margin-top: 0;"><?php esc_html_e( 'How to Export from GSC', 'autonomous-content-bot' ); ?></h4>
                        <ol style="font-size: 12px; margin: 0; padding-left: 18px;">
                            <li><?php esc_html_e( 'Go to Google Search Console', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Select "Performance" report', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Click "Export" → "Download CSV"', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Open file and copy the Queries column', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Paste above and import', 'autonomous-content-bot' ); ?></li>
                        </ol>
                    </div>

                    <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px; margin-top: 20px;">
                        <h3 style="margin-top: 0;"><?php esc_html_e( 'Targeted LLM Keywords', 'autonomous-content-bot' ); ?></h3>
                        <p style="color: #50575e; font-size: 13px;"><?php esc_html_e( 'Keywords and phrases to optimize for AI summaries and LLM comprehension.', 'autonomous-content-bot' ); ?></p>
                        <?php $settings = get_option( 'acb_settings', array() ); ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <input type="hidden" name="action" value="acb_save_discovery_keywords">
                            <?php wp_nonce_field( 'acb_save_discovery_keywords_nonce' ); ?>
                            <textarea name="targeted_llm_keywords" rows="5" class="large-text" placeholder="<?php esc_attr_e( 'it services for businesses in tel aviv, best cloud solutions, managed IT support', 'autonomous-content-bot' ); ?>"><?php echo esc_textarea( $settings['targeted_llm_keywords'] ?? '' ); ?></textarea>
                            <p style="margin-top: 10px;">
                                <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Keywords', 'autonomous-content-bot' ); ?></button>
                            </p>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Scan Existing Content Card -->
            <div style="margin-top: 20px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <div>
                        <h2 style="margin: 0;"><?php esc_html_e( 'Scan Existing Content', 'autonomous-content-bot' ); ?></h2>
                        <p style="color: #50575e; margin: 5px 0 0 0;"><?php esc_html_e( 'Analyze your published posts to find missing SEO keywords and AEO question opportunities.', 'autonomous-content-bot' ); ?></p>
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

            <!-- Competitor Gap Analysis Card -->
            <div style="margin-top: 20px; background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                <h2 style="margin: 0 0 10px 0;"><?php esc_html_e( 'Competitor Gap Analysis', 'autonomous-content-bot' ); ?></h2>
                <p style="color: #50575e; margin: 0 0 15px 0;"><?php esc_html_e( 'Enter a competitor URL to discover topics and keywords they cover that you might be missing.', 'autonomous-content-bot' ); ?></p>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="url" id="acb-gap-url" class="regular-text" placeholder="<?php esc_attr_e( 'https://competitor-site.com', 'autonomous-content-bot' ); ?>" style="flex: 1;">
                    <button type="button" id="acb-run-gap-analysis" class="button button-primary"><?php esc_html_e( 'Analyze', 'autonomous-content-bot' ); ?></button>
                </div>
                <div id="acb-gap-analysis-status" style="display: none; margin-top: 15px;"></div>
                <div id="acb-gap-analysis-results" style="margin-top: 15px;"></div>
            </div>

            <div style="margin-top: 20px; background: #f6f7f7; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                <h3 style="margin-top: 0;"><?php esc_html_e( 'Choose Your Next Step', 'autonomous-content-bot' ); ?></h3>
                <p style="color: #50575e;"><?php esc_html_e( 'Decide whether to optimize existing content or generate new articles based on gaps.', 'autonomous-content-bot' ); ?></p>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url( $this->optimizer_url( 'quality' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Optimize Existing Content', 'autonomous-content-bot' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-planner' ) ); ?>" class="button"><?php esc_html_e( 'Generate New Content', 'autonomous-content-bot' ); ?></a>
                </div>
            </div>

            <script>
            var acbGapNonce = '<?php echo wp_create_nonce( 'acb_aeo_nonce' ); ?>';
            var acbCockpitNonce = '<?php echo wp_create_nonce( 'acb_cockpit_nonce' ); ?>';
            </script>
        </div>
        <?php
    }

    /**
     * Handle save discovery keywords.
     */
    public function handle_save_discovery_keywords() {
        check_admin_referer( 'acb_save_discovery_keywords_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
        }

        $settings = get_option( 'acb_settings', array() );
        $settings['targeted_llm_keywords'] = sanitize_textarea_field( $_POST['targeted_llm_keywords'] ?? '' );
        update_option( 'acb_settings', $settings );

        wp_redirect( $this->optimizer_url( 'gaps', array( 'status' => 'keywords_saved' ) ) );
        exit;
    }

    /**
     * Handle re-check quality.
     */
    public function handle_recheck_quality() {
        check_admin_referer( 'acb_recheck_quality_nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $post = get_post( $post_id );
        if ( ! $post ) {
            wp_die( esc_html__( 'Post not found.', 'autonomous-content-bot' ) );
        }

        $state = new ACB_Content_State();
        $state->generated_article_html = $post->post_content;

        $gate = new ACB_Value_Gate();
        $result = $gate->evaluate( $state );

        update_post_meta( $post_id, '_acb_quality_score', $result['score_percent'] ?? 0 );
        update_post_meta( $post_id, '_acb_review_quality_result', $result );
        delete_post_meta( $post_id, '_acb_quality_stale' );

        wp_redirect( $this->optimizer_url( 'review', array( 'post_id' => $post_id, 'status' => 'rechecked' ) ) );
        exit;
    }

    /**
     * Mark quality score as stale after edits.
     *
     * @param int     $post_id Post ID.
     * @param WP_Post $post    Post object.
     */
    public function mark_quality_stale( int $post_id, WP_Post $post ): void {
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }

        if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
            return;
        }

        $quality_score = get_post_meta( $post_id, '_acb_quality_score', true );
        if ( $quality_score !== '' && $quality_score !== null ) {
            update_post_meta( $post_id, '_acb_quality_stale', 1 );
        }
    }

    /**
     * AJAX: Preview promotion snippets.
     */
    public function ajax_preview_promotion_snippets() {
        check_ajax_referer( 'acb_promotion_preview_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $post = get_post( $post_id );
        if ( ! $post ) {
            wp_send_json_error( array( 'message' => __( 'Post not found.', 'autonomous-content-bot' ) ) );
        }

        $options    = get_option( 'acb_settings', array() );
        $llm_client = new ACB_LLM_Client( $options );
        $agent      = new ACB_Social_Promotion_Agent( $llm_client, $options );
        $snippets   = $agent->generate_preview_for_post( $post );

        update_post_meta( $post_id, '_acb_promotion_snippets', $snippets );

        wp_send_json_success( array( 'snippets' => $snippets ) );
    }

    /**
     * AJAX: Manual promote content.
     */
    public function ajax_manual_promote() {
        check_ajax_referer( 'acb_promotion_preview_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $post = get_post( $post_id );
        if ( ! $post || 'publish' !== $post->post_status ) {
            wp_send_json_error( array( 'message' => __( 'Post must be published first.', 'autonomous-content-bot' ) ) );
        }

        $options = get_option( 'acb_settings', array() );
        if ( empty( $options['enable_social_promotion'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Social promotion is not enabled. Configure it in Settings.', 'autonomous-content-bot' ) ) );
        }

        $llm_client = new ACB_LLM_Client( $options );
        $agent      = new ACB_Social_Promotion_Agent( $llm_client, $options );
        $results    = $agent->promote_post( $post );

        wp_send_json_success( array( 'results' => $results ) );
    }

    /**
     * AJAX: Apply selected critique improvements.
     */
    public function ajax_apply_improvements() {
        $post_id = absint( $_POST['post_id'] ?? 0 );
        check_ajax_referer( 'acb_improve_' . $post_id, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $selected = array_map( 'intval', (array) ( $_POST['improvements'] ?? array() ) );
        $selected = array_values( array_unique( $selected ) );
        $selected = array_filter( $selected, function( $value ) {
            return $value >= 0 && $value <= 2;
        } );

        if ( empty( $selected ) ) {
            wp_send_json_error( array( 'message' => __( 'Select at least one improvement.', 'autonomous-content-bot' ) ) );
        }

        $post = get_post( $post_id );
        if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Post not found.', 'autonomous-content-bot' ) ) );
        }

        $critique_raw = get_post_meta( $post_id, '_acb_critique_result', true );
        $critique = json_decode( $critique_raw, true );
        if ( ! is_array( $critique ) || empty( $critique['improvements'] ) || ! is_array( $critique['improvements'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Critique data not available.', 'autonomous-content-bot' ) ) );
        }

        $chosen = array_intersect_key( $critique['improvements'], array_flip( $selected ) );
        if ( empty( $chosen ) ) {
            wp_send_json_error( array( 'message' => __( 'No valid improvements selected.', 'autonomous-content-bot' ) ) );
        }

        $improvements_text = array();
        foreach ( $chosen as $item ) {
            $area = $item['area'] ?? __( 'General', 'autonomous-content-bot' );
            $suggestion = $item['suggestion'] ?? '';
            $improvements_text[] = sprintf( '- %s: %s', $area, $suggestion );
        }

        $system_prompt = <<<PROMPT
You are an editorial improvement assistant. Revise the article by applying only the selected improvements.
Return only the revised article in HTML (Gutenberg-compatible).
PROMPT;

        $user_prompt = sprintf(
            "Selected Improvements:\n%s\n\nOriginal Article:\n%s\n\nReturn revised article HTML only:",
            implode( "\n", $improvements_text ),
            $post->post_content
        );

        $options = get_option( 'acb_settings', array() );
        $llm_client = new ACB_LLM_Client( $options );

        try {
            $response = $llm_client->call( $system_prompt, $user_prompt, array(
                'max_tokens'  => 2000,
                'temperature' => 0.3,
            ) );
        } catch ( Exception $e ) {
            wp_send_json_error( array( 'message' => __( 'LLM revision failed.', 'autonomous-content-bot' ) ) );
        }

        $revised = trim( $response['content'] ?? '' );
        if ( $revised === '' ) {
            wp_send_json_error( array( 'message' => __( 'No revised content returned.', 'autonomous-content-bot' ) ) );
        }

        $updated = wp_update_post( array(
            'ID'           => $post_id,
            'post_content' => $revised,
        ), true );

        if ( is_wp_error( $updated ) ) {
            wp_send_json_error( array( 'message' => __( 'Failed to update post.', 'autonomous-content-bot' ) ) );
        }

        $critique['improvements_applied'] = true;
        update_post_meta( $post_id, '_acb_critique_result', wp_json_encode( $critique ) );
        update_post_meta( $post_id, '_acb_improvements_applied', 1 );

        wp_send_json_success( array(
            'preview' => wp_trim_words( wp_strip_all_tags( $revised ), 50 ),
        ) );
    }

    /**
     * AJAX: Confirm and publish a reviewed post.
     */
    public function ajax_confirm_and_publish() {
        $post_id = absint( $_POST['post_id'] ?? 0 );
        check_ajax_referer( 'acb_confirm_' . $post_id, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $post = get_post( $post_id );
        if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Post not found.', 'autonomous-content-bot' ) ) );
        }

        wp_publish_post( $post_id );

        wp_send_json_success( array(
            'edit_url' => get_edit_post_link( $post_id, 'raw' ),
        ) );
    }

    /**
     * Handle refresh content gaps.
     */
    public function handle_refresh_content_gaps() {
        check_admin_referer( 'acb_refresh_content_gaps' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
        }

        ACB_Content_Gap_Analyzer::get_suggestions( true );

        wp_redirect( $this->optimizer_url( 'gaps', array( 'status' => 'refreshed' ) ) );
        exit;
    }

    /**
     * Handle import GSC queries.
     */
    public function handle_import_gsc_queries() {
        check_admin_referer( 'acb_import_gsc_queries' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
        }

        $queries_text = isset( $_POST['gsc_queries'] ) ? sanitize_textarea_field( wp_unslash( $_POST['gsc_queries'] ) ) : '';
        $count = ACB_Content_Gap_Analyzer::import_gsc_queries( $queries_text );

        wp_redirect( $this->optimizer_url( 'gaps', array( 'status' => 'imported', 'count' => $count ) ) );
        exit;
    }

    /**
     * Handle clear GSC queries.
     */
    public function handle_clear_gsc_queries() {
        check_admin_referer( 'acb_clear_gsc_queries' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
        }

        ACB_Content_Gap_Analyzer::clear_gsc_queries();

        wp_redirect( $this->optimizer_url( 'gaps', array( 'status' => 'cleared' ) ) );
        exit;
    }

    /**
     * AJAX: Scan existing content for keyword/AEO opportunities.
     */
    public function ajax_scan_existing_content() {
        $action = sanitize_key( $_POST['scan_action'] ?? 'start' );
        check_ajax_referer( 'acb_aeo_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( -1 );
        }

        switch ( $action ) {
            case 'status':
                wp_send_json_success( ACB_Background_Crawler::get_status() );
                break;
            case 'cancel':
                ACB_Background_Crawler::cancel_crawl();
                wp_send_json_success( ACB_Background_Crawler::get_status() );
                break;
            case 'run_now':
                ACB_Background_Crawler::instance()->run_now();
                wp_send_json_success( ACB_Background_Crawler::get_status() );
                break;
            default:
                ACB_Background_Crawler::instance()->schedule_crawl();
                wp_send_json_success( ACB_Background_Crawler::get_status() );
        }
    }

    /**
     * Get cached performance data.
     *
     * @param bool $force_refresh Force refresh.
     * @return array Performance data.
     */
    private function get_performance_data( bool $force_refresh = false ): array {
        $options = get_option( 'acb_settings', array() );
        $configured = ! empty( $options['enable_analytics'] )
            && ! empty( $options['ga_property_id'] )
            && ! empty( $options['ga_credentials_json'] );

        if ( ! $configured ) {
            return array(
                'configured' => false,
                'summary'    => array(),
                'posts'      => array(),
            );
        }

        if ( ! $force_refresh ) {
            $cached = get_transient( 'acb_perf_summary' );
            if ( is_array( $cached ) ) {
                $cached['configured'] = true;
                return $cached;
            }
        }

        $llm_client = new ACB_LLM_Client( $options );
        $agent = new ACB_Analytics_Agent( $llm_client, $options );
        $data = $agent->get_acb_content_performance_summary();
        $data['configured'] = true;

        set_transient( 'acb_perf_summary', $data, HOUR_IN_SECONDS );

        return $data;
    }

    /**
     * AJAX: Refresh performance data.
     */
    public function ajax_refresh_performance() {
        check_ajax_referer( 'acb_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $data = $this->get_performance_data( true );
        if ( empty( $data['configured'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Analytics not configured.', 'autonomous-content-bot' ) ) );
        }

        wp_send_json_success( $data );
    }

    /**
     * Render performance dashboard subtab.
     */
    public function render_performance_page() {
        $data = $this->get_performance_data();
        $subtab = 'performance';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Performance', 'autonomous-content-bot' ); ?></h1>

            <?php if ( empty( $data['configured'] ) ) : ?>
                <div class="notice notice-warning"><p><?php esc_html_e( 'Connect Google Analytics in Settings → Analytics & Optimization to view performance data.', 'autonomous-content-bot' ); ?></p></div>
                <?php return; ?>
            <?php endif; ?>

            <?php $summary = $data['summary'] ?? array(); ?>
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 20px 0;">
                <div class="acb-stat-card acb-stat-card--blue">
                    <h3 class="acb-stat-card__title"><?php esc_html_e( 'Total ACB Posts', 'autonomous-content-bot' ); ?></h3>
                    <p class="acb-stat-card__value"><?php echo esc_html( $summary['total_posts'] ?? 0 ); ?></p>
                </div>
                <div class="acb-stat-card acb-stat-card--green">
                    <h3 class="acb-stat-card__title"><?php esc_html_e( 'Avg. Engagement Change', 'autonomous-content-bot' ); ?></h3>
                    <p class="acb-stat-card__value"><?php echo esc_html( $summary['avg_engagement_change'] ?? 0 ); ?>%</p>
                </div>
                <div class="acb-stat-card acb-stat-card--yellow">
                    <h3 class="acb-stat-card__title"><?php esc_html_e( 'Avg. Pageview Change', 'autonomous-content-bot' ); ?></h3>
                    <p class="acb-stat-card__value"><?php echo esc_html( $summary['avg_pageview_change'] ?? 0 ); ?>%</p>
                </div>
                <div class="acb-stat-card acb-stat-card--gray">
                    <h3 class="acb-stat-card__title"><?php esc_html_e( 'Best Performer', 'autonomous-content-bot' ); ?></h3>
                    <p class="acb-stat-card__value"><?php echo esc_html( $summary['best_post_title'] ?? __( 'N/A', 'autonomous-content-bot' ) ); ?></p>
                </div>
            </div>

            <div class="acb-btn-group">
                <button type="button" class="button button-secondary" id="acb-refresh-performance" data-nonce="<?php echo esc_attr( wp_create_nonce( 'acb_admin_nonce' ) ); ?>">
                    <?php esc_html_e( 'Refresh Data', 'autonomous-content-bot' ); ?>
                </button>
                <span id="acb-refresh-performance-status" style="color: #50575e;"></span>
            </div>

            <?php if ( empty( $data['posts'] ) ) : ?>
                <p style="margin-top: 20px;"><?php esc_html_e( 'Insufficient data to display performance comparisons yet.', 'autonomous-content-bot' ); ?></p>
            <?php else : ?>
                <table class="widefat striped acb-perf-table" style="margin-top: 20px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Post', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Generated', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Optimized', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Views (Before/After)', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Bounce (Before/After)', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Engagement (Before/After)', 'autonomous-content-bot' ); ?></th>
                            <th><?php esc_html_e( 'Change %', 'autonomous-content-bot' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $data['posts'] as $row ) :
                            $change = (float) ( $row['change']['pageviews'] ?? 0 );
                            $change_class = $change > 0 ? 'acb-perf-change--positive' : ( $change < 0 ? 'acb-perf-change--negative' : 'acb-perf-change--neutral' );
                        ?>
                            <tr>
                                <td>
                                    <a href="<?php echo esc_url( get_edit_post_link( $row['post_id'] ) ); ?>">
                                        <?php echo esc_html( $row['title'] ); ?>
                                    </a>
                                </td>
                                <td><?php echo esc_html( $row['generated_at'] ? wp_date( 'M j, Y', strtotime( $row['generated_at'] ) ) : '-' ); ?></td>
                                <td><?php echo esc_html( $row['optimized_at'] ? wp_date( 'M j, Y', strtotime( $row['optimized_at'] ) ) : '-' ); ?></td>
                                <td><?php echo esc_html( number_format_i18n( $row['before']['pageviews'] ?? 0 ) ); ?> / <?php echo esc_html( number_format_i18n( $row['after']['pageviews'] ?? 0 ) ); ?></td>
                                <td><?php echo esc_html( number_format_i18n( $row['before']['bounce_rate'] ?? 0, 2 ) ); ?>% / <?php echo esc_html( number_format_i18n( $row['after']['bounce_rate'] ?? 0, 2 ) ); ?>%</td>
                                <td><?php echo esc_html( number_format_i18n( $row['before']['engagement_rate'] ?? 0, 2 ) ); ?>% / <?php echo esc_html( number_format_i18n( $row['after']['engagement_rate'] ?? 0, 2 ) ); ?>%</td>
                                <td><span class="<?php echo esc_attr( $change_class ); ?>"><?php echo esc_html( number_format_i18n( $change, 2 ) ); ?>%</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('#acb-refresh-performance').on('click', function() {
                var $btn = $(this);
                var $status = $('#acb-refresh-performance-status');
                $btn.prop('disabled', true);
                $status.text('<?php echo esc_js( __( 'Refreshing...', 'autonomous-content-bot' ) ); ?>');

                $.post(ajaxurl, {
                    action: 'acb_refresh_performance',
                    nonce: $btn.data('nonce')
                }, function(response) {
                    $btn.prop('disabled', false);
                    if (response.success) {
                        $status.text('<?php echo esc_js( __( 'Updated.', 'autonomous-content-bot' ) ); ?>');
                        window.location.reload();
                    } else {
                        $status.text(response.data && response.data.message ? response.data.message : '<?php echo esc_js( __( 'Refresh failed.', 'autonomous-content-bot' ) ); ?>');
                    }
                }).fail(function() {
                    $btn.prop('disabled', false);
                    $status.text('<?php echo esc_js( __( 'Refresh failed.', 'autonomous-content-bot' ) ); ?>');
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Render the Review Queue page.
     */
    public function render_review_queue_page() {
        if ( ! class_exists( 'ACB_Review_Workflow' ) ) {
            echo '<div class="wrap"><h1>' . esc_html__( 'Review Queue', 'autonomous-content-bot' ) . '</h1>';
            echo '<p>' . esc_html__( 'Review workflow module not loaded.', 'autonomous-content-bot' ) . '</p></div>';
            return;
        }

        $workflow = ACB_Review_Workflow::instance();
        $settings = $workflow->get_settings();
        $pending_posts = $workflow->get_pending_posts();
        $single_post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
        $confirm_posts = array();

        if ( $single_post_id ) {
            $single_post = get_post( $single_post_id );
            if ( $single_post ) {
                $confirm_posts[] = $single_post;
            }
        } else {
            $confirm_posts = $pending_posts;
        }

        $confirm_nonces = array();
        foreach ( $confirm_posts as $post ) {
            $confirm_nonces[ 'confirm_' . $post->ID ] = wp_create_nonce( 'acb_confirm_' . $post->ID );
        }

        wp_localize_script( 'acb-admin-scripts', 'acbNonces', $confirm_nonces );

        // Show notices
        if ( isset( $_GET['status'] ) ) {
            $status = sanitize_text_field( $_GET['status'] );
            $notice_class = 'notice-success';
            $message = '';
            switch ( $status ) {
                case 'approved':
                    $message = __( 'Post approved and published successfully.', 'autonomous-content-bot' );
                    break;
                case 'rejected':
                    $message = __( 'Post rejected.', 'autonomous-content-bot' );
                    break;
                case 'revision_requested':
                    $message = __( 'Revision requested successfully.', 'autonomous-content-bot' );
                    break;
                case 'settings_saved':
                    $message = __( 'Review workflow settings saved.', 'autonomous-content-bot' );
                    break;
                case 'rechecked':
                    $message = __( 'Quality score re-checked.', 'autonomous-content-bot' );
                    break;
            }
            if ( $message ) {
                echo '<div class="notice ' . esc_attr( $notice_class ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
            }
        }

        ?>
        <div class="wrap acb-review-queue">
            <h1><?php esc_html_e( 'Review Queue', 'autonomous-content-bot' ); ?></h1>

            <?php if ( ! $settings['enable_review_workflow'] ) : ?>
                <div class="notice notice-warning">
                    <p><?php esc_html_e( 'Human review workflow is currently disabled. Enable it below to require approval for AI-generated content before publishing.', 'autonomous-content-bot' ); ?></p>
                </div>
            <?php endif; ?>

            <!-- Settings Section -->
            <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; margin: 20px 0;">
                <h2 style="margin-top: 0;"><?php esc_html_e( 'Workflow Settings', 'autonomous-content-bot' ); ?></h2>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="acb_save_review_workflow">
                    <?php wp_nonce_field( 'acb_save_review_workflow_nonce' ); ?>

                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row"><?php esc_html_e( 'Enable Review Workflow', 'autonomous-content-bot' ); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="enable_review_workflow" value="1" <?php checked( $settings['enable_review_workflow'] ); ?>>
                                        <?php esc_html_e( 'Require human review before publishing AI-generated content', 'autonomous-content-bot' ); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e( 'Review Trigger', 'autonomous-content-bot' ); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="require_review_quality_fail" value="1" <?php checked( $settings['require_review_quality_fail'] ); ?>>
                                        <?php esc_html_e( 'Require review when quality gate fails', 'autonomous-content-bot' ); ?>
                                    </label><br>
                                    <label>
                                        <input type="checkbox" name="require_review_all" value="1" <?php checked( $settings['require_review_all'] ); ?>>
                                        <?php esc_html_e( 'Require review for ALL generated content', 'autonomous-content-bot' ); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="auto_approve_score"><?php esc_html_e( 'Auto-Approve Threshold', 'autonomous-content-bot' ); ?></label></th>
                                <td>
                                    <input type="number" name="auto_approve_score" id="auto_approve_score" value="<?php echo esc_attr( $settings['auto_approve_score'] ); ?>" min="50" max="100" class="small-text"> %
                                    <p class="description"><?php esc_html_e( 'Auto-approve posts with quality score at or above this threshold (when not reviewing all).', 'autonomous-content-bot' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e( 'Notifications', 'autonomous-content-bot' ); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="notify_on_pending" value="1" <?php checked( $settings['notify_on_pending'] ); ?>>
                                        <?php esc_html_e( 'Email notification when new content is pending review', 'autonomous-content-bot' ); ?>
                                    </label><br>
                                    <label>
                                        <input type="checkbox" name="notify_on_approval" value="1" <?php checked( $settings['notify_on_approval'] ); ?>>
                                        <?php esc_html_e( 'Email notification when content is approved', 'autonomous-content-bot' ); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="reviewer_emails"><?php esc_html_e( 'Reviewer Emails', 'autonomous-content-bot' ); ?></label></th>
                                <td>
                                    <input type="text" name="reviewer_emails" id="reviewer_emails" value="<?php echo esc_attr( $settings['reviewer_emails'] ); ?>" class="regular-text" placeholder="editor@example.com, reviewer@example.com">
                                    <p class="description"><?php esc_html_e( 'Comma-separated list of email addresses to notify. Leave empty to use admin email.', 'autonomous-content-bot' ); ?></p>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="submit">
                        <input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Settings', 'autonomous-content-bot' ); ?>">
                    </p>
                </form>
            </div>

            <?php if ( $single_post_id ) : ?>
                <?php $this->render_single_post_review( $single_post_id, $workflow ); ?>
            <?php else : ?>
                <!-- Pending Posts Queue -->
                <h2><?php esc_html_e( 'Posts Pending Review', 'autonomous-content-bot' ); ?> <span class="count">(<?php echo count( $pending_posts ); ?>)</span></h2>

                <?php if ( empty( $pending_posts ) ) : ?>
                    <p style="color: #50575e;"><?php esc_html_e( 'No posts are currently pending review.', 'autonomous-content-bot' ); ?></p>
                <?php else : ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="width: 40%;"><?php esc_html_e( 'Title', 'autonomous-content-bot' ); ?></th>
                                <th style="width: 15%;"><?php esc_html_e( 'Quality Score', 'autonomous-content-bot' ); ?></th>
                                <th style="width: 15%;"><?php esc_html_e( 'Created', 'autonomous-content-bot' ); ?></th>
                                <th style="width: 30%;"><?php esc_html_e( 'Actions', 'autonomous-content-bot' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $pending_posts as $post ) :
                                $quality_result = get_post_meta( $post->ID, '_acb_review_quality_result', true );
                                $quality_score = $quality_result['score_percent'] ?? get_post_meta( $post->ID, '_acb_quality_score', true );
                                $score_color = $quality_score >= 70 ? '#00a32a' : ( $quality_score >= 50 ? '#dba617' : '#d63638' );
                            ?>
                                <tr>
                                    <td>
                                        <strong><a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>"><?php echo esc_html( $post->post_title ); ?></a></strong>
                                        <div class="row-actions">
                                            <span class="edit"><a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Edit', 'autonomous-content-bot' ); ?></a> | </span>
                                            <span class="view"><a href="<?php echo esc_url( get_preview_post_link( $post->ID ) ); ?>" target="_blank"><?php esc_html_e( 'Preview', 'autonomous-content-bot' ); ?></a></span>
                                        </div>
                                        <?php
                                        $review_status = get_post_meta( $post->ID, '_acb_review_status', true );
                                        if ( 'revision_requested' === $review_status ) :
                                            $history = get_post_meta( $post->ID, '_acb_review_history', true );
                                            $last_note = '';
                                            if ( is_array( $history ) ) {
                                                foreach ( array_reverse( $history ) as $entry ) {
                                                    if ( ! empty( $entry['action'] ) && 'revision_requested' === $entry['action'] ) {
                                                        $last_note = $entry['feedback'] ?? $entry['notes'] ?? $entry['reason'] ?? '';
                                                        break;
                                                    }
                                                }
                                            }
                                            ?>
                                            <div style="margin-top: 6px;">
                                                <span style="display: inline-block; background: #f0b849; color: #1d2327; padding: 2px 6px; border-radius: 3px; font-size: 11px;">
                                                    <?php esc_html_e( 'Revision Requested', 'autonomous-content-bot' ); ?>
                                                </span>
                                            </div>
                                            <?php if ( $last_note ) : ?>
                                                <div style="font-size: 12px; color: #50575e; margin-top: 4px;">
                                                    <?php echo esc_html( $last_note ); ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( $quality_score ) : ?>
                                            <span style="color: <?php echo esc_attr( $score_color ); ?>; font-weight: 500;">
                                                <?php echo esc_html( $quality_score ); ?>%
                                            </span>
                                        <?php else : ?>
                                            <span style="color: #50575e;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo esc_html( human_time_diff( strtotime( $post->post_date ), current_time( 'timestamp' ) ) ); ?>
                                        <?php esc_html_e( 'ago', 'autonomous-content-bot' ); ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url( $this->optimizer_url( 'review', array( 'post_id' => $post->ID ) ) ); ?>" class="button button-primary button-small">
                                            <?php esc_html_e( 'Review', 'autonomous-content-bot' ); ?>
                                        </a>
                                        <?php
                                        $quick_approve_url = wp_nonce_url(
                                            admin_url( 'admin-post.php?action=acb_approve_post&post_id=' . $post->ID . '&publish_immediately=1' ),
                                            'acb_approve_post'
                                        );
                                        ?>
                                        <a href="<?php echo esc_url( $quick_approve_url ); ?>" class="button button-small acb-btn-success">
                                            <?php esc_html_e( 'Quick Approve', 'autonomous-content-bot' ); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render single post review interface.
     *
     * @param int                  $post_id  Post ID.
     * @param ACB_Review_Workflow $workflow Workflow instance.
     */
    private function render_single_post_review( int $post_id, ACB_Review_Workflow $workflow ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            echo '<p>' . esc_html__( 'Post not found.', 'autonomous-content-bot' ) . '</p>';
            return;
        }

        $quality_result = get_post_meta( $post_id, '_acb_review_quality_result', true );
        $history = $workflow->get_review_history( $post_id );
        $status = $workflow->get_review_status( $post_id );
        $quality_score = get_post_meta( $post_id, '_acb_quality_score', true );
        $quality_stale = (int) get_post_meta( $post_id, '_acb_quality_stale', true );
        $critique_raw = get_post_meta( $post_id, '_acb_critique_result', true );
        $critique = array();
        $critique_score = null;
        $improvements = array();
        $improvements_applied = (bool) get_post_meta( $post_id, '_acb_improvements_applied', true );
        $lifecycle_stage = (int) get_post_meta( $post_id, '_acbp_lifecycle_stage', true );
        $disable_actions = $lifecycle_stage >= 3;

        if ( $critique_raw ) {
            $decoded = json_decode( $critique_raw, true );
            if ( is_array( $decoded ) ) {
                $critique = $decoded;
                $critique_score = isset( $critique['score'] ) ? (int) $critique['score'] : null;
                if ( ! empty( $critique['improvements'] ) && is_array( $critique['improvements'] ) ) {
                    $improvements = $critique['improvements'];
                }
                if ( ! empty( $critique['improvements_applied'] ) ) {
                    $improvements_applied = true;
                }
            }
        }

        ?>
        <p><a href="<?php echo esc_url( $this->optimizer_url( 'review' ) ); ?>">&larr; <?php esc_html_e( 'Back to Queue', 'autonomous-content-bot' ); ?></a></p>

        <div style="display: flex; gap: 30px; flex-wrap: wrap;">
            <!-- Content Preview -->
            <div style="flex: 2; min-width: 400px; background: #fff; border: 1px solid #c3c4c7; padding: 20px;">
                <h2 style="margin-top: 0;"><?php echo esc_html( $post->post_title ); ?></h2>

                <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                    <a href="<?php echo esc_url( get_edit_post_link( $post_id ) ); ?>" class="button" target="_blank">
                        <?php esc_html_e( 'Edit in WordPress', 'autonomous-content-bot' ); ?>
                    </a>
                    <a href="<?php echo esc_url( get_preview_post_link( $post_id ) ); ?>" class="button" target="_blank">
                        <?php esc_html_e( 'Preview', 'autonomous-content-bot' ); ?>
                    </a>
                </div>

                <?php if ( ! empty( $quality_result ) ) : ?>
                    <h3><?php esc_html_e( 'Quality Analysis', 'autonomous-content-bot' ); ?></h3>
                    <table class="widefat" style="margin-bottom: 15px;">
                        <tr>
                            <td><strong><?php esc_html_e( 'Score', 'autonomous-content-bot' ); ?></strong></td>
                            <td>
                                <?php
                                $score = $quality_result['score_percent'] ?? 0;
                                $score_color = $score >= 70 ? '#00a32a' : ( $score >= 50 ? '#dba617' : '#d63638' );
                                ?>
                                <span style="color: <?php echo esc_attr( $score_color ); ?>; font-size: 18px; font-weight: bold;">
                                    <?php echo esc_html( $score ); ?>%
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?></strong></td>
                            <td>
                                <?php if ( ! empty( $quality_result['passed'] ) ) : ?>
                                    <span style="color: #00a32a;"><?php esc_html_e( 'Passed', 'autonomous-content-bot' ); ?></span>
                                <?php else : ?>
                                    <span style="color: #d63638;"><?php esc_html_e( 'Failed', 'autonomous-content-bot' ); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ( ! empty( $quality_result['errors'] ) ) : ?>
                            <tr>
                                <td><strong><?php esc_html_e( 'Issues', 'autonomous-content-bot' ); ?></strong></td>
                                <td>
                                    <ul style="margin: 0; padding-left: 18px; color: #d63638;">
                                        <?php foreach ( $quality_result['errors'] as $error ) : ?>
                                            <li><?php echo esc_html( $error ); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </table>
                <?php endif; ?>

                <?php if ( ! empty( $critique ) && ! empty( $improvements ) ) : ?>
                    <?php
                    $badge_class = 'red';
                    $badge_color = '#d63638';
                    if ( $critique_score !== null ) {
                        if ( $critique_score >= 80 ) {
                            $badge_class = 'green';
                            $badge_color = '#00a32a';
                        } elseif ( $critique_score >= 60 ) {
                            $badge_class = 'amber';
                            $badge_color = '#dba617';
                        }
                    }
                    ?>
                    <div class="acb-critique-panel" style="background:#fff; border:1px solid #c3c4c7; padding:15px; margin:15px 0;">
                        <h4 style="margin-top:0;">
                            <?php esc_html_e( 'AI Critique', 'autonomous-content-bot' ); ?>
                            <span class="acb-critique-score acb-critique-score--<?php echo esc_attr( $badge_class ); ?>" style="color: <?php echo esc_attr( $badge_color ); ?>; font-weight: 600; margin-left: 6px;">
                                <?php echo esc_html( $critique_score !== null ? $critique_score : 0 ); ?>/100
                            </span>
                            <?php if ( $improvements_applied ) : ?>
                                <span class="acb-badge" style="display:inline-block; margin-left:6px; padding:2px 6px; background:#f0b849; color:#1d2327; border-radius:3px; font-size:11px;">
                                    <?php esc_html_e( 'Auto-improved', 'autonomous-content-bot' ); ?>
                                </span>
                            <?php endif; ?>
                        </h4>
                        <form class="acb-improve-form" data-post-id="<?php echo esc_attr( $post_id ); ?>">
                            <?php foreach ( $improvements as $index => $improvement ) : ?>
                                <label class="acb-improvement-item" style="display:block; margin-bottom:6px;">
                                    <input type="checkbox" name="improvement[]" value="<?php echo esc_attr( $index ); ?>" checked>
                                    <strong><?php echo esc_html( $improvement['area'] ?? '' ); ?></strong>:
                                    <?php echo esc_html( $improvement['suggestion'] ?? '' ); ?>
                                </label>
                            <?php endforeach; ?>
                            <?php wp_nonce_field( 'acb_improve_' . $post_id, 'acb_improve_nonce' ); ?>
                            <button type="button" class="button acb-apply-improvements" <?php disabled( $disable_actions ); ?>>
                                <?php esc_html_e( 'Apply Improvements', 'autonomous-content-bot' ); ?>
                            </button>
                            <button type="button" class="button button-primary acb-confirm-proceed" <?php disabled( $disable_actions ); ?>>
                                <?php esc_html_e( 'Confirm & Proceed', 'autonomous-content-bot' ); ?>
                            </button>
                            <span class="acb-improve-notice" style="display:none; margin-left:8px;"></span>
                        </form>
                    </div>
                <?php endif; ?>

                <?php
                $suggestions = array();
                if ( ! empty( $quality_result['errors'] ) ) {
                    $suggestion_map = array(
                        'Word count'   => __( 'Add more content to reach the minimum word count.', 'autonomous-content-bot' ),
                        'duplication'  => __( 'Rewrite duplicated sections to improve originality.', 'autonomous-content-bot' ),
                        'headings'     => __( 'Add more H2/H3 headings to improve structure.', 'autonomous-content-bot' ),
                        'lists'        => __( 'Include bullet or numbered lists for readability.', 'autonomous-content-bot' ),
                        'TL;DR'        => __( 'Add a TL;DR summary near the top of the article.', 'autonomous-content-bot' ),
                        'Reading ease' => __( 'Simplify sentences and use shorter paragraphs.', 'autonomous-content-bot' ),
                        'similar'      => __( 'Differentiate this content from existing posts.', 'autonomous-content-bot' ),
                    );
                    foreach ( (array) $quality_result['errors'] as $error ) {
                        foreach ( $suggestion_map as $key => $suggestion ) {
                            if ( stripos( $error, $key ) !== false ) {
                                $suggestions[] = $suggestion;
                            }
                        }
                    }
                    $suggestions = array_values( array_unique( $suggestions ) );
                }
                ?>
                <div style="background: #f6f7f7; border: 1px solid #c3c4c7; padding: 15px; border-radius: 4px; margin: 15px 0;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Improvement Suggestions', 'autonomous-content-bot' ); ?></h3>
                    <?php if ( empty( $suggestions ) ) : ?>
                        <p style="margin: 0;"><?php esc_html_e( 'All quality checks passed.', 'autonomous-content-bot' ); ?></p>
                    <?php else : ?>
                        <ul style="margin: 0; padding-left: 18px;">
                            <?php foreach ( $suggestions as $suggestion ) : ?>
                                <li><?php echo esc_html( $suggestion ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <?php if ( $quality_score !== '' && $quality_score !== null ) : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 15px;">
                        <input type="hidden" name="action" value="acb_recheck_quality">
                        <input type="hidden" name="post_id" value="<?php echo esc_attr( $post_id ); ?>">
                        <?php wp_nonce_field( 'acb_recheck_quality_nonce' ); ?>
                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Re-check Quality Score', 'autonomous-content-bot' ); ?></button>
                        <?php if ( $quality_stale ) : ?>
                            <span style="display: inline-block; margin-left: 8px; padding: 2px 6px; background: #f0b849; color: #1d2327; border-radius: 3px; font-size: 11px;">
                                <?php esc_html_e( 'Stale', 'autonomous-content-bot' ); ?>
                            </span>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>

                <h3><?php esc_html_e( 'Content Preview', 'autonomous-content-bot' ); ?></h3>
                <div style="max-height: 400px; overflow-y: auto; padding: 15px; border: 1px solid #dcdcde; background: #f9f9f9;">
                    <?php echo wp_kses_post( apply_filters( 'the_content', $post->post_content ) ); ?>
                </div>
            </div>

            <!-- Action Panel -->
            <div style="flex: 1; min-width: 300px;">
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; margin-bottom: 20px;">
                    <div style="background: #f0f6fc; padding: 12px; border-radius: 4px; margin-bottom: 15px; text-align: center;">
                        <a href="<?php echo esc_url( get_preview_post_link( $post_id ) ); ?>" target="_blank" class="button button-large">
                            <?php esc_html_e( 'Preview Post Before Approving', 'autonomous-content-bot' ); ?> &rarr;
                        </a>
                    </div>
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Review Actions', 'autonomous-content-bot' ); ?></h3>

                    <!-- Approve Form -->
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom: 20px;">
                        <input type="hidden" name="action" value="acb_approve_post">
                        <input type="hidden" name="post_id" value="<?php echo esc_attr( $post_id ); ?>">
                        <?php wp_nonce_field( 'acb_approve_post' ); ?>

                        <label for="approve_notes"><strong><?php esc_html_e( 'Approval Notes (optional)', 'autonomous-content-bot' ); ?></strong></label>
                        <textarea name="review_notes" id="approve_notes" rows="2" class="large-text" placeholder="<?php esc_attr_e( 'Any notes about this approval...', 'autonomous-content-bot' ); ?>"></textarea>

                        <label style="display: block; margin: 10px 0;">
                            <input type="checkbox" name="publish_immediately" value="1" checked>
                            <?php esc_html_e( 'Publish immediately', 'autonomous-content-bot' ); ?>
                        </label>

                        <button type="submit" class="button button-large acb-btn-full-width acb-btn-success"
                                onclick="return confirm('<?php esc_attr_e( 'Publish this post now?', 'autonomous-content-bot' ); ?>');">
                            <?php esc_html_e( 'Approve', 'autonomous-content-bot' ); ?>
                        </button>
                    </form>

                    <!-- Request Revision Form -->
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom: 20px;">
                        <input type="hidden" name="action" value="acb_request_revision">
                        <input type="hidden" name="post_id" value="<?php echo esc_attr( $post_id ); ?>">
                        <?php wp_nonce_field( 'acb_request_revision' ); ?>

                        <label for="revision_feedback"><strong><?php esc_html_e( 'Revision Feedback', 'autonomous-content-bot' ); ?></strong></label>
                        <textarea name="revision_feedback" id="revision_feedback" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Describe what changes are needed...', 'autonomous-content-bot' ); ?>"></textarea>

                        <button type="submit" class="button button-large acb-btn-full-width">
                            <?php esc_html_e( 'Request Revision', 'autonomous-content-bot' ); ?>
                        </button>
                    </form>

                    <!-- Reject Form -->
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_reject_post">
                        <input type="hidden" name="post_id" value="<?php echo esc_attr( $post_id ); ?>">
                        <?php wp_nonce_field( 'acb_reject_post' ); ?>

                        <label for="rejection_reason"><strong><?php esc_html_e( 'Rejection Reason', 'autonomous-content-bot' ); ?></strong></label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="2" class="large-text" placeholder="<?php esc_attr_e( 'Reason for rejecting...', 'autonomous-content-bot' ); ?>"></textarea>

                        <label style="display: block; margin: 10px 0;">
                            <input type="checkbox" name="trash_post" value="1">
                            <?php esc_html_e( 'Move to trash', 'autonomous-content-bot' ); ?>
                        </label>

                        <button type="submit" class="button button-large acb-btn-full-width acb-btn-danger">
                            <?php esc_html_e( 'Reject', 'autonomous-content-bot' ); ?>
                        </button>
                    </form>
                </div>

                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; margin-bottom: 20px;">
                    <h3 style="margin-top: 0;"><?php esc_html_e( 'Promotion Preview', 'autonomous-content-bot' ); ?></h3>
                    <p style="color: #50575e; margin-top: 0;"><?php esc_html_e( 'Generate short snippets for social promotion before publishing.', 'autonomous-content-bot' ); ?></p>
                    <input type="hidden" id="acb-promotion-post-id" value="<?php echo esc_attr( $post_id ); ?>">
                    <input type="hidden" id="acb-promotion-preview-nonce" value="<?php echo esc_attr( wp_create_nonce( 'acb_promotion_preview_nonce' ) ); ?>">
                    <button type="button" id="acb-generate-snippets-btn" class="button button-primary"><?php esc_html_e( 'Generate Promotion Snippets', 'autonomous-content-bot' ); ?></button>
                    <div id="acb-promotion-preview-results" style="margin-top: 15px;"></div>
                </div>

                <?php if ( ! empty( $history ) ) : ?>
                    <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px;">
                        <h3 style="margin-top: 0;"><?php esc_html_e( 'Review History', 'autonomous-content-bot' ); ?></h3>
                        <ul style="margin: 0; padding: 0; list-style: none;">
                            <?php foreach ( array_reverse( $history ) as $entry ) :
                                $user = get_user_by( 'id', $entry['user_id'] ?? 0 );
                                $user_name = $user ? $user->display_name : __( 'System', 'autonomous-content-bot' );
                            ?>
                                <li style="padding: 8px 0; border-bottom: 1px solid #f0f0f0;">
                                    <strong><?php echo esc_html( ucfirst( str_replace( '_', ' ', $entry['action'] ) ) ); ?></strong>
                                    <br>
                                    <span style="font-size: 12px; color: #50575e;">
                                        <?php echo esc_html( $user_name ); ?> &bull;
                                        <?php echo esc_html( $entry['timestamp'] ); ?>
                                    </span>
                                    <?php if ( ! empty( $entry['notes'] ) || ! empty( $entry['reason'] ) || ! empty( $entry['feedback'] ) ) : ?>
                                        <br>
                                        <em style="font-size: 12px;">
                                            <?php echo esc_html( $entry['notes'] ?? $entry['reason'] ?? $entry['feedback'] ?? '' ); ?>
                                        </em>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Handle saving review workflow settings.
     */
    public function handle_save_review_workflow() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_review_workflow_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $options = get_option( 'acb_aeo_settings', array() );

        $review_workflow = array(
            'enable_review_workflow'      => ! empty( $_POST['enable_review_workflow'] ),
            'require_review_quality_fail' => ! empty( $_POST['require_review_quality_fail'] ),
            'require_review_all'          => ! empty( $_POST['require_review_all'] ),
            'auto_approve_score'          => max( 50, min( 100, absint( $_POST['auto_approve_score'] ?? 90 ) ) ),
            'notify_on_pending'           => ! empty( $_POST['notify_on_pending'] ),
            'notify_on_approval'          => ! empty( $_POST['notify_on_approval'] ),
            'reviewer_emails'             => sanitize_text_field( $_POST['reviewer_emails'] ?? '' ),
            'review_capability'           => 'edit_others_posts',
        );

        $options['review_workflow'] = $review_workflow;
        update_option( 'acb_aeo_settings', $options );

        wp_redirect( $this->optimizer_url( 'review', array( 'status' => 'settings_saved' ) ) );
        exit;
    }

    /**
     * Render the Pipeline Configuration page.
     */
    public function render_pipeline_config_page() {
        if ( ! class_exists( 'ACB_Pipeline_Config' ) ) {
            echo '<div class="wrap"><h1>' . esc_html__( 'Pipeline Configuration', 'autonomous-content-bot' ) . '</h1>';
            echo '<p>' . esc_html__( 'Pipeline configuration module not loaded.', 'autonomous-content-bot' ) . '</p></div>';
            return;
        }

        $pipeline = ACB_Pipeline_Config::instance();
        $stages_by_phase = $pipeline->get_stages_by_phase();
        $phase_labels = $pipeline->get_phase_labels();
        $summary = $pipeline->get_pipeline_summary();
        $presets = $pipeline->get_presets();
        $options = get_option( 'acb_settings', array() );

        // Show notices
        if ( isset( $_GET['status'] ) ) {
            $status = sanitize_text_field( $_GET['status'] );
            $message = '';
            switch ( $status ) {
                case 'saved':
                    $message = __( 'Pipeline configuration saved successfully.', 'autonomous-content-bot' );
                    break;
                case 'preset_applied':
                    $preset_name = sanitize_text_field( $_GET['preset'] ?? '' );
                    $message = sprintf( __( 'Preset "%s" applied successfully.', 'autonomous-content-bot' ), $preset_name );
                    break;
            }
            if ( $message ) {
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
            }
        }

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Pipeline Configuration', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Customize the content generation pipeline by enabling or disabling individual stages.', 'autonomous-content-bot' ); ?></p>

            <!-- Summary -->
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 20px 0;">
                <div style="background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid #2271b1; padding: 15px 20px; border-radius: 4px;">
                    <strong><?php esc_html_e( 'Active Stages', 'autonomous-content-bot' ); ?></strong>
                    <div style="font-size: 24px; font-weight: bold; color: #2271b1;"><?php echo esc_html( $summary['enabled'] ); ?> / <?php echo esc_html( $summary['total'] ); ?></div>
                </div>
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 15px 20px; border-radius: 4px;">
                    <strong><?php esc_html_e( 'Required', 'autonomous-content-bot' ); ?></strong>
                    <div style="font-size: 24px; font-weight: bold; color: #50575e;"><?php echo esc_html( $summary['required'] ); ?></div>
                </div>
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 15px 20px; border-radius: 4px;">
                    <strong><?php esc_html_e( 'Optional Enabled', 'autonomous-content-bot' ); ?></strong>
                    <div style="font-size: 24px; font-weight: bold; color: #00a32a;"><?php echo esc_html( $summary['optional_enabled'] ); ?> / <?php echo esc_html( $summary['optional'] ); ?></div>
                </div>
            </div>

            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <!-- Main Pipeline Visualization -->
                <div style="flex: 2; min-width: 500px;">
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_pipeline_config">
                        <?php wp_nonce_field( 'acb_save_pipeline_config_nonce' ); ?>

                        <?php foreach ( $stages_by_phase as $phase => $stages ) : ?>
                            <div style="background: #fff; border: 1px solid #c3c4c7; margin-bottom: 15px; border-radius: 4px;">
                                <div style="background: #f0f0f1; padding: 10px 15px; border-bottom: 1px solid #c3c4c7;">
                                    <strong><?php echo esc_html( $phase_labels[ $phase ] ?? sprintf( __( 'Phase %d', 'autonomous-content-bot' ), $phase ) ); ?></strong>
                                </div>
                                <div style="padding: 15px;">
                                    <?php foreach ( $stages as $key => $stage ) :
                                        $is_enabled = $pipeline->is_stage_enabled( $key );
                                        $is_required = $stage['required'];
                                        $has_settings = ! empty( $stage['settings'] );
                                        $category_colors = array(
                                            'core'         => '#2271b1',
                                            'analysis'     => '#8c6bb1',
                                            'enhancement'  => '#00a32a',
                                            'quality'      => '#d63638',
                                            'media'        => '#dba617',
                                            'seo'          => '#135e96',
                                            'distribution' => '#1e1e1e',
                                        );
                                        $color = $category_colors[ $stage['category'] ] ?? '#50575e';
                                    ?>
                                        <div style="display: flex; align-items: flex-start; padding: 12px; margin-bottom: 10px; background: <?php echo $is_enabled ? '#f0f6fc' : '#f9f9f9'; ?>; border: 1px solid <?php echo $is_enabled ? '#c5d9ed' : '#dcdcde'; ?>; border-radius: 4px; <?php echo $is_enabled ? '' : 'opacity: 0.7;'; ?>">
                                            <div style="flex-shrink: 0; width: 40px; text-align: center;">
                                                <?php if ( $is_required ) : ?>
                                                    <span class="dashicons dashicons-lock" style="color: #50575e;" title="<?php esc_attr_e( 'Required stage', 'autonomous-content-bot' ); ?>"></span>
                                                <?php else : ?>
                                                    <input type="checkbox" name="stages[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $is_enabled ); ?> id="stage_<?php echo esc_attr( $key ); ?>">
                                                <?php endif; ?>
                                            </div>
                                            <div style="flex: 1;">
                                                <label for="stage_<?php echo esc_attr( $key ); ?>" style="font-weight: 500; cursor: <?php echo $is_required ? 'default' : 'pointer'; ?>;">
                                                    <span class="dashicons dashicons-<?php echo esc_attr( $stage['icon'] ); ?>" style="color: <?php echo esc_attr( $color ); ?>; margin-right: 5px;"></span>
                                                    <?php echo esc_html( $stage['name'] ); ?>
                                                    <?php if ( $is_required ) : ?>
                                                        <span style="font-size: 11px; color: #50575e; font-weight: normal;">(<?php esc_html_e( 'required', 'autonomous-content-bot' ); ?>)</span>
                                                    <?php endif; ?>
                                                </label>
                                                <p style="margin: 5px 0 0; font-size: 12px; color: #50575e;">
                                                    <?php echo esc_html( $stage['description'] ); ?>
                                                </p>
                                                <?php if ( ! empty( $stage['depends_on'] ) ) : ?>
                                                    <p style="margin: 5px 0 0; font-size: 11px; color: #787c82;">
                                                        <?php esc_html_e( 'Depends on:', 'autonomous-content-bot' ); ?>
                                                        <?php echo esc_html( implode( ', ', $stage['depends_on'] ) ); ?>
                                                    </p>
                                                <?php endif; ?>

                                                <?php if ( $has_settings && $is_enabled ) : ?>
                                                    <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #dcdcde;">
                                                        <?php foreach ( $stage['settings'] as $setting_key => $setting_def ) :
                                                            $value = $options[ $setting_key ] ?? ( $setting_def['default'] ?? '' );
                                                        ?>
                                                            <div style="display: inline-block; margin-right: 20px; margin-bottom: 5px;">
                                                                <label style="font-size: 12px;">
                                                                    <?php echo esc_html( $setting_def['label'] ); ?>:
                                                                    <?php if ( 'number' === $setting_def['type'] ) : ?>
                                                                        <input type="number" name="settings[<?php echo esc_attr( $setting_key ); ?>]" value="<?php echo esc_attr( $value ); ?>" min="<?php echo esc_attr( $setting_def['min'] ?? 0 ); ?>" max="<?php echo esc_attr( $setting_def['max'] ?? 9999 ); ?>" class="small-text">
                                                                    <?php elseif ( 'checkbox' === $setting_def['type'] ) : ?>
                                                                        <input type="checkbox" name="settings[<?php echo esc_attr( $setting_key ); ?>]" value="1" <?php checked( ! empty( $value ) ); ?>>
                                                                    <?php elseif ( 'select' === $setting_def['type'] ) : ?>
                                                                        <select name="settings[<?php echo esc_attr( $setting_key ); ?>]" style="font-size: 12px;">
                                                                            <?php foreach ( $setting_def['options'] as $opt_val => $opt_label ) : ?>
                                                                                <option value="<?php echo esc_attr( $opt_val ); ?>" <?php selected( $value, $opt_val ); ?>><?php echo esc_html( $opt_label ); ?></option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    <?php endif; ?>
                                                                </label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div style="flex-shrink: 0; width: 60px; text-align: right;">
                                                <span style="display: inline-block; padding: 2px 8px; font-size: 10px; border-radius: 3px; background: <?php echo esc_attr( $color ); ?>; color: #fff;">
                                                    <?php echo esc_html( ucfirst( $stage['category'] ) ); ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <p class="submit">
                            <input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Pipeline Configuration', 'autonomous-content-bot' ); ?>">
                        </p>
                    </form>
                </div>

                <!-- Sidebar: Presets & Info -->
                <div style="flex: 1; min-width: 280px;">
                    <!-- Presets -->
                    <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; margin-bottom: 20px; border-radius: 4px;">
                        <h3 style="margin-top: 0;"><?php esc_html_e( 'Quick Presets', 'autonomous-content-bot' ); ?></h3>
                        <p style="font-size: 12px; color: #50575e;"><?php esc_html_e( 'Apply a preset configuration to quickly set up your pipeline.', 'autonomous-content-bot' ); ?></p>

                        <?php foreach ( $presets as $preset_key => $preset ) : ?>
                            <div style="padding: 10px; margin-bottom: 10px; background: #f9f9f9; border: 1px solid #dcdcde; border-radius: 4px;">
                                <strong><?php echo esc_html( $preset['name'] ); ?></strong>
                                <p style="margin: 5px 0; font-size: 12px; color: #50575e;"><?php echo esc_html( $preset['description'] ); ?></p>
                                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 0;">
                                    <input type="hidden" name="action" value="acb_apply_pipeline_preset">
                                    <input type="hidden" name="preset" value="<?php echo esc_attr( $preset_key ); ?>">
                                    <?php wp_nonce_field( 'acb_apply_pipeline_preset_nonce' ); ?>
                                    <button type="submit" class="button button-small"><?php esc_html_e( 'Apply', 'autonomous-content-bot' ); ?></button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Legend -->
                    <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px; border-radius: 4px;">
                        <h3 style="margin-top: 0;"><?php esc_html_e( 'Category Legend', 'autonomous-content-bot' ); ?></h3>
                        <ul style="margin: 0; padding: 0; list-style: none; font-size: 12px;">
                            <li style="margin-bottom: 8px;"><span style="display: inline-block; width: 12px; height: 12px; background: #2271b1; border-radius: 2px; margin-right: 8px;"></span><?php esc_html_e( 'Core - Essential pipeline stages', 'autonomous-content-bot' ); ?></li>
                            <li style="margin-bottom: 8px;"><span style="display: inline-block; width: 12px; height: 12px; background: #8c6bb1; border-radius: 2px; margin-right: 8px;"></span><?php esc_html_e( 'Analysis - Pre-generation research', 'autonomous-content-bot' ); ?></li>
                            <li style="margin-bottom: 8px;"><span style="display: inline-block; width: 12px; height: 12px; background: #00a32a; border-radius: 2px; margin-right: 8px;"></span><?php esc_html_e( 'Enhancement - Content improvements', 'autonomous-content-bot' ); ?></li>
                            <li style="margin-bottom: 8px;"><span style="display: inline-block; width: 12px; height: 12px; background: #d63638; border-radius: 2px; margin-right: 8px;"></span><?php esc_html_e( 'Quality - Verification & checks', 'autonomous-content-bot' ); ?></li>
                            <li style="margin-bottom: 8px;"><span style="display: inline-block; width: 12px; height: 12px; background: #dba617; border-radius: 2px; margin-right: 8px;"></span><?php esc_html_e( 'Media - Image generation', 'autonomous-content-bot' ); ?></li>
                            <li style="margin-bottom: 8px;"><span style="display: inline-block; width: 12px; height: 12px; background: #135e96; border-radius: 2px; margin-right: 8px;"></span><?php esc_html_e( 'SEO - Search optimization', 'autonomous-content-bot' ); ?></li>
                            <li><span style="display: inline-block; width: 12px; height: 12px; background: #1e1e1e; border-radius: 2px; margin-right: 8px;"></span><?php esc_html_e( 'Distribution - Social sharing', 'autonomous-content-bot' ); ?></li>
                        </ul>
                    </div>

                    <!-- Tips -->
                    <div style="background: #f0f6fc; border: 1px solid #c5d9ed; padding: 15px; margin-top: 20px; border-radius: 4px;">
                        <h4 style="margin-top: 0;"><?php esc_html_e( 'Tips', 'autonomous-content-bot' ); ?></h4>
                        <ul style="margin: 0; padding-left: 18px; font-size: 12px;">
                            <li><?php esc_html_e( 'Required stages cannot be disabled.', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'More stages = better quality but slower generation.', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Enable Quality Gate for automated quality control.', 'autonomous-content-bot' ); ?></li>
                            <li><?php esc_html_e( 'Use presets as a starting point.', 'autonomous-content-bot' ); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Handle saving pipeline configuration.
     */
    public function handle_save_pipeline_config() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_pipeline_config_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $options = get_option( 'acb_settings', array() );
        $stages = $_POST['stages'] ?? array();
        $settings = $_POST['settings'] ?? array();

        // Stage toggles (optional stages only)
        $stage_options = array(
            'enable_analytics',
            'enable_content_refresh',
            'enable_content_brief',
            'enable_competitor_analysis',
            'enable_serp_strategy',
            'enable_fact_checking',
            'enable_value_gate',
            'enable_internal_linking',
            'enable_social_promotion',
        );

        // Map stage keys to option keys
        $stage_to_option = array(
            'analytics'           => 'enable_analytics',
            'content_refresh'     => 'enable_content_refresh',
            'content_brief'       => 'enable_content_brief',
            'competitor_analysis' => 'enable_competitor_analysis',
            'serp_strategy'       => 'enable_serp_strategy',
            'fact_checking'       => 'enable_fact_checking',
            'value_gate'          => 'enable_value_gate',
            'internal_linking'    => 'enable_internal_linking',
            'social_promotion'    => 'enable_social_promotion',
        );

        // Update stage enable/disable options
        foreach ( $stage_to_option as $stage_key => $option_key ) {
            $options[ $option_key ] = ! empty( $stages[ $stage_key ] );
        }

        // Update stage-specific settings
        $setting_keys = array(
            'min_word_count',
            'max_word_count',
            'images_per_post',
            'image_provider',
            'prefer_stock_photos',
            'enable_twitter_promotion',
            'enable_linkedin_promotion',
        );

        foreach ( $setting_keys as $key ) {
            if ( isset( $settings[ $key ] ) ) {
                if ( in_array( $key, array( 'min_word_count', 'max_word_count', 'images_per_post' ), true ) ) {
                    $options[ $key ] = absint( $settings[ $key ] );
                } elseif ( in_array( $key, array( 'prefer_stock_photos', 'enable_twitter_promotion', 'enable_linkedin_promotion' ), true ) ) {
                    $options[ $key ] = ! empty( $settings[ $key ] );
                } else {
                    $options[ $key ] = sanitize_text_field( $settings[ $key ] );
                }
            }
        }

        update_option( 'acb_settings', $options );

        wp_redirect( $this->optimizer_url( 'pipeline', array( 'status' => 'saved' ) ) );
        exit;
    }

    /**
     * Handle applying a pipeline preset.
     */
    public function handle_apply_pipeline_preset() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_apply_pipeline_preset_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $preset_key = sanitize_text_field( $_POST['preset'] ?? '' );

        if ( ! class_exists( 'ACB_Pipeline_Config' ) ) {
            wp_die( 'Pipeline config not available' );
        }

        $pipeline = ACB_Pipeline_Config::instance();
        $presets = $pipeline->get_presets();

        if ( ! isset( $presets[ $preset_key ] ) ) {
            wp_die( 'Invalid preset' );
        }

        $preset = $presets[ $preset_key ];
        $options = get_option( 'acb_settings', array() );

        // Reset all optional stages to disabled
        $optional_stages = array(
            'enable_analytics',
            'enable_content_refresh',
            'enable_content_brief',
            'enable_competitor_analysis',
            'enable_serp_strategy',
            'enable_fact_checking',
            'enable_value_gate',
            'enable_internal_linking',
            'enable_social_promotion',
        );

        foreach ( $optional_stages as $stage ) {
            $options[ $stage ] = false;
        }

        // Apply preset settings
        foreach ( $preset['stages'] as $stage_key => $enabled ) {
            $options[ $stage_key ] = (bool) $enabled;
        }

        // Handle review workflow separately (stored in AEO settings)
        if ( isset( $preset['stages']['enable_review_workflow'] ) ) {
            $aeo_options = get_option( 'acb_aeo_settings', array() );
            if ( ! isset( $aeo_options['review_workflow'] ) ) {
                $aeo_options['review_workflow'] = array();
            }
            $aeo_options['review_workflow']['enable_review_workflow'] = (bool) $preset['stages']['enable_review_workflow'];
            update_option( 'acb_aeo_settings', $aeo_options );
        }

        update_option( 'acb_settings', $options );

        wp_redirect( $this->optimizer_url( 'pipeline', array( 'status' => 'preset_applied', 'preset' => $preset['name'] ) ) );
        exit;
    }

    /**
     * Render Content Refresh page.
     */
    public function render_content_refresh_page() {
        if ( ! class_exists( 'ACB_Content_Refresh_Manager' ) ) {
            echo '<div class="wrap"><h1>' . esc_html__( 'Content Refresh', 'autonomous-content-bot' ) . '</h1>';
            echo '<p>' . esc_html__( 'Content Refresh module not loaded.', 'autonomous-content-bot' ) . '</p></div>';
            return;
        }

        $manager = ACB_Content_Refresh_Manager::instance();
        $settings = $manager->get_settings();
        $queue = $manager->get_queue();
        $stats = $manager->get_stats();
        $history = $manager->get_history( 20 );
        $type_labels = ACB_Content_Refresh_Manager::get_refresh_type_labels();

        // Get scan results (cached)
        $scan_results = null;
        if ( isset( $_GET['tab'] ) && 'candidates' === $_GET['tab'] ) {
            $scan_results = $manager->scan_for_refresh_candidates();
        }

        // Show notices
        if ( isset( $_GET['status'] ) ) {
            $status = sanitize_text_field( $_GET['status'] );
            $notice_class = 'notice-success';
            $message = '';
            switch ( $status ) {
                case 'settings_saved':
                    $message = __( 'Content refresh settings saved.', 'autonomous-content-bot' );
                    break;
                case 'scan_complete':
                    $count = absint( $_GET['found'] ?? 0 );
                    $message = sprintf( __( 'Scan complete. Found %d candidates for refresh.', 'autonomous-content-bot' ), $count );
                    break;
                case 'queued':
                    $message = __( 'Post added to refresh queue.', 'autonomous-content-bot' );
                    break;
                case 'refreshed':
                    $message = __( 'Content refresh completed successfully.', 'autonomous-content-bot' );
                    break;
                case 'removed':
                    $message = __( 'Post removed from queue.', 'autonomous-content-bot' );
                    break;
                case 'refresh_failed':
                    $notice_class = 'notice-error';
                    $message = __( 'Content refresh failed. Check logs for details.', 'autonomous-content-bot' );
                    break;
            }
            if ( $message ) {
                echo '<div class="notice ' . esc_attr( $notice_class ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
            }
        }

        $current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'queue';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Smart Content Refresh', 'autonomous-content-bot' ); ?></h1>
            <p><?php esc_html_e( 'Automatically detect and refresh stale or underperforming content.', 'autonomous-content-bot' ); ?></p>

            <!-- Stats -->
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin: 20px 0;">
                <div style="background: #fff; border: 1px solid #c3c4c7; border-left: 4px solid #dba617; padding: 15px 20px; border-radius: 4px;">
                    <strong><?php esc_html_e( 'Queue', 'autonomous-content-bot' ); ?></strong>
                    <div style="font-size: 24px; font-weight: bold; color: #dba617;"><?php echo esc_html( $stats['queue_pending'] ); ?></div>
                    <span style="font-size: 12px; color: #50575e;"><?php esc_html_e( 'pending', 'autonomous-content-bot' ); ?></span>
                </div>
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 15px 20px; border-radius: 4px;">
                    <strong><?php esc_html_e( 'Recent Refreshes', 'autonomous-content-bot' ); ?></strong>
                    <div style="font-size: 24px; font-weight: bold; color: #00a32a;"><?php echo esc_html( $stats['recent_refreshes'] ); ?></div>
                    <span style="font-size: 12px; color: #50575e;"><?php esc_html_e( 'last 30 days', 'autonomous-content-bot' ); ?></span>
                </div>
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 15px 20px; border-radius: 4px;">
                    <strong><?php esc_html_e( 'Auto-Refresh', 'autonomous-content-bot' ); ?></strong>
                    <div style="font-size: 24px; font-weight: bold;">
                        <?php if ( $settings['enable_scheduled_refresh'] ) : ?>
                            <span style="color: #00a32a;">✓</span>
                        <?php else : ?>
                            <span style="color: #50575e;">—</span>
                        <?php endif; ?>
                    </div>
                    <span style="font-size: 12px; color: #50575e;"><?php echo $settings['enable_scheduled_refresh'] ? esc_html( ucfirst( $settings['refresh_frequency'] ) ) : esc_html__( 'Disabled', 'autonomous-content-bot' ); ?></span>
                </div>
            </div>

            <!-- Tabs -->
            <nav class="nav-tab-wrapper" style="margin-bottom: 20px;">
                <a href="<?php echo esc_url( $this->optimizer_url( 'refresh', array( 'tab' => 'queue' ) ) ); ?>" class="nav-tab <?php echo 'queue' === $current_tab ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Queue', 'autonomous-content-bot' ); ?>
                    <?php if ( $stats['queue_pending'] > 0 ) : ?>
                        <span class="count">(<?php echo esc_html( $stats['queue_pending'] ); ?>)</span>
                    <?php endif; ?>
                </a>
                <a href="<?php echo esc_url( $this->optimizer_url( 'refresh', array( 'tab' => 'candidates' ) ) ); ?>" class="nav-tab <?php echo 'candidates' === $current_tab ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Find Candidates', 'autonomous-content-bot' ); ?>
                </a>
                <a href="<?php echo esc_url( $this->optimizer_url( 'refresh', array( 'tab' => 'history' ) ) ); ?>" class="nav-tab <?php echo 'history' === $current_tab ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'History', 'autonomous-content-bot' ); ?>
                </a>
                <a href="<?php echo esc_url( $this->optimizer_url( 'refresh', array( 'tab' => 'settings' ) ) ); ?>" class="nav-tab <?php echo 'settings' === $current_tab ? 'nav-tab-active' : ''; ?>">
                    <?php esc_html_e( 'Settings', 'autonomous-content-bot' ); ?>
                </a>
            </nav>

            <?php if ( 'queue' === $current_tab ) : ?>
                <!-- Queue Tab -->
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e( 'Refresh Queue', 'autonomous-content-bot' ); ?></h2>

                    <?php
                    $pending_items = array_filter( $queue, function( $item ) {
                        return 'pending' === $item['status'];
                    } );
                    ?>

                    <?php if ( empty( $pending_items ) ) : ?>
                        <p style="color: #50575e;"><?php esc_html_e( 'No posts are currently queued for refresh.', 'autonomous-content-bot' ); ?></p>
                        <p><a href="<?php echo esc_url( $this->optimizer_url( 'refresh', array( 'tab' => 'candidates' ) ) ); ?>" class="button"><?php esc_html_e( 'Find Candidates', 'autonomous-content-bot' ); ?></a></p>
                    <?php else : ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th style="width: 35%;"><?php esc_html_e( 'Post', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e( 'Refresh Type', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 10%;"><?php esc_html_e( 'Priority', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e( 'Queued', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 25%;"><?php esc_html_e( 'Actions', 'autonomous-content-bot' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $pending_items as $item ) : ?>
                                    <tr>
                                        <td>
                                            <strong><a href="<?php echo esc_url( get_edit_post_link( $item['post_id'] ) ); ?>"><?php echo esc_html( $item['title'] ); ?></a></strong>
                                        </td>
                                        <td><?php echo esc_html( $type_labels[ $item['refresh_type'] ] ?? $item['refresh_type'] ); ?></td>
                                        <td>
                                            <?php
                                            $priority_color = $item['priority'] >= 70 ? '#d63638' : ( $item['priority'] >= 50 ? '#dba617' : '#50575e' );
                                            ?>
                                            <span style="color: <?php echo esc_attr( $priority_color ); ?>; font-weight: 500;"><?php echo esc_html( $item['priority'] ); ?></span>
                                        </td>
                                        <td><?php echo esc_html( human_time_diff( strtotime( $item['queued_at'] ), current_time( 'timestamp' ) ) ); ?> <?php esc_html_e( 'ago', 'autonomous-content-bot' ); ?></td>
                                        <td>
                                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline;">
                                                <input type="hidden" name="action" value="acb_execute_refresh">
                                                <input type="hidden" name="post_id" value="<?php echo esc_attr( $item['post_id'] ); ?>">
                                                <input type="hidden" name="refresh_type" value="<?php echo esc_attr( $item['refresh_type'] ); ?>">
                                                <?php wp_nonce_field( 'acb_execute_refresh_nonce' ); ?>
                                                <button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Refresh Now', 'autonomous-content-bot' ); ?></button>
                                            </form>
                                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline;">
                                                <input type="hidden" name="action" value="acb_remove_from_refresh_queue">
                                                <input type="hidden" name="post_id" value="<?php echo esc_attr( $item['post_id'] ); ?>">
                                                <?php wp_nonce_field( 'acb_remove_from_refresh_queue_nonce' ); ?>
                                                <button type="submit" class="button button-small"><?php esc_html_e( 'Remove', 'autonomous-content-bot' ); ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

            <?php elseif ( 'candidates' === $current_tab ) : ?>
                <!-- Candidates Tab -->
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="margin: 0;"><?php esc_html_e( 'Refresh Candidates', 'autonomous-content-bot' ); ?></h2>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <input type="hidden" name="action" value="acb_scan_refresh_candidates">
                            <?php wp_nonce_field( 'acb_scan_refresh_candidates_nonce' ); ?>
                            <button type="submit" class="button"><?php esc_html_e( 'Rescan', 'autonomous-content-bot' ); ?></button>
                        </form>
                    </div>

                    <?php if ( $scan_results && ! empty( $scan_results['candidates'] ) ) : ?>
                        <p><?php printf( esc_html__( 'Found %d posts that could benefit from a refresh. Last scanned: %s', 'autonomous-content-bot' ), $scan_results['total_found'], $scan_results['scanned_at'] ); ?></p>

                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th style="width: 30%;"><?php esc_html_e( 'Post', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 10%;"><?php esc_html_e( 'Score', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e( 'Suggested Type', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 30%;"><?php esc_html_e( 'Reasons', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e( 'Actions', 'autonomous-content-bot' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( array_slice( $scan_results['candidates'], 0, 30 ) as $candidate ) : ?>
                                    <tr>
                                        <td>
                                            <strong><a href="<?php echo esc_url( get_edit_post_link( $candidate['post_id'] ) ); ?>"><?php echo esc_html( $candidate['title'] ); ?></a></strong>
                                            <div style="font-size: 11px; color: #50575e;">
                                                <?php esc_html_e( 'Last modified:', 'autonomous-content-bot' ); ?>
                                                <?php echo esc_html( human_time_diff( strtotime( $candidate['last_modified'] ), current_time( 'timestamp' ) ) ); ?>
                                                <?php esc_html_e( 'ago', 'autonomous-content-bot' ); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $score = $candidate['score']['total'];
                                            $score_color = $score >= 70 ? '#d63638' : ( $score >= 50 ? '#dba617' : '#135e96' );
                                            ?>
                                            <span style="color: <?php echo esc_attr( $score_color ); ?>; font-weight: bold; font-size: 16px;"><?php echo esc_html( $score ); ?></span>
                                        </td>
                                        <td><?php echo esc_html( $type_labels[ $candidate['suggested_type'] ] ?? $candidate['suggested_type'] ); ?></td>
                                        <td>
                                            <ul style="margin: 0; padding-left: 15px; font-size: 12px;">
                                                <?php foreach ( array_slice( $candidate['reasons'], 0, 3 ) as $reason ) : ?>
                                                    <li><?php echo esc_html( $reason ); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </td>
                                        <td>
                                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                                <input type="hidden" name="action" value="acb_queue_refresh">
                                                <input type="hidden" name="post_id" value="<?php echo esc_attr( $candidate['post_id'] ); ?>">
                                                <input type="hidden" name="refresh_type" value="<?php echo esc_attr( $candidate['suggested_type'] ); ?>">
                                                <?php wp_nonce_field( 'acb_queue_refresh_nonce' ); ?>
                                                <button type="submit" class="button button-small"><?php esc_html_e( 'Add to Queue', 'autonomous-content-bot' ); ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p style="color: #50575e;"><?php esc_html_e( 'Click "Rescan" to find content that needs refreshing.', 'autonomous-content-bot' ); ?></p>
                    <?php endif; ?>
                </div>

            <?php elseif ( 'history' === $current_tab ) : ?>
                <!-- History Tab -->
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e( 'Refresh History', 'autonomous-content-bot' ); ?></h2>

                    <?php if ( empty( $history ) ) : ?>
                        <p style="color: #50575e;"><?php esc_html_e( 'No refresh history yet.', 'autonomous-content-bot' ); ?></p>
                    <?php else : ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th style="width: 30%;"><?php esc_html_e( 'Post', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e( 'Type', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 15%;"><?php esc_html_e( 'Date', 'autonomous-content-bot' ); ?></th>
                                    <th style="width: 40%;"><?php esc_html_e( 'Changes', 'autonomous-content-bot' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $history as $entry ) :
                                    $post = get_post( $entry['post_id'] );
                                ?>
                                    <tr>
                                        <td>
                                            <?php if ( $post ) : ?>
                                                <a href="<?php echo esc_url( get_edit_post_link( $entry['post_id'] ) ); ?>"><?php echo esc_html( $post->post_title ); ?></a>
                                            <?php else : ?>
                                                <span style="color: #50575e;"><?php esc_html_e( '(Deleted)', 'autonomous-content-bot' ); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo esc_html( $type_labels[ $entry['refresh_type'] ] ?? $entry['refresh_type'] ); ?></td>
                                        <td><?php echo esc_html( $entry['refreshed_at'] ); ?></td>
                                        <td>
                                            <ul style="margin: 0; padding-left: 15px; font-size: 12px;">
                                                <?php foreach ( $entry['changes'] as $change ) : ?>
                                                    <li><?php echo esc_html( $change ); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

            <?php elseif ( 'settings' === $current_tab ) : ?>
                <!-- Settings Tab -->
                <div style="background: #fff; border: 1px solid #c3c4c7; padding: 20px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e( 'Refresh Settings', 'autonomous-content-bot' ); ?></h2>

                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="acb_save_refresh_settings">
                        <?php wp_nonce_field( 'acb_save_refresh_settings_nonce' ); ?>

                        <table class="form-table">
                            <tbody>
                                <tr>
                                    <th scope="row"><?php esc_html_e( 'Enable Smart Refresh', 'autonomous-content-bot' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="enable_smart_refresh" value="1" <?php checked( $settings['enable_smart_refresh'] ); ?>>
                                            <?php esc_html_e( 'Enable the smart content refresh system', 'autonomous-content-bot' ); ?>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"><?php esc_html_e( 'Scheduled Refresh', 'autonomous-content-bot' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="enable_scheduled_refresh" value="1" <?php checked( $settings['enable_scheduled_refresh'] ); ?>>
                                            <?php esc_html_e( 'Automatically refresh content on schedule', 'autonomous-content-bot' ); ?>
                                        </label>
                                        <br><br>
                                        <label>
                                            <?php esc_html_e( 'Frequency:', 'autonomous-content-bot' ); ?>
                                            <select name="refresh_frequency">
                                                <option value="daily" <?php selected( $settings['refresh_frequency'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'autonomous-content-bot' ); ?></option>
                                                <option value="weekly" <?php selected( $settings['refresh_frequency'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'autonomous-content-bot' ); ?></option>
                                                <option value="monthly" <?php selected( $settings['refresh_frequency'], 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'autonomous-content-bot' ); ?></option>
                                            </select>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"><label for="stale_threshold_days"><?php esc_html_e( 'Stale Content Threshold', 'autonomous-content-bot' ); ?></label></th>
                                    <td>
                                        <input type="number" name="stale_threshold_days" id="stale_threshold_days" value="<?php echo esc_attr( $settings['stale_threshold_days'] ); ?>" min="30" max="365" class="small-text"> <?php esc_html_e( 'days', 'autonomous-content-bot' ); ?>
                                        <p class="description"><?php esc_html_e( 'Content not updated within this period is considered stale.', 'autonomous-content-bot' ); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"><label for="max_refreshes_per_run"><?php esc_html_e( 'Max Refreshes Per Run', 'autonomous-content-bot' ); ?></label></th>
                                    <td>
                                        <input type="number" name="max_refreshes_per_run" id="max_refreshes_per_run" value="<?php echo esc_attr( $settings['max_refreshes_per_run'] ); ?>" min="1" max="20" class="small-text">
                                        <p class="description"><?php esc_html_e( 'Maximum posts to refresh per scheduled run.', 'autonomous-content-bot' ); ?></p>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"><?php esc_html_e( 'Refresh Options', 'autonomous-content-bot' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="auto_detect_stale" value="1" <?php checked( $settings['auto_detect_stale'] ); ?>>
                                            <?php esc_html_e( 'Auto-detect stale content', 'autonomous-content-bot' ); ?>
                                        </label><br>
                                        <label>
                                            <input type="checkbox" name="require_review" value="1" <?php checked( $settings['require_review'] ); ?>>
                                            <?php esc_html_e( 'Require human review after refresh', 'autonomous-content-bot' ); ?>
                                        </label><br>
                                        <label>
                                            <input type="checkbox" name="notify_on_refresh" value="1" <?php checked( $settings['notify_on_refresh'] ); ?>>
                                            <?php esc_html_e( 'Send email notification after refresh', 'autonomous-content-bot' ); ?>
                                        </label>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <p class="submit">
                            <input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Settings', 'autonomous-content-bot' ); ?>">
                        </p>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Handle saving refresh settings.
     */
    public function handle_save_refresh_settings() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_save_refresh_settings_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $manager = ACB_Content_Refresh_Manager::instance();

        $new_settings = array(
            'enable_smart_refresh'     => ! empty( $_POST['enable_smart_refresh'] ),
            'enable_scheduled_refresh' => ! empty( $_POST['enable_scheduled_refresh'] ),
            'refresh_frequency'        => sanitize_text_field( $_POST['refresh_frequency'] ?? 'weekly' ),
            'stale_threshold_days'     => max( 30, min( 365, absint( $_POST['stale_threshold_days'] ?? 180 ) ) ),
            'max_refreshes_per_run'    => max( 1, min( 20, absint( $_POST['max_refreshes_per_run'] ?? 3 ) ) ),
            'auto_detect_stale'        => ! empty( $_POST['auto_detect_stale'] ),
            'require_review'           => ! empty( $_POST['require_review'] ),
            'notify_on_refresh'        => ! empty( $_POST['notify_on_refresh'] ),
        );

        $manager->save_settings( $new_settings );

        wp_redirect( $this->optimizer_url( 'refresh', array( 'tab' => 'settings', 'status' => 'settings_saved' ) ) );
        exit;
    }

    /**
     * Handle scan for refresh candidates.
     */
    public function handle_scan_refresh_candidates() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_scan_refresh_candidates_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $manager = ACB_Content_Refresh_Manager::instance();
        $results = $manager->scan_for_refresh_candidates( true );

        wp_redirect( $this->optimizer_url( 'refresh', array( 'tab' => 'candidates', 'status' => 'scan_complete', 'found' => count( $results['candidates'] ) ) ) );
        exit;
    }

    /**
     * Handle queue refresh.
     */
    public function handle_queue_refresh() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_queue_refresh_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $refresh_type = sanitize_text_field( $_POST['refresh_type'] ?? 'seo_update' );

        if ( $post_id ) {
            $manager = ACB_Content_Refresh_Manager::instance();
            $manager->add_to_queue( $post_id, $refresh_type );
        }

        wp_redirect( $this->optimizer_url( 'refresh', array( 'tab' => 'queue', 'status' => 'queued' ) ) );
        exit;
    }

    /**
     * Handle execute refresh.
     */
    public function handle_execute_refresh() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_execute_refresh_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );
        $refresh_type = sanitize_text_field( $_POST['refresh_type'] ?? 'seo_update' );

        $status = 'refresh_failed';
        if ( $post_id ) {
            $manager = ACB_Content_Refresh_Manager::instance();
            $result = $manager->execute_refresh( $post_id, $refresh_type );
            if ( $result['success'] ) {
                $status = 'refreshed';
            }
        }

        wp_redirect( $this->optimizer_url( 'refresh', array( 'tab' => 'queue', 'status' => $status ) ) );
        exit;
    }

    /**
     * Handle remove from refresh queue.
     */
    public function handle_remove_from_refresh_queue() {
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'acb_remove_from_refresh_queue_nonce' ) ) {
            wp_die( 'Security check failed' );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Permission denied' );
        }

        $post_id = absint( $_POST['post_id'] ?? 0 );

        if ( $post_id ) {
            $manager = ACB_Content_Refresh_Manager::instance();
            $manager->remove_from_queue( $post_id );
        }

        wp_redirect( $this->optimizer_url( 'refresh', array( 'tab' => 'queue', 'status' => 'removed' ) ) );
        exit;
    }
}

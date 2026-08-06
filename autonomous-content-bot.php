<?php
/**
 * Plugin Name: Autonomous Content Bot
 * Plugin URI: https://example.com/autonomous-content-bot
 * Description: An AI-powered content generation plugin that analyzes existing content, generates new articles using LLMs, creates images, and publishes drafts automatically. Now with Content Planning, Schema Markup, and Performance-Based Re-optimization.
 * Version: 2.2.0
 * Author: Autonomous Content Bot Team
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: autonomous-content-bot
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 8.2
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants
define( 'ACB_VERSION', '2.2.0' );
define( 'ACB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ACB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class
 */
final class Autonomous_Content_Bot {

    /**
     * Single instance of the class
     *
     * @var Autonomous_Content_Bot
     */
    private static $instance = null;

    /**
     * Plugin options
     *
     * @var array
     */
    private $options = array();

    /**
     * Get single instance of the class
     *
     * @return Autonomous_Content_Bot
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
        $this->options = get_option( 'acb_settings', $this->get_default_options() );
    }

    /**
     * Load required files
     */
    private function load_dependencies() {
        require_once ACB_PLUGIN_DIR . 'includes/security/class-acb-crypto-helper.php';

        error_log('ACB: Loading includes/class-content-state.php');
        require_once ACB_PLUGIN_DIR . 'includes/class-content-state.php';
        error_log('ACB: Loaded includes/class-content-state.php');

        // Load LLM provider classes (Strategy pattern)
        error_log('ACB: Loading includes/llm-providers/interface-llm-provider.php');
        require_once ACB_PLUGIN_DIR . 'includes/llm-providers/interface-llm-provider.php';
        error_log('ACB: Loaded includes/llm-providers/interface-llm-provider.php');
        error_log('ACB: Loading includes/llm-providers/class-base-llm-provider.php');
        require_once ACB_PLUGIN_DIR . 'includes/llm-providers/class-base-llm-provider.php';
        error_log('ACB: Loaded includes/llm-providers/class-base-llm-provider.php');
        error_log('ACB: Loading includes/llm-providers/class-openai-client.php');
        require_once ACB_PLUGIN_DIR . 'includes/llm-providers/class-openai-client.php';
        error_log('ACB: Loaded includes/llm-providers/class-openai-client.php');
        error_log('ACB: Loading includes/llm-providers/class-anthropic-client.php');
        require_once ACB_PLUGIN_DIR . 'includes/llm-providers/class-anthropic-client.php';
        error_log('ACB: Loaded includes/llm-providers/class-anthropic-client.php');
        error_log('ACB: Loading includes/llm-providers/class-google-client.php');
        require_once ACB_PLUGIN_DIR . 'includes/llm-providers/class-google-client.php';
        error_log('ACB: Loaded includes/llm-providers/class-google-client.php');

        // Load main LLM client (Factory pattern)
        error_log('ACB: Loading includes/class-llm-client.php');
        require_once ACB_PLUGIN_DIR . 'includes/class-llm-client.php';
        error_log('ACB: Loaded includes/class-llm-client.php');
        error_log('ACB: Loading includes/class-base-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/class-base-agent.php';
        error_log('ACB: Loaded includes/class-base-agent.php');
        error_log('ACB: Loading includes/class-orchestrator.php');
        require_once ACB_PLUGIN_DIR . 'includes/class-orchestrator.php';
        error_log('ACB: Loaded includes/class-orchestrator.php');

        // Load content generation agents
        error_log('ACB: Loading includes/agents/class-content-analysis-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-content-analysis-agent.php';
        error_log('ACB: Loaded includes/agents/class-content-analysis-agent.php');
        error_log('ACB: Loading includes/agents/class-topic-selection-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-topic-selection-agent.php';
        error_log('ACB: Loaded includes/agents/class-topic-selection-agent.php');
        error_log('ACB: Loading includes/agents/class-seo-analysis-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-seo-analysis-agent.php';
        error_log('ACB: Loaded includes/agents/class-seo-analysis-agent.php');
        error_log('ACB: Loading includes/agents/class-article-generation-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-article-generation-agent.php';
        error_log('ACB: Loaded includes/agents/class-article-generation-agent.php');
        error_log('ACB: Loading includes/agents/class-fact-checking-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-fact-checking-agent.php';
        error_log('ACB: Loaded includes/agents/class-fact-checking-agent.php');
        error_log('ACB: Loading includes/agents/class-image-prompt-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-image-prompt-agent.php';
        error_log('ACB: Loaded includes/agents/class-image-prompt-agent.php');
        error_log('ACB: Loading includes/agents/class-image-generation-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-image-generation-agent.php';
        error_log('ACB: Loaded includes/agents/class-image-generation-agent.php');
        error_log('ACB: Loading includes/agents/class-content-critique-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-content-critique-agent.php';
        error_log('ACB: Loaded includes/agents/class-content-critique-agent.php');
        error_log('ACB: Loading includes/agents/class-wordpress-publisher-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-wordpress-publisher-agent.php';
        error_log('ACB: Loaded includes/agents/class-wordpress-publisher-agent.php');

        // Load analytics and optimization agents
        error_log('ACB: Loading includes/agents/class-analytics-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-analytics-agent.php';
        error_log('ACB: Loaded includes/agents/class-analytics-agent.php');
        error_log('ACB: Loading includes/agents/class-content-refresh-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-content-refresh-agent.php';
        error_log('ACB: Loaded includes/agents/class-content-refresh-agent.php');
        error_log('ACB: Loading includes/agents/class-internal-linking-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-internal-linking-agent.php';
        error_log('ACB: Loaded includes/agents/class-internal-linking-agent.php');
        error_log('ACB: Loading includes/agents/class-social-promotion-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-social-promotion-agent.php';
        error_log('ACB: Loaded includes/agents/class-social-promotion-agent.php');
        error_log('ACB: Loading includes/agents/class-serp-strategy-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-serp-strategy-agent.php';
        error_log('ACB: Loaded includes/agents/class-serp-strategy-agent.php');
        error_log('ACB: Loading includes/agents/class-content-brief-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-content-brief-agent.php';
        error_log('ACB: Loaded includes/agents/class-content-brief-agent.php');
        error_log('ACB: Loading includes/agents/class-competitor-analysis-agent.php');
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-competitor-analysis-agent.php';
        error_log('ACB: Loaded includes/agents/class-competitor-analysis-agent.php');

        // Load error detector
        error_log('ACB: Loading acb-error-detector.php');
        require_once ACB_PLUGIN_DIR . 'acb-error-detector.php';
        error_log('ACB: Loaded acb-error-detector.php');

        // Load new features
        error_log('ACB: Loading includes/class-content-planner.php');
        require_once ACB_PLUGIN_DIR . 'includes/class-content-planner.php';
        error_log('ACB: Loaded includes/class-content-planner.php');
        error_log('ACB: Loading includes/class-google-ads-client.php');
        require_once ACB_PLUGIN_DIR . 'includes/class-google-ads-client.php';
        error_log('ACB: Loaded includes/class-google-ads-client.php');
        error_log('ACB: Loading includes/admin/class-content-planner-page.php');
        require_once ACB_PLUGIN_DIR . 'includes/admin/class-content-planner-page.php';
        error_log('ACB: Loaded includes/admin/class-content-planner-page.php');
        error_log('ACB: Loading includes/class-schema-generator.php');
        require_once ACB_PLUGIN_DIR . 'includes/class-schema-generator.php';
        error_log('ACB: Loaded includes/class-schema-generator.php');

        // Load TOC Agent
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-table-of-contents-agent.php';

        // Load Onboarding Wizard
        require_once ACB_PLUGIN_DIR . 'includes/admin/class-acb-onboarding-wizard.php';

        // Load Content Cockpit
        require_once ACB_PLUGIN_DIR . 'includes/admin/class-acb-content-cockpit.php';

        // Load Admin Notice Scope (ACBP-JOURNEY1 issue 5: suppress
        // foreign admin_notices on ACBP's own full-screen pages).
        require_once ACB_PLUGIN_DIR . 'includes/admin/class-acb-notice-scope.php';

        // Load AEO Module
        error_log('ACB: Loading includes/aeo/class-aeo-module.php');
        require_once ACB_PLUGIN_DIR . 'includes/aeo/class-aeo-module.php';
        error_log('ACB: Loaded includes/aeo/class-aeo-module.php');

        // Load Customers module (DB only in Phase 1)
        error_log('ACB: Loading includes/customers/class-acb-customer-db.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-db.php';
        error_log('ACB: Loaded includes/customers/class-acb-customer-db.php');

        // Load Customers module (Phase 2)
        error_log('ACB: Loading includes/customers/class-acb-customer-manager.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-manager.php';
        error_log('ACB: Loaded includes/customers/class-acb-customer-manager.php');
        error_log('ACB: Loading includes/customers/class-acb-quota-manager.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-quota-manager.php';
        error_log('ACB: Loaded includes/customers/class-acb-quota-manager.php');
        error_log('ACB: Loading includes/customers/class-acb-customer-suggestions.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-suggestions.php';
        error_log('ACB: Loaded includes/customers/class-acb-customer-suggestions.php');

        // Load Customers module (Phase 3)
        error_log('ACB: Loading includes/customers/class-acb-pairing-manager.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-pairing-manager.php';
        error_log('ACB: Loaded includes/customers/class-acb-pairing-manager.php');
        error_log('ACB: Loading includes/customers/class-acb-customers-rest.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customers-rest.php';
        error_log('ACB: Loaded includes/customers/class-acb-customers-rest.php');

        // Load Customers module (Phase 4)
        error_log('ACB: Loading includes/customers/class-acb-customer-scan-adapter.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-scan-adapter.php';
        error_log('ACB: Loaded includes/customers/class-acb-customer-scan-adapter.php');
        error_log('ACB: Loading includes/customers/class-acb-customer-scans.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-scans.php';
        error_log('ACB: Loaded includes/customers/class-acb-customer-scans.php');

        // Load Customers module (Phase 5)
        error_log('ACB: Loading includes/customers/class-acb-remote-connector.php');
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-remote-connector.php';
        error_log('ACB: Loaded includes/customers/class-acb-remote-connector.php');

        // Load Customers module (Phase 6)
        error_log('ACB: Loading includes/admin/class-acb-customers-page.php');
        require_once ACB_PLUGIN_DIR . 'includes/admin/class-acb-customers-page.php';
        error_log('ACB: Loaded includes/admin/class-acb-customers-page.php');

        // Customer article pipeline stack: article runs, publication gate, client API
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-article-run-db.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-article-run.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-publication-gate.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-delivery-accounting.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-roles.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-article-pipeline-config.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-connector-readback.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-site-guard.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-model-resolution.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-article-section-plan.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-article-body-gate.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-research-packet.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-article-generator.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-hebrew-review.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-stock-images.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-m12-candidate-loader.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m12-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m12-image-readback-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-article-run-delivery-evidence.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m12-review-delivery-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-delivery-policy.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m12-delivery-record-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-yoast-seo-gate.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-yoast-readability-gate.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m12-yoast-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m11-completion-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-content-artifact-cleanup.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m11-polish-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-brand-persona-config.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-aeo-reader-gate.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-brand-persona-gate.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-brand-persona-rewrite.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m11-persona-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-duplicate-h2-fix.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-m11-final-client-confirmation-pipeline.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-article-pipeline.php';
        // Customer modules: customer-specific classes load only via the
        // config-driven registry (option acb_customer_modules). Loading
        // happens here — the exact position of the former hard require —
        // so the load order for an enabled module is unchanged.
        require_once ACB_PLUGIN_DIR . 'includes/class-acb-customer-modules.php';
        ACB_Customer_Modules::maybe_migrate();
        ACB_Customer_Modules::load_enabled();
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-customer-profile.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-scanner.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-recommender.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-optimizer.php';
        require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-rest.php';
        require_once ACB_PLUGIN_DIR . 'includes/admin/class-acb-client-portal.php';
        require_once ACB_PLUGIN_DIR . 'includes/admin/class-acb-runs-page.php';
        require_once ACB_PLUGIN_DIR . 'includes/agents/class-hebrew-editorial-agent.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Admin hooks
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_init', array( $this, 'maybe_upgrade_aeo_db' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );

        // Frontend hooks
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_styles' ) );

        // Cron hooks
        add_action( 'acb_generation_cron', array( $this, 'run_scheduled_generation' ) );
        add_action( 'acb_process_scheduled_social_post', array( 'ACB_Social_Promotion_Agent', 'process_scheduled_post' ) );
        add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) );

        // Activation/Deactivation: NOT registered here (ACBP-RC1 fix). See
        // acb_activate_plugin()/acb_deactivate_plugin() near the bottom of
        // this file for why and the real-WordPress-activation defect this
        // replaces.

        // AJAX handlers
        add_action( 'wp_ajax_acb_manual_run', array( $this, 'handle_manual_run' ) );
        add_action( 'wp_ajax_acb_get_run_status', array( $this, 'handle_get_run_status' ) );
        add_action( 'wp_ajax_acb_test_connection', array( $this, 'handle_test_connection' ) );
        add_action( 'wp_ajax_acb_test_social_connection', array( $this, 'handle_test_social_connection' ) );
        add_action( 'wp_ajax_acb_keyword_metrics', array( $this, 'ajax_keyword_metrics' ) );
        add_action( 'wp_ajax_acb_debug_test', array( $this, 'handle_debug_test' ) );
        
        // Initialize AEO Module
        add_action( 'init', array( 'ACB_AEO_Module', 'instance' ) );

        // Initialize Onboarding Wizard
        add_action( 'init', array( 'ACB_Onboarding_Wizard', 'instance' ) );

        // Initialize Content Cockpit
        add_action( 'init', array( 'ACB_Content_Cockpit', 'instance' ) );

        // Initialize Admin Notice Scope (ACBP-JOURNEY1 issue 5)
        add_action( 'init', array( 'ACB_Notice_Scope', 'instance' ) );

        // Customers DB upgrade hook. Hooked to 'init', not 'plugins_loaded'
        // (ACBP-RC2 fix): this registration call itself only runs from
        // inside acb_init(), which IS the 'plugins_loaded' callback, so
        // registering another 'plugins_loaded' callback from here is too
        // late for the current request's pass (identical root cause to the
        // ACBP-RC1 activation-hook defect). 'init' always fires strictly
        // after 'plugins_loaded' completes, so registering it here is safe
        // and matches the working pattern already used 3 lines above/below
        // in this same function (AEO Module / Onboarding Wizard / Content
        // Cockpit are all correctly hooked to 'init' from this exact
        // location).
        add_action( 'init', array( $this, 'maybe_upgrade_customers_db' ) );

        // Quota rollover cron
        add_action( 'acb_daily_quota_rollover', array( 'ACB_Quota_Manager', 'reset_all_for_new_month' ) );
        add_action( 'init', array( 'ACB_Quota_Manager', 'ensure_daily_cron' ) );

        // Customers REST routes
        add_action( 'rest_api_init', array( 'ACB_Customers_REST', 'register_routes' ) );

        // Client REST routes (tenant-scoped)
        add_action( 'rest_api_init', array( 'ACB_Client_REST', 'register_routes' ) );
    }

    /**
     * Get default options
     *
     * @return array
     */
    private function get_default_options() {
        return array(
            // API Keys
            'openai_api_key'     => '',
            'anthropic_api_key'  => '',
            'google_api_key'     => '',
            'image_api_key'      => '',
            'pexels_api_key'     => '',
            'unsplash_api_key'   => '',

            // Model Configuration
            'llm_provider'       => 'openai',
            'power_model'        => 'gpt-4.1',
            'speed_model'        => 'gpt-4.1-mini',
            'image_provider'     => 'openai',
            'image_model'        => 'dall-e-3',

            // Image Fallback Settings
            'enable_image_fallback' => true,

            // Cron Settings
            'cron_enabled'       => false,
            'cron_frequency'     => 'daily',
            'posts_per_run'      => 1,

            // Generation Settings
            'dry_run'            => false,
            'admin_email'        => get_option( 'admin_email' ),
            'min_word_count'     => 800,
            'max_word_count'     => 1500,
            'post_type'          => 'post',
            'content_language'   => 'English',

            // Analytics Settings
            'enable_analytics'           => false,
            'ga_property_id'             => '',
            'ga_credentials_json'        => '',
            'gsc_site_url'               => get_site_url(),
            'google_ads_developer_token'   => '',
            'google_ads_customer_id'       => '',
            'google_ads_login_customer_id' => '',
            'google_ads_client_id'         => '',
            'google_ads_client_secret'     => '',
            'google_ads_refresh_token'     => '',
            'enable_keyword_intelligence'  => false,
            'enable_content_refresh'     => false,
            'enable_internal_linking'    => false,
            'enable_fact_checking'       => false,
            'enable_content_brief'       => false,
            'enable_competitor_analysis' => false,
            'enable_serp_strategy'       => false,
            'competitor_urls'            => '',
            'enable_value_gate'          => false,

            // Social Promotion Settings
            'enable_social_promotion'    => false,
            'enable_twitter_promotion'   => false,
            'twitter_api_key'            => '',
            'twitter_api_secret'         => '',
            'twitter_access_token'       => '',
            'twitter_access_secret'      => '',
            'social_promotion_twitter_delay' => 0,

            'enable_linkedin_promotion'  => false,
            'linkedin_access_token'      => '',
            'linkedin_person_urn'        => '',
            'social_promotion_linkedin_delay' => 0,

            'enable_facebook_promotion'      => false,
            'facebook_page_id'               => '',
            'facebook_page_access_token'     => '',
            'social_promotion_facebook_delay' => 0,

            'enable_instagram_promotion'     => false,
            'instagram_business_id'          => '',
            'social_promotion_instagram_delay' => 0,

            // Schema Markup Settings
            'enable_schema_markup'      => true,
            'schema_type'               => 'Article',

            // Performance Re-optimization Settings
            'enable_reoptimization'     => false,
            'reopt_min_sessions'        => 100,
            'reopt_max_bounce_rate'     => 70,
            'reopt_auto_rewrite'        => false,

            // Image count
            'images_per_post'    => 3,
            'prefer_stock_photos' => false,

            // Logging
            'enable_logging'     => true,
            'log_level'          => 'info',
            'enable_debug'       => false,

            // Targeted LLM Keywords
            'targeted_llm_keywords' => '',
        );
    }

    /**
     * Add admin menu
     * Content AI is the unified top-level page with tabbed navigation
     */
    public function add_admin_menu() {
        // Main menu page - Content AI (unified hub)
        add_menu_page(
            __( 'Content AI', 'autonomous-content-bot' ),
            __( 'Content AI', 'autonomous-content-bot' ),
            'manage_options',
            'acb-cockpit',
            array( 'ACB_Content_Cockpit', 'render_page' ),
            'dashicons-robot',
            30
        );

        // Submenu: Dashboard (duplicate of main for cleaner navigation)
        add_submenu_page(
            'acb-cockpit',
            __( 'Dashboard', 'autonomous-content-bot' ),
            __( 'Dashboard', 'autonomous-content-bot' ),
            'manage_options',
            'acb-cockpit',
            array( 'ACB_Content_Cockpit', 'render_page' )
        );

        // Submenu: Optimizer (AEO pages rendered via tabs)
        add_submenu_page(
            'acb-cockpit',
            __( 'Optimizer', 'autonomous-content-bot' ),
            __( 'Optimizer', 'autonomous-content-bot' ),
            'manage_options',
            'acb-optimizer',
            array( 'ACB_Content_Cockpit', 'render_optimizer_page' )
        );

        // Submenu: Planner
        add_submenu_page(
            'acb-cockpit',
            __( 'Planner', 'autonomous-content-bot' ),
            __( 'Planner', 'autonomous-content-bot' ),
            'manage_options',
            'acb-planner',
            array( 'ACB_Content_Cockpit', 'render_planner_page' )
        );

        // Submenu: Settings
        add_submenu_page(
            'acb-cockpit',
            __( 'Settings', 'autonomous-content-bot' ),
            __( 'Settings', 'autonomous-content-bot' ),
            'manage_options',
            'acb-settings',
            array( 'ACB_Content_Cockpit', 'render_settings_page' )
        );

        // Submenu: Logs
        add_submenu_page(
            'acb-cockpit',
            __( 'Logs', 'autonomous-content-bot' ),
            __( 'Logs', 'autonomous-content-bot' ),
            'manage_options',
            'acb-logs',
            array( 'ACB_Content_Cockpit', 'render_logs_page' )
        );

        // Hidden legacy route for backwards compatibility
        add_submenu_page(
            null,
            __( 'Settings', 'autonomous-content-bot' ),
            __( 'Settings', 'autonomous-content-bot' ),
            'manage_options',
            'autonomous-content-bot',
            array( $this, 'render_admin_page' )
        );

        // Hidden legacy route for old planner URL
        add_submenu_page(
            null,
            __( 'Content Planner', 'autonomous-content-bot' ),
            __( 'Content Planner', 'autonomous-content-bot' ),
            'manage_options',
            'acb_planner',
            array( 'ACB_Content_Planner_Page', 'render' )
        );

        // ACB Customers (separate top-level menu)
        if ( class_exists( 'ACB_Customers_Page' ) ) {
            ACB_Customers_Page::register_menu();
        }

        if ( class_exists( 'ACB_Client_Portal' ) ) {
            ACB_Client_Portal::register_menu();
        }

        if ( class_exists( 'ACB_Runs_Page' ) ) {
            ACB_Runs_Page::register_menu();
        }
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting( 'acb_settings_group', 'acb_settings', array( $this, 'sanitize_settings' ) );

        // API Keys Section
        add_settings_section(
            'acb_api_section',
            __( 'API Configuration', 'autonomous-content-bot' ),
            array( $this, 'render_api_section' ),
            'acb_api_section'
        );

        add_settings_field(
            'llm_provider',
            __( 'LLM Provider', 'autonomous-content-bot' ),
            array( $this, 'render_llm_provider_field' ),
            'acb_api_section',
            'acb_api_section'
        );

        add_settings_field(
            'openai_api_key',
            __( 'OpenAI API Key', 'autonomous-content-bot' ),
            array( $this, 'render_api_key_field' ),
            'acb_api_section',
            'acb_api_section',
            array( 'key' => 'openai_api_key', 'provider' => 'openai' )
        );

        add_settings_field(
            'anthropic_api_key',
            __( 'Anthropic API Key', 'autonomous-content-bot' ),
            array( $this, 'render_api_key_field' ),
            'acb_api_section',
            'acb_api_section',
            array( 'key' => 'anthropic_api_key', 'provider' => 'anthropic' )
        );

        add_settings_field(
            'google_api_key',
            __( 'Google AI API Key', 'autonomous-content-bot' ),
            array( $this, 'render_api_key_field' ),
            'acb_api_section',
            'acb_api_section',
            array( 'key' => 'google_api_key', 'provider' => 'google' )
        );

        // Model Selection Section
        add_settings_section(
            'acb_model_section',
            __( 'Model Configuration', 'autonomous-content-bot' ),
            array( $this, 'render_model_section' ),
            'acb_model_section'
        );

        add_settings_field(
            'power_model',
            __( 'Power Model (High Quality)', 'autonomous-content-bot' ),
            array( $this, 'render_model_field' ),
            'acb_model_section',
            'acb_model_section',
            array( 'key' => 'power_model', 'type' => 'power' )
        );

        add_settings_field(
            'speed_model',
            __( 'Speed Model (Fast/Cheap)', 'autonomous-content-bot' ),
            array( $this, 'render_model_field' ),
            'acb_model_section',
            'acb_model_section',
            array( 'key' => 'speed_model', 'type' => 'speed' )
        );

        // Image Generation Section
        add_settings_section(
            'acb_image_section',
            __( 'Image Generation', 'autonomous-content-bot' ),
            array( $this, 'render_image_section' ),
            'acb_image_section'
        );

        add_settings_field(
            'image_provider',
            __( 'Image Provider', 'autonomous-content-bot' ),
            array( $this, 'render_image_provider_field' ),
            'acb_image_section',
            'acb_image_section'
        );

        add_settings_field(
            'image_api_key',
            __( 'Image API Key', 'autonomous-content-bot' ),
            array( $this, 'render_api_key_field' ),
            'acb_image_section',
            'acb_image_section',
            array( 'key' => 'image_api_key', 'provider' => 'image' )
        );

        add_settings_field(
            'images_per_post',
            __( 'Images Per Post', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_image_section',
            'acb_image_section',
            array(
                'key'         => 'images_per_post',
                'min'         => 1,
                'max'         => 10,
                'description' => __( 'Number of images to generate per article (default: 3).', 'autonomous-content-bot' ),
            )
        );

        add_settings_field(
            'enable_image_fallback',
            __( 'Enable Fallback to Stock Photos', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_image_section',
            'acb_image_section',
            array(
                'key' => 'enable_image_fallback',
                'description' => __( 'If AI image generation fails, try Pexels/Unsplash for royalty-free images.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'prefer_stock_photos',
            __( 'Prioritize Open Source Images', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_image_section',
            'acb_image_section',
            array(
                'key' => 'prefer_stock_photos',
                'description' => __( 'Try Pexels/Unsplash first before AI generation. Reduces costs and uses royalty-free images when available.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'pexels_api_key',
            __( 'Pexels API Key', 'autonomous-content-bot' ),
            array( $this, 'render_api_key_field' ),
            'acb_image_section',
            'acb_image_section',
            array( 'key' => 'pexels_api_key', 'provider' => 'pexels' )
        );

        add_settings_field(
            'unsplash_api_key',
            __( 'Unsplash API Key', 'autonomous-content-bot' ),
            array( $this, 'render_api_key_field' ),
            'acb_image_section',
            'acb_image_section',
            array( 'key' => 'unsplash_api_key', 'provider' => 'unsplash' )
        );

        // Scheduling Section
        add_settings_section(
            'acb_cron_section',
            __( 'Scheduling', 'autonomous-content-bot' ),
            array( $this, 'render_cron_section' ),
            'acb_cron_section'
        );

        add_settings_field(
            'cron_enabled',
            __( 'Enable Scheduled Generation', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_cron_section',
            'acb_cron_section',
            array( 'key' => 'cron_enabled' )
        );

        add_settings_field(
            'cron_frequency',
            __( 'Generation Frequency', 'autonomous-content-bot' ),
            array( $this, 'render_frequency_field' ),
            'acb_cron_section',
            'acb_cron_section'
        );

        add_settings_field(
            'posts_per_run',
            __( 'Posts Per Run', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_cron_section',
            'acb_cron_section',
            array( 'key' => 'posts_per_run', 'min' => 1, 'max' => 10 )
        );

        add_settings_field(
            'dry_run',
            __( 'Dry Run Mode', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_cron_section',
            'acb_cron_section',
            array(
                'key' => 'dry_run',
                'description' => __( 'When enabled, only analyzes content and emails topics to admin without generating full articles.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'admin_email',
            __( 'Notification Email', 'autonomous-content-bot' ),
            array( $this, 'render_email_field' ),
            'acb_cron_section',
            'acb_cron_section'
        );

        // Generation Settings Section
        add_settings_section(
            'acb_generation_section',
            __( 'Generation Settings', 'autonomous-content-bot' ),
            array( $this, 'render_generation_section' ),
            'acb_generation_section'
        );

        add_settings_field(
            'min_word_count',
            __( 'Minimum Word Count', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_generation_section',
            'acb_generation_section',
            array( 'key' => 'min_word_count', 'min' => 300, 'max' => 5000 )
        );

        add_settings_field(
            'max_word_count',
            __( 'Maximum Word Count', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_generation_section',
            'acb_generation_section',
            array( 'key' => 'max_word_count', 'min' => 500, 'max' => 10000 )
        );

        add_settings_field(
            'post_type',
            __( 'Content Type', 'autonomous-content-bot' ),
            array( $this, 'render_post_type_field' ),
            'acb_generation_section',
            'acb_generation_section'
        );

        add_settings_field(
            'content_language',
            __( 'Content Language', 'autonomous-content-bot' ),
            array( $this, 'render_content_language_field' ),
            'acb_generation_section',
            'acb_generation_section'
        );

        // Logging Section
        add_settings_section(
            'acb_logging_section',
            __( 'Logging', 'autonomous-content-bot' ),
            array( $this, 'render_logging_section' ),
            'acb_logging_section'
        );

        add_settings_field(
            'enable_logging',
            __( 'Enable Logging', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_logging_section',
            'acb_logging_section',
            array( 'key' => 'enable_logging' )
        );

        add_settings_field(
            'log_level',
            __( 'Log Level', 'autonomous-content-bot' ),
            array( $this, 'render_log_level_field' ),
            'acb_logging_section',
            'acb_logging_section'
        );

        add_settings_field(
            'enable_debug',
            __( 'Enable Debug Mode', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_logging_section',
            'acb_logging_section',
            array(
                'key'         => 'enable_debug',
                'description' => __( 'Enable verbose debug output and diagnostics. Sets log level to Debug automatically.', 'autonomous-content-bot' ),
            )
        );

        // Analytics Section
        add_settings_section(
            'acb_analytics_section',
            __( 'Analytics & Optimization', 'autonomous-content-bot' ),
            array( $this, 'render_analytics_section' ),
            'acb_analytics_section'
        );

        add_settings_field(
            'enable_analytics',
            __( 'Enable Google Analytics Integration', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_analytics',
                'description' => __( 'Connect to Google Analytics for data-driven content strategy.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'ga_property_id',
            __( 'GA4 Property ID', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'ga_property_id',
                'placeholder' => '123456789',
                'description' => __( 'Your Google Analytics 4 Property ID (numeric only).', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'ga_credentials_json',
            __( 'Service Account Credentials (JSON)', 'autonomous-content-bot' ),
            // ACBP-SEC3: dedicated callback, not render_textarea_field() —
            // that function is shared with the non-secret competitor_urls
            // field and must stay untouched (see render_ga_credentials_field()
            // below).
            array( $this, 'render_ga_credentials_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'ga_credentials_json',
                'rows' => 6,
                'description' => __( 'Paste your Google Cloud Service Account JSON credentials here.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'gsc_site_url',
            __( 'Google Search Console Site URL', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'gsc_site_url',
                'placeholder' => 'https://example.com',
                'description' => __( 'Your site URL as registered in Google Search Console.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'enable_keyword_intelligence',
            __( 'Enable Keyword Intelligence', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_keyword_intelligence',
                'description' => __( 'Enrich keyword suggestions with Google Ads Keyword Planner metrics.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'google_ads_developer_token',
            __( 'Google Ads Developer Token', 'autonomous-content-bot' ),
            array( $this, 'render_password_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'google_ads_developer_token',
                'description' => __( 'Developer token from your Google Ads API Center account.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'google_ads_customer_id',
            __( 'Google Ads Customer ID', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'google_ads_customer_id',
                'placeholder' => '1234567890',
                'description' => __( 'Your Google Ads Customer ID (numeric, no dashes).', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'google_ads_login_customer_id',
            __( 'Google Ads Login Customer ID (MCC)', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'google_ads_login_customer_id',
                'placeholder' => '1234567890',
                'description' => __( 'Optional manager account ID for MCC setups.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'google_ads_client_id',
            __( 'Google Ads OAuth Client ID', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'google_ads_client_id',
                'description' => __( 'OAuth client ID for Google Ads API.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'google_ads_client_secret',
            __( 'Google Ads OAuth Client Secret', 'autonomous-content-bot' ),
            array( $this, 'render_password_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'google_ads_client_secret',
                'description' => __( 'OAuth client secret for Google Ads API.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'google_ads_refresh_token',
            __( 'Google Ads Refresh Token', 'autonomous-content-bot' ),
            array( $this, 'render_password_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'google_ads_refresh_token',
                'description' => __( 'Refresh token for Google Ads API access.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'enable_content_refresh',
            __( 'Enable Content Refresh Queue', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_content_refresh',
                'description' => __( 'Automatically identify and queue underperforming content for updates.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'enable_internal_linking',
            __( 'Enable Smart Internal Linking', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_internal_linking',
                'description' => __( 'Automatically add strategic internal links to generated content.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'enable_fact_checking',
            __( 'Enable Fact-Checking & Citations', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_fact_checking',
                'description' => __( 'Automatically verify factual claims and add source citations. Uses web search to validate facts.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'enable_content_brief',
            __( 'Enable Content Brief Generation', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_content_brief',
                'description' => __( 'Generate advanced content briefs before writing (keyword intent, outline, PAA questions, internal link plan). Improves article structure and SEO.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'enable_competitor_analysis',
            __( 'Enable Competitor Analysis', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_competitor_analysis',
                'description' => __( 'Analyze competitor URLs before writing to identify topics, gaps, and differentiation opportunities. Disabled by default (uses bandwidth).', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'enable_serp_strategy',
            __( 'Enable SERP Feature Strategy', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_serp_strategy',
                'description' => __( 'Generate snippet-ready structures (featured paragraphs, lists, tables, FAQs) optimized for Google Featured Snippets.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'competitor_urls',
            __( 'Competitor URLs', 'autonomous-content-bot' ),
            array( $this, 'render_textarea_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'competitor_urls',
                'description' => __( 'Enter competitor URLs to analyze (one per line). Max 3 URLs analyzed per article. Results are cached for 1 hour.', 'autonomous-content-bot' ),
                'rows' => 4,
                'placeholder' => "https://competitor1.com/article\nhttps://competitor2.com/guide"
            )
        );

        add_settings_field(
            'enable_value_gate',
            __( 'Enable Quality Gate (Value Gate)', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_analytics_section',
            array(
                'key' => 'enable_value_gate',
                'description' => __( 'Score generated content for quality before publishing. Low-scoring content stays as draft and skips social promotion. Configure thresholds in AEO → Quality Gate.', 'autonomous-content-bot' )
            )
        );

        // Social Promotion Section
        add_settings_section(
            'acb_social_section',
            __( 'Social Media Promotion', 'autonomous-content-bot' ),
            array( $this, 'render_social_section' ),
            'acb_social_section'
        );

        add_settings_field(
            'enable_social_promotion',
            __( 'Enable Social Promotion', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'enable_social_promotion',
                'description' => __( 'Automatically promote new content on configured social platforms.', 'autonomous-content-bot' )
            )
        );

        // Twitter/X Settings
        add_settings_field(
            'enable_twitter_promotion',
            __( 'Enable X (Twitter) Promotion', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'enable_twitter_promotion' )
        );

        add_settings_field(
            'twitter_api_key',
            __( 'Twitter API Key', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'twitter_api_key' )
        );

        add_settings_field(
            'twitter_api_secret',
            __( 'Twitter API Secret', 'autonomous-content-bot' ),
            array( $this, 'render_password_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'twitter_api_secret' )
        );

        add_settings_field(
            'twitter_access_token',
            __( 'Twitter Access Token', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'twitter_access_token' )
        );

        add_settings_field(
            'twitter_access_secret',
            __( 'Twitter Access Token Secret', 'autonomous-content-bot' ),
            array( $this, 'render_password_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'twitter_access_secret' )
        );

        add_settings_field(
            'social_promotion_twitter_delay',
            __( 'Twitter Post Delay (minutes)', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'social_promotion_twitter_delay',
                'min' => 0,
                'max' => 1440,
                'description' => __( 'Delay posting to Twitter (0 = immediate).', 'autonomous-content-bot' )
            )
        );

        // LinkedIn Settings
        add_settings_field(
            'enable_linkedin_promotion',
            __( 'Enable LinkedIn Promotion', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'enable_linkedin_promotion' )
        );

        add_settings_field(
            'linkedin_access_token',
            __( 'LinkedIn Access Token', 'autonomous-content-bot' ),
            array( $this, 'render_password_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'linkedin_access_token' )
        );

        add_settings_field(
            'linkedin_person_urn',
            __( 'LinkedIn Person URN', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'linkedin_person_urn',
                'placeholder' => 'urn:li:person:ABC123',
                'description' => __( 'Your LinkedIn Person URN (get from /v2/me endpoint).', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'social_promotion_linkedin_delay',
            __( 'LinkedIn Post Delay (minutes)', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'social_promotion_linkedin_delay',
                'min' => 0,
                'max' => 1440,
                'description' => __( 'Delay posting to LinkedIn (0 = immediate).', 'autonomous-content-bot' )
            )
        );

        // Facebook Settings
        add_settings_field(
            'enable_facebook_promotion',
            __( 'Enable Facebook Promotion', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'enable_facebook_promotion' )
        );

        add_settings_field(
            'facebook_page_id',
            __( 'Facebook Page ID', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'facebook_page_id',
                'description' => __( 'Your Facebook Page ID for posting.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'facebook_page_access_token',
            __( 'Facebook Page Access Token', 'autonomous-content-bot' ),
            array( $this, 'render_password_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'facebook_page_access_token',
                'description' => __( 'Long-lived Page Access Token from Meta.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'social_promotion_facebook_delay',
            __( 'Facebook Post Delay (minutes)', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'social_promotion_facebook_delay',
                'min' => 0,
                'max' => 1440,
                'description' => __( 'Delay posting to Facebook (0 = immediate).', 'autonomous-content-bot' )
            )
        );

        // Instagram Settings
        add_settings_field(
            'enable_instagram_promotion',
            __( 'Enable Instagram Promotion', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_social_section',
            'acb_social_section',
            array( 'key' => 'enable_instagram_promotion' )
        );

        add_settings_field(
            'instagram_business_id',
            __( 'Instagram Business ID', 'autonomous-content-bot' ),
            array( $this, 'render_text_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'instagram_business_id',
                'description' => __( 'Instagram Business Account ID linked to your Facebook Page.', 'autonomous-content-bot' )
            )
        );

        add_settings_field(
            'social_promotion_instagram_delay',
            __( 'Instagram Post Delay (minutes)', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_social_section',
            'acb_social_section',
            array(
                'key' => 'social_promotion_instagram_delay',
                'min' => 0,
                'max' => 1440,
                'description' => __( 'Delay posting to Instagram (0 = immediate).', 'autonomous-content-bot' )
            )
        );

        // Schema Markup Section
        add_settings_section(
            'acb_schema_section',
            __( 'Schema Markup', 'autonomous-content-bot' ),
            array( $this, 'render_schema_section' ),
            'acb_analytics_section'
        );

        add_settings_field(
            'enable_schema_markup',
            __( 'Enable Schema Markup', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_analytics_section',
            'acb_schema_section',
            array(
                'key'         => 'enable_schema_markup',
                'description' => __( 'Automatically add JSON-LD structured data to generated articles.', 'autonomous-content-bot' ),
            )
        );

        add_settings_field(
            'schema_type',
            __( 'Default Schema Type', 'autonomous-content-bot' ),
            array( $this, 'render_schema_type_field' ),
            'acb_analytics_section',
            'acb_schema_section'
        );

        // Re-optimization Section
        add_settings_section(
            'acb_reopt_section',
            __( 'Content Re-optimization', 'autonomous-content-bot' ),
            array( $this, 'render_reopt_section' ),
            'acb_reopt_section'
        );

        add_settings_field(
            'enable_reoptimization',
            __( 'Enable Performance-Based Re-optimization', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_reopt_section',
            'acb_reopt_section',
            array(
                'key'         => 'enable_reoptimization',
                'description' => __( 'Automatically identify and re-optimize underperforming content.', 'autonomous-content-bot' ),
            )
        );

        add_settings_field(
            'reopt_min_sessions',
            __( 'Minimum Sessions (GA4)', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_reopt_section',
            'acb_reopt_section',
            array(
                'key'         => 'reopt_min_sessions',
                'min'         => 10,
                'max'         => 10000,
                'description' => __( 'Flag posts with fewer sessions than this threshold as underperforming.', 'autonomous-content-bot' ),
            )
        );

        add_settings_field(
            'reopt_max_bounce_rate',
            __( 'Maximum Bounce Rate (%)', 'autonomous-content-bot' ),
            array( $this, 'render_number_field' ),
            'acb_reopt_section',
            'acb_reopt_section',
            array(
                'key'         => 'reopt_max_bounce_rate',
                'min'         => 30,
                'max'         => 100,
                'description' => __( 'Flag posts with bounce rate higher than this percentage.', 'autonomous-content-bot' ),
            )
        );

        add_settings_field(
            'reopt_auto_rewrite',
            __( 'Auto-Rewrite Content', 'autonomous-content-bot' ),
            array( $this, 'render_checkbox_field' ),
            'acb_reopt_section',
            'acb_reopt_section',
            array(
                'key'         => 'reopt_auto_rewrite',
                'description' => __( 'Automatically rewrite underperforming content (use with caution).', 'autonomous-content-bot' ),
            )
        );
    }

    /**
     * Sanitize settings
     *
     * @param array $input Raw input values
     * @return array Sanitized values
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        // API Keys - sanitize as text, then encrypt at rest (ACBP-SEC1
        // AC-S1). The form round-trips the decrypted plaintext value into
        // this field on every save (see render_api_key_field()), so
        // re-encrypting here on every save also transparently migrates any
        // legacy-plaintext value that was already stored: the very next
        // settings save re-persists it in the versioned-ciphertext
        // envelope.
        $sanitized['openai_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['openai_api_key'] ?? '' ) );
        $sanitized['anthropic_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['anthropic_api_key'] ?? '' ) );
        $sanitized['google_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['google_api_key'] ?? '' ) );
        $sanitized['image_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['image_api_key'] ?? '' ) );
        $sanitized['pexels_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['pexels_api_key'] ?? '' ) );
        $sanitized['unsplash_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['unsplash_api_key'] ?? '' ) );

        // Image settings
        $sanitized['enable_image_fallback'] = ! empty( $input['enable_image_fallback'] );
        $sanitized['prefer_stock_photos'] = ! empty( $input['prefer_stock_photos'] );
        $sanitized['images_per_post'] = absint( $input['images_per_post'] ?? 3 );
        $sanitized['images_per_post'] = max( 1, min( 10, $sanitized['images_per_post'] ) );

        // Provider selections
        $valid_providers = array( 'openai', 'anthropic', 'google' );
        $sanitized['llm_provider'] = in_array( $input['llm_provider'] ?? '', $valid_providers, true )
            ? $input['llm_provider']
            : 'openai';

        $valid_image_providers = array( 'openai', 'stability', 'gemini' );
        $sanitized['image_provider'] = in_array( $input['image_provider'] ?? '', $valid_image_providers, true )
            ? $input['image_provider']
            : 'openai';

        // Model selections
        $sanitized['power_model'] = sanitize_text_field( $input['power_model'] ?? 'gpt-4.1' );
        $sanitized['speed_model'] = sanitize_text_field( $input['speed_model'] ?? 'gpt-4.1-mini' );
        $sanitized['image_model'] = sanitize_text_field( $input['image_model'] ?? 'dall-e-3' );

        // Cron settings
        $sanitized['cron_enabled'] = ! empty( $input['cron_enabled'] );
        $valid_frequencies = array( 'hourly', 'twicedaily', 'daily', 'weekly' );
        $sanitized['cron_frequency'] = in_array( $input['cron_frequency'] ?? '', $valid_frequencies, true )
            ? $input['cron_frequency']
            : 'daily';
        $sanitized['posts_per_run'] = absint( $input['posts_per_run'] ?? 1 );
        $sanitized['posts_per_run'] = max( 1, min( 10, $sanitized['posts_per_run'] ) );

        // Generation settings
        $sanitized['dry_run'] = ! empty( $input['dry_run'] );
        $sanitized['admin_email'] = sanitize_email( $input['admin_email'] ?? get_option( 'admin_email' ) );
        $sanitized['min_word_count'] = absint( $input['min_word_count'] ?? 800 );
        $sanitized['max_word_count'] = absint( $input['max_word_count'] ?? 1500 );
        $sanitized['post_type'] = in_array( $input['post_type'] ?? '', array( 'post', 'page' ), true )
            ? $input['post_type']
            : 'post';

        // Content language
        $valid_languages = array( 'English', 'Hebrew', 'French', 'Spanish', 'German', 'Italian', 'Portuguese', 'Japanese', 'Chinese (Simplified)' );
        $sanitized['content_language'] = in_array( $input['content_language'] ?? '', $valid_languages, true )
            ? $input['content_language']
            : 'English';

        // Logging
        $sanitized['enable_logging'] = ! empty( $input['enable_logging'] );
        $valid_log_levels = array( 'debug', 'info', 'warning', 'error' );
        $sanitized['log_level'] = in_array( $input['log_level'] ?? '', $valid_log_levels, true )
            ? $input['log_level']
            : 'info';

        // Debug mode
        $sanitized['enable_debug'] = ! empty( $input['enable_debug'] );

        // Targeted LLM Keywords
        $sanitized['targeted_llm_keywords'] = sanitize_textarea_field( $input['targeted_llm_keywords'] ?? '' );

        // Analytics settings
        $sanitized['enable_analytics'] = ! empty( $input['enable_analytics'] );
        $sanitized['ga_property_id'] = sanitize_text_field( $input['ga_property_id'] ?? '' );
        // ga_credentials_json is a GCP service-account JSON secret (ACBP-SEC3
        // AC-S16), rendered via a dedicated textarea callback
        // (render_ga_credentials_field()) rather than render_password_field()
        // since it is a multi-line JSON blob, not a single-line token — same
        // ACB_Crypto_Helper envelope and migration-as-side-effect pattern as
        // every prior slice.
        $sanitized['ga_credentials_json'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_textarea_field( $input['ga_credentials_json'] ?? '' ) );
        $sanitized['gsc_site_url'] = esc_url_raw( $input['gsc_site_url'] ?? get_site_url() );
        // google_ads_developer_token / google_ads_client_secret /
        // google_ads_refresh_token are secrets (rendered via
        // render_password_field()); encrypted at rest the same way as the
        // ACBP-SEC1 provider keys (ACBP-SEC2 AC-S8). The remaining Google
        // Ads fields on this line group are OAuth client/account
        // identifiers, not secrets (ACBP-SEC2 INTAKE.md problem statement)
        // and stay plain sanitize_text_field(), unchanged.
        $sanitized['google_ads_developer_token'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['google_ads_developer_token'] ?? '' ) );
        $sanitized['google_ads_customer_id'] = sanitize_text_field( $input['google_ads_customer_id'] ?? '' );
        $sanitized['google_ads_login_customer_id'] = sanitize_text_field( $input['google_ads_login_customer_id'] ?? '' );
        $sanitized['google_ads_client_id'] = sanitize_text_field( $input['google_ads_client_id'] ?? '' );
        $sanitized['google_ads_client_secret'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['google_ads_client_secret'] ?? '' ) );
        $sanitized['google_ads_refresh_token'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['google_ads_refresh_token'] ?? '' ) );
        $sanitized['enable_keyword_intelligence'] = ! empty( $input['enable_keyword_intelligence'] );
        $sanitized['enable_content_refresh'] = ! empty( $input['enable_content_refresh'] );
        $sanitized['enable_internal_linking'] = ! empty( $input['enable_internal_linking'] );
        $sanitized['enable_fact_checking'] = ! empty( $input['enable_fact_checking'] );
        $sanitized['enable_content_brief'] = ! empty( $input['enable_content_brief'] );
        $sanitized['enable_competitor_analysis'] = ! empty( $input['enable_competitor_analysis'] );
        $sanitized['enable_serp_strategy'] = ! empty( $input['enable_serp_strategy'] );
        $sanitized['competitor_urls'] = sanitize_textarea_field( $input['competitor_urls'] ?? '' );
        $sanitized['enable_value_gate'] = ! empty( $input['enable_value_gate'] );

        // Social promotion settings
        $sanitized['enable_social_promotion'] = ! empty( $input['enable_social_promotion'] );
        $sanitized['enable_twitter_promotion'] = ! empty( $input['enable_twitter_promotion'] );
        // twitter_api_secret / twitter_access_secret are secrets (rendered
        // via render_password_field()), encrypted at rest (ACBP-SEC2
        // AC-S8); twitter_api_key / twitter_access_token are an OAuth 1.0a
        // key/token without their paired secret and stay plain (see
        // ACBP-SEC2 INTAKE.md problem statement).
        $sanitized['twitter_api_key'] = sanitize_text_field( $input['twitter_api_key'] ?? '' );
        $sanitized['twitter_api_secret'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['twitter_api_secret'] ?? '' ) );
        $sanitized['twitter_access_token'] = sanitize_text_field( $input['twitter_access_token'] ?? '' );
        $sanitized['twitter_access_secret'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['twitter_access_secret'] ?? '' ) );
        $sanitized['social_promotion_twitter_delay'] = absint( $input['social_promotion_twitter_delay'] ?? 0 );
        $sanitized['social_promotion_twitter_delay'] = max( 0, min( 1440, $sanitized['social_promotion_twitter_delay'] ) );

        $sanitized['enable_linkedin_promotion'] = ! empty( $input['enable_linkedin_promotion'] );
        // linkedin_access_token is a secret (render_password_field());
        // encrypted at rest (ACBP-SEC2 AC-S8). linkedin_person_urn is an
        // account identifier, stays plain.
        $sanitized['linkedin_access_token'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['linkedin_access_token'] ?? '' ) );
        $sanitized['linkedin_person_urn'] = sanitize_text_field( $input['linkedin_person_urn'] ?? '' );
        $sanitized['social_promotion_linkedin_delay'] = absint( $input['social_promotion_linkedin_delay'] ?? 0 );
        $sanitized['social_promotion_linkedin_delay'] = max( 0, min( 1440, $sanitized['social_promotion_linkedin_delay'] ) );

        $sanitized['enable_facebook_promotion'] = ! empty( $input['enable_facebook_promotion'] );
        // facebook_page_access_token is a secret (render_password_field());
        // encrypted at rest (ACBP-SEC2 AC-S8). This same stored value is
        // also reused for the Instagram provider (both read at the
        // ACB_Social_Promotion_Agent::init_providers() choke point).
        // facebook_page_id is an account identifier, stays plain.
        $sanitized['facebook_page_id'] = sanitize_text_field( $input['facebook_page_id'] ?? '' );
        $sanitized['facebook_page_access_token'] = ACB_Crypto_Helper::encrypt_or_empty( sanitize_text_field( $input['facebook_page_access_token'] ?? '' ) );
        $sanitized['social_promotion_facebook_delay'] = absint( $input['social_promotion_facebook_delay'] ?? 0 );
        $sanitized['social_promotion_facebook_delay'] = max( 0, min( 1440, $sanitized['social_promotion_facebook_delay'] ) );

        $sanitized['enable_instagram_promotion'] = ! empty( $input['enable_instagram_promotion'] );
        $sanitized['instagram_business_id'] = sanitize_text_field( $input['instagram_business_id'] ?? '' );
        $sanitized['social_promotion_instagram_delay'] = absint( $input['social_promotion_instagram_delay'] ?? 0 );
        $sanitized['social_promotion_instagram_delay'] = max( 0, min( 1440, $sanitized['social_promotion_instagram_delay'] ) );

        // Schema Markup Settings
        $sanitized['enable_schema_markup'] = ! empty( $input['enable_schema_markup'] );
        $valid_schema_types = array( 'Article', 'BlogPosting', 'NewsArticle', 'HowTo', 'Review' );
        $sanitized['schema_type'] = in_array( $input['schema_type'] ?? '', $valid_schema_types, true )
            ? $input['schema_type']
            : 'Article';

        // Re-optimization Settings
        $sanitized['enable_reoptimization'] = ! empty( $input['enable_reoptimization'] );
        $sanitized['reopt_min_sessions'] = absint( $input['reopt_min_sessions'] ?? 100 );
        $sanitized['reopt_min_sessions'] = max( 10, min( 10000, $sanitized['reopt_min_sessions'] ) );
        $sanitized['reopt_max_bounce_rate'] = absint( $input['reopt_max_bounce_rate'] ?? 70 );
        $sanitized['reopt_max_bounce_rate'] = max( 30, min( 100, $sanitized['reopt_max_bounce_rate'] ) );
        $sanitized['reopt_auto_rewrite'] = ! empty( $input['reopt_auto_rewrite'] );

        // Update cron schedule if needed
        $old_options = get_option( 'acb_settings', array() );
        if (
            ( $sanitized['cron_enabled'] !== ( $old_options['cron_enabled'] ?? false ) ) ||
            ( $sanitized['cron_frequency'] !== ( $old_options['cron_frequency'] ?? '' ) )
        ) {
            $this->reschedule_cron( $sanitized['cron_enabled'], $sanitized['cron_frequency'] );
        }

        return $sanitized;
    }

    /**
     * Reschedule cron job
     *
     * @param bool   $enabled   Whether cron is enabled
     * @param string $frequency Cron frequency
     */
    private function reschedule_cron( $enabled, $frequency ) {
        // Clear existing schedule
        $timestamp = wp_next_scheduled( 'acb_generation_cron' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'acb_generation_cron' );
        }

        // Schedule new if enabled
        if ( $enabled ) {
            wp_schedule_event( time(), $frequency, 'acb_generation_cron' );
        }
    }

    /**
     * Add custom cron schedules
     *
     * @param array $schedules Existing schedules
     * @return array Modified schedules
     */
    public function add_cron_schedules( $schedules ) {
        $schedules['weekly'] = array(
            'interval' => 604800,
            'display'  => __( 'Once Weekly', 'autonomous-content-bot' ),
        );
        return $schedules;
    }

    /**
     * Enqueue admin styles
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_admin_styles( $hook ) {
        if ( strpos( $hook, 'autonomous-content-bot' ) === false && strpos( $hook, 'acb-' ) === false && strpos( $hook, 'acb_planner' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'acb-admin-styles',
            ACB_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            ACB_VERSION
        );

        wp_enqueue_script(
            'acb-admin-scripts',
            ACB_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            ACB_VERSION,
            true
        );

        // Enqueue thickbox for Content Planner modal dialogs
        if ( strpos( $hook, 'acb_planner' ) !== false ) {
            add_thickbox();
        }

        wp_localize_script( 'acb-admin-scripts', 'acbAdmin', array(
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'adminUrl' => admin_url(),
            'plannerUrl' => admin_url( 'admin.php?page=acb-planner' ),
            'nonce'    => wp_create_nonce( 'acb_admin_nonce' ),
            'socialEnabled' => ! empty( $this->options['enable_social_promotion'] ),
            'strings'  => array(
                'running'  => __( 'Starting generation...', 'autonomous-content-bot' ),
                'success'  => __( 'Success!', 'autonomous-content-bot' ),
                'error'    => __( 'Error occurred', 'autonomous-content-bot' ),
                'confirm'  => __( 'Are you sure you want to run content generation now?', 'autonomous-content-bot' ),
            ),
        ) );
    }

    /**
     * Enqueue frontend styles for generated content
     */
    public function enqueue_frontend_styles() {
        // Only load on single posts/pages that might contain our generated content
        if ( ! is_singular() ) {
            return;
        }

        global $post;

        // Check if this is an ACB-generated post or contains ACB content elements
        $is_acb_post = get_post_meta( $post->ID, '_acb_generated', true );
        $has_acb_elements = strpos( $post->post_content, 'acb-callout' ) !== false ||
                           strpos( $post->post_content, 'acb-highlight' ) !== false;

        if ( $is_acb_post || $has_acb_elements ) {
            wp_enqueue_style(
                'acb-frontend-styles',
                ACB_PLUGIN_URL . 'assets/css/frontend.css',
                array(),
                ACB_VERSION
            );
        }
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $tabs = array(
            'api_models'    => __( 'API & Models', 'autonomous-content-bot' ),
            'images'        => __( 'Image Generation', 'autonomous-content-bot' ),
            'scheduling'    => __( 'Scheduling', 'autonomous-content-bot' ),
            'generation'    => __( 'Generation Settings', 'autonomous-content-bot' ),
            'analytics'     => __( 'Analytics & Optimization', 'autonomous-content-bot' ),
            'social'        => __( 'Social Media Promotion', 'autonomous-content-bot' ),
            'logging'       => __( 'Logging', 'autonomous-content-bot' ),
        );

        // Map tabs to settings sections
        $tab_sections = array(
            'api_models'    => array( 'acb_api_section', 'acb_model_section' ),
            'images'        => array( 'acb_image_section' ),
            'scheduling'    => array( 'acb_cron_section' ),
            'generation'    => array( 'acb_generation_section' ),
            'analytics'     => array( 'acb_analytics_section', 'acb_reopt_section' ),
            'social'        => array( 'acb_social_section' ),
            'logging'       => array( 'acb_logging_section' ),
        );

        ?>
        <div class="wrap acb-admin-wrap">
            <h1><?php esc_html_e( 'Autonomous Content Bot', 'autonomous-content-bot' ); ?></h1>

            <div class="acb-warning-box">
                <h3><?php esc_html_e( 'Cost & Usage Warning', 'autonomous-content-bot' ); ?></h3>
                <p>
                    <?php esc_html_e( 'This plugin makes API calls to external AI services (OpenAI, Anthropic, Google, etc.) which incur costs. Each content generation cycle may cost between $0.10 to $5.00+ depending on:', 'autonomous-content-bot' ); ?>
                </p>
                <ul>
                    <li><?php esc_html_e( 'The LLM models selected (Power vs Speed models)', 'autonomous-content-bot' ); ?></li>
                    <li><?php esc_html_e( 'Article length and complexity', 'autonomous-content-bot' ); ?></li>
                    <li><?php esc_html_e( 'Number of images generated', 'autonomous-content-bot' ); ?></li>
                    <li><?php esc_html_e( 'Frequency of scheduled runs', 'autonomous-content-bot' ); ?></li>
                </ul>
                <p><strong><?php esc_html_e( 'Monitor your API usage and set billing limits with your AI providers.', 'autonomous-content-bot' ); ?></strong></p>
            </div>

            <div class="acb-content-wrapper">
                <div class="acb-main-content">
                    <nav class="acb-tabs-nav">
                        <?php foreach ( $tabs as $tab_id => $tab_label ) : ?>
                            <a href="#acb-tab-<?php echo esc_attr( $tab_id ); ?>"
                               class="acb-tab-link <?php echo $tab_id === 'api_models' ? 'active' : ''; ?>"
                               data-tab="<?php echo esc_attr( $tab_id ); ?>">
                                <?php echo esc_html( $tab_label ); ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>

                    <form method="post" action="options.php">
                        <?php settings_fields( 'acb_settings_group' ); ?>

                        <?php foreach ( $tabs as $tab_id => $tab_label ) : ?>
                            <div id="acb-tab-<?php echo esc_attr( $tab_id ); ?>"
                                 class="acb-tab-content <?php echo $tab_id === 'api_models' ? 'active' : ''; ?>">
                                <?php
                                foreach ( $tab_sections[ $tab_id ] as $section_id ) {
                                    do_settings_sections( $section_id );
                                }
                                ?>
                            </div>
                        <?php endforeach; ?>

                        <?php submit_button(); ?>
                    </form>
                </div>

                <div class="acb-sidebar">
                    <div class="acb-sidebar-box">
                        <h3><?php esc_html_e( 'Manual Run', 'autonomous-content-bot' ); ?></h3>
                        <p><?php esc_html_e( 'Run a content generation cycle immediately.', 'autonomous-content-bot' ); ?></p>
                        <button type="button" id="acb-manual-run" class="button button-primary">
                            <?php esc_html_e( 'Run Now', 'autonomous-content-bot' ); ?>
                        </button>
                        <div id="acb-run-status" class="acb-status-message"></div>
                    </div>

                    <div class="acb-sidebar-box">
                        <h3><?php esc_html_e( 'Connection Test', 'autonomous-content-bot' ); ?></h3>
                        <p><?php esc_html_e( 'Test your API connections.', 'autonomous-content-bot' ); ?></p>
                        <button type="button" id="acb-test-connection" class="button">
                            <?php esc_html_e( 'Test Connection', 'autonomous-content-bot' ); ?>
                        </button>
                        <div id="acb-connection-status" class="acb-status-message"></div>
                    </div>

                    <div class="acb-sidebar-box">
                        <h3><?php esc_html_e( 'Debug Test', 'autonomous-content-bot' ); ?></h3>
                        <p><?php esc_html_e( 'Run diagnostics on your plugin configuration.', 'autonomous-content-bot' ); ?></p>
                        <button type="button" id="acb-debug-test" class="button">
                            <?php esc_html_e( 'Run Debug Test', 'autonomous-content-bot' ); ?>
                        </button>
                        <div id="acb-debug-status" class="acb-status-message"></div>
                    </div>

                    <div class="acb-sidebar-box">
                        <h3><?php esc_html_e( 'Schedule Status', 'autonomous-content-bot' ); ?></h3>
                        <?php
                        $next_run = wp_next_scheduled( 'acb_generation_cron' );
                        if ( $next_run ) {
                            printf(
                                '<p>%s: <strong>%s</strong></p>',
                                esc_html__( 'Next scheduled run', 'autonomous-content-bot' ),
                                esc_html( wp_date( 'Y-m-d H:i:s', $next_run ) )
                            );
                        } else {
                            printf(
                                '<p>%s</p>',
                                esc_html__( 'No scheduled runs. Enable scheduling in settings.', 'autonomous-content-bot' )
                            );
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render logs page
     */
    public function render_logs_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Handle log clearing first (before output)
        $log_file = WP_CONTENT_DIR . '/acb-logs/acb.log';
        if ( isset( $_POST['acb_clear_logs'] ) && wp_verify_nonce( $_POST['acb_logs_nonce'] ?? '', 'acb_clear_logs' ) ) {
            if ( file_exists( $log_file ) ) {
                unlink( $log_file );
            }
            wp_redirect( admin_url( 'admin.php?page=acb-logs&cleared=1' ) );
            exit;
        }

        // Get filter parameters
        $lines_count = isset( $_GET['lines'] ) ? absint( $_GET['lines'] ) : 100;
        $lines_count = min( max( $lines_count, 50 ), 500 ); // Between 50-500
        $level_filter = isset( $_GET['level'] ) ? sanitize_text_field( $_GET['level'] ) : '';

        $logs = '';
        $log_lines = array();

        if ( file_exists( $log_file ) ) {
            $log_lines = read_last_lines( $log_file, $lines_count );

            // Apply level filter if specified
            if ( ! empty( $level_filter ) ) {
                $log_lines = array_filter( $log_lines, function( $line ) use ( $level_filter ) {
                    return stripos( $line, '[' . $level_filter . ']' ) !== false;
                } );
            }

            $logs = implode( "\n", $log_lines );
        }

        // Get log file info
        $file_size = file_exists( $log_file ) ? size_format( filesize( $log_file ) ) : '0 B';
        $file_modified = file_exists( $log_file ) ? date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), filemtime( $log_file ) ) : __( 'Never', 'autonomous-content-bot' );

        ?>
        <div class="wrap acb-admin-wrap">
            <h1><?php esc_html_e( 'Content Bot Logs', 'autonomous-content-bot' ); ?></h1>

            <?php if ( isset( $_GET['cleared'] ) ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Logs cleared successfully.', 'autonomous-content-bot' ); ?></p>
                </div>
            <?php endif; ?>

            <div class="acb-logs-info" style="background: #fff; padding: 15px; margin: 15px 0; border: 1px solid #ccd0d4; border-left: 4px solid #2271b1;">
                <strong><?php esc_html_e( 'Log File:', 'autonomous-content-bot' ); ?></strong>
                <code style="margin-left: 10px;"><?php echo esc_html( $log_file ); ?></code>
                <span style="margin-left: 20px;"><strong><?php esc_html_e( 'Size:', 'autonomous-content-bot' ); ?></strong> <?php echo esc_html( $file_size ); ?></span>
                <span style="margin-left: 20px;"><strong><?php esc_html_e( 'Last Modified:', 'autonomous-content-bot' ); ?></strong> <?php echo esc_html( $file_modified ); ?></span>
            </div>

            <div class="acb-logs-actions" style="margin: 15px 0; display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <form method="get" style="display: flex; gap: 10px; align-items: center;">
                    <input type="hidden" name="page" value="acb-logs">

                    <label for="acb-log-level"><?php esc_html_e( 'Filter by Level:', 'autonomous-content-bot' ); ?></label>
                    <select name="level" id="acb-log-level">
                        <option value=""><?php esc_html_e( 'All Levels', 'autonomous-content-bot' ); ?></option>
                        <option value="debug" <?php selected( $level_filter, 'debug' ); ?>><?php esc_html_e( 'Debug', 'autonomous-content-bot' ); ?></option>
                        <option value="info" <?php selected( $level_filter, 'info' ); ?>><?php esc_html_e( 'Info', 'autonomous-content-bot' ); ?></option>
                        <option value="warning" <?php selected( $level_filter, 'warning' ); ?>><?php esc_html_e( 'Warning', 'autonomous-content-bot' ); ?></option>
                        <option value="error" <?php selected( $level_filter, 'error' ); ?>><?php esc_html_e( 'Error', 'autonomous-content-bot' ); ?></option>
                    </select>

                    <label for="acb-log-lines"><?php esc_html_e( 'Lines:', 'autonomous-content-bot' ); ?></label>
                    <select name="lines" id="acb-log-lines">
                        <option value="50" <?php selected( $lines_count, 50 ); ?>>50</option>
                        <option value="100" <?php selected( $lines_count, 100 ); ?>>100</option>
                        <option value="200" <?php selected( $lines_count, 200 ); ?>>200</option>
                        <option value="500" <?php selected( $lines_count, 500 ); ?>>500</option>
                    </select>

                    <button type="submit" class="button"><?php esc_html_e( 'Apply Filters', 'autonomous-content-bot' ); ?></button>
                </form>

                <form method="post" style="display: inline;">
                    <?php wp_nonce_field( 'acb_clear_logs', 'acb_logs_nonce' ); ?>
                    <input type="submit" name="acb_clear_logs" class="button button-secondary" value="<?php esc_attr_e( 'Clear Logs', 'autonomous-content-bot' ); ?>" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to clear all logs?', 'autonomous-content-bot' ); ?>');">
                </form>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-logs&lines=' . $lines_count . '&level=' . $level_filter ) ); ?>" class="button"><?php esc_html_e( 'Refresh', 'autonomous-content-bot' ); ?></a>
            </div>

            <div class="acb-logs-container" style="background: #1d2327; padding: 15px; border-radius: 4px; max-height: 600px; overflow: auto;">
                <pre class="acb-logs" style="margin: 0; color: #f0f0f1; font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.6; white-space: pre-wrap; word-wrap: break-word;"><?php
                    if ( empty( $logs ) ) {
                        echo esc_html__( 'No logs available.', 'autonomous-content-bot' );
                    } else {
                        // Colorize log levels
                        $colored_logs = esc_html( $logs );
                        $colored_logs = preg_replace( '/\[ERROR\]/i', '<span style="color: #f87171; font-weight: bold;">[ERROR]</span>', $colored_logs );
                        $colored_logs = preg_replace( '/\[WARNING\]/i', '<span style="color: #fbbf24; font-weight: bold;">[WARNING]</span>', $colored_logs );
                        $colored_logs = preg_replace( '/\[INFO\]/i', '<span style="color: #60a5fa;">[INFO]</span>', $colored_logs );
                        $colored_logs = preg_replace( '/\[DEBUG\]/i', '<span style="color: #9ca3af;">[DEBUG]</span>', $colored_logs );
                        echo wp_kses( $colored_logs, array( 'span' => array( 'style' => array() ) ) );
                    }
                ?></pre>
            </div>

            <p class="description" style="margin-top: 10px;">
                <?php printf(
                    esc_html__( 'Showing %d log entries. Logs are stored in %s', 'autonomous-content-bot' ),
                    count( $log_lines ),
                    '<code>wp-content/acb-logs/acb.log</code>'
                ); ?>
            </p>
        </div>
        <?php
    }

    // Section render methods
    public function render_api_section() {
        echo '<p>' . esc_html__( 'Configure your AI provider API keys. Only one LLM provider is required.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_model_section() {
        echo '<p>' . esc_html__( 'Select models for different tasks. Power Model is used for article generation; Speed Model for brainstorming and simple tasks.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_image_section() {
        echo '<p>' . esc_html__( 'Configure image generation settings. The plugin generates 3 images per article (introduction, body, conclusion). If primary generation fails, it can fall back to royalty-free stock photos from Pexels/Unsplash with automatic attribution.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_cron_section() {
        echo '<p>' . esc_html__( 'Configure automatic content generation scheduling.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_generation_section() {
        echo '<p>' . esc_html__( 'Configure content generation parameters.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_logging_section() {
        echo '<p>' . esc_html__( 'Configure logging for debugging and monitoring.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_analytics_section() {
        echo '<p>' . esc_html__( 'Integrate with Google Analytics for data-driven content strategy. Identifies underperforming content, keyword opportunities, and high-value pages for internal linking.', 'autonomous-content-bot' ) . '</p>';
        echo '<p><strong>' . esc_html__( 'Note:', 'autonomous-content-bot' ) . '</strong> ' . esc_html__( 'Requires Google Analytics 4 property and a Service Account with Analytics Data API and Search Console API access.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_social_section() {
        echo '<p>' . esc_html__( 'Automatically promote new published content on configured social media platforms with AI-generated promotional snippets.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_schema_section() {
        echo '<p>' . esc_html__( 'Configure JSON-LD structured data for better search engine understanding.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_schema_type_field() {
        $value = $this->options['schema_type'] ?? 'Article';
        $types = array(
            'Article'     => __( 'Article', 'autonomous-content-bot' ),
            'BlogPosting' => __( 'Blog Posting', 'autonomous-content-bot' ),
            'NewsArticle' => __( 'News Article', 'autonomous-content-bot' ),
            'HowTo'       => __( 'How-To', 'autonomous-content-bot' ),
            'Review'      => __( 'Review', 'autonomous-content-bot' ),
        );
        echo '<select name="acb_settings[schema_type]">';
        foreach ( $types as $key => $label ) {
            printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $value, $key, false ), esc_html( $label ) );
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__( 'Schema type will be auto-suggested based on content.', 'autonomous-content-bot' ) . '</p>';
    }

    public function render_reopt_section() {
        echo '<p>' . esc_html__( 'Automatically improve underperforming content based on analytics data. Requires Google Analytics and Search Console integration.', 'autonomous-content-bot' ) . '</p>';
    }

    // Field render methods
    public function render_llm_provider_field() {
        $value = $this->options['llm_provider'] ?? 'openai';
        ?>
        <select name="acb_settings[llm_provider]" id="llm_provider">
            <option value="openai" <?php selected( $value, 'openai' ); ?>>OpenAI</option>
            <option value="anthropic" <?php selected( $value, 'anthropic' ); ?>>Anthropic (Claude)</option>
            <option value="google" <?php selected( $value, 'google' ); ?>>Google AI</option>
        </select>
        <?php
    }

    public function render_api_key_field( $args ) {
        $key = $args['key'];
        // Stored value may be versioned ciphertext (ACBP-SEC1 AC-S1) or,
        // for a not-yet-migrated install, legacy plaintext; either way
        // decrypt_or_plaintext() returns the usable plaintext key for
        // display/editing. sanitize_settings() re-encrypts it on save.
        $value = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options[ $key ] ?? '' );
        $provider = $args['provider'];
        ?>
        <input type="password"
               name="acb_settings[<?php echo esc_attr( $key ); ?>]"
               id="<?php echo esc_attr( $key ); ?>"
               value="<?php echo esc_attr( $value ); ?>"
               class="regular-text acb-api-key"
               data-provider="<?php echo esc_attr( $provider ); ?>"
               autocomplete="off">
        <button type="button" class="button acb-toggle-visibility">
            <?php esc_html_e( 'Show', 'autonomous-content-bot' ); ?>
        </button>
        <?php
    }

    public function render_model_field( $args ) {
        $key = $args['key'];
        $type = $args['type'];
        $value = $this->options[ $key ] ?? '';
        $provider = $this->options['llm_provider'] ?? 'openai';

        $models = $this->get_available_models( $provider, $type );
        ?>
        <select name="acb_settings[<?php echo esc_attr( $key ); ?>]" id="<?php echo esc_attr( $key ); ?>">
            <?php foreach ( $models as $model_id => $model_name ) : ?>
                <option value="<?php echo esc_attr( $model_id ); ?>" <?php selected( $value, $model_id ); ?>>
                    <?php echo esc_html( $model_name ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    public function render_image_provider_field() {
        $value = $this->options['image_provider'] ?? 'openai';
        ?>
        <select name="acb_settings[image_provider]" id="image_provider">
            <option value="openai" <?php selected( $value, 'openai' ); ?>>OpenAI (DALL-E 3)</option>
            <option value="gemini" <?php selected( $value, 'gemini' ); ?>>Google Gemini (Imagen 3)</option>
            <option value="stability" <?php selected( $value, 'stability' ); ?>>Stability AI</option>
        </select>
        <p class="description">
            <?php esc_html_e( 'Select the primary AI image generation provider. Gemini uses your Google API key.', 'autonomous-content-bot' ); ?>
        </p>
        <?php
    }

    public function render_checkbox_field( $args ) {
        $key = $args['key'];
        $value = $this->options[ $key ] ?? false;
        $description = $args['description'] ?? '';
        ?>
        <label>
            <input type="checkbox"
                   name="acb_settings[<?php echo esc_attr( $key ); ?>]"
                   id="<?php echo esc_attr( $key ); ?>"
                   value="1"
                   <?php checked( $value ); ?>>
            <?php if ( $description ) : ?>
                <span class="description"><?php echo esc_html( $description ); ?></span>
            <?php endif; ?>
        </label>
        <?php
    }

    public function render_frequency_field() {
        $value = $this->options['cron_frequency'] ?? 'daily';
        ?>
        <select name="acb_settings[cron_frequency]" id="cron_frequency">
            <option value="hourly" <?php selected( $value, 'hourly' ); ?>><?php esc_html_e( 'Hourly', 'autonomous-content-bot' ); ?></option>
            <option value="twicedaily" <?php selected( $value, 'twicedaily' ); ?>><?php esc_html_e( 'Twice Daily', 'autonomous-content-bot' ); ?></option>
            <option value="daily" <?php selected( $value, 'daily' ); ?>><?php esc_html_e( 'Daily', 'autonomous-content-bot' ); ?></option>
            <option value="weekly" <?php selected( $value, 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'autonomous-content-bot' ); ?></option>
        </select>
        <?php
    }

    public function render_number_field( $args ) {
        $key = $args['key'];
        $value = $this->options[ $key ] ?? 1;
        $min = $args['min'] ?? 1;
        $max = $args['max'] ?? 100;
        $description = $args['description'] ?? '';
        ?>
        <input type="number"
               name="acb_settings[<?php echo esc_attr( $key ); ?>]"
               id="<?php echo esc_attr( $key ); ?>"
               value="<?php echo esc_attr( $value ); ?>"
               min="<?php echo esc_attr( $min ); ?>"
               max="<?php echo esc_attr( $max ); ?>"
               class="small-text">
        <?php if ( $description ) : ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    public function render_email_field() {
        $value = $this->options['admin_email'] ?? get_option( 'admin_email' );
        ?>
        <input type="email"
               name="acb_settings[admin_email]"
               id="admin_email"
               value="<?php echo esc_attr( $value ); ?>"
               class="regular-text">
        <?php
    }

    public function render_log_level_field() {
        $value = $this->options['log_level'] ?? 'info';
        ?>
        <select name="acb_settings[log_level]" id="log_level">
            <option value="debug" <?php selected( $value, 'debug' ); ?>><?php esc_html_e( 'Debug', 'autonomous-content-bot' ); ?></option>
            <option value="info" <?php selected( $value, 'info' ); ?>><?php esc_html_e( 'Info', 'autonomous-content-bot' ); ?></option>
            <option value="warning" <?php selected( $value, 'warning' ); ?>><?php esc_html_e( 'Warning', 'autonomous-content-bot' ); ?></option>
            <option value="error" <?php selected( $value, 'error' ); ?>><?php esc_html_e( 'Error', 'autonomous-content-bot' ); ?></option>
        </select>
        <?php
    }

    public function render_post_type_field() {
        $value = $this->options['post_type'] ?? 'post';
        ?>
        <select name="acb_settings[post_type]" id="post_type">
            <option value="post" <?php selected( $value, 'post' ); ?>><?php esc_html_e( 'Post', 'autonomous-content-bot' ); ?></option>
            <option value="page" <?php selected( $value, 'page' ); ?>><?php esc_html_e( 'Page', 'autonomous-content-bot' ); ?></option>
        </select>
        <p class="description">
            <?php esc_html_e( 'Choose whether to generate content as a blog post or a page.', 'autonomous-content-bot' ); ?>
        </p>
        <?php
    }

    public function render_content_language_field() {
        $value = $this->options['content_language'] ?? 'English';
        $languages = array(
            'English'             => __( 'English', 'autonomous-content-bot' ),
            'Hebrew'              => __( 'Hebrew', 'autonomous-content-bot' ),
            'French'              => __( 'French', 'autonomous-content-bot' ),
            'Spanish'             => __( 'Spanish', 'autonomous-content-bot' ),
            'German'              => __( 'German', 'autonomous-content-bot' ),
            'Italian'             => __( 'Italian', 'autonomous-content-bot' ),
            'Portuguese'          => __( 'Portuguese', 'autonomous-content-bot' ),
            'Japanese'            => __( 'Japanese', 'autonomous-content-bot' ),
            'Chinese (Simplified)' => __( 'Chinese (Simplified)', 'autonomous-content-bot' ),
        );
        ?>
        <select name="acb_settings[content_language]" id="content_language">
            <?php foreach ( $languages as $lang_key => $lang_label ) : ?>
                <option value="<?php echo esc_attr( $lang_key ); ?>" <?php selected( $value, $lang_key ); ?>>
                    <?php echo esc_html( $lang_label ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">
            <?php esc_html_e( 'Select the language in which AI-generated content should be written.', 'autonomous-content-bot' ); ?>
        </p>
        <?php
    }

    public function render_text_field( $args ) {
        $key = $args['key'];
        $value = $this->options[ $key ] ?? '';
        $placeholder = $args['placeholder'] ?? '';
        $description = $args['description'] ?? '';
        ?>
        <input type="text"
               name="acb_settings[<?php echo esc_attr( $key ); ?>]"
               id="<?php echo esc_attr( $key ); ?>"
               value="<?php echo esc_attr( $value ); ?>"
               placeholder="<?php echo esc_attr( $placeholder ); ?>"
               class="regular-text">
        <?php if ( $description ) : ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    public function render_password_field( $args ) {
        $key = $args['key'];
        // Stored value may be versioned ciphertext (ACBP-SEC2 AC-S8) or,
        // for a not-yet-migrated install, legacy plaintext;
        // decrypt_or_plaintext() returns the usable plaintext value for
        // display/editing either way. Every render_password_field() call
        // site (confirmed via grep, all 7) is one of the 7 fields
        // sanitize_settings() now encrypts, so this decrypt is
        // unconditionally correct here. sanitize_settings() re-encrypts on
        // save (same migration-as-side-effect pattern as ACBP-SEC1's
        // render_api_key_field()).
        $value = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options[ $key ] ?? '' );
        $description = $args['description'] ?? '';
        ?>
        <input type="password"
               name="acb_settings[<?php echo esc_attr( $key ); ?>]"
               id="<?php echo esc_attr( $key ); ?>"
               value="<?php echo esc_attr( $value ); ?>"
               class="regular-text"
               autocomplete="off">
        <button type="button" class="button acb-toggle-visibility">
            <?php esc_html_e( 'Show', 'autonomous-content-bot' ); ?>
        </button>
        <?php if ( $description ) : ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    public function render_textarea_field( $args ) {
        $key = $args['key'];
        $value = $this->options[ $key ] ?? '';
        $rows = $args['rows'] ?? 4;
        $description = $args['description'] ?? '';
        ?>
        <textarea name="acb_settings[<?php echo esc_attr( $key ); ?>]"
                  id="<?php echo esc_attr( $key ); ?>"
                  rows="<?php echo esc_attr( $rows ); ?>"
                  class="large-text code"><?php echo esc_textarea( $value ); ?></textarea>
        <?php if ( $description ) : ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Dedicated render callback for the ga_credentials_json secret
     * (ACBP-SEC3 AC-S16/AC-S18). render_textarea_field() above is shared
     * with the non-secret competitor_urls field and must not gain a
     * decrypt call that would be wrong for that sibling field, so this is
     * a separate callback, otherwise identical to render_textarea_field().
     * Stored value may be versioned ciphertext (ACBP-SEC3 AC-S16) or, for
     * a not-yet-migrated install, legacy plaintext; decrypt_or_plaintext()
     * returns the usable plaintext value for display/editing either way.
     * sanitize_settings() re-encrypts on save (same migration-as-side-effect
     * pattern as every prior slice).
     */
    public function render_ga_credentials_field( $args ) {
        $key = $args['key'];
        $value = ACB_Crypto_Helper::decrypt_or_plaintext( $this->options[ $key ] ?? '' );
        $rows = $args['rows'] ?? 4;
        $description = $args['description'] ?? '';
        ?>
        <textarea name="acb_settings[<?php echo esc_attr( $key ); ?>]"
                  id="<?php echo esc_attr( $key ); ?>"
                  rows="<?php echo esc_attr( $rows ); ?>"
                  class="large-text code"><?php echo esc_textarea( $value ); ?></textarea>
        <?php if ( $description ) : ?>
            <p class="description"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Get available models for a provider
     *
     * @param string $provider Provider name
     * @param string $type     Model type (power/speed)
     * @return array
     */
    private function get_available_models( $provider, $type ) {
        $models = array(
            'openai' => array(
                'power' => array(
                    'gpt-4.1'           => 'GPT-4.1',
                    'gpt-4o'            => 'GPT-4o',
                    'o3'                => 'o3 (Reasoning)',
                    'o4-mini'           => 'o4-mini (Reasoning)',
                    'gpt-4-turbo'       => 'GPT-4 Turbo',
                ),
                'speed' => array(
                    'gpt-4.1-mini'      => 'GPT-4.1 Mini',
                    'gpt-4.1-nano'      => 'GPT-4.1 Nano',
                    'gpt-4o-mini'       => 'GPT-4o Mini',
                ),
            ),
            'anthropic' => array(
                'power' => array(
                    'claude-opus-4-20250514'     => 'Claude Opus 4',
                    'claude-sonnet-4-20250514'   => 'Claude Sonnet 4',
                    'claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet',
                ),
                'speed' => array(
                    'claude-3-5-haiku-20241022' => 'Claude 3.5 Haiku',
                ),
            ),
            'google' => array(
                'power' => array(
                    'gemini-2.5-pro'    => 'Gemini 2.5 Pro',
                    'gemini-2.5-flash'  => 'Gemini 2.5 Flash',
                    'gemini-2.0-pro'    => 'Gemini 2.0 Pro',
                ),
                'speed' => array(
                    'gemini-2.0-flash'       => 'Gemini 2.0 Flash',
                    'gemini-2.0-flash-lite'  => 'Gemini 2.0 Flash Lite',
                ),
            ),
        );

        return $models[ $provider ][ $type ] ?? array();
    }

    /**
     * Run scheduled generation
     */
    public function run_scheduled_generation() {
        $this->log( 'info', 'Starting scheduled content generation cycle' );

        // Increase execution time for the multi-step generation pipeline.
        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 300 );
        }

        try {
            $posts_to_generate = absint( $this->options['posts_per_run'] ?? 1 );

            // Check for planned content first
            $pending_items = ACB_Content_Planner::get_pending_items();

            if ( ! empty( $pending_items ) ) {
                $this->log( 'info', sprintf( 'Found %d pending planned items', count( $pending_items ) ) );
                $items_to_generate = array_slice( $pending_items, 0, $posts_to_generate );

                foreach ( $items_to_generate as $item ) {
                    $source_posts = get_posts( array(
                        'post_type'      => 'post',
                        'post_status'    => 'publish',
                        'posts_per_page' => 1,
                        'orderby'        => 'rand',
                    ) );

                    if ( empty( $source_posts ) ) {
                        continue;
                    }

                    add_filter( 'acb_override_chosen_topic', function() use ( $item ) {
                        return $item['topic'];
                    });

                    try {
                        $orchestrator = new ACB_Orchestrator( $this->options );
                        $result = $orchestrator->run_generation_cycle( $source_posts[0] );

                        if ( $result['success'] ) {
                            ACB_Content_Planner::mark_generated( $item['id'], $result['post_id'] );
                            $this->log( 'info', sprintf( 'Generated planned content: %s (Post ID: %d)', $item['topic'], $result['post_id'] ) );
                        }
                    } catch ( Exception $e ) {
                        $this->log( 'error', sprintf( 'Failed to generate planned content: %s', $e->getMessage() ) );
                    }
                }
                return;
            }

            // Fall back to random generation
            $posts = get_posts( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 50,
                'orderby'        => 'rand',
            ) );

            if ( empty( $posts ) ) {
                $this->log( 'warning', 'No published posts found for inspiration' );
                return;
            }

            $orchestrator = new ACB_Orchestrator( $this->options );

            for ( $i = 0; $i < $posts_to_generate; $i++ ) {
                $source_post = $posts[ array_rand( $posts ) ];
                $this->log( 'info', sprintf( 'Running generation cycle %d/%d using post "%s" as inspiration', $i + 1, $posts_to_generate, $source_post->post_title ) );

                $result = $orchestrator->run_generation_cycle( $source_post );

                if ( $result['success'] ) {
                    $this->log( 'info', sprintf( 'Successfully completed generation cycle %d', $i + 1 ) );
                } else {
                    $this->log( 'error', sprintf( 'Generation cycle %d failed: %s', $i + 1, $result['message'] ) );
                }
            }

        } catch ( Exception $e ) {
            $this->log( 'error', 'Scheduled generation failed: ' . $e->getMessage() );
        }
    }

    /**
     * Handle manual run AJAX request
     */
    public function handle_manual_run() {
        check_ajax_referer( 'acb_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        // Increase execution time for the multi-step generation pipeline.
        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 300 );
        }

        try {
            // Get a random published post
            $posts = get_posts( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'orderby'        => 'rand',
            ) );

            if ( empty( $posts ) ) {
                wp_send_json_error( array( 'message' => __( 'No published posts found for inspiration.', 'autonomous-content-bot' ) ) );
            }

            $source_post = $posts[0];
            $orchestrator = new ACB_Orchestrator( $this->options );
            $result = $orchestrator->run_generation_cycle( $source_post );

            if ( $result['success'] ) {
                wp_send_json_success( $result );
            } else {
                acb_log( 'error', 'Manual run pipeline failed: ' . ( $result['message'] ?? 'unknown error' ) );
                wp_send_json_error( array(
                    'message' => __( 'Content generation failed. Check the plugin logs for details.', 'autonomous-content-bot' ),
                ) );
            }

        } catch ( Throwable $e ) {
            acb_log( 'error', 'Manual run failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() );
            wp_send_json_error( array(
                'message' => __( 'Content generation failed. Check the plugin logs for details.', 'autonomous-content-bot' ),
            ) );
        }
    }

    /**
     * Handle get run status AJAX request
     * Returns the current status of a running generation cycle
     */
    public function handle_get_run_status() {
        check_ajax_referer( 'acb_admin_nonce', 'nonce' );

        $status_data = get_transient( 'acb_run_status' );
        $can_manage = current_user_can( 'manage_options' );
        if ( is_array( $status_data ) && ! $can_manage ) {
            unset( $status_data['message_admin'] );
        }

        if ( ! $can_manage ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        if ( $status_data === false ) {
            wp_send_json_success( array(
                'message' => __( 'No active generation process.', 'autonomous-content-bot' ),
                'status'  => 'idle',
            ) );
        }

        wp_send_json_success( $status_data );
    }

    /**
     * Handle connection test AJAX request
     */
    public function handle_test_connection() {
        check_ajax_referer( 'acb_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        try {
            $llm_client = new ACB_LLM_Client( $this->options );
            $result = $llm_client->test_connection();

            if ( $result['success'] ) {
                wp_send_json_success( $result );
            } else {
                wp_send_json_error( $result );
            }

        } catch ( Exception $e ) {
            acb_log( 'error', 'Connection test failed: ' . $e->getMessage() );
            wp_send_json_error( array( 'message' => __( 'Connection test failed. Check the plugin logs for details.', 'autonomous-content-bot' ) ) );
        }
    }

    /**
     * Handle test social connection AJAX request
     */
    public function handle_test_social_connection() {
        check_ajax_referer( 'acb_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $platform = sanitize_text_field( $_POST['platform'] ?? '' );

        if ( empty( $platform ) ) {
            wp_send_json_error( array( 'message' => __( 'Platform not specified.', 'autonomous-content-bot' ) ) );
        }

        try {
            // Load social provider classes
            require_once ACB_PLUGIN_DIR . 'includes/social-providers/interface-social-provider.php';

            $provider = null;

            // ACBP-SEC2 AC-S10 / scope item 3: a second, separate
            // consumption choke point for the same 4 credential fields
            // decrypted in ACB_Social_Promotion_Agent::init_providers() --
            // this AJAX "test connection" action constructs the provider
            // classes directly from $this->options and calls
            // test_connection(), which makes a real API call. Found via
            // this slice's own grep sweep (not named in INTAKE.md's
            // two-choke-point list); decrypted here with the same
            // ACB_Crypto_Helper::decrypt_or_plaintext() call, no new design.
            if ( $platform === 'twitter' ) {
                require_once ACB_PLUGIN_DIR . 'includes/social-providers/class-twitter-provider.php';
                $provider = new ACB_Twitter_Provider();
                $provider->set_credentials( array(
                    'api_key'       => $this->options['twitter_api_key'] ?? '',
                    'api_secret'    => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['twitter_api_secret'] ?? '' ),
                    'access_token'  => $this->options['twitter_access_token'] ?? '',
                    'access_secret' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['twitter_access_secret'] ?? '' ),
                ) );
            } elseif ( $platform === 'linkedin' ) {
                require_once ACB_PLUGIN_DIR . 'includes/social-providers/class-linkedin-provider.php';
                $provider = new ACB_LinkedIn_Provider();
                $provider->set_credentials( array(
                    'access_token' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['linkedin_access_token'] ?? '' ),
                    'person_urn'   => $this->options['linkedin_person_urn'] ?? '',
                ) );
            } elseif ( $platform === 'facebook' ) {
                require_once ACB_PLUGIN_DIR . 'includes/social-providers/class-facebook-provider.php';
                $provider = new ACB_Facebook_Provider();
                $provider->set_credentials( array(
                    'page_id'           => $this->options['facebook_page_id'] ?? '',
                    'page_access_token' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['facebook_page_access_token'] ?? '' ),
                ) );
            } elseif ( $platform === 'instagram' ) {
                require_once ACB_PLUGIN_DIR . 'includes/social-providers/class-instagram-provider.php';
                $provider = new ACB_Instagram_Provider();
                $provider->set_credentials( array(
                    'ig_business_id'    => $this->options['instagram_business_id'] ?? '',
                    'page_access_token' => ACB_Crypto_Helper::decrypt_or_plaintext( $this->options['facebook_page_access_token'] ?? '' ),
                ) );
            } else {
                wp_send_json_error( array( 'message' => __( 'Unknown platform.', 'autonomous-content-bot' ) ) );
            }

            $result = $provider->test_connection();

            if ( $result['success'] ) {
                wp_send_json_success( $result );
            } else {
                wp_send_json_error( $result );
            }

        } catch ( Exception $e ) {
            acb_log( 'error', 'Social connection test failed: ' . $e->getMessage() );
            wp_send_json_error( array( 'message' => __( 'Social connection test failed. Check the plugin logs for details.', 'autonomous-content-bot' ) ) );
        }
    }

    /**
     * AJAX: Fetch keyword metrics from Google Ads Keyword Planner.
     */
    public function ajax_keyword_metrics() {
        check_ajax_referer( 'acb_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $keywords = $_POST['keywords'] ?? array();
        if ( is_string( $keywords ) ) {
            $keywords = array_map( 'trim', explode( ',', $keywords ) );
        }

        $keywords = array_filter( array_map( 'sanitize_text_field', (array) $keywords ) );
        if ( empty( $keywords ) ) {
            wp_send_json_error( array( 'message' => __( 'No keywords provided.', 'autonomous-content-bot' ) ) );
        }

        $options = get_option( 'acb_settings', array() );
        if ( empty( $options['enable_keyword_intelligence'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Keyword intelligence is disabled.', 'autonomous-content-bot' ) ) );
        }

        $client = new ACB_Google_Ads_Client( $options );
        if ( ! $client->is_configured() ) {
            wp_send_json_error( array( 'message' => __( 'Google Ads is not configured.', 'autonomous-content-bot' ) ) );
        }

        $metrics = $client->get_keyword_metrics( $keywords );
        wp_send_json_success( array( 'metrics' => $metrics ) );
    }

    /**
     * Handle debug test AJAX request
     */
    public function handle_debug_test() {
        check_ajax_referer( 'acb_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $diagnostics = array();

        // Check PHP version
        $diagnostics[] = sprintf( 'PHP Version: %s %s', PHP_VERSION, version_compare( PHP_VERSION, '8.2', '>=' ) ? '(OK)' : '(REQUIRES 8.2+)' );

        // Check WordPress version
        global $wp_version;
        $diagnostics[] = sprintf( 'WordPress Version: %s', $wp_version );

        // Check API keys
        $provider = $this->options['llm_provider'] ?? 'openai';
        $key_map = array(
            'openai'    => 'openai_api_key',
            'anthropic' => 'anthropic_api_key',
            'google'    => 'google_api_key',
        );
        $api_key = $this->options[ $key_map[ $provider ] ] ?? '';
        $diagnostics[] = sprintf( 'LLM Provider: %s - API Key: %s', $provider, ! empty( $api_key ) ? 'Configured' : 'MISSING' );

        // Check image provider
        $image_provider = $this->options['image_provider'] ?? 'openai';
        $image_key = $this->options['image_api_key'] ?? '';
        $diagnostics[] = sprintf( 'Image Provider: %s - API Key: %s', $image_provider, ! empty( $image_key ) ? 'Configured' : 'MISSING' );

        // Check stock photo keys
        $diagnostics[] = sprintf( 'Pexels API Key: %s', ! empty( $this->options['pexels_api_key'] ) ? 'Configured' : 'Not set' );
        $diagnostics[] = sprintf( 'Unsplash API Key: %s', ! empty( $this->options['unsplash_api_key'] ) ? 'Configured' : 'Not set' );

        // Check cron
        $next_run = wp_next_scheduled( 'acb_generation_cron' );
        $diagnostics[] = sprintf( 'Cron Enabled: %s', ! empty( $this->options['cron_enabled'] ) ? 'Yes' : 'No' );
        $diagnostics[] = sprintf( 'Next Scheduled Run: %s', $next_run ? wp_date( 'Y-m-d H:i:s', $next_run ) : 'None' );

        // Check log directory
        $log_dir = WP_CONTENT_DIR . '/acb-logs';
        $diagnostics[] = sprintf( 'Log Directory: %s (%s)', $log_dir, is_writable( $log_dir ) ? 'Writable' : 'NOT WRITABLE' );

        // Check log file
        $log_file = $log_dir . '/acb.log';
        if ( file_exists( $log_file ) ) {
            $log_size = filesize( $log_file );
            $diagnostics[] = sprintf( 'Log File Size: %s', size_format( $log_size ) );

            // Show last few log lines
            $last_lines = read_last_lines( $log_file, 5 );
            $diagnostics[] = 'Recent Log Entries:';
            foreach ( $last_lines as $line ) {
                if ( ! empty( trim( $line ) ) ) {
                    $diagnostics[] = '  ' . $line;
                }
            }
        } else {
            $diagnostics[] = 'Log File: Not yet created';
        }

        // Check uploads directory
        $upload_dir = wp_upload_dir();
        $diagnostics[] = sprintf( 'Upload Directory: %s', is_writable( $upload_dir['path'] ) ? 'Writable' : 'NOT WRITABLE' );

        // Analytics
        $diagnostics[] = sprintf( 'Analytics Enabled: %s', ! empty( $this->options['enable_analytics'] ) ? 'Yes' : 'No' );
        $diagnostics[] = sprintf( 'GA4 Property ID: %s', ! empty( $this->options['ga_property_id'] ) ? 'Configured' : 'Not set' );

        // Memory
        $diagnostics[] = sprintf( 'Memory Limit: %s', ini_get( 'memory_limit' ) );
        $diagnostics[] = sprintf( 'Max Execution Time: %s seconds', ini_get( 'max_execution_time' ) );

        wp_send_json_success( array(
            'message'     => implode( "\n", $diagnostics ),
            'diagnostics' => $diagnostics,
        ) );
    }

    /**
     * Plugin activation
     */
    public function activate() {
        error_log('Autonomous Content Bot activate method called.');
        // Create log directory
        $log_dir = WP_CONTENT_DIR . '/acb-logs';
        if ( ! file_exists( $log_dir ) ) {
            wp_mkdir_p( $log_dir );
            // Add .htaccess to protect logs
            file_put_contents( $log_dir . '/.htaccess', 'Deny from all' );
        }

        // Set default options
        if ( ! get_option( 'acb_settings' ) ) {
            update_option( 'acb_settings', $this->get_default_options() );
        }

        // Flush rewrite rules
        flush_rewrite_rules();
        if ( class_exists( 'ACB_Audit_Table' ) ) {
            ACB_Audit_Table::create_table();
            update_option( 'acb_db_version', '1.0' );
        }
        if ( class_exists( 'ACB_Customer_DB' ) ) {
            ACB_Customer_DB::create_tables();
            ACB_Customer_DB::update_table_version();
        }
        if ( class_exists( 'ACB_Article_Run_DB' ) ) {
            ACB_Article_Run_DB::create_tables();
            ACB_Article_Run_DB::update_table_version();
        }
        if ( class_exists( 'ACB_Client_Roles' ) ) {
            ACB_Client_Roles::register();
        }
        error_log('Autonomous Content Bot activate method finished.');
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear scheduled events
        $timestamp = wp_next_scheduled( 'acb_generation_cron' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'acb_generation_cron' );
        }
        wp_clear_scheduled_hook( 'acb_background_crawl' );
        wp_clear_scheduled_hook( 'acb_generate_promotion_pack' );
        wp_clear_scheduled_hook( 'acb_daily_quota_rollover' );
    }

    /**
     * Ensure AEO audit table exists and is up to date.
     */
    public function maybe_upgrade_aeo_db() {
        if ( ! class_exists( 'ACB_Audit_Table' ) ) {
            return;
        }

        if ( get_option( 'acb_db_version' ) !== '1.0' ) {
            ACB_Audit_Table::create_table();
            update_option( 'acb_db_version', '1.0' );
        }
    }

    /**
     * Ensure customer tables exist and are up to date.
     */
    public function maybe_upgrade_customers_db() {
        if ( ! class_exists( 'ACB_Customer_DB' ) ) {
            return;
        }

        if ( ACB_Customer_DB::get_table_version() !== ACB_Customer_DB::DB_VERSION ) {
            ACB_Customer_DB::create_tables();
            ACB_Customer_DB::update_table_version();
        }

        if ( class_exists( 'ACB_Article_Run_DB' ) && ACB_Article_Run_DB::get_table_version() !== ACB_Article_Run_DB::DB_VERSION ) {
            ACB_Article_Run_DB::create_tables();
            ACB_Article_Run_DB::update_table_version();
        }
    }

    /**
     * Log a message
     *
     * @param string $level   Log level
     * @param string $message Message to log
     */
    public function log( $level, $message ) {
        if ( empty( $this->options['enable_logging'] ) ) {
            return;
        }

        $log_levels = array( 'debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3 );
        $current_level = $log_levels[ $this->options['log_level'] ?? 'info' ] ?? 1;
        $message_level = $log_levels[ $level ] ?? 1;

        if ( $message_level < $current_level ) {
            return;
        }

        $log_dir = WP_CONTENT_DIR . '/acb-logs';
        if ( ! file_exists( $log_dir ) ) {
            wp_mkdir_p( $log_dir );
        }

        $log_file = $log_dir . '/acb.log';
        $timestamp = current_time( 'Y-m-d H:i:s' );
        $log_entry = sprintf( "[%s] [%s] %s\n", $timestamp, strtoupper( $level ), $message );

        error_log( $log_entry, 3, $log_file );
    }

    /**
     * Get plugin options
     *
     * @return array
     */
    public function get_options() {
        return $this->options;
    }
}

// Initialize the plugin
function acb_init() {
    return Autonomous_Content_Bot::get_instance();
}
add_action( 'plugins_loaded', 'acb_init' );

// Activation/Deactivation (ACBP-RC1 fix): register_activation_hook() and
// register_deactivation_hook() must be called unconditionally on every
// request that loads this file (WordPress core contract -- see
// https://developer.wordpress.org/reference/functions/register_activation_hook/,
// "This function only works when the file is included from within the
// wp-content/plugins/ folder, and not from a plugin's subdirectory...
// [callback] must be added before plugins_loaded, or use the register
// function directly." -- they must NOT be nested inside a callback that
// is itself gated on 'plugins_loaded').
//
// The previous placement (inside Autonomous_Content_Bot::init_hooks(),
// which only runs from the plugin's own 'plugins_loaded' callback) meant
// that during a genuine WordPress activation request the registration
// happened too late: WordPress's activate_plugin() already fired
// 'plugins_loaded' for the bootstrap pass BEFORE it include_once()s this
// file for the first time and immediately fires
// "activate_{$plugin_basename}" -- by which point add_action() had never
// been called, so the activate() method body (default-options seed, log
// directory + .htaccess, flush_rewrite_rules(), and every
// ACB_*_DB::create_tables()/update_table_version() call) silently never
// ran. Confirmed via a real WordPress+MySQL environment (ACBP-RC1): a
// fresh `wp plugin activate autonomous-content-bot` never logged
// "Autonomous Content Bot activate method called." and left acb_settings
// unset. The php-cli stub harness (tests/run-tests.sh) never caught this
// because its fixtures call
// `Autonomous_Content_Bot::get_instance()->activate()` directly, bypassing
// real WordPress's do_action( "activate_{$plugin}" ) hook-timing entirely
// (tests/stubs/wp-stubs.php's register_activation_hook() records the
// callback but nothing in the harness ever exercises the timing gap that
// breaks it in real WordPress).
function acb_activate_plugin() {
    acb_init();
    Autonomous_Content_Bot::get_instance()->activate();
}
function acb_deactivate_plugin() {
    acb_init();
    Autonomous_Content_Bot::get_instance()->deactivate();
}
register_activation_hook( __FILE__, 'acb_activate_plugin' );
register_deactivation_hook( __FILE__, 'acb_deactivate_plugin' );

// Global logger function for agents
function acb_log( $level, $message ) {
    $plugin = Autonomous_Content_Bot::get_instance();
    $plugin->log( $level, $message );
}

<?php
/**
 * Onboarding Wizard
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Onboarding_Wizard {

    private static $instance = null;
    const OPTION_COMPLETED = 'acb_onboarding_completed';

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_wizard_page' ) );
        add_action( 'admin_init', array( $this, 'maybe_redirect_to_wizard' ) );
        add_action( 'admin_notices', array( $this, 'show_onboarding_notice' ) );
        add_action( 'wp_ajax_acb_wizard_test_api', array( $this, 'ajax_test_api' ) );
        add_action( 'wp_ajax_acb_wizard_save_step', array( $this, 'ajax_save_step' ) );
        add_action( 'wp_ajax_acb_wizard_generate_draft', array( $this, 'ajax_generate_draft' ) );
        add_action( 'wp_ajax_acb_wizard_complete', array( $this, 'ajax_complete' ) );
        add_action( 'wp_ajax_acb_wizard_get_models', array( $this, 'ajax_get_models' ) );
    }

    /**
     * Redirect to wizard if onboarding not complete and accessing plugin pages
     */
    public function maybe_redirect_to_wizard() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Skip if wizard is complete
        if ( get_option( self::OPTION_COMPLETED ) ) {
            return;
        }

        // Skip if already on wizard page
        $page = isset( $_GET['page'] ) ? sanitize_text_field( $_GET['page'] ) : '';
        if ( $page === 'acb-onboarding' ) {
            return;
        }

        // Skip if not on a plugin page
        $plugin_pages = array( 'autonomous-content-bot', 'acb-cockpit', 'acb_planner', 'acb-planner', 'acb-optimizer', 'acb-settings', 'acb-logs' );
        if ( ! in_array( $page, $plugin_pages, true ) ) {
            return;
        }

        // Skip if any API key is configured
        $settings = get_option( 'acb_settings', array() );
        if ( ! empty( $settings['openai_api_key'] ) || ! empty( $settings['anthropic_api_key'] ) || ! empty( $settings['google_api_key'] ) ) {
            return;
        }

        // Redirect to wizard
        wp_safe_redirect( admin_url( 'admin.php?page=acb-onboarding' ) );
        exit;
    }

    public function add_wizard_page() {
        add_submenu_page(
            null,
            __( 'Setup Wizard', 'autonomous-content-bot' ),
            __( 'Setup Wizard', 'autonomous-content-bot' ),
            'manage_options',
            'acb-onboarding',
            array( $this, 'render_wizard' )
        );
    }

    public function show_onboarding_notice() {
        if ( get_option( self::OPTION_COMPLETED ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( $screen && strpos( $screen->id, 'acb-onboarding' ) !== false ) {
            return;
        }
        $settings = get_option( 'acb_settings', array() );
        if ( ! empty( $settings['openai_api_key'] ) || ! empty( $settings['anthropic_api_key'] ) || ! empty( $settings['google_api_key'] ) ) {
            return;
        }
        ?>
        <div class="notice notice-info is-dismissible">
            <p>
                <strong><?php esc_html_e( 'Welcome to Autonomous Content Bot!', 'autonomous-content-bot' ); ?></strong>
                <?php esc_html_e( 'Complete the quick setup wizard to start generating AI-powered content.', 'autonomous-content-bot' ); ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding' ) ); ?>" class="button button-primary" style="margin-left: 10px;">
                    <?php esc_html_e( 'Start Setup', 'autonomous-content-bot' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    public function render_wizard() {
        $current_step = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1;
        $settings = get_option( 'acb_settings', array() );
        ?>
        <div class="wrap acb-wizard-wrap">
            <h1><?php esc_html_e( 'Content Bot Setup Wizard', 'autonomous-content-bot' ); ?></h1>

            <div class="acb-wizard-stepper" style="display: flex; gap: 10px; margin: 30px 0; justify-content: center;">
                <?php for ( $i = 1; $i <= 8; $i++ ) :
                    $active = $i === $current_step ? 'background: #2271b1; color: #fff;' : 'background: #f0f0f1; color: #50575e;';
                    $completed = $i < $current_step ? 'background: #00a32a; color: #fff;' : '';
                ?>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; <?php echo $completed ?: $active; ?>">
                            <?php echo $i < $current_step ? '&#10003;' : $i; ?>
                        </span>
                        <span style="font-size: 13px; <?php echo $i === $current_step ? 'font-weight: 600;' : ''; ?>">
                            <?php
                            $labels = array( 1 => 'Welcome', 2 => 'Prerequisites', 3 => 'API Keys', 4 => 'Google', 5 => 'Brand', 6 => 'Models', 7 => 'Publishing', 8 => 'First Draft' );
                            echo esc_html( $labels[ $i ] );
                            ?>
                        </span>
                        <?php if ( $i < 8 ) : ?>
                            <span style="width: 40px; height: 2px; background: #c3c4c7; margin: 0 5px;"></span>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>

            <div class="acb-wizard-content" style="max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border: 1px solid #c3c4c7; border-radius: 4px;">
                <?php
                switch ( $current_step ) {
                    case 1:
                        $this->render_step_welcome();
                        break;
                    case 2:
                        $this->render_step_prerequisites();
                        break;
                    case 3:
                        $this->render_step_api_keys( $settings );
                        break;
                    case 4:
                        $this->render_step_google_integrations( $settings );
                        break;
                    case 5:
                        $this->render_step_brand_keywords( $settings );
                        break;
                    case 6:
                        $this->render_step_models( $settings );
                        break;
                    case 7:
                        $this->render_step_publishing_social( $settings );
                        break;
                    case 8:
                        $this->render_step_first_draft( $settings );
                        break;
                }
                ?>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($) {
            $('.acb-test-api').on('click', function() {
                var $btn = $(this);
                var provider = $btn.data('provider');
                var keyField = $btn.closest('tr').find('input[type="password"]');
                var apiKey = keyField.val();
                var $status = $btn.next('.acb-api-status');

                $btn.prop('disabled', true).text('<?php esc_html_e( 'Testing...', 'autonomous-content-bot' ); ?>');
                $status.html('');

                $.post(ajaxurl, {
                    action: 'acb_wizard_test_api',
                    nonce: '<?php echo wp_create_nonce( 'acb_wizard_nonce' ); ?>',
                    provider: provider,
                    api_key: apiKey
                }, function(response) {
                    $btn.prop('disabled', false).text('<?php esc_html_e( 'Test', 'autonomous-content-bot' ); ?>');
                    if (response.success) {
                        $status.html('<span style="color: #00a32a;">&#10003; ' + response.data.message + '</span>');
                    } else {
                        $status.html('<span style="color: #d63638;">&#10007; ' + response.data.message + '</span>');
                    }
                });
            });

            $('.acb-wizard-save').on('click', function() {
                var $btn = $(this);
                var $form = $btn.closest('form');
                var formData = $form.serialize();

                $btn.prop('disabled', true).text('<?php esc_html_e( 'Saving...', 'autonomous-content-bot' ); ?>');

                $.post(ajaxurl, formData + '&action=acb_wizard_save_step&nonce=<?php echo wp_create_nonce( 'acb_wizard_nonce' ); ?>', function(response) {
                    if (response.success) {
                        window.location.href = response.data.next_url;
                    } else {
                        $btn.prop('disabled', false).text('<?php esc_html_e( 'Continue', 'autonomous-content-bot' ); ?>');
                        alert(response.data.message);
                    }
                });
            });

            $('.acb-generate-draft').on('click', function() {
                var $btn = $(this);
                var $status = $('#acb-draft-status');

                $btn.prop('disabled', true).text('<?php esc_html_e( 'Generating...', 'autonomous-content-bot' ); ?>');
                $status.show().html('<p><span class="spinner is-active" style="float: none; margin: 0 8px 0 0;"></span><?php esc_html_e( 'Running content generation pipeline (dry run)...', 'autonomous-content-bot' ); ?></p>');

                $.post(ajaxurl, {
                    action: 'acb_wizard_generate_draft',
                    nonce: '<?php echo wp_create_nonce( 'acb_wizard_nonce' ); ?>'
                }, function(response) {
                    $btn.prop('disabled', false).text('<?php esc_html_e( 'Generate First Draft', 'autonomous-content-bot' ); ?>');
                    if (response.success) {
                        var html = '<p style="color: #00a32a; font-weight: 600;">&#10003; ' + response.data.message + '</p>';
                        if (response.data.dry_run && response.data.html) {
                            html += '<div style="background: #fff; padding: 10px; border-radius: 4px; margin-top: 10px;">';
                            html += '<strong><?php esc_html_e( 'Suggested Topics:', 'autonomous-content-bot' ); ?></strong>';
                            html += response.data.html;
                            html += '</div>';
                        } else if (response.data.edit_url) {
                            html += '<p><a href="' + response.data.edit_url + '" class="button" target="_blank"><?php esc_html_e( 'View Draft', 'autonomous-content-bot' ); ?></a></p>';
                        }
                        $status.html(html);
                    } else {
                        $status.html('<p style="color: #d63638;">&#10007; ' + response.data.message + '</p>');
                    }
                }).fail(function() {
                    $btn.prop('disabled', false).text('<?php esc_html_e( 'Generate First Draft', 'autonomous-content-bot' ); ?>');
                    $status.html('<p style="color: #d63638;">&#10007; <?php esc_html_e( 'Request failed. Please try again.', 'autonomous-content-bot' ); ?></p>');
                });
            });

            $('.acb-complete-wizard').on('click', function() {
                $.post(ajaxurl, {
                    action: 'acb_wizard_complete',
                    nonce: '<?php echo wp_create_nonce( 'acb_wizard_nonce' ); ?>'
                }, function(response) {
                    window.location.href = response.data.redirect || '<?php echo esc_url( admin_url( "admin.php?page=acb-cockpit" ) ); ?>';
                });
            });
        });
        </script>
        <?php
    }

    private function render_step_prerequisites() {
        $php_version = phpversion();
        $wp_version = get_bloginfo( 'version' );
        $memory_limit = ini_get( 'memory_limit' );
        $permalinks = get_option( 'permalink_structure' );
        $has_curl = extension_loaded( 'curl' );
        $has_mbstring = extension_loaded( 'mbstring' );
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'System Prerequisites', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'Review your server and WordPress setup to ensure everything is ready.', 'autonomous-content-bot' ); ?></p>

        <table class="widefat" style="margin-top: 15px;">
            <tbody>
                <tr>
                    <td><strong><?php esc_html_e( 'PHP Version', 'autonomous-content-bot' ); ?></strong></td>
                    <td><?php echo esc_html( $php_version ); ?></td>
                    <td><?php echo version_compare( $php_version, '8.2', '>=' ) ? '<span style="color:#00a32a;">&#10003;</span>' : '<span style="color:#d63638;">&#10007;</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e( 'WordPress Version', 'autonomous-content-bot' ); ?></strong></td>
                    <td><?php echo esc_html( $wp_version ); ?></td>
                    <td><?php echo version_compare( $wp_version, '6.0', '>=' ) ? '<span style="color:#00a32a;">&#10003;</span>' : '<span style="color:#d63638;">&#10007;</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e( 'Memory Limit', 'autonomous-content-bot' ); ?></strong></td>
                    <td><?php echo esc_html( $memory_limit ); ?></td>
                    <td><?php echo wp_convert_hr_to_bytes( $memory_limit ) >= 134217728 ? '<span style="color:#00a32a;">&#10003;</span>' : '<span style="color:#dba617;">&#9888;</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e( 'cURL Extension', 'autonomous-content-bot' ); ?></strong></td>
                    <td><?php echo $has_curl ? esc_html__( 'Enabled', 'autonomous-content-bot' ) : esc_html__( 'Missing', 'autonomous-content-bot' ); ?></td>
                    <td><?php echo $has_curl ? '<span style="color:#00a32a;">&#10003;</span>' : '<span style="color:#d63638;">&#10007;</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e( 'mbstring Extension', 'autonomous-content-bot' ); ?></strong></td>
                    <td><?php echo $has_mbstring ? esc_html__( 'Enabled', 'autonomous-content-bot' ) : esc_html__( 'Missing', 'autonomous-content-bot' ); ?></td>
                    <td><?php echo $has_mbstring ? '<span style="color:#00a32a;">&#10003;</span>' : '<span style="color:#d63638;">&#10007;</span>'; ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e( 'Permalinks', 'autonomous-content-bot' ); ?></strong></td>
                    <td><?php echo $permalinks ? esc_html__( 'Pretty', 'autonomous-content-bot' ) : esc_html__( 'Plain', 'autonomous-content-bot' ); ?></td>
                    <td><?php echo $permalinks ? '<span style="color:#00a32a;">&#10003;</span>' : '<span style="color:#dba617;">&#9888;</span>'; ?></td>
                </tr>
            </tbody>
        </table>

        <p style="margin-top: 20px; text-align: center;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=1' ) ); ?>" class="button"><?php esc_html_e( 'Back', 'autonomous-content-bot' ); ?></a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=3' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Continue', 'autonomous-content-bot' ); ?></a>
        </p>
        <?php
    }

    private function render_step_welcome() {
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'Welcome to Content Bot!', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'This wizard will help you configure the plugin in just a few steps:', 'autonomous-content-bot' ); ?></p>
        <ul style="list-style: disc; margin-left: 20px;">
            <li><?php esc_html_e( 'Connect your AI provider (OpenAI, Anthropic, or Google)', 'autonomous-content-bot' ); ?></li>
            <li><?php esc_html_e( 'Select your preferred models', 'autonomous-content-bot' ); ?></li>
            <li><?php esc_html_e( 'Generate your first test article', 'autonomous-content-bot' ); ?></li>
        </ul>
        <p style="margin-top: 20px;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=2' ) ); ?>" class="button button-primary button-hero">
                <?php esc_html_e( 'Get Started', 'autonomous-content-bot' ); ?>
            </a>
        </p>
        <?php
    }

    private function render_step_api_keys( $settings ) {
        // ACBP-SEC1 fix: decrypt for display before the template below
        // (independent verification finding — this second write/display
        // path for the same 3 fields bypassed the main Settings page's
        // encrypt-on-save/decrypt-on-display pair entirely). Decrypting
        // here, rather than inline in the template markup below, keeps
        // the unrelated placeholder text on those lines untouched.
        $settings['openai_api_key'] = ACB_Crypto_Helper::decrypt_or_plaintext( $settings['openai_api_key'] ?? '' );
        $settings['anthropic_api_key'] = ACB_Crypto_Helper::decrypt_or_plaintext( $settings['anthropic_api_key'] ?? '' );
        $settings['google_api_key'] = ACB_Crypto_Helper::decrypt_or_plaintext( $settings['google_api_key'] ?? '' );
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'Connect Your AI Provider', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'Enter at least one API key. You can add more later in Settings.', 'autonomous-content-bot' ); ?></p>

        <form id="acb-wizard-api-form">
            <input type="hidden" name="step" value="3">
            <table class="form-table">
                <tr>
                    <th><label for="openai_api_key">OpenAI</label></th>
                    <td>
                        <input type="password" name="openai_api_key" id="openai_api_key" class="regular-text" value="<?php echo esc_attr( $settings['openai_api_key'] ?? '' ); ?>" placeholder="sk-...">
                        <button type="button" class="button acb-test-api" data-provider="openai"><?php esc_html_e( 'Test', 'autonomous-content-bot' ); ?></button>
                        <span class="acb-api-status"></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="anthropic_api_key">Anthropic</label></th>
                    <td>
                        <input type="password" name="anthropic_api_key" id="anthropic_api_key" class="regular-text" value="<?php echo esc_attr( $settings['anthropic_api_key'] ?? '' ); ?>" placeholder="sk-ant-...">
                        <button type="button" class="button acb-test-api" data-provider="anthropic"><?php esc_html_e( 'Test', 'autonomous-content-bot' ); ?></button>
                        <span class="acb-api-status"></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="google_api_key">Google AI</label></th>
                    <td>
                        <input type="password" name="google_api_key" id="google_api_key" class="regular-text" value="<?php echo esc_attr( $settings['google_api_key'] ?? '' ); ?>" placeholder="AIza... (e.g., AIzaSyC-...)">
                        <button type="button" class="button acb-test-api" data-provider="google"><?php esc_html_e( 'Test', 'autonomous-content-bot' ); ?></button>
                        <span class="acb-api-status"></span>
                    </td>
                </tr>
            </table>
            <p style="margin-top: 20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=2' ) ); ?>" class="button"><?php esc_html_e( 'Back', 'autonomous-content-bot' ); ?></a>
                <button type="button" class="button button-primary acb-wizard-save"><?php esc_html_e( 'Continue', 'autonomous-content-bot' ); ?></button>
            </p>
        </form>
        <?php
    }

    private function render_step_google_integrations( $settings ) {
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'Google Integrations', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'Connect Google Analytics and Search Console to improve content recommendations.', 'autonomous-content-bot' ); ?></p>

        <div class="notice notice-warning" style="margin: 0 0 15px;">
            <p>
                <strong><?php esc_html_e( 'This step alone does not activate Google Analytics.', 'autonomous-content-bot' ); ?></strong>
                <?php esc_html_e( 'The GA4 Property ID and Search Console URL below are saved, but no Analytics data will flow until you also add a Google Cloud service-account JSON credential on the main Settings page. That credential is not collected here.', 'autonomous-content-bot' ); ?>
            </p>
            <p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-settings' ) ); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e( 'Go to Settings → Analytics & Optimization to add your service-account credentials', 'autonomous-content-bot' ); ?>
                </a>
            </p>
        </div>

        <form id="acb-wizard-google-form">
            <input type="hidden" name="step" value="4">
            <table class="form-table">
                <tr>
                    <th><label for="ga_property_id"><?php esc_html_e( 'GA4 Property ID', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <input type="text" name="ga_property_id" id="ga_property_id" class="regular-text" value="<?php echo esc_attr( $settings['ga_property_id'] ?? '' ); ?>" placeholder="123456789">
                    </td>
                </tr>
                <tr>
                    <th><label for="gsc_site_url"><?php esc_html_e( 'Google Search Console Site URL', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <input type="text" name="gsc_site_url" id="gsc_site_url" class="regular-text" value="<?php echo esc_attr( $settings['gsc_site_url'] ?? '' ); ?>" placeholder="https://example.com">
                    </td>
                </tr>
            </table>
            <p style="margin-top: 20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=3' ) ); ?>" class="button"><?php esc_html_e( 'Back', 'autonomous-content-bot' ); ?></a>
                <button type="button" class="button button-primary acb-wizard-save"><?php esc_html_e( 'Continue', 'autonomous-content-bot' ); ?></button>
            </p>
        </form>
        <?php
    }

    private function render_step_brand_keywords( $settings ) {
        $aeo_settings = get_option( 'acb_aeo_settings', array() );
        $org = $aeo_settings['organization_details'] ?? array();
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'Brand & Keywords', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'Tell us about your organization and the keywords you want to target for AI summaries.', 'autonomous-content-bot' ); ?></p>

        <form id="acb-wizard-brand-form">
            <input type="hidden" name="step" value="5">
            <table class="form-table">
                <tr>
                    <th><label for="organization_name"><?php esc_html_e( 'Organization Name', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <input type="text" name="organization_name" id="organization_name" class="regular-text" value="<?php echo esc_attr( $org['name'] ?? '' ); ?>">
                    </td>
                </tr>
                <tr>
                    <th><label for="organization_description"><?php esc_html_e( 'Organization Description', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <textarea name="organization_description" id="organization_description" rows="3" class="large-text"><?php echo esc_textarea( $org['description'] ?? '' ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th><label for="organization_industry"><?php esc_html_e( 'Industry', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <input type="text" name="organization_industry" id="organization_industry" class="regular-text" value="<?php echo esc_attr( $org['industry'] ?? '' ); ?>">
                    </td>
                </tr>
                <tr>
                    <th><label for="targeted_llm_keywords"><?php esc_html_e( 'Targeted LLM Keywords', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <textarea name="targeted_llm_keywords" id="targeted_llm_keywords" rows="4" class="large-text" placeholder="<?php esc_attr_e( 'it services for businesses in tel aviv, best cloud solutions, managed IT support', 'autonomous-content-bot' ); ?>"><?php echo esc_textarea( $settings['targeted_llm_keywords'] ?? '' ); ?></textarea>
                    </td>
                </tr>
            </table>
            <p style="margin-top: 20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=4' ) ); ?>" class="button"><?php esc_html_e( 'Back', 'autonomous-content-bot' ); ?></a>
                <button type="button" class="button button-primary acb-wizard-save"><?php esc_html_e( 'Continue', 'autonomous-content-bot' ); ?></button>
            </p>
        </form>
        <?php
    }

    private function render_step_models( $settings ) {
        $provider = $settings['llm_provider'] ?? 'openai';

        // Get configured providers and their models
        $configured_providers = $this->get_configured_providers_with_models( $settings );
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'Select Your Models', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'Choose which AI models to use for content generation.', 'autonomous-content-bot' ); ?></p>

        <?php
        // ACBP-JOURNEY1 issue 2 (AC-2): make the model source (live
        // account fetch vs. the documented static fallback) explicit,
        // per configured provider.
        foreach ( $configured_providers as $provider_data_for_note ) {
            if ( ( $provider_data_for_note['models_source'] ?? 'static' ) === 'live' ) {
                ?>
                <p class="description" style="color:#00a32a;"><span class="dashicons dashicons-cloud" style="font-size:16px;vertical-align:text-bottom;"></span> <?php esc_html_e( 'Showing the models actually available to your connected account(s), fetched live from the provider.', 'autonomous-content-bot' ); ?></p>
                <?php
                break;
            }
        }
        $any_static = false;
        foreach ( $configured_providers as $provider_data_for_note ) {
            if ( ( $provider_data_for_note['models_source'] ?? 'static' ) === 'static' ) {
                $any_static = true;
                break;
            }
        }
        if ( $any_static ) :
            ?>
            <p class="description"><?php esc_html_e( 'Using the standard model list (press "Test" on the API Keys step to fetch the exact models available to your account).', 'autonomous-content-bot' ); ?></p>
            <?php
        endif;
        ?>

        <?php if ( empty( $configured_providers ) ) : ?>
            <div style="background: #fff3cd; padding: 15px; border-radius: 4px; border-left: 4px solid #ffc107;">
                <p style="margin: 0;"><strong><?php esc_html_e( 'No valid API keys configured.', 'autonomous-content-bot' ); ?></strong></p>
                <p style="margin: 10px 0 0 0;"><?php esc_html_e( 'Please go back and add at least one valid API key.', 'autonomous-content-bot' ); ?></p>
            </div>
            <p style="margin-top: 20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=3' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Back to API Keys', 'autonomous-content-bot' ); ?></a>
            </p>
        <?php else : ?>
        <form id="acb-wizard-models-form">
            <input type="hidden" name="step" value="6">
            <table class="form-table">
                <tr>
                    <th><label for="llm_provider"><?php esc_html_e( 'Provider', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <select name="llm_provider" id="llm_provider">
                            <?php foreach ( $configured_providers as $provider_id => $provider_data ) : ?>
                                <option value="<?php echo esc_attr( $provider_id ); ?>" <?php selected( $provider, $provider_id ); ?>>
                                    <?php echo esc_html( $provider_data['name'] ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="power_model"><?php esc_html_e( 'Power Model', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <select name="power_model" id="power_model">
                            <?php
                            $first_provider = reset( $configured_providers );
                            $current_provider_key = ! empty( $configured_providers[ $provider ] ) ? $provider : key( $configured_providers );
                            $power_models = $configured_providers[ $current_provider_key ]['power_models'] ?? array();
                            foreach ( $power_models as $model_id => $model_name ) : ?>
                                <option value="<?php echo esc_attr( $model_id ); ?>" <?php selected( $settings['power_model'] ?? '', $model_id ); ?>>
                                    <?php echo esc_html( $model_name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'Used for article generation (higher quality)', 'autonomous-content-bot' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><label for="speed_model"><?php esc_html_e( 'Speed Model', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <select name="speed_model" id="speed_model">
                            <?php
                            $speed_models = $configured_providers[ $current_provider_key ]['speed_models'] ?? array();
                            foreach ( $speed_models as $model_id => $model_name ) : ?>
                                <option value="<?php echo esc_attr( $model_id ); ?>" <?php selected( $settings['speed_model'] ?? '', $model_id ); ?>>
                                    <?php echo esc_html( $model_name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e( 'Used for analysis tasks (faster, lower cost)', 'autonomous-content-bot' ); ?></p>
                    </td>
                </tr>
            </table>
            <p style="margin-top: 20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=5' ) ); ?>" class="button"><?php esc_html_e( 'Back', 'autonomous-content-bot' ); ?></a>
                <button type="button" class="button button-primary acb-wizard-save"><?php esc_html_e( 'Continue', 'autonomous-content-bot' ); ?></button>
            </p>
        </form>
        <script>
        jQuery(document).ready(function($) {
            var providerModels = <?php echo wp_json_encode( $configured_providers ); ?>;

            $('#llm_provider').on('change', function() {
                var provider = $(this).val();
                var models = providerModels[provider] || {};

                // Update power models
                var $power = $('#power_model');
                $power.empty();
                $.each(models.power_models || {}, function(id, name) {
                    $power.append($('<option></option>').attr('value', id).text(name));
                });

                // Update speed models
                var $speed = $('#speed_model');
                $speed.empty();
                $.each(models.speed_models || {}, function(id, name) {
                    $speed.append($('<option></option>').attr('value', id).text(name));
                });
            });
        });
        </script>
        <?php endif;
    }

    /**
     * Get configured providers with their available models.
     *
     * ACBP-JOURNEY1 issue 1 fix: this used to carry its own hardcoded
     * duplicate of each provider's power/speed model catalog, which had
     * already drifted from the canonical catalogs in
     * includes/llm-providers/class-*-client.php (independently
     * confirmed: OpenAI's copy here was newer than the canonical class;
     * Anthropic's and Google's were older / used since-superseded
     * defaults) — exactly the kind of staleness that produces a
     * confusing 404 from the connection-test probe. There is now a
     * single source of truth: the provider classes themselves.
     *
     * ACBP-JOURNEY1 issue 2: when a live model list was cached for this
     * exact provider + key by a prior successful ajax_test_api() call
     * (see cache_live_models() below), it is used here in place of the
     * static catalog (split into power/speed buckets by a naming
     * heuristic); otherwise this falls back to the documented static
     * catalog (each provider class's own get_power_models()/
     * get_speed_models()), so the Models step is never empty just
     * because a live fetch hasn't happened yet (e.g. the key was saved
     * without ever pressing "Test").
     *
     * @param array $settings Current settings
     * @return array Providers with models
     */
    private function get_configured_providers_with_models( $settings ) {
        $catalog = array(
            'openai'    => array( 'class' => 'ACB_OpenAI_Client', 'key' => 'openai_api_key' ),
            'anthropic' => array( 'class' => 'ACB_Anthropic_Client', 'key' => 'anthropic_api_key' ),
            'google'    => array( 'class' => 'ACB_Google_Client', 'key' => 'google_api_key' ),
        );

        $providers = array();
        foreach ( $catalog as $provider_id => $meta ) {
            if ( empty( $settings[ $meta['key'] ] ) || ! class_exists( $meta['class'] ) ) {
                continue;
            }
            $client = new $meta['class']();

            $plaintext_key = ACB_Crypto_Helper::decrypt_or_plaintext( $settings[ $meta['key'] ] );
            $live_models = $plaintext_key !== ''
                ? get_transient( self::live_models_transient_key( $provider_id, $plaintext_key ) )
                : false;

            if ( is_array( $live_models ) && ! empty( $live_models ) ) {
                $split = self::split_models_by_speed( $live_models );
                $providers[ $provider_id ] = array(
                    'name'          => $client->get_display_name(),
                    'power_models'  => $split['power'],
                    'speed_models'  => $split['speed'],
                    'models_source' => 'live',
                );
                continue;
            }

            $providers[ $provider_id ] = array(
                'name'          => $client->get_display_name(),
                'power_models'  => $client->get_power_models(),
                'speed_models'  => $client->get_speed_models(),
                'models_source' => 'static',
            );
        }

        return $providers;
    }

    /**
     * Transient name for the cached live model list of one provider +
     * one exact key, so switching to a different key never reuses a
     * stale list from a previously-tested key.
     *
     * @param string $provider_id   'openai' | 'anthropic' | 'google'
     * @param string $plaintext_key The decrypted API key
     * @return string
     */
    private static function live_models_transient_key( string $provider_id, string $plaintext_key ): string {
        return 'acb_live_models_' . $provider_id . '_' . substr( hash( 'sha256', $plaintext_key ), 0, 16 );
    }

    /**
     * Best-effort live-fetch + cache of $provider's available models
     * right after a successful ajax_test_api() connection test.
     * Failure is silent by design: get_configured_providers_with_models()
     * falls back to the documented static catalog when no cached live
     * list is found (AC-2).
     *
     * @param ACB_LLM_Client $client        Already-constructed client for the tested provider only
     * @param string         $provider_id   'openai' | 'anthropic' | 'google'
     * @param string         $plaintext_key The exact key that was just tested
     */
    private static function cache_live_models( ACB_LLM_Client $client, string $provider_id, string $plaintext_key ) {
        if ( $plaintext_key === '' ) {
            return;
        }
        $result = $client->fetch_live_models( $provider_id );
        if ( empty( $result['success'] ) || empty( $result['models'] ) ) {
            return;
        }
        set_transient(
            self::live_models_transient_key( $provider_id, $plaintext_key ),
            $result['models'],
            HOUR_IN_SECONDS
        );
    }

    /**
     * Split a flat live-fetched model list (id => display_name) into
     * 'power' and 'speed' buckets by a naming heuristic (models whose id
     * or display name names a smaller/faster tier -- mini/flash/haiku/
     * nano/lite/turbo -- are "speed"; everything else is "power"). Every
     * provider names its faster/cheaper tier this way as of this
     * remediation's model catalogs, so this heuristic classifies
     * correctly for the catalogs already shipped here; it degrades
     * gracefully (an unrecognized new model name lands in "power",
     * still selectable) rather than dropping any live-fetched model.
     *
     * @param array<string,string> $models id => display_name
     * @return array{power: array<string,string>, speed: array<string,string>}
     */
    private static function split_models_by_speed( array $models ): array {
        $speed_markers = array( 'mini', 'flash', 'haiku', 'nano', 'lite', 'turbo' );
        $power = array();
        $speed = array();

        foreach ( $models as $id => $display_name ) {
            $haystack = strtolower( $id . ' ' . $display_name );
            $is_speed = false;
            foreach ( $speed_markers as $marker ) {
                if ( strpos( $haystack, $marker ) !== false ) {
                    $is_speed = true;
                    break;
                }
            }
            if ( $is_speed ) {
                $speed[ $id ] = $display_name;
            } else {
                $power[ $id ] = $display_name;
            }
        }

        // Never return an empty bucket when there is at least one model:
        // a provider whose entire live list happens to be all one tier
        // (e.g. only "-mini" models available to this key) should still
        // populate both the Power and Speed selects rather than leaving
        // one empty.
        if ( empty( $power ) && ! empty( $speed ) ) {
            $power = $speed;
        }
        if ( empty( $speed ) && ! empty( $power ) ) {
            $speed = $power;
        }

        return array( 'power' => $power, 'speed' => $speed );
    }

    private function render_step_publishing_social( $settings ) {
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'Publishing & Social', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'Configure publishing defaults and social promotion preferences.', 'autonomous-content-bot' ); ?></p>

        <form id="acb-wizard-publishing-form">
            <input type="hidden" name="step" value="7">
            <table class="form-table">
                <tr>
                    <th><label for="post_type"><?php esc_html_e( 'Content Type', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <select name="post_type" id="post_type">
                            <?php
                            $post_types = get_post_types( array( 'public' => true ), 'objects' );
                            foreach ( $post_types as $type ) :
                                ?>
                                <option value="<?php echo esc_attr( $type->name ); ?>" <?php selected( $settings['post_type'] ?? 'post', $type->name ); ?>>
                                    <?php echo esc_html( $type->labels->singular_name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="dry_run"><?php esc_html_e( 'Dry Run Mode', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <label>
                            <input type="checkbox" name="dry_run" id="dry_run" value="1" <?php checked( ! empty( $settings['dry_run'] ) ); ?>>
                            <?php esc_html_e( 'Generate previews without publishing', 'autonomous-content-bot' ); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th><label for="enable_social_promotion"><?php esc_html_e( 'Social Promotion', 'autonomous-content-bot' ); ?></label></th>
                    <td>
                        <label>
                            <input type="checkbox" name="enable_social_promotion" id="enable_social_promotion" value="1" <?php checked( ! empty( $settings['enable_social_promotion'] ) ); ?>>
                            <?php esc_html_e( 'Enable automatic social promotion', 'autonomous-content-bot' ); ?>
                        </label>
                    </td>
                </tr>
            </table>
            <p style="margin-top: 20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=6' ) ); ?>" class="button"><?php esc_html_e( 'Back', 'autonomous-content-bot' ); ?></a>
                <button type="button" class="button button-primary acb-wizard-save"><?php esc_html_e( 'Continue', 'autonomous-content-bot' ); ?></button>
            </p>
        </form>
        <?php
    }

    private function render_step_first_draft( $settings ) {
        ?>
        <h2 style="margin-top: 0;"><?php esc_html_e( 'Generate Your First Draft', 'autonomous-content-bot' ); ?></h2>
        <p><?php esc_html_e( 'Test your configuration by generating a sample article. This runs in dry-run mode to preview topic generation without publishing.', 'autonomous-content-bot' ); ?></p>

        <div style="background: #f0f6fc; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
            <p style="margin: 0;"><strong><?php esc_html_e( 'Dry Run Mode:', 'autonomous-content-bot' ); ?></strong> <?php esc_html_e( 'This will analyze your content and generate topic suggestions without creating a post. It\'s a safe way to test your API connection.', 'autonomous-content-bot' ); ?></p>
        </div>

        <div style="text-align: center; padding: 20px;">
            <button type="button" class="button button-hero acb-generate-draft">
                <?php esc_html_e( 'Generate First Draft', 'autonomous-content-bot' ); ?>
            </button>
        </div>

        <div id="acb-draft-status" style="margin: 20px 0; padding: 15px; background: #f0f0f1; border-radius: 4px; min-height: 50px; display: none;"></div>

        <p style="margin-top: 20px; text-align: center;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-onboarding&step=7' ) ); ?>" class="button"><?php esc_html_e( 'Back', 'autonomous-content-bot' ); ?></a>
            <button type="button" class="button button-primary acb-complete-wizard"><?php esc_html_e( 'Finish Setup', 'autonomous-content-bot' ); ?></button>
        </p>
        <?php
    }

    public function ajax_test_api() {
        check_ajax_referer( 'acb_wizard_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $provider = sanitize_text_field( $_POST['provider'] ?? '' );
        $api_key = sanitize_text_field( $_POST['api_key'] ?? '' );

        if ( empty( $api_key ) ) {
            wp_send_json_error( array( 'message' => __( 'API key is required.', 'autonomous-content-bot' ) ) );
        }

        $test_options = array(
            'llm_provider'     => $provider,
            'openai_api_key'   => $provider === 'openai' ? $api_key : '',
            'anthropic_api_key' => $provider === 'anthropic' ? $api_key : '',
            'google_api_key'   => $provider === 'google' ? $api_key : '',
        );

        try {
            $client = new ACB_LLM_Client( $test_options );
            $result = $client->test_connection();
            if ( $result['success'] ) {
                // ACBP-JOURNEY1 issue 2: after a verified connection,
                // best-effort live-fetch the provider's actually-
                // available models and cache them (keyed to this
                // provider + this exact key, so a different key never
                // reuses a stale cached list) for the Models step to
                // prefer over the static catalog. A failed/unsupported
                // fetch is silent here -- the documented static fallback
                // in get_configured_providers_with_models() covers it.
                self::cache_live_models( $client, $provider, $api_key );

                wp_send_json_success( array(
                    // ACBP-JOURNEY1 issue 1 fix: surface the real,
                    // provider-named result message (e.g. "Successfully
                    // connected to Anthropic (Claude) using ... model.")
                    // instead of a hardcoded generic string, so a
                    // successful test is as informative as a failed one.
                    'message' => $result['message'] ?? __( 'Connected!', 'autonomous-content-bot' ),
                ) );
            } else {
                // ACBP-JOURNEY1 issue 1 fix (the concrete, director-grounded
                // bug): test_connection() returns its failure text under
                // the 'message' key (see ACB_Base_LLM_Provider::
                // test_connection() / ACB_LLM_Client::test_connection()),
                // never 'error'. Reading $result['error'] here always
                // missed, silently discarding the real, clear,
                // provider-named failure reason (e.g. "Anthropic (Claude)
                // connection failed: Anthropic Error (404): model not
                // found") in favor of the generic fallback on every single
                // failure. Read the key the provider layer actually sets.
                wp_send_json_error( array( 'message' => $result['message'] ?? __( 'Connection failed.', 'autonomous-content-bot' ) ) );
            }
        } catch ( Exception $e ) {
            acb_log( 'error', 'Wizard API test failed: ' . $e->getMessage() );
            $safe_msg = wp_strip_all_tags( $e->getMessage() );
            if ( strlen( $safe_msg ) > 200 ) {
                $safe_msg = substr( $safe_msg, 0, 200 ) . '...';
            }
            wp_send_json_error( array( 'message' => $safe_msg ) );
        }
    }

    public function ajax_save_step() {
        check_ajax_referer( 'acb_wizard_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $step = absint( $_POST['step'] ?? 1 );
        $settings = get_option( 'acb_settings', array() );

        switch ( $step ) {
            case 2:
                break;
            case 3:
                $openai_key = sanitize_text_field( $_POST['openai_api_key'] ?? '' );
                $anthropic_key = sanitize_text_field( $_POST['anthropic_api_key'] ?? '' );
                $google_key = sanitize_text_field( $_POST['google_api_key'] ?? '' );
                if ( empty( $openai_key ) && empty( $anthropic_key ) && empty( $google_key ) ) {
                    wp_send_json_error( array( 'message' => __( 'Please enter at least one API key.', 'autonomous-content-bot' ) ) );
                }
                if ( ! empty( $openai_key ) ) {
                    $settings['llm_provider'] = 'openai';
                } elseif ( ! empty( $anthropic_key ) ) {
                    $settings['llm_provider'] = 'anthropic';
                } else {
                    $settings['llm_provider'] = 'google';
                }
                // ACBP-SEC1 fix: this write path bypassed sanitize_settings()'s
                // encryption entirely (independent verification finding).
                // Same helper, same envelope, so decrypt_or_plaintext() at any
                // read site (including this wizard's own step-3 redisplay)
                // handles values written here identically to values written
                // via the main Settings page.
                $settings['openai_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( $openai_key );
                $settings['anthropic_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( $anthropic_key );
                $settings['google_api_key'] = ACB_Crypto_Helper::encrypt_or_empty( $google_key );
                break;

            case 4:
                $settings['ga_property_id'] = sanitize_text_field( $_POST['ga_property_id'] ?? '' );
                $settings['gsc_site_url'] = sanitize_text_field( $_POST['gsc_site_url'] ?? '' );
                break;
            case 5:
                $aeo_settings = get_option( 'acb_aeo_settings', array() );
                $aeo_settings['organization_details'] = array(
                    'name'        => sanitize_text_field( $_POST['organization_name'] ?? '' ),
                    'description' => sanitize_textarea_field( $_POST['organization_description'] ?? '' ),
                    'industry'    => sanitize_text_field( $_POST['organization_industry'] ?? '' ),
                );
                update_option( 'acb_aeo_settings', $aeo_settings );
                $settings['targeted_llm_keywords'] = sanitize_textarea_field( $_POST['targeted_llm_keywords'] ?? '' );
                break;
            case 6:
                $settings['llm_provider'] = sanitize_text_field( $_POST['llm_provider'] ?? 'openai' );
                $settings['power_model'] = sanitize_text_field( $_POST['power_model'] ?? 'gpt-4.1' );
                $settings['speed_model'] = sanitize_text_field( $_POST['speed_model'] ?? 'gpt-4.1-mini' );
                break;
            case 7:
                $settings['post_type'] = sanitize_text_field( $_POST['post_type'] ?? 'post' );
                $settings['dry_run'] = ! empty( $_POST['dry_run'] );
                $settings['enable_social_promotion'] = ! empty( $_POST['enable_social_promotion'] );
                break;
        }

        update_option( 'acb_settings', $settings );

        $next_step = $step + 1;
        wp_send_json_success( array(
            'message'  => __( 'Settings saved.', 'autonomous-content-bot' ),
            'next_url' => admin_url( 'admin.php?page=acb-onboarding&step=' . $next_step ),
        ) );
    }

    public function ajax_generate_draft() {
        check_ajax_referer( 'acb_wizard_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 300 );
        }

        try {
            $settings = get_option( 'acb_settings', array() );
            // Enable dry_run mode to test the pipeline without creating posts
            $settings['dry_run'] = true;

            $source_posts = get_posts( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'orderby'        => 'rand',
            ) );

            if ( empty( $source_posts ) ) {
                $source_post = wp_insert_post( array(
                    'post_title'   => 'Sample Source Post',
                    'post_content' => 'This is a sample post for generating content ideas. The content bot will analyze this and create related content about technology, business strategies, and digital innovation.',
                    'post_status'  => 'publish',
                    'post_type'    => 'post',
                ) );
                $source_posts = array( get_post( $source_post ) );
            }

            $orchestrator = new ACB_Orchestrator( $settings );
            $result = $orchestrator->run_generation_cycle( $source_posts[0] );

            if ( $result['success'] ) {
                // Dry run returns topics instead of post_id
                if ( ! empty( $result['dry_run'] ) ) {
                    $topics_html = '<ul style="margin: 10px 0; padding-left: 20px;">';
                    foreach ( array_slice( $result['topics'] ?? array(), 0, 5 ) as $topic ) {
                        $topics_html .= '<li>' . esc_html( $topic ) . '</li>';
                    }
                    $topics_html .= '</ul>';

                    wp_send_json_success( array(
                        'message'  => __( 'API connection successful! Topic suggestions generated:', 'autonomous-content-bot' ),
                        'topics'   => $result['topics'] ?? array(),
                        'chosen'   => $result['chosen'] ?? '',
                        'html'     => $topics_html,
                        'dry_run'  => true,
                    ) );
                } elseif ( ! empty( $result['post_id'] ) ) {
                    wp_send_json_success( array(
                        'message'  => sprintf( __( 'Draft created: %s', 'autonomous-content-bot' ), get_the_title( $result['post_id'] ) ),
                        'edit_url' => get_edit_post_link( $result['post_id'], 'raw' ),
                        'post_id'  => $result['post_id'],
                    ) );
                } else {
                    wp_send_json_success( array(
                        'message' => $result['message'] ?? __( 'Generation completed.', 'autonomous-content-bot' ),
                    ) );
                }
            } else {
                wp_send_json_error( array( 'message' => $result['message'] ?? __( 'Generation failed.', 'autonomous-content-bot' ) ) );
            }
        } catch ( Exception $e ) {
            acb_log( 'error', 'Wizard draft generation failed: ' . $e->getMessage() );
            wp_send_json_error( array( 'message' => __( 'Draft generation failed. Check the plugin logs for details.', 'autonomous-content-bot' ) ) );
        }
    }

    /**
     * AJAX handler to get models for a provider
     */
    public function ajax_get_models() {
        check_ajax_referer( 'acb_wizard_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }

        $settings = get_option( 'acb_settings', array() );
        $providers = $this->get_configured_providers_with_models( $settings );

        wp_send_json_success( array( 'providers' => $providers ) );
    }

    public function ajax_complete() {
        check_ajax_referer( 'acb_wizard_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
        }
        update_option( self::OPTION_COMPLETED, true );
        wp_send_json_success( array( 'redirect' => admin_url( 'admin.php?page=acb-optimizer&subtab=gaps&first_scan=1' ) ) );
    }
}

<?php
/**
 * ACBP-JOURNEY1 issue 5: suppress unrelated third-party admin notices on
 * ACBP's own full-screen admin pages, while keeping ACBP's own notices
 * intact.
 *
 * Root cause (director-grounded, INTAKE.md issue 5): no code anywhere in
 * this plugin ever called remove_all_actions('admin_notices') (or the
 * 'all_admin_notices' equivalent) on its own screens, so any other
 * installed plugin's admin_notices output (update nags, review requests,
 * etc.) renders inside the wizard/cockpit UI above this plugin's own
 * content, which is confusing during the primary onboarding/optimizer
 * journey.
 *
 * Fix approach: hook very late, just before WordPress fires the
 * 'admin_notices' / 'all_admin_notices' actions (the 'in_admin_header'
 * action fires immediately before both), and on ACBP's own admin pages
 * only, strip any registered callback whose declaring class is not one
 * of this plugin's own ("ACB_"-prefixed) classes. This is additive and
 * scoped: it never touches admin_notices on any other plugin's screen,
 * and it never removes ACBP's own notices (show_onboarding_notice(),
 * show_admin_notices(), show_conflict_notice(), settings_errors()
 * output, etc.) because those are registered on ACB_*-prefixed classes.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Notice_Scope {

    private static $instance = null;

    /**
     * Hooks this suppression targets. Both are fired by WordPress
     * (wp-admin/admin-header.php) immediately after 'in_admin_header'.
     */
    const TARGET_HOOKS = array( 'admin_notices', 'all_admin_notices' );

    /**
     * Page slugs that constitute "ACBP's own screens" for this fix.
     * Kept as an explicit list (rather than a broad prefix guess) so the
     * scope is auditable; every slug here is a real add_menu_page() /
     * add_submenu_page() menu_slug registered by this plugin (see
     * autonomous-content-bot.php::add_admin_menu(),
     * class-acb-onboarding-wizard.php::add_wizard_page(),
     * class-acb-customers-page.php, class-acb-client-portal.php,
     * class-acb-runs-page.php).
     *
     * @return array
     */
    public static function acbp_page_slugs() {
        return array(
            'acb-cockpit',
            'acb-optimizer',
            'acb-planner',
            'acb-settings',
            'acb-logs',
            'acb-onboarding',
            'autonomous-content-bot',
            'acb_planner',
            'acb-customers',
            'acb-client-portal',
            'acb-runs',
        );
    }

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // 'in_admin_header' fires right before wp-admin's admin-header.php
        // does_action()s 'all_admin_notices' then 'admin_notices' — the
        // latest safe point to prune registered callbacks before either
        // fires, so nothing foreign renders even once.
        add_action( 'in_admin_header', array( $this, 'suppress_foreign_notices' ), 1 );
    }

    /**
     * Entry point. No-op on any screen that isn't one of ACBP's own.
     */
    public function suppress_foreign_notices() {
        if ( ! self::is_acbp_screen() ) {
            return;
        }
        foreach ( self::TARGET_HOOKS as $hook ) {
            self::strip_foreign_callbacks( $hook );
        }
    }

    /**
     * True when the current admin request is one of ACBP's own
     * full-screen pages ($_GET['page'] is how every screen in this
     * plugin family is addressed — the same signal maybe_redirect_to_wizard()
     * and get_current_tab() already key off, kept consistent here).
     *
     * @return bool
     */
    public static function is_acbp_screen() {
        if ( empty( $_GET['page'] ) ) {
            return false;
        }
        $page = sanitize_text_field( wp_unslash( $_GET['page'] ) );
        return in_array( $page, self::acbp_page_slugs(), true );
    }

    /**
     * Remove every callback registered on $hook whose declaring class is
     * not an ACBP class, leaving ACBP's own notice callbacks (and
     * WordPress core's settings_errors()-driven ones registered by this
     * plugin's own settings API usage) untouched.
     *
     * Mutates the live $wp_filter WP_Hook object directly — the standard
     * technique for selective (not blanket) admin_notices suppression,
     * since WordPress core only exposes remove_all_actions() (all-or-
     * nothing) and remove_action() (requires already knowing every
     * foreign callback signature, which by definition this plugin cannot
     * know in advance).
     *
     * @param string $hook Hook name ('admin_notices' | 'all_admin_notices').
     */
    private static function strip_foreign_callbacks( $hook ) {
        global $wp_filter;

        if ( empty( $wp_filter[ $hook ] ) ) {
            return;
        }

        $hook_obj = $wp_filter[ $hook ];

        // WP_Hook (WordPress 4.7+): public $callbacks keyed by priority.
        if ( is_object( $hook_obj ) && property_exists( $hook_obj, 'callbacks' ) && is_array( $hook_obj->callbacks ) ) {
            foreach ( $hook_obj->callbacks as $priority => $callbacks ) {
                foreach ( $callbacks as $id => $cb ) {
                    if ( ! self::is_acbp_callback( $cb['function'] ?? null ) ) {
                        unset( $hook_obj->callbacks[ $priority ][ $id ] );
                    }
                }
                if ( empty( $hook_obj->callbacks[ $priority ] ) ) {
                    unset( $hook_obj->callbacks[ $priority ] );
                }
            }
            return;
        }

        // Legacy (pre-4.7) global $wp_filter[$hook] shape: priority => id => array('function'=>..., ...).
        if ( is_array( $hook_obj ) ) {
            foreach ( $hook_obj as $priority => $callbacks ) {
                if ( ! is_array( $callbacks ) ) {
                    continue;
                }
                foreach ( $callbacks as $id => $cb ) {
                    if ( ! self::is_acbp_callback( $cb['function'] ?? null ) ) {
                        unset( $wp_filter[ $hook ][ $priority ][ $id ] );
                    }
                }
                if ( empty( $wp_filter[ $hook ][ $priority ] ) ) {
                    unset( $wp_filter[ $hook ][ $priority ] );
                }
            }
        }
    }

    /**
     * True when $function's declaring class (for an object/array
     * callable) or class name (for a static 'Class::method' string) is
     * one of this plugin's own ("ACB_"-prefixed) classes. Plain function
     * callbacks and closures are always treated as foreign (safe
     * default — this plugin never registers its own notices as bare
     * functions or closures; every admin_notices/all_admin_notices
     * callback it registers is a class method, per grep across this
     * repo's includes/ tree).
     *
     * @param mixed $function Any PHP callable shape, or null.
     * @return bool
     */
    private static function is_acbp_callback( $function ) {
        if ( $function === null ) {
            return false;
        }

        $class = '';
        if ( is_array( $function ) && isset( $function[0] ) ) {
            $class = is_object( $function[0] ) ? get_class( $function[0] ) : (string) $function[0];
        } elseif ( is_string( $function ) && strpos( $function, '::' ) !== false ) {
            list( $class ) = explode( '::', $function, 2 );
        } else {
            return false;
        }

        return strpos( $class, 'ACB_' ) === 0;
    }
}

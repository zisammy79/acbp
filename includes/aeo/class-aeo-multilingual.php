<?php
/**
 * AEO - Multilingual Compatibility
 *
 * Provides compatibility with Polylang and WPML for language-specific
 * Truth Pack (organization details) storage.
 *
 * @package    Autonomous_Content_Bot
 * @subpackage Autonomous_Content_Bot/includes/aeo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_AEO_Multilingual
 *
 * Handles multilingual plugin detection and language-specific data.
 */
class ACB_AEO_Multilingual {

    /**
     * Singleton instance.
     *
     * @var ACB_AEO_Multilingual|null
     */
    protected static $_instance = null;

    /**
     * Cached detection result.
     *
     * @var string|null 'polylang', 'wpml', or false
     */
    private $detected_plugin = null;

    /**
     * Get singleton instance.
     *
     * @return ACB_AEO_Multilingual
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
        // Detection happens on first use
    }

    /**
     * Check if a multilingual plugin is active.
     *
     * @return bool
     */
    public function is_multilingual_active(): bool {
        return false !== $this->get_detected_plugin();
    }

    /**
     * Get the detected multilingual plugin.
     *
     * @return string|false 'polylang', 'wpml', or false
     */
    public function get_detected_plugin() {
        if ( null === $this->detected_plugin ) {
            $this->detected_plugin = $this->detect_plugin();
        }
        return $this->detected_plugin;
    }

    /**
     * Detect which multilingual plugin is active.
     *
     * @return string|false
     */
    private function detect_plugin() {
        // Check Polylang
        if ( function_exists( 'pll_current_language' ) && function_exists( 'pll_languages_list' ) ) {
            return 'polylang';
        }

        // Check WPML
        if ( defined( 'ICL_SITEPRESS_VERSION' ) && function_exists( 'icl_get_languages' ) ) {
            return 'wpml';
        }

        return false;
    }

    /**
     * Get the current language code.
     *
     * @return string Language code (e.g., 'en', 'fr') or empty string.
     */
    public function get_current_language(): string {
        $plugin = $this->get_detected_plugin();

        if ( 'polylang' === $plugin ) {
            $lang = pll_current_language( 'slug' );
            return $lang ?: '';
        }

        if ( 'wpml' === $plugin ) {
            return apply_filters( 'wpml_current_language', '' );
        }

        return '';
    }

    /**
     * Get the default language code.
     *
     * @return string
     */
    public function get_default_language(): string {
        $plugin = $this->get_detected_plugin();

        if ( 'polylang' === $plugin ) {
            return pll_default_language( 'slug' );
        }

        if ( 'wpml' === $plugin ) {
            global $sitepress;
            if ( $sitepress && method_exists( $sitepress, 'get_default_language' ) ) {
                return $sitepress->get_default_language();
            }
            return apply_filters( 'wpml_default_language', 'en' );
        }

        return '';
    }

    /**
     * Get all active languages.
     *
     * @return array Array of language info: [['code' => 'en', 'name' => 'English', 'flag' => ''], ...]
     */
    public function get_languages(): array {
        $plugin = $this->get_detected_plugin();
        $languages = array();

        if ( 'polylang' === $plugin ) {
            $pll_languages = pll_languages_list( array( 'fields' => array() ) );
            foreach ( $pll_languages as $lang ) {
                $languages[] = array(
                    'code' => $lang->slug,
                    'name' => $lang->name,
                    'flag' => $lang->flag_url ?? '',
                );
            }
        }

        if ( 'wpml' === $plugin ) {
            $wpml_languages = apply_filters( 'wpml_active_languages', array(), array( 'skip_missing' => 0 ) );
            foreach ( $wpml_languages as $lang ) {
                $languages[] = array(
                    'code' => $lang['code'] ?? $lang['language_code'],
                    'name' => $lang['translated_name'] ?? $lang['native_name'] ?? $lang['code'],
                    'flag' => $lang['country_flag_url'] ?? '',
                );
            }
        }

        return $languages;
    }

    /**
     * Get organization details for a specific language.
     *
     * Falls back to default language if specific language not set.
     *
     * @param string|null $lang Language code. Null for current language.
     * @return array Organization details.
     */
    public function get_organization_details( $lang = null ): array {
        $options = get_option( 'acb_aeo_settings', array() );

        // Default organization details (fallback)
        $defaults = array(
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
        );

        // If no multilingual plugin, return standard details
        if ( ! $this->is_multilingual_active() ) {
            return wp_parse_args( $options['organization_details'] ?? array(), $defaults );
        }

        // Determine language
        if ( null === $lang ) {
            $lang = $this->get_current_language();
        }

        // Try language-specific details first
        $lang_key = 'organization_details_' . $lang;
        if ( ! empty( $options[ $lang_key ] ) && is_array( $options[ $lang_key ] ) ) {
            // Merge with defaults, then override with base details, then language-specific
            $base_details = $options['organization_details'] ?? array();
            $lang_details = $options[ $lang_key ];

            // Only use language-specific values that are not empty
            $merged = wp_parse_args( $base_details, $defaults );
            foreach ( $lang_details as $key => $value ) {
                if ( ! empty( $value ) ) {
                    $merged[ $key ] = $value;
                }
            }
            return $merged;
        }

        // Fall back to base organization details
        return wp_parse_args( $options['organization_details'] ?? array(), $defaults );
    }

    /**
     * Save organization details for a specific language.
     *
     * @param array       $details Organization details.
     * @param string|null $lang    Language code. Null for base/default.
     * @return bool
     */
    public function save_organization_details( array $details, $lang = null ): bool {
        $options = get_option( 'acb_aeo_settings', array() );

        if ( null === $lang || ! $this->is_multilingual_active() ) {
            // Save as base organization details
            $options['organization_details'] = $details;
        } else {
            // Save as language-specific
            $lang_key = 'organization_details_' . sanitize_key( $lang );
            $options[ $lang_key ] = $details;
        }

        return update_option( 'acb_aeo_settings', $options );
    }

    /**
     * Get the option key for organization details for a language.
     *
     * @param string|null $lang Language code.
     * @return string
     */
    public function get_org_details_key( $lang = null ): string {
        if ( null === $lang || ! $this->is_multilingual_active() ) {
            return 'organization_details';
        }
        return 'organization_details_' . sanitize_key( $lang );
    }

    /**
     * Check if language-specific details exist.
     *
     * @param string $lang Language code.
     * @return bool
     */
    public function has_language_details( string $lang ): bool {
        $options = get_option( 'acb_aeo_settings', array() );
        $lang_key = 'organization_details_' . $lang;
        return ! empty( $options[ $lang_key ] );
    }

    /**
     * Get multilingual status info for admin display.
     *
     * @return array
     */
    public function get_status_info(): array {
        $plugin = $this->get_detected_plugin();

        if ( ! $plugin ) {
            return array(
                'active'       => false,
                'plugin'       => null,
                'plugin_name'  => null,
                'languages'    => array(),
                'current_lang' => '',
            );
        }

        $plugin_names = array(
            'polylang' => 'Polylang',
            'wpml'     => 'WPML',
        );

        return array(
            'active'       => true,
            'plugin'       => $plugin,
            'plugin_name'  => $plugin_names[ $plugin ] ?? $plugin,
            'languages'    => $this->get_languages(),
            'current_lang' => $this->get_current_language(),
            'default_lang' => $this->get_default_language(),
        );
    }
}

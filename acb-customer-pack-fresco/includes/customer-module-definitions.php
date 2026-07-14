<?php
/**
 * Fresco customer module definitions (parent-side customer pack).
 *
 * Registered into the product's customer-module registry via the
 * 'acb_customer_module_definitions' filter (see the pack plugin file).
 * Pure data — defines no classes and registers no hooks. All relative
 * file paths resolve against base_dir (this pack's own directory); the
 * product resolves customer implementations exclusively through the
 * registry (files / optional_classes / provides), never by name.
 *
 * @package ACB_Customer_Pack_Fresco
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'fresco' => array(
        // All relative paths below resolve against this pack directory.
        'base_dir'         => dirname( __DIR__ ) . '/',

        // Loaded (in this order, at the exact loader position of the old
        // hard require) when the module is enabled — identical to the
        // pre-registry hardcoded load set.
        'files'            => array(
            'includes/class-acb-fresco-month1-content.php',
        ),

        // Loadable on demand via ACB_Customer_Modules::load_optional_class()
        // / provider_class(); never present when the module is disabled.
        'optional_classes' => array(
            'ACB_Fresco_Month1_Content'         => 'includes/class-acb-fresco-month1-content.php',
            'ACB_Fresco_Premium_Content_Method' => 'includes/class-acb-fresco-premium-content-method.php',
            'ACB_Fresco_Research_Packet'        => 'includes/class-acb-fresco-research-packet.php',
            'ACB_Fresco_Section_Plan'           => 'includes/class-acb-fresco-section-plan.php',
        ),

        // Capability map consumed by ACB_Customer_Modules::provider_class().
        // Generic product code resolves these implementations without
        // naming any customer class.
        'provides'         => array(
            'month1_content'         => 'ACB_Fresco_Month1_Content',
            'premium_content_method' => 'ACB_Fresco_Premium_Content_Method',
            'research_packet'        => 'ACB_Fresco_Research_Packet',
            'section_plan'           => 'ACB_Fresco_Section_Plan',
        ),

        // One-time upgrade detection — exactly the condition the site guard
        // has keyed on since before the registry (customer record 6 exists
        // and its site_url host normalizes to fresco.cafe). Fresh installs
        // have no such record: nothing enables.
        'detect'           => static function (): bool {
            if ( ! class_exists( 'ACB_Customer_Manager' ) || ! class_exists( 'ACB_Customer_Site_Guard' ) ) {
                return false;
            }
            $customer = ACB_Customer_Manager::get( 6 );
            if ( ! is_array( $customer ) ) {
                return false;
            }
            return ACB_Customer_Site_Guard::host_from_url( (string) ( $customer['site_url'] ?? '' ) ) === 'fresco.cafe';
        },

        // Seeded once by the migration when detected. The site guard reads
        // these pins from configuration; values are byte-identical to the
        // former hardcoded constants.
        'seed_options'     => array(
            'acb_customer_site_pins' => array(
                6 => array(
                    'host'             => 'fresco.cafe',
                    'site_url'         => 'https://fresco.cafe',
                    'connector_prefix' => 'https://fresco.cafe/wp-json/acb-connector/v1/',
                ),
            ),
        ),
    ),
);

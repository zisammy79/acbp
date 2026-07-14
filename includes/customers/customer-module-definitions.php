<?php
/**
 * Customer module definitions (parent plugin).
 *
 * The only place outside gated customer class bodies where customer
 * identifiers may appear. Consumed by ACB_Customer_Modules and filterable
 * via 'acb_customer_module_definitions'. Pure data — defines no classes
 * and registers no hooks.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'fresco' => array(
        // Loaded (in this order, at the exact loader position of the old
        // hard require) when the module is enabled — identical to the
        // pre-registry hardcoded load set.
        'files'            => array(
            'includes/customers/class-acb-fresco-month1-content.php',
        ),

        // Loadable on demand via ACB_Customer_Modules::load_optional_class();
        // never present when the module is disabled. class_exists() remains
        // the guard at the call site (customer article generator).
        'optional_classes' => array(
            'ACB_Fresco_Premium_Content_Method' => 'includes/customers/class-acb-fresco-premium-content-method.php',
        ),

        // One-time upgrade detection — exactly the condition the site guard
        // has keyed on until now (ACB_Customer_Site_Guard FRESCO_CUSTOMER_ID
        // / FRESCO_SITE_URL pins, validated in validate_before_generation):
        // customer record 6 exists and its site_url host normalizes to
        // fresco.cafe. Fresh installs have no such record: nothing enables.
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

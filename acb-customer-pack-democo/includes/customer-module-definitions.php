<?php
/**
 * DemoCo customer module definitions (parent-side, SYNTHETIC/validation pack).
 *
 * Registered into the product's customer-module registry via the
 * 'acb_customer_module_definitions' filter (see the pack plugin file).
 * Pure data — defines no classes and registers no hooks. All relative
 * file paths resolve against base_dir (this pack's own directory); the
 * product resolves customer implementations exclusively through the
 * registry (files / optional_classes / provides), never by name — the
 * exact same contract acb-customer-pack-fresco relies on.
 *
 * Every registry extension point exercised by the Fresco pack is
 * exercised here too (base_dir, files, optional_classes, provides,
 * detect, seed_options), with a distinct module id ("democo"), a
 * distinct customer id (42, never collides with Fresco's 6), and a
 * distinct reserved non-routable test domain (democo.example.invalid,
 * never fresco.cafe).
 *
 * @package ACB_Customer_Pack_Democo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'democo' => array(
        // All relative paths below resolve against this pack directory.
        'base_dir'         => dirname( __DIR__ ) . '/',

        // Loaded (in this order) when the module is enabled.
        'files'            => array(
            'includes/class-acb-democo-content.php',
        ),

        // Loadable on demand via ACB_Customer_Modules::load_optional_class()
        // / provider_class(); never present when the module is disabled.
        'optional_classes' => array(
            'ACB_Democo_Optional_Widget' => 'includes/class-acb-democo-optional-widget.php',
        ),

        // Capability map consumed by ACB_Customer_Modules::provider_class().
        // Deliberately namespaced ("democo_*") so it can never collide with
        // or accidentally satisfy Fresco's capability ids
        // (month1_content / premium_content_method / research_packet /
        // section_plan) — proves capability resolution is per-module, not
        // a shared namespace that could leak between customers.
        'provides'         => array(
            'democo_summary_content' => 'ACB_Democo_Content',
            'democo_optional_widget' => 'ACB_Democo_Optional_Widget',
        ),

        // One-time upgrade detection — mirrors Fresco's pattern exactly,
        // keyed on a different customer id (42) and a different expected
        // host (democo.example.invalid). Fresh installs (no such customer
        // record) detect nothing and enable nothing.
        'detect'           => static function (): bool {
            if ( ! class_exists( 'ACB_Customer_Manager' ) || ! class_exists( 'ACB_Customer_Site_Guard' ) ) {
                return false;
            }
            $customer = ACB_Customer_Manager::get( 42 );
            if ( ! is_array( $customer ) ) {
                return false;
            }
            return ACB_Customer_Site_Guard::host_from_url( (string) ( $customer['site_url'] ?? '' ) ) === 'democo.example.invalid';
        },

        // Seeded once by the migration when detected, via the exact same
        // config-driven seed_options mechanism Fresco uses (no new
        // hardcoded pin code path). Keyed on customer id 42, distinct from
        // Fresco's customer id 6, and stored in the SAME shared
        // acb_customer_site_pins option — the registry must merge both
        // customers' pins into that one option without either overwriting
        // the other (the exact cross-contamination risk this slice tests).
        'seed_options'     => array(
            'acb_customer_site_pins' => array(
                42 => array(
                    'host'             => 'democo.example.invalid',
                    'site_url'         => 'https://democo.example.invalid',
                    'connector_prefix' => 'https://democo.example.invalid/wp-json/acb-connector/v1/',
                ),
            ),
        ),
    ),
);

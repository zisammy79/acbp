<?php
/**
 * DemoCo customer module definitions (connector-side, SYNTHETIC/validation pack).
 *
 * Registered into the connector's customer-module registry via the
 * 'acb_connector_customer_module_definitions' filter (see the pack
 * plugin file). Pure data — defines no classes and registers no hooks.
 * All relative file paths resolve against base_dir (this pack's own
 * directory) — identical shape to acb-connector-pack-fresco.
 *
 * @package ACB_Connector_Pack_Democo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'democo' => array(
        // All relative paths below resolve against this pack directory.
        'base_dir' => dirname( __DIR__ ) . '/',

        // Loaded when the module is enabled. The class file self-boots on
        // load, exactly as the Fresco connector pack's class does.
        'files'    => array(
            'includes/class-democo-articles-presentation.php',
        ),

        // One-time upgrade detection — mirrors Fresco's connector-side
        // detect() exactly, keyed on a distinct expected host
        // (democo.example.invalid, never fresco.cafe/www.fresco.cafe).
        'detect'   => static function (): bool {
            $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
            return $host === 'democo.example.invalid' || $host === 'www.democo.example.invalid';
        },
    ),
);

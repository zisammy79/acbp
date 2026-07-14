<?php
/**
 * Fresco customer module definitions (connector-side customer pack).
 *
 * Registered into the connector's customer-module registry via the
 * 'acb_connector_customer_module_definitions' filter (see the pack
 * plugin file). Pure data — defines no classes and registers no hooks.
 * All relative file paths resolve against base_dir (this pack's own
 * directory).
 *
 * @package ACB_Connector_Pack_Fresco
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'fresco' => array(
        // All relative paths below resolve against this pack directory.
        'base_dir' => dirname( __DIR__ ) . '/',

        // Loaded at the exact loader position of the old hard require when
        // the module is enabled — identical to the pre-registry load set.
        // The class file self-boots on load, exactly as before.
        'files'    => array(
            'includes/class-fresco-articles-presentation.php',
        ),

        // One-time upgrade detection — exactly the condition
        // ACB_Fresco_Articles_Presentation::is_fresco_site() has keyed on
        // since before the registry: this site's home_url host is
        // fresco.cafe (with or without www). Anywhere else: nothing enables.
        'detect'   => static function (): bool {
            $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
            return $host === 'fresco.cafe' || $host === 'www.fresco.cafe';
        },
    ),
);

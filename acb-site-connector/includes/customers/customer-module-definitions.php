<?php
/**
 * Customer module definitions (site connector).
 *
 * The only place outside gated customer class bodies where customer
 * identifiers may appear. Consumed by ACB_Connector_Customer_Modules and
 * filterable via 'acb_connector_customer_module_definitions'. Pure data —
 * defines no classes and registers no hooks.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'fresco' => array(
        // Loaded at the exact loader position of the old hard require when
        // the module is enabled — identical to the pre-registry load set.
        // The class file self-boots on load, exactly as before.
        'files'  => array(
            'includes/class-fresco-articles-presentation.php',
        ),

        // One-time upgrade detection — exactly the condition
        // ACB_Fresco_Articles_Presentation::is_fresco_site() has keyed on
        // until now: this site's home_url host is fresco.cafe (with or
        // without www). Anywhere else: nothing enables.
        'detect' => static function (): bool {
            $host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
            return $host === 'fresco.cafe' || $host === 'www.fresco.cafe';
        },
    ),
);

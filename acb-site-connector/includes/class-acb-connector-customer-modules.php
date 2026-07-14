<?php
/**
 * Connector customer module registry — config-driven loading of
 * customer-specific presentation code.
 *
 * This core is customer-neutral: it contains no customer identifiers,
 * domains or file names. Customer-specific module definitions live in
 * includes/customers/customer-module-definitions.php and are filterable
 * via 'acb_connector_customer_module_definitions'.
 *
 * Options:
 * - acb_connector_customer_modules          list of enabled module ids
 *   (filterable via 'acb_connector_customer_modules').
 * - acb_connector_customer_modules_migrated one-time migration audit record.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Customer_Modules {

    const OPTION = 'acb_connector_customer_modules';

    const MIGRATED_OPTION = 'acb_connector_customer_modules_migrated';

    const DEFINITIONS_FILE = 'includes/customers/customer-module-definitions.php';

    /**
     * Module definitions: module id => definition array with keys:
     * - files        connector-relative php files loaded when enabled.
     * - detect       callable(): bool — one-time upgrade detection.
     * - seed_options option name => value, written once when detected.
     */
    public static function definitions(): array {
        $definitions = array();
        $file        = ACB_CONNECTOR_DIR . self::DEFINITIONS_FILE;
        if ( is_readable( $file ) ) {
            $loaded = include $file;
            if ( is_array( $loaded ) ) {
                $definitions = $loaded;
            }
        }
        return (array) apply_filters( 'acb_connector_customer_module_definitions', $definitions );
    }

    /**
     * Enabled module ids from configuration (never from code defaults).
     */
    public static function enabled_modules(): array {
        $enabled = get_option( self::OPTION, array() );
        if ( ! is_array( $enabled ) ) {
            $enabled = array();
        }
        $normalized = array();
        foreach ( $enabled as $module_id ) {
            $module_id = (string) $module_id;
            if ( $module_id !== '' ) {
                $normalized[] = $module_id;
            }
        }
        $filtered = apply_filters( 'acb_connector_customer_modules', array_values( array_unique( $normalized ) ) );
        return is_array( $filtered ) ? array_values( array_unique( $filtered ) ) : array();
    }

    /**
     * Load every file of every enabled module.
     *
     * @return array Loaded connector-relative paths.
     */
    public static function load_enabled(): array {
        $loaded      = array();
        $definitions = self::definitions();
        foreach ( self::enabled_modules() as $module_id ) {
            if ( ! isset( $definitions[ $module_id ] ) || ! is_array( $definitions[ $module_id ] ) ) {
                continue;
            }
            foreach ( (array) ( $definitions[ $module_id ]['files'] ?? array() ) as $relative ) {
                $path = ACB_CONNECTOR_DIR . (string) $relative;
                if ( is_readable( $path ) ) {
                    require_once $path;
                    $loaded[] = (string) $relative;
                }
            }
        }
        return $loaded;
    }

    /**
     * One-time, idempotent upgrade migration.
     *
     * Detected modules are enabled (only when the operator has not already
     * configured the option) and their seed options written (only when
     * absent). Fresh installs detect nothing and get no modules enabled.
     */
    public static function maybe_migrate(): void {
        if ( get_option( self::MIGRATED_OPTION ) !== false ) {
            return;
        }

        $detected = array();
        $seeded   = array();
        foreach ( self::definitions() as $module_id => $definition ) {
            if ( ! is_array( $definition ) || ! isset( $definition['detect'] ) || ! is_callable( $definition['detect'] ) ) {
                continue;
            }
            if ( true !== call_user_func( $definition['detect'] ) ) {
                continue;
            }
            $detected[] = (string) $module_id;
            foreach ( (array) ( $definition['seed_options'] ?? array() ) as $option_name => $value ) {
                if ( get_option( $option_name ) === false ) {
                    update_option( $option_name, $value );
                    $seeded[] = (string) $option_name;
                }
            }
        }

        if ( ! empty( $detected ) && get_option( self::OPTION ) === false ) {
            update_option( self::OPTION, array_values( array_unique( $detected ) ) );
        }

        update_option(
            self::MIGRATED_OPTION,
            array(
                'schema_version'   => '1.0',
                'migrated_at'      => gmdate( 'c' ),
                'detected_modules' => array_values( array_unique( $detected ) ),
                'seeded_options'   => array_values( array_unique( $seeded ) ),
            )
        );
    }
}

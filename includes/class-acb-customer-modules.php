<?php
/**
 * Customer module registry — config-driven loading of customer-specific code.
 *
 * This core is customer-neutral: it contains no customer identifiers,
 * domains or file names. Customer-specific module definitions live in
 * includes/customers/customer-module-definitions.php (a customers/ body)
 * and are filterable via 'acb_customer_module_definitions'.
 *
 * Options:
 * - acb_customer_modules          list of enabled module ids (filterable
 *                                 via 'acb_customer_modules').
 * - acb_customer_modules_migrated one-time migration audit record.
 * - definition-declared seed options (for example customer site pins)
 *   written once by the migration when a module is detected.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Modules {

    const OPTION = 'acb_customer_modules';

    const MIGRATED_OPTION = 'acb_customer_modules_migrated';

    const DEFINITIONS_FILE = 'includes/customers/customer-module-definitions.php';

    /**
     * Module definitions: module id => definition array with keys:
     * - files            plugin-relative php files loaded when enabled
     *                    (in definition order, at the loader position the
     *                    old hard requires occupied).
     * - optional_classes class name => plugin-relative file, loaded only on
     *                    demand via load_optional_class().
     * - detect           callable(): bool — one-time upgrade detection used
     *                    by maybe_migrate().
     * - seed_options     option name => value, written once by the
     *                    migration when the module is detected.
     */
    public static function definitions(): array {
        $definitions = array();
        $file        = ACB_PLUGIN_DIR . self::DEFINITIONS_FILE;
        if ( is_readable( $file ) ) {
            $loaded = include $file;
            if ( is_array( $loaded ) ) {
                $definitions = $loaded;
            }
        }
        return (array) apply_filters( 'acb_customer_module_definitions', $definitions );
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
        $filtered = apply_filters( 'acb_customer_modules', array_values( array_unique( $normalized ) ) );
        return is_array( $filtered ) ? array_values( array_unique( $filtered ) ) : array();
    }

    /**
     * Load every file of every enabled module.
     *
     * @return array Loaded plugin-relative paths.
     */
    public static function load_enabled(): array {
        $loaded      = array();
        $definitions = self::definitions();
        foreach ( self::enabled_modules() as $module_id ) {
            if ( ! isset( $definitions[ $module_id ] ) || ! is_array( $definitions[ $module_id ] ) ) {
                continue;
            }
            foreach ( (array) ( $definitions[ $module_id ]['files'] ?? array() ) as $relative ) {
                $path = ACB_PLUGIN_DIR . (string) $relative;
                if ( is_readable( $path ) ) {
                    require_once $path;
                    $loaded[] = (string) $relative;
                }
            }
        }
        return $loaded;
    }

    /**
     * Load a module-provided optional class on demand.
     *
     * The class is only present when an enabled module declares it;
     * class_exists() remains the guard at every call site.
     */
    public static function load_optional_class( string $class_name ): bool {
        if ( class_exists( $class_name ) ) {
            return true;
        }
        $definitions = self::definitions();
        foreach ( self::enabled_modules() as $module_id ) {
            if ( ! isset( $definitions[ $module_id ] ) || ! is_array( $definitions[ $module_id ] ) ) {
                continue;
            }
            $optional = (array) ( $definitions[ $module_id ]['optional_classes'] ?? array() );
            if ( isset( $optional[ $class_name ] ) ) {
                $path = ACB_PLUGIN_DIR . (string) $optional[ $class_name ];
                if ( is_readable( $path ) ) {
                    require_once $path;
                }
            }
        }
        return class_exists( $class_name );
    }

    /**
     * One-time, idempotent upgrade migration.
     *
     * For each module definition with a detect() callable, detection runs
     * exactly once per site (guarded by MIGRATED_OPTION). Detected modules
     * are enabled (only when the operator has not already configured the
     * option) and their seed options are written (only when absent).
     * Fresh installs detect nothing and get no modules enabled.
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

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
 * - acb_connector_customer_modules_unavailable status record for enabled
 *   modules whose definition is not registered (missing customer pack).
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Customer_Modules {

    const OPTION = 'acb_connector_customer_modules';

    const MIGRATED_OPTION = 'acb_connector_customer_modules_migrated';

    const UNAVAILABLE_OPTION = 'acb_connector_customer_modules_unavailable';

    const DEFINITIONS_FILE = 'includes/customers/customer-module-definitions.php';

    /**
     * Module definitions: module id => definition array with keys:
     * - base_dir     optional absolute directory relative file paths
     *                resolve against (customer packs point this at their
     *                own plugin directory); defaults to ACB_CONNECTOR_DIR.
     * - files        base-relative php files loaded when enabled.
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
     * Base directory a module's relative file paths resolve against.
     */
    private static function module_base( array $definition ): string {
        $base = (string) ( $definition['base_dir'] ?? '' );
        if ( $base !== '' ) {
            return rtrim( $base, '/\\' ) . '/';
        }
        return ACB_CONNECTOR_DIR;
    }

    /**
     * Load every file of every enabled module.
     *
     * Enabled modules with no registered definition (for example a
     * configured customer whose pack plugin is not installed) are
     * surfaced as unavailable — never fatal — via UNAVAILABLE_OPTION
     * and unavailable_modules().
     *
     * @return array Loaded base-relative paths.
     */
    public static function load_enabled(): array {
        $loaded      = array();
        $definitions = self::definitions();
        foreach ( self::enabled_modules() as $module_id ) {
            if ( ! isset( $definitions[ $module_id ] ) || ! is_array( $definitions[ $module_id ] ) ) {
                continue;
            }
            $base = self::module_base( $definitions[ $module_id ] );
            foreach ( (array) ( $definitions[ $module_id ]['files'] ?? array() ) as $relative ) {
                $path = $base . (string) $relative;
                if ( is_readable( $path ) ) {
                    require_once $path;
                    $loaded[] = (string) $relative;
                }
            }
        }
        self::record_unavailable( self::unavailable_modules( $definitions ) );
        return $loaded;
    }

    /**
     * Enabled module ids that have no registered definition (missing pack).
     */
    public static function unavailable_modules( ?array $definitions = null ): array {
        if ( $definitions === null ) {
            $definitions = self::definitions();
        }
        $unavailable = array();
        foreach ( self::enabled_modules() as $module_id ) {
            if ( ! isset( $definitions[ $module_id ] ) || ! is_array( $definitions[ $module_id ] ) ) {
                $unavailable[] = $module_id;
            }
        }
        return $unavailable;
    }

    /**
     * Keep the unavailable-modules status option accurate (no churn writes).
     */
    private static function record_unavailable( array $unavailable ): void {
        $current = get_option( self::UNAVAILABLE_OPTION );
        if ( empty( $unavailable ) ) {
            if ( $current !== false ) {
                delete_option( self::UNAVAILABLE_OPTION );
            }
            return;
        }
        $status = array(
            'modules'     => array_values( $unavailable ),
            'reason'      => 'enabled_module_has_no_registered_definition',
            'recorded_at' => gmdate( 'c' ),
        );
        if ( ! is_array( $current ) || ( $current['modules'] ?? null ) !== $status['modules'] ) {
            update_option( self::UNAVAILABLE_OPTION, $status );
        }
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

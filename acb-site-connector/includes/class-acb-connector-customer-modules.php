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
     * Idempotent, per-module upgrade migration.
     *
     * Mirrors ACB_Customer_Modules::maybe_migrate() (parent plugin) exactly
     * - see that method's docblock for the full rationale. Detection runs
     * at most once PER MODULE (guarded by MIGRATED_OPTION's per-module
     * `detected_modules` record), and shared seed_options are merged
     * rather than first-writer-wins, so a customer pack installed after an
     * earlier customer's migration already settled still gets detected and
     * seeded on its own first run (ACBP-CUST2 fix).
     */
    public static function maybe_migrate(): void {
        $migration_record = get_option( self::MIGRATED_OPTION );
        $already_migrated = array();
        if ( is_array( $migration_record )
            && isset( $migration_record['detected_modules'] )
            && is_array( $migration_record['detected_modules'] ) ) {
            $already_migrated = array_map( 'strval', $migration_record['detected_modules'] );
        } elseif ( $migration_record !== false ) {
            return;
        }

        $newly_detected = array();
        $seeded         = array();
        $seed_values    = array();
        $preexisting    = array();
        foreach ( self::definitions() as $module_id => $definition ) {
            $module_id = (string) $module_id;
            if ( in_array( $module_id, $already_migrated, true ) ) {
                continue;
            }
            if ( ! is_array( $definition ) || ! isset( $definition['detect'] ) || ! is_callable( $definition['detect'] ) ) {
                continue;
            }
            if ( true !== call_user_func( $definition['detect'] ) ) {
                continue;
            }
            $newly_detected[] = $module_id;
            foreach ( (array) ( $definition['seed_options'] ?? array() ) as $option_name => $value ) {
                $option_name = (string) $option_name;
                if ( ! array_key_exists( $option_name, $preexisting ) ) {
                    $preexisting[ $option_name ] = ( get_option( $option_name ) !== false );
                }
                if ( array_key_exists( $option_name, $seed_values ) ) {
                    if ( is_array( $seed_values[ $option_name ] ) && is_array( $value ) ) {
                        $seed_values[ $option_name ] = $value + $seed_values[ $option_name ];
                    }
                } elseif ( $preexisting[ $option_name ] ) {
                    $existing_value = get_option( $option_name );
                    if ( is_array( $existing_value ) && is_array( $value ) ) {
                        $seed_values[ $option_name ] = $existing_value + $value;
                    }
                } else {
                    $seed_values[ $option_name ] = $value;
                }
                if ( ! in_array( $option_name, $seeded, true ) ) {
                    $seeded[] = $option_name;
                }
            }
        }

        foreach ( $seed_values as $option_name => $value ) {
            update_option( $option_name, $value );
        }

        if ( ! empty( $newly_detected ) ) {
            $enabled = get_option( self::OPTION );
            if ( $enabled === false ) {
                update_option( self::OPTION, array_values( array_unique( $newly_detected ) ) );
            } elseif ( is_array( $enabled ) ) {
                $merged = array_values( array_unique( array_merge( $enabled, $newly_detected ) ) );
                if ( $merged !== array_values( $enabled ) ) {
                    update_option( self::OPTION, $merged );
                }
            }
        }

        if ( empty( $newly_detected ) && $migration_record !== false ) {
            return;
        }

        $prior_seeded = array();
        if ( is_array( $migration_record ) && isset( $migration_record['seeded_options'] ) && is_array( $migration_record['seeded_options'] ) ) {
            $prior_seeded = array_map( 'strval', $migration_record['seeded_options'] );
        }

        update_option(
            self::MIGRATED_OPTION,
            array(
                'schema_version'   => '1.0',
                'migrated_at'      => gmdate( 'c' ),
                'detected_modules' => array_values( array_unique( array_merge( $already_migrated, $newly_detected ) ) ),
                'seeded_options'   => array_values( array_unique( array_merge( $prior_seeded, $seeded ) ) ),
            )
        );
    }
}

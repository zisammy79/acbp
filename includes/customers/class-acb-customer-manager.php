<?php
/**
 * Customer CRUD manager.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Manager {

    /**
     * Create a customer record.
     *
     * @param array $data Input data.
     * @return int|WP_Error
     */
    public static function create( array $data ) {
        global $wpdb;

        $name = sanitize_text_field( $data['name'] ?? '' );
        if ( $name === '' ) {
            return new WP_Error( 'acb_customer_name_required', 'Customer name is required.' );
        }

        $monthly_limit = null;
        if ( array_key_exists( 'monthly_limit', $data ) && $data['monthly_limit'] !== null && $data['monthly_limit'] !== '' ) {
            $monthly_limit = max( 0, absint( $data['monthly_limit'] ) );
        }

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $now = current_time( 'mysql' );

        $inserted = $wpdb->insert(
            $table,
            array(
                'name'               => $name,
                'site_url'           => null,
                'api_key_hash'       => null,
                'pairing_token_hash' => null,
                'pairing_token_expires' => null,
                'status'             => 'pending',
                'monthly_limit'      => $monthly_limit,
                'connector_version'  => null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%d',
                '%s',
                '%s',
                '%s',
            )
        );

        if ( false === $inserted ) {
            return new WP_Error( 'acb_customer_create_failed', 'Failed to create customer.' );
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Get a customer by ID.
     */
    public static function get( int $id ): ?array {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE id = %d",
                $id
            ),
            ARRAY_A
        );

        return $row ?: null;
    }

    /**
     * Get all customers.
     */
    public static function get_all(): array {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A );
    }

    /**
     * Update customer fields.
     *
     * @param int   $id Customer ID.
     * @param array $data Fields to update.
     * @return bool|WP_Error
     */
    public static function update( int $id, array $data ) {
        global $wpdb;

        $fields = array();
        $formats = array();

        if ( isset( $data['name'] ) ) {
            $fields['name'] = sanitize_text_field( $data['name'] );
            $formats[] = '%s';
        }
        if ( array_key_exists( 'monthly_limit', $data ) ) {
            if ( $data['monthly_limit'] === null || $data['monthly_limit'] === '' ) {
                $fields['monthly_limit'] = null;
                $formats[] = '%s';
            } else {
                $fields['monthly_limit'] = max( 0, absint( $data['monthly_limit'] ) );
                $formats[] = '%d';
            }
        }
        if ( isset( $data['status'] ) ) {
            $fields['status'] = sanitize_text_field( $data['status'] );
            $formats[] = '%s';
        }
        if ( isset( $data['site_url'] ) ) {
            $fields['site_url'] = esc_url_raw( $data['site_url'] );
            $formats[] = '%s';
        }
        if ( array_key_exists( 'pairing_token_hash', $data ) ) {
            $fields['pairing_token_hash'] = $data['pairing_token_hash'];
            $formats[] = '%s';
        }
        if ( array_key_exists( 'pairing_token_expires', $data ) ) {
            $fields['pairing_token_expires'] = $data['pairing_token_expires'];
            $formats[] = '%s';
        }
        if ( array_key_exists( 'api_key_hash', $data ) ) {
            $fields['api_key_hash'] = $data['api_key_hash'];
            $formats[] = '%s';
        }
        if ( isset( $data['connector_version'] ) ) {
            $fields['connector_version'] = sanitize_text_field( $data['connector_version'] );
            $formats[] = '%s';
        }

        if ( empty( $fields ) ) {
            return new WP_Error( 'acb_customer_no_fields', 'No fields to update.' );
        }

        $fields['updated_at'] = current_time( 'mysql' );
        $formats[] = '%s';

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $updated = $wpdb->update(
            $table,
            $fields,
            array( 'id' => $id ),
            $formats,
            array( '%d' )
        );

        if ( false === $updated ) {
            return new WP_Error( 'acb_customer_update_failed', 'Failed to update customer.' );
        }

        return true;
    }

    /**
     * Delete a customer record.
     */
    public static function delete( int $id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
        $deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
        return false !== $deleted;
    }

    /**
     * Set customer status.
     */
    public static function set_status( int $id, string $status ) {
        return self::update( $id, array( 'status' => $status ) );
    }
}

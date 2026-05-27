<?php
/**
 * Customer suggestions storage.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Suggestions {

    const STATUS_SUGGESTED = 'suggested';
    const STATUS_APPROVED  = 'approved';
    const STATUS_DISMISSED = 'dismissed';
    const STATUS_BLOCKED   = 'blocked';
    const STATUS_GENERATED = 'generated';
    const STATUS_FAILED    = 'failed';

    public static function get_statuses(): array {
        return array(
            self::STATUS_SUGGESTED,
            self::STATUS_APPROVED,
            self::STATUS_DISMISSED,
            self::STATUS_BLOCKED,
            self::STATUS_GENERATED,
            self::STATUS_FAILED,
        );
    }

    /**
     * Create a suggestion.
     */
    public static function create( array $data ) {
        global $wpdb;

        $customer_id = absint( $data['customer_id'] ?? 0 );
        $title       = sanitize_text_field( $data['title'] ?? '' );

        if ( $customer_id <= 0 || $title === '' ) {
            return new WP_Error( 'acb_suggestion_invalid', 'Customer ID and title are required.' );
        }

        $status = sanitize_text_field( $data['status'] ?? self::STATUS_SUGGESTED );
        if ( ! in_array( $status, self::get_statuses(), true ) ) {
            $status = self::STATUS_SUGGESTED;
        }

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
        $now = current_time( 'mysql' );

        $inserted = $wpdb->insert(
            $table,
            array(
                'customer_id'   => $customer_id,
                'scan_id'       => isset( $data['scan_id'] ) ? absint( $data['scan_id'] ) : null,
                'title'         => $title,
                'summary'       => isset( $data['summary'] ) ? sanitize_textarea_field( $data['summary'] ) : null,
                'source_payload'=> isset( $data['source_payload'] ) ? wp_json_encode( $data['source_payload'] ) : null,
                'status'        => $status,
                'created_at'    => $now,
                'updated_at'    => $now,
            ),
            array(
                '%d',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
            )
        );

        if ( false === $inserted ) {
            return new WP_Error( 'acb_suggestion_create_failed', 'Failed to create suggestion.' );
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Get suggestions for a customer.
     */
    public static function get_by_customer( int $customer_id ): array {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE customer_id = %d ORDER BY created_at DESC",
                $customer_id
            ),
            ARRAY_A
        );
    }

    /**
     * Update suggestion status.
     */
    public static function update_status( int $id, string $status ) {
        global $wpdb;

        if ( ! in_array( $status, self::get_statuses(), true ) ) {
            return new WP_Error( 'acb_suggestion_status_invalid', 'Invalid suggestion status.' );
        }

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
        $updated = $wpdb->update(
            $table,
            array(
                'status'     => $status,
                'updated_at' => current_time( 'mysql' ),
            ),
            array( 'id' => $id ),
            array( '%s', '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            return new WP_Error( 'acb_suggestion_update_failed', 'Failed to update suggestion.' );
        }

        return true;
    }

    /**
     * Record connector publish result on a suggestion.
     *
     * Called after a successful ACB_Remote_Connector::call_publish().
     * Only called when suggestion_id > 0 (gated by caller).
     *
     * @param int    $id                     Suggestion ID.
     * @param int    $connector_post_id      WP post ID on the connector site.
     * @param string $connector_edit_url     Edit URL on the connector site.
     * @param string $connector_published_at ISO8601 timestamp from connector response.
     * @return true|WP_Error
     */
    public static function update_connector_result(
        int $id,
        int $connector_post_id,
        string $connector_edit_url,
        string $connector_published_at
    ) {
        global $wpdb;

        $published_at_mysql = '';
        if ( $connector_published_at !== '' ) {
            $dt = date_create( $connector_published_at );
            $published_at_mysql = $dt ? $dt->format( 'Y-m-d H:i:s' ) : '';
        }

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
        $updated = $wpdb->update(
            $table,
            array(
                'connector_post_id'      => $connector_post_id > 0 ? $connector_post_id : null,
                'connector_edit_url'     => $connector_edit_url !== '' ? $connector_edit_url : null,
                'connector_published_at' => $published_at_mysql !== '' ? $published_at_mysql : null,
                'updated_at'             => current_time( 'mysql' ),
            ),
            array( 'id' => $id ),
            array( '%d', '%s', '%s', '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            return new WP_Error( 'acb_connector_result_update_failed', 'Failed to record connector result.' );
        }

        return true;
    }

    /**
     * Delete a suggestion.
     */
    public static function delete( int $id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
        $deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
        return false !== $deleted;
    }
}

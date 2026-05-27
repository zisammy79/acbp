<?php
/**
 * Customer quota manager.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Quota_Manager {

    const OPTION_LAST_RESET_MONTH = 'acb_quota_last_reset_month';

    /**
     * Ensure daily rollover cron is scheduled.
     */
    public static function ensure_daily_cron(): void {
        if ( ! wp_next_scheduled( 'acb_daily_quota_rollover' ) ) {
            wp_schedule_event( time() + 60, 'daily', 'acb_daily_quota_rollover' );
        }
    }

    /**
     * Check if generation is allowed for customer.
     *
     * @return true|WP_Error
     */
    public static function check( int $customer_id ) {
        $customer = ACB_Customer_Manager::get( $customer_id );
        if ( ! $customer ) {
            return new WP_Error( 'acb_customer_not_found', 'Customer not found.' );
        }

        $limit = $customer['monthly_limit'];
        if ( $limit === null ) {
            return true;
        }

        $usage = self::get_usage( $customer_id );
        if ( $usage >= (int) $limit ) {
            return new WP_Error(
                'acb_quota_exceeded',
                'Monthly limit reached.',
                array( 'status' => 429 )
            );
        }

        return true;
    }

    /**
     * Increment usage for the current month.
     */
    public static function increment( int $customer_id ): void {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_USAGE_LOG;
        $year_month = current_time( 'Y-m' );
        $now = current_time( 'mysql' );

        $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$table} (customer_id, year_month, articles_generated, last_updated)
                 VALUES (%d, %s, %d, %s)
                 ON DUPLICATE KEY UPDATE
                 articles_generated = articles_generated + 1,
                 last_updated = VALUES(last_updated)",
                $customer_id,
                $year_month,
                1,
                $now
            )
        );
    }

    /**
     * Get usage count for customer.
     */
    public static function get_usage( int $customer_id, ?string $year_month = null ): int {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_USAGE_LOG;
        $year_month = $year_month ?: current_time( 'Y-m' );

        $value = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT articles_generated FROM {$table} WHERE customer_id = %d AND year_month = %s",
                $customer_id,
                $year_month
            )
        );

        return (int) ( $value ?? 0 );
    }

    /**
     * Idempotent monthly reset triggered by daily cron.
     */
    public static function reset_all_for_new_month(): void {
        global $wpdb;

        $current_month = current_time( 'Y-m' );
        $last_reset = (string) get_option( self::OPTION_LAST_RESET_MONTH, '' );

        if ( $last_reset === $current_month ) {
            return;
        }

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_USAGE_LOG;
        $now = current_time( 'mysql' );

        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET articles_generated = 0, last_updated = %s WHERE year_month = %s",
                $now,
                $current_month
            )
        );

        update_option( self::OPTION_LAST_RESET_MONTH, $current_month );
    }
}

<?php
/**
 * Article delivery vs product/category work accounting.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Delivery_Accounting {

    const TYPE_ARTICLE       = 'article';
    const TYPE_PRODUCT_PAGE  = 'product_page';
    const TYPE_CATEGORY_PAGE = 'category_page';

    public static function record_article_delivery( int $customer_id, int $run_id ): void {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $month = gmdate( 'Y-m' );
        $now   = current_time( 'mysql' );

        $wpdb->insert(
            $table,
            array(
                'customer_id'    => $customer_id,
                'year_month'     => $month,
                'article_run_id' => $run_id,
                'delivery_type'  => self::TYPE_ARTICLE,
                'status'         => 'completed',
                'counted'        => 1,
                'created_at'     => $now,
            ),
            array( '%d', '%s', '%d', '%s', '%s', '%d', '%s' )
        );
    }

    public static function propose_product_work( int $customer_id, string $notes = '' ): int {
        return self::insert_non_article( $customer_id, self::TYPE_PRODUCT_PAGE, $notes );
    }

    public static function propose_category_work( int $customer_id, string $notes = '' ): int {
        return self::insert_non_article( $customer_id, self::TYPE_CATEGORY_PAGE, $notes );
    }

    private static function insert_non_article( int $customer_id, string $type, string $notes ): int {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $now   = current_time( 'mysql' );

        $wpdb->insert(
            $table,
            array(
                'customer_id'   => $customer_id,
                'year_month'    => gmdate( 'Y-m' ),
                'delivery_type' => $type,
                'status'        => 'proposed',
                'counted'       => 0,
                'notes'         => sanitize_textarea_field( $notes ),
                'created_at'    => $now,
            ),
            array( '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
        );

        return (int) $wpdb->insert_id;
    }

    public static function count_articles_for_month( int $customer_id, ?string $year_month = null ): int {
        global $wpdb;

        $month = $year_month ?: gmdate( 'Y-m' );
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE customer_id = %d AND `year_month` = %s AND delivery_type = %s AND counted = 1 AND status = 'completed'",
                $customer_id,
                $month,
                self::TYPE_ARTICLE
            )
        );
    }

    public static function month_summary( int $customer_id, ?string $year_month = null ): array {
        global $wpdb;

        $month = $year_month ?: gmdate( 'Y-m' );
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT delivery_type, status, COUNT(*) AS cnt FROM {$table} WHERE customer_id = %d AND `year_month` = %s GROUP BY delivery_type, status",
                $customer_id,
                $month
            ),
            ARRAY_A
        );

        $articles_completed = self::count_articles_for_month( $customer_id, $month );
        $product = array( 'proposed' => 0, 'approved' => 0, 'completed' => 0 );
        $category = array( 'proposed' => 0, 'approved' => 0, 'completed' => 0 );

        foreach ( $rows ?: array() as $row ) {
            if ( $row['delivery_type'] === self::TYPE_PRODUCT_PAGE ) {
                $product[ $row['status'] ] = (int) $row['cnt'];
            }
            if ( $row['delivery_type'] === self::TYPE_CATEGORY_PAGE ) {
                $category[ $row['status'] ] = (int) $row['cnt'];
            }
        }

        return array(
            'year_month'          => $month,
            'articles_completed'  => $articles_completed,
            'articles_target'     => 4,
            'annual_target'       => 48,
            'product_page_work'   => $product,
            'category_page_work'  => $category,
        );
    }

    /**
     * Reject counting failed regenerations as delivery.
     */
    public static function record_failed_attempt( int $customer_id, int $run_id ): void {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $wpdb->insert(
            $table,
            array(
                'customer_id'    => $customer_id,
                'year_month'     => gmdate( 'Y-m' ),
                'article_run_id' => $run_id,
                'delivery_type'  => self::TYPE_ARTICLE,
                'status'         => 'failed',
                'counted'        => 0,
                'created_at'     => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%d', '%s', '%s', '%d', '%s' )
        );
    }
}

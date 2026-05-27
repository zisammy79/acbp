<?php
/**
 * Customer scan storage and suggestion generation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Scans {

    /**
     * Store a scan payload and return scan ID.
     */
    public static function store_scan( int $customer_id, array $payload, string $status = 'complete' ) {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SCANS;
        $now = current_time( 'mysql' );
        $post_count = (int) ( $payload['post_count'] ?? ( is_array( $payload['posts'] ?? null ) ? count( $payload['posts'] ) : 0 ) );

        $inserted = $wpdb->insert(
            $table,
            array(
                'customer_id'  => $customer_id,
                'scanned_at'   => $now,
                'post_count'   => $post_count,
                'status'       => sanitize_text_field( $status ),
                'scan_payload' => wp_json_encode( $payload ),
            ),
            array( '%d', '%s', '%d', '%s', '%s' )
        );

        if ( false === $inserted ) {
            return new WP_Error( 'acb_scan_store_failed', 'Failed to store scan.' );
        }

        return (int) $wpdb->insert_id;
    }

    /**
     * Get latest scan for customer.
     */
    public static function get_last_scan_for_customer( int $customer_id ): ?array {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SCANS;
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE customer_id = %d ORDER BY scanned_at DESC LIMIT 1",
                $customer_id
            ),
            ARRAY_A
        );

        return $row ?: null;
    }

    /**
     * Generate and store suggestions from scan payload.
     */
    public static function generate_suggestions_from_scan( int $customer_id, array $payload, int $scan_id = 0 ): int {
        global $wpdb;

        $table   = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
        $created = 0;

        $is_duplicate = static function ( string $title ) use ( $wpdb, $table, $customer_id ): bool {
            return (bool) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE customer_id = %d AND title = %s
                     AND status NOT IN ('dismissed','blocked')
                     LIMIT 1",
                    $customer_id,
                    $title
                )
            );
        };

        $site_data   = ACB_Customer_Scan_Adapter::to_site_data( $payload );
        $analysis    = ACB_Content_Gap_Analyzer::analyze_external_site( $site_data );
        $suggestions = $analysis['suggestions'] ?? array();

        foreach ( $suggestions as $suggestion ) {
            $title = sanitize_text_field( (string) ( $suggestion['topic'] ?? '' ) );
            if ( $title === '' || $is_duplicate( $title ) ) {
                continue;
            }

            $result = ACB_Customer_Suggestions::create( array(
                'customer_id'    => $customer_id,
                'scan_id'        => $scan_id ?: null,
                'title'          => $title,
                'summary'        => (string) ( $suggestion['rationale'] ?? '' ),
                'source_payload' => $suggestion,
                'status'         => ACB_Customer_Suggestions::STATUS_SUGGESTED,
            ) );

            if ( ! is_wp_error( $result ) ) {
                $created++;
            }
        }

        $posts         = (array) ( $payload['posts'] ?? array() );
        $opportunities = ACB_Content_Gap_Analyzer::analyze_scan_posts( $posts );

        foreach ( $opportunities as $opportunity ) {
            $title = sanitize_text_field( (string) ( $opportunity['title'] ?? '' ) );
            if ( $title === '' || $is_duplicate( $title ) ) {
                continue;
            }

            $result = ACB_Customer_Suggestions::create( array(
                'customer_id'    => $customer_id,
                'scan_id'        => $scan_id ?: null,
                'title'          => $title,
                'summary'        => (string) ( $opportunity['reason'] ?? '' ),
                'source_payload' => $opportunity,
                'status'         => ACB_Customer_Suggestions::STATUS_SUGGESTED,
            ) );

            if ( ! is_wp_error( $result ) ) {
                $created++;
            }
        }

        return $created;
    }
}

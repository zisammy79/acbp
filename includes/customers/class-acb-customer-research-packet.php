<?php
/**
 * Customer article research packet builder.
 *
 * Customer-neutral: the actual campaign research templates are supplied
 * by the enabled customer module through the registry capability
 * 'research_packet' (ACB_Customer_Modules::provider_class()). This class
 * only delegates and offers the generic data helpers providers build on.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Research_Packet {

    /**
     * Build a structured research packet for a customer article run.
     *
     * @return array|WP_Error
     */
    public static function build( int $customer_id, string $roadmap_slot, array $base_payload ): array|WP_Error {
        $provider = class_exists( 'ACB_Customer_Modules' )
            ? ACB_Customer_Modules::provider_class( 'research_packet' )
            : null;
        if ( $provider !== null && is_callable( array( $provider, 'build' ) ) ) {
            return $provider::build( $customer_id, $roadmap_slot, $base_payload );
        }
        return new WP_Error(
            'acb_research_unavailable',
            'No customer research source is configured; install and enable the customer pack for this module.'
        );
    }

    /**
     * Extract unique href targets from HTML (provider helper).
     *
     * @return array<int,string>
     */
    public static function extract_internal_links( string $html ): array {
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
        return array_values( array_unique( $matches[1] ?? array() ) );
    }

    /**
     * Latest stored scan facts for a customer (provider helper).
     */
    public static function latest_scan_facts( int $customer_id ): array {
        $row = ACB_Customer_Scans::get_last_scan_for_customer( $customer_id );
        if ( ! $row ) {
            return array( 'products' => array() );
        }
        $payload = json_decode( $row['scan_payload'] ?? '[]', true );
        if ( ! is_array( $payload ) ) {
            return array( 'products' => array() );
        }
        return array(
            'products' => array_slice( (array) ( $payload['products'] ?? $payload['posts'] ?? array() ), 0, 10 ),
            'scan_source' => 'wp_acb_customer_scans',
        );
    }

    /**
     * Stored knowledge items for a customer (provider helper).
     */
    public static function customer_knowledge_facts( int $customer_id ): array {
        global $wpdb;
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_KNOWLEDGE;
        $rows  = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT category, item_key, value_json FROM {$table} WHERE customer_id = %d ORDER BY updated_at DESC LIMIT 20",
                $customer_id
            ),
            ARRAY_A
        );
        if ( empty( $rows ) ) {
            return array( 'knowledge_items' => array() );
        }
        $items = array();
        foreach ( $rows as $row ) {
            $items[] = array(
                'category' => $row['category'],
                'key'      => $row['item_key'],
                'value'    => json_decode( $row['value_json'] ?? 'null', true ),
            );
        }
        return array( 'knowledge_items' => $items );
    }
}

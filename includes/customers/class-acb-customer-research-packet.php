<?php
/**
 * Customer article research packet builder.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Research_Packet {

    const PROMPT_VERSION = '2026-06-19-m12-research-v1';

    /**
     * Build a structured research packet for a customer article run.
     */
    public static function build( int $customer_id, string $roadmap_slot, array $base_payload ): array|WP_Error {
        if ( $roadmap_slot === 'M1.1' ) {
            return self::build_m11( $customer_id, $base_payload );
        }
        if ( $roadmap_slot === 'M1.2' ) {
            return self::build_m12( $customer_id, $base_payload );
        }
        return new WP_Error( 'acb_research_slot', 'Research builder is scoped to M1.1/M1.2 in the current slice.' );
    }

    private static function build_m12( int $customer_id, array $base_payload ): array|WP_Error {
        $brief = $base_payload['connector_publish_payload'] ?? array();
        $seo   = $base_payload['seo'] ?? array();
        $seed  = (string) ( $brief['content'] ?? '' );

        $scan_facts = self::latest_scan_facts( $customer_id );
        $knowledge  = self::customer_knowledge_facts( $customer_id );

        $internal_links = ACB_Customer_Site_Guard::filter_fresco_internal_links( self::extract_internal_links( $seed ) );
        if ( count( $internal_links ) < 4 ) {
            $internal_links = array(
                'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/',
                'https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/',
                'https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/',
                'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/',
            );
        }

        $material_claims = array(
            array(
                'claim'     => 'קפה טחון דורש התאמת טחינה לשיטת ההכנה',
                'supported' => true,
                'source'    => 'fresco_first_month_execution_briefs_corrected.csv',
            ),
            array(
                'claim'     => 'טריות הטחינה משפיעה על טעם וארומה',
                'supported' => true,
                'source'    => 'approved_fresco_brief_m1_2',
            ),
        );

        $unresolved = array();
        if ( empty( $scan_facts['products'] ) ) {
            $unresolved[] = 'Exact stock/SKU availability per grind level not verified from live scan.';
        }

        $packet = array(
            'packet_version' => self::PROMPT_VERSION,
            'built_at'       => gmdate( 'c' ),
            'reader_intent'  => 'לעזור לקונה ביתי לבחור קפה טחון מתאים לשיטת ההכנה שלו ב-Fresco',
            'primary_keyword'=> 'קפה טחון',
            'core_questions' => array(
                'מה ההבדל בין פולים לקפה טחון?',
                'איזו טחינה מתאימה למקינטה, אספרסו ופילטר?',
                'איך שומרים על טריות אחרי פתיחת האריזה?',
                'מה כדאי להזמין ראשון ב-Fresco?',
            ),
            'outline' => array(
                'פתיחה עם תשובה ישירה',
                'למה טריות הטחינה חשובה',
                'התאמת טחינה לכל שיטת הכנה',
                'פולים מול קפה טחון',
                'טעויות נפוצות',
                'שאלות נפוצות',
                'CTA מסחרי לבחירה ב-Fresco',
            ),
            'fresco_facts' => array_merge(
                array(
                    'site' => 'https://fresco.cafe',
                    'category' => 'מאמרים',
                    'cta_targets' => array(
                        'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/',
                        'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/',
                    ),
                ),
                $scan_facts,
                $knowledge
            ),
            'required_internal_links' => array_values( array_unique( $internal_links ) ),
            'cta_target' => 'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/',
            'material_claims' => $material_claims,
            'unresolved_client_facts' => $unresolved,
            'sources' => array(
                array(
                    'type' => 'approved_brief',
                    'ref'  => 'fresco_first_month_execution_briefs_corrected.csv',
                    'checksum' => $base_payload['brief_checksum'] ?? '',
                ),
                array(
                    'type' => 'seed_outline',
                    'ref'  => 'acb_fresco_month1_content_m12',
                ),
            ),
            'external_research' => 'NOT_WIRED',
            'seed_word_count' => ACB_Article_Pipeline_Config::count_words_html( $seed ),
            'seo' => $seo,
        );

        if ( $packet['seed_word_count'] >= 800 ) {
            return $packet;
        }

        if ( count( $packet['outline'] ) >= 6 && count( $packet['core_questions'] ) >= 4 ) {
            return $packet;
        }

        $outline_words = 0;
        foreach ( $packet['outline'] as $section ) {
            $outline_words += ACB_Article_Pipeline_Config::count_words_html( '<p>' . $section . '</p>' );
        }
        if ( $outline_words < 50 ) {
            return new WP_Error( 'acb_research_empty', 'Research packet lacks enough structured material.' );
        }

        return $packet;
    }

    private static function build_m11( int $customer_id, array $base_payload ): array|WP_Error {
        $brief = $base_payload['connector_publish_payload'] ?? array();
        $seo   = $base_payload['seo'] ?? array();
        $seed  = (string) ( $brief['content'] ?? '' );

        $scan_facts = self::latest_scan_facts( $customer_id );
        $knowledge  = self::customer_knowledge_facts( $customer_id );

        $internal_links = ACB_Customer_Site_Guard::filter_fresco_internal_links( self::extract_internal_links( $seed ) );
        if ( count( $internal_links ) < 4 ) {
            $internal_links = array(
                'https://fresco.cafe/product/%d7%9e%d7%90%d7%a8%d7%96-%d7%93%d7%95%d7%92%d7%9e%d7%90%d7%95%d7%aa-%d7%a7%d7%a4%d7%94/',
                'https://fresco.cafe/product-category/%d7%9e%d7%90%d7%a8%d7%96%d7%99-%d7%a9%d7%99/',
                'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/',
                'https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/',
            );
        }

        return array(
            'packet_version'          => '2026-06-19-m11-research-v1',
            'built_at'                => gmdate( 'c' ),
            'reader_intent'           => 'לעזור ללקוח לבחור מארז טעימות קפה כמתנה או כרכישת היכרות ב-Fresco',
            'article_promise'         => 'מדריך מעשי להשוואת טעמים, בחירת טחינה ורכישה נכונה של מארז טעימות',
            'target_audience'         => 'קונים חדשים, מחפשי מתנה, ומשתמשי בית שרוצים לגלות טעם לפני הזמנה קבועה',
            'primary_keyword'         => 'מארז טעימות קפה',
            'cta_target'              => 'https://fresco.cafe/product/%d7%9e%d7%90%d7%a8%d7%96-%d7%93%d7%95%d7%92%d7%9e%d7%90%d7%95%d7%aa-%d7%a7%d7%a4%d7%94/',
            'required_internal_links' => array_values( array_unique( $internal_links ) ),
            'product_facts'           => array(
                'מארז דוגמאות קפה' => 'https://fresco.cafe/product/%d7%9e%d7%90%d7%a8%d7%96-%d7%93%d7%95%d7%92%d7%9e%d7%90%d7%95%d7%aa-%d7%a7%d7%a4%d7%94/',
                'מארזי שי'         => 'https://fresco.cafe/product-category/%d7%9e%d7%90%d7%a8%d7%96%d7%99-%d7%a9%d7%99/',
            ),
            'commercial_positioning'  => 'Fresco מציעה מארז טעימות כנקודת פתיחה לפני רכישה קבועה',
            'core_questions'          => array(
                'מה כולל מארז טעימות קפה טוב?',
                'למי מתאים מארז דוגמאות קפה?',
                'איך משווים נכון בין סוגי הקפה במארז?',
                'מה עדיף: מארז טעימות או מארז שי?',
            ),
            'faq_questions'           => array(
                'מה כולל מארז טעימות קפה?',
                'למי מתאים מארז דוגמאות קפה?',
                'כמה זמן הקפה נשאר טרי אחרי פתיחה?',
                'האם אפשר לבחור סוגי טחינה שונים?',
            ),
            'outline'                 => array(
                'פתיחה עם תשובה ישירה',
                'מהו מארז טעימות קפה',
                'למי כדאי לבחור מארז טעימות',
                'איך משווים בין סוגי הקפה במארז',
                'איך מכינים ומעריכים טעם בבית',
                'הכוונה לקנייה ב-Fresco',
                'טעויות נפוצות',
                'שאלות נפוצות',
                'סיכום וקריאה לפעולה',
            ),
            'image_concepts'          => array( 'coffee tasting set', 'roasted coffee beans', 'coffee cups tasting' ),
            'seo_keyphrase_candidates'=> array( 'מארז טעימות קפה', 'מארז קפה', 'טעימות קפה' ),
            'fresco_facts'            => array_merge( array( 'site' => 'https://fresco.cafe' ), $scan_facts, $knowledge ),
            'unsupported_facts'       => array( 'Exact SKU bundle composition may change; verify on product page.' ),
            'unresolved_client_facts' => empty( $scan_facts['products'] ),
            'material_claims'         => (array) ( $base_payload['claim_ledger'] ?? array() ),
            'sources'                 => array( array( 'type' => 'fresco_brief_payload', 'ref' => 'm11_brief_payload.json' ) ),
            'external_research'       => 'NOT_WIRED',
            'seed_word_count'         => ACB_Article_Pipeline_Config::count_words_html( $seed ),
            'seo'                     => $seo,
        );
    }

    private static function extract_internal_links( string $html ): array {
        preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
        return array_values( array_unique( $matches[1] ?? array() ) );
    }

    private static function latest_scan_facts( int $customer_id ): array {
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

    private static function customer_knowledge_facts( int $customer_id ): array {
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

<?php
/**
 * Fresco M1.1/M1.2 deterministic section-budget plans.
 *
 * Former fresco builders of ACB_Customer_Article_Section_Plan (moved
 * verbatim by the ACBP-S3 content sweep). Resolved by generic product
 * code through ACB_Customer_Modules::provider_class( 'section_plan' );
 * the product itself no longer contains any campaign plan data.
 *
 * @package ACB_Customer_Pack_Fresco
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Fresco_Section_Plan {

    const PLAN_VERSION = '2026-06-19-m12-section-plan-v1';

    const CUSTOMER_HOST = 'fresco.cafe';

    /**
     * Build section budget plan from research packet.
     *
     * Same contract as the former ACB_Customer_Article_Section_Plan::build().
     *
     * @return array|WP_Error
     */
    public static function build( array $research_packet, array $effective_values, string $slot = 'M1.2' ): array|WP_Error {
        if ( $slot === 'M1.1' ) {
            return self::build_m11( $research_packet, $effective_values );
        }
        return self::build_m12( $research_packet, $effective_values );
    }

    private static function build_m11( array $research_packet, array $effective_values ): array|WP_Error {
        $min_words = (int) ( $effective_values['min_word_count'] ?? 800 );
        $max_words = (int) ( $effective_values['max_word_count'] ?? 1500 );
        $target    = 1100;
        $links     = ACB_Customer_Site_Guard::filter_pinned_internal_links( (array) ( $research_packet['required_internal_links'] ?? array() ) );
        $cta       = (string) ( $research_packet['cta_target'] ?? '' );

        $sections = array(
            ACB_Customer_Article_Section_Plan::section( 'פתיחה — תשובה ישירה', 'מהו מארז טעימות קפה ולמי הוא מתאים', 110, array(), array_slice( $links, 0, 2 ) ),
            ACB_Customer_Article_Section_Plan::section( 'מהו מארז טעימות קפה', 'הגדרה וערך מסחרי', 130, array(), array_slice( $links, 0, 1 ) ),
            ACB_Customer_Article_Section_Plan::section( 'למי כדאי לבחור מארז טעימות', 'מתנה, היכרות, זוגות', 140, array(), array() ),
            ACB_Customer_Article_Section_Plan::section( 'איך משווים בין סוגי הקפה במארז', 'שיטת השוואה מסודרת', 170, array(), array_slice( $links, 1, 1 ) ),
            ACB_Customer_Article_Section_Plan::section( 'איך מכינים ומעריכים טעם בבית', 'הכנה והערכה', 150, array(), array() ),
            ACB_Customer_Article_Section_Plan::section( 'הכוונה לקנייה ב-Fresco', 'מוצרים וקטגוריות', 180, array(), array_slice( $links, 0, 3 ) ),
            ACB_Customer_Article_Section_Plan::section( 'טעויות נפוצות', 'מה להימנע', 120, array(), array() ),
            ACB_Customer_Article_Section_Plan::section( 'שאלות נפוצות', 'FAQ AEO', 200, array(), array_slice( $links, 2, 1 ) ),
            ACB_Customer_Article_Section_Plan::section( 'סיכום וקריאה לפעולה', 'CTA למארז דוגמאות קפה', 100, array(), array( $cta !== '' ? $cta : ( $links[0] ?? '' ) ) ),
        );

        $budget_sum = array_sum( array_column( $sections, 'target_words' ) );
        if ( $budget_sum < $min_words ) {
            return new WP_Error( 'acb_section_budget_too_low', 'M1.1 section budget sum is below minimum.' );
        }

        return array(
            'plan_version'      => '2026-06-19-m11-section-plan-v1',
            'slot'              => 'M1.1',
            'target_word_count' => $target,
            'min_word_count'    => $min_words,
            'max_word_count'    => $max_words,
            'section_budget_sum'=> $budget_sum,
            'sections'          => $sections,
        );
    }

    private static function build_m12( array $research_packet, array $effective_values ): array|WP_Error {
        $min_words = (int) ( $effective_values['min_word_count'] ?? 800 );
        $max_words = (int) ( $effective_values['max_word_count'] ?? 1500 );
        $target    = 1100;

        $links = ACB_Customer_Site_Guard::filter_pinned_internal_links(
            (array) ( $research_packet['required_internal_links'] ?? array() )
        );
        $cta   = (string) ( $research_packet['cta_target'] ?? '' );
        if ( $cta !== '' && ACB_Customer_Site_Guard::host_from_url( $cta ) === self::CUSTOMER_HOST ) {
            $links[] = $cta;
        }
        $links = array_values( array_unique( $links ) );

        $sections = array(
            ACB_Customer_Article_Section_Plan::section(
                'פתיחה — תשובה ישירה',
                'תשובה ישירה לשאלה מהו קפה טחון ולמי הוא מתאים',
                110,
                array( 'קפה טחון דורש התאמת טחינה לשיטת ההכנה' ),
                array_slice( $links, 0, 1 )
            ),
            ACB_Customer_Article_Section_Plan::section(
                'למה קפה טחון שונה מפולים שלמים',
                'הבדלים בטריות, ארומה ונוחות',
                145,
                array( 'טריות הטחינה משפיעה על טעם וארומה' ),
                array_slice( $links, 1, 1 )
            ),
            ACB_Customer_Article_Section_Plan::section(
                'איך לבחור רמת טחינה לפי שיטת הכנה',
                'מקינטה, אספרסו, פילטר, פרנץ׳ פרס',
                200,
                array(),
                array_slice( $links, 0, 2 )
            ),
            ACB_Customer_Article_Section_Plan::section(
                'מה לבחור ב-Fresco — מוצרים וקטגוריות',
                'הכוונה מסחרית לפי קטלוג Fresco בלבד',
                200,
                array(),
                array_slice( $links, 0, 3 ),
                ! empty( $research_packet['unresolved_client_facts'] )
            ),
            ACB_Customer_Article_Section_Plan::section(
                'טריות, אחסון והזמנה חכמה',
                'טיפים מעשיים לשמירה על טעם',
                150,
                array(),
                array_slice( $links, 2, 1 )
            ),
            ACB_Customer_Article_Section_Plan::section(
                'טעויות נפוצות בבחירת קפה טחון',
                'מה להימנע ממנו בבית',
                145,
                array(),
                array()
            ),
            ACB_Customer_Article_Section_Plan::section(
                'שאלות נפוצות',
                '3–5 שאלות ותשובות קצרות',
                230,
                array(),
                array_slice( $links, 3, 1 )
            ),
            ACB_Customer_Article_Section_Plan::section(
                'סיכום וקריאה לפעולה',
                'CTA מסחרי ל-Fresco',
                105,
                array(),
                array( $cta !== '' ? $cta : ( $links[0] ?? '' ) )
            ),
        );

        $budget_sum = array_sum( array_column( $sections, 'target_words' ) );
        if ( $budget_sum < 900 ) {
            return new WP_Error( 'acb_section_budget_too_low', 'Section budget sum is below 900 words.' );
        }
        if ( $budget_sum < $min_words || $target > $max_words ) {
            return new WP_Error( 'acb_section_budget_out_of_range', 'Section plan target outside configured word range.' );
        }

        foreach ( $sections as $section ) {
            foreach ( (array) ( $section['internal_links'] ?? array() ) as $url ) {
                if ( ACB_Customer_Site_Guard::host_from_url( (string) $url ) !== self::CUSTOMER_HOST ) {
                    return new WP_Error( 'WRONG_SITE_SCAN_BLOCKED', 'Section plan contains non-Fresco URL.' );
                }
            }
        }

        return array(
            'plan_version'      => self::PLAN_VERSION,
            'target_word_count' => $target,
            'min_word_count'    => $min_words,
            'max_word_count'    => $max_words,
            'section_budget_sum'=> $budget_sum,
            'sections'          => $sections,
            'research_packet_version' => $research_packet['packet_version'] ?? '',
            'built_at'          => gmdate( 'c' ),
        );
    }
}

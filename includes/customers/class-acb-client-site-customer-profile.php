<?php
/**
 * Customer / domain / language profiles for client-site growth optimizer.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Client_Site_Customer_Profile {

    public const BUSINESS_GOALS = array(
        'organic_visibility',
        'aeo_visibility',
        'monthly_article_plan',
        'content_clusters',
        'article_nav_visibility',
        'article_to_product_conversion',
        'woocommerce_content',
        'reduce_orphaned_content',
        'internal_linking',
        'native_language_quality',
        'trust_and_brand',
        'lead_sales_conversion',
        'technical_seo_risk_reduction',
    );

    /**
     * Resolve full profile stack for a customer key.
     */
    public static function resolve( string $customer_key, array $overrides = array() ): array {
        $customer_key = strtolower( trim( $customer_key ) );
        $base         = match ( $customer_key ) {
            'fresco' => self::fresco(),
            'demo_services' => self::demo_services(),
            default => self::generic( $customer_key ),
        };

        $domain   = (string) ( $overrides['domain'] ?? $base['domain'] ?? 'generic' );
        $language = (string) ( $overrides['language'] ?? $base['language'] ?? 'en' );

        return array_merge(
            $base,
            array(
                'customer_key'     => $customer_key,
                'domain_profile'   => ACB_Content_Domain_Profile::resolve( $domain ),
                'language_profile' => ACB_Content_Language_Profile::resolve( $language ),
            ),
            $overrides
        );
    }

    public static function fresco(): array {
        return array(
            'customer_key'        => 'fresco',
            'customer_id'         => ACB_Customer_Site_Guard::FRESCO_CUSTOMER_ID,
            'site_url'            => ACB_Customer_Site_Guard::FRESCO_SITE_URL,
            'brand_voice'         => 'מומחה קפה ישראלי נגיש, חם, מעשי',
            'language'            => 'he',
            'domain'              => 'coffee',
            'business_goals'      => array(
                'organic_visibility',
                'aeo_visibility',
                'monthly_article_plan',
                'content_clusters',
                'article_nav_visibility',
                'article_to_product_conversion',
                'woocommerce_content',
                'reduce_orphaned_content',
                'internal_linking',
                'native_language_quality',
                'trust_and_brand',
            ),
            'article_category'    => array(
                'id'          => 97,
                'name'        => 'מאמרים',
                'slug'        => 'articles',
                'archive_url' => 'https://fresco.cafe/category/articles/',
            ),
            'nav_targets'         => array(
                array(
                    'menu_item_id'   => 10362,
                    'current_label'  => 'גידול וקטיף קפה',
                    'target_label'   => 'מאמרים',
                    'target_url'     => 'https://fresco.cafe/category/articles/',
                    'header_source'  => 'elementor_nav_menu',
                ),
            ),
            'protected_pages'     => array( 699, 1342, 10465, 1341 ),
            'no_touch_objects'    => array(
                'page_ids' => array( 9987 ),
                'note'     => 'גידול וקטיף קפה page must remain published; include via article ecosystem links only.',
            ),
            'allowed_apply_gates' => array( 'menu', 'taxonomy', 'metadata', 'internal_links', 'category_description' ),
            'cms_constraints'     => array( 'elementor_header', 'yoast_seo', 'woocommerce' ),
        );
    }

    public static function demo_services(): array {
        return array(
            'customer_key'        => 'demo_services',
            'customer_id'         => 0,
            'site_url'            => 'https://example-it.example',
            'brand_voice'         => 'credible B2B services advisor',
            'language'            => 'en',
            'domain'              => 'services',
            'business_goals'      => array(
                'organic_visibility',
                'aeo_visibility',
                'content_clusters',
                'article_nav_visibility',
                'lead_sales_conversion',
                'internal_linking',
                'native_language_quality',
                'trust_and_brand',
            ),
            'article_category'    => array(
                'id'          => 12,
                'name'        => 'Insights',
                'slug'        => 'insights',
                'archive_url' => 'https://example-it.example/category/insights/',
            ),
            'nav_targets'         => array(),
            'protected_pages'     => array(),
            'no_touch_objects'    => array(),
            'allowed_apply_gates' => array( 'menu', 'metadata', 'internal_links' ),
            'cms_constraints'     => array( 'block_theme' ),
        );
    }

    private static function generic( string $customer_key ): array {
        return array(
            'customer_key'        => $customer_key !== '' ? $customer_key : 'generic',
            'customer_id'         => 0,
            'site_url'            => '',
            'brand_voice'         => '',
            'language'            => 'en',
            'domain'              => 'generic',
            'business_goals'      => self::BUSINESS_GOALS,
            'article_category'    => array(),
            'nav_targets'         => array(),
            'protected_pages'     => array(),
            'no_touch_objects'    => array(),
            'allowed_apply_gates' => array( 'metadata', 'internal_links' ),
            'cms_constraints'     => array(),
        );
    }
}

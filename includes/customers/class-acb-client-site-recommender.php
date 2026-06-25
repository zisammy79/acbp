<?php
/**
 * Client-site optimization recommender.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Client_Site_Recommender {

    /**
     * @return array{recommendations:array,summary:array}
     */
    public static function recommend( array $scan, array $profile ): array {
        $recommendations = array();
        $id_seq          = 1;

        $add = static function ( array $rec ) use ( &$recommendations, &$id_seq ): void {
            $rec['id'] = 'rec-' . str_pad( (string) $id_seq, 3, '0', STR_PAD_LEFT );
            $id_seq++;
            $recommendations[] = $rec;
        };

        $article_cat = $profile['article_category'] ?? array();
        $nav         = $scan['navigation'] ?? array();

        if ( ! empty( $nav['nav_replacement_candidates'] ) ) {
            foreach ( $nav['nav_replacement_candidates'] as $target ) {
                $add( array(
                    'priority'           => 'high',
                    'business_goals'     => array( 'article_nav_visibility', 'organic_visibility', 'monthly_article_plan' ),
                    'category'           => 'header_navigation_fix',
                    'object_type'        => 'menu_item',
                    'object_id'          => (int) ( $target['menu_item_id'] ?? 0 ),
                    'object_url'         => (string) ( $target['target_url'] ?? '' ),
                    'issue'              => 'Header exposes legacy label instead of article area.',
                    'evidence'           => array(
                        'current_label' => (string) ( $target['current_label'] ?? '' ),
                        'target_label'  => (string) ( $target['target_label'] ?? '' ),
                        'header_source' => (string) ( $target['header_source'] ?? $nav['header_source'] ?? '' ),
                    ),
                    'recommended_action' => 'Replace top-level menu label with article category label and link to article archive.',
                    'expected_impact'    => 'Improves article discoverability and supports monthly publishing plan execution.',
                    'risk_level'         => 'low',
                    'safe_for_auto_apply' => false,
                    'rollback_note'      => 'Restore previous menu item label and URL in Appearance → Menus or Elementor header template.',
                    'apply_gate'         => 'menu',
                ) );
            }
        } elseif ( ! empty( $article_cat['archive_url'] ) && empty( $nav['article_area_visible'] ) ) {
            $add( array(
                'priority'           => 'high',
                'business_goals'     => array( 'article_nav_visibility', 'organic_visibility' ),
                'category'           => 'article_area_visibility',
                'object_type'        => 'category',
                'object_id'          => (int) ( $article_cat['id'] ?? 0 ),
                'object_url'         => (string) ( $article_cat['archive_url'] ?? '' ),
                'issue'              => 'Article archive is not visible from public navigation.',
                'evidence'           => array( 'top_level_labels' => $nav['top_level_labels'] ?? array() ),
                'recommended_action' => 'Add article category/archive link to primary header navigation.',
                'expected_impact'    => 'Exposes strategic content cluster to visitors and search crawlers.',
                'risk_level'         => 'low',
                'safe_for_auto_apply' => false,
                'rollback_note'      => 'Remove added menu item.',
                'apply_gate'         => 'menu',
            ) );
        }

        foreach ( (array) ( $scan['content_architecture']['orphaned_strategic'] ?? array() ) as $orphan ) {
            $add( array(
                'priority'           => 'medium',
                'business_goals'     => array( 'reduce_orphaned_content', 'content_clusters', 'internal_linking' ),
                'category'           => 'orphaned_strategic_content',
                'object_type'        => 'page',
                'object_id'          => (int) ( $orphan['id'] ?? 0 ),
                'object_url'         => (string) ( $orphan['url'] ?? '' ),
                'issue'              => 'Strategic long-form page is outside article ecosystem.',
                'evidence'           => array( 'word_count' => (int) ( $orphan['word_count'] ?? 0 ) ),
                'recommended_action' => 'Link from article category landing or featured articles block; do not delete URL.',
                'expected_impact'    => 'Preserves SEO equity while integrating content into article cluster.',
                'risk_level'         => 'low',
                'safe_for_auto_apply' => false,
                'rollback_note'      => 'Remove featured link from category description or article index.',
                'apply_gate'         => 'internal_links',
            ) );
        }

        foreach ( (array) ( $scan['woocommerce']['missing_descriptions'] ?? array() ) as $product ) {
            $add( array(
                'priority'           => 'medium',
                'business_goals'     => array( 'woocommerce_content', 'article_to_product_conversion', 'lead_sales_conversion' ),
                'category'           => 'product_description_opportunity',
                'object_type'        => 'product',
                'object_id'          => (int) ( $product['id'] ?? 0 ),
                'object_url'         => (string) ( $product['url'] ?? '' ),
                'issue'              => 'Product is missing short and long descriptions.',
                'evidence'           => array( 'title' => (string) ( $product['title'] ?? '' ) ),
                'recommended_action' => 'Add native-language product description aligned to purchase intent.',
                'expected_impact'    => 'Improves product SERP snippets and on-page conversion.',
                'risk_level'         => 'medium',
                'safe_for_auto_apply' => false,
                'rollback_note'      => 'Restore previous product description from before snapshot.',
                'apply_gate'         => 'product_description',
            ) );
        }

        foreach ( (array) ( $scan['seo_aeo']['metadata_gaps'] ?? array() ) as $gap ) {
            $add( array(
                'priority'           => (string) ( $gap['priority'] ?? 'medium' ),
                'business_goals'     => array( 'organic_visibility', 'aeo_visibility', 'technical_seo_risk_reduction' ),
                'category'           => 'seo_metadata_gap',
                'object_type'        => (string) ( $gap['object_type'] ?? 'unknown' ),
                'object_id'          => (int) ( $gap['object_id'] ?? 0 ),
                'object_url'         => (string) ( $gap['object_url'] ?? '' ),
                'issue'              => (string) ( $gap['issue'] ?? 'SEO metadata gap' ),
                'evidence'           => (array) ( $gap['evidence'] ?? array() ),
                'recommended_action' => (string) ( $gap['recommended_action'] ?? 'Add SEO title and meta description.' ),
                'expected_impact'    => 'Improves click-through and answer-engine snippet quality.',
                'risk_level'         => 'low',
                'safe_for_auto_apply' => false,
                'rollback_note'      => 'Restore previous Yoast/SEO metadata.',
                'apply_gate'         => 'metadata',
            ) );
        }

        if ( (int) ( $scan['content_architecture']['article_post_count'] ?? 0 ) === 0 && ! empty( $article_cat['id'] ) ) {
            $add( array(
                'priority'           => 'high',
                'business_goals'     => array( 'monthly_article_plan', 'content_clusters', 'organic_visibility' ),
                'category'           => 'article_category_architecture',
                'object_type'        => 'category',
                'object_id'          => (int) $article_cat['id'],
                'object_url'         => (string) ( $article_cat['archive_url'] ?? '' ),
                'issue'              => 'Article category exists but has no published posts in scan.',
                'evidence'           => array( 'category' => $article_cat ),
                'recommended_action' => 'Continue gated article publishing into designated category; enrich category landing copy.',
                'expected_impact'    => 'Activates content cluster and supports ongoing monthly plan.',
                'risk_level'         => 'low',
                'safe_for_auto_apply' => false,
                'rollback_note'      => 'N/A for publish pipeline; category assignment unchanged.',
                'apply_gate'         => 'taxonomy',
            ) );
        }

        usort(
            $recommendations,
            static function ( array $a, array $b ): int {
                $order = array( 'high' => 0, 'medium' => 1, 'low' => 2 );
                return ( $order[ $a['priority'] ] ?? 9 ) <=> ( $order[ $b['priority'] ] ?? 9 );
            }
        );

        return array(
            'recommendations' => $recommendations,
            'summary'         => array(
                'total' => count( $recommendations ),
                'high'  => count( array_filter( $recommendations, static fn( $r ) => $r['priority'] === 'high' ) ),
                'medium'=> count( array_filter( $recommendations, static fn( $r ) => $r['priority'] === 'medium' ) ),
                'low'   => count( array_filter( $recommendations, static fn( $r ) => $r['priority'] === 'low' ) ),
            ),
        );
    }

    public static function to_markdown( array $report, array $scan, array $profile ): string {
        $lines   = array();
        $lines[] = '# Client Site Optimization Recommendations';
        $lines[] = '';
        $lines[] = '- Customer: ' . ( $profile['customer_key'] ?? 'unknown' );
        $lines[] = '- Site: ' . ( $scan['site_identity']['site_url'] ?? '' );
        $lines[] = '- Scanned at: ' . ( $scan['scanned_at'] ?? '' );
        $lines[] = '- Total recommendations: ' . (int) ( $report['summary']['total'] ?? 0 );
        $lines[] = '';

        foreach ( $report['recommendations'] as $rec ) {
            $lines[] = '## ' . $rec['id'] . ' — ' . $rec['category'] . ' (' . $rec['priority'] . ')';
            $lines[] = '';
            $lines[] = '- Issue: ' . $rec['issue'];
            $lines[] = '- Object: ' . $rec['object_type'] . ' #' . (int) $rec['object_id'];
            if ( ! empty( $rec['object_url'] ) ) {
                $lines[] = '- URL: ' . $rec['object_url'];
            }
            $lines[] = '- Business goals: ' . implode( ', ', (array) $rec['business_goals'] );
            $lines[] = '- Recommended action: ' . $rec['recommended_action'];
            $lines[] = '- Expected impact: ' . $rec['expected_impact'];
            $lines[] = '- Risk: ' . $rec['risk_level'];
            $lines[] = '- Safe for auto-apply: ' . ( ! empty( $rec['safe_for_auto_apply'] ) ? 'yes' : 'no' );
            $lines[] = '- Rollback: ' . $rec['rollback_note'];
            $lines[] = '';
        }

        return implode( "\n", $lines );
    }
}

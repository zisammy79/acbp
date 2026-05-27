<?php
/**
 * Adapter for connector scan payload to analyzer input.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Scan_Adapter {

    /**
     * Transform connector scan payload into analyzer site data shape.
     */
    public static function to_site_data( array $scan_payload ): array {
        $posts = $scan_payload['posts'] ?? array();

        $titles = array();
        $category_counts = array();
        $tag_counts = array();
        $posts_this_month = 0;

        $current_month = gmdate( 'Y-m' );

        foreach ( $posts as $post ) {
            $title = (string) ( $post['title'] ?? '' );
            if ( $title !== '' ) {
                $titles[] = $title;
            }

            foreach ( (array) ( $post['categories'] ?? array() ) as $cat ) {
                $cat = (string) $cat;
                if ( $cat === '' ) {
                    continue;
                }
                $category_counts[ $cat ] = ( $category_counts[ $cat ] ?? 0 ) + 1;
            }

            foreach ( (array) ( $post['tags'] ?? array() ) as $tag ) {
                $tag = (string) $tag;
                if ( $tag === '' ) {
                    continue;
                }
                $tag_counts[ $tag ] = ( $tag_counts[ $tag ] ?? 0 ) + 1;
            }

            $published_at = (string) ( $post['published_at'] ?? '' );
            if ( $published_at !== '' && substr( $published_at, 0, 7 ) === $current_month ) {
                $posts_this_month++;
            }
        }

        $category_data = array();
        foreach ( $category_counts as $name => $count ) {
            $category_data[] = array(
                'name'  => $name,
                'slug'  => sanitize_title( $name ),
                'count' => $count,
            );
        }

        $tag_data = array();
        foreach ( $tag_counts as $name => $count ) {
            $tag_data[] = array(
                'name'  => $name,
                'slug'  => sanitize_title( $name ),
                'count' => $count,
            );
        }

        return array(
            'titles'      => $titles,
            'categories'  => $category_data,
            'tags'        => $tag_data,
            'cornerstone' => array(),
            'stats'       => array(
                'total_posts'       => (int) ( $scan_payload['post_count'] ?? count( $posts ) ),
                'total_categories'  => count( $category_data ),
                'total_tags'        => count( $tag_data ),
                'posts_this_month'  => $posts_this_month,
                'sparse_categories' => 0,
                'cornerstone_count' => 0,
            ),
        );
    }
}

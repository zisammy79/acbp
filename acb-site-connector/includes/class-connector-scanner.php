<?php
/**
 * Connector site scanner.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Scanner {

    public static function scan_site( int $max_posts = 500 ): array {
        $max_posts = min( 500, max( 1, $max_posts ) );

        $query = new WP_Query( array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'publish',
            'posts_per_page' => $max_posts,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $posts = array();
        foreach ( $query->posts as $post ) {
            $excerpt = $post->post_excerpt;
            if ( $excerpt === '' ) {
                $raw = wp_strip_all_tags( $post->post_content );
                if ( function_exists( 'mb_substr' ) ) {
                    $excerpt = mb_substr( $raw, 0, 200 );
                } else {
                    $excerpt = substr( $raw, 0, 200 );
                }
            }

            $categories = wp_get_post_terms( $post->ID, 'category', array( 'fields' => 'names' ) );
            $tags = wp_get_post_terms( $post->ID, 'post_tag', array( 'fields' => 'names' ) );

            $posts[] = array(
                'id'           => (int) $post->ID,
                'type'         => $post->post_type,
                'title'        => $post->post_title,
                'url'          => get_permalink( $post->ID ),
                'excerpt'      => $excerpt,
                'categories'   => array_values( array_filter( $categories ) ),
                'tags'         => array_values( array_filter( $tags ) ),
                'published_at' => get_post_time( 'c', true, $post ),
                'modified_at'  => get_post_modified_time( 'c', true, $post ),
                'word_count'   => self::count_words( $post->post_content ),
            );
        }

        $payload = array(
            'site_url'         => site_url(),
            'scanned_at'       => gmdate( 'c' ),
            'connector_version'=> ACB_CONNECTOR_VERSION,
            'post_count'       => count( $posts ),
            'posts'            => $posts,
        );

        ACB_Connector_Auth::update_scan_meta( $payload['scanned_at'] );

        return $payload;
    }

    private static function count_words( string $content ): int {
        $stripped = wp_strip_all_tags( $content );
        if ( $stripped === '' ) {
            return 0;
        }
        return str_word_count( $stripped );
    }
}

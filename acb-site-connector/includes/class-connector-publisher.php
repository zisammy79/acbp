<?php
/**
 * Connector publisher.
 *
 * @package ACB_Site_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Connector_Publisher {

    public static function create_draft( array $article_data, string $auth_header = '' ) {
        $title = sanitize_text_field( $article_data['title'] ?? '' );
        $content = $article_data['content'] ?? '';

        if ( $title === '' ) {
            return new WP_Error( 'acb_missing_title', 'Title is required.', array( 'status' => 400 ) );
        }
        if ( trim( (string) $content ) === '' ) {
            return new WP_Error( 'acb_missing_content', 'Content is required.', array( 'status' => 400 ) );
        }

        $meta = $article_data['meta'] ?? array();
        if ( ! is_array( $meta ) || empty( $meta['acb_run_id'] ) || empty( $meta['acb_publication_auth'] ) ) {
            return new WP_Error(
                'acb_parent_run_required',
                'Connector publish requires Parent article run authorization metadata.',
                array( 'status' => 403 )
            );
        }

        if ( ! class_exists( 'ACB_Connector_Publication_Validator' ) ) {
            require_once ACB_CONNECTOR_DIR . 'includes/class-connector-publication-validator.php';
        }

        $parent_gate = ACB_Connector_Publication_Validator::validate_with_parent( $article_data, $auth_header );
        if ( is_wp_error( $parent_gate ) ) {
            return $parent_gate;
        }

        $postarr = array(
            'post_title'   => $title,
            'post_content' => $content,
            'post_excerpt' => sanitize_text_field( $article_data['excerpt'] ?? '' ),
            'post_status'  => 'draft',
            'post_type'    => 'post',
        );

        $post_id = wp_insert_post( $postarr, true );
        if ( is_wp_error( $post_id ) ) {
            return new WP_Error( 'acb_publish_failed', 'Failed to create draft.', array( 'status' => 500 ) );
        }

        $categories = $article_data['categories'] ?? array();
        $tags = $article_data['tags'] ?? array();
        self::assign_terms( (int) $post_id, $categories, 'category' );
        self::assign_terms( (int) $post_id, $tags, 'post_tag' );

        foreach ( $meta as $key => $value ) {
            if ( $key === 'acb_publication_auth' ) {
                continue;
            }
            update_post_meta( (int) $post_id, sanitize_key( $key ), $value );
        }

        $created_at = gmdate( 'c' );
        ACB_Connector_Auth::update_article_meta( (int) $post_id, $title, $created_at );

        return array(
            'post_id'     => (int) $post_id,
            'post_status' => 'draft',
            'edit_url'    => admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ),
            'created_at'  => $created_at,
        );
    }

    private static function assign_terms( int $post_id, $names, string $taxonomy ): void {
        $term_ids = array();
        foreach ( (array) $names as $name ) {
            $name = sanitize_text_field( $name );
            if ( $name === '' ) {
                continue;
            }
            $existing = get_term_by( 'name', $name, $taxonomy );
            if ( ! $existing ) {
                $created = wp_insert_term( $name, $taxonomy );
                if ( is_wp_error( $created ) ) {
                    continue;
                }
                $term_ids[] = (int) $created['term_id'];
            } else {
                $term_ids[] = (int) $existing->term_id;
            }
        }
        if ( ! empty( $term_ids ) ) {
            wp_set_post_terms( $post_id, $term_ids, $taxonomy, false );
        }
    }
}

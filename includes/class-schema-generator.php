<?php
/**
 * Schema Markup Generator
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACB_Schema_Generator {

	public static function generate( $post_id, $state = null, $type = 'Article' ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}

		$schema = array(
			'@context'      => 'https://schema.org',
			'@type'         => $type,
			'headline'      => get_the_title( $post_id ),
			'description'   => self::get_description( $post ),
			'datePublished' => get_the_date( 'c', $post_id ),
			'dateModified'  => get_the_modified_date( 'c', $post_id ),
			'author'        => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $post->post_author ),
				'url'   => get_author_posts_url( $post->post_author ),
			),
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url(),
			),
		);

		$site_icon = get_site_icon_url();
		if ( $site_icon ) {
			$schema['publisher']['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $site_icon,
			);
		}

		$image_id = get_post_thumbnail_id( $post_id );
		if ( $image_id ) {
			$image_data = wp_get_attachment_image_src( $image_id, 'full' );
			if ( $image_data ) {
				$schema['image'] = array(
					'@type'  => 'ImageObject',
					'url'    => $image_data[0],
					'width'  => $image_data[1],
					'height' => $image_data[2],
				);
			}
		}

		if ( in_array( $type, array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ) {
			$content = wp_strip_all_tags( $post->post_content );
			$schema['wordCount'] = str_word_count( $content );
			$schema['mainEntityOfPage'] = array(
				'@type' => 'WebPage',
				'@id'   => get_permalink( $post_id ),
			);
			if ( $state && ! empty( $state->seo_keywords ) ) {
				$schema['keywords'] = implode( ', ', array_slice( $state->seo_keywords, 0, 10 ) );
			}
			$schema['articleBody'] = wp_trim_words( $content, 30, '...' );
		}

		return self::wrap_schema( $schema );
	}

	public static function suggest_type( $state ) {
		if ( empty( $state->seo_keywords ) ) {
			return 'Article';
		}

		$keywords_lower = strtolower( implode( ' ', array_slice( $state->seo_keywords, 0, 10 ) ) );

		if ( strpos( $keywords_lower, 'how to' ) !== false || strpos( $keywords_lower, 'tutorial' ) !== false ) {
			return 'HowTo';
		}
		if ( strpos( $keywords_lower, 'review' ) !== false ) {
			return 'Review';
		}
		if ( strpos( $keywords_lower, 'recipe' ) !== false ) {
			return 'Recipe';
		}
		if ( strpos( $keywords_lower, 'news' ) !== false ) {
			return 'NewsArticle';
		}

		return 'BlogPosting';
	}

	private static function get_description( $post ) {
		if ( ! empty( $post->post_excerpt ) ) {
			return wp_trim_words( $post->post_excerpt, 30 );
		}
		return wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 );
	}

	private static function wrap_schema( $schema ) {
		$json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		return sprintf( '<script type="application/ld+json">%s</script>', $json );
	}
}

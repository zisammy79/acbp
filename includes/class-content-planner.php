<?php
/**
 * Content Planner Class
 *
 * Manages planned content items for scheduled generation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ACB_Content_Planner
 */
class ACB_Content_Planner {

	const OPTION_NAME = 'acb_planned_content';

	public static function get_all_items() {
		$items = get_option( self::OPTION_NAME, array() );
		usort( $items, function( $a, $b ) {
			return strtotime( $a['target_date'] ) - strtotime( $b['target_date'] );
		});
		return $items;
	}

	public static function get_pending_items() {
		$all_items = self::get_all_items();
		$today = current_time( 'Y-m-d' );
		return array_filter( $all_items, function( $item ) use ( $today ) {
			return $item['status'] === 'pending' && $item['target_date'] <= $today;
		});
	}

	public static function get_item( $id ) {
		$items = self::get_all_items();
		foreach ( $items as $item ) {
			if ( $item['id'] === $id ) {
				return $item;
			}
		}
		return null;
	}

	public static function add_item( array $data ) {
		$items = self::get_all_items();
		$new_item = array(
			'id'          => wp_generate_uuid4(),
			'topic'       => sanitize_text_field( $data['topic'] ?? '' ),
			'target_date' => sanitize_text_field( $data['target_date'] ?? current_time( 'Y-m-d' ) ),
			'status'      => 'pending',
			'notes'       => sanitize_textarea_field( $data['notes'] ?? '' ),
			'created_at'  => current_time( 'mysql' ),
			'post_id'     => 0,
		);
		$items[] = $new_item;
		update_option( self::OPTION_NAME, $items );
		return $new_item['id'];
	}

	public static function update_item( $id, array $data ) {
		$items = self::get_all_items();
		$updated = false;
		foreach ( $items as $index => $item ) {
			if ( $item['id'] === $id ) {
				if ( isset( $data['topic'] ) ) {
					$items[ $index ]['topic'] = sanitize_text_field( $data['topic'] );
				}
				if ( isset( $data['target_date'] ) ) {
					$items[ $index ]['target_date'] = sanitize_text_field( $data['target_date'] );
				}
				if ( isset( $data['status'] ) ) {
					$items[ $index ]['status'] = sanitize_text_field( $data['status'] );
				}
				if ( isset( $data['notes'] ) ) {
					$items[ $index ]['notes'] = sanitize_textarea_field( $data['notes'] );
				}
				if ( isset( $data['post_id'] ) ) {
					$items[ $index ]['post_id'] = absint( $data['post_id'] );
				}
				$items[ $index ]['updated_at'] = current_time( 'mysql' );
				$updated = true;
				break;
			}
		}
		if ( $updated ) {
			update_option( self::OPTION_NAME, $items );
		}
		return $updated;
	}

	public static function mark_generated( $id, $post_id ) {
		return self::update_item( $id, array(
			'status'  => 'generated',
			'post_id' => $post_id,
		));
	}

	public static function delete_item( $id ) {
		$items = self::get_all_items();
		$filtered = array_filter( $items, function( $item ) use ( $id ) {
			return $item['id'] !== $id;
		});
		if ( count( $filtered ) !== count( $items ) ) {
			update_option( self::OPTION_NAME, array_values( $filtered ) );
			return true;
		}
		return false;
	}

	public static function get_stats() {
		$items = self::get_all_items();
		$stats = array(
			'total'     => count( $items ),
			'pending'   => 0,
			'generated' => 0,
			'overdue'   => 0,
		);
		$today = current_time( 'Y-m-d' );
		foreach ( $items as $item ) {
			if ( $item['status'] === 'pending' ) {
				$stats['pending']++;
				if ( $item['target_date'] < $today ) {
					$stats['overdue']++;
				}
			} elseif ( $item['status'] === 'generated' ) {
				$stats['generated']++;
			}
		}
		return $stats;
	}
}

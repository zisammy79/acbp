<?php
/**
 * ACB Lifecycle utility.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Lifecycle {

    const META_KEY          = '_acbp_lifecycle_stage';
    const STAGE_DISCOVERED  = 0;
    const STAGE_RECOMMENDED = 1;
    const STAGE_IN_REVIEW   = 2;
    const STAGE_PUBLISHED   = 3;

    private static $transitions = array(
        self::STAGE_DISCOVERED  => array( self::STAGE_RECOMMENDED ),
        self::STAGE_RECOMMENDED => array( self::STAGE_IN_REVIEW ),
        self::STAGE_IN_REVIEW   => array( self::STAGE_PUBLISHED ),
        self::STAGE_PUBLISHED   => array(),
    );

    public static function init_stage( int $post_id, int $stage ): void {
        if ( $stage !== self::STAGE_DISCOVERED && $stage !== self::STAGE_IN_REVIEW ) {
            acb_log( 'error', 'ACB_Lifecycle::init_stage invalid stage: ' . $stage );
            return;
        }

        $existing = get_post_meta( $post_id, self::META_KEY, true );
        if ( $existing !== '' && $existing !== null ) {
            acb_log( 'warning', 'ACB_Lifecycle::init_stage already set for post ' . $post_id );
            return;
        }

        update_post_meta( $post_id, self::META_KEY, $stage );
    }

    public static function set_stage( int $post_id, int $stage ): bool {
        $current = get_post_meta( $post_id, self::META_KEY, true );
        $current = ( $current === '' || $current === null ) ? null : (int) $current;

        if ( $current === null && $stage !== self::STAGE_DISCOVERED ) {
            acb_log( 'warning', 'ACB_Lifecycle::set_stage invalid transition: null -> ' . $stage );
            return false;
        }

        if ( ! self::can_transition( $current, $stage ) ) {
            acb_log( 'warning', 'ACB_Lifecycle::set_stage blocked transition: ' . $current . ' -> ' . $stage );
            return false;
        }

        update_post_meta( $post_id, self::META_KEY, $stage );
        return true;
    }

    public static function can_transition( ?int $current, int $target ): bool {
        if ( $current === null ) {
            return $target === self::STAGE_DISCOVERED;
        }

        return in_array( $target, self::$transitions[ $current ] ?? array(), true );
    }

    public static function get_stage( int $post_id ): ?int {
        $value = get_post_meta( $post_id, self::META_KEY, true );
        if ( $value === '' || $value === null ) {
            return null;
        }

        return (int) $value;
    }

    public static function is_crawl_eligible( int $post_id ): bool {
        return self::get_stage( $post_id ) !== self::STAGE_IN_REVIEW;
    }

    public static function get_stage_label( int $stage ): string {
        $labels = array(
            self::STAGE_DISCOVERED  => 'discovered',
            self::STAGE_RECOMMENDED => 'recommended',
            self::STAGE_IN_REVIEW   => 'in-review',
            self::STAGE_PUBLISHED   => 'published',
        );

        return $labels[ $stage ] ?? 'unknown';
    }
}

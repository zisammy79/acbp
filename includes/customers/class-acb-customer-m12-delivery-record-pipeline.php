<?php
/**
 * M1.2 delivery recording / client-review decision pipeline.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_M12_Delivery_Record_Pipeline {

    const RUN_ID = 2;

    const DRAFT_POST_ID = 10940;

    const EXPECTED_HASH = '0c8f3d489a765dc5ea544c5daeb87810941990b8c02db6ccc371f75ee08ceb59';

    /**
     * @return array|WP_Error
     */
    public static function execute( int $customer_id, array $options = array() ) {
        $baseline_only = ! empty( $options['baseline_only'] );

        if ( ! ACB_Customer_Site_Guard::is_pinned_customer( $customer_id ) ) {
            return new WP_Error( 'acb_m12_scope', 'Scoped to a pinned campaign customer.' );
        }

        $run = ACB_Article_Run::get( self::RUN_ID );
        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_run_missing', 'Run 2 not found.' );
        }

        if ( (int) ( $run['connector_post_id'] ?? 0 ) !== self::DRAFT_POST_ID ) {
            return new WP_Error( 'acb_post_scope', 'Run 2 is not bound to draft 10940.' );
        }

        $policy_before = ACB_Delivery_Policy::resolve( $customer_id );
        $month_before    = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );
        $had_delivery    = ACB_Delivery_Accounting::has_counted_delivery( self::RUN_ID );
        $had_review_ready = ACB_Delivery_Accounting::has_client_review_ready( self::RUN_ID );

        $readback = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );
        if ( is_wp_error( $readback ) ) {
            return $readback;
        }

        $evidence = ACB_Article_Run_Delivery_Evidence::resolve( $run );
        $hash_ok  = hash_equals( self::EXPECTED_HASH, (string) ( $readback['content_hash'] ?? '' ) );

        $baseline = array(
            'status'              => 'baseline',
            'run_id'              => self::RUN_ID,
            'post_id'             => self::DRAFT_POST_ID,
            'policy'              => $policy_before,
            'month_before'        => $month_before,
            'had_counted_delivery'=> $had_delivery,
            'had_client_review_ready' => $had_review_ready,
            'readback'            => array(
                'post_status'  => $readback['post_status'],
                'word_count'   => $readback['word_count'],
                'content_hash' => $readback['content_hash'],
                'featured_media' => $readback['featured_media'],
            ),
            'gates'               => array(
                'body'    => ACB_Article_Run_Delivery_Evidence::resolve( $run )['body_gate'],
                'image'   => $evidence['image_gate'],
                'hebrew'  => $evidence['hebrew_llm_review'],
                'delivery_decision' => ACB_Delivery_Accounting::evaluate_delivery_decision( $customer_id, self::RUN_ID, $run ),
            ),
            'hash_match'          => $hash_ok,
            'approval_state'      => $run['approval_state'],
        );

        if ( $baseline_only ) {
            return $baseline;
        }

        if ( ! $hash_ok ) {
            return new WP_Error( 'acb_readback_hash_mismatch', 'Read-back no longer matches approved M1.2 evidence.' );
        }

        if ( ( $readback['post_status'] ?? '' ) !== 'draft' ) {
            return new WP_Error( 'acb_unexpected_publish', 'Draft 10940 is no longer draft; aborting accounting mutation.' );
        }

        $can_record = ACB_Delivery_Accounting::can_record_delivery( $customer_id, self::RUN_ID );
        $decision   = ACB_Delivery_Policy::decide( $policy_before, $run, $can_record, $readback );

        $client_review_result = null;
        $delivery_result      = null;
        $idempotency          = array(
            'key'                  => ACB_Delivery_Policy::idempotency_key( self::RUN_ID, (string) $run['content_hash'] ),
            'had_counted_before'   => $had_delivery,
            'duplicate_blocked'    => false,
        );

        if ( ! empty( $decision['record_client_review_ready'] ) && ! $had_review_ready ) {
            $client_review_result = ACB_Delivery_Accounting::record_client_review_ready(
                $customer_id,
                self::RUN_ID,
                array(
                    'decision'        => $decision['decision'],
                    'gate_summary'    => $run['artifacts']['delivery_gate_evidence'] ?? array(),
                    'hebrew_review'   => $evidence['hebrew_llm_review']['status'] ?? '',
                    'content_hash'    => $run['content_hash'],
                    'readback_hash'   => $readback['content_hash'],
                    'media_ids'       => self::media_ids_from_evidence( $evidence ),
                )
            );
        }

        if ( ! empty( $decision['record_delivery'] ) ) {
            if ( $had_delivery ) {
                $idempotency['duplicate_blocked'] = true;
                $delivery_result = array( 'status' => 'duplicate_blocked', 'error' => 'acb_delivery_duplicate' );
            } else {
                $delivery_result = ACB_Delivery_Accounting::record_article_delivery( $customer_id, self::RUN_ID );
                if ( is_wp_error( $delivery_result ) ) {
                    return $delivery_result;
                }
                $delivery_result = array( 'status' => 'recorded', 'run_id' => self::RUN_ID );
            }
        }

        $month_after = ACB_Delivery_Accounting::month_summary( $customer_id, '2026-06' );
        $readback_after = ACB_Connector_Readback::fetch_post_authenticated( $customer_id, self::DRAFT_POST_ID );

        return array(
            'status'                 => 'completed',
            'policy'                 => $policy_before,
            'decision'               => $decision['decision'],
            'decision_detail'        => $decision,
            'client_review_ready'    => $client_review_result,
            'delivery_record'        => $delivery_result,
            'idempotency'            => $idempotency,
            'month_before'           => $month_before,
            'month_after'            => $month_after,
            'readback_after'         => is_wp_error( $readback_after ) ? array( 'error' => $readback_after->get_error_code() ) : array(
                'post_status' => $readback_after['post_status'],
                'post_id'     => $readback_after['post_id'],
            ),
            'can_record_delivery'    => is_wp_error( $can_record ) ? array( 'error' => $can_record->get_error_code() ) : array( 'passed' => true ),
        );
    }

    private static function media_ids_from_evidence( array $evidence ): array {
        $ids = array();
        foreach ( (array) ( $evidence['image_manifest'] ?? array() ) as $entry ) {
            if ( ! is_array( $entry ) ) {
                continue;
            }
            $id = (int) ( $entry['wordpress_media_id'] ?? $entry['media_id'] ?? 0 );
            if ( $id > 0 ) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
}

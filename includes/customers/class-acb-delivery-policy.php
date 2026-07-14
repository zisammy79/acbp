<?php
/**
 * Parent delivery accounting policy resolution (evidence-backed, no invented rules).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Delivery_Policy {

    /**
     * Resolve explicit delivery accounting policy from effective config + runtime code paths.
     */
    public static function resolve( int $customer_id ): array {
        $effective = ACB_Article_Pipeline_Config::resolve( $customer_id );
        $values    = $effective['values'] ?? array();
        $post_state = (string) ( $values['delivery_requires_publish_or_approved_state'] ?? 'approved_draft' );

        return array(
            'policy_version'              => '2026-06-19-m12-delivery-policy-v1',
            'resolved_at'                 => gmdate( 'c' ),
            'customer_id'                 => $customer_id,
            'delivery_requires_readback'  => ! empty( $values['delivery_requires_readback'] ),
            'post_state_policy'           => $post_state,
            'draft_creation_counts'       => false,
            'client_review_ready_counts'  => false,
            'approved_draft_counts'       => $post_state === 'approved_draft',
            'publication_required'        => $post_state === 'publish',
            'operator_approval_required'  => true,
            'client_approval_required'    => false,
            'increment_on_technical_gates_only' => false,
            'increment_on_operator_approval'    => true,
            'increment_on_client_approval'      => false,
            'increment_on_publication'          => $post_state === 'publish',
            'single_count_per_run'            => true,
            'rejected_runs_excluded'            => true,
            'product_category_separate'         => true,
            'sources'                       => array(
                'effective_config' => ACB_Article_Pipeline_Config::VERSION,
                'delivery_accounting'=> 'ACB_Delivery_Accounting::evaluate_delivery_decision',
            ),
            'explicit_note' => 'No separate client-approval gate exists in Parent schema; operator approval_state on run is required before counting.',
        );
    }

    /**
     * Map policy + runtime state to slice decision label.
     */
    public static function decide( array $policy, array $run, $can_record, array $readback = array() ): array {
        $post_status = (string) ( $readback['post_status'] ?? '' );
        $approval    = (string) ( $run['approval_state'] ?? '' );

        if ( ! empty( $policy['publication_required'] ) && $post_status !== 'publish' ) {
            return array(
                'decision' => 'DELIVERY_BLOCKED_PENDING_PUBLICATION',
                'record_delivery' => false,
                'record_client_review_ready' => true,
                'reason'   => 'Policy requires published post state.',
            );
        }

        if ( is_wp_error( $can_record ) ) {
            $code = $can_record->get_error_code();
            if ( $code === 'acb_approval_missing' ) {
                return array(
                    'decision' => 'DELIVERY_BLOCKED_PENDING_CLIENT_APPROVAL',
                    'record_delivery' => false,
                    'record_client_review_ready' => true,
                    'reason'   => 'Operator approval on run is required before delivery counting.',
                );
            }
            if ( in_array( $code, array( 'acb_hebrew_review_failed', 'acb_body_gate_failed', 'acb_image_gate_failed', 'acb_gates_failed' ), true ) ) {
                return array(
                    'decision' => 'CLIENT_REVIEW_READY_NOT_COUNTED',
                    'record_delivery' => false,
                    'record_client_review_ready' => false,
                    'reason'   => $can_record->get_error_message(),
                );
            }
            return array(
                'decision' => 'CLIENT_REVIEW_READY_NOT_COUNTED',
                'record_delivery' => false,
                'record_client_review_ready' => true,
                'reason'   => $can_record->get_error_message(),
            );
        }

        if ( ! empty( $policy['approved_draft_counts'] ) && $approval === ACB_Article_Run::APPROVAL_APPROVED ) {
            return array(
                'decision' => 'DELIVERY_RECORDED',
                'record_delivery' => true,
                'record_client_review_ready' => false,
                'reason'   => 'Policy approved_draft with operator-approved run and all gates passed.',
            );
        }

        return array(
            'decision' => 'CLIENT_REVIEW_READY_NOT_COUNTED',
            'record_delivery' => false,
            'record_client_review_ready' => true,
            'reason'   => 'Technical gates may pass but accounting policy does not allow increment yet.',
        );
    }

    public static function idempotency_key( int $run_id, string $content_hash ): string {
        return hash( 'sha256', 'delivery:' . $run_id . ':' . $content_hash );
    }
}

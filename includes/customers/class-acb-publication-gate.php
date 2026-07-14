<?php
/**
 * Publication authorization gate for customer connector publishes.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Publication_Gate {

    /**
     * Validate connector publish payload against Parent article run.
     *
     * @param int   $customer_id
     * @param array $article_data
     * @return true|WP_Error
     */
    public static function validate_publish( int $customer_id, array $article_data ) {
        $meta   = is_array( $article_data['meta'] ?? null ) ? $article_data['meta'] : array();
        $run_id = absint( $meta['acb_run_id'] ?? 0 );
        $token  = (string) ( $meta['acb_publication_auth'] ?? '' );

        if ( $run_id <= 0 || $token === '' ) {
            return new WP_Error(
                'acb_publish_unauthorized',
                'Routine publication requires a valid Parent article run and publication authorization.',
                array( 'status' => 403 )
            );
        }

        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found.', array( 'status' => 404 ) );
        }

        if ( (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_customer_mismatch', 'Article run does not belong to this customer.', array( 'status' => 403 ) );
        }

        if ( $run['approval_state'] !== ACB_Article_Run::APPROVAL_APPROVED ) {
            return new WP_Error( 'acb_approval_missing', 'Article approval is required before publication.', array( 'status' => 403 ) );
        }

        if ( empty( $run['quality_report']['gates_passed'] ) ) {
            return new WP_Error( 'acb_gates_failed', 'Mandatory quality gates have not passed.', array( 'status' => 403 ) );
        }

        if ( empty( $run['publication_auth_hash'] ) ) {
            return new WP_Error( 'acb_auth_missing', 'Publication authorization has not been issued.', array( 'status' => 403 ) );
        }

        if ( ! empty( $run['publication_auth_expires'] ) && strtotime( $run['publication_auth_expires'] . ' UTC' ) < time() ) {
            return new WP_Error( 'acb_auth_expired', 'Publication authorization has expired.', array( 'status' => 403 ) );
        }

        if ( ! hash_equals( $run['publication_auth_hash'], hash( 'sha256', $token ) ) ) {
            return new WP_Error( 'acb_auth_invalid', 'Invalid publication authorization token.', array( 'status' => 403 ) );
        }

        $content = (string) ( $article_data['content'] ?? '' );
        $title   = (string) ( $article_data['title'] ?? '' );
        if ( $title === '' || trim( $content ) === '' ) {
            return new WP_Error( 'acb_payload_invalid', 'Publish payload must include title and content.', array( 'status' => 400 ) );
        }

        $content_hash = ACB_Article_Run::hash_content( $content );
        if ( ! empty( $run['content_hash'] ) && ! hash_equals( $run['content_hash'], $content_hash ) ) {
            return new WP_Error( 'acb_hash_mismatch', 'Published content does not match approved revision hash.', array( 'status' => 403 ) );
        }

        if ( ! empty( $meta['acb_brief_checksum'] ) && ! hash_equals( $run['brief_checksum'], (string) $meta['acb_brief_checksum'] ) ) {
            return new WP_Error( 'acb_brief_mismatch', 'Brief checksum does not match article run.', array( 'status' => 403 ) );
        }

        return true;
    }

    /**
     * Emergency stdin publish validation.
     */
    public static function validate_emergency( int $customer_id, int $run_id, string $token, string $reason, string $operator ): true|WP_Error {
        if ( trim( $reason ) === '' || trim( $operator ) === '' ) {
            return new WP_Error( 'acb_emergency_meta', 'Emergency publish requires operator and reason.' );
        }

        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run || (int) $run['customer_id'] !== $customer_id ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found for emergency publish.' );
        }

        if ( $run['approval_state'] !== ACB_Article_Run::APPROVAL_APPROVED ) {
            return new WP_Error( 'acb_approval_missing', 'Emergency publish still requires approved article run.' );
        }

        if ( empty( $run['publication_auth_hash'] ) || ! hash_equals( $run['publication_auth_hash'], hash( 'sha256', $token ) ) ) {
            return new WP_Error( 'acb_auth_invalid', 'Invalid emergency publication token.' );
        }

        acb_log(
            'warning',
            sprintf(
                'Emergency customer publish: customer=%d run=%d operator=%s reason=%s',
                $customer_id,
                $run_id,
                sanitize_text_field( $operator ),
                sanitize_text_field( $reason )
            )
        );

        return true;
    }

    /**
     * Record successful publish on run.
     */
    public static function record_publish( int $run_id, array $publish_result, string $content ): void {
        $readback_hash = ACB_Article_Run::hash_content( $content );
        ACB_Article_Run::update(
            $run_id,
            array(
                'pipeline_status'   => ACB_Article_Run::STAGE_PUBLISHED,
                'workflow_status'   => 'completed',
                'connector_post_id' => (int) ( $publish_result['post_id'] ?? 0 ),
                'readback_hash'     => $readback_hash,
                'content_hash'      => $readback_hash,
            )
        );

        $run = ACB_Article_Run::get( $run_id );
        if ( $run ) {
            $delivery = ACB_Delivery_Accounting::record_article_delivery( (int) $run['customer_id'], $run_id );
            if ( is_wp_error( $delivery ) ) {
                acb_log( 'warning', 'Delivery accounting blocked for run ' . $run_id . ': ' . $delivery->get_error_message() );
            }
        }
    }
}

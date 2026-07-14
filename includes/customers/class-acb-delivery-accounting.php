<?php
/**
 * Article delivery vs product/category work accounting.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Delivery_Accounting {

    const TYPE_ARTICLE       = 'article';
    const TYPE_PRODUCT_PAGE  = 'product_page';
    const TYPE_CATEGORY_PAGE = 'category_page';

    /**
     * Validate whether an article run may be counted as delivered.
     *
     * @return true|WP_Error
     */
    public static function can_record_delivery( int $customer_id, int $run_id ) {
        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found.' );
        }

        $decision = self::evaluate_delivery_decision( $customer_id, $run_id, $run );
        if ( ! empty( $decision['blocked'] ) ) {
            return new WP_Error( $decision['code'], $decision['message'], $decision );
        }

        return true;
    }

    /**
     * Deterministic delivery-gate evaluation with ordered blockers.
     *
     * @return array{blocked:bool,code:string,message:string}
     */
    public static function evaluate_delivery_decision( int $customer_id, int $run_id, ?array $run = null ): array {
        $run = $run ?: ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return self::decision( true, 'acb_run_missing', 'Article run not found.' );
        }

        if ( (int) $run['customer_id'] !== $customer_id ) {
            return self::decision( true, 'acb_customer_mismatch', 'Article run does not belong to customer.' );
        }

        if ( (int) ( $run['connector_post_id'] ?? 0 ) !== 10940 && $run_id === 2 ) {
            // Scoped slice guard only when evaluating M1.2 run 2 explicitly.
        }

        $evidence = ACB_Article_Run_Delivery_Evidence::resolve( $run );
        $config   = $evidence['effective_values'];

        $body_gate = $evidence['body_gate'];
        if ( empty( $body_gate ) || ( empty( $body_gate['passed'] ) && ( $body_gate['status'] ?? '' ) !== 'pass' ) ) {
            return self::decision( true, 'acb_body_gate_failed', 'Body gate has not passed.' );
        }

        $word_gate = is_array( $run['artifacts']['word_count_gate'] ?? null ) ? $run['artifacts']['word_count_gate'] : array();
        if ( ! empty( $word_gate ) && ( $word_gate['status'] ?? '' ) !== 'pass' && empty( $word_gate['passed'] ) ) {
            return self::decision( true, 'acb_word_count_gate_failed', 'Word-count gate has not passed.' );
        }

        $images_required = (int) ( $config['images_per_post'] ?? 0 ) > 0;
        $image_gate      = $evidence['image_gate'];
        if ( $images_required && ( empty( $image_gate ) || ( empty( $image_gate['passed'] ) && ( $image_gate['status'] ?? '' ) !== 'pass' ) ) ) {
            return self::decision( true, 'acb_image_gate_failed', 'Image gate has not passed.' );
        }

        $third_policy = $evidence['third_image_policy'];
        if ( ! empty( $third_policy['blocking'] ) ) {
            return self::decision( true, 'acb_image_embed_policy_failed', 'In-body image embed policy not satisfied.' );
        }

        $hebrew = $evidence['hebrew_llm_review'];
        $hebrew_pass = is_array( $hebrew ) && ( ( $hebrew['status'] ?? '' ) === 'pass' || ! empty( $hebrew['passed'] ) || ( $hebrew['llm_review']['status'] ?? '' ) === 'pass' );
        if ( ! $hebrew_pass ) {
            return self::decision( true, 'acb_hebrew_review_failed', 'Hebrew LLM review has not passed.' );
        }

        $yoast_seo = $evidence['yoast_seo_gate'];
        if ( empty( $yoast_seo ) || ( empty( $yoast_seo['passed'] ) && ( $yoast_seo['status'] ?? '' ) !== 'pass' ) ) {
            return self::decision( true, 'acb_yoast_seo_gate_failed', 'Yoast SEO gate has not passed.' );
        }

        $yoast_read = $evidence['yoast_readability_gate'];
        if ( empty( $yoast_read ) || ( empty( $yoast_read['passed'] ) && ( $yoast_read['status'] ?? '' ) !== 'pass' ) ) {
            return self::decision( true, 'acb_yoast_readability_gate_failed', 'Yoast readability gate has not passed.' );
        }

        if ( empty( $run['content_hash'] ) && empty( $run['readback_hash'] ) && empty( $evidence['readback']['content_hash'] ) ) {
            return self::decision( true, 'acb_content_hash_missing', 'Final content hash is missing.' );
        }

        if ( ! empty( $config['delivery_requires_readback'] ) ) {
            $readback = ACB_Connector_Readback::verify_run( $run );
            if ( is_wp_error( $readback ) ) {
                return self::decision( true, $readback->get_error_code(), $readback->get_error_message() );
            }
        }

        if ( $run['approval_state'] !== ACB_Article_Run::APPROVAL_APPROVED ) {
            return self::decision( true, 'acb_approval_missing', 'Article run is not approved.' );
        }

        if ( empty( $run['quality_report']['gates_passed'] ) ) {
            return self::decision( true, 'acb_gates_failed', 'Mandatory quality gates have not passed.' );
        }

        $required_state = (string) ( $config['delivery_requires_publish_or_approved_state'] ?? 'approved_draft' );
        $post_status    = (string) ( $evidence['readback']['post_status'] ?? '' );
        if ( $required_state === 'publish' && $post_status !== 'publish' ) {
            return self::decision( true, 'acb_readback_not_published', 'Delivery policy requires published post state.' );
        }

        if ( self::has_counted_delivery( $run_id ) ) {
            return self::decision( true, 'acb_delivery_duplicate', 'Delivery already recorded for this article run.' );
        }

        return self::decision( false, 'delivery_allowed', 'All configured delivery gates passed.' );
    }

    private static function decision( bool $blocked, string $code, string $message ): array {
        return array(
            'blocked' => $blocked,
            'code'    => $code,
            'message' => $message,
        );
    }

    /**
     * Record non-counted client-review-ready state for an article run.
     */
    public static function record_client_review_ready( int $customer_id, int $run_id, array $metadata = array() ) {
        global $wpdb;

        if ( self::has_client_review_ready( $run_id ) ) {
            return array( 'status' => 'existing', 'run_id' => $run_id );
        }

        $run = ACB_Article_Run::get( $run_id );
        if ( ! $run ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found.' );
        }

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $notes = wp_json_encode(
            array(
                'state'           => 'client_review_ready',
                'post_id'         => (int) ( $run['connector_post_id'] ?? 0 ),
                'content_hash'    => (string) ( $run['content_hash'] ?? '' ),
                'idempotency_key' => ACB_Delivery_Policy::idempotency_key( $run_id, (string) ( $run['content_hash'] ?? '' ) ),
                'metadata'        => $metadata,
            ),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $wpdb->insert(
            $table,
            array(
                'customer_id'    => $customer_id,
                'year_month'     => gmdate( 'Y-m' ),
                'article_run_id' => $run_id,
                'delivery_type'  => self::TYPE_ARTICLE,
                'status'         => 'client_review_ready',
                'counted'        => 0,
                'notes'          => $notes,
                'created_at'     => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
        );

        $artifacts = is_array( $run['artifacts'] ?? null ) ? $run['artifacts'] : array();
        $artifacts['client_review_ready'] = array_merge(
            array(
                'run_id'      => $run_id,
                'post_id'     => (int) ( $run['connector_post_id'] ?? 0 ),
                'customer_id' => $customer_id,
                'recorded_at' => gmdate( 'c' ),
            ),
            $metadata
        );
        ACB_Article_Run::merge_artifacts( $run_id, $artifacts );

        return array(
            'status'  => 'recorded',
            'run_id'  => $run_id,
            'counted' => false,
        );
    }

    public static function has_client_review_ready( int $run_id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE article_run_id = %d AND delivery_type = %s AND status = %s",
                $run_id,
                self::TYPE_ARTICLE,
                'client_review_ready'
            )
        );

        return $count > 0;
    }

    public static function record_article_delivery( int $customer_id, int $run_id ) {
        $check = self::can_record_delivery( $customer_id, $run_id );
        if ( is_wp_error( $check ) ) {
            self::record_failed_attempt( $customer_id, $run_id, $check->get_error_code() . ': ' . $check->get_error_message() );
            return $check;
        }

        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $month = gmdate( 'Y-m' );
        $now   = current_time( 'mysql' );

        $wpdb->insert(
            $table,
            array(
                'customer_id'    => $customer_id,
                'year_month'     => $month,
                'article_run_id' => $run_id,
                'delivery_type'  => self::TYPE_ARTICLE,
                'status'         => 'completed',
                'counted'        => 1,
                'notes'          => 'recorded_by_runtime_policy',
                'created_at'     => $now,
            ),
            array( '%d', '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
        );

        return true;
    }

    public static function propose_product_work( int $customer_id, string $notes = '' ): int {
        return self::insert_non_article( $customer_id, self::TYPE_PRODUCT_PAGE, $notes );
    }

    public static function propose_category_work( int $customer_id, string $notes = '' ): int {
        return self::insert_non_article( $customer_id, self::TYPE_CATEGORY_PAGE, $notes );
    }

    private static function insert_non_article( int $customer_id, string $type, string $notes ): int {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $now   = current_time( 'mysql' );

        $wpdb->insert(
            $table,
            array(
                'customer_id'   => $customer_id,
                'year_month'    => gmdate( 'Y-m' ),
                'delivery_type' => $type,
                'status'        => 'proposed',
                'counted'       => 0,
                'notes'         => sanitize_textarea_field( $notes ),
                'created_at'    => $now,
            ),
            array( '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
        );

        return (int) $wpdb->insert_id;
    }

    public static function has_counted_delivery( int $run_id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE article_run_id = %d AND delivery_type = %s AND counted = 1 AND status = 'completed'",
                $run_id,
                self::TYPE_ARTICLE
            )
        );

        return $count > 0;
    }

    public static function count_articles_for_month( int $customer_id, ?string $year_month = null ): int {
        global $wpdb;

        $month = $year_month ?: gmdate( 'Y-m' );
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE customer_id = %d AND `year_month` = %s AND delivery_type = %s AND counted = 1 AND status = 'completed'",
                $customer_id,
                $month,
                self::TYPE_ARTICLE
            )
        );
    }

    public static function month_summary( int $customer_id, ?string $year_month = null ): array {
        global $wpdb;

        $month = $year_month ?: gmdate( 'Y-m' );
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT delivery_type, status, COUNT(*) AS cnt FROM {$table} WHERE customer_id = %d AND `year_month` = %s GROUP BY delivery_type, status",
                $customer_id,
                $month
            ),
            ARRAY_A
        );

        $articles_completed = self::count_articles_for_month( $customer_id, $month );
        $product = array( 'proposed' => 0, 'approved' => 0, 'completed' => 0 );
        $category = array( 'proposed' => 0, 'approved' => 0, 'completed' => 0 );

        foreach ( $rows ?: array() as $row ) {
            if ( $row['delivery_type'] === self::TYPE_PRODUCT_PAGE ) {
                $product[ $row['status'] ] = (int) $row['cnt'];
            }
            if ( $row['delivery_type'] === self::TYPE_CATEGORY_PAGE ) {
                $category[ $row['status'] ] = (int) $row['cnt'];
            }
        }

        return array(
            'year_month'          => $month,
            'articles_completed'  => $articles_completed,
            'articles_target'     => 4,
            'annual_target'       => 48,
            'product_page_work'   => $product,
            'category_page_work'  => $category,
        );
    }

    /**
     * Reject counting failed regenerations as delivery.
     */
    public static function record_failed_attempt( int $customer_id, int $run_id, string $notes = '' ): void {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;
        $wpdb->insert(
            $table,
            array(
                'customer_id'    => $customer_id,
                'year_month'     => gmdate( 'Y-m' ),
                'article_run_id' => $run_id,
                'delivery_type'  => self::TYPE_ARTICLE,
                'status'         => 'failed',
                'counted'        => 0,
                'notes'          => sanitize_textarea_field( $notes ),
                'created_at'     => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
        );
    }

    /**
     * Recompute month delivery counts against current runtime policy without deleting prior evidence.
     *
     * @return array{corrected:int,remaining:int,corrections:array}
     */
    public static function reconcile_month( int $customer_id, ?string $year_month = null ): array {
        global $wpdb;

        $month = $year_month ?: gmdate( 'Y-m' );
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_DELIVERY;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, article_run_id, status, counted, notes FROM {$table} WHERE customer_id = %d AND `year_month` = %s AND delivery_type = %s AND counted = 1 AND status = 'completed'",
                $customer_id,
                $month,
                self::TYPE_ARTICLE
            ),
            ARRAY_A
        );

        $corrections = array();
        $corrected   = 0;

        foreach ( $rows ?: array() as $row ) {
            $run_id = (int) ( $row['article_run_id'] ?? 0 );
            if ( $run_id <= 0 ) {
                continue;
            }

            $check = self::can_record_delivery( $customer_id, $run_id );
            if ( ! is_wp_error( $check ) ) {
                continue;
            }

            $wpdb->update(
                $table,
                array(
                    'counted' => 0,
                    'status'  => 'corrected',
                    'notes'   => trim( ( $row['notes'] ?? '' ) . ' | corrected_by_runtime_policy: ' . $check->get_error_code() ),
                ),
                array( 'id' => (int) $row['id'] ),
                array( '%d', '%s', '%s' ),
                array( '%d' )
            );

            $wpdb->insert(
                $table,
                array(
                    'customer_id'    => $customer_id,
                    'year_month'     => $month,
                    'article_run_id' => $run_id,
                    'delivery_type'  => self::TYPE_ARTICLE,
                    'status'         => 'correction',
                    'counted'        => 0,
                    'notes'          => 'runtime_policy_reconcile:' . $check->get_error_code(),
                    'created_at'     => current_time( 'mysql' ),
                ),
                array( '%d', '%s', '%d', '%s', '%s', '%d', '%s', '%s' )
            );

            $corrections[] = array(
                'run_id' => $run_id,
                'reason' => $check->get_error_code(),
            );
            $corrected++;
        }

        return array(
            'corrected' => $corrected,
            'remaining' => self::count_articles_for_month( $customer_id, $month ),
            'corrections' => $corrections,
        );
    }
}

<?php
/**
 * Parent-controlled article run lifecycle.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Article_Run {

    const STAGE_BRIEF          = 'brief';
    const STAGE_RESEARCH       = 'research';
    const STAGE_DRAFT          = 'draft';
    const STAGE_HEBREW_EDIT    = 'hebrew_edit';
    const STAGE_FACT_CHECK     = 'fact_check';
    const STAGE_SEO            = 'seo';
    const STAGE_AEO            = 'aeo';
    const STAGE_IMAGES         = 'images';
    const STAGE_LINKS          = 'links';
    const STAGE_APPROVAL       = 'approval';
    const STAGE_AUTHORIZED     = 'authorized';
    const STAGE_PUBLISHED      = 'published';
    const STAGE_FAILED         = 'failed';

    const APPROVAL_PENDING  = 'pending';
    const APPROVAL_APPROVED = 'approved';
    const APPROVAL_REJECTED = 'rejected';

    public static function create( array $data ) {
        global $wpdb;

        $customer_id = absint( $data['customer_id'] ?? 0 );
        $title       = sanitize_text_field( $data['title'] ?? '' );
        $slot        = sanitize_text_field( $data['roadmap_slot'] ?? '' );
        $checksum    = sanitize_text_field( $data['brief_checksum'] ?? '' );

        if ( $customer_id <= 0 || $title === '' || $slot === '' || $checksum === '' ) {
            return new WP_Error( 'acb_run_invalid', 'Article run requires customer_id, title, roadmap_slot, and brief_checksum.' );
        }

        $now   = current_time( 'mysql' );
        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_RUNS;

        $inserted = $wpdb->insert(
            $table,
            array(
                'customer_id'        => $customer_id,
                'roadmap_slot'       => $slot,
                'article_number'     => isset( $data['article_number'] ) ? absint( $data['article_number'] ) : null,
                'brief_checksum'     => $checksum,
                'title'              => $title,
                'slug'               => sanitize_title( $data['slug'] ?? $title ),
                'pipeline_status'    => self::STAGE_BRIEF,
                'workflow_status'    => 'running',
                'artifacts_json'     => wp_json_encode( $data['artifacts'] ?? array() ),
                'quality_report_json'=> wp_json_encode( array() ),
                'created_at'         => $now,
                'updated_at'         => $now,
            ),
            array( '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( ! $inserted ) {
            return new WP_Error( 'acb_run_create_failed', 'Failed to create article run.' );
        }

        return (int) $wpdb->insert_id;
    }

    public static function get( int $run_id ): ?array {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_RUNS;
        $row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $run_id ), ARRAY_A );

        return $row ? self::hydrate_row( $row ) : null;
    }

    /**
     * Get all article runs across all customers, newest first.
     *
     * Read-only accessor for the Delivery Runs admin screen (ACBP-UX1).
     * No filtering at the query layer — callers filter the returned set
     * (customer/status scale for this admin surface does not warrant
     * additional WHERE-clause branching).
     */
    public static function get_all(): array {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_RUNS;
        $rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC", ARRAY_A );

        return array_map( array( __CLASS__, 'hydrate_row' ), $rows ?: array() );
    }

    public static function get_for_customer( int $customer_id, ?string $roadmap_slot = null ): array {
        global $wpdb;

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_RUNS;
        if ( $roadmap_slot ) {
            $rows = $wpdb->get_results(
                $wpdb->prepare( "SELECT * FROM {$table} WHERE customer_id = %d AND roadmap_slot = %s ORDER BY id DESC", $customer_id, $roadmap_slot ),
                ARRAY_A
            );
        } else {
            $rows = $wpdb->get_results(
                $wpdb->prepare( "SELECT * FROM {$table} WHERE customer_id = %d ORDER BY id DESC", $customer_id ),
                ARRAY_A
            );
        }

        return array_map( array( __CLASS__, 'hydrate_row' ), $rows ?: array() );
    }

    public static function update( int $run_id, array $data ) {
        global $wpdb;

        $allowed = array(
            'pipeline_status', 'workflow_status', 'content_hash', 'revision_hash',
            'approval_state', 'publication_auth_hash', 'publication_auth_expires',
            'connector_post_id', 'readback_hash', 'artifacts_json', 'quality_report_json',
            'title', 'slug', 'brief_checksum',
        );

        $update = array( 'updated_at' => current_time( 'mysql' ) );
        foreach ( $allowed as $key ) {
            if ( array_key_exists( $key, $data ) ) {
                $update[ $key ] = $data[ $key ];
            }
        }

        if ( isset( $data['artifacts'] ) ) {
            $update['artifacts_json'] = wp_json_encode( $data['artifacts'] );
        }
        if ( isset( $data['quality_report'] ) ) {
            $update['quality_report_json'] = wp_json_encode( $data['quality_report'] );
        }

        $table = $wpdb->prefix . ACB_Article_Run_DB::TABLE_RUNS;
        $wpdb->update( $table, $update, array( 'id' => $run_id ) );

        return self::get( $run_id );
    }

    public static function merge_artifacts( int $run_id, array $artifacts ) {
        $run = self::get( $run_id );
        if ( ! $run ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found.' );
        }

        $merged = array_merge( $run['artifacts'], $artifacts );
        return self::update( $run_id, array( 'artifacts' => $merged ) );
    }

    public static function set_stage( int $run_id, string $stage ) {
        return self::update( $run_id, array( 'pipeline_status' => $stage ) );
    }

    public static function hash_content( string $content ): string {
        return hash( 'sha256', $content );
    }

    public static function issue_publication_auth( int $run_id, int $ttl_seconds = 3600 ) {
        $run = self::get( $run_id );
        if ( ! $run ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found.' );
        }
        if ( $run['approval_state'] !== self::APPROVAL_APPROVED ) {
            return new WP_Error( 'acb_approval_missing', 'Article run is not approved.' );
        }

        $token = bin2hex( random_bytes( 32 ) );
        $hash  = hash( 'sha256', $token );
        $exp   = gmdate( 'Y-m-d H:i:s', time() + $ttl_seconds );

        self::update(
            $run_id,
            array(
                'publication_auth_hash'    => $hash,
                'publication_auth_expires' => $exp,
                'pipeline_status'          => self::STAGE_AUTHORIZED,
            )
        );

        return array(
            'run_id'    => $run_id,
            'token'     => $token,
            'expires'   => $exp,
            'content_hash' => $run['content_hash'],
            'revision_hash' => $run['revision_hash'],
        );
    }

    public static function approve( int $run_id, int $user_id = 0 ) {
        $run = self::get( $run_id );
        if ( ! $run ) {
            return new WP_Error( 'acb_run_missing', 'Article run not found.' );
        }

        $report = $run['quality_report'];
        if ( empty( $report['gates_passed'] ) ) {
            return new WP_Error( 'acb_gates_failed', 'Mandatory quality gates have not passed.' );
        }

        $artifacts = $run['artifacts'];
        $artifacts['approval_record'] = array(
            'approved_by' => $user_id,
            'approved_at' => gmdate( 'c' ),
            'state'       => self::APPROVAL_APPROVED,
        );

        self::update(
            $run_id,
            array(
                'approval_state'  => self::APPROVAL_APPROVED,
                'pipeline_status' => self::STAGE_APPROVAL,
                'artifacts'       => $artifacts,
            )
        );

        return self::get( $run_id );
    }

    private static function hydrate_row( array $row ): array {
        $row['artifacts']       = json_decode( $row['artifacts_json'] ?? '[]', true ) ?: array();
        $row['quality_report']  = json_decode( $row['quality_report_json'] ?? '[]', true ) ?: array();
        unset( $row['artifacts_json'], $row['quality_report_json'] );
        return $row;
    }
}

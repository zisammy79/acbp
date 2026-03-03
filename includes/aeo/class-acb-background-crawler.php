<?php
/**
 * Background crawler for AEO audits.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Background_Crawler {

    const CRON_HOOK     = 'acb_background_crawl';
    const BATCH_SIZE    = 10;
    const STATUS_OPTION = 'acb_crawl_status';

    /**
     * Singleton instance.
     *
     * @var ACB_Background_Crawler
     */
    protected static $_instance = null;

    /**
     * Get singleton instance.
     *
     * @return ACB_Background_Crawler
     */
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        add_action( self::CRON_HOOK, array( $this, 'process_batch' ) );
    }

    public function schedule_crawl(): void {
        if ( self::is_running() || wp_next_scheduled( self::CRON_HOOK ) ) {
            return;
        }

        $total = $this->count_eligible_posts();
        if ( $total <= 0 ) {
            update_option( self::STATUS_OPTION, array(
                'state'   => 'complete',
                'offset'  => 0,
                'total'   => 0,
                'started' => time(),
            ) );
            return;
        }

        update_option( self::STATUS_OPTION, array(
            'state'   => 'running',
            'offset'  => 0,
            'total'   => $total,
            'started' => time(),
        ) );

        wp_schedule_single_event( time() + 5, self::CRON_HOOK );
    }

    public function process_batch(): void {
        if ( ! ACB_Audit_Table::table_exists() ) {
            update_option( self::STATUS_OPTION, array(
                'state'   => 'failed',
                'offset'  => 0,
                'total'   => 0,
                'started' => time(),
            ) );
            acb_log( 'error', 'AEO audit table missing; crawl aborted.' );
            return;
        }

        $status = get_option( self::STATUS_OPTION, array() );
        $offset = (int) ( $status['offset'] ?? 0 );
        $total  = (int) ( $status['total'] ?? 0 );

        $terms = $this->get_targeted_keywords();

        try {
            $posts = get_posts( array(
                'post_type'      => array( 'post', 'page' ),
                'post_status'    => 'publish',
                'posts_per_page' => self::BATCH_SIZE,
                'offset'         => $offset,
                'meta_query'     => array(
                    'relation' => 'OR',
                    array( 'key' => ACB_Lifecycle::META_KEY, 'compare' => 'NOT EXISTS' ),
                    array(
                        'key'     => ACB_Lifecycle::META_KEY,
                        'value'   => ACB_Lifecycle::STAGE_IN_REVIEW,
                        'compare' => '!=',
                        'type'    => 'NUMERIC',
                    ),
                ),
            ) );

            $now = current_time( 'mysql' );

            foreach ( $posts as $post ) {
                try {
                    if ( ACB_Lifecycle::get_stage( $post->ID ) === null ) {
                        ACB_Lifecycle::init_stage( $post->ID, ACB_Lifecycle::STAGE_DISCOVERED );
                    }

                    $general_data = $this->compute_general_scores( $post, $now );
                    ACB_Audit_Table::upsert( $post->ID, '', $general_data );

                    foreach ( $terms as $keyword ) {
                        if ( stripos( $post->post_content, $keyword ) === false ) {
                            continue;
                        }
                        $kw = $this->compute_keyword_subscore( $post->post_content, $keyword );
                        $kw_data = array_merge(
                            $general_data,
                            array(
                                'keyword_in_headings' => (int) $kw['in_headings'],
                                'keyword_in_intro'    => (int) $kw['in_intro'],
                                'aeo_score'           => min( 100, (int) $general_data['aeo_score'] + (int) $kw['score'] ),
                            )
                        );
                        ACB_Audit_Table::upsert( $post->ID, $keyword, $kw_data );
                    }
                } catch ( Exception $e ) {
                    acb_log( 'error', 'Crawler post failed (ID ' . $post->ID . '): ' . $e->getMessage() );
                    continue;
                }
            }

            $new_offset = $offset + self::BATCH_SIZE;
            if ( $total > 0 && $new_offset < $total ) {
                $status['offset'] = $new_offset;
                update_option( self::STATUS_OPTION, $status );
                wp_schedule_single_event( time() + 5, self::CRON_HOOK );
            } else {
                $status['state']  = 'complete';
                $status['offset'] = $total;
                update_option( self::STATUS_OPTION, $status );
            }
        } catch ( Exception $e ) {
            $status['state'] = 'failed';
            $status['error'] = $e->getMessage();
            update_option( self::STATUS_OPTION, $status );
            acb_log( 'error', 'Crawler batch failed: ' . $e->getMessage() );
        }
    }

    public static function cancel_crawl(): void {
        wp_clear_scheduled_hook( self::CRON_HOOK );
        update_option( self::STATUS_OPTION, array(
            'state'   => 'cancelled',
            'offset'  => 0,
            'total'   => 0,
            'started' => time(),
        ) );
    }

    public static function get_status(): array {
        $status = get_option( self::STATUS_OPTION, array(
            'state'   => 'idle',
            'offset'  => 0,
            'total'   => 0,
            'started' => 0,
        ) );

        $total = (int) ( $status['total'] ?? 0 );
        $offset = (int) ( $status['offset'] ?? 0 );
        $status['pct'] = $total > 0 ? (int) floor( ( $offset / $total ) * 100 ) : ( $status['state'] === 'complete' ? 100 : 0 );

        return $status;
    }

    public static function is_running(): bool {
        $status = get_option( self::STATUS_OPTION, array() );
        return ( $status['state'] ?? '' ) === 'running';
    }

    public function run_now(): void {
        $this->process_batch();
    }

    private function count_eligible_posts(): int {
        $query = new WP_Query( array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'no_found_rows'  => false,
            'meta_query'     => array(
                'relation' => 'OR',
                array( 'key' => ACB_Lifecycle::META_KEY, 'compare' => 'NOT EXISTS' ),
                array(
                    'key'     => ACB_Lifecycle::META_KEY,
                    'value'   => ACB_Lifecycle::STAGE_IN_REVIEW,
                    'compare' => '!=',
                    'type'    => 'NUMERIC',
                ),
            ),
        ) );

        return (int) $query->found_posts;
    }

    private function get_targeted_keywords(): array {
        $raw = get_option( 'acb_settings', array() )['targeted_llm_keywords'] ?? '';
        $terms = array_values( array_unique( array_filter(
            array_map( 'trim', preg_split( '/[\n,]+/', strtolower( $raw ) ) )
        ) ) );

        return $terms;
    }

    private function compute_general_scores( WP_Post $post, string $timestamp ): array {
        $content = $post->post_content;
        $has_schema = (bool) get_post_meta( $post->ID, '_acb_schema_markup', true )
            || (bool) preg_match( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>/i', $content );

        return array(
            'aeo_score'           => ACB_Content_Gap_Analyzer::compute_page_score( $post ),
            'schema_present'      => $has_schema ? 1 : 0,
            'keyword_in_headings' => 0,
            'keyword_in_intro'    => 0,
            'ae_format_score'     => $this->compute_ae_format_score( $content ),
            'last_scanned'        => $timestamp,
            'raw_data'            => null,
        );
    }

    private function compute_keyword_subscore( string $content, string $keyword ): array {
        $kw_lower  = strtolower( $keyword );
        $h1h2_text = '';
        preg_match_all( '/<h[12][^>]*>(.*?)<\/h[12]>/is', $content, $hm );
        foreach ( $hm[1] as $ht ) {
            $h1h2_text .= ' ' . wp_strip_all_tags( $ht );
        }
        $words_100 = implode( ' ', array_slice(
            str_word_count( wp_strip_all_tags( $content ), 1 ),
            0,
            100
        ) );

        $in_headings = ( stripos( $h1h2_text, $kw_lower ) !== false );
        $in_intro = ( stripos( $words_100, $kw_lower ) !== false );

        return array(
            'score'       => ( $in_headings ? 5 : 0 ) + ( $in_intro ? 5 : 0 ),
            'in_headings' => $in_headings ? 1 : 0,
            'in_intro'    => $in_intro ? 1 : 0,
        );
    }

    private function compute_ae_format_score( string $content ): int {
        $paras = preg_split( '/<\/?p[^>]*>/i', $content );
        $short = 0;
        foreach ( $paras as $p ) {
            $wc = str_word_count( wp_strip_all_tags( $p ) );
            if ( $wc > 0 && $wc <= 60 ) {
                $short++;
            }
        }
        $score = ( $short >= 3 ) ? 2 : 0;

        $q_headings = 0;
        preg_match_all( '/<h[23][^>]*>(.*?)<\/h[23]>/is', $content, $qm );
        foreach ( $qm[1] as $ht ) {
            $text = trim( wp_strip_all_tags( $ht ) );
            if ( $text !== '' && substr( $text, -1 ) === '?' ) {
                $q_headings++;
            }
        }
        $score += ( $q_headings >= 2 ) ? 3 : ( ( $q_headings >= 1 ) ? 1 : 0 );

        return $score;
    }
}

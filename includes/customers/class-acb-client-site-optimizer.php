<?php
/**
 * Gated client-site optimization apply engine (dry-run default).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Client_Site_Optimizer {

    public const DEFAULT_GATES = array(
        'menu',
        'taxonomy',
        'redirects',
        'metadata',
        'internal_links',
        'content',
        'product_description',
        'schema_faq',
        'category_description',
    );

    /**
     * Plan or apply optimization actions.
     *
     * Options:
     * - dry_run (default true)
     * - apply (explicit true required for writes)
     * - allowed_gates (subset)
     * - before_state (array)
     *
     * @return array|WP_Error
     */
    public static function optimize( array $scan, array $recommendations, array $profile, array $options = array() ) {
        $dry_run = ! array_key_exists( 'dry_run', $options ) ? true : (bool) $options['dry_run'];
        $apply   = ! empty( $options['apply'] );
        if ( $apply ) {
            $dry_run = false;
        }

        $allowed_profile_gates = (array) ( $profile['allowed_apply_gates'] ?? self::DEFAULT_GATES );
        $allowed_gates         = (array) ( $options['allowed_gates'] ?? $allowed_profile_gates );
        $before_state          = (array) ( $options['before_state'] ?? array() );

        $actions = array();
        $seq     = 1;

        foreach ( $recommendations as $rec ) {
            $gate = (string) ( $rec['apply_gate'] ?? '' );
            $action = self::build_action( $rec, $profile, $scan, $seq );
            $seq++;

            if ( $gate !== '' && ! in_array( $gate, $allowed_gates, true ) ) {
                $action['status'] = 'blocked';
                $action['reason'] = 'Gate not permitted for this customer profile.';
            } elseif ( ! empty( $rec['safe_for_auto_apply'] ) === false && self::is_destructive_category( (string) $rec['category'] ) ) {
                $action['status'] = 'blocked';
                $action['reason'] = 'Destructive or high-touch action requires operator approval.';
            } elseif ( $dry_run ) {
                $action['status'] = 'proposed';
                $action['reason'] = 'Dry-run mode (default).';
            } elseif ( ! $apply ) {
                $action['status'] = 'skipped';
                $action['reason'] = 'Explicit --apply flag required.';
            } else {
                $action['status'] = 'blocked';
                $action['reason'] = 'Live apply scaffold only; use manual execution package or future connector write API.';
            }

            $actions[] = $action;
        }

        return array(
            'mode'          => $dry_run ? 'dry_run' : ( $apply ? 'apply_requested' : 'recommend_only' ),
            'dry_run'       => $dry_run,
            'apply_flag'    => $apply,
            'before_state'  => $before_state,
            'actions'       => $actions,
            'rollback'      => self::rollback_notes( $actions ),
            'partial'       => true,
            'scaffold_note' => 'Production apply requires authenticated WP/connector write path and operator approval.',
        );
    }

    private static function build_action( array $rec, array $profile, array $scan, int $seq ): array {
        $current = array();
        $proposed = array();

        if ( ( $rec['apply_gate'] ?? '' ) === 'menu' && ! empty( $profile['nav_targets'][0] ) ) {
            $target = $profile['nav_targets'][0];
            $current = array(
                'label' => (string) ( $target['current_label'] ?? '' ),
                'url'   => (string) ( $scan['raw']['menus'][0]['items'][ array_search( $target['current_label'], array_column( $scan['raw']['menus'][0]['items'] ?? array(), 'label' ), true ) ]['url'] ?? '' ),
            );
            $proposed = array(
                'label' => (string) ( $target['target_label'] ?? '' ),
                'url'   => (string) ( $target['target_url'] ?? '' ),
            );
        }

        if ( ( $rec['category'] ?? '' ) === 'orphaned_strategic_content' ) {
            $article = $profile['article_category'] ?? array();
            $proposed = array(
                'category_description_append' => sprintf(
                    'Featured guide: <a href="%s">%s</a>',
                    esc_url( (string) ( $rec['object_url'] ?? '' ) ),
                    esc_html( (string) ( $rec['evidence']['title'] ?? 'Guide' ) )
                ),
                'target_category_id' => (int) ( $article['id'] ?? 0 ),
            );
        }

        return array(
            'action_id'   => 'act-' . str_pad( (string) $seq, 3, '0', STR_PAD_LEFT ),
            'recommendation_id' => (string) ( $rec['id'] ?? '' ),
            'customer'    => (string) ( $profile['customer_key'] ?? '' ),
            'site'        => (string) ( $profile['site_url'] ?? '' ),
            'object_type' => (string) ( $rec['object_type'] ?? '' ),
            'object_id'   => (int) ( $rec['object_id'] ?? 0 ),
            'gate'        => (string) ( $rec['apply_gate'] ?? '' ),
            'current_value' => $current,
            'proposed_value'=> $proposed,
            'reason'      => (string) ( $rec['recommended_action'] ?? '' ),
            'risk'        => (string) ( $rec['risk_level'] ?? 'medium' ),
            'rollback'    => (string) ( $rec['rollback_note'] ?? '' ),
            'mechanism'   => self::mechanism_for_gate( (string) ( $rec['apply_gate'] ?? '' ) ),
            'status'      => 'proposed',
        );
    }

    private static function mechanism_for_gate( string $gate ): string {
        return match ( $gate ) {
            'menu' => 'WP Admin → Appearance → Menus OR Elementor → Header → Nav Menu widget; WP-CLI: wp menu item update',
            'taxonomy' => 'WP REST categories endpoint or wp term update',
            'metadata' => 'Yoast meta via wp post meta / REST',
            'internal_links', 'category_description' => 'Category description or page content update',
            'product_description' => 'WooCommerce product REST',
            'redirects' => 'Redirect plugin or server rule — manual only',
            default => 'Operator manual step',
        };
    }

    private static function is_destructive_category( string $category ): bool {
        return in_array( $category, array( 'content_deletion', 'menu_replacement_blind' ), true );
    }

    private static function rollback_notes( array $actions ): array {
        $notes = array();
        foreach ( $actions as $action ) {
            if ( ! empty( $action['rollback'] ) ) {
                $notes[] = $action['action_id'] . ': ' . $action['rollback'];
            }
        }
        return array_values( array_unique( $notes ) );
    }
}

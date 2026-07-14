<?php
/**
 * Section-budget plan resolution for customer articles.
 *
 * Customer-neutral: the actual campaign section plans are supplied by the
 * enabled customer module through the registry capability 'section_plan'
 * (ACB_Customer_Modules::provider_class()). This class only delegates and
 * offers the generic section() shape helper providers build on.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Customer_Article_Section_Plan {

    /**
     * Build section budget plan from research packet.
     *
     * @return array|WP_Error
     */
    public static function build( array $research_packet, array $effective_values, string $slot = 'M1.2' ): array|WP_Error {
        $provider = class_exists( 'ACB_Customer_Modules' )
            ? ACB_Customer_Modules::provider_class( 'section_plan' )
            : null;
        if ( $provider !== null && is_callable( array( $provider, 'build' ) ) ) {
            return $provider::build( $research_packet, $effective_values, $slot );
        }
        return new WP_Error(
            'acb_section_plan_unavailable',
            'No customer section-plan source is configured; install and enable the customer pack for this module.'
        );
    }

    /**
     * Canonical section entry shape (provider helper).
     */
    public static function section(
        string $heading,
        string $purpose,
        int $target_words,
        array $required_facts,
        array $internal_links,
        bool $generic_guidance = false
    ): array {
        return array(
            'heading'         => $heading,
            'purpose'         => $purpose,
            'target_words'    => $target_words,
            'required_facts'  => $required_facts,
            'internal_links'  => array_values( array_filter( $internal_links ) ),
            'generic_guidance'=> $generic_guidance,
            'unresolved_ok'   => $generic_guidance,
        );
    }
}

<?php
/**
 * Domain profiles for universal premium content generation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Content_Domain_Profile {

    public static function resolve( string $domain ): array {
        $domain = strtolower( trim( $domain ) );
        return match ( $domain ) {
            'coffee' => self::coffee(),
            'services' => self::services(),
            'it', 'it_security', 'security', 'cloud' => self::it_security(),
            default => self::generic( $domain ),
        };
    }

    private static function coffee(): array {
        return array(
            'code'             => 'coffee',
            'expertise_terms'  => array( 'ארומה', 'חומציות', 'גוף', 'סיומת', 'דרגת קלייה', 'שיטת חליטה', 'טריות', 'תערובת', 'תווים שוקולדיים', 'פירותיות', 'תווים פרחוניים', 'זמן מיצוי', 'יחס קפה-מים' ),
            'trust_signals'    => array( 'practical tasting guidance', 'freshness guidance', 'brewing comparison' ),
            'required_blocks'  => array( 'table', 'tip_box', 'faq', 'cta' ),
            'claim_risk'       => 'medium',
            'forbidden_claims' => array( 'unsupported health claims', 'invented origin details' ),
        );
    }

    private static function services(): array {
        return array(
            'code'             => 'services',
            'expertise_terms'  => array( 'process', 'timeline', 'deliverables', 'consultation', 'support', 'fit', 'scope' ),
            'trust_signals'    => array( 'clear process', 'who it fits', 'next step' ),
            'required_blocks'  => array( 'process_table', 'faq', 'cta' ),
            'claim_risk'       => 'medium',
            'forbidden_claims' => array( 'guaranteed outcomes', 'unsupported performance claims' ),
        );
    }

    private static function it_security(): array {
        return array(
            'code'             => 'it_security',
            'expertise_terms'  => array( 'risk', 'SLA', 'uptime', 'backup', 'MDR', 'SOC', 'endpoint security', 'compliance', 'recovery time', 'monitoring', 'support model' ),
            'trust_signals'    => array( 'operational detail', 'risk framing', 'process clarity' ),
            'required_blocks'  => array( 'comparison_table', 'faq', 'cta' ),
            'claim_risk'       => 'high',
            'forbidden_claims' => array( 'absolute security guarantees', 'invented certifications' ),
        );
    }

    private static function generic( string $domain ): array {
        return array(
            'code'             => $domain !== '' ? $domain : 'generic',
            'expertise_terms'  => array(),
            'trust_signals'    => array( 'practical guidance', 'clear next step' ),
            'required_blocks'  => array( 'faq', 'cta' ),
            'claim_risk'       => 'medium',
            'forbidden_claims' => array( 'unsupported claims' ),
        );
    }
}

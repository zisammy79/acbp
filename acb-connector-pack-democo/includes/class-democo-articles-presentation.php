<?php
/**
 * DemoCo minimal presentation stub (SYNTHETIC/validation pack).
 *
 * Deliberately trivial: exercises only the one registry extension point
 * the connector's Fresco pack exercises for presentation code (a
 * self-gated boot() that registers a filter only on its own site) without
 * replicating any of Fresco's real markup/CSS/business logic — this slice
 * validates registry generality, not a real presentation pipeline.
 *
 * @package ACB_Connector_Pack_Democo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Democo_Articles_Presentation {

    public static function boot(): void {
        if ( ! self::is_democo_site() ) {
            return;
        }
        add_filter( 'get_the_archive_title', array( __CLASS__, 'filter_archive_title' ), 20 );
    }

    private static function is_democo_site(): bool {
        $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        return $host === 'democo.example.invalid' || $host === 'www.democo.example.invalid';
    }

    public static function filter_archive_title( string $title ): string {
        return 'DemoCo Articles (synthetic)';
    }
}

ACB_Democo_Articles_Presentation::boot();

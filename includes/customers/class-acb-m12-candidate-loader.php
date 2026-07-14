<?php
/**
 * Load persisted M1.2 generation candidate from prior run evidence.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_M12_Candidate_Loader {

    const DEFAULT_ARTIFACT = 'scripts/evidence/m12_candidate_1070.json';

    /**
     * @return array|WP_Error
     */
    public static function load( ?string $artifact_path = null ) {
        $path = $artifact_path ?: getenv( 'ACB_M12_CANDIDATE_ARTIFACT' );
        if ( ! $path ) {
            $path = ACB_PLUGIN_DIR . self::DEFAULT_ARTIFACT;
        }

        if ( ! is_readable( $path ) ) {
            return new WP_Error( 'acb_m12_candidate_missing', 'M1.2 candidate artifact is not readable.', array( 'path' => $path ) );
        }

        $raw  = file_get_contents( $path );
        $data = json_decode( $raw, true );
        if ( ! is_array( $data ) ) {
            return new WP_Error( 'acb_m12_candidate_invalid', 'Candidate artifact JSON is invalid.' );
        }

        $generation = $data['result']['generation'] ?? $data['generation'] ?? null;
        if ( ! is_array( $generation ) || empty( $generation['html'] ) ) {
            return new WP_Error( 'acb_m12_candidate_invalid', 'Candidate artifact missing generation.html.' );
        }

        $html = self::normalize_html( (string) $generation['html'] );
        $word_count = ACB_Article_Pipeline_Config::count_words_html( $html );

        return array(
            'artifact_path'  => $path,
            'artifact_checksum' => hash( 'sha256', $raw ),
            'content_hash'   => hash( 'sha256', $html ),
            'stored_hash'    => (string) ( $generation['content_hash'] ?? '' ),
            'word_count'     => $word_count,
            'html'           => $html,
            'provider'       => (string) ( $generation['provider'] ?? '' ),
            'model'          => (string) ( $generation['model'] ?? '' ),
            'prompt_version' => (string) ( $generation['prompt_version'] ?? '' ),
            'section_plan'   => $generation['section_plan'] ?? array(),
            'model_resolution' => $generation['model_resolution'] ?? array(),
        );
    }

    public static function normalize_html( string $html ): string {
        $html = trim( $html );
        $html = preg_replace( '/```html\s*/i', '', $html );
        $html = preg_replace( '/```\s*/', '', $html );
        return trim( $html );
    }
}

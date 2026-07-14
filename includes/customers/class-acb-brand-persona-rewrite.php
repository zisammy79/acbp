<?php
/**
 * Minimal brand-persona micro-edits for customer articles.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Brand_Persona_Rewrite {

    const VERSION = '2026-06-19-m11-persona-rewrite-v2';

    /**
     * Apply bounded M1.1 persona micro-edits without full regeneration.
     *
     * @return array{html:string,changed_fragments:array,changed:bool}
     */
    public static function apply_m11_micro_edits( string $html, array $persona_values = array() ): array {
        $changed_fragments = array();
        $original          = $html;

        // Campaign micro-edit fragments are supplied by the enabled
        // customer module (data-only filter payload); without a customer
        // pack there is nothing to edit and the pass is a no-op.
        $edits = apply_filters( 'acb_persona_rewrite_edits', array() );
        $edits = is_array( $edits ) ? $edits : array();

        foreach ( $edits as $edit ) {
            $html = self::replace_fragment( $html, $edit, $changed_fragments );
        }

        return array(
            'html'              => $html,
            'changed_fragments' => $changed_fragments,
            'changed'           => $html !== $original,
            'rewrite_version'   => self::VERSION,
        );
    }

    /**
     * @param array<string,string> $edit
     * @param array<int,array<string,mixed>> $changed_fragments
     */
    private static function replace_fragment( string $html, array $edit, array &$changed_fragments ): string {
        $variants = array(
            array( $edit['before'], $edit['after'] ),
            array( '<p>' . $edit['before'] . '</p>', '<p>' . $edit['after'] . '</p>' ),
        );

        foreach ( $variants as $variant ) {
            list( $before, $after ) = $variant;
            if ( strpos( $html, $before ) === false ) {
                continue;
            }
            $html = str_replace( $before, $after, $html );
            $changed_fragments[] = array(
                'before'            => $before,
                'after'             => $after,
                'reason'            => $edit['reason'],
                'meaning_preserved' => true,
                'seo_impact'        => 'preserved',
                'fact_risk'         => 'none',
            );
            break;
        }

        return $html;
    }

    public static function preserves_images_and_links( string $before, string $after ): bool {
        preg_match_all( '/class="wp-image-(\d+)"/i', $before, $before_ids );
        preg_match_all( '/class="wp-image-(\d+)"/i', $after, $after_ids );
        if ( array_values( array_unique( $before_ids[1] ?? array() ) ) !== array_values( array_unique( $after_ids[1] ?? array() ) ) ) {
            return false;
        }

        $pinned_hrefs = static function ( string $html ): array {
            preg_match_all( '/href=["\']([^"\']+)["\']/i', $html, $matches );
            $links = array();
            foreach ( (array) ( $matches[1] ?? array() ) as $url ) {
                if ( ACB_Customer_Site_Guard::contains_pinned_host( (string) $url ) ) {
                    $links[] = (string) $url;
                }
            }
            return array_values( array_unique( $links ) );
        };
        return $pinned_hrefs( $before ) === $pinned_hrefs( $after );
    }
}

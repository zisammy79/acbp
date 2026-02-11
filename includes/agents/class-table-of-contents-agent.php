<?php
/**
 * Table of Contents Agent
 *
 * Scans generated article headings (from HTML or block structure) and creates a navigable TOC.
 * Adds anchor IDs to headings and builds a core/list block of anchor links.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Table_Of_Contents_Agent extends ACB_Base_Agent {

    protected $name = 'Table_Of_Contents_Agent';

    /**
     * Execute TOC generation
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated state with TOC
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting TOC generation' );

        // Check if we have structured content (JSON blocks)
        if ( ! empty( $state->article_structure ) && is_array( $state->article_structure ) ) {
            return $this->process_structured_content( $state );
        }

        // Fall back to HTML parsing
        if ( empty( $state->generated_article_html ) ) {
            $this->warning( 'No article content available, skipping TOC' );
            return $state;
        }

        return $this->process_html_content( $state );
    }

    /**
     * Process structured content (JSON blocks) for TOC
     *
     * @param ACB_Content_State $state Content state with article_structure
     * @return ACB_Content_State Updated state
     */
    private function process_structured_content( ACB_Content_State $state ): ACB_Content_State {
        $structure = $state->article_structure;
        $blocks = $structure['article'] ?? array();

        if ( empty( $blocks ) ) {
            return $state;
        }

        // Extract headings from block structure
        $headings = array();
        foreach ( $blocks as $index => $block ) {
            if ( ! is_array( $block ) ) {
                continue;
            }

            if ( ( $block['type'] ?? '' ) === 'heading' ) {
                $level = (int) ( $block['level'] ?? 2 );
                if ( $level >= 2 && $level <= 3 ) {
                    $text = $block['content'] ?? '';
                    $anchor = $this->generate_anchor( $text );

                    // Add anchor ID to the block
                    $blocks[ $index ]['anchor'] = $anchor;

                    $headings[] = array(
                        'level'  => $level,
                        'anchor' => $anchor,
                        'text'   => wp_strip_all_tags( $text ),
                    );
                }
            }
        }

        if ( count( $headings ) < 3 ) {
            $this->info( 'Not enough headings for TOC (found ' . count( $headings ) . ')' );
            return $state;
        }

        // Update structure with anchors
        $structure['article'] = $blocks;
        $state->article_structure = $structure;

        // Build TOC block
        $toc_block = array(
            'type'     => 'toc',
            'headings' => $headings,
        );

        // Find position after first paragraph and insert TOC
        $insert_position = $this->find_first_paragraph_position( $blocks );
        if ( $insert_position !== false ) {
            array_splice( $state->article_structure['article'], $insert_position + 1, 0, array( $toc_block ) );
        }

        // Also regenerate HTML with TOC and anchor IDs
        $html = $state->generated_article_html;
        $html = $this->add_heading_anchors( $html, $headings );
        $toc_html = $this->generate_toc_block( $headings );
        $state->generated_article_html = $this->insert_toc( $html, $toc_html );
        $state->toc_headings = $headings;

        $this->info( sprintf( 'TOC generated with %d entries from block structure', count( $headings ) ) );

        return $state;
    }

    /**
     * Process HTML content for TOC (legacy mode)
     *
     * @param ACB_Content_State $state Content state
     * @return ACB_Content_State Updated state
     */
    private function process_html_content( ACB_Content_State $state ): ACB_Content_State {
        $headings = $this->extract_headings( $state->generated_article_html );

        if ( count( $headings ) < 3 ) {
            $this->info( 'Not enough headings for TOC (found ' . count( $headings ) . ')' );
            return $state;
        }

        // Add anchor IDs to headings
        $html = $this->add_heading_anchors( $state->generated_article_html, $headings );

        // Generate and insert TOC
        $toc_block = $this->generate_toc_block( $headings );
        $state->generated_article_html = $this->insert_toc( $html, $toc_block );
        $state->toc_headings = $headings;

        $this->info( sprintf( 'TOC generated with %d entries', count( $headings ) ) );

        return $state;
    }

    /**
     * Find position of first paragraph block
     *
     * @param array $blocks Block array
     * @return int|false Position or false if not found
     */
    private function find_first_paragraph_position( array $blocks ) {
        foreach ( $blocks as $index => $block ) {
            if ( is_array( $block ) && ( $block['type'] ?? '' ) === 'paragraph' ) {
                return $index;
            }
        }
        return false;
    }

    /**
     * Extract H2 and H3 headings from HTML content
     *
     * @param string $html Article HTML
     * @return array Headings with text, level, and anchor
     */
    private function extract_headings( string $html ): array {
        $headings = array();
        $seen_texts = array();

        // Match Gutenberg heading blocks with level attribute
        if ( preg_match_all( '/<!-- wp:heading \{"level":([23])\} -->\s*<h\1[^>]*(?:id=["\']([^"\']*)["\'])?[^>]*>(.+?)<\/h\1>/is', $html, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $level = (int) $match[1];
                $existing_id = $match[2] ?? '';
                $text = wp_strip_all_tags( $match[3] );

                if ( isset( $seen_texts[ $text ] ) ) {
                    continue;
                }
                $seen_texts[ $text ] = true;

                $headings[] = array(
                    'level'  => $level,
                    'anchor' => $existing_id ?: $this->generate_anchor( $text ),
                    'text'   => $text,
                );
            }
        }

        // Also match standard HTML headings
        if ( preg_match_all( '/<h([23])[^>]*(?:id=["\']([^"\']*)["\'])?[^>]*>(.+?)<\/h\1>/is', $html, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $level = (int) $match[1];
                $existing_id = $match[2] ?? '';
                $text = wp_strip_all_tags( $match[3] );

                if ( isset( $seen_texts[ $text ] ) ) {
                    continue;
                }
                $seen_texts[ $text ] = true;

                $headings[] = array(
                    'level'  => $level,
                    'anchor' => $existing_id ?: $this->generate_anchor( $text ),
                    'text'   => $text,
                );
            }
        }

        return $headings;
    }

    /**
     * Generate URL-safe anchor from heading text
     *
     * @param string $text Heading text
     * @return string Anchor slug
     */
    private function generate_anchor( string $text ): string {
        $anchor = sanitize_title( $text );
        $anchor = preg_replace( '/[^a-z0-9-]/', '', $anchor );
        return $anchor ?: 'section-' . wp_rand( 1000, 9999 );
    }

    /**
     * Generate Gutenberg TOC block using core/list
     *
     * @param array $headings Extracted headings
     * @return string Gutenberg block HTML
     */
    private function generate_toc_block( array $headings ): string {
        // Build nested list structure for H2/H3 hierarchy
        $list_items = array();
        $current_h2_index = -1;

        foreach ( $headings as $heading ) {
            $link = sprintf(
                '<a href="#%s">%s</a>',
                esc_attr( $heading['anchor'] ),
                esc_html( $heading['text'] )
            );

            if ( $heading['level'] === 2 ) {
                $list_items[] = array(
                    'text'     => $link,
                    'children' => array(),
                );
                $current_h2_index = count( $list_items ) - 1;
            } elseif ( $heading['level'] === 3 && $current_h2_index >= 0 ) {
                // Nest H3 under current H2
                $list_items[ $current_h2_index ]['children'][] = $link;
            } else {
                // H3 without parent H2, add as top-level
                $list_items[] = array(
                    'text'     => $link,
                    'children' => array(),
                );
            }
        }

        // Build HTML for nested list
        $list_html = '';
        foreach ( $list_items as $item ) {
            $list_html .= '<li>' . $item['text'];
            if ( ! empty( $item['children'] ) ) {
                $list_html .= "\n<ul>\n";
                foreach ( $item['children'] as $child ) {
                    $list_html .= "<li>{$child}</li>\n";
                }
                $list_html .= "</ul>\n";
            }
            $list_html .= "</li>\n";
        }

        $block = <<<HTML
<!-- wp:group {"className":"acb-toc-container","style":{"border":{"width":"1px","color":"#e0e0e0"},"spacing":{"padding":{"top":"20px","right":"20px","bottom":"20px","left":"20px"}},"background":{"backgroundImage":{"url":""}}}} -->
<div class="wp-block-group acb-toc-container has-border-color" style="border-color:#e0e0e0;border-width:1px;padding-top:20px;padding-right:20px;padding-bottom:20px;padding-left:20px">
<!-- wp:heading {"level":4,"style":{"typography":{"fontWeight":"600"}}} -->
<h4 class="wp-block-heading" style="font-weight:600">📑 Table of Contents</h4>
<!-- /wp:heading -->

<!-- wp:list {"className":"acb-toc-list"} -->
<ul class="wp-block-list acb-toc-list">
{$list_html}</ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->

HTML;

        return $block;
    }

    /**
     * Insert TOC after first paragraph
     *
     * @param string $html Article HTML
     * @param string $toc  TOC block HTML
     * @return string Modified HTML with TOC
     */
    private function insert_toc( string $html, string $toc ): string {
        // Try to find end of first paragraph Gutenberg block
        if ( preg_match( '/<!-- \/wp:paragraph -->/i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
            $pos = $match[0][1] + strlen( $match[0][0] );
            return substr( $html, 0, $pos ) . "\n\n" . $toc . "\n" . substr( $html, $pos );
        }

        // Try to find end of first paragraph HTML tag
        if ( preg_match( '/<\/p>/i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
            $pos = $match[0][1] + strlen( $match[0][0] );
            return substr( $html, 0, $pos ) . "\n\n" . $toc . "\n" . substr( $html, $pos );
        }

        // Fallback: prepend TOC
        return $toc . "\n" . $html;
    }

    /**
     * Add anchor IDs to headings that don't have them
     *
     * @param string $html     Article HTML
     * @param array  $headings Headings with anchors
     * @return string HTML with anchor IDs added
     */
    public function add_heading_anchors( string $html, array $headings ): string {
        foreach ( $headings as $heading ) {
            $text = preg_quote( $heading['text'], '/' );
            $anchor = esc_attr( $heading['anchor'] );
            $level = $heading['level'];

            // Pattern to match heading without ID
            $pattern = '/(<h' . $level . ')([^>]*?)(?<!id=")>(' . $text . ')(<\/h' . $level . '>)/i';

            // Check if heading already has an ID
            if ( preg_match( '/<h' . $level . '[^>]*id=["\'][^"\']*["\'][^>]*>' . $text . '/i', $html ) ) {
                continue; // Already has ID
            }

            // Add ID to heading
            $replacement = '$1$2 id="' . $anchor . '">$3$4';
            $html = preg_replace( $pattern, $replacement, $html, 1 );
        }

        return $html;
    }
}

<?php
/**
 * WordPress Publisher Agent
 *
 * Publishes the generated content to WordPress.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_WordPress_Publisher_Agent
 *
 * Uses WordPress functions to:
 * - Download and sideload images to media library
 * - Replace image placeholders with actual image blocks
 * - Create the post as a draft
 *
 * No LLM calls - purely WordPress operations.
 */
class ACB_WordPress_Publisher_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'WordPress_Publisher_Agent';

    /**
     * Execute the publishing
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting WordPress publishing' );

        // Validate we have article content
        $this->validate_state( $state, array( 'generated_article_html', 'article_title' ) );

        // Optimize title and excerpt for LLM visibility if targeted keywords exist
        if ( ! empty( $state->targeted_llm_keywords ) ) {
            $state = $this->optimize_for_llm( $state );
        }

        // Process images if we have any
        if ( ! empty( $state->image_urls ) ) {
            $state = $this->process_images( $state );
        }

        // Check if we have structured content (JSON) - convert to Gutenberg blocks
        if ( ! empty( $state->article_structure ) && is_array( $state->article_structure ) ) {
            $this->info( 'Processing structured article content' );
            $content = $this->structure_to_gutenberg_blocks( $state->article_structure, $state );
        } else {
            // Legacy HTML content
            $content = $state->generated_article_html;
        }

        // Replace image placeholders in content
        $content = $this->replace_image_placeholders_in_content( $content, $state );

        // Apply RTL wrapper for Hebrew and other RTL languages
        $content = $this->apply_rtl_wrapper( $content, $state );

        // Auto-append FAQ if enabled
        $faq_items = null;
        if ( class_exists( 'ACB_AEO_FAQ' ) && ACB_AEO_FAQ::is_auto_append_enabled() ) {
            $faq_items = ACB_AEO_FAQ::get_default_faq_set();
            if ( ! empty( $faq_items ) ) {
                $content .= ACB_AEO_FAQ::render_faq_gutenberg_block( $faq_items );
                $this->log( 'info', 'Auto-appended FAQ section to generated content' );
            }
        }

        // Create the post
        $post_id = $this->create_post( $state, $content );

        if ( is_wp_error( $post_id ) ) {
            throw new Exception( 'Failed to create post: ' . $post_id->get_error_message() );
        }

        $state->published_post_id = $post_id;
        $state->published_post_url = get_permalink( $post_id );

        if ( ! empty( $state->critique_result ) ) {
            update_post_meta( $post_id, '_acb_critique_result', wp_json_encode( $state->critique_result ) );
            update_post_meta( $post_id, '_acb_critique_score', (int) ( $state->critique_result['score'] ?? 0 ) );
            update_post_meta( $post_id, '_acb_improvements_applied', $state->improvements_applied ? 1 : 0 );
        }

        // Set featured image if we have one
        if ( ! empty( $state->attachment_ids ) ) {
            $this->set_featured_image( $post_id, $state );
        }

        // Add LLM-optimized meta if targeted keywords exist
        if ( ! empty( $state->targeted_llm_keywords ) ) {
            $this->add_llm_meta( $post_id, $state );
        }

        // Save FAQ items to post meta if auto-appended
        if ( ! empty( $faq_items ) ) {
            update_post_meta( $post_id, '_acb_faq_items', $faq_items );
        }

        // Save structured content to post meta for reference
        if ( ! empty( $state->article_structure ) ) {
            update_post_meta( $post_id, '_acb_article_structure', $state->article_structure );
        }

        // Save quality gate results to post meta
        if ( isset( $state->quality_gate_result ) ) {
            update_post_meta( $post_id, '_acb_quality_score', $state->quality_gate_result['score_percent'] ?? 0 );
            update_post_meta( $post_id, '_acb_quality_passed', $state->quality_gate_passed ? 1 : 0 );
            if ( ! $state->quality_gate_passed && ! empty( $state->quality_gate_result['errors'] ) ) {
                update_post_meta( $post_id, '_acb_quality_errors', $state->quality_gate_result['errors'] );
            }
        }

        $this->info( sprintf(
            'Post created successfully: ID %d, URL: %s',
            $post_id,
            $state->published_post_url
        ) );

        $state->status = 'published';

        return $state;
    }

    /**
     * Convert structured article JSON to Gutenberg blocks
     *
     * @param array             $structure Article structure from JSON
     * @param ACB_Content_State $state     Content state
     * @return string Gutenberg block HTML
     */
    private function structure_to_gutenberg_blocks( array $structure, ACB_Content_State $state ): string {
        if ( empty( $structure['article'] ) || ! is_array( $structure['article'] ) ) {
            $this->warning( 'Invalid article structure, falling back to HTML' );
            return $state->generated_article_html ?? '';
        }

        $output = array();
        $is_rtl = $this->is_rtl_language( $state->content_language ?? 'English' );
        $dir_attr = $is_rtl ? ' dir="rtl"' : '';

        foreach ( $structure['article'] as $block ) {
            if ( ! is_array( $block ) ) {
                continue;
            }

            $type = $block['type'] ?? '';

            switch ( $type ) {
                case 'paragraph':
                    $content = wp_kses_post( $block['content'] ?? '' );
                    $output[] = "<!-- wp:paragraph -->\n<p{$dir_attr}>{$content}</p>\n<!-- /wp:paragraph -->";
                    break;

                case 'heading':
                    $level = (int) ( $block['level'] ?? 2 );
                    $level = max( 2, min( 4, $level ) );
                    $content = esc_html( $block['content'] ?? '' );
                    // Generate anchor ID for TOC linking
                    $anchor = sanitize_title( $content );
                    $output[] = "<!-- wp:heading {\"level\":{$level}} -->\n<h{$level}{$dir_attr} id=\"{$anchor}\">{$content}</h{$level}>\n<!-- /wp:heading -->";
                    break;

                case 'list':
                    $ordered = ! empty( $block['ordered'] );
                    $tag = $ordered ? 'ol' : 'ul';
                    $block_attr = $ordered ? ' {"ordered":true}' : '';
                    $items_html = '';
                    foreach ( $block['items'] ?? array() as $item ) {
                        $items_html .= "<li{$dir_attr}>" . wp_kses_post( $item ) . "</li>\n";
                    }
                    $output[] = "<!-- wp:list{$block_attr} -->\n<{$tag}>\n{$items_html}</{$tag}>\n<!-- /wp:list -->";
                    break;

                case 'quote':
                    $content = wp_kses_post( $block['content'] ?? '' );
                    $output[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><p{$dir_attr}>{$content}</p></blockquote>\n<!-- /wp:quote -->";
                    break;

                case 'callout':
                    $style = sanitize_html_class( $block['style'] ?? 'info' );
                    $content = wp_kses_post( $block['content'] ?? '' );
                    $labels = array(
                        'tldr'    => 'TL;DR',
                        'tip'     => 'Pro Tip',
                        'warning' => 'Warning',
                        'info'    => 'Key Takeaway',
                        'answer'  => 'Quick Answer',
                    );
                    $label = $labels[ $style ] ?? ucfirst( $style );
                    $output[] = "<!-- wp:group {\"className\":\"acb-callout acb-callout-{$style}\",\"layout\":{\"type\":\"constrained\"}} -->\n" .
                        "<div class=\"wp-block-group acb-callout acb-callout-{$style}\">\n" .
                        "<!-- wp:paragraph -->\n<p{$dir_attr}><strong>{$label}:</strong> {$content}</p>\n<!-- /wp:paragraph -->\n" .
                        "</div>\n<!-- /wp:group -->";
                    break;

                case 'image_placeholder':
                    $id = (int) ( $block['id'] ?? 1 );
                    $caption = esc_html( $block['caption'] ?? '' );
                    $output[] = "<!-- wp:image {\"className\":\"acb-image-placeholder\"} -->\n" .
                        "<figure class=\"wp-block-image acb-image-placeholder\">" .
                        "<img src=\"PLACEHOLDER_IMAGE_{$id}\" alt=\"{$caption}\"/>" .
                        "<figcaption>{$caption}</figcaption></figure>\n" .
                        "<!-- /wp:image -->";
                    break;

                case 'table':
                    // Handle table blocks if present
                    $headers = $block['headers'] ?? array();
                    $rows = $block['rows'] ?? array();
                    if ( ! empty( $headers ) || ! empty( $rows ) ) {
                        $table_html = "<figure class=\"wp-block-table\"><table><thead><tr>";
                        foreach ( $headers as $header ) {
                            $table_html .= "<th>" . esc_html( $header ) . "</th>";
                        }
                        $table_html .= "</tr></thead><tbody>";
                        foreach ( $rows as $row ) {
                            $table_html .= "<tr>";
                            foreach ( $row as $cell ) {
                                $table_html .= "<td>" . esc_html( $cell ) . "</td>";
                            }
                            $table_html .= "</tr>";
                        }
                        $table_html .= "</tbody></table></figure>";
                        $output[] = "<!-- wp:table -->\n{$table_html}\n<!-- /wp:table -->";
                    }
                    break;
            }
        }

        return implode( "\n\n", $output );
    }

    /**
     * Check if language is RTL
     *
     * @param string $language Language name
     * @return bool True if RTL
     */
    private function is_rtl_language( string $language ): bool {
        $rtl_languages = array( 'hebrew', 'arabic', 'persian', 'urdu', 'he_il', 'ar', 'fa', 'ur' );
        $language_lower = strtolower( $language );

        foreach ( $rtl_languages as $rtl ) {
            if ( strpos( $language_lower, $rtl ) !== false ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Replace image placeholders in content with actual uploaded images
     *
     * @param string            $content Content HTML
     * @param ACB_Content_State $state   Content state
     * @return string Updated content
     */
    private function replace_image_placeholders_in_content( string $content, ACB_Content_State $state ): string {
        if ( empty( $state->attachment_ids ) ) {
            // Remove placeholder image blocks entirely
            $content = preg_replace(
                '/<!-- wp:image[^>]*acb-image-placeholder[^>]*-->.*?<!-- \/wp:image -->/s',
                '',
                $content
            );
            return $content;
        }

        // Replace each placeholder with actual image
        foreach ( $state->attachment_ids as $attachment ) {
            $placeholder = $attachment['placeholder'] ?? '';
            if ( empty( $placeholder ) ) {
                continue;
            }

            $attachment_id = $attachment['id'];
            $url = $attachment['url'];
            $alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
            $attribution = $attachment['attribution'] ?? null;

            // Replace the placeholder in src
            $content = str_replace( $placeholder, $url, $content );

            // Remove the acb-image-placeholder class
            $content = str_replace( 'acb-image-placeholder', '', $content );

            // Add attribution as caption if this is a stock photo
            if ( ! empty( $attribution ) ) {
                $content = $this->add_attribution_to_image( $content, $url, $attribution );
            }
        }

        // Remove any remaining placeholder blocks that weren't replaced
        $content = preg_replace(
            '/<!-- wp:image[^>]*-->.*?PLACEHOLDER_IMAGE_\d+.*?<!-- \/wp:image -->/s',
            '',
            $content
        );

        return $content;
    }

    /**
     * Optimize title and excerpt for LLM visibility
     *
     * @param ACB_Content_State $state Content state
     * @return ACB_Content_State Updated state
     */
    private function optimize_for_llm( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Optimizing title and excerpt for LLM visibility' );

        $llm_keywords = $state->targeted_llm_keywords;
        $primary_keyword = ! empty( $llm_keywords ) ? $llm_keywords[0] : '';

        // Check if title already contains a targeted keyword
        $title_has_keyword = false;
        foreach ( array_slice( $llm_keywords, 0, 3 ) as $keyword ) {
            if ( stripos( $state->article_title, $keyword ) !== false ) {
                $title_has_keyword = true;
                break;
            }
        }

        // If title doesn't contain any targeted keyword, consider enhancing it
        // Only do this if the keyword naturally fits and doesn't make the title awkward
        if ( ! $title_has_keyword && ! empty( $primary_keyword ) ) {
            $optimized_title = $this->enhance_title_with_keyword( $state->article_title, $primary_keyword );
            if ( $optimized_title !== $state->article_title ) {
                $this->debug( sprintf( 'Enhanced title: "%s" -> "%s"', $state->article_title, $optimized_title ) );
                $state->article_title = $optimized_title;
            }
        }

        // Optimize excerpt to be LLM-friendly (clear, direct, contains key terms)
        $state->article_excerpt = $this->optimize_excerpt_for_llm( $state );

        return $state;
    }

    /**
     * Enhance title with targeted keyword if it fits naturally
     *
     * @param string $title   Original title
     * @param string $keyword Keyword to incorporate
     * @return string Enhanced or original title
     */
    private function enhance_title_with_keyword( string $title, string $keyword ): string {
        // Don't modify if keyword is too long or would make title too long
        if ( strlen( $keyword ) > 30 || strlen( $title ) + strlen( $keyword ) > 70 ) {
            return $title;
        }

        // Check if we can naturally append a location or qualifier
        // For keywords like "it services for businesses in tel aviv"
        $keyword_lower = strtolower( $keyword );

        // Extract location from keyword if present (e.g., "in tel aviv", "in new york")
        if ( preg_match( '/\b(in|for|at)\s+([a-z\s]+)$/i', $keyword, $matches ) ) {
            $location_phrase = $matches[0];
            $title_lower = strtolower( $title );

            // Only add if title doesn't already have a location phrase
            if (
                stripos( $title_lower, ' in ' ) === false &&
                stripos( $title_lower, ' for ' ) === false &&
                strlen( $title . ' ' . ucwords( $location_phrase ) ) <= 70
            ) {
                return $title . ' ' . ucwords( $location_phrase );
            }
        }

        return $title;
    }

    /**
     * Optimize excerpt for LLM understanding and summarization
     *
     * @param ACB_Content_State $state Content state
     * @return string Optimized excerpt
     */
    private function optimize_excerpt_for_llm( ACB_Content_State $state ): string {
        $excerpt = $state->article_excerpt;
        $llm_keywords = $state->targeted_llm_keywords;

        // If excerpt is too short or doesn't contain key terms, regenerate
        if ( strlen( $excerpt ) < 100 || empty( $excerpt ) ) {
            $excerpt = $this->generate_llm_excerpt( $state );
        } else {
            // Check if excerpt contains at least one targeted keyword
            $has_keyword = false;
            foreach ( array_slice( $llm_keywords, 0, 3 ) as $keyword ) {
                if ( stripos( $excerpt, $keyword ) !== false ) {
                    $has_keyword = true;
                    break;
                }
            }

            // If no keywords found, try to regenerate with better keyword placement
            if ( ! $has_keyword ) {
                $new_excerpt = $this->generate_llm_excerpt( $state );
                if ( ! empty( $new_excerpt ) ) {
                    $excerpt = $new_excerpt;
                }
            }
        }

        return $excerpt;
    }

    /**
     * Generate an LLM-optimized excerpt from article content
     *
     * @param ACB_Content_State $state Content state
     * @return string Generated excerpt
     */
    private function generate_llm_excerpt( ACB_Content_State $state ): string {
        $content = $state->generated_article_html;
        $llm_keywords = $state->targeted_llm_keywords;

        // Strip HTML and Gutenberg comments
        $text = wp_strip_all_tags( $content );
        $text = preg_replace( '/<!--.*?-->/', '', $text );
        $text = preg_replace( '/\s+/', ' ', $text );
        $text = trim( $text );

        // Try to find a sentence that contains a targeted keyword
        $sentences = preg_split( '/(?<=[.!?])\s+/', $text );
        $keyword_sentence = '';

        foreach ( $sentences as $sentence ) {
            foreach ( array_slice( $llm_keywords, 0, 5 ) as $keyword ) {
                if ( stripos( $sentence, $keyword ) !== false && strlen( $sentence ) >= 50 ) {
                    $keyword_sentence = $sentence;
                    break 2;
                }
            }
        }

        // Build excerpt: prefer keyword-containing sentence, fall back to first sentences
        if ( ! empty( $keyword_sentence ) && strlen( $keyword_sentence ) <= 160 ) {
            return trim( $keyword_sentence );
        }

        // Fall back to first 155 characters with intelligent truncation
        if ( strlen( $text ) > 155 ) {
            $excerpt = substr( $text, 0, 155 );
            $last_space = strrpos( $excerpt, ' ' );
            if ( $last_space !== false && $last_space > 100 ) {
                $excerpt = substr( $excerpt, 0, $last_space );
            }
            $excerpt .= '...';
        } else {
            $excerpt = $text;
        }

        return $excerpt;
    }

    /**
     * Add LLM-optimized meta data to the post
     *
     * @param int               $post_id Post ID
     * @param ACB_Content_State $state   Content state
     */
    private function add_llm_meta( int $post_id, ACB_Content_State $state ) {
        // Store targeted LLM keywords in post meta for reference
        update_post_meta( $post_id, '_acb_targeted_llm_keywords', $state->targeted_llm_keywords );

        // Store content brief in post meta for reference (if generated)
        if ( ! empty( $state->content_brief ) ) {
            update_post_meta( $post_id, '_acb_content_brief', $state->content_brief );
        }

        // Store competitor analysis in post meta for reference (if generated)
        if ( ! empty( $state->competitor_analysis ) ) {
            update_post_meta( $post_id, '_acb_competitor_analysis', $state->competitor_analysis );
        }

        // Generate an LLM-focused meta description
        $llm_meta_description = $this->generate_llm_meta_description( $state );
        if ( ! empty( $llm_meta_description ) ) {
            update_post_meta( $post_id, '_acb_llm_meta_description', $llm_meta_description );

            // Also set as Yoast/RankMath meta description if those plugins are active
            update_post_meta( $post_id, '_yoast_wpseo_metadesc', $llm_meta_description );
            update_post_meta( $post_id, 'rank_math_description', $llm_meta_description );
        }

        // Add focus keyword for SEO plugins
        $primary_keyword = ! empty( $state->targeted_llm_keywords ) ? $state->targeted_llm_keywords[0] : '';
        if ( ! empty( $primary_keyword ) ) {
            update_post_meta( $post_id, '_yoast_wpseo_focuskw', $primary_keyword );
            update_post_meta( $post_id, 'rank_math_focus_keyword', $primary_keyword );
        }

        $this->debug( 'Added LLM-optimized meta data to post' );
    }

    /**
     * Generate an LLM-focused meta description
     *
     * @param ACB_Content_State $state Content state
     * @return string Meta description
     */
    private function generate_llm_meta_description( ACB_Content_State $state ): string {
        $excerpt = $state->article_excerpt;
        $llm_keywords = $state->targeted_llm_keywords;
        $topic = $state->chosen_topic;

        // Build a description that:
        // 1. Contains primary keyword(s)
        // 2. Is direct and informative (good for LLM extraction)
        // 3. Stays under 155-160 characters

        $primary_keyword = ! empty( $llm_keywords ) ? $llm_keywords[0] : '';

        // If excerpt already contains the keyword and is good length, use it
        if (
            ! empty( $primary_keyword ) &&
            stripos( $excerpt, $primary_keyword ) !== false &&
            strlen( $excerpt ) >= 100 &&
            strlen( $excerpt ) <= 160
        ) {
            return $excerpt;
        }

        // Otherwise, craft a more direct description
        // Format: "Learn about [keyword] - [topic summary]. [Value proposition]."
        $description = '';

        if ( ! empty( $primary_keyword ) ) {
            // Clean topic for description
            $clean_topic = preg_replace( '/^(how to|guide to|the ultimate|complete guide to)\s*/i', '', $topic );

            // Build concise, direct description
            $description = sprintf(
                'Discover %s. This guide covers %s with practical insights and actionable advice.',
                $primary_keyword,
                strtolower( $clean_topic )
            );

            // Truncate if too long
            if ( strlen( $description ) > 160 ) {
                $description = sprintf( 'Learn about %s. Expert guide with practical tips and insights.', $primary_keyword );
            }

            if ( strlen( $description ) > 160 ) {
                $description = substr( $description, 0, 157 ) . '...';
            }
        }

        return ! empty( $description ) ? $description : $excerpt;
    }

    /**
     * Process and upload images
     *
     * @param ACB_Content_State $state Content state
     * @return ACB_Content_State Updated state with attachment IDs
     */
    private function process_images( ACB_Content_State $state ): ACB_Content_State {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $state->attachment_ids = array();

        foreach ( $state->image_urls as $index => $image_data ) {
            $this->info( sprintf( 'Processing image %d/%d', $index + 1, count( $state->image_urls ) ) );

            try {
                $attachment_id = $this->sideload_image( $image_data, $state );

                if ( $attachment_id ) {
                    $state->attachment_ids[] = array(
                        'id'           => $attachment_id,
                        'url'          => wp_get_attachment_url( $attachment_id ),
                        'placeholder'  => $image_data['placeholder'],
                        'section_type' => $image_data['section_type'] ?? 'body',
                        'attribution'  => $image_data['attribution'] ?? null,
                        'source'       => $image_data['source'] ?? 'generated',
                    );

                    // Store attribution in post meta if present
                    if ( ! empty( $image_data['attribution'] ) ) {
                        update_post_meta( $attachment_id, '_acb_image_attribution', $image_data['attribution'] );
                        update_post_meta( $attachment_id, '_acb_image_source', $image_data['source'] ?? 'stock' );
                    }

                    $this->debug( sprintf( 'Image uploaded: attachment ID %d (source: %s)', $attachment_id, $image_data['source'] ?? 'unknown' ) );
                }

            } catch ( Exception $e ) {
                $this->error( sprintf( 'Image upload failed: %s', $e->getMessage() ) );
                $state->add_warning( $this->name, sprintf( 'Failed to upload image %d: %s', $index + 1, $e->getMessage() ) );
            }
        }

        // Set first image as featured image ID
        if ( ! empty( $state->attachment_ids ) ) {
            $state->featured_image_id = $state->attachment_ids[0]['id'];
        }

        return $state;
    }

    /**
     * Sideload an image to the media library
     *
     * @param array             $image_data Image data with 'url' and 'prompt'
     * @param ACB_Content_State $state      Content state
     * @return int|null Attachment ID or null on failure
     */
    private function sideload_image( array $image_data, ACB_Content_State $state ) {
        $url = $image_data['url'];

        // Check if it's already a local file (from Stability AI)
        if ( ! empty( $image_data['filepath'] ) && file_exists( $image_data['filepath'] ) ) {
            return $this->attach_local_image( $image_data['filepath'], $image_data, $state );
        }

        // Download the image
        $tmp_file = download_url( $url, 60 );

        if ( is_wp_error( $tmp_file ) ) {
            throw new Exception( 'Download failed: ' . $tmp_file->get_error_message() );
        }

        // Prepare file array for sideloading
        $file_array = array(
            'name'     => $this->generate_image_filename( $state->article_title, $image_data ),
            'tmp_name' => $tmp_file,
        );

        // Sideload the image
        $attachment_id = media_handle_sideload( $file_array, 0, $this->generate_image_description( $image_data ) );

        if ( is_wp_error( $attachment_id ) ) {
            @unlink( $tmp_file );
            throw new Exception( 'Sideload failed: ' . $attachment_id->get_error_message() );
        }

        // Update attachment metadata
        $this->update_attachment_metadata( $attachment_id, $image_data );

        return $attachment_id;
    }

    /**
     * Attach a local image file to media library
     *
     * @param string            $filepath   Local file path
     * @param array             $image_data Image data
     * @param ACB_Content_State $state      Content state
     * @return int|null Attachment ID
     */
    private function attach_local_image( string $filepath, array $image_data, ACB_Content_State $state ) {
        $upload_dir = wp_upload_dir();
        $filename = $this->generate_image_filename( $state->article_title, $image_data );
        $new_path = $upload_dir['path'] . '/' . $filename;

        // Move file to uploads directory
        if ( ! rename( $filepath, $new_path ) ) {
            // Try copy instead
            if ( ! copy( $filepath, $new_path ) ) {
                throw new Exception( 'Failed to move image to uploads directory' );
            }
            unlink( $filepath );
        }

        // Get file type
        $filetype = wp_check_filetype( $filename );

        // Create attachment
        $attachment = array(
            'post_mime_type' => $filetype['type'],
            'post_title'     => $this->generate_image_description( $image_data ),
            'post_content'   => '',
            'post_status'    => 'inherit',
        );

        $attachment_id = wp_insert_attachment( $attachment, $new_path );

        if ( is_wp_error( $attachment_id ) ) {
            throw new Exception( 'Failed to create attachment: ' . $attachment_id->get_error_message() );
        }

        // Generate metadata
        $metadata = wp_generate_attachment_metadata( $attachment_id, $new_path );
        wp_update_attachment_metadata( $attachment_id, $metadata );

        // Update additional metadata
        $this->update_attachment_metadata( $attachment_id, $image_data );

        return $attachment_id;
    }

    /**
     * Generate a filename for the image
     *
     * @param string $title      Article title
     * @param array  $image_data Image data
     * @return string
     */
    private function generate_image_filename( string $title, array $image_data ) {
        // Create slug from title
        $slug = sanitize_title( $title );
        $slug = substr( $slug, 0, 50 );

        // Add unique identifier
        $unique = substr( md5( $image_data['prompt'] . time() ), 0, 8 );

        return sprintf( 'acb-%s-%s.png', $slug, $unique );
    }

    /**
     * Generate image description/alt text
     *
     * @param array  $image_data    Image data.
     * @param string $article_title Optional article title for context.
     * @return string
     */
    private function generate_image_description( array $image_data, string $article_title = '' ) {
        $prompt = $image_data['revised_prompt'] ?? $image_data['prompt'] ?? '';

        // Truncate and clean
        $description = substr( $prompt, 0, 200 );

        // Remove style instructions that don't help with accessibility
        $description = preg_replace( '/\b(photorealistic|illustration|minimalist|style|aesthetic|high.?quality|detailed|professional)\b/i', '', $description );
        $description = preg_replace( '/\s+/', ' ', $description );
        $description = trim( $description );

        // If we have article title and description is generic, add context
        if ( ! empty( $article_title ) && ( empty( $description ) || strlen( $description ) < 30 ) ) {
            $description = sprintf(
                '%s - %s',
                $description ?: 'Illustration',
                substr( $article_title, 0, 100 )
            );
        }

        return $description ?: 'Article illustration';
    }

    /**
     * Update attachment metadata
     *
     * @param int   $attachment_id Attachment ID
     * @param array $image_data    Image data
     */
    private function update_attachment_metadata( int $attachment_id, array $image_data ) {
        // Set alt text
        update_post_meta( $attachment_id, '_wp_attachment_image_alt', $this->generate_image_description( $image_data ) );

        // Store original prompt for reference
        update_post_meta( $attachment_id, '_acb_image_prompt', $image_data['prompt'] ?? '' );
        update_post_meta( $attachment_id, '_acb_generated', true );
    }

    /**
     * Replace image placeholders in content with actual image blocks
     *
     * @param ACB_Content_State $state Content state
     * @return string Updated content
     */
    private function replace_image_placeholders( ACB_Content_State $state ) {
        $content = $state->generated_article_html;

        if ( empty( $state->attachment_ids ) ) {
            // Remove placeholder image blocks entirely
            $content = preg_replace(
                '/<!-- wp:image[^>]*acb-image-placeholder[^>]*-->.*?<!-- \/wp:image -->/s',
                '',
                $content
            );
            return $content;
        }

        // Check if content has image placeholders
        $has_placeholders = preg_match( '/PLACEHOLDER_IMAGE_\d+/', $content );

        if ( $has_placeholders ) {
            // Replace existing placeholders with actual images
            foreach ( $state->attachment_ids as $attachment ) {
                $placeholder = $attachment['placeholder'];
                $attachment_id = $attachment['id'];
                $url = $attachment['url'];
                $alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
                $attribution = $attachment['attribution'] ?? null;

                // Replace the placeholder in src
                $content = str_replace( $placeholder, $url, $content );

                // Also remove the acb-image-placeholder class
                $content = str_replace( 'acb-image-placeholder', '', $content );

                // Add attribution as caption if this is a stock photo
                if ( ! empty( $attribution ) ) {
                    $content = $this->add_attribution_to_image( $content, $url, $attribution );
                }
            }
        } else {
            // No placeholders found - intelligently insert images at logical breakpoints
            $this->info( 'No image placeholders found, inserting images at logical breakpoints' );
            $content = $this->insert_images_at_breakpoints( $content, $state->attachment_ids );
        }

        // Remove any remaining placeholder blocks that weren't replaced
        $content = preg_replace(
            '/<!-- wp:image[^>]*-->.*?PLACEHOLDER_IMAGE_\d+.*?<!-- \/wp:image -->/s',
            '',
            $content
        );

        return $content;
    }

    /**
     * Insert images at logical breakpoints in the article
     *
     * @param string $content        Article HTML content
     * @param array  $attachment_ids Array of attachment data
     * @return string Updated content with images inserted
     */
    private function insert_images_at_breakpoints( string $content, array $attachment_ids ) {
        if ( empty( $attachment_ids ) ) {
            return $content;
        }

        // Find all H2 heading positions
        $h2_positions = array();
        preg_match_all( '/<!-- wp:heading \{"level":2\} -->/s', $content, $matches, PREG_OFFSET_CAPTURE );

        foreach ( $matches[0] as $match ) {
            $h2_positions[] = $match[1];
        }

        // Strategy: Place images based on section type metadata or distribute evenly
        $images_to_place = $attachment_ids;
        $inserted_offsets = array();

        // Sort images by section type for optimal placement
        $intro_images = array();
        $body_images = array();
        $conclusion_images = array();
        $other_images = array();

        foreach ( $images_to_place as $attachment ) {
            $section_type = $attachment['section_type'] ?? 'body';
            switch ( $section_type ) {
                case 'introduction':
                    $intro_images[] = $attachment;
                    break;
                case 'conclusion':
                    $conclusion_images[] = $attachment;
                    break;
                case 'body':
                    $body_images[] = $attachment;
                    break;
                default:
                    $other_images[] = $attachment;
                    break;
            }
        }

        // Build insertion plan
        $insertions = array();

        // 1. Place introduction image after first section (after first H2 or after intro paragraphs)
        if ( ! empty( $intro_images ) ) {
            $intro_image = array_shift( $intro_images );
            if ( ! empty( $h2_positions ) ) {
                // Find end of first H2 section content
                $insert_pos = $this->find_section_end( $content, $h2_positions[0] );
            } else {
                // No H2s, insert after first few paragraphs
                $insert_pos = $this->find_nth_paragraph_end( $content, 2 );
            }
            if ( $insert_pos ) {
                $insertions[ $insert_pos ] = $intro_image;
            }
        }

        // 2. Place body image(s) in the middle sections
        if ( ! empty( $body_images ) ) {
            $body_image = array_shift( $body_images );
            $middle_section = (int) floor( count( $h2_positions ) / 2 );
            if ( isset( $h2_positions[ $middle_section ] ) ) {
                $insert_pos = $this->find_section_end( $content, $h2_positions[ $middle_section ] );
                if ( $insert_pos && ! isset( $insertions[ $insert_pos ] ) ) {
                    $insertions[ $insert_pos ] = $body_image;
                }
            }
        }

        // 3. Place conclusion image before conclusion section
        if ( ! empty( $conclusion_images ) ) {
            $conclusion_image = array_shift( $conclusion_images );
            // Find the last H2 (likely conclusion)
            if ( count( $h2_positions ) >= 2 ) {
                $last_h2_pos = end( $h2_positions );
                // Insert just before the last H2
                $insert_pos = $last_h2_pos;
                if ( ! isset( $insertions[ $insert_pos ] ) ) {
                    $insertions[ $insert_pos ] = $conclusion_image;
                }
            }
        }

        // 4. Place any remaining images evenly
        $remaining = array_merge( $intro_images, $body_images, $conclusion_images, $other_images );
        foreach ( $remaining as $attachment ) {
            // Find a position that doesn't already have an image nearby
            foreach ( $h2_positions as $pos ) {
                $section_end = $this->find_section_end( $content, $pos );
                if ( $section_end && ! isset( $insertions[ $section_end ] ) ) {
                    $insertions[ $section_end ] = $attachment;
                    break;
                }
            }
        }

        // Sort insertions by position (descending) to maintain correct offsets when inserting
        krsort( $insertions );

        // Perform insertions
        foreach ( $insertions as $position => $attachment ) {
            $image_block = $this->create_image_block(
                $attachment['id'],
                $attachment['url'],
                get_post_meta( $attachment['id'], '_wp_attachment_image_alt', true ),
                $attachment['attribution'] ?? null
            );

            $content = substr_replace( $content, "\n\n" . $image_block . "\n\n", $position, 0 );
        }

        return $content;
    }

    /**
     * Find the end position of a section (before next H2 or end of content)
     *
     * @param string $content     Full content
     * @param int    $section_start Position of section's H2
     * @return int|null Position to insert image
     */
    private function find_section_end( string $content, int $section_start ) {
        // Find next H2 after this one
        $next_h2_pattern = '/<!-- wp:heading \{"level":2\} -->/s';
        $remaining_content = substr( $content, $section_start + 50 ); // Skip past current H2

        if ( preg_match( $next_h2_pattern, $remaining_content, $match, PREG_OFFSET_CAPTURE ) ) {
            // Insert before the next H2
            return $section_start + 50 + $match[0][1];
        }

        // No next H2, find a good position before the end
        // Look for the last paragraph block before any conclusion-like content
        $end_patterns = array( '/<!-- wp:heading.*?[Cc]onclusion/s', '/<!-- wp:heading.*?[Ss]ummary/s' );

        foreach ( $end_patterns as $pattern ) {
            if ( preg_match( $pattern, $remaining_content, $match, PREG_OFFSET_CAPTURE ) ) {
                return $section_start + 50 + $match[0][1];
            }
        }

        return null;
    }

    /**
     * Find position after nth paragraph
     *
     * @param string $content Full content
     * @param int    $n       Number of paragraphs to skip
     * @return int|null Position after nth paragraph
     */
    private function find_nth_paragraph_end( string $content, int $n ) {
        $pattern = '/<!-- \/wp:paragraph -->/s';
        preg_match_all( $pattern, $content, $matches, PREG_OFFSET_CAPTURE );

        if ( isset( $matches[0][ $n - 1 ] ) ) {
            return $matches[0][ $n - 1 ][1] + strlen( $matches[0][ $n - 1 ][0] );
        }

        return null;
    }

    /**
     * Add attribution text to image caption
     *
     * @param string $content     Article content
     * @param string $image_url   Image URL to find
     * @param string $attribution Attribution HTML
     * @return string Updated content
     */
    private function add_attribution_to_image( string $content, string $image_url, string $attribution ) {
        // Find the image block containing this URL and update its caption
        $pattern = '/(<!-- wp:image[^>]*-->.*?<figure[^>]*>.*?<img[^>]*src="' . preg_quote( $image_url, '/' ) . '"[^>]*\/>)(<figcaption>([^<]*)<\/figcaption>)?(<\/figure>.*?<!-- \/wp:image -->)/s';

        $content = preg_replace_callback( $pattern, function( $matches ) use ( $attribution ) {
            $before_caption = $matches[1];
            $existing_caption = isset( $matches[3] ) ? $matches[3] : '';
            $after_figure = $matches[4];

            // Build new caption with attribution
            $new_caption = $existing_caption;
            if ( ! empty( $new_caption ) ) {
                $new_caption .= ' | ';
            }
            $new_caption .= $attribution;

            return $before_caption . '<figcaption>' . $new_caption . '</figcaption>' . $after_figure;
        }, $content );

        return $content;
    }

    /**
     * Create a proper Gutenberg image block
     *
     * @param int         $attachment_id Attachment ID
     * @param string      $url           Image URL
     * @param string      $alt           Alt text
     * @param string|null $attribution   Optional attribution HTML for stock photos
     * @return string Gutenberg block HTML
     */
    private function create_image_block( int $attachment_id, string $url, string $alt, string $attribution = null ) {
        $caption_html = '';
        if ( ! empty( $attribution ) ) {
            $caption_html = sprintf( '<figcaption class="wp-element-caption">%s</figcaption>', $attribution );
        }

        // Use optimized image size (large is good balance of quality/performance)
        $optimized_url = wp_get_attachment_image_url( $attachment_id, 'large' );
        if ( ! $optimized_url ) {
            $optimized_url = $url; // Fallback to original
        }

        // Get image dimensions for proper sizing hints
        $image_meta = wp_get_attachment_metadata( $attachment_id );
        $width = '';
        $height = '';
        if ( ! empty( $image_meta['sizes']['large'] ) ) {
            $width = sprintf( ' width="%d"', $image_meta['sizes']['large']['width'] );
            $height = sprintf( ' height="%d"', $image_meta['sizes']['large']['height'] );
        } elseif ( ! empty( $image_meta['width'] ) ) {
            $width = sprintf( ' width="%d"', $image_meta['width'] );
            $height = sprintf( ' height="%d"', $image_meta['height'] );
        }

        // Build image tag with performance attributes
        return sprintf(
            '<!-- wp:image {"id":%d,"sizeSlug":"large","linkDestination":"none"} -->' . "\n" .
            '<figure class="wp-block-image size-large"><img src="%s" alt="%s" class="wp-image-%d" loading="lazy" decoding="async"%s%s/>%s</figure>' . "\n" .
            '<!-- /wp:image -->',
            $attachment_id,
            esc_url( $optimized_url ),
            esc_attr( $alt ),
            $attachment_id,
            $width,
            $height,
            $caption_html
        );
    }

    /**
     * Apply RTL wrapper for right-to-left languages
     *
     * @param string            $content Article content
     * @param ACB_Content_State $state   Content state
     * @return string Content with RTL wrapper if applicable
     */
    private function apply_rtl_wrapper( string $content, ACB_Content_State $state ): string {
        $content_language = strtolower( $state->content_language ?? 'english' );

        // List of RTL languages
        $rtl_languages = array( 'hebrew', 'arabic', 'persian', 'urdu', 'he_il', 'ar', 'fa', 'ur' );

        $is_rtl = false;
        foreach ( $rtl_languages as $rtl_lang ) {
            if ( strpos( $content_language, $rtl_lang ) !== false ) {
                $is_rtl = true;
                break;
            }
        }

        if ( $is_rtl ) {
            $this->info( 'Applying RTL wrapper for ' . $state->content_language );

            // Wrap the entire content in an RTL container
            // Using a Gutenberg group block for proper WordPress integration
            $content = '<!-- wp:group {"layout":{"type":"constrained"}} -->' . "\n" .
                       '<div class="wp-block-group" dir="rtl" lang="he">' . "\n" .
                       $content . "\n" .
                       '</div>' . "\n" .
                       '<!-- /wp:group -->';
        }

        return $content;
    }

    /**
     * Create the WordPress post
     *
     * @param ACB_Content_State $state   Content state
     * @param string            $content Processed content
     * @return int|WP_Error Post ID or error
     */
    private function create_post( ACB_Content_State $state, string $content ) {
        $post_data = array(
            'post_title'   => $state->article_title,
            'post_content' => $content,
            'post_excerpt' => $state->article_excerpt,
            'post_status'  => 'draft',
            'post_type'    => $this->options['post_type'] ?? 'post',
            'post_author'  => $this->get_author_id(),
            'meta_input'   => array(
                '_acb_generated'       => true,
                '_acb_source_post_id'  => $state->source_post_id,
                '_acb_generation_time' => current_time( 'mysql' ),
                '_acb_generated_at'    => current_time( 'mysql' ),
                '_acb_generated_by'    => 'acb',
                '_acb_token_usage'     => wp_json_encode( $state->token_usage ),
            ),
        );

        $post_id = wp_insert_post( $post_data, true );
        if ( ! is_wp_error( $post_id ) && $post_id > 0 ) {
            ACB_Lifecycle::init_stage( $post_id, ACB_Lifecycle::STAGE_IN_REVIEW );
        }
        return $post_id;
    }

    /**
     * Get the author ID for generated posts
     *
     * @return int
     */
    private function get_author_id() {
        // Use the first administrator as the author
        $admins = get_users( array(
            'role'   => 'administrator',
            'number' => 1,
        ) );

        if ( ! empty( $admins ) ) {
            return $admins[0]->ID;
        }

        // Fallback to current user or default
        return get_current_user_id() ?: 1;
    }

    /**
     * Set the featured image for the post
     *
     * @param int               $post_id Post ID
     * @param ACB_Content_State $state   Content state
     */
    private function set_featured_image( int $post_id, ACB_Content_State $state ) {
        if ( ! empty( $state->featured_image_id ) ) {
            set_post_thumbnail( $post_id, $state->featured_image_id );
            $this->debug( sprintf( 'Set featured image: attachment %d', $state->featured_image_id ) );
        }
    }
}

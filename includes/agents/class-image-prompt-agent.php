<?php
/**
 * Image Prompt Agent
 *
 * Generates image prompts based on article content and sections.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Image_Prompt_Agent
 *
 * Uses the Speed Model to generate descriptive image prompts based on article sections.
 * Generates prompts for introduction, key sub-topics, and conclusion.
 */
class ACB_Image_Prompt_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Image_Prompt_Agent';

    /**
     * Number of images to generate prompts for
     *
     * @var int
     */
    const TARGET_IMAGES = 3;

    /**
     * Execute the image prompt generation
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting image prompt generation' );

        // Validate we have article content
        $this->validate_state( $state, array( 'generated_article_html' ) );

        // Use Speed Model for this task
        $this->llm_client->use_model( 'speed' );

        // Parse article into sections for targeted image generation
        $sections = $this->parse_article_sections( $state->generated_article_html );

        // Generate section-based prompts (introduction, key section, conclusion)
        $state->image_prompts = $this->generate_section_based_prompts( $state, $sections );

        $this->info( sprintf( 'Generated %d image prompts for article sections', count( $state->image_prompts ) ) );

        $state->status = 'image_prompts_generated';

        return $state;
    }

    /**
     * Parse article into logical sections
     *
     * @param string $html Article HTML content
     * @return array Array of sections with type and content
     */
    private function parse_article_sections( string $html ) {
        $sections = array();

        // Extract content between Gutenberg blocks
        $content = $this->extract_article_text( $html );

        // Split by H2 headings to identify major sections
        $parts = preg_split( '/(?=<h2[^>]*>)/i', $html );

        if ( count( $parts ) <= 1 ) {
            // No H2 headings found, treat as single section
            return array(
                array(
                    'type'    => 'full',
                    'content' => $content,
                    'heading' => '',
                ),
            );
        }

        // First part is the introduction (before first H2)
        $intro_text = $this->extract_article_text( $parts[0] );
        if ( ! empty( trim( $intro_text ) ) ) {
            $sections[] = array(
                'type'    => 'introduction',
                'content' => $intro_text,
                'heading' => 'Introduction',
            );
        }

        // Process remaining sections (after H2 headings)
        for ( $i = 1; $i < count( $parts ); $i++ ) {
            $section_html = $parts[ $i ];

            // Extract heading text
            $heading = '';
            if ( preg_match( '/<h2[^>]*>([^<]+)<\/h2>/i', $section_html, $matches ) ) {
                $heading = trim( $matches[1] );
            }

            $section_text = $this->extract_article_text( $section_html );

            if ( ! empty( trim( $section_text ) ) ) {
                // Determine section type based on position and keywords
                $type = 'body';
                if ( $i === count( $parts ) - 1 ) {
                    // Last section might be conclusion
                    $lower_heading = strtolower( $heading );
                    if ( strpos( $lower_heading, 'conclusion' ) !== false ||
                         strpos( $lower_heading, 'summary' ) !== false ||
                         strpos( $lower_heading, 'final' ) !== false ||
                         strpos( $lower_heading, 'wrap' ) !== false ) {
                        $type = 'conclusion';
                    }
                }

                $sections[] = array(
                    'type'    => $type,
                    'content' => $section_text,
                    'heading' => $heading,
                );
            }
        }

        return $sections;
    }

    /**
     * Generate prompts based on article sections
     *
     * @param ACB_Content_State $state    Content state
     * @param array             $sections Parsed article sections
     * @return array Array of image prompts with metadata
     */
    private function generate_section_based_prompts( ACB_Content_State $state, array $sections ) {
        // Determine which sections to generate images for
        $target_sections = $this->select_target_sections( $sections );

        $system_prompt = $this->get_section_system_prompt( count( $target_sections ) );

        // Build detailed context about each target section
        $section_descriptions = array();
        foreach ( $target_sections as $index => $section ) {
            $section_descriptions[] = sprintf(
                "IMAGE %d - %s:\n%s",
                $index + 1,
                strtoupper( $section['type'] ) . ( $section['heading'] ? ' (' . $section['heading'] . ')' : '' ),
                $this->truncate_text( $section['content'], 800 )
            );
        }

        // Build unique context for this specific article to ensure distinct images
        $unique_context = array();
        $unique_context[] = sprintf( 'Article Title: %s', $state->article_title ?? 'Untitled' );

        // Include topic for Content Planner uniqueness
        if ( ! empty( $state->chosen_topic ) ) {
            $unique_context[] = sprintf( 'Topic Focus: %s', $state->chosen_topic );
        }

        // Include primary keywords for visual differentiation
        if ( ! empty( $state->seo_keywords ) ) {
            $keywords = array_slice( (array) $state->seo_keywords, 0, 3 );
            $unique_context[] = sprintf( 'Key Themes: %s', implode( ', ', $keywords ) );
        }

        // Add unique session identifier to prevent LLM from reusing cached patterns
        $unique_context[] = sprintf( 'Session ID: %s', substr( md5( uniqid( $state->article_title, true ) ), 0, 8 ) );

        $user_prompt = sprintf(
            "%s\n\n" .
            "**IMPORTANT: Generate all image prompts in ENGLISH regardless of the article's language.**\n" .
            "**CRITICAL: Create UNIQUE, SPECIFIC images that directly relate to THIS article's content. Do NOT reuse generic prompts.**\n\n" .
            "Generate image prompts for these specific sections:\n\n%s\n\n" .
            "Generate %d image prompts as a JSON array (in English):",
            implode( "\n", $unique_context ),
            implode( "\n\n---\n\n", $section_descriptions ),
            count( $target_sections )
        );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 800,
            'temperature' => 0.7,
        ) );

        $prompts = $this->parse_prompts( $response, count( $target_sections ) );

        // Attach section metadata to prompts for intelligent placement
        $result = array();
        foreach ( $prompts as $index => $prompt ) {
            $result[] = array(
                'prompt'       => $prompt,
                'section_type' => $target_sections[ $index ]['type'] ?? 'body',
                'section_heading' => $target_sections[ $index ]['heading'] ?? '',
                'position'     => $index + 1,
            );
        }

        return $result;
    }

    /**
     * Select which sections should have images
     *
     * @param array $sections All parsed sections
     * @return array Selected sections for image generation
     */
    private function select_target_sections( array $sections ) {
        $target = array();

        // Always try to get: introduction, one body section, conclusion
        $introduction = null;
        $body_sections = array();
        $conclusion = null;

        foreach ( $sections as $section ) {
            switch ( $section['type'] ) {
                case 'introduction':
                    $introduction = $section;
                    break;
                case 'conclusion':
                    $conclusion = $section;
                    break;
                case 'full':
                    // Single section article, use it for all
                    $introduction = $section;
                    $introduction['type'] = 'introduction';
                    break;
                default:
                    $body_sections[] = $section;
                    break;
            }
        }

        // Add introduction
        if ( $introduction ) {
            $target[] = $introduction;
        }

        // Add middle body section (pick the one with most content)
        if ( ! empty( $body_sections ) ) {
            usort( $body_sections, function( $a, $b ) {
                return strlen( $b['content'] ) - strlen( $a['content'] );
            } );
            // Pick the section in the middle position for visual balance
            $mid_index = (int) floor( count( $body_sections ) / 2 );
            $target[] = $body_sections[ $mid_index ];
        }

        // Add conclusion or last body section
        if ( $conclusion ) {
            $target[] = $conclusion;
        } elseif ( count( $body_sections ) > 1 ) {
            // Use last body section as pseudo-conclusion
            $last_body = end( $body_sections );
            $last_body['type'] = 'conclusion';
            $target[] = $last_body;
        }

        // Ensure we have at least TARGET_IMAGES sections
        while ( count( $target ) < self::TARGET_IMAGES && ! empty( $body_sections ) ) {
            $extra = array_shift( $body_sections );
            if ( ! in_array( $extra, $target, true ) ) {
                $target[] = $extra;
            }
        }

        // Limit to TARGET_IMAGES
        return array_slice( $target, 0, self::TARGET_IMAGES );
    }

    /**
     * Get system prompt for section-based image generation
     *
     * @param int $count Number of prompts to generate
     * @return string
     */
    private function get_section_system_prompt( int $count ) {
        return <<<PROMPT
You are an expert at creating image generation prompts for AI image generators like DALL-E, Stable Diffusion, and Gemini Imagen.

## CRITICAL LANGUAGE REQUIREMENT:
**You MUST write ALL image prompts in ENGLISH**, regardless of the language of the input article.
Image generation models perform best with English prompts. Even if the article is in Hebrew, Arabic, Japanese, or any other language, your output prompts must be in clear, descriptive English.

You will receive article sections (introduction, body, conclusion) and must create {$count} unique image prompts that:
1. Visually represent each section's specific content and theme
2. Work together as a cohesive visual narrative
3. Maintain consistent style across all images for visual harmony

## Prompt Guidelines:
- Be specific and descriptive (80-150 words each)
- Include visual style (photorealistic, illustration, minimalist, digital art, etc.)
- Specify composition, lighting, color palette, and mood
- Avoid text/words in images (AI struggles with text rendering)
- Focus on concepts that can be visually represented
- Consider the article's tone and target audience

## Section-Specific Guidance:
- INTRODUCTION: Establish the theme, broad/welcoming visuals, set the mood
- BODY: Illustrate specific concepts, more detailed and focused imagery
- CONCLUSION: Summarize visually, forward-looking or wrap-up imagery

## Output Format:
Return the prompts as a JSON array of strings in order:
["Introduction image prompt", "Body section image prompt", "Conclusion image prompt"]

## Example Prompts:
- Introduction: "Wide establishing shot of a modern coworking space bathed in warm morning light, diverse professionals collaborating at standing desks with large windows showing a city skyline, warm and inviting atmosphere, photorealistic style, soft focus on background elements"
- Body: "Close-up detailed view of hands typing on a sleek laptop with data visualizations floating holographically above the screen, blue and teal color scheme, modern tech aesthetic, clean minimalist background, digital illustration style"
- Conclusion: "Aerial view of interconnected pathways in a beautiful garden forming a network pattern, metaphor for growth and connection, golden hour lighting, peaceful and optimistic mood, photorealistic with slight dreamy quality"

## What to Avoid:
- Generic prompts that could apply to any article
- Prompts requiring text or specific words
- Overly complex scenes with too many elements
- Abstract concepts that are hard to visualize
- Inconsistent styles between prompts
- Non-English prompts (ALWAYS write in English)
PROMPT;
    }


    /**
     * Extract plain text from article HTML
     *
     * @param string $html Article HTML
     * @return string Plain text
     */
    private function extract_article_text( string $html ) {
        // Remove Gutenberg comments
        $text = preg_replace( '/<!--.*?-->/', '', $html );

        // Strip HTML tags
        $text = wp_strip_all_tags( $text );

        // Clean up whitespace
        $text = preg_replace( '/\s+/', ' ', $text );

        return trim( $text );
    }

    /**
     * Parse image prompts from LLM response
     *
     * @param string $response Raw LLM response
     * @param int    $expected Expected number of prompts
     * @return array Array of prompt strings
     */
    private function parse_prompts( string $response, int $expected ) {
        // Try to parse as JSON array
        $prompts = $this->parse_list( $response );

        if ( ! empty( $prompts ) ) {
            // Filter out any short/invalid prompts
            $prompts = array_filter( $prompts, function( $p ) {
                return strlen( trim( $p ) ) >= 20;
            } );

            // Re-index array
            $prompts = array_values( $prompts );

            // Limit to expected count
            return array_slice( $prompts, 0, $expected );
        }

        // Fallback: try to extract prompts from text
        $this->warning( 'Failed to parse prompts as JSON, using fallback' );
        return $this->fallback_parse_prompts( $response, $expected );
    }

    /**
     * Fallback prompt parsing
     *
     * @param string $response Raw response
     * @param int    $expected Expected count
     * @return array
     */
    private function fallback_parse_prompts( string $response, int $expected ) {
        $prompts = array();

        // Try to find quoted strings (longer for detailed prompts)
        if ( preg_match_all( '/"([^"]{20,500})"/', $response, $matches ) ) {
            $prompts = $matches[1];
        }

        // If still empty, split by numbered items or "IMAGE X" markers
        if ( empty( $prompts ) ) {
            $parts = preg_split( '/(?:IMAGE\s*\d+[:\-]?|\d+[\.\)]\s*)/i', $response );
            foreach ( $parts as $part ) {
                $part = trim( $part );
                if ( strlen( $part ) >= 20 ) {
                    $prompts[] = $part;
                }
            }
        }

        // If still empty, use the whole response as one prompt
        if ( empty( $prompts ) && strlen( trim( $response ) ) >= 20 ) {
            $prompts[] = trim( $response );
        }

        return array_slice( $prompts, 0, $expected );
    }
}

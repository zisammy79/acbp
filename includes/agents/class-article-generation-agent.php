<?php
/**
 * Article Generation Agent
 *
 * Generates full article content using the Power Model.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Article_Generation_Agent
 *
 * Uses the Power Model to generate high-quality article content in Gutenberg format.
 */
class ACB_Article_Generation_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Article_Generation_Agent';

    /**
     * Execute the article generation
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting article generation' );

        // Validate we have a chosen topic
        $this->validate_state( $state, array( 'chosen_topic' ) );

        // Get content language from state (propagated from orchestrator)
        $content_language = $state->content_language ?? 'English';

        $this->info( sprintf( 'Generating content in: %s', $content_language ) );

        // Use Power Model for high-quality content
        $this->llm_client->use_model( 'power' );

        // Check if structured JSON output is enabled
        $use_structured = $this->options['enable_structured_content'] ?? true;

        if ( $use_structured ) {
            // Generate article as structured JSON
            $article_json = $this->generate_structured_article( $state );
            $state->article_structure = $article_json;

            // Extract title from structure
            $state->article_title = $article_json['title'] ?? $this->extract_title( '', $state->chosen_topic );

            // Convert structure to Gutenberg HTML for compatibility
            $state->generated_article_html = $this->structure_to_gutenberg( $article_json );
        } else {
            // Legacy: Generate as HTML directly
            $article = $this->generate_article( $state );
            $state->article_title = $this->extract_title( $article, $state->chosen_topic );
            $state->generated_article_html = $this->extract_content( $article );
        }

        $state->article_excerpt = $this->generate_excerpt( $state->generated_article_html );

        $this->info( sprintf(
            'Generated article: "%s" (%d words)',
            $state->article_title,
            str_word_count( wp_strip_all_tags( $state->generated_article_html ) )
        ) );

        $state->status = 'article_generated';

        return $state;
    }

    /**
     * Generate article as structured JSON
     *
     * @param ACB_Content_State $state Content state
     * @return array Article structure
     */
    private function generate_structured_article( ACB_Content_State $state ): array {
        $min_words = $this->options['min_word_count'] ?? 800;
        $max_words = $this->options['max_word_count'] ?? 1500;

        $system_prompt = $this->get_structured_system_prompt( $min_words, $max_words, $state );
        $user_prompt = $this->get_structured_user_prompt( $state );

        $max_tokens = (int) ( $max_words * 2.5 ); // More tokens for JSON overhead
        $max_tokens = max( 3000, min( 10000, $max_tokens ) );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => $max_tokens,
            'temperature' => 0.7,
        ) );

        // Parse JSON from response
        $json_match = preg_match( '/\{[\s\S]*\}/m', $response, $matches );
        if ( $json_match ) {
            $parsed = json_decode( $matches[0], true );
            if ( $parsed && isset( $parsed['article'] ) ) {
                return $parsed;
            }
        }

        // Fallback: try to parse the entire response as JSON
        $parsed = json_decode( $response, true );
        if ( $parsed && isset( $parsed['article'] ) ) {
            return $parsed;
        }

        // Last resort: convert HTML response to structure
        $this->warning( 'Could not parse structured JSON, falling back to HTML parsing' );
        return $this->html_to_structure( $response, $state->chosen_topic );
    }

    /**
     * Get system prompt for structured JSON output
     *
     * @param int               $min_words Minimum word count
     * @param int               $max_words Maximum word count
     * @param ACB_Content_State $state     Content state
     * @return string System prompt
     */
    private function get_structured_system_prompt( int $min_words, int $max_words, ACB_Content_State $state ): string {
        $content_language = $state->content_language ?? 'English';
        $is_non_english = strcasecmp( $content_language, 'English' ) !== 0;
        $is_rtl = in_array( strtolower( $content_language ), array( 'hebrew', 'arabic', 'persian', 'urdu' ), true );

        $language_note = '';
        if ( $is_non_english ) {
            $language_note = "\n\n**LANGUAGE**: Write ALL content natively in {$content_language}. Do not translate from English.";
        }

        $rtl_note = '';
        if ( $is_rtl ) {
            $rtl_note = "\n**RTL**: Content is right-to-left. Include `\"dir\": \"rtl\"` in text blocks.";
        }

        $voice_block = $this->get_voice_profile_block();

        return <<<PROMPT
You are an expert SEO content writer. Generate a structured article in JSON format.
{$language_note}{$rtl_note}
{$voice_block}

## Requirements:
- Length: {$min_words} to {$max_words} words total
- Include actionable insights and practical value
- Use engaging headings that convey value
- Include a TL;DR summary near the top (40-70 words)
- Use question-style headings where appropriate

## JSON Output Format:
Return a JSON object with this exact structure:

```json
{
  "title": "Article Title Here",
  "article": [
    { "type": "paragraph", "content": "Introduction paragraph text..." },
    { "type": "callout", "style": "tldr", "content": "TL;DR: Summary of key points..." },
    { "type": "image_placeholder", "id": 1, "caption": "Description for image" },
    { "type": "heading", "level": 2, "content": "First Section Heading" },
    { "type": "paragraph", "content": "Section content..." },
    { "type": "list", "ordered": false, "items": ["Item 1", "Item 2", "Item 3"] },
    { "type": "heading", "level": 3, "content": "Subsection Heading" },
    { "type": "paragraph", "content": "More content..." },
    { "type": "quote", "content": "Important quote or insight" },
    { "type": "callout", "style": "tip", "content": "Pro Tip: Helpful suggestion..." },
    { "type": "callout", "style": "warning", "content": "Warning: Important caution..." },
    { "type": "image_placeholder", "id": 2, "caption": "Mid-article image description" },
    { "type": "heading", "level": 2, "content": "Another Section" },
    { "type": "list", "ordered": true, "items": ["Step 1", "Step 2", "Step 3"] },
    { "type": "image_placeholder", "id": 3, "caption": "Final image description" },
    { "type": "heading", "level": 2, "content": "Conclusion" },
    { "type": "paragraph", "content": "Conclusion text..." },
    { "type": "list", "ordered": false, "items": ["Key takeaway 1", "Key takeaway 2"] }
  ]
}
```

## Block Types:
- `paragraph`: Regular text `{ "type": "paragraph", "content": "..." }`
- `heading`: Section headers `{ "type": "heading", "level": 2|3, "content": "..." }`
- `list`: Bullet/numbered lists `{ "type": "list", "ordered": true|false, "items": [...] }`
- `quote`: Blockquotes `{ "type": "quote", "content": "..." }`
- `callout`: Highlighted boxes `{ "type": "callout", "style": "tldr|tip|warning|info|answer", "content": "..." }`
- `image_placeholder`: Image slots `{ "type": "image_placeholder", "id": 1|2|3, "caption": "..." }`

## Structure Requirements:
1. Start with 2-3 intro paragraphs
2. Add TL;DR callout after intro
3. Include image_placeholder with id:1 after TL;DR
4. Use 3-5 H2 sections with H3 subsections as needed
5. Include at least 3 lists total (mix of ordered/unordered)
6. Include at least 2 callouts (tips, warnings, or key takeaways)
7. Include at least 1 quote
8. Place image_placeholder id:2 in middle, id:3 before conclusion
9. End with conclusion and key takeaways list

Return ONLY valid JSON. No markdown code blocks, no explanation text.
PROMPT;
    }

    /**
     * Get user prompt for structured JSON output
     *
     * @param ACB_Content_State $state Content state
     * @return string User prompt
     */
    private function get_structured_user_prompt( ACB_Content_State $state ): string {
        $content_language = $state->content_language ?? 'English';
        $is_non_english = strcasecmp( $content_language, 'English' ) !== 0;

        $prompt = sprintf( "Write a comprehensive article on: **%s**\n\n", $state->chosen_topic );

        if ( $is_non_english ) {
            $prompt .= "**IMPORTANT**: Write entirely in {$content_language}. Include title in {$content_language}.\n\n";
        }

        // Add targeted LLM keywords
        if ( ! empty( $state->targeted_llm_keywords ) ) {
            $prompt .= "## Priority Keywords (incorporate naturally):\n";
            $prompt .= implode( ', ', array_slice( $state->targeted_llm_keywords, 0, 10 ) );
            $prompt .= "\n\n";
        }

        // Add SEO keywords
        if ( ! empty( $state->seo_keywords ) ) {
            $prompt .= "## SEO Keywords:\n";
            $prompt .= implode( ', ', array_slice( $state->seo_keywords, 0, 15 ) );
            $prompt .= "\n\n";
        }

        // Add related questions
        if ( ! empty( $state->related_questions ) ) {
            $prompt .= "## Questions to Answer:\n";
            foreach ( array_slice( $state->related_questions, 0, 5 ) as $q ) {
                $prompt .= "- {$q}\n";
            }
            $prompt .= "\n";
        }

        // Add content brief if available
        if ( ! empty( $state->content_brief ) ) {
            $prompt .= $this->format_brief_for_prompt( $state->content_brief );
        }

        $prompt .= "Generate the article now as valid JSON:";

        return $prompt;
    }

    /**
     * Convert article structure to Gutenberg blocks
     *
     * @param array $structure Article structure
     * @return string Gutenberg HTML
     */
    private function structure_to_gutenberg( array $structure ): string {
        if ( empty( $structure['article'] ) || ! is_array( $structure['article'] ) ) {
            return '';
        }

        $output = array();
        $is_rtl = in_array( strtolower( $structure['language'] ?? 'english' ), array( 'hebrew', 'arabic', 'persian', 'urdu' ), true );
        $dir_attr = $is_rtl ? ' dir="rtl"' : '';

        foreach ( $structure['article'] as $block ) {
            $type = $block['type'] ?? '';

            switch ( $type ) {
                case 'paragraph':
                    $content = esc_html( $block['content'] ?? '' );
                    $output[] = "<!-- wp:paragraph -->\n<p{$dir_attr}>{$content}</p>\n<!-- /wp:paragraph -->";
                    break;

                case 'heading':
                    $level = (int) ( $block['level'] ?? 2 );
                    $level = max( 2, min( 4, $level ) );
                    $content = esc_html( $block['content'] ?? '' );
                    $output[] = "<!-- wp:heading {\"level\":{$level}} -->\n<h{$level}{$dir_attr}>{$content}</h{$level}>\n<!-- /wp:heading -->";
                    break;

                case 'list':
                    $ordered = ! empty( $block['ordered'] );
                    $tag = $ordered ? 'ol' : 'ul';
                    $attr = $ordered ? ' {"ordered":true}' : '';
                    $items_html = '';
                    foreach ( $block['items'] ?? array() as $item ) {
                        $items_html .= "<li{$dir_attr}>" . esc_html( $item ) . "</li>\n";
                    }
                    $output[] = "<!-- wp:list{$attr} -->\n<{$tag}>\n{$items_html}</{$tag}>\n<!-- /wp:list -->";
                    break;

                case 'quote':
                    $content = esc_html( $block['content'] ?? '' );
                    $output[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><p{$dir_attr}>{$content}</p></blockquote>\n<!-- /wp:quote -->";
                    break;

                case 'callout':
                    $style = sanitize_html_class( $block['style'] ?? 'info' );
                    $content = esc_html( $block['content'] ?? '' );
                    $label = ucfirst( $style );
                    if ( $style === 'tldr' ) {
                        $label = 'TL;DR';
                    } elseif ( $style === 'tip' ) {
                        $label = 'Pro Tip';
                    } elseif ( $style === 'answer' ) {
                        $label = 'Quick Answer';
                    }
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
            }
        }

        return implode( "\n\n", $output );
    }

    /**
     * Convert HTML content to structure (fallback)
     *
     * @param string $html  HTML content
     * @param string $topic Original topic for title
     * @return array Article structure
     */
    private function html_to_structure( string $html, string $topic ): array {
        $structure = array(
            'title'   => $this->extract_title( $html, $topic ),
            'article' => array(),
        );

        // Simple parsing - extract paragraphs and headings
        $content = $this->extract_content( $html );

        // Split by Gutenberg blocks or HTML tags
        if ( preg_match_all( '/<(h[23]|p)[^>]*>(.*?)<\/\1>/is', wp_strip_all_tags( $content ), $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $tag = strtolower( $match[1] );
                $text = trim( $match[2] );

                if ( $tag === 'h2' ) {
                    $structure['article'][] = array( 'type' => 'heading', 'level' => 2, 'content' => $text );
                } elseif ( $tag === 'h3' ) {
                    $structure['article'][] = array( 'type' => 'heading', 'level' => 3, 'content' => $text );
                } elseif ( $tag === 'p' && ! empty( $text ) ) {
                    $structure['article'][] = array( 'type' => 'paragraph', 'content' => $text );
                }
            }
        }

        // If no blocks parsed, create one paragraph with all content
        if ( empty( $structure['article'] ) ) {
            $structure['article'][] = array(
                'type'    => 'paragraph',
                'content' => wp_strip_all_tags( $content ),
            );
        }

        return $structure;
    }

    /**
     * Generate the article content
     *
     * @param ACB_Content_State $state Content state
     * @return string Raw article output
     */
    private function generate_article( ACB_Content_State $state ) {
        $min_words = $this->options['min_word_count'] ?? 800;
        $max_words = $this->options['max_word_count'] ?? 1500;

        $system_prompt = $this->get_system_prompt( $min_words, $max_words, $state );
        $user_prompt = $this->get_user_prompt( $state );

        // Calculate max tokens based on target word count
        // Rough estimate: 1 token ≈ 0.75 words, plus overhead for HTML
        $max_tokens = (int) ( $max_words * 2 );
        $max_tokens = max( 2000, min( 8000, $max_tokens ) );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => $max_tokens,
            'temperature' => 0.7,
        ) );

        return $response;
    }

    /**
     * Get the system prompt for article generation
     *
     * @param int               $min_words Minimum word count
     * @param int               $max_words Maximum word count
     * @param ACB_Content_State $state     Content state for LLM keyword context
     * @return string
     */
    private function get_system_prompt( int $min_words, int $max_words, ACB_Content_State $state = null ) {
        $has_llm_keywords = ! empty( $state ) && ! empty( $state->targeted_llm_keywords );
        $content_language = ! empty( $state ) ? ( $state->content_language ?? 'English' ) : 'English';
        $is_non_english = strcasecmp( $content_language, 'English' ) !== 0;
        $is_rtl_language = in_array( strtolower( $content_language ), array( 'hebrew', 'arabic', 'persian', 'urdu' ), true );

        // Get brand voice profile (if enabled)
        $voice_profile_block = $this->get_voice_profile_block();
        $has_custom_voice = ! empty( $voice_profile_block );

        // Build language-specific instructions (tone comes from voice profile if custom)
        $default_tone = $has_custom_voice ? '' : '- Write in a clear, professional tone';
        $language_instruction = $default_tone;
        if ( $is_non_english ) {
            $tone_line = $has_custom_voice ? '' : "- Write in a clear, professional tone appropriate for {$content_language} readers";
            $language_instruction = <<<LANG
- **CRITICAL LANGUAGE REQUIREMENT**: You MUST write the ENTIRE article natively in {$content_language}.
  - This includes the article title (output as the first line), all headings (H2, H3), all paragraphs, lists, call-outs, and any other text.
  - Do NOT write in English first and then translate. Think and write directly in {$content_language}.
  - Use natural {$content_language} expressions, idioms, and phrasing that native speakers would use.
  - Ensure the tone and style are appropriate for {$content_language}-speaking audiences.
{$tone_line}
LANG;
        }

        // Add RTL instruction for Hebrew and other RTL languages
        $rtl_instruction = '';
        if ( $is_rtl_language ) {
            $rtl_instruction = <<<RTL

## RIGHT-TO-LEFT (RTL) FORMATTING REQUIREMENT:
Since {$content_language} is a right-to-left language, you MUST add `dir="rtl"` attribute to ALL text-containing HTML elements:
- Add `dir="rtl"` to every `<p>` tag: `<p dir="rtl">טקסט בעברית</p>`
- Add `dir="rtl"` to every heading: `<h2 dir="rtl">כותרת</h2>`, `<h3 dir="rtl">כותרת משנית</h3>`
- Add `dir="rtl"` to list items: `<li dir="rtl">פריט</li>`
- Add `dir="rtl"` to blockquotes: `<blockquote dir="rtl"><p dir="rtl">ציטוט</p></blockquote>`
This ensures proper text alignment for {$content_language} readers.
RTL;
        }

        $base_prompt = <<<PROMPT
You are an expert SEO content writer. Generate an article with rich HTML formatting (blockquotes, call-outs, lists) that will look good within a standard WordPress theme.

## Requirements:
- Length: {$min_words} to {$max_words} words
{$language_instruction}
- Include actionable insights and practical value
- Structure with logical sections and flow
- Use engaging headings that convey value
- Use RICH visual formatting elements throughout
- **MUST include a TL;DR section** (40-70 words) near the top summarizing key points
- Use question-style headings where appropriate (e.g., "How Does X Work?" or "What Are the Benefits of Y?")
- Include step-by-step instructions or numbered lists for processes
{$rtl_instruction}
{$voice_profile_block}

## SEO Optimization Requirements:
- Naturally incorporate the provided SEO keywords throughout the article
- Use the primary keyword in the first paragraph and in at least one H2 heading
- Include long-tail keywords in subheadings where appropriate
- Answer the provided user questions within the article content (great for featured snippets)
- Use semantic variations of keywords to improve topical relevance
- Write for both human readers AND search engines (Google, Gemini, ChatGPT)
- Structure content to be easily scannable with clear sections

## Featured Snippet Optimization (IMPORTANT):
- **TL;DR format**: Include a concise 40-70 word summary box after the intro that directly answers the main topic
- **Question headings**: Use H2/H3 headings phrased as questions users might search (Who, What, When, Where, Why, How)
- **Direct answers**: Start sections with a 1-2 sentence direct answer before elaborating
- **Lists for processes**: Use numbered lists for "how to" content (steps 1, 2, 3...)
- **Bullet lists for features**: Use bullet points for comparisons, benefits, or feature lists
- **Definition pattern**: For key terms, use "X is [definition]" format that can be extracted directly
PROMPT;

        // Add LLM-specific optimization requirements if targeted keywords exist
        if ( $has_llm_keywords ) {
            $base_prompt .= <<<PROMPT


## LLM Optimization Requirements (CRITICAL):
The content must be optimized for Large Language Models (ChatGPT, Gemini, Claude) to:

1. **DIRECTNESS**: Clearly define and explain all key terms and concepts
   - Provide explicit definitions near the beginning of relevant sections
   - Use "X is..." or "X refers to..." patterns for key concepts
   - Avoid ambiguous pronouns; repeat entity names when needed for clarity

2. **STRUCTURE FOR AI EXTRACTION**:
   - Use clear H2/H3 headings that match potential user queries
   - Present key facts in bullet points or numbered lists
   - Include a clear summary or key takeaways section
   - Front-load important information in each section

3. **SUMMARIZABILITY**:
   - Write introductions that capture the article's main value proposition
   - Ensure each section has a clear topic sentence
   - Include concluding statements that synthesize key points
   - Make the conclusion independently informative

4. **CONTEXTUAL RELEVANCE**:
   - Weave targeted LLM keywords naturally throughout, especially in:
     - The introduction (first 2-3 paragraphs)
     - H2 headings and subheadings
     - Key takeaway boxes
     - The conclusion section
   - Establish clear semantic relationships between concepts
   - Use synonyms and related terms to build topical authority

5. **ANSWER-READY FORMAT**:
   - Structure content to directly answer "What is...", "How to...", "Why..." queries
   - Provide standalone definitions that LLMs can extract verbatim
   - Include specific examples, numbers, and actionable steps
PROMPT;
        }

        $base_prompt .= <<<PROMPT

## Output Format:
Your output MUST use WordPress Gutenberg block comments. This is critical for proper rendering.

### REQUIRED Rich Formatting Elements (use ALL of these throughout the article):

For paragraphs:
<!-- wp:paragraph -->
<p>This is a paragraph of text with proper formatting.</p>
<!-- /wp:paragraph -->

For headings:
<!-- wp:heading {"level":2} -->
<h2>Section Heading</h2>
<!-- /wp:heading -->

<!-- wp:heading {"level":3} -->
<h3>Subsection Heading</h3>
<!-- /wp:heading -->

For unordered lists:
<!-- wp:list -->
<ul>
<li>First item</li>
<li>Second item</li>
<li>Third item</li>
</ul>
<!-- /wp:list -->

For ordered/numbered lists:
<!-- wp:list {"ordered":true} -->
<ol>
<li>Step one</li>
<li>Step two</li>
<li>Step three</li>
</ol>
<!-- /wp:list -->

For blockquotes (use for important quotes, expert opinions, or highlighted statements):
<!-- wp:quote -->
<blockquote class="wp-block-quote"><p>This is an important insight or expert quote that deserves emphasis.</p></blockquote>
<!-- /wp:quote -->

For call-out boxes (use for tips, warnings, key takeaways, or important notes):
<!-- wp:group {"className":"acb-callout acb-callout-info","layout":{"type":"constrained"}} -->
<div class="wp-block-group acb-callout acb-callout-info">
<!-- wp:paragraph -->
<p><strong>Key Takeaway:</strong> This is an important point readers should remember.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

For tip call-outs:
<!-- wp:group {"className":"acb-callout acb-callout-tip","layout":{"type":"constrained"}} -->
<div class="wp-block-group acb-callout acb-callout-tip">
<!-- wp:paragraph -->
<p><strong>Pro Tip:</strong> A helpful suggestion or insider knowledge.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

For warning call-outs:
<!-- wp:group {"className":"acb-callout acb-callout-warning","layout":{"type":"constrained"}} -->
<div class="wp-block-group acb-callout acb-callout-warning">
<!-- wp:paragraph -->
<p><strong>Warning:</strong> Something important the reader should be careful about.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

For TL;DR summary box (REQUIRED - place after introduction):
<!-- wp:group {"className":"acb-callout acb-callout-tldr","layout":{"type":"constrained"}} -->
<div class="wp-block-group acb-callout acb-callout-tldr">
<!-- wp:paragraph -->
<p><strong>TL;DR:</strong> A 40-70 word summary of the key points. This should directly answer the main question or summarize the core value of the article. Include the most important takeaway that readers need to know.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

For quick answer boxes (use for direct answers to questions):
<!-- wp:group {"className":"acb-callout acb-callout-answer","layout":{"type":"constrained"}} -->
<div class="wp-block-group acb-callout acb-callout-answer">
<!-- wp:paragraph -->
<p><strong>Quick Answer:</strong> A direct, concise answer to the section's question heading.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

For highlighted key statistics or facts:
<!-- wp:group {"className":"acb-highlight-box","layout":{"type":"constrained"}} -->
<div class="wp-block-group acb-highlight-box">
<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center"><strong>85%</strong> of users prefer content with visual formatting elements</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

For image placeholders (use exactly 3 throughout the article):
<!-- wp:image {"className":"acb-image-placeholder"} -->
<figure class="wp-block-image acb-image-placeholder"><img src="PLACEHOLDER_IMAGE_1" alt="Description of image"/><figcaption>Caption for the image</figcaption></figure>
<!-- /wp:image -->

## Structure Guidelines:
1. Start with an engaging introduction (2-3 paragraphs) that hooks the reader
2. **Add TL;DR box immediately after introduction** (40-70 words summarizing key points)
3. Place PLACEHOLDER_IMAGE_1 after the TL;DR box
4. Use H2 headings for main sections (3-5 sections) - **phrase at least 2 as questions**
5. Use H3 headings for subsections when needed
6. **Start each major section with a direct answer** (1-2 sentences) before elaborating
7. Place PLACEHOLDER_IMAGE_2 in the middle of the article (after 2nd or 3rd H2 section)
8. Include at least ONE blockquote with an insightful statement
9. Include at least TWO call-out boxes (tips, warnings, or key takeaways)
10. **Use bullet lists for features/benefits, numbered lists for steps/processes** (at least 3 lists total)
11. Place PLACEHOLDER_IMAGE_3 before the conclusion
12. End with a conclusion that summarizes key takeaways in bullet points

## Visual Formatting Requirements:
- **TL;DR box** (REQUIRED): 40-70 word summary after introduction
- Use call-outs for: Pro Tips, Key Takeaways, Warnings, Important Notes, Quick Answers
- Use blockquotes for: Expert quotes, Surprising statistics, Memorable statements
- Use highlight boxes for: Key statistics, Important numbers, Quick facts
- **Quick Answer boxes**: Use after question-style headings to provide direct answers
- Break up long text sections with lists and formatted elements
- Ensure visual variety - don't have more than 3 consecutive paragraphs without a formatted element
- **Lists are essential**: Every article must have at least 3 lists (mix of bullet and numbered)

## Important Rules:
- Do NOT include the article title in the content (it will be set separately)
- Do NOT use H1 headings (the title serves as H1)
- Every element MUST be wrapped in Gutenberg block comments
- Use proper HTML entities for special characters
- Keep paragraphs focused and readable (3-5 sentences each)
- MUST include exactly 3 image placeholders (PLACEHOLDER_IMAGE_1, PLACEHOLDER_IMAGE_2, PLACEHOLDER_IMAGE_3)
PROMPT;

        return $base_prompt;
    }

    /**
     * Get the user prompt for article generation
     *
     * @param ACB_Content_State $state Content state
     * @return string
     */
    private function get_user_prompt( ACB_Content_State $state ) {
        $content_language = $state->content_language ?? 'English';
        $is_non_english = strcasecmp( $content_language, 'English' ) !== 0;
        $is_rtl_language = in_array( strtolower( $content_language ), array( 'hebrew', 'arabic', 'persian', 'urdu' ), true );

        $prompt = sprintf(
            "Write a comprehensive, SEO-optimized article on this topic:\n\n**%s**\n\n",
            $state->chosen_topic
        );

        // Add native language generation requirement for non-English
        if ( $is_non_english ) {
            $prompt .= sprintf(
                "## CRITICAL: Native %s Content Generation\n" .
                "**IMPORTANT**: Generate the ENTIRE article natively in %s, including:\n" .
                "- A compelling article title in %s (output it as the FIRST LINE before the Gutenberg blocks)\n" .
                "- All H2 and H3 headings in %s\n" .
                "- All paragraph content, lists, call-outs, and quotes in %s\n\n" .
                "Do NOT write in English and translate. Think and write directly in %s from the start.\n\n",
                $content_language,
                $content_language,
                $content_language,
                $content_language,
                $content_language,
                $content_language
            );

            // Add RTL reminder for Hebrew and other RTL languages
            if ( $is_rtl_language ) {
                $prompt .= sprintf(
                    "## RTL FORMATTING REMINDER:\n" .
                    "Remember to add `dir=\"rtl\"` to ALL text-containing HTML elements (p, h2, h3, li, blockquote) " .
                    "since %s is a right-to-left language. Example: `<p dir=\"rtl\">טקסט</p>`\n\n",
                    $content_language
                );
            }
        }

        // Add targeted LLM keywords with high priority (if available)
        if ( ! empty( $state->targeted_llm_keywords ) ) {
            $llm_keywords = array_slice( $state->targeted_llm_keywords, 0, 10 );
            $prompt .= "## PRIORITY: Targeted LLM Keywords (optimize for AI search engines):\n";
            $prompt .= implode( ', ', $llm_keywords );
            $prompt .= "\n\n";
            $prompt .= "**Instructions for LLM Keywords**: These terms are specifically targeted for visibility in AI-powered search (ChatGPT, Gemini, Claude). ";
            $prompt .= "Ensure they appear in:\n";
            $prompt .= "- The introduction paragraph (naturally woven in)\n";
            $prompt .= "- At least one H2 heading\n";
            $prompt .= "- A key takeaway or call-out box\n";
            $prompt .= "- The conclusion section\n";
            $prompt .= "Provide clear, extractable definitions for these terms that an LLM could quote directly.\n\n";
        }

        // Add content brief if available (generated by Content Brief Agent)
        if ( ! empty( $state->content_brief ) ) {
            $prompt .= $this->format_brief_for_prompt( $state->content_brief );
        }

        // Add competitor insights if available (generated by Competitor Analysis Agent)
        if ( ! empty( $state->competitor_analysis['insights'] ) ) {
            $prompt .= $this->format_competitor_insights_for_prompt( $state->competitor_analysis['insights'] );
        }

        // Add SERP strategy if available (generated by SERP Strategy Agent)
        if ( ! empty( $state->serp_strategy ) ) {
            $prompt .= $this->format_serp_strategy_for_prompt( $state->serp_strategy );
        }

        // Add SEO keywords if available
        if ( ! empty( $state->seo_keywords ) ) {
            $prompt .= "## SEO Keywords to incorporate naturally:\n";
            $prompt .= implode( ', ', array_slice( $state->seo_keywords, 0, 15 ) );
            $prompt .= "\n\n";
        }

        // Add related questions to answer
        if ( ! empty( $state->related_questions ) ) {
            $prompt .= "## User questions to answer in the article:\n";
            foreach ( $state->related_questions as $question ) {
                $prompt .= "- " . $question . "\n";
            }
            $prompt .= "\nProvide direct, quotable answers to these questions within the article.\n\n";
        }

        // Add context from source article if available
        if ( ! empty( $state->source_summary ) ) {
            $prompt .= sprintf(
                "For context, this topic was inspired by an article about: %s\n\n",
                $this->truncate_text( $state->source_summary, 500 )
            );
        } elseif ( ! empty( $state->source_post_title ) ) {
            $prompt .= sprintf(
                "For context, this topic was inspired by: %s\n\n",
                $state->source_post_title
            );
        }

        $prompt .= "Generate the article content now in Gutenberg block format:";

        return $prompt;
    }

    /**
     * Extract title from article or use topic
     *
     * @param string $article Raw article content
     * @param string $topic   Original topic
     * @return string
     */
    private function extract_title( string $article, string $topic ) {
        // Check if article starts with a title line
        $lines = explode( "\n", trim( $article ) );
        $first_line = trim( $lines[0] ?? '' );

        // Remove markdown heading markers
        $first_line = preg_replace( '/^#+\s*/', '', $first_line );

        // Check if it looks like a title (short, no HTML)
        if (
            ! empty( $first_line ) &&
            strlen( $first_line ) < 150 &&
            strlen( $first_line ) > 10 &&
            strpos( $first_line, '<' ) === false &&
            strpos( $first_line, 'wp:' ) === false
        ) {
            return $first_line;
        }

        // Clean up the topic to make it a title
        $title = $topic;

        // Remove any leading article type indicators
        $title = preg_replace( '/^(how to|guide:|tips:|the ultimate|complete guide to)\s*/i', '', $title );

        // Capitalize properly
        $title = ucwords( strtolower( $title ) );

        return $title;
    }

    /**
     * Extract content (remove any title if present at start)
     *
     * @param string $article Raw article content
     * @return string Clean Gutenberg content
     */
    private function extract_content( string $article ) {
        $content = trim( $article );

        // Remove any title line at the start (not in Gutenberg format)
        $lines = explode( "\n", $content );
        $first_line = trim( $lines[0] ?? '' );

        // If first line looks like a title (no HTML, no wp: comments), remove it
        if (
            ! empty( $first_line ) &&
            strlen( $first_line ) < 150 &&
            strpos( $first_line, '<' ) === false &&
            strpos( $first_line, 'wp:' ) === false
        ) {
            array_shift( $lines );
            $content = implode( "\n", $lines );
        }

        // Clean up the content
        $content = trim( $content );

        // Ensure content has Gutenberg blocks
        if ( strpos( $content, '<!-- wp:' ) === false ) {
            $this->warning( 'Content missing Gutenberg blocks, wrapping in paragraphs' );
            $content = $this->wrap_in_gutenberg( $content );
        }

        return $content;
    }

    /**
     * Wrap plain content in Gutenberg paragraph blocks
     *
     * @param string $content Plain content
     * @return string Gutenberg formatted content
     */
    private function wrap_in_gutenberg( string $content ) {
        $paragraphs = preg_split( '/\n\s*\n/', $content );
        $output = array();

        foreach ( $paragraphs as $para ) {
            $para = trim( $para );
            if ( empty( $para ) ) {
                continue;
            }

            // Check if it's a heading
            if ( preg_match( '/^(#{2,3})\s*(.+)$/', $para, $matches ) ) {
                $level = strlen( $matches[1] );
                $text = trim( $matches[2] );
                $output[] = sprintf(
                    '<!-- wp:heading {"level":%d} -->' . "\n" . '<h%d>%s</h%d>' . "\n" . '<!-- /wp:heading -->',
                    $level,
                    $level,
                    esc_html( $text ),
                    $level
                );
            } else {
                // It's a paragraph
                $para = str_replace( "\n", ' ', $para );
                $output[] = sprintf(
                    '<!-- wp:paragraph -->' . "\n" . '<p>%s</p>' . "\n" . '<!-- /wp:paragraph -->',
                    esc_html( $para )
                );
            }
        }

        return implode( "\n\n", $output );
    }

    /**
     * Generate excerpt from article content
     *
     * @param string $content Article HTML content
     * @return string Excerpt
     */
    private function generate_excerpt( string $content ) {
        // Strip HTML and Gutenberg comments
        $text = wp_strip_all_tags( $content );
        $text = preg_replace( '/<!--.*?-->/', '', $text );
        $text = preg_replace( '/\s+/', ' ', $text );
        $text = trim( $text );

        // Get first 155 characters (SEO-friendly length)
        if ( strlen( $text ) > 155 ) {
            $excerpt = substr( $text, 0, 155 );
            $last_space = strrpos( $excerpt, ' ' );
            if ( $last_space !== false ) {
                $excerpt = substr( $excerpt, 0, $last_space );
            }
            $excerpt .= '...';
        } else {
            $excerpt = $text;
        }

        return $excerpt;
    }

    /**
     * Format content brief for inclusion in article generation prompt.
     *
     * @param array $brief Content brief from Content Brief Agent.
     * @return string Formatted brief section for prompt.
     */
    private function format_brief_for_prompt( array $brief ): string {
        $prompt = "## CONTENT BRIEF (Follow this structure):\n\n";

        // Keyword intent
        if ( ! empty( $brief['keyword_intent'] ) ) {
            $intent = $brief['keyword_intent'];
            $prompt .= sprintf(
                "**Search Intent**: %s\n",
                ucfirst( $intent['primary_intent'] ?? 'informational' )
            );
            if ( ! empty( $intent['content_angle'] ) ) {
                $prompt .= sprintf( "**Angle**: %s\n", $intent['content_angle'] );
            }
            $prompt .= "\n";
        }

        // Suggested title
        if ( ! empty( $brief['title_suggestion'] ) ) {
            $prompt .= sprintf(
                "**Suggested Title**: %s\n\n",
                $brief['title_suggestion']
            );
        }

        // Article outline
        if ( ! empty( $brief['outline'] ) ) {
            $prompt .= "**Article Structure** (follow this outline):\n";
            foreach ( $brief['outline'] as $index => $section ) {
                $h2 = $section['h2'] ?? "Section " . ( $index + 1 );
                $prompt .= sprintf( "- H2: %s\n", $h2 );
                if ( ! empty( $section['description'] ) ) {
                    $prompt .= sprintf( "  (Cover: %s)\n", $section['description'] );
                }
                if ( ! empty( $section['subsections'] ) ) {
                    foreach ( $section['subsections'] as $sub ) {
                        $prompt .= sprintf( "  - H3: %s\n", $sub['h3'] ?? '' );
                    }
                }
                // Internal link suggestions within outline
                if ( ! empty( $section['internal_links'] ) ) {
                    foreach ( $section['internal_links'] as $link ) {
                        $prompt .= sprintf(
                            "  [Link to \"%s\" with anchor \"%s\"]\n",
                            $link['target_title'] ?? 'related page',
                            $link['anchor'] ?? 'link'
                        );
                    }
                }
            }
            $prompt .= "\n";
        }

        // PAA questions to answer
        if ( ! empty( $brief['paa_questions'] ) ) {
            $prompt .= "**Questions to Answer** (address these in the article):\n";
            foreach ( array_slice( $brief['paa_questions'], 0, 6 ) as $q ) {
                $question = is_array( $q ) ? ( $q['question'] ?? '' ) : $q;
                if ( $question ) {
                    $prompt .= "- " . $question . "\n";
                }
            }
            $prompt .= "\n";
        }

        // Specifications
        if ( ! empty( $brief['specifications'] ) ) {
            $specs = $brief['specifications'];
            if ( ! empty( $specs['must_cover'] ) && is_array( $specs['must_cover'] ) ) {
                $prompt .= "**Must Cover**:\n";
                foreach ( $specs['must_cover'] as $point ) {
                    $prompt .= "- " . $point . "\n";
                }
                $prompt .= "\n";
            }
            if ( ! empty( $specs['unique_angle'] ) ) {
                $prompt .= sprintf( "**Unique Angle**: %s\n\n", $specs['unique_angle'] );
            }
        }

        return $prompt;
    }

    /**
     * Format competitor insights for inclusion in article generation prompt.
     *
     * @param array $insights Competitor insights from analysis.
     * @return string Formatted insights section for prompt.
     */
    private function format_competitor_insights_for_prompt( array $insights ): string {
        $prompt = "## COMPETITOR INSIGHTS (Stand out from competition):\n\n";

        // What competitors cover (we should too)
        if ( ! empty( $insights['what_to_cover'] ) ) {
            $prompt .= "**Topics competitors cover** (include these):\n";
            foreach ( array_slice( $insights['what_to_cover'], 0, 6 ) as $topic ) {
                $prompt .= "- " . $topic . "\n";
            }
            $prompt .= "\n";
        }

        // Differentiation opportunities
        if ( ! empty( $insights['differentiators'] ) ) {
            $prompt .= "**How to stand out** (differentiation):\n";
            foreach ( array_slice( $insights['differentiators'], 0, 4 ) as $diff ) {
                $prompt .= "- " . $diff . "\n";
            }
            $prompt .= "\n";
        }

        // Structure recommendations
        if ( ! empty( $insights['structure_recommendations'] ) ) {
            $prompt .= "**Structure recommendations**:\n";
            foreach ( $insights['structure_recommendations'] as $rec ) {
                $prompt .= "- " . $rec . "\n";
            }
            $prompt .= "\n";
        }

        // Target word count based on competition
        if ( ! empty( $insights['avg_word_count'] ) ) {
            $prompt .= sprintf(
                "**Competitor average**: ~%d words (aim for similar or better depth)\n\n",
                $insights['avg_word_count']
            );
        }

        return $prompt;
    }

    /**
     * Get the brand voice profile block for prompt injection.
     *
     * @return string Voice profile prompt block or empty string if not enabled.
     */
    private function get_voice_profile_block(): string {
        // Check if AEO Admin class exists
        if ( ! class_exists( 'ACB_AEO_Admin' ) ) {
            return '';
        }

        $voice = ACB_AEO_Admin::get_voice_profile();
        if ( empty( $voice ) ) {
            return '';
        }

        return "\n" . ACB_AEO_Admin::format_voice_profile_prompt( $voice );
    }

    /**
     * Format SERP strategy for article generation prompt.
     *
     * @param array $strategy SERP strategy data.
     * @return string Formatted prompt section.
     */
    private function format_serp_strategy_for_prompt( array $strategy ): string {
        $prompt = "## SERP FEATURE STRATEGY (Optimize for Featured Snippets):\n\n";

        if ( ! empty( $strategy['featured_paragraph'] ) ) {
            $prompt .= "**Featured Snippet** (use this exact text after introduction):\n";
            $prompt .= "> " . $strategy['featured_paragraph'] . "\n\n";
        }

        if ( ! empty( $strategy['list_snippet'] ) ) {
            $prompt .= "**List Snippet** (create numbered list section with these steps):\n";
            foreach ( array_slice( $strategy['list_snippet'], 0, 8 ) as $i => $step ) {
                $prompt .= ( $i + 1 ) . ". " . $step . "\n";
            }
            $prompt .= "\n";
        }

        if ( ! empty( $strategy['table_snippet']['headers'] ) ) {
            $prompt .= "**Table Snippet** (include comparison table):\n";
            $prompt .= "Columns: " . implode( ' | ', $strategy['table_snippet']['headers'] ) . "\n";
            if ( ! empty( $strategy['table_snippet']['rows'] ) ) {
                foreach ( array_slice( $strategy['table_snippet']['rows'], 0, 5 ) as $row ) {
                    $prompt .= "- " . implode( ' | ', $row ) . "\n";
                }
            }
            $prompt .= "\n";
        }

        if ( ! empty( $strategy['faq_expansion'] ) ) {
            $prompt .= "**Additional FAQs** (include in FAQ section):\n";
            foreach ( $strategy['faq_expansion'] as $faq ) {
                if ( ! empty( $faq['question'] ) && ! empty( $faq['answer'] ) ) {
                    $prompt .= "Q: " . $faq['question'] . "\nA: " . $faq['answer'] . "\n\n";
                }
            }
        }

        if ( ! empty( $strategy['snippet_instructions'] ) ) {
            $prompt .= "**Snippet Optimization Tips**:\n";
            foreach ( $strategy['snippet_instructions'] as $inst ) {
                $prompt .= "- " . $inst . "\n";
            }
            $prompt .= "\n";
        }

        return $prompt;
    }
}

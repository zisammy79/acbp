<?php
/**
 * Fact-Checking & Citation Agent
 *
 * Verifies factual claims in generated content and adds citations.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Fact_Checking_Agent
 *
 * Uses LLM to extract factual claims, verifies them via web search,
 * and adds footnote-style citations to improve content reliability.
 */
class ACB_Fact_Checking_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Fact_Checking_Agent';

    /**
     * Maximum claims to verify (to manage token usage)
     *
     * @var int
     */
    const MAX_CLAIMS = 5;

    /**
     * Execute the fact-checking process
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting fact-checking and citation process' );

        // Validate we have article content
        $this->validate_state( $state, array( 'generated_article_html' ) );

        // Use Speed Model for efficient processing
        $this->llm_client->use_model( 'speed' );

        // Step 1: Extract factual claims from the article
        $claims = $this->extract_factual_claims( $state );

        if ( empty( $claims ) ) {
            $this->info( 'No verifiable factual claims found in article' );
            return $state;
        }

        $this->info( sprintf( 'Extracted %d factual claims for verification', count( $claims ) ) );

        // Step 2: Verify claims via web search
        $verification_results = $this->verify_claims( $state, $claims );

        // Step 3: Rewrite article with citations
        $state = $this->add_citations_to_article( $state, $verification_results );

        $this->info( 'Fact-checking and citation process complete' );

        $state->status = 'fact_checked';

        return $state;
    }

    /**
     * Extract factual claims from article content
     *
     * @param ACB_Content_State $state Content state
     * @return array List of factual claim strings
     */
    private function extract_factual_claims( ACB_Content_State $state ): array {
        $article_text = wp_strip_all_tags( $state->generated_article_html );
        $article_text = preg_replace( '/<!--.*?-->/', '', $article_text );
        $article_text = $this->truncate_text( $article_text, 4000 );

        $system_prompt = <<<PROMPT
You are a fact-checking assistant. Your task is to identify verifiable factual claims in an article.

## What Constitutes a Factual Claim:
- Statistics and numerical data (percentages, dates, quantities)
- Historical events and their dates
- Scientific facts and research findings
- Quotes attributed to specific people
- Claims about company/organization actions or policies
- Geographic or demographic information

## What to Exclude:
- Opinions or subjective statements
- General knowledge that doesn't need verification
- Hypothetical scenarios or predictions
- Tips, advice, or recommendations

## Output Format:
Return a JSON array of verifiable factual claim strings. Limit to the 5 most important/specific claims.
Example: ["Tesla delivered 1.8 million vehicles in 2023", "The Eiffel Tower was completed in 1889"]

Return ONLY the JSON array, no additional text.
PROMPT;

        $user_prompt = sprintf(
            "Extract the key verifiable factual claims from this article:\n\n%s\n\nReturn as JSON array:",
            $article_text
        );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 500,
            'temperature' => 0.3,
        ) );

        $claims = $this->parse_list( $response );

        // Limit to MAX_CLAIMS to manage token usage
        return array_slice( $claims, 0, self::MAX_CLAIMS );
    }

    /**
     * Verify claims using web search and LLM analysis
     *
     * @param ACB_Content_State $state  Content state
     * @param array             $claims List of claims to verify
     * @return array Verification results with status and sources
     */
    private function verify_claims( ACB_Content_State $state, array $claims ): array {
        $results = array();

        foreach ( $claims as $claim ) {
            $this->debug( sprintf( 'Verifying claim: %s', $this->truncate_text( $claim, 100 ) ) );

            // Perform web search for the claim
            $search_results = $this->search_web( $claim );

            if ( empty( $search_results ) ) {
                $results[] = array(
                    'claim'      => $claim,
                    'status'     => 'Unsubstantiated',
                    'correction' => '',
                    'source_url' => '',
                    'source_title' => '',
                );
                continue;
            }

            // Use LLM to analyze search results
            $verification = $this->analyze_search_results( $state, $claim, $search_results );
            $verification['claim'] = $claim;
            $results[] = $verification;
        }

        return $results;
    }

    /**
     * Search the web for information about a claim
     *
     * @param string $claim The claim to search for
     * @return array Search results with snippets and URLs
     */
    private function search_web( string $claim ): array {
        $results = array();

        // Use WordPress HTTP API for a simple search
        // This uses DuckDuckGo's instant answer API as a free option
        $search_query = urlencode( $claim );
        $api_url = "https://api.duckduckgo.com/?q={$search_query}&format=json&no_html=1&skip_disambig=1";

        $response = wp_remote_get( $api_url, array(
            'timeout' => 10,
            'headers' => array(
                'User-Agent' => 'ACB WordPress Plugin/1.0',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            $this->warning( 'Web search failed: ' . $response->get_error_message() );
            return $results;
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! empty( $data ) ) {
            // Extract relevant information from DuckDuckGo response
            if ( ! empty( $data['AbstractText'] ) ) {
                $results[] = array(
                    'title'   => $data['AbstractSource'] ?? 'Source',
                    'snippet' => $data['AbstractText'],
                    'url'     => $data['AbstractURL'] ?? '',
                );
            }

            // Include related topics
            if ( ! empty( $data['RelatedTopics'] ) ) {
                foreach ( array_slice( $data['RelatedTopics'], 0, 3 ) as $topic ) {
                    if ( ! empty( $topic['Text'] ) && ! empty( $topic['FirstURL'] ) ) {
                        $results[] = array(
                            'title'   => $topic['Text'],
                            'snippet' => $topic['Text'],
                            'url'     => $topic['FirstURL'],
                        );
                    }
                }
            }
        }

        // If DuckDuckGo didn't return useful results, try a fallback approach
        // using known reliable sources based on the claim content
        if ( empty( $results ) ) {
            $results = $this->get_fallback_sources( $claim );
        }

        return array_slice( $results, 0, 5 );
    }

    /**
     * Get fallback sources when web search doesn't return results
     *
     * @param string $claim The claim to find sources for
     * @return array Fallback source suggestions
     */
    private function get_fallback_sources( string $claim ): array {
        $results = array();

        // Suggest reliable sources based on claim content
        $claim_lower = strtolower( $claim );

        // Statistics/Data claims
        if ( preg_match( '/\d+%|\d+\s*(million|billion|percent)/', $claim_lower ) ) {
            $results[] = array(
                'title'   => 'Statista - Statistics Portal',
                'snippet' => 'Verify statistics at Statista for business data and market research.',
                'url'     => 'https://www.statista.com/',
            );
        }

        // Historical dates/events
        if ( preg_match( '/\b(19|20)\d{2}\b/', $claim ) ) {
            $results[] = array(
                'title'   => 'Wikipedia',
                'snippet' => 'Reference encyclopedia for historical facts and dates.',
                'url'     => 'https://www.wikipedia.org/',
            );
        }

        // Scientific claims
        if ( preg_match( '/research|study|scientists|found that/', $claim_lower ) ) {
            $results[] = array(
                'title'   => 'Google Scholar',
                'snippet' => 'Search academic publications and research papers.',
                'url'     => 'https://scholar.google.com/',
            );
        }

        return $results;
    }

    /**
     * Analyze search results to verify a claim
     *
     * @param ACB_Content_State $state          Content state
     * @param string            $claim          The claim being verified
     * @param array             $search_results Search results to analyze
     * @return array Verification result
     */
    private function analyze_search_results( ACB_Content_State $state, string $claim, array $search_results ): array {
        // Format search results for the LLM
        $formatted_results = array();
        foreach ( $search_results as $index => $result ) {
            $formatted_results[] = sprintf(
                "Source %d: %s\nURL: %s\nSnippet: %s",
                $index + 1,
                $result['title'] ?? 'Unknown',
                $result['url'] ?? '',
                $result['snippet'] ?? ''
            );
        }

        $system_prompt = <<<PROMPT
You are a fact verification engine. Analyze the provided search results to determine if a claim is accurate.

## Verification Levels:
- **Supported**: The search results clearly confirm the claim
- **Partially Supported**: The search results support the general idea but details differ slightly
- **Refuted**: The search results contradict the claim
- **Unsubstantiated**: The search results don't provide enough information to verify

## Output Format:
Return a JSON object with these fields:
{
    "status": "Supported|Partially Supported|Refuted|Unsubstantiated",
    "correction": "(If refuted or partially supported, provide the correct information. Otherwise empty string)",
    "source_url": "(The best source URL from the search results)",
    "source_title": "(Title/name of the best source)"
}

Return ONLY the JSON object, no additional text.
PROMPT;

        $user_prompt = sprintf(
            "Verify this claim:\n\n**Claim:** %s\n\n**Search Results:**\n%s\n\nAnalyze and return JSON:",
            $claim,
            implode( "\n\n", $formatted_results )
        );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 300,
            'temperature' => 0.2,
        ) );

        try {
            $result = $this->parse_json( $response );
            return array(
                'status'       => $result['status'] ?? 'Unsubstantiated',
                'correction'   => $result['correction'] ?? '',
                'source_url'   => $result['source_url'] ?? '',
                'source_title' => $result['source_title'] ?? '',
            );
        } catch ( Exception $e ) {
            $this->warning( 'Failed to parse verification result: ' . $e->getMessage() );
            return array(
                'status'       => 'Unsubstantiated',
                'correction'   => '',
                'source_url'   => '',
                'source_title' => '',
            );
        }
    }

    /**
     * Add citations to the article content
     *
     * @param ACB_Content_State $state               Content state
     * @param array             $verification_results Verification results
     * @return ACB_Content_State Updated state with cited content
     */
    private function add_citations_to_article( ACB_Content_State $state, array $verification_results ): ACB_Content_State {
        // Filter to only supported claims with valid sources
        $citations = array();
        $needs_review = array();

        foreach ( $verification_results as $result ) {
            if ( in_array( $result['status'], array( 'Supported', 'Partially Supported' ), true ) && ! empty( $result['source_url'] ) ) {
                $citations[] = $result;
            } elseif ( $result['status'] === 'Refuted' ) {
                $needs_review[] = $result;
            }
        }

        if ( empty( $citations ) && empty( $needs_review ) ) {
            $this->info( 'No citations to add to article' );
            return $state;
        }

        $this->info( sprintf( 'Adding %d citations and flagging %d items for review', count( $citations ), count( $needs_review ) ) );

        // Use LLM to intelligently insert citations
        $this->llm_client->use_model( 'power' );

        $system_prompt = <<<PROMPT
You are an expert editor specializing in adding citations to articles. Your task is to integrate footnote-style citations into an article.

## Instructions:
1. Find sentences containing each cited claim and append a citation marker [1], [2], etc.
2. If a claim is marked for review (refuted), wrap the sentence containing it with: <!-- acb-review-needed -->[sentence]<!-- /acb-review-needed -->
3. Add a "Sources" section at the very end of the article
4. The Sources section should be formatted as a WordPress Gutenberg heading and list

## Sources Section Format:
<!-- wp:heading {"level":2} -->
<h2>Sources</h2>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol>
<li><a href="URL">Source Title</a></li>
</ol>
<!-- /wp:list -->

## Important:
- Maintain all existing Gutenberg block formatting
- Place citation markers naturally at the end of relevant sentences
- Do not modify content beyond adding citations and the sources section
- Return the complete article HTML with citations

Return ONLY the modified article HTML.
PROMPT;

        // Prepare citation data for the prompt
        $citation_list = array();
        foreach ( $citations as $index => $citation ) {
            $citation_list[] = sprintf(
                "[%d] Claim: \"%s\" -> Source: %s (%s)",
                $index + 1,
                $this->truncate_text( $citation['claim'], 100 ),
                $citation['source_title'],
                $citation['source_url']
            );
        }

        $review_list = array();
        foreach ( $needs_review as $item ) {
            $review_list[] = sprintf(
                "REFUTED: \"%s\" - Correction: %s",
                $this->truncate_text( $item['claim'], 100 ),
                $item['correction']
            );
        }

        $user_prompt = sprintf(
            "Add citations to this article:\n\n%s\n\n---\n\n**Citations to add:**\n%s\n\n**Items needing review:**\n%s\n\nReturn the updated article HTML:",
            $state->generated_article_html,
            ! empty( $citation_list ) ? implode( "\n", $citation_list ) : "(none)",
            ! empty( $review_list ) ? implode( "\n", $review_list ) : "(none)"
        );

        $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 8000,
            'temperature' => 0.3,
        ) );

        // Validate response contains content
        if ( strlen( $response ) > 500 && strpos( $response, '<!-- wp:' ) !== false ) {
            $state->generated_article_html = $response;
            $this->info( 'Citations added successfully' );
        } else {
            $this->warning( 'Citation insertion returned invalid content, keeping original' );
            // Fallback: append sources section manually
            $state->generated_article_html = $this->append_sources_section( $state->generated_article_html, $citations );
        }

        return $state;
    }

    /**
     * Fallback method to append sources section without LLM rewriting
     *
     * @param string $content   Article HTML content
     * @param array  $citations Citations to add
     * @return string Updated content with sources section
     */
    private function append_sources_section( string $content, array $citations ): string {
        if ( empty( $citations ) ) {
            return $content;
        }

        $sources_html = "\n\n" . '<!-- wp:heading {"level":2} -->' . "\n";
        $sources_html .= '<h2>' . __( 'Sources', 'autonomous-content-bot' ) . '</h2>' . "\n";
        $sources_html .= '<!-- /wp:heading -->' . "\n\n";

        $sources_html .= '<!-- wp:list {"ordered":true} -->' . "\n";
        $sources_html .= '<ol>' . "\n";

        foreach ( $citations as $index => $citation ) {
            $sources_html .= sprintf(
                '<li><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></li>' . "\n",
                esc_url( $citation['source_url'] ),
                esc_html( $citation['source_title'] ?: 'Source ' . ( $index + 1 ) )
            );
        }

        $sources_html .= '</ol>' . "\n";
        $sources_html .= '<!-- /wp:list -->';

        return $content . $sources_html;
    }
}

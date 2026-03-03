<?php
/**
 * Content Critique Agent
 *
 * Provides a critique score and three improvements for generated content.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class ACB_Content_Critique_Agent
 *
 * Uses LLM to critique the generated article and optionally apply improvements.
 */
class ACB_Content_Critique_Agent extends ACB_Base_Agent {

    /**
     * Agent name
     *
     * @var string
     */
    protected $name = 'Content_Critique_Agent';

    /**
     * Execute the critique process
     *
     * @param ACB_Content_State $state Current content state
     * @return ACB_Content_State Updated content state
     */
    public function execute( ACB_Content_State $state ): ACB_Content_State {
        $this->info( 'Starting content critique' );

        // Validate we have article content
        $this->validate_state( $state, array( 'generated_article_html' ) );

        $state->improvements_applied = false;

        try {
            $critique = $this->generate_critique( $state );
        } catch ( Exception $e ) {
            $this->warning( 'Critique failed: ' . $e->getMessage() );
            $state->critique_result = null;
            return $state;
        }

        if ( empty( $critique ) ) {
            $state->critique_result = null;
            return $state;
        }

        $state->critique_result = $critique;

        $settings = get_option( 'acb_settings', array() );
        $auto_improve = ! empty( $settings['enable_auto_improve'] );
        $score = (int) ( $critique['score'] ?? 0 );

        if ( $auto_improve && $score < 80 ) {
            try {
                $revised = $this->apply_improvements( $state, $critique );
                if ( ! empty( $revised ) ) {
                    $state->generated_article_html = $revised;
                    $state->improvements_applied = true;
                    $this->info( 'Auto-improve applied based on critique' );
                }
            } catch ( Exception $e ) {
                $this->warning( 'Auto-improve failed: ' . $e->getMessage() );
            }
        }

        return $state;
    }

    /**
     * Generate critique result with retry and normalization
     *
     * @param ACB_Content_State $state Content state
     * @return array|null Critique data or null on failure
     */
    private function generate_critique( ACB_Content_State $state ): ?array {
        $article_text = wp_strip_all_tags( $state->generated_article_html );
        $article_text = preg_replace( '/<!--.*?-->/', '', $article_text );
        $article_text = $this->truncate_text( $article_text, 5000 );

        $system_prompt = <<<PROMPT
You are an editorial critique assistant. Evaluate the article and return a JSON object:
{"score": <int 0-100>, "improvements": [
  {"area": "<string>", "suggestion": "<string>"},
  {"area": "<string>", "suggestion": "<string>"},
  {"area": "<string>", "suggestion": "<string>"}
]}
Return ONLY the JSON object. Improvements must be exactly 3 items.
PROMPT;

        $user_prompt = sprintf(
            "Critique this article and propose exactly 3 improvements:\n\n%s\n\nReturn JSON:",
            $article_text
        );

        $attempts = 0;
        $last_result = null;

        while ( $attempts < 2 ) {
            $attempts++;

            $response = $this->llm_call( $state, $system_prompt, $user_prompt, array(
                'max_tokens'  => 700,
                'temperature' => 0.4,
            ) );

            try {
                $data = $this->parse_json( $response );
            } catch ( Exception $e ) {
                $this->warning( sprintf( 'Critique JSON parse failed (attempt %d): %s', $attempts, $e->getMessage() ) );
                continue;
            }

            $data = $this->normalize_critique( $data );
            $last_result = $data;

            if ( count( $data['improvements'] ) === 3 ) {
                return $data;
            }

            $this->warning( sprintf(
                'Critique returned %d improvements; retrying',
                count( $data['improvements'] )
            ) );
        }

        if ( ! empty( $last_result ) ) {
            $last_result['improvements'] = $this->ensure_improvements_count( $last_result['improvements'], 3 );
            return $last_result;
        }

        return null;
    }

    /**
     * Normalize critique payload into expected structure
     *
     * @param mixed $data Raw decoded JSON
     * @return array Normalized critique
     */
    private function normalize_critique( $data ): array {
        $score = (int) ( $data['score'] ?? 0 );
        $score = max( 0, min( 100, $score ) );

        $improvements = array();
        if ( ! empty( $data['improvements'] ) && is_array( $data['improvements'] ) ) {
            foreach ( $data['improvements'] as $item ) {
                if ( ! is_array( $item ) ) {
                    continue;
                }
                $area = trim( (string) ( $item['area'] ?? '' ) );
                $suggestion = trim( (string) ( $item['suggestion'] ?? '' ) );
                if ( $area === '' && $suggestion === '' ) {
                    continue;
                }
                $improvements[] = array(
                    'area'       => $area !== '' ? $area : 'General',
                    'suggestion' => $suggestion !== '' ? $suggestion : 'Add a concrete example to improve clarity.',
                );
            }
        }

        return array(
            'score'        => $score,
            'improvements' => $improvements,
        );
    }

    /**
     * Ensure improvements array has an exact size
     *
     * @param array $improvements Improvements list
     * @param int   $target       Target count
     * @return array Normalized improvements
     */
    private function ensure_improvements_count( array $improvements, int $target ): array {
        $improvements = array_values( $improvements );

        if ( count( $improvements ) > $target ) {
            return array_slice( $improvements, 0, $target );
        }

        while ( count( $improvements ) < $target ) {
            $improvements[] = array(
                'area'       => 'General',
                'suggestion' => 'Add a concrete example to improve clarity.',
            );
        }

        return $improvements;
    }

    /**
     * Apply improvements by rewriting the article
     *
     * @param ACB_Content_State $state    Content state
     * @param array             $critique Critique result
     * @return string Revised article HTML
     */
    private function apply_improvements( ACB_Content_State $state, array $critique ): string {
        $improvements_text = array();
        foreach ( $critique['improvements'] as $index => $improvement ) {
            $improvements_text[] = sprintf(
                "%d. %s: %s",
                $index + 1,
                $improvement['area'] ?? 'General',
                $improvement['suggestion'] ?? ''
            );
        }

        $system_prompt = <<<PROMPT
You are a senior editor. Revise the article by applying the improvements.
Return only the revised article in HTML (Gutenberg-compatible).
PROMPT;

        $user_prompt = sprintf(
            "Improvements:\n%s\n\nOriginal Article:\n%s\n\nReturn the revised article HTML only:",
            implode( "\n", $improvements_text ),
            $state->generated_article_html
        );

        return trim( $this->llm_call( $state, $system_prompt, $user_prompt, array(
            'max_tokens'  => 2000,
            'temperature' => 0.3,
        ) ) );
    }
}

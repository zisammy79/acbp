<?php
/**
 * Universal premium content method with customer/domain/language adapters.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Premium_Content_Method {

    const METHOD_VERSION = '2026-06-19-premium-content-method-v1';

    public static function supports( array $base_payload, array $effective_values = array(), array $research_packet = array() ): bool {
        $language = strtolower( (string) ( $effective_values['content_language'] ?? $research_packet['language'] ?? 'english' ) );
        return in_array( $language, array( 'hebrew', 'he', 'english', 'en' ), true );
    }

    public static function customer_adapter( array $base_payload, array $research_packet = array() ): array {
        $client = sanitize_text_field( (string) ( $base_payload['client'] ?? $research_packet['customer'] ?? 'generic' ) );

        // Customer-specific brand profiles are supplied by the enabled
        // customer module (data-only filter payload).
        $profile = apply_filters( 'acb_premium_brand_profile', null, $client, $research_packet, $base_payload );
        if ( is_array( $profile ) ) {
            return $profile;
        }

        return array(
            'customer'      => (string) ( $research_packet['customer'] ?? 'Generic Customer' ),
            'wrapper_class' => 'acb-premium-article',
            'brand_voice'   => (string) ( $research_packet['brand_voice'] ?? 'Clear, useful, brand-aware commercial/editorial voice.' ),
            'style_palette' => array( 'bg' => '#ffffff', 'accent' => '#234d7c', 'text' => '#1b2430' ),
            'allowed_urls'  => (array) ( $research_packet['allowed_urls'] ?? array(
                'service' => 'https://example.local/services',
                'contact' => 'https://example.local/contact',
            ) ),
            'cta_style'     => 'specific and practical CTA',
            'cms_target'    => (string) ( $research_packet['cms_target'] ?? 'wordpress_gutenberg' ),
            'prohibited_claims' => (array) ( $research_packet['prohibited_claims'] ?? array() ),
        );
    }

    public static function build_contract( array $research_packet, array $effective_values, array $base_payload ): array {
        $language_input = (string) ( $research_packet['language'] ?? $effective_values['content_language'] ?? 'English' );
        $language = ACB_Content_Language_Profile::resolve( $language_input );
        $domain   = ACB_Content_Domain_Profile::resolve( (string) ( $research_packet['domain'] ?? $base_payload['domain'] ?? 'generic' ) );
        $customer = self::customer_adapter( $base_payload, $research_packet );
        $focus    = (string) ( $base_payload['seo']['focus_keyphrase'] ?? $base_payload['seo']['focus'] ?? $research_packet['focus_keyphrase'] ?? $base_payload['title'] ?? 'Article' );
        $slug     = (string) ( $base_payload['slug'] ?? $research_packet['slug_recommendation'] ?? 'article' );

        return array(
            'customer_name'        => $customer['customer'],
            'brand_profile'        => $customer,
            'domain'               => $domain['code'],
            'domain_profile'       => $domain,
            'language'             => $language['code'],
            'language_profile'     => $language,
            'direction'            => (string) ( $research_packet['direction'] ?? $language['direction'] ),
            'focus_keyphrase'      => $focus,
            'search_intent'        => (string) ( $research_packet['search_intent'] ?? '' ),
            'buyer_intent'         => (string) ( $research_packet['buyer_intent'] ?? '' ),
            'target_reader'        => (string) ( $research_packet['target_reader'] ?? '' ),
            'allowed_urls'         => $customer['allowed_urls'],
            'disallowed_urls'      => (array) ( $research_packet['disallowed_urls'] ?? array( '#', 'http://example.com', 'https://example.com' ) ),
            'known_facts'          => (array) ( $research_packet['known_product_facts'] ?? $research_packet['known_facts'] ?? array() ),
            'product_context'      => (array) ( $research_packet['product_context'] ?? array() ),
            'cta_rules'            => $customer['cta_style'],
            'cms_target'           => $customer['cms_target'],
            'required_components'  => (array) ( $research_packet['required_components'] ?? array( 'summary_box', 'toc', 'table', 'tip_box', 'faq', 'cta' ) ),
            'risk_level'           => (string) ( $research_packet['risk_level'] ?? $domain['claim_risk'] ?? 'medium' ),
            'output_format'        => (string) ( $research_packet['output_format'] ?? 'gutenberg_html' ),
            'min_word_count'       => (int) ( $effective_values['min_word_count'] ?? 800 ),
            'max_word_count'       => (int) ( $effective_values['max_word_count'] ?? 1800 ),
            'slug_recommendation'  => $slug,
            'title'                => (string) ( $base_payload['title'] ?? $research_packet['title'] ?? 'Article' ),
            'reader_promise'       => (string) ( $research_packet['reader_promise'] ?? self::default_reader_promise( $language['code'], $focus ) ),
            'method_version'       => self::METHOD_VERSION,
        );
    }

    public static function generate_article( array $research_packet, array $effective_values, array $base_payload, array $options = array() ) {
        $contract = self::build_contract( $research_packet, $effective_values, $base_payload );
        $role = (string) ( $options['gemini_role'] ?? 'generate_native_article' );
        $runner_probe = ACB_Gemini_CLI_Runner::probe();

        $stage_one = null;
        $gemini_used = false;
        $fallback_used = false;

        if ( in_array( $runner_probe['classification'], array( 'success' ), true ) ) {
            $marker_prompt = self::build_gemini_marker_prompt( $contract, $role );
            $response = ACB_Gemini_CLI_Runner::run_marker_prompt( $marker_prompt );
            if ( ! empty( $response['success'] ) ) {
                $stage_one = self::normalize_marker_response( $response['html'], $response['metadata'], $contract );
                $gemini_used = true;
            } else {
                $fallback_used = true;
            }
        } else {
            $fallback_used = true;
        }

        if ( ! is_array( $stage_one ) ) {
            $stage_one = self::deterministic_fallback( $contract );
        }

        $html = self::render_shell( $contract, $stage_one );
        $seo_meta = array(
            'focus_keyphrase'  => $contract['focus_keyphrase'],
            'seo_title'        => (string) ( $stage_one['seo_title'] ?? $contract['title'] ),
            'meta_description' => (string) ( $stage_one['meta_description'] ?? '' ),
            'slug'             => (string) ( $stage_one['slug_recommendation'] ?? $contract['slug_recommendation'] ),
        );

        return array(
            'provider'       => $gemini_used ? 'gemini_cli' : 'deterministic_fallback',
            'model'          => $gemini_used ? 'gemini_cli' : 'local_template',
            'method_version' => self::METHOD_VERSION,
            'prompt_version' => self::METHOD_VERSION,
            'contract'       => $contract,
            'seo_meta'       => $seo_meta,
            'content_hash'   => hash( 'sha256', $html ),
            'word_count'     => ACB_Article_Pipeline_Config::count_words_html( $html ),
            'html'           => $html,
            'gemini_cli'     => array(
                'found'                 => ! empty( $runner_probe['available'] ),
                'binary_path'           => (string) ( $runner_probe['binary_path'] ?? '' ),
                'non_interactive_flag'  => ! empty( $runner_probe['non_interactive_flag'] ),
                'runtime_classification'=> (string) ( $runner_probe['classification'] ?? 'unknown' ),
                'used'                  => $gemini_used,
                'role'                  => $gemini_used ? $role : 'none',
                'fallback_used'         => $fallback_used,
            ),
            'generated_at'   => gmdate( 'c' ),
        );
    }

    private static function build_gemini_marker_prompt( array $contract, string $role ): string {
        $payload = array(
            'role'               => $role,
            'customer'           => $contract['customer_name'],
            'brand_profile'      => $contract['brand_profile'],
            'domain_profile'     => $contract['domain_profile'],
            'language_profile'   => $contract['language_profile'],
            'topic'              => $contract['title'],
            'focus_keyphrase'    => $contract['focus_keyphrase'],
            'search_intent'      => $contract['search_intent'],
            'buyer_intent'       => $contract['buyer_intent'],
            'target_reader'      => $contract['target_reader'],
            'allowed_urls'       => $contract['allowed_urls'],
            'disallowed_urls'    => $contract['disallowed_urls'],
            'required_components'=> $contract['required_components'],
            'known_facts'        => $contract['known_facts'],
            'cms_target'         => $contract['cms_target'],
            'rules'              => array(
                'native_language' => true,
                'no_javascript'   => true,
                'no_global_css'   => true,
                'no_placeholders' => true,
                'no_raw_notes'    => true,
            ),
        );

        return "Return only the following markers.\n"
            . ACB_Gemini_CLI_Runner::HTML_BEGIN . "\n"
            . "<!-- HTML HERE -->\n"
            . ACB_Gemini_CLI_Runner::HTML_END . "\n"
            . ACB_Gemini_CLI_Runner::META_BEGIN . "\n"
            . "{\"seo_title\":\"\",\"meta_description\":\"\",\"slug_recommendation\":\"\"}\n"
            . ACB_Gemini_CLI_Runner::META_END . "\n"
            . wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }

    private static function normalize_marker_response( string $html, array $metadata, array $contract ): array {
        return array(
            'subtitle'            => (string) ( $metadata['subtitle'] ?? '' ),
            'summary'             => (string) ( $metadata['summary'] ?? '' ),
            'hero_alt'            => (string) ( $metadata['hero_alt'] ?? $contract['focus_keyphrase'] ),
            'body_html'           => $html,
            'seo_title'           => (string) ( $metadata['seo_title'] ?? $contract['title'] ),
            'meta_description'    => (string) ( $metadata['meta_description'] ?? '' ),
            'slug_recommendation' => (string) ( $metadata['slug_recommendation'] ?? $contract['slug_recommendation'] ),
        );
    }

    private static function deterministic_fallback( array $contract ): array {
        // Customer-specific deterministic fallbacks are supplied by the
        // enabled customer module (data-only filter payload).
        $fallback = apply_filters( 'acb_premium_deterministic_fallback', null, $contract );
        if ( is_array( $fallback ) ) {
            return $fallback;
        }
        return self::generic_service_fallback( $contract );
    }

    private static function generic_service_fallback( array $contract ): array {
        $urls = $contract['allowed_urls'];
        $focus = $contract['focus_keyphrase'];
        return array(
            'subtitle'            => 'A practical guide for buyers who need a confident next step, not generic marketing copy.',
            'summary'             => 'If you need to compare options quickly and understand fit, process, and next steps, this guide gives you the short answer first and the buying context right after it.',
            'hero_alt'            => $focus . ' service planning illustration',
            'seo_title'           => $focus . ': how to evaluate fit, process, and next steps',
            'meta_description'    => 'A practical guide to ' . $focus . ' with buyer fit, process clarity, comparison points, FAQs, and a clear CTA.',
            'slug_recommendation' => $contract['slug_recommendation'],
            'sections'            => array(
                array( 'id' => 'what-you-get', 'heading' => 'What managed IT support actually helps you solve', 'html' => '<p>Managed IT support should clarify the problem, the process, and the expected outcome instead of repeating generic promises. Readers need to know what changes after the service is in place and what kind of team or situation it fits best.</p><p>That is why a strong article should explain the real use case first, then connect it to a relevant internal path such as <a href="' . esc_url( (string) ( $urls['service'] ?? '' ) ) . '">the main service page</a>. If the article cannot explain the before-and-after clearly, it is not yet strong enough to support a commercial decision.</p><p>In practice, buyers usually want clarity on response model, escalation path, support coverage, and what gets handled proactively versus reactively. Even a high-level article should signal that these questions matter before a buyer books a call.</p>' ),
                array( 'id' => 'who-it-fits', 'heading' => 'Who managed IT support is a good fit for', 'html' => '<p>Good commercial content should help the reader self-qualify quickly. That means naming the situations where the service makes sense, the common operational pain points, and the situations where another option may be more appropriate.</p><p>This creates trust because it sounds like guidance, not pressure. A decision-maker reading the article should be able to say, “yes, this sounds like our situation,” or “no, we need something else,” without guessing.</p><p>That kind of clarity is especially useful in B2B or service buying, where the real risk is not only cost but also operational friction after purchase. Teams often need to know whether they are buying basic responsiveness, strategic oversight, or a deeper support model with monitoring and escalation discipline.</p><p>It is also helpful to name the internal realities that usually trigger the search for managed IT support: a small internal team, inconsistent response times, unclear ownership during incidents, or the need for steadier support without building a full in-house function.</p>' ),
                array( 'id' => 'how-to-compare', 'heading' => 'How to compare managed IT support options without wasting time', 'html' => '<p>Look at process clarity, timeline, support model, and what the buyer is expected to prepare internally. These details matter more than vague claims because they show whether the provider can actually deliver in your context.</p><p>For service buyers, comparison becomes easier when the article translates features into practical buying questions: what will the handoff look like, who owns follow-up, how is scope controlled, what happens during escalation, and what will the reader need to do next?</p><p>When an article frames those questions well, it becomes more than content. It becomes part of the qualification process and helps the buyer judge fit before sales friction begins.</p>' ),
                array( 'id' => 'mistakes', 'heading' => 'Common mistakes buyers should avoid', 'html' => '<p>The most common mistake is choosing based on broad claims instead of fit, scope, and next-step clarity. Another is skipping the support or handoff model and discovering later that the operational burden still falls on the buyer.</p><p>A useful article should make these tradeoffs visible before the reader reaches out. It should also acknowledge that not every buyer needs the same scope, timing, or operating model, especially when uptime expectations and support responsibility differ across teams.</p><p>It is also worth asking what the ongoing relationship will look like after the initial onboarding period. A provider may sound responsive during sales, but the article should help the reader think about support cadence, escalation ownership, and how practical communication will work once the service is live.</p><p>Even one extra operational question can reveal whether the service model is realistic for your team.</p><p>That is what turns a service article into a trustworthy commercial asset instead of a thin SEO page. It replaces filler with a decision framework the buyer can actually use.</p>' ),
            ),
            'table_heading'       => 'Quick comparison framework',
            'table_rows'          => array(
                array( 'criterion' => 'Fit', 'check' => 'Does managed IT support match your current need and team maturity?', 'why' => 'Avoids buying the wrong scope' ),
                array( 'criterion' => 'Process', 'check' => 'Is the delivery path clear and specific?', 'why' => 'Builds trust and reduces friction' ),
                array( 'criterion' => 'Support', 'check' => 'Who owns follow-up and ongoing help?', 'why' => 'Prevents hidden operational gaps' ),
            ),
            'tip_title'           => 'Practical note',
            'tip_html'            => '<p>If the article cannot explain fit, process, and next step in plain language, it is not ready to convert a serious buyer.</p>',
            'faq'                 => array(
                array( 'question' => 'How do I know this service is the right fit?', 'answer' => 'Look for a clear match between your problem, the process, and the expected deliverables.' ),
                array( 'question' => 'What should I compare first?', 'answer' => 'Compare fit, process clarity, timeline, and support model before looking at broad claims.' ),
                array( 'question' => 'What is the best next step if I am unsure?', 'answer' => 'Use the contact or consultation path to clarify scope before making a commitment.' ),
            ),
            'cta_heading'         => 'Next step: turn the article into a real buying decision',
            'cta_body'            => 'Use the service page for fit details, then contact the team with the exact questions that came up while comparing options.',
            'cta_primary_label'   => 'View the service details',
            'cta_primary_url'     => (string) ( $urls['service'] ?? '' ),
            'cta_secondary_label' => 'Request a consultation',
            'cta_secondary_url'   => (string) ( $urls['contact'] ?? '' ),
        );
    }

    private static function render_shell( array $contract, array $content ): string {
        $direction = $contract['direction'];
        $wrapper   = (string) $contract['brand_profile']['wrapper_class'];
        $palette   = (array) ( $contract['brand_profile']['style_palette'] ?? array() );
        $title     = $contract['title'];
        $focus     = $contract['focus_keyphrase'];
        $intro_tag = $contract['language'] === 'he' ? 'תשובה קצרה:' : 'Quick answer:';
        $toc_title = $contract['language'] === 'he' ? 'מה תמצאו במדריך' : 'What this guide covers';
        $faq_title = $contract['language'] === 'he' ? 'שאלות נפוצות על ' . $focus : 'Frequently asked questions about ' . $focus;
        $cta_id    = 'cta';

        $sections = (array) ( $content['sections'] ?? array() );
        $toc_items = array();
        $body_sections = '';
        foreach ( $sections as $section ) {
            $toc_items[] = '<li><a href="#' . esc_attr( (string) $section['id'] ) . '">' . esc_html( (string) $section['heading'] ) . '</a></li>';
            $body_sections .= '<section id="' . esc_attr( (string) $section['id'] ) . '" class="acb-section"><h2>' . esc_html( (string) $section['heading'] ) . '</h2>' . (string) $section['html'] . '</section>';
        }
        $toc_items[] = '<li><a href="#comparison-table">' . esc_html( (string) ( $content['table_heading'] ?? 'Comparison' ) ) . '</a></li>';
        $toc_items[] = '<li><a href="#faq">' . esc_html( $faq_title ) . '</a></li>';
        $toc_items[] = '<li><a href="#' . $cta_id . '">' . ( $contract['language'] === 'he' ? 'השלב הבא' : 'Next step' ) . '</a></li>';

        $rows = '';
        foreach ( (array) ( $content['table_rows'] ?? array() ) as $row ) {
            $rows .= '<tr><td>' . esc_html( (string) ( $row['criterion'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $row['check'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $row['why'] ?? '' ) ) . '</td></tr>';
        }

        $faq_cards = '';
        foreach ( (array) ( $content['faq'] ?? array() ) as $item ) {
            $faq_cards .= '<div class="acb-faq-card"><h3>' . esc_html( (string) ( $item['question'] ?? '' ) ) . '</h3><p>' . esc_html( (string) ( $item['answer'] ?? '' ) ) . '</p></div>';
        }

        $style = '<style>.' . $wrapper . '{direction:' . esc_attr( $direction ) . ';max-width:960px;margin:0 auto;padding:32px 20px;background:' . esc_attr( (string) ( $palette['bg'] ?? '#fff' ) ) . ';color:' . esc_attr( (string) ( $palette['text'] ?? '#1b2430' ) ) . ';font-family:Arial,sans-serif;line-height:1.8}.acb-hero,.acb-summary,.acb-toc,.acb-tip,.acb-cta,.acb-table-wrap,.acb-faq-grid{border-radius:18px}.acb-hero{background:linear-gradient(135deg,#f6f8fb,#ffffff);padding:28px;margin-bottom:24px}.acb-hero h1{margin:0 0 12px;font-size:2.2rem}.acb-subtitle{font-size:1.1rem;margin:0 0 14px}.acb-promise{font-weight:700}.acb-summary{background:#fff;padding:20px;border:1px solid #dfe6ee;margin-bottom:20px}.acb-toc{background:#fff;padding:18px;border:1px solid #dfe6ee;margin-bottom:24px}.acb-toc ul{margin:0;padding-' . ( $direction === 'rtl' ? 'right' : 'left' ) . ':18px}.acb-section{margin-bottom:24px}.acb-table-wrap{overflow:auto;background:#fff;padding:18px;border:1px solid #dfe6ee;margin-bottom:24px}.acb-table{width:100%;border-collapse:collapse}.acb-table th,.acb-table td{border-bottom:1px solid #eee;padding:12px;text-align:' . ( $direction === 'rtl' ? 'right' : 'left' ) . ';vertical-align:top}.acb-tip{background:#f6f8fb;border-' . ( $direction === 'rtl' ? 'right' : 'left' ) . ':4px solid ' . esc_attr( (string) ( $palette['accent'] ?? '#234d7c' ) ) . ';padding:18px;margin-bottom:24px}.acb-faq-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:24px}.acb-faq-card{background:#fff;border:1px solid #dfe6ee;border-radius:16px;padding:16px}.acb-cta{background:#1f2f43;color:#fff;padding:24px}.acb-button-group{display:flex;flex-wrap:wrap;gap:12px;margin-top:16px}.acb-button{display:inline-block;background:' . esc_attr( (string) ( $palette['accent'] ?? '#234d7c' ) ) . ';color:#fff;text-decoration:none;padding:12px 18px;border-radius:999px;font-weight:700}.acb-button.acb-button-secondary{background:#fff;color:#1f2f43}@media (max-width:640px){.acb-hero h1{font-size:1.7rem}.acb-button-group{flex-direction:column}}</style>';

        return '<!-- wp:html -->'
            . $style
            . '<div class="' . esc_attr( $wrapper ) . '">'
            . '<section class="acb-hero"><img src="https://example.local/hero.jpg" alt="' . esc_attr( (string) ( $content['hero_alt'] ?? $focus ) ) . '" /><h1>' . esc_html( $title ) . '</h1><p class="acb-subtitle">' . esc_html( (string) ( $content['subtitle'] ?? '' ) ) . '</p><p class="acb-promise">' . esc_html( (string) ( $contract['reader_promise'] ?? '' ) ) . '</p></section>'
            . '<section class="acb-summary"><strong>' . esc_html( $intro_tag ) . '</strong><p>' . esc_html( (string) ( $content['summary'] ?? '' ) ) . '</p></section>'
            . '<nav class="acb-toc" aria-label="Table of contents"><strong>' . esc_html( $toc_title ) . '</strong><ul>' . implode( '', $toc_items ) . '</ul></nav>'
            . $body_sections
            . '<section id="comparison-table" class="acb-table-wrap"><h2>' . esc_html( (string) ( $content['table_heading'] ?? 'Comparison' ) ) . '</h2><table class="acb-table"><thead><tr><th>' . ( $direction === 'rtl' ? 'מה בודקים' : 'Check' ) . '</th><th>' . ( $direction === 'rtl' ? 'איך בודקים' : 'How to review' ) . '</th><th>' . ( $direction === 'rtl' ? 'למה זה חשוב' : 'Why it matters' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></section>'
            . '<aside class="acb-tip"><h2>' . esc_html( (string) ( $content['tip_title'] ?? 'Practical note' ) ) . '</h2>' . (string) ( $content['tip_html'] ?? '' ) . '</aside>'
            . '<section id="faq"><h2>' . esc_html( $faq_title ) . '</h2><div class="acb-faq-grid">' . $faq_cards . '</div></section>'
            . '<section id="' . $cta_id . '" class="acb-cta"><h2>' . esc_html( (string) ( $content['cta_heading'] ?? '' ) ) . '</h2><p>' . esc_html( (string) ( $content['cta_body'] ?? '' ) ) . '</p><div class="acb-button-group"><a class="acb-button" href="' . esc_url( (string) ( $content['cta_primary_url'] ?? '' ) ) . '">' . esc_html( (string) ( $content['cta_primary_label'] ?? '' ) ) . '</a><a class="acb-button acb-button-secondary" href="' . esc_url( (string) ( $content['cta_secondary_url'] ?? '' ) ) . '">' . esc_html( (string) ( $content['cta_secondary_label'] ?? '' ) ) . '</a></div></section>'
            . '</div><!-- /wp:html -->';
    }

    private static function default_reader_promise( string $language, string $focus ): string {
        return $language === 'he'
            ? 'תוך כמה דקות תדעו איך לבחור ' . $focus . ' לפי התאמה אמיתית לצורך שלכם.'
            : 'In a few minutes, you will know how to evaluate ' . $focus . ' with clearer buyer criteria.';
    }
}

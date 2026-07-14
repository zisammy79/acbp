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
        if ( $client === 'fresco' ) {
            return array(
                'customer'      => 'Fresco',
                'wrapper_class' => 'fresco-guide-container',
                'brand_voice'   => 'עברית ישראלית טבעית, חמה, מקצועית, לא מתלהבת מדי, עם ביטחון של מותג קפה מומחה.',
                'style_palette' => array( 'bg' => '#fcfaf7', 'accent' => '#c98f49', 'text' => '#2a2118' ),
                'allowed_urls'  => array(
                    'product'  => (string) ( $research_packet['allowed_urls']['product'] ?? 'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/' ),
                    'category' => (string) ( $research_packet['allowed_urls']['category'] ?? 'https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/' ),
                    'faq'      => (string) ( $research_packet['allowed_urls']['faq'] ?? 'https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/' ),
                    'shop'     => (string) ( $research_packet['shop_url'] ?? 'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/' ),
                    'contact'  => (string) ( $research_packet['contact_url'] ?? 'https://fresco.cafe/%d7%a6%d7%95%d7%a8-%d7%a7%d7%a9%d7%a8/' ),
                ),
                'cta_style'     => 'warm brand CTA with product/shop and contact action',
                'cms_target'    => 'wordpress_gutenberg',
                'prohibited_claims' => array( 'unsupported health claims' ),
            );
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
        if ( $contract['brand_profile']['customer'] === 'Fresco' ) {
            return self::fresco_fallback( $contract );
        }
        return self::generic_service_fallback( $contract );
    }

    private static function fresco_fallback( array $contract ): array {
        $urls = $contract['allowed_urls'];
        return array(
            'subtitle'            => 'בחירה חכמה יותר לקפה ראשון, למתנה או להשוואה בין פרופילי טעם בבית.',
            'summary'             => 'אם המטרה היא להבין איזה קפה מתאים לכם בלי להתחייב מיד לשקית גדולה, מארז טעימות קפה הוא הדרך הפשוטה והמדויקת ביותר להשוות בין גוף, חומציות, ארומה וסיומת בקצב שלכם.',
            'hero_alt'            => 'מארז טעימות קפה של Fresco עם שקיות קפה לטעימה וכוסות מוכנות להשוואה',
            'seo_title'           => 'מארז טעימות קפה: איך לבחור מארז שבאמת מתאים לטעם שלכם',
            'meta_description'    => 'מדריך פרקטי לבחירת מארז טעימות קפה עם השוואת פרופילי טעם, טיפים לטעימה וקישורים רלוונטיים של Fresco.',
            'slug_recommendation' => $contract['slug_recommendation'],
            'sections'            => array(
                array( 'id' => 'what-is', 'heading' => 'מה כולל מארז טעימות קפה טוב', 'html' => '<p>מארז טעימות קפה טוב לא נמדד רק בכמות השקיות. הוא צריך לעזור להבין הבדלים אמיתיים בין תערובות, דרגות קלייה וסגנונות טעם. המטרה היא לא “לקבל כמה דוגמיות”, אלא לקבל נקודת פתיחה חכמה לבחירת קפה שתהנו ממנו גם בשגרה.</p><p>במארז איכותי כל דוגמה צריכה להוביל למסקנה: האם אתם נמשכים יותר לפרופיל שוקולדי ועגול, לפרופיל פירותי ובהיר, או לקפה מאוזן שמתאים למגוון רחב של שיטות חליטה. בלי ההבדלה הזו, הטעימה נשארת חוויה נחמדה אבל לא ממש כלי החלטה.</p><p>ב-Fresco אפשר להתחיל ממוצר אחד מרכזי כמו <a href="' . esc_url( (string) ( $urls['product'] ?? '' ) ) . '">מוצר טעימה מוביל</a> ולהמשיך להשוואה ב<a href="' . esc_url( (string) ( $urls['category'] ?? '' ) ) . '">קטגוריית הקפה</a>. המעבר בין המארז לבין עמודי הקטגוריה עוזר להבין איזה כיוון שווה לבדוק גם בהזמנה הבאה.</p>' ),
                array( 'id' => 'who-fits', 'heading' => 'למי המארז הזה מתאים במיוחד', 'html' => '<p>מארז טעימות קפה מתאים למי שרוצים לבחור קפה ראשון בצורה חכמה, למי שמחפשים מתנה עם ערך אמיתי, ולמי שרוצים להבין אם הם מעדיפים גוף מלא או פרופיל פירותי ונקי יותר.</p><p>זו גם דרך טובה לבדוק התאמה בין תערובת לשיטת חליטה בלי לרכוש כמות גדולה מראש. אם אתם מכינים בבית אספרסו, פילטר או מקינטה, המארז עוזר לזהות לא רק מה “טעים”, אלא מה מתאים באמת לאופן שבו אתם שותים קפה.</p><p>למי שמחפשים מתנה, זה פתרון טוב יותר משקית יחידה שנבחרת לפי שם או אריזה. מתנה כזו יוצרת חוויית גילוי: הנמען משווה, בודק ומבין איזה פרופיל טעם מדבר אליו, במקום רק לפתוח מוצר אחד ולקוות שהוא יתאים.</p>' ),
                array( 'id' => 'how-to-taste', 'heading' => 'איך טועמים נכון כדי להבין מה באמת אהבתם', 'html' => '<p>כדי שהטעימה תהיה שימושית, הכינו כל דוגמה באותו יחס קפה-מים, באותה טמפרטורת מים ובאותו זמן מיצוי ככל האפשר. ברגע שמשנים שיטה בין כוס לכוס, קשה להבין אם אהבתם את הקפה או רק את אופן ההכנה.</p><p>במהלך הטעימה שימו לב לארומה, לחומציות, לגוף ולסיומת. קפה עם גוף מלא ירגיש עשיר ועגול יותר, בעוד שקפה פירותי או פרחוני יבלוט בארומה פתוחה יותר ובסיומת נקייה. אם אתם טועמים לצד חלב, התחילו קודם בטעימה נקייה, ורק אחר כך השוו איך כל דוגמה מתנהגת במשקה חלבי.</p><p>כדאי גם לרשום הערה קצרה על כל דוגמה: “עגול”, “פתוח”, “שוקולדי”, “חומצי”, “מתאים לחלב”. הרשימה הקטנה הזו הופכת את סוף הטעימה למדויק בהרבה, כי הבחירה הסופית מתבססת על זיכרון קונקרטי ולא על תחושה כללית.</p>' ),
                array( 'id' => 'freshness', 'heading' => 'טעויות נפוצות וחשיבות הטריות בזמן הטעימה', 'html' => '<p>הטעות הנפוצה ביותר היא להכין כל דוגמה בשיטה שונה או להשאיר את כל השקיות פתוחות זמן רב מדי. כך מאבדים ארומה ויכולת השוואה אמינה, במיוחד כשמנסים להבדיל בין תערובת שוקולדית, פירותית או פרחונית יותר.</p><p>שמירה על טריות חיונית כדי להרגיש באמת את ההבדל בין הדוגמאות. ברגע שקפה טחון או פולים נחשפים לאוויר לאורך זמן, התווים העדינים נחלשים וההשוואה נעשית שטוחה יותר. אם לא טועמים הכול בבת אחת, סגרו כל דוגמית היטב וחזרו לטעימה בהקדם.</p><p>עוד טעות היא לחפש “מנצח” מהר מדי. לפעמים הכוס הכי בולטת בלגימה הראשונה פחות נעימה בשתייה שלמה, ואילו כוס מאוזנת יותר מתאימה הרבה יותר לקפה יומיומי. הטעימה צריכה לעזור להבין שימוש אמיתי, לא רק אפקט ראשוני.</p>' ),
                array( 'id' => 'next-step', 'heading' => 'איך מחליטים מה להזמין אחרי הטעימה', 'html' => '<p>אל תשאלו רק מה היה הכי טעים בלגימה הראשונה. שאלו גם איזה קפה תרצו לשתות בבוקר, מה עבד טוב יותר עם חלב, ואיזה פרופיל טעם נשאר מאוזן לאורך הכוס. זו הדרך להפוך טעימה להזמנה חכמה באמת.</p><p>אם שתי דוגמאות מצאו חן בעיניכם, בדקו מי מהן מתאימה יותר לשגרה: איזו מהן קל יותר לשתות לאורך שבוע, איזו משאירה סיומת נעימה, ואיזו תרגיש נכונה גם כשאין לכם זמן “לטקס טעימה” אלא רק לכוס טובה בבוקר.</p><p>מומלץ גם לבחור לפי התאמה לשימוש בפועל: אספרסו יומי, פילטר רגוע אחר הצהריים, או מתנה שמציגה טווח רחב ומעניין של טעמים. ההחלטה הזו עוזרת להפוך רשמי טעימה לבחירת מוצר ברורה.</p><p>אם נשארתם בין שני כיוונים, עברו שוב על <a href="' . esc_url( (string) ( $urls['faq'] ?? '' ) ) . '">שאלות ותשובות</a> או פנו דרך <a href="' . esc_url( (string) ( $urls['contact'] ?? '' ) ) . '">עמוד יצירת הקשר</a>. התייעצות קצרה אחרי טעימה טובה יכולה לחסוך בחירה פחות מדויקת בהזמנה הגדולה הבאה.</p>' ),
            ),
            'table_heading'       => 'טבלת טעימה מהירה להשוואה בין הדוגמאות',
            'table_rows'          => array(
                array( 'criterion' => 'ארומה', 'check' => 'תווים שוקולדיים, אגוזיים, פירותיים או פרחוניים', 'why' => 'הרושם הראשון של הכוס' ),
                array( 'criterion' => 'גוף', 'check' => 'קל, בינוני או עשיר', 'why' => 'איך הקפה מרגיש בפה' ),
                array( 'criterion' => 'חומציות', 'check' => 'נמוכה, רכה או בולטת', 'why' => 'רעננות והתאמה לשתייה נקייה' ),
                array( 'criterion' => 'סיומת', 'check' => 'קצרה, מתוקה או יבשה', 'why' => 'מה נשאר אחרי הלגימה' ),
            ),
            'tip_title'           => 'טיפ Fresco לטעימה מדויקת יותר',
            'tip_html'            => '<p>טעמו לכל היותר שתיים או שלוש דוגמאות באותו סבב. מעבר לכך החך מתעייף, וההבדלים בין תערובת לתערובת נעשים פחות ברורים.</p>',
            'faq'                 => array(
                array( 'question' => 'מה היתרון של מארז טעימות קפה על פני שקית אחת גדולה?', 'answer' => 'הוא מאפשר להבין מה באמת מתאים לטעם שלכם לפני שמתחייבים לקנייה קבועה.' ),
                array( 'question' => 'האם מארז טעימות קפה מתאים גם כמתנה?', 'answer' => 'כן, במיוחד כשהוא נותן חוויית השוואה אמיתית ולא רק אריזה יפה.' ),
                array( 'question' => 'איך בוחרים תערובת להמשך אחרי הטעימה?', 'answer' => 'בחרו את הקפה שהרגיש גם טעים וגם ישים לשתייה היומיומית שלכם.' ),
                array( 'question' => 'מה חשוב לבדוק אם מכינים את כל הדוגמאות בבית?', 'answer' => 'יחס קפה-מים, טמפרטורת מים ועובי טחינה עקביים.' ),
            ),
            'cta_heading'         => 'השלב הבא: לבחור מארז טעימות קפה שמתאים בדיוק לשגרה שלכם',
            'cta_body'            => 'עברו על המוצרים והקטגוריות של Fresco ובחרו מארז או תערובת שמדברים לפרופיל הטעם שאהבתם.',
            'cta_primary_label'   => 'לצפייה במוצרי Fresco',
            'cta_primary_url'     => (string) ( $urls['shop'] ?? '' ),
            'cta_secondary_label' => 'התייעצות לפני הזמנה',
            'cta_secondary_url'   => (string) ( $urls['contact'] ?? '' ),
        );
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

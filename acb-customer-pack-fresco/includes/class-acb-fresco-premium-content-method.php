<?php
/**
 * Premium Fresco content method for future Hebrew commercial article generation.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Fresco_Premium_Content_Method {

    const METHOD_VERSION = '2026-06-18-fresco-premium-method-v1';

    const DEFAULT_GEMINI_ROLE = 'generate_native_hebrew_article';

    const GEMINI_ROLES = array(
        'generate_native_hebrew_article',
        'rewrite_to_native_hebrew',
        'premium_visual_html_pass',
        'coffee_expertise_enrichment',
        'reader_experience_rewrite',
        'aesthetic_article_review',
        'commercial_asset_review',
        'targeted_repair_from_gate_failures',
    );

    public static function supports( array $base_payload, array $effective_values = array() ): bool {
        self::load_universal_dependencies();
        $client   = sanitize_text_field( (string) ( $base_payload['client'] ?? '' ) );
        $language = sanitize_text_field( (string) ( $effective_values['content_language'] ?? 'Hebrew' ) );
        return $client === 'fresco' && strtolower( $language ) === 'hebrew';
    }

    public static function gemini_cli_status(): array {
        self::load_universal_dependencies();
        if ( class_exists( 'ACB_Gemini_CLI_Runner' ) ) {
            $probe = ACB_Gemini_CLI_Runner::probe();
            return array(
                'found'                => ! empty( $probe['available'] ),
                'binary'               => (string) ( $probe['binary_path'] ?? '' ),
                'roles'                => self::GEMINI_ROLES,
                'runtime_classification' => (string) ( $probe['classification'] ?? 'unknown' ),
            );
        }
        $binary = trim( (string) shell_exec( 'command -v gemini 2>/dev/null' ) );
        return array( 'found' => $binary !== '', 'binary' => $binary, 'roles' => self::GEMINI_ROLES );
    }

    public static function build_brief( array $base_payload, array $research_packet = array(), array $effective_values = array() ): array {
        $focus       = (string) ( $base_payload['seo']['focus_keyphrase'] ?? $base_payload['seo']['focus'] ?? 'מארז טעימות קפה' );
        $topic       = (string) ( $base_payload['title'] ?? 'מדריך: מארז טעימות קפה' );
        $slug        = (string) ( $base_payload['slug'] ?? 'marez-teimot-cafe' );
        $allowed     = self::normalize_allowed_links( $research_packet, $base_payload );
        $facts       = self::topic_facts( $focus, $research_packet );
        $contact_url = (string) ( $research_packet['contact_url'] ?? 'https://fresco.cafe/%d7%a6%d7%95%d7%a8-%d7%a7%d7%a9%d7%a8/' );
        $shop_url    = (string) ( $research_packet['shop_url'] ?? 'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/' );

        return array(
            'topic'                 => $topic,
            'focus_keyphrase'       => $focus,
            'slug_recommendation'   => $slug,
            'target_reader'         => (string) ( $research_packet['target_reader'] ?? 'קונים שרוצים לבחור קפה בצורה חכמה, בלי ליפול על שקית שלא מתאימה לטעם או לשיטת ההכנה.' ),
            'search_intent'         => (string) ( $research_packet['search_intent'] ?? 'לבחור מארז טעימות קפה שיעזור להבין איזה פרופיל טעם מתאים בבית או כמתנה.' ),
            'buyer_intent'          => (string) ( $research_packet['buyer_intent'] ?? 'לבחור מארז ראשון או מתנה עם ביטחון, השוואה ברורה וקישור למוצר/קטגוריה רלוונטיים.' ),
            'brand_voice'           => 'עברית ישראלית טבעית, חמה, מקצועית, לא מתלהבת מדי, עם ביטחון של מותג קפה מומחה.',
            'reader_promise'        => 'תוך כמה דקות תדעו איך לבחור מארז טעימות קפה לפי טעם, סגנון חליטה ומטרת הקנייה.',
            'allowed_urls'          => $allowed,
            'disallowed_urls'       => array( '#', 'http://example.com', 'https://example.com' ),
            'required_components'   => array(
                'scoped_css',
                'rtl_branded_wrapper',
                'hero_image',
                'h1',
                'subtitle',
                'summary_box',
                'toc',
                'practical_table',
                'expert_tip_box',
                'faq_cards',
                'cta_section',
                'cta_buttons',
            ),
            'known_product_facts'   => $facts,
            'coffee_expertise_terms'=> self::coffee_terms_for_topic( $focus ),
            'seo_requirements'      => array(
                'focus_in_title'       => true,
                'focus_in_meta'        => true,
                'focus_in_intro'       => true,
                'focus_in_h2'          => true,
                'focus_in_image_alt'   => true,
                'focus_in_summary_cta' => true,
            ),
            'visual_requirements'   => array(
                'rtl'            => true,
                'no_javascript'  => true,
                'scoped_css'     => true,
                'gutenberg_safe' => true,
            ),
            'contact_url'           => $contact_url,
            'shop_url'              => $shop_url,
            'whatsapp_url'          => (string) ( $research_packet['whatsapp_url'] ?? '' ),
            'method_version'        => self::METHOD_VERSION,
        );
    }

    public static function generate_article( array $research_packet, array $effective_values, array $base_payload, array $options = array() ) {
        self::load_universal_dependencies();
        if ( class_exists( 'ACB_Premium_Content_Method' ) ) {
            $research_packet['customer'] = 'Fresco';
            $research_packet['domain']   = 'coffee';
            $research_packet['language'] = 'he';
            return ACB_Premium_Content_Method::generate_article( $research_packet, $effective_values, $base_payload, $options );
        }
        return new WP_Error( 'PREMIUM_METHOD_UNAVAILABLE', 'Universal premium method class is not loaded.' );
    }

    private static function load_universal_dependencies(): void {
        // Parent-plugin universal content classes; absent when the pack is
        // activated standalone (every call site class_exists()-guards).
        if ( ! defined( 'ACB_PLUGIN_DIR' ) ) {
            return;
        }
        foreach ( array(
            ACB_PLUGIN_DIR . 'includes/content/class-acb-gemini-cli-runner.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-content-language-profile.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-content-domain-profile.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-premium-content-method.php',
            ACB_PLUGIN_DIR . 'includes/content/class-acb-premium-content-quality-gate.php',
        ) as $file ) {
            if ( is_readable( $file ) ) {
                require_once $file;
            }
        }
    }

    private static function run_gemini_stage( array $brief, string $role ) {
        $binary = self::gemini_cli_status()['binary'] ?? '';
        if ( $binary === '' ) {
            return new WP_Error( 'GEMINI_CLI_UNAVAILABLE', 'Gemini CLI binary not found.' );
        }

        $prompt = self::build_gemini_prompt( $brief, $role );
        $command = 'timeout 25s ' . escapeshellcmd( $binary ) . ' --approval-mode plan --output-format json -p ' . escapeshellarg( $prompt );
        $output  = array();
        $status  = 0;
        exec( $command . ' 2>&1', $output, $status );
        $raw = trim( implode( "\n", $output ) );
        if ( $status !== 0 || $raw === '' ) {
            return new WP_Error( 'GEMINI_CLI_FAILED', 'Gemini CLI returned no usable output.' );
        }

        $decoded = self::extract_json_payload( $raw );
        if ( ! is_array( $decoded ) ) {
            return new WP_Error( 'GEMINI_CLI_INVALID_JSON', 'Gemini CLI did not return valid JSON.' );
        }

        foreach ( array( 'subtitle', 'summary', 'sections', 'faq', 'cta', 'hero_alt' ) as $required ) {
            if ( empty( $decoded[ $required ] ) ) {
                return new WP_Error( 'GEMINI_CLI_INCOMPLETE', 'Gemini CLI response missing ' . $required . '.' );
            }
        }

        return $decoded;
    }

    private static function build_gemini_prompt( array $brief, string $role ): string {
        $payload = array(
            'role'                  => $role,
            'topic'                 => $brief['topic'],
            'focus_keyphrase'       => $brief['focus_keyphrase'],
            'target_reader'         => $brief['target_reader'],
            'search_intent'         => $brief['search_intent'],
            'buyer_intent'          => $brief['buyer_intent'],
            'brand_voice'           => $brief['brand_voice'],
            'reader_promise'        => $brief['reader_promise'],
            'allowed_urls'          => $brief['allowed_urls'],
            'disallowed_urls'       => $brief['disallowed_urls'],
            'required_components'   => $brief['required_components'],
            'known_product_facts'   => $brief['known_product_facts'],
            'coffee_expertise_terms'=> $brief['coffee_expertise_terms'],
            'output_requirements'   => array(
                'native_israeli_hebrew' => true,
                'no_javascript'         => true,
                'no_global_css'         => true,
                'no_placeholders'       => true,
                'no_duplicate_headings' => true,
                'fresco_links_only'     => true,
                'output_json_schema'    => array(
                    'seo_title'           => 'string',
                    'meta_description'    => 'string',
                    'slug_recommendation' => 'string',
                    'subtitle'            => 'string',
                    'summary'             => 'string',
                    'hero_alt'            => 'string',
                    'sections'            => array(
                        array(
                            'id'      => 'string',
                            'heading' => 'string',
                            'html'    => 'string',
                        ),
                    ),
                    'table'               => array(
                        'heading' => 'string',
                        'rows'    => array(),
                    ),
                    'tip_box'             => array(
                        'title' => 'string',
                        'html'  => 'string',
                    ),
                    'faq'                 => array(
                        array(
                            'question' => 'string',
                            'answer'   => 'string',
                        ),
                    ),
                    'cta'                 => array(
                        'heading' => 'string',
                        'body'    => 'string',
                        'primary_label' => 'string',
                        'primary_url' => 'string',
                        'secondary_label' => 'string',
                        'secondary_url' => 'string',
                    ),
                ),
            ),
        );

        return "Return JSON only.\n" . wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }

    private static function extract_json_payload( string $raw ): ?array {
        $decoded = json_decode( $raw, true );
        if ( is_array( $decoded ) ) {
            return $decoded;
        }

        if ( preg_match( '/\{.*\}/s', $raw, $match ) ) {
            $decoded = json_decode( $match[0], true );
            if ( is_array( $decoded ) ) {
                return $decoded;
            }
        }

        return null;
    }

    private static function deterministic_fallback_content( array $brief ): array {
        $focus      = $brief['focus_keyphrase'];
        $product    = $brief['allowed_urls']['product'] ?? $brief['shop_url'];
        $category   = $brief['allowed_urls']['category'] ?? $brief['shop_url'];
        $faq_url    = $brief['allowed_urls']['faq'] ?? $brief['contact_url'];
        $shop_url   = $brief['shop_url'];
        $contact    = $brief['contact_url'];

        return array(
            'seo_title'           => 'מארז טעימות קפה: איך לבחור מארז שבאמת מתאים לטעם שלכם',
            'meta_description'    => 'מדריך פרקטי לבחירת מארז טעימות קפה עם השוואת פרופילי טעם, טיפים לטעימה וקישורים רלוונטיים של Fresco.',
            'slug_recommendation' => $brief['slug_recommendation'],
            'subtitle'            => 'בחירה חכמה יותר לקפה ראשון, למתנה או להשוואה בין פרופילי טעם בבית.',
            'summary'             => 'אם המטרה היא להבין איזה קפה מתאים לכם בלי להתחייב מיד לשקית גדולה, מארז טעימות קפה הוא הדרך הפשוטה והמדויקת ביותר להשוות בין גוף, חומציות, ארומה וסיומת בקצב שלכם.',
            'hero_alt'            => 'מארז טעימות קפה של Fresco עם שקיות קפה לטעימה וכוסות מוכנות להשוואה',
            'sections'            => array(
                array(
                    'id'      => 'what-is',
                    'heading' => 'מה כולל מארז טעימות קפה טוב',
                    'html'    => '<p>מארז טעימות קפה טוב לא נמדד רק בכמות השקיות. הוא צריך לעזור להבין הבדלים אמיתיים בין תערובות, דרגות קלייה וסגנונות טעם. לכן כדאי לחפש מארז שמייצר השוואה ברורה בין קפה שוקולדי ועגול יותר לבין קפה פירותי או פרחוני, ולא רק אוסף מקרי של מוצרים.</p><p>במארז איכותי כל דוגמה צריכה לשרת החלטה: האם אתם מחפשים קפה יומיומי לאספרסו, קפה רך ונעים לפילטר, או מתנה שמציגה טווח רחב של ארומות. כשמבינים את התפקיד של כל דוגמית, הטעימה הופכת מתהליך נחמד לכלי בחירה אמיתי.</p><p>ב-Fresco אפשר להתחיל ממוצר אחד מרכזי כמו <a href="' . esc_url( $product ) . '">מארז/מוצר מומלץ לטעימה</a> ולהמשיך להשוואה ב<a href="' . esc_url( $category ) . '">קטגוריית הקפה</a> כדי להבין איזה כיוון טעים לכם לאורך זמן.</p>',
                ),
                array(
                    'id'      => 'who-is-it-for',
                    'heading' => 'למי המארז הזה מתאים במיוחד',
                    'html'    => '<p>מארז טעימות קפה מתאים לשלושה מצבים נפוצים: כשקונים קפה ראשון ורוצים להימנע מהימור, כשמחפשים מתנה עם ערך אמיתי ולא רק אריזה יפה, וכשרוצים להבין אם אתם נמשכים יותר לאספרסו עם גוף מלא או לכוס נקייה עם חומציות מאוזנת.</p><p>לקוראים שכבר שותים קפה בבית, זה גם כלי טוב לבדיקת התאמה בין תערובת לשיטת חליטה: אספרסו, מקינטה, פילטר או V60. במקום לעבור ישר לשקית של קילו, אפשר להבין דרך כמה טעימות אם אתם אוהבים סיומת מתוקה-שוקולדית או פתיחה בהירה ופירותית יותר.</p><p>בהקשר של מתנה, מארז שעוזר לאדם השני לגלות משהו על הטעם שלו תמיד חזק יותר ממוצר שנבחר רק לפי שם יפה. זו בחירה שמרגישה גם אישית וגם שימושית.</p>',
                ),
                array(
                    'id'      => 'how-to-taste',
                    'heading' => 'איך טועמים נכון כדי להבין מה באמת אהבתם',
                    'html'    => '<p>כדי שהטעימה תהיה שימושית, הכינו כל דוגמה באותו יחס קפה-מים, באותה טמפרטורת מים ובאותו זמן מיצוי ככל האפשר. כך אפשר לזהות אם ההבדל מגיע מהקפה עצמו ולא משינוי בשיטה.</p><p>במהלך הטעימה שימו לב לארומה, לחומציות, לגוף ולסיומת. קפה עם גוף מלא ירגיש עשיר ועגול יותר, בעוד שקפה פירותי או פרחוני יבלוט בארומה פתוחה ובסיומת נקייה יותר.</p><p>אם אתם טועמים עם חלב, כדאי לטעום קודם נקי ורק אחר כך עם חלב. כך תדעו אם הקפה נעים בזכות המתיקות הטבעית שלו או רק משום שהחלב ריכך מרירות או חומציות בולטת מדי.</p>',
                ),
                array(
                    'id'      => 'mistakes-and-freshness',
                    'heading' => 'טעויות נפוצות וחשיבות הטריות בזמן הטעימה',
                    'html'    => '<p>הטעות הנפוצה ביותר היא לטעום כל דוגמה בשיטה אחרת או בזמנים שונים לגמרי. במקרה כזה קשה לדעת אם אתם מעדיפים תערובת מסוימת או שפשוט חליטה אחת יצאה מוצלחת יותר. גם פתיחה מוקדמת של כל השקיות פוגעת בארומה ומטשטשת את ההבדלים שדווקא רציתם לזהות.</p><p>שמירה על טריות חשובה במיוחד במארזי טעימה. ברגע שהקפה נחשף לאוויר, תווים עדינים כמו פרחוניות, מתיקות או חומציות נקייה נחלשים. אם אתם לא טועמים את הכול בבת אחת, סגרו כל דוגמית היטב והמשיכו לטעימה השוואתית קרובה ככל האפשר.</p><p>שווה גם לרשום שתי מילים על כל כוס: “עגול”, “פירותי”, “מתאים לחלב”, “סיומת קצרה” או “ארומה פתוחה”. רשימה קטנה כזו עוזרת לבחור אחר כך מתוך החנות בלי להסתמך על זיכרון כללי בלבד.</p>',
                ),
                array(
                    'id'      => 'choose-next',
                    'heading' => 'איך מחליטים מה להזמין אחרי הטעימה',
                    'html'    => '<p>בסוף הטעימה, אל תסתפקו בשאלה “מה היה הכי טעים”. שאלו גם באיזה קפה תרצו לשתות כוס שלמה בבוקר, איזה קפה עבד טוב יותר עם חלב, ואיזה פרופיל טעם נשאר מאוזן גם כשהמשקה התקרר מעט. זו הדרך לבחור הזמנה קבועה שלא נשארת רק בגדר חוויה חד-פעמית.</p><p>אם קפה אחד הרגיש מרשים אבל מעייף אחרי כמה לגימות, וקפה אחר היה אולי פחות דרמטי אבל הרבה יותר נעים לשתייה יומיומית, לרוב הבחירה השנייה תהיה חכמה יותר. המטרה היא לא לזהות רק את הכוס הכי בולטת, אלא את הקפה שבאמת תיהנו לחזור אליו.</p><p>אם נשארתם בין שני כיוונים, מומלץ לעבור שוב על <a href="' . esc_url( $faq_url ) . '">שאלות ותשובות</a> או להשאיר פנייה דרך <a href="' . esc_url( $contact ) . '">עמוד יצירת הקשר</a> לפני הזמנה קבועה.</p>',
                ),
            ),
            'table'               => array(
                'heading' => 'טבלת טעימה מהירה להשוואה בין הדוגמאות',
                'rows'    => array(
                    array( 'criterion' => 'ארומה', 'what_to_check' => 'האם עולים תווים שוקולדיים, אגוזיים, פירותיים או פרחוניים', 'why_it_matters' => 'הרושם הראשון של הכוס והרמז לפרופיל הטעם' ),
                    array( 'criterion' => 'גוף', 'what_to_check' => 'קל, בינוני או עשיר', 'why_it_matters' => 'קובע אם הקפה מרגיש עדין או מלא בפה' ),
                    array( 'criterion' => 'חומציות', 'what_to_check' => 'נמוכה, רכה או בולטת', 'why_it_matters' => 'משפיעה על רעננות ועל התאמה לשתייה נקייה' ),
                    array( 'criterion' => 'סיומת', 'what_to_check' => 'קצרה, מתוקה, שוקולדית או יבשה', 'why_it_matters' => 'עוזרת לזהות מה נשאר בזיכרון אחרי הלגימה' ),
                ),
            ),
            'tip_box'             => array(
                'title' => 'טיפ Fresco לטעימה מדויקת יותר',
                'html'  => '<p>השאירו את הדוגמיות האטומות עד רגע ההכנה וטעמו לכל היותר שתיים או שלוש דוגמאות באותו סבב. מעבר לכך החך מתעייף, וההבדלים בין תערובת לתערובת נעשים פחות ברורים.</p>',
            ),
            'faq'                 => array(
                array(
                    'question' => 'מה היתרון של מארז טעימות קפה על פני שקית אחת גדולה?',
                    'answer'   => 'המארז מאפשר להבין מה באמת מתאים לטעם שלכם לפני שמתחייבים לקנייה קבועה, במיוחד אם אתם עדיין בודקים העדפה בין גוף מלא, חומציות עדינה או פרופיל פירותי יותר.',
                ),
                array(
                    'question' => 'האם מארז טעימות קפה מתאים גם כמתנה?',
                    'answer'   => 'כן, בתנאי שהמארז נותן חוויית השוואה אמיתית ולא רק אריזה יפה. הוא מתאים במיוחד למי שנהנים לטעום, להשוות ולגלות תערובת חדשה.',
                ),
                array(
                    'question' => 'איך בוחרים תערובת להמשך אחרי הטעימה?',
                    'answer'   => 'בחרו את הקפה שהרגיש לכם גם טעים וגם ישים לשגרה: כזה שעובד טוב בשיטת החליטה שלכם ושאתם רוצים לשתות ממנו יותר מכוס ניסיון אחת.',
                ),
                array(
                    'question' => 'מה חשוב לבדוק אם מכינים את כל הדוגמאות בבית?',
                    'answer'   => 'שמרו על יחס קפה-מים דומה, טמפרטורת מים עקבית ועובי טחינה שמתאים לשיטת החליטה, כדי שההשוואה תהיה הוגנת וברורה. אם משנים יותר מדי משתנים בין כוס לכוס, קשה להבין מה באמת אהבתם.',
                ),
            ),
            'cta'                 => array(
                'heading'         => 'השלב הבא: לבחור מארז טעימות קפה שמתאים בדיוק לשגרה שלכם',
                'body'            => 'אם אתם רוצים להתחיל עם כיוון ברור ולא עם ניחוש, עברו על המוצרים והקטגוריות של Fresco ובחרו מארז או תערובת שמדברים לפרופיל הטעם שאהבתם בטעימה.',
                'primary_label'   => 'לצפייה במוצרי הקפה של Fresco',
                'primary_url'     => $shop_url,
                'secondary_label' => 'התייעצות לפני הזמנה',
                'secondary_url'   => $contact,
            ),
        );
    }

    private static function render_premium_shell( array $brief, array $content ): string {
        $sections = (array) ( $content['sections'] ?? array() );
        $table    = (array) ( $content['table'] ?? array() );
        $faq      = (array) ( $content['faq'] ?? array() );
        $cta      = (array) ( $content['cta'] ?? array() );
        $tip      = (array) ( $content['tip_box'] ?? array() );
        $summary  = (string) ( $content['summary'] ?? '' );
        $subtitle = (string) ( $content['subtitle'] ?? '' );
        $hero_alt = (string) ( $content['hero_alt'] ?? $brief['focus_keyphrase'] );
        $focus    = $brief['focus_keyphrase'];
        $title    = $brief['topic'];

        $toc_items = array();
        foreach ( $sections as $section ) {
            $toc_items[] = '<li><a href="#' . esc_attr( (string) $section['id'] ) . '">' . esc_html( (string) $section['heading'] ) . '</a></li>';
        }
        $toc_items[] = '<li><a href="#comparison-table">' . esc_html( (string) ( $table['heading'] ?? 'טבלת השוואה' ) ) . '</a></li>';
        $toc_items[] = '<li><a href="#faq">' . esc_html__( 'שאלות נפוצות', 'autonomous-content-bot' ) . '</a></li>';
        $toc_items[] = '<li><a href="#cta">' . esc_html__( 'השלב הבא', 'autonomous-content-bot' ) . '</a></li>';

        $table_rows = '';
        foreach ( (array) ( $table['rows'] ?? array() ) as $row ) {
            $table_rows .= '<tr><td>' . esc_html( (string) ( $row['criterion'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $row['what_to_check'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $row['why_it_matters'] ?? '' ) ) . '</td></tr>';
        }

        $faq_cards = '';
        foreach ( $faq as $item ) {
            $faq_cards .= '<div class="fresco-faq-card"><h3>' . esc_html( (string) ( $item['question'] ?? '' ) ) . '</h3><p>' . esc_html( (string) ( $item['answer'] ?? '' ) ) . '</p></div>';
        }

        $section_html = '';
        foreach ( $sections as $section ) {
            $section_html .= '<section id="' . esc_attr( (string) $section['id'] ) . '" class="fresco-section"><h2>' . esc_html( (string) $section['heading'] ) . '</h2>' . (string) $section['html'] . '</section>';
        }

        $style = '<style>.fresco-guide-container{direction:rtl;max-width:960px;margin:0 auto;padding:32px 20px;background:#fcfaf7;color:#2a2118;font-family:Arial,sans-serif;line-height:1.8}.fresco-hero,.fresco-summary,.fresco-toc,.fresco-tip,.fresco-cta,.fresco-table-wrap,.fresco-faq-grid{border-radius:18px}.fresco-hero{background:linear-gradient(135deg,#f3e5cf,#fff7ed);padding:28px;margin-bottom:24px}.fresco-hero h1{margin:0 0 12px;font-size:2.2rem}.fresco-subtitle{font-size:1.1rem;color:#5c4631;margin:0 0 14px}.fresco-promise{font-weight:700}.fresco-summary{background:#fff;padding:20px;border:1px solid #eadcc8;margin-bottom:20px}.fresco-summary strong{display:block;margin-bottom:8px}.fresco-toc{background:#fff;padding:18px;border:1px solid #eadcc8;margin-bottom:24px}.fresco-toc ul{margin:0;padding-right:18px}.fresco-section{margin-bottom:24px}.fresco-table-wrap{overflow:auto;background:#fff;padding:18px;border:1px solid #eadcc8;margin-bottom:24px}.fresco-table{width:100%;border-collapse:collapse}.fresco-table th,.fresco-table td{border-bottom:1px solid #eee;padding:12px;text-align:right;vertical-align:top}.fresco-tip{background:#f6efe6;border-right:4px solid #8b5e34;padding:18px;margin-bottom:24px}.fresco-faq-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:24px}.fresco-faq-card{background:#fff;border:1px solid #eadcc8;border-radius:16px;padding:16px}.fresco-cta{background:#2f241a;color:#fff;padding:24px}.fresco-button-group{display:flex;flex-wrap:wrap;gap:12px;margin-top:16px}.fresco-button{display:inline-block;background:#c98f49;color:#fff;text-decoration:none;padding:12px 18px;border-radius:999px;font-weight:700}.fresco-button.fresco-button-secondary{background:#fff;color:#2f241a}@media (max-width:640px){.fresco-hero h1{font-size:1.7rem}.fresco-button-group{flex-direction:column}}</style>';

        return '<!-- wp:html -->'
            . $style
            . '<div class="fresco-guide-container">'
            . '<section class="fresco-hero">'
            . '<img src="https://fresco.cafe/wp-content/uploads/2026/06/fresco-coffee-tasting-kit.jpg" alt="' . esc_attr( $hero_alt ) . '" />'
            . '<h1>' . esc_html( $title ) . '</h1>'
            . '<p class="fresco-subtitle">' . esc_html( $subtitle ) . '</p>'
            . '<p class="fresco-promise">' . esc_html( $brief['reader_promise'] ) . '</p>'
            . '</section>'
            . '<section class="fresco-summary"><strong>תשובה קצרה:</strong><p>' . esc_html( $summary ) . '</p></section>'
            . '<nav class="fresco-toc" aria-label="תוכן עניינים"><strong>מה תמצאו במדריך</strong><ul>' . implode( '', $toc_items ) . '</ul></nav>'
            . $section_html
            . '<section id="comparison-table" class="fresco-table-wrap"><h2>' . esc_html( (string) ( $table['heading'] ?? 'טבלת השוואה' ) ) . '</h2><table class="fresco-table"><thead><tr><th>מה בודקים</th><th>איך טועמים</th><th>למה זה חשוב</th></tr></thead><tbody>' . $table_rows . '</tbody></table></section>'
            . '<aside class="fresco-tip"><h2>' . esc_html( (string) ( $tip['title'] ?? 'טיפ מקצועי' ) ) . '</h2>' . (string) ( $tip['html'] ?? '' ) . '</aside>'
            . '<section id="faq"><h2>שאלות נפוצות על ' . esc_html( $focus ) . '</h2><div class="fresco-faq-grid">' . $faq_cards . '</div></section>'
            . '<section id="cta" class="fresco-cta"><h2>' . esc_html( (string) ( $cta['heading'] ?? '' ) ) . '</h2><p>' . esc_html( (string) ( $cta['body'] ?? '' ) ) . '</p><div class="fresco-button-group"><a class="fresco-button" href="' . esc_url( (string) ( $cta['primary_url'] ?? $brief['shop_url'] ) ) . '">' . esc_html( (string) ( $cta['primary_label'] ?? 'למוצרי Fresco' ) ) . '</a><a class="fresco-button fresco-button-secondary" href="' . esc_url( (string) ( $cta['secondary_url'] ?? $brief['contact_url'] ) ) . '">' . esc_html( (string) ( $cta['secondary_label'] ?? 'יצירת קשר' ) ) . '</a></div></section>'
            . '</div><!-- /wp:html -->';
    }

    private static function normalize_allowed_links( array $research_packet, array $base_payload ): array {
        $default = array(
            'product'  => 'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/',
            'category' => 'https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/',
            'faq'      => 'https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/',
        );

        $links = is_array( $research_packet['allowed_urls'] ?? null ) ? $research_packet['allowed_urls'] : array();
        foreach ( $default as $key => $value ) {
            if ( empty( $links[ $key ] ) ) {
                $links[ $key ] = $value;
            }
        }

        if ( ! empty( $base_payload['category']['archive_url'] ) ) {
            $links['articles'] = (string) $base_payload['category']['archive_url'];
        }

        return $links;
    }

    private static function topic_facts( string $focus, array $research_packet ): array {
        $facts = array(
            'מארז טעימות נועד להשוואה בין פרופילי טעם ולא רק לקנייה חד-פעמית.',
            'טעימה טובה משווה בין ארומה, גוף, חומציות וסיומת.',
            'שיטת החליטה משנה את האופן שבו אותו קפה מרגיש בכוס.',
        );

        if ( ! empty( $research_packet['known_product_facts'] ) && is_array( $research_packet['known_product_facts'] ) ) {
            $facts = array_values( array_unique( array_merge( $facts, $research_packet['known_product_facts'] ) ) );
        }

        if ( mb_stripos( $focus, 'מארז טעימות קפה' ) !== false ) {
            $facts[] = 'במארזי טעימה חשוב לשמור על טריות ולהכין את הדוגמאות בתנאים דומים כדי לקבל השוואה אמינה.';
        }

        return $facts;
    }

    private static function coffee_terms_for_topic( string $focus ): array {
        $terms = array( 'ארומה', 'חומציות', 'גוף', 'סיומת', 'דרגת קלייה', 'טריות', 'תערובת' );
        if ( mb_stripos( $focus, 'טעימות' ) !== false ) {
            $terms[] = 'תווים שוקולדיים';
            $terms[] = 'פירותיות';
            $terms[] = 'תווים פרחוניים';
            $terms[] = 'שיטת חליטה';
            $terms[] = 'יחס קפה-מים';
            $terms[] = 'זמן מיצוי';
        }
        return $terms;
    }
}

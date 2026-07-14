<?php
/**
 * Fresco campaign knowledge — data-only filter payloads for the product's
 * generic pipeline, gate and admin classes.
 *
 * Every value here is byte-identical to the literal it replaced inside
 * the product tree (ACBP-S3 content sweep). Callbacks only override the
 * product defaults while the fresco module is enabled in the product's
 * customer-module registry; otherwise every filter passes its input
 * through unchanged, so the pack is inert when the module is disabled
 * and standalone-safe when the parent plugin is absent.
 *
 * @package ACB_Customer_Pack_Fresco
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Fresco_Knowledge {

    const CUSTOMER_ID = 6;

    const BRAND = 'Fresco';

    const SITE_URL = 'https://fresco.cafe';

    /**
     * Hook all knowledge filters.
     */
    public static function register(): void {
        add_filter( 'acb_client_portal_title', array( __CLASS__, 'portal_title' ) );
        add_filter( 'acb_premium_quality_gate_seo_brands', array( __CLASS__, 'seo_gate_brands' ) );
        add_filter( 'acb_premium_brand_profile', array( __CLASS__, 'premium_brand_profile' ), 10, 3 );
        add_filter( 'acb_premium_deterministic_fallback', array( __CLASS__, 'premium_fallback' ), 10, 2 );
        add_filter( 'acb_brand_persona_slot_profile', array( __CLASS__, 'persona_slot_profile' ), 10, 3 );
        add_filter( 'acb_brand_persona_default_avoid', array( __CLASS__, 'persona_default_avoid' ) );
        add_filter( 'acb_client_site_customer_profiles', array( __CLASS__, 'client_site_profiles' ) );
        add_filter( 'acb_claim_ledger_defaults', array( __CLASS__, 'claim_ledger_defaults' ) );
        add_filter( 'acb_customer_prompt_strings', array( __CLASS__, 'prompt_strings' ) );
        add_filter( 'acb_customer_review_context', array( __CLASS__, 'review_context' ) );
        add_filter( 'acb_persona_rewrite_edits', array( __CLASS__, 'persona_rewrite_edits' ) );
        add_filter( 'acb_persona_gate_brand_recommendation', array( __CLASS__, 'persona_gate_recommendation' ) );
        add_filter( 'acb_stock_images_labels', array( __CLASS__, 'stock_images_labels' ) );
        add_filter( 'acb_customer_credentials_env', array( __CLASS__, 'credentials_env' ), 10, 2 );
        add_filter( 'acb_artifact_bad_splits', array( __CLASS__, 'artifact_bad_splits' ) );
        add_filter( 'acb_artifact_split_fixes', array( __CLASS__, 'artifact_split_fixes' ) );
        add_filter( 'acb_artifact_regex_splits', array( __CLASS__, 'artifact_regex_splits' ) );
        add_filter( 'acb_readability_punctuation_fixes', array( __CLASS__, 'readability_punctuation_fixes' ) );
    }

    /**
     * True while the fresco module is enabled in the product registry.
     */
    private static function enabled(): bool {
        return class_exists( 'ACB_Customer_Modules' )
            && in_array( 'fresco', ACB_Customer_Modules::enabled_modules(), true );
    }

    public static function portal_title( $title ) {
        return self::enabled() ? 'Fresco Client Workspace (Alpha)' : $title;
    }

    public static function seo_gate_brands( $brands ) {
        if ( ! self::enabled() ) {
            return $brands;
        }
        $brands   = is_array( $brands ) ? $brands : array();
        $brands[] = self::BRAND;
        return array_values( array_unique( $brands ) );
    }

    /**
     * Premium content method brand profile (former fresco branch of
     * ACB_Premium_Content_Method::customer_adapter()).
     */
    public static function premium_brand_profile( $profile, $client = '', $research_packet = array() ) {
        if ( ! self::enabled() || $profile !== null || (string) $client !== 'fresco' ) {
            return $profile;
        }
        $research_packet = is_array( $research_packet ) ? $research_packet : array();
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

    /**
     * Premium content method deterministic fallback (former
     * ACB_Premium_Content_Method::fresco_fallback()).
     */
    public static function premium_fallback( $fallback, $contract = array() ) {
        if ( ! self::enabled() || $fallback !== null || ! is_array( $contract ) ) {
            return $fallback;
        }
        if ( (string) ( $contract['brand_profile']['customer'] ?? '' ) !== 'Fresco' ) {
            return $fallback;
        }
        $urls = (array) ( $contract['allowed_urls'] ?? array() );
        return array(
            'subtitle'            => 'בחירה חכמה יותר לקפה ראשון, למתנה או להשוואה בין פרופילי טעם בבית.',
            'summary'             => 'אם המטרה היא להבין איזה קפה מתאים לכם בלי להתחייב מיד לשקית גדולה, מארז טעימות קפה הוא הדרך הפשוטה והמדויקת ביותר להשוות בין גוף, חומציות, ארומה וסיומת בקצב שלכם.',
            'hero_alt'            => 'מארז טעימות קפה של Fresco עם שקיות קפה לטעימה וכוסות מוכנות להשוואה',
            'seo_title'           => 'מארז טעימות קפה: איך לבחור מארז שבאמת מתאים לטעם שלכם',
            'meta_description'    => 'מדריך פרקטי לבחירת מארז טעימות קפה עם השוואת פרופילי טעם, טיפים לטעימה וקישורים רלוונטיים של Fresco.',
            'slug_recommendation' => (string) ( $contract['slug_recommendation'] ?? '' ),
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

    /**
     * Former ACB_Brand_Persona_Config::fresco_m11_profile() applied at the
     * former hardcoded condition (customer 6, slot M1.1).
     */
    public static function persona_slot_profile( $profile, $customer_id = 0, $article_slot = '' ) {
        if ( ! self::enabled() || (int) $customer_id !== self::CUSTOMER_ID || (string) $article_slot !== 'M1.1' ) {
            return $profile;
        }
        $slot_profile = array(
            'brand_voice_profile'   => 'מומחה קפה ישראלי נגיש, חם, מעשי ולא מתנשא',
            'point_of_view'         => 'לעזור לקורא לבחור קפה שמתאים לטעם, להרגלים ולרגע שבו הוא שותה קפה',
            'emotional_register'    => 'חם, רגוע, אמין, אישי במידה',
            'brand_opinion'         => 'מארז טעימות טוב לא נועד להרשים בכמות, אלא לעזור למישהו לגלות מה באמת טעים לו',
            'sensory_language'      => 'ריח, טריות, מרירות, חמיצות, גוף, תחושת בוקר/אירוח/מתנה',
            'persona_minimum_score' => 55,
            'persona_blocking_threshold' => 55,
        );
        return array_merge( is_array( $profile ) ? $profile : array(), $slot_profile );
    }

    public static function persona_default_avoid( $avoid ) {
        if ( ! self::enabled() ) {
            return $avoid;
        }
        $avoid = is_array( $avoid ) ? $avoid : array();
        return array_values( array_unique( array_merge( $avoid, array(
            'הבטחות שלא מופיעות במידע של Fresco',
            'סיפורים מומצאים על הלקוח או על Fresco',
        ) ) ) );
    }

    /**
     * Former ACB_Client_Site_Customer_Profile::fresco().
     */
    public static function client_site_profiles( $profiles ) {
        if ( ! self::enabled() ) {
            return $profiles;
        }
        $profiles = is_array( $profiles ) ? $profiles : array();
        $profiles['fresco'] = array(
            'customer_key'        => 'fresco',
            'customer_id'         => self::CUSTOMER_ID,
            'site_url'            => self::SITE_URL,
            'brand_voice'         => 'מומחה קפה ישראלי נגיש, חם, מעשי',
            'language'            => 'he',
            'domain'              => 'coffee',
            'business_goals'      => array(
                'organic_visibility',
                'aeo_visibility',
                'monthly_article_plan',
                'content_clusters',
                'article_nav_visibility',
                'article_to_product_conversion',
                'woocommerce_content',
                'reduce_orphaned_content',
                'internal_linking',
                'native_language_quality',
                'trust_and_brand',
            ),
            'article_category'    => array(
                'id'          => 97,
                'name'        => 'מאמרים',
                'slug'        => 'articles',
                'archive_url' => 'https://fresco.cafe/category/articles/',
            ),
            'nav_targets'         => array(
                array(
                    'menu_item_id'   => 10362,
                    'current_label'  => 'גידול וקטיף קפה',
                    'target_label'   => 'מאמרים',
                    'target_url'     => 'https://fresco.cafe/category/articles/',
                    'header_source'  => 'elementor_nav_menu',
                ),
            ),
            'protected_pages'     => array( 699, 1342, 10465, 1341 ),
            'no_touch_objects'    => array(
                'page_ids' => array( 9987 ),
                'note'     => 'גידול וקטיף קפה page must remain published; include via article ecosystem links only.',
            ),
            'allowed_apply_gates' => array( 'menu', 'taxonomy', 'metadata', 'internal_links', 'category_description' ),
            'cms_constraints'     => array( 'elementor_header', 'yoast_seo', 'woocommerce' ),
        );
        return $profiles;
    }

    public static function claim_ledger_defaults( $defaults ) {
        if ( ! self::enabled() ) {
            return $defaults;
        }
        return array(
            'source'          => 'fresco_brief_and_product_pages',
            'fallback_claims' => array(
                array(
                    'claim'     => 'Article guidance for Fresco tasting pack',
                    'statement' => 'Commercial guidance aligned to approved Fresco brief.',
                    'supported' => true,
                    'source'    => 'fresco_first_month_execution_briefs_corrected.csv',
                ),
            ),
        );
    }

    public static function prompt_strings( $strings ) {
        if ( ! self::enabled() ) {
            return $strings;
        }
        $strings = is_array( $strings ) ? $strings : array();
        return array_merge( $strings, array(
            'writer_system_site_line' => 'אתה כותב מאמר מלא בעברית טבעית עבור אתר הקפה Fresco (fresco.cafe) בלבד.',
            'writer_research_label'   => 'מחקר (Fresco בלבד):',
            'reviewer_system_intro'   => 'אתה עורך עברית עצמאי ללקוח Fresco (fresco.cafe).',
            'reviewer_links_line'     => 'קישורים פנימיים ל-fresco.cafe מותרים ונדרשים. אל תסמן אותם כקישורי צד שלישי. ',
        ) );
    }

    public static function review_context( $context ) {
        if ( ! self::enabled() ) {
            return $context;
        }
        return array(
            'site'     => self::SITE_URL,
            'customer' => self::BRAND,
        );
    }

    /**
     * Former ACB_Brand_Persona_Rewrite M1.1 micro-edit list (verbatim,
     * original order).
     */
    public static function persona_rewrite_edits( $edits ) {
        if ( ! self::enabled() ) {
            return $edits;
        }
        $edits = is_array( $edits ) ? $edits : array();
        return array_merge( $edits, array(
            array(
                'before' => 'מארז טעימות קפה הוא חבילה ייחודית הכוללת מגוון סוגי קפה בכמויות קטנות, המאפשרת לחובבי הקפה לגלות את הטעמים והארומות השונים לפני בחירה בהזמנה קבועה. מארז זה מתאים במיוחד לאנשים שמחפשים להכיר סוגי קפה חדשים. למי שמחפש מתנה מקורית לחובבי קפה, ולכאלה שרוצים להתנסות בטעמים שונים לפני התחייבות לרכישת שקיות גדולות יותר.',
                'after'  => 'אם אתם בוחרים מארז טעימות קפה לראשונה, כמתנה, לפינת קפה במשרד, או פשוט כי לא תמיד ברור מה באמת מתאים לכם בכוס — חשוב לדעת מה מקבלים ולמי זה מתאים. מארז טעימות קפה הוא חבילה הכוללת מגוון סוגי קפה בכמויות קטנות, שמאפשרת לגלות טעמים וארומות לפני בחירה בהזמנה קבועה. הוא מתאים גם למי שמחפש מתנה מקורית לחובבי קפה ולמי שרוצה להתנסות בטעמים שונים בלי להתחייב לשקית גדולה.',
                'reason' => 'reader_empathy',
            ),
            array(
                'before' => 'כאשר אתם מחפשים את מארז טעימות הקפה המושלם, Fresco מציעה מגוון רחב של אפשרויות שיכולות להתאים לכל טעם והעדפה.',
                'after'  => "מארז טעימות טוב לא אמור להחליט בשבילכם. הוא אמור לתת לכם דרך שקטה ומסודרת להבין מה באמת עובד לכם בכוס — בלי להרשים בכמות ובלי לדחוף בחירה אחת.\n\nכאשר אתם מחפשים מארז טעימות קפה שמתאים לטעם ולהרגלים שלכם, Fresco מציעה מגוון אפשרויות שיכולות להתאים לכל העדפה.",
                'reason' => 'brand_point_of_view',
            ),
            array(
                'before' => 'הכנת קפה בבית יכולה להיות חוויה מרתקת, במיוחד כאשר מדובר במארז טעימות קפה. כדי להתחיל, יש לבחור את סוג הטחינה המתאים לכל שיטת הכנה. לדוגמה, קפה טחון דק מתאים לאספרסו, בעוד שטחינה גסה יותר מתאימה לקפה פילטר.',
                'after'  => 'במארז טעימות קפה, כדאי לשים לב לא רק לטעם אלא גם לריח הראשוני, לגוף הכוס ולחמיצות או מרירות שנשארות בסיום. כדי להכין בבית בצורה עקבית, בוחרים טחינה מתאימה לשיטת ההכנה: קפה טחון דק לאספרסו, טחינה גסה יותר לפילטר — ושומרים על טריות לאחר פתיחת האריזה.',
                'reason' => 'sensory_language',
            ),
            array(
                'before' => 'מארז טעימות קפה הוא בחירה מצוינת עבור מגוון רחב של אנשים ומצבים. ראשית, הוא יכול לשמש כמתנה מושלמת לחובבי קפה, בין אם הם מתחילים או מומחים.',
                'after'  => 'מארז טעימות קפה הוא בחירה מצוינת עבור מגוון רחב של אנשים ומצבים — במיוחד כשלא תמיד ברור אם מעדיפים קפה מאוזן, חזק, פירותי או רך לפני שמשווים ביניהם. ראשית, הוא יכול לשמש כמתנה מחושבת לחובבי קפה, בין אם הם מתחילים או מנוסים.',
                'reason' => 'reader_empathy',
            ),
            array(
                'before' => 'מארז טעימות קפה מ-Fresco הוא הדרך המושלמת להכיר את עולמו העשיר של הקפה. בין אם אתם מחפשים מתנה מקורית או רוצים לגלות את הטעם המועדף עליכם. לפני הזמנה קבועה, המארז שלנו מציע מגוון טעמים שיתאימו לכל חובב קפה. המארז מכיל דוגמאות קפה איכותיות, שנטחנו בקפידה כדי לשמור על טריות מושלמת.',
                'after'  => 'מארז טעימות קפה מ-Fresco הוא דרך נוחה להכיר טעמים שונים לפני הזמנה קבועה — בין אם אתם מחפשים מתנה מקורית או רוצים לגלות מה באמת מתאים לכם בכוס. המארז כולל דוגמאות קפה איכותיות, שנטחנו בקפידה כדי לשמור על טריות.',
                'reason' => 'persona',
            ),
            array(
                'before' => 'אל תחמיצו את ההזדמנות לגלות את הטעם האהוב עליכם. <a href="https://fresco.cafe/product/%d7%9e%d7%90%d7%a8%d7%96-%d7%93%d7%95%d7%92%d7%9e%d7%90%d7%95%d7%aa-%d7%a7%d7%a4%d7%94/">הזמינו עכשיו את מארז דוגמאות הקפה</a> והתחילו את המסע שלכם בעולם הקפה המופלא.',
                'after'  => 'אם אתם מוכנים לבחור בנחת, <a href="https://fresco.cafe/product/%d7%9e%d7%90%d7%a8%d7%96-%d7%93%d7%95%d7%92%d7%9e%d7%90%d7%95%d7%aa-%d7%a7%d7%a4%d7%94/">מארז דוגמאות הקפה</a> הוא נקודת התחלה טובה להשוואה בבית ולמציאת הטעם שמתאים לכם.',
                'reason' => 'cta_warmth',
            ),
        ) );
    }

    public static function persona_gate_recommendation( $recommendation ) {
        if ( ! self::enabled() ) {
            return $recommendation;
        }
        return array(
            'location'       => 'fresco_buying_guidance',
            'current_problem'=> 'חסרה נקודת מבט מותגית',
            'edit_intent'    => 'הוספת עמדת Fresco על מארז טעימות',
            'risk'           => 'low',
        );
    }

    public static function stock_images_labels( $labels ) {
        if ( ! self::enabled() ) {
            return $labels;
        }
        return array(
            'provider_row_id'   => 'fresco_media_library',
            'real_photo_policy' => 'open_stock_or_fresco_owned_only',
        );
    }

    /**
     * Legacy Fresco credential environment variable names (customer 6).
     */
    public static function credentials_env( $env, $customer_id = 0 ) {
        if ( ! self::enabled() || (int) $customer_id !== self::CUSTOMER_ID ) {
            return $env;
        }
        return array(
            'user' => 'ACB_FRESCO_WP_USER',
            'pass' => 'ACB_FRESCO_WP_APP_PASSWORD',
        );
    }

    /**
     * Full legacy bad-split list, original order (replaces the generic
     * default so scan artifacts keep their historical order).
     */
    public static function artifact_bad_splits( $splits ) {
        if ( ! self::enabled() ) {
            return $splits;
        }
        return array(
            'סוגי. הקפה',
            'או. מכונת',
            'פרנץ\' פרס או. מכונת',
            'העדפה. Fresco',
            'קפה. או',
            'מרשימה. Fresco',
            'בקפידה. כדי',
            'חדשים. עבור',
            'סוגי. הקפה האהובים',
        );
    }

    /**
     * Full legacy split-fix map, original order.
     */
    public static function artifact_split_fixes( $fixes ) {
        if ( ! self::enabled() ) {
            return $fixes;
        }
        return array(
            'סוגי. הקפה'           => 'סוגי הקפה',
            'או. מכונת'            => 'או מכונת',
            'פרנץ\' פרס או. מכונת' => 'פרנץ\' פרס או מכונת',
            'העדפה. Fresco'        => 'העדפה, Fresco',
            'קפה. או'              => 'קפה, או',
            'מרשימה. Fresco'       => 'מרשימה, Fresco',
            'בקפידה. כדי'          => 'בקפידה כדי',
            'חדשים. עבור'          => 'חדשים, עבור',
            'סוגי. הקפה האהובים'   => 'סוגי הקפה האהובים',
        );
    }

    /**
     * Tag-tolerant regex handling formerly hardcoded for the
     * 'מרשימה. Fresco' split.
     */
    public static function artifact_regex_splits( $map ) {
        if ( ! self::enabled() ) {
            return $map;
        }
        $map = is_array( $map ) ? $map : array();
        $map['מרשימה. Fresco'] = array(
            'pattern'     => '/מרשימה\.\s*(?:<[^>]+>\s*)*Fresco/iu',
            'replacement' => 'מרשימה, Fresco',
        );
        return $map;
    }

    /**
     * Full legacy readability punctuation-fix map, original order.
     */
    public static function readability_punctuation_fixes( $fixes ) {
        if ( ! self::enabled() ) {
            return $fixes;
        }
        return array(
            'מרשימה. Fresco' => 'מרשימה, Fresco',
            'סוגי. הקפה'     => 'סוגי הקפה',
            'או. מכונת'      => 'או מכונת',
            'בקפידה. כדי'    => 'בקפידה כדי',
            'חדשים. עבור'    => 'חדשים, עבור',
            'קפה. או'        => 'קפה, או',
        );
    }
}

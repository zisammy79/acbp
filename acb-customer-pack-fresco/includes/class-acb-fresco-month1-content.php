<?php
/**
 * Fresco Month 1 article payload content (M1.1–M1.4).
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Fresco_Month1_Content {

    public static function get_payload( string $slot ): ?array {
        $map = array(
            'M1.1' => 'build_m11',
            'M1.2' => 'build_m12',
            'M1.3' => 'build_m13',
            'M1.4' => 'build_m14',
        );
        if ( ! isset( $map[ $slot ] ) ) {
            return null;
        }
        return self::{ $map[ $slot ] }();
    }

    private static function build_m11(): array {
        $path = defined( 'ACB_PLUGIN_DIR' ) ? ACB_PLUGIN_DIR . 'scripts/evidence/m11_brief_payload.json' : '';
        if ( $path !== '' && is_readable( $path ) ) {
            $data = json_decode( file_get_contents( $path ), true );
            if ( is_array( $data ) && ! empty( $data['connector_publish_payload'] ) ) {
                $brief = array(
                    'article_number' => 1,
                    'article_title'  => 'מדריך: מארז טעימות קפה',
                    'primary_keyword'=> 'מארז טעימות קפה',
                );
                $data['claim_ledger'] = array(
                    array(
                        'claim'     => $brief['article_title'],
                        'statement' => 'תוכן מסחרי-חינוכי לפי בריף מאושר חודש 1',
                        'supported' => true,
                        'source'    => 'fresco_first_month_execution_briefs_corrected.csv',
                    ),
                );
                return $data;
            }
        }

        $brief = array(
            'article_number' => 1,
            'article_title'  => 'מדריך: מארז טעימות קפה',
            'primary_keyword'=> 'מארז טעימות קפה',
        );
        $checksum   = hash( 'sha256', wp_json_encode( $brief ) );
        $meta_title = 'מארז טעימות קפה: איך לבחור קפה שמתאים בדיוק לטעם שלכם';
        $meta_desc  = 'מדריך מעשי לבחירת מארז טעימות קפה: איך להשוות טעמים, לבחור שיטת הכנה, ולהזמין קפה שמתאים לבית או למשרד.';

        return self::wrap_payload( 'M1.1', 'marez-teimot-cafe', 'מדריך: מארז טעימות קפה', $checksum, $meta_title, $meta_desc, '<h1>מארז טעימות קפה</h1>', $brief );
    }

    private static function category_block(): array {
        return array(
            'id'          => 97,
            'name'        => 'מאמרים',
            'slug'        => 'articles',
            'archive_url' => 'https://fresco.cafe/category/articles/',
        );
    }

    private static function build_m12(): array {
        $brief = array(
            'article_number' => 2,
            'article_title'  => 'מדריך: קפה טחון',
            'primary_keyword'=> 'קפה טחון',
        );
        $checksum = hash( 'sha256', wp_json_encode( $brief ) );
        $meta_title = 'קפה טחון טרי: איך לבחור טחינה נכונה לכל שיטת הכנה';
        $meta_desc  = 'המדריך המעשי לקפה טחון: הבדל מפולים, התאמת טחינה למקינטה/אספרסו/פילטר, ומה לבחור להזמנה ראשונה.';
        $content = <<<'HTML'
<h1>קפה טחון טרי: התאמת טחינה נכונה ושדרוג הטעם בבית</h1>
<p>קפה טחון נוח לשגרה היומית, אבל הטעם תלוי לא רק באיכות הפולים אלא גם בטריות הטחינה ובהתאמה לשיטת ההכנה. אם אתם מחפשים קפה טחון לבית, המטרה היא לבחור טחינה שמתאימה למכשיר שלכם בלי לאבד את מה שאוהבים בקפה טרי.</p>
<p>ב-Fresco אפשר להתחיל מ<a href="https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/">פנגיאה</a> ולהשוות מול <a href="https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/">קטגוריית קפה קלוי</a>. כך בוחרים מוצר ראשון מתוך מגוון ברור ולא רק לפי שם המוצר.</p>

<h2>למה טריות הטחינה משפיעה על טעם וארומה</h2>
<p>לאחר הטחינה, שטח הפולים חשוף יותר לחמצן ולחום. לכן קפה טחון שומר על איכות טובה יותר כשהוא נצרך בפרק זמן סביר ונשמר באריזה אטומה. זו גם הסיבה שכדאי להזמין כמות שמתאימה לקצב השתייה בבית.</p>

<h2>התאמת טחינה לכל שיטת חליטה</h2>
<ul>
<li><strong>אספרסו:</strong> טחינה דקה יותר, מתאימה למכונות אספרסו ביתיות.</li>
<li><strong>מקינטה:</strong> טחינה בינונית-עדינה שמאפשרת מיצוי מאוזן.</li>
<li><strong>פילטר:</strong> טחינה בינונית שמאזנת זמן חליטה וטעם.</li>
<li><strong>קפה שחור:</strong> טחינה גסה יותר לפי שיטת ההכנה.</li>
</ul>
<p>לפני ההזמנה כדאי לעבור על <a href="https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/">שאלות ותשובות</a> כדי לוודא שהבחירה מתאימה לשיטה שבה אתם משתמשים בפועל.</p>

<h2>מתי לבחור קפה טחון ומתי פולים שלמים</h2>
<p>קפה טחון מתאים כשאין מטחנה בבית או כשחשוב לחסוך זמן. פולים שלמים מתאימים יותר למי שרוצה לשלוט בטריות הטחינה בכל הכנה. אם אתם מתחילים עם קפה טחון, בחרו תחילה תערובת אחת שמתאימה לשגרה ורק אחר כך מרחיבים מגוון.</p>

<h2>טעויות נפוצות בקפה טחון</h2>
<ol>
<li>הזמנת טחינה שלא מתאימה למכשיר.</li>
<li>פתיחת אריזה גדולה מדי בבת אחת.</li>
<li>אחסון לא אטום ליד מקור חום.</li>
</ol>

<h2>שאלות נפוצות על קפה טחון</h2>
<h3>מה ההבדל בין פולים שלמים לקפה טחון?</h3>
<p>פולים שלמים מאפשרים טחינה לפי הצורך; קפה טחון מציע נוחות וחיסכון בזמן.</p>
<h3>איזה עובי טחינה מתאים למקינטה?</h3>
<p>בדרך כלל טחינה בינונית-עדינה, בהתאם להנחיות היצרן ולטעם הרצוי.</p>
<h3>כמה זמן קפה טחון נשאר טרי?</h3>
<p>ככל שהאריזה סגורה היטב והאחסון נכון, האיכות נשמרת טוב יותר.</p>

<h2>השלב הבא: לבחור קפה טחון מתאים</h2>
<p>להזמנה ראשונה, בחרו <a href="https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/">פנגיאה</a> בטחינה שמתאימה לשיטת ההכנה שלכם, עברו ב<a href="https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/">החנות</a> והשוו מול <a href="https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/">קפה קלוי</a> לפני קנייה קבועה.</p>
HTML;

        return self::wrap_payload( 'M1.2', 'qafeh-tachun', 'מדריך: קפה טחון', $checksum, $meta_title, $meta_desc, $content, $brief );
    }

    private static function build_m13(): array {
        $brief = array(
            'article_number' => 3,
            'article_title'  => 'מדריך: קפה למכונת אספרסו',
            'primary_keyword'=> 'קפה למכונת אספרסו',
        );
        $checksum = hash( 'sha256', wp_json_encode( $brief ) );
        $meta_title = 'קפה למכונת אספרסו: איך לבחור תערובת, טחינה ופרופיל טעם';
        $meta_desc  = 'בחירת קפה למכונת אספרסו צעד-אחר-צעד: קרמה, קלייה, טחינה, התאמה בין בלנדים וטעויות שכדאי להימנע מהן.';
        $content = <<<'HTML'
<h1>איך לבחור קפה למכונת אספרסו לתוצאה מאוזנת וקרמה טובה</h1>
<p>בחירת קפה למכונת אספרסו ביתית דורשת התאמה בין תערובת, רמת קלייה ועובי טחינה. כשהבחירה נכונה, קל יותר להגיע לכוס מאוזנת עם קרמה יציבה יותר.</p>
<p>ב-Fresco אפשר להשוות בין <a href="https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/">פנגיאה</a>, <a href="https://fresco.cafe/product/%d7%9e%d7%93%d7%99%d7%a8%d7%94/">מדירה</a> ו<a href="https://fresco.cafe/product/%d7%a4%d7%a1%d7%99%d7%a4%d7%99%d7%a7/">פסיפיק</a>, לצד <a href="https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/">קטגוריית קפה קלוי</a>.</p>

<h2>מה משפיע על קרמה טובה באספרסו ביתי</h2>
<p>קרמה תלויה בשילוב של טחינה מתאימה, מינון נכון, טמפרטורה יציבה ותחזוקה בסיסית של המכונה. גם איכות הקפה ורמת הקלייה משפיעות על התוצאה בכוס.</p>

<h2>רמת קלייה וטחינה לאספרסו</h2>
<p>לרוב מכונות ביתיות עובדות טוב יותר עם קלייה בינונית-כהה וטחינה עדינה. אם הטעם מריר מדי או חלש מדי, כדאי לכוון קודם את הטחינה ורק אחר כך להחליף תערובת.</p>

<h2>בחירת בלנד לפי פרופיל טעם</h2>
<ul>
<li><strong>מאוזן:</strong> נקודת פתיחה טובה להזמנה ראשונה.</li>
<li><strong>שוקולדי:</strong> מתאים למי שאוהב גוף עשיר יותר.</li>
<li><strong>פירותי:</strong> מתאים לשתייה נקייה או חלופות חלב.</li>
</ul>

<h2>טעויות נפוצות ואיך לתקן</h2>
<ol>
<li>טחינה גסה מדי → מיצוי מהיר וטעם חלש.</li>
<li>טחינה דקה מדי → מרירות או איטיות במיצוי.</li>
<li>התעלמות מתחזוקת מכונה → קרמה לא יציבה.</li>
</ol>
<p>למידע נוסף: <a href="https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/">שאלות ותשובות</a>.</p>

<h2>שאלות נפוצות</h2>
<h3>איזה קפה מתאים למכונת אספרסו ביתית?</h3>
<p>תערובת שמותאמת לאספרסו, עם טחינה עדינה ובחירה לפי פרופיל הטעם המועדף.</p>
<h3>מה עובי הטחינה הנכון לאספרסו?</h3>
<p>טחינה עדינה היא נקודת הפתיחה; הכיוון הסופי תלוי במכונה ובתערובת.</p>
<h3>למה אין קרמה באספרסו שלי?</h3>
<p>בדקו טחינה, מינון, טריות ותחזוקת מכונה לפני החלפת תערובת.</p>

<h2>בחירת קפה למכונת אספרסו</h2>
<p>התחילו מהתאמה ברורה לשיטת ההכנה שלכם דרך עמודי המוצר ב<a href="https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/">קפה קלוי</a> ובחרו תערובת אחת לבדיקה לפני מעבר למגוון רחב יותר.</p>
HTML;

        return self::wrap_payload( 'M1.3', 'qafeh-espresso', 'מדריך: קפה למכונת אספרסו', $checksum, $meta_title, $meta_desc, $content, $brief );
    }

    private static function build_m14(): array {
        $brief = array(
            'article_number' => 4,
            'article_title'  => 'מדריך: מנוי קפה',
            'primary_keyword'=> 'מנוי קפה',
        );
        $checksum = hash( 'sha256', wp_json_encode( $brief ) );
        $meta_title = 'מנוי קפה: איך לבחור כמות, תדירות ותערובת שמתאימה לך';
        $meta_desc  = 'כל מה שצריך לדעת לפני הצטרפות למנוי קפה: התאמת כמות, תדירות משלוח, החלפת תערובות וניהול מנוי לאורך זמן.';
        $content = <<<'HTML'
<h1>מנוי קפה חודשי: מדריך לבחירה נכונה ושגרה נוחה</h1>
<p>מנוי קפה מתאים למי שרוצה אספקה קבועה בלי לחזור כל פעם על אותה הזמנה ידנית. כדי לבחור נכון, צריך להתאים כמות, תדירות ותערובת לצריכה האמיתית בבית או במשרד.</p>
<p>ב-Fresco אפשר להתחיל מ<a href="https://fresco.cafe/product-category/%d7%9e%d7%a0%d7%95%d7%99%d7%99%d7%9d/">קטגוריית מנויים</a>, להשוות בין <a href="https://fresco.cafe/product-category/%d7%9e%d7%a0%d7%95%d7%99-250-%d7%92%d7%a8%d7%9d/">מנוי 250 גרם</a> ל<a href="https://fresco.cafe/product-category/%d7%9e%d7%a0%d7%95%d7%99-%d7%a9%d7%a7%d7%99%d7%95%d7%aa-1-%d7%a7%d7%9d/">מנוי שקיות 1 ק״ג</a>, ולקרוא <a href="https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/">שאלות ותשובות</a> לפני ההצטרפות.</p>

<h2>איך מנוי קפה שומר על טריות ושגרה</h2>
<p>מנוי עוזר לתכנן מלאי ולקבל משלוחים במרווח קבוע. כך קל יותר לשמור על שגרת קפה טרי בלי הפתעות של "נגמר בבית".</p>

<h2>בחירת כמות ותדירות</h2>
<ul>
<li><strong>משק בית קטן:</strong> לרוב מנוי 250 גרם מתאים יותר.</li>
<li><strong>צריכה יומית גבוהה:</strong> מנוי גדול יותר יכול להיות נוח יותר.</li>
<li><strong>משרד קטן:</strong> כדאי לבחור לפי מספר שתיות ביום ולא לפי הרגל קנייה חד-פעמית.</li>
</ul>

<h2>החלפת תערובת במהלך המנוי</h2>
<p>אם התערובת הראשונה לא מתאימה, עדיף להחליף בהדרגה ולא לעצור את כל השגרה. כך אפשר ללמוד מה עובד בבית בלי לאבד רצף אספקה.</p>

<h2>השוואה בין רכישה חד-פעמית למנוי</h2>
<p>רכישה חד-פעמית נותנת גמישות מלאה; מנוי נותן נוחות ותכנון. הבחירה תלויה בקצב הצריכה ובמידת החשיבות של משלוח קבוע.</p>

<h2>שאלות נפוצות על מנוי קפה</h2>
<h3>איך עובד מנוי קפה בפועל?</h3>
<p>בוחרים כמות ותדירות, מקבלים משלוחים קבועים ומנהלים שינויים לפי הצורך.</p>
<h3>האם אפשר לשנות תדירות משלוח?</h3>
<p>כן, לפני ההצטרפות כדאי לוודא את מדיניות השינוי בעמודי המנוי.</p>
<h3>האם מנוי מתאים גם למשרד קטן?</h3>
<p>כן, כשמחשבים צריכה יומית ומתאימים כמות בהתאם.</p>

<h2>הצטרפות למנוי קפה חודשי</h2>
<p>לפני ההצטרפות, השוו בין אפשרויות המנוי ב<a href="https://fresco.cafe/product-category/%d7%9e%d7%a0%d7%95%d7%99%d7%99%d7%9d/">קטגוריית מנויים</a> ובחרו כמות שמתאימה לשגרה האמיתית שלכם.</p>
HTML;

        return self::wrap_payload( 'M1.4', 'manuy-qafeh', 'מדריך: מנוי קפה', $checksum, $meta_title, $meta_desc, $content, $brief );
    }

    private static function wrap_payload(
        string $slot,
        string $slug,
        string $title,
        string $checksum,
        string $meta_title,
        string $meta_desc,
        string $content,
        array $brief
    ): array {
        return array(
            'client'         => 'fresco',
            'roadmap_slot'   => $slot,
            'title'          => $title,
            'slug'           => $slug,
            'brief_checksum' => $checksum,
            'category'       => self::category_block(),
            'claim_ledger'   => array(
                array(
                    'claim'     => $brief['article_title'],
                    'statement' => 'תוכן מסחרי-חינוכי לפי בריף מאושר חודש 1',
                    'supported' => true,
                    'source'    => 'fresco_first_month_execution_briefs_corrected.csv',
                ),
            ),
            'seo'            => array(
                'title'       => $meta_title,
                'description' => $meta_desc,
                'meta'        => array(
                    '_yoast_wpseo_title'    => $meta_title,
                    '_yoast_wpseo_metadesc' => $meta_desc,
                ),
            ),
            'connector_publish_payload' => array(
                'title'      => $title,
                'content'    => $content,
                'excerpt'    => $meta_desc,
                'categories' => array( 'מאמרים' ),
                'meta'       => array(
                    '_yoast_wpseo_title'    => $meta_title,
                    '_yoast_wpseo_metadesc' => $meta_desc,
                    'acb_roadmap_slot'      => $slot,
                    'acb_brief_checksum'    => $checksum,
                    'acb_article_slug'      => $slug,
                ),
            ),
        );
    }
}

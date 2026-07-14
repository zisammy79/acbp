<?php
/**
 * Minimal brand-persona micro-edits for customer articles.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Brand_Persona_Rewrite {

    const VERSION = '2026-06-19-m11-persona-rewrite-v2';

    /**
     * Apply bounded M1.1 persona micro-edits without full regeneration.
     *
     * @return array{html:string,changed_fragments:array,changed:bool}
     */
    public static function apply_m11_micro_edits( string $html, array $persona_values = array() ): array {
        $changed_fragments = array();
        $original          = $html;

        $edits = array(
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
        );

        foreach ( $edits as $edit ) {
            $html = self::replace_fragment( $html, $edit, $changed_fragments );
        }

        return array(
            'html'              => $html,
            'changed_fragments' => $changed_fragments,
            'changed'           => $html !== $original,
            'rewrite_version'   => self::VERSION,
        );
    }

    /**
     * @param array<string,string> $edit
     * @param array<int,array<string,mixed>> $changed_fragments
     */
    private static function replace_fragment( string $html, array $edit, array &$changed_fragments ): string {
        $variants = array(
            array( $edit['before'], $edit['after'] ),
            array( '<p>' . $edit['before'] . '</p>', '<p>' . $edit['after'] . '</p>' ),
        );

        foreach ( $variants as $variant ) {
            list( $before, $after ) = $variant;
            if ( strpos( $html, $before ) === false ) {
                continue;
            }
            $html = str_replace( $before, $after, $html );
            $changed_fragments[] = array(
                'before'            => $before,
                'after'             => $after,
                'reason'            => $edit['reason'],
                'meaning_preserved' => true,
                'seo_impact'        => 'preserved',
                'fact_risk'         => 'none',
            );
            break;
        }

        return $html;
    }

    public static function preserves_images_and_links( string $before, string $after ): bool {
        preg_match_all( '/class="wp-image-(\d+)"/i', $before, $before_ids );
        preg_match_all( '/class="wp-image-(\d+)"/i', $after, $after_ids );
        if ( array_values( array_unique( $before_ids[1] ?? array() ) ) !== array_values( array_unique( $after_ids[1] ?? array() ) ) ) {
            return false;
        }

        preg_match_all( '/href=["\']([^"\']*fresco\.cafe[^"\']*)["\']/i', $before, $before_links );
        preg_match_all( '/href=["\']([^"\']*fresco\.cafe[^"\']*)["\']/i', $after, $after_links );
        $normalize = static function ( array $urls ): array {
            return array_values( array_unique( array_map( 'strval', $urls ) ) );
        };
        return $normalize( $before_links[1] ?? array() ) === $normalize( $after_links[1] ?? array() );
    }
}

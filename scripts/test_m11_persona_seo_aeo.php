<?php
/**
 * M1.1 persona / SEO / AEO targeted tests (15 cases).
 *
 * Usage: php scripts/test_m11_persona_seo_aeo.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );

if ( ! function_exists( 'wp_parse_url' ) ) {
    function wp_parse_url( $url, $component = -1 ) {
        return parse_url( $url, $component );
    }
}
if ( ! function_exists( 'get_option' ) ) {
    function get_option( $key, $default = false ) {
        return $GLOBALS['acb_test_settings'] ?? $default;
    }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $str ) {
        return trim( strip_tags( (string) $str ) );
    }
}

foreach ( array(
    'wp_json_encode' => fn( $d ) => json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
    'wp_strip_all_tags' => 'strip_tags',
    'trailingslashit' => fn( $u ) => rtrim( $u, '/' ) . '/',
) as $fn => $impl ) {
    if ( ! function_exists( $fn ) ) {
        if ( is_callable( $impl ) ) {
            $GLOBALS[ 'acb_test_impl_' . $fn ] = $impl;
            eval( 'function ' . $fn . '(...$a){return ($GLOBALS["acb_test_impl_' . $fn . '"])(...$a);}' );
        }
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-brand-persona-config.php';
require_once $root . '/includes/customers/class-acb-aeo-reader-gate.php';
require_once $root . '/includes/customers/class-acb-brand-persona-gate.php';
require_once $root . '/includes/customers/class-acb-brand-persona-rewrite.php';
require_once $root . '/includes/customers/class-acb-yoast-readability-gate.php';
require_once $root . '/includes/customers/class-acb-customer-content-artifact-cleanup.php';

if ( ! class_exists( 'ACB_Customer_Site_Guard' ) ) {
    require_once $root . '/includes/customers/class-acb-customer-site-guard.php';
}
if ( ! class_exists( 'ACB_Customer_Manager' ) ) {
    class ACB_Customer_Manager {
        public static function get( int $id ): ?array {
            return array( 'site_url' => 'https://fresco.cafe', 'id' => $id );
        }
    }
}
if ( ! class_exists( 'ACB_Customer_M11_Persona_Pipeline' ) ) {
    require_once $root . '/includes/customers/class-acb-customer-m11-persona-pipeline.php';
}

$failures = 0;
$passes   = 0;
function assert_true( bool $c, string $l ): void {
    global $failures, $passes;
    $c ? $passes++ : $failures++;
    echo ( $c ? 'PASS' : 'FAIL' ) . " {$l}\n";
}

$persona_cfg = ACB_Brand_Persona_Config::resolve( 6, 'M1.1' );
$values = $persona_cfg['values'] ?? array();
assert_true( ! empty( $values['brand_voice_profile'] ), 'persona config resolves into effective config' );
assert_true( ! empty( $values['brand_opinion'] ), 'fresco M1.1 brand opinion present' );

$flat = '<h1>מדריך</h1><h2>מהו מארז</h2><p>מארז טעימות קפה הוא מוצר עם מגוון דוגמאות קפה. הוא כולל סוגים שונים.</p>';
$flat_gate = ACB_Brand_Persona_Gate::diagnose( $flat, $values );
assert_true( empty( $flat_gate['passed'] ), 'missing brand point of view fails or warns' );
assert_true(
    in_array( $flat_gate['classification'], array( 'FACTUAL_BUT_FLAT', 'BRAND_VOICE_MISSING', 'READER_CONTEXT_MISSING' ), true ),
    'purely factual flat commercial article fails or warns'
);

$fake = $flat . '<p>זה פשוט מושלם! מדהים!</p>';
$fake_gate = ACB_Brand_Persona_Gate::diagnose( $fake, $values );
assert_true( in_array( 'FAKE_PERSONA', $fake_gate['blocking_issues'], true ), 'fake emotion fails' );

$salesy = $flat . '<p>אל תחמיצו את ההזדמנות! מבצע בלעדי רק היום!</p>';
$salesy_gate = ACB_Brand_Persona_Gate::diagnose( $salesy, $values );
assert_true( in_array( 'OVERLY_SALESY', $salesy_gate['blocking_issues'], true ), 'overly salesy copy fails' );

$empathy = '<h1>מדריך</h1><h2>למי</h2><p>אם אתם לא תמיד ברור מה מתאים לכם בכוס, מארז טעימות קפה יכול לעזור לגלות מה שמתאים לכם.</p>';
$empathy_gate = ACB_Brand_Persona_Gate::diagnose( $empathy, $values, array( 'after_persona_edit' => true ) );
assert_true( ! empty( $empathy_gate['answers']['reader_situation_acknowledged'] ), 'reader-empathy paragraph passes signal' );

$sensory = '<h1>מדריך</h1><h2>טעימה</h2><p>שימו לב לריח, לגוף הכוס ולחמיצות קלה במארז טעימות קפה.</p>';
$sensory_gate = ACB_Brand_Persona_Gate::diagnose( $sensory, $values, array( 'after_persona_edit' => true ) );
assert_true( in_array( 'sensory_language_present', $sensory_gate['signals'], true ), 'sensory factual coffee language passes' );

$sample_before = '<h1>מדריך: מארז טעימות קפה</h1><h2>מהו מארז טעימות קפה ולמי הוא מתאים</h2><p>מארז טעימות קפה הוא חבילה ייחודית הכוללת מגוון סוגי קפה בכמויות קטנות, המאפשרת לחובבי הקפה לגלות את הטעמים והארומות השונים לפני בחירה בהזמנה קבועה. מארז זה מתאים במיוחד לאנשים שמחפשים להכיר סוגי קפה חדשים. למי שמחפש מתנה מקורית לחובבי קפה, ולכאלה שרוצים להתנסות בטעמים שונים לפני התחייבות לרכישת שקיות גדולות יותר.</p><figure><img class="wp-image-10969" src="https://fresco.cafe/x.webp" alt="קפה" /></figure><p><a href="https://fresco.cafe/product/x/">קישור</a></p>';
$rewrite = ACB_Brand_Persona_Rewrite::apply_m11_micro_edits( $sample_before, $values );
assert_true( mb_stripos( $rewrite['html'], 'מארז טעימות קפה' ) !== false, 'persona rewrite preserves SEO keyphrase' );
assert_true( strpos( $rewrite['html'], 'wp-image-10969' ) !== false, 'persona rewrite preserves images' );
assert_true( strpos( $rewrite['html'], 'fresco.cafe/product' ) !== false, 'persona rewrite preserves Fresco-only internal links' );

$long_passive = str_repeat( 'הקפה נשפך בזהירות על ידי הבריסטה. ', 40 );
$read_bad = ACB_Yoast_Readability_Gate::analyze( '<p>' . $long_passive . '</p>' );
assert_true( (float) ( $read_bad['passive_voice_percent'] ?? 0 ) > 10, 'passive voice over 10% fails metric' );

$long_sentences = '<p>' . implode( ' ועוד ', array_fill( 0, 30, 'מילה ארוכה מאוד' ) ) . '.</p>';
$read_long = ACB_Yoast_Readability_Gate::analyze( $long_sentences );
assert_true( (float) ( $read_long['long_sentence_percent'] ?? 0 ) > 25 || empty( $read_long['passed'] ), 'long sentences over 25% fails' );

$fenced = ACB_Customer_Content_Artifact_Cleanup::scan( '<p>```html מארז טעימות קפה ```</p>' );
assert_true( empty( $fenced['passed'] ), 'code fence artifacts fail' );

$scope = ACB_Customer_M11_Persona_Pipeline::POST_SCOPE;
assert_true( (int) $scope['allowed_post_id'] === 10939, 'only post 10939 can be modified' );
assert_true( in_array( 10940, $scope['forbidden_post_ids'], true ), 'post 10940 forbidden' );

$effective = ACB_Article_Pipeline_Config::resolve( 6, array( 'article_slot' => 'M1.1' ) );
assert_true( ! empty( $effective['persona_config']['values']['brand_persona_required'] ), 'persona fields in effective config snapshot' );

echo "\nSUMMARY passes={$passes} failures={$failures}\n";
exit( $failures > 0 ? 1 : 0 );

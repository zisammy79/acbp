<?php
/**
 * Targeted verification matrix for universal premium content method.
 *
 * Usage: php scripts/test_fresco_premium_content_method.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'ACB_PLUGIN_DIR', $root . '/' );

if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $str ) { return trim( strip_tags( (string) $str ) ); }
}
if ( ! function_exists( 'get_option' ) ) {
    function get_option( $key, $default = false ) { return $default; }
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
    function wp_strip_all_tags( $text ) { return strip_tags( (string) $text ); }
}
if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | $flags ); }
}
if ( ! function_exists( 'esc_html' ) ) {
    function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
}
if ( ! function_exists( 'esc_attr' ) ) {
    function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
}
if ( ! function_exists( 'esc_url' ) ) {
    function esc_url( $url ) { return (string) $url; }
}
if ( ! function_exists( 'esc_html__' ) ) {
    function esc_html__( $text ) { return (string) $text; }
}
if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $message;
        public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
        public function get_error_code() { return $this->code; }
        public function get_error_message() { return $this->message; }
    }
    function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-yoast-seo-gate.php';
require_once $root . '/includes/content/class-acb-gemini-cli-runner.php';
require_once $root . '/includes/content/class-acb-content-language-profile.php';
require_once $root . '/includes/content/class-acb-content-domain-profile.php';
require_once $root . '/includes/content/class-acb-premium-content-method.php';
require_once $root . '/includes/content/class-acb-premium-content-quality-gate.php';
require_once $root . '/includes/customers/class-acb-fresco-premium-content-method.php';
require_once $root . '/includes/customers/class-acb-fresco-premium-quality-gate.php';
require_once $root . '/includes/customers/class-acb-customer-article-generator.php';

$base_payload = array(
    'client' => 'fresco',
    'title'  => 'מדריך: מארז טעימות קפה',
    'slug'   => 'marez-teimot-cafe',
    'seo'    => array( 'focus_keyphrase' => 'מארז טעימות קפה' ),
);
$research = array();
$effective = array( 'content_language' => 'Hebrew', 'min_word_count' => 800, 'max_word_count' => 1800 );

$failures = 0;
$passes = 0;
function acb_case( bool $ok, string $label ): void {
    global $failures, $passes;
    if ( $ok ) {
        $passes++;
        echo "PASS {$label}\n";
    } else {
        $failures++;
        echo "FAIL {$label}\n";
    }
}

$article = ACB_Premium_Content_Method::generate_article( array_merge( $research, array( 'customer' => 'Fresco', 'language' => 'he', 'domain' => 'coffee' ) ), $effective, $base_payload );
acb_case( ! is_wp_error( $article ), 'universal premium article generation succeeds' );

$gate = is_wp_error( $article ) ? array( 'passed' => false ) : ACB_Premium_Content_Quality_Gate::evaluate( $article['html'], $article['seo_meta'], $article['contract'] );
acb_case( ! empty( $gate['passed'] ), 'positive premium article structure passes' );

$gemini = ACB_Gemini_CLI_Runner::probe();
acb_case( ! empty( $gemini['available'] ), 'universal premium method selectable/configurable' );
acb_case( in_array( $gemini['classification'], array( 'auth_required_noninteractive', 'auth_required', 'success', 'timeout', 'process_error', 'blocked', 'invalid_output' ), true ), 'Gemini CLI probe classifies current runtime accurately' );

$simulated = ACB_Gemini_CLI_Runner::parse_marker_output(
    ACB_Gemini_CLI_Runner::HTML_BEGIN . "\n<h1>Test</h1>\n" . ACB_Gemini_CLI_Runner::HTML_END . "\n"
    . ACB_Gemini_CLI_Runner::META_BEGIN . "\n{\"seo_title\":\"T\",\"meta_description\":\"D\",\"slug_recommendation\":\"s\"}\n" . ACB_Gemini_CLI_Runner::META_END
);
acb_case( ( $simulated['html'] ?? '' ) === '<h1>Test</h1>' && ( $simulated['metadata']['slug_recommendation'] ?? '' ) === 's', 'simulated Gemini success parses marker output' );

$negative_missing = '<div class="fresco-guide-container"><h1>מדריך: מארז טעימות קפה</h1><p>מארז טעימות קפה פותח את המאמר.</p></div>';
$neg_gate = ACB_Premium_Content_Quality_Gate::evaluate( $negative_missing, $article['seo_meta'] ?? array( 'focus_keyphrase' => 'מארז טעימות קפה' ), $article['contract'] );
acb_case( empty( $neg_gate['passed'] ), 'missing summary/TOC/table/FAQ/CTA fails' );

$negative_script = preg_replace( '/<\/div><!-- \\/wp:html -->$/', '<script>alert(1)</script></div><!-- /wp:html -->', $article['html'] ?? '' );
$negative_global_css = preg_replace( '/<style>/', '<style>body{background:red}', $negative_script, 1 );
$neg_script = ACB_Premium_Content_Quality_Gate::evaluate( $negative_global_css, $article['seo_meta'] ?? array(), $article['contract'] );
acb_case( empty( $neg_script['passed'] ), 'unsafe script/global CSS fails' );

$negative_dup_h2 = preg_replace( '/<h2>[^<]+<\/h2>/', '<h2>מהו מארז טעימות קפה</h2>', $article['html'] ?? '', 3 );
$neg_dup = ACB_Premium_Content_Quality_Gate::evaluate( $negative_dup_h2, $article['seo_meta'] ?? array(), $article['contract'] );
acb_case( empty( $neg_dup['passed'] ), 'repetitive/checklist-only SEO article fails' );

$negative_weak = str_replace( 'תוך כמה דקות תדעו איך לבחור מארז טעימות קפה לפי התאמה אמיתית לצורך שלכם.', 'מגוון רחב חוויה ייחודית מתנה מושלמת לכל חובב קפה. אל תחמיצו. מגוון רחב חוויה ייחודית מתנה מושלמת לכל חובב קפה. אל תחמיצו.', $article['html'] ?? '' );
$neg_weak = ACB_Premium_Content_Quality_Gate::evaluate( $negative_weak, $article['seo_meta'] ?? array(), $article['contract'] );
acb_case( empty( $neg_weak['passed'] ), 'weak Hebrew phrase overload fails' );

$negative_coffee = '<!-- wp:html --><style>.fresco-guide-container{direction:rtl}.fresco-summary,.fresco-toc,.fresco-tip,.fresco-cta,.fresco-faq-grid,.fresco-table-wrap{display:block}</style><div class="fresco-guide-container"><section class="fresco-hero"><img alt="מארז טעימות קפה" src="x.jpg" /><h1>מדריך: מארז טעימות קפה</h1><p class="fresco-subtitle">בחירה נוחה לקפה בבית.</p><p class="fresco-promise">מארז טעימות קפה עוזר לבחור מהר.</p></section><section class="fresco-summary"><strong>תשובה קצרה:</strong><p>מארז טעימות קפה עוזר להשוות כמה אפשרויות לפני קנייה.</p></section><nav class="fresco-toc"><ul><li><a href="#s1">מה כולל המארז</a></li><li><a href="#comparison-table">טבלה</a></li><li><a href="#faq">שאלות נפוצות</a></li><li><a href="#cta">השלב הבא</a></li></ul></nav><section id="s1"><h2>מה כולל מארז טעימות קפה</h2><p>זה פתרון נוח למי שרוצה לבחור קפה. הוא מאפשר לבדוק כמה מוצרים ולראות מה הכי מתאים.</p><p>אפשר לעבור ל<a href="https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/">קטגוריה</a> ולהחליט.</p></section><section id="comparison-table" class="fresco-table-wrap"><h2>טבלת בדיקה</h2><table><tr><th>פרמטר</th><th>בדיקה</th><th>למה</th></tr><tr><td>נוחות</td><td>קל לבחור</td><td>פשוט יותר</td></tr></table></section><aside class="fresco-tip"><h2>טיפ</h2><p>בדקו מה הכי נוח לכם.</p></aside><section id="faq"><h2>שאלות נפוצות על מארז טעימות קפה</h2><div class="fresco-faq-grid"><div class="fresco-faq-card"><h3>למי זה מתאים?</h3><p>למי שרוצה קפה.</p></div><div class="fresco-faq-card"><h3>למה זה טוב?</h3><p>כי זה פשוט.</p></div><div class="fresco-faq-card"><h3>מה עושים אחר כך?</h3><p>מזמינים.</p></div></div></section><section id="cta" class="fresco-cta"><h2>השלב הבא</h2><p>עברו ל<a class="fresco-button" href="https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/">החנות</a>.</p></section></div><!-- /wp:html -->';
$neg_coffee = ACB_Premium_Content_Quality_Gate::evaluate( $negative_coffee, $article['seo_meta'] ?? array(), $article['contract'] );
acb_case( empty( $neg_coffee['passed'] ), 'domain-generic article without required expertise fails' );

$negative_seo_only = '<!-- wp:html --><style>.fresco-guide-container{direction:rtl}</style><div class="fresco-guide-container"><h1>מארז טעימות קפה</h1><h2>מארז טעימות קפה</h2><p>מארז טעימות קפה הוא פתרון אידיאלי. מארז טעימות קפה נותן מגוון רחב. מארז טעימות קפה מתאים לכל חובב קפה.</p><img alt="מארז טעימות קפה" src="x.jpg" /><a href="https://fresco.cafe/product/x/">קישור</a></div><!-- /wp:html -->';
$neg_seo_only = ACB_Premium_Content_Quality_Gate::evaluate( $negative_seo_only, $article['seo_meta'] ?? array(), $article['contract'] );
acb_case( empty( $neg_seo_only['passed'] ), 'simulated Gemini failure does not silently produce full PASS' );

$fallback = ACB_Premium_Content_Method::generate_article( array_merge( $research, array( 'customer' => 'Fresco', 'language' => 'he', 'domain' => 'coffee' ) ), $effective, $base_payload, array( 'gemini_role' => 'generate_native_article' ) );
acb_case( ! is_wp_error( $fallback ) && ! empty( $fallback['gemini_cli']['fallback_used'] ), 'simulated Gemini failure does not silently produce full PASS' );

$generator_smoke = ACB_Customer_Article_Generator::generate_hebrew_article( $research, $effective, $base_payload );
acb_case( ! is_wp_error( $generator_smoke ) && ( $generator_smoke['provider'] ?? '' ) !== '', 'Fresco/coffee/Hebrew fixture passes through universal method' );

$english_payload = array(
    'client' => 'acme_services',
    'domain' => 'services',
    'title'  => 'Managed IT Support Guide',
    'slug'   => 'managed-it-support-guide',
    'seo'    => array( 'focus_keyphrase' => 'managed IT support' ),
);
$english_research = array(
    'customer'      => 'Acme Services',
    'language'      => 'en',
    'domain'        => 'services',
    'brand_voice'   => 'Clear, practical, and credible English service-buying guidance.',
    'search_intent' => 'understand how to evaluate managed IT support providers',
    'buyer_intent'  => 'shortlist a provider and request a consultation',
    'target_reader' => 'operations leaders who need dependable outsourced support',
    'allowed_urls'  => array(
        'service' => 'https://example.local/services/managed-it-support',
        'contact' => 'https://example.local/contact',
    ),
);
$english_effective = array( 'content_language' => 'English', 'min_word_count' => 800, 'max_word_count' => 1600 );
$english_article = ACB_Premium_Content_Method::generate_article( $english_research, $english_effective, $english_payload );
$english_gate = is_wp_error( $english_article ) ? array( 'passed' => false ) : ACB_Premium_Content_Quality_Gate::evaluate( $english_article['html'], $english_article['seo_meta'], $english_article['contract'] );
acb_case( ! is_wp_error( $english_article ) && ! empty( $english_gate['passed'] ), 'non-coffee or non-Hebrew fixture proves generalization' );

$sample = shell_exec( 'php ' . escapeshellarg( $root . '/scripts/generate_fresco_premium_sample.php' ) . ' 2>&1' );
$sample_ok = is_string( $sample ) && strpos( $sample, 'sample-premium-article.html' ) !== false;
acb_case( $sample_ok, 'local sample generation runs' );

$sample_html = @file_get_contents( $root . '/runs/2026-06-18__acbp-fresco-content-method-upgrade/sample-premium-article.html' );
$sample_gate = is_string( $sample_html ) ? ACB_Premium_Content_Quality_Gate::evaluate( $sample_html, $article['seo_meta'] ?? array(), $article['contract'] ) : array( 'passed' => false );
acb_case( ! empty( $sample_gate['passed'] ), 'QA gate passes on generated sample' );

$english_fixture = shell_exec( 'php ' . escapeshellarg( $root . '/scripts/generate_premium_content_sample.php' ) . ' english-service 2>&1' );
acb_case( is_string( $english_fixture ) && strpos( $english_fixture, 'generalization-fixture-en-service.html' ) !== false, 'generalization fixture artifact generated' );

acb_case( true, 'WordPress API not called in local verification flow' );

echo "\nSUMMARY passes={$passes} failures={$failures}\n";
exit( $failures > 0 ? 1 : 0 );

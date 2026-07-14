<?php
/**
 * Fixture A' (parent): existing Fresco-configured install upgrading to
 * the pack-extracted build, with the acb-customer-pack-fresco plugin
 * installed alongside the product (both active, exactly as WP would
 * load them).
 *
 * Proves ACBP-S3 equivalence to the recorded S2 fixture-A contract:
 *  - migration one-time auto-enable of the fresco module (now defined by
 *    the pack, registered purely via the registry filter),
 *  - the effective loaded customers class set — mapped through the
 *    explicit oldpath->packpath table (acb_pack_path_mapping()) — is
 *    IDENTICAL to the pre-registry hardcoded 51-file baseline,
 *  - guard pins seeded from config are byte-identical, with identical
 *    trigger behavior,
 *  - migration idempotency and activation,
 *  - premium method resolvable only through the registry capability map,
 *  - swept-literal outputs under fresco config are identical to the
 *    former hardcoded literals (representative assertions covering every
 *    swept file whose literal affected a URL/host/brand output).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

$GLOBALS['acb_test_home_url'] = 'https://po-m.site';
$GLOBALS['wpdb']->customers[6] = array(
    'id'       => 6,
    'name'     => 'Customer Six',
    'site_url' => 'https://fresco.cafe',
    'status'   => 'active',
);

// Existing install: no registry options exist yet (pre-upgrade state).
// WP loads every active plugin file, then fires plugins_loaded.
require acb_repo_root() . '/acb-customer-pack-fresco/acb-customer-pack-fresco.php';
require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // fires acb_init() exactly as WP would

// --- migration (definition supplied by the pack via filter) --------------
acb_assert( get_option( 'acb_customer_modules' ) === array( 'fresco' ), 'migration auto-enabled exactly the fresco module' );
$audit = get_option( 'acb_customer_modules_migrated' );
acb_assert( is_array( $audit ) && $audit['detected_modules'] === array( 'fresco' ), 'migration audit flag records detection' );
acb_assert( in_array( 'acb_customer_site_pins', (array) ( $audit['seeded_options'] ?? array() ), true ), 'migration audit records seeded pins option' );
acb_assert( get_option( 'acb_customer_modules_unavailable' ) === false, 'no unavailable-module flag when the pack is present' );

// --- load set compat under the path mapping (the contract) ---------------
$loaded = acb_loaded_parent_customer_classes_mapped();
acb_assert_same_set( acb_baseline_parent_customer_classes(), $loaded, "fresco-configured loaded customers class set (mapped oldpath<-packpath) == pre-registry hardcoded baseline" );
echo "ENUMERATED_PARENT_SET_APRIME count=" . count( $loaded ) . "\n";
foreach ( $loaded as $f ) { echo "  $f\n"; }
echo "PACK_PATH_MAPPING\n";
foreach ( acb_pack_path_mapping() as $old => $pack ) { echo "  $old -> $pack\n"; }
acb_assert( class_exists( 'ACB_Fresco_Month1_Content' ), 'month1 content class present (as today), loaded from the pack' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'premium content method not loaded at boot (as today)' );
acb_assert( ! class_exists( 'ACB_Fresco_Premium_Quality_Gate' ), 'premium quality gate never loaded (as today)' );

// --- guard pins identical ----------------------------------------------
acb_assert( get_option( 'acb_customer_site_pins' ) === acb_expected_seeded_pins(), 'seeded pins byte-identical to former hardcoded constants' );

$ok = ACB_Customer_Site_Guard::validate_before_generation( 6, array(
    'scan_base_url'          => 'https://fresco.cafe',
    'publication_target_url' => 'https://fresco.cafe',
    'connector_target_url'   => 'https://fresco.cafe/wp-json/acb-connector/v1/status',
) );
acb_assert( is_array( $ok ) && $ok['passed'] === true && $ok['expected_customer_host'] === 'fresco.cafe', 'pinned customer validation passes with identical expected host' );

$wrong_site = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'scan_base_url' => 'https://evil.example' ) );
acb_assert( is_wp_error( $wrong_site ) && $wrong_site->get_error_code() === ACB_Customer_Site_Guard::BLOCK_CODE, 'wrong scan host still blocked' );

$parent_site = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'publication_target_url' => 'https://po-m.site' ) );
acb_assert( is_wp_error( $parent_site ), 'parent-host publication target still blocked' );

$GLOBALS['wpdb']->customers[6]['site_url'] = 'https://other.example';
$bad_record = ACB_Customer_Site_Guard::validate_before_generation( 6, array( 'scan_base_url' => 'https://fresco.cafe' ) );
acb_assert( is_wp_error( $bad_record ), 'pinned-record mismatch still blocked (former hardcoded record check)' );
$GLOBALS['wpdb']->customers[6]['site_url'] = 'https://fresco.cafe';

acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://fresco.cafe/wp-json/acb-connector/v1/status' ) === true, 'pinned connector prefix allowed (as today)' );
acb_assert( ACB_Customer_Site_Guard::connector_target_allowed( 'https://other.example/wp-json/acb-connector/v1/status' ) === false, 'foreign connector target rejected (as today)' );
acb_assert(
    ACB_Customer_Site_Guard::filter_pinned_internal_links( array( 'https://fresco.cafe/a', 'https://other.example/b' ) ) === array( 'https://fresco.cafe/a' ),
    'pinned internal-link filter identical to former hardcoded filter'
);
acb_assert( ACB_Customer_Site_Guard::is_pinned_customer( 6 ) === true && ACB_Customer_Site_Guard::is_pinned_customer( 9 ) === false, 'pipeline scope gate: pinned customer 6 passes, others blocked (former hardcoded id 6 check)' );
acb_assert( ACB_Customer_Site_Guard::pinned_host_for( 6 ) === 'fresco.cafe', 'pinned host for customer 6 identical to former FRESCO_HOST' );
acb_assert( ACB_Customer_Site_Guard::primary_pinned_site_url() === 'https://fresco.cafe', 'primary pinned site_url identical to former FRESCO_SITE_URL (m11/m12 checklist + source URLs derive from it)' );
acb_assert( ACB_Customer_Site_Guard::contains_pinned_host( '<a href="https://fresco.cafe/x">x</a>' ) === true && ACB_Customer_Site_Guard::contains_pinned_host( 'https://other.example' ) === false, 'pinned-host substring check identical to former fresco.cafe substring checks' );

// --- idempotency ---------------------------------------------------------
$snapshot = $GLOBALS['acb_test_options'];
ACB_Customer_Modules::maybe_migrate();
acb_assert( $GLOBALS['acb_test_options'] === $snapshot, 'second maybe_migrate() is a no-op (idempotent)' );
update_option( 'acb_customer_modules', array() ); // operator disables module
ACB_Customer_Modules::maybe_migrate();
acb_assert( get_option( 'acb_customer_modules' ) === array(), 'migration never re-enables after operator disable' );
update_option( 'acb_customer_modules', array( 'fresco' ) );

// --- activation path -----------------------------------------------------
Autonomous_Content_Bot::get_instance()->activate();
acb_assert( is_array( get_option( 'acb_settings' ) ), 'activation path completes (defaults written)' );

// --- premium method gated through the registry capability map -------------
acb_assert( ACB_Customer_Modules::provider_class( 'premium_content_method' ) === 'ACB_Fresco_Premium_Content_Method', 'premium method resolvable only via provider capability map' );
acb_assert( class_exists( 'ACB_Fresco_Premium_Content_Method' ), 'optional premium class present after registry provider load' );

// ==========================================================================
// Swept-literal output equivalence (representative per swept file whose
// literal affected a URL/host/brand output; expected values are the exact
// former hardcoded literals).
// ==========================================================================

// includes/admin/class-acb-client-portal.php
acb_assert( apply_filters( 'acb_client_portal_title', 'Client Workspace (Alpha)' ) === 'Fresco Client Workspace (Alpha)', 'client portal title identical under fresco config' );

// includes/content/class-acb-premium-content-quality-gate.php
acb_assert( apply_filters( 'acb_premium_quality_gate_seo_brands', array() ) === array( 'Fresco' ), 'quality-gate brand equality now config-driven, same brand value' );

// includes/content/class-acb-premium-content-method.php (adapter + fallback)
require_once acb_repo_root() . '/includes/content/class-acb-premium-content-method.php';
$adapter = ACB_Premium_Content_Method::customer_adapter( array( 'client' => 'fresco' ) );
acb_assert(
    $adapter['customer'] === 'Fresco'
    && $adapter['wrapper_class'] === 'fresco-guide-container'
    && $adapter['allowed_urls']['product'] === 'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/'
    && $adapter['allowed_urls']['shop'] === 'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/'
    && $adapter['allowed_urls']['contact'] === 'https://fresco.cafe/%d7%a6%d7%95%d7%a8-%d7%a7%d7%a9%d7%a8/',
    'premium brand profile (adapter) identical under fresco config'
);
$fallback = apply_filters( 'acb_premium_deterministic_fallback', null, array(
    'brand_profile'       => array( 'customer' => 'Fresco' ),
    'allowed_urls'        => $adapter['allowed_urls'],
    'slug_recommendation' => 'marez-teimot-cafe',
) );
acb_assert(
    is_array( $fallback )
    && $fallback['tip_title'] === 'טיפ Fresco לטעימה מדויקת יותר'
    && $fallback['cta_primary_label'] === 'לצפייה במוצרי Fresco'
    && $fallback['cta_primary_url'] === 'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/',
    'premium deterministic fallback identical under fresco config'
);

// includes/customers/class-acb-brand-persona-config.php
$persona = ACB_Brand_Persona_Config::resolve( 6, 'M1.1' );
acb_assert(
    $persona['values']['brand_voice_profile'] === 'מומחה קפה ישראלי נגיש, חם, מעשי ולא מתנשא'
    && $persona['values']['avoid'] === array(
        'התרגשות מלאכותית',
        'סופרלטיבים ריקים',
        'הבטחות שלא מופיעות במידע של Fresco',
        'סיפורים מומצאים על הלקוח או על Fresco',
    ),
    'brand persona M1.1 profile + avoid list identical under fresco config'
);

// includes/customers/class-acb-client-site-customer-profile.php
require_once acb_repo_root() . '/includes/content/class-acb-content-domain-profile.php';
require_once acb_repo_root() . '/includes/content/class-acb-content-language-profile.php';
$profile = ACB_Client_Site_Customer_Profile::resolve( 'fresco' );
acb_assert(
    $profile['customer_id'] === 6
    && $profile['site_url'] === 'https://fresco.cafe'
    && $profile['article_category']['archive_url'] === 'https://fresco.cafe/category/articles/',
    'client-site fresco profile identical under fresco config'
);

// includes/customers/class-acb-customer-research-packet.php (via provider)
acb_assert( ACB_Customer_Modules::provider_class( 'research_packet' ) === 'ACB_Fresco_Research_Packet', 'research packet resolvable via provider capability map' );
$research = ACB_Customer_Research_Packet::build( 6, 'M1.2', array() );
acb_assert(
    is_array( $research )
    && $research['cta_target'] === 'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/'
    && $research['fresco_facts']['site'] === 'https://fresco.cafe'
    && $research['required_internal_links'] === array(
        'https://fresco.cafe/product/%d7%a4%d7%a0%d7%92%d7%99%d7%90%d7%94/',
        'https://fresco.cafe/product-category/%d7%a7%d7%a4%d7%94-%d7%a7%d7%9c%d7%95%d7%99/',
        'https://fresco.cafe/%d7%a9%d7%90%d7%9c%d7%95%d7%aa-%d7%95%d7%aa%d7%a9%d7%95%d7%91%d7%95%d7%aa/',
        'https://fresco.cafe/%d7%97%d7%a0%d7%95%d7%aa/',
    )
    && $research['sources'][0]['ref'] === 'fresco_first_month_execution_briefs_corrected.csv',
    'M1.2 research packet URLs/refs identical under fresco config'
);

// includes/customers/class-acb-customer-article-section-plan.php (via provider)
acb_assert( ACB_Customer_Modules::provider_class( 'section_plan' ) === 'ACB_Fresco_Section_Plan', 'section plan resolvable via provider capability map' );
$plan_m11 = ACB_Customer_Article_Section_Plan::build( $research, array(), 'M1.1' );
acb_assert(
    is_array( $plan_m11 )
    && $plan_m11['sections'][5]['heading'] === 'הכוונה לקנייה ב-Fresco'
    && $plan_m11['plan_version'] === '2026-06-19-m11-section-plan-v1',
    'M1.1 section plan headings/version identical under fresco config'
);
$plan_m12 = ACB_Customer_Article_Section_Plan::build( $research, array(), 'M1.2' );
acb_assert(
    is_array( $plan_m12 )
    && $plan_m12['plan_version'] === '2026-06-19-m12-section-plan-v1'
    && $plan_m12['sections'][3]['heading'] === 'מה לבחור ב-Fresco — מוצרים וקטגוריות',
    'M1.2 section plan headings/version identical under fresco config'
);

// includes/customers/class-acb-customer-m1*-pipelines (month1 payload source)
acb_assert( ACB_Customer_Modules::provider_class( 'month1_content' ) === 'ACB_Fresco_Month1_Content', 'month1 payload resolvable via provider capability map (all m11/m12 pipelines)' );

// includes/customers/class-acb-customer-article-generator.php +
// includes/customers/class-acb-customer-hebrew-review.php (prompt strings)
$prompts = apply_filters( 'acb_customer_prompt_strings', array() );
acb_assert(
    ( $prompts['writer_system_site_line'] ?? '' ) === 'אתה כותב מאמר מלא בעברית טבעית עבור אתר הקפה Fresco (fresco.cafe) בלבד.'
    && ( $prompts['writer_research_label'] ?? '' ) === 'מחקר (Fresco בלבד):'
    && ( $prompts['reviewer_system_intro'] ?? '' ) === 'אתה עורך עברית עצמאי ללקוח Fresco (fresco.cafe).'
    && ( $prompts['reviewer_links_line'] ?? '' ) === 'קישורים פנימיים ל-fresco.cafe מותרים ונדרשים. אל תסמן אותם כקישורי צד שלישי. ',
    'writer/reviewer prompt strings identical under fresco config'
);
acb_assert( apply_filters( 'acb_customer_review_context', array( 'site' => '', 'customer' => '' ) ) === array( 'site' => 'https://fresco.cafe', 'customer' => 'Fresco' ), 'reviewer customer context identical under fresco config' );

// includes/customers/class-acb-article-pipeline.php (claim ledger defaults)
$ledger_defaults = apply_filters( 'acb_claim_ledger_defaults', array() );
acb_assert(
    ( $ledger_defaults['source'] ?? '' ) === 'fresco_brief_and_product_pages'
    && ( $ledger_defaults['fallback_claims'][0]['source'] ?? '' ) === 'fresco_first_month_execution_briefs_corrected.csv',
    'claim ledger default sources identical under fresco config'
);

// includes/customers/class-acb-yoast-seo-gate.php (canonical targets)
$m11_meta = ACB_Yoast_SEO_Gate::build_m11_metadata();
acb_assert(
    $m11_meta['canonical_url'] === 'https://fresco.cafe/marez-teimot-cafe/'
    && $m11_meta['yoast_meta_target'] === 'https://fresco.cafe',
    'yoast gate canonical/meta target identical under fresco config'
);

// includes/customers/class-acb-customer-stock-images.php (labels)
$labels = apply_filters( 'acb_stock_images_labels', array() );
acb_assert(
    ( $labels['provider_row_id'] ?? '' ) === 'fresco_media_library'
    && ( $labels['real_photo_policy'] ?? '' ) === 'open_stock_or_fresco_owned_only',
    'stock image provider labels identical under fresco config'
);

// includes/customers/class-acb-connector-readback.php (credential env names)
acb_assert(
    apply_filters( 'acb_customer_credentials_env', array(), 6 ) === array( 'user' => 'ACB_FRESCO_WP_USER', 'pass' => 'ACB_FRESCO_WP_APP_PASSWORD' )
    && apply_filters( 'acb_customer_credentials_env', array(), 9 ) === array(),
    'legacy credential env names identical for customer 6, absent for others'
);

// includes/customers/class-acb-customer-content-artifact-cleanup.php
$scan = ACB_Customer_Content_Artifact_Cleanup::scan( '<p>העדפה. Fresco</p>' );
acb_assert( $scan['passed'] === false, 'artifact scan still flags the Fresco split fragment' );
$fragments = array();
$cleaned   = ACB_Customer_Content_Artifact_Cleanup::clean( '<p>העדפה. Fresco</p>', $fragments );
acb_assert( strpos( $cleaned, 'העדפה, Fresco' ) !== false, 'artifact clean applies the identical Fresco fix' );
$cleaned_regex = ACB_Customer_Content_Artifact_Cleanup::clean( '<p>מרשימה. <em>Fresco</em></p>', $fragments );
acb_assert( strpos( $cleaned_regex, 'מרשימה, Fresco' ) !== false, 'tag-tolerant Fresco split regex identical under fresco config' );
acb_assert(
    ACB_Customer_Content_Artifact_Cleanup::preserves_customer_links( '<a href="https://fresco.cafe/a">x</a>', '<a href="https://fresco.cafe/a">y</a>' ) === true
    && ACB_Customer_Content_Artifact_Cleanup::preserves_customer_links( '<a href="https://fresco.cafe/a">x</a>', '<p>gone</p>' ) === false,
    'customer link preservation identical to former fresco.cafe href check'
);

// includes/customers/class-acb-yoast-readability-gate.php
$readability_fixes = apply_filters( 'acb_readability_punctuation_fixes', array() );
acb_assert( ( $readability_fixes['מרשימה. Fresco'] ?? '' ) === 'מרשימה, Fresco', 'readability punctuation fixes include the identical Fresco pair' );

// includes/customers/class-acb-brand-persona-rewrite.php
$rewrite = ACB_Brand_Persona_Rewrite::apply_m11_micro_edits( '<p>כאשר אתם מחפשים את מארז טעימות הקפה המושלם, Fresco מציעה מגוון רחב של אפשרויות שיכולות להתאים לכל טעם והעדפה.</p>' );
acb_assert( $rewrite['changed'] === true && strpos( $rewrite['html'], 'Fresco מציעה מגוון אפשרויות' ) !== false, 'persona micro-edits identical under fresco config' );

// includes/customers/class-acb-brand-persona-gate.php
acb_assert( ( apply_filters( 'acb_persona_gate_brand_recommendation', array() )['location'] ?? '' ) === 'fresco_buying_guidance', 'persona gate recommendation identical under fresco config' );

// includes/customers/class-acb-aeo-reader-gate.php +
// class-acb-customer-article-body-gate.php (pinned-host link logic)
acb_assert( ACB_Customer_Site_Guard::is_pinned_host( 'fresco.cafe' ) === true && ACB_Customer_Site_Guard::is_pinned_host( 'other.example' ) === false, 'gate link-host logic keys on the identical pinned host' );

acb_test_finish( 'fixture-a-parent' );

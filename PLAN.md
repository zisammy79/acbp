> **Superseded:** This file documents older journey work. For the current stabilization plan, see `docs/project/PLAN.md`.

# PLAN.md — v2.1.0 User Journey Implementation

**Branch:** `release/v2.1.0-readme`
**Date:** 2026-02-20
**Inputs:** `UI_ACTION_MAP.md`, `COPY_STRING_REPORT.md`, `WIZARD_FEASIBILITY.md`, `GAP_REPORT.md`
**Estimated new lines:** ~555
**Files touched:** 4 (no new files, no deletions)

---

## Guiding Principles

1. **Smallest diff** — additive inserts only; no refactors, no deletions.
2. **Existing option keys only** — `acb_settings`, `acb_aeo_settings`. No new DB tables/options.
3. **Existing security patterns** — `check_admin_referer()` + `current_user_can('manage_options')` for `admin_post` handlers; `check_ajax_referer()` + `current_user_can('manage_options')` for `wp_ajax` handlers (matching `UI_ACTION_MAP.md` conventions).
4. **Existing render patterns** — inline-style HTML with `esc_html_e()` / `esc_attr()` / `esc_url()`. No new CSS classes beyond those already in `admin.css`.
5. **Soft gate** — wizard redirects only when no API key AND `acb_onboarding_completed` is false (existing pattern at `class-acb-onboarding-wizard.php:38-68`).
6. **i18n-safe** — all new user-facing strings wrapped in `__()` / `esc_html_e()` with `'autonomous-content-bot'` text domain.
7. **No new files** — all changes inside 4 existing files.

---

## 1. Setup Wizard Expansion

**File:** `includes/admin/class-acb-onboarding-wizard.php` (660 lines)

### 1.1 Fix redirect gate

**Location:** Line 55, `$plugin_pages` array.

**Current:**
```php
$plugin_pages = array( 'autonomous-content-bot', 'acb-cockpit', 'acb_planner', 'acb-logs' );
```

**After:**
```php
$plugin_pages = array( 'autonomous-content-bot', 'acb-cockpit', 'acb_planner', 'acb-planner', 'acb-optimizer', 'acb-settings', 'acb-logs' );
```

**Why:** Gate misses `acb-planner` (hyphen variant), `acb-optimizer`, and `acb-settings` — users can bypass wizard via those URLs. Confirmed from `UI_ACTION_MAP.md`: all five submenu pages (`acb-cockpit`, `acb-optimizer`, `acb-planner`, `acb-settings`, `acb-logs`) must be gated.

### 1.2 Expand from 4 steps to 8 steps

**Reuse strategy** (per `WIZARD_FEASIBILITY.md`): extend existing `ACB_Onboarding_Wizard` rather than creating new pages. Pull field definitions from existing settings render methods.

**New step mapping:**

| Step | Method | Content | Data Source | Saves To |
|------|--------|---------|-------------|----------|
| 1 | `render_step_welcome()` | Unchanged welcome text | — | — |
| 2 | `render_step_prerequisites()` | PHP/WP/memory/extensions/permalinks | `phpversion()`, `get_bloginfo()`, `ini_get()`, `extension_loaded()`, `get_option('permalink_structure')` | Read-only |
| 3 | `render_step_api_keys($settings)` | Renumbered from old step 2 | `acb_settings` | `acb_settings` |
| 4 | `render_step_google_integrations($settings)` | GA4 property ID, GSC site URL | `acb_settings` field names from `autonomous-content-bot.php:942` | `acb_settings` |
| 5 | `render_step_brand_keywords($settings)` | Org name, description, industry + LLM keywords | `acb_aeo_settings[organization_details]` + `acb_settings[targeted_llm_keywords]` (field at `autonomous-content-bot.php:1805`) | `acb_aeo_settings` + `acb_settings` |
| 6 | `render_step_models($settings)` | Renumbered from old step 3 | `acb_settings` | `acb_settings` |
| 7 | `render_step_publishing_social($settings)` | post_type, dry_run, social promotion toggle | `acb_settings` defaults at `autonomous-content-bot.php:233-331` | `acb_settings` |
| 8 | `render_step_first_draft($settings)` | Renumbered from old step 4 | — | — |

**New render methods (~195 lines total):**

- **`render_step_prerequisites()`** (~60 lines): Read-only environment checks. Green check / red X for each. "Continue" always enabled — purely informational.
  - PHP version: `version_compare(PHP_VERSION, '7.4', '>=')`
  - WordPress version: `version_compare(get_bloginfo('version'), '5.8', '>=')`
  - Memory: `ini_get('memory_limit')` ≥ 256M
  - Extensions: `extension_loaded()` for openssl, curl, json, mbstring
  - Permalinks: `get_option('permalink_structure')` non-empty

- **`render_step_google_integrations($settings)`** (~50 lines): Optional step.
  - `enable_analytics` checkbox
  - `ga_property_id` text input (label: "Google Analytics 4 Property ID")
  - `gsc_site_url` text input (label: "Google Search Console Site URL" — per `COPY_STRING_REPORT.md` fix)
  - "Skip this step" link → step 5

- **`render_step_brand_keywords($settings)`** (~45 lines): Combined org + keywords.
  - Organization name, description, industry from `acb_aeo_settings[organization_details]`
  - Targeted LLM Keywords textarea from `acb_settings[targeted_llm_keywords]` — reuses same placeholder and description as `render_llm_keywords_field()` at `autonomous-content-bot.php:1805-1809`

- **`render_step_publishing_social($settings)`** (~40 lines): Publishing defaults.
  - `post_type` select: post, page
  - `dry_run` checkbox with explanation
  - `enable_social_promotion` master toggle
  - Per-platform enables: `enable_twitter_promotion`, `enable_linkedin_promotion` (API keys deferred to Settings page)

**Modify `ajax_save_step()`** (line 524): Add cases in switch for steps 4, 5, 7.
- Step 2 (prerequisites): No save needed — skip straight to `next_url`.
- Step 4 (Google): Save `enable_analytics`, `ga_property_id`, `gsc_site_url` to `acb_settings`.
- Step 5 (Brand/Keywords): Save org fields to `acb_aeo_settings[organization_details]`, keywords to `acb_settings[targeted_llm_keywords]`.
- Step 7 (Publishing): Save `post_type`, `dry_run`, `enable_social_promotion`, per-platform toggles to `acb_settings`.

**Modify `render_wizard()` (line 107):**
- Update step count: `$i <= 8` in progress indicator loop.
- Update labels array: `array(1 => 'Welcome', 2 => 'Prerequisites', 3 => 'API Keys', 4 => 'Google', 5 => 'Brand', 6 => 'Models', 7 => 'Publishing', 8 => 'First Draft')`.
- Update switch/case to route steps 1-8 to correct methods.

**Modify all Back/Continue links:** Renumber all `step=N` references for 8-step flow.

### 1.3 Wizard completion → Discovery redirect

**Location:** `ajax_complete()` (line 652) and JS completion handler (line 231-238).

**PHP change:**
```php
update_option( self::OPTION_COMPLETED, true );
wp_send_json_success( array(
    'redirect' => admin_url( 'admin.php?page=acb-optimizer&subtab=gaps&first_scan=1' ),
) );
```

**JS change** (line 236):
```javascript
// Before: window.location.href = '...acb-cockpit...';
// After:
window.location.href = response.data.redirect || '<?php echo esc_url( admin_url( "admin.php?page=acb-cockpit" ) ); ?>';
```

---

## 2. Discovery Hub Consolidation

**File:** `includes/aeo/class-aeo-admin.php` (6009 lines)

### 2.1 Register new handler in constructor

**Location:** Constructor, after line 53 (`admin_post_acb_remove_from_refresh_queue`).

```php
add_action( 'admin_post_acb_save_discovery_keywords', array( $this, 'handle_save_discovery_keywords' ) );
```

### 2.2 AEO Readiness Score card

**Location:** `render_content_gaps_page()` — insert after line 4391 (after status notices block, before the flex container).

**Logic:** Call existing methods:
```php
$stats = $this->gather_dashboard_stats();
$diagnostics = $this->run_crawlability_diagnostics();
$readiness = $this->calculate_aeo_readiness_score( $stats, $diagnostics );
```

**Render:** Compact card with grade letter (A-F), score %, color coding, and link to Optimizer Overview (`?subtab=dashboard`). Uses existing `$readiness['grade']`, `$readiness['grade_color']`, `$readiness['score']`. (~30 lines)

### 2.3 Keywords saved status notice

**Location:** `render_content_gaps_page()` — in status notice block, after line 4388 (`'cleared' === $_GET['status']`).

```php
<?php elseif ( 'keywords_saved' === $_GET['status'] ) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Keywords saved.', 'autonomous-content-bot' ); ?></p></div>
```

### 2.4 Targeted LLM Keywords editor

**Location:** `render_content_gaps_page()` — insert after line 4525 (after the "How to Export from GSC" card, still within the sidebar column).

**Render:** New card with:
- Heading: "Targeted LLM Keywords"
- Textarea with `acb_settings[targeted_llm_keywords]` current value (loaded via `get_option('acb_settings')`)
- Form posting to `admin-post.php` with `action=acb_save_discovery_keywords`
- Nonce: `wp_nonce_field('acb_save_discovery_keywords_nonce')`
- Save button

(~50 lines)

### 2.5 Deterministic branch choice CTA

**Location:** `render_content_gaps_page()` — insert after line 4552 (after Competitor Gap Analysis `</div>`, before `<script>`).

**Render:** Two-button CTA section:
- "Optimize Existing Content" → `$this->optimizer_url('quality')` (existing Quality Gate page)
- "Generate New Content" → `admin_url('admin.php?page=acb-planner')` (existing Planner page)

(~15 lines)

### 2.6 Keywords save handler

**Location:** New method after existing handler methods.

```php
public function handle_save_discovery_keywords() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
    }
    check_admin_referer( 'acb_save_discovery_keywords_nonce' );

    $settings = get_option( 'acb_settings', array() );
    $settings['targeted_llm_keywords'] = sanitize_textarea_field( $_POST['targeted_llm_keywords'] ?? '' );
    update_option( 'acb_settings', $settings );

    wp_redirect( $this->optimizer_url( 'gaps', array( 'status' => 'keywords_saved' ) ) );
    exit;
}
```

(~20 lines)

### 2.7 Settings page link-back

**File:** `autonomous-content-bot.php`

**Location:** `render_llm_keywords_field()` (line 1822, after the last `</p>` of the description).

**Add:**
```php
<p class="description">
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=acb-optimizer&subtab=gaps' ) ); ?>">
        <?php esc_html_e( 'Edit in Discovery Hub', 'autonomous-content-bot' ); ?> &rarr;
    </a>
</p>
```

**Keywords relocation strategy:**
- **Discovery Hub** (`?subtab=gaps`) becomes the canonical editing location for `acb_settings[targeted_llm_keywords]`.
- **Settings page** retains the existing field (no removal) but adds a link to Discovery Hub below it.
- Both locations save to the same option key — last-write-wins is acceptable for a single-user admin flow.

(~5 lines)

---

## 3. Estimated Impact Score

### 3.1 Impact column in suggestions table (PHP)

**File:** `includes/aeo/class-aeo-admin.php`

**Location:** `render_content_gaps_page()` — in the suggestions `<table>`:
- After Priority `<th>` at line 4423: add `<th>Impact</th>`
- After Priority `<td>` at line 4437: add impact score `<td>`

**Formula (deterministic, grounded in existing signals):**

```php
// keyword_score comes from ACB_Content_Gap_Analyzer::rank_keywords_by_metrics()
// Formula: volume * (1 + (100 - competition) / 100)  [class-content-gap-analyzer.php:138]
if ( ! empty( $s['keyword_score'] ) ) {
    // Normalize to 0-100 scale (divide by 50, cap at 100)
    $impact = min( 100, round( $s['keyword_score'] / 50 ) );
} else {
    // Fallback: map priority to numeric score
    $priority_map = array( 'high' => 80, 'medium' => 50, 'low' => 20 );
    $impact = $priority_map[ $s['priority'] ] ?? 30;
}
```

**Rendering:** Color-coded badge: green (≥70), yellow (≥40), red (<40). Tooltip: "Based on search volume, competition, and content priority."

(~16 lines)

### 3.2 Impact column in scan results (JS)

**File:** `assets/js/admin.js`

**Location:** Scan results table builder (~line 329-351).

**Change:**
- Add `<th>Impact</th>` to header after Priority column (line 347).
- Add impact cell computation in row builder (line 334-339):

```javascript
var impact = 0;
if (item.keyword_volume !== undefined && item.keyword_volume !== null && item.keyword_volume > 0) {
    impact = Math.min(100, Math.round(item.keyword_volume / 50));
} else {
    var impactMap = { 'high': 80, 'medium': 50, 'low': 20 };
    impact = impactMap[item.priority] || 30;
}
var impactColor = impact >= 70 ? '#00a32a' : (impact >= 40 ? '#dba617' : '#d63638');
rows += '<td><span style="color:' + impactColor + ';font-weight:500;">' + impact + '</span></td>';
```

(~9 lines)

---

## 4. Review Loop Enhancements

**File:** `includes/aeo/class-aeo-admin.php`

### 4.1 Register re-check handler in constructor

**Location:** After `acb_save_discovery_keywords` registration (from 2.1).

```php
add_action( 'admin_post_acb_recheck_quality', array( $this, 'handle_recheck_quality' ) );
```

### 4.2 Improvement suggestions

**Location:** `render_single_post_review()` — after quality analysis table (after line 5056, the `<?php endif; ?>` closing the `$quality_result` block).

**Logic:** Read errors from `$quality_result['errors']` (array of strings). Map error substrings to actionable suggestions:

```php
$suggestion_map = array(
    'Word count'   => __( 'Add more content to reach the minimum word count.', 'autonomous-content-bot' ),
    'duplication'  => __( 'Rewrite duplicated sections to improve originality.', 'autonomous-content-bot' ),
    'headings'     => __( 'Add more H2/H3 headings to improve structure.', 'autonomous-content-bot' ),
    'lists'        => __( 'Include bullet or numbered lists for readability.', 'autonomous-content-bot' ),
    'TL;DR'        => __( 'Add a TL;DR summary near the top of the article.', 'autonomous-content-bot' ),
    'Reading ease' => __( 'Simplify sentences and use shorter paragraphs.', 'autonomous-content-bot' ),
    'similar'      => __( 'Differentiate this content from existing posts.', 'autonomous-content-bot' ),
);
```

Render as checklist. If no errors: "All quality checks passed."

(~30 lines)

### 4.3 Re-check Quality button and handler

**Location (button):** `render_single_post_review()` — after improvement suggestions section. Visible only when `$status === 'revision_requested'`.

```php
<?php if ( 'revision_requested' === $status ) : ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 15px;">
        <input type="hidden" name="action" value="acb_recheck_quality">
        <input type="hidden" name="post_id" value="<?php echo esc_attr( $post_id ); ?>">
        <?php wp_nonce_field( 'acb_recheck_quality_nonce' ); ?>
        <button type="submit" class="button button-primary"><?php esc_html_e( 'Re-check Quality Score', 'autonomous-content-bot' ); ?></button>
    </form>
<?php endif; ?>
```

**Handler `handle_recheck_quality()`** (~25 lines):
1. `check_admin_referer( 'acb_recheck_quality_nonce' )`
2. `current_user_can( 'manage_options' )`
3. Get post: `$post = get_post( absint( $_POST['post_id'] ) )`
4. Build minimal state: `$state = new ACB_Content_State(); $state->generated_article_html = $post->post_content;`
5. Evaluate: `$gate = new ACB_Value_Gate(); $result = $gate->evaluate( $state );`
6. Update metas: `_acb_quality_score` → `$result['score_percent']`, `_acb_review_quality_result` → `$result`
7. Redirect: `wp_redirect( $this->optimizer_url( 'review', array( 'post_id' => $post_id, 'status' => 'rechecked' ) ) )`

**Note:** `ACB_Value_Gate::evaluate()` accepts `ACB_Content_State` (line 76 of `class-value-gate.php`). It only reads `$state->generated_article_html` for core checks — no pipeline context required.

### 4.4 Revision Requested badge in queue table

**Location:** `render_review_queue_page()` — in pending posts table rows (after line 4937).

**Logic:** Check `get_post_meta( $post->ID, '_acb_review_status', true )`. If `'revision_requested'`:
- Show orange badge: `<span style="background:#dba617;color:#fff;padding:2px 6px;border-radius:3px;font-size:11px;">Revision Requested</span>`
- Show last revision note from `_acb_review_history` (last entry with action=request_revision).

(~10 lines)

---

## 5. Publish & Promote Enhancements

**File:** `includes/aeo/class-aeo-admin.php`

### 5.1 Register AJAX handlers in constructor

**Location:** After `acb_recheck_quality` registration (from 4.1).

```php
add_action( 'wp_ajax_acb_preview_promotion_snippets', array( $this, 'ajax_preview_promotion_snippets' ) );
add_action( 'wp_ajax_acb_manual_promote', array( $this, 'ajax_manual_promote' ) );
```

### 5.2 Preview before approve

**Location:** `render_single_post_review()` — directly above the "Review Actions" heading (before line 5068).

```php
<div style="background: #f0f6fc; padding: 12px; border-radius: 4px; margin-bottom: 15px; text-align: center;">
    <a href="<?php echo esc_url( get_preview_post_link( $post_id ) ); ?>" target="_blank" class="button button-large">
        <?php esc_html_e( 'Preview Post Before Approving', 'autonomous-content-bot' ); ?> &rarr;
    </a>
</div>
```

(~8 lines)

### 5.3 Publish confirmation dialog

**Location:** Approve form submit button (line 5084).

**Change:** Add `onclick` to the submit button:
```php
<button type="submit" class="button button-large acb-btn-full-width acb-btn-success"
        onclick="return confirm('<?php esc_attr_e( 'Publish this post now?', 'autonomous-content-bot' ); ?>');">
```

(~1 line change)

### 5.4 Promotion snippet preview section

**Location:** `render_single_post_review()` — after the Review History section (after line 5148), within the action panel column.

**UI:**
- "Promotion Preview" card with "Generate Promotion Snippets" button
- Container div `#acb-promotion-preview-results` for AJAX results
- Hidden input with post_id and nonce for JS

(~20 lines PHP)

### 5.5 AJAX handler: `ajax_preview_promotion_snippets()`

**Location:** New method after handler methods.

```php
public function ajax_preview_promotion_snippets() {
    check_ajax_referer( 'acb_promotion_preview_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
    }

    $post_id = absint( $_POST['post_id'] ?? 0 );
    $post = get_post( $post_id );
    if ( ! $post ) {
        wp_send_json_error( array( 'message' => __( 'Post not found.', 'autonomous-content-bot' ) ) );
    }

    $options = get_option( 'acb_settings', array() );
    if ( empty( $options['enable_social_promotion'] ) ) {
        wp_send_json_error( array( 'message' => __( 'Social promotion is not enabled. Configure it in Settings.', 'autonomous-content-bot' ) ) );
    }

    $agent = new ACB_Social_Promotion_Agent( $options );
    $snippets = $agent->generate_snippets( $post );
    wp_send_json_success( array( 'snippets' => $snippets ) );
}
```

(~20 lines)

### 5.6 AJAX handler: `ajax_manual_promote()`

**Location:** New method after `ajax_preview_promotion_snippets()`.

```php
public function ajax_manual_promote() {
    check_ajax_referer( 'acb_promotion_preview_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'Permission denied.', 'autonomous-content-bot' ) ) );
    }

    $post_id = absint( $_POST['post_id'] ?? 0 );
    $post = get_post( $post_id );
    if ( ! $post || 'publish' !== $post->post_status ) {
        wp_send_json_error( array( 'message' => __( 'Post must be published first.', 'autonomous-content-bot' ) ) );
    }

    $options = get_option( 'acb_settings', array() );
    $agent = new ACB_Social_Promotion_Agent( $options );
    $snippets = $agent->generate_snippets( $post );
    $results = $agent->promote_to_platforms( $post, $snippets );

    wp_send_json_success( array( 'results' => $results ) );
}
```

(~35 lines)

---

## 6. JS Updates

**File:** `assets/js/admin.js` (418 lines)

### 6.1 Auto-trigger scan on first Discovery visit

**Location:** End of `$(document).ready()` block (before line 416, the closing `});`).

```javascript
// Auto-trigger scan when arriving from wizard (first_scan=1)
if (window.location.search.indexOf('first_scan=1') !== -1) {
    setTimeout(function() {
        var $scanBtn = $('#acb-scan-existing-btn');
        if ($scanBtn.length && !$scanBtn.prop('disabled')) {
            $scanBtn.trigger('click');
        }
    }, 500);
}
```

(~8 lines)

### 6.2 Promotion snippet preview handler

**Location:** New block after scan/gap handlers (after line 414).

**Logic:**
- Click handler for `#acb-generate-snippets-btn`
- AJAX POST to `acb_preview_promotion_snippets` with post_id and nonce
- Render snippet cards in `#acb-promotion-preview-results`
- Each card: platform name, snippet text, character count, "Copy" button
- "Send to Social Media" button triggers `acb_manual_promote`

(~25 lines)

---

## Backward Compatibility

| Concern | Resolution |
|---------|-----------|
| Old wizard URLs (`?page=acb-onboarding&step=2`) | Step 2 now renders prerequisites instead of API keys. Deep links to old step numbers will hit the new content — acceptable since wizard is only used once. |
| Hidden AEO pages (`acb-aeo-content-gaps`, `acb-aeo-review-queue`, etc.) | No changes to `add_admin_menu()` — all 13 hidden pages remain registered at lines 62-74. |
| Optimizer subtab routing | No changes to `ACB_Content_Cockpit` subtab switch (lines 595-639). All existing subtabs continue to work. |
| `acb_settings[targeted_llm_keywords]` | Both Settings page and Discovery Hub write to same key. No migration needed. |
| Wizard `acb_onboarding_completed` option | No change to option name or logic. Completed wizards remain completed. |
| Legacy settings URL (`?page=autonomous-content-bot`) | No changes — registered at `autonomous-content-bot.php:401`. |

---

## Copy String Fixes (from COPY_STRING_REPORT.md)

These minimal fixes are included in the relevant patches:

| Current | Fixed | File | Line |
|---------|-------|------|------|
| `LLM Priority Keywords` | `Targeted LLM Keywords` | `autonomous-content-bot.php` | 1215 |
| `Search Console Site URL` | `Google Search Console Site URL` | `autonomous-content-bot.php` | 942 |

No other copy changes — remaining items from `COPY_STRING_REPORT.md` are cosmetic only (dashicon class comments, log prefixes) and are deferred to avoid unnecessary diffs.

---

## Security Checklist

| Pattern | Check | New handlers using it |
|---------|-------|-----------------------|
| `check_admin_referer($nonce_action)` | Nonce verification | `handle_save_discovery_keywords`, `handle_recheck_quality` |
| `current_user_can('manage_options')` | Capability check | All new `admin_post` and `wp_ajax` handlers |
| `check_ajax_referer($nonce, 'nonce')` | AJAX nonce | `ajax_preview_promotion_snippets`, `ajax_manual_promote` |
| `sanitize_text_field()` / `sanitize_textarea_field()` | Input sanitization | All POST data |
| `esc_html()` / `esc_attr()` / `esc_url()` | Output escaping | All rendered values |
| `absint()` | Integer sanitization | All post_id values |

---

## Implementation Order

```
Patch 1 (Wizard)     → standalone, class-acb-onboarding-wizard.php only
Patch 2 (Discovery)  → standalone, class-aeo-admin.php + autonomous-content-bot.php
Patch 3 (Impact)     → after Patch 2 (modifies same render method)
Patch 4 (Review)     → after Patch 2 (adds constructor entry after Patch 2's handler)
Patch 5 (Promote)    → after Patch 4 (adds constructor entries after Patch 4's handler)
```

**Safe order:** 1 → 2 → 3 → 4 → 5
**Parallel-safe:** Patches 1 and 2 touch different files and can be developed concurrently.

---

## Acceptance Criteria

| # | Criterion | Verification Method |
|---|-----------|-------------------|
| AC1 | Wizard redirects from all 5 plugin pages when unconfigured | Navigate to each page URL without API key |
| AC2 | Wizard shows 8 steps with correct progress indicator | Visit `?page=acb-onboarding` |
| AC3 | Prerequisites step displays PHP/WP/memory/extensions/permalinks | Step 2 visual check |
| AC4 | Google Integrations step is skippable | Click "Skip" → step 5 |
| AC5 | Brand & Keywords saves to both `acb_aeo_settings` and `acb_settings` | Check options after save |
| AC6 | Wizard completion redirects to `?subtab=gaps&first_scan=1` | Complete wizard, verify URL |
| AC7 | Scan auto-triggers on first Discovery visit | Check spinner appears automatically |
| AC8 | AEO Readiness Score card visible on Discovery page | Visit `?subtab=gaps` |
| AC9 | Keywords editor on Discovery saves and persists | Edit, save, reload |
| AC10 | Settings LLM Keywords links to Discovery Hub | Check "Edit in Discovery Hub" link |
| AC11 | Branch choice CTA visible at bottom of Discovery | Scroll to bottom |
| AC12 | Impact column in suggestions table | Check table headers |
| AC13 | Impact column in scan results | Trigger scan, check table |
| AC14 | Improvement suggestions on review page | View post with quality errors |
| AC15 | Re-check Quality button for revision-requested posts | Set post to revision_requested |
| AC16 | Revision Requested badge in queue table | Check pending posts table |
| AC17 | Preview button above approve/reject actions | View review page |
| AC18 | Approve button has JS confirm dialog | Click Approve |
| AC19 | Snippet preview generates promotion text | Click Generate Snippets |
| AC20 | All PHP files pass `php -l` | Run lint on all files |

---

## Definition of Done

- [ ] All 20 acceptance criteria verified
- [ ] `php -l` passes for all 4 modified files
- [ ] All new handlers have nonce + capability checks matching existing patterns
- [ ] No new option keys (writes to `acb_settings` and `acb_aeo_settings` only)
- [ ] No existing admin slugs/URLs broken
- [ ] QA_PROTOCOL.md click-paths verified
- [ ] No `var_dump`, `print_r`, or debug `console.log` in committed code

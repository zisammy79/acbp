# PATCH_PLAN.md — v2.1.0 Ordered Patch Steps

**Branch:** `release/v2.1.0-readme`
**Date:** 2026-02-20
**Inputs:** `UI_ACTION_MAP.md`, `COPY_STRING_REPORT.md`, `WIZARD_FEASIBILITY.md`

---

## Overview

5 patches, 4 files, ~555 new lines. No new files, no deletions.

### Allowed Files

Only these 4 files may be modified:

| File | Current Lines | Patches |
|------|--------------|---------|
| `includes/admin/class-acb-onboarding-wizard.php` | 660 | 1 |
| `includes/aeo/class-aeo-admin.php` | 6009 | 2, 3, 4, 5 |
| `autonomous-content-bot.php` | ~2500 | 2 |
| `assets/js/admin.js` | 418 | 3, 5 |

**No other files may be modified.**

---

## Patch 1: Wizard Expansion

**Commit message:** `feat(wizard): expand setup wizard to 8 steps with prerequisites, Google, brand, publishing`

### File: `includes/admin/class-acb-onboarding-wizard.php`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 1A.1 | `array( 'autonomous-content-bot', 'acb-cockpit', 'acb_planner', 'acb-logs' )` | Line 55 | Replace entire array with: `array( 'autonomous-content-bot', 'acb-cockpit', 'acb_planner', 'acb-planner', 'acb-optimizer', 'acb-settings', 'acb-logs' )` | 0 (replace) |
| 1A.2 | `$i <= 4; $i++` | Line 115 (in `render_wizard()`) | Replace `4` with `8` | 0 (replace) |
| 1A.3 | `$labels = array( 1 => 'Welcome', 2 => 'API Keys', 3 => 'Models', 4 => 'First Draft' );` | Line 125 | Replace with 8-step labels: `array( 1 => 'Welcome', 2 => 'Prerequisites', 3 => 'API Keys', 4 => 'Google', 5 => 'Brand', 6 => 'Models', 7 => 'Publishing', 8 => 'First Draft' )` | 0 (replace) |
| 1A.4 | `if ( $i < 4 ) :` | Line 129 | Replace `4` with `8` | 0 (replace) |
| 1A.5 | `case 1:` ... `case 4:` (switch block in `render_wizard()`) | Lines 138-151 | Replace entire switch with 8 cases: 1→welcome, 2→prerequisites, 3→api_keys, 4→google_integrations, 5→brand_keywords, 6→models, 7→publishing_social, 8→first_draft | ~8 (net) |
| 1A.6 | `private function render_step_api_keys( $settings ) {` | Line 261 | **Before** this line, insert new `render_step_prerequisites()` method | +60 |
| 1A.7 | `private function render_step_models( $settings ) {` | Line 302 | **Before** this line, insert `render_step_google_integrations( $settings )` and `render_step_brand_keywords( $settings )` | +95 |
| 1A.8 | `private function get_configured_providers_with_models( $settings ) {` | Line 406 | **Before** this line, insert `render_step_publishing_social( $settings )` | +40 |
| 1A.9 | `case 2:` (in `ajax_save_step()`, line 534) | Line 534 | Renumber existing case 2 → case 3 (API keys), existing case 3 → case 6 (models). Add new cases: case 4 (Google), case 5 (brand/keywords), case 7 (publishing) | +25 |
| 1A.10 | `admin.php?page=acb-onboarding&step=2` | Lines 254, 295, 369, 480 (all Back/Continue links) | Renumber all step links to match new 8-step flow | 0 (replace) |
| 1A.11 | `update_option( self::OPTION_COMPLETED, true );` | Line 657 (in `ajax_complete()`) | After this line, add: `wp_send_json_success( array( 'redirect' => admin_url( 'admin.php?page=acb-optimizer&subtab=gaps&first_scan=1' ) ) );` and remove the existing bare `wp_send_json_success();` | +2 |
| 1A.12 | `window.location.href = '<?php echo esc_url( admin_url( 'admin.php?page=acb-cockpit' ) ); ?>';` | Line 236 (JS completion handler) | Replace with: `window.location.href = response.data.redirect \|\| '<?php echo esc_url( admin_url( "admin.php?page=acb-cockpit" ) ); ?>';` | 0 (replace) |

**Guardrails:**
- Do NOT modify `ajax_test_api()` (line 486), `ajax_generate_draft()` (line 566), or `ajax_get_models()` (line 640) — these are unchanged.
- Do NOT modify `get_configured_providers_with_models()` (line 406) — provider/model mapping unchanged.
- All new render methods must follow existing pattern: `private function`, `$settings` parameter, HTML with `esc_html_e()`.
- New `ajax_save_step()` cases must use `sanitize_text_field()` for text, `absint()` for numbers, write to `acb_settings` and/or `acb_aeo_settings` only.
- Step 2 (prerequisites) is read-only — no save case needed. `ajax_save_step()` should skip to `$next_step` for step 2.

**Verification:**
```bash
php -l includes/admin/class-acb-onboarding-wizard.php
grep -c "render_step_" includes/admin/class-acb-onboarding-wizard.php
# EXPECT: 8
grep "acb-optimizer" includes/admin/class-acb-onboarding-wizard.php
# EXPECT: 1+ match (in plugin_pages array)
grep -c "case " includes/admin/class-acb-onboarding-wizard.php
# EXPECT: 8+ (render switch) + 5+ (save switch)
```

**Rollback:** `git checkout HEAD -- includes/admin/class-acb-onboarding-wizard.php`

---

## Patch 2: Discovery Hub Consolidation

**Commit message:** `feat(discovery): add AEO score, keywords editor, and branch choice to Content Gaps page`

### File: `includes/aeo/class-aeo-admin.php`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 2A.1 | `add_action( 'admin_post_acb_remove_from_refresh_queue', array( $this, 'handle_remove_from_refresh_queue' ) );` | Line 53 (constructor) | **After** this line, insert: `add_action( 'admin_post_acb_save_discovery_keywords', array( $this, 'handle_save_discovery_keywords' ) );` | +1 |
| 2A.2 | `'cleared' === $_GET['status']` | Line 4387 (status notice block in `render_content_gaps_page()`) | **After** the `elseif ( 'cleared' ... )` block's closing `<?php endif; ?>` on line 4388, add: `elseif ( 'keywords_saved' === $_GET['status'] )` notice block | +3 |
| 2A.3 | `<div style="display: flex; gap: 20px; flex-wrap: wrap;">` | Line 4392 (main flex container in `render_content_gaps_page()`) | **Before** this line, insert AEO Readiness Score card. Calls `$this->gather_dashboard_stats()`, `$this->run_crawlability_diagnostics()`, `$this->calculate_aeo_readiness_score()`. Renders grade, score, link to dashboard. | +30 |
| 2A.4 | `<h4 style="margin-top: 0;"><?php esc_html_e( 'How to Export from GSC'` | Line 4517 (GSC export instructions heading) | **After** the `</div>` closing the "How to Export" card (line 4525), still within the sidebar `<div>`, insert Targeted LLM Keywords editor card with textarea + save form | +50 |
| 2A.5 | `<div id="acb-gap-analysis-results" style="margin-top: 15px;"></div>` | Line 4551 (end of Competitor Gap Analysis card) | **After** the `</div>` closing the Competitor Gap Analysis card (line 4552), insert branch choice CTA section | +15 |
| 2A.6 | `public function handle_refresh_content_gaps()` | Line 4565 | **Before** this method, insert new `handle_save_discovery_keywords()` method | +20 |

### File: `autonomous-content-bot.php`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 2B.1 | `<?php esc_html_e( '3. Key information is presented in summarizable, direct-answer format'` | Line 1821 (in `render_llm_keywords_field()`) | **After** the closing `</p>` of the description block (line 1822), add a new `<p class="description">` with "Edit in Discovery Hub" link | +5 |
| 2B.2 | `LLM Priority Keywords` | Line 1215 | Replace with `Targeted LLM Keywords` (per `COPY_STRING_REPORT.md`) | 0 (replace) |
| 2B.3 | `Search Console Site URL` | Line 942 | Replace with `Google Search Console Site URL` (per `COPY_STRING_REPORT.md`) | 0 (replace) |

**Guardrails:**
- Do NOT modify `render_content_gaps_page()` structure beyond inserting new sections at the specified anchors.
- Do NOT modify existing GSC import, scan, or competitor analysis cards.
- `handle_save_discovery_keywords()` must follow existing handler pattern: `current_user_can()` first, then `check_admin_referer()`, then business logic, then `wp_redirect()` + `exit`.
- Keywords editor textarea must use field name `targeted_llm_keywords` (not namespaced under `acb_settings[]`) — the handler reads it directly from `$_POST`.
- The AEO score card should degrade gracefully if `gather_dashboard_stats()` returns sparse data.

**Verification:**
```bash
php -l includes/aeo/class-aeo-admin.php
php -l autonomous-content-bot.php
grep -n "acb_save_discovery_keywords" includes/aeo/class-aeo-admin.php
# EXPECT: 2+ matches (constructor registration + handler method)
grep -n "Edit in Discovery" autonomous-content-bot.php
# EXPECT: 1 match
grep -n "keywords_saved" includes/aeo/class-aeo-admin.php
# EXPECT: 1+ match
grep -n "Targeted LLM Keywords" autonomous-content-bot.php
# EXPECT: 1+ match (replacing "LLM Priority Keywords")
grep -n "Google Search Console Site URL" autonomous-content-bot.php
# EXPECT: 1 match
```

**Rollback:** `git checkout HEAD -- includes/aeo/class-aeo-admin.php autonomous-content-bot.php`

---

## Patch 3: Estimated Impact Score

**Commit message:** `feat(discovery): add Estimated Impact score column to suggestions and scan results`

### File: `includes/aeo/class-aeo-admin.php`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 3A.1 | `<th style="width: 10%;"><?php esc_html_e( 'Priority', 'autonomous-content-bot' ); ?></th>` | Line 4423 (suggestions table header) | **After** this `<th>`, insert: `<th style="width: 10%;"><?php esc_html_e( 'Impact', 'autonomous-content-bot' ); ?></th>` | +1 |
| 3A.2 | `<td><?php echo ACB_Content_Gap_Analyzer::get_priority_badge( $s['priority'] ); ?></td>` | Line 4437 (suggestion row priority cell) | **After** this `<td>`, insert impact score computation + `<td>` render block | +15 |

**Impact score formula (PHP):**
```php
<?php
$impact = 0;
if ( ! empty( $s['keyword_score'] ) ) {
    $impact = min( 100, round( $s['keyword_score'] / 50 ) );
} else {
    $pmap = array( 'high' => 80, 'medium' => 50, 'low' => 20 );
    $impact = $pmap[ $s['priority'] ] ?? 30;
}
$impact_color = $impact >= 70 ? '#00a32a' : ( $impact >= 40 ? '#dba617' : '#d63638' );
?>
<td>
    <span style="color: <?php echo esc_attr( $impact_color ); ?>; font-weight: 500;"
          title="<?php esc_attr_e( 'Based on search volume, competition, and content priority.', 'autonomous-content-bot' ); ?>">
        <?php echo esc_html( $impact ); ?>
    </span>
</td>
```

### File: `assets/js/admin.js`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 3B.1 | `header += '<th>AEO Questions</th><th>Priority</th></tr></thead>';` | Line 347 (scan results table header) | Replace with: `header += '<th>AEO Questions</th><th>Priority</th><th>Impact</th></tr></thead>';` | 0 (replace) |
| 3B.2 | `'<td><span class="' + badgeClass + '">' + item.priority.charAt(0).toUpperCase() + item.priority.slice(1) + '</span></td>' +` | Line 339 (scan results row, priority cell) | **After** this line, insert impact cell computation and rendering | +9 |

**Impact score formula (JS):**
```javascript
// Impact score cell
var impact = 0;
if (item.keyword_volume !== undefined && item.keyword_volume !== null && item.keyword_volume > 0) {
    impact = Math.min(100, Math.round(item.keyword_volume / 50));
} else {
    var impactMap = { 'high': 80, 'medium': 50, 'low': 20 };
    impact = impactMap[item.priority] || 30;
}
var impactColor = impact >= 70 ? '#00a32a' : (impact >= 40 ? '#dba617' : '#d63638');
rows += '<td><span style="color:' + impactColor + ';font-weight:500;" title="Based on search volume, competition, and priority.">' + impact + '</span></td>';
```

**Guardrails:**
- Do NOT modify existing Priority column — Impact is added as a new column after it.
- Do NOT change the `hasVolume` conditional logic — Impact column is always present (unlike Volume which is conditional).
- Formula must handle `keyword_score` being `undefined`, `0`, or `null` gracefully.

**Verification:**
```bash
php -l includes/aeo/class-aeo-admin.php
grep -n "Impact" includes/aeo/class-aeo-admin.php
# EXPECT: 2+ matches (th + td)
grep -n "impactColor\|impactMap\|impact" assets/js/admin.js
# EXPECT: 3+ matches
```

**Rollback:** `git checkout HEAD -- includes/aeo/class-aeo-admin.php assets/js/admin.js`

---

## Patch 4: Review Loop Enhancements

**Commit message:** `feat(review): add improvement suggestions, re-check quality, and revision badges`

### File: `includes/aeo/class-aeo-admin.php`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 4A.1 | `add_action( 'admin_post_acb_save_discovery_keywords', array( $this, 'handle_save_discovery_keywords' ) );` | Constructor (added in Patch 2) | **After** this line, insert: `add_action( 'admin_post_acb_recheck_quality', array( $this, 'handle_recheck_quality' ) );` | +1 |
| 4A.2 | `<?php endif; ?>` (closing the `$quality_result` block) + next line `<h3><?php esc_html_e( 'Content Preview'` | Line ~5057 (in `render_single_post_review()`) | **Before** the `<h3>Content Preview</h3>` line, insert improvement suggestions block | +30 |
| 4A.3 | (Immediately after 4A.2 insert) | Same location | Insert "Re-check Quality" form, visible only when `$status === 'revision_requested'` | +10 |
| 4A.4 | `public function handle_save_discovery_keywords()` | (Added in Patch 2) | **After** this method's closing `}`, insert new `handle_recheck_quality()` method | +25 |
| 4A.5 | `<th style="width: 30%;"><?php esc_html_e( 'Actions', 'autonomous-content-bot' ); ?></th>` | Line 4931 (in `render_review_queue_page()` pending posts table header) | In the table body (after line 4937), add review status check: if `_acb_review_status === 'revision_requested'`, show orange badge below title and last revision note | +10 |

**Improvement suggestions mapping:**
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

Matching is done by `stripos($error, $key)` against each error string in `$quality_result['errors']`.

**Re-check Quality handler key detail:** `ACB_Value_Gate::evaluate()` (line 76 of `class-value-gate.php`) accepts `ACB_Content_State` and reads `$state->generated_article_html`. The handler must create a minimal state object:
```php
$state = new ACB_Content_State();
$state->generated_article_html = $post->post_content;
```

**Guardrails:**
- Do NOT modify existing approve/reject/revision handlers.
- Do NOT modify the Review History section.
- The re-check form must only appear for `revision_requested` status — not for `pending` or `approved` posts.
- `handle_recheck_quality()` must add a `rechecked` entry to the status notice switch in `render_review_queue_page()`.

**Verification:**
```bash
php -l includes/aeo/class-aeo-admin.php
grep -n "acb_recheck_quality" includes/aeo/class-aeo-admin.php
# EXPECT: 2+ matches (constructor + handler)
grep -n "Revision Requested" includes/aeo/class-aeo-admin.php
# EXPECT: 1+ match
grep -n "suggestion_map\|improvement" includes/aeo/class-aeo-admin.php
# EXPECT: 1+ match
grep -n "rechecked" includes/aeo/class-aeo-admin.php
# EXPECT: 1+ match (status notice)
```

**Rollback:** `git checkout HEAD -- includes/aeo/class-aeo-admin.php`

---

## Patch 5: Publish & Promote Enhancements

**Commit message:** `feat(promote): add preview, confirm dialog, snippet preview, and manual promote`

### File: `includes/aeo/class-aeo-admin.php`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 5A.1 | `add_action( 'admin_post_acb_recheck_quality', array( $this, 'handle_recheck_quality' ) );` | Constructor (added in Patch 4) | **After** this line, insert 2 AJAX registrations: `add_action( 'wp_ajax_acb_preview_promotion_snippets', ... )` and `add_action( 'wp_ajax_acb_manual_promote', ... )` | +2 |
| 5A.2 | `<h3 style="margin-top: 0;"><?php esc_html_e( 'Review Actions', 'autonomous-content-bot' ); ?></h3>` | Line 5068 (in `render_single_post_review()`) | **Before** this `<h3>`, insert preview button card: "Preview Post Before Approving" link using `get_preview_post_link( $post_id )` | +8 |
| 5A.3 | `<?php esc_html_e( 'Approve', 'autonomous-content-bot' ); ?>` (approve submit button) | Line 5085 | Modify the `<button>` tag to add: `onclick="return confirm('<?php esc_attr_e( 'Publish this post now?', 'autonomous-content-bot' ); ?>')"` | 0 (modify) |
| 5A.4 | `<?php if ( ! empty( $history ) ) :` | Line 5123 (Review History section start) | **Before** this line, insert "Promotion Preview" card with `#acb-generate-snippets-btn` button, hidden post_id input, nonce, and `#acb-promotion-preview-results` container | +20 |
| 5A.5 | `public function handle_recheck_quality()` | (Added in Patch 4) | **After** this method's closing `}`, insert `ajax_preview_promotion_snippets()` method | +20 |
| 5A.6 | (After 5A.5 method) | After `ajax_preview_promotion_snippets()` | Insert `ajax_manual_promote()` method | +35 |

### File: `assets/js/admin.js`

| # | Search String (unique anchor) | Location | Action | +Lines |
|---|------------------------------|----------|--------|--------|
| 5B.1 | `});` + blank line + `})(jQuery);` | Lines 416-418 (end of file, closing `$(document).ready()` and IIFE) | **Before** the closing `});` of `$(document).ready()`, insert auto-scan trigger for `first_scan=1` URL parameter | +8 |
| 5B.2 | (After 5B.1 insert) | Same location, before closing `});` | Insert "Generate Promotion Snippets" click handler + "Send to Social Media" handler | +25 |

**AJAX handlers security pattern** (matching existing pattern from `ajax_scan_existing_content` at line 55):
```php
public function ajax_preview_promotion_snippets() {
    check_ajax_referer( 'acb_promotion_preview_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'Permission denied.', '...' ) ) );
    }
    // ... business logic ...
}
```

**Guardrails:**
- Do NOT modify existing approve/reject/revision forms.
- The `onclick` confirm must use `esc_attr_e()` for the confirmation message (prevent XSS in translated strings).
- AJAX handlers must check `enable_social_promotion` setting before calling `ACB_Social_Promotion_Agent`.
- `ajax_manual_promote()` must verify the post is published (`post_status === 'publish'`) before promoting.
- Nonce for promotion AJAX: `acb_promotion_preview_nonce` — rendered via `wp_create_nonce()` in the PHP section, passed via hidden input.

**Verification:**
```bash
php -l includes/aeo/class-aeo-admin.php
grep -n "acb_preview_promotion_snippets" includes/aeo/class-aeo-admin.php
# EXPECT: 2 matches (constructor + handler)
grep -n "acb_manual_promote" includes/aeo/class-aeo-admin.php
# EXPECT: 2 matches (constructor + handler)
grep -n "confirm(" includes/aeo/class-aeo-admin.php
# EXPECT: 2+ matches (existing clear queries confirm + new approve confirm)
grep -n "first_scan" assets/js/admin.js
# EXPECT: 1+ match
grep -n "acb-generate-snippets\|promotion_preview\|acb_manual_promote" assets/js/admin.js
# EXPECT: 2+ matches
```

**Rollback:** `git checkout HEAD -- includes/aeo/class-aeo-admin.php assets/js/admin.js`

---

## Patch Application Order

```
Patch 1 (Wizard)     → standalone, touches only class-acb-onboarding-wizard.php
Patch 2 (Discovery)  → standalone, touches class-aeo-admin.php + autonomous-content-bot.php
Patch 3 (Impact)     → depends on Patch 2 (modifies class-aeo-admin.php after Patch 2 changes)
Patch 4 (Review)     → depends on Patch 2 (adds constructor entry after Patch 2's handler)
Patch 5 (Promote)    → depends on Patch 4 (adds constructor entries after Patch 4's handler)
```

**Safe order:** 1 → 2 → 3 → 4 → 5

**Parallel-safe:** Patches 1 and 2 touch different files and can be developed concurrently.

---

## Complete File Change Summary

| File | Patches | Total Est. New Lines |
|------|---------|---------------------|
| `includes/admin/class-acb-onboarding-wizard.php` | 1 | ~230 |
| `includes/aeo/class-aeo-admin.php` | 2, 3, 4, 5 | ~267 |
| `autonomous-content-bot.php` | 2 | ~5 |
| `assets/js/admin.js` | 3, 5 | ~42 |
| **Total** | | **~544** |

---

## Global Rollback

To fully revert all v2.1.0 journey changes:

```bash
git stash  # if uncommitted changes exist
git log --oneline -10  # find the commit before Patch 1
git revert HEAD~4..HEAD  # revert all 5 commits (adjust range as needed)
# OR atomic rollback:
git reset --soft <commit-before-patch-1> && git commit -m "revert: undo v2.1.0 journey patches"
```

**No database migrations to roll back** — all changes write to existing option keys (`acb_settings`, `acb_aeo_settings`, `acb_onboarding_completed`). No schema changes.

---

## Risk Mitigations

| Risk | Mitigation |
|------|-----------|
| `class-aeo-admin.php` is 6009 lines — hard to edit safely | Use unique search strings for each edit location; always read with `offset/limit`; verify with `grep` after each patch; each patch modifies at most 6 locations in this file |
| Wizard step renumbering breaks "Continue" links | All Back/Continue links use `admin_url()` with explicit step numbers; verify every link in QA Path 1; old wizard URL bookmarks will land on new step content (acceptable — wizard is one-time) |
| Discovery keywords save races with Settings page | Both write to `acb_settings[targeted_llm_keywords]` via `get_option()`/`update_option()` — last-write-wins is acceptable for single-user admin |
| Re-check Quality needs `ACB_Content_State` | Only `$state->generated_article_html` is read by core checks. No pipeline context needed. Verified in `class-value-gate.php:76-77` |
| Social snippet preview calls LLM | `ACB_Social_Promotion_Agent::generate_snippets()` uses speed model (fast, cheap). Loading spinner shown. Timeout matches existing AJAX patterns (30s default) |
| Copy string changes break translations | Only 2 strings changed (per `COPY_STRING_REPORT.md`). Both are label text, not format strings. `.pot` file will regenerate cleanly |

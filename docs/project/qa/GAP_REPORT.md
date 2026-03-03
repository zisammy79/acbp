# GAP_REPORT.md — Desired Journey vs Existing Capabilities

**Branch:** `release/v2.1.0-readme`
**Date:** 2026-02-20

---

## Legend

| Symbol | Meaning |
|--------|---------|
| EXISTS | Capability fully implemented |
| PARTIAL | Capability exists but needs wiring/extension |
| GAP | Capability missing, needs new code |

---

## 1. SETUP WIZARD

**Desired:** 8-step guided wizard gating first use, writing to existing option keys.

### What EXISTS

| Desired Step | Status | Evidence |
|---|---|---|
| Wizard shell + redirect gate | EXISTS | `includes/admin/class-acb-onboarding-wizard.php:38-69` — redirects `acb-cockpit`, `autonomous-content-bot`, `acb_planner`, `acb-logs` when no API key and `acb_onboarding_completed` is false |
| API key entry + test | EXISTS | Wizard step 2 (`:261-300`), AJAX `acb_wizard_test_api` (`:486-522`) |
| Model selection | EXISTS | Wizard step 3 (`:302-398`), dynamic provider/model mapping (`:406-460`) |
| Dry-run test article | EXISTS | Wizard step 4 (`:462-484`), AJAX `acb_wizard_generate_draft` (`:566-635`) |
| Completion tracking | EXISTS | `OPTION_COMPLETED = 'acb_onboarding_completed'` (`:15`), `ajax_complete()` (`:652-659`) |
| Admin notice for incomplete setup | EXISTS | `show_onboarding_notice()` (`:82-105`) |

### GAPS

| Desired Step | Status | What's Missing | Minimal Fix |
|---|---|---|---|
| (a) Prerequisites checks | GAP | Environment checks exist only in standalone `check-requirements.php` (not integrated). No permalinks/capability checks in wizard. | Add new step 1 to wizard: pull checks from `check-requirements.php` logic, add `get_option('permalink_structure')` check, `current_user_can('manage_options')` — ~60 lines PHP + ~20 lines HTML. |
| (c) Google integrations | PARTIAL | Settings fields exist in `autonomous-content-bot.php:1826-1829` (GA4, GSC, Google Ads keys). Not surfaced in wizard. | Add optional step to wizard with the existing setting field names (`ga_property_id`, `ga_credentials_json`, `gsc_site_url`, Google Ads fields). Read from / write to `acb_settings`. ~80 lines. |
| (d) Brand/site context | PARTIAL | Organization details exist in `class-aeo-admin.php` (Truth Pack: `acb_aeo_settings[organization_details]`). Not in wizard. | Add step rendering top-3 org fields (name, description, industry) from existing `acb_aeo_settings`. ~40 lines. |
| (e) Targeted LLM Keywords | PARTIAL | Field exists in Settings (`autonomous-content-bot.php:1802-1824`), key = `acb_settings[targeted_llm_keywords]`. Not in wizard. | Add step with same textarea, same option key. ~30 lines. |
| (f) Publishing defaults | PARTIAL | `post_type` and `dry_run` exist in `acb_settings` defaults (`:233-331`). Not in wizard. | Add step with post_type select + dry_run checkbox. ~25 lines. |
| (g) Social provider setup | PARTIAL | Full social config exists in Settings social section (`:1831-1833`). Not in wizard. | Add optional step toggling `enable_social_promotion` + per-platform enable toggles. API keys deferred to Settings. ~40 lines. |
| (h) Finish → first Discovery scan | GAP | `ajax_complete()` only sets `acb_onboarding_completed = true`. Does not trigger scan. | After completion, redirect to `admin.php?page=acb-optimizer&subtab=gaps&first_scan=1`. Add JS on gaps page to auto-trigger scan if `first_scan=1`. ~15 lines. |
| Redirect gate missing pages | PARTIAL | Gate checks `acb_planner` (underscore) but not `acb-planner` (hyphen). Doesn't check `acb-optimizer` or `acb-settings`. | Add `'acb-planner', 'acb-optimizer', 'acb-settings'` to `$plugin_pages` array at `:55`. 1-line fix. |

### Soft Gate vs Hard Gate Decision

**Recommendation: Soft gate.** Reason: The existing wizard already uses a soft gate — it only redirects when no API key is configured AND `acb_onboarding_completed` is false. Any API key configured skips the redirect (`:60-64`). A hard gate would break the plugin for users who manually configured Settings before the wizard existed. The soft gate is safe and non-breaking.

---

## 2. DISCOVERY HUB

**Desired:** Consolidated Discovery Hub with scan, AEO score, LLM keywords editor, and deterministic branch choice.

### What EXISTS

| Component | Status | Evidence |
|---|---|---|
| Scan Existing Content | EXISTS | `class-aeo-admin.php:4529-4540`, AJAX `acb_scan_existing_content` (`:55`), JS `admin.js:305-364` |
| Content Gap Suggestions | EXISTS | `class-content-gap-analyzer.php:43-89`, UI at `render_content_gaps_page()` (`:4374-4553`) |
| Competitor Gap Analysis | EXISTS | AJAX `acb_gap_analysis` in `class-acb-content-cockpit.php:28`, JS `admin.js:367-414` |
| AEO Readiness Score (sitewide) | EXISTS | `calculate_aeo_readiness_score()` at `class-aeo-admin.php:890-1043`, displayed on Optimizer Overview (`:259`) |
| Targeted LLM Keywords | EXISTS | Settings field `acb_settings[targeted_llm_keywords]` at `autonomous-content-bot.php:1802-1824` |
| GSC Query Import | EXISTS | `class-aeo-admin.php:4480-4514`, handler `acb_import_gsc_queries` |
| Google Ads Keyword Metrics | EXISTS | `class-google-ads-client.php:55-141`, integrated in content gap analyzer (`:97-121`) |

### GAPS

| Component | Status | What's Missing | Minimal Fix |
|---|---|---|---|
| AEO Readiness Score on Discovery page | GAP | Score renders on Optimizer Overview only. Not on Content Gaps page. | Call `calculate_aeo_readiness_score()` in `render_content_gaps_page()` and render a summary card above suggestions table. ~30 lines added to `class-aeo-admin.php`. |
| Targeted LLM Keywords editor in Discovery | GAP | Editor only in Settings page. Desired canonical location = Discovery. | Add the textarea widget (copy of `:1802-1824` rendering) into `render_content_gaps_page()`. Save via new `admin_post_acb_save_discovery_keywords` handler writing to `acb_settings[targeted_llm_keywords]`. Settings page keeps field but adds "(Manage in Discovery)" link. ~50 lines PHP. |
| Deterministic branch choice | GAP | After scan/analysis results, no UI to choose "Optimize existing" vs "Generate new". | Add a 2-button CTA section at the bottom of `render_content_gaps_page()`: "Optimize Existing Content →" linking to `?page=acb-optimizer&subtab=quality` and "Generate New Content →" linking to `?page=acb-planner`. ~15 lines HTML. |
| Per-page AEO score | PARTIAL | `calculate_aeo_readiness_score()` is sitewide. The per-post quality score (`_acb_quality_score` meta) exists and is displayed in scan results, but it's not labeled "AEO score". | Rename display label on scan results from "Quality Score" to "AEO Score" where applicable. No new calculation needed — `_acb_quality_score` already tracks this per-post. ~3 lines. |

---

## 3. TOPIC RECOMMENDATIONS + ESTIMATED IMPACT

**Desired:** Recommended topics with deterministic Estimated Impact score.

### What EXISTS

| Component | Status | Evidence |
|---|---|---|
| Topic suggestions with priority | EXISTS | `class-content-gap-analyzer.php` produces `priority` (high/medium/low) per suggestion |
| Priority badges in UI | EXISTS | `ACB_Content_Gap_Analyzer::get_priority_badge()` renders color-coded badges |
| Google Ads keyword volume | EXISTS | `maybe_enrich_suggestions_with_metrics()` at `:97-121` adds `keyword_volume` |
| Trend direction | EXISTS | `calculate_trend_direction()` in `class-google-ads-client.php:108` — rising/stable/declining |
| Keyword score formula | EXISTS | `keyword_score = volume * (1 + (100 - competition) / 100)` at `class-content-gap-analyzer.php:115` |
| Scan results with volume column | EXISTS | `admin.js:340-345` renders volume in scan results table |

### GAPS

| Component | Status | What's Missing | Minimal Fix |
|---|---|---|---|
| Estimated Impact score in suggestions table | GAP | `keyword_score` is calculated internally but not displayed. Priority badge is qualitative only. | Add "Impact" column to suggestions table in `render_content_gaps_page()`. Map existing `keyword_score` to a 1-100 scale. Fall back to priority-based score (high=80, medium=50, low=20) when no metrics available. ~25 lines PHP + ~5 lines in table header. |
| Impact formula documentation | GAP | No visible explanation of how impact is calculated. | Add tooltip/description below Impact column header: "Based on search volume, competition, and content priority." ~5 lines. |

---

## 4. REVIEW LOOP

**Desired:** Review with quality score, improvement suggestions, "Apply improvements" loop.

### What EXISTS

| Component | Status | Evidence |
|---|---|---|
| Review Queue UI | EXISTS | `render_review_queue_page()` at `class-aeo-admin.php:4803+`, single post review at `render_single_post_review()` |
| Quality Score display | EXISTS | `_acb_review_quality_result` meta shown in review, color-coded |
| Approve action | EXISTS | `admin_post_acb_approve_post` → publishes post |
| Reject action | EXISTS | `admin_post_acb_reject_post` → trashes/leaves draft |
| Request Revision action | EXISTS | `admin_post_acb_request_revision` → sets status to `revision_requested` |
| Quality Gate checks | EXISTS | `class-value-gate.php` — 8+ checks with scores |
| Review history timeline | EXISTS | `_acb_review_history` meta, rendered in review UI |

### GAPS

| Component | Status | What's Missing | Minimal Fix |
|---|---|---|---|
| Concrete improvement suggestions | PARTIAL | Quality gate errors are stored (`_acb_quality_errors`) but only shown as a pass/fail list. No actionable "do X to fix Y" messages. | Map each quality error type to a suggestion string in `render_single_post_review()`. E.g., `word_count_low` → "Add at least N more words to meet the minimum." ~30 lines (switch statement). |
| "Apply Improvements" / Re-check button | GAP | After "Request Revision", post sits as draft. No button to re-run quality gate. | Add "Re-check Quality" button on the review page for posts with status `revision_requested`. Handler calls `ACB_Value_Gate::evaluate()` on the post content, updates `_acb_quality_score`, redirects back. ~40 lines PHP (handler + button). |
| Loop back from revision to review | PARTIAL | Revision-requested posts remain in pending queue but the review page doesn't highlight what changed. | Add visual indicator when `_acb_review_status = revision_requested` — show last revision note and "Revised" badge. ~10 lines. |

---

## 5. PUBLISH + PROMOTE

**Desired:** Explicit publish confirmation, promotion snippet preview, per-provider snippets.

### What EXISTS

| Component | Status | Evidence |
|---|---|---|
| Publisher Agent (draft creation) | EXISTS | `class-wordpress-publisher-agent.php:1118-1128` — creates as draft |
| Review → Approve → Publish | EXISTS | `handle_approve_post()` calls `wp_update_post( post_status=publish )` |
| Social Promotion Agent | EXISTS | `class-social-promotion-agent.php` — 4 providers, LLM snippet generation |
| Platform-specific snippets | EXISTS | `generate_snippets()` at `:195`, `select_snippet_for_platform()` at `:328` |
| Social provider configs | EXISTS | Twitter, LinkedIn, Facebook, Instagram providers with post/test methods |
| Preview link | EXISTS | WordPress native `get_preview_post_link()` used in review UI |

### GAPS

| Component | Status | What's Missing | Minimal Fix |
|---|---|---|---|
| Prominent preview before approve | PARTIAL | Preview link exists in review but not prominently placed before the approve button. | Move preview link to appear directly above the approve/reject buttons in `render_single_post_review()`. Add "Preview this post before approving" label. ~8 lines HTML. |
| Explicit publish confirmation | PARTIAL | Clicking "Approve" publishes immediately. No JS confirm dialog. | Add `onclick="return confirm('Publish this post?')"` to the approve form submit. ~3 lines. |
| Promotion snippet preview | GAP | Social promotion runs automatically after publishing. User never sees snippets before they're posted. | Add "Generate Promotion Snippets" button on the single-post review page (visible after approval). AJAX calls `ACB_Social_Promotion_Agent::generate_snippets()` (method is public) and displays them in a preview card. User clicks "Send" to post. ~60 lines PHP/JS. |
| Manual promotion trigger | GAP | Social promotion auto-fires in pipeline. No manual "Promote this post" action. | Add AJAX handler `acb_manual_promote` that instantiates `ACB_Social_Promotion_Agent` for a specific post_id. Wire to button in review/post list. ~35 lines PHP. |

---

## SUMMARY: Change Magnitude

| Area | EXISTS lines | GAP lines (est.) | Files Touched |
|---|---|---|---|
| Wizard expansion (steps a,c,d,e,f,g,h) | 660 | ~290 | `class-acb-onboarding-wizard.php` |
| Wizard redirect fix | 1 | 1 | `class-acb-onboarding-wizard.php:55` |
| Discovery Hub consolidation | ~180 | ~100 | `class-aeo-admin.php` (gaps page) |
| Discovery keywords save handler | 0 | ~20 | `class-aeo-admin.php` |
| Settings link-back | 0 | ~5 | `autonomous-content-bot.php` |
| Impact score column | 0 | ~30 | `class-aeo-admin.php` |
| Branch choice CTA | 0 | ~15 | `class-aeo-admin.php` |
| Review improvement suggestions | 0 | ~30 | `class-aeo-admin.php` |
| Re-check Quality button | 0 | ~40 | `class-aeo-admin.php` + handler |
| Preview placement | ~3 | ~8 | `class-aeo-admin.php` |
| Publish confirmation | 0 | ~3 | `class-aeo-admin.php` |
| Snippet preview + manual promote | 0 | ~95 | `class-aeo-admin.php` + `admin.js` |
| **TOTAL** | | **~637 lines** | **4 files** |

All changes are additive (no deletions, no refactors, no new files except possibly a small AJAX handler).

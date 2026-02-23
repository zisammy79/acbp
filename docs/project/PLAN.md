# ACB v2.1.0 Stabilization — Implementation Plan

**Supersedes**: Root `PLAN.md` (which covers wizard expansion, not stabilization)
**Branch**: release/v2.1.0-qa-ready
**Date**: 2026-02-23
**Anchor authority**: `docs/project/qa/STAGE_A_ANCHORS.md`

---

## File Touch List (10 files)

| # | File | Phases | Changes |
|---|------|--------|---------|
| 1 | `includes/admin/class-acb-content-cockpit.php` | 1, 2, 5, 6 | Catch block, new AJAX handlers (test_provider, reindex_links, fix_orphans), workflow statuses, schema delegation |
| 2 | `includes/aeo/class-aeo-admin.php` | 2, 3, 7, 8, 10 | Canonical schema helper, save_post hook, feature status fix, performance UX, refresh key fix |
| 3 | `includes/class-orchestrator.php` | 4 | Enhanced update_run_status() signature + all callers |
| 4 | `autonomous-content-bot.php` | 1 | Strip message_admin from run-status response for non-admins |
| 5 | `includes/aeo/class-content-gap-analyzer.php` | 5 | Persist scan timestamp option |
| 6 | `assets/css/admin.css` | 5 | Workflow dot styles |
| 7 | `assets/js/admin.js` | 1, 6, 8 | AJAX handlers: test provider, reindex links, fix orphans, test GA |
| 8 | `includes/agents/class-social-promotion-agent.php` | 9 | Replace error_log → acb_log |
| 9 | `includes/aeo/class-aeo-schema.php` | 9 | Replace error_log → acb_log |
| 10 | `includes/agents/class-article-generation-agent.php` | 10 | Truth Pack block injection |

---

## Phase 1: P0-A — Quick Generate Error Surfacing + Test Provider

**Problem**: Catch block at cockpit.php ~L902-926 (per STAGE_A_ANCHORS) discards `$e->getMessage()` and returns generic "Content generation failed." The real error (provider + HTTP status + body) is logged but never shown to the admin.

**Changes**:
1. **cockpit.php ~L902-926** — Replace catch block: extract `$e->getMessage()`, sanitize via `sanitize_text_field(mb_substr(..., 0, 300))`, store as `message_admin` in transient alongside public `message`. Return `message_admin` to `manage_options` users only.
2. **cockpit.php constructor** — Register `wp_ajax_acb_test_provider` → new `ajax_test_provider()`. Nonce: `acb_cockpit_nonce`. Cap: `manage_options`. Delegates to `ACB_LLM_Client::test_connection()` (class-llm-client.php ~L427 per STAGE_A_ANCHORS). Returns `{success, message}`.
3. **cockpit.php UI** — Add "Test Provider" button with nonce data attribute near Quick Generate widget.
4. **autonomous-content-bot.php ~L2322** (per STAGE_A_ANCHORS) — In `handle_get_run_status()`, strip `message_admin` from response before returning (defense in depth; endpoint already checks `manage_options`).
5. **admin.js** — Click handler for `.acb-test-provider-btn`: POST to `acb_test_provider`, show result inline (green success / red error).

**Verify**: `php -l cockpit.php && php -l autonomous-content-bot.php`
**Rollback**: Revert catch block to generic message; remove constructor registration + method.

---

## Phase 2: P0-E — Schema Coverage 0% Fix

**Root cause**: Cockpit queries phantom `_acb_schema_type` (~L713). AEO queries phantom `_acb_faq_schema` (~L1390). Neither is ever set. LIVE keys are `_acb_faq_items` and `_acb_faq_set_id`.

**Changes**:
1. **aeo-admin.php near ~L1390** — Add `public static get_canonical_schema_coverage(): array`. SQL: `SELECT COUNT(DISTINCT pm.post_id) FROM wp_postmeta pm INNER JOIN wp_posts p ON pm.post_id = p.ID WHERE p.post_status = 'publish' AND p.post_type IN ('post','page') AND ((pm.meta_key = '_acb_faq_items' AND pm.meta_value != '' AND pm.meta_value != 'a:0:{}') OR (pm.meta_key = '_acb_faq_set_id' AND pm.meta_value != '') OR (pm.meta_key = '_acb_schema_type' AND pm.meta_value != ''))`. Returns `{covered, total, percent}`.
2. **aeo-admin.php ~L1382-1394** — Replace body of private `get_schema_coverage_percent()` to delegate: `return self::get_canonical_schema_coverage()['percent'];`
3. **aeo-admin.php ~L730-742** — Update AEO dashboard data to use canonical helper.
4. **cockpit.php ~L707-716** — Replace `get_impact_data()` schema query: delegate to `ACB_AEO_Admin::get_canonical_schema_coverage()`. Also extend `total_posts` to include pages (`post_type IN ('post','page')`).

**Verify**: `php -l aeo-admin.php && php -l cockpit.php` + Cockpit % = Optimizer %
**Rollback**: Revert both methods to original queries.

---

## Phase 3: P0-F — Quality Gate Stale Detection + Feature Status Fix

**Problem 1**: No `save_post` hook marks quality stale after edits.
**Problem 2**: Re-check button only visible for `revision_requested` status.
**Problem 3**: Feature status at ~L1359 reads `enable_quality_gate` (NEVER SET; correct key is `enable_value_gate`, confirmed at orchestrator ~L307 per STAGE_A_ANCHORS).

**Changes**:
1. **aeo-admin.php constructor** — Register: `add_action('save_post', array($this, 'mark_quality_stale'), 10, 2);`
2. **aeo-admin.php** — New method `mark_quality_stale($post_id, $post)`: skip `wp_is_post_autosave`/`wp_is_post_revision`/non-post-page types; if `_acb_quality_score` meta exists, set `_acb_quality_stale` = 1.
3. **aeo-admin.php** — After quality score update in recheck handler (~L4691 area), add `delete_post_meta($post_id, '_acb_quality_stale');`
4. **aeo-admin.php ~L5310 area** — Broaden re-check button from `'revision_requested' === $status` to all posts with a quality score. Show "(Stale)" badge when `_acb_quality_stale` = 1.
5. **aeo-admin.php ~L1359** — Fix: `'enabled' => ! empty( $acb_options['enable_value_gate'] ),`

**Verify**: `php -l aeo-admin.php` + edit scored post → stale badge → re-check → clears
**Rollback**: Remove save_post hook; revert L1359.

---

## Phase 4: P0-D — Generation Status Enhancement

**Problem**: `update_run_status()` at orchestrator.php ~L578 (per STAGE_A_ANCHORS) stores only `{message, status, timestamp}`. No stage/agent info for UI.

**Changes**:
1. **orchestrator.php ~L578** — Change signature: `update_run_status(string $message, string $status = 'running', string $stage_id = '', string $agent_name = '')`. Add `stage_id`, `agent_name`, `updated_at` (via `current_time('mysql')`) to the transient array.
2. **orchestrator.php ~L262-266** — In `run_agent()`, pass `$agent_name` (the key) and `$agent->get_name()` as 3rd/4th args.
3. **orchestrator.php ~L187-190** — Completion call: pass `'publish', ''`.
4. **orchestrator.php ~L215, ~L233** — Stop/error calls: pass `'', ''`.
5. Additional callers at ~L88, ~L309, ~L329, ~L440 (per STAGE_A_ANCHORS): update all to 4-arg signature.

**Verify**: `php -l orchestrator.php` + during generation, poll → response has `stage_id`, `agent_name`, `updated_at`
**Rollback**: Revert to 2-param signature + callers.

---

## Phase 5: P0-B — Workflow Status Dots

**Problem**: Cockpit banner is purely navigational with no completion indicators.

**Changes**:
1. **cockpit.php** — New private method `get_workflow_statuses()` after `get_impact_data()`. Derives statuses from REAL stored state:
   - **Discover**: `get_option('acb_last_gap_scan_at', 0)` → done/not_started
   - **Plan**: `ACB_Content_Planner::get_stats()` (guarded with `class_exists`, returns `{total, pending, generated, overdue}` per class-content-planner.php:113) → done (total>0 && pending==0) / in_progress (pending>0) / not_started
   - **Generate**: `_acb_generated` meta count (JOIN wp_posts, filter publish/draft/pending, post+page) + `acb_run_status` transient → in_progress/error/done/not_started
   - **Optimize**: `ACB_AEO_Admin::get_canonical_schema_coverage()['percent']` → done (>=50%) / in_progress (>0%) / not_started
   - **Promote**: `_acb_promotion_snippets` meta count (JOIN wp_posts, filter publish, post+page) → done (>0) / in_progress (social enabled) / not_started
2. **cockpit.php banner rendering** — Before banner loop, call `$workflow_statuses = $this->get_workflow_statuses();`. Inside each step, append `<span class="acb-workflow-dot">` with inline `background` color and `title` attribute. Colors: green=#00a32a, yellow=#dba617, red=#d63638, gray=#646970.
3. **content-gap-analyzer.php** — After `set_transient(...)` at ~L52, add `update_option('acb_last_gap_scan_at', time());`
4. **admin.css** — Add `.acb-workflow-dot { display:inline-block; width:8px; height:8px; border-radius:50%; margin-left:4px; vertical-align:middle; }`

**Verify**: `php -l cockpit.php && php -l content-gap-analyzer.php` + dots render per stored state
**Rollback**: Remove method + banner mod + option write + CSS rule.

---

## Phase 6: P0-C — Internal Links Indexer + Fix Orphans

**Problem**: `_acb_inbound_links` at cockpit.php ~L733 is never populated. Orphan count is meaningless.

**Changes**:
1. **cockpit.php constructor** — Register `wp_ajax_acb_reindex_links` and `wp_ajax_acb_fix_orphans` (per STAGE_A_ENDPOINT_MAP planned endpoints).
2. **cockpit.php** — New private method `reindex_links_internal(): array`. O(n) algorithm:
   - Load all published posts+pages (`SELECT ID, post_content FROM wp_posts WHERE post_type IN ('post','page') AND post_status = 'publish'`)
   - Build URL→ID map: `untrailingslashit(wp_parse_url(get_permalink($id), PHP_URL_PATH))` → ID
   - Single pass per post: regex extract `<a href="...">`, skip mailto/tel/javascript/data schemes, skip external hosts, normalize path, dedupe per source post, O(1) lookup
   - `update_post_meta` for `_acb_inbound_links` (int) and `_acb_outbound_links` (int)
   - Return `{orphan_count, total_posts}`
3. **cockpit.php** — Public `ajax_reindex_links()`: `check_ajax_referer('acb_cockpit_nonce')` + `current_user_can('manage_options')` + `set_time_limit(120)`, call helper, `wp_send_json_success(...)`.
4. **cockpit.php** — Public `ajax_fix_orphans()`: nonce + cap check + `set_time_limit(300)`, query top 5 orphans (`LEFT JOIN wp_postmeta`, `JOIN wp_posts`, filter publish + post/page, `_acb_inbound_links = 0` or NULL), instantiate `ACB_Internal_Linking_Agent` (constructor: `ACB_LLM_Client $llm_client, array $options` — per STAGE_A_ANCHORS). Create `ACB_Content_State` with `generated_article_html` + `published_post_id` (per STAGE_A_RISKS: set at least these two fields). Call `execute()`, if content changed → `wp_update_post()`. Then call `reindex_links_internal()`.
5. **cockpit.php UI** — "Recalculate" + "Fix Orphans (Top 5)" buttons in Internal Links card with nonce data attributes.
6. **admin.js** — Click handlers for `.acb-reindex-links-btn` and `.acb-fix-orphans-btn`.

**Verify**: `php -l cockpit.php` + Recalculate → real orphan count; Fix Orphans → count decreases
**Rollback**: Remove AJAX registrations + methods + buttons.

---

## Phase 7: P0-H — Performance Empty State + Test GA

**Problem**: aeo-admin.php performance page shows one-line notice with no setup guidance when GA is unconfigured.

**Changes**:
1. **aeo-admin.php ~L4888-4890** — Replace one-line notice with setup checklist:
   - Enable Analytics → green check (#00a32a) / red X (#d63638) based on `$options['enable_analytics']`
   - GA4 Property ID → based on `$options['ga_property_id']`
   - Credentials JSON → based on `$options['ga_credentials_json']`
   - "Go to Settings" button linking to settings page
2. **aeo-admin.php** — In configured state, add "Test GA Connection" button. Uses existing `acb_refresh_performance` AJAX endpoint (per STAGE_A_ENDPOINT_MAP).
3. **admin.js** — Click handler for `.acb-test-ga-btn`: calls `acb_refresh_performance`, shows success/error inline.

**Verify**: `php -l aeo-admin.php` + unconfigured → checklist; configured → test button works
**Rollback**: Revert to one-line notice.

---

## Phase 8: P0-I — Logging Hygiene

**Problem**: 3 stray `error_log()` calls bypass `acb_log()` (per STAGE_A_ANCHORS P0-I section).

**Changes**:
1. **social-promotion-agent.php ~L580** — `error_log("ACB: Provider ... not configured ...")` → `acb_log('warning', "Provider ... not configured ...")`
2. **aeo-schema.php ~L280** — `error_log('ACB AEO: JSON-LD encoding failed')` → `acb_log('error', 'JSON-LD encoding failed')`
3. **aeo-schema.php ~L301** — `error_log(sprintf('ACB AEO: %s schema missing required field: %s', ...))` → `acb_log('warning', sprintf(...))`

**Verify**: `php -l` on both files + `grep -rn 'error_log(' includes/` → 0 results (ensure grep covers all of includes/ including agents/ subdirectory per STAGE_A_RISKS)
**Rollback**: Revert substitutions.

---

## Phase 9: P1-I — llms.txt Truth Pack Guardrail

**Risk**: LOW. Adds ~300 tokens to LLM system prompt. No new deps. Uses existing `ACB_AEO_LLMS_TXT::instance()->get_content()` (class-aeo-llms-txt.php).

**Changes**:
1. **article-generation-agent.php** — New private method `get_truth_pack_block(): string`. Checks `class_exists('ACB_AEO_LLMS_TXT')`, calls `get_content()`, caps at 1500 chars with `[truncated]` suffix. Returns formatted block: `## TRUTH PACK (Canonical Site Facts)` + instructions + fenced content.
2. **article-generation-agent.php** — Inject after voice block in structured prompt path and legacy prompt path.

**Verify**: `php -l article-generation-agent.php` + generate with llms.txt configured → "TRUTH PACK" in system prompt log
**Rollback**: Remove method + injection lines.

---

## Phase 10: P0-G — Smart Refresh Legacy Key Fix

**Bug**: aeo-admin.php ~L773 (per STAGE_A_ANCHORS) queries `_acb_last_refresh_date` which is NEVER SET. Correct key is `_acb_last_refresh` (set by content-refresh-manager.php META_LAST_REFRESH constant, confirmed at ~L503).

**Changes**:
1. **aeo-admin.php ~L773** — Change `_acb_last_refresh_date` to `_acb_last_refresh`.
2. If refresh UI lacks last-scan/last-run timestamps, add display from stored options/meta.

**Verify**: `php -l aeo-admin.php` + "Recently refreshed" count reflects real `_acb_last_refresh` data
**Rollback**: Revert string change.

---

## Risk Summary

| Phase | Risk | Mitigation |
|-------|------|------------|
| P0-A | Error detail leaks to non-admins | Sanitize + truncate; strip `message_admin` for non-admins |
| P0-B | `ACB_Content_Planner::get_stats()` may not be loaded | `class_exists()` guard |
| P0-C | Link indexer slow on large sites | `set_time_limit(120)`, O(n) algorithm |
| P0-C | Fix Orphans uses LLM credits | Top 5 limit, user-initiated only |
| P0-C | Linking agent expects specific state fields | Set `published_post_id` + `generated_article_html` (per STAGE_A_RISKS) |
| P0-D | Changed method signature breaks callers | Update ALL callers in same phase |
| P0-E | Static method called before class loaded | `class_exists()` guard in cockpit |
| P0-F | save_post fires on autosave | Guard with `wp_is_post_autosave()` |
| P0-I | Grep misses agents/ subdirectory | Run `grep -rn 'error_log(' includes/` (recursive, covers agents/) |
| P1-I | Truth Pack adds tokens to prompt | 1500 char cap + truncation |

General rollback: Each phase touches isolated code paths. Git revert of individual commits is safe. No schema migrations.

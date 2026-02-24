# ACB v2.1.0 Stabilization Specification

**Version**: 2.1.0
**Branch**: release/v2.1.0-qa-ready
**Date**: 2026-02-23
**Status**: Stage B Complete — Ready for Stage C Implementation

**Related artifacts**:
- Line anchors: `docs/project/qa/STAGE_A_ANCHORS.md`
- Endpoint map: `docs/project/qa/STAGE_A_ENDPOINT_MAP.md`
- Risk notes: `docs/project/qa/STAGE_A_RISKS.md`
- Execution plan: `docs/project/PLAN.md`
- QA matrix: `docs/project/QA_PROTOCOL.md`
- Feature roadmap: `docs/project/ROADMAP.md`

## Problem Statement

ACB v2.1.0 admin journey has functional bugs and missing UX signals that undermine user trust:

1. **Quick Generate hides errors** — real provider errors (Anthropic 404, auth failures) are discarded in the catch block (~L902-926 per STAGE_A_ANCHORS) and replaced with generic "Content generation failed."
2. **Schema Coverage 0%** — Cockpit queries phantom `_acb_schema_type` (~L713) and AEO queries phantom `_acb_faq_schema` (~L1390); neither is ever written. LIVE keys (`_acb_faq_items`, `_acb_faq_set_id`) are ignored.
3. **Internal Links unreliable** — orphan count reads phantom `_acb_inbound_links` (never populated), making the metric meaningless.
4. **Quality Gate status lies** — feature status reads `enable_quality_gate` (never set) instead of `enable_value_gate` (the actual settings key, confirmed at orchestrator.php ~L307).
5. **No quality stale detection** — no `save_post` hook marks quality scores stale when posts are edited after scoring.
6. **Smart Refresh legacy bug** — fallback at aeo-admin.php ~L773 queries `_acb_last_refresh_date` instead of `_acb_last_refresh` (set by content-refresh-manager.php META_LAST_REFRESH constant).
7. **No workflow status indicators** — banner is purely navigational with no Done/In-progress/Not-started/Error signals.
8. **Performance empty state** — one-line notice with no setup guidance when GA is unconfigured.
9. **Stray debug logging** — 3 raw `error_log()` calls bypass the plugin's `acb_log()` wrapper (social-promotion-agent ~L580, aeo-schema ~L280, ~L301).
10. **No Truth Pack guardrail** — llms.txt canonical site facts not injected into generation prompts.

## Scope

### In Scope (10 items)
- P0-A: Quick Generate error surfacing (admin-only) + Test Provider action
- P0-B: Deterministic workflow status dots from real stored state
- P0-C: Internal links graph indexer + Fix Orphans flow
- P0-D: Generation status enhancement (stage_id, agent_name, updated_at)
- P0-E: Canonical schema coverage helper using LIVE meta keys
- P0-F: Quality stale detection on save_post + feature status fix
- P0-G: Smart Refresh legacy meta key fix
- P0-H: Performance setup checklist + Test GA button
- P0-I: Logging hygiene (replace 3 error_log calls)
- P1-I: llms.txt Truth Pack guardrail in generation prompts

### Out of Scope
- UI redesign or major refactors
- New external PHP dependencies or DB tables
- Extractable Facts Block template (deferred to v2.2.0)
- AI visibility monitoring, PDF export, Trend Assist, competitor pages (roadmap only)
- Any black/gray-hat GEO tactics

## Acceptance Criteria

See `QA_PROTOCOL.md` for the full 19-item test matrix.

Key acceptance gates:
1. Quick Generate with invalid key → admin sees provider name + HTTP code + truncated error
2. "Test Provider" button → success or specific error
3. Cockpit and Optimizer schema coverage show identical percentages derived from LIVE meta keys
4. Workflow dots reflect actual stored state (green/yellow/gray/red)
5. Link indexer computes real inbound/outbound counts; Fix Orphans decreases orphan count
6. Saving a post with quality score → stale badge → re-check clears it
7. Quality Gate feature status correctly reflects `enable_value_gate`
8. Smart Refresh "recently refreshed" uses correct `_acb_last_refresh` key
9. `grep -rn 'error_log(' includes/` returns zero results
10. `php -l` passes on all touched PHP files

## Non-Goals
- Replacing the plugin's option storage with encrypted alternatives
- Making Quick Generate asynchronous (tracked as known technical debt)
- Unifying hardcoded model lists (tracked as known technical debt)
- Implementing any roadmap features beyond Truth Pack guardrail

## Data Model Changes

New meta keys/options (3 total — minimal additions):

| Key | Type | Set By | Cleared By | Purpose |
|-----|------|--------|------------|---------|
| `_acb_quality_stale` | postmeta (int: 0/1) | save_post hook | Quality re-check handler | Marks quality score as stale after content edit |
| `_acb_outbound_links` | postmeta (int) | Link indexer AJAX | Link indexer (overwritten) | Outbound internal link count |
| `acb_last_gap_scan_at` | option (int: unix timestamp) | Gap scan completion | Never (monotonic) | Persists when last gap scan ran for workflow status |

## Meta Key Audit (source of truth)

| Meta Key / Option | Set By | Read By | Status |
|---|---|---|---|
| `_acb_generated` (=1) | wordpress-publisher-agent | cockpit.php | LIVE |
| `_acb_faq_items` | wordpress-publisher-agent, aeo-faq | aeo-admin.php | LIVE |
| `_acb_faq_set_id` | aeo-faq | aeo-admin.php | LIVE |
| `_acb_schema_type` | **NEVER SET** | cockpit.php ~L713 | PHANTOM |
| `_acb_faq_schema` | **NEVER SET** | aeo-admin.php ~L1390 | PHANTOM |
| `_acb_quality_score` | publisher-agent, aeo-admin, value-gate | cockpit.php | LIVE |
| `_acb_quality_passed` | publisher-agent, orchestrator, value-gate | aeo-admin.php | LIVE |
| `_acb_promotion_snippets` | aeo-admin.php | — | LIVE |
| `_acb_inbound_links` | **NEVER SET** | cockpit.php ~L733 | PHANTOM |
| `_acb_last_refresh` | content-refresh-manager (META_LAST_REFRESH) | cockpit.php ~L722 | LIVE |
| `_acb_last_refresh_date` | **NEVER SET** | aeo-admin.php ~L773 | LEGACY BUG |
| `enable_value_gate` | acb_settings registration | orchestrator ~L307, aeo-admin ~L1966 | LIVE |
| `enable_quality_gate` | **NEVER SET** | aeo-admin.php ~L1359 | PHANTOM |

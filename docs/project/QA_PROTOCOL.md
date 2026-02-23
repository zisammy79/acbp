# ACB v2.1.0 Stabilization — QA Protocol

**Date**: 2026-02-23
**Anchor authority**: `docs/project/qa/STAGE_A_ANCHORS.md`

## CLI Checks (run after every phase)

### Syntax Validation
```bash
# All touched PHP files — run after each phase
php -l includes/admin/class-acb-content-cockpit.php
php -l includes/aeo/class-aeo-admin.php
php -l includes/class-orchestrator.php
php -l autonomous-content-bot.php
php -l includes/aeo/class-content-gap-analyzer.php
php -l includes/agents/class-article-generation-agent.php
php -l includes/agents/class-social-promotion-agent.php
php -l includes/aeo/class-aeo-schema.php
```

### Logging Hygiene (after Phase 8)
```bash
# Must return 0 results — covers all of includes/ including agents/
grep -rn 'error_log(' includes/
```

### Schema Coverage Consistency (after Phase 2)
```bash
# Both should use the same canonical helper
grep -n 'get_canonical_schema_coverage' includes/admin/class-acb-content-cockpit.php includes/aeo/class-aeo-admin.php
```

## Manual Admin QA Matrix

| # | Phase | Area | Steps | Expected Result | Pass? |
|---|-------|------|-------|-----------------|-------|
| 1 | P0-A | Quick Generate (bad key) | Set invalid API key → Dashboard → Quick Generate | Admin sees: provider name + HTTP code + truncated error body (<=300 chars) | |
| 2 | P0-A | Quick Generate (good key) | Set valid API key → Quick Generate | Content generated; edit URL shown | |
| 3 | P0-A | Test Provider | Click "Test Provider" button on Dashboard | Green "Connected!" or red specific error message | |
| 4 | P0-A | Status endpoint security | Verify `handle_get_run_status()` strips `message_admin` for non-admin callers | Response does NOT contain `message_admin` field | |
| 5 | P0-E | Schema Coverage consistency | Compare Cockpit Impact card % vs Optimizer Dashboard % | Identical numbers | |
| 6 | P0-E | Schema Coverage accuracy | Verify a post with `_acb_faq_items` meta is counted | Post included in coverage count | |
| 7 | P0-F | Quality Stale detection | Edit a post that has `_acb_quality_score` → Save | `_acb_quality_stale` meta = 1; Optimizer Quality tab shows "Stale" badge | |
| 8 | P0-F | Quality Re-check | Click re-check on a stale post | Score updates; "Stale" badge disappears; `_acb_quality_stale` deleted | |
| 9 | P0-F | Quality Feature Status | Enable Value Gate in Settings → check Optimizer Dashboard features | Feature status card shows "Enabled" (green) | |
| 10 | P0-D | Generation Status Detail | Start generation → watch status panel | Shows `stage_id` + `agent_name` + `updated_at`; updates live via polling | |
| 11 | P0-B | Workflow Dots render | Load Cockpit dashboard | 5 dots visible, colors match stored state | |
| 12 | P0-B | Discover Status | Run gap scan → reload Cockpit | Discover dot = green (#00a32a) | |
| 13 | P0-C | Reindex Links | Click "Recalculate" in Internal Links card | Orphan count updates from real link scan; response shows total + orphans | |
| 14 | P0-C | Fix Orphans | Click "Fix Orphans (Top 5)" | At least 1 post gets new internal links; orphan count decreases after reindex | |
| 15 | P0-H | Performance (unconfigured) | Disable GA → visit Performance subtab | Setup checklist: per-item green check or red X; "Go to Settings" button | |
| 16 | P0-H | Performance (configured) | Enable GA with valid credentials → click "Test GA" | Green confirmation or specific GA API error message | |
| 17 | P0-G | Smart Refresh count | Check "Recently Refreshed" count on Optimizer Dashboard | Count reflects posts with `_acb_last_refresh` meta (not legacy `_acb_last_refresh_date`) | |
| 18 | P1-I | Truth Pack injection | Configure llms.txt → generate article | System prompt logged by acb_log contains "TRUTH PACK" section | |
| 19 | P0-I | Logging hygiene | Run `grep -rn 'error_log(' includes/` | Zero results | |

## Evidence Collection

After completing all phases, append to `QA_REPORT.md` a new section "v2.1.0 Stabilization Regression QA" with:
- CLI output of every `php -l` command (per phase)
- CLI output of `grep -rn 'error_log(' includes/` (final)
- Cockpit schema % and Optimizer schema % (side by side)
- Workflow dot states (before/after gap scan and generation)
- Screenshot or text dump of each manual QA scenario result

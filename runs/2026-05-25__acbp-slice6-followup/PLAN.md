# PLAN.md — Slice 6 Follow-up Verification (2026-05-25 Run)
**Run:** `runs/2026-05-25__acbp-slice6-followup`
**Date:** 2026-05-27
**Stage:** B (Plan) → C (Verify)
**Prior approved plan:** `runs/2026-05-20__acbp-slice6-followup/PLAN.md`
**Prior static QA:** `docs/project/customers/QA_REPORT.md` (2026-03-31, all files PASS)

---

## Context

The Slice 6 customer scan pipeline was designed in `runs/2026-05-19__acbp-seo-aeo-generation-engine/SLICE6_PLAN.md` and implemented in the working tree. The three primary files remain **untracked** to this day:

- `includes/aeo/class-content-gap-analyzer.php` — `analyze_scan_posts()` added (modified)
- `includes/admin/class-acb-customers-page.php` — new file
- `includes/customers/` — entire directory, new

A prior run (`2026-05-20__acbp-slice6-followup`) had a detailed plan approved but **Codex exited without producing any evidence** (QA_REPORT.md and metrics.json remain blank templates). This run is a clean restart.

The AEO lifecycle work (INC-0 through INC-9, hotfix da2db5a, Stage D docs) is separately committed on this branch and is **out of scope** for this run.

---

## Goal

Execute the Slice 6 verification ladder (V1–V8), record all evidence in this run's `QA_REPORT.md` and `metrics.json`, and stage the Slice 6 files for commit once V1+V2 PASS.

---

## Assumptions

- Customer id 4 (`asi2000s.com`) is the live QA target; customer id 3 is stale.
- `MIN_CONNECTOR_VERSION = 1.1.0` is the active version gate; no version bump in Slice 6.
- WP runtime may be available via `./scripts/sf test` (Docker). If unavailable, V3–V8 are marked PENDING with a documented blocking reason — they do not block staging if V1+V2 PASS.
- No source file edits are in scope. All code is already written; this is verify-only.
- A PHP lint re-run is required because `class-content-gap-analyzer.php` shows as modified in git status even though a March 31 lint passed. Re-verification is cheaper than trusting a stale result.

---

## Baseline / Current State

| Item | Status |
|------|--------|
| `analyze_scan_posts()` in gap analyzer | Present locally, **untracked** |
| `generate_suggestions_from_scan()` with duplicate guard | Present locally, **untracked** |
| `run_scan` admin handler + button | Present locally, **untracked** |
| `render_suggestions()` admin triage UI | Present locally, **untracked** |
| PHP lint (all customer files) | PASS — `docs/project/customers/QA_REPORT.md` 2026-03-31, needs re-run |
| Live scan / triage (V5–V7) | PENDING — auth blocked in prior pass |
| Version gate regression (V8) | PENDING — WP runtime blocked in prior pass |
| Run `QA_REPORT.md` (this run) | Blank template |
| Run `metrics.json` (this run) | Blank template |

---

## Evidence to Inspect Before Running

```bash
# 1. Confirm analyze_scan_posts is present
grep -n "analyze_scan_posts" includes/aeo/class-content-gap-analyzer.php
# Expected: 2+ lines (declaration + at least one call site)

# 2. Confirm duplicate guard closure
grep -n "is_duplicate" includes/customers/class-acb-customer-scans.php
# Expected: 2+ lines (definition + call)

# 3. Confirm run_scan handler and button
grep -n "run_scan" includes/admin/class-acb-customers-page.php
# Expected: 2+ lines

# 4. Confirm correct status constants (not stale names)
grep -n "STATUS_APPROVED\|STATUS_DISMISSED\|STATUS_SUGGESTED" includes/admin/class-acb-customers-page.php
# Expected: 2+ lines
```

---

## File Touch List

**No source file edits.** Changes are to run artifacts and git staging only.

| File | Action |
|------|--------|
| `runs/2026-05-25__acbp-slice6-followup/QA_REPORT.md` | Populate with V1–V8 results |
| `runs/2026-05-25__acbp-slice6-followup/metrics.json` | Populate with scan/suggestion metrics |
| `runs/2026-05-25__acbp-slice6-followup/NOTES.md` | Record surprises, deferred items |
| `includes/aeo/class-content-gap-analyzer.php` | `git add` only (no edits) — if V1+V2 PASS |
| `includes/admin/class-acb-customers-page.php` | `git add` only — if V1+V2 PASS |
| `includes/customers/*.php` | `git add` only — if V1+V2 PASS |

---

## Ordered Steps

### Step 1 — V1: PHP lint (hard gate)

Lint all three primary Slice 6 files:

```bash
php -l includes/aeo/class-content-gap-analyzer.php
php -l includes/customers/class-acb-customer-scans.php
php -l includes/admin/class-acb-customers-page.php
```

Then batch-lint all remaining customer files:

```bash
for f in includes/customers/*.php; do php -l "$f"; done
```

Expected: `No syntax errors detected` for all files.

Record each result in `QA_REPORT.md`.

**Gate: All must PASS before proceeding.**

---

### Step 2 — V2: Static marker checks (hard gate)

```bash
# analyze_scan_posts declaration + call site
grep -n "analyze_scan_posts" includes/aeo/class-content-gap-analyzer.php

# generate_suggestions_from_scan calls analyze_scan_posts
grep -n "analyze_scan_posts" includes/customers/class-acb-customer-scans.php

# run_scan action handler + button form input
grep -n "run_scan" includes/admin/class-acb-customers-page.php

# Approve/dismiss triage handlers
grep -n "approve_suggestion\|dismiss_suggestion" includes/admin/class-acb-customers-page.php

# Correct status constants
grep -n "STATUS_APPROVED\|STATUS_DISMISSED\|STATUS_SUGGESTED" includes/admin/class-acb-customers-page.php

# No stale wrong status names
grep -n "'accepted'\|'rejected'\|'published'" includes/admin/class-acb-customers-page.php | grep -v '//'
# Expected: 0 lines

# Duplicate guard closure
grep -n "is_duplicate" includes/customers/class-acb-customer-scans.php
```

Record all grep outputs in `QA_REPORT.md`.

**Gate: analyze_scan_posts 2+ hits, run_scan 2+ hits, approve/dismiss 4+ hits, is_duplicate 2+ hits, stale names 0 hits. All must PASS.**

---

### Step 3 — Attempt WP runtime (Docker)

```bash
./scripts/sf smoke
./scripts/sf test
```

If Docker WP is responsive, proceed to Steps 4–7.
If not, document the blocker and mark V3–V8 as PENDING.

---

### Step 4 — V3: Duplicate guard unit proof (WP runtime required)

Bootstrap WP and call `ACB_Customer_Scans::generate_suggestions_from_scan(4, $mock_payload, 0)` twice with identical 2-post payload. Assert second call returns `$created === 0`.

Record pass/fail in `QA_REPORT.md`.

---

### Step 5 — V4: analyze_scan_posts unit proof (WP runtime required)

Call `ACB_Content_Gap_Analyzer::analyze_scan_posts($posts)` with:
- Post A: `word_count=50`, no categories, no tags, `modified_at` 2 years ago → expect `priority=high`
- Post B: `word_count=1000`, categories, tags, `modified_at` 1 month ago, answer-style excerpt → expect absent from output

Assert Post A has `priority='high'` and `opportunity_type='refresh'`. Assert Post B is absent. Assert scores are integers 0–100.

---

### Step 6 — V5–V7: Live scan and triage (WP runtime + customer id 4 required)

**V5 — Live scan trigger:**
```
POST /wp-admin/admin.php?page=acb-customers&action=provision&id=4
Body: acb_customers_action=run_scan, customer_id=4, nonce=<fresh>
```
Expected admin notice: `Scan complete (scan #N)`.

Verify scan row in DB:
```sql
SELECT id, customer_id, scanned_at, post_count, status
FROM wp_acb_customer_scans WHERE customer_id = 4
ORDER BY id DESC LIMIT 1;
```
Expected: new row, `status='complete'`, `post_count > 0`.

Verify suggestion rows:
```sql
SELECT id, title, status FROM wp_acb_customer_suggestions
WHERE customer_id = 4 ORDER BY id DESC LIMIT 10;
```
Expected: rows with `status='suggested'`.

**V6 — Duplicate guard live proof:** Re-run scan. Row count must be unchanged.

**V7 — Live triage:** Approve one suggestion → verify `status='approved'`. Dismiss one → verify `status='dismissed'`.

---

### Step 7 — V8: Version gate regression (WP runtime required)

Set customer 4 to `connector_version='1.0.0'`. Confirm `call_scan(4)` returns `WP_Error(acb_version_mismatch)`. Restore to `'1.1.0'` and confirm PASS.

---

### Step 8 — Populate QA_REPORT.md acceptance criteria table

| AC | Criterion | Evidence |
|----|-----------|----------|
| AC6-1 | "Run Scan" button triggers `call_scan()` | V1+V2 or live V5 |
| AC6-2 | Scan → adapter → gap analyzer → suggestions | V2 marker + V5 live |
| AC6-3 | Suggestions stored as `STATUS_SUGGESTED` | V2 marker + V5 DB query |
| AC6-4 | No duplicates on re-scan | V3 unit or V6 live |
| AC6-5 | Admin lists suggestions with status, title, summary | V2 marker (render_suggestions) |
| AC6-6 | Approve/dismiss transitions work | V7 live or V2 marker |
| AC6-7 | PHP lint passes on all modified files | V1 |
| AC6-8 | Version gate still fires correctly | V8 |
| AC6-9 | Live `call_scan()` produces scan record | V5 |
| AC6-10 | Suggestions appear in admin for customer id 4 | V5 |

---

### Step 9 — Populate metrics.json

```json
{
  "run_id": "2026-05-25__acbp-slice6-followup",
  "project_alias": "acbp",
  "created_at": "2026-05-27T00:00:00Z",
  "stage": "VERIFY",
  "plan_approved": true,
  "active_writer": null,
  "commands_run": ["<fill from actual commands>"],
  "artifacts_updated": ["QA_REPORT.md", "metrics.json", "NOTES.md"],
  "slice6_metrics": {
    "v1_php_lint": "PASS|FAIL",
    "v2_static_markers": "PASS|FAIL",
    "v3_duplicate_guard": "PASS|PENDING",
    "v4_analyze_scan_posts": "PASS|PENDING",
    "v5_live_scan": "PASS|PENDING",
    "v6_live_duplicate": "PASS|PENDING",
    "v7_live_triage": "PASS|PENDING",
    "v8_version_gate": "PASS|PENDING",
    "suggestion_count": 0,
    "scan_post_count": 0,
    "gaps_high": 0,
    "gaps_medium": 0,
    "gaps_low": 0
  }
}
```

Fill real values from Step 6 if live scan ran.

---

### Step 10 — Stage Slice 6 files (if V1+V2 PASS)

```bash
git add includes/aeo/class-content-gap-analyzer.php
git add includes/admin/class-acb-customers-page.php
git add includes/customers/
```

Do NOT commit. Staging only. Record result in NOTES.md.

---

## Verification Ladder

| Check | Requires | Gate |
|-------|----------|------|
| V1 PHP lint | Offline | **Hard** — blocks staging |
| V2 Static markers | Offline | **Hard** — blocks staging |
| V3 Duplicate guard unit | WP runtime | Soft — PENDING acceptable |
| V4 analyze_scan_posts unit | WP runtime | Soft — PENDING acceptable |
| V5 Live scan trigger | WP + live customer | Soft — PENDING acceptable |
| V6 Live duplicate guard | WP + live customer | Soft — PENDING acceptable |
| V7 Live triage | WP + live customer | Soft — PENDING acceptable |
| V8 Version gate regression | WP runtime | Soft — PENDING acceptable |

---

## Artifact Updates

| Artifact | Action |
|----------|--------|
| `runs/2026-05-25__acbp-slice6-followup/QA_REPORT.md` | Populate with every command + result |
| `runs/2026-05-25__acbp-slice6-followup/metrics.json` | Populate with real or placeholder values |
| `runs/2026-05-25__acbp-slice6-followup/NOTES.md` | Document surprises, deferred items, blocker reasons |

---

## Risks / Rollback

| Risk | Likelihood | Mitigation |
|------|------------|------------|
| WP runtime unavailable via `sf test` | Medium | Mark V3–V8 PENDING; V1+V2 sufficient for staging |
| Live customer site (asi2000s.com) returns 503 | Medium (intermittent per prior QA) | Document in NOTES.md; V5–V7 remain PENDING |
| PHP lint failure on modified gap analyzer | Low (prior lint PASS in March) | Fix syntax before staging; note as exception |
| Codex exits without producing evidence (same failure as prior run) | Medium | Codex must confirm QA_REPORT.md is non-empty before marking VERIFY complete |
| Duplicate-guard SQL without index on (customer_id, title) | Low | Known risk; acceptable at pilot scale |

**Rollback:** No source file edits in this run. If staging produces bad output, revert with `git restore --staged <file>`.

---

## Approval Checkpoint

**STOP. Human must approve before Codex begins execution.**

- [ ] Verification-only scope is correct (no source code changes)
- [ ] V1+V2 PASS is the minimum bar for staging the Slice 6 files
- [ ] PENDING on V3–V8 (WP runtime unavailable) is acceptable to close this run
- [ ] Codex writes evidence to the run folder only — no changes to project source files
- [ ] After this run, Slice 6 is DONE if V1+V2 PASS (or DONE-PENDING if V3–V8 remain)
- [ ] Codex must write non-empty QA_REPORT.md and metrics.json before marking stage VERIFY complete

- Plan approved: no
- Active writer: unset

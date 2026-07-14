# PLAN.md — Slice 6 Follow-up Verification
**Run:** `runs/2026-05-20__acbp-slice6-followup`
**Date:** 2026-05-20
**Stage:** B (Plan) → C (Verify)
**Source plan:** `runs/2026-05-19__acbp-seo-aeo-generation-engine/SLICE6_PLAN.md`
**Prior QA:** `docs/project/customers/QA_REPORT.md` (Stage D, 2026-03-31)

---

## Context

The Slice 6 customer scan pipeline was designed and planned in run
`2026-05-19__acbp-seo-aeo-generation-engine` (see `SLICE6_PLAN.md`). Implementation was
subsequently executed (files present in the working tree) and a static QA pass
(`docs/project/customers/QA_REPORT.md`) ran PHP lint on all customer files with PASS results.

**What is not yet done:**

1. The three primary Slice 6 files are **untracked** — not staged or committed:
   - `includes/aeo/class-content-gap-analyzer.php` (modified — `analyze_scan_posts` added)
   - `includes/admin/class-acb-customers-page.php` (new file)
   - `includes/customers/` directory (entirely new — all customer pipeline files)

2. The run-level `QA_REPORT.md` and `metrics.json` for this run are blank templates —
   no V1–V8 evidence has been recorded under this run.

3. WP-runtime checks (V3–V8) were blocked in the prior QA pass due to auth failures and
   no WP install in the WORKDIR path. Status: **PENDING**.

This followup run closes those gaps by re-running the full Slice 6 verification ladder,
recording evidence in the run artifacts, and staging the verified files.

---

## Goal

Execute the Slice 6 verification ladder (V1–V8 from `SLICE6_PLAN.md`), record all evidence
in this run's `QA_REPORT.md` and `metrics.json`, and — if V1–V2 pass and V5–V8 are either
PASS or confirmed PENDING with documented reason — stage the Slice 6 files for commit.

---

## Assumptions

- Customer id 4 (`asi2000s.com`) remains the live QA target. Customer id 3 is stale.
- `MIN_CONNECTOR_VERSION = 1.1.0` is the active gate. No connector version bump in this slice.
- WP runtime may be available via `./scripts/sf test` (Docker). If not available, V3–V8
  are documented as PENDING with the blocking reason, and static checks (V1–V2) must be PASS.
- No source file edits are in scope for this run. Code is already written; this is verify-only.
- The AEO lifecycle (INC-0 to INC-9) is separately committed and not re-verified here.

---

## Baseline / Current State

| Item | Status |
|------|--------|
| `analyze_scan_posts()` in gap analyzer | Present locally, untracked |
| `generate_suggestions_from_scan()` with duplicate guard | Present locally, untracked |
| `run_scan` admin handler + button | Present locally, untracked |
| `render_suggestions()` admin triage UI | Present locally, untracked |
| PHP lint (all customer files) | PASS — `docs/project/customers/QA_REPORT.md` 2026-03-31 |
| Live scan / triage (V5–V7) | PENDING — auth blocked in prior pass |
| Version gate regression (V8) | PENDING — needs WP runtime |
| Run `QA_REPORT.md` | Blank template |
| Run `metrics.json` | Blank template |

---

## Evidence to Inspect Before Running

1. Confirm `analyze_scan_posts()` is present:
   `grep -n "analyze_scan_posts" includes/aeo/class-content-gap-analyzer.php`

2. Confirm duplicate guard closure is present:
   `grep -n "is_duplicate" includes/customers/class-acb-customer-scans.php`

3. Confirm `run_scan` handler and button:
   `grep -n "run_scan" includes/admin/class-acb-customers-page.php`

4. Confirm `STATUS_APPROVED`/`STATUS_DISMISSED`/`STATUS_SUGGESTED` (not Gemini wrong names):
   `grep -n "STATUS_APPROVED\|STATUS_DISMISSED\|STATUS_SUGGESTED" includes/admin/class-acb-customers-page.php`

---

## File Touch List

**No source file edits.** All changes are to run artifacts only.

| File | Action |
|------|--------|
| `runs/2026-05-20__acbp-slice6-followup/QA_REPORT.md` | Populate with V1–V8 evidence |
| `runs/2026-05-20__acbp-slice6-followup/metrics.json` | Populate with scan/suggestion metrics |
| `runs/2026-05-20__acbp-slice6-followup/NOTES.md` | Record surprises, deferred items |

---

## Ordered Steps

### Step 1 — V1: PHP lint (offline)

Run `php -l` on the three primary Slice 6 files:

```bash
php -l includes/aeo/class-content-gap-analyzer.php
php -l includes/customers/class-acb-customer-scans.php
php -l includes/admin/class-acb-customers-page.php
```

Expected: `No syntax errors detected` for all three.

Also lint the remaining new customer files as a batch:

```bash
for f in includes/customers/*.php; do php -l "$f"; done
```

Record each result in `QA_REPORT.md`.

**Gate:** All must PASS before proceeding to Step 2.

---

### Step 2 — V2: Static marker checks (offline)

```bash
# analyze_scan_posts exists in gap analyzer (declaration + call site)
grep -n "analyze_scan_posts" includes/aeo/class-content-gap-analyzer.php
# Expected: 2+ lines

# generate_suggestions_from_scan calls analyze_scan_posts
grep -n "analyze_scan_posts" includes/customers/class-acb-customer-scans.php
# Expected: 1 line

# run_scan action handler + button form input
grep -n "run_scan" includes/admin/class-acb-customers-page.php
# Expected: 2+ lines

# Approve/dismiss triage handlers
grep -n "approve_suggestion\|dismiss_suggestion" includes/admin/class-acb-customers-page.php
# Expected: 4+ lines

# Correct status constants (not the wrong Gemini names)
grep -n "STATUS_APPROVED\|STATUS_DISMISSED\|STATUS_SUGGESTED" includes/admin/class-acb-customers-page.php
# Expected: 2+ lines

# No stale wrong status names
grep -n "'accepted'\|'rejected'\|'published'" includes/admin/class-acb-customers-page.php | grep -v '//'
# Expected: 0 lines

# Duplicate guard closure in scans
grep -n "is_duplicate" includes/customers/class-acb-customer-scans.php
# Expected: 2+ lines (definition + call)
```

Record all grep outputs in `QA_REPORT.md`.

---

### Step 3 — Attempt WP runtime (Docker)

Try to start a WP runtime via the harness:

```bash
./scripts/sf smoke
./scripts/sf test
```

If Docker WP is available and responsive, proceed to Steps 4–7.
If not, document the blocker in `QA_REPORT.md` and mark V3–V8 as PENDING.

---

### Step 4 — V3: Duplicate guard unit proof (WP runtime required)

If WP available: create a throwaway test script that:
1. Bootstraps WP
2. Calls `ACB_Customer_Scans::generate_suggestions_from_scan(4, $mock_payload, 0)` with a
   2-post payload
3. Records `$created_1`
4. Calls again with identical payload
5. Records `$created_2`
6. Asserts `$created_2 === 0`

Run and record result.

---

### Step 5 — V4: analyze_scan_posts unit proof (WP runtime required)

If WP available: call `ACB_Content_Gap_Analyzer::analyze_scan_posts($posts)` with:
- Post A: `word_count=50`, no categories, no tags, `modified_at` 2 years ago → expect `priority=high`
- Post B: `word_count=1000`, categories, tags, `modified_at` 1 month ago, answer-style excerpt → expect not in output

Assert:
- Post A appears with `priority = 'high'`, `opportunity_type = 'refresh'`
- Post B does not appear
- All scores are integers 0–100

---

### Step 6 — V5–V7: Live scan and triage (WP runtime + customer id 4 required)

**V5 — Live scan trigger:**
```
POST /wp-admin/admin.php?page=acb-customers&action=provision&id=4
Body: acb_customers_action=run_scan, customer_id=4, nonce=<fresh nonce>
```
Expected admin notice: `Scan complete (scan #N)`.

Verify scan record in DB:
```sql
SELECT id, customer_id, scanned_at, post_count, status
FROM wp_acb_customer_scans
WHERE customer_id = 4
ORDER BY id DESC LIMIT 1;
```
Expected: new row, `status = 'complete'`, `post_count > 0`.

Verify suggestions:
```sql
SELECT id, title, status, LEFT(summary,60) AS summary_preview
FROM wp_acb_customer_suggestions
WHERE customer_id = 4
ORDER BY id DESC LIMIT 10;
```
Expected: rows with `status = 'suggested'`.

**V6 — Duplicate guard live proof:**
Re-run scan. Re-query suggestions. Row count must be unchanged.

**V7 — Live triage:**
Approve one suggestion via admin UI. Verify `status = 'approved'` in DB.
Dismiss one suggestion via admin UI. Verify `status = 'dismissed'` in DB.

---

### Step 7 — V8: Version gate regression (WP runtime required)

Confirm `call_scan(4)` returns `WP_Error(acb_version_mismatch)` when customer has
`connector_version = '1.0.0'`. Restore to `'1.1.0'` and confirm PASS.

---

### Step 8 — Populate metrics.json

Record in `runs/2026-05-20__acbp-slice6-followup/metrics.json`:

```json
{
  "run_id": "2026-05-20__acbp-slice6-followup",
  "project_alias": "acbp",
  "created_at": "2026-05-20T00:00:00Z",
  "stage": "VERIFY",
  "plan_approved": true,
  "active_writer": null,
  "commands_run": ["php -l ...", "grep ...", "..."],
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

### Step 9 — Acceptance criteria mapping

Document in `QA_REPORT.md`:

| AC | Criterion | Result |
|----|-----------|--------|
| AC6-1 | "Run Scan" button triggers `call_scan()` | V1+V2 evidence or live V5 |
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

## Verification Ladder (summary)

| Check | Requires | Gate |
|-------|----------|------|
| V1 PHP lint | Offline | Hard gate — must PASS |
| V2 Static markers | Offline | Hard gate — must PASS |
| V3 Duplicate guard unit | WP runtime | Soft gate — document if PENDING |
| V4 analyze_scan_posts unit | WP runtime | Soft gate — document if PENDING |
| V5 Live scan trigger | WP + live customer | Soft gate — document if PENDING |
| V6 Live duplicate guard | WP + live customer | Soft gate — document if PENDING |
| V7 Live triage | WP + live customer | Soft gate — document if PENDING |
| V8 Version gate regression | WP runtime | Soft gate — document if PENDING |

Hard gates (V1, V2) block staging. Soft gates may be PENDING with documented reason; they
do not block staging if V1 and V2 PASS.

---

## Artifact Update List

| Artifact | Action |
|----------|--------|
| `runs/2026-05-20__acbp-slice6-followup/QA_REPORT.md` | Populate with every command + result |
| `runs/2026-05-20__acbp-slice6-followup/metrics.json` | Populate with real or placeholder values |
| `runs/2026-05-20__acbp-slice6-followup/NOTES.md` | Document surprises, deferred items, blocker reasons |

---

## Risks / Rollback

| Risk | Likelihood | Mitigation |
|------|------------|------------|
| WP runtime unavailable via sf test | Medium | Mark V3–V8 PENDING; V1+V2 are sufficient for staging |
| Live customer site (asi2000s.com) returns 503 | Medium (intermittent per prior QA) | Document in NOTES.md; V5–V7 remain PENDING |
| PHP lint failure on new customer file | Low (prior lint passed) | Fix the syntax error (allowable code edit); re-run V1 |
| Duplicate-guard SQL performance on large suggestion sets | Low | Documented risk in SLICE6_PLAN.md; acceptable at pilot scale |

**Rollback:** No source file changes are made in this run. If any staging produces a bad
commit, revert with `git reset HEAD <file>`.

---

## Approval Checkpoint

**STOP. Human must approve before Codex begins execution.**

- [ ] This verification-only scope is correct (no source code changes)
- [ ] V1+V2 PASS is the minimum bar for staging the Slice 6 files
- [ ] PENDING on V3–V8 (due to missing WP runtime) is acceptable to close this run
- [ ] Codex writes evidence to the run folder only — no changes to project source files
- [ ] After this run, Slice 6 is considered DONE if V1+V2 PASS (or DONE-PENDING if V3–V8 remain)

- Plan approved: no
- Active writer: unset

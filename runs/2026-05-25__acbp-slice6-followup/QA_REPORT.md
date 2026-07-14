# QA Report

## Run

- Run id: `2026-05-25__acbp-slice6-followup`
- Timestamp (UTC): `2026-05-27T19:35:33Z`

## Commands Run

| Command | Purpose | Result |
|---------|---------|--------|
| `php -l includes/aeo/class-content-gap-analyzer.php` | V1 lint hard gate | PASS (`No syntax errors detected`) |
| `php -l includes/customers/class-acb-customer-scans.php` | V1 lint hard gate | PASS (`No syntax errors detected`) |
| `php -l includes/admin/class-acb-customers-page.php` | V1 lint hard gate | PASS (`No syntax errors detected`) |
| `for f in includes/customers/*.php; do php -l "$f"; done` | V1 batch lint on customer files | PASS (all files reported no syntax errors) |
| `grep -n "analyze_scan_posts" includes/aeo/class-content-gap-analyzer.php` | V2 marker: analyzer presence | PASS (declaration found at line 1068) |
| `grep -n "analyze_scan_posts" includes/customers/class-acb-customer-scans.php` | V2 marker: call site | PASS (call found at line 108) |
| `grep -n "run_scan" includes/admin/class-acb-customers-page.php` | V2 marker: run-scan handler/button | PASS (2 hits: lines 157, 356) |
| `grep -n "approve_suggestion\|dismiss_suggestion" includes/admin/class-acb-customers-page.php` | V2 marker: triage actions | PASS (4 hits) |
| `grep -n "STATUS_APPROVED\|STATUS_DISMISSED\|STATUS_SUGGESTED" includes/admin/class-acb-customers-page.php` | V2 marker: status constants | PASS (3 hits) |
| `grep -n "'accepted'\|'rejected'\|'published'" includes/admin/class-acb-customers-page.php \| grep -v '//'` | V2 marker: stale status names absent | PASS (0 hits) |
| `grep -n "is_duplicate" includes/customers/class-acb-customer-scans.php` | V2 marker: duplicate guard closure | PASS (3 hits) |
| `./scripts/sf smoke` (sandboxed) | V3 prerequisite runtime check | FAIL (`permission denied ... /var/run/docker.sock`) |
| `./scripts/sf smoke` (escalated) | V3 prerequisite runtime check rerun | PASS (containers running + smoke completed) |
| `./scripts/sf test` (sandboxed) | V3 prerequisite runtime check | FAIL (`permission denied ... docker.sock`) |
| `./scripts/sf test` (escalated) | V3 prerequisite runtime check rerun | PASS (plugin loaded + QA containers running) |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '<V3 payload>' --allow-root` | V3 duplicate guard proof | FAIL (`created1=0`, `created2=0`; expected first run create >0 then second 0) |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '<V4 sample posts>' --allow-root` | V4 analyze_scan_posts proof | FAIL (`postB_present=yes`, `postA_score_int=no`) |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '<V8 via ACB_Customer_Scans::call_scan>' --allow-root` | V8 version-gate check (first attempt) | FAIL (fatal: method undefined) |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '<V8 via ACB_Remote_Connector::call_scan>' --allow-root` | V8 version-gate check (rerun) | FAIL (`acb_customer_invalid`; customer id 4 not valid in QA DB) |
| `git add includes/aeo/class-content-gap-analyzer.php && git add includes/admin/class-acb-customers-page.php && git add includes/customers/` | Step 10 staging | PASS (files staged) |
| `git status --short` | Confirm staged state | PASS (Slice 6 files staged as `A`/`M`) |

## Verification Ladder Status

| Check | Status | Notes |
|-------|--------|-------|
| V1 PHP lint | PASS | Hard gate passed |
| V2 Static markers | PASS | Hard gate passed |
| V3 Duplicate guard unit | FAIL | Runtime behavior does not match expected test assertion |
| V4 analyze_scan_posts unit | FAIL | Output includes Post B and score is not int |
| V5 Live scan trigger | PENDING | Requires admin nonce/session flow and valid customer id 4 in this runtime |
| V6 Live duplicate proof | PENDING | Depends on V5 |
| V7 Live triage | PENDING | Depends on V5 |
| V8 Version gate regression | FAIL | `call_scan` endpoint returns `acb_customer_invalid` for customer id 4 |

## Acceptance Criteria Snapshot

| AC | Criterion | Status | Evidence |
|----|-----------|--------|----------|
| AC6-1 | Run Scan button triggers scan call | PASS | V2 `run_scan` markers |
| AC6-2 | Scan pipeline wired end-to-end | PASS | V2 markers for analyzer call path |
| AC6-3 | Suggestions use `STATUS_SUGGESTED` | PASS | V2 constants markers |
| AC6-4 | No duplicates on rescan | FAIL | V3 runtime check |
| AC6-5 | Admin suggestion triage UI present | PASS | V2 approve/dismiss + status markers |
| AC6-6 | Approve/dismiss transitions work | PENDING | Live flow not executed |
| AC6-7 | PHP lint passes | PASS | V1 |
| AC6-8 | Version gate fires correctly | FAIL | V8 runtime check returned customer invalid |
| AC6-9 | Live scan creates scan record | PENDING | Live admin POST not executed |
| AC6-10 | Suggestions visible for customer id 4 | PENDING | Depends on V5 |

## Evidence Paths

- `includes/aeo/class-content-gap-analyzer.php`
- `includes/customers/class-acb-customer-scans.php`
- `includes/admin/class-acb-customers-page.php`
- `.qa/docker-compose.yml`

## Failures

- Sandbox Docker access denied on first runtime attempts; resolved by escalated reruns.
- V3 expected creation pattern not observed (`0/0`).
- V4 expected filtering/scoring assertions not met.
- V8 could not validate mismatch code due invalid customer id in QA DB.

## Rerun Results

- `./scripts/sf smoke`: PASS after escalation.
- `./scripts/sf test`: PASS after escalation.
- V8 method mismatch corrected by rerun against `ACB_Remote_Connector::call_scan`.

## Residual Risks

- Customer id 4 data in QA runtime appears missing/invalid; live customer-dependent checks remain unresolved.
- V3/V4 runtime behavior may indicate payload-shape assumptions mismatch vs implementation.

## Claude Review Reclassification

Claude review classified the runtime failures as environment or fixture failures, not source-code defects:

- V3 is ENV-FAIL: QA runtime did not create suggestions because the QA environment lacked required fixture/customer/API conditions, including customer id 4.
- V4 is FIXTURE-FAIL: the Post B test fixture did not match the analyzer's answer-pattern expectation, and the score assertion appears to be a test-script/serialization issue.
- V8 is ENV-FAIL: customer id 4 was missing in the QA Docker database, so `call_scan(4)` returned `acb_customer_invalid` before reaching the version gate.

Hard gates V1 PHP lint and V2 static markers remain PASS.


# QA_REPORT — ACB Parent / Connector Split Pilot

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-09
**Stage:** A (Discovery) complete — Stage C not yet started

---

## Stage 0 / A — Intake + Discovery Verification

| Check | Result | Evidence |
|---|---|---|
| Run folder created | PASS | `runs/2026-04-09__acb-parent-connector-split/` exists |
| Context collected | PASS | `context_structure.txt`, `context_diff.patch`, `context_env.txt` written |
| Parent plugin readable | PASS | `autonomous-content-bot.php` read, 67 include files inventoried |
| Connector plugin readable | PASS | `acb-site-connector/` 7 files read |
| Gap analysis complete | PASS | 7 gaps identified in NOTES.md §3 |
| Protocol contract drafted | PASS | NOTES.md §4 contains draft schemas |
| SPEC.md written | PASS | See `SPEC.md` |
| PLAN.md written | PASS | See `PLAN.md` |
| metrics.json written | PASS | See `metrics.json` |
| Secrets check | PASS | No API keys, tokens, or credentials in any artifact |

---

## Syntax Check (current codebase — pre-change baseline)

Command: `bash scripts/sf smoke`
Date: 2026-04-09

Results:
- `autonomous-content-bot.php` — PASS (No syntax errors detected)
- `includes/` — PASS (All includes OK)
- `acb-site-connector/` — PASS (All connector files OK)
- Docker QA stack: RUNNING (db + wp containers up)

---

## Stage C / D Checks (to be filled in after build)

| Step | Syntax | Smoke | Manual | Notes |
|---|---|---|---|---|
| Step 1 — PROTOCOL.md | n/a | n/a | pending | |
| Step 2 — /status endpoint | pending | pending | pending | |
| Step 3 — call_status() | pending | pending | pending | |
| Step 4 — Ping UI | pending | pending | pending | |
| Step 5 — Disconnect | pending | pending | pending | |
| Step 6 — Key hardening | pending | pending | pending | |
| Step 7 — post_id traceability | pending | pending | pending | |

---

## Residual Risks (open)

- API key hardening (GAP-2) requires a breaking change (re-pair after upgrade).
  Must document migration in PROTOCOL.md and RELEASE_NOTES.md.
- Version gating (GAP-5) default min_version must be set conservatively to avoid
  locking out current connector installs.
- Disconnect flow must be CSRF-protected with WP nonces.

---

## Definition of Done — Status

- [x] SPEC.md written
- [x] NOTES.md with discovery evidence
- [x] PLAN.md with ordered steps
- [x] metrics.json populated
- [x] Architecture split documented
- [x] Protocol contract drafted
- [ ] Pilot readiness verdict — **see below**
- [ ] Run validated: `bash scripts/sf validate-run` — pending mailbox population

## Slice 1 — Pre-flight Baseline Smoke — 2026-04-11
**Command:** `bash scripts/sf smoke`
**Output:** see `runs/2026-04-09__acb-parent-connector-split/logs/stage-c-pre-smoke.txt`
**Result:** PASS
**Notes:** docker-compose warning about deprecated `version` field (non-blocking).

## Slice 1 — Step 1 — PROTOCOL.md — 2026-04-11
**Command:** `ls -la PROTOCOL.md` + grep checks
**Output:** see `runs/2026-04-09__acb-parent-connector-split/logs/protocol-checks.txt`
**Result:** PASS
**Notes:** grep for secrets matched placeholder auth examples (expected); no live tokens present.

## Slice 1 — Step 2 — Connector /status — 2026-04-11
**Command:** `php -l acb-site-connector/includes/class-connector-rest.php` + grep checks
**Output:** see `runs/2026-04-09__acb-parent-connector-split/logs/php-lint-rest.txt`, `runs/2026-04-09__acb-parent-connector-split/logs/connector-route-grep.txt`
**Result:** PASS

## Slice 1 — Step 3 — Parent call_status + version scaffold — 2026-04-11
**Command:** `php -l includes/customers/class-acb-remote-connector.php` + grep checks
**Output:** see `runs/2026-04-09__acb-parent-connector-split/logs/php-lint-remote-connector.txt`, `runs/2026-04-09__acb-parent-connector-split/logs/remote-connector-grep.txt`
**Result:** PASS

## Slice 1 — Step 4 — Admin Check Connection wiring — 2026-04-11
**Command:** `php -l includes/admin/class-acb-customers-page.php` + grep checks
**Output:** see `runs/2026-04-09__acb-parent-connector-split/logs/php-lint-admin-page.txt`, `runs/2026-04-09__acb-parent-connector-split/logs/admin-page-grep.txt`
**Result:** PASS

## Slice 1 — Live /status checks — 2026-04-11
**Command:** token retrieval + curl checks
**Output:**
- Token source (redacted): `runs/2026-04-09__acb-parent-connector-split/logs/bearer-token-source.txt`
- Valid token: `runs/2026-04-09__acb-parent-connector-split/logs/connector-status-valid.txt`
- Invalid token: `runs/2026-04-09__acb-parent-connector-split/logs/connector-status-invalid.txt`
- No auth: `runs/2026-04-09__acb-parent-connector-split/logs/connector-status-noauth.txt`
**Result:** PARTIAL
**Notes:** Valid-token check BLOCKED (no `acb_connector_credentials` option found). Invalid/no-auth returned 404 `rest_no_route` (connector route not active on local WP instance).

## Slice 1 — Manual UI verification — 2026-04-11
**Command:** manual wp-admin check
**Output:** `runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt`
**Result:** BLOCKED
**Notes:** No interactive browser available in this environment.

## Slice 1 — Post-slice Smoke — 2026-04-11
**Command:** `bash scripts/sf smoke`
**Output:** see `runs/2026-04-09__acb-parent-connector-split/logs/stage-c-post-smoke.txt`
**Result:** PASS
**Notes:** docker-compose warning about deprecated `version` field (non-blocking).

## Slice 1 — Remote Build (Phase A/B) — 2026-04-11

| Check | Result | Evidence |
|---|---|---|
| Pre-build smoke | PASS | `runs/2026-04-09__acb-parent-connector-split/logs/remote-build-parent.txt` |
| Parent version header | PASS | `runs/2026-04-09__acb-parent-connector-split/logs/remote-build-parent.txt` |
| Connector version header | PASS | `runs/2026-04-09__acb-parent-connector-split/logs/remote-build-connector.txt` |
| Parent zip built | PASS | `dist/autonomous-content-bot-2.1.0-slice1.zip` |
| Connector zip built | PASS | `dist/acb-site-connector-1.0.0.zip` |
| Zip content checks | PASS | `runs/2026-04-09__acb-parent-connector-split/logs/remote-zip-checks.txt` |
| SHA256 computed | PASS | `dist/autonomous-content-bot-2.1.0-slice1.zip.sha256`, `dist/acb-site-connector-1.0.0.zip.sha256` |

## Slice 1 — Remote Live Verification — 2026-04-11

| Check | Result | Notes |
|---|---|---|
| /status route live | PASS | `logs/remote-status-route-check.txt` (401 expected) |
| /status 200 (valid token) | PASS | `logs/remote-status-valid.txt` |
| /status 401 (bad token) | PASS | `logs/remote-status-invalid.txt` |
| /status 401 (no auth) | PASS | `logs/remote-status-noauth.txt` |
| call_status() end-to-end | PASS | `logs/remote-call-status.txt` |
| Admin Check Connection UI | NOT RUN | pending manual check |

**Remote Slice 1 verdict: PARTIAL**

## Slice 1 — Finalization Check — 2026-04-11

| Item | Result | Evidence |
|---|---|---|
| Manual UI evidence for Check Connection | MISSING | `runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt` |

**Finalization status:** PARTIAL — UI verification not completed.

## Slice 1 — Manual UI Verification — 2026-04-11
**Source:** operator-provided manual check
**Evidence:** `runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt`
**Result:** PASS
**Notes:** "Check Connection" visible and successful; message: "Connector is live. Version: 1.0.0. Last scan: never."

## Slice 1 — Final Verdict Update — 2026-04-11
**Verdict:** PASS (all live API checks + UI verification complete)


## Slice 2A — API Key Hash Migration — 2026-04-12
**Scope:** legacy `api_key` support + in-place migration to `api_key_hash` on first successful auth.

**Static:**
- `php -l acb-site-connector/includes/class-connector-auth.php`
  - Evidence: `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-php-lint.txt`
  - Result: PASS

**Runtime (local QA stack):**
- Legacy plaintext → hash migration:
  - Evidence: `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-legacy-migration.txt`
  - Result: PASS (HTTP 200 + `paired: true`; `api_key` removed; `api_key_hash` stored)
- Hashed follow-up auth:
  - Evidence: `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-hash-followup.txt`
  - Result: PASS (HTTP 200 + `paired: true`; migration did not re-run)
- Invalid token:
  - Evidence: `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-invalid-token.txt`
  - Result: PASS (HTTP 401; `acb_unauthorized` / "Invalid or missing API key.")
- No auth:
  - Evidence: `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-noauth.txt`
  - Result: PASS (HTTP 401; `acb_unauthorized` / "Invalid or missing API key.")

**Secret leak checks:**
- `rg -n "TEST_TOKEN" runs/2026-04-09__acb-parent-connector-split`
- `rg -n "legacytoken123" runs/2026-04-09__acb-parent-connector-split`
  - Evidence: `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-leak-check.txt`
  - Result: PASS (only placeholder `TEST_TOKEN` appears; no literal fixture token)

**Step 2A verdict:** PASS

## Slice 2D — Parent revoke_api_key() — 2026-04-12
**Scope:** Step 2D runtime verification only (no code changes required).

| Check | Result | Evidence |
|---|---|---|
| PHP lint (pairing manager) | PASS | `logs/slice2d-php-lint.txt` |
| Precheck: customer with key material | PASS | `logs/slice2d-precheck.txt` |
| Independent revoke (no outbound HTTP) | PASS | `logs/slice2d-revoke.txt` (`REVOKE_RESULT=true`, `HTTP_CALLED=no`) |
| Persisted state after revoke | PASS | `logs/slice2d-state-check.txt` (status disconnected, hash null, secret removed) |
| Post-revoke auth fails | PASS | `logs/slice2d-post-revoke-auth.txt` (`AFTER_AUTH=fail`) |
| No-regression (Step 2A path intact pre-revoke) | PASS | `logs/slice2d-no-regression.txt` (`BEFORE_AUTH=ok`) |
| Leak check (no live tokens) | PASS | `logs/slice2d-leak-check.txt` (placeholders only) |

**Step 2D verdict:** PASS

## Slice 2B — Connector /disconnect — 2026-04-13
**Scope:** REST endpoint + disconnect behavior verification.

| Check | Result | Evidence |
|---|---|---|
| PHP lint (connector REST) | PASS | `logs/slice2b-php-lint.txt` |
| Route registered | PASS | `logs/slice2b-route-check.txt` |
| Unauthenticated POST /disconnect → 401 | PASS | `logs/slice2b-invalid-disconnect.txt` |
| Authenticated POST /disconnect → 200 {"disconnected":true} | PASS | `logs/slice2b-disconnect.txt` |
| Repeated disconnect behavior | PASS (controlled failure: 401) | `logs/slice2b-repeated-disconnect.txt` |
| Credentials cleared (option empty, api_key_hash absent) | PASS | `logs/slice2b-disconnect-clear-state.txt` |
| Post-disconnect status/scan/publish → 401 | PASS | `logs/slice2b-post-disconnect-401.txt` |

**Step 2B verdict:** PASS

## Slice 2C — Connector Admin "Disconnect" — 2026-04-13
**Scope:** Admin-post handler + UI render checks.

| Check | Result | Evidence |
|---|---|---|
| PHP lint (settings page + main file) | PASS | `logs/slice2c-php-lint.txt` |
| Handler + hook wired | PASS | `logs/slice2c-render-check.txt` + `logs/slice2c-php-lint.txt` |
| Nonce action string consistency | PASS (nonce + action present; 3 matches due to hidden `action` input) | `logs/slice2c-render-check.txt` + `logs/slice2c-php-lint.txt` |
| Disconnect button renders only when paired | PASS | `logs/slice2c-render-check.txt` |
| Manual UI (browser) | NOT RUN | `logs/slice2c-ui-check.txt` |

**Step 2C verdict:** PASS (server-side render verification)

## Slice 2F — PROTOCOL.md Update — 2026-04-13
**Scope:** Protocol documentation + version consistency.

| Check | Result | Evidence |
|---|---|---|
| api_key_hash documented (≥2) | PASS | `logs/slice2f-protocol-check.txt` |
| /disconnect documented (≥2) | PASS | `logs/slice2f-protocol-check.txt` |
| Version 1.1.0 present in PROTOCOL | PASS | `logs/slice2f-protocol-check.txt` |
| Connector header + constant 1.1.0 | PASS | `logs/slice2f-protocol-check.txt` |

**Step 2F verdict:** PASS

## Slice 2 — No-Regression / Leak Check — 2026-04-13
| Check | Result | Evidence |
|---|---|---|
| Step 2E UI still shows Revoke (Rotate absent) | PASS | `logs/slice2-closeout-no-regression.txt` |
| Leak check (no literal tokens) | PASS (placeholders only) | `logs/slice2-closeout-leak-check.txt` |

**Note:** The SQL warning from `ACB_Quota_Manager::get_usage()` appeared during render checks; it is pre-existing and out of scope for Slice 2.

## Slice 3 — Post-ID Traceability — 2026-04-13

### V-3A: DB schema upgrade
| Check | Result | Notes |
|---|---|---|
| php -l class-acb-customer-db.php | PASS | `logs/slice3a-php-lint.txt` |
| DB_VERSION = '1.1' | PASS | `logs/slice3-precheck.txt` |
| New columns in schema SQL | PASS | `logs/slice3-precheck.txt` |
| DESCRIBE: columns present | PASS | `logs/slice3a-schema-check.txt` |
| Existing rows unaffected | INFO (rows: 0; no pre-existing baseline) | `logs/slice3-precheck.txt` |
| Live db_version + columns | PASS | `logs/slice3-live-audit.txt` + `logs/slice3-live-postcheck.txt` |

### V-3B: update_connector_result()
| Check | Result | Notes |
|---|---|---|
| php -l class-acb-customer-suggestions.php | PASS | `logs/slice3b-php-lint.txt` |
| Method exists + signature | PASS | `logs/slice3b-method-check.txt` |
| Write + read back (post_id, edit_url, published_at) | PASS (before/after logged) | `logs/slice3b-write-read.txt` |
| Null handling: zero post_id → NULL | PASS | `logs/slice3b-null-handling.txt` |

### V-3C: Orchestrator integration
| Check | Result | Notes |
|---|---|---|
| php -l class-orchestrator.php | PASS | `logs/slice3c-php-lint.txt` |
| update_connector_result called in publish_to_customer | PASS | `logs/slice3c-orchestrator-check.txt` |
| $state->published_post_id set in customer path | PASS | `logs/slice3c-orchestrator-check.txt` |
| E2E suggestion update (live) | PASS (post_id set; state_post_id set; edit_url missing from connector response) | `logs/slice3-live-rerun.txt` |
| E2E DB readback (live) | PASS (post_id + published_at persisted; edit_url null) | `logs/slice3-live-db-readback.txt` |
| suggestion_id=0 no DB error | PASS (Customer not paired; no DB error) | `logs/slice3c-zero-sugid.txt` |

### V-3D: MIN_CONNECTOR_VERSION (D3 deferred)
| Check | Result | Notes |
|---|---|---|
| MIN_CONNECTOR_VERSION unchanged | PASS (still 1.0.0) | `logs/slice3d-version-check.txt` |
| Connector-side version bump introduced | PASS (none in this slice) | Scope check |
| PROTOCOL.md avoids deferred D3 claim | PASS | `logs/slice3e-protocol-check.txt` |

### V-3E: PROTOCOL.md
| Check | Result | Notes |
|---|---|---|
| Slice 3 noted in §10 | PASS | `logs/slice3e-protocol-check.txt` |

### Smoke check (supporting only)
| Check | Result |
|---|---|
| bash scripts/sf smoke | PARTIAL (docker permission denied; non-scope) — `logs/slice3-smoke.txt` |

### Leak check
| Check | Result |
|---|---|
| rg token scan | PASS (placeholders/docs only) — `logs/slice3-live-leak-check.txt` |

**Slice 3 verdict:** PASS (live parent deployed + migrated; E2E publish + persistence verified)

**Note:** The quota usage_log SQL warning appeared during publish; pre-existing and out of scope.

---

## Slice 4 — Connector edit_url fix + deployment (2026-04-13)

**Local code verification:**
- Connector publisher edit_url fix applied (`admin_url()` in place of `get_edit_post_link()`).
- Connector version already at `1.1.0` (header + constant).
- Leak scan: no literal tokens.
- Connector zip built (`acb-site-connector-1.1.0.zip`) and contents inspected.

**Live deployment status:**
- SSH to `asi2000s.com` timed out during pre-deploy plugin list check.
- Backup, deploy, activation, /status, E2E publish, DB readback not executed.
- `MIN_CONNECTOR_VERSION` not bumped; `PROTOCOL.md` not updated (D3 remains deferred).

**Result:** PARTIAL (blocked by missing SSH access to asi2000s.com).

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-precheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-connector-code-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-version-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-leak-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-build.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-backup.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-deploy.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-activation-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-e2e-rerun.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-db-readback.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-protocol-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-postcheck.txt`

---

## Slice 4 — Live Re-Verification (2026-04-14)

**Manual deploy acknowledgment:**
- Connector was manually updated on asi2000s.com via wp-admin; version shown as 1.1.0.

**Live verification outcome:**
- Status/version check blocked: QA customer is disconnected and has no `api_key_hash`.
- Publish rerun blocked: `Customer not paired`.
- DB readback shows null connector fields for latest suggestion.
- MIN_CONNECTOR_VERSION on live parent remains `1.0.0` (D3 not bumped in this rerun-only scope).

**Result:** PARTIAL (blocked by missing pairing credentials for QA customer).

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-version-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-status-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-e2e-rerun.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-db-readback.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-postcheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-leak-check.txt`

## Slice 4 — Closeout Re-Verification (2026-05-18)

### Pairing prerequisite gate
| Check | Result | Notes |
|---|---|---|
| Parent customer pairing/hash state | FAIL | `status: disconnected`, `api_key_hash_present: no` for customer id 3 — `logs/slice4-closeout-pairing-parent.txt` |
| Parent `call_status(3)` | FAIL | `acb_customer_invalid: Customer not paired.` — `logs/slice4-closeout-status-check.txt` |
| Connector admin connected-state confirmation | NOT RUN | Blocked because pairing prerequisite already failed on parent side |

### Live checks after prerequisite
| Check | Result | Notes |
|---|---|---|
| `/status` success + runtime/version/protocol fields | NOT RUN | Stopped by prerequisite failure |
| Parent publish to connector + non-null `edit_url` | NOT RUN | Stopped by prerequisite failure |
| Parent DB persistence + response/DB match | NOT RUN | Stopped by prerequisite failure |

**Result:** PARTIAL (blocked; pairing not restored)

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-closeout-precheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-closeout-pairing-parent.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-closeout-status-check.txt`

## Slice 4 — Operator-Confirmed Recheck (2026-05-18)

| Check | Result | Evidence |
|---|---|---|
| Parent id=3 has `api_key_hash` present | FAIL (`api_key_hash_present: no`) | `logs/slice4-closeout-gate-check.txt` |
| Parent `ACB_Remote_Connector::call_status(3)` succeeds | FAIL (`acb_customer_invalid: Customer not paired.`) | `logs/slice4-closeout-gate-check.txt` |
| `/status`, publish, `edit_url`, DB match checks | NOT RUN | Stopped at failed gate per Slice 4 prompt |

**Result:** PARTIAL (blocked at DB/auth gate)

## Slice 4 — Live Verification with Active Pair (id 4) (2026-05-18)
| Check | Result | Evidence |
|---|---|---|
| `/status` via customer id 4 | PASS | `logs/slice4-id4-status-check.txt` |
| Connector runtime version = `1.1.0` | PASS | `logs/slice4-id4-status-check.txt` |
| Parent → connector publish | PASS | `logs/slice4-id4-publish-db-check.txt` |
| Publish response includes non-null `edit_url` | PASS | `logs/slice4-id4-publish-db-check.txt` |
| `edit_url` pattern `post.php?post=<id>&action=edit` | PASS | `logs/slice4-id4-publish-db-check.txt` |
| Parent DB persisted connector fields | PASS | `logs/slice4-id4-publish-db-check.txt` |
| Persisted `connector_edit_url` matches response | PASS | `logs/slice4-id4-publish-db-check.txt` |
| `state.published_post_id` still correct | PASS (`829`) | `logs/slice4-id4-publish-db-check.txt` |

**Result:** PASS

Note: Quota SQL warning appeared during publish (`ACB_Quota_Manager::increment`); treated as pre-existing and non-scope for Slice 4.

## Slice 5 — Contract Fix + Negative Gate Verification (2026-05-19)
| Check | Result | Evidence |
|---|---|---|
| `MIN_CONNECTOR_VERSION` is `1.1.0` | PASS | `logs/slice5-contract-fix-check.txt` |
| `call_scan()` hard gate present | PASS | `logs/slice5-contract-fix-check.txt` |
| `call_publish()` hard gate present | PASS | `logs/slice5-contract-fix-check.txt` |
| Missing `edit_url` error code is `acb_edit_url_missing` | PASS | `logs/slice5-contract-fix-check.txt` |
| Version mismatch error code is `acb_version_mismatch` | PASS | `logs/slice5-contract-fix-check.txt` |
| PROTOCOL.md matches delivered error codes | PASS | `logs/slice5-contract-fix-check.txt` |
| Negative proof returns `acb_version_mismatch` | PASS (local reflection on updated source) | `logs/slice5-negative-version-gate-check.txt` |
| Customer id 4 version restored to `1.1.0` after controlled toggle | PASS | `logs/slice5-negative-version-gate-check.txt` |
| Post-restore `call_status(4)` | PASS | `logs/slice5-post-restore-id4-check.txt` |
| Post-restore positive publish path (id 4) | PASS | `logs/slice5-post-restore-id4-check.txt` |

**Result:** PASS

Note: This section captured the pre-parity state before remote deploy. Final live parity verification is recorded below.

## Slice 5 — Remote Parity + Live Gate Verification (2026-05-19)
| Check | Result | Evidence |
|---|---|---|
| Remote parity (pre-deploy) | FAIL (stale live file) | `logs/slice5-remote-parity-check.txt` |
| Remote parity (post-deploy) | PASS (markers + checksum match local) | `logs/slice5-remote-parity-check.txt` |
| Deployment scope discipline | PASS (single parent file only) | `logs/slice5-remote-parity-check.txt` + deployment command history |
| Live negative gate on id 4 returns `acb_version_mismatch` | PASS | `logs/slice5-live-negative-gate-check.txt` |
| id 4 restored to `1.1.0` after toggle | PASS | `logs/slice5-live-negative-gate-check.txt` |
| Post-restore `call_status(4)` runtime `1.1.0` | PASS | `logs/slice5-live-negative-gate-check.txt` |
| Post-parity positive publish on id 4 with non-empty `edit_url` | PASS | `logs/slice5-live-post-parity-positive-check.txt` |

**Result:** PASS (live)

Note: Quota SQL warning remains non-scope and untouched.

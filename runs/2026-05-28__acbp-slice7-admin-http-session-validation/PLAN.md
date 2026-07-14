# Plan — ACBP Slice 7: V5–V7 Admin HTTP/Session Validation
## Run: 2026-05-28__acbp-slice7-admin-http-session-validation

---

## Context

Slice 6 (run `2026-05-27__acbp-slice6-runtime-fixtures`) proved V3, V4, and V8 via
fixture-only WP-CLI probing. V5–V7 were marked DEFERRED because the CLI probe returned
`v5_scan_message=error` without a clear PASS/FAIL signal, and V6/V7 were never
attempted via any fixture path.

Codex readonly feasibility check (2026-05-28) confirmed:
- `PLAN.md` was a blank template; `plan_approved=false`
- V5–V7 require authenticated admin HTTP/session validation
- CLI-only probing is insufficient for the run's stated purpose
- Source code already contains the correct capability + nonce handler path

This plan defines the **primary validation path** as an authenticated admin HTTP session
using curl against the local QA Docker environment. WP-CLI Reflection fixtures are a
**secondary supporting layer** for handler-level evidence depth only — they do not
substitute for the HTTP path and do not change the primary classification.

---

## Goal

Validate V5, V6, and V7 through a real authenticated admin HTTP/session path against
the QA Docker environment. Produce deterministic PASS/FAIL evidence for each check.

---

## Assumptions

1. QA Docker services are running: `acb_qa_db`, `acb_qa_wp`.
2. WordPress admin is accessible at `http://localhost:${WP_PORT}` (WP_PORT=8088 per `.qa/.env`).
3. Admin user: username `admin` (per `.qa/README-QA.md`). Password passed via
   `ACB_QA_ADMIN_PASS` env var — never hardcoded in scripts or artifacts.
4. Customer id=4 exists with `status=active`, `connector_version=1.1.0` (established by
   Slice 6 fixture `.qa/fixtures/setup-customer-id4.php`). If absent, Codex re-runs the
   fixture before continuing.
5. The cookie jar is a `mktemp` file, ephemeral to the run, and deleted after Step 13.
   Cookie values (session tokens) are never printed or committed.
6. The nonce value is captured into a shell variable and used inline. It is not logged
   to any artifact.
7. No source files under `includes/` are modified.
8. Claude is planner/reviewer only. Codex executes after plan approval and writer lock.

---

## Baseline / Current State

| Check | Slice 6 Status | Root Cause of Deferral |
|-------|---------------|------------------------|
| V1 PHP lint | PASS | — |
| V2 static markers | PASS | — |
| V3 duplicate guard | PASS | — |
| V4 analyze_scan_posts | PASS | — |
| V5 run_scan admin handler | DEFERRED | CLI probe returned scan error; no clear PASS signal defined |
| V6 suggestion DB state | DEFERRED | Never attempted |
| V7 triage approve/dismiss | DEFERRED | Never attempted |
| V8 version gate | PASS | — |

---

## V5–V7 Definitions

### V5 — Admin HTTP: run_scan trigger

**Handler:** `includes/admin/class-acb-customers-page.php` — private `handle_post_actions()`,
lines 157–174, called from public `render_page()`.

**Admin page URL:**
`http://localhost:${WP_PORT}/wp-admin/admin.php?page=acb-customers&action=provision&id=4`

**Form method:** POST to same URL.

**Security path:**
1. `render_page()` checks `current_user_can('manage_options')` at line 29 → fails with
   `wp_die('Unauthorized')` if not met.
2. `handle_post_actions()` checks `wp_verify_nonce($_POST['acb_customers_nonce'], 'acb_customers_action')`
   at line 59 → returns early (no settings error) if nonce invalid.

**POST parameters:**
| Field | Value |
|-------|-------|
| `acb_customers_action` | `run_scan` |
| `acb_customers_nonce` | `<nonce extracted from provision page HTML>` |
| `customer_id` | `4` |

**Expected scan outcome in QA env:**
`call_scan(4)` → `enforce_min_connector_version(4)` passes (version=1.1.0) →
`get_api_key_secret(4)` returns `WP_Error('acb_api_key_unavailable', 'API key not available
in plaintext.')` because customer 4 was seeded with a hash-only fixture.
Handler calls `add_settings_error('acb_customers', 'acb_customers_scan', '...', 'error')`.

**Classification:** Expected controlled error at the scan layer. Not a security failure.
Not a product success.

**V5 PASS requires all of:**
1. Admin session active — GET `/wp-admin/admin.php` returns HTTP 200 (not redirect to login)
2. Nonce extracted from provision page HTML — non-empty string
3. POST returns HTTP 200 (not 302 to login = session expired or nonce invalid)
4. Response HTML contains `id="setting-error-acb_customers_scan"` — handler invoked
5. Response HTML contains "API key not available in plaintext" — expected controlled error
6. Response HTML does NOT contain "Cheatin" or "higher level of permission" — no auth failure

---

### V6 — Suggestion DB state (pre-condition for V7 triage)

**Source:** `wp_acb_suggestions`, `customer_id=4`, `status='suggested'`.

**Purpose:** Confirm at least one triageable suggestion exists before V7 runs.

**Verification method (primary):** WP-CLI DB query — count of `status='suggested'` rows.

**Supporting HTTP check:** GET provision page; verify triage form rows visible in HTML.

**Self-seeding rule:** If count=0, Codex re-runs `generate_suggestions_from_scan` (proven
by Slice 6 V3) before re-checking. Uses same payload shape as V3 fixture.

**V6 PASS requires:**
1. `SELECT COUNT(*) FROM wp_acb_suggestions WHERE customer_id=4 AND status='suggested' >= 1`
2. (Supporting) Provision page HTML contains at least one `approve_suggestion` or
   `dismiss_suggestion` form reference

---

### V7 — Admin HTTP: triage approve/dismiss

**Handler:** `includes/admin/class-acb-customers-page.php` — private `handle_post_actions()`,
lines 176–186. Same security path as V5 (same nonce action, same capability check).

**POST parameters (approve):**
| Field | Value |
|-------|-------|
| `acb_customers_action` | `approve_suggestion` |
| `acb_customers_nonce` | `<fresh nonce from provision page>` |
| `customer_id` | `4` |
| `suggestion_id` | `<N from DB query>` |

**POST parameters (dismiss):**
| Field | Value |
|-------|-------|
| `acb_customers_action` | `dismiss_suggestion` |
| `acb_customers_nonce` | `<nonce>` |
| `customer_id` | `4` |
| `suggestion_id` | `<M from DB query, M ≠ N>` |

**V7 PASS requires all of:**
1. Two suggestion IDs (N, M) retrieved from DB with `status='suggested'`
2. POST approve returns HTTP 200
3. Response HTML contains "Suggestion approved."
4. DB row N has `status='approved'` (verified via WP-CLI)
5. POST dismiss returns HTTP 200
6. Response HTML contains "Suggestion dismissed."
7. DB row M has `status='dismissed'` (verified via WP-CLI)
8. Collateral guard: rows not targeted retain prior status
   (`v7_collateral_mutations=0` via WP-CLI count query)

---

## File Touch List

| File | Action | Writer |
|------|--------|--------|
| `runs/2026-05-28__acbp-slice7-admin-http-session-validation/PLAN.md` | Write (this file) | Claude |
| `runs/2026-05-28__acbp-slice7-admin-http-session-validation/STAGE0_INTAKE.md` | Rewrite | Claude |
| `runs/2026-05-28__acbp-slice7-admin-http-session-validation/DISCOVERY.md` | Rewrite | Claude |
| `runs/2026-05-28__acbp-slice7-admin-http-session-validation/metrics.json` | Initialize | Claude |
| `runs/2026-05-28__acbp-slice7-admin-http-session-validation/QA_REPORT.md` | Scaffold | Claude |
| `runs/2026-05-28__acbp-slice7-admin-http-session-validation/NOTES.md` | Append | Claude |
| `runs/2026-05-28__acbp-slice7-admin-http-session-validation/RUN_STATE.json` | Update `allowed_edit_paths` | Claude |
| `.qa/fixtures/v5-run-scan-handler.php` | Create (Codex, after plan approval) | Codex |
| `.qa/fixtures/v6-suggestion-count.php` | Create (Codex, after plan approval) | Codex |
| `.qa/fixtures/v7-triage-handler.php` | Create (Codex, after plan approval) | Codex |

**Not touched:** `includes/`, `autonomous-content-bot.php`, `.env`, `wp-config.php`,
`runs/2026-05-27__acbp-slice6-runtime-fixtures/`, `vendor/`, `node_modules/`.

---

## Ordered Execution Steps

> All steps executed by **Codex** after plan approval and writer lock.
> Claude does not run shell commands.

### Step 1 — Codex readonly verification (stop if any fact is wrong)

Read these files. Verify the five facts listed. Do not write any file yet.

Files:
- `includes/admin/class-acb-customers-page.php` lines 28–187
- `includes/customers/class-acb-remote-connector.php` lines 33–50, 191–233
- `includes/customers/class-acb-pairing-manager.php` (grep: `get_api_key_secret`)
- `includes/customers/class-acb-customer-suggestions.php` lines 1–130

Facts to verify:
- **A.** `handle_post_actions()` is `private static`. The early-return at lines 59–61
  (nonce failure) is the only path that skips `add_settings_error('acb_customers', 'acb_customers_scan', ...)`.
- **B.** For customer id=4 (version=1.1.0, api_key_hash set, no plaintext key), `call_scan(4)`
  returns `WP_Error('acb_api_key_unavailable', 'API key not available in plaintext.')`.
- **C.** `wp_nonce_field('acb_customers_action', 'acb_customers_nonce')` renders an `<input>`
  with `name="acb_customers_nonce"` and `value="<token>"`.
- **D.** `ACB_Customer_Suggestions::update_status(int $id, string $status)` updates only
  the row matching `$id`.
- **E.** `add_settings_error()` for approve (line 179) and dismiss (line 185) use
  `type='success'`, `code='acb_customers_suggestion'`.

Output format: `VERIFIED: [fact letter]` or `DISCREPANCY: [fact letter] — [what was found]`.
Stop and append to NOTES.md if any discrepancy. Do not proceed to Step 2 until all verified.

### Step 2 — Verify containers + smoke
```bash
docker compose -f .qa/docker-compose.yml ps
./scripts/sf smoke
```
Expected: `acb_qa_db`, `acb_qa_wp` Up; smoke passes.

### Step 3 — Verify customer id=4 fixture state
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'global $wpdb; $r=$wpdb->get_row($wpdb->prepare("SELECT id,status,connector_version FROM {$wpdb->prefix}acb_customers WHERE id=%d",4),ARRAY_A); echo "id4_exists=".($r?"yes":"no")."\n"; if($r){echo "id4_status=".$r["status"]."\n"; echo "id4_version=".$r["connector_version"]."\n";}' \
  --allow-root
```
Expected: `id4_exists=yes`, `id4_status=active`, `id4_version=1.1.0`.
If `id4_exists=no`: re-run `.qa/fixtures/setup-customer-id4.php` before continuing.

### Step 4 — Establish admin HTTP session
```bash
# 4a. Ephemeral cookie jar — path logged; contents never logged or committed
COOKIE_JAR=$(mktemp /tmp/acb-qa-XXXXXXXXXX.txt)
echo "cookie_jar_path=${COOKIE_JAR}"

# 4b. Authenticate
#     Password source: ACB_QA_ADMIN_PASS env var (QA credential; see .qa/README-QA.md)
#     Do not echo the password.
LOGIN_CODE=$(curl -s \
  -c "$COOKIE_JAR" \
  --cookie "wordpress_test_cookie=WP+Cookie+check" \
  --data-urlencode "log=admin" \
  --data-urlencode "pwd=${ACB_QA_ADMIN_PASS}" \
  --data "wp-submit=Log+In&testcookie=1&redirect_to=%2Fwp-admin%2F" \
  -o /dev/null \
  -w "%{http_code}" \
  "http://localhost:${WP_PORT:-8088}/wp-login.php")
echo "login_http_code=${LOGIN_CODE}"
# Expected: 302 (WP redirects to /wp-admin/ on success)

# 4c. Verify session (follow redirect; check landing page is 200, not login page)
AUTH_CODE=$(curl -s -L \
  -b "$COOKIE_JAR" \
  -o /dev/null \
  -w "%{http_code}" \
  "http://localhost:${WP_PORT:-8088}/wp-admin/admin.php")
echo "auth_check_http_code=${AUTH_CODE}"
```
**Expected:** `auth_check_http_code=200`.

**BLOCKED path:** If `auth_check_http_code` ≠ 200, set `v5=BLOCKED`, `v6=BLOCKED`,
`v7=BLOCKED` in metrics.json; clean up cookie jar; set `stage=BLOCKED` in RUN_STATE.json;
stop execution. Do not attempt V5 or V7 without a confirmed session.

### Step 5 — V6 pre-condition: verify suggestions exist for customer 4
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'global $wpdb; echo "v6_pre_count=".(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}acb_suggestions WHERE customer_id=%d AND status=%s",4,"suggested"))."\n";' \
  --allow-root
```
If `v6_pre_count=0`: re-seed via V3-proven payload (same shape as `.qa/fixtures/v3-duplicate-guard-payload.json`):
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'ACB_Customer_Scans::generate_suggestions_from_scan(4,json_decode(file_get_contents("/var/www/html/wp-content/plugins/autonomous-content-bot/.qa/fixtures/v3-duplicate-guard-payload.json"),true),0);' \
  --allow-root
```
Re-check count after seeding. If still 0: append to NOTES.md and stop — V6/V7 cannot proceed.

### Step 6 — V5: run_scan admin HTTP POST
```bash
# 6a. Get nonce from provision page HTML
PROV_HTML=$(curl -s -b "$COOKIE_JAR" \
  "http://localhost:${WP_PORT:-8088}/wp-admin/admin.php?page=acb-customers&action=provision&id=4")
NONCE=$(echo "$PROV_HTML" | \
  grep -o 'name="acb_customers_nonce" value="[^"]*"' | \
  grep -o 'value="[^"]*"' | \
  sed 's/value="//;s/"//')
echo "v5_nonce_obtained=$( [ -n "$NONCE" ] && echo yes || echo no )"
# Expected: v5_nonce_obtained=yes

# 6b. POST run_scan
V5_RESP=$(curl -s -b "$COOKIE_JAR" \
  --data "acb_customers_action=run_scan&customer_id=4" \
  --data-urlencode "acb_customers_nonce=${NONCE}" \
  -w "\nHTTP_CODE:%{http_code}" \
  "http://localhost:${WP_PORT:-8088}/wp-admin/admin.php?page=acb-customers&action=provision&id=4")
V5_HTTP=$(echo "$V5_RESP" | grep -o 'HTTP_CODE:[0-9]*' | cut -d: -f2)
echo "v5_http_code=${V5_HTTP}"

# 6c. Extract signals
V5_DIV_COUNT=$(echo "$V5_RESP" | grep -c 'id="setting-error-acb_customers_scan"')
V5_MSG_COUNT=$(echo "$V5_RESP" | grep -c 'API key not available in plaintext')
V5_AUTH_FAIL=$(echo "$V5_RESP" | grep -ci 'Cheatin\|higher level of permission')
echo "v5_handler_reached=$( [ "$V5_DIV_COUNT" -gt 0 ] && echo yes || echo no )"
echo "v5_expected_error_found=$( [ "$V5_MSG_COUNT" -gt 0 ] && echo yes || echo no )"
echo "v5_auth_failure_in_response=$( [ "$V5_AUTH_FAIL" -gt 0 ] && echo yes || echo no )"

# 6d. Declare outcome
if [ "$V5_HTTP" = "200" ] \
    && [ "$V5_DIV_COUNT" -gt 0 ] \
    && [ "$V5_MSG_COUNT" -gt 0 ] \
    && [ "$V5_AUTH_FAIL" = "0" ]; then
  echo "v5=PASS"
  echo "# v5_classification: full admin HTTP/session validation PASS (expected controlled scan error at acb_api_key_unavailable)"
else
  echo "v5=FAIL"
fi
```

### Step 7 — V6: confirm suggestion count (DB + HTTP)
```bash
# 7a. DB count — primary pass signal
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'global $wpdb; $c=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}acb_suggestions WHERE customer_id=%d AND status=%s",4,"suggested")); echo "v6_suggestion_count=".$c."\n"; echo "v6=".($c>=1?"PASS":"FAIL")."\n";' \
  --allow-root

# 7b. HTTP provision page — supporting evidence only
V6_PROV=$(curl -s -b "$COOKIE_JAR" \
  "http://localhost:${WP_PORT:-8088}/wp-admin/admin.php?page=acb-customers&action=provision&id=4")
V6_ROWS=$(echo "$V6_PROV" | grep -c 'approve_suggestion\|dismiss_suggestion')
echo "v6_http_triage_rows_visible=${V6_ROWS}"
```
Expected: `v6_suggestion_count≥1`, `v6=PASS`, `v6_http_triage_rows_visible≥1`.

### Step 8 — V7: get suggestion IDs from DB
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'global $wpdb; $rows=$wpdb->get_results($wpdb->prepare("SELECT id FROM {$wpdb->prefix}acb_suggestions WHERE customer_id=%d AND status=%s ORDER BY id ASC LIMIT 3",4,"suggested"),ARRAY_A); foreach($rows as $i=>$r) echo "suggestion_id_".($i+1)."=".$r["id"]."\n";' \
  --allow-root
```
Capture `suggestion_id_1` as APPROVE_ID and `suggestion_id_2` as DISMISS_ID.
If fewer than 2 rows returned: re-seed one more suggestion via
`ACB_Customer_Suggestions::create()` before continuing.

### Step 9 — V7a: POST approve_suggestion (HTTP)
```bash
# Fetch fresh provision page for a live nonce tied to the current HTTP session
PROV_HTML2=$(curl -s -b "$COOKIE_JAR" \
  "http://localhost:${WP_PORT:-8088}/wp-admin/admin.php?page=acb-customers&action=provision&id=4")
NONCE2=$(echo "$PROV_HTML2" | \
  grep -o 'name="acb_customers_nonce" value="[^"]*"' | \
  grep -o 'value="[^"]*"' | \
  sed 's/value="//;s/"//')

V7A_RESP=$(curl -s -b "$COOKIE_JAR" \
  --data "acb_customers_action=approve_suggestion&customer_id=4&suggestion_id=${APPROVE_ID}" \
  --data-urlencode "acb_customers_nonce=${NONCE2}" \
  -w "\nHTTP_CODE:%{http_code}" \
  "http://localhost:${WP_PORT:-8088}/wp-admin/admin.php?page=acb-customers&action=provision&id=4")
V7A_HTTP=$(echo "$V7A_RESP" | grep -o 'HTTP_CODE:[0-9]*' | cut -d: -f2)
V7A_MSG=$(echo "$V7A_RESP" | grep -c 'Suggestion approved\.')
echo "v7_approve_http_code=${V7A_HTTP}"
echo "v7_approve_msg_found=$( [ "$V7A_MSG" -gt 0 ] && echo yes || echo no )"

# Verify DB
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval "global \$wpdb; echo 'v7_approve_db_status='.\$wpdb->get_var(\$wpdb->prepare('SELECT status FROM {\$wpdb->prefix}acb_suggestions WHERE id=%d',${APPROVE_ID})).\"\n\";" \
  --allow-root
# Expected: v7_approve_db_status=approved
```

### Step 10 — V7b: POST dismiss_suggestion (HTTP)
```bash
# Note: WP nonces are valid for 24 hours and reusable; NONCE2 is still valid
V7B_RESP=$(curl -s -b "$COOKIE_JAR" \
  --data "acb_customers_action=dismiss_suggestion&customer_id=4&suggestion_id=${DISMISS_ID}" \
  --data-urlencode "acb_customers_nonce=${NONCE2}" \
  -w "\nHTTP_CODE:%{http_code}" \
  "http://localhost:${WP_PORT:-8088}/wp-admin/admin.php?page=acb-customers&action=provision&id=4")
V7B_HTTP=$(echo "$V7B_RESP" | grep -o 'HTTP_CODE:[0-9]*' | cut -d: -f2)
V7B_MSG=$(echo "$V7B_RESP" | grep -c 'Suggestion dismissed\.')
echo "v7_dismiss_http_code=${V7B_HTTP}"
echo "v7_dismiss_msg_found=$( [ "$V7B_MSG" -gt 0 ] && echo yes || echo no )"

# Verify DB
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval "global \$wpdb; echo 'v7_dismiss_db_status='.\$wpdb->get_var(\$wpdb->prepare('SELECT status FROM {\$wpdb->prefix}acb_suggestions WHERE id=%d',${DISMISS_ID})).\"\n\";" \
  --allow-root
# Expected: v7_dismiss_db_status=dismissed
```

### Step 11 — V7 collateral mutation guard
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval "global \$wpdb; \$count=(int)\$wpdb->get_var(\$wpdb->prepare('SELECT COUNT(*) FROM {\$wpdb->prefix}acb_suggestions WHERE customer_id=%d AND id NOT IN (%d,%d) AND status IN (%s,%s)',4,${APPROVE_ID},${DISMISS_ID},'approved','dismissed')); echo 'v7_collateral_mutations='.\$count.\"\n\";" \
  --allow-root
# Expected: v7_collateral_mutations=0
# This checks: no row outside {APPROVE_ID, DISMISS_ID} was accidentally moved to
# approved or dismissed status by the two POSTs above.
```

### Step 12 — Declare V7 outcome
```bash
# Declare based on signals collected in Steps 9–11
if [ "$V7A_HTTP" = "200" ] \
    && [ "$V7A_MSG" -gt 0 ] \
    && [ "${V7_APPROVE_DB}" = "approved" ] \
    && [ "$V7B_HTTP" = "200" ] \
    && [ "$V7B_MSG" -gt 0 ] \
    && [ "${V7_DISMISS_DB}" = "dismissed" ] \
    && [ "${V7_COLLATERAL}" = "0" ]; then
  echo "v7=PASS"
  echo "# v7_classification: full admin HTTP/session validation PASS"
else
  echo "v7=FAIL"
fi
```

### Step 13 — Cleanup
```bash
rm -f "$COOKIE_JAR"
echo "cookie_jar_deleted=yes"
```
Always run even if prior steps failed. Trap on EXIT if running as a script.

### Step 14 — Supporting WP-CLI Reflection fixtures (secondary, optional)
If all HTTP checks pass (v5=PASS, v7=PASS), also write and run:
- `.qa/fixtures/v5-run-scan-handler.php`
- `.qa/fixtures/v6-suggestion-count.php`
- `.qa/fixtures/v7-triage-handler.php`

These provide handler-level evidence depth. Their results go under
"Supporting Evidence — WP-CLI Reflection" in QA_REPORT.md.
They do not change the primary HTTP-path classification.

### Step 15 — Write QA_REPORT.md (replace scaffold with evidence)
Record: all commands run, exact outputs, PASS/FAIL per signal, and the
Final Classification table per Section "Final Classification" of this plan.

### Step 16 — Write metrics.json
```json
{
  "run_id": "2026-05-28__acbp-slice7-admin-http-session-validation",
  "project_alias": "acbp",
  "created_at": "<ISO timestamp>",
  "v1": "PASS", "v2": "PASS", "v3": "PASS", "v4": "PASS",
  "v5": "<PASS|FAIL|BLOCKED>",
  "v6": "<PASS|FAIL|BLOCKED>",
  "v7": "<PASS|FAIL|BLOCKED>",
  "v8": "PASS",
  "validation_method": "admin-http-session",
  "full_http_session_validated": "<true|false>",
  "handler_fixture_validated": "<true|false>",
  "fixtures_created": []
}
```

### Step 17 — Update RUN_STATE.json (read first; preserve all existing fields)
- `stage`: `VERIFY` if all v5/v6/v7 PASS; `BLOCKED` if any FAIL or BLOCKED
- `plan_approved`: `true`
- `active_writer`: `null`
- `allowed_edit_paths`: list from File Touch List above

### Step 18 — Append to NOTES.md
Chronological entries: session outcome, fixture decisions, any deviations from plan.

---

## Verification Ladder

| Check | Pass condition | Fail / blocked action |
|-------|----------------|----------------------|
| Source facts verified | All 5 facts confirmed | Stop; append discrepancy to NOTES.md |
| Containers UP | `acb_qa_db`, `acb_qa_wp` Up | `docker compose up -d`, re-check |
| Customer id=4 | `id4_exists=yes`, `status=active` | Re-run `setup-customer-id4.php` |
| Session established | `auth_check_http_code=200` | **BLOCKED** — all V5/V7 blocked |
| V5 nonce obtained | `v5_nonce_obtained=yes` | Check plugin active; re-GET provision page |
| V5 handler reached | `setting-error-acb_customers_scan` in HTML | Check nonce; inspect raw HTML |
| V5 expected error | "API key not available" in HTML | Inspect `call_scan` call chain |
| V6 suggestion count | ≥ 1 row `status=suggested` | Re-seed via V3 fixture |
| V7 approve HTTP | HTTP 200 + message found | Re-fetch nonce; check session |
| V7 approve DB | `status=approved` | Inspect `update_status` logic |
| V7 dismiss HTTP | HTTP 200 + message found | Same as approve |
| V7 dismiss DB | `status=dismissed` | Same as approve |
| V7 no collateral | `v7_collateral_mutations=0` | Inspect DB query scope |

---

## Allowed Edit Paths

```
.qa/fixtures/v5-run-scan-handler.php
.qa/fixtures/v6-suggestion-count.php
.qa/fixtures/v7-triage-handler.php
runs/2026-05-28__acbp-slice7-admin-http-session-validation/
```

## Blocked Paths

```
includes/
autonomous-content-bot.php
.env   .env.*   wp-config.php
secrets/   production/   vendor/   node_modules/
*.pem   *.key
runs/2026-05-27__acbp-slice6-runtime-fixtures/
```

---

## Final Classification

Required in QA_REPORT.md:

| Outcome | Meaning |
|---------|---------|
| v5=PASS, v6=PASS, v7=PASS via HTTP path (Steps 6–12) | **Full admin HTTP/session validation PASS** |
| v5=PASS, v6=PASS, v7=PASS via WP-CLI Reflection only | **Handler fixture validation PASS only** — not full HTTP/session |
| v5=BLOCKED, v6=BLOCKED, v7=BLOCKED | **Session not established** — auth could not be set up safely |
| Mixed results | List each check with its method and outcome individually |

---

## Risks / Rollback

| Risk | Likelihood | Mitigation |
|------|-----------|------------|
| `ACB_QA_ADMIN_PASS` env var not set | Medium | Codex must document requirement; operator sets from README-QA.md before running |
| Session not established (containers down, wrong port) | Low | Step 2 catches container state; Step 4c catches session before any POST |
| Nonce extraction fails (grep pattern mismatch) | Low | Inspect raw HTML with `echo "$PROV_HTML" | grep nonce`; verify `wp_nonce_field` output |
| V5 POST returns 302 (nonce invalid or session expired) | Low | Re-fetch provision page for fresh nonce; check `$COOKIE_JAR` has logged-in cookie |
| V5 scan succeeds unexpectedly (connector reachable) | Very low | Update PASS to accept success message too; record actual message |
| V6 DB empty after volume reset | Medium | Step 5 detects; re-seeding using existing V3 fixture |
| V7 fewer than 2 suggested rows | Medium | Step 8 detects; Codex creates rows inline |
| Collateral mutation from prior V7 run | Medium | Step 8 selects only `status='suggested'` rows |
| Cookie jar not cleaned up on failure | Low | Step 13 cleanup always runs; add EXIT trap |

**Rollback:** HTTP path leaves no filesystem artifacts. Cookie jar deleted in Step 13.
WP-CLI fixtures are new files under `.qa/fixtures/`. Run artifacts are a new run folder.
No source file is modified.

---

## Codex Readonly Prompt

```
Read the following files. Do not edit anything.
Verify these five facts and report each as VERIFIED or DISCREPANCY:

Files:
  includes/admin/class-acb-customers-page.php       lines 28-187
  includes/customers/class-acb-remote-connector.php lines 33-50, 191-233
  includes/customers/class-acb-pairing-manager.php  (grep get_api_key_secret)
  includes/customers/class-acb-customer-suggestions.php lines 1-130

Facts:
  A. handle_post_actions() is private static. Lines 59-61 are the only early-return
     that does not call add_settings_error('acb_customers','acb_customers_scan',...).
  B. call_scan(4) with connector_version=1.1.0 and api_key_hash set but no plaintext key
     returns WP_Error('acb_api_key_unavailable','API key not available in plaintext.').
  C. wp_nonce_field('acb_customers_action','acb_customers_nonce') renders an input with
     name="acb_customers_nonce" and value="<token>".
  D. ACB_Customer_Suggestions::update_status(int $id, string $status) updates only the
     row matching $id.
  E. add_settings_error() for approve (line ~179) and dismiss (line ~185) use
     type='success' and code='acb_customers_suggestion'.

Report format: "VERIFIED: A" or "DISCREPANCY: B — [what was found]".
If any discrepancy: append to NOTES.md and stop. Do not proceed to build.
```

---

## Codex Build Prompt

```
Read PLAN.md in runs/2026-05-28__acbp-slice7-admin-http-session-validation/.
This is the approved Slice 7 plan. Execute all steps in order.

PREREQUISITES before running:
  Export ACB_QA_ADMIN_PASS (QA-only credential; see .qa/README-QA.md).
  Do not print ACB_QA_ADMIN_PASS. Do not log cookie values. Do not log the nonce value.

ALLOWED EDIT PATHS:
  .qa/fixtures/v5-run-scan-handler.php   (create)
  .qa/fixtures/v6-suggestion-count.php   (create)
  .qa/fixtures/v7-triage-handler.php     (create)
  runs/2026-05-28__acbp-slice7-admin-http-session-validation/  (all files)

BLOCKED:
  includes/  autonomous-content-bot.php  .env  wp-config.php
  secrets/   vendor/  node_modules/  *.pem  *.key
  runs/2026-05-27__acbp-slice6-runtime-fixtures/

EXECUTION ORDER:
  Step 1:  Readonly source verification (5 facts); stop if any DISCREPANCY
  Step 2:  docker compose ps + ./scripts/sf smoke
  Step 3:  Confirm customer id=4 state
  Step 4:  Establish admin HTTP session; BLOCKED path if auth_check_http_code != 200
  Step 5:  V6 pre-condition suggestion count; re-seed if 0
  Step 6:  V5 — POST run_scan via HTTP; collect all signals
  Step 7:  V6 — DB count + HTTP provision page check
  Step 8:  V7 — get suggestion IDs from DB
  Step 9:  V7a — POST approve_suggestion via HTTP; verify response + DB
  Step 10: V7b — POST dismiss_suggestion via HTTP; verify response + DB
  Step 11: V7 collateral mutation guard
  Step 12: Declare V7 outcome
  Step 13: Cleanup cookie jar
  Step 14: Supporting WP-CLI Reflection fixtures (optional, if HTTP pass)
  Step 15: Write QA_REPORT.md with Full Classification section
  Step 16: Write metrics.json
  Step 17: Update RUN_STATE.json (read first; preserve fields; stage=VERIFY or BLOCKED)
  Step 18: Append NOTES.md

V5 PASS: HTTP 200 + setting-error-acb_customers_scan in HTML + API key message + no auth failure
V6 PASS: suggestion count >= 1
V7 PASS: approve HTTP 200 + message + DB approved + dismiss HTTP 200 + message + DB dismissed + no collateral

QA_REPORT.md must contain a Final Classification section per PLAN.md.
Never print ACB_QA_ADMIN_PASS, cookie jar contents, or nonce value in any artifact.
No source PHP files modified. No commits. No pushes.
```

---

## Approval Checkpoint

- Plan approved: **no**
- Active writer: **unset**

Codex executes only after:
1. Human reviews this PLAN.md
2. `sf approve-plan latest` is run
3. `sf lock-writer codex latest` is active

# SLICE4_CLOSEOUT_VERIFICATION_PLAN

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date authored:** 2026-05-18
**Author:** Claude (Stage B planning)
**Status:** READY FOR CODEX EXECUTION

---

## Mission Brief

Close the live evidence gap for Slice 4. The connector `edit_url` fix is already in local code and the connector plugin was manually uploaded to `asi2000s.com` at version `1.1.0`. All live checks failed because the QA customer on `po-m.site` is disconnected (no `api_key_hash`), blocking `/status` and publish. This plan restores pairing and reruns only the blocked live checks. No code change is expected; if evidence contradicts this, stop and report before proceeding.

**Scope boundary:** Slice 4 only. Do not touch Slices 1–3. Do not bundle the quota SQL warning. Do not start Slice 5.

---

## Confirmed Baseline (do not re-derive)

| Item | State | Evidence |
|---|---|---|
| Local connector fix | PASS — `admin_url()` at `acb-site-connector/includes/class-connector-publisher.php:56` | Grep confirmed |
| Connector version | `1.1.0` header + constant in `acb-site-connector/acb-site-connector.php` | `slice4-version-check.txt` |
| Live connector version | `1.1.0` acknowledged via wp-admin upload on `asi2000s.com` | `slice4-live-version-check.txt` |
| Pairing state on parent | `api_key_hash` absent for QA customer → `/status` and publish both return `Customer not paired` | `slice4-live-status-check.txt` |
| DB readback | `connector_edit_url` null (latest suggestion ID 3) | `slice4-live-db-readback.txt` |
| `MIN_CONNECTOR_VERSION` | `1.0.0` at `includes/customers/class-acb-remote-connector.php:18` — D3 deferred; NOT bumped in this scope | `slice4-live-postcheck.txt` |
| Leak check | PASS — no literal tokens in connector tree | `slice4-live-leak-check.txt` |

---

## Step 0 — Pre-flight Artifact Check

**Goal:** Confirm the run directory and key artifacts are intact before touching any live system.

```bash
# Confirm run directory and key prior logs
ls runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-*.txt

# Confirm local fix is still in place (must match baseline)
grep -n "edit_url\|admin_url\|get_edit_post_link" \
  acb-site-connector/includes/class-connector-publisher.php

# Confirm connector version header
grep -n "Version:\|ACB_CONNECTOR_VERSION\|1\.1\.0" \
  acb-site-connector/acb-site-connector.php | head -10

# Confirm MIN_CONNECTOR_VERSION is still 1.0.0 (D3 deferred)
grep -n "MIN_CONNECTOR_VERSION" \
  includes/customers/class-acb-remote-connector.php
```

**Expected outcomes:**
- `edit_url` uses `admin_url()` — NOT `get_edit_post_link()`
- Connector version = `1.1.0`
- `MIN_CONNECTOR_VERSION` = `'1.0.0'`

**Log file to write:** `logs/slice4-closeout-precheck.txt`

**Stop condition:** If local fix is absent or regressed, do not proceed. Report the discrepancy.

---

## Step 1 — Restore Pairing: Parent Side (`po-m.site`)

**Goal:** Generate a new pairing token for the QA customer (ID 3, site `asi2000s.com`) on the parent.

### Option A — wp-admin (preferred)

1. Log in to `https://po-m.site/wp-admin/admin.php?page=acb-customers`
2. Locate customer ID 3 (`asi2000s.com` / `asi200s`)
3. Use the "Generate Pairing Token" action
4. Record the token (do not paste into any log file; store in an environment variable or pass directly to Step 2)

### Option B — wp-cli (SSH to po-m.site)

```bash
ssh root@po-m.site

# Inspect current customer state
wp --path=/var/www/html --allow-root eval '
  global $wpdb;
  $row = $wpdb->get_row("SELECT id, site_url, status, api_key_hash, connector_version FROM {$wpdb->prefix}acb_customers WHERE id = 3");
  print_r($row);
' 2>&1

# Generate pairing token via ACB_Pairing_Manager
wp --path=/var/www/html --allow-root eval '
  $mgr = new ACB_Pairing_Manager();
  $token = $mgr->generate_pairing_token(3);
  echo "PAIRING_TOKEN=" . ($token ?: "ERROR") . "\n";
' 2>&1
```

**Log file to write:** `logs/slice4-closeout-pairing-token.txt`
- Record: customer ID, site_url, token generation result (token value redacted — write `PAIRING_TOKEN=<redacted>`)
- Do NOT write the raw token string to the log file

---

## Step 2 — Restore Pairing: Connector Side (`asi2000s.com`)

**Goal:** Use the token from Step 1 to re-pair the connector.

### Option A — wp-admin (preferred)

1. Log in to `https://www.asi2000s.com/wp-admin/`
2. Navigate to the ACB Connector settings page
3. Enter `https://po-m.site` as the parent URL and the pairing token from Step 1
4. Submit and confirm "Successfully connected" (or equivalent success message)

### Option B — direct REST call (if wp-admin unavailable)

```bash
# The connector's pairing flow POSTs to the parent's /pair endpoint
# This simulates what the connector settings page does

PARENT_URL="https://po-m.site"
PAIRING_TOKEN="<token-from-step-1>"
CONNECTOR_SITE="https://www.asi2000s.com"

curl -sS -X POST "${PARENT_URL}/wp-json/acb/v1/pair" \
  -H "Content-Type: application/json" \
  -d "{
    \"pairing_token\": \"${PAIRING_TOKEN}\",
    \"site_url\": \"${CONNECTOR_SITE}\",
    \"connector_version\": \"1.1.0\"
  }" 2>&1
```

**Expected response:** `{"customer_id": 3, "api_key": "<key>"}` — the connector settings page stores this; do NOT log the raw `api_key` value.

**Log file to write:** `logs/slice4-closeout-pairing-restore.txt`
- Record: HTTP status code, whether `customer_id` is present in response, timestamp
- Redact `api_key` from log

---

## Step 3 — Verify Connector Runtime Version

**Goal:** Confirm the live connector on `asi2000s.com` reports version `1.1.0` via `/status`.

```bash
# Retrieve bearer token from parent DB for customer 3
ssh root@po-m.site
wp --path=/var/www/html --allow-root eval '
  global $wpdb;
  $row = $wpdb->get_row(
    "SELECT meta_value FROM {$wpdb->prefix}acb_customers_meta
     WHERE customer_id = 3 AND meta_key = \"api_key_secret\""
  );
  // api_key_secret is the encrypted form; decrypt via ACB_Pairing_Manager if available
  // Alternatively, use the api_key returned during pairing in Step 2
  echo "ENCRYPTED_SECRET=" . ($row ? $row->meta_value : "null") . "\n";
' 2>&1

# If the api_key from Step 2 is available in memory, use it directly:
BEARER_TOKEN="<api-key-from-step-2>"
CONNECTOR_BASE="https://www.asi2000s.com/wp-json/acb-connector/v1"

curl -sS -X GET "${CONNECTOR_BASE}/status" \
  -H "Authorization: Bearer ${BEARER_TOKEN}" 2>&1
```

**Expected response:**
```json
{
  "paired": true,
  "customer_id": 3,
  "connector_version": "1.1.0",
  "last_scan_at": null,
  "last_article_at": null
}
```

**Pass criteria:** `paired: true` AND `connector_version: "1.1.0"`

**Log file to write:** `logs/slice4-closeout-status-check.txt`
- Record: full response body (token redacted from curl command; response body contains no secrets)

---

## Step 4 — Parent-to-Connector Publish (E2E)

**Goal:** Trigger a publish from the parent for customer 3 and capture the full connector response.

```bash
ssh root@po-m.site

wp --path=/var/www/html --allow-root eval '
  // Trigger publish for customer ID 3, suggestion ID 3 (latest with null connector fields)
  // Use ACB_Remote_Connector::call_publish() directly with a test payload
  $connector = new ACB_Remote_Connector(3);
  $result = $connector->call_publish([
    "title"   => "Slice4 edit_url closeout test",
    "content" => "Verification content for Slice 4 closeout. Not a real article.",
    "excerpt" => "Slice 4 closeout test",
  ]);
  echo "RESULT=" . json_encode($result) . "\n";
' 2>&1
```

**Pass criteria:**
- HTTP 200 from connector
- Response JSON contains `post_id` (non-zero integer)
- Response JSON contains `edit_url` (non-null string, must begin with `https://www.asi2000s.com/wp-admin/post.php?post=`)

**Log file to write:** `logs/slice4-closeout-e2e-publish.txt`
- Record: full response. Note the exact `edit_url` value.

**Stop condition:** If `edit_url` is null or absent, stop. The connector fix may not be active on the live server. Inspect the live file at `/wp-content/plugins/acb-site-connector/includes/class-connector-publisher.php:56` via SSH and report.

---

## Step 5 — Parent DB Readback

**Goal:** Confirm `connector_edit_url` persisted in the parent's `acb_customer_suggestions` table and matches the connector response from Step 4.

```bash
ssh root@po-m.site

wp --path=/var/www/html --allow-root eval '
  // Read the suggestion written during the publish in Step 4
  // If the orchestrator was used, the latest suggestion for customer 3 should have been updated.
  // If call_publish was called directly, update suggestion 3 manually via update_connector_result().
  global $wpdb;
  $row = $wpdb->get_row(
    "SELECT id, connector_post_id, connector_edit_url, connector_published_at
     FROM {$wpdb->prefix}acb_customer_suggestions
     WHERE customer_id = 3
     ORDER BY id DESC
     LIMIT 1"
  );
  print_r($row);
' 2>&1
```

**Pass criteria:**
- `connector_edit_url` is not null
- `connector_edit_url` matches the `edit_url` from Step 4 response exactly
- `connector_post_id` matches `post_id` from Step 4 response
- `connector_published_at` is not null

**Log file to write:** `logs/slice4-closeout-db-readback.txt`
- Record: full `print_r` output. Note values for comparison.

### Note on suggestion_id update path

If `call_publish()` was called directly (not via orchestrator), the suggestion record may not have been updated automatically. In that case, run:

```bash
wp --path=/var/www/html --allow-root eval '
  $suggestions = new ACB_Customer_Suggestions();
  $suggestions->update_connector_result(
    3,                    // suggestion_id
    <post_id_from_step4>,
    "<edit_url_from_step4>",
    "<created_at_from_step4>"
  );
  echo "UPDATE_DONE\n";
' 2>&1
```

Then rerun the DB readback query above.

---

## Step 6 — Deployment Path Proof

**Goal:** Confirm canonical plugin path and no nested active folder on `asi2000s.com`.

```bash
ssh root@asi2000s.com

# Confirm plugin is active and at correct path
wp --path=/var/www/html --allow-root plugin list 2>&1 | grep -i acb

# Confirm no nested active folder
ls /var/www/html/wp-content/plugins/acb-site-connector/ | head -20

# Confirm version in live file header
grep -m1 "Version:" \
  /var/www/html/wp-content/plugins/acb-site-connector/acb-site-connector.php

# Confirm edit_url fix is live (must show admin_url, NOT get_edit_post_link)
grep -n "edit_url\|admin_url\|get_edit_post_link" \
  /var/www/html/wp-content/plugins/acb-site-connector/includes/class-connector-publisher.php
```

**Pass criteria:**
- Plugin active, slug `acb-site-connector`, version `1.1.0`
- `edit_url` uses `admin_url()` in live file
- No nested `acb-site-connector/acb-site-connector/` directory

**Log file to write:** `logs/slice4-closeout-deployment-proof.txt`

---

## Step 7 — Leak Check

```bash
rg -n "TEST_TOKEN\|legacytoken123\|Bearer [a-zA-Z0-9]" \
  runs/2026-04-09__acb-parent-connector-split/ 2>&1 | grep -v ".txt:.*TEST_TOKEN"
```

**Pass criteria:** No literal tokens. Placeholder `TEST_TOKEN` in prior log files is acceptable.

**Log file to write:** `logs/slice4-closeout-leak-check.txt`

---

## Verification Ladder Summary

Execute in order. Each step must PASS before proceeding to the next.

| Step | Check | Pass Criteria | Log File |
|---|---|---|---|
| 0 | Pre-flight artifact check | Local fix confirmed; artifacts intact | `slice4-closeout-precheck.txt` |
| 1 | Pairing token generated (parent) | Token returned without error | `slice4-closeout-pairing-token.txt` |
| 2 | Pairing restored (connector) | HTTP 200; `customer_id` in response | `slice4-closeout-pairing-restore.txt` |
| 3 | `/status` runtime version | `paired: true`; `connector_version: "1.1.0"` | `slice4-closeout-status-check.txt` |
| 4 | E2E publish | HTTP 200; `edit_url` non-null, correct domain | `slice4-closeout-e2e-publish.txt` |
| 5 | Parent DB readback | `connector_edit_url` persisted and matches Step 4 | `slice4-closeout-db-readback.txt` |
| 6 | Deployment path proof | Plugin active at `1.1.0`; live file uses `admin_url()` | `slice4-closeout-deployment-proof.txt` |
| 7 | Leak check | No literal tokens | `slice4-closeout-leak-check.txt` |

---

## Artifact Updates Required After All Steps PASS

### `QA_REPORT.md`

Append a new `## Slice 4 — Closeout Re-Verification (DATE)` section with:
- One row per check from the ladder above
- Verdict: **PASS** (all 8 checks green) or **PARTIAL** (with specific blockers named)

### `NOTES.md`

Append `## Slice 4 — Closeout (DATE)` with:
- Pairing restoration method used (Option A or B)
- Confirm `edit_url` value observed
- Confirm DB match
- Any deviations from this plan

### `metrics.json`

Update `slice_4` block:
```json
"slice_4": {
  "status": "pass",
  "verified_date": "<DATE>",
  "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs",
  "connector_version_live": "1.1.0",
  "edit_url_non_null": true,
  "db_persisted": true,
  "db_matches_response": true
}
```

### `SLICE4_IMPLEMENTATION_REPORT.md`

Append `## Live Closeout Verification (DATE)` with:
- Summary of Steps 0–7 results
- Log file list for closeout logs

### `SLICE4_FINAL_VERDICT.md`

Replace current **PARTIAL** verdict with **PASS** when DoD is met. Update:
- Evidence table with closeout log references
- Remove blockers section (or mark resolved)
- Confirm residual non-blocking items (quota SQL warning — non-scope)

### `SLICE5_READINESS.md`

When `SLICE4_FINAL_VERDICT.md` is PASS, update to:
```
Status: READY
Reason: Slice 4 PASS — live connector version 1.1.0 confirmed; edit_url non-null; DB persisted and matched.
Next action: Begin Slice 5 planning.
```

---

## Definition of Done

Slice 4 moves from PARTIAL → PASS only when ALL of the following are true:

- [ ] Live connector runtime version confirmed as `1.1.0` via `/status`
- [ ] Publish response includes non-null `edit_url` with correct domain (`asi2000s.com`)
- [ ] Parent DB readback shows `connector_edit_url` persisted (not null)
- [ ] Persisted `connector_edit_url` matches connector publish response exactly
- [ ] Deployment path proof: plugin active at canonical path, live file uses `admin_url()`
- [ ] All updated run artifacts contain the evidence (log file references present)

---

## Risks and Constraints

| Risk | Mitigation |
|---|---|
| SSH to `asi2000s.com` unavailable again | Use wp-admin file manager or hosting panel file editor to verify live publisher file; use `/status` response as primary version proof |
| Pairing token API unavailable on parent | Use wp-cli Option B to call `ACB_Pairing_Manager::generate_pairing_token(3)` directly |
| Connector `/status` still returns `Customer not paired` after pairing | Inspect `acb_connector_credentials` option on connector via wp-cli; confirm `api_key_hash` was written after pairing |
| `edit_url` still null after pairing restored | The live connector file was not updated; must verify line 56 of `class-connector-publisher.php` on `asi2000s.com` and re-upload if needed |
| DB match fails | Confirm `update_connector_result()` was called after publish; if not, call it manually per Step 5 note |

---

## Out of Scope (do not act on)

- Quota SQL warning from `ACB_Quota_Manager::get_usage()`
- `MIN_CONNECTOR_VERSION` bump (D3 — deferred; not part of Slice 4 DoD)
- Any Slice 5 work
- Any Slices 1–3 re-verification

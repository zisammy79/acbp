# REMOTE RE-VERIFICATION PLAN — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Pre-condition:** `REMOTE_INSTALL_CHECKLIST.md` Phases 1–3 complete.
Both plugins installed, activated, and paired.

---

## Step 0 — Confirm Readiness Gate

Before running any verification, confirm:

```bash
# Connector responds to unauthenticated call with 401 (not 404)
curl -s -o /dev/null -w "%{http_code}" \
  https://asi2000s.com/wp-json/acb-connector/v1/status
echo ""
```
Expected: `401`. If `404`: stop — connector not active. Return to install checklist.

```bash
# Parent REST API is up
curl -s -o /dev/null -w "%{http_code}" https://po-m.site/wp-json/
echo ""
```
Expected: `200`.

---

## Step 1 — Connector /status Endpoint — Live Auth Tests

**The bearer token for these tests must come from the pairing exchange.**
Do NOT use synthetic tokens from local QA.

Retrieve via SSH on parent (redacted):
```bash
ssh <user>@po-m.site "wp eval \
  'echo ACB_Pairing_Manager::get_api_key_secret(<CUSTOMER_ID>);' \
  --path=<wp_path> 2>/dev/null"
```
Save the token temporarily in shell variable. Do NOT write plaintext to log files.
```bash
TOKEN="<retrieved_token>"
```

### Test 1.1 — Valid token (expect 200)
```bash
curl -s -X GET \
  https://asi2000s.com/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer ${TOKEN}" \
  | python3 -m json.tool \
  | tee runs/2026-04-09__acb-parent-connector-split/logs/remote-status-valid.txt
```

**Pass criteria:**
- HTTP 200
- Response contains all 5 fields: `paired`, `customer_id`, `connector_version`, `last_scan_at`, `last_article_at`
- `paired` = `true`
- `connector_version` = `"1.0.0"`
- `customer_id` matches the customer ID created on the parent

**Expected response shape:**
```json
{
  "paired": true,
  "customer_id": <int>,
  "connector_version": "1.0.0",
  "last_scan_at": null,
  "last_article_at": null
}
```

### Test 1.2 — Invalid token (expect 401)
```bash
curl -s -X GET \
  https://asi2000s.com/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer wrong-token-12345" \
  | python3 -m json.tool \
  | tee runs/2026-04-09__acb-parent-connector-split/logs/remote-status-invalid.txt
```

**Pass criteria:**
- HTTP 401
- `code` = `acb_unauthorized`

### Test 1.3 — No auth header (expect 401)
```bash
curl -s -X GET \
  https://asi2000s.com/wp-json/acb-connector/v1/status \
  | python3 -m json.tool \
  | tee runs/2026-04-09__acb-parent-connector-split/logs/remote-status-noauth.txt
```

**Pass criteria:** HTTP 401, `code` = `acb_unauthorized`

---

## Step 2 — Version / Protocol Compatibility Check

```bash
# 2.1 Confirm connector version in /status response matches PROTOCOL.md minimum
curl -s -X GET \
  https://asi2000s.com/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer ${TOKEN}" \
  | python3 -c "import sys,json; d=json.load(sys.stdin); \
    v=d.get('connector_version',''); \
    print('PASS' if v >= '1.0.0' else 'FAIL: version '+v)"
```
Expected: `PASS`

```bash
# 2.2 Confirm MIN_CONNECTOR_VERSION constant is deployed on parent
ssh <user>@po-m.site "grep 'MIN_CONNECTOR_VERSION' \
  <wp_path>/wp-content/plugins/autonomous-content-bot/includes/customers/class-acb-remote-connector.php"
```
Expected: `const MIN_CONNECTOR_VERSION = '1.0.0';`

---

## Step 3 — Parent-Side call_status() End-to-End

```bash
# 3.1 Call call_status() from parent via wp eval
ssh <user>@po-m.site "wp eval \
  'var_dump(ACB_Remote_Connector::call_status(<CUSTOMER_ID>));' \
  --path=<wp_path>"
```

**Pass criteria:**
- Returns an array (not a WP_Error)
- `paired` key is true
- `connector_version` is `1.0.0`

**Fail criteria:**
- Returns WP_Error with code `acb_status_failed` or `acb_customer_invalid`
- If `acb_customer_invalid`: customer record on parent is incomplete (check site_url + api_key_hash)
- If `acb_status_failed`: the HTTP call from parent to connector failed (network/SSL issue between po-m.site and asi2000s.com)

Save output to: `runs/2026-04-09__acb-parent-connector-split/logs/remote-call-status-result.txt`
(redact any API key values if they appear)

---

## Step 4 — Parent Admin UI — Check Connection

**Requires browser access to po-m.site wp-admin.**

### 4.1 — Navigate to provision page
```
https://po-m.site/wp-admin/admin.php?page=acb-customers&action=provision&id=<CUSTOMER_ID>
```

### 4.2 — Confirm "Check Connection" button is visible
- "Generate Pairing Token" button: present
- "Rotate API Key" button: present
- "Check Connection" button: **must be present** (customer has site_url = https://asi2000s.com)

### 4.3 — Click "Check Connection"
Expected outcome: green admin notice:
```
Connector is live. Version: 1.0.0. Last scan: never.
```

### 4.4 — If red notice appears
Possible messages and causes:

| Message | Cause | Fix |
|---|---|---|
| "Customer not paired." | Customer `api_key_hash` empty on parent | Re-do pairing (step 3.2 of install checklist) |
| "Customer account is suspended." | Customer status is `suspended` | Update status to `active` in parent admin |
| "API key not available in plaintext." | `acb_customer_api_keys` option not set | Re-do pairing; key is stored during `exchange_token` |
| "Status check failed." | Connector returned non-200 | Check connector is active on asi2000s.com |
| Connection refused / timeout | Network: po-m.site cannot reach asi2000s.com | Check server firewall / outbound HTTP |

### 4.5 — Record UI result
Note the notice type and message text.
Save to: `runs/2026-04-09__acb-parent-connector-split/logs/remote-admin-ui-check.txt`

---

## Step 5 — PROTOCOL.md Deployed on Parent (verify)

```bash
ssh <user>@po-m.site "ls -la <wp_path>/wp-content/plugins/autonomous-content-bot/PROTOCOL.md && \
  grep 'acb-connector/v1/status' <wp_path>/wp-content/plugins/autonomous-content-bot/PROTOCOL.md | head -3"
```
Expected: file exists, grep finds the `/status` route.

---

## Pass / Fail Criteria — Final Slice 1 Verdict

| Check | Required for PASS |
|---|---|
| Test 1.1: `/status` 200 with all 5 fields | YES |
| Test 1.2: `/status` 401 on bad token | YES |
| Test 1.3: `/status` 401 on no auth | YES |
| Step 2.1: version_compare passes | YES |
| Step 3.1: call_status() returns array | YES |
| Step 4: "Check Connection" button present | YES |
| Step 4: "Check Connection" returns green notice | YES (if red: PARTIAL) |
| Step 5: PROTOCOL.md present | YES |

**PASS:** All checks above are YES.
**PARTIAL:** Steps 1–3 pass, Step 4 UI check fails with a non-fatal auth mismatch (same-host limitation or transient error).
**FAIL:** Any of tests 1.1–1.3 return wrong HTTP codes, or `call_status()` returns WP_Error on a properly paired customer.

---

## Evidence / Log Requirements

| Log file | Required | Contents |
|---|---|---|
| `logs/remote-status-valid.txt` | YES | Full JSON of valid-token /status response |
| `logs/remote-status-invalid.txt` | YES | 401 response on bad token |
| `logs/remote-status-noauth.txt` | YES | 401 response on no auth |
| `logs/remote-call-status-result.txt` | YES | Output of wp eval call_status (redacted) |
| `logs/remote-admin-ui-check.txt` | YES | UI check result |
| `logs/remote-version-audit-<date>.txt` | YES | Completed REMOTE_VERSION_AUDIT_TEMPLATE |

---

## After Verification — Update Artifacts

Append to `QA_REPORT.md`:
```
## Slice 1 — Remote Live Verification — <date>

| Check | Result | Notes |
|---|---|---|
| /status 200 (valid token) | PASS/FAIL | |
| /status 401 (bad token) | PASS/FAIL | |
| /status 401 (no auth) | PASS/FAIL | |
| Version compat | PASS/FAIL | |
| call_status() end-to-end | PASS/FAIL | |
| Admin Check Connection UI | PASS/PARTIAL/FAIL | |
| PROTOCOL.md deployed | PASS/FAIL | |

**Remote Slice 1 verdict: PASS / PARTIAL / FAIL**
```

Update `metrics.json`:
```json
"slice_1": {
  "status": "pass",
  "environment": "remote (po-m.site + asi2000s.com)",
  "verified_date": "<date>",
  "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs"
}
```

Update `mailbox/claude/STATUS.md` with final verdict.

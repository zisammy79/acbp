# STAGE C VERIFICATION — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-09

All commands assume working directory is repo root: `/home/media/Downloads/acbp2-v14-cli`

---

## Pre-Flight: Baseline Smoke (run before any edits)

```bash
bash scripts/sf smoke
```

Expected output:
```
Checking core plugin syntax...
No syntax errors detected in autonomous-content-bot.php
Checking includes/ syntax...
All includes OK
Checking acb-site-connector/ syntax...
All connector files OK
```

Record result in QA_REPORT.md as "Slice 1 pre-flight baseline."

---

## Step 1 — PROTOCOL.md

### Existence check
```bash
ls -la PROTOCOL.md
```
Expected: file exists, non-zero size.

### Content checks (grep)
```bash
grep -c "acb-connector/v1/status" PROTOCOL.md
grep -c "ACB_CONNECTOR_MIN_VERSION\|MIN_CONNECTOR_VERSION\|1\.0\.0" PROTOCOL.md
grep -c "Authorization: Bearer" PROTOCOL.md
grep -c "connector_version" PROTOCOL.md
```
Expected: each returns 1 or more (not 0).

### No secrets check
```bash
grep -iE "api_key|bearer [a-f0-9]{10,}|password|secret" PROTOCOL.md
```
Expected: no matches (or only the word "Bearer" in the auth header example with placeholder, not a real key).

---

## Step 2 — Connector `/status` endpoint

### Syntax check
```bash
php -l acb-site-connector/includes/class-connector-rest.php
```
Expected: `No syntax errors detected in acb-site-connector/includes/class-connector-rest.php`

### Route registration check (grep)
```bash
grep -n "acb-connector/v1.*status\|handle_status" acb-site-connector/includes/class-connector-rest.php
```
Expected: both `acb-connector/v1.*status` and `handle_status` appear.

### Method field check
```bash
grep -A 5 "acb-connector/v1.*status" acb-site-connector/includes/class-connector-rest.php
```
Expected: `'methods' => 'GET'` in output.

### Response field check
```bash
grep -n "connector_version\|last_scan_at\|last_article_at\|customer_id\|paired" acb-site-connector/includes/class-connector-rest.php
```
Expected: all 5 fields appear in `handle_status()`.

### Live endpoint test (requires running Docker stack on port 8088)

**Prerequisite:** connector plugin must be active and paired on the test WP instance.
If not paired, expect 401 — that is correct behavior.

```bash
# Replace <BEARER_TOKEN> with the actual API key from the test pair
curl -s -X GET \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer <BEARER_TOKEN>" \
  | python3 -m json.tool
```

Expected 200 response shape:
```json
{
  "paired": true,
  "customer_id": <int>,
  "connector_version": "1.0.0",
  "last_scan_at": "<ISO8601 or null>",
  "last_article_at": "<ISO8601 or null>"
}
```

**Without a valid token (auth test):**
```bash
curl -s -X GET \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer invalidtoken" \
  | python3 -m json.tool
```
Expected: 401 with `{"code":"acb_unauthorized",...}`

**Without Authorization header:**
```bash
curl -s -X GET http://localhost:8088/wp-json/acb-connector/v1/status | python3 -m json.tool
```
Expected: 401 with `{"code":"acb_unauthorized",...}`

---

## Step 3 — Parent remote connector additions

### Syntax check
```bash
php -l includes/customers/class-acb-remote-connector.php
```
Expected: `No syntax errors detected`

### Constant check
```bash
grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php
```
Expected: `const MIN_CONNECTOR_VERSION = '1.0.0';` appears.

### Methods check
```bash
grep -n "public static function check_min_version\|public static function call_status" includes/customers/class-acb-remote-connector.php
```
Expected: both lines appear.

### Version compare logic check
```bash
grep -n "version_compare" includes/customers/class-acb-remote-connector.php
```
Expected: `version_compare` appears inside `check_min_version()`.

### Existing methods untouched
```bash
grep -n "public static function call_scan\|public static function call_publish" includes/customers/class-acb-remote-connector.php
```
Expected: both still present (no regressions).

---

## Step 4 — Admin UI Check Connection

### Syntax check
```bash
php -l includes/admin/class-acb-customers-page.php
```
Expected: `No syntax errors detected`

### Handler check
```bash
grep -n "check_connection\|call_status\|acb_customers_check" includes/admin/class-acb-customers-page.php
```
Expected: `check_connection` appears in `handle_post_actions()`, `call_status` is called, `acb_customers_check` used in `add_settings_error`.

### Form check
```bash
grep -n "check_connection\|Check Connection" includes/admin/class-acb-customers-page.php
```
Expected: both the action value and the i18n string appear.

### Nonce reuse check
```bash
grep -n "acb_customers_action\|acb_customers_nonce" includes/admin/class-acb-customers-page.php | tail -10
```
Expected: new form uses the same nonce action/key as existing forms (no new nonce names introduced).

### Site URL guard check
```bash
grep -n "site_url.*check_connection\|check_connection.*site_url\|empty.*site_url" includes/admin/class-acb-customers-page.php
```
Expected: the "Check Connection" form block is guarded by a `! empty( $customer['site_url'] )` condition.

### Existing actions untouched (regression check)
```bash
grep -n "'create'\|'update'\|'generate_token'\|'rotate_key'" includes/admin/class-acb-customers-page.php
```
Expected: all 4 original action strings still present.

### Manual UI check (live stack)

1. Open `http://localhost:8088/wp-admin/admin.php?page=acb-customers`
2. Navigate to a customer that has a `site_url` set (is paired)
3. Click "Provision" link for that customer
4. Confirm "Check Connection" button appears below "Rotate API Key"
5. Click "Check Connection"
6. Confirm success notice shows connector version and last scan date
7. Navigate to a customer without `site_url` (pending/unpaired)
8. Click "Provision" for that customer
9. Confirm "Check Connection" button does NOT appear

---

## Post-Slice Smoke

After all 4 steps are complete:
```bash
bash scripts/sf smoke
```
Expected: identical to baseline — all PASS.

---

## Failure Conditions

| Condition | Action |
|---|---|
| `php -l` fails on any file | Stop. Read the error. Fix the specific syntax error. Re-run `php -l`. Do not proceed. |
| Smoke fails after a step | Revert that step's edit. Re-read the file. Diagnose. Re-implement. |
| `/status` returns 404 | Verify `rest_api_init` fires. Check route registration in `class-connector-rest.php`. Check WP REST API is enabled. |
| `/status` returns 401 on valid token | Check `ACB_Connector_Auth::validate_request()` — ensure credentials are stored (plugin paired). |
| Admin "Check Connection" shows error "Customer not paired" | Expected for unpaired customers. Confirm customer has site_url set. |
| Admin "Check Connection" shows error about connection | Verify connector Docker instance is up: `docker compose -f .qa/docker-compose.yml ps` |

---

## Evidence / Log Requirements

For each step, append to `runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md`:

```
## Slice 1 Step N — <step name> — <date>
**Command:** `<command>`
**Output:**
<paste relevant output>
**Result:** PASS / FAIL
**Notes:** <any anomalies>
```

Minimum required evidence before marking Slice 1 complete:
- [ ] Pre-flight baseline smoke output
- [ ] `php -l` result for all 3 modified PHP files
- [ ] Grep outputs for key method/constant additions
- [ ] Post-slice smoke output
- [ ] Live curl test result for `/status` (200 and 401 cases)
- [ ] Manual UI confirmation note for Check Connection form

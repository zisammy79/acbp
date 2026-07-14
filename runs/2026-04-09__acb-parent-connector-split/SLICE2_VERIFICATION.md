# SLICE 2 VERIFICATION — Auth Hardening and Pairing Lifecycle

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Stage:** B (Plan) — verification protocol for Stage C output

This document defines the exact verification commands and pass/fail criteria for
Slice 2. Run these after each step in SLICE2_PLAN.md. Do not proceed to the next
step if any check in the previous step fails.

---

## Pre-conditions

All verifications below assume:
1. A paired connector exists (connector credentials are populated before Slice 2 deploy).
2. The parent and connector are both accessible (local QA or remote).
3. `$TOKEN` = the live API key (retrieved via `ACB_Pairing_Manager::get_api_key_secret()`).

For remote verification, substitute `localhost:8088` with `https://asi2000s.com`
and `https://po-m.site` as appropriate.

---

## V-2A — Connector hash storage

### V-2A.1 — PHP lint
```bash
php -l acb-site-connector/includes/class-connector-auth.php
```
**PASS:** `No syntax errors detected`

### V-2A.2 — No plaintext writes
```bash
grep -n "api_key'" acb-site-connector/includes/class-connector-auth.php
```
**PASS:** Zero results (the old `'api_key'` field name is gone).

### V-2A.3 — Hash field present in all three locations
```bash
grep -n "api_key_hash" acb-site-connector/includes/class-connector-auth.php
```
**PASS:** `api_key_hash` appears in at least 3 places:
- `store_credentials()` — write
- `get_credentials()` — null check
- `validate_request()` — comparison

### V-2A.4 — Incoming token is hashed before comparison
```bash
grep -n "hash.*sha256.*api_key\|sha256.*incoming\|incoming_hash" \
  acb-site-connector/includes/class-connector-auth.php
```
**PASS:** At least one match showing the incoming token is passed through `hash('sha256', ...)`.

### V-2A.5 — wp_options does not expose plaintext (post-pair)

After triggering a new pairing exchange (manually or via test):
```bash
# On connector host via wp eval:
wp eval "var_dump(get_option('acb_connector_credentials'));"
```
**PASS:**
- `api_key` key is absent from the array.
- `api_key_hash` key is present; value is a 64-character hex string.
- Value does NOT equal the original API key (i.e., it is a hash, not plaintext).

```bash
# Confirm hash length = 64 (SHA-256 hex):
wp eval "
  \$c = get_option('acb_connector_credentials');
  echo strlen(\$c['api_key_hash']) === 64 ? 'HASH_LENGTH_OK' : 'HASH_LENGTH_FAIL';
"
```
**PASS:** `HASH_LENGTH_OK`

### V-2A.6 — Valid Bearer token still authenticates (existing pair)

```bash
curl -s -o /dev/null -w "%{http_code}" \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer ${TOKEN}"
```
**PASS:** `200`

### V-2A.7 — Invalid Bearer token rejected

```bash
curl -s -o /dev/null -w "%{http_code}" \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer wrong-token-xyz"
```
**PASS:** `401`

---

## V-2B — Connector `/disconnect` endpoint

### V-2B.1 — PHP lint
```bash
php -l acb-site-connector/includes/class-connector-rest.php
```
**PASS:** `No syntax errors detected`

### V-2B.2 — Route registered
```bash
grep -n "disconnect\|handle_disconnect" \
  acb-site-connector/includes/class-connector-rest.php
```
**PASS:** Both `'/disconnect'` route registration and `handle_disconnect` method appear.

### V-2B.3 — Unauthenticated disconnect returns 401
```bash
curl -s -X POST \
  http://localhost:8088/wp-json/acb-connector/v1/disconnect \
  | python3 -m json.tool
```
**PASS:** HTTP 401, `"code": "acb_unauthorized"`

### V-2B.4 — Authenticated disconnect returns 200
```bash
curl -s -X POST \
  http://localhost:8088/wp-json/acb-connector/v1/disconnect \
  -H "Authorization: Bearer ${TOKEN}" \
  | python3 -m json.tool
```
**PASS:** HTTP 200, `{"disconnected": true}`

### V-2B.5 — After disconnect, all endpoints return 401
```bash
for endpoint in status scan publish; do
  CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST \
    http://localhost:8088/wp-json/acb-connector/v1/${endpoint} \
    -H "Authorization: Bearer ${TOKEN}")
  echo "${endpoint}: ${CODE}"
done
```
**PASS:** All three return `401`.

(Note: GET status will also return 401. Use `-X GET` for the status check if needed.)

### V-2B.6 — wp_options cleared after disconnect
```bash
wp eval "var_dump(get_option('acb_connector_credentials'));"
```
**PASS:** `bool(false)` or empty — credentials option is gone.

---

## V-2C — Connector admin "Disconnect" button

This step requires browser or `wp eval` simulation. There is no pure curl path
for admin-post actions.

### V-2C.1 — PHP lint (settings page + main file)
```bash
php -l acb-site-connector/admin/class-connector-settings-page.php
php -l acb-site-connector/acb-site-connector.php
```
**PASS:** Both: `No syntax errors detected`

### V-2C.2 — Handler and hook wired
```bash
grep -n "acb_connector_disconnect\|handle_disconnect_request" \
  acb-site-connector/admin/class-connector-settings-page.php \
  acb-site-connector/acb-site-connector.php
```
**PASS:** `handle_disconnect_request` defined in settings page. `admin_post_acb_connector_disconnect`
hook registered in main file.

### V-2C.3 — Nonce action string consistency
```bash
grep -n "acb_connector_disconnect" \
  acb-site-connector/admin/class-connector-settings-page.php
```
**PASS:** Exactly two matches — one in `wp_nonce_field()` call, one in `check_admin_referer()`.
Both must be the string `'acb_connector_disconnect'`.

### V-2C.4 — "Disconnect" form shown only when paired (code check)
```bash
grep -n "if.*creds\|Disconnect\|acb_connector_disconnect" \
  acb-site-connector/admin/class-connector-settings-page.php
```
**PASS:** The `submit_button('Disconnect')` call is inside an `if ( $creds )` block.

### V-2C.5 — Manual UI check (if browser available)
Navigate to: Connector WP admin → Settings → ACB Site Connector
- **When paired:** "Disconnect" button visible.
- **Click Disconnect:** redirected back to same page. Success notice: "Disconnected successfully."
- **After disconnect:** "Disconnect" button no longer visible. "Connect" form visible again.

---

## V-2D — Parent `revoke_api_key()` method

### V-2D.1 — PHP lint
```bash
php -l includes/customers/class-acb-pairing-manager.php
```
**PASS:** `No syntax errors detected`

### V-2D.2 — Method exists
```bash
grep -n "function revoke_api_key" includes/customers/class-acb-pairing-manager.php
```
**PASS:** One match.

### V-2D.3 — Method sets api_key_hash to null and status to disconnected
```bash
grep -n "api_key_hash\|disconnected" includes/customers/class-acb-pairing-manager.php
```
**PASS:** Both `'api_key_hash' => null` and `'status' => 'disconnected'` appear inside
`revoke_api_key()`.

### V-2D.4 — Method calls delete_api_key_secret
```bash
grep -n "delete_api_key_secret" includes/customers/class-acb-pairing-manager.php
```
**PASS:** At least one call inside `revoke_api_key()`.

### V-2D.5 — Revoke via wp eval (functional test)
```bash
wp eval "
  \$result = ACB_Pairing_Manager::revoke_api_key(<CUSTOMER_ID>);
  var_dump(\$result);
"
```
**PASS:** `bool(true)` — not a WP_Error.

### V-2D.6 — Customer DB record updated after revoke
```bash
wp eval "
  global \$wpdb;
  \$row = \$wpdb->get_row(
    \$wpdb->prepare('SELECT api_key_hash, status FROM ' . \$wpdb->prefix . 'acb_customers WHERE id = %d', <CUSTOMER_ID>)
  );
  var_dump(\$row);
"
```
**PASS:** `api_key_hash` = `NULL`, `status` = `'disconnected'`.

### V-2D.7 — Encrypted key option cleared after revoke
```bash
wp eval "var_dump(get_option('acb_customer_api_keys_<CUSTOMER_ID>'));"
```
**PASS:** `bool(false)` — option deleted.

### V-2D.8 — Re-pair gate: exchange_token() unblocked after revoke
```bash
wp eval "
  \$customer = ACB_Customer_Manager::get(<CUSTOMER_ID>);
  var_dump(empty(\$customer['api_key_hash']));
"
```
**PASS:** `bool(true)` — api_key_hash is empty, so `exchange_token()` guard will allow re-pair.

---

## V-2E — Parent admin "Revoke" action

### V-2E.1 — PHP lint
```bash
php -l includes/admin/class-acb-customers-page.php
```
**PASS:** `No syntax errors detected`

### V-2E.2 — Revoke handler present
```bash
grep -n "revoke\|revoke_api_key" includes/admin/class-acb-customers-page.php
```
**PASS:** Action handler for `$action === 'revoke'` present in `handle_post_actions()`.
`ACB_Pairing_Manager::revoke_api_key()` called within that block.

### V-2E.3 — rotate_key removed from admin UI
```bash
grep -n "rotate_key\|Rotate API Key" includes/admin/class-acb-customers-page.php
```
**PASS:** Zero results (or only a comment noting removal). No form with `value="rotate_key"` remains.

### V-2E.4 — Revoke form uses correct nonce
```bash
grep -n "acb_customers_action\|acb_customers_nonce" \
  includes/admin/class-acb-customers-page.php
```
**PASS:** Both appear — the revoke form uses the same nonce pair as other forms.

### V-2E.5 — Server-side render check (wp eval)
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
wp_set_current_user(1);
$customer_id = ACB_Customer_Manager::create(array("name"=>"Render Check", "monthly_limit"=>null));
if (is_wp_error($customer_id)) { echo "CREATE_ERROR: " . $customer_id->get_error_message() . "\n"; return; }
ACB_Customer_Manager::update($customer_id, array("site_url"=>"http://example.test", "status"=>"active"));
function acb_render_page_html($action, $id = 0) {
  $_GET = array();
  $_POST = array();
  $_GET["page"] = "acb-customers";
  $_GET["action"] = $action;
  if ($id) { $_GET["id"] = $id; }
  ob_start();
  ACB_Customers_Page::render_page();
  return ob_get_clean();
}
$add_html = acb_render_page_html("add", 0);
$edit_html = acb_render_page_html("edit", $customer_id);
$provision_html = acb_render_page_html("provision", $customer_id);
$checks = array(
  "add_has_create" => (strpos($add_html, "Create Customer") !== false),
  "edit_has_update" => (strpos($edit_html, "Save Changes") !== false),
  "provision_has_generate_token" => (strpos($provision_html, "Generate Pairing Token") !== false),
  "provision_has_revoke" => (strpos($provision_html, "Revoke API Key") !== false),
  "provision_has_rotate" => (strpos($provision_html, "Rotate API Key") !== false),
);
foreach ($checks as $label => $value) {
  echo $label . ": " . ($value ? "YES" : "NO") . "\n";
}
' --allow-root
```
**PASS:** Render checks show create/update/generate_token present, Revoke present, Rotate absent:
`add_has_create: YES`, `edit_has_update: YES`, `provision_has_generate_token: YES`,
`provision_has_revoke: YES`, `provision_has_rotate: NO`.
**Evidence:** `runs/2026-04-09__acb-parent-connector-split/logs/slice2e-render-check.txt`
**Note:** Output includes a WP_DEBUG redefinition warning and a `wp_acb_usage_log`
SQL syntax warning during `render_edit_form()`; no impact on the string checks above.

### V-2E.6 — Manual UI check (if browser available)
Navigate to: Parent WP admin → ACB Customers → Provision page for a paired customer.
- "Revoke API Key" button is visible (replaces "Rotate API Key").
- Click "Revoke API Key" → page reloads with success notice:
  `"API key revoked. Customer status set to disconnected."`
- Customer status field shows: `disconnected`.
- Generating a new pairing token is now possible (re-pair gate open).

---

## V-2F — PROTOCOL.md updated

### V-2F.1 — Hash storage documented
```bash
grep -c "api_key_hash" PROTOCOL.md
```
**PASS:** Count ≥ 2 (appears in auth section description and in code example).

### V-2F.2 — Disconnect endpoint documented
```bash
grep -c "POST /disconnect\|acb-connector/v1/disconnect" PROTOCOL.md
```
**PASS:** Count ≥ 2.

### V-2F.3 — Version updated
```bash
grep "1\.1\.0" PROTOCOL.md
```
**PASS:** At least two matches — connector version entry and minimum version requirement.

---

## End-to-End Lifecycle Test (post all steps)

Run after all six steps pass. Simulates the full revoke → re-pair flow.

### E2E.1 — Initial state: connector is paired and auth works
```bash
curl -s -o /dev/null -w "%{http_code}" \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer ${TOKEN}"
```
**PASS:** `200`

### E2E.2 — Parent revokes
```bash
wp eval "var_dump(ACB_Pairing_Manager::revoke_api_key(<CUSTOMER_ID>));" \
  --path=<parent_wp_path>
```
**PASS:** `bool(true)`

### E2E.3 — After parent revoke, parent's call_status() fails gracefully
```bash
wp eval "var_dump(ACB_Remote_Connector::call_status(<CUSTOMER_ID>));" \
  --path=<parent_wp_path>
```
**PASS:** Returns `WP_Error` with code `acb_customer_invalid` or `acb_status_failed`
(not a PHP fatal).

### E2E.4 — Generate new pairing token (re-pair gate open)
```bash
wp eval "var_dump(ACB_Pairing_Manager::generate_pairing_token(<CUSTOMER_ID>));" \
  --path=<parent_wp_path>
```
**PASS:** Returns a token string (not WP_Error `acb_token_used`).

### E2E.5 — Connector re-pairs with new token
Execute pairing via connector WP admin or `wp eval ACB_Connector_Pairing::do_pair(...)`.

**PASS:** Pairing succeeds. Connector stores `api_key_hash` (64 hex chars). Parent
customer status updates to `active`.

### E2E.6 — After re-pair, auth works with new token
Retrieve new API key from parent, test against connector `/status`.
**PASS:** `200` with `"paired": true` and `connector_version: "1.1.0"`.

### E2E.7 — Old TOKEN no longer works
```bash
curl -s -o /dev/null -w "%{http_code}" \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer ${TOKEN}"
```
**PASS:** `401` — old key hash no longer matches new stored hash.

---

## Smoke Check

```bash
bash scripts/sf smoke
```
**PASS:** All smoke checks green.

---

## Evidence / Log Requirements

| Log file | Required | Contents |
|---|---|---|
| `logs/slice2-lint-results.txt` | YES | `php -l` output for all 5 modified PHP files |
| `logs/slice2-hash-storage-check.txt` | YES | grep output confirming `api_key_hash` in auth class |
| `logs/slice2-disconnect-401.txt` | YES | curl response: unauthenticated POST /disconnect |
| `logs/slice2-disconnect-200.txt` | YES | curl response: authenticated POST /disconnect |
| `logs/slice2-post-disconnect-401.txt` | YES | curl response: /status after disconnect (401) |
| `logs/slice2-revoke-result.txt` | YES | wp eval output of revoke_api_key (redacted if needed) |
| `logs/slice2-post-revoke-db.txt` | YES | DB row after revoke (api_key_hash=NULL, status=disconnected) |
| `logs/slice2-e2e-repair.txt` | YES | Full E2E lifecycle test output |
| `logs/slice2-smoke.txt` | YES | `bash scripts/sf smoke` final output |

All log files go in: `runs/2026-04-09__acb-parent-connector-split/logs/`

---

## QA_REPORT.md Update Template

After all checks pass, append to `QA_REPORT.md`:

```markdown
## Slice 2 — Auth Hardening and Pairing Lifecycle — <date>

### V-2A: Connector hash storage
| Check | Result | Notes |
|---|---|---|
| php -l class-connector-auth.php | PASS | |
| No plaintext api_key field | PASS | |
| api_key_hash in store/get/validate | PASS | |
| Incoming token hashed before compare | PASS | |
| wp_options: hash 64 chars, no plaintext | PASS | |
| Valid token → 200 | PASS | |
| Invalid token → 401 | PASS | |

### V-2B: /disconnect endpoint
| Check | Result | Notes |
|---|---|---|
| php -l class-connector-rest.php | PASS | |
| Route registered | PASS | |
| Unauthenticated → 401 | PASS | |
| Authenticated → 200 {"disconnected":true} | PASS | |
| Post-disconnect all endpoints → 401 | PASS | |
| wp_options cleared | PASS | |

### V-2C: Connector "Disconnect" admin button
| Check | Result | Notes |
|---|---|---|
| php -l (settings page + main file) | PASS | |
| Handler and hook wired | PASS | |
| Nonce action consistent | PASS | |
| Button conditional on paired state | PASS | |

### V-2D: Parent revoke_api_key()
| Check | Result | Notes |
|---|---|---|
| php -l class-acb-pairing-manager.php | PASS | |
| Method exists | PASS | |
| Sets api_key_hash=null, status=disconnected | PASS | |
| Calls delete_api_key_secret | PASS | |
| wp eval revoke → true | PASS | |
| DB: api_key_hash=NULL, status=disconnected | PASS | |
| wp_options key cleared | PASS | |
| Re-pair gate open after revoke | PASS | |

### V-2E: Parent "Revoke" admin action
| Check | Result | Notes |
|---|---|---|
| php -l class-acb-customers-page.php | PASS | |
| Revoke handler present | PASS | |
| rotate_key removed from UI | PASS | |
| Revoke form nonce correct | PASS | |

### V-2F: PROTOCOL.md
| Check | Result | Notes |
|---|---|---|
| api_key_hash documented (≥2 occurrences) | PASS | |
| /disconnect documented (≥2 occurrences) | PASS | |
| Version 1.1.0 present | PASS | |

### End-to-End Lifecycle
| Check | Result | Notes |
|---|---|---|
| Pre-revoke auth works | PASS | |
| revoke_api_key() → true | PASS | |
| Post-revoke call_status() → WP_Error | PASS | |
| generate_pairing_token() unblocked | PASS | |
| Re-pair succeeds | PASS | |
| Post-repair auth works (new token) | PASS | |
| Old token rejected after re-pair | PASS | |

### Smoke check
| Check | Result |
|---|---|
| bash scripts/sf smoke | PASS |

**Slice 2 verdict: PASS / PARTIAL / FAIL**
```

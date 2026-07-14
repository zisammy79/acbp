# SLICE4_VERIFICATION — 2026-04-13

## Verification Ladder

Steps are ordered cheapest-first. Each gate must pass before the next step proceeds.

---

### V1 — PHP lint: connector publisher (pre-edit)
**Command:**
```bash
php -l acb-site-connector/includes/class-connector-publisher.php
```
**Expected:** `No syntax errors detected`
**Gate:** Must pass before editing.
**Log:** `logs/slice4a-lint-pre.txt`

---

### V2 — Confirm bug line (pre-edit)
**Command:**
```bash
rg -n "get_edit_post_link" acb-site-connector/includes/class-connector-publisher.php
```
**Expected:** One match at the target line containing `get_edit_post_link( (int) $post_id, 'raw' )`
**Gate:** Confirms the bug is present and the edit target is correct.
**Log:** `logs/slice4a-bug-confirm.txt`

---

### V3 — PHP lint: connector publisher (post-edit)
**Command:**
```bash
php -l acb-site-connector/includes/class-connector-publisher.php
```
**Expected:** `No syntax errors detected`
**Gate:** Must pass before proceeding to version bump.
**Log:** `logs/slice4b-lint-post.txt`

---

### V4 — Fix verification: no `get_edit_post_link`, correct `admin_url` present
**Command:**
```bash
rg -n "get_edit_post_link\|admin_url\|edit_url" acb-site-connector/includes/class-connector-publisher.php
```
**Expected:**
- `get_edit_post_link` → zero matches
- `admin_url` → one match containing `post.php?post=` and `&action=edit`
- `edit_url` → one match (the array key)
**Gate:** Structural correctness proof.
**Log:** `logs/slice4b-fix-verify.txt`

---

### V5 — Connector version bump confirmed
**Commands:**
```bash
php -l acb-site-connector/acb-site-connector.php
rg -n "Version:|plugin_version\s*=\s*\|ACB_CONNECTOR_VERSION" acb-site-connector/acb-site-connector.php
```
**Expected:** Version string shows `1.1.0` (or correct bumped version); lint passes.
**Log:** `logs/slice4c-version-bump.txt`

---

### V6 — MIN_CONNECTOR_VERSION updated in parent
**Commands:**
```bash
php -l includes/customers/class-acb-remote-connector.php
rg -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php
```
**Expected:** `MIN_CONNECTOR_VERSION = '1.1.0'`; lint passes.
**Log:** `logs/slice4d-min-version.txt`

---

### V7 — Leak check
**Command:**
```bash
rg -rn "TEST_TOKEN|legacytoken123|Bearer [a-zA-Z0-9]" acb-site-connector/
```
**Expected:** Zero matches (no literal tokens).
**Log:** `logs/slice4e-leak-check.txt`

---

### V8 — Zip contents check
**Commands:**
```bash
unzip -l acb-site-connector-1.1.0.zip | head -30
ls -lh acb-site-connector-1.1.0.zip
```
**Expected:** Zip is non-zero; no `.env`, no `*.log`, no test token files in listing.
**Log:** `logs/slice4f-zip-check.txt`

---

### V9 — Pre-deploy: plugin list on asi2000s.com
**Command:**
```bash
ssh root@asi2000s.com 'wp --path=/var/www/html --allow-root plugin list 2>&1 | grep -i acb'
```
**Expected:** Shows current connector plugin name and version `1.0.0`.
Confirms: correct plugin folder name, WP path is valid.
**Log:** `logs/slice4g-predeploy-plugin-list.txt`

---

### V10 — Post-deploy: plugin list on asi2000s.com
**Command:**
```bash
ssh root@asi2000s.com 'wp --path=/var/www/html --allow-root plugin list 2>&1 | grep -i acb'
```
**Expected:** Connector plugin shows version `1.1.0`, status `active`.
**Gate:** Deployment success. Do not proceed to E2E if plugin is inactive or version is wrong.
**Log:** `logs/slice4h-postdeploy-plugin-list.txt`

---

### V11 — Connector /status version check (from parent)
**Command (run on po-m.site via SSH + wp eval):**
```php
$connector_url = "https://www.asi2000s.com";
global $wpdb;
$customer = $wpdb->get_row(
  $wpdb->prepare("SELECT id FROM {$wpdb->prefix}acb_customers WHERE site_url = %s LIMIT 1", $connector_url),
  ARRAY_A
);
$customer_id = (int)$customer["id"];
$rc = new ACB_Remote_Connector($customer_id);
$status = $rc->call_status();
echo "version: ".($status["version"] ?? "unknown")."\n";
echo "version_warning: ".($status["version_warning"] ?? "none")."\n";
```
**Expected:** `version: 1.1.0`, `version_warning: none`
**Gate:** Confirms connector is live, registered, and above MIN_CONNECTOR_VERSION.
**Log:** `logs/slice4i-status-check.txt`

---

### V12 — Live E2E publish: `edit_url` present
**Command:** Reuse Slice 3 E2E publish command. Add `result_edit_url` check.
**Expected:** `result_edit_url: present` (not "missing")
**Gate:** Primary acceptance criterion.
**Log:** `logs/slice4j-e2e-publish.txt`

---

### V13 — Live DB readback: `connector_edit_url` non-null
**Command:** Reuse Slice 3 DB readback command against latest suggestion row.
**Expected:**
```
connector_post_id: <integer>
connector_edit_url: present
connector_published_at: <datetime>
```
**Gate:** Persistence proof. `connector_edit_url` must not be null.
**Log:** `logs/slice4k-db-readback.txt`

---

### V14 — PROTOCOL.md updated
**Command:**
```bash
rg -n "1\.1\.0\|D3\|edit_url" PROTOCOL.md
```
**Expected:** Version `1.1.0` appears in §7; D3 closed in §10; `edit_url` fix noted.
**Log:** `logs/slice4l-protocol-check.txt`

---

## Pass Criteria Summary
| Check | File | Required |
|-------|------|----------|
| V1 Lint pre-edit | slice4a-lint-pre.txt | PASS |
| V2 Bug confirm | slice4a-bug-confirm.txt | PASS |
| V3 Lint post-edit | slice4b-lint-post.txt | PASS |
| V4 Fix verify | slice4b-fix-verify.txt | PASS |
| V5 Version bump | slice4c-version-bump.txt | PASS |
| V6 MIN_CONNECTOR_VERSION | slice4d-min-version.txt | PASS |
| V7 Leak check | slice4e-leak-check.txt | PASS |
| V8 Zip contents | slice4f-zip-check.txt | PASS |
| V9 Pre-deploy plugin list | slice4g-predeploy-plugin-list.txt | PASS |
| V10 Post-deploy plugin list | slice4h-postdeploy-plugin-list.txt | PASS |
| V11 /status version | slice4i-status-check.txt | PASS |
| V12 E2E edit_url present | slice4j-e2e-publish.txt | PASS |
| V13 DB readback non-null | slice4k-db-readback.txt | PASS |
| V14 PROTOCOL.md | slice4l-protocol-check.txt | PASS |

All 14 checks must be PASS for Slice 4 to be eligible for PASS verdict.

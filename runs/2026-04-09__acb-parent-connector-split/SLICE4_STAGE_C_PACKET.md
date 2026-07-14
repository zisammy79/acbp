# SLICE4_STAGE_C_PACKET — 2026-04-13

## Status
**Stage C-ready. All decisions approved by human on 2026-04-13.**

## Mission
Fix `connector_edit_url` always-NULL defect in connector publisher, bump connector version to `1.1.0`, deploy to asi2000s.com, and complete D3 (MIN_CONNECTOR_VERSION enforcement).

## Approved Decisions (summary)
| ID | Decision | Condition |
|----|----------|-----------|
| D4-1 | `admin_url()` replaces `get_edit_post_link()` in connector publisher | None |
| D4-2 | Connector version → `1.1.0` | Confirm current version string first |
| D4-3 | `MIN_CONNECTOR_VERSION` → `'1.1.0'` in parent | Only after deployment confirmed active |
| D4-4 | Hard-reject logic | DEFERRED — do not implement |
| D4-5 | Direct file replacement deployment | Backup before replace; verify folder; confirm activation |

---

## Execution Steps (ordered)

### STEP 1 — Inspect baseline (read-only, no changes)

1a. Confirm current connector version string:
```bash
grep -n "Version:" acb-site-connector/acb-site-connector.php | head -5
grep -n "plugin_version\|ACB_CONNECTOR_VERSION\|version\s*=" acb-site-connector/acb-site-connector.php | head -10
```

1b. Confirm bug line in connector publisher:
```bash
grep -n "get_edit_post_link\|edit_url\|admin_url" acb-site-connector/includes/class-connector-publisher.php
```
Expected: `get_edit_post_link( (int) $post_id, 'raw' )` on or near line 56.

1c. Confirm variable name at that line (ensure `$post_id` is in scope):
```bash
sed -n '45,70p' acb-site-connector/includes/class-connector-publisher.php
```

1d. Confirm `MIN_CONNECTOR_VERSION` current value:
```bash
grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php
```

Save baseline observations in `logs/slice4a-baseline.txt`.

---

### STEP 2 — Fix `edit_url` in connector publisher

2a. PHP lint pre-edit:
```bash
php -l acb-site-connector/includes/class-connector-publisher.php
```
Log: `logs/slice4a-lint-pre.txt`. Must pass.

2b. Apply fix — replace in `acb-site-connector/includes/class-connector-publisher.php`:
```php
// OLD (remove):
'edit_url' => get_edit_post_link( (int) $post_id, 'raw' ),

// NEW (insert):
'edit_url' => admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ),
```
Use the exact variable name confirmed in Step 1c.

2c. PHP lint post-edit:
```bash
php -l acb-site-connector/includes/class-connector-publisher.php
```
Log: `logs/slice4b-lint-post.txt`. Must pass.

2d. Verify fix:
```bash
grep -n "get_edit_post_link\|admin_url\|edit_url" acb-site-connector/includes/class-connector-publisher.php
```
Log: `logs/slice4b-fix-verify.txt`.
- `get_edit_post_link` → ZERO matches (FAIL if any found)
- `admin_url` → ONE match with `post.php?post=` and `&action=edit`
- `edit_url` → ONE match (the return array key)

---

### STEP 3 — Bump connector version to `1.1.0`

3a. Edit `acb-site-connector/acb-site-connector.php` — update version string(s) from current to `1.1.0`. Update both the plugin header (`Version:` field) and any in-code constant (`ACB_CONNECTOR_VERSION` or equivalent) if present.

3b. PHP lint:
```bash
php -l acb-site-connector/acb-site-connector.php
```

3c. Verify:
```bash
grep -n "Version:\|1\.0\.0\|1\.1\.0\|ACB_CONNECTOR_VERSION" acb-site-connector/acb-site-connector.php
```
Log: `logs/slice4c-version-bump.txt`.
- `1.0.0` → ZERO matches remaining
- `1.1.0` → present in plugin header

---

### STEP 4 — Update PROTOCOL.md

Edit `PROTOCOL.md`:
- §7 version table: set connector to `1.1.0`
- §10 Open Items: mark D3 closed; add note: "`connector_edit_url` fix deployed in connector `1.1.0` (`admin_url()` replaces `get_edit_post_link()`)"

Verify:
```bash
grep -n "1\.1\.0\|D3\|edit_url\|admin_url" PROTOCOL.md
```
Log: `logs/slice4d-protocol-check.txt`.

---

### STEP 5 — Leak check

```bash
rg -rn "TEST_TOKEN|legacytoken123|Bearer [a-zA-Z0-9]" acb-site-connector/
```
Log: `logs/slice4e-leak-check.txt`. Must return zero matches.

---

### STEP 6 — Build connector zip

```bash
cd acb-site-connector
zip -r ../acb-site-connector-1.1.0.zip . -x "*.git*" -x "*.DS_Store"
cd ..
ls -lh acb-site-connector-1.1.0.zip
unzip -l acb-site-connector-1.1.0.zip | head -30
```
Log: `logs/slice4f-zip-check.txt`.
- Zip must be non-zero size
- Must not contain `.env`, `*.log`, credential files

**PAUSE: Confirm zip contents are clean before proceeding to deployment.**

---

### STEP 7 — Pre-deploy check on asi2000s.com

7a. Confirm plugin folder name and current version:
```bash
ssh root@asi2000s.com 'wp --path=/var/www/html --allow-root plugin list 2>&1 | grep -i acb'
```
Log: `logs/slice4g-predeploy-plugin-list.txt`.
Note the exact folder/plugin name (e.g., `acb-site-connector`). Use this name in Steps 8–9.

If `/var/www/html` is wrong path, discover correct path:
```bash
ssh root@asi2000s.com 'wp --info 2>&1 | head -10'
```

---

### STEP 8 — Deploy connector to asi2000s.com

Use `PLUGIN_FOLDER` = the exact name from Step 7.

**8a — Backup existing connector folder:**
```bash
ssh root@asi2000s.com "cp -r /var/www/html/wp-content/plugins/PLUGIN_FOLDER /tmp/PLUGIN_FOLDER-backup-$(date +%Y%m%d%H%M%S) && echo 'backup_ok'"
ssh root@asi2000s.com 'ls /tmp/acb*backup* 2>&1'
```
Log: `logs/slice4g-backup.txt`. Must confirm backup directory exists. **Do not proceed if backup fails.**

**8b — Upload zip:**
```bash
scp acb-site-connector-1.1.0.zip root@asi2000s.com:/tmp/
ssh root@asi2000s.com 'ls -lh /tmp/acb-site-connector-1.1.0.zip'
```

**8c — Replace plugin folder:**
```bash
ssh root@asi2000s.com "
  PLUGIN_DIR=/var/www/html/wp-content/plugins/PLUGIN_FOLDER
  echo 'Deactivating...'
  wp --path=/var/www/html --allow-root plugin deactivate PLUGIN_FOLDER 2>&1
  echo 'Removing old folder...'
  rm -rf \$PLUGIN_DIR
  echo 'Extracting new version...'
  mkdir -p \$PLUGIN_DIR
  unzip /tmp/acb-site-connector-1.1.0.zip -d \$PLUGIN_DIR
  echo 'unzip_done'
"
```

If the zip contains a nested root folder (`acb-site-connector/` inside `PLUGIN_DIR`), flatten it:
```bash
ssh root@asi2000s.com "
  PLUGIN_DIR=/var/www/html/wp-content/plugins/PLUGIN_FOLDER
  if [ -d \${PLUGIN_DIR}/acb-site-connector ]; then
    echo 'Flattening nested folder...'
    mv \${PLUGIN_DIR}/acb-site-connector/* \${PLUGIN_DIR}/
    rmdir \${PLUGIN_DIR}/acb-site-connector
    echo 'flatten_done'
  fi
"
```

**8d — Activate and confirm:**
```bash
ssh root@asi2000s.com 'wp --path=/var/www/html --allow-root plugin activate PLUGIN_FOLDER 2>&1'
ssh root@asi2000s.com 'wp --path=/var/www/html --allow-root plugin list 2>&1 | grep -i acb'
```
Log: `logs/slice4h-postdeploy-plugin-list.txt`.
Expected: `PLUGIN_FOLDER  active  1.1.0`

**STOP if activation fails. Restore from backup before proceeding:**
```bash
ssh root@asi2000s.com "
  rm -rf /var/www/html/wp-content/plugins/PLUGIN_FOLDER
  cp -r /tmp/PLUGIN_FOLDER-backup-<TIMESTAMP> /var/www/html/wp-content/plugins/PLUGIN_FOLDER
  wp --path=/var/www/html --allow-root plugin activate PLUGIN_FOLDER 2>&1
"
```

---

### STEP 9 — MIN_CONNECTOR_VERSION bump (conditional on Step 8 success)

**Only proceed if Step 8d confirmed `active` and `1.1.0`.**

9a. Edit `includes/customers/class-acb-remote-connector.php`:
```php
const MIN_CONNECTOR_VERSION = '1.1.0';
```

9b. PHP lint:
```bash
php -l includes/customers/class-acb-remote-connector.php
```

9c. Verify:
```bash
grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php
```
Log: `logs/slice4i-min-version.txt`. Must show `'1.1.0'`.

---

### STEP 10 — /status version check from parent

Run on `po-m.site` via SSH + wp eval:
```php
$connector_url = "https://www.asi2000s.com";
global $wpdb;
$customer = $wpdb->get_row(
  $wpdb->prepare("SELECT id FROM {$wpdb->prefix}acb_customers WHERE site_url = %s LIMIT 1", $connector_url),
  ARRAY_A
);
if (!$customer) { echo "CUSTOMER_NOT_FOUND\n"; return; }
$customer_id = (int)$customer["id"];
$rc = new ACB_Remote_Connector($customer_id);
$status = $rc->call_status();
if (is_wp_error($status)) { echo "STATUS_ERROR: ".$status->get_error_message()."\n"; return; }
echo "connector_version: ".($status["version"] ?? "unknown")."\n";
echo "version_warning: ".($status["version_warning"] ?? "none")."\n";
```
Log: `logs/slice4j-status-check.txt`.
Expected: `connector_version: 1.1.0`, `version_warning: none`.

---

### STEP 11 — Live E2E publish + DB readback

Run against asi2000s.com customer from po-m.site. Reuse Slice 3 E2E publish command.

After publish completes:
- `result_edit_url: present` (not "missing")
- `state_published_post_id: <nonzero>`

DB readback (Slice 3 readback command):
- `connector_post_id: <integer>`
- `connector_edit_url: present` (not null)
- `connector_published_at: <datetime>`

Log: `logs/slice4k-e2e-publish.txt`, `logs/slice4l-db-readback.txt`.

---

### STEP 12 — Write artifacts

12a. Write `runs/2026-04-09__acb-parent-connector-split/SLICE4_IMPLEMENTATION_REPORT.md`
- Files changed
- Methods changed
- Decision outcomes (D4-1 through D4-5)
- All scenario results from verification ladder
- Log file paths

12b. Write `runs/2026-04-09__acb-parent-connector-split/SLICE4_FINAL_VERDICT.md`
- PASS / PARTIAL / FAIL
- Evidence summary
- Residual items

12c. Update `runs/2026-04-09__acb-parent-connector-split/metrics.json`
- Add `slice_4` entry with steps, verdict, and deployment info

---

## Pass Criteria (all required for PASS verdict)
| Check | Expected |
|-------|----------|
| V3 Lint post-edit | PASS |
| V4 Fix verify (no get_edit_post_link) | PASS |
| V5 Version bump (1.1.0 in connector) | PASS |
| V6 MIN_CONNECTOR_VERSION (1.1.0) | PASS (conditional on deploy) |
| V7 Leak check | PASS |
| V8 Zip contents clean | PASS |
| V9 Pre-deploy plugin list | PASS |
| V10 Post-deploy plugin active + 1.1.0 | PASS |
| V11 /status returns 1.1.0, no warning | PASS |
| V12 E2E edit_url present | PASS |
| V13 DB readback connector_edit_url non-null | PASS |
| V14 PROTOCOL.md updated | PASS |

---

## DO NOT Implement
- Hard-reject logic for connectors below MIN_CONNECTOR_VERSION (D4-4 deferred)
- Any scan payload contract changes
- Any quota SQL warning fix
- Any additional DB schema changes

---

## Reference Documents
- `SLICE4_SPEC.md` — full scope and acceptance criteria
- `SLICE4_PLAN.md` — full step details and rollback notes
- `SLICE4_RISKS.md` — risk register
- `SLICE4_VERIFICATION.md` — verification ladder with exact commands
- `SLICE4_DECISIONS.md` — approved decision log

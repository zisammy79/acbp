# SLICE4_PLAN — 2026-04-13

## Goal
Fix `connector_edit_url` always-NULL defect in connector publisher, bump connector version, deploy to live connector site, and complete D3 (MIN_CONNECTOR_VERSION enforcement) deferred from Slice 3.

## Assumptions
- Connector codebase is at `acb-site-connector/` within this repo
- Live connector is on asi2000s.com; SSH access is available as root or equivalent
- WP path on asi2000s.com is `/var/www/html` (same assumption used for po-m.site; confirm in Step 4A)
- `admin_url()` is available in the connector's REST context (standard WP core availability)
- No parent DB schema changes needed; `connector_edit_url` column already exists from Slice 3

## Baseline / Current State
- `class-connector-publisher.php:56`: `'edit_url' => get_edit_post_link( (int) $post_id, 'raw' )` — returns `""` in REST context
- Connector version: `1.0.0` (never upgraded since Slice 1 deploy)
- Parent `MIN_CONNECTOR_VERSION`: `'1.0.0'` (deferred from Slice 3)
- Live parent DB: `connector_edit_url` column present, always NULL
- PROTOCOL.md §10: D3 deferred, MIN_CONNECTOR_VERSION item open

## Evidence to Inspect Before Starting
- E1. `acb-site-connector/acb-site-connector.php` — confirm current version string
- E2. `acb-site-connector/includes/class-connector-publisher.php:50-70` — confirm exact line and context of `get_edit_post_link`
- E3. `includes/customers/class-acb-remote-connector.php:15-25` — confirm `MIN_CONNECTOR_VERSION` constant line
- E4. `PROTOCOL.md` §7 and §10 — confirm current state before updating

## File Touch List
| File | Change |
|------|--------|
| `acb-site-connector/includes/class-connector-publisher.php` | Replace `get_edit_post_link()` with `admin_url()` |
| `acb-site-connector/acb-site-connector.php` | Bump version string |
| `includes/customers/class-acb-remote-connector.php` | Bump `MIN_CONNECTOR_VERSION` |
| `PROTOCOL.md` | Update §7 version table, close D3 in §10 |
| `runs/2026-04-09__acb-parent-connector-split/SLICE4_IMPLEMENTATION_REPORT.md` | Write on completion |
| `runs/2026-04-09__acb-parent-connector-split/SLICE4_FINAL_VERDICT.md` | Write on completion |
| `runs/2026-04-09__acb-parent-connector-split/metrics.json` | Update slice_4 |

## Ordered Steps

### Step 4A — Verify current connector version
```
grep -n "Version:" acb-site-connector/acb-site-connector.php | head -5
grep -n "plugin_version\|version\s*=" acb-site-connector/acb-site-connector.php | head -10
```
Determine correct next semver. If current is `1.0.0`, bump to `1.1.0` (minor: behavioral fix to published response). Document version decision.

### Step 4B — PHP lint baseline
```
php -l acb-site-connector/includes/class-connector-publisher.php
```
Must pass before modification.

### Step 4C — Fix `edit_url` in connector publisher
In `acb-site-connector/includes/class-connector-publisher.php`, replace:
```php
'edit_url' => get_edit_post_link( (int) $post_id, 'raw' ),
```
With:
```php
'edit_url' => admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ),
```
Verify the replacement is exact and the variable name is correct (confirm `$post_id` is in scope at that line).

### Step 4D — PHP lint post-fix
```
php -l acb-site-connector/includes/class-connector-publisher.php
```
Must pass.

### Step 4E — Verify replacement
```
rg -n "get_edit_post_link\|edit_url\|admin_url" acb-site-connector/includes/class-connector-publisher.php
```
- `get_edit_post_link` must NOT appear
- `admin_url` must appear with correct pattern
- `edit_url` key present in return array

### Step 4F — Bump connector version
In `acb-site-connector/acb-site-connector.php`, update the version string (plugin header and any in-code constant). Target version: `1.1.0` (if current is `1.0.0`).
```
php -l acb-site-connector/acb-site-connector.php
rg -n "1\.0\.0\|1\.1\.0\|Version" acb-site-connector/acb-site-connector.php
```

### Step 4G — Bump MIN_CONNECTOR_VERSION in parent
In `includes/customers/class-acb-remote-connector.php`, update:
```php
const MIN_CONNECTOR_VERSION = '1.1.0';
```
```
php -l includes/customers/class-acb-remote-connector.php
rg -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php
```

### Step 4H — Update PROTOCOL.md
- §7 version table: connector `1.1.0`, parent `2.1.0` (unchanged)
- §10 Open Items: mark D3 closed; add note that `connector_edit_url` fix deployed in `1.1.0`

### Step 4I — Leak check
```
rg -rn "TEST_TOKEN|legacytoken123|Bearer [a-zA-Z0-9]" acb-site-connector/
```
Must produce no literal tokens.

### Step 4J — Build connector zip
```
cd acb-site-connector && zip -r ../acb-site-connector-1.1.0.zip . -x "*.git*" && cd ..
ls -lh acb-site-connector-1.1.0.zip
```
Confirm zip created and non-zero size.

### Step 4K — Pre-deploy: confirm connector path on asi2000s.com
```
ssh root@asi2000s.com 'wp --path=/var/www/html --allow-root plugin list --format=json 2>&1 | python3 -c "import sys,json; [print(p[\"name\"],p[\"version\"]) for p in json.load(sys.stdin) if \"acb\" in p[\"name\"].lower()]'
```
Confirm current plugin name and version. Adjust path if `/var/www/html` is wrong.

### Step 4L — Deploy connector to asi2000s.com
Use direct file replacement to avoid duplicate-folder conflict (D4-5 approval requires backup, folder verification, and activation confirmation).

**Sub-step L1 — Backup existing connector folder:**
```
PLUGIN_FOLDER=$(ssh root@asi2000s.com 'wp --path=/var/www/html --allow-root plugin list --format=json 2>&1 | python3 -c "import sys,json; [print(p[\"name\"]) for p in json.load(sys.stdin) if \"acb\" in p[\"name\"].lower()]"')
echo "Plugin folder: $PLUGIN_FOLDER"
ssh root@asi2000s.com "cp -r /var/www/html/wp-content/plugins/${PLUGIN_FOLDER} /tmp/${PLUGIN_FOLDER}-backup-$(date +%Y%m%d%H%M%S)"
ssh root@asi2000s.com "ls /tmp/${PLUGIN_FOLDER}-backup-* 2>&1"
```
Confirm backup directory exists and is non-empty before proceeding.

**Sub-step L2 — Upload zip:**
```
scp acb-site-connector-1.1.0.zip root@asi2000s.com:/tmp/
ssh root@asi2000s.com 'ls -lh /tmp/acb-site-connector-1.1.0.zip'
```

**Sub-step L3 — Replace plugin folder:**
```
ssh root@asi2000s.com "
  PLUGIN_DIR=/var/www/html/wp-content/plugins/${PLUGIN_FOLDER}
  echo \"Target folder: \$PLUGIN_DIR\"
  wp --path=/var/www/html --allow-root plugin deactivate ${PLUGIN_FOLDER} 2>&1
  rm -rf \$PLUGIN_DIR
  mkdir -p \$PLUGIN_DIR
  unzip /tmp/acb-site-connector-1.1.0.zip -d \$PLUGIN_DIR
  echo 'unzip_done'
"
```
Note: the zip's root folder may itself be `acb-site-connector/`. If `unzip -d $PLUGIN_DIR` creates a nested subfolder, adjust: `mv $PLUGIN_DIR/acb-site-connector/* $PLUGIN_DIR/ && rmdir $PLUGIN_DIR/acb-site-connector`.

**Sub-step L4 — Activate and confirm:**
```
ssh root@asi2000s.com "wp --path=/var/www/html --allow-root plugin activate ${PLUGIN_FOLDER} 2>&1"
ssh root@asi2000s.com "wp --path=/var/www/html --allow-root plugin list 2>&1 | grep acb"
```
Expected: plugin status `active`, version `1.1.0`. If activation fails, restore from backup (see Rollback in SLICE4_RISKS.md R2).

### Step 4M — Post-deploy: confirm connector version via /status
```
ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval '
$connector_url = "https://www.asi2000s.com";
global $wpdb;
$customer_table = $wpdb->prefix . "acb_customers";
$customer = $wpdb->get_row(
  $wpdb->prepare("SELECT id FROM {$customer_table} WHERE site_url = %s LIMIT 1", $connector_url),
  ARRAY_A
);
if (!$customer) { echo "CUSTOMER_NOT_FOUND\n"; return; }
$customer_id = (int)$customer["id"];
$rc = new ACB_Remote_Connector($customer_id);
$status = $rc->call_status();
if (is_wp_error($status)) { echo "STATUS_ERROR: ".$status->get_error_message()."\n"; return; }
echo "connector_version: ".($status["version"] ?? "unknown")."\n";
echo "version_warning: ".($status["version_warning"] ?? "none")."\n";
'
```
Expected: `connector_version: 1.1.0`, `version_warning: none`.

### Step 4N — Live E2E publish + DB readback
Reuse Slice 3 E2E publish command against asi2000s.com customer. Expect:
- `result_edit_url: present` (non-empty)
- `connector_edit_url: present` in DB readback

### Step 4O — Write artifacts
- `SLICE4_IMPLEMENTATION_REPORT.md`
- `SLICE4_FINAL_VERDICT.md`
- Update `metrics.json`

## Verification Ladder
1. PHP lint passes (cheapest; gates code correctness)
2. `get_edit_post_link` absent; `admin_url` present in file (structural proof)
3. Version constants updated in connector + parent (grep proof)
4. Connector zip built (file existence + size)
5. Connector deployed; plugin list shows `1.1.0` on asi2000s.com
6. `/status` returns `connector_version: 1.1.0` with no version warning
7. E2E publish: `result_edit_url: present`
8. DB readback: `connector_edit_url` non-null

## Artifact Update List
- `SLICE4_IMPLEMENTATION_REPORT.md` — new
- `SLICE4_FINAL_VERDICT.md` — new
- `metrics.json` — add slice_4 entry
- Log files under `logs/slice4-*.txt`

## Risks / Rollback
See `SLICE4_RISKS.md`.

## Approval Checkpoint
**Human approval required before Step 4J (zip build) and Step 4L (live deployment).**
Steps 4A–4I are local code changes and can proceed to completion. Deployment to asi2000s.com is irreversible in the sense that it upgrades a live site; confirm before executing.

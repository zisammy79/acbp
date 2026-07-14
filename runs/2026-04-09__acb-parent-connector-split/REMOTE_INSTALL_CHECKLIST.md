# REMOTE INSTALL CHECKLIST — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11

Pre-condition: Build commands in `REMOTE_DEPLOYMENT_PACKET.md §4` must complete
and zips must be verified before executing this checklist.

---

## Phase 0 — Build Verification (local, before touching remotes)

Run all from `/home/media/Downloads/acbp2-v14-cli`:

```bash
# 0.1 Smoke check
bash scripts/sf smoke
```
Expected: all PASS. Stop if any fail.

```bash
# 0.2 Confirm parent zip exists and contains Slice 1 files
ls -lh dist/autonomous-content-bot-2.1.0-slice1.zip
unzip -l dist/autonomous-content-bot-2.1.0-slice1.zip | grep \
  "class-acb-customers-page\|class-acb-remote-connector\|customers/"
```
Expected: all three patterns match. Stop if any are missing.

```bash
# 0.3 Confirm connector zip exists and contains all PHP files
ls -lh dist/acb-site-connector-1.0.0.zip
unzip -l dist/acb-site-connector-1.0.0.zip | grep "\.php"
```
Expected: 7 PHP files listed. Stop if fewer.

**Record:** Save output of 0.2 and 0.3 to:
`runs/2026-04-09__acb-parent-connector-split/logs/remote-build-verify.txt`

---

## Phase 1 — po-m.site (Parent Plugin) — SSH + wp-cli

**Access required:** SSH to po-m.site with wp-cli access.
**Unknown to confirm first:** exact `<user>@<host>` and `<wp_path>`.

```bash
# 1.1 Record current state before touching anything
ssh <user>@po-m.site "wp plugin get autonomous-content-bot --format=json \
  --path=<wp_path> 2>/dev/null || echo 'NOT INSTALLED'"
```
Save output to: `runs/2026-04-09__acb-parent-connector-split/logs/remote-parent-pre-install.txt`

```bash
# 1.2 Upload parent zip
scp dist/autonomous-content-bot-2.1.0-slice1.zip \
  <user>@po-m.site:/tmp/autonomous-content-bot-2.1.0-slice1.zip
```

```bash
# 1.3 Install (update) parent plugin
ssh <user>@po-m.site "wp plugin install \
  /tmp/autonomous-content-bot-2.1.0-slice1.zip \
  --activate --force --path=<wp_path>"
```
Expected: `Plugin updated successfully.` or `Plugin installed successfully.`

```bash
# 1.4 Verify version after install
ssh <user>@po-m.site "wp plugin get autonomous-content-bot \
  --fields=name,version,status --path=<wp_path>"
```
Expected: `version: 2.1.0`, `status: active`

```bash
# 1.5 Verify customer tables exist (DB migration runs on activation)
ssh <user>@po-m.site "wp db query 'SHOW TABLES LIKE \"%acb_%\"' --path=<wp_path>"
```
Expected: tables matching `%acb_customer%`, `%acb_suggestions%`, `%acb_scans%`, `%acb_usage_log%`.
If missing: plugin activation hook may not have run. Try:
```bash
ssh <user>@po-m.site "wp plugin deactivate autonomous-content-bot && \
  wp plugin activate autonomous-content-bot --path=<wp_path>"
```

```bash
# 1.6 Verify REST routes
curl -s https://po-m.site/wp-json/ | python3 -m json.tool | grep -E '"acb|acb/v1'
```
Expected: `acb/v1` namespace appears.

```bash
# 1.7 Confirm call_status is present in deployed file
ssh <user>@po-m.site "grep -n 'call_status\|MIN_CONNECTOR_VERSION' \
  <wp_path>/wp-content/plugins/autonomous-content-bot/includes/customers/class-acb-remote-connector.php"
```
Expected: both strings appear.

**Save all outputs to:**
`runs/2026-04-09__acb-parent-connector-split/logs/remote-parent-post-install.txt`

---

## Phase 2 — asi2000s.com (Connector Plugin) — Browser Upload

**Access required:** Browser + wp-admin admin credentials for asi2000s.com.
**No SSH assumed.**

```bash
# 2.1 Pre-install check — confirm connector not already installed
curl -s -o /dev/null -w "%{http_code}" \
  https://asi2000s.com/wp-json/acb-connector/v1/scan
echo ""
```
If response is `404`: plugin not installed (expected).
If response is `401`: plugin already installed and active — go to step 2.4.

Save pre-check result to: `runs/2026-04-09__acb-parent-connector-split/logs/remote-connector-pre-install.txt`

### Step 2.2 — Upload via WP Admin (browser)
1. Open: `https://asi2000s.com/wp-admin/plugin-install.php`
2. Click: "Upload Plugin" button (top of page)
3. Click: "Choose File" → select `dist/acb-site-connector-1.0.0.zip`
4. Click: "Install Now"
5. Wait for: "Plugin installed successfully" confirmation
6. Click: "Activate Plugin"

### Step 2.3 — Confirm activation
```bash
# 2.3 Post-install check — connector routes active (expect 401, not 404)
curl -s -o /dev/null -w "%{http_code}" \
  https://asi2000s.com/wp-json/acb-connector/v1/status
echo ""

curl -s -o /dev/null -w "%{http_code}" \
  https://asi2000s.com/wp-json/acb-connector/v1/scan
echo ""
```
Both must return `401`. `404` means plugin not active.

```bash
# 2.4 Check route list includes all 3 connector endpoints
curl -s https://asi2000s.com/wp-json/ | python3 -m json.tool | grep "acb-connector"
```
Expected: `acb-connector/v1` appears in namespace list.

Save both outputs to: `runs/2026-04-09__acb-parent-connector-split/logs/remote-connector-post-install.txt`

---

## Phase 3 — Pairing (requires both sites active + browser access to both admin panels)

**Pre-conditions:**
- Parent plugin active on po-m.site (Phase 1 complete)
- Connector plugin active on asi2000s.com (Phase 2 complete)
- Admin access to both wp-admin panels

### Step 3.1 — Create customer record on parent (if not exists)

Either via parent admin UI:
```
https://po-m.site/wp-admin/admin.php?page=acb-customers → Add Customer
Name: asi2000s.com
Monthly Limit: [set as appropriate]
```

Or via SSH wp-cli:
```bash
ssh <user>@po-m.site "wp eval \
  'var_dump(ACB_Customer_Manager::create([\"name\"=>\"asi2000s.com\"]));' \
  --path=<wp_path>"
```
Note the returned customer ID.

### Step 3.2 — Generate pairing token on parent

Open: `https://po-m.site/wp-admin/admin.php?page=acb-customers&action=provision&id=<CUSTOMER_ID>`
Click: "Generate Pairing Token"
Copy: the displayed pairing token (shown once, expires in 48 hours)

### Step 3.3 — Enter pairing details on connector

Open: `https://asi2000s.com/wp-admin/options-general.php?page=acb-site-connector`
Enter:
- Parent Site URL: `https://po-m.site`
- Pairing Token: [token from step 3.2]
Click: "Connect"

Expected: success notice "Connected successfully."

### Step 3.4 — Confirm pairing on parent

Check customer record:
```bash
curl -s https://po-m.site/wp-json/ | python3 -m json.tool
```
Or via SSH:
```bash
ssh <user>@po-m.site "wp eval \
  'var_dump(ACB_Customer_Manager::get(<CUSTOMER_ID>));' \
  --path=<wp_path>"
```
Expected: `site_url = https://asi2000s.com`, `status = active`, `connector_version = 1.0.0`

**Save all pairing evidence to:**
`runs/2026-04-09__acb-parent-connector-split/logs/remote-pairing-result.txt`
(Redact any API key values before saving)

---

## Phase 4 — Evidence to Record

For each phase, create or append to the log files listed above. Minimum required:

| Log file | Contents |
|---|---|
| `logs/remote-build-verify.txt` | Phase 0 zip check outputs |
| `logs/remote-parent-pre-install.txt` | Pre-install plugin state on po-m.site |
| `logs/remote-parent-post-install.txt` | Post-install verification outputs |
| `logs/remote-connector-pre-install.txt` | Pre-install curl check on asi2000s.com |
| `logs/remote-connector-post-install.txt` | Post-install curl checks + route list |
| `logs/remote-pairing-result.txt` | Pairing outcome (redacted) |

---

## Failure Conditions

| Symptom | Likely cause | Action |
|---|---|---|
| Step 1.3: wp plugin install fails | Zip malformed or path wrong | Re-run build from Phase 0 |
| Step 1.5: Customer tables missing | DB create_tables not called | Deactivate + reactivate plugin |
| Step 2.3: Still 404 after activation | Connector not in right plugin directory | Verify zip unzipped to `acb-site-connector/` not nested deeper |
| Step 3.3: "Pairing failed" error | Token expired or wrong URL | Regenerate token, re-enter |
| Step 3.3: URL validation error | asi2000s.com URL not HTTPS | Confirm asi2000s.com has valid SSL — `ACB_Connector_Pairing::is_allowed_https_url()` requires HTTPS |

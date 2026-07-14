# REMOTE DEPLOYMENT PACKET — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Slice:** 1 — Status endpoint, Check Connection UI, Protocol doc, Version scaffold

---

## 1. Source of Truth — Local Artifacts

### Parent Plugin
- **Source:** Working directory `/home/media/Downloads/acbp2-v14-cli/`
- **Plugin slug:** `autonomous-content-bot`
- **Main file:** `autonomous-content-bot.php`
- **Declared version:** `2.1.0` (`ACB_VERSION = '2.1.0'`)
- **Status:** Working directory contains Slice 1 changes (untracked in git)
- **Existing zips:** All pre-Slice-1. Latest is `dist/acb-2.1.0-aeo-lifecycle-2026-03-03.zip` (2026-03-03). Does NOT contain `includes/customers/` or `includes/admin/class-acb-customers-page.php`.
- **Conclusion:** **A fresh zip build is required from the working directory.**

### Connector Plugin
- **Source:** `acb-site-connector/` directory in working directory
- **Plugin slug:** `acb-site-connector`
- **Main file:** `acb-site-connector/acb-site-connector.php`
- **Declared version:** `1.0.0` (`ACB_CONNECTOR_VERSION = '1.0.0'`)
- **Status:** 7 PHP files, all untracked. No existing zip of any version.
- **Conclusion:** **First-ever zip build required from working directory.**

---

## 2. How to Determine "Latest" Safely

There is no git tag or automated release process for either plugin at this time.
The only reliable source of truth is the working directory, verified by:

```bash
# Confirm source files pass syntax
bash scripts/sf smoke

# Confirm version strings
grep "ACB_VERSION\|Plugin Name\|Version:" autonomous-content-bot.php | head -5
grep "ACB_CONNECTOR_VERSION\|Plugin Name\|Version:" acb-site-connector/acb-site-connector.php | head -5
```

After building zips, compute SHA256 and store alongside the zip:
```bash
sha256sum dist/autonomous-content-bot-2.1.0-slice1.zip > dist/autonomous-content-bot-2.1.0-slice1.zip.sha256
sha256sum dist/acb-site-connector-1.0.0.zip > dist/acb-site-connector-1.0.0.zip.sha256
```

---

## 3. Plugin Slug / Folder / File Names

| Item | Parent | Connector |
|---|---|---|
| WordPress slug | `autonomous-content-bot` | `acb-site-connector` |
| Zip top-level folder | `autonomous-content-bot/` | `acb-site-connector/` |
| Main PHP file | `autonomous-content-bot.php` | `acb-site-connector.php` |
| WP activation identifier | `autonomous-content-bot/autonomous-content-bot.php` | `acb-site-connector/acb-site-connector.php` |

---

## 4. Build Commands — Run Before Deployment

Working directory must be `/home/media/Downloads/acbp2-v14-cli`.

### Step 0 — Pre-build syntax check
```bash
bash scripts/sf smoke
```
All files must pass `php -l`. If any fail: stop. Do not build.

### Step 1 — Build parent plugin zip
```bash
mkdir -p /tmp/acb-build

rsync -a /home/media/Downloads/acbp2-v14-cli/ /tmp/acb-build/autonomous-content-bot/ \
  --exclude='.git' \
  --exclude='runs' \
  --exclude='scripts' \
  --exclude='releases' \
  --exclude='dist' \
  --exclude='*.zip' \
  --exclude='*.SHA256' \
  --exclude='*.patch' \
  --exclude='patches-*' \
  --exclude='acb-site-connector' \
  --exclude='__pycache__' \
  --exclude='.claude' \
  --exclude='.cursor' \
  --exclude='.githooks' \
  --exclude='autonomous-content-bot-2.1.0.SHA256' \
  --exclude='autonomous-content-bot-2.1.0.zip'

cd /tmp/acb-build
zip -r /home/media/Downloads/acbp2-v14-cli/dist/autonomous-content-bot-2.1.0-slice1.zip \
  autonomous-content-bot/

cd /home/media/Downloads/acbp2-v14-cli
rm -rf /tmp/acb-build
sha256sum dist/autonomous-content-bot-2.1.0-slice1.zip \
  > dist/autonomous-content-bot-2.1.0-slice1.zip.sha256
echo "Parent zip built."
```

### Step 2 — Build connector plugin zip
```bash
cd /home/media/Downloads/acbp2-v14-cli

zip -r dist/acb-site-connector-1.0.0.zip \
  acb-site-connector/ \
  --exclude "acb-site-connector/__pycache__/*" \
  --exclude "*.DS_Store"

sha256sum dist/acb-site-connector-1.0.0.zip \
  > dist/acb-site-connector-1.0.0.zip.sha256
echo "Connector zip built."
```

### Step 3 — Verify zip contents
```bash
# Parent: confirm Slice 1 files are present
unzip -l dist/autonomous-content-bot-2.1.0-slice1.zip | grep \
  "class-acb-customers-page\|customers/class-acb\|class-acb-remote-connector"

# Connector: confirm all 7 PHP files present
unzip -l dist/acb-site-connector-1.0.0.zip | grep "\.php"
```

Expected parent grep: shows `class-acb-customers-page.php`, `class-acb-remote-connector.php`, and the `customers/` directory.
Expected connector grep: 7 PHP files listed.

---

## 5. Verification Method Per Remote

### po-m.site (parent, SSH available)
```bash
# Check current installed version via wp-cli over SSH
ssh <user>@po-m.site "wp plugin get autonomous-content-bot --format=json --path=/path/to/wp 2>/dev/null"
```
Expected: JSON with `status: active`, `version: 2.1.0`

If version is older or plugin is not active, proceed to install.

```bash
# Verify REST route availability
curl -s https://po-m.site/wp-json/ | python3 -m json.tool | grep "acb"
```
Expected: `acb/v1` appears in namespace list.

### asi2000s.com (connector, wp-admin + wp-json only)
```bash
# Check via WP REST API plugins endpoint (WP 5.5+)
curl -s https://asi2000s.com/wp-json/wp/v2/plugins \
  -H "Authorization: Basic <base64(user:app_password)>" \
  | python3 -m json.tool | grep -A3 "acb-site-connector"
```

If REST plugin API not available or auth not configured, use wp-admin manual check:
- `https://asi2000s.com/wp-admin/plugins.php`
- Look for "ACB Site Connector" in the plugin list

```bash
# Verify connector route availability (confirms plugin is active + REST registered)
curl -s -o /dev/null -w "%{http_code}" \
  https://asi2000s.com/wp-json/acb-connector/v1/status
```
Expected: `401` (route exists, auth failed). `404` = plugin not active.

---

## 6. Install / Update Method Per Remote

### po-m.site (SSH — Codex-automatable)

**Via SCP + wp-cli:**
```bash
# Upload zip
scp dist/autonomous-content-bot-2.1.0-slice1.zip <user>@po-m.site:/tmp/

# Install or update via wp-cli (adjust WP path)
ssh <user>@po-m.site "wp plugin install /tmp/autonomous-content-bot-2.1.0-slice1.zip \
  --activate --force --path=/var/www/html"

# Verify
ssh <user>@po-m.site "wp plugin get autonomous-content-bot --format=json \
  --path=/var/www/html"
```

**Unknown:** Exact SSH user, hostname form (po-m.site or user@po-m.site), WP installation path on server. These must be confirmed by the human operator before running.

### asi2000s.com (wp-admin only — requires human-admin interaction)

**Option A — WP admin plugin upload (browser):**
1. Open `https://asi2000s.com/wp-admin/plugin-install.php`
2. Click "Upload Plugin" tab
3. Upload `dist/acb-site-connector-1.0.0.zip`
4. Click "Install Now"
5. Click "Activate Plugin"

**Option B — WP REST API plugin install (wp-admin app password):**
```bash
# Requires WordPress Application Password set up for admin user
curl -s -X POST https://asi2000s.com/wp-json/wp/v2/plugins \
  -H "Authorization: Basic <base64(admin:app_password)>" \
  -H "Content-Type: application/json" \
  -d '{"slug":"acb-site-connector","status":"active"}' \
  | python3 -m json.tool
```
Note: WP REST plugin API requires the zip to be available from wp.org or a pre-uploaded source. For a custom plugin not on wp.org, the REST endpoint will not install from a local zip. **Option A (browser upload) is required for asi2000s.com.**

---

## 7. Rollback Notes

| Plugin | Rollback method | Time |
|---|---|---|
| Parent (po-m.site) | `wp plugin install <previous_zip> --activate --force` via SSH | ~2 min |
| Connector (asi2000s.com) | Deactivate via wp-admin Plugins page | ~1 min (no previous version to restore — first install) |

For the parent plugin, retain `dist/acb-2.1.0-aeo-lifecycle-2026-03-03.zip` as the known-good pre-Slice-1 rollback artifact.

If rollback is needed:
```bash
scp dist/acb-2.1.0-aeo-lifecycle-2026-03-03.zip <user>@po-m.site:/tmp/
ssh <user>@po-m.site "wp plugin install /tmp/acb-2.1.0-aeo-lifecycle-2026-03-03.zip \
  --activate --force --path=/var/www/html"
```

---

## 8. Post-Install Checks

### po-m.site
```bash
# Plugin version
ssh <user>@po-m.site "wp plugin get autonomous-content-bot --format=json --path=/var/www/html"

# REST namespace reachable
curl -s https://po-m.site/wp-json/acb/v1/ | python3 -m json.tool

# Customer tables exist
ssh <user>@po-m.site "wp db query 'SHOW TABLES LIKE \"%acb_customer%\"' --path=/var/www/html"
```

### asi2000s.com
```bash
# Connector route reachable (expect 401, not 404)
curl -s -o /dev/null -w "%{http_code}" https://asi2000s.com/wp-json/acb-connector/v1/status

# Check REST route list includes connector
curl -s https://asi2000s.com/wp-json/ | python3 -m json.tool | grep "acb-connector"
```

---

## 9. Automatable vs. Manual

| Step | Automatable (Codex/CLI) | Manual (human required) |
|---|---|---|
| Build parent zip | YES — all commands above | No |
| Build connector zip | YES | No |
| SHA256 checksum | YES | No |
| Upload + install parent (po-m.site SSH) | YES (once SSH details confirmed) | SSH credentials/path setup |
| Install connector (asi2000s.com) | NO — must use browser upload | Plugin upload via wp-admin |
| Pairing (token exchange) | NO — requires parent admin UI + connector admin UI | Human operates both admin panels |
| Post-install curl checks | YES | No |
| Live /status verification | YES (after pairing) | Pairing step |

**Summary:** Parent deployment is fully automatable once SSH details are confirmed. Connector deployment requires one manual browser step (plugin upload). Pairing requires human interaction on both admin panels.

---

## 10. Unknowns That Must Be Resolved by Human Operator

Before executing deployment:

1. **SSH access to po-m.site:** What is the exact user@host? What is the WP installation path?
2. **asi2000s.com WP version:** Is it 5.5+? (needed for REST plugin API, though browser upload works regardless)
3. **asi2000s.com admin credentials:** Admin username for pairing setup
4. **Parent customer record for pairing:** Does `po-m.site` already have a customer record for `asi2000s.com`? If not, one must be created before the pairing token can be generated.

# Operator: Fresco connector v1.2.0 manual upload

SSH to `fresco.cafe:22` is unreachable (Cloudflare edge timeout). Use WordPress admin or hosting file manager.

## Live basename verification

| Role | Basename |
|------|----------|
| Repository canonical slug | `acb-site-connector/` |
| **Active live basename (v1.1.0)** | `acb-site-connector-1.1.0/acb-site-connector.php` |
| **Inactive duplicate (v1.2.0)** | `acb-site-connector/acb-site-connector.php` |

The active connector was installed under the versioned directory `acb-site-connector-1.1.0/`. Prior replacement ZIPs targeting `acb-site-connector/` caused WordPress to install a separate inactive plugin instead of upgrading the active row.

## Artifact (live replacement)

- ZIP: `build/acb-site-connector-live-replacement-1.2.0.zip`
- SHA-256: `ead430f89eeeaa88b771b50512d968cf894bda924919417c453657e2d1d06364`
- Source commit: `5774db0b4a7f11535abf2e2dec44b8ecd5e83dd8`
- Plugin version header: `1.2.0`
- Archive top-level directory: `acb-site-connector-1.1.0/`
- Primary file: `acb-site-connector-1.1.0/acb-site-connector.php`
- Build command:
  ```bash
  ACB_TARGET_PLUGIN_BASENAME='acb-site-connector-1.1.0/acb-site-connector.php' \
    ./scripts/build-connector-wp-zip.sh
  ```
- Superseded (do not upload): `build/acb-site-connector-1.2.0.zip`, `build/acb-site-connector-1.2.0-replacement.zip`

## Steps

1. **Delete inactive duplicate** (from prior wrong-target upload):
   - WP Admin → Plugins → deactivate and delete **ACB Site Connector** at `acb-site-connector/acb-site-connector.php` (inactive v1.2.0 duplicate).
   - Leave the **active** row at `acb-site-connector-1.1.0/acb-site-connector.php` in place.

2. **Backup** active connector on Fresco:
   - Path: `/var/www/html/wp-content/plugins/acb-site-connector-1.1.0`
   - Copy to: `acb-site-connector-1.1.0.backup-YYYYMMDDHHMMSS`

3. **Upload** `acb-site-connector-live-replacement-1.2.0.zip` via WP Admin → Plugins → **Installed Plugins** → select the active **ACB Site Connector** (basename `acb-site-connector-1.1.0/acb-site-connector.php`) → update/replace flow, **or** Plugins → Add New → Upload Plugin. WordPress must extract into `wp-content/plugins/acb-site-connector-1.1.0/`.

4. **Verify** PHP syntax: `php -l wp-content/plugins/acb-site-connector-1.1.0/acb-site-connector.php`

5. **Post-deploy checks**:
   ```bash
   curl -sS -o /dev/null -w "%{http_code}\n" "https://fresco.cafe/wp-json/acb-connector/v1/status?acb_probe=$(date +%s)"
   # expect 401
   ```
   Authenticated status (from Parent): connector_version `1.2.0`

6. **Disposition draft 10938** (preserve evidence first):
   ```bash
   wp --path=/var/www/html --allow-root eval '
     update_post_meta(10938, "acb_superseded", 1);
     update_post_meta(10938, "acb_superseded_by_run", 1);
     update_post_meta(10938, "acb_superseded_reason", "connector_only_adhoc_publish");
   '
   ```

7. **Trash probe drafts** created during enforcement probe: `10943`–`10948`

## Rollback

Restore backup directory over `acb-site-connector-1.1.0/`.

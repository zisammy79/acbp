# SLICE4_RISKS — 2026-04-13

## Risk Register

### R1 — `admin_url()` availability in REST context
**Severity:** Medium
**Probability:** Low
**Description:** `admin_url()` relies on `site_url()` and `admin_email` options being loaded. These are available after `init` in any WP request including REST. However, if the connector plugin loads before `init` or if WP_SITEURL is not set, the function may return an unexpected value.
**Mitigation:** Confirm `admin_url()` is called inside a method that runs during or after `init`. Verify output in unit test or via `wp eval` before live deploy.
**Rollback:** Revert `class-connector-publisher.php` to `get_edit_post_link()` if output is wrong (though this restores the NULL bug — acceptable as a rollback state).

---

### R2 — Connector plugin folder name mismatch on asi2000s.com
**Severity:** Medium
**Probability:** Medium
**Description:** The Slice 3 deployment to po-m.site showed `wp plugin install` creates a folder named `autonomous-content-bot-slice3` instead of the expected name, causing a duplicate `acb_init` conflict. The same could happen on asi2000s.com if the zip's root folder differs from the installed folder.
**Mitigation:** Run `wp plugin list` on asi2000s.com before deploy to confirm the exact installed folder name (Step 4K). Use direct file replacement, not `wp plugin install`, to avoid the folder conflict.
**Rollback:** If activation fails, deactivate the new folder, restore original folder from backup copy created before deploy.

---

### R3 — Connector on asi2000s.com uses a different WP path
**Severity:** Low
**Probability:** Low
**Description:** Deployment assumes `/var/www/html`. If the actual WP install is elsewhere, `wp --path` will fail.
**Mitigation:** Run `wp --info` or check `wp plugin list` without `--path` to discover correct path in Step 4K.
**Rollback:** N/A (no destructive action taken until path is confirmed).

---

### R4 — MIN_CONNECTOR_VERSION bump causes version warning on unmigrated customers
**Severity:** Low
**Probability:** Low
**Description:** Bumping `MIN_CONNECTOR_VERSION` to `'1.1.0'` will trigger a version warning in `call_status()` for any customer whose connector is still on `1.0.0`. This is non-blocking but surfaces in the admin UI.
**Mitigation:** Acceptable per Slice 3 D3 decision. Warning is informational only. Only asi2000s.com is a known live customer; it will be upgraded before D3 completes, so no active warning should remain.
**Rollback:** If additional customers are discovered at `1.0.0` post-D3, bump can be reverted or customers upgraded individually.

---

### R5 — Connector zip includes unintended files
**Severity:** Low
**Probability:** Low
**Description:** Zip built from local `acb-site-connector/` directory. If dev artifacts, `.env` files, or test tokens exist in that directory, they ship in the zip.
**Mitigation:** Run leak check before zip build (Step 4I). Inspect zip contents with `unzip -l` before upload.
**Rollback:** Rebuild zip after removing offending files.

---

### R6 — `$post_id` variable out of scope at replacement line
**Severity:** High
**Probability:** Very Low
**Description:** The replacement uses `(int) $post_id`. If the method signature or local variable name differs, the interpolation will fail (PHP notice / undefined variable).
**Mitigation:** Read the full method context in `class-connector-publisher.php` around line 56 before editing. Confirm `$post_id` is the correct in-scope variable.
**Rollback:** PHP lint will catch this immediately if the variable is undefined and produces a fatal error. Fix variable name.

---

### R7 — asi2000s.com connector responds with version 1.0.0 after deploy (deploy failure)
**Severity:** Medium
**Probability:** Low
**Description:** If the plugin activation fails silently or the old version is cached, `call_status()` may still return `1.0.0`.
**Mitigation:** Run `wp plugin list` on asi2000s.com after activation to confirm version string. Also check `call_status()` from parent side (Step 4M).
**Rollback:** Re-run deploy steps; check PHP error log on asi2000s.com.

---

## Non-Risks (Explicitly Excluded)
- **Quota SQL warning**: pre-existing, not related to Slice 4
- **Hard-reject on version mismatch**: not in scope; version warning only
- **Scan payload contract**: future slice
- **DB schema changes**: none required

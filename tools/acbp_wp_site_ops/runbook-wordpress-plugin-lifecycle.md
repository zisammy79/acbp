# Runbook — WordPress Plugin Lifecycle

## Preconditions

- Run folder with `RUN_STATE.json`, `SECRET_HANDLING.md`, `NO_WRITE_CONFIRMATION.md`
- Access matrix completed
- Manual backup confirmed before any write (`MANUAL_BACKUP_CONFIRMED=true`)

## 1. Scan

Collect via best available path:

- WP-CLI: `wp plugin list --format=json`
- Admin REST: `GET /wp-json/wp/v2/plugins?context=edit`
- WC system status active plugin subset (discovery only)

Classify each plugin: WooCommerce, shipping, payment, SEO, cache, security, page builder, deprecated provider, unknown.

## 2. Recommend

For each business goal, emit recommendations with:

- action ID, slug, current/target state, risks, required access/secrets, rollback

Default blocked actions when secrets or access missing.

## 3. Install / activate (gated)

Requires: `WRITE_APPROVED`, `MANUAL_BACKUP_CONFIRMED`, `INSTALL_PLUGIN_APPROVED`

Paths:

- WP-CLI: `wp plugin install {slug} --activate`
- Admin REST: `POST /wp-json/wp/v2/plugins` with `{"slug":"...","status":"active"}` only after schema verification

## 4. Configure settings (not source code)

Requires: `CONFIGURE_PLUGIN_APPROVED`, known schema, before-values backup (redacted)

Channels: official plugin admin UI, documented REST, WP-CLI option update when schema known.

Never hand-edit serialized DB values.

## 5. Update

Requires: `UPDATE_PLUGIN_APPROVED`, staging compatibility check when available.

## 6. Deactivate (cutover)

Requires: replacement verified, `DEACTIVATE_PLUGIN_APPROVED`.

Keep plugin files for rollback.

## 7. Delete (cleanup — separate phase)

Requires: `DELETE_PLUGIN_APPROVED`, retention window, plugin backup, rollback no longer needs files.

## 8. Evidence

Save redacted scan, lifecycle plan, cutover report. No secrets in git.

## 9. Verify

- Stored config (REST/CLI)
- Public checkout render after cache purge or document `PARTIAL_CACHE_NOT_PURGED`

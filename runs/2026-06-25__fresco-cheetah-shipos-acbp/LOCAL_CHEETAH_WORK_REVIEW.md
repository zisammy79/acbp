# LOCAL_CHEETAH_WORK_REVIEW

**Reviewed path:** `~/Downloads/fresco/cheetah`  
**Status:** complete (read-only)  
**Date:** 2026-06-25

## Reviewed directories

| Path | Contents |
|------|----------|
| `runs/2026-06-23__cheetah-to-shipos-migration/` | Local staging migration (WP-CLI), evidence, rollback |
| `runs/2026-06-24__cheetah-to-shipos-production-cutover/` | Production REST discovery only |

## Reviewed files (non-secret summaries)

- `DISCOVERY.md`, `MIGRATION_PLAN.md`, `ROLLBACK.md`, `SHIPOS_MIGRATION_REPORT.md`
- `PROD_DISCOVERY.md` (production cutover folder)
- `.env.example`, `shipos-source-config-grep.txt`, `candidate-shipping-plugins.txt`
- `plugin-code-grep.txt`, shipping zone JSON filenames (not raw option dumps)

## Items intentionally ignored (may contain secrets)

- `options-cheetah.json`, `options-chita.json`, `options-datalogics.json`, `options-shipos-*.json`
- `db-before.sql`, `plugins-before.tgz`
- `wc-api-keys-*.json`, any `.env` / `.env.production` in that tree
- Raw JWT/token values in discovery docs (customer number cited in local doc treated as staging hint only)

## Reusable non-secret insights

| Topic | Insight |
|-------|---------|
| Old plugin | `cheetah-integration-wp` v0.0.102, rgbcode/RGB-Buzz, **not** Datalogics |
| Cheetah integration model | Extends `flat_rate` via `rgbc_handle_by_cheetah` — not standalone shipping class |
| Old option prefix | `rgbc_cheetah_setting_*` |
| Key options | `customer_number`, `customer_token`, `google_map_key`, `create_shipping_status`, `license_number` |
| Order meta | `rgbc_handle_by_cheetah`, `rgbc_pickup_location`, `rgbc_cheetah_*` shipment fields |
| Israel zone (staging + prod) | instance **14** home ₪39, instance **1** pickup ₪27 |
| ShipOS target | `wc-shipos-delivery` ≥ **3.1.1** |
| ShipOS option prefix | `dvsfw_*` (e.g. `dvsfw_license_key`, `dvsfw_google_maps_api_key`, `dvsfw_automatic_status`) |
| ShipOS REST (post-install, local) | `/wc/v3/shipos_settings`, `shipos_license_update`, `dvsfw_sync_pickup_locations` |
| Local staging result | PASS_WITH_LIMITATIONS; order #10681; Cheetah deactivated locally only |
| Local blockers | ShipOS license, expired Cheetah JWT (~2025-05), live shipment, Elementor checkout on prod |
| Working local commands | Docker `wp` via `fresco-local-wp`, zone eval rollback in `ROLLBACK.md` |
| Failed approaches | WC REST writes on HTTP staging without OAuth; blind production instance ID copy |

## Secret-handling notes

- Local staging customer number appeared in `DISCOVERY.md` — **not trusted for production**; recover from production DB/admin.
- All credential recovery must use redacted exports + `decode_wp_option.php --redact`.
- Store production secrets only in gitignored `.env.production` or `.secrets/fresco-shipos.env`.

## Migration implications

1. Production checkout is **Elementor** (not classic shortcode) — higher risk than local proof.
2. Production PHP **7.4.33** — verify ShipOS 3.1.1 compatibility before install.
3. Same zone instance IDs 1/14 as staging, but `rgbc_handle_by_cheetah` must be confirmed via WP-CLI/DB before disable.
4. Credential recovery requires **DB panel or wp-admin manual** — REST does not expose Cheetah options.
5. WP Admin REST **is** available on production (super admin) — viable install path **after** backup + secrets + approvals.

## Commands/scripts worth reusing

- Local rollback block in `ROLLBACK.md` (adapt `WP_PATH` for production WP-CLI when available)
- ShipOS option names from `shipos-source-config-grep.txt`
- Production discovery pattern from `runs/2026-06-24__cheetah-to-shipos-production-cutover/`

## Blockers already known (pre-run)

- ShipOS not on production
- Cheetah token likely expired
- No ShipOS license in env
- SSH `root@fresco.cafe` unreachable
- No live shipment / Elementor pickup UI test on production

## Effect on execution plan

- Skipped redundant rediscovery of plugin slugs, option names, and zone instance IDs.
- Confirmed Phase 2 REST discovery targets and field mapping for `DATA_MIGRATION_PLAN.md`.
- Did **not** authorize production writes — still dry-run.
- Prioritized DB/manual credential recovery over repeating local staging install.

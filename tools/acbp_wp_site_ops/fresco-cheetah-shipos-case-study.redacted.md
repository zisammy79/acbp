# Fresco Cheetah → ShipOS Case Study (redacted)

**Customer:** Fresco Cafe — `https://fresco.cafe`  
**Adapter:** Fresco-specific fixture + run `runs/2026-06-25__fresco-cheetah-shipos-acbp/`  
**Reusable core:** `tools/acbp_wp_site_ops/`

## Problem

RGB/Buzz `cheetah-integration-wp` v0.0.102 is active on production. ShipOS (`wc-shipos-delivery`) is not installed. Checkout uses Elementor at `/תשלום/`.

## Local staging proof (2026-06-23)

Local Docker clone validated:

- ShipOS 3.1.1 install + zone method migration  
- Test order #10681  
- Old Cheetah deactivated (not deleted)  
- Blockers: ShipOS license, fresh Cheetah token, live shipment, Elementor pickup UI on production  

## Production discovery (2026-06-25)

| Check | Result |
|-------|--------|
| Cheetah active | yes v0.0.102 |
| ShipOS | absent |
| Zone 1 home delivery | instance 14, ₪39 |
| Zone 1 pickup | instance 1, ₪27 |
| WP Admin REST | super admin; `/wp/v2/plugins` usable |
| WP-CLI / SSH | blocked from operator workstation |
| Cheetah options via REST | not exposed |

## Credential hints (schema only — production values not in repo)

| Old option | Purpose |
|------------|---------|
| `rgbc_cheetah_setting_customer_number` | Cheetah client number |
| `rgbc_cheetah_setting_customer_token` | JWT bearer (local copy expired ~2025-05) |
| `rgbc_cheetah_setting_google_map_key` | Pickup map |
| `dvsfw_license_key` | ShipOS license (target) |

## Outcome

**BLOCKED_NEEDS_SECRETS** — safe write path exists (WP Admin REST) but migration not executed: no backup approval, no ShipOS license, no fresh Cheetah token recovered from production.

## Next gate

1. Operator: UpdraftPlus backup + `MANUAL_BACKUP_CONFIRMED=true`  
2. Recover token via `DB_PANEL_CHEETAH_EXTRACTION.md` or fresh Cheetah issuance  
3. Provide `SHIPOS_LICENSE_KEY`  
4. Execute gated install/configure per runbook  

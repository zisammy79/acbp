# DATA_MIGRATION_PLAN — Cheetah → ShipOS (Fresco)

## A. Source data inventory

| Item | Value |
|------|-------|
| Old plugin | `cheetah-integration-wp` v0.0.102 |
| Option prefix | `rgbc_cheetah_setting_*` |
| Shipping | flat_rate instances **14** (home ₪39), **1** (pickup ₪27) zone 1 |
| Order meta | `rgbc_handle_by_cheetah`, `rgbc_pickup_location`, `rgbc_cheetah_*` |
| Credentials | present in DB (local staging); **not read on production** |
| Google Maps | `rgbc_cheetah_setting_google_map_key` — presence unknown on prod |

## B. Target data inventory

| Item | Value |
|------|-------|
| New plugin | `wc-shipos-delivery` ≥ 3.1.1 |
| Options | `dvsfw_license_key`, `dvsfw_shipos_token`, `dvsfw_google_maps_api_key`, `dvsfw_automatic_status`, pickup flags |
| REST (post-install) | `/wc/v3/shipos_settings`, license update routes |
| Manual UI | WooCommerce → Settings → Shipos Delivery |

## C. Field mapping

| Source (Cheetah) | Target (ShipOS) | Auto? |
|------------------|-----------------|-------|
| `rgbc_cheetah_setting_customer_number` | Cheetah carrier customer # | partial — verify prod value |
| `rgbc_cheetah_setting_customer_token` | Cheetah carrier token | **no** — likely refresh |
| sender name/phone/address | ShipOS business profile | manual in ShipOS cloud |
| pickup settings | `dvsfw_is_pickup`, map display prefs | partial |
| `rgbc_cheetah_setting_google_map_key` | `dvsfw_google_maps_api_key` | yes if key still valid |
| flat_rate:14 title/price | ShipOS home method ₪39 | zone migration step |
| flat_rate:1 title/price | ShipOS pickup ₪27 | zone migration step |
| `rgbc_cheetah_setting_create_shipping_status` | `dvsfw_automatic_status` | keep **disabled** until test |
| order shipment meta | preserve history | **no bulk rewrite** |

## D. Manual-only fields

- ShipOS license activation
- `dvsfw_shipos_token` (account link)
- ShipOS account connection (existing or new account)
- Cheetah carrier setup: connection name, customer number, **token** (required), pickup address
- Print format selection (thermal vs A4 8-label sheet)
- Order-status auto-change behavior (Fresco must confirm)
- Order sync statuses beyond default processing / בטיפול
- First manual shipment verification (WC Orders, order screen, ShipOS app, Shipments screen)
- Auto-shipment enablement (only after manual shipment + business approval)
- Sender/pickup business address in ShipOS account
- Elementor checkout pickup modal verification
- Label format / warehouse preferences

## E. Verification

| Field | Verify via |
|-------|------------|
| License | ShipOS admin + `shipos_license_update` REST |
| Zone methods | WC REST zones + browser checkout |
| Pickup UI | Manual `/תשלום/` with cart |
| Auto-shipment off | `dvsfw_automatic_status` = 0 / disabled |

## F. Rollback

1. Deactivate `wc-shipos-delivery`
2. Activate `cheetah-integration-wp`
3. Re-enable flat_rate instances 1 and 14; disable ShipOS methods
4. Restore option backup if configured
5. Purge LiteSpeed/Cloudflare cache
6. Browser-verify checkout

Evidence pattern: local `ROLLBACK.md` in `~/Downloads/fresco/cheetah/runs/2026-06-23__cheetah-to-shipos-migration/`

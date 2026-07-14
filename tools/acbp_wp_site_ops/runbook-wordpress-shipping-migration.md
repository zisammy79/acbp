# Runbook — WordPress Shipping Provider Migration

## Scope

Replace a shipping integration plugin (e.g. Cheetah RGB) with a new provider (e.g. ShipOS) while preserving customer-facing titles, prices, and checkout UX.

## Discovery

1. WC REST: `GET /wc/v3/shipping/zones` + per-zone methods  
2. Record instance IDs dynamically — **do not assume** staging IDs on production  
3. Note checkout type (classic shortcode vs Elementor)  
4. Old provider flags (e.g. `rgbc_handle_by_cheetah`) require WP-CLI or DB — WC REST does not expose them  

## Migration sequence

1. Backup DB + plugins  
2. Install/activate new provider plugin  
3. Configure license + carrier credentials (manual if no API)  
4. **Add** new shipping methods to target zone  
5. Verify checkout shows new rates  
6. **Disable** old methods (do not delete)  
7. Deactivate old plugin after verification  
8. Delete old plugin only after retention + `DELETE_PLUGIN_APPROVED`  

## Fresco Israel zone reference (production 2026-06-25)

| Instance | Method | Title | Cost |
|----------|--------|-------|------|
| 14 | flat_rate | שליח עד הבית | 39 |
| 1 | flat_rate | לנקודת איסוף… | 27 |

ShipOS will receive **new** instance IDs after install.

## Rollback

1. Reactivate old plugin  
2. Deactivate/disable ShipOS methods  
3. Re-enable old flat_rate instances  
4. Purge LiteSpeed/Cloudflare cache  
5. Browser-verify `/תשלום/`  

## Elementor checkout

Mandatory manual browser checklist — automated HTTP-only checks are insufficient for pickup map UX.

## Live shipment policy

No production shipment unless `SHIPOS_LIVE_TEST_APPROVED=true`.

## Manual ShipOS configuration (official guide)

When REST/CLI cannot configure ShipOS, follow the operator runbook:

`runs/2026-06-25__fresco-cheetah-shipos-rest-cutover/MANUAL_SHIPOS_ADMIN_CONFIGURATION.md`

Key official requirements:

- Connect Cheetah / צ׳יטה with customer number + **token** (mandatory)
- Configure Fresco pickup address and print format (thermal vs A4 8-label)
- Default sync status: processing / בטיפול — no extra statuses without Fresco approval
- Keep auto-shipment **disabled** until one manual shipment passes and business approves
- Verify shipment from WC Orders, order screen, and ShipOS app before enabling automation

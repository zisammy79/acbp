# SHIPPING_ZONE_MIGRATION_PLAN

**Zone:** ישראל (ID **1**) — discovered 2026-06-25

## Before (production current)

| Instance | Method | Title | Cost | Action |
|----------|--------|-------|------|--------|
| 14 | flat_rate | שליח עד הבית | 39.0 | Cheetah-linked — disable after ShipOS verify |
| 1 | flat_rate | לנקודת איסוף… | 27.0 | Cheetah-linked — disable after ShipOS verify |
| 7 | flat_rate | דואר רשום… | 21 | retain |
| 5 | free_shipping | איסוף עצמי | — | retain |
| 35 | free_shipping_per_product | Free Shipping | — | retain |

## After (target)

| Instance | Method | Title | Cost | Notes |
|----------|--------|-------|------|-------|
| *new* | shipos_delivery | שליח עד הבית | 39.0 | new instance ID — discover after install |
| *new* | shipos_delivery | לנקודת איסוף… | 27.0 | pickup map enabled |
| 14 | flat_rate | — | — | **disabled**, not deleted |
| 1 | flat_rate | — | — | **disabled**, not deleted |

Local staging reference: ShipOS instances **39** and **40** — **do not copy IDs to production**.

## Execution path

| Priority | Tool | This run |
|----------|------|----------|
| 1 | WP-CLI `wp eval` / shipping zone commands | blocked — no SSH |
| 2 | WC REST `POST /wc/v3/shipping/zones/1/methods` | not executed — needs write approval |
| 3 | wp-admin WooCommerce → Settings → Shipping | manual fallback |

## Rules

- Discover production instance IDs dynamically after ShipOS install
- Add ShipOS methods before disabling Cheetah flat_rate methods
- Never delete old methods in initial cutover
- Verify Elementor checkout displays rates before disabling old methods

## Rollback

Re-enable instances 1 and 14; disable ShipOS method instances; reactivate Cheetah plugin if deactivated.

## Status

**Planned only** — no zone mutations performed.

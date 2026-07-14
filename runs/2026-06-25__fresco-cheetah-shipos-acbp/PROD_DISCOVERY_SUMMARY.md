# PROD_DISCOVERY_SUMMARY

**Target:** https://fresco.cafe  
**Date:** 2026-06-25  
**Mode:** read-only (no writes, no orders)

## Target verification

| Check | Result |
|-------|--------|
| Site | Fresco — `https://fresco.cafe` |
| Public REST | HTTP 200 |
| Local staging? | No |

## Stack (WC system status)

| Component | Version |
|-----------|---------|
| WordPress | 6.9.4 |
| WooCommerce | 10.7.0 |
| PHP | 7.4.33 |
| Server | LiteSpeed / Cloudflare |
| Language | he_IL |

## Cheetah plugin

| Field | Value |
|-------|-------|
| Slug | `cheetah-integration-wp` |
| Version | 0.0.102 |
| Status | **active** |
| Vendor | rgbcode (RGB/Buzz Chita) |

## ShipOS plugin

| Field | Value |
|-------|-------|
| Slug | `wc-shipos-delivery` |
| Status | **not installed** |

## Israel shipping zone (zone 1)

| Instance | Method | Title | Cost | Enabled |
|----------|--------|-------|------|---------|
| 14 | flat_rate | שליח עד הבית | 39.0 | yes |
| 1 | flat_rate | לנקודת איסוף הקרובה לביתך, עד 3 ק"ג | 27.0 | yes |
| 7 | flat_rate | דואר רשום עד 1.75 ק"ג | 21 | yes |
| 5 | free_shipping | איסוף עצמי | — | yes |
| 35 | free_shipping_per_product | Free Shipping | — | yes |

Cheetah linkage (`rgbc_handle_by_cheetah`) not exposed via WC REST — inferred from local staging for instances 1 and 14.

## Checkout

| Check | Result |
|-------|--------|
| Path | `/תשלום/` |
| Empty cart | HTTP 302 → `/עגלת-קניות/` |
| Type | Elementor (per 2026-06-24 discovery; not classic shortcode) |

## REST notes

- No public `shipos`/`cheetah` custom routes (ShipOS not installed)
- WooCommerce REST authenticated successfully
- No order created

## Evidence files

- `evidence/prod-rest-routes.txt`
- `evidence/prod-wc-system-status.redacted.json`
- `prod-wc-shipping-zones.json`
- `prod-wc-shipping-zone-methods.json`
- `prod-checkout-http.txt`

## Discovery status

**PASS** (read-only discovery complete)

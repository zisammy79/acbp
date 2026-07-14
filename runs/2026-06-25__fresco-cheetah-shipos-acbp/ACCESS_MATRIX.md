# ACCESS_MATRIX

**Site:** https://fresco.cafe  
**Date:** 2026-06-25

| Access mode | Status | Read | Write | Notes |
|-------------|--------|------|-------|-------|
| Public REST | **available** | yes | no | `/wp-json/` HTTP 200 |
| WooCommerce REST | **available** | yes | limited | system status, zones; not plugin options |
| WordPress Admin REST | **available** | yes | possible* | Application Password; super admin; `/wp/v2/plugins` |
| WP-CLI | **blocked** | — | — | SSH `root@fresco.cafe` unreachable; `PROD_WP_PATH` unset |
| wp-admin manual | **available** | yes | yes* | Operator browser; WPS Hide Login |
| DB panel / phpMyAdmin | **unknown** | yes* | no* | Required for Cheetah token if UI masked |

\*Writes require explicit approval flags + backup — **not executed this run**.

## Capability summary

| Operation | Best path | This run |
|-----------|-----------|----------|
| Plugin scan | WP Admin REST | done |
| Plugin install | WP Admin REST or WP-CLI | planned; not executed |
| Plugin settings | wp-admin / WP-CLI / ShipOS REST post-install | blocked |
| Shipping zones discovery | WC REST | done |
| Shipping zone write | WP-CLI preferred; WC REST possible | not executed |
| Cheetah credentials | DB or wp-admin manual | blocked |
| Checkout verify | Browser + HTTP | HTTP only |

## Fresco-specific

- LiteSpeed + Cloudflare — cache purge may be required after cutover
- Elementor checkout `/תשלום/` — manual browser validation mandatory
- Caspit plugin — watch for REST/log fatals (noted in local staging)

## Decision

**Safe read path:** WC REST + WP Admin REST  
**Safe write path (when approved):** WP Admin REST for install/activate; configure via ShipOS admin or post-install WC routes  
**Blocked path:** WP-CLI from this workstation

# PLUGIN_LIFECYCLE_PLAN — Fresco

**Default mode:** dry-run  
**Generated from:** production discovery + `tools/acbp_wp_site_ops` fixture alignment

## Current state

| Plugin | Status | Criticality |
|--------|--------|-------------|
| cheetah-integration-wp | active 0.0.102 | critical — revenue path |
| wc-shipos-delivery | absent | target |

## Recommendations

| Action ID | Type | Slug | Target | Gates | Status |
|-----------|------|------|--------|-------|--------|
| fresco:install:wc-shipos-delivery | install_plugin | wc-shipos-delivery | active ≥3.1.1 | WRITE, BACKUP, INSTALL, SHIPOS_LICENSE | blocked |
| fresco:configure:wc-shipos-delivery | configure_plugin | wc-shipos-delivery | licensed + Cheetah carrier | WRITE, BACKUP, CONFIGURE, secrets | blocked |
| fresco:deactivate:cheetah-integration-wp | deactivate_plugin | cheetah-integration-wp | inactive | after checkout verify, DEACTIVATE | blocked |
| fresco:retain:cheetah-integration-wp | retain_for_rollback | cheetah-integration-wp | files kept 14d+ | — | planned |
| fresco:delete:cheetah-integration-wp | delete_plugin | cheetah-integration-wp | deleted | DELETE_PLUGIN_APPROVED + retention | deferred |

## Supporting plugins (retain)

- `cities-shipping-zones-for-woocommerce`
- `conditional-shipping-for-woocommerce`
- `wc-free-shipping-per-package`, `woo-free-shipping-per-product`

## Access required

| Action | Path |
|--------|------|
| Install/activate | WP Admin REST (available) or WP-CLI when SSH available |
| Configure | wp-admin ShipOS settings + optional `/wc/v3/shipos_*` post-install |
| Deactivate | WP Admin REST or wp-admin |

## Executor

```bash
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py recommend \
  --fixture tools/acbp_wp_site_ops/fixtures/fresco-cheetah-shipos.scan.sample.json
```

Apply mode **not run** — all actions blocked.

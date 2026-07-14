# PLUGIN_SCAN_REPORT (sample)

**Client:** Example  
**Site:** https://shop.example.com  
**Mode:** dry-run scan

## Summary

| Metric | Value |
|--------|-------|
| Plugins scanned | 42 |
| Active | 38 |
| Business-critical | 12 |
| Shipping/payment | 4 |

## Highlights

| Slug | Status | Class | Critical |
|------|--------|-------|----------|
| cheetah-integration-wp/cheetah-integration-wp | active | deprecated_shipping_provider | yes |
| wc-shipos-delivery/wc-shipos-delivery | inactive | shipping_provider | yes |
| woocommerce/woocommerce | active | woocommerce | yes |

## Evidence

`fixtures/fresco-cheetah-shipos.scan.sample.json`

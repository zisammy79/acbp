# DATA_MIGRATION_PLAN (sample)

## Field mapping (Cheetah → ShipOS)

| Source | Target | Auto |
|--------|--------|------|
| rgbc_cheetah_setting_customer_number | cheetah_carrier_customer_number | partial |
| rgbc_cheetah_setting_customer_token | cheetah_carrier_token | no — refresh required |
| rgbc_cheetah_setting_google_map_key | dvsfw_google_maps_api_key | yes if valid |
| flat_rate:14 | shipos home delivery ₪39 | manual zone step |
| flat_rate:1 | shipos pickup ₪27 | manual zone step |

## Manual-only

- ShipOS license activation UI  
- ShipOS account sender profile  
- Elementor checkout pickup modal verification  

## Rollback

Reactivate Cheetah; re-enable flat_rate 1 and 14; disable ShipOS methods.

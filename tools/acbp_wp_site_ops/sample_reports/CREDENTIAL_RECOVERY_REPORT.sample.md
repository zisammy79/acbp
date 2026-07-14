# CREDENTIAL_RECOVERY_REPORT (sample)

## Status

`BLOCKED_NEEDS_FRESH_CHEETAH_TOKEN`

## Paths tested

| Path | Result |
|------|--------|
| WC REST | cannot read plugin options |
| WP Admin REST | plugins list OK; no Cheetah settings route |
| wp-admin manual | not executed this run |
| DB panel | not executed — instructions generated |

## Recovered (redacted)

| Field | Status |
|-------|--------|
| CHEETAH_CUSTOMER_NUMBER | schema known; production value needs DB/manual |
| CHEETAH_TOKEN | not recovered |
| SHIPOS_LICENSE_KEY | missing |
| GOOGLE_MAPS_API_KEY | unknown |

## Next step

Operator: read-only SQL per `DB_PANEL_CHEETAH_EXTRACTION.md`; decode with `decode_wp_option.php --redact`; store in `.env.production` (gitignored).

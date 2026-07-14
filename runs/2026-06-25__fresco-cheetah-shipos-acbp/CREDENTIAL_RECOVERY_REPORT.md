# CREDENTIAL_RECOVERY_REPORT

**Status:** `BLOCKED_NEEDS_SECRETS`

## Operator action (preferred)

Do **not** paste credentials into reports or chat. Fill gitignored `.env.production` only.

See: `runs/2026-06-25__fresco-cheetah-shipos-rest-cutover/MISSING_OPERATOR_INPUTS.md`

```bash
cp .env.production.example .env.production
chmod 600 .env.production
# fill fields listed in MISSING_OPERATOR_INPUTS.md
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py check-inputs \
  --site fresco \
  --run-dir runs/2026-06-25__fresco-cheetah-shipos-rest-cutover \
  --env-file .env.production
```

## Access paths tested

| Path | Result |
|------|--------|
| WooCommerce REST | cannot read `rgbc_cheetah_setting_*` options |
| WordPress Admin REST `/wp/v2/settings` | site settings only — no Cheetah fields |
| WordPress Admin REST plugin routes | no Cheetah settings endpoint |
| wp-admin manual | instructions generated — not executed by agent |
| DB panel | instructions generated — not executed by agent |
| Local staging option dumps | **not imported** — schema hints only |

## Recoverable (schema)

| Field | Production status |
|-------|-------------------|
| Option names | known from local review |
| Customer number | **not confirmed** on production — recover via DB/manual |
| Cheetah token | **not recovered** — local JWT noted expired ~2025-05 |
| Google Maps key | unknown |
| ShipOS license | **missing** from env |

## Redacted presence

No raw values stored in this run folder.

## Next steps

1. Fill `.env.production` per `runs/2026-06-25__fresco-cheetah-shipos-rest-cutover/MISSING_OPERATOR_INPUTS.md`
2. Recovery guides if needed: `MANUAL_WP_ADMIN_CHEETAH_EXTRACTION.md` or `DB_PANEL_CHEETAH_EXTRACTION.md`
3. Decode exports: `php tools/acbp_wp_site_ops/decode_wp_option.php --redact`
4. Rerun `check-inputs` until `INPUT_CHECK_PASS`

## Cannot proceed to configure without

- `SHIPOS_LICENSE_KEY`
- `CHEETAH_TOKEN` (fresh)
- `CHEETAH_CUSTOMER_NUMBER` (production-verified)

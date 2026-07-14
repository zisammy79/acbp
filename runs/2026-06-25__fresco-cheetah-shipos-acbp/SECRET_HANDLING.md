# SECRET_HANDLING

## Rules (this run)

1. No secrets in git, markdown evidence, or terminal output in reports  
2. Raw discovery JSON redacted before retention (`redact_secrets.py`)  
3. Raw `.raw.json` evidence deleted after redaction  
4. Production secrets → `.env.production` or `.secrets/fresco-shipos.env` only (`chmod 600`)

## Redaction format

- `[present length=N]` for tokens/keys/passwords  
- First/last 3 chars only when explicitly needed for verification (not used this run)

## Env template

See repo root `.env.production.example` — copy to `.env.production` (gitignored).

## Credentials source

- WC + WP Admin REST: loaded from operator-local `~/Downloads/fresco/acbp/.env` for discovery only — **not committed**
- Cheetah production token: **not recovered** this run

## Files that must never be committed

`.env.production`, `.secrets/*`, SQL dumps, raw option exports, plugin archives with license data

## Tools

- `tools/acbp_wp_site_ops/redact_secrets.py`
- `tools/acbp_wp_site_ops/decode_wp_option.php --redact`

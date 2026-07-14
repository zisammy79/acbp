# NOTES

## Finalization summary (2026-06-18)

Parent implementation committed and deployed at `5774db0`. Live/local production checksums match. Month 1 delivery accounting reports **4/4** articles completed for customer 6 (June 2026). Tenant UAT passed 8/8 with Parent-side `fresco_owner` (`acbp_client_owner`, no `manage_options`).

## G0 / live baseline

| Item | Result |
|------|--------|
| Parent version | 2.1.0 |
| Parent `/ping` unauth | 401 |
| Fresco customer | ID 6, `https://fresco.cafe` |
| Connector live version | **1.1.0** (repo **1.2.0** not deployed) |
| `/acb-connector/v1/status` unauth | **401** on 5/5 cache-busted probes (2026-06-18 closure) |
| `/acb-connector/v1/publish` unauth | 401 |
| Stale customer row | ID 5 pending |

## Article inventory

| Slot | Run | Draft | Hash (prefix) |
|------|-----|-------|---------------|
| M1.1 | 1 | 10939 | `cc14bf6e…` |
| M1.2 | 2 | 10940 | `f1c3f01c…` |
| M1.3 | 3 | 10941 | `a9f64530…` |
| M1.4 | 4 | 10942 | `7f4b9991…` |

## Editorial

- **10939** (`מדריך: מארז טעימות קפה`): **APPROVED** — Hebrew, brief alignment, CTA to tasting-pack route, SEO/AEO and claim gates passed on Parent run 1.
- **10938** (weak connector-only artifact): **pending disposition** — SSH timeout; see `evidence/operator_connector_upload.md`.

## Blocker closure (2026-06-18)

- SSH diagnosis: **`SSH_TIMEOUT`** — `fresco.cafe` resolves to Cloudflare IPv4; port 22 times out (direct and via `po-m.site` jump). See `evidence/ssh_diagnosis.json`.
- `/status` protection: **5/5 → 401**, no tenant fields, `cf-cache-status: DYNAMIC`, `cache-control: no-store, private`. See `evidence/status_probe_final.json`.
- Connector enforcement on live **1.1.0**: **FAIL** — authenticated publish without Parent metadata created drafts `10943`–`10948`. See `evidence/connector_enforcement_live.json`.
- Manual upload artifact: `build/acb-site-connector-live-replacement-1.2.0.zip` (`ead430f8…`). Live basename verified: active `acb-site-connector-1.1.0/acb-site-connector.php`; inactive duplicate `acb-site-connector/acb-site-connector.php`. Prior artifacts targeted wrong directory (`acb-site-connector/` or flat archive).
- Deploy script patched for `ACB_SSH_OPTIONS` (e.g. `-4`); uncommitted locally.

## Incidents

1. Partial rsync (session 1) → HTTP 500; resolved via full deploy.
2. Deploy script `--delete` removed `acb-error-detector.php`; rollback succeeded; script now merge-only.
3. Fresco SSH repeatedly `Connection timed out` on port 22 (Cloudflare edge) — blocks connector deploy and 10938 disposition.
4. Month 1 seeded runs used CSV brief checksum; fixed via `brief_checksum` update allowance in `ACB_Article_Run::update`.
5. Enforcement probe on live 1.1.0 created drafts `10943`–`10948` — trash via operator when SSH/admin available.

## Deviations

- Connector child publication validator (v1.2.0) not live — **F2 incomplete**.
- Draft 10938 not marked superseded on Fresco — operator action required.
- Featured images optional for M1 articles per pipeline manifest policy.

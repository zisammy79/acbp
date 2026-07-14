# NOTES — M1.2 Quality Generation

## Q0 baseline (read-only, live)

| Item | Value |
|------|-------|
| Branch | `feature/fresco-lighthouse-completion` |
| Commit | `5774db0` |
| Customer ID | 6 (`https://fresco.cafe`) |
| Parent | `https://po-m.site` |
| Connector | v1.2.0 |
| M1.2 run | 2 |
| Draft post | 10940 |
| Word count (shallow) | 304 |
| June delivery | 0/4 |
| `image_provider` | openai (Parent); stock keys present (`open_stock_provider_available=true`) |
| Draft read-back (unauth) | `acb_readback_auth_required` |

Evidence: `evidence/q0_baseline_live.json`

## Customer-site guard

Mandatory guard runs before research/generation in `ACB_Customer_M12_Pipeline::execute()`.

Live guard-only (`ACB_GUARD_ONLY=1`): **PASS** — scan/publication/connector targets all `fresco.cafe`.

Artifact persisted in run artifacts as `customer_site_guard`.

## Generation attempt (dry-run)

After guard + research packet:

- LLM invoked (anthropic → expansion retry)
- Blocked: `acb_generation_too_short` (471 words < 800)
- Hebrew review, images, draft update, authenticated read-back **not reached**

Evidence: `evidence/m12_generation_dry_run.json`

## Residual blockers

1. Parent `power_model` misconfigured globally (`claude-sonnet-4-20250514`); customer generator now scopes per-provider defaults but output still below 800 words after one expansion pass.
2. Stock image path not exercised (blocked at generation).
3. Authenticated read-back wired but not verified end-to-end on draft 10940 in this slice.
4. Delivery remains 0/4.

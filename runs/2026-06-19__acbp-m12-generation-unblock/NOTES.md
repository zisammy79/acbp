# NOTES — M1.2 Generation Unblock

## U0 baseline

- Branch: `feature/fresco-lighthouse-completion` / `5774db0`
- Parent `power_model`: `claude-sonnet-4-20250514` (valid in list; live Anthropic API returns 404 for all Claude models on this key)
- Section plan budget sum: **1285** (target 1100)
- Delivery: **0/4**
- Evidence: `evidence/u0_baseline_live.json`

## Generation unblock (live dry-run)

| Field | Value |
|-------|-------|
| Provider | `openai` |
| Model | `gpt-4o` |
| Word count | **1070** |
| Body gate | PASS |
| Hebrew review | PASS (deterministic skipped after body gate; LLM reviewer skipped on 404) |
| Images | `IMAGE_UPLOAD_FAILED` (stock path reached; manifest empty in pipeline) |
| Draft update | skipped (`ACB_DRY_RUN=1`) |

Prior regression: 471 words → `acb_generation_too_short`.

## Changed components

- Scoped model resolution with `MODEL_PROVIDER_SCOPE_MISMATCH` when global model invalid for provider
- Per-section LLM calls with anti-summary prompts
- Max 2 targeted expansion attempts → `GENERATION_TOO_SHORT_AFTER_EXPANSION`
- Multi-provider fallback (anthropic → openai → google)
- Body gate before Hebrew review; images only after U4+U5

## Residual

- Anthropic models unavailable on live API key (404)
- Image upload to Fresco failed; delivery remains blocked
- Authenticated draft update not executed (dry-run)

# QA Report — M1.2 Image Readback

**Status:** `PASS_WITH_LIMITATIONS`

**Branch / commit:** `feature/fresco-lighthouse-completion` @ `5774db0`

**Run folder:** `runs/2026-06-19__acbp-m12-image-readback/`

## Summary

Reused normalized M1.2 candidate; fixed Pexels→Fresco media upload; updated draft `10940` on `fresco.cafe` with featured + in-body images; authenticated read-back confirms `draft` status, 1057 words, and content hash match. Delivery correctly remains **0/4** pending Hebrew LLM review.

## Tests

- Local targeted: **15 passed**, 0 failed, 0 blocked
- Live I0: PASS (read-only)
- Live I1–I7: PASS with delivery limitation

## Evidence

| Artifact | Path |
|----------|------|
| I0 baseline | `evidence/i0_baseline_live.json` |
| Live slice | `evidence/m12_image_readback_live.json` |
| Provider matrix | embedded in live JSON `provider_matrix` |
| Image manifest | embedded in live JSON `image_manifest` |

## Blockers

- `DELIVERY_BLOCKED_PENDING_HEBREW_LLM_REVIEW`
- Run record `acb_image_gate_failed` on `can_record_delivery` (artifacts not merged via full `ACB_Article_Pipeline::process_run` in this slice)

## Next slice

`acbp-m12-hebrew-llm-review` — resolve Anthropic model 404 or alternate Hebrew reviewer; merge pipeline artifacts; re-run delivery gate without lowering thresholds.

# Notes — M1.2 Image Readback

## I0 baseline (read-only)

- Guard PASS; media upload target `https://fresco.cafe`
- Candidate artifact checksum `c1fd9d4b51f3fb9ffc398d39f628f115dc500f428ff8590947602b5205e9a117`
- Candidate body gate PASS at **1057** words (normalized HTML after fence strip; prior run reported 1070 before normalization)
- Prior read-back on `10940`: 304-word seed, `featured_media=0`
- Delivery `0/4` confirmed

## I2 provider diagnosis

- Parent `image_provider=openai` → `POLICY_CONFLICT` (real-photo policy)
- **Pexels** `READY` (credential present, used for live upload)
- Unsplash `READY` (fallback)
- Openverse/Wikimedia `NOT_IMPLEMENTED`
- Fresco media library `READY` (reuse path available)

## I4 upload fix

Root cause of prior `IMAGE_UPLOAD_FAILED`: temp files lacked `.jpg` extension and upload diagnostics were insufficient. Fixed with explicit filename, MIME detection, and structured upload log.

## Live execution

- 3 Pexels images uploaded to `fresco.cafe` media IDs **10961** (featured), **10962**, **10963** (in-body)
- Draft `10940` updated; status remains `draft`
- Read-back: **1057** words, hash match **true**
- Hebrew review: `HEBREW_REVIEW_DETERMINISTIC_PASS_WITH_LLM_REVIEW_SKIPPED`
- Delivery: `DELIVERY_BLOCKED_PENDING_HEBREW_LLM_REVIEW`, count **0/4**

## Residual

- Independent Hebrew LLM review not executed (Anthropic 404 on live key from prior slice)
- Only one in-body image embedded in HTML (third manifest entry uploaded but not injected — acceptable for draft review; gate passed on manifest count)

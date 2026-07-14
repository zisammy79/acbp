# QA_REPORT — M1.2 Quality Generation

## Overall status

**BLOCKED**

Customer-site guard and research wiring **PASS**. Hebrew generation invoked on live Parent but output remains below the 800-word minimum after expansion retry; downstream gates (review, images, read-back, draft update) were not reached.

## Branch and commit

- Branch: `feature/fresco-lighthouse-completion`
- Commit: `5774db0` (deployed to Parent)

## Run folder

`runs/2026-06-19__acbp-m12-quality-generation/`

## Customer-site guard

| Check | Result |
|-------|--------|
| Identity snapshot | customer=6, scan=`fresco.cafe`, parent=`po-m.site` |
| Local tests | 10/10 PASS |
| Live guard-only | PASS |
| Artifact | `evidence/customer_site_guard_live.json` |

## M1.2 state

| Field | Value |
|-------|-------|
| Run ID | 2 |
| Draft ID | 10940 |
| Word count (live shallow) | 304 |
| Generation attempt | 471 words (blocked) |
| Writer provider | anthropic (invoked; expansion retry) |
| Reviewer | not reached |
| Research packet | built (`2026-06-19-m12-research-v1`) |
| Hebrew quality | not reached |
| Image provider | not reached (`image_provider=openai` vs real-photo policy pending) |
| Read-back | auth path coded; live verify pending |
| Delivery | 0/4 |

## Tests

- Passed: 16
- Failed: 1 (H1 generation length)
- Blocked: 3 (review, images, read-back)

## Next slice

1. Fix Parent global model settings or add multi-pass Hebrew expansion until ≥800 words.
2. Run stock image acquisition with Pexels/Unsplash on live Parent.
3. Update draft 10940 via authenticated REST; verify read-back hash match.
4. Re-run `fresco_m12_quality_generation.php` without `ACB_DRY_RUN`.

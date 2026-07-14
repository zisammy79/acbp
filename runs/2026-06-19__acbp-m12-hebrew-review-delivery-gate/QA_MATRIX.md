# QA Matrix — Hebrew Review / Delivery Gate

| # | Case | Status |
|---|------|--------|
| 1 | Reviewer fallback Anthropic→OpenAI | executed PASS |
| 2 | Invalid global power_model not used | executed PASS |
| 3 | Reviewer uses read-back hash | executed PASS |
| 4 | Writer/reviewer IDs differ | executed PASS |
| 5 | Critical Hebrew issue blocks delivery | executed PASS |
| 6 | Passing Hebrew removes Hebrew blocker | executed PASS |
| 7 | Merged image manifest visible | executed PASS |
| 8 | No stale `acb_image_gate_failed` | executed PASS (rerun) |
| 9 | Missing manifest fails | executed PASS |
| 10 | Read-back hash mismatch blocks | executed PASS |
| 11 | Publish policy blocks draft | executed PASS |
| 12 | Client-review-ready vs delivery | executed PASS |
| 13 | Unused extra media non-blocking | executed PASS |
| 14 | Run 2 / post 10940 only | executed PASS |
| 15 | 0/4 unless all gates pass | executed PASS |
| H0 | Read-only baseline | executed PASS |
| H2 | Hebrew LLM on read-back | executed PASS (rerun) |
| H3 | Artifact merge | executed PASS |
| H5 | Delivery re-eval | executed PASS |

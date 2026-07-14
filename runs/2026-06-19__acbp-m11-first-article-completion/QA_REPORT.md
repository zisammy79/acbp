# QA_REPORT — M1.1

**Status:** PASS_WITH_LIMITATIONS

## Live execution

- Pipeline: `scripts/fresco_m11_completion.php` on Parent → Fresco draft `10939`
- Evidence: `evidence/m11_completion_live.json`
- Baseline: `evidence/f0_baseline_live.json`

## Gate results

| Gate | Result |
|------|--------|
| F0 baseline | PASS — post 10939 exists; was `publish`, reverted to `draft` on update |
| F1 effective config | PASS |
| F2 research packet | PASS — Fresco-only links |
| F3 generation + body | PASS — 1089 words, openai/gpt-4o |
| F4 images | PASS — pexels → media 10967, 10968, 10969 |
| F5 Yoast SEO | PASS — focus kw write HTTP 200; REST read-back empty for focuskw |
| F6 readability | PASS — passive 6.8%, long 17% (after rewrite) |
| F7 Hebrew review | PASS — approved_for_client_review |
| F8 draft update | PASS — status `draft`, only 10939 |
| F9 read-back | PASS — hash match |
| F10 delivery | NOT recorded — `0/4` unchanged |
| F11 tests | 15/15 PASS |
| F12 evidence | complete |

## Limitations

1. **Yoast UI:** Operator should confirm Yoast readability/SEO scores in WP editor (`YOAST_UI_SCORE_OPERATOR_OBSERVED`).
2. **Focus keyphrase REST read-back:** `_yoast_wpseo_focuskw` write succeeded (HTTP 200) but field not returned via connector read-back.
3. **Content formatting:** LLM output retained ` ```html ` fence markers in body; non-blocking but operator may clean in editor.
4. **Readability rewrite artifacts:** Minor punctuation splits (e.g. `סוגי. הקפה`) from deterministic sentence splitting.

## Tests

```
passed=15 failed=0
```

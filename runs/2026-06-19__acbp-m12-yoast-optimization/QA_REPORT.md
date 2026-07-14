# QA_REPORT — M1.2 Yoast Optimization

Status: **PASS_WITH_LIMITATIONS**

## Local tests

Command: `php scripts/test_m12_yoast_optimization.php`  
Result: **15/15 pass**

## Live gates

| Gate | Result |
|------|--------|
| Y0 baseline | pass (read-only) |
| Y1 metadata | pass |
| Y2 SEO gate | pass (after update) |
| Y3 readability | pass (ACB deterministic) |
| Y4 rewrite | 19 sentence-level changes |
| Y5 Hebrew review | pass (`openai` / `gpt-4o`) |
| Y6 draft update | post `10940`, status `draft` |
| Y7 read-back | pass, 1063 words |
| Y8 delivery | `delivery_allowed`; accounting **not** recorded (`0/4`) |

## Readability

| Metric | Operator before | ACB before | ACB after |
|--------|-----------------|------------|-----------|
| Passive voice | 15.6% | 6.4% | 4.1% |
| Long sentences | 28.9% | 37.2% | 11.3% |

## Limitation

Yoast UI green status not read from API — operator must confirm Passive voice ≤10% and Sentence length ≤25% in WP editor (`YOAST_UI_SCORE_OPERATOR_OBSERVED`).

## Evidence

- `evidence/y0_baseline_live.json`
- `evidence/live_run_full.json`

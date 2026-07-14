# TRACE_INDEX — M1.2 Generation Unblock

## Run

`runs/2026-06-19__acbp-m12-generation-unblock/`

## Evidence

| File | Description |
|------|-------------|
| `evidence/u0_baseline_live.json` | U0 Parent settings, model resolution, section plan checksum |
| `evidence/m12_generation_unblock_live.json` | Live dry-run: generation 1070w, body/review pass, image block |

## Code

| Component | Path |
|-----------|------|
| Model resolution | `includes/customers/class-acb-customer-model-resolution.php` |
| Section plan | `includes/customers/class-acb-customer-article-section-plan.php` |
| Body gate | `includes/customers/class-acb-customer-article-body-gate.php` |
| Generator | `includes/customers/class-acb-customer-article-generator.php` |
| Tests | `scripts/test_m12_generation_unblock.php` |
| Live harness | `scripts/fresco_m12_generation_unblock.php` |

## Key live metrics

- Resolved runtime: `openai` / `gpt-4o`
- Section plan target: 1100 (budget sum 1285)
- Final word count: 1070
- `GENERATION_TOO_SHORT_AFTER_EXPANSION`: not triggered

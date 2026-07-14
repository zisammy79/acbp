# M1.1 Persona — Trace Index

| Artifact | Path |
|----------|------|
| Baseline (S0, pre-mutation) | `evidence/baseline_readback.json` |
| SEO/AEO/reader confirmation | `evidence/m11_seo_aeo_reader_confirmation.json` |
| Persona diagnosis before | `evidence/persona_diagnosis_before.json` |
| Persona diff | `evidence/persona_diff.json` |
| Persona gate after | `evidence/persona_gate_result.json` |
| Readability | `evidence/readability_result.json` |
| Hebrew review | `evidence/hebrew_review_result.json` |
| Draft update | `evidence/draft_update_response.json` |
| Read-back | `evidence/readback_response.json` |
| Yoast UI checklist | `evidence/yoast_ui_checklist.json` |
| Live run output | `evidence/m11_persona_live.json` |
| Tests | `evidence/tests.txt` |

## Scripts

- `scripts/fresco_m11_s0_baseline.php`
- `scripts/fresco_m11_persona.php`
- `scripts/test_m11_persona_seo_aeo.php`

## Code

- `includes/customers/class-acb-brand-persona-config.php`
- `includes/customers/class-acb-brand-persona-gate.php`
- `includes/customers/class-acb-brand-persona-rewrite.php`
- `includes/customers/class-acb-aeo-reader-gate.php`
- `includes/customers/class-acb-customer-m11-persona-pipeline.php`

# M1.1 Persona / Soul Layer — PLAN

## Steps

1. S0 — Baseline read-back (no mutation)
2. S1 — `m11_seo_aeo_reader_confirmation.json`
3. S2 — Persona diagnosis artifact
4. S3 — Minimal persona rewrite + diff artifact
5. S4 — Persona gate (`ACB_Brand_Persona_Gate`)
6. S5 — Re-run SEO, AEO, readability, Hebrew (persona-aware), image/link guards
7. S6 — Update draft `10939` only (`draft`)
8. S7 — Authenticated read-back
9. S8 — Yoast UI checklist (operator)
10. S9 — Targeted tests (`scripts/test_m11_persona_seo_aeo.php`)
11. S10 — Evidence under `evidence/`

## Verification ladder

1. Local PHP tests
2. Deploy Parent plugin
3. `fresco_m11_s0_baseline.php` (read-only)
4. `fresco_m11_persona.php` (mutating, scoped)

## Rollback

Revert Parent plugin backup; restore draft content hash from `evidence/s0_baseline_live.json` if needed.

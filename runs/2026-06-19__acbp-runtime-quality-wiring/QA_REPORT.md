# QA_REPORT

## Status

`PASS_WITH_LIMITATIONS`

Parent settings now reach `ACB_Article_Pipeline`. M1.2 correctly blocks at word-count gate. June delivery accounting corrected from 4/4 to 0/4. Image/orchestrator wiring remains next slice.

## Evidence

- `evidence/m12_verification_live.json`
- Local: `scripts/test_article_pipeline_gates.php` — 8/8 PASS

## M1.2 outcome

**Outcome A — blocks correctly.** Pipeline enforced `min_word_count=800`; M1.2 content measured 304 words; publication authorization and delivery blocked.

## Delivery correction

Prior counted completions for runs 1–4 marked `corrected` with correction records preserved. `articles_completed` June 2026: **0**.

## Limitations

- Live deploy applied via SCP to Parent plugin path (not full tar artifact).
- Image gate not exercised on M1.2 live pass because word-count gate failed first (expected).
- Connector read-back for draft posts requires authenticated access; delivery remains blocked until read-back path available.

## Next gate

Wire stock image pipeline into customer path or orchestrator for M1.2 regen after content depth fix.

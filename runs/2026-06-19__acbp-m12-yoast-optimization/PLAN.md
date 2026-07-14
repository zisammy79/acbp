# PLAN — M1.2 Yoast Optimization

## Implementation

1. `ACB_Yoast_SEO_Gate` — metadata model + SEO checks
2. `ACB_Yoast_Readability_Gate` — Hebrew heuristics + LLM minimal rewrite
3. `ACB_Connector_Readback` — Yoast meta read/write, post `10940` scope guard
4. `ACB_Customer_M12_Yoast_Pipeline` — Y0–Y8 orchestration
5. Delivery evidence + accounting — Yoast gates block delivery
6. Scripts: `fresco_m12_y0_yoast_baseline.php`, `fresco_m12_yoast_optimization.php`
7. Tests: `scripts/test_m12_yoast_optimization.php` (15 cases)

## Verification ladder

1. Local PHP tests
2. Y0 read-only on Parent (`wp eval-file`)
3. Live Y1–Y8 with Fresco credentials
4. Operator Yoast UI confirmation if API scores unavailable

## Rollback

Revert draft `10940` content hash from prior Hebrew-review slice evidence if rewrite regresses quality.

# Trace Index — M1.2 Image Readback

| Ref | Path | Description |
|-----|------|-------------|
| T1 | `runs/2026-06-19__acbp-m12-generation-unblock/` | Prior generation-unblock run |
| T2 | `scripts/evidence/m12_candidate_1070.json` | Deployed candidate artifact |
| T3 | `includes/customers/class-acb-customer-m12-image-readback-pipeline.php` | Slice orchestrator |
| T4 | `includes/customers/class-acb-customer-stock-images.php` | Stock provider + upload |
| T5 | `includes/customers/class-acb-m12-candidate-loader.php` | Candidate loader |
| T6 | `includes/customers/class-acb-connector-readback.php` | Upload + read-back REST |
| T7 | `scripts/fresco_m12_i0_baseline.php` | I0 harness |
| T8 | `scripts/fresco_m12_image_readback.php` | Live harness |
| T9 | `scripts/test_m12_image_readback.php` | 15-case local matrix |
| E1 | `evidence/i0_baseline_live.json` | I0 live output |
| E2 | `evidence/m12_image_readback_live.json` | I1–I7 live output |

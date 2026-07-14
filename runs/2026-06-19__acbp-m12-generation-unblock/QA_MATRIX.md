# QA_MATRIX — M1.2 Generation Unblock

| # | Case | Harness | Status |
|---|------|---------|--------|
| 1 | Scoped model ignores invalid global | `test_m12_generation_unblock.php` | PASS |
| 2 | Provider/model mismatch handled | `test_m12_generation_unblock.php` | PASS |
| 3 | Section budget sum >= 900 | `test_m12_generation_unblock.php` | PASS |
| 4 | Valid section budget in range | `test_m12_generation_unblock.php` | PASS |
| 5 | 471-word candidate fails | `test_m12_generation_unblock.php` | PASS |
| 6 | 800+ word candidate passes body gate | `test_m12_generation_unblock.php` | PASS |
| 7 | Missing direct answer fails | `test_m12_generation_unblock.php` | PASS |
| 8 | Missing CTA fails | `test_m12_generation_unblock.php` | PASS |
| 9 | po-m.site internal link fails | `test_m12_generation_unblock.php` | BLOCKED |
| 10 | Non-Fresco product link fails | `test_m12_generation_unblock.php` | PASS |
| 11 | Writer ≠ reviewer | architecture | PASS |
| 12 | Images skipped until body passes | pipeline order | PASS |
| 13 | Empty image manifest blocks | `test_m12_generation_unblock.php` | BLOCKED |
| 14 | Draft update skipped on dry-run | live run | PASS |
| 15 | Delivery 0/4 | `u0_baseline_live.json` | PASS |
| L1 | Live generation >= 800 words | `m12_generation_unblock_live.json` | PASS (1070) |
| L2 | Live body gate | evidence | PASS |
| L3 | Live Hebrew review | evidence | PASS |

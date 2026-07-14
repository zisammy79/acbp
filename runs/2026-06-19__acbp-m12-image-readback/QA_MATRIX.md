# QA Matrix — M1.2 Image Readback

| # | Case | Harness | Expected | Actual | Status |
|---|------|---------|----------|--------|--------|
| 1 | Media target fresco.cafe | `test_m12_image_readback.php` | PASS | PASS | executed |
| 2 | Media target po-m.site | `test_m12_image_readback.php` | FAIL `WRONG_MEDIA_TARGET_BLOCKED` | PASS | executed |
| 3 | OpenAI vs real-photo | `test_m12_image_readback.php` | POLICY_CONFLICT | PASS | executed |
| 4 | Empty manifest | `test_m12_image_readback.php` | FAIL | PASS | executed |
| 5 | Placeholder manifest | `test_m12_image_readback.php` | FAIL | PASS | executed |
| 6 | Valid stock manifest | `test_m12_image_readback.php` | PASS | PASS | executed |
| 7 | Missing media ID | `test_m12_image_readback.php` | FAIL | PASS | executed |
| 8 | Wrong host media | `test_m12_image_readback.php` | BLOCK | PASS | executed |
| 9 | Body gate fail skips update | `test_m12_image_readback.php` | BLOCK delivery | PASS | executed |
| 10 | Guard fail blocks | `test_m12_image_readback.php` | BLOCK | PASS | executed |
| 11 | Draft status preserved | live `fresco_m12_image_readback.php` | `draft` | `draft` | executed |
| 12 | Hash mismatch blocks delivery | `test_m12_image_readback.php` | BLOCK | PASS | executed |
| 13 | <800 words blocks delivery | `test_m12_image_readback.php` | BLOCK | PASS | executed |
| 14 | Hebrew skip → 0/4 | live + test | 0/4 | 0/4 | executed |
| 15 | Only 10940 touched | pipeline constants + live | 10940 only | 10940 only | executed |
| I0 | Read-only baseline | `fresco_m12_i0_baseline.php` | no mutation | no mutation | executed |
| I1 | Customer + media guard | live pipeline | PASS | PASS | executed |
| I2 | Provider matrix | live evidence | matrix | matrix | executed |
| I3 | Image manifest | live evidence | 3 entries | 3 entries | executed |
| I4 | Fresco upload | live evidence | HTTP 2xx | 10961-10963 | executed |
| I5 | Draft update | live evidence | post 10940 | post 10940 | executed |
| I6 | Read-back | live evidence | hash match | true | executed |
| I7 | Delivery accounting | live evidence | 0/4 blocked | 0/4 | executed |

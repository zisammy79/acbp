# QA_MATRIX — M1.2 Quality Generation

| # | Case | Harness | Expected | Actual | Status |
|---|------|---------|----------|--------|--------|
| G1 | Fresco scan URL passes | `test_customer_site_guard.php` | pass | pass | PASS |
| G2 | Parent scan URL fails | `test_customer_site_guard.php` | `WRONG_SITE_SCAN_BLOCKED` | blocked | PASS |
| G3 | Product URL from po-m.site fails | `test_customer_site_guard.php` | blocked | blocked | PASS |
| G4 | Internal link from po-m.site fails | `test_customer_site_guard.php` | blocked | blocked | PASS |
| G5 | Publication target po-m.site fails | `test_customer_site_guard.php` | blocked | blocked | PASS |
| G6 | Connector not fresco.cafe fails | `test_customer_site_guard.php` | blocked | blocked | PASS |
| G7 | Citation marked external allowed | `test_customer_site_guard.php` | pass | pass | PASS |
| G8 | Costa Rica benchmark input allowed | `test_customer_site_guard.php` | pass | pass | PASS |
| G9 | Parent image as customer data blocked | `test_customer_site_guard.php` | blocked | blocked | PASS |
| G10 | Live guard before generation | `fresco_m12_quality_generation.php` + `ACB_GUARD_ONLY=1` | pass | pass | PASS |
| P1 | 300-word article fails | `test_article_pipeline_gates.php` | fail | fail | PASS |
| P2 | 850-word article passes | `test_article_pipeline_gates.php` | pass | pass | PASS |
| P3 | Empty image manifest fails | `test_article_pipeline_gates.php` | fail | fail | PASS |
| P4 | Valid stock manifest passes | `test_article_pipeline_gates.php` | pass | pass | PASS |
| R1 | Research packet non-empty | live dry-run evidence | structured packet | packet built | PASS |
| R2 | Unresolved facts marked | live dry-run evidence | unresolved list | present | PASS |
| H1 | Hebrew generation ≥800 words | live dry-run | ≥800 | 471 | FAIL |
| H2 | Hebrew review artifact | live dry-run | exists | not reached | BLOCKED |
| I1 | Image acquisition | live dry-run | pass or precise blocker | not reached | BLOCKED |
| RB1 | Authenticated read-back | live | success | not reached | BLOCKED |
| D1 | Delivery accounting 0/4 | q0 baseline | 0/4 | 0/4 | PASS |

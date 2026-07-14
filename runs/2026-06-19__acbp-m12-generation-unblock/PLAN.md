# PLAN — M1.2 Generation Unblock

## Gates

| Gate | Deliverable |
|------|-------------|
| U0 | Read-only baseline (`fresco_m12_u0_baseline.php`) |
| U1 | `ACB_Customer_Model_Resolution` |
| U2 | `ACB_Customer_Article_Section_Plan` |
| U3 | Section-budget writer in `ACB_Customer_Article_Generator` |
| U4 | `ACB_Customer_Article_Body_Gate` before review |
| U5 | Hebrew review after body gate |
| U6+ | Images/read-back only if body passes (next slice) |

## Verification

```bash
php scripts/test_m12_generation_unblock.php
ACB_DRY_RUN=1 wp eval-file scripts/fresco_m12_generation_unblock.php
```

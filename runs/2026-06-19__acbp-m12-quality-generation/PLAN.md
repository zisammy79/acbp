# PLAN — M1.2 Quality Generation

## Gates

| Gate | Action |
|------|--------|
| Q0 | Read-only baseline (`fresco_m12_q0_baseline.php`) |
| Q0.5 | `ACB_Customer_Site_Guard` before research/generation |
| Q1 | Research packet from Fresco brief + scan + knowledge |
| Q2 | Hebrew generation via configured LLM |
| Q3 | Independent Hebrew review |
| Q4 | Stock images (policy conflict if AI-only) |
| Q5 | Authenticated read-back |
| Q6 | Draft 10940 update only |
| Q7 | Targeted unit + live scripts |
| Q8 | Evidence under `evidence/` |

## Changed paths

- `includes/customers/class-acb-customer-site-guard.php` (new)
- `includes/customers/class-acb-customer-m12-pipeline.php` (new)
- `includes/customers/class-acb-customer-research-packet.php` (new)
- `includes/customers/class-acb-customer-article-generator.php` (new)
- `includes/customers/class-acb-customer-hebrew-review.php` (new)
- `includes/customers/class-acb-customer-stock-images.php` (new)
- `includes/customers/class-acb-connector-readback.php` (auth + upload)
- `autonomous-content-bot.php` (requires)
- `scripts/test_customer_site_guard.php` (new)
- `scripts/fresco_m12_quality_generation.php` (new)
- `scripts/fresco_m12_q0_baseline.php` (new)

## Verification

```bash
php scripts/test_customer_site_guard.php
php scripts/test_article_pipeline_gates.php
ACB_GUARD_ONLY=1 wp eval-file scripts/fresco_m12_quality_generation.php
```

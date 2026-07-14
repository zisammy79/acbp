# PLAN

1. Add `ACB_Article_Pipeline_Config` resolver + gate evaluators.
2. Patch `ACB_Article_Pipeline::process_run` to snapshot settings and enforce gates.
3. Add `ACB_Connector_Readback` for delivery verification.
4. Patch `ACB_Delivery_Accounting::record_article_delivery` + `reconcile_month`.
5. Add `scripts/test_article_pipeline_gates.php` unit fixtures.
6. Deploy to live Parent; run `scripts/fresco_m12_verification.php`.
7. Record evidence; do not regenerate M1.1/M1.3/M1.4.

## Verification

```bash
php scripts/test_article_pipeline_gates.php
php -l includes/customers/class-acb-article-pipeline*.php
ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_verification.php
```

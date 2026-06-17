# QA_MATRIX

| case | harness | expected | actual | mutation | status | evidence |
|------|---------|----------|--------|----------|--------|----------|
| Parent PHP lint | `php -l` | pass | pass | 0 | PASS | smoke |
| Connector PHP lint | `php -l acb-site-connector` | pass | pass | 0 | PASS | smoke |
| Publication bypass | live `ACB_Publication_Gate::validate_publish` | `acb_publish_unauthorized` | `acb_publish_unauthorized` | 0 | PASS | live eval |
| Disposable bypass | `lighthouse-gate-check.php` | blocked | `bypass_blocked:true` | 0 | PASS | docker |
| Disposable pipeline | `lighthouse-gate-check.php` | pass | `pipeline_ok:true` | 1 run row | PASS | docker |
| Product work accounting | `lighthouse-gate-check.php` | not counted | `product_not_counted_as_article:true` | 1 delivery row | PASS | docker |
| Gold dry-run | `fresco_lighthouse_article_run.php` DRY_RUN | success | run_id 6 | 0 remote | PASS | docker |
| Gold live draft | `fresco_lighthouse_article_run.php` | draft | post 10939 draft | 1 draft | PASS | live JSON |
| Unauthenticated `/status` | curl | denied | 403 | 0 | PASS | live |
| Unauthenticated Parent `/ping` | curl | denied | 401 | 0 | PASS | live |
| STDIN missing run | code inspection | `missing_parent_run` | present | 0 | PASS | static |
| Month 1 seed | `fresco_month1_seed.php` | 4 slots | M1.1 exists; M1.2–4 created | 3 rows | PASS | live |
| M1.2–M1.4 full pipeline | — | approved drafts | pending_content | 0 | BLOCKED | no article artifacts |
| Client cross-tenant | — | denied | not executed | 0 | BLOCKED | no multi-tenant users |
| Fresco folder matrix | `qa_lighthouse_matrix.py` | pass | 12/12 after ping restore | 0 | PASS | evidence/qa_matrix_local.json |

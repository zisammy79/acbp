# QA_MATRIX

| case | harness | expected | actual | status |
|------|---------|----------|--------|--------|
| PHP lint changed files | `php -l` | pass | pass | PASS |
| Gate unit: 300 words fail | `test_article_pipeline_gates.php` | fail | fail | PASS |
| Gate unit: 850 words pass | `test_article_pipeline_gates.php` | pass | pass | PASS |
| Gate unit: min_word_count 800 | `test_article_pipeline_gates.php` | 800 | 800 | PASS |
| Gate unit: empty images fail | `test_article_pipeline_gates.php` | fail | fail | PASS |
| Gate unit: placeholder images fail | `test_article_pipeline_gates.php` | fail | fail | PASS |
| Gate unit: valid manifest pass | `test_article_pipeline_gates.php` | pass | pass | PASS |
| M1.2 pipeline verification | `fresco_m12_verification.php` live | block shallow | `acb_word_count_failed` | PASS |
| Delivery reconcile June | live reconcile | &lt;4 counted | 0/4 | PASS |
| Fresco QA matrix affected | `qa_lighthouse_matrix.py` | pass rows | pass | PASS |
| M1.2 publish/regen | — | not run | not run | BLOCKED (by design) |
| Public publish | — | none | none | PASS |

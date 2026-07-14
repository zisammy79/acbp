# QA_MATRIX — Final

| case | harness | expected | actual | mutation | status | evidence |
|------|---------|----------|--------|----------|--------|----------|
| Parent PHP lint | `php -l` | pass | pass | 0 | PASS | smoke |
| Connector PHP lint | `php -l acb-site-connector` | pass | pass | 0 | PASS | smoke |
| Publication bypass (live) | Parent eval | `acb_publish_unauthorized` | `acb_publish_unauthorized` | 0 | PASS | live |
| Disposable bypass | `lighthouse-gate-check.php` | blocked | `bypass_blocked:true` | 0 | PASS | docker |
| Disposable pipeline | `lighthouse-gate-check.php` | pass | `pipeline_ok:true` | 1 run | PASS | docker |
| Product accounting | `lighthouse-gate-check.php` | separate | `product_not_counted_as_article:true` | 0 | PASS | docker |
| Deploy artifact dry-run | `deploy-parent-plugin.sh --dry-run` | ok | 112 files | 0 | PASS | `build/acbp-parent-5774db0.tar.gz` |
| Live/local checksums | sha256 compare | match | match | 0 | PASS | `evidence/deploy_checksums.json` |
| Parent deploy health | post-deploy curl | ping 401 | ping 401 | merge deploy | PASS | live |
| Gold article gates | run 1 artifacts | pass | hebrew+seo true | 0 | PASS | `evidence/editorial_10939.json` |
| Gold live draft | run 1 | draft 10939 | draft 10939 | 1 | PASS | `evidence/gold_run_live.json` |
| M1.2 live draft | `fresco_month1_article_run.php` | draft | post 10940 | 1 | PASS | `evidence/month1_live_runs.json` |
| M1.3 live draft | `fresco_month1_article_run.php` | draft | post 10941 | 1 | PASS | `evidence/month1_live_runs.json` |
| M1.4 live draft | `fresco_month1_article_run.php` | draft | post 10942 | 1 | PASS | `evidence/month1_live_runs.json` |
| Delivery accounting | `month_summary(6)` | 4/4 | 4/4 | 0 | PASS | live eval |
| Tenant UAT (live) | `fresco_tenant_uat.php` | 8/8 | 8/8 | 1 user | PASS | `evidence/tenant_uat_live.json` |
| Unauthenticated Parent `/ping` | curl | 401 | 401 | 0 | PASS | live |
| Unauthenticated `/publish` | curl | 401 | 401 | 0 | PASS | live |
| Unauthenticated `/status` (5 probes) | curl cache-bust | 401/403 | **401 x5** | 0 | **PASS** | `evidence/status_probe_final.json` |
| Connector v1.2.0 live deploy | `deploy-connector-plugin.sh` | deployed | SSH timeout | 0 | **BLOCKED** | `evidence/ssh_diagnosis.json` |
| Connector metadata bypass (live) | `fresco_connector_enforcement_probe.php` | reject | drafts 10943–10948 | 6 drafts | **FAIL** | `evidence/connector_enforcement_live.json` |
| Connector metadata (source 1.2.0) | static publisher | reject no meta | `acb_parent_run_required` | 0 | PASS | `acb-site-connector/includes/class-connector-publisher.php` |
| Draft 10938 disposition | wp eval on Fresco | superseded | not executed | 0 | **BLOCKED** | SSH timeout |
| Fresco folder matrix | `qa_lighthouse_matrix.py` | pass | 12/12 static | 0 | PASS | `evidence/qa_matrix_final.json` |
| Verify isolation | disposable docker 8088 | isolated | isolated | 0 | PASS | `.qa/docker-compose.yml` |

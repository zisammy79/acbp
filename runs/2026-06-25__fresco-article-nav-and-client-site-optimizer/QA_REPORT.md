# QA REPORT

**Run:** 2026-06-25__fresco-article-nav-and-client-site-optimizer  
**Overall:** PASS_WITH_WARNINGS

## Fresco nav (live apply)

| Case | Expected | Actual | Status |
|------|----------|--------|--------|
| Category 97 verified | id/name/slug/archive match | REST confirms מאמרים/articles | PASS |
| Before menu item 10362 | גידול → page 9987 | confirmed | PASS |
| Nav change applied | stored object updated | REST 200; title מאמרים; url /category/articles/ | PASS |
| Public nav shows מאמרים | yes | has_maamarim=true; item 10362 correct href | PASS |
| Public nav no גידול top-level | yes | has_gidul=false | PASS |
| Other header items preserved | unchanged | בית…צרו קשר present | PASS |
| Archive HTTP 200 | yes | 200 | PASS |
| Old page HTTP 200 | yes | 200, status publish | PASS |
| Article archive post count | >0 ideal | count=0 | WARN |
| WP-CLI SSH apply | preferred path | SSH unreachable; REST fallback used | LIMITATION |
| Cache purge via WP-CLI | if needed | SSH blocked; public updated without purge | PASS |

## Client site optimizer

| Case | Expected | Actual | Status |
|------|----------|--------|--------|
| Scanner dry-run | executable | fresco + demo fixtures | PASS |
| Recommender | prioritized JSON + MD | evidence/*.json, *.md | PASS |
| Optimize default dry-run | yes | dry_run=true | PASS |
| test_client_site_optimizer.php | 16 PASS | 16 PASS | PASS |

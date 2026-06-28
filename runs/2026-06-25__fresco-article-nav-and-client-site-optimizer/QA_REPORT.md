# QA REPORT

**Run:** 2026-06-25__fresco-article-nav-and-client-site-optimizer  
**Overall:** PASS_WITH_WARNINGS

## Connector v1.2.1 deploy verification

| Case | Status |
|------|--------|
| Package checksum matches artifact | PASS |
| Live connector version | PASS — `1.2.1` active (`acb-site-connector-1.1.0/acb-site-connector`) |
| Automated deploy executed | N/A — already live; SSH blocked |
| Homepage HTTP 200 | PASS |
| Archive HTTP 200 | PASS |
| Page 9987 HTTP 200 | PASS |
| `<style id="acb-fresco-articles-archive">` in `<head>` | PASS |
| Raw CSS not visible in body | PASS |
| Intro `מאמרים של Fresco` | PASS |
| Post `10940` / `maraz-cafe` in loop | PASS |
| Grid CSS selectors match live DOM (`.page-content`) | PASS |
| Responsive 3/2/1 column rules in scoped CSS | PASS |
| Header `מאמרים` | PASS |
| Top-level `גידול וקטיף קפה` not restored in header | PASS |
| Cache purge via REST | WARN — Elementor/LiteSpeed/WP flush endpoints 404 |
| Multi-column visual proof | WARN — only 1 published post in category 97 |
| Post 10939 trash | PASS |
| `php -l class-fresco-articles-presentation.php` | PASS |
| `client_site_optimizer` | 16/16 PASS |

## Production regression: visible CSS (prior slice)

| Case | Status |
|------|--------|
| Raw CSS removed from public view | PASS |
| Category 97 description clean | PASS |
| Grid moved to connector `wp_head` | PASS — live |

Evidence: `evidence/articles_archive_grid_verification.json`, `evidence/connector_after_version.json`

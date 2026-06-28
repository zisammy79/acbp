# QA REPORT

**Run:** 2026-06-25__fresco-article-nav-and-client-site-optimizer  
**Overall:** PASS_WITH_WARNINGS (reconciled 2026-06-25)

## Reconcile verification (live public REST/HTML)

| Case | Status |
|------|--------|
| Header top-level `מאמרים` | PASS |
| Top-level `גידול וקטיף קפה` removed | PASS (gidul only in submenu) |
| Menu 10362 → `/category/articles/` | PASS |
| Archive HTTP 200 | PASS |
| Page 9987 HTTP 200 | PASS |
| Category 97 count = 1 | PASS |
| Post 10940 publish + in category 97 | PASS |
| Post visible on archive | PASS |
| Intro `מאמרים של Fresco` | PASS |
| Raw CSS not in archive body | PASS |
| `<style id="acb-fresco-articles-archive">` in head | PASS |
| Connector v1.2.1 live | PASS (prior auth probe + live DOM) |
| Multi-column visual proof | WARN — 1 post only |
| Cache purge via REST | WARN — 404 |
| Unauthorized writes during reconcile | PASS — none |

## Prior slices (still valid)

| Case | Status |
|------|--------|
| Nav apply (`9bc289e`) | PASS |
| Post 10940 publish | PASS |
| CSS cleanup + grid (`c629f28`) | PASS |
| `client_site_optimizer` tests | 16/16 PASS |

## Stale claims corrected

| Stale claim | Correction |
|-------------|------------|
| Nav change pending / manual package next gate | **Applied live** |
| Category 97 has 0 posts | **1 published** (10940) |
| Raw CSS visible on archive | **Removed** |
| Connector v1.2.0 only / grid pending | **v1.2.1 live** |

Evidence: `evidence/reconcile_live_state_summary.json`, `SF_RESULT.json`

# QA REPORT — Articles Presentation Slice

**Run:** 2026-06-25__fresco-article-nav-and-client-site-optimizer  
**Overall:** PASS_WITH_WARNINGS

## Archive title

| Case | Expected | Actual | Status |
|------|----------|--------|--------|
| Visible H1 shows מאמרים | not ארכיון / not קטגוריה prefix | CSS masks prefix; span shows מאמרים | PASS |
| Browser `<title>` | מאמרים | still `ארכיון מאמרים - Fresco` (Yoast) | WARN |

## Archive grid

| Case | Status |
|------|--------|
| Responsive grid on category 97 | PASS (3/2/1 cols via scoped CSS in category description) |
| מארז קפה card | PASS |
| גידול וקטיף קפה card | PASS (page 9987 — page type, curated archive card) |
| Intro + page 9987 featured link preserved | PASS |
| Post 10940 content unchanged | PASS (12,991 chars) |

## גידול וקטיף קפה / page 9987

| Case | Status |
|------|--------|
| Published page 9987 | PASS |
| Post category taxonomy | N/A — WordPress pages do not use category 97 |
| Archive inclusion | PASS via curated grid card + menu link |
| Page content unchanged | PASS (14,612 chars) |

## Header dropdown

| Case | Status |
|------|--------|
| מאמרים → /category/articles/ | PASS |
| Child מארז קפה (11011) | PASS |
| Child גידול וקטיף קפה (11012) | PASS |
| Sub-menu in public header | PASS |
| Parent `menu-item-has-children` | PASS |

## Safety

| Case | Status |
|------|--------|
| Post 10939 remains trash | PASS |
| No product/checkout/WPCode changes | PASS |
| client_site_optimizer tests | 16/16 PASS |

## Follow-up

Deploy `acb-site-connector` v1.2.1 for native Yoast title + loop grid (SSH blocked).

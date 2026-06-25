# QA REPORT

**Run:** 2026-06-25__fresco-article-nav-and-client-site-optimizer  
**Overall:** PASS

## Fresco nav (prior slice)

| Case | Status |
|------|--------|
| Menu 10362 → מאמרים /category/articles/ | PASS |
| Public header verification | PASS |
| Old page 9987 HTTP 200 | PASS |

## Article archive gate (prior slice)

| Case | Status |
|------|--------|
| Category 97 intro + page 9987 link | PASS |
| Archive description public | PASS |

## Post 10940 publication (2026-06-25)

| Case | Expected | Actual | Status |
|------|----------|--------|--------|
| Pre-read post 10940 | evidence saved | `post_10940_before.json` | PASS |
| Post ID exact | 10940 | 10940 | PASS |
| Status before | draft | draft | PASS |
| Title at publish | operator-approved | `מארז קפה` (differs from older inventory label `קפה טחון`) | WARN |
| Category 97 before | assigned | `[97]` | PASS |
| Content non-empty | yes | 12,991 chars | PASS |
| Publish minimal write | status only | prior slice `d9afc5e`; this re-run verify-only | PASS |
| Content/title/slug/Yoast unchanged | yes | all unchanged | PASS |
| Status after | publish | publish | PASS |
| Public permalink | HTTP 200 | `https://fresco.cafe/maraz-cafe/` 200 | PASS |
| Archive lists article | ≥1 post | count=1, `maraz-cafe` visible | PASS |
| Page 9987 | HTTP 200 | 200 | PASS |
| Header/menu unchanged | yes | no menu writes | PASS |
| Post 10939 publish | blocked | not published | PASS |
| M1.1 gate package | complete | `fresco_m1_1_publication_gate.md` | PASS |
| client_site_optimizer | 16 PASS | 16 PASS | PASS |
| ACBP category 97 | id 97 | verified in source | PASS |

## Operator notes

- Post `10940` title is `מארז קפה` / slug `maraz-cafe` (user-approved ID `10940`).
- Post `10939` remains in trash; restore + `ACB_Publication_Gate` required before publish.

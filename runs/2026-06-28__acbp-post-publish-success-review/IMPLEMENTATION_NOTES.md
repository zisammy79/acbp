# Implementation Notes

**Run:** `2026-06-28__acbp-post-publish-success-review`

---

## What exists (prior runs)

### Reusable optimizer — IMPLEMENTED + TESTED
- `tools/acbp_wp_site_ops/acbp_wp_site_ops.py`: scan / recommend / map-migration / execute / check-inputs
- Tests: `tools/acbp_wp_site_ops/tests/test_dry_run.sh` — 14 cases
- Fixtures: `fresco-cheetah-shipos.scan.sample.json`, `generic-client-plugin-migration.sample.json`
- Sample reports: 5 `.sample.md` files covering plugin lifecycle, cutover, data migration
- Status: executable, dry-run tested, production `execute --apply` blocked on operator inputs

### Quality gates — IMPLEMENTED (PHP classes)
- `class-acb-yoast-seo-gate.php`
- `class-acb-yoast-readability-gate.php`
- `class-acb-aeo-reader-gate.php`
- `class-acb-brand-persona-gate.php`
- `class-acb-customer-article-body-gate.php`
- `class-acb-customer-hebrew-review.php`
- `class-acb-publication-gate.php` (authorization gate — enforces approval + gates before publish)

### Article pipeline — IMPLEMENTED
- M1.1 published (post 10940, `maraz-cafe`), post 10939 trashed
- M1.2–M1.4 content scaffolded in `class-acb-fresco-month1-content.php`
- Delivery accounting: `record_article_delivery` exists; 0/4 → 1/4 pending live SSH

### Nav/archive/header — IMPLEMENTED
- Connector v1.2.1 live
- Archive grid CSS in `<head>`, post 10940 in loop, header `מאמרים` present
- Cache purge REST: WARN (404 on Elementor/LiteSpeed endpoints)

### Cheetah → ShipOS migration — SCAFFOLDED, BLOCKED
- Full plan and operator input prompt ready
- 9 missing env vars before any write can proceed

---

## What this run adds

### `tools/acbp_post_publish_review/` — NEW (scaffolded)
- `post_publish_review.py`: executable Python reviewer
  - Accepts input JSON (article URL, title, keyphrase, category, publish date, CTA URLs, language)
  - Dry-run mode loads fixture HTML instead of live site
  - Produces structured JSON report grouped by: publication, seo, aeo, reader, technical_render, measurement, improvement_recommendations
  - Status values: PASS, WARN, FAIL, BLOCKED, NOT_CHECKED
  - Non-zero exit only for malformed input or tool failure (not content warnings)
- `fixtures/sample_article_input.json`: Fresco M1.1 article
- `fixtures/sample_wp_public_render.html`: synthetic article render with expected SEO/AEO elements
- `fixtures/sample_report.json`: expected output report
- `tests/test_dry_run.sh`: dry-run, malformed-input, and fixture report tests
- `README.md`: usage, dry-run invocation, test command

**Status: SCAFFOLDED** — dry-run executable and tested locally; live HTTP verification not performed (no credentials/network required for dry-run tests).

---

## Decisions made

1. Tool follows the same pattern as `acbp_wp_site_ops`: Python, fixture-based dry-run, bash test script.
2. Non-zero exit is reserved for tool failures only — content WARNs and FAILs are reported in JSON output but do not make the tool appear broken in CI.
3. Hebrew content checks in dry-run are structural (H1 present, intro length, CTA link present) — semantic quality requires human review.
4. Schema markup check is included as a NOT_CHECKED placeholder since it cannot be verified without a live Yoast schema endpoint.

---

## Open items / next runs

1. Fill `.env.production` to unblock Cheetah → ShipOS migration.
2. Flush WP Admin cache manually after next connector deploy (REST endpoints 404).
3. Publish M1.2–M1.4 articles using existing pipeline.
4. Record delivery: `record_article_delivery` via SSH/REST once credentials available.
5. Add GSC credentials to enable automated indexing and measurement checks.
6. Add GA4 property ID for session/conversion tracking.
7. Add `DELIVERY_CYCLE.md` template as a reusable artifact for future month cycles.

# ACBP Goals — Recalled

**Run:** `2026-06-28__acbp-post-publish-success-review`  
**Branch:** `feature/fresco-lighthouse-completion`  
**Commit:** `c09088d`  
**Date:** 2026-06-28  
**Evidence base:** local repo only — no live WordPress read performed in this pass.

---

## Product-level ACBP Goals

- ACBP is the product/business layer built by the Software Factory.  
- Goal: become a **repeatable, gated client-growth engine** — not a one-off service script.
- ACBP must produce: SEO/AEO article content, WordPress/WooCommerce execution, site optimization, plugin/data migration, evidence-based success measurement, and repeatable delivery for future clients.
- Every task must leave reusable scaffolding, measurable artifacts, evidence, and honest status (`PASS` / `PASS_WITH_LIMITATIONS` / `BLOCKED` / `FAIL`).
- Implementation is distinct from planning and verification. Builder claims are untrusted until independently verified.
- Execution discipline: explicit run folders, dry-run before writes, approval gates before publishing/plugin install/migration, no secrets in logs.

## Fresco First-Customer Goals

- Fresco Cafe (`fresco.cafe`) is the **first production customer validation case**.
- Engagement model: **12 months / 4 articles per month / 48 articles total**.
- Business objectives:
  - Improve organic (SEO/AEO) traffic.
  - Improve WooCommerce product revenue.
  - Validate the ACBP model as repeatable and measurable.
- Month 1 (M1) is complete: article M1.1 (`מדריך: מארז טעימות קפה`, post 10940) is published and visible in category 97 (`articles` / `מאמרים`).
- Post 10939 (earlier draft) was trashed per evidence (`QA_REPORT.md`: "Post 10939 trash: PASS").
- M1.2–M1.4 content is scaffolded in `class-acb-fresco-month1-content.php` but not yet published.
- Delivery accounting: `record_article_delivery` → `0/4 → 1/4` pending live execution (blocked by SSH intermittency at time of last run).

## Article Production Goals

- 4 article slots per month (M1.1–M1.4, M2.1–M2.4, …).
- Each article must pass **deterministic quality gates before publication**:
  1. SEO gate (keyphrase, meta title, meta description, H1/H2 structure).
  2. AEO gate (direct answer near top, structured sections, FAQ/Q&A).
  3. Hebrew/native-language quality gate (no generic AI tone, idiomatic Hebrew).
  4. Reader-friendliness / persona gate (speaks to target buyer, practical guidance).
  5. Internal linking gate (relevant, working links to Fresco product/category pages).
  6. Yoast metadata gate (focus keyphrase, readability score).
  7. Public-render verification (200 OK, no CSS/shortcode debris, correct header, breadcrumbs).
- Gates are implemented as PHP classes: `class-acb-yoast-seo-gate.php`, `class-acb-yoast-readability-gate.php`, `class-acb-aeo-reader-gate.php`, `class-acb-brand-persona-gate.php`, `class-acb-customer-article-body-gate.php`, `class-acb-customer-hebrew-review.php`.
- Publication requires `approval_state = approved` + `publication_auth_hash` + all gates passed (enforced by `class-acb-publication-gate.php`).

## Post-Publication Success Goals

- After an article is published it must be **measured, monitored, and improved** on a defined schedule.
- Measurement baseline recorded at publish time: URL, date, keyphrase, initial index state.
- Success windows: same-day (render), 7d (indexing), 14d (impressions/clicks), 30d (traffic/revenue), 60–90d (ranking trend).
- Improvement loop triggered if traffic/ranking signals are weak at any window.

## Technical Execution Goals

- Articles archive (`/category/articles/`): connector v1.2.1 live, grid CSS in `<head>`, post 10940 in loop — PASS.
- Header `מאמרים` navigation item: live — PASS (per `QA_REPORT.md`).
- Cache purge via REST: WARN — Elementor/LiteSpeed endpoints return 404; manual WP Admin purge is the fallback.
- Multi-column grid visual proof: WARN — only 1 post in category 97; will resolve as more articles publish.
- Cheetah → ShipOS migration: BLOCKED_NEEDS_OPERATOR_INPUTS (9 missing env values; no writes performed).
- Connector v1.2.0 → v1.2.1: live, confirmed by REST probe.

## No-False-PASS Rules

- `PASS` only when fully executed, verified, and evidenced.
- `PASS_WITH_LIMITATIONS` when: partially verified, cached, scaffolded, or capability limited.
- `BLOCKED_NEEDS_OPERATOR_INPUTS` when: credentials, approvals, or access are missing.
- `FAIL` when: a verified requirement is broken.
- Do not mark any gate PASS based solely on DB/object changes without public-render confirmation.
- Do not approve implementation internally; keep planning, implementation, and verification distinct.

## Reusable Optimizer Requirements

- The reusable optimizer (`tools/acbp_wp_site_ops/`) is **implemented and executable**:
  - `acbp_wp_site_ops.py`: scan / recommend / map-migration / execute / check-inputs.
  - Dry-run mode is the default; `--apply` flag required for writes.
  - Fixtures: `fresco-cheetah-shipos.scan.sample.json`, `generic-client-plugin-migration.sample.json`.
  - Tests: `tests/test_dry_run.sh` — 8/8 PASS (per `SF_RESULT.json`, run 2026-06-25__fresco-cheetah-shipos-acbp).
  - Sample reports: `PLUGIN_SCAN_REPORT.sample.md`, `CUTOVER_REPORT.sample.md`, etc.
- Status: **PASS_WITH_LIMITATIONS** — scaffolding is executable and tested; production `execute --apply` is blocked pending operator inputs.
- A **post-publish article success reviewer** is **NOT YET IMPLEMENTED** — this run adds it.

## Public-Render Verification Requirements

- Every nav/archive/header/category change must be verified on the **public rendered page** after cache purge.
- Elementor, LiteSpeed, and WP Super Cache layers can mask DB/menu-object changes.
- If REST cache-purge endpoints return 404, document the limitation; do not mark PASS.
- Current state: archive render PASS (HTTP 200, grid style in head, post 10940 in loop); cache-purge REST WARN (404).
- Manual operator cache purge in WP Admin is the fallback; this must be documented as a required step before claiming full PASS.

## Plugin / Data Migration Safety Rules

- Cheetah → ShipOS migration plan is **complete but blocked** on 9 operator inputs.
- Do not install, configure, deactivate, or delete plugins without explicit operator approval flags in `.env.production`.
- Do not run data migration without backup confirmation (`MANUAL_BACKUP_CONFIRMED=true`) and `WRITE_APPROVED=true`.
- Secrets stay in gitignored `.env.production` only — never in reports, chat, commits, or screenshots.
- All migration steps require a run folder, RUN_STATE.json, and SF_RESULT.json.
- `~/Downloads/fresco/cheetah` local review: complete and documented in `LOCAL_CHEETAH_WORK_REVIEW.md`.

---

*Evidence paths: `runs/2026-06-25__fresco-article-nav-and-client-site-optimizer/SF_RESULT.json`, `QA_REPORT.md`, `runs/2026-06-25__fresco-cheetah-shipos-rest-cutover/SF_RESULT.json`, `includes/customers/class-acb-publication-gate.php`, `tools/acbp_wp_site_ops/`.*

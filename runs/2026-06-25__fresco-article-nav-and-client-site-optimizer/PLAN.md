# PLAN — Fresco Article Nav + Client Site Optimizer

**Run:** `2026-06-25__fresco-article-nav-and-client-site-optimizer`  
**Branch:** `feature/fresco-lighthouse-completion`  
**Risk tier:** Medium (production nav change blocked without WP credentials)

## Goals

1. Replace Fresco header item `גידול וקטיף קפה` with `מאמרים` linking to verified category archive.
2. Add reusable ACBP scan → recommend → gated optimize capability (customer/domain/language adapters).

## Scope

- Fresco discovery + manual execution package for nav change.
- Product-level classes under `includes/customers/class-acb-client-site-*.php`.
- CLI: `scripts/client_site_optimizer.php`, `scripts/fresco_article_nav_fix.php`.
- Fixtures + tests proving dry-run execution.

## Non-scope

- Live WordPress menu mutation without operator credentials.
- Full connector write API for menu updates (scaffolded only).

## Steps

1. Verify category 97 / archive URL via public REST + ACB config.
2. Identify header source (Elementor nav menu, item 10362).
3. Document old page 9987 handling (Option B).
4. Implement scanner/recommender/optimizer scaffolding.
5. Run deterministic tests and capture evidence.

## Verification ladder

1. `php -l` on changed PHP files
2. `php scripts/test_client_site_optimizer.php`
3. `php scripts/fresco_article_nav_fix.php discover`
4. `php scripts/client_site_optimizer.php scan|recommend|optimize`
5. Operator manual nav apply + public header re-check (pending)

## Rollback

- Restore menu item 10362 label/URL; purge Elementor/cache.

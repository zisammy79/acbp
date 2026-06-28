# QA REPORT

**Run:** 2026-06-25__fresco-article-nav-and-client-site-optimizer  
**Overall:** PASS_WITH_LIMITATIONS

## Production regression: visible CSS on articles archive

| Case | Status |
|------|--------|
| Root cause identified | PASS — CSS in category 97 description via `fresco_articles_presentation_apply.php` |
| Raw CSS removed from public view | PASS |
| Hebrew intro preserved | PASS |
| Featured link to page 9987 | PASS |
| Native archive loop restored | PASS (1 published post) |
| Responsive grid via `wp_head` | LIMIT — connector v1.2.1 zip built; live site still on v1.2.0 |
| Article content unchanged | PASS |
| Post 10939 trash | PASS |
| client_site_optimizer | 16/16 PASS |

## Regression detail

WordPress stripped `<style>` in category description and rendered CSS rules as visible `<br />` text. Cleanup removed all CSS from term description. Grid/title styling moved to `acb-site-connector/includes/class-fresco-articles-presentation.php`.

## Public verification (post-fix)

- `https://fresco.cafe/category/articles/` HTTP 200
- No `grid-template-columns` / `body.category-articles` in visible body text
- Intro `מאמרים של Fresco` visible
- Post `10940` / `maraz-cafe` in archive loop
- `<style id="acb-fresco-articles-archive">` absent until connector deploy

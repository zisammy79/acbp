# IMPLEMENTATION — Articles Presentation Slice

## Live REST changes (2026-06-25)

1. **Category 97 description** — intro preserved + scoped CSS + responsive grid with:
   - מארז קפה (post 10940)
   - גידול וקטיף קפה (page 9987 curated card)
   - Native theme loop hidden to avoid duplicate cards

2. **Menu 47 / item 10362** — added `menu-item-has-children` class

3. **Menu children created:**
   - `11011` מארז קפה → post `10940`
   - `11012` גידול וקטיף קפה → page `9987`

## Repo changes (connector — deploy pending)

- `acb-site-connector/includes/class-fresco-articles-presentation.php`
- `acb-site-connector` v1.2.1 — Yoast title filter, native loop grid, gidul loop card
- `scripts/fresco_articles_presentation_apply.php`

## Not changed

- Post `10940` body/meta/title/slug
- Page `9987` body/meta/title/slug
- Post `10939` (trash)
- Header top-level מאמרים URL
- Product pages, checkout, WPCode

## Apply command

```bash
source /path/to/.env
php scripts/fresco_articles_presentation_apply.php apply
```

Rollback: `evidence/fresco_articles_presentation_rollback.md`

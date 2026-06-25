# Fresco מאמרים — Operator Publishing Package

**Status:** `PUBLISH_NOT_AUTHORIZED` — no ACBP `APPROVAL_APPROVED` + publication auth token in run artifacts.

## Category 97 inventory (2026-06-25)

| Post ID | Status | Title | Slot / note |
|---------|--------|-------|-------------|
| 10940 | draft | קפה טחון | M1.2 — only active draft in category |
| 10939 | trash | (empty title in REST) | M1.1 pipeline draft — **trashed** 2026-06-19 |
| 10938 | trash | מדריך: מארז טעימות קפה | earlier M1.1 draft — **trashed** |
| 10941 | trash | מדריך: קפה למכונת אספרסו | M1.3 — trashed |
| 10942 | trash | מדריך: מנוי קפה | M1.4 — trashed |

Evidence: `evidence/category_97_posts_inventory.json`

## Safest first publish (annual plan)

**M1.1 — מארז טעימות קפה** (article #1 in Month 1 brief)

- Prior pipeline state: `M1.1_CLIENT_REVIEW_READY` on draft `10939` (see `runs/2026-06-19__acbp-m11-final-client-confirmation/`)
- **Current blocker:** post `10939` is in **Trash**; must restore before publish
- Do **not** publish M1.2 (`10940`) first unless operator explicitly reorders Month 1 plan

## Operator steps — publish M1.1 (when approved)

1. WP Admin → Posts → Trash → restore post **10939** (or verify correct restored copy).
2. Open: `https://fresco.cafe/wp-admin/post.php?post=10939&action=edit`
3. Confirm:
   - status `draft` until explicit publish approval
   - category **מאמרים** (97)
   - Yoast focus keyphrase `מארז טעימות קפה`
   - client-review gates from M1.1 runs still valid
4. Issue ACBP publication authorization on Parent (`ACB_Publication_Gate` requires `approval_state=approved` + `acb_publication_auth` token).
5. Publish only after operator + client sign-off.
6. Verify `https://fresco.cafe/category/articles/` lists the published article.
7. Do **not** record delivery accounting unless authorized in a separate delivery slice.

### REST equivalent (after restore + approval)

```bash
# Requires application password; do not run without explicit publish approval
POST /wp/v2/posts/10939
{"status":"publish","categories":[97]}
```

## Archive enhancement applied (non-destructive)

Category `97` description updated with intro + featured link to page `9987` גידול וקטיף קפה.

- Before: empty description
- After: intro paragraph + link to `https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%A4%d7%94/`
- Evidence: `category_97_before.json`, `category_97_after.json`, `public_category_97_after.txt`

## Internal links plan (not applied — documentation only)

Suggested future non-destructive links to `/category/articles/`:

- Page `9987` body (related reading) — optional cross-link from גידול וקטיף קפה
- FAQ page if a “מאמרים” anchor is added editorially
- Next published M1.1 article CTA block (already Fresco-internal)

## Rollback — category description

```bash
POST /wp/v2/categories/97
{"description":""}
```

## Unchanged

- Header menu item `10362` → מאמרים (no menu changes in this slice)
- Page `9987` remains published at original URL
- ACBP `category_block()` still id `97` / slug `articles`

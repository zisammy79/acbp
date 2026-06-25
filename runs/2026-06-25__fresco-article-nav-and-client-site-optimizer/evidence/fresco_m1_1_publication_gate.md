# Fresco M1.1 — Publication Gate Package (Post 10939)

**Status:** `PUBLISH_NOT_AUTHORIZED` — no `ACB_Publication_Gate` approval in this run.

## Post identity

| Field | Value |
|-------|-------|
| Post ID | `10939` |
| Current status | `trash` |
| Proposed target status | `publish` (after restore + explicit approval) |
| Slug (trash) | `maaraz-teimot-cafe__trashed` |
| REST title field | empty (trash artifact) |
| Yoast SEO title | `מארז טעימות קפה: המדריך המלא לטעימה והשוואה \| Fresco` |
| Yoast description | present (~160 chars) |
| Content length | ~13,902 characters |
| Featured media ID | `10967` |
| Categories (assigned) | `[97]` מאמרים |

Evidence: `post_10939_publication_gate_source.json`, `post_10939_trash_summary.json`

## Target category

| Field | Value |
|-------|-------|
| ID | `97` |
| Name | `מאמרים` |
| Slug | `articles` |
| Archive URL | `https://fresco.cafe/category/articles/` |

## Proposed permalink (after restore + publish)

Expected slug after restore: `maaraz-teimot-cafe` or operator-confirmed slug from restored draft.

Proposed public URL pattern: `https://fresco.cafe/maaraz-teimot-cafe/` (verify after restore; do not assume without read-back).

## Why this may be the safest next article

1. **Annual plan slot M1.1** — first Month 1 article in Fresco content brief.
2. **Prior pipeline state** — `M1.1_CLIENT_REVIEW_READY` in `runs/2026-06-19__acbp-m11-final-client-confirmation/`.
3. **Content intact in trash** — ~14k body chars + Yoast metadata verified via REST.
4. **Category already assigned** — post `10939` has category `97` before restore.

## Risks

| Risk | Mitigation |
|------|------------|
| Post in Trash | Restore to `draft` first; verify read-back before publish |
| Empty REST title in trash | Confirm title/Yoast after restore in WP Admin |
| Duplicate topic with live post `10940` | Both target מארז/טעימות קפה theme — operator must confirm which is canonical M1.1 before publishing `10939` |
| No publication auth token | Issue `ACB_Publication_Gate` approval on Parent before publish |
| Yoast description truncation (`%` suffix) | Re-verify Yoast fields after restore |

## Rollback (after publish)

```bash
# Revert to draft (keeps content)
POST /wp/v2/posts/10939
{"status":"draft"}

# Or move to trash (destructive to visibility)
POST /wp/v2/posts/10939
{"status":"trash"}
```

WP-CLI (if SSH available):

```bash
wp --path=/var/www/html post update 10939 --post_status=draft
```

## Commands — DO NOT RUN without explicit approval

### A. Restore from Trash (review state first)

REST:

```bash
POST /wp/v2/posts/10939
{"status":"draft"}
```

WP-CLI:

```bash
wp --path=/var/www/html post update 10939 --post_status=draft
```

### B. Verify restored draft (read-only)

```bash
GET /wp/v2/posts/10939?context=edit
```

Confirm: `status=draft`, category `97`, title/Yoast/content length match gate source.

### C. Publish (only after `ACB_Publication_Gate` approval)

REST:

```bash
POST /wp/v2/posts/10939
{"status":"publish","categories":[97]}
```

WP-CLI:

```bash
wp --path=/var/www/html post update 10939 --post_status=publish
wp --path=/var/www/html post term set 10939 category 97
```

## QA checklist after publication

- [ ] `GET /wp/v2/posts/10939` → `status=publish`, `categories` includes `97`
- [ ] Public permalink HTTP 200
- [ ] `https://fresco.cafe/category/articles/` lists post `10939`
- [ ] Category `97` count incremented
- [ ] Header מאמרים still → `/category/articles/` (no menu edits)
- [ ] Page `9987` still HTTP 200
- [ ] No duplicate H2 or persona regressions (M1.1 gates from prior runs)
- [ ] Delivery accounting only if authorized in separate slice

## Unchanged in this package

- Post `10939` was **not** published in this run.
- Post `10940` was published separately per operator approval (see `post_10940_after.json`).

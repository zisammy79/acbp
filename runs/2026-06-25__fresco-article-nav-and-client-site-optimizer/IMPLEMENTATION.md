# IMPLEMENTATION

## Part 1 — Fresco nav (live apply 2026-06-25)

Menu item `10362` → **מאמרים** → `https://fresco.cafe/category/articles/` via REST.

## Part 2 — Article archive gate (2026-06-25)

Category `97` description: intro + featured link to page `9987`. No article published in that slice.

## Part 3 — Post 10940 publication (2026-06-25)

**Operator-approved publish** — minimal mutation only.

Before: draft, category `[97]`, title `מארז קפה`, slug `maraz-cafe`, 12,991 content chars.

```text
POST /wp/v2/posts/10940
{"status":"publish","categories":[97]}
```

After: `publish`, category `[97]`, all content/meta/title/slug unchanged.

Public: `https://fresco.cafe/maraz-cafe/` — archive count `1`.

Evidence:
- `evidence/post_10940_before.json`
- `evidence/post_10940_publish_plan.json`
- `evidence/post_10940_publish_response.json`
- `evidence/post_10940_after.json`
- `evidence/public_articles_archive_after_10940_publish.txt`
- `evidence/category_97_after_10940_publish.json`

## Part 4 — Post 10939 publication gate (not executed)

Package: `evidence/fresco_m1_1_publication_gate.md`

Source read: `evidence/post_10939_publication_gate_source.json`

No restore/publish commands executed for `10939`.

## Part 5 — Client site optimizer (product)

Scaffold unchanged; tests 16/16 PASS.

## ACBP publishing config

`ACB_Fresco_Month1_Content::category_block()` → id `97`, slug `articles`, name `מאמרים`.

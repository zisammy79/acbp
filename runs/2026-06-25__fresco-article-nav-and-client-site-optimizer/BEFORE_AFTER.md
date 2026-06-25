# BEFORE / AFTER — Fresco Header Navigation

## Before (verified 2026-06-25)

| Field | Value |
|-------|-------|
| Menu item ID | 10362 |
| Label | גידול וקטיף קפה |
| Type | post_type / page |
| Object ID | 9987 |
| URL | https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%A7%d7%A4%d7%94/ |
| Public header | `has_gidul=true`, `has_maamarim=false` |

Evidence: `evidence/wpcli_before_menu_item_10362.json`, `evidence/public_before_header.txt`

## After (applied 2026-06-25)

| Field | Value |
|-------|-------|
| Menu item ID | 10362 |
| Label | **מאמרים** |
| Type | taxonomy / category |
| Object ID | 97 |
| URL | https://fresco.cafe/category/articles/ |
| Public header | `has_gidul=false`, `has_maamarim=true` |
| menu-item-10362 href | https://fresco.cafe/category/articles/ |

Evidence: `evidence/wpcli_after_menu_item_10362.json`, `evidence/public_after_header.txt`

## Unchanged

- Page 9987 remains published at original URL (HTTP 200).
- ACBP publishing category: מאמרים (ID 97).
- Other top-level nav items: בית, חנות קפה, כרטיס מתנה, בית קפה, ביקור מודרך, לעסקים, שאלות ותשובות, אודות, צרו קשר.

## Verification

| Check | Result |
|-------|--------|
| Homepage shows מאמרים | PASS |
| Homepage no longer shows גידול וקטיף קפה (top-level) | PASS |
| מאמרים → /category/articles/ | PASS |
| Archive HTTP 200 | PASS |
| Old page HTTP 200 | PASS |
| Category published count | 0 (warning only) |

# Fresco Article Nav — Manual Execution Package

> **SUPERSEDED (2026-06-25 reconcile):** Nav change was applied live in commit `9bc289e`. Public header verified: top-level `מאמרים` on menu item 10362. This document is retained for historical rollback/audit steps only.

- Status: **COMPLETED** (was BLOCKED_AUTH_REQUIRED at initial discovery)
- Header source: Elementor Nav Menu widget backed by WordPress menu (menu-item-10362)

## Replace menu item

| Field | Value |
|-------|-------|
| menu_item_id | 10362 |
| current_label | גידול וקטיף קפה |
| current_url | https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%a4%d7%94/ |
| new_label | מאמרים |
| new_url | https://fresco.cafe/category/articles/ |

## Old page handling (Option B)

- Do not delete or unpublish the גידול וקטיף קפה page.
- Add a featured link to this page from the מאמרים category description or a future article index block.
- Optional: add internal link from next published מאמרים post where topically relevant.
- No 301 redirect required while page remains published at original URL.

## Cache / verification

- **plugins**: Purge Elementor cache + any site cache (LiteSpeed/WP Rocket/etc.) after menu save.
- **verify**: Load https://fresco.cafe/ in private window; confirm top-level מאמרים links to /category/articles/.

## WP-CLI

```bash
# Inspect menu item (requires SSH on fresco host):
wp menu item list <menu-name-or-id> --fields=db_id,title,url,object_id
# Update custom menu item label/url (example — verify menu ID first):
wp menu item update 10362 --title=מאמרים --url=https://fresco.cafe/category/articles/
# Verify category:
wp term get category 97 --by=id
```

## QA

- [ ] Homepage header shows מאמרים (not גידול וקטיף קפה).
- [ ] מאמרים links to https://fresco.cafe/category/articles/.
- [ ] Old page https://fresco.cafe/גידול-וקטיף-קפה/ returns 200.
- [ ] WooCommerce shop, gift card, FAQ, about, contact nav unchanged.
- [ ] ACBP draft publish still assigns category מאמרים (ID 97).

## Rollback

- Restore menu item 10362 title to גידול וקטיף קפה and URL to https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%a4%d7%94/
- Purge caches again and re-verify public header.

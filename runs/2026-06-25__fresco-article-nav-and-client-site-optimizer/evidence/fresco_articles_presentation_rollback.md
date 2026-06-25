# Fresco Articles Presentation — Rollback

## Category 97 description

Restore prior description from `category_97_presentation_before.json`:

```bash
POST /wp/v2/categories/97
{"description":"<paste description from before file>"}
```

Or minimal rollback (removes grid/CSS, restores intro-only):

```bash
POST /wp/v2/categories/97
{"description":"<intro paragraphs only — see category_97_before.json>"}
```

## Menu dropdown children

Delete menu items created under parent `10362`:

```bash
DELETE /wp/v2/menu-items/11011
DELETE /wp/v2/menu-items/11012
```

## Parent menu item classes

```bash
POST /wp/v2/menu-items/10362
{"classes":[""]}
```

## Connector v1.2.1 (if deployed)

Remove `includes/class-fresco-articles-presentation.php` require from `acb-site-connector.php` and redeploy prior connector version.

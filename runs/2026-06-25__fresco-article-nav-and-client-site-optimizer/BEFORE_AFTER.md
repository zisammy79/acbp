# BEFORE / AFTER — Visible CSS regression fix

## Category 97 description

| | Before | After |
|---|--------|-------|
| Content | Hebrew intro + **raw CSS rules as visible text** + manual grid HTML | Clean Hebrew intro + HTML link to page 9987 only |
| CSS storage | In term description (regression) | None in description |
| Grid source | Description-embedded (broken) | `acb-site-connector` `wp_head` (pending deploy) |

## Public archive

| | Before | After |
|---|--------|-------|
| Visible CSS text | yes | **no** |
| Intro | yes | yes |
| Posts in loop | hidden by `display:none` in description CSS | **1 post visible** (`מארז קפה`) |
| Grid layout | broken manual cards | single column until connector deploy |

Evidence: `articles_archive_visible_css_before.txt`, `articles_archive_grid_after.txt`

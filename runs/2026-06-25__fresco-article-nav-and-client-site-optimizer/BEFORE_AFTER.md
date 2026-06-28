# BEFORE / AFTER — Full run state (reconciled 2026-06-25)

## Header navigation

| | Before | After (live) |
|---|--------|--------------|
| Top-level item | גידול וקטיף קפה (page 9987) | **מאמרים** (category archive) |
| Menu item ID | 10362 | 10362 |
| Gidul discoverability | top-level nav | submenu under מאמרים (11012) + category link |
| Applied | — | **yes** (`9bc289e`) |

Evidence: `evidence/public_before_header.txt`, `evidence/reconcile_live_header_current.txt`

## Category 97 / archive

| | Before | After (live) |
|---|--------|--------------|
| Published posts | 0 | **1** (10940) |
| Description | intro + raw CSS text (regression) | clean intro + gidul link only |
| Archive body CSS | visible as plain text | **none** |
| Grid layout | broken | **connector head CSS** (`acb-fresco-articles-archive`) |
| Post in loop | hidden / absent | **מארז קפה** visible |

Evidence: `evidence/articles_archive_before_connector_deploy.html`, `evidence/reconcile_articles_archive_current.html`

## Connector

| | Before (assumed) | After (verified live) |
|---|------------------|----------------------|
| Version | 1.2.0 | **1.2.1** |
| Presentation | CSS in category description | **`class-fresco-articles-presentation.php` wp_head** |

## Page 9987

Unchanged URL; HTTP 200; integrated via submenu + category description link.

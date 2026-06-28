# BEFORE / AFTER — Connector deploy verification

## Connector

| | Before (task assumption) | After (verified live) |
|---|------------------------|----------------------|
| Version | assumed `1.2.0` | **`1.2.1`** (already active at slice start) |
| Archive grid CSS | expected pending deploy | **in `<head>` via `acb-fresco-articles-archive`** |
| Deploy method | manual zip / SSH | **verify-only** (operator deploy presumed complete) |

## Public archive (`/category/articles/`)

| | Before CSS regression fix | After connector verification |
|---|---------------------------|----------------------------|
| Visible CSS text | yes (regression) | **no** |
| Grid layout | broken / single column | **grid-capable** (`display:grid` on `.page-content`) |
| Posts in loop | hidden by description CSS | **1 post** (`מארז קפה`) + gidul page card |
| Document title | inconsistent | **`מאמרים - Fresco`** |

## Category 97 description

| | Regression state | Current |
|---|------------------|---------|
| Content | intro + raw CSS text | clean Hebrew intro + link to page 9987 only |

Evidence: `articles_archive_before_connector_deploy.html`, `articles_archive_after_connector_deploy.html`, `articles_archive_grid_verification.json`

# DISCOVERY

## Fresco in ACBP

| Item | Location |
|------|----------|
| Customer ID / host | `ACB_Customer_Site_Guard::FRESCO_CUSTOMER_ID` = 6, `fresco.cafe` |
| Article category config | `class-acb-fresco-month1-content.php` → `category_block()` id 97 |
| Publishing / connector | `class-acb-remote-connector.php`, `class-acb-connector-readback.php` |
| Archive presentation | `acb-site-connector/includes/class-fresco-articles-presentation.php` |
| Scan adapter (parent) | `class-acb-customer-scan-adapter.php` |

## Article category (verified live — reconciled 2026-06-25)

| Field | Value |
|-------|-------|
| ID | 97 |
| Name | מאמרים |
| Slug | articles |
| Archive URL | https://fresco.cafe/category/articles/ |
| Published post count (REST) | **1** (post 10940) |
| Description | Clean Hebrew intro; link to page 9987; **no `<style>` tags** |

Evidence: `evidence/reconcile_category_97_current.json`, `evidence/category_97_description_after_css_cleanup.json`

## Header / navigation source

| Field | Value |
|-------|-------|
| Source | **Elementor Nav Menu** |
| Menu item ID | **10362** |
| Current label | **מאמרים** |
| Current URL | https://fresco.cafe/category/articles/ |
| Type | taxonomy/category (with children) |
| Gidul page | submenu item **11012** under מאמרים (not top-level) |

Evidence: `evidence/reconcile_live_header_current.txt`, `evidence/menu_10362_presentation_after.json`

## Old page: גידול וקטיף קפה

| Field | Value |
|-------|-------|
| Page ID | 9987 |
| URL | https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%a4%d7%94/ |
| Status | publish |
| Accessible | yes (HTTP 200) |
| In navigation | submenu under מאמרים + category description link |
| Handling | **Option B** — preserved URL, integrated into article ecosystem |

## Post 10940

| Field | Value |
|-------|-------|
| Title | מארז קפה |
| Status | publish |
| Category | 97 |
| Public URL | https://fresco.cafe/maraz-cafe/ |
| Visible on archive | yes |

Evidence: `evidence/reconcile_post_10940_current.json`

## Connector

| Field | Value |
|-------|-------|
| Live version | **1.2.1** (authenticated probe + live `acb-fresco-articles-archive` in head) |
| Grid CSS | in `<head>`, not category description |

Evidence: `evidence/connector_after_version.json`, `evidence/reconcile_connector_version_current.json`

## Historical note

Initial discovery (`fresco_nav_discovery.json`) captured pre-apply state (gidul top-level, 0 posts). Superseded by apply chain starting `9bc289e`.

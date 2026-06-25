# DISCOVERY

## Fresco in ACBP

| Item | Location |
|------|----------|
| Customer ID / host | `ACB_Customer_Site_Guard::FRESCO_CUSTOMER_ID` = 6, `fresco.cafe` |
| Article category config | `class-acb-fresco-month1-content.php` → `category_block()` id 97 |
| Publishing / connector | `class-acb-remote-connector.php`, `class-acb-connector-readback.php` |
| Yoast gates | `class-acb-yoast-seo-gate.php` |
| Existing connector scan | `acb-site-connector/includes/class-connector-scanner.php` |
| Scan adapter (parent) | `class-acb-customer-scan-adapter.php` |

## Article category (verified live 2026-06-25)

| Field | Value |
|-------|-------|
| ID | 97 |
| Name | מאמרים |
| Slug | articles |
| Archive URL | https://fresco.cafe/category/articles/ |
| Published post count (REST) | 0 |

Evidence: `evidence/fresco_nav_discovery.json`, `evidence/wpcli_after_category_97.json`

## Header / navigation source

| Field | Value |
|-------|-------|
| Source | **Elementor Nav Menu** (`elementor-nav-menu`, duplicated desktop/mobile) |
| Menu item ID | **10362** |
| Before label | גידול וקטיף קפה |
| Before URL | Page 9987 |
| After label | **מאמרים** |
| After URL | https://fresco.cafe/category/articles/ |
| WP REST menus | authenticated application password |

## Old page: גידול וקטיף קפה

| Field | Value |
|-------|-------|
| Page ID | 9987 |
| URL | https://fresco.cafe/%d7%92%d7%99%d7%93%d7%95%d7%9c-%d7%95%d7%a7%d7%98%d7%99%d7%a3-%d7%a7%d7%a4%d7%94/ |
| Status | publish |
| Accessible | yes (HTTP 200) |
| In menus | no longer via item 10362 (now category archive) |
| Safe migrate? | **No** — keep URL; Option B |

## Redirect / canonical

- **Decision:** Option B — no redirect; preserve page URL; feature in מאמרים category landing / internal links.

## Production write path (2026-06-25 apply)

- Direct SSH WP-CLI to `root@fresco.cafe:22` **blocked** (`Network is unreachable`).
- Authenticated WordPress REST API **available** via `FRESCO_WP_USER` + application password.
- Menu item `10362` updated live via `POST /wp/v2/menu-items/10362`.
- Evidence: `evidence/wpcli_access_attempt.json`, `evidence/menu_item_update_response.json`

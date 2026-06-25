# Client Site Optimization Recommendations

- Customer: fresco
- Site: https://fresco.cafe
- Scanned at: 2026-06-25T08:58:17+00:00
- Total recommendations: 2

## rec-001 — header_navigation_fix (high)

- Issue: Header exposes legacy label instead of article area.
- Object: menu_item #10362
- URL: https://fresco.cafe/category/articles/
- Business goals: article_nav_visibility, organic_visibility, monthly_article_plan
- Recommended action: Replace top-level menu label with article category label and link to article archive.
- Expected impact: Improves article discoverability and supports monthly publishing plan execution.
- Risk: low
- Safe for auto-apply: no
- Rollback: Restore previous menu item label and URL in Appearance → Menus or Elementor header template.

## rec-002 — seo_metadata_gap (medium)

- Issue: Article category archive has empty description.
- Object: category #97
- URL: https://fresco.cafe/category/articles/
- Business goals: organic_visibility, aeo_visibility, technical_seo_risk_reduction
- Recommended action: Add Hebrew category description with links to featured guides including גידול וקטיף קפה.
- Expected impact: Improves click-through and answer-engine snippet quality.
- Risk: low
- Safe for auto-apply: no
- Rollback: Restore previous Yoast/SEO metadata.

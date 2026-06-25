# Client Site Optimization Recommendations

- Customer: demo_services
- Site: https://example-it.example
- Scanned at: 2026-06-25T08:58:17+00:00
- Total recommendations: 3

## rec-001 — article_area_visibility (high)

- Issue: Article archive is not visible from public navigation.
- Object: category #12
- URL: https://example-it.example/category/insights/
- Business goals: article_nav_visibility, organic_visibility
- Recommended action: Add article category/archive link to primary header navigation.
- Expected impact: Exposes strategic content cluster to visitors and search crawlers.
- Risk: low
- Safe for auto-apply: no
- Rollback: Remove added menu item.

## rec-003 — seo_metadata_gap (high)

- Issue: Thin post below quality threshold.
- Object: post #202
- URL: https://example-it.example/insights/backup-checklist/
- Business goals: organic_visibility, aeo_visibility, technical_seo_risk_reduction
- Recommended action: Expand with process steps, FAQ, and service CTA.
- Expected impact: Improves click-through and answer-engine snippet quality.
- Risk: low
- Safe for auto-apply: no
- Rollback: Restore previous Yoast/SEO metadata.

## rec-002 — orphaned_strategic_content (medium)

- Issue: Strategic long-form page is outside article ecosystem.
- Object: page #55
- URL: https://example-it.example/managed-security/
- Business goals: reduce_orphaned_content, content_clusters, internal_linking
- Recommended action: Link from article category landing or featured articles block; do not delete URL.
- Expected impact: Preserves SEO equity while integrating content into article cluster.
- Risk: low
- Safe for auto-apply: no
- Rollback: Remove featured link from category description or article index.

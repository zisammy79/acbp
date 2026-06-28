# Measurement and Improvement Plan

**Run:** `2026-06-28__acbp-post-publish-success-review`  
**Customer:** Fresco Cafe  
**Scope:** Post-publication organic growth measurement for ACBP article delivery

---

## Measurement Infrastructure Required

### Credentials needed (BLOCKED_NEEDS_OPERATOR_INPUTS)

| Credential | Purpose | Status |
|-----------|---------|--------|
| Google Search Console access | Indexing, impressions, clicks | BLOCKED |
| GA4 property ID | Session/conversion tracking | BLOCKED |
| WooCommerce REST key | Revenue attribution | BLOCKED |
| WP Application Password | REST read for post/meta state | BLOCKED (same as ShipOS env) |

Until credentials are available, measurement is limited to:
- Public HTTP checks (curl)
- Rendered HTML inspection
- Manual GSC/GA4 reads by operator

---

## Measurement Baseline Template

Record this at publish time for every article:

```json
{
  "article": {
    "post_id": 10940,
    "slug": "maraz-cafe",
    "url": "https://fresco.cafe/maraz-cafe/",
    "title": "מדריך: מארז טעימות קפה",
    "focus_keyphrase": "מארז טעימות קפה",
    "language": "he",
    "category_id": 97,
    "category_slug": "articles",
    "publish_date_utc": null,
    "connector_version": "1.2.1",
    "month_slot": "M1.1"
  },
  "baseline": {
    "http_status": null,
    "indexed_at_publish": null,
    "gsc_impressions_7d": null,
    "gsc_clicks_7d": null,
    "gsc_avg_position_7d": null,
    "ga4_sessions_7d": null,
    "woocommerce_cta_url": null,
    "woocommerce_revenue_attributed_30d": null
  },
  "measurement_schedule": {
    "same_day": "render + HTTP 200 + archive visible",
    "7d": "indexed? crawled? GSC coverage",
    "14d": "impressions + clicks + avg_position",
    "30d": "sessions + product visits + conversions",
    "90d": "ranking trend + revenue contribution + internal link CTR"
  }
}
```

---

## Success Criteria per Window

### Same-day (day 0)
- HTTP 200 on article URL.
- Article visible in `/category/articles/`.
- Header `מאמרים` present and linked correctly.
- No render debris (CSS, shortcodes, template tags in body).
- Desktop + mobile render confirmed.

### 7 days
- Article crawled by Google (GSC → URL Inspection).
- No coverage errors (404, noindex, redirect chain).
- If not crawled: submit via GSC Request Indexing.

### 14 days
- At least 1 GSC impression for target keyphrase.
- Avg. position < 100 (any ranking is a baseline signal).
- If zero impressions: revisit title/meta/AEO structure.

### 30 days
- Measurable organic sessions to article URL.
- At least 1 click-through from search.
- If WooCommerce CTA links are set: measurable product page referral.

### 60–90 days
- Target keyphrase ranking trend (improving, stable, or declining).
- Revenue contribution from article-assisted purchases if trackable.
- Internal link CTR if GA4/Search Console is linked.
- Decision point: refresh, expand cluster, or reprioritize.

---

## Improvement Decision Tree

```
Measure at window N
  ├─ HTTP 200 + render OK? → No → Fix technical issues (cache, template, redirect)
  ├─ Indexed? → No (after 14d) → Request indexing; check noindex/robots
  ├─ Impressions > 0? → No (after 14d) → Improve title, meta, intro answer
  ├─ Position < 50? → No (after 30d) → Strengthen AEO, internal links, Hebrew quality
  ├─ Sessions measurable? → No (after 30d) → Check GSC click data; improve CTR signals
  ├─ Product clicks? → No → Strengthen CTA placement and anchor text
  └─ Revenue attribution? → No → Review WooCommerce funnel; check CTA URL validity
```

---

## ACBP Repeatable Delivery Cadence

For each monthly cycle (M1–M12):

1. Generate article via pipeline (M1.1 → M1.4).
2. Pass all quality gates (SEO, AEO, Hebrew, persona, internal links, Yoast, render).
3. Operator approval → publish.
4. Record measurement baseline.
5. Monitor at 7d, 14d, 30d, 90d.
6. Apply improvement actions if thresholds not met.
7. Record delivery in `record_article_delivery` (0/4 → 1/4 → … → 4/4).
8. Advance to next month slot.

This cadence must be documented in a reusable `DELIVERY_CYCLE.md` template (future run).

---

## Limitations

- GSC / GA4 credentials are not in `.env.production` — measurement is currently manual/operator-driven.
- Live WooCommerce attribution requires GA4 + WooCommerce integration (not verified as configured).
- Schema markup (Article, FAQPage) not yet confirmed on Fresco — potential AEO improvement.
- Cache-purge REST endpoints return 404 — manual WP Admin cache flush required after each connector deploy.

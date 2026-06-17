# QA_REPORT

## Status

`PASS_WITH_LIMITATIONS`

## Changed paths

See `PLAN.md`.

## Checks run

- Static lint/smoke: PASS
- Disposable integration: PASS
- Live G0 + bypass + gold article: PASS
- Fresco client-folder matrix: PASS (12/12)

## Fresco identifiers

| Field | Value |
|-------|-------|
| Parent customer ID | 6 |
| Parent article run ID (gold) | 1 |
| WordPress draft ID | 10939 |
| Content hash | `cc14bf6ee21b06498784cdc03061d130918e09357c32a8488005d7e690547d91` |
| Title | מדריך: מארז טעימות קפה |
| Edit URL | `https://fresco.cafe/wp-admin/post.php?post=10939&action=edit` |
| Public status | draft (401 on unauthenticated REST) |

## Live writes

1. Parent DB migration: `wp_acb_article_runs`, `wp_acb_article_delivery`, `wp_acb_client_members`, `wp_acb_customer_knowledge`
2. Parent article runs 1–4 for customer 6
3. Fresco draft post 10939 (authorized lighthouse run)

## Residual risks

- M1.2–M1.4 lack generated Hebrew drafts (brief-only runs)
- Fresco connector child not updated with meta enforcement
- Stale customer row ID 5 remains
- Performance KPIs unavailable until analytics integration
- Client portal needs Fresco user membership wiring

## Next gate

1. Generate M1.2–M1.4 through Parent pipeline when content artifacts exist
2. Assign `acbp_client_owner` to Fresco users + UAT portal
3. Deploy connector publisher patch to Fresco
4. Archive/trash stale draft 10938 after operator review

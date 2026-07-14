# DISCOVERY — po-m.site Create Customer Failure

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11

## Confirmed Request Mechanism
- Standard wp-admin form POST (no REST, no admin-ajax).
- Form source: `includes/admin/class-acb-customers-page.php::render_add_form()`
- Hidden field: `acb_customers_action=create`
- Nonce field: `acb_customers_nonce` (action: `acb_customers_action`)

## Handler Shortlist (Confirmed)
- `includes/admin/class-acb-customers-page.php::handle_post_actions()`
- `includes/customers/class-acb-customer-manager.php::create()`

## Failure Evidence (Server-side)
- Reproduction via wp-cli returned `WP_Error acb_customer_create_failed`.
- DB error: table `wp_acb_customers` missing.
- Evidence: `runs/2026-04-11__pom-create-customer-failure/logs/create-customer-pre.txt`

## Root Cause Candidates
- Customer tables not created on po-m.site (missing `wp_acb_customers`).
- Schema create failed for usage log table due to unquoted `year_month` column on MySQL 8 (confirmed).

## Next Steps (performed)
- Patch schema to quote `year_month`.
- Create tables via wp-cli.
- Re-run create-customer to confirm success.

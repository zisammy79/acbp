# BUGFIX REPORT — po-m.site Create Customer Failure

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11

## Symptom
- Admin UI shows: "Failed to create customer" on ACB Customers page.

## Runtime Endpoint / Handler
- UI POST to `wp-admin/admin.php?page=acb-customers&action=add`
- Handler: `ACB_Customers_Page::handle_post_actions()` → `ACB_Customer_Manager::create()`
- Error message emitted via `add_settings_error(..., $customer_id->get_error_message(), 'error')`

## Root Cause
- `wp_acb_customers` table missing.
- `ACB_Customer_Manager::create()` fails `$wpdb->insert()` and returns `WP_Error('acb_customer_create_failed', 'Failed to create customer.')`.
- Evidence: `runs/2026-04-11__pom-create-customer-failure/logs/create-customer-pre.txt`
- Additional defect: `ACB_Customer_DB::create_tables()` fails on MySQL 8 due to unquoted `year_month` column in `wp_acb_usage_log` schema, preventing full table creation. Evidence: `runs/2026-04-11__pom-create-customer-failure/logs/create-tables.txt`

## Files Changed
- `includes/customers/class-acb-customer-db.php` (quote `year_month` column and index)

## Commands Run
- See logs in `runs/2026-04-11__pom-create-customer-failure/logs/`

## Deploy Steps Used
- Patched file deployed via `scp` to:
  - `/var/www/html/wp-content/plugins/autonomous-content-bot/includes/customers/class-acb-customer-db.php`
- Re-ran `ACB_Customer_DB::create_tables()` and `update_table_version()` via wp-cli

## Logs
- Pre-fix reproduction: `logs/create-customer-pre.txt`
- Table creation (pre-fix error): `logs/create-tables.txt`
- Post-fix table creation: `logs/create-tables-post-fix.txt`
- Post-fix reproduction: `logs/create-customer-post.txt`
- Remote lint: `logs/php-lint-remote-class-acb-customer-db.txt`

## Pre-Fix Result
- `WP_Error acb_customer_create_failed` due to missing `wp_acb_customers` table.

## Post-Fix Result
- `ACB_Customer_Manager::create()` returns new customer ID (success).

## Verdict
- Customer creation now succeeds via server-side reproduction.
- UI should succeed once the admin form posts to the same handler.

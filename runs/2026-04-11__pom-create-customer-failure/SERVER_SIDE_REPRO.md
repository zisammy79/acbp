# SERVER_SIDE_REPRO — po-m.site Create Customer Failure

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11

## Approach (No wp-admin credentials)
- Used SSH + wp-cli to invoke the same server-side handler path (`ACB_Customer_Manager::create`).
- This bypasses the browser POST but exercises the same validation and DB insert.

## Commands Used
1. Confirm WP root:
   - `wp core is-installed --path=/var/www/html --allow-root`
2. Reproduce create-customer failure:
   - `wp eval '<code>' --path=/var/www/html --allow-root`
   - Log: `runs/2026-04-11__pom-create-customer-failure/logs/create-customer-pre.txt`
3. Inspect DB/table error:
   - Error in log: missing `wp_acb_customers` table
4. Create tables + update DB version:
   - `wp eval 'ACB_Customer_DB::create_tables(); ACB_Customer_DB::update_table_version();'`
   - Log: `runs/2026-04-11__pom-create-customer-failure/logs/create-tables-post-fix.txt`
5. Re-run create-customer:
   - Log: `runs/2026-04-11__pom-create-customer-failure/logs/create-customer-post.txt`

## What Was Reproduced
- The exact server-side failure: `WP_Error acb_customer_create_failed`.
- Underlying DB error: table `wp_acb_customers` missing.

## What Could Not Be Reproduced Without Browser Session
- The exact wp-admin POST/redirect response and rendered admin notice HTML.

## Limitation
- No browser session; reproduction done via wp-cli eval of the same code path.

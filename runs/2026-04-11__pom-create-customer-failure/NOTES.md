# NOTES — po-m.site Create Customer Failure

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11

## Notes
- Starting with code inspection to confirm actual request path for create-customer.
- No SSH until HTTP/wp-json evidence is insufficient.

## SSH Host Key
- po-m.site ED25519 fingerprint: SHA256:R3f3Rg+vXHmwGl5c7wsIBJ1q10DGuXRQfGgloqah/J4
- Added to known_hosts via StrictHostKeyChecking=accept-new.

## Root Cause Summary
- `wp_acb_customers` table missing on po-m.site.
- `ACB_Customer_Manager::create()` failed on `$wpdb->insert()` and returned `WP_Error acb_customer_create_failed`.
- `ACB_Customer_DB::create_tables()` failed on MySQL 8 due to unquoted `year_month` column in `wp_acb_usage_log` schema.

## Fix Applied
- Quoted `year_month` column and index in `includes/customers/class-acb-customer-db.php`.
- Deployed patched file to po-m.site and re-ran table creation.

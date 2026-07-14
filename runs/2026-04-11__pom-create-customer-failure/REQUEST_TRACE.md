# REQUEST_TRACE — po-m.site Create Customer Failure

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11

## UI Entry Point
- Page: `https://po-m.site/wp-admin/admin.php?page=acb-customers&action=add`
- Form: standard wp-admin POST to the same page (no explicit action).
- Source: `includes/admin/class-acb-customers-page.php::render_add_form()`

## Form Fields (from code)
- `acb_customers_nonce` (nonce field)
- `acb_customers_action=create`
- `name` (required)
- `monthly_limit` (optional)

## Nonce / Capability
- Nonce action: `acb_customers_action`
- Capability: `manage_options` (checked in `render_page()`)

## Handler Path
- `ACB_Customers_Page::handle_post_actions()` → `ACB_Customer_Manager::create()`

## Validation / DB Write Path
- `ACB_Customer_Manager::create()`
  - validates name
  - prepares insert into `$wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS`
  - on `$wpdb->insert()` failure returns `WP_Error('acb_customer_create_failed', 'Failed to create customer.')`

## Failure Trigger (Observed)
- Server-side reproduction returned `WP_Error acb_customer_create_failed`.
- Underlying DB error (from wp-cli output): missing `wp_acb_customers` table.
- Evidence: `runs/2026-04-11__pom-create-customer-failure/logs/create-customer-pre.txt`

## Admin Notice Rendering
- Error message shown via `add_settings_error( 'acb_customers', 'acb_customers_create', $customer_id->get_error_message(), 'error' )`
- Rendering via `settings_errors( 'acb_customers' )`

## HTTP Response / Redirect
- Standard wp-admin POST → render same admin page with notice. (Browser POST not executed in this run.)

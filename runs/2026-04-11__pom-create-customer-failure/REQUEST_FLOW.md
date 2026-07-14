# REQUEST_FLOW — po-m.site Create Customer

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11

## Entry Point Used by UI
- Standard wp-admin form POST (not REST, not admin-ajax).
- Page: `wp-admin/admin.php?page=acb-customers&action=add`
- Form source: `includes/admin/class-acb-customers-page.php::render_add_form()`

## Handler Method/Class
- `includes/admin/class-acb-customers-page.php::handle_post_actions()`
- Branch: `$action === 'create'`
- Calls: `ACB_Customer_Manager::create()`

## Request Fields Required
- `acb_customers_action=create`
- `acb_customers_nonce=<nonce>` (nonce action: `acb_customers_action`)
- `name=<string>` (required)
- `monthly_limit=<int|null>` (optional)

## Nonce/Capability Checks
- Nonce check:
  - Field name: `acb_customers_nonce`
  - Action: `acb_customers_action`
- Capability check:
  - `render_page()` enforces `current_user_can( 'manage_options' )`

## Validation Path
- `ACB_Customer_Manager::create()` sanitizes `name`, rejects empty name.
- `monthly_limit` sanitized to non-negative int or null.

## DB Write Path
- Table: `{$wpdb->prefix}acb_customers` (from `ACB_Customer_DB::TABLE_CUSTOMERS`)
- Insert via `$wpdb->insert()` in `ACB_Customer_Manager::create()`

## Failure Message Trigger
- If `$wpdb->insert()` returns `false`, method returns:
  - `WP_Error( 'acb_customer_create_failed', 'Failed to create customer.' )`
- UI displays error via `add_settings_error( 'acb_customers', 'acb_customers_create', $customer_id->get_error_message(), 'error' )`

## Runtime Failure Evidence (pending)
- Need authenticated POST to capture HTTP status/response/redirect and confirm DB failure.

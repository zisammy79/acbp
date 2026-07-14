# STAGE C PLAN — Slice 1: Status / Ping / Protocol Scaffold

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-09
**Execution tool:** Codex CLI
**Review tool:** Cursor

Baseline (pre-Slice-1):
- Connector REST: 2 routes (`/scan`, `/publish`)
- Parent remote connector: 2 methods (`call_scan`, `call_publish`)
- Admin page actions: 4 (`create`, `update`, `generate_token`, `rotate_key`)
- PROTOCOL.md: does not exist

---

## Step 1 — Create PROTOCOL.md (repo root)

**File:** `PROTOCOL.md` (new, at repo root — same level as `CLAUDE.md`)
**Action:** Copy content from `runs/2026-04-09__acb-parent-connector-split/PROTOCOL_CONTRACT_DRAFT.md`
as the initial commit of `PROTOCOL.md`. Trim any "draft" markers.

**Acceptance criteria:**
- File exists at `PROTOCOL.md`
- Contains Slice 1 contract: `/status`, `ping`, auth, version fields, error schema
- No secrets, tokens, or credentials in the file
- Readable as plain markdown

**Verify:**
```bash
php -l PROTOCOL.md      # not a PHP file — skip
ls -la PROTOCOL.md      # confirm it exists
```

---

## Step 2 — Add `/status` route to connector REST

**File:** `acb-site-connector/includes/class-connector-rest.php`

**What to add inside `register_routes()`:**
```php
register_rest_route( 'acb-connector/v1', '/status', array(
    'methods'             => 'GET',
    'callback'            => array( __CLASS__, 'handle_status' ),
    'permission_callback' => array( 'ACB_Connector_Auth', 'validate_request' ),
) );
```

**What to add as a new method (after `handle_publish()`):**
```php
public static function handle_status( WP_REST_Request $request ) {
    $creds = ACB_Connector_Auth::get_credentials();
    $last_article_at = null;
    if ( ! empty( $creds['last_article'] ) && is_array( $creds['last_article'] ) ) {
        $last_article_at = $creds['last_article']['created_at'] ?? null;
    }

    return rest_ensure_response( array(
        'paired'            => ! empty( $creds['api_key'] ),
        'customer_id'       => isset( $creds['customer_id'] ) ? (int) $creds['customer_id'] : null,
        'connector_version' => ACB_CONNECTOR_VERSION,
        'last_scan_at'      => $creds['last_scan_at'] ?? null,
        'last_article_at'   => $last_article_at,
    ) );
}
```

**Constraints:**
- Do not modify `handle_scan()` or `handle_publish()`
- Do not modify `register_routes()` beyond adding the new route block
- The method must appear after `handle_publish()` — do not reorder existing methods

**Verify:**
```bash
php -l acb-site-connector/includes/class-connector-rest.php
```

---

## Step 3 — Add `call_status()` and version scaffold to parent remote connector

**File:** `includes/customers/class-acb-remote-connector.php`

**What to add at the top of the class body (before `call_scan()`):**
```php
/**
 * Minimum supported connector version for Slice 1 compatibility checks.
 */
const MIN_CONNECTOR_VERSION = '1.0.0';

/**
 * Check if an installed connector version meets the minimum.
 *
 * @param string $installed Connector version string from status response.
 * @return bool
 */
public static function check_min_version( string $installed ): bool {
    if ( $installed === '' ) {
        return false;
    }
    return version_compare( $installed, self::MIN_CONNECTOR_VERSION, '>=' );
}
```

**What to add after `call_publish()` (before the private `get_customer_api_key()`):**
```php
/**
 * Call the connector's status endpoint.
 *
 * @param int $customer_id
 * @return array|WP_Error Status payload array, or WP_Error on failure.
 */
public static function call_status( int $customer_id ) {
    $customer = ACB_Customer_Manager::get( $customer_id );
    if ( ! $customer || empty( $customer['site_url'] ) || empty( $customer['api_key_hash'] ) ) {
        return new WP_Error( 'acb_customer_invalid', 'Customer not paired.' );
    }
    if ( $customer['status'] === 'suspended' ) {
        return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
    }

    $api_key = self::get_customer_api_key( $customer_id );
    if ( is_wp_error( $api_key ) ) {
        return $api_key;
    }

    $endpoint = trailingslashit( $customer['site_url'] ) . 'wp-json/acb-connector/v1/status';
    $response = wp_remote_get( $endpoint, array(
        'timeout' => 10,
        'headers' => array(
            'Authorization' => 'Bearer ' . $api_key,
        ),
    ) );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = wp_remote_retrieve_body( $response );
    $payload = json_decode( $body, true );
    if ( $code < 200 || $code >= 300 || ! is_array( $payload ) ) {
        return new WP_Error( 'acb_status_failed', 'Status check failed.', array( 'status' => $code ) );
    }

    // Annotate with version compatibility warning (non-blocking in Slice 1).
    $version = (string) ( $payload['connector_version'] ?? '' );
    if ( $version !== '' && ! self::check_min_version( $version ) ) {
        $payload['version_warning'] = sprintf(
            'Connector version %s is below minimum %s.',
            $version,
            self::MIN_CONNECTOR_VERSION
        );
    }

    return $payload;
}
```

**Constraints:**
- Do not modify `call_scan()` or `call_publish()`
- Do not modify `get_customer_api_key()` or its behavior
- `call_status()` must appear between `call_publish()` and the private `get_customer_api_key()` method

**Verify:**
```bash
php -l includes/customers/class-acb-remote-connector.php
```

---

## Step 4 — Wire Check Connection to parent admin UI

**File:** `includes/admin/class-acb-customers-page.php`

### 4a — Add handler in `handle_post_actions()`

Add this block at the end of `handle_post_actions()`, after the `rotate_key` block (around line 113, before the closing brace):

```php
if ( $action === 'check_connection' ) {
    $customer_id = absint( $_POST['customer_id'] ?? 0 );
    $result = ACB_Remote_Connector::call_status( $customer_id );
    if ( is_wp_error( $result ) ) {
        add_settings_error(
            'acb_customers',
            'acb_customers_check',
            $result->get_error_message(),
            'error'
        );
        return;
    }
    $version = esc_html( $result['connector_version'] ?? 'unknown' );
    $last_scan = esc_html( $result['last_scan_at'] ?? __( 'never', 'autonomous-content-bot' ) );
    $message = sprintf(
        /* translators: 1: connector version, 2: last scan time */
        __( 'Connector is live. Version: %1$s. Last scan: %2$s.', 'autonomous-content-bot' ),
        $version,
        $last_scan
    );
    if ( ! empty( $result['version_warning'] ) ) {
        $message .= ' ' . esc_html( $result['version_warning'] );
    }
    add_settings_error( 'acb_customers', 'acb_customers_check', $message, 'success' );
}
```

### 4b — Add form in `render_provision()`

After the closing `</form>` of the rotate_key form (around line 271), add:

```php
<?php if ( ! empty( $customer['site_url'] ) ) : ?>
    <form method="post" style="margin-top:12px;">
        <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
        <input type="hidden" name="acb_customers_action" value="check_connection" />
        <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
        <?php submit_button( __( 'Check Connection', 'autonomous-content-bot' ), 'secondary' ); ?>
    </form>
<?php endif; ?>
```

**Constraints:**
- Do not modify existing forms (generate_token, rotate_key)
- Do not modify `render_list()`, `render_edit_form()`, or `render_add_form()`
- Do not add JavaScript or enqueue any scripts
- Reuse the existing nonce action `acb_customers_action` and nonce key `acb_customers_nonce`
- The form must only render when `$customer['site_url']` is non-empty

**Verify:**
```bash
php -l includes/admin/class-acb-customers-page.php
```

---

## Acceptance Criteria — Slice 1 Complete

| Criterion | How to verify |
|---|---|
| `GET acb-connector/v1/status` route registered | `php -l` + curl test |
| Status response contains all 5 fields | curl response inspection |
| `ACB_Remote_Connector::call_status()` exists | `php -l` passes |
| `MIN_CONNECTOR_VERSION` constant defined | grep confirms |
| `check_min_version()` defined | grep confirms |
| `check_connection` action in `handle_post_actions()` | grep + manual UI |
| "Check Connection" form in `render_provision()` | grep + manual UI |
| `PROTOCOL.md` exists at repo root | `ls PROTOCOL.md` |
| All 3 PHP files pass syntax | `php -l` |
| Smoke passes | `bash scripts/sf smoke` |

---

## Merge Notes

- No DB schema changes — no migration needed
- No new option keys — no cleanup needed
- No plugin version bump required for Slice 1 (version bump planned for auth hardening slice)
- Connector plugin zip/release: rebuild after all slices are complete, not per slice

---

## QA_REPORT Update Instructions for Codex

After each step, append to `runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md`:
```
## Slice 1 — Step N — <date>
Command: <command run>
Result: PASS / FAIL
Notes: <any relevant output>
```

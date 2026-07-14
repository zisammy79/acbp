# SLICE 2 STAGE C PACKET — Auth Hardening and Pairing Lifecycle

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Stage:** C — Approved for implementation
**Mechanic:** Codex CLI
**Reviewer:** Cursor (diff review, nonce compliance, migration block correctness)

All four decisions signed off. Plan is locked. This packet is the single source of
truth for Stage C execution. Do not implement anything not listed here.

---

## Approved Scope

Close GAP-2 (plaintext key on connector) and GAP-6 (no disconnect/revoke flow).

**In scope — exactly:**
1. `class-connector-auth.php`: hash storage + in-place migration + updated validation
2. `class-connector-rest.php`: `POST /disconnect` endpoint
3. `class-connector-settings-page.php` + `acb-site-connector.php`: "Disconnect" button + handler
4. `class-acb-pairing-manager.php`: `revoke_api_key()` method
5. `class-acb-customers-page.php`: "Revoke" action handler + UI; soft-deprecate Rotate button
6. `PROTOCOL.md`: §2 auth update, §5.4 new endpoint, version bump to 1.1.0

**Hard out of scope — do not touch:**
- `class-connector-scanner.php`
- `class-connector-publisher.php`
- `class-connector-pairing.php`
- `class-acb-remote-connector.php`
- `class-acb-customers-rest.php`
- Any agent, orchestrator, AEO, or LLM-provider file
- `exchange_token()` logic (no changes)
- DB schema (no migrations)
- scan, publish, status endpoint schemas (no changes)

---

## Decision Constraints for Implementation

| Decision | Constraint on code |
|---|---|
| D1 | SHA-256 hash is stored and compared only. It is NEVER transmitted over the wire. |
| D2 | Migration block in `validate_request()` is the only in-place migration path. No other migration code. |
| D3 | `revoke_api_key()` makes no HTTP call to connector. `clear_credentials()` makes no HTTP call to parent. |
| D4 | `rotate_key` handler block in `handle_post_actions()` stays. `ACB_Pairing_Manager::rotate_key()` is not changed. Only the UI form is removed from `render_provision()`. |

---

## File Touch List

```
acb-site-connector/includes/class-connector-auth.php        MODIFY
acb-site-connector/includes/class-connector-rest.php        MODIFY
acb-site-connector/admin/class-connector-settings-page.php  MODIFY
acb-site-connector/acb-site-connector.php                   MODIFY  (hook + version bump)
includes/customers/class-acb-pairing-manager.php            MODIFY
includes/admin/class-acb-customers-page.php                 MODIFY
PROTOCOL.md                                                  MODIFY
```

No new files.

---

## Step 2A — `class-connector-auth.php`

### `store_credentials()` — one field change

Change the stored field from `api_key` (plaintext) to `api_key_hash` (SHA-256 hex).
Only this one line changes inside the array literal:

```php
// Before:
'api_key' => $api_key,

// After:
'api_key_hash' => hash( 'sha256', $api_key ),
```

No other changes to `store_credentials()`.

### `get_credentials()` — updated null guard

The null guard must accept both legacy credentials (api_key field) and new credentials
(api_key_hash field). If only one is present, return the array. If neither is present,
return null.

```php
// Before (original):
if ( ! $creds || empty( $creds['api_key'] ) ) {
    return null;
}
return $creds;

// After:
if ( ! $creds ) {
    return null;
}
if ( empty( $creds['api_key'] ) && empty( $creds['api_key_hash'] ) ) {
    return null;
}
return $creds;
```

### `validate_request()` — migration block + hash comparison

Insert the migration block immediately after the `$creds = self::get_credentials()`
call and the existing null check on `$creds`. Then replace the final comparison.

```php
// D2: In-place migration from legacy plaintext storage.
// Fires once per existing connector, on first authenticated call after Slice 2 deploy.
// Condition: plaintext api_key present, api_key_hash absent.
if ( ! empty( $creds['api_key'] ) && empty( $creds['api_key_hash'] ) ) {
    $creds['api_key_hash'] = hash( 'sha256', $creds['api_key'] );
    unset( $creds['api_key'] );
    update_option( self::OPTION_CREDENTIALS, $creds );
}

// Inconsistent state: option exists but no usable credential field. Must re-pair.
if ( empty( $creds['api_key_hash'] ) ) {
    return false;
}

// D1: Hash incoming Bearer token; compare against stored hash only.
// Neither the hash nor the plaintext is transmitted.
$incoming_hash = hash( 'sha256', $api_key );
if ( ! hash_equals( $creds['api_key_hash'], $incoming_hash ) ) {
    return false;
}
return true;
```

Remove the old plaintext comparison line (the original `hash_equals($creds['api_key'], $api_key)` or equivalent).

### Verify 2A
```bash
php -l acb-site-connector/includes/class-connector-auth.php

# api_key_hash present in store, get, validate:
grep -n "api_key_hash" acb-site-connector/includes/class-connector-auth.php
# Expected: ≥3 distinct matches

# No plaintext write in store_credentials:
grep -n "'api_key'" acb-site-connector/includes/class-connector-auth.php
# Expected: 0 results (the plaintext field name is gone from all writes)

# Migration block present:
grep -n "D2\|in-place migration" acb-site-connector/includes/class-connector-auth.php
# Expected: comment present in validate_request
```

---

## Step 2B — `class-connector-rest.php`

### Add route in `register_routes()`

```php
register_rest_route( 'acb-connector/v1', '/disconnect', array(
    'methods'             => 'POST',
    'callback'            => array( __CLASS__, 'handle_disconnect' ),
    'permission_callback' => array( 'ACB_Connector_Auth', 'validate_request' ),
) );
```

### Add handler method (after `handle_status()`)

```php
public static function handle_disconnect( WP_REST_Request $request ) {
    ACB_Connector_Auth::clear_credentials();
    return rest_ensure_response( array( 'disconnected' => true ) );
}
```

`permission_callback` runs `validate_request` before `handle_disconnect`. If the
Bearer token is valid (including after migration), credentials are cleared.
After clearing, all subsequent requests return 401.

### Verify 2B
```bash
php -l acb-site-connector/includes/class-connector-rest.php
grep -n "disconnect\|handle_disconnect" acb-site-connector/includes/class-connector-rest.php
# Expected: route registration + handler method, both present
```

---

## Step 2C — Connector admin "Disconnect" button

### `acb-site-connector.php` — register hook

```php
add_action(
    'admin_post_acb_connector_disconnect',
    array( 'ACB_Connector_Settings_Page', 'handle_disconnect_request' )
);
```

Add alongside the existing `admin_post_*` hooks (or wherever other admin-post
hooks are registered in the main file).

### `class-connector-settings-page.php` — handler method

Add as a new public static method:

```php
public static function handle_disconnect_request(): void {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized', 'acb-site-connector' ) );
    }
    check_admin_referer( 'acb_connector_disconnect' );
    ACB_Connector_Auth::clear_credentials();
    set_transient( 'acb_connector_notice', array(
        'type'    => 'success',
        'message' => __( 'Disconnected successfully.', 'acb-site-connector' ),
    ), 30 );
    wp_safe_redirect( admin_url( 'options-general.php?page=acb-site-connector' ) );
    exit;
}
```

### `class-connector-settings-page.php` — UI form in `render_page()`

Add the form inside the area that shows when `$creds` is set (i.e., connector is
currently paired). Show after the existing credentials display:

```php
<?php if ( $creds ) : ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
          style="margin-top:12px;">
        <?php wp_nonce_field( 'acb_connector_disconnect' ); ?>
        <input type="hidden" name="action" value="acb_connector_disconnect" />
        <?php submit_button( __( 'Disconnect', 'acb-site-connector' ), 'delete' ); ?>
    </form>
<?php endif; ?>
```

### Verify 2C
```bash
php -l acb-site-connector/admin/class-connector-settings-page.php
php -l acb-site-connector/acb-site-connector.php

# Nonce string must match on both sides:
grep -n "acb_connector_disconnect" \
  acb-site-connector/admin/class-connector-settings-page.php
# Expected: exactly 2 matches — one in wp_nonce_field(), one in check_admin_referer()

grep -n "acb_connector_disconnect" acb-site-connector/acb-site-connector.php
# Expected: 1 match — the add_action() hook registration
```

---

## Step 2D — `class-acb-pairing-manager.php`

### Prerequisite check

Before writing, confirm these two things:

```bash
# 1. delete_api_key_secret() exists and its signature:
grep -n "function delete_api_key_secret\|delete_api_key_secret" \
  includes/customers/class-acb-pairing-manager.php

# 2. How acb_customer_api_keys option is keyed (needed for delete):
grep -n "acb_customer_api_keys" includes/customers/class-acb-pairing-manager.php
```

If `delete_api_key_secret()` does not exist, implement it as a thin wrapper before
writing `revoke_api_key()`. Do not implement `revoke_api_key()` until the delete
path is confirmed.

### `revoke_api_key()` — add after `rotate_key()`

```php
/**
 * Revoke a customer's API key. Clears both the encrypted key and the hash.
 * Sets customer status to disconnected.
 * Does NOT make a remote call to the connector (D3: independent operations).
 *
 * @param int $customer_id
 * @return true|WP_Error
 */
public static function revoke_api_key( int $customer_id ) {
    global $wpdb;

    $customer = ACB_Customer_Manager::get( $customer_id );
    if ( ! $customer ) {
        return new WP_Error( 'acb_customer_not_found', 'Customer not found.' );
    }

    self::delete_api_key_secret( $customer_id );

    $table   = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
    $updated = $wpdb->update(
        $table,
        array(
            'api_key_hash' => null,
            'status'       => 'disconnected',
            'updated_at'   => current_time( 'mysql' ),
        ),
        array( 'id' => $customer_id ),
        array( '%s', '%s', '%s' ),
        array( '%d' )
    );

    if ( false === $updated ) {
        return new WP_Error( 'acb_revoke_failed', 'Failed to revoke API key.' );
    }

    return true;
}
```

### Verify 2D
```bash
php -l includes/customers/class-acb-pairing-manager.php
grep -n "function revoke_api_key" includes/customers/class-acb-pairing-manager.php
# Expected: 1 match
grep -n "api_key_hash.*null\|null.*api_key_hash\|disconnected" \
  includes/customers/class-acb-pairing-manager.php
# Expected: both present inside revoke_api_key()
```

---

## Step 2E — `class-acb-customers-page.php`

### `handle_post_actions()` — add `revoke` handler

Add after the existing `rotate_key` handler block (leave that block untouched):

```php
if ( $action === 'revoke' ) {
    $customer_id = absint( $_POST['customer_id'] ?? 0 );
    $result      = ACB_Pairing_Manager::revoke_api_key( $customer_id );
    if ( is_wp_error( $result ) ) {
        add_settings_error(
            'acb_customers',
            'acb_customers_revoke',
            $result->get_error_message(),
            'error'
        );
        return;
    }
    add_settings_error(
        'acb_customers',
        'acb_customers_revoke',
        __( 'API key revoked. Customer status set to disconnected.', 'autonomous-content-bot' ),
        'success'
    );
}
```

### `render_provision()` — replace UI form only

Find the "Rotate API Key" `<form>` block in `render_provision()` and replace the
entire form element with:

```php
<form method="post" style="margin-top:12px;">
    <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
    <input type="hidden" name="acb_customers_action" value="revoke" />
    <input type="hidden" name="customer_id"
           value="<?php echo esc_attr( $customer_id ); ?>" />
    <?php submit_button(
        __( 'Revoke API Key', 'autonomous-content-bot' ),
        'delete'
    ); ?>
</form>
```

**Do NOT remove** the `rotate_key` handler in `handle_post_actions()`.
**Do NOT modify** `ACB_Pairing_Manager::rotate_key()`.

### Verify 2E
```bash
php -l includes/admin/class-acb-customers-page.php

# revoke handler present in handle_post_actions:
grep -n "action.*revoke\|revoke.*action\|revoke_api_key" \
  includes/admin/class-acb-customers-page.php

# rotate_key handler retained (not removed from handle_post_actions):
grep -n "rotate_key" includes/admin/class-acb-customers-page.php
# Expected: appears in handle_post_actions() block; absent from render_provision() form

# Rotate button gone from UI:
grep -n "Rotate API Key" includes/admin/class-acb-customers-page.php
# Expected: 0 results
```

---

## Step 2F — `PROTOCOL.md`

### §2 (Authentication) — update connector storage description

Replace the connector credential storage line(s) to read:

```
4. Connector stores: SHA-256 hash of key in wp_options (acb_connector_credentials)
   as field `api_key_hash`. Plaintext key is never persisted after Slice 2.
5. Connector validates: hash_equals( stored_api_key_hash, hash('sha256', incoming_token) )
6. Migration: existing connectors with legacy plaintext `api_key` field are upgraded
   in-place on first authenticated call. No operator action required for existing pairs.
```

### §5 — Add new endpoint section

```markdown
### 5.4 POST /disconnect

**Namespace:** `acb-connector/v1`
**Auth:** Bearer token required (same as scan/publish/status)
**Added:** Slice 2 (connector 1.1.0)

**Purpose:** Clear connector credentials. After this call, the connector rejects
all Bearer tokens with 401. Does not contact the parent.

**Request:**
POST {connector_url}/wp-json/acb-connector/v1/disconnect
Authorization: Bearer <api_key>

**Response (200 OK):**
{"disconnected": true}

**Response (401 — not authenticated):**
{"code": "acb_unauthorized", "message": "..."}

**Note:** This operation is independent of parent-side revoke (D3). Both sides
should be operated together by the administrator for a clean disconnect.
After calling /disconnect, the connector must re-pair to restore operation.
```

### Header / version table

Update the connector version entry:
- ACB Site Connector: `1.1.0` (breaking auth change — plaintext → hash storage)

Update minimum connector version requirement:
- Minimum connector version for parent compatibility: `1.1.0`

### §10 Open Items — update

Remove: auth hardening and disconnect gap items (now closed).
Add:
```
- Slice 2 delivered: connector hash storage (GAP-2), disconnect/revoke flow (GAP-6)
- Operator note: parent Revoke + connector Disconnect are independent actions;
  perform both for a clean lifecycle close.
- Slice 3 open: post_id traceability (GAP-7)
```

### Verify 2F
```bash
grep -c "api_key_hash" PROTOCOL.md
# Expected: ≥2

grep -c "POST /disconnect\|acb-connector/v1/disconnect" PROTOCOL.md
# Expected: ≥2

grep "1\.1\.0" PROTOCOL.md
# Expected: ≥2 (version table entry + minimum version line)
```

---

## Version Bump (part of Step 2F / main file)

**File:** `acb-site-connector/acb-site-connector.php`

Update both the plugin header comment and the constant:

```php
// Plugin header:
// Version: 1.1.0

// Constant:
define( 'ACB_CONNECTOR_VERSION', '1.1.0' );
```

**File:** `includes/customers/class-acb-remote-connector.php`

**DEFER this change** until Slice 2 is deployed to all active connectors.
When ready: `const MIN_CONNECTOR_VERSION = '1.1.0';`

---

## Execution Order

Steps must be executed and verified in order. Do not batch. Each step has a lint gate.

```
2A → verify 2A → 2B → verify 2B → 2C → verify 2C →
2D → verify 2D → 2E → verify 2E → 2F → verify 2F →
version bump → smoke
```

---

## Final Verification Gate

```bash
# Lint all modified PHP files:
php -l acb-site-connector/includes/class-connector-auth.php
php -l acb-site-connector/includes/class-connector-rest.php
php -l acb-site-connector/admin/class-connector-settings-page.php
php -l acb-site-connector/acb-site-connector.php
php -l includes/customers/class-acb-pairing-manager.php
php -l includes/admin/class-acb-customers-page.php

# Smoke:
bash scripts/sf smoke
```

All lint checks must pass. Smoke must pass. Then update `QA_REPORT.md` and
`metrics.json` per SLICE2_VERIFICATION.md template.

---

## Rollback

Any step can be independently reverted. No DB schema changes. No destructive
wp_options writes (migration is additive on first auth; other steps only clear
or null-set existing values).

If connector Step 2A is reverted after a migration has already run on a live
connector: the `api_key` plaintext is gone from wp_options (migration cleared it),
but the old code expects `api_key`. The connector will fail auth. Operator must
re-pair if reverting 2A after migration has fired.

---

## Artifacts to Update After Stage C

| Artifact | Update |
|---|---|
| `QA_REPORT.md` | Append Slice 2 verification table (template in SLICE2_VERIFICATION.md) |
| `metrics.json` | Add `slice_2` status block |
| `PROTOCOL.md` | Already updated in Step 2F |
| `mailbox/codex/STATUS.md` | Mark Slice 2 Stage C complete |
| `mailbox/claude/STATUS.md` | Update with Slice 2 verdict after QA |

---

## Handoff Notes for Cursor Review

After Codex delivers the implementation:

1. **Migration block correctness:** In `validate_request()`, confirm:
   - Condition fires only when `api_key` present AND `api_key_hash` absent.
   - `update_option()` called with the option key `self::OPTION_CREDENTIALS`.
   - `unset($creds['api_key'])` runs before the update (plaintext not re-persisted).
   - The in-memory `$creds` used for the subsequent comparison reflects the migration.

2. **Nonce compliance:**
   - Connector admin form: `wp_nonce_field('acb_connector_disconnect')` and
     `check_admin_referer('acb_connector_disconnect')` — strings must match exactly.
   - Parent admin form: uses existing `'acb_customers_action'` / `'acb_customers_nonce'` —
     confirm revoke form matches the nonce pair already verified by `handle_post_actions()`.

3. **D4 soft deprecation check:** `rotate_key` handler block remains in
   `handle_post_actions()`. No form with `value="rotate_key"` in `render_provision()`.

4. **D3 independence check:** `revoke_api_key()` contains no `wp_remote_post()` or
   `ACB_Remote_Connector::*` calls.

5. **D1 constraint check:** No hash value appears in any HTTP request/response body
   or header. Hashes are only read from and written to `wp_options`.

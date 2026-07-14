# SLICE 2 PLAN — Auth Hardening and Pairing Lifecycle

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Stage:** C (Approved) — all four decisions signed off 2026-04-11

D2 and D4 were revised from the original recommendation. This plan reflects
the approved final decisions. See SLICE2_DECISIONS.md §Human Sign-off Record.

---

## Goal

Close GAP-2 (plaintext key on connector) and GAP-6 (no disconnect/revoke flow).
Produce a clean pairing lifecycle: pair → use → revoke/disconnect → re-pair.

---

## Assumptions

1. D1: Connector stores SHA-256 hash for at-rest validation only. Hash is never
   transmitted; it is a storage artifact compared against `hash('sha256', $incoming)`.
2. D2 (REVISED): In-place migration for valid existing pairings. `validate_request()`
   detects legacy plaintext `api_key`, hashes it, writes `api_key_hash`, removes
   `api_key` — all in one auth call, transparently. Re-pair is required only when
   both fields are absent (no credentials) or state is inconsistent.
3. D3: Revoke (parent) and disconnect (connector) are independent operations.
4. D4 (REVISED SOFT DEPRECATION): "Rotate API Key" button removed from normal UI.
   `rotate_key` action handler in `handle_post_actions()` is retained (not deleted).
   `rotate_key()` method in `ACB_Pairing_Manager` is retained.
5. `ACB_Pairing_Manager::exchange_token()` is NOT changed in Slice 2 (it already
   blocks re-pair if `api_key_hash` is set, which is correct behavior post-revoke).
6. No changes to scan, publish, status endpoints or their response schemas.
7. `php -l` + `bash scripts/sf smoke` remain the minimum verification gates.

---

## Baseline

From `SLICE1_FINAL_VERDICT.md` (PASS) and current code reads:

| Item | Current state |
|---|---|
| Connector credential storage | `api_key` plaintext in `acb_connector_credentials` |
| Connector auth validation | `hash_equals($creds['api_key'], $incoming)` |
| Connector disconnect endpoint | Does not exist |
| Connector disconnect UI | Does not exist |
| Parent revoke method | Does not exist |
| Parent revoke UI | "Rotate API Key" button exists; no "Revoke" |
| Pairing token flow | ✓ Correct (SHA-256 hashed, 48hr expiry, cleared on use) |
| Parent key storage (outbound) | ✓ AES-256-CBC encrypted in `acb_customer_api_keys` option |

---

## File Touch List

```
acb-site-connector/includes/class-connector-auth.php        MODIFY
acb-site-connector/includes/class-connector-rest.php        MODIFY
acb-site-connector/admin/class-connector-settings-page.php  MODIFY
includes/customers/class-acb-pairing-manager.php            MODIFY
includes/admin/class-acb-customers-page.php                 MODIFY
PROTOCOL.md                                                  MODIFY
```

No new files. No changes to: `class-connector-scanner.php`, `class-connector-publisher.php`,
`class-connector-pairing.php`, `class-acb-remote-connector.php`, `class-acb-customers-rest.php`,
or any agent/orchestrator/AEO files.

---

## Ordered Steps

### Step 2A — Connector: hash-based key storage with in-place migration

**File:** `acb-site-connector/includes/class-connector-auth.php`

**Change 1 — `store_credentials()`:** Write `api_key_hash`, not `api_key`.
New pairings store the hash; plaintext never persisted after Slice 2 deploy.

```php
// Change in store_credentials():
'api_key_hash' => hash( 'sha256', $api_key ),  // replaces: 'api_key' => $api_key
```

**Change 2 — `get_credentials()`:** Null check must accept both legacy (api_key)
and new (api_key_hash) credentials. Do NOT gate on api_key_hash alone — that
would break migration by returning null before validate_request() can migrate.

```php
// Updated get_credentials() null guard:
if ( ! $creds ) {
    return null;
}
if ( empty( $creds['api_key'] ) && empty( $creds['api_key_hash'] ) ) {
    return null; // unpaired or corrupted — neither field present
}
return $creds;
```

**Change 3 — `validate_request()`:** Add in-place migration block (D2), then
hash the incoming token before comparison.

```php
// After $creds = self::get_credentials():

// D2: In-place migration from Slice 1 legacy plaintext storage.
// Condition: api_key present (plaintext), api_key_hash absent.
// Migrates by hashing in-place; removes plaintext field; persists.
// This block runs once per existing connector, on first auth after Slice 2 deploy.
if ( ! empty( $creds['api_key'] ) && empty( $creds['api_key_hash'] ) ) {
    $creds['api_key_hash'] = hash( 'sha256', $creds['api_key'] );
    unset( $creds['api_key'] );
    update_option( self::OPTION_CREDENTIALS, $creds );
}

// Inconsistent state: option exists but no usable credential field.
// Re-pair required.
if ( empty( $creds['api_key_hash'] ) ) {
    return false;
}

$incoming_hash = hash( 'sha256', $api_key );
if ( ! hash_equals( $creds['api_key_hash'], $incoming_hash ) ) {
    return false;
}
return true;
```

**Change 4 — remove `api_key` writes:** After this change, `store_credentials()`
writes only `api_key_hash`. The migration block in `validate_request()` is the
only reader of `api_key` (to hash and clear it). No method writes `api_key`
(plaintext) to `acb_connector_credentials` after Slice 2.

**Migration behavior (automatic, no operator action for existing pairs):**
On first authenticated call after Slice 2 connector deploy:
1. `validate_request()` reads credentials — finds `api_key` (plaintext), no `api_key_hash`.
2. Migration block fires: hashes api_key → writes api_key_hash → removes api_key.
3. Auth check runs against `api_key_hash`. Passes if token is correct.
4. Subsequent calls: `api_key` is gone; `api_key_hash` present; migration block skips.

Re-pair is still required if: option is entirely missing, or both fields are absent
(state the migration block cannot recover from).

**Verify:**
```bash
php -l acb-site-connector/includes/class-connector-auth.php

# store_credentials writes api_key_hash, not api_key:
grep -n "api_key_hash\|'api_key'" acb-site-connector/includes/class-connector-auth.php
# Expected: api_key_hash in store/get/validate/migrate; no api_key write in store_credentials

# Migration block present:
grep -n "D2\|in-place migration\|api_key.*api_key_hash" \
  acb-site-connector/includes/class-connector-auth.php
```

---

### Step 2B — Connector: `/disconnect` endpoint

**File:** `acb-site-connector/includes/class-connector-rest.php`

**Add to `register_routes()`:**
```php
register_rest_route( 'acb-connector/v1', '/disconnect', array(
    'methods'             => 'POST',
    'callback'            => array( __CLASS__, 'handle_disconnect' ),
    'permission_callback' => array( 'ACB_Connector_Auth', 'validate_request' ),
) );
```

**Add handler method (after `handle_status()`):**
```php
public static function handle_disconnect( WP_REST_Request $request ) {
    ACB_Connector_Auth::clear_credentials();
    return rest_ensure_response( array( 'disconnected' => true ) );
}
```

The auth check (`validate_request`) runs before the handler. If the caller provides
a valid Bearer token, credentials are cleared. After clearing, subsequent calls
return 401 (no `api_key_hash` in options).

**Verify:**
```bash
php -l acb-site-connector/includes/class-connector-rest.php
grep -n "disconnect\|handle_disconnect" acb-site-connector/includes/class-connector-rest.php
```

---

### Step 2C — Connector admin: "Disconnect" button

**File:** `acb-site-connector/admin/class-connector-settings-page.php`

**Add `handle_pair_request()` to handle the `disconnect` case:**
Add a new action handler `acb_connector_disconnect` via `admin_post`:

In `acb-site-connector.php` (main file), add:
```php
add_action( 'admin_post_acb_connector_disconnect', array( 'ACB_Connector_Settings_Page', 'handle_disconnect_request' ) );
```

In `class-connector-settings-page.php`, add:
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

In `render_page()`, add a "Disconnect" form (shown only when credentials exist):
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

**Verify:**
```bash
php -l acb-site-connector/admin/class-connector-settings-page.php
php -l acb-site-connector/acb-site-connector.php
grep -n "disconnect\|handle_disconnect" acb-site-connector/admin/class-connector-settings-page.php
grep -n "acb_connector_disconnect" acb-site-connector/acb-site-connector.php
```

---

### Step 2D — Parent: `revoke_api_key()` method

**File:** `includes/customers/class-acb-pairing-manager.php`

**Add after `rotate_key()`:**
```php
/**
 * Revoke a customer's API key and mark them disconnected.
 * Does NOT make a remote call to the connector.
 */
public static function revoke_api_key( int $customer_id ) {
    global $wpdb;

    $customer = ACB_Customer_Manager::get( $customer_id );
    if ( ! $customer ) {
        return new WP_Error( 'acb_customer_not_found', 'Customer not found.' );
    }

    self::delete_api_key_secret( $customer_id );

    $table = $wpdb->prefix . ACB_Customer_DB::TABLE_CUSTOMERS;
    $updated = $wpdb->update(
        $table,
        array(
            'api_key_hash'  => null,
            'status'        => 'disconnected',
            'updated_at'    => current_time( 'mysql' ),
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

**Verify:**
```bash
php -l includes/customers/class-acb-pairing-manager.php
grep -n "revoke_api_key" includes/customers/class-acb-pairing-manager.php
```

---

### Step 2E — Parent admin: "Revoke" action; soft deprecation of "Rotate API Key"

**File:** `includes/admin/class-acb-customers-page.php`

**D4 soft deprecation:** The UI button is removed; the backend handler stays.
`rotate_key()` in `ACB_Pairing_Manager` is not touched.

**In `handle_post_actions()` — two changes:**

1. Add `revoke` handler (after the existing `rotate_key` block — leave that block):
```php
if ( $action === 'revoke' ) {
    $customer_id = absint( $_POST['customer_id'] ?? 0 );
    $result = ACB_Pairing_Manager::revoke_api_key( $customer_id );
    if ( is_wp_error( $result ) ) {
        add_settings_error( 'acb_customers', 'acb_customers_revoke',
            $result->get_error_message(), 'error' );
        return;
    }
    add_settings_error( 'acb_customers', 'acb_customers_revoke',
        __( 'API key revoked. Customer status set to disconnected.', 'autonomous-content-bot' ),
        'success' );
}
```

2. Leave the `rotate_key` handler block in `handle_post_actions()` as-is.
   Do NOT remove it. It remains callable via direct POST for migration fallback.

**In `render_provision()` — UI only:**

Replace the "Rotate API Key" form with the "Revoke API Key" form.
Do not add any new UI entry point for rotate_key.

```php
// Replace the existing rotate_key submit form with:
<form method="post" style="margin-top:12px;">
    <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
    <input type="hidden" name="acb_customers_action" value="revoke" />
    <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
    <?php submit_button( __( 'Revoke API Key', 'autonomous-content-bot' ), 'delete' ); ?>
</form>
```

**What is NOT changed in this step:**
- `rotate_key` handler block in `handle_post_actions()` — retained
- `ACB_Pairing_Manager::rotate_key()` method — retained, untouched
- Any other references to `rotate_key` in non-UI code

**Verify:**
```bash
php -l includes/admin/class-acb-customers-page.php

# revoke handler added:
grep -n "revoke\|revoke_api_key" includes/admin/class-acb-customers-page.php

# rotate_key handler still present in handle_post_actions():
grep -n "rotate_key" includes/admin/class-acb-customers-page.php
# Expected: appears in handle_post_actions() handler block; does NOT appear in render_provision() form

# UI: no Rotate button in render output:
grep -n "Rotate API Key" includes/admin/class-acb-customers-page.php
# Expected: zero results (button removed from UI)
```

---

### Step 2F — PROTOCOL.md update

**File:** `PROTOCOL.md`

**Changes:**

1. Update §2 (Authentication) — key lifecycle item 4:
   ```
   4. Connector stores: SHA-256 hash of key in `wp_options` (`acb_connector_credentials`)
      as field `api_key_hash`
   5. Connector validates: hash_equals( stored_api_key_hash, hash('sha256', incoming_token) )
   ```

2. Add new endpoint to §5:

```
### 5.4 POST /disconnect (NEW in Slice 2)

**Purpose:** Clear connector credentials. Makes the connector reject all subsequent
Bearer tokens. Does not contact the parent.

**Request:**
POST {connector_url}/wp-json/acb-connector/v1/disconnect
Authorization: Bearer <api_key>

**Response (200 OK):**
{"disconnected": true}

**Note:** After this call, all subsequent requests to the connector will return
401 acb_unauthorized.
```

3. Update §10 Open Items: remove auth hardening and disconnect items; add:
   - Slice 2 delivered: connector hash storage, disconnect/revoke flow
   - Slice 3 open: post_id traceability

4. Update version table in header:
   - ACB Site Connector: 1.1.0 (new minor version for breaking auth change)
   - Update minimum connector version to 1.1.0

**Verify:**
```bash
grep -c "api_key_hash\|POST /disconnect\|1.1.0" PROTOCOL.md
```

---

## Acceptance Criteria Check Matrix

| Criterion | Verified by step |
|---|---|
| Connector stores hash not plaintext | Step 2A grep |
| validate_request hashes incoming | Step 2A grep |
| /disconnect endpoint exists | Step 2B lint + grep |
| Connector admin "Disconnect" button | Step 2C manual UI |
| revoke_api_key() on parent | Step 2D grep |
| Parent "Revoke" action in provision page | Step 2E grep + UI |
| rotate_key button removed | Step 2E grep |
| PROTOCOL.md updated | Step 2F grep |
| All PHP files pass php -l | Each step |
| Smoke passes | Post-all-steps |

---

## Migration Instruction (for operator — not code)

After deploying Slice 2 to asi2000s.com (connector):

1. All existing connector credentials become invalid (auth will fail).
2. On po-m.site wp-admin: go to the asi2000s.com customer's provision page.
3. Click "Revoke API Key" → status becomes `disconnected`.
4. Click "Generate Pairing Token" → new 48-hour token generated.
5. On asi2000s.com wp-admin: ACB Site Connector settings.
6. Enter po-m.site URL + new token → click "Connect".
7. Pairing exchange runs, new `api_key_hash` stored on connector.
8. Verify: click "Check Connection" on parent → should return PASS.

---

## Merge Notes

- ACB Site Connector version should bump: `1.0.0` → `1.1.0` (breaking auth change).
  Update `ACB_CONNECTOR_VERSION` in `acb-site-connector.php` and plugin header.
- This is a breaking change for any connector < 1.1.0 after Slice 2 deploy.
- Parent minimum version check: update `MIN_CONNECTOR_VERSION` in `ACB_Remote_Connector`
  to `'1.1.0'` after Slice 2 is deployed to all connectors.
- No DB schema migration needed.

---

## Approval Checkpoint

**This plan must be approved by a human before Stage C execution.**

Decisions pending: D1, D2, D3, D4 in `SLICE2_DECISIONS.md`.
Recommended Stage C lead: **Codex CLI**.
Recommended Stage C review: **Cursor** (diff review, nonce compliance check).

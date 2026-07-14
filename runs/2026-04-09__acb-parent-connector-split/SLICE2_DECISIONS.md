# SLICE 2 DECISIONS — Auth Hardening and Pairing Lifecycle

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Purpose:** Decision framework for Slice 2. Requires human sign-off before Codex executes.

All options are tied to the actual ACB architecture. No theory-only recommendations.

---

## D1 — Connector key storage model

### Context
`ACB_Connector_Auth::store_credentials()` currently stores `api_key` in plaintext.
The connector validates incoming tokens via `hash_equals($creds['api_key'], $incoming)`.
To harden storage, we need a non-reversible representation.

### Options

**Option A — SHA-256 hash only (recommended)**

Store: `hash('sha256', $api_key)` as a new field `api_key_hash` in the credentials array.

Validate: `hash_equals($creds['api_key_hash'], hash('sha256', $incoming))`

Remove `api_key` (plaintext) from stored credentials after migration.

Impact on `validate_request()`: add one `hash()` call. Constant-time comparison
unchanged (both sides are hashes of the same length).

```php
// new storage shape
[
  'parent_url'    => '...',
  'customer_id'   => 42,
  'api_key_hash'  => hash('sha256', $api_key),  // replaces api_key
  'connected_at'  => '...',
  'last_scan_at'  => null,
  'last_article'  => null,
]
```

Pros:
- Minimal change (one field rename + one hash call in validate)
- Plaintext never persisted
- wp_options dump reveals nothing useful
- No new dependency (SHA-256 is always available in PHP)
- Symmetric with parent's `find_customer_by_api_key()` which also hashes incoming keys

Cons:
- Breaking change: existing `api_key` field becomes `api_key_hash`. Connectors with
  stored plaintext credentials must migrate (see D2).
- Does not protect against a compromised connector environment *before* Slice 2 deploy
  (keys already stored in plaintext; those are exposed until migration)

**Option B — AES-256-CBC encryption (mirror parent)**

Mirror `ACB_Pairing_Manager::encrypt_api_key()` on the connector side.
Store encrypted blob. Decrypt to get plaintext for `hash_equals`.

Pros:
- Reversible if needed
- Symmetric approach with parent

Cons:
- Encryption key must come from somewhere. Parent uses `AUTH_KEY` from `wp-config.php`.
  Connector's `wp-config.php` has its own `AUTH_KEY`. This is DIFFERENT from the parent's.
  That's fine architecturally — each WP instance encrypts its own secrets with its own key.
- BUT: if an attacker has both DB access AND `wp-config.php` (e.g., via file system access),
  they can decrypt. With Option A (hash), even with both DB + source access, the key
  cannot be recovered (hash is one-way).
- Decryption adds a PHP OpenSSL dependency (already present on parent; should be available
  on any modern PHP, but adds a failure mode: `acb_crypto_unavailable`)
- More code complexity for no additional benefit over Option A

**Option C — Token indirection (reference model)**
Store a connector-local "verifier secret" instead of the API key. Parent sends a
HMAC-signed request; connector verifies the signature.
→ Too complex. Changes the protocol. Out of scope.

**Option D — Current state (plaintext)**
Accept current risk. Document it. Defer.
→ Not acceptable for a production deployment to real customer sites.

### Recommendation
**Option A — SHA-256 hash only.**

It is the minimal correct change, mirrors the parent's inbound validation pattern
exactly, requires no new dependencies, and eliminates the plaintext exposure.

**Decision required from human:** Confirm Option A, or choose differently.

---

## D2 — Migration approach for existing credentials

### Context
If Option A is adopted, the stored field changes from `api_key` to `api_key_hash`.
Any connector that already has `api_key` in wp_options must be migrated.

**Current live state:** 1 pair exists (po-m.site → asi2000s.com), created during
Slice 1 deployment. The plaintext `api_key` is in asi2000s.com's wp_options.

### Options

**Option A — Force re-pair (cleanest)**

- On Slice 2 deploy to connector: `clear_credentials()` is NOT auto-called, but
  `validate_request()` will fail because it now looks for `api_key_hash` which doesn't exist.
- All existing connectors effectively become "unpaired" the moment the new code is deployed.
- Operator must re-pair via: parent generates new pairing token → connector enters it.
- But: `exchange_token()` on parent guards against re-pairing if `api_key_hash` already set.
  So parent must `revoke_api_key()` first, THEN generate a new pairing token.
  This is the correct sequence: revoke → generate pairing token → connector pairs again.

Pros: Clean. No mixed-state period. No legacy code path.
Cons: Requires operator action (re-pair). Connector goes offline until re-paired.
**For current deployment (1 pair, freshly created):** acceptable.

**Option B — Auto-migrate on first auth (zero-downtime)**

In `validate_request()`, detect if credentials contain `api_key` (plaintext):
```php
if ( ! empty( $creds['api_key'] ) && empty( $creds['api_key_hash'] ) ) {
    // legacy plaintext — migrate in place
    $creds['api_key_hash'] = hash( 'sha256', $creds['api_key'] );
    unset( $creds['api_key'] );
    update_option( self::OPTION_CREDENTIALS, $creds );
}
```
Then compare using hash.

Pros: Zero-downtime. No operator action needed.
Cons: Keeps a code path for plaintext credentials during the migration window.
  On the first successful auth call, migration happens and plaintext is removed.
  If no auth call happens before the next deploy that removes the migration path,
  the connector is effectively broken until it re-pairs.
  Adds technical debt (migration code that must be removed in Slice 3).

**For current deployment (1 pair):** Option B is overkill. Option A is cleaner.
**For a deployment with many existing pairs:** Option B prevents downtime.

### Recommendation
**Option A (force re-pair)** given the current single-pair state.

Document the re-pair sequence in PROTOCOL.md:
1. Parent admin: Revoke API key for customer
2. Parent admin: Generate new pairing token
3. Connector admin: Enter new parent URL + token → Connect

**Decision required from human:** Confirm Option A, or choose Option B if there
are more existing pairs than the single known one.

---

## D3 — Disconnect scope: independent vs. coupled

### Context
Disconnect has two sides:
- **Connector side:** clear `acb_connector_credentials` wp_options
- **Parent side:** clear `api_key_hash` in customer DB + delete encrypted key from wp_options + set status to `disconnected`

These are currently independent. Neither calls the other.

### Options

**Option A — Independent (recommended)**

Parent "Revoke" and connector "Disconnect" are separate actions. Neither makes
a remote HTTP call to the other during the operation.

Rationale:
- If the connector is down or unreachable, the parent can still revoke (which
  immediately prevents any future auth from succeeding, since the key hash is gone).
- If the parent is down or hostile, the connector can still disconnect locally.
- No new HTTP dependency during an administrative action.

Downside: Both sides should ideally be done together. If only one side acts,
the other is in a stale state (parent thinks customer is still connected; connector
thinks it's still paired to an invalid parent).

This is acceptable: the parent's revoke immediately makes all future calls fail
(the auth check will fail because `api_key_hash` is gone). The connector's stale
credentials just means it will refuse all calls (401 on all endpoints after local disconnect)
or remain "technically credentialed" but harmlessly pointing at a revoked key.

**Option B — Coupled: parent revoke calls connector disconnect**

Parent `revoke_api_key()` also calls `ACB_Remote_Connector::call_disconnect(customer_id)`:
1. Parent looks up customer's `site_url` and decrypted API key
2. Makes `POST acb-connector/v1/disconnect` authenticated HTTP call
3. On success: connector clears credentials
4. Parent then revokes its own records

Pros: Atomic-ish disconnect from both sides in one action.
Cons:
- Parent revoke fails if connector is unreachable
- Adds a remote call to an administrative action
- Creates a dependency: parent must still have the decrypted API key at revoke time
  (which it does, via `get_api_key_secret`), but adds complexity
- The `/disconnect` endpoint requires auth — but if the parent is revoking because
  a key is compromised, making an authenticated call with that compromised key to
  notify the connector is redundant (the connector call would succeed using the
  key we're about to revoke — circular)

### Recommendation
**Option A — Independent.**

Operator procedure:
1. Click "Revoke" on parent → immediately invalidates the key on parent side
2. Ask connector operator to click "Disconnect" on connector side OR
3. Parent operator uses `call_disconnect()` as a convenience action (optional, not required for security)

**Decision required from human:** Confirm Option A (independent) or Option B (coupled).

---

## D4 — Key rotation UX after Slice 2

### Context
`ACB_Pairing_Manager::rotate_key()` currently: generates new key, stores encrypted,
updates `api_key_hash` in DB, returns plaintext to admin (shown once via transient).
Admin must manually enter this new key on the connector side.

But after Slice 2 (connector stores hash, not plaintext), the admin **cannot** enter
a new key on the connector — the connector no longer has a UI field for entering a key.
The connector only pairs via the pairing token exchange.

### Implication
`rotate_key()` as-is becomes effectively unusable after Slice 2 hardening.
The correct post-Slice-2 flow for refreshing credentials is: **revoke + re-pair**.

### Options

**Option A — Deprecate rotate_key() UX, replace with revoke + re-pair (recommended)**

Remove "Rotate API Key" button from provision page (or relabel to "Revoke").
After revoke, admin generates a new pairing token and connector re-pairs.

Pros: Clean. Consistent with the new lifecycle.
Cons: Slightly more steps than current rotate (but current rotate is broken after Slice 2 anyway).

**Option B — Keep rotate_key() but also generate a new pairing token automatically**

`rotate_key()` generates a new key AND a new pairing token. Shows both to admin.
Connector admin enters the new pairing token (which exchanges for the new key).
This is effectively a "forced re-pair" without clearing the customer record.

But: `exchange_token()` currently blocks if `api_key_hash` is set (`acb_token_used`).
Would need to add a "re-pair allowed" mode or clear `api_key_hash` before generating
the new token.

→ This is clean but requires modifying `exchange_token()` logic. More code changes.

### Recommendation
**Option A** for Slice 2. This keeps the change surface minimal.
`rotate_key()` can be revisited or repurposed in a future slice.
For Slice 2, the provision page shows: Generate Pairing Token | Revoke | Check Connection.

**Note:** This decision affects `includes/admin/class-acb-customers-page.php` (relabeling
or removing the "Rotate API Key" form).

**Decision required from human:** Confirm Option A, or keep rotate_key() with a modified flow.

---

## Decision Summary

| Decision | Final resolution | Sign-off |
|---|---|---|
| D1: Connector key storage | SHA-256 hash — connector validation only | APPROVED 2026-04-11 |
| D2: Migration approach | In-place migration; re-pair only on inconsistent state | REVISED + APPROVED 2026-04-11 |
| D3: Disconnect scope | Independent (Option A) | APPROVED 2026-04-11 |
| D4: rotate_key() UX post-Slice-2 | Soft deprecation — UI removed, backend retained | REVISED + APPROVED 2026-04-11 |

**All four decisions are signed off. Slice 2 is cleared for Stage C.**

---

## Human Sign-off Record — 2026-04-11

### D1 — APPROVED with constraint
SHA-256 hash for connector-side at-rest token verification only.
Hashed values must not be assumed to substitute for a live Bearer token anywhere
in the call path. The hash is a storage artifact, not a credential for transmission.

> Implementation impact: no change to Step 2A. Constraint is already satisfied —
> hashes are only written to `wp_options` and compared against `hash('sha256', $incoming)`.
> No hash value is ever transmitted over the wire.

### D2 — REVISED
**Rejected:** Force re-pair universally on deploy.
**Adopted:** Migrate existing valid pairings in place where possible.
Re-pair required only when:
- Migration fails (both `api_key` and `api_key_hash` absent after migration attempt)
- Token state is inconsistent (option present but both fields empty/missing)
- (Future) Version/capability check fails — deferred, out of scope for Slice 2

> Implementation impact: Step 2A is revised. `validate_request()` gains an
> in-place migration block. `get_credentials()` null check is updated to accept
> legacy credentials (with `api_key`) as a valid return. See SLICE2_PLAN.md §Step 2A.

### D3 — APPROVED
Independent revoke/disconnect as specified. No changes.

### D4 — REVISED (soft deprecation)
**Rejected:** Hard remove of rotate_key() backend handler.
**Adopted:** Remove "Rotate API Key" button from normal UI flow only.
Backend handler in `handle_post_actions()` is retained.
`rotate_key()` method in `ACB_Pairing_Manager` is retained.
No admin-only UI fallback is added in Slice 2; the backend method remains
callable via wp eval or direct POST if needed during migration.

> Implementation impact: Step 2E is revised. `rotate_key` handler in
> `handle_post_actions()` stays. Only the form in `render_provision()` changes.
> See SLICE2_PLAN.md §Step 2E.

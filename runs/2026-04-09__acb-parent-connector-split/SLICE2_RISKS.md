# SLICE 2 RISKS — Auth Hardening and Pairing Lifecycle

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Stage:** B (Plan) — pre-implementation risk register

---

## Risk Rating Scale

| Rating | Likelihood | Impact | Response |
|---|---|---|---|
| HIGH | Probable | Service disruption or data exposure | Mitigate before deploy |
| MEDIUM | Possible | Degraded UX or operator friction | Plan recovery path |
| LOW | Unlikely | Cosmetic or easily reversed | Document; accept |

---

## R1 — Migration block fails on first auth call

**Risk:** D2 adopted in-place migration. If `validate_request()` is called but
`update_option()` inside the migration block silently fails (e.g., DB write error,
option name mismatch), the connector appears to authenticate once but on the next
call the plaintext `api_key` is still present and the cycle repeats. Or if the
migration block throws a PHP error, auth fails hard.

**Rating:** MEDIUM (migration is one write to wp_options; failure is recoverable)

**Affected steps:** Step 2A (migration block in validate_request)

**Mitigation:**
- `update_option()` returns false on failure. If needed, log the failure via
  `error_log()` inside the migration block (do not expose to REST response).
- Rollback path: if migration fails, the legacy `api_key` field is still present.
  Auth succeeds on the hash comparison against `hash('sha256', $incoming)` because
  the migration also updates `$creds` in-memory before the comparison — the
  comparison still runs correctly even if the wp_options write fails.
  → Auth works for that request. Next request re-triggers migration. Eventual
  consistency is acceptable here.
- For persistent failure: operator can force clear + re-pair via the disconnect flow.

**Rollback:** Revert connector code. Existing `api_key` option is untouched by
a failed migration write. Rollback restores prior plaintext behavior immediately.

**Previously rated HIGH:** The force-re-pair model (original D2) made connector
offline inevitable on deploy. The in-place migration model (revised D2) eliminates
that mandatory downtime window for existing valid pairs.

---

## R2 — `exchange_token()` blocks re-pair after revoke

**Risk:** `ACB_Pairing_Manager::exchange_token()` checks if `api_key_hash` is
already set and returns `acb_token_used` if so. After revoke, `api_key_hash` is
set to `null` in the DB. If the `exchange_token()` check compares against null
incorrectly, the re-pair may still be blocked.

**Verify:** Inspect the exact guard condition in `exchange_token()`:
```bash
grep -n "api_key_hash" includes/customers/class-acb-pairing-manager.php
```
Expected: `if ( ! empty( $customer['api_key_hash'] ) )` — which correctly
evaluates to false after revoke sets it to null.

**Rating:** MEDIUM

**Affected steps:** Step 2D (revoke_api_key null write)

**Mitigation:** Confirm null propagation in `$wpdb->update()` via explicit format
`'%s'` for `api_key_hash`. If the ORM silently drops nulls, use `''` (empty string)
instead and update the `exchange_token()` guard to match: `if ( ! empty(...) )` works
for both null and empty string.

**Rollback:** Not applicable (this is a logic correctness check, not a deploy risk).

---

## R3 — Connector "Disconnect" leaves parent in stale `active` state

**Risk:** If the connector admin clicks "Disconnect" but the parent is not also
revoked, the parent's customer record still shows `status = active` and still has
`api_key_hash` set. All future calls from the parent to the connector will fail
with 401, but the parent has no visibility into why.

**Rating:** MEDIUM

**Affected steps:** Step 2B, Step 2C (independent disconnect model — D3 = Option A)

**Mitigation:**
- This is an accepted trade-off of D3 (independent). The parent's `check_connection`
  will surface the failure as "Status check failed." on the next check.
- Operator procedure: after connector disconnect, also revoke on parent.
- Document this in PROTOCOL.md §10 operator notes.

**Residual risk:** No automatic alert if connector disconnects unilaterally. The
parent will not know until the next `call_status()` call fails.

**Accept:** Yes — independent disconnect is intentional design.

---

## R4 — `revoke_api_key()` leaves encrypted key option orphaned

**Risk:** `revoke_api_key()` calls `self::delete_api_key_secret($customer_id)`.
If `delete_api_key_secret()` does not exist or has a different signature, the
revoke will throw a fatal error instead of cleaning up.

**Verify before implementation:**
```bash
grep -n "delete_api_key_secret\|function delete_api_key" \
  includes/customers/class-acb-pairing-manager.php
```

**Rating:** MEDIUM

**Affected steps:** Step 2D

**Mitigation:** If `delete_api_key_secret()` does not exist, implement it as a
thin wrapper that calls `delete_option('acb_customer_api_keys_' . $customer_id)`
(mirroring the key format used in `store_api_key_secret()`). Confirm option name
format before writing.

**Rollback:** If revoke throws fatal, the encrypted key option remains in wp_options
but `api_key_hash` is nulled in the DB — auth still fails (correct), just a cleanup
orphan remains. Acceptable transient state.

---

## R5 — Nonce handling in "Disconnect" admin form (CSRF)

**Risk:** The connector-side admin form (`handle_disconnect_request()`) must verify
a nonce. If the nonce action string does not match between `wp_nonce_field()` and
`check_admin_referer()`, the disconnect will fail with `wp_die()` on every attempt.

**Rating:** LOW

**Affected steps:** Step 2C

**Mitigation:** Nonce action in plan is `'acb_connector_disconnect'` on both sides.
Verify after implementation:
```bash
grep -n "acb_connector_disconnect" \
  acb-site-connector/admin/class-connector-settings-page.php \
  acb-site-connector/acb-site-connector.php
```
Both occurrences must match exactly.

**Rollback:** Cosmetic — no credentials are affected. Fix nonce string and redeploy.

---

## R6 — Version bump not propagated to all headers

**Risk:** Slice 2 is a breaking auth change. ACB Site Connector must bump from
`1.0.0` → `1.1.0`. If the plugin PHP header comment and `ACB_CONNECTOR_VERSION`
constant get out of sync, the `/status` endpoint returns the wrong version string,
and the parent's `MIN_CONNECTOR_VERSION` check fails against an up-to-date connector.

**Rating:** MEDIUM

**Affected steps:** Step 2F (version bump is in merge notes of SLICE2_PLAN.md)

**Locations to update:**
- `acb-site-connector/acb-site-connector.php` — PHP header `Version:` line
- `acb-site-connector/acb-site-connector.php` — `define( 'ACB_CONNECTOR_VERSION', '1.1.0' )`
- `includes/customers/class-acb-remote-connector.php` — `MIN_CONNECTOR_VERSION = '1.1.0'`
  (update AFTER Slice 2 is deployed to all connectors — not immediately)

**Mitigation:** After step 2F, grep both files:
```bash
grep -n "1\.1\.0\|ACB_CONNECTOR_VERSION\|MIN_CONNECTOR_VERSION" \
  acb-site-connector/acb-site-connector.php \
  includes/customers/class-acb-remote-connector.php
```

---

## R7 — `rotate_key()` UI removal breaks operator reliance (mitigated by D4 soft deprecation)

**Risk:** If an operator has a bookmarked workflow using "Rotate API Key" and it
disappears in Slice 2, they may be confused about the new revoke → re-pair flow.

**Rating:** LOW (reduced by soft deprecation — backend callable if needed)

**Affected steps:** Step 2E

**Mitigation:**
- D4 adopted soft deprecation: `rotate_key` handler remains in `handle_post_actions()`.
  If an operator needs the old behavior during migration, they can POST directly
  (e.g., `wp eval`) without a UI entry point.
- UI change is one button replacement in the same provision page location.
- PROTOCOL.md §10 documents the new lifecycle.

**Accept:** Yes — UI friction is low; backend safety net is retained.

---

## R8 — `wp_options` timing gap on connector: old key readable until overwrite

**Risk:** Between the moment Slice 2 connector code is deployed and the moment
`store_credentials()` is called again (during re-pair), the `acb_connector_credentials`
option still contains the old `api_key` field in plaintext. This window closes
only when a re-pair occurs.

**Rating:** LOW (existing exposure — not introduced by Slice 2)

**Note:** This is the same exposure that exists pre-Slice-2. Slice 2 does not
make it worse. The mitigation is to revoke on the parent first (so auth fails even
if the key is read from options) and re-pair promptly.

**Accept:** Yes — this is the pre-existing baseline risk that Slice 2 is designed
to close post-migration.

---

## Rollback Summary

| Step | What changes | Rollback action |
|---|---|---|
| 2A | `class-connector-auth.php` | Revert file; existing `api_key` option still valid |
| 2B | `class-connector-rest.php` | Revert file; no data changed |
| 2C | `class-connector-settings-page.php` + main file | Revert both files; no data changed |
| 2D | `class-acb-pairing-manager.php` | Revert file; no DB schema change |
| 2E | `class-acb-customers-page.php` | Revert file; no DB schema change |
| 2F | `PROTOCOL.md` | Revert file; no runtime impact |

**No DB schema migrations.** All changes are code-only or wp_options values.
Rollback of any step restores full prior behavior for that component.

---

## Residual Risks (accepted)

1. Connector sends no notification when it disconnects unilaterally (R3).
2. Re-pair window: connector is offline from deploy until operator re-pairs (R1).
3. Old plaintext `api_key` remains in wp_options until re-pair overwrites it (R8).

All three are accepted trade-offs of the independent-operations model (D3) and
the force-re-pair migration model (D2).

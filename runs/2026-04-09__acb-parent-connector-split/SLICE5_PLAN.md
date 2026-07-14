# SLICE5_PLAN — Scan + Transport Hardening / Compatibility Gate

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-05-18
**Stage:** B (Planning) — NOT STARTED
**Status:** PENDING HUMAN APPROVAL

---

## 1. Mission Brief

Slice 5 completes the deferred D3 compatibility gate and adds the minimum transport hardening that makes the gate meaningful. The connector at `asi2000s.com` is confirmed at `1.1.0`. The parent's `MIN_CONNECTOR_VERSION` constant is still `'1.0.0'`; the version warning in `call_status()` is non-blocking; `call_scan()` and `call_publish()` perform no pre-call version check; the `call_publish()` response does not validate `edit_url` presence; and the customer DB `connector_version` field is never refreshed after pairing.

This slice closes those four gaps with minimal surface area and updates PROTOCOL.md to match.

No governance dashboard. No analytics. No quota fix. No admin UI redesign.

---

## 2. In-Scope / Out-of-Scope

### In-scope

| ID | Item | Justification |
|---|---|---|
| S5-A | Bump `MIN_CONNECTOR_VERSION` to `'1.1.0'` in `class-acb-remote-connector.php` | D3 deferred item; connector confirmed live at 1.1.0 |
| S5-B | Pre-call version check in `call_scan()` and `call_publish()` using stored `connector_version` | Gate is meaningless without enforcement in the call path |
| S5-C | Update `connector_version` in customer DB from scan response | Prevents stale version record from letting old connectors pass the gate indefinitely |
| S5-D | Add `edit_url` presence check in `call_publish()` response validation | Prevents silent null persistence if connector response is malformed or from a pre-1.1.0 plugin |
| S5-E | PROTOCOL.md §7 update — min version table, version gating active, §10 open items updated | Protocol must reflect the live state after D3 closes |

### Out-of-scope (explicit)

- Quota SQL warning fix → separate run `runs/2026-04-13__quota-year-month-sql-fix`
- Admin list `connector_version` column → deferred to Slice 6
- Content refresh using connector `post_id` → deferred to Slice 6
- Admin UI for connector post traceability → deferred to Slice 6
- Broad governance dashboard or analytics system
- Customer id 3 deletion or production data cleanup
- Any connector-side code changes
- Scan response field-by-field deep validation (beyond version capture)
- `paired` sentinel check refactor in connector auth (working, cosmetic only)

---

## 3. Current Baseline

### Confirmed live state

| Item | Value | Source |
|---|---|---|
| Live connector version (`asi2000s.com`) | `1.1.0` | `slice4-id4-status-check.txt` |
| Parent `MIN_CONNECTOR_VERSION` constant | `'1.0.0'` | `class-acb-remote-connector.php:18` |
| Customer id 4 status | `active`, `api_key_hash` present | `slice4-customer-id-resolution.txt` |
| Customer id 3 status | `disconnected`, version `1.0.0`, no hash | `slice4-customer-id-resolution.txt` |

### Code state (read directly)

**`includes/customers/class-acb-remote-connector.php`**

- `MIN_CONNECTOR_VERSION = '1.0.0'` at line 18
- `check_min_version(string $installed): bool` at line 26 — correct semver comparison
- `call_status()` — annotates payload with `version_warning` if version < min (non-blocking, line 159–164)
- `call_scan()` — no pre-call version check; timeout 30s; stores scan on failure as `failed`; does not update `connector_version` in customer DB from response
- `call_publish()` — no pre-call version check; timeout 15s; no `edit_url` presence check; returns payload as-is

**`acb-site-connector/includes/class-connector-rest.php`**

- Scan response: calls `ACB_Connector_Scanner::scan_site()`; returns payload directly (includes `connector_version` field per PROTOCOL.md §5.2)
- Publish response: calls `ACB_Connector_Publisher::create_draft()`; returns result including `edit_url`

**`includes/admin/class-acb-customers-page.php`**

- List view: shows Name, Site URL, Status, Usage, Last Scan — no `connector_version` column
- Edit view: shows `connector_version` as read-only `<code>` block (line 254)
- `check_connection` action: surfaces `version_warning` in the flash message if present (line 151–153)

**`includes/customers/class-acb-pairing-manager.php`**

- `exchange_token()` sets `connector_version` in customer record at pairing time (line 109)
- No update path after pairing — version in DB is frozen at pairing value

**`PROTOCOL.md`**

- §7 version table: min connector version listed as `1.1.0` — but this is the protocol contract, not the code constant. The code constant is still `'1.0.0'`. Gap exists between protocol doc and live code.
- §7 last sentence: "Future slices may hard-gate." — Slice 5 is that slice.
- §10: `MIN_CONNECTOR_VERSION` update listed as deferred; hard version gating listed as deferred.

---

## 4. Unknowns

| ID | Unknown | Impact | Resolution path |
|---|---|---|---|
| U1 | Should a version gate failure in `call_scan()` / `call_publish()` be a hard error (WP_Error) or a soft warning? | Determines how the orchestrator behaves on version mismatch | **Decision required** — recommend hard error (return `WP_Error('acb_version_mismatch', ...)`) so the caller stops and doesn't publish to an incompatible connector |
| U2 | Should `connector_version` in the customer DB be updated from the scan response on every successful scan, or only at pairing? | Affects how quickly the gate adapts when a connector is upgraded without re-pairing | Recommend: update from scan response on success — one extra `ACB_Customer_Manager::update()` call |
| U3 | Is there a second site / second connector in use that might be at version `1.0.0`? If so, bumping `MIN_CONNECTOR_VERSION` to `1.1.0` would immediately block its scan/publish. | Risk of collateral breakage | Operator must confirm before implementation. Current evidence shows only customer id 4 (`asi2000s.com`, 1.1.0) is active. Customer id 3 is disconnected. |
| U4 | Does the Codex executor have SSH access to `po-m.site` for the live deployment and live verification step? | Determines whether live verification can be automated | Required for live verification; operator must confirm |

**Blocking unknowns before implementation: U1 and U3.**

---

## 5. Acceptance Criteria

| ID | Criterion |
|---|---|
| AC-1 | `MIN_CONNECTOR_VERSION` constant equals `'1.1.0'` in `class-acb-remote-connector.php` |
| AC-2 | `call_scan()` returns `WP_Error('acb_version_mismatch', ...)` if `$customer['connector_version'] < '1.1.0'` before attempting the HTTP call |
| AC-3 | `call_publish()` returns `WP_Error('acb_version_mismatch', ...)` if `$customer['connector_version'] < '1.1.0'` before attempting the HTTP call |
| AC-4 | `call_scan()` updates `connector_version` in the customer DB from the scan response when the scan succeeds |
| AC-5 | `call_publish()` returns `WP_Error('acb_edit_url_missing', ...)` if the publish response does not contain a non-empty `edit_url` |
| AC-6 | PROTOCOL.md §7 version table updated: minimum connector version = `1.1.0`, version gating status = active |
| AC-7 | PROTOCOL.md §10 updated: D3 and hard gating removed from open items; Slice 5 deliverables listed |
| AC-8 | PHP lint passes on all modified files |
| AC-9 | Live verification: `call_status(4)` still returns `paired: true`, `connector_version: 1.1.0` after change |
| AC-10 | Live verification: `call_publish(4, ...)` succeeds end-to-end; DB readback shows `connector_edit_url` non-null |
| AC-11 | No regression on Slice 1–4 verified behaviors |

---

## 6. Definition of Done

- [ ] `MIN_CONNECTOR_VERSION = '1.1.0'` in code (AC-1)
- [ ] Pre-call version check in `call_scan()` and `call_publish()` returns WP_Error on mismatch (AC-2, AC-3)
- [ ] `connector_version` updated in customer DB after successful scan (AC-4)
- [ ] `edit_url` presence validated in `call_publish()` response (AC-5)
- [ ] PROTOCOL.md updated to reflect Slice 5 closures (AC-6, AC-7)
- [ ] PHP lint PASS on all touched files
- [ ] Live verification with customer id 4: status, publish, and DB readback all PASS
- [ ] `QA_REPORT.md`, `NOTES.md`, `metrics.json`, `SLICE5_IMPLEMENTATION_REPORT.md`, `SLICE5_FINAL_VERDICT.md` updated with evidence
- [ ] No secrets in any artifact

---

## 7. Recommended Discovery Packet for Gemini

Before Codex implementation, ask Gemini to produce a read-only discovery pass on the following questions. This is Stage A work.

**File targets:**
- `includes/customers/class-acb-remote-connector.php` (full)
- `includes/customers/class-acb-pairing-manager.php` (full)
- `includes/customers/class-acb-customer-manager.php` (update method)
- `includes/customers/class-acb-customer-db.php` (schema: confirm `connector_version` column exists)
- `includes/class-orchestrator.php` (publish_to_customer call path — how it handles `WP_Error` from `call_publish`)
- `acb-site-connector/includes/class-connector-scanner.php` (scan response shape — confirm `connector_version` field)

**Questions to answer:**

1. What is the full call path from `publish_to_customer()` in the orchestrator down to `call_publish()` and `update_connector_result()`? Confirm how a `WP_Error` return from `call_publish()` is handled — does it propagate cleanly or get swallowed?

2. Does `ACB_Customer_Scans::store_scan()` or `generate_suggestions_from_scan()` currently use the `connector_version` field from the scan response payload? (Establish whether updating `connector_version` from the scan response needs to happen in `call_scan()` itself or can be wired into the scan storage path.)

3. Confirm the schema of `acb_customer_suggestions` and `acb_customers` — specifically that `connector_version` is a writable column in `acb_customers` and that `ACB_Customer_Manager::update()` already accepts it.

4. List every call site for `ACB_Remote_Connector::call_scan()` and `call_publish()` across the codebase. This determines whether the new `WP_Error` return from the version check will be handled correctly everywhere.

5. Confirm whether `class-connector-scanner.php` scan response includes `connector_version` in the returned payload (matching PROTOCOL.md §5.2).

**Output format:** Codex-ready discovery facts (file:line references), call graphs, and flag list. No code changes.

---

## 8. Proposed Slice 5 Plan Shape

### Step 5-A — Bump `MIN_CONNECTOR_VERSION`

**File:** `includes/customers/class-acb-remote-connector.php:18`

```php
// Before
const MIN_CONNECTOR_VERSION = '1.0.0';

// After
const MIN_CONNECTOR_VERSION = '1.1.0';
```

**Verification:** `grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php`

Risk: Low. Only changes the threshold used in `check_min_version()` and the new pre-call checks in 5-B. Customer id 3 (1.0.0) is already disconnected, so no active customer is affected.

---

### Step 5-B — Pre-call version gate in `call_scan()` and `call_publish()`

**File:** `includes/customers/class-acb-remote-connector.php`

Add after the `suspended` check in both methods, using the stored `$customer['connector_version']`:

```php
$stored_version = (string) ( $customer['connector_version'] ?? '' );
if ( $stored_version !== '' && ! self::check_min_version( $stored_version ) ) {
    return new WP_Error(
        'acb_version_mismatch',
        sprintf(
            'Connector version %s is below minimum %s. Please upgrade the connector plugin.',
            $stored_version,
            self::MIN_CONNECTOR_VERSION
        )
    );
}
```

**Placement:** After the `suspended` guard, before `get_customer_api_key()`.

**Rationale for using stored version:** Avoids an extra HTTP round-trip on every call. The stored version is updated after each successful scan (Step 5-C), so it stays current. A connector that was just upgraded but not yet scanned will have a stale version and will be blocked until either a scan refreshes it or the customer is re-paired. This is the correct safe-fail behavior — not a bug.

**Register new error codes in PROTOCOL.md §8:**
- `acb_version_mismatch` — Stored connector version is below `MIN_CONNECTOR_VERSION`

---

### Step 5-C — Update `connector_version` from scan response

**File:** `includes/customers/class-acb-remote-connector.php` — `call_scan()`, after `ACB_Customer_Scans::store_scan()` succeeds:

```php
// Update connector_version from the live scan response if present.
$response_version = (string) ( $payload['connector_version'] ?? '' );
if ( $response_version !== '' ) {
    ACB_Customer_Manager::update( $customer_id, array( 'connector_version' => $response_version ) );
}
```

**Verification:** After a scan, confirm the `connector_version` column in `acb_customers` for the scanned customer matches the scan response.

**Risk:** Low. `update()` already accepts `connector_version`. Only overwrites if response contains a non-empty string.

---

### Step 5-D — `edit_url` presence validation in `call_publish()` response

**File:** `includes/customers/class-acb-remote-connector.php` — `call_publish()`, after the HTTP response code check:

```php
if ( empty( $payload['edit_url'] ) ) {
    return new WP_Error(
        'acb_edit_url_missing',
        'Connector publish response did not include edit_url.',
        array( 'status' => 200, 'response' => $body )
    );
}
```

**Register in PROTOCOL.md §8:**
- `acb_edit_url_missing` — Publish response returned 200 but `edit_url` was absent or empty

---

### Step 5-E — PROTOCOL.md updates

**File:** `PROTOCOL.md`

Changes:
1. §1 plugin versions header: confirm `ACB Site Connector: 1.1.x` and `Minimum connector version: 1.1.0` (already correct in doc — verify code now matches)
2. §7 version table: Update to reflect Slice 2 minimum → rename column header to "Minimum version (Slice 5+)"
3. §7 last sentence "Future slices may hard-gate" → replace with "Version gating is active as of Slice 5. Connectors below `1.1.0` are rejected before scan/publish."
4. §8 error codes: Add `acb_version_mismatch` and `acb_edit_url_missing` rows
5. §10 open items: Remove `MIN_CONNECTOR_VERSION` update entry; remove hard version gating entry. Add "Slice 5 delivered: version gate active, edit_url validation active, connector_version DB refresh on scan."

---

### Verification Ladder

Execute in order. Each step must PASS before the next.

| Step | Check | Command | Log file |
|---|---|---|---|
| 0 | Pre-flight lint baseline | `php -l includes/customers/class-acb-remote-connector.php` | `slice5-precheck.txt` |
| 1 | Step 5-A: constant grep | `grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php` | `slice5a-version-check.txt` |
| 2 | Step 5-B: gate present in scan + publish | `grep -n "acb_version_mismatch\|check_min_version" includes/customers/class-acb-remote-connector.php` | `slice5b-gate-check.txt` |
| 3 | Step 5-C: update present in call_scan | `grep -n "connector_version.*update\|ACB_Customer_Manager::update" includes/customers/class-acb-remote-connector.php` | `slice5c-version-refresh-check.txt` |
| 4 | Step 5-D: edit_url guard present | `grep -n "acb_edit_url_missing\|empty.*edit_url" includes/customers/class-acb-remote-connector.php` | `slice5d-editurl-check.txt` |
| 5 | PHP lint after all changes | `php -l includes/customers/class-acb-remote-connector.php` | `slice5-lint.txt` |
| 6 | PROTOCOL.md version content | `grep -n "1\.1\.0\|version_mismatch\|edit_url_missing\|Slice 5" PROTOCOL.md` | `slice5e-protocol-check.txt` |
| 7 | Live: `call_status(4)` | wp-cli on po-m.site — must return `paired: true`, `connector_version: 1.1.0` | `slice5-live-status.txt` |
| 8 | Live: `call_publish(4, ...)` | wp-cli on po-m.site — must return `edit_url` non-null, DB updated | `slice5-live-publish-db.txt` |
| 9 | Version gate integration test | Call `call_scan()` with a customer whose stored `connector_version` is `'1.0.0'` (seed a local test row) — must return `WP_Error('acb_version_mismatch')` | `slice5-gate-unit-test.txt` |
| 10 | Leak check | `rg -n "TEST_TOKEN\|legacytoken123\|Bearer [a-zA-Z0-9]" runs/2026-04-09__acb-parent-connector-split/` | `slice5-leak-check.txt` |

---

## 9. File Touch List

| File | Change type | Steps |
|---|---|---|
| `includes/customers/class-acb-remote-connector.php` | Edit — 4 targeted insertions | 5-A, 5-B, 5-C, 5-D |
| `PROTOCOL.md` | Edit — §7, §8, §10 updates | 5-E |
| `runs/.../QA_REPORT.md` | Append Slice 5 section | post-verify |
| `runs/.../NOTES.md` | Append Slice 5 notes | post-verify |
| `runs/.../metrics.json` | Add `slice_5` block | post-verify |
| `runs/.../SLICE5_IMPLEMENTATION_REPORT.md` | New | post-verify |
| `runs/.../SLICE5_FINAL_VERDICT.md` | New | post-verify |

**Files not touched:** All connector-side files. All admin UI files. All orchestrator files (unless Gemini discovery reveals call_publish WP_Error is swallowed — then orchestrator change would require a new approval gate).

---

## 10. Risks and Rollback

| Risk | Likelihood | Mitigation |
|---|---|---|
| Orchestrator swallows `WP_Error` from `call_publish()` — version mismatch or `edit_url_missing` errors silently dropped | Unknown — **Gemini discovery required** | If confirmed, add orchestrator WP_Error propagation in a separate sub-step with its own approval gate |
| Customer with stale `connector_version < '1.1.0'` and active status exists (unknown second connector) | Low — only id 4 is active | Operator confirms U3 before implementation |
| `connector_version` update in `call_scan()` causes unexpected `ACB_Customer_Manager::update()` failure | Very low — column exists, method accepts it | Check return value; if `is_wp_error($update)`, log warning but do not fail the scan |
| PROTOCOL.md edits introduce stale references | Low | Grep check after edit; Gemini can verify §10 closures |

**Rollback:** All changes are in a single file (`class-acb-remote-connector.php`) plus a documentation file (`PROTOCOL.md`). Rollback = revert those two files. No DB migration, no connector-side change.

---

## 11. Approval Checkpoint

**This plan requires human approval before any implementation.**

Questions requiring answers before implementation begins (blocking unknowns):

1. **U1 — Hard vs. soft gate:** Is a `WP_Error` return from `call_scan()` / `call_publish()` on version mismatch acceptable? Or should it be a warning-only path with the call proceeding anyway?

2. **U3 — Second active connector:** Confirm that no other customer is currently active with connector version `< 1.1.0`. If any exists, bumping `MIN_CONNECTOR_VERSION` will immediately block it.

3. **Gemini discovery first?** Recommend running the Stage A discovery packet (§7 above) before Codex begins, to confirm the orchestrator's WP_Error handling. This does not require approval but should be done before implementation.

**If U1 = hard error, U3 = no other active connectors, and Gemini confirms orchestrator handles WP_Error correctly → implementation is safe to proceed.**

---

## Quota SQL Warning (Non-Scope)

The `wp_acb_usage_log` INSERT syntax error that appears during publish is explicitly out of scope for Slice 5. It is pre-existing and does not affect Slice 5 behavior. A dedicated fix should go in:

```
runs/2026-04-13__quota-year-month-sql-fix
```

Do not touch quota code in this slice.

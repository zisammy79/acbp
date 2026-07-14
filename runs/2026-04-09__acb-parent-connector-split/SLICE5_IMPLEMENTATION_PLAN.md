# SLICE5_IMPLEMENTATION_PLAN — Codex Execution Packet

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-05-18
**Author:** Claude (Stage B → Codex handoff)
**Status:** PENDING HUMAN APPROVAL — do not implement until approved

---

## Confirmed Decisions

| Decision | Value |
|---|---|
| U1 — Hard gate | APPROVED: hard `WP_Error` on version mismatch |
| U3 — No active connectors below 1.1.0 | CLEARED: inventory confirms group2 count = 0 |
| Canonical QA customer | id 4, `asi2000s.com`, connector 1.1.0 |
| Customer id 3 | Stale/disconnected — do not use for verification |
| Quota SQL warning | Out of scope, separate run |

---

## Discovery Findings (from code reads)

These were not previously confirmed and affect the plan. Codex must take note.

### Finding 1 — `call_scan()` has zero callers in the codebase

Search result: `grep -rn "call_scan"` finds only the method definition in `class-acb-remote-connector.php`. No orchestrator, admin page, REST handler, or cron job calls it today. The scan is invoked directly via wp-cli in current QA runs.

**Consequence:** The version gate added to `call_scan()` is correct and important for future safety but will not affect any live production workflow in this slice. It should still be added.

### Finding 2 — `call_publish()` WP_Error propagation is clean

Call path confirmed:

```
ACB_Orchestrator::run() line ~189
  → publish_to_customer($state, $customer_id, $suggestion_id) line 302
    → ACB_Remote_Connector::call_publish($customer_id, $article_data)
      if is_wp_error($publish_result):           // line 303
        update_status(FAILED)                    // line 305
        return $publish_result                   // line 307
  if is_wp_error($publish_result):              // line 190
    throw new Exception($publish_result->get_error_message())  // line 191
```

The new `acb_version_mismatch` and `acb_edit_url_missing` WP_Errors will mark the suggestion as FAILED and surface as an Exception in the orchestrator run loop. No swallowing.

### Finding 3 — Connector scanner includes `connector_version` in payload

`acb-site-connector/includes/class-connector-scanner.php:57`:
```php
'connector_version' => ACB_CONNECTOR_VERSION,
```
Step 5-C version refresh logic is valid.

### Finding 4 — `ACB_Customer_Manager::update()` accepts `connector_version`

`includes/customers/class-acb-customer-manager.php:145-146`: the `connector_version` key is accepted and written. No DB migration needed.

---

## 1. Final Scope

Five targeted changes, all in `includes/customers/class-acb-remote-connector.php`, plus one doc update in `PROTOCOL.md`.

| ID | Change | File | Type |
|---|---|---|---|
| S5-A | Bump `MIN_CONNECTOR_VERSION` constant to `'1.1.0'` | `class-acb-remote-connector.php` | 1-line edit |
| S5-B-scan | Pre-call version gate in `call_scan()` | `class-acb-remote-connector.php` | ~8-line insert |
| S5-B-pub | Pre-call version gate in `call_publish()` | `class-acb-remote-connector.php` | ~8-line insert |
| S5-C | Update `connector_version` in customer DB from scan response | `class-acb-remote-connector.php` | ~6-line insert |
| S5-D | `edit_url` presence check in `call_publish()` response | `class-acb-remote-connector.php` | ~7-line insert |
| S5-E | PROTOCOL.md §7, §8, §10 updates | `PROTOCOL.md` | doc edit |

**Total runtime files touched: 1** (`class-acb-remote-connector.php`)
**Total doc files touched: 1** (`PROTOCOL.md`)

---

## 2. Exact File Touch List

| File | Absolute path | Lines affected |
|---|---|---|
| `class-acb-remote-connector.php` | `includes/customers/class-acb-remote-connector.php` | Line 18 (constant); after line 40 (scan gate); after line 86 (publish gate); after line 69 (version refresh); after line 113 (edit_url check) |
| `PROTOCOL.md` | `PROTOCOL.md` | §7 table + prose; §8 error registry; §10 open items |

**Files not touched:**
- `includes/class-orchestrator.php` — WP_Error propagation confirmed correct as-is
- All connector-side files
- All admin UI files
- All migration/DB files (no schema change needed)

---

## 3. Minimal Implementation Steps for Codex

Work through the file in a single pass, top to bottom. Apply changes in order S5-A → S5-B-scan → S5-C → S5-B-pub → S5-D. Then update PROTOCOL.md.

---

### S5-A — Bump `MIN_CONNECTOR_VERSION` constant

**File:** `includes/customers/class-acb-remote-connector.php`
**Location:** Line 18

Replace:
```php
    const MIN_CONNECTOR_VERSION = '1.0.0';
```

With:
```php
    const MIN_CONNECTOR_VERSION = '1.1.0';
```

---

### S5-B-scan — Pre-call version gate in `call_scan()`

**File:** `includes/customers/class-acb-remote-connector.php`
**Location:** After the `suspended` guard in `call_scan()`, before `get_customer_api_key()`.

The current code at that position:
```php
        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }

        $api_key = self::get_customer_api_key( $customer_id );
```

Replace with:
```php
        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }

        $stored_version = (string) ( $customer['connector_version'] ?? '' );
        if ( $stored_version !== '' && ! self::check_min_version( $stored_version ) ) {
            return new WP_Error(
                'acb_version_mismatch',
                sprintf(
                    'Connector version %s is below minimum required version %s. Please upgrade the connector plugin.',
                    $stored_version,
                    self::MIN_CONNECTOR_VERSION
                )
            );
        }

        $api_key = self::get_customer_api_key( $customer_id );
```

**Note:** If `connector_version` is empty string (never paired or pre-Slice-1 customer), the gate is skipped. This is intentional — version is only enforced when a stored value is available.

---

### S5-C — Update `connector_version` from scan response

**File:** `includes/customers/class-acb-remote-connector.php`
**Location:** Inside `call_scan()`, after `ACB_Customer_Scans::store_scan()` succeeds and before `generate_suggestions_from_scan()`.

The current code at that position:
```php
        $scan_id = ACB_Customer_Scans::store_scan( $customer_id, $payload, 'complete' );
        if ( is_wp_error( $scan_id ) ) {
            return $scan_id;
        }

        ACB_Customer_Scans::generate_suggestions_from_scan( $customer_id, $payload, (int) $scan_id );

        return $scan_id;
```

Replace with:
```php
        $scan_id = ACB_Customer_Scans::store_scan( $customer_id, $payload, 'complete' );
        if ( is_wp_error( $scan_id ) ) {
            return $scan_id;
        }

        $response_version = (string) ( $payload['connector_version'] ?? '' );
        if ( $response_version !== '' ) {
            ACB_Customer_Manager::update( $customer_id, array( 'connector_version' => $response_version ) );
        }

        ACB_Customer_Scans::generate_suggestions_from_scan( $customer_id, $payload, (int) $scan_id );

        return $scan_id;
```

---

### S5-B-pub — Pre-call version gate in `call_publish()`

**File:** `includes/customers/class-acb-remote-connector.php`
**Location:** After the `suspended` guard in `call_publish()`, before `get_customer_api_key()`.

The current code at that position:
```php
        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }

        $api_key = self::get_customer_api_key( $customer_id );
```

Replace with:
```php
        if ( $customer['status'] === 'suspended' ) {
            return new WP_Error( 'acb_forbidden', 'Customer account is suspended.', array( 'status' => 403 ) );
        }

        $stored_version = (string) ( $customer['connector_version'] ?? '' );
        if ( $stored_version !== '' && ! self::check_min_version( $stored_version ) ) {
            return new WP_Error(
                'acb_version_mismatch',
                sprintf(
                    'Connector version %s is below minimum required version %s. Please upgrade the connector plugin.',
                    $stored_version,
                    self::MIN_CONNECTOR_VERSION
                )
            );
        }

        $api_key = self::get_customer_api_key( $customer_id );
```

---

### S5-D — `edit_url` presence check in `call_publish()` response

**File:** `includes/customers/class-acb-remote-connector.php`
**Location:** Inside `call_publish()`, after the HTTP status/payload check, before `return $payload`.

The current code at that position:
```php
        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $payload = json_decode( $body, true );
        if ( $code < 200 || $code >= 300 || ! is_array( $payload ) ) {
            return new WP_Error( 'acb_publish_failed', 'Publish request failed.', array( 'status' => $code, 'response' => $body ) );
        }

        return $payload;
```

Replace with:
```php
        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $payload = json_decode( $body, true );
        if ( $code < 200 || $code >= 300 || ! is_array( $payload ) ) {
            return new WP_Error( 'acb_publish_failed', 'Publish request failed.', array( 'status' => $code, 'response' => $body ) );
        }

        if ( empty( $payload['edit_url'] ) ) {
            return new WP_Error(
                'acb_edit_url_missing',
                'Connector publish response did not include edit_url.',
                array( 'status' => $code, 'response' => $body )
            );
        }

        return $payload;
```

---

### S5-E — PROTOCOL.md updates

**File:** `PROTOCOL.md`

**Change 1 — §7 version table header and gating prose**

Current §7 table row:
```
| ACB Site Connector | 1.1.0 |
```
Column header is currently `Minimum version for Slice 2`. Update header to `Minimum version (active)`.

Full row replacement (header + row):
```
| Component | Minimum version (active) |
|---|---|
| ACB Site Connector | 1.1.0 |
| ACB Parent | 2.1.0 |
```

Current last sentence of §7 Compatibility check block:
```
If the version is below minimum, a `version_warning` field is included in the
status payload (non-blocking in Slice 1). Future slices may hard-gate.
```

Replace with:
```
If the version is below minimum, a `version_warning` field is included in the
status payload returned by `call_status()`.

As of Slice 5, `call_scan()` and `call_publish()` enforce a hard gate: if the
stored `connector_version` for a customer is below `MIN_CONNECTOR_VERSION`, both
methods return `WP_Error( 'acb_version_mismatch', ... )` before making any HTTP
call. The stored version is refreshed from the scan response on every successful
scan.
```

**Change 2 — §8 error registry: add two new rows**

Append after the existing `acb_publish_failed` row:

```
| `acb_version_mismatch` | — | Stored connector version is below `MIN_CONNECTOR_VERSION`; scan/publish blocked | Parent (internal WP_Error) |
| `acb_edit_url_missing` | — | Publish returned 200 but `edit_url` was absent or empty | Parent (internal WP_Error) |
```

**Change 3 — §10 open items**

Remove these two lines:
```
- `MIN_CONNECTOR_VERSION` update to 1.1.0: deferred pending remote connector upgrade confirmation
- Hard version gating in scan/publish (deferred until min version is established in prod)
```

Add at the end of §10:
```
- Slice 5 delivered: `MIN_CONNECTOR_VERSION` bumped to `1.1.0`; hard version gate active in `call_scan()` and `call_publish()`; `connector_version` DB refresh on successful scan; `edit_url` presence required in publish response.
```

---

## 4. Expected WP_Error Codes and Messages

| Code | Trigger condition | Message |
|---|---|---|
| `acb_version_mismatch` | Stored `connector_version` is non-empty and below `MIN_CONNECTOR_VERSION` (`1.1.0`) at time of `call_scan()` or `call_publish()` call | `Connector version {stored} is below minimum required version {min}. Please upgrade the connector plugin.` |
| `acb_edit_url_missing` | HTTP 200 publish response but `$payload['edit_url']` is empty/absent | `Connector publish response did not include edit_url.` |

**Orchestrator behavior on these errors:**
- `acb_version_mismatch` from `call_publish()`: suggestion marked FAILED, Exception thrown, run marked failed in status
- `acb_edit_url_missing` from `call_publish()`: same path as above
- Both error codes surface to the operator via the run status log; no data is silently discarded

---

## 5. Verification Ladder

Execute in strict order. Each step must PASS before the next. Write one log file per step.

| Step | Check | Command | Pass Criteria | Log file |
|---|---|---|---|---|
| 0 | Pre-flight baseline lint | `php -l includes/customers/class-acb-remote-connector.php` | `No syntax errors detected` | `slice5-precheck.txt` |
| 1 | S5-A: constant value | `grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php` | Line 18: `'1.1.0'` | `slice5a-version-constant.txt` |
| 2 | S5-B: gate present in both methods | `grep -n "acb_version_mismatch\|stored_version\|check_min_version" includes/customers/class-acb-remote-connector.php` | At least 4 matches (2 per method: gate string + check call) | `slice5b-gate-grep.txt` |
| 3 | S5-C: version refresh present in call_scan | `grep -n "response_version\|ACB_Customer_Manager::update.*connector_version" includes/customers/class-acb-remote-connector.php` | At least 2 matches | `slice5c-version-refresh-grep.txt` |
| 4 | S5-D: edit_url guard present | `grep -n "acb_edit_url_missing\|empty.*edit_url" includes/customers/class-acb-remote-connector.php` | At least 2 matches | `slice5d-editurl-grep.txt` |
| 5 | Post-change lint | `php -l includes/customers/class-acb-remote-connector.php` | `No syntax errors detected` | `slice5-lint.txt` |
| 6 | PROTOCOL.md changes | `grep -n "1\.1\.0\|version_mismatch\|edit_url_missing\|Slice 5\|active)" PROTOCOL.md` | All new content present | `slice5e-protocol-grep.txt` |
| 7 | Version gate unit test (local) | wp-cli on po-m.site: seed or use customer id 3 (stored `connector_version: 1.0.0`, disconnected) and call `ACB_Remote_Connector::call_scan(3)` — expect `WP_Error('acb_version_mismatch')` | `SCAN_RESULT_IS_WP_ERROR=yes` and `SCAN_ERROR_CODE=acb_version_mismatch` | `slice5-gate-unit-test.txt` |
| 8 | Positive path: `call_status(4)` still passes | wp-cli on po-m.site: `ACB_Remote_Connector::call_status(4)` | `paired: true`, `connector_version: 1.1.0` | `slice5-live-status.txt` |
| 9 | Positive path: `call_publish(4, ...)` still passes | wp-cli on po-m.site: trigger publish for customer id 4 with test payload | HTTP 200, `edit_url` non-null, `connector_edit_url` persisted in DB, matches response | `slice5-live-publish-db.txt` |
| 10 | Leak check | `rg -n "TEST_TOKEN\|legacytoken123\|Bearer [a-zA-Z0-9]" runs/2026-04-09__acb-parent-connector-split/` | No literal tokens (placeholder `TEST_TOKEN` in prior logs is acceptable) | `slice5-leak-check.txt` |

**Step 7 detail — gate unit test command:**

```bash
ssh root@po-m.site
wp --path=/var/www/html --allow-root eval '
  $result = ACB_Remote_Connector::call_scan(3);
  echo "SCAN_RESULT_IS_WP_ERROR=" . (is_wp_error($result) ? "yes" : "no") . "\n";
  if (is_wp_error($result)) {
    echo "SCAN_ERROR_CODE=" . $result->get_error_code() . "\n";
    echo "SCAN_ERROR_MSG=" . $result->get_error_message() . "\n";
  }
' 2>&1
```

Customer id 3 has `connector_version: 1.0.0` and `status: disconnected`. The `api_key_hash_present: no` guard fires before the version check (disconnected check at line 36 of `call_scan()`). To isolate the version gate specifically, the command should also test a synthetic case or confirm the gate fires in the expected order.

**Alternative gate test using a temporary local wp-cli eval:**

```bash
wp --path=/var/www/html --allow-root eval '
  // Simulate the version gate logic directly
  $min = ACB_Remote_Connector::MIN_CONNECTOR_VERSION;
  $test_cases = [
    ["1.0.0", false],
    ["1.0.9", false],
    ["1.1.0", true],
    ["1.1.1", true],
    ["2.0.0", true],
  ];
  foreach ($test_cases as [$ver, $expected]) {
    $result = ACB_Remote_Connector::check_min_version($ver);
    $ok = $result === $expected ? "PASS" : "FAIL";
    echo "check_min_version($ver) = " . ($result ? "true" : "false") . " expected=" . ($expected ? "true" : "false") . " => $ok\n";
  }
' 2>&1
```

This confirms the constant was bumped correctly and `check_min_version()` behaves as expected. Log as `slice5-gate-unit-test.txt`.

**Step 9 detail — publish test command:**

```bash
ssh root@po-m.site
wp --path=/var/www/html --allow-root eval '
  $result = ACB_Orchestrator_Test_Helper::call_publish_direct(
    4,
    ["title" => "Slice5 version gate test", "content" => "Verification content for Slice 5 gate test."]
  );
  // Or use call_publish directly:
  $result = ACB_Remote_Connector::call_publish(4, [
    "title"   => "Slice5 version gate test",
    "content" => "Verification content for Slice 5 gate test. Not a real article.",
  ]);
  echo "PUBLISH_IS_WP_ERROR=" . (is_wp_error($result) ? "yes" : "no") . "\n";
  if (!is_wp_error($result)) {
    echo "PUBLISH_POST_ID=" . ($result["post_id"] ?? "null") . "\n";
    echo "PUBLISH_EDIT_URL=" . ($result["edit_url"] ?? "null") . "\n";
    echo "PUBLISH_EDIT_URL_NON_NULL=" . (!empty($result["edit_url"]) ? "yes" : "no") . "\n";
  }
' 2>&1
```

Then run DB readback and confirm `connector_edit_url` matches.

---

## 6. Artifact Update List

After all verification steps PASS, update these artifacts. Codex must update all of them.

| Artifact | Update | Required |
|---|---|---|
| `QA_REPORT.md` | Append `## Slice 5 (DATE)` section with verification ladder results table | Yes |
| `NOTES.md` | Append `## Slice 5 (DATE)` with findings summary, version gate active, scan caller status | Yes |
| `metrics.json` | Add `slice_5` block (see template below) | Yes |
| `SLICE5_IMPLEMENTATION_REPORT.md` | New file: echo of this plan with actual commands run and pass/fail per step | Yes |
| `SLICE5_FINAL_VERDICT.md` | New file: PASS or PARTIAL with evidence table | Yes |

### `metrics.json` `slice_5` block template

```json
"slice_5": {
  "status": "pass",
  "verified_date": "<DATE>",
  "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs",
  "min_connector_version_live": "1.1.0",
  "version_gate_active": true,
  "connector_version_db_refresh": true,
  "edit_url_required": true,
  "call_scan_callers": 0,
  "call_publish_callers": 1
}
```

### `SLICE5_FINAL_VERDICT.md` template (PASS path)

```markdown
# SLICE5_FINAL_VERDICT — <DATE>

## Summary
Slice 5 active as of <DATE>. MIN_CONNECTOR_VERSION bumped to 1.1.0.
Hard version gate active in call_scan() and call_publish(). connector_version
refreshed from scan response. edit_url required in publish response.

## Final Verdict
**PASS**

## Evidence
[table of all 10 verification steps with log file references]

## Residual Non-Blocking Items
- call_scan() has no live callers; gate is in place but not exercised by any
  current production flow. No action needed.
- Quota SQL warning: pre-existing, separate run.
```

---

## 7. Rollback Notes

**Rollback scope:** Two files only.

| File | Rollback action |
|---|---|
| `includes/customers/class-acb-remote-connector.php` | Revert to prior commit or restore `MIN_CONNECTOR_VERSION = '1.0.0'` and remove the 4 inserted blocks |
| `PROTOCOL.md` | Revert §7, §8, §10 edits to prior content |

No DB migration. No connector-side files. No admin UI. Rollback is clean and isolated.

**Rollback trigger conditions:**
- Step 8 (live status check) fails — connector no longer reports `paired: true` after the change
- Step 9 (live publish) fails due to version gate firing on customer id 4 (would indicate `connector_version` in DB is stale or wrong)
- Any PHP lint failure in step 5

If rollback is needed, do not attempt further fixes in this session — escalate with the full log from the failing step.

---

## 8. Approval Checkpoint

**STOP. Do not begin implementation until this checklist is signed off.**

- [ ] Human has reviewed and approved the final scope (§1)
- [ ] Human has reviewed the exact diffs in §3 and confirmed they match intent
- [ ] Human confirms SSH access to `po-m.site` is available for steps 7–9
- [ ] Human confirms no other active customers exist with `connector_version < 1.1.0` (already cleared by inventory, re-confirming)
- [ ] Human has no additional scope changes to add before implementation

**When approved, hand this document to Codex as the implementation brief. Codex must follow §3 strictly, run the full verification ladder in §5, and complete all artifact updates in §6 before marking Slice 5 as PASS.**

---

## Out of Scope (reconfirmed)

- Quota SQL warning fix → `runs/2026-04-13__quota-year-month-sql-fix`
- Admin list `connector_version` column
- Content refresh using `connector_post_id`
- Admin UI for connector post traceability
- Wiring `call_scan()` to any admin action or cron (zero callers is a known state)
- Orchestrator changes (WP_Error handling confirmed correct as-is)
- Customer id 3 deletion or production data cleanup

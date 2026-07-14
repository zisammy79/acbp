# SLICE 3 — STAGE C EXECUTION PACKET

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-13
**Slice:** 3 — Post-ID Traceability (GAP-7)
**Lead tool:** Codex CLI
**Review:** Cursor (diff review); Claude (final verdict)

---

## Context

Decisions D1, D2, D4 are approved. D3 (MIN_CONNECTOR_VERSION bump) is deferred:
the remote connector on asi2000s.com has not been confirmed on 1.1.0 (last known
artifact: `acb-site-connector-1.0.0.zip`, Slice 1 only; remote deploy pending).

Step 3D does NOT execute in this slice.

---

## Approved Scope

| Item | In scope |
|---|---|
| DB schema: 3 new columns in `acb_customer_suggestions` | YES |
| `ACB_Customer_DB::DB_VERSION` → `'1.1'` | YES |
| `ACB_Customer_Suggestions::update_connector_result()` new method | YES |
| Orchestrator: persist connector result + set `$state->published_post_id` | YES |
| PROTOCOL.md §10 note | YES |
| `MIN_CONNECTOR_VERSION` bump | **NO — deferred (D3)** |
| Admin UI display of connector fields | NO — future slice |
| Content refresh or analytics changes | NO — future slice |
| `ACB_Quota_Manager` SQL fix | NO — separate defect |
| Any connector-side changes | NO — connector already correct |

---

## Explicit Non-Goals

- Do NOT bump `MIN_CONNECTOR_VERSION` in `ACB_Remote_Connector`
- Do NOT add any admin UI for the new suggestion columns
- Do NOT touch `class-acb-customer-manager.php`, `class-acb-pairing-manager.php`,
  or any agent file
- Do NOT refactor `publish_to_customer()` beyond the changes below
- Do NOT add error handling for the `update_connector_result()` failure path beyond
  what `$wpdb->update()` returns — do not throw or log the error to a notice
- Do NOT fix the `year_month` SQL warning in `ACB_Quota_Manager` (separate defect)

---

## File Touch List

```
includes/customers/class-acb-customer-db.php           MODIFY  (Step 3A)
includes/customers/class-acb-customer-suggestions.php  MODIFY  (Step 3B)
includes/class-orchestrator.php                        MODIFY  (Step 3C)
PROTOCOL.md                                            MODIFY  (Step 3E)
```

**`includes/customers/class-acb-remote-connector.php` — DO NOT TOUCH in this slice.**

Total: 3 PHP files modified, 1 doc file modified. No new files.

---

## Step 3A — DB Schema: add connector result columns + bump version

**File:** `includes/customers/class-acb-customer-db.php`

### Change 1 — add three columns to `$sql_suggestions`

Current `$sql_suggestions` in `create_tables()` (lines 72–83):
```php
$sql_suggestions = "CREATE TABLE {$suggestions_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  scan_id BIGINT UNSIGNED DEFAULT NULL,
  title VARCHAR(255) NOT NULL,
  summary TEXT DEFAULT NULL,
  source_payload LONGTEXT DEFAULT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'suggested',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};";
```

Replace with:
```php
$sql_suggestions = "CREATE TABLE {$suggestions_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  scan_id BIGINT UNSIGNED DEFAULT NULL,
  title VARCHAR(255) NOT NULL,
  summary TEXT DEFAULT NULL,
  source_payload LONGTEXT DEFAULT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'suggested',
  connector_post_id BIGINT UNSIGNED DEFAULT NULL,
  connector_edit_url VARCHAR(500) DEFAULT NULL,
  connector_published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};";
```

**Formatting rules for `dbDelta()`:**
- Each column line: exactly two leading spaces
- No inline comments (remove any `-- NEW` annotations before saving)
- `PRIMARY KEY` line must have two spaces before it (already correct — preserve as-is)

### Change 2 — bump DB_VERSION

```php
// Line 19 — change:
const DB_VERSION = '1.0';
// To:
const DB_VERSION = '1.1';
```

**Do not change `OPTION_DB_VERSION` or `update_table_version()` — they are correct.**

### How the upgrade runs

`maybe_upgrade_customers_db()` is hooked to `plugins_loaded` (autonomous-content-bot.php:274).
It calls `ACB_Customer_DB::create_tables()` when stored version ≠ `DB_VERSION`.
`dbDelta()` will add the three new columns to the existing table. Existing rows are
unaffected; new columns default to NULL.

### Verification — Step 3A
```bash
php -l includes/customers/class-acb-customer-db.php
# PASS: No syntax errors detected

grep -n "DB_VERSION" includes/customers/class-acb-customer-db.php
# PASS: const DB_VERSION = '1.1';

grep -n "connector_post_id\|connector_edit_url\|connector_published_at" \
  includes/customers/class-acb-customer-db.php
# PASS: all three column names in the SQL string

# Force upgrade + verify columns exist:
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
ACB_Customer_DB::create_tables();
ACB_Customer_DB::update_table_version();
global $wpdb;
$cols = array_column(
  $wpdb->get_results("DESCRIBE {$wpdb->prefix}acb_customer_suggestions"),
  "Field"
);
$expected = ["connector_post_id", "connector_edit_url", "connector_published_at"];
foreach ($expected as $c) {
  echo $c . ": " . (in_array($c, $cols) ? "PRESENT" : "MISSING") . "\n";
}
' --allow-root
# PASS: all three PRESENT
```

Save output to: `runs/2026-04-09__acb-parent-connector-split/logs/slice3a-php-lint.txt`
and `runs/2026-04-09__acb-parent-connector-split/logs/slice3a-schema-check.txt`

---

## Step 3B — `ACB_Customer_Suggestions::update_connector_result()`

**File:** `includes/customers/class-acb-customer-suggestions.php`

**Insert after the closing brace of `update_status()` (after line 127) and before `delete()`:**

```php
    /**
     * Record connector publish result on a suggestion.
     *
     * Called after a successful ACB_Remote_Connector::call_publish().
     * Only called when suggestion_id > 0 (gated by caller).
     *
     * @param int    $id                     Suggestion ID.
     * @param int    $connector_post_id      WP post ID on the connector site.
     * @param string $connector_edit_url     Edit URL on the connector site.
     * @param string $connector_published_at ISO8601 timestamp from connector response.
     * @return true|WP_Error
     */
    public static function update_connector_result(
        int $id,
        int $connector_post_id,
        string $connector_edit_url,
        string $connector_published_at
    ) {
        global $wpdb;

        $published_at_mysql = '';
        if ( $connector_published_at !== '' ) {
            $dt = date_create( $connector_published_at );
            $published_at_mysql = $dt ? $dt->format( 'Y-m-d H:i:s' ) : '';
        }

        $table = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
        $updated = $wpdb->update(
            $table,
            array(
                'connector_post_id'      => $connector_post_id > 0 ? $connector_post_id : null,
                'connector_edit_url'     => $connector_edit_url !== '' ? $connector_edit_url : null,
                'connector_published_at' => $published_at_mysql !== '' ? $published_at_mysql : null,
                'updated_at'             => current_time( 'mysql' ),
            ),
            array( 'id' => $id ),
            array( '%d', '%s', '%s', '%s' ),
            array( '%d' )
        );

        if ( false === $updated ) {
            return new WP_Error( 'acb_connector_result_update_failed', 'Failed to record connector result.' );
        }

        return true;
    }
```

**Notes on this implementation:**
- The format array `array( '%d', '%s', '%s', '%s' )` maps to:
  `connector_post_id` (int), `connector_edit_url` (string), `connector_published_at` (string), `updated_at` (string).
  In that order — must match the `$data` array key order exactly.
- `null` values write as SQL NULL (not the string 'null'). `$wpdb->update()` handles null correctly.
- `date_create()` handles ISO8601 with timezone offset (`gmdate('c')` format from connector).
  If parsing fails, `$published_at_mysql` stays `''` and the column writes as NULL.
- `false === $updated` (strict) catches DB-level failure. `0` rows updated (stale ID) is not an error.

### Verification — Step 3B
```bash
php -l includes/customers/class-acb-customer-suggestions.php
# PASS: No syntax errors detected

grep -n "function update_connector_result" \
  includes/customers/class-acb-customer-suggestions.php
# PASS: one match

# Functional write + read test:
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
$id = ACB_Customer_Suggestions::create(array(
  "customer_id" => 1,
  "title" => "Slice3B Test",
  "status" => "generated",
));
if (is_wp_error($id)) { echo "SEED_ERROR: " . $id->get_error_message() . "\n"; return; }

$r = ACB_Customer_Suggestions::update_connector_result(
  $id,
  12345,
  "https://example.com/wp-admin/post.php?post=12345&action=edit",
  "2026-04-13T12:00:00+00:00"
);
echo "result: " . (is_wp_error($r) ? "ERROR:" . $r->get_error_message() : "ok") . "\n";

global $wpdb;
$row = $wpdb->get_row(
  $wpdb->prepare(
    "SELECT connector_post_id, connector_edit_url, connector_published_at FROM {$wpdb->prefix}acb_customer_suggestions WHERE id = %d",
    $id
  ),
  ARRAY_A
);
echo "post_id: " . ($row["connector_post_id"] ?? "null") . "\n";
echo "edit_url_ok: " . (strpos($row["connector_edit_url"] ?? "", "12345") !== false ? "yes" : "no") . "\n";
echo "published_at_ok: " . ($row["connector_published_at"] !== null ? "yes" : "null") . "\n";

ACB_Customer_Suggestions::delete($id);
' --allow-root
# PASS: result:ok, post_id:12345, edit_url_ok:yes, published_at_ok:yes

# Null-safety test (zero post_id → NULL stored):
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
$id = ACB_Customer_Suggestions::create(array(
  "customer_id" => 1, "title" => "NullTest", "status" => "generated",
));
ACB_Customer_Suggestions::update_connector_result($id, 0, "", "");
global $wpdb;
$row = $wpdb->get_row(
  $wpdb->prepare(
    "SELECT connector_post_id FROM {$wpdb->prefix}acb_customer_suggestions WHERE id = %d",
    $id
  ),
  ARRAY_A
);
echo "post_id_null: " . ($row["connector_post_id"] === null ? "yes" : "no") . "\n";
ACB_Customer_Suggestions::delete($id);
' --allow-root
# PASS: post_id_null: yes
```

Save outputs to:
- `logs/slice3b-php-lint.txt`
- `logs/slice3b-write-read.txt`
- `logs/slice3b-null-handling.txt`

---

## Step 3C — Orchestrator: persist connector result + fix `$state->published_post_id`

**File:** `includes/class-orchestrator.php`

**Change in `publish_to_customer()` only. Do not touch any other method.**

Locate the block starting at line 310 (after `$publish_result = ACB_Remote_Connector::call_publish(...)` succeeds):

Current code (lines 310–316):
```php
        ACB_Quota_Manager::increment( $customer_id );
        if ( $suggestion_id > 0 ) {
            ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_GENERATED );
        }

        $state->published_post_url = (string) ( $publish_result['edit_url'] ?? '' );
        return $publish_result;
```

Replace with:
```php
        ACB_Quota_Manager::increment( $customer_id );

        $connector_post_id      = (int) ( $publish_result['post_id'] ?? 0 );
        $connector_edit_url     = (string) ( $publish_result['edit_url'] ?? '' );
        $connector_published_at = (string) ( $publish_result['created_at'] ?? '' );

        if ( $suggestion_id > 0 ) {
            ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_GENERATED );
            ACB_Customer_Suggestions::update_connector_result(
                $suggestion_id,
                $connector_post_id,
                $connector_edit_url,
                $connector_published_at
            );
        }

        $state->published_post_url = $connector_edit_url;
        $state->published_post_id  = $connector_post_id;

        return $publish_result;
```

**What changes:**
1. Three local variables extract the connector response fields (clean, single read of `$publish_result`).
2. `update_connector_result()` is called inside the `$suggestion_id > 0` guard (D2).
3. `$state->published_post_url` assignment is unchanged in effect (value is the same).
4. `$state->published_post_id` is now set to the connector's `post_id` (D4 — fixes the 0-valued log).

**What does NOT change:**
- `ACB_Quota_Manager::increment()` — position and call unchanged.
- `update_status()` call — position and logic unchanged.
- The WP_Error path (lines 303–307) — not touched.
- All other methods in the orchestrator — not touched.

### Verification — Step 3C
```bash
php -l includes/class-orchestrator.php
# PASS: No syntax errors detected

grep -n "update_connector_result" includes/class-orchestrator.php
# PASS: one call inside publish_to_customer()

grep -n "published_post_id" includes/class-orchestrator.php
# PASS: appears in publish_to_customer() assignment + log line
# (Two occurrences expected: the assignment and the sprintf at line ~227)

# Zero-suggestion_id safety test (no DB error when suggestion_id=0):
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
$state = new ACB_Content_State();
$state->article_title = "Zero-SugID Test";
$state->generated_article_html = "<p>Test</p>";
$state->article_excerpt = "";

$ref = new ReflectionClass("ACB_Orchestrator");
$method = $ref->getMethod("publish_to_customer");
$method->setAccessible(true);
$o = new ACB_Orchestrator(array());

$result = $method->invoke($o, $state, 1, 0);

echo "result_is_error: " . (is_wp_error($result) ? "yes" : "no") . "\n";
echo "no_db_error: " . (empty($GLOBALS["wpdb"]->last_error) ? "yes" : "no: " . $GLOBALS["wpdb"]->last_error) . "\n";
' --allow-root
# PASS: result_is_error:no (or yes if connector unreachable — that is expected)
#       no_db_error: yes (no DB error regardless of connector reachability)
```

**Note on the E2E test (V-3C.4 in SLICE3_VERIFICATION.md):** This requires a live
connector available at the local QA URL. If the connector is not reachable, `call_publish()`
returns WP_Error and the `update_connector_result()` path does not run — but this is correct
behavior. The static checks above (grep + zero-sugid test) are sufficient for Codex verification.
The E2E test should be run as a separate validation step if the QA connector is available.

Save outputs to:
- `logs/slice3c-php-lint.txt`
- `logs/slice3c-zero-sugid.txt`

---

## Step 3E — PROTOCOL.md update

**File:** `PROTOCOL.md`

**Change §10 Open Items only.** Replace the current §10 content with:

```markdown
## 10. Open Items (Future Slices)

- Slice 2 delivered: connector hash storage + disconnect/revoke flow
- Slice 3 delivered: connector post_id + edit_url + published_at persisted to suggestion record
  (`acb_customer_suggestions` columns: `connector_post_id`, `connector_edit_url`, `connector_published_at`)
- `MIN_CONNECTOR_VERSION` update to 1.1.0: deferred pending remote connector upgrade confirmation
- Hard version gating in scan/publish: deferred until min version established in prod
- Admin UI for connector post traceability: deferred to future slice
- Content refresh using connector post_id: deferred to future slice
```

**Verify:**
```bash
grep -c "Slice 3" PROTOCOL.md
# PASS: ≥ 1

grep "connector_post_id" PROTOCOL.md
# PASS: present in §10
```

Save output to: `logs/slice3e-protocol-check.txt`

---

## Post-All-Steps: Smoke Check

```bash
bash scripts/sf smoke
```
**PASS:** All smoke checks green.

Save output to: `logs/slice3-smoke.txt`

---

## Required Log Files

All go in `runs/2026-04-09__acb-parent-connector-split/logs/`

| File | Required | Step |
|---|---|---|
| `slice3a-php-lint.txt` | YES | 3A |
| `slice3a-schema-check.txt` | YES | 3A — DESCRIBE output |
| `slice3b-php-lint.txt` | YES | 3B |
| `slice3b-write-read.txt` | YES | 3B — write+read functional test |
| `slice3b-null-handling.txt` | YES | 3B — null-safety test |
| `slice3c-php-lint.txt` | YES | 3C |
| `slice3c-zero-sugid.txt` | YES | 3C — zero suggestion_id safety test |
| `slice3e-protocol-check.txt` | YES | 3E |
| `slice3-smoke.txt` | YES | Final smoke |

---

## Required Artifact Updates

After all steps pass, update:

### `runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md`

Append:

```markdown
## Slice 3 — Post-ID Traceability — <date>

### V-3A: DB schema upgrade
| Check | Result | Evidence |
|---|---|---|
| php -l class-acb-customer-db.php | | logs/slice3a-php-lint.txt |
| DB_VERSION = '1.1' | | logs/slice3a-php-lint.txt |
| New columns in schema SQL | | logs/slice3a-php-lint.txt |
| DESCRIBE: all three columns PRESENT | | logs/slice3a-schema-check.txt |

### V-3B: update_connector_result()
| Check | Result | Evidence |
|---|---|---|
| php -l class-acb-customer-suggestions.php | | logs/slice3b-php-lint.txt |
| Method exists | | logs/slice3b-php-lint.txt |
| Write+read: post_id, edit_url, published_at | | logs/slice3b-write-read.txt |
| Null handling: zero post_id → NULL | | logs/slice3b-null-handling.txt |

### V-3C: Orchestrator integration
| Check | Result | Evidence |
|---|---|---|
| php -l class-orchestrator.php | | logs/slice3c-php-lint.txt |
| update_connector_result in publish_to_customer | | logs/slice3c-php-lint.txt |
| $state->published_post_id set in customer path | | logs/slice3c-php-lint.txt |
| suggestion_id=0 no DB error | | logs/slice3c-zero-sugid.txt |

### V-3E: PROTOCOL.md
| Check | Result | Evidence |
|---|---|---|
| Slice 3 noted in §10 | | logs/slice3e-protocol-check.txt |

### Smoke
| Check | Result | Evidence |
|---|---|---|
| bash scripts/sf smoke | | logs/slice3-smoke.txt |

**Slice 3 verdict:** PASS / PARTIAL / FAIL
```

### `runs/2026-04-09__acb-parent-connector-split/metrics.json`

Add a `slice_3` key at the same level as `slice_2`:

```json
"slice_3": {
  "step_3a": {
    "status": "pass",
    "verified_date": "<date>",
    "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs"
  },
  "step_3b": {
    "status": "pass",
    "verified_date": "<date>",
    "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs"
  },
  "step_3c": {
    "status": "pass",
    "verified_date": "<date>",
    "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs"
  },
  "step_3d": {
    "status": "deferred",
    "reason": "Remote connector version unconfirmed — asi2000s.com not upgraded from 1.0.0"
  },
  "step_3e": {
    "status": "pass",
    "verified_date": "<date>",
    "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs"
  }
}
```

---

## Leak Check

After all steps, confirm no live tokens or secrets in artifacts:

```bash
rg -n "TEST_TOKEN|legacytoken123|Bearer " runs/2026-04-09__acb-parent-connector-split
```
**PASS:** Only placeholder `TEST_TOKEN` or documentation examples.

Save output to: `logs/slice3-leak-check.txt` (add to required logs above).

---

## Acceptance Criteria — Final Checklist

| # | Criterion | Verified by |
|---|---|---|
| 1 | `acb_customer_suggestions` has `connector_post_id`, `connector_edit_url`, `connector_published_at` | V-3A.4 DESCRIBE check |
| 2 | `ACB_Customer_DB::DB_VERSION` = `'1.1'` | V-3A.2 grep |
| 3 | `update_connector_result()` exists with correct signature | V-3B.2 grep |
| 4 | Write + read: post_id stored correctly | V-3B.4 wp eval |
| 5 | Write + read: edit_url stored correctly | V-3B.4 wp eval |
| 6 | Write + read: published_at stored correctly | V-3B.4 wp eval |
| 7 | Zero post_id → NULL (not 0) stored | V-3B.5 wp eval |
| 8 | `update_connector_result()` called in `publish_to_customer()` | V-3C.2 grep |
| 9 | `$state->published_post_id` set from connector response | V-3C.3 grep |
| 10 | `suggestion_id = 0` produces no DB error | V-3C.5 wp eval |
| 11 | PROTOCOL.md §10 notes Slice 3 delivery | V-3E.1 grep |
| 12 | All modified PHP files pass `php -l` | Each step |
| 13 | `bash scripts/sf smoke` passes | Post-all-steps |

Criterion 10 from SLICE3_SPEC.md (`MIN_CONNECTOR_VERSION = '1.1.0'`) is deferred
(D3 not approved). All other criteria must be met for a PASS verdict.

---

## Rollback Notes

All changes are additive or contained to `publish_to_customer()`:

| Step | Rollback |
|---|---|
| 3A | Revert `class-acb-customer-db.php`. New columns remain in table (harmless) but are unused. |
| 3B | Revert `class-acb-customer-suggestions.php`. No data written. |
| 3C | Revert `class-orchestrator.php`. No data affected; behavior reverts to prior state (0-valued log, no connector result write). |
| 3E | Revert `PROTOCOL.md`. No runtime impact. |

No DB schema removal required on rollback.

---

## Handoff to Reviewer

After Codex completes and marks steps done:
1. Cursor: diff review of all 3 PHP files. Check: format array in `update_connector_result()`
   has 4 entries matching the 4 data fields in order. Check: `$suggestion_id > 0` guard wraps
   both `update_status()` AND `update_connector_result()`. Check: no other orchestrator methods touched.
2. Claude: final verdict in `SLICE3_FINAL_VERDICT.md` (separate task).

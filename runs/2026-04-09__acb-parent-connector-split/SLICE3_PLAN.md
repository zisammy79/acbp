# SLICE 3 PLAN — Post-ID Traceability

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-13
**Stage:** B (Plan) — requires human approval of D1–D4 before Stage C execution

D1–D4 in `SLICE3_DECISIONS.md` must be signed off before Codex proceeds.
This plan reflects the recommended option for all four decisions.

---

## Goal

Persist the connector's publish response (`post_id`, `edit_url`, `created_at`) to the
parent's `acb_customer_suggestions` table so that every completed customer-mode
generation run is traceable to a specific post on the connector site.

---

## Assumptions

1. D1: Three discrete columns added to `acb_customer_suggestions` (recommended).
2. D2: `update_connector_result()` gated on `$suggestion_id > 0` (recommended).
3. D3: `MIN_CONNECTOR_VERSION` bumped to `'1.1.0'` (conditional on human confirmation
   that all live connectors are on 1.1.0).
4. D4: `$state->published_post_id` set to connector's `post_id` in customer path
   (recommended — low downstream risk, corrects 0-valued log and return array).
5. `dbDelta()` safely adds new columns to existing tables without data loss.
6. No changes to the connector plugin. Connector already returns correct publish data.
7. No changes to the scan flow, suggestion creation, or pairing paths.
8. `php -l` + `bash scripts/sf smoke` remain the minimum verification gates.

---

## Baseline / Current State

| Item | Current state |
|---|---|
| `acb_customer_suggestions` schema | 9 columns; no connector post data columns |
| `ACB_Customer_DB::DB_VERSION` | `'1.0'` |
| Connector publish response | Returns `post_id`, `post_status`, `edit_url`, `created_at` |
| Orchestrator `publish_to_customer()` | Discards `post_id` and `created_at`; stores only `edit_url` in `$state` (in-memory) |
| `ACB_Customer_Suggestions::update_status()` | Updates `status` and `updated_at` only; no connector result fields |
| `$state->published_post_id` in customer path | Always 0 (never set in this path) |
| `MIN_CONNECTOR_VERSION` in `ACB_Remote_Connector` | `'1.0.0'` (stale since Slice 2) |

---

## Evidence to Inspect (already done in Stage B)

| File | Key finding |
|---|---|
| `acb-site-connector/includes/class-connector-publisher.php:53–58` | Connector returns `post_id`, `edit_url`, `created_at` |
| `includes/customers/class-acb-remote-connector.php:79–115` | `call_publish()` returns `$payload` (the connector array) directly |
| `includes/class-orchestrator.php:286–317` | `publish_to_customer()` discards `post_id`, `created_at`; only saves `edit_url` to state |
| `includes/class-orchestrator.php:188–192` | Only call site of `publish_to_customer()` — triggered when `$is_customer = true` |
| `includes/customers/class-acb-customer-suggestions.php:103–127` | `update_status()` — only updates status + updated_at; no connector fields |
| `includes/customers/class-acb-customer-db.php:72–83` | Schema confirms no connector result columns |
| `includes/customers/class-acb-customer-db.php:19` | `DB_VERSION = '1.0'` |
| `autonomous-content-bot.php:2589–2598` | `maybe_upgrade_customers_db()` hooks `plugins_loaded`; checks version and calls `dbDelta()` |
| `includes/customers/class-acb-remote-connector.php:18` | `MIN_CONNECTOR_VERSION = '1.0.0'` — stale |

---

## File Touch List

```
includes/customers/class-acb-customer-db.php           MODIFY  (Step 3A)
includes/customers/class-acb-customer-suggestions.php  MODIFY  (Step 3B)
includes/class-orchestrator.php                        MODIFY  (Step 3C)
includes/customers/class-acb-remote-connector.php      MODIFY  (Step 3D — conditional on D3)
PROTOCOL.md                                            MODIFY  (Step 3E)
```

No new files. No changes to:
- `acb-site-connector/` (connector is already correct)
- `class-acb-customer-manager.php`
- `class-acb-pairing-manager.php`
- `class-acb-customers-page.php` (admin UI deferred; out of scope)
- Any agent files

---

## Ordered Steps

### Step 3A — DB schema: add connector result columns

**File:** `includes/customers/class-acb-customer-db.php`

**Change 1 — add three columns to `$sql_suggestions`:**

```php
// Append after `status`, before the closing `) {$charset_collate};`:
  connector_post_id      BIGINT UNSIGNED DEFAULT NULL,
  connector_edit_url     VARCHAR(500)    DEFAULT NULL,
  connector_published_at DATETIME        DEFAULT NULL,
```

The full updated `$sql_suggestions` section (new lines marked):
```sql
CREATE TABLE {$suggestions_table} (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  scan_id BIGINT UNSIGNED DEFAULT NULL,
  title VARCHAR(255) NOT NULL,
  summary TEXT DEFAULT NULL,
  source_payload LONGTEXT DEFAULT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'suggested',
  connector_post_id BIGINT UNSIGNED DEFAULT NULL,          -- NEW
  connector_edit_url VARCHAR(500) DEFAULT NULL,            -- NEW
  connector_published_at DATETIME DEFAULT NULL,            -- NEW
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY  (id)
) {$charset_collate};
```

**Important:** `dbDelta()` requires `PRIMARY KEY` to have two spaces before it.
This is already present in the existing schema. Keep the formatting exactly.

**Change 2 — bump DB_VERSION:**

```php
// Line 19: change from:
const DB_VERSION = '1.0';
// To:
const DB_VERSION = '1.1';
```

**Effect:** On next `plugins_loaded`, `maybe_upgrade_customers_db()` detects version
mismatch and calls `create_tables()` → `dbDelta()` adds the three new columns to
the existing `wp_acb_customer_suggestions` table. Existing rows are unaffected;
new columns default to NULL.

**Verify:**
```bash
php -l includes/customers/class-acb-customer-db.php

# DB_VERSION bumped:
grep -n "DB_VERSION" includes/customers/class-acb-customer-db.php
# Expected: '1.1'

# New columns in schema SQL:
grep -n "connector_post_id\|connector_edit_url\|connector_published_at" \
  includes/customers/class-acb-customer-db.php
# Expected: all three present

# Runtime: confirm columns added
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  global $wpdb;
  $cols = $wpdb->get_results("DESCRIBE {$wpdb->prefix}acb_customer_suggestions");
  foreach ($cols as $c) { echo $c->Field . "\n"; }
' --allow-root
# Expected: connector_post_id, connector_edit_url, connector_published_at in output
```

---

### Step 3B — `ACB_Customer_Suggestions::update_connector_result()`

**File:** `includes/customers/class-acb-customer-suggestions.php`

**Add after `update_status()` (after line 127):**

```php
/**
 * Record connector publish result on a suggestion.
 *
 * @param int    $id                    Suggestion ID.
 * @param int    $connector_post_id     WP post ID on the connector site.
 * @param string $connector_edit_url    Edit URL on the connector site.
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

**Notes:**
- ISO8601 → MySQL DATETIME conversion: `date_create()` handles the ISO format from
  `gmdate('c')`. The format is always `'Y-m-d H:i:s'` for DATETIME columns.
- Null coercion: if `post_id` is 0 or URL/date is empty, stores NULL rather than 0 or empty string.
  This keeps the "has connector result" check clean: `WHERE connector_post_id IS NOT NULL`.
- Format array: `'%d', '%s', '%s', '%s'` → post_id, edit_url, published_at, updated_at.
  `'%d'` for the WHERE: `array('%d')` for `$id`.

**Verify:**
```bash
php -l includes/customers/class-acb-customer-suggestions.php
grep -n "update_connector_result" includes/customers/class-acb-customer-suggestions.php
# Expected: function definition present
```

---

### Step 3C — Orchestrator: persist connector result + fix `$state->published_post_id`

**File:** `includes/class-orchestrator.php`

**Change in `publish_to_customer()` — after line 312 (the quota increment + suggestion update block):**

Current code (lines 310–315):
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

$connector_post_id  = (int) ( $publish_result['post_id'] ?? 0 );
$connector_edit_url = (string) ( $publish_result['edit_url'] ?? '' );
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
$state->published_post_id  = $connector_post_id;   // D4: set for log + return array

return $publish_result;
```

**What changes:**
1. `update_connector_result()` is called inside the `$suggestion_id > 0` guard (D2).
2. `$state->published_post_id` is set to the connector's `post_id` so the log line
   at orchestrator line 227 shows the correct remote post ID, not 0.
3. The return array `'post_id'` key (from `$state->published_post_id`) now reflects
   the connector post, not 0.

**What does NOT change:**
- The existing `update_status()` call and its guard — behavior identical to before.
- Quota increment — unchanged.
- Error handling — unchanged (WP_Error path is before this block).

**Verify:**
```bash
php -l includes/class-orchestrator.php

# update_connector_result call present:
grep -n "update_connector_result" includes/class-orchestrator.php
# Expected: one call inside publish_to_customer()

# state->published_post_id set in customer path:
grep -n "published_post_id" includes/class-orchestrator.php
# Expected: appears in publish_to_customer() (D4 assignment) + original log line
```

---

### Step 3D — `MIN_CONNECTOR_VERSION` bump (conditional on D3 human approval)

**File:** `includes/customers/class-acb-remote-connector.php`

**Change line 18:**
```php
// From:
const MIN_CONNECTOR_VERSION = '1.0.0';
// To:
const MIN_CONNECTOR_VERSION = '1.1.0';
```

**Pre-condition:** Human confirms all live connector installs are on `>= 1.1.0`.
If any connector is below 1.1.0, the `check_min_version()` call in `call_status()`
will annotate responses with a `version_warning`. This is non-blocking (warning only,
per Slice 1 design). No endpoint calls will fail due to this change alone.

**Skip this step if D3 is deferred.**

**Verify:**
```bash
php -l includes/customers/class-acb-remote-connector.php
grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php
# Expected: '1.1.0'
```

---

### Step 3E — PROTOCOL.md update

**File:** `PROTOCOL.md`

**Changes:**

1. Update §10 Open Items:
```
- Slice 3 delivered: connector post_id + edit_url + published_at persisted to suggestion record
- Slice 3 delivered: MIN_CONNECTOR_VERSION updated to 1.1.0 (if D3 approved)
- Hard version gating in scan/publish: deferred
- Connector admin UI for traceability: deferred
```

2. Update version note in §7 if `MIN_CONNECTOR_VERSION` is bumped:
```
| Component | Minimum version for current deployment |
|---|---|
| ACB Site Connector | 1.1.0 |
| ACB Parent | 2.1.0 |
```
(Already correctly states 1.1.0 — confirm no change needed if D3 approved in Slice 2.)

**Verify:**
```bash
grep -c "Slice 3\|connector_post_id" PROTOCOL.md
# Expected: ≥ 1 (Slice 3 note in §10)
```

---

## Verification Ladder

| Gate | What it checks | Cheap/Fast? |
|---|---|---|
| `php -l` all 4 modified PHP files | No syntax errors | Yes |
| `grep` for new method + column names | Code present | Yes |
| `wp eval DESCRIBE wp_acb_customer_suggestions` | Schema columns added | Yes (one wp eval) |
| `wp eval` trigger `publish_to_customer()` with seeded customer | Suggestion record updated | Medium |
| `DB_VERSION = '1.1'` verified in code | Upgrade trigger correct | Yes |
| `bash scripts/sf smoke` | No regressions | Medium |

Run in order. Do not proceed to wp eval tests until all `php -l` checks pass.

---

## Artifact Update List

| Artifact | Required update |
|---|---|
| `QA_REPORT.md` | Append Slice 3 verification evidence |
| `metrics.json` | Add `slice_3.step_3a/3b/3c/3d` fields |
| `PROTOCOL.md` | §10 open items update |
| `SLICE3_DECISIONS.md` | Sign-off column after human approval |

---

## Migration Instruction (for operator)

After deploying Slice 3 to po-m.site (parent):
1. Plugin reactivation is NOT required — `maybe_upgrade_customers_db()` runs on
   every `plugins_loaded` hook. The schema upgrade fires automatically on the next
   page load after deploy.
2. Verify with wp eval: `DESCRIBE wp_acb_customer_suggestions` should show the
   three new columns.
3. Existing suggestion records are unaffected; new columns default to NULL.
4. New generation cycles will populate the columns automatically.

---

## Risks / Rollback

See `SLICE3_RISKS.md`.

---

## Approval Checkpoint

**This plan must be approved by a human before Stage C execution.**

Decisions pending: D1, D2, D3, D4 in `SLICE3_DECISIONS.md`.
All four decisions have recommended options. If all recommendations are confirmed,
Codex can execute without further planning.

Recommended Stage C lead: **Codex CLI**.
Recommended Stage C review: **Cursor** (diff review: confirm update_connector_result
format array, null handling, ISO8601 conversion).

Total scope: ~60 lines of new/changed PHP across 3 files + one SQL string + one constant.
This is the smallest safe implementation for GAP-7.

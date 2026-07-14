# SLICE 3 VERIFICATION — Post-ID Traceability

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-13
**Stage:** B (Plan) — verification protocol for Stage C output

Run these checks after each step in SLICE3_PLAN.md. Do not proceed to the next step
if any check in the prior step fails. Cheapest checks first.

---

## Pre-conditions

1. Slice 2 PASS. Connector on 1.1.0. Parent on 2.1.0.
2. Local QA stack running (`docker compose -f .qa/docker-compose.yml up -d`).
3. At least one customer exists in local QA DB with a valid pairing and `api_key_hash` set.
4. `$CUSTOMER_ID` = the QA customer's ID. `$SUGGESTION_ID` = a seeded suggestion ID
   with `status = 'approved'`.

---

## V-3A — DB schema upgrade

### V-3A.1 — PHP lint
```bash
php -l includes/customers/class-acb-customer-db.php
```
**PASS:** `No syntax errors detected`

### V-3A.2 — DB_VERSION bumped
```bash
grep -n "DB_VERSION" includes/customers/class-acb-customer-db.php
```
**PASS:** `const DB_VERSION = '1.1';`

### V-3A.3 — New columns in schema SQL
```bash
grep -n "connector_post_id\|connector_edit_url\|connector_published_at" \
  includes/customers/class-acb-customer-db.php
```
**PASS:** All three column names present in the `$sql_suggestions` string.

### V-3A.4 — `dbDelta()` ran: columns present in table
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  global $wpdb;
  $cols = array_column(
    $wpdb->get_results("DESCRIBE {$wpdb->prefix}acb_customer_suggestions"),
    "Field"
  );
  $expected = ["connector_post_id", "connector_edit_url", "connector_published_at"];
  foreach ($expected as $col) {
    echo $col . ": " . (in_array($col, $cols) ? "PRESENT" : "MISSING") . "\n";
  }
' --allow-root
```
**PASS:** All three: `PRESENT`

**Note:** If this check runs before `plugins_loaded` triggers the upgrade, manually
force the upgrade:
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  ACB_Customer_DB::create_tables();
  ACB_Customer_DB::update_table_version();
  echo "done\n";
' --allow-root
```

### V-3A.5 — Existing rows unaffected
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  global $wpdb;
  $count = $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->prefix}acb_customer_suggestions"
  );
  echo "rows: " . $count . "\n";
' --allow-root
```
**PASS:** Row count is unchanged from pre-Step-3A baseline.

---

## V-3B — `update_connector_result()` method

### V-3B.1 — PHP lint
```bash
php -l includes/customers/class-acb-customer-suggestions.php
```
**PASS:** `No syntax errors detected`

### V-3B.2 — Method exists
```bash
grep -n "function update_connector_result" \
  includes/customers/class-acb-customer-suggestions.php
```
**PASS:** One match.

### V-3B.3 — Method signature correct
```bash
grep -A3 "function update_connector_result" \
  includes/customers/class-acb-customer-suggestions.php
```
**PASS:** Signature takes `(int $id, int $connector_post_id, string $connector_edit_url, string $connector_published_at)`.

### V-3B.4 — Functional test: write + read connector result
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  # Seed a suggestion if needed
  $id = ACB_Customer_Suggestions::create(array(
    "customer_id" => 1,
    "title" => "Slice3 Test",
    "status" => "generated",
  ));
  if (is_wp_error($id)) { echo "SEED_ERROR: " . $id->get_error_message() . "\n"; return; }

  # Call update_connector_result
  $result = ACB_Customer_Suggestions::update_connector_result(
    $id,
    12345,
    "https://example.com/wp-admin/post.php?post=12345&action=edit",
    "2026-04-13T12:00:00+00:00"
  );
  echo "update_result: " . (is_wp_error($result) ? "WP_ERROR: " . $result->get_error_message() : "ok") . "\n";

  # Read back
  global $wpdb;
  $row = $wpdb->get_row(
    $wpdb->prepare(
      "SELECT connector_post_id, connector_edit_url, connector_published_at FROM {$wpdb->prefix}acb_customer_suggestions WHERE id = %d",
      $id
    ),
    ARRAY_A
  );
  echo "post_id: " . ($row["connector_post_id"] ?? "null") . "\n";
  echo "edit_url: " . (strpos($row["connector_edit_url"] ?? "", "12345") !== false ? "ok" : "missing") . "\n";
  echo "published_at: " . ($row["connector_published_at"] !== null ? "ok" : "null") . "\n";

  # Cleanup
  ACB_Customer_Suggestions::delete($id);
' --allow-root
```
**PASS:**
- `update_result: ok`
- `post_id: 12345`
- `edit_url: ok`
- `published_at: ok`

### V-3B.5 — Null handling: zero post_id → NULL stored
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  $id = ACB_Customer_Suggestions::create(array(
    "customer_id" => 1, "title" => "Null Test", "status" => "generated",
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
```
**PASS:** `post_id_null: yes`

---

## V-3C — Orchestrator integration

### V-3C.1 — PHP lint
```bash
php -l includes/class-orchestrator.php
```
**PASS:** `No syntax errors detected`

### V-3C.2 — `update_connector_result` called in `publish_to_customer`
```bash
grep -n "update_connector_result" includes/class-orchestrator.php
```
**PASS:** One match inside `publish_to_customer()`.

### V-3C.3 — `$state->published_post_id` set in customer path
```bash
grep -n "published_post_id" includes/class-orchestrator.php
```
**PASS:** Appears in `publish_to_customer()` assignment (`$state->published_post_id = $connector_post_id`)
and in the log line.

### V-3C.4 — Functional test: end-to-end suggestion update

This test seeds a customer, injects a pre-generated article into state, and calls
`publish_to_customer()` directly to verify DB write without running the full LLM pipeline.

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  # Seed suggestion
  $sug_id = ACB_Customer_Suggestions::create(array(
    "customer_id" => 1,
    "title" => "E2E Trace Test",
    "status" => "approved",
  ));
  if (is_wp_error($sug_id)) { echo "SEED_ERROR\n"; return; }

  # Build minimal state
  $state = new ACB_Content_State();
  $state->article_title = "Slice 3 E2E Test";
  $state->generated_article_html = "<p>Test content</p>";
  $state->article_excerpt = "Test excerpt";

  # Build minimal orchestrator (options not needed for publish path)
  $orch = new ReflectionClass("ACB_Orchestrator");
  $method = $orch->getMethod("publish_to_customer");
  $method->setAccessible(true);

  $options = array();
  $o = new ACB_Orchestrator($options);
  $result = $method->invoke($o, $state, 1, $sug_id);

  if (is_wp_error($result)) {
    echo "PUBLISH_ERROR: " . $result->get_error_message() . "\n";
    ACB_Customer_Suggestions::delete($sug_id);
    return;
  }

  # Read suggestion row back
  global $wpdb;
  $row = $wpdb->get_row(
    $wpdb->prepare(
      "SELECT status, connector_post_id, connector_edit_url, connector_published_at FROM {$wpdb->prefix}acb_customer_suggestions WHERE id = %d",
      $sug_id
    ),
    ARRAY_A
  );
  echo "status: " . $row["status"] . "\n";
  echo "post_id_set: " . ($row["connector_post_id"] > 0 ? "yes" : "no") . "\n";
  echo "edit_url_set: " . ($row["connector_edit_url"] !== null ? "yes" : "no") . "\n";
  echo "published_at_set: " . ($row["connector_published_at"] !== null ? "yes" : "no") . "\n";
  echo "state_post_id: " . $state->published_post_id . "\n";

  ACB_Customer_Suggestions::delete($sug_id);
' --allow-root
```
**PASS:**
- `status: generated`
- `post_id_set: yes`
- `edit_url_set: yes`
- `published_at_set: yes`
- `state_post_id: <N>` where N matches connector's post_id (non-zero)

**Note:** This test requires the local QA connector to be paired and accessible.
If the connector is not reachable, `call_publish()` will return WP_Error and the
update path will not run. In that case, verify Steps 3B and 3C via unit-style checks
(V-3B.4 and V-3C.2/3C.3 are sufficient static evidence).

### V-3C.5 — `suggestion_id = 0` does not call update_connector_result
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  $state = new ACB_Content_State();
  $state->article_title = "Zero-SugID Test";
  $state->generated_article_html = "<p>Test</p>";
  $state->article_excerpt = "";

  $orch_ref = new ReflectionClass("ACB_Orchestrator");
  $method = $orch_ref->getMethod("publish_to_customer");
  $method->setAccessible(true);
  $o = new ACB_Orchestrator(array());

  # Pass suggestion_id = 0
  $result = $method->invoke($o, $state, 1, 0);

  # Should not throw; connector result write skipped
  echo "result_type: " . (is_wp_error($result) ? "error" : "array") . "\n";
  echo "no_db_error: " . (empty($GLOBALS["wpdb"]->last_error) ? "yes" : "no: " . $GLOBALS["wpdb"]->last_error) . "\n";
' --allow-root
```
**PASS:** `result_type: array`, `no_db_error: yes`

---

## V-3D — `MIN_CONNECTOR_VERSION` (conditional on D3 approval)

### V-3D.1 — PHP lint
```bash
php -l includes/customers/class-acb-remote-connector.php
```
**PASS:** `No syntax errors detected`

### V-3D.2 — Version constant updated
```bash
grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php
```
**PASS:** `const MIN_CONNECTOR_VERSION = '1.1.0';`

**Skip this section if D3 is deferred.**

---

## V-3E — PROTOCOL.md

### V-3E.1 — Slice 3 delivery noted
```bash
grep -c "Slice 3" PROTOCOL.md
```
**PASS:** ≥ 1

---

## End-to-End Log Check

After all steps pass, verify the orchestrator log no longer shows "Post ID 0":

```bash
# Trigger a customer-mode generation (or simulate publish_to_customer)
# Then check the run log transient or error_log:
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
  $status = get_transient("acb_run_status");
  var_dump($status);
' --allow-root
```
**PASS:** If `$state->published_post_id` was set correctly, any orchestrator log line
"Result: Post ID N created" will show N > 0 for customer-mode runs.

---

## Smoke Check

```bash
bash scripts/sf smoke
```
**PASS:** All smoke checks green.

---

## Evidence / Log Requirements

| Log file | Required | Contents |
|---|---|---|
| `logs/slice3a-php-lint.txt` | YES | `php -l` for `class-acb-customer-db.php` |
| `logs/slice3a-schema-check.txt` | YES | DESCRIBE output showing new columns |
| `logs/slice3b-php-lint.txt` | YES | `php -l` for `class-acb-customer-suggestions.php` |
| `logs/slice3b-write-read.txt` | YES | V-3B.4 wp eval output |
| `logs/slice3b-null-handling.txt` | YES | V-3B.5 wp eval output |
| `logs/slice3c-php-lint.txt` | YES | `php -l` for `class-orchestrator.php` |
| `logs/slice3c-e2e-suggestion.txt` | YES (if connector reachable) | V-3C.4 wp eval output |
| `logs/slice3c-zero-sugid.txt` | YES | V-3C.5 wp eval output |
| `logs/slice3d-version-check.txt` | YES (if D3 approved) | grep output for MIN_CONNECTOR_VERSION |
| `logs/slice3-smoke.txt` | YES | `bash scripts/sf smoke` output |

All log files: `runs/2026-04-09__acb-parent-connector-split/logs/`

---

## QA_REPORT.md Update Template

Append after the Slice 2 section:

```markdown
## Slice 3 — Post-ID Traceability — <date>

### V-3A: DB schema upgrade
| Check | Result | Notes |
|---|---|---|
| php -l class-acb-customer-db.php | | |
| DB_VERSION = '1.1' | | |
| New columns in schema SQL | | |
| DESCRIBE: columns present | | |
| Existing rows unaffected | | |

### V-3B: update_connector_result()
| Check | Result | Notes |
|---|---|---|
| php -l class-acb-customer-suggestions.php | | |
| Method exists | | |
| Write + read back (post_id, edit_url, published_at) | | |
| Null handling: zero post_id → NULL | | |

### V-3C: Orchestrator integration
| Check | Result | Notes |
|---|---|---|
| php -l class-orchestrator.php | | |
| update_connector_result called in publish_to_customer | | |
| $state->published_post_id set in customer path | | |
| E2E suggestion update | | |
| suggestion_id=0 no error | | |

### V-3D: MIN_CONNECTOR_VERSION (if D3 approved)
| Check | Result | Notes |
|---|---|---|
| php -l class-acb-remote-connector.php | | |
| MIN_CONNECTOR_VERSION = '1.1.0' | | |

### V-3E: PROTOCOL.md
| Check | Result | Notes |
|---|---|---|
| Slice 3 noted in §10 | | |

### Smoke check
| Check | Result |
|---|---|
| bash scripts/sf smoke | |

**Slice 3 verdict: PASS / PARTIAL / FAIL**
```

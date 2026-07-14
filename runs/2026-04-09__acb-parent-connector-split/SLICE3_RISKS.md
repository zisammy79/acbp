# SLICE 3 RISKS — Post-ID Traceability

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-13
**Stage:** B (Plan) — pre-implementation risk register

---

## Risk Rating Scale

| Rating | Likelihood | Impact | Response |
|---|---|---|---|
| HIGH | Probable | Service disruption or data loss | Mitigate before deploy |
| MEDIUM | Possible | Degraded UX or data gap | Plan recovery path |
| LOW | Unlikely | Cosmetic or easily reversed | Document; accept |

---

## R1 — `dbDelta()` does not add new columns in MariaDB under certain conditions

**Risk:** `dbDelta()` adds columns by detecting differences between the SQL string
and the current table schema. It is known to fail silently when:
- The SQL string column definition formatting does not exactly match what it expects
  (e.g., extra whitespace in the column definition line)
- The column type uses a shorthand not recognized by `dbDelta()`'s parser

If the new columns are not added by `dbDelta()`, subsequent `$wpdb->update()` calls
that reference them will silently succeed (if MariaDB ignores unknown columns in
UPDATE) or throw a DB error (if strict mode is on).

**Rating:** MEDIUM

**Affected steps:** Step 3A

**Mitigation:**
- Format the column definition lines exactly as `dbDelta()` expects:
  `  column_name TYPE DEFAULT value,` with exactly two leading spaces and no trailing comment.
  The existing columns in `$sql_suggestions` set the formatting standard — match it exactly.
- Add explicit `DESCRIBE` check in verification to confirm columns exist post-deploy.
  Do NOT assume success from `dbDelta()` return value alone.
- Rollback path: if columns are absent, `update_connector_result()` will fail with
  a MariaDB unknown column error. This surfaces in `$wpdb->last_error`. The suggestion
  record gets status `generated` but no connector result fields. Auth and core flows
  are unaffected. Re-run `create_tables()` via `wp eval ACB_Customer_DB::create_tables()`
  to retry the column addition.

**Verify after deploy:**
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
**PASS:** All three show `PRESENT`.

---

## R2 — ISO8601 to MySQL DATETIME conversion failure

**Risk:** `ACB_Connector_Publisher::create_draft()` uses `gmdate('c')` which outputs
ISO8601 with timezone offset (e.g., `2026-04-13T12:00:00+00:00`). `date_create()`
in `update_connector_result()` must parse this correctly and output `Y-m-d H:i:s`.

If the connector ever returns an unexpected timestamp format, `date_create()` returns
`false` and `$dt->format()` fails. The plan guards against this by checking `$dt`
before calling `format()` and falling back to NULL.

**Rating:** LOW (connector always uses `gmdate('c')` — format is consistent)

**Affected steps:** Step 3B

**Mitigation:**
- The null fallback in `update_connector_result()` is the safety net:
  if `$published_at_mysql === ''`, `connector_published_at` writes as NULL.
  The other two fields (post_id, edit_url) are stored correctly regardless.
- `date_create()` handles ISO8601 with timezone offset reliably in PHP 7+.

**Rollback:** Not applicable — failure mode produces NULL timestamp, not data corruption.

---

## R3 — `update_connector_result()` called for a non-existent suggestion ID

**Risk:** If `$suggestion_id` is a stale ID (e.g., suggestion was deleted between
pipeline start and the `update_connector_result()` call), `$wpdb->update()` will
return 0 rows updated but no error. The publish result is lost for that run.

**Rating:** LOW (suggestion deletion during active pipeline is an edge case)

**Affected steps:** Step 3B, Step 3C

**Mitigation:**
- The existing `update_status()` call has the same behavior (0 rows updated, no error).
  Slice 3 does not introduce a new risk class here.
- No additional guard needed. `WP_Error` is only returned for a DB-level failure
  (`false === $updated`), not for 0 rows affected (which is semantically correct for
  a missing row).
- Rollback: not applicable. State is already `generated` from `update_status()`.

---

## R4 — `$state->published_post_id` read by downstream code in customer path

**Risk:** Setting `$state->published_post_id` to the connector's remote `post_id`
(D4) could cause problems if any code in the orchestrator reads `$state->published_post_id`
and passes it to a local WP function (e.g., `get_post()`, `wp_update_post()`).

**Trace done in Stage B:**
- After `publish_to_customer()` returns success, the orchestrator goes to `$state->complete('success')`
  (line 217) and the return array (line 233).
- In the customer path (`if ($is_customer)`), after `publish_to_customer()`:
  - `run_readability_check()` is NOT called (it's in the `else` branch at line 194).
  - `check_review_workflow()` is NOT called (also in the `else` branch).
  - Social promotion (line 205–213) is also gated: `if ( ! $is_customer )`.
- Therefore: no local WP calls receive `$state->published_post_id` after this assignment
  in the customer path. The only downstream uses are:
  - `$state->complete()` — does not use `published_post_id`
  - The log line at line 227: `sprintf('Result: Post ID %d created ...', $state->published_post_id)`
    → correct: now shows connector post_id instead of 0
  - Return array `'post_id' => $state->published_post_id` — correct: callers get connector post_id

**Rating:** LOW — traced and confirmed safe

**Affected steps:** Step 3C (D4)

**Mitigation:** None required. Trace above is definitive for the current orchestrator structure.
If the orchestrator adds new customer-path steps in a future slice that read `published_post_id`
for local WP operations, this decision must be revisited.

---

## R5 — `ACB_Quota_Manager::get_usage()` SQL warning interferes with Slice 3 render checks

**Risk:** The pre-existing SQL warning in `ACB_Quota_Manager::get_usage()` (backtick-unquoted
`year_month` column) appears during `render_edit_form()`. If Slice 3 verification
uses the same render check approach as Step 2E (V-2E.5), the warning will appear again.

**Rating:** LOW (cosmetic; known; does not affect verification check outcomes)

**Affected steps:** Verification (render checks)

**Mitigation:** Treat the warning as expected noise during render checks, consistent with
how it was handled in Step 2E. The warning does NOT indicate a Slice 3 failure.
Document it in QA_REPORT.md notes if it appears.
Do NOT fix it in Slice 3 — it is a separate defect in a different subsystem.

---

## R6 — `MIN_CONNECTOR_VERSION` bump triggers `version_warning` on un-upgraded connectors

**Risk:** If D3 is approved and any connector still runs 1.0.0, the `call_status()` response
will include `version_warning`. The parent's "Check Connection" UI will show a warning.
The connector scan and publish calls are unaffected (version gating is non-blocking in
current design). But operator confusion is possible ("is this connector broken?").

**Rating:** MEDIUM if unknown connectors exist; LOW if deployment state is confirmed

**Affected steps:** Step 3D

**Mitigation:** Human approval of D3 must include explicit confirmation that all known
connectors are on 1.1.0. If there is any doubt, defer Step 3D.
`MIN_CONNECTOR_VERSION` is a single constant — rollback is a one-line revert with no
DB changes.

**Rollback:** Revert `class-acb-remote-connector.php` line 18. No data affected.

---

## Rollback Summary

| Step | What changes | Rollback action |
|---|---|---|
| 3A | `class-acb-customer-db.php` — schema SQL + DB_VERSION | Revert file; run `wp eval ACB_Customer_DB::create_tables()` to re-run dbDelta without new columns; existing data unaffected |
| 3B | `class-acb-customer-suggestions.php` — new method | Revert file; no data changed |
| 3C | `class-orchestrator.php` — publish_to_customer() | Revert file; no data changed |
| 3D | `class-acb-remote-connector.php` — version constant | Revert file; no data changed |
| 3E | `PROTOCOL.md` | Revert file; no runtime impact |

**No schema removal needed on rollback.** If Step 3A is reverted after the schema
was already upgraded (columns added by `dbDelta()`), the columns remain in the table
but are unused. This is harmless. Removing them would require `ALTER TABLE DROP COLUMN`
which is not handled by `dbDelta()` rollback and must be done manually if desired.

---

## Residual Risks (accepted)

1. `connector_post_id` is a remote WP post ID, not a local FK. It cannot be
   validated against local DB. Accepted — documented in SLICE3_SPEC.md Out of Scope.
2. If a suggestion record is deleted before the pipeline completes, the connector
   result write silently does nothing. Accepted — same behavior as existing `update_status()`.
3. `year_month` SQL bug in `ACB_Quota_Manager` remains unresolved. Accepted — separate
   defect track; out of Slice 3 scope.

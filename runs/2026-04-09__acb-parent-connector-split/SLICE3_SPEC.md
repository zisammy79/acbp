# SLICE 3 SPEC — Post-ID Traceability

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-13
**Preceded by:** Slice 2 — PASS
**Stage:** B (Planning) — no implementation yet

---

## Mission Brief

Slice 3 closes GAP-7: the connector's publish response (`post_id`, `edit_url`,
`created_at`) is returned to the parent but never persisted. After a successful
customer-mode generation, the suggestion record shows `status = generated` but
the parent has no record of which post was created on the connector site.

Without this data:
- Content refresh requires manual lookup to find the connector post.
- Analytics cannot correlate a parent suggestion to a live connector article.
- Operators have no `edit_url` in the parent UI to click through to the draft.
- The orchestrator log line shows `Post ID 0 created` for all customer-mode runs.

---

## Problem Statement — Evidence from Code

### Fact: The connector already returns `post_id`

`ACB_Connector_Publisher::create_draft()` (line 53–58 of `class-connector-publisher.php`)
returns:
```php
array(
    'post_id'     => (int) $post_id,
    'post_status' => 'draft',
    'edit_url'    => get_edit_post_link( (int) $post_id, 'raw' ),
    'created_at'  => gmdate( 'c' ),
)
```

### Fact: `call_publish()` passes this through

`ACB_Remote_Connector::call_publish()` (line 114 of `class-acb-remote-connector.php`)
returns `$payload` directly — the decoded JSON of the connector response.

### Fact: The parent partially uses the response but does not persist it

`ACB_Orchestrator::publish_to_customer()` (lines 302–316 of `class-orchestrator.php`):
```php
$publish_result = ACB_Remote_Connector::call_publish( $customer_id, $article_data );
// on success:
ACB_Quota_Manager::increment( $customer_id );
if ( $suggestion_id > 0 ) {
    ACB_Customer_Suggestions::update_status( $suggestion_id, STATUS_GENERATED );
}
$state->published_post_url = (string) ( $publish_result['edit_url'] ?? '' );
return $publish_result;
```

`$publish_result['post_id']` and `$publish_result['created_at']` are silently discarded.
`edit_url` is stored in `$state->published_post_url` (in-memory only; not written to DB).

### Fact: No DB column for connector post data exists

`acb_customer_suggestions` schema (from `class-acb-customer-db.php`, lines 72–83):
```sql
id, customer_id, scan_id, title, summary, source_payload, status, created_at, updated_at
```
No `connector_post_id`, `connector_edit_url`, or `connector_published_at` column.

### Fact: `$state->published_post_id` is 0 in customer path

The orchestrator log line (line 227) logs `$state->published_post_id`. This field
is only set by `ACB_WordPress_Publisher_Agent` (local publish path). In the customer
path, the local publisher is skipped and `$state->published_post_id` remains 0.
All customer-mode generation runs log "Post ID 0 created."

### Fact: DB upgrade mechanism is in place

`ACB_Customer_DB::DB_VERSION = '1.0'` (line 19). `maybe_upgrade_customers_db()` hooks
into `plugins_loaded` (line 274 of main plugin file). When DB_VERSION is bumped,
`dbDelta()` will add new columns to the existing table on the next page load.
This is the standard WordPress schema upgrade pattern; no data loss for existing rows.

---

## In Scope

1. **DB schema addition** — three new columns in `acb_customer_suggestions`:
   - `connector_post_id BIGINT UNSIGNED DEFAULT NULL`
   - `connector_edit_url VARCHAR(500) DEFAULT NULL`
   - `connector_published_at DATETIME DEFAULT NULL`
   - `ACB_Customer_DB::DB_VERSION` bumped from `'1.0'` to `'1.1'`

2. **`ACB_Customer_Suggestions::update_connector_result()`** — new method that writes
   the three new fields for a given suggestion ID.

3. **Orchestrator call** — after successful `call_publish()`, call `update_connector_result()`
   (gated on `$suggestion_id > 0`); set `$state->published_post_id` from connector response.

4. **`MIN_CONNECTOR_VERSION` bump** — update `ACB_Remote_Connector::MIN_CONNECTOR_VERSION`
   from `'1.0.0'` to `'1.1.0'`, conditional on D3 human approval.

5. **PROTOCOL.md update** — note Slice 3 delivery in §10; update version table.

---

## Out of Scope

- Admin UI display of `connector_post_id` / `connector_edit_url` in the customers page
  (useful follow-up, but a separate UI slice)
- Content refresh using `connector_post_id` (separate slice; requires round-trip to connector)
- Analytics agent changes (separate agent; reads suggestion data, not in this slice)
- `ACB_Quota_Manager::get_usage()` SQL fix (separate defect; pre-existing; different subsystem)
- Hard version gating in scan/publish (deferred per PROTOCOL.md §10)
- Scan payload contract hardening (lower urgency; no known failure mode in current ops)
- Review/approval lifecycle for customer posts (larger scope; separate planning required)
- Changes to the connector plugin (connector already returns correct data; no connector changes)

---

## Acceptance Criteria

1. `acb_customer_suggestions` table has columns `connector_post_id`, `connector_edit_url`,
   `connector_published_at` (verified via `DESCRIBE wp_acb_customer_suggestions`)
2. `ACB_Customer_DB::DB_VERSION` is `'1.1'`
3. `ACB_Customer_Suggestions::update_connector_result()` exists and takes
   `(int $id, int $connector_post_id, string $connector_edit_url, string $connector_published_at)`
4. After a customer-mode generation cycle completes successfully, querying the suggestion
   record shows `connector_post_id` = connector's returned `post_id` (non-null, non-zero)
5. `connector_edit_url` matches the connector's returned `edit_url`
6. `connector_published_at` matches the connector's returned `created_at`
7. `$state->published_post_id` equals the connector's `post_id` after customer publish
8. `run_generation_cycle()` return array `'post_id'` equals the connector's `post_id`
   for customer-mode runs (not 0)
9. When `$suggestion_id = 0` (un-tracked run): no DB error; `update_connector_result`
   not called; quota increment and generation proceed normally
10. `ACB_Remote_Connector::MIN_CONNECTOR_VERSION` is `'1.1.0'` (if D3 approved)
11. All modified PHP files pass `php -l`
12. `bash scripts/sf smoke` passes

---

## Definition of Done

- All 12 acceptance criteria met (or 11 if D3 deferred)
- QA_REPORT.md updated with Slice 3 verification evidence
- metrics.json updated with slice_3 status
- PROTOCOL.md §10 updated

---

## Unknowns / Decisions Required

See `SLICE3_DECISIONS.md` for full decision framework.

- D1: Three-column schema vs JSON blob vs single column
- D2: `suggestion_id = 0` handling
- D3: `MIN_CONNECTOR_VERSION` bump — conditional on connector deployment state
- D4: `$state->published_post_id` assignment in customer path

All four decisions have recommended options with rationale. Human sign-off required
before Codex executes.

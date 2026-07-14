# SLICE 3 DECISIONS — Post-ID Traceability

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-13
**Stage:** B (Planning) — decisions required before Codex executes

All options are grounded in the actual code. No theoretical recommendations.

---

## D1 — Schema approach for storing connector publish result

### Context

`ACB_Remote_Connector::call_publish()` returns:
```php
array(
    'post_id'     => (int),
    'post_status' => 'draft',
    'edit_url'    => (string),
    'created_at'  => (string ISO8601),
)
```

The `acb_customer_suggestions` table currently has no column for any of these fields.
The connector `post_id` and `edit_url` are completely lost after `publish_to_customer()` returns.

### Options

**Option A — Three discrete columns (recommended)**

Add to `$sql_suggestions` in `ACB_Customer_DB::create_tables()`:
```sql
connector_post_id     BIGINT UNSIGNED DEFAULT NULL,
connector_edit_url    VARCHAR(500)    DEFAULT NULL,
connector_published_at DATETIME       DEFAULT NULL,
```

Pros:
- Queryable individually (e.g., `WHERE connector_post_id IS NULL` to find un-traced suggestions)
- No JSON decode needed to read any value
- `dbDelta()` adds new columns cleanly; no data loss
- Aligned with how other date/URL fields are stored in the same table
- `BIGINT UNSIGNED` matches `wp_posts.ID` type on the connector WP instance

Cons:
- Three column additions vs one
- `connector_post_id` is a WP post ID from a different DB instance — it is not
  a foreign key in this DB. This is intentional (different site, different DB).
  Must be documented as a remote-site reference, not a local FK.

**Option B — JSON blob in existing `source_payload` column**

Append connector result data to `source_payload` (LONGTEXT, currently used for scan
post data from which the suggestion was derived).

Pros: No schema change.

Cons:
- `source_payload` has a different semantic (scan post data, not publish result).
- Mixing two concerns in one column.
- Requires JSON decode to check if connector result is present.
- Overwrites existing source payload data unless we merge carefully.
→ **Not recommended.** Semantically wrong.

**Option C — Separate `connector_results` JSON column**

Add a single `connector_results TEXT DEFAULT NULL` column. Store `{"post_id":N,"edit_url":"...","published_at":"..."}`.

Pros: One column, extensible.
Cons: Not individually queryable without JSON_EXTRACT (MariaDB support varies).
Weaker than Option A for filtering/indexing. Adds a decode step everywhere.
→ Not recommended over Option A.

### Recommendation
**Option A — three discrete columns.**

**Decision required from human:** Confirm Option A, or choose differently.

---

## D2 — Behavior when `suggestion_id = 0` during customer publish

### Context

`publish_to_customer(ACB_Content_State $state, int $customer_id, int $suggestion_id)` is
called from the orchestrator. `$suggestion_id` can be 0 if the generation run was
not initiated from a tracked suggestion (e.g., manual trigger with no suggestion context).

When `$suggestion_id = 0`:
- Currently: quota increment still runs; no suggestion status update attempted.
- After Slice 3: `update_connector_result()` would be called, but with ID 0.
  Calling `$wpdb->update(...WHERE id=0...)` is a no-op (no row matches) but is
  misleading and wastes a DB call.

### Options

**Option A — Gate on suggestion_id > 0 (recommended)**

```php
if ( $suggestion_id > 0 ) {
    ACB_Customer_Suggestions::update_connector_result(
        $suggestion_id,
        (int) ( $publish_result['post_id'] ?? 0 ),
        (string) ( $publish_result['edit_url'] ?? '' ),
        (string) ( $publish_result['created_at'] ?? '' ),
    );
}
```

This mirrors the existing pattern at line 311 in the orchestrator:
```php
if ( $suggestion_id > 0 ) {
    ACB_Customer_Suggestions::update_status( $suggestion_id, ... );
}
```
Gate is consistent; no wasted DB call; no silent failure.

**Option B — Always call, let DB ignore the 0-ID write**

Simpler: no guard. `$wpdb->update(...WHERE id=0...)` returns 0 rows affected but
no error. DB is not harmed.

Cons: Misleading call, minor overhead, harder to audit ("did the write succeed?").
→ Not recommended.

### Recommendation
**Option A — gate on `$suggestion_id > 0`.**

**Decision required from human:** Confirm Option A.

---

## D3 — `MIN_CONNECTOR_VERSION` bump in `ACB_Remote_Connector`

### Context

`ACB_Remote_Connector::MIN_CONNECTOR_VERSION = '1.0.0'` (line 18 in the file).

PROTOCOL.md §7 states minimum connector version for Slice 2 is `'1.1.0'`. The code
has not been updated. The discrepancy means the parent's `check_min_version()` call
(in `call_status()` response annotator) will produce NO version warning even for
connectors still on `1.0.0` (which lack the `/disconnect` endpoint and hash-based auth).

### Options

**Option A — Bump in Slice 3 (recommended)**

Update `MIN_CONNECTOR_VERSION = '1.1.0'` in `includes/customers/class-acb-remote-connector.php`.

Pre-condition: All live connector installs are confirmed on `>= 1.1.0`.
- Currently known: asi2000s.com connector was updated to 1.1.0 in Slice 2 closeout.
- If any unknown connector is on 1.0.0, the `version_warning` annotation in
  `/status` responses becomes active (non-blocking in Slice 1 design). This is
  the correct behavior — warn, don't break.

Pros: PROTOCOL.md and code are in sync. Version gating works correctly.
Cons: If an un-upgraded connector exists, the warning surfaces. This is a feature.

**Option B — Defer to a future slice**

Keep `'1.0.0'`. Note the gap in PROTOCOL.md.

Cons: PROTOCOL.md is wrong vs code. Operators may see misleading behavior.

### Recommendation
**Option A — bump to `'1.1.0'` in Slice 3, provided all known connectors are confirmed on 1.1.0.**

**Decision required from human:** Confirm Option A and confirm deployment state of all connectors.
If any connector is still on 1.0.0, choose Option B until that connector is upgraded.

---

## D4 — `$state->published_post_id` in customer path

### Context

In the non-customer path, `$state->published_post_id` is set by `ACB_WordPress_Publisher_Agent`
and used in the log line at orchestrator line 227:
```php
acb_log('info', sprintf('Result: Post ID %d created ...', $state->published_post_id, ...));
```

In the customer path (`is_customer = true`), `$state->published_post_id` is NEVER set.
The log line runs with `$state->published_post_id = 0` (default). This is incorrect.

The connector's `post_id` field maps to the WP post ID on the connector's site —
a different WP install. It should not be treated as a local WP post ID.

### Options

**Option A — Set `$state->published_post_id` to connector's `post_id` in customer path**

```php
$state->published_post_id = (int) ( $publish_result['post_id'] ?? 0 );
```

Pros: Log line becomes meaningful. Operators can see which connector post was created.
Cons: `$state->published_post_id` now refers to a remote post ID, which is conceptually
different from a local WP post ID. If any code downstream reads `$state->published_post_id`
and tries to call local WP functions on it (e.g., `get_post($state->published_post_id)`),
it will return a local post (or null) incorrectly.

Risk check: `publish_to_customer()` returns immediately after setting the state.
`run_generation_cycle()` uses `$state->published_post_id` only in the log line (line 227)
in the non-customer path — but wait: after `publish_to_customer()` returns success,
the code goes to `$state->complete('success')` and then the return array includes
`'post_id' => $state->published_post_id`. So setting it is useful for the return array.

**Option B — Add `$state->connector_post_id` as a separate field on ACB_Content_State**

Add a new field `$connector_post_id = 0` to `ACB_Content_State`. Set that instead.

Pros: No semantic collision with `published_post_id` (local WP).
Cons: Requires reading `ACB_Content_State` and adding a field. Slightly more scope.

**Option C — Don't set either; use the `update_connector_result()` DB write as the record**

The connector post_id is stored in the suggestion record. The log line is cosmetically wrong
(shows 0) but no functional issue. The return array `post_id` is 0, which is wrong for callers.

→ Not recommended. The return value of `run_generation_cycle()` is used externally.

### Recommendation
**Option A — set `$state->published_post_id` to connector's post_id** for the customer path.

The downstream risk is low: the only code path that reaches the return array after
`publish_to_customer()` succeeds is already inside `if ($is_customer)` / the customer branch.
The non-customer branch sets `published_post_id` via the WP publisher agent.
No shared path reads `published_post_id` and calls local WP functions on it.

However, the return array `'post_url'` is `$state->published_post_url`, which is
already set from `edit_url` (admin URL on connector). That's correct.

**Decision required from human:** Confirm Option A, or choose Option B if the semantic
collision is a concern for any downstream code that reads the generation cycle return array.

---

## Decision Summary

| Decision | Recommendation | Sign-off |
|---|---|---|
| D1: Schema approach | Three discrete columns in suggestions table | **APPROVED 2026-04-13** |
| D2: suggestion_id = 0 | Gate on `$suggestion_id > 0` (mirrors existing pattern) | **APPROVED 2026-04-13** |
| D3: MIN_CONNECTOR_VERSION | Bump to 1.1.0, conditional on confirmed connector deploys | **DEFERRED — see note** |
| D4: state->published_post_id | Set to connector's post_id in customer path | **APPROVED 2026-04-13** |

---

## Human Sign-off Record — 2026-04-13

### D1 — APPROVED
Three discrete columns (`connector_post_id`, `connector_edit_url`, `connector_published_at`)
in `acb_customer_suggestions`. DB_VERSION bumped to `'1.1'`.

### D2 — APPROVED
Gate `update_connector_result()` on `$suggestion_id > 0`. Consistent with existing
`update_status()` guard at orchestrator line 311.

### D3 — DEFERRED (not in Slice 3)
Conditional approval: approved only if all live connectors are confirmed on 1.1.0.

**Evidence from metrics.json:** `remote_deployment.phase_c_parent_audit = "pending"`,
`phase_d_parent_install = "pending"`. Last known remote artifact is
`dist/acb-site-connector-1.0.0.zip` (Slice 1 only). No Slice 2 connector ZIP
was built or deployed to asi2000s.com. Remote connector version is unconfirmed.

**Resolution:** Step 3D (MIN_CONNECTOR_VERSION bump) does NOT execute in Slice 3.
It becomes Step 3D in a future slice, after the 1.1.0 connector is deployed
remotely and verified via `call_status()` returning `connector_version: "1.1.0"`.

### D4 — APPROVED
Set `$state->published_post_id = $connector_post_id` in `publish_to_customer()`.
Trace confirms no local WP functions consume this field in the customer path.
Corrects the 0-valued log and return array.

# DISCOVERY — Stage A
**Run:** `runs/2026-05-19__acbp-seo-aeo-generation-engine`
**Date:** 2026-05-19
**Status:** COMPLETE — Codex implementation packet may now be written

---

## Headline Finding

**The scan → gap-analysis → suggestion pipeline is already wired.**

`ACB_Remote_Connector::call_scan()` at `class-acb-remote-connector.php:83` already calls
`ACB_Customer_Scans::generate_suggestions_from_scan()`, which calls
`ACB_Customer_Scan_Adapter::to_site_data()` and
`ACB_Content_Gap_Analyzer::analyze_external_site()` and then calls
`ACB_Customer_Suggestions::create()` for each result.

The INTAKE listed this as "unconnected." It is not. The pipeline runs end-to-end the moment
`call_scan()` is invoked.

**Slice 6 scope is therefore reduced to two deliverables:**
1. A "Run Scan" admin button that calls `call_scan()` for the selected customer.
2. A per-customer suggestion list with approve/dismiss actions.

Plus one defect that must be fixed as part of the slice:
3. `generate_suggestions_from_scan()` has no duplicate guard — re-scanning creates duplicate suggestion rows.

---

## U1 — Gap Analyzer Output Shape → Suggestions Field Mapping

`ACB_Content_Gap_Analyzer::analyze_external_site()` returns:

```php
array(
    'method'      => 'llm' | 'rule_based',
    'generated'   => string (mysql datetime),
    'suggestions' => array( ... ),  // ← consumed by generate_suggestions_from_scan()
    'site_stats'  => array( ... ),  // ← ignored by suggestion pipeline
)
```

Each element of `suggestions` (both LLM and rule-based paths produce the same shape):

| Field | Type | Source |
|---|---|---|
| `topic` | string | LLM JSON / rule-based string |
| `rationale` | string | LLM JSON / rule-based string |
| `target_category` | string | LLM JSON / `''` rule-based |
| `link_from` | array of strings | LLM JSON / `[]` rule-based |
| `link_to` | array of strings | LLM JSON / `[]` rule-based |
| `priority` | `'high'`\|`'medium'`\|`'low'` | LLM JSON / rule-based logic |
| `type` | `'gap'`\|`'question'`\|`'expansion'`\|`'cluster'` | LLM JSON / rule-based |
| `keyword_metrics` | array (optional) | Google Ads enrichment only |
| `keyword_score` | float (optional) | Google Ads enrichment only |

Mapping to `ACB_Customer_Suggestions::create()` (already implemented in `generate_suggestions_from_scan()`):

| `create()` parameter | Source | Notes |
|---|---|---|
| `customer_id` | passed from caller | ✓ |
| `scan_id` | passed from caller | ✓ |
| `title` | `suggestion['topic']` | ✓ |
| `summary` | `suggestion['rationale']` | ✓ |
| `source_payload` | full `$suggestion` array | stored as JSON in LONGTEXT — all extra fields survive |
| `status` | `STATUS_SUGGESTED` hardcoded | ✓ |

**No missing or incompatible fields. U1 is closed.**

---

## U2 — `generate_suggestions_from_scan()` Behavior

File: `includes/customers/class-acb-customer-scans.php:64`

**Not a stub.** Fully implemented. Already called from `call_scan()` at `class-acb-remote-connector.php:83`.

Full pipeline wired in `call_scan()`:
```
call_scan(customer_id)
  ├─ stores scan record → scan_id
  └─ generate_suggestions_from_scan(customer_id, payload, scan_id)
       ├─ ACB_Customer_Scan_Adapter::to_site_data(payload)
       ├─ ACB_Content_Gap_Analyzer::analyze_external_site(site_data)
       └─ ACB_Customer_Suggestions::create() × N
```

**U2 is closed.** No stub to fill. No conflict from a separate gap-analysis pass — `generate_suggestions_from_scan()` IS the gap-analysis pass.

---

## Gap Analyzer Method Dependencies

`analyze_external_site()` at `class-content-gap-analyzer.php:64`:
- Reads `acb_settings` option internally for LLM presence check.
- If `acb_settings['primary_llm']` is empty → falls back to rule-based immediately.
- LLM path: `ACB_LLM_Client` with `use_model('speed')` — uses the configured speed-tier model.
- On LLM Exception: logs `'warning'`, returns `null` → rule-based fallback fires.
- Both paths return the same array shape.
- Google Ads enrichment is a separate opt-in (`enable_keyword_intelligence` option) — not required.
- **No configuration is needed beyond `$site_data`. The method is self-contained.**

---

## Scan Admin Action Path

File: `includes/admin/class-acb-customers-page.php`

Current page flow:
- `render_page()` dispatches on `$_GET['action']`: `add`, `edit`, `provision`, or list.
- `handle_post_actions()` handles POST: `create`, `update`, `generate_token`, `rotate_key`, `revoke`, `check_connection`.
- All POST actions use `$_POST['acb_customers_action']` + nonce `acb_customers_action`.

**Correct placement for "Run Scan" button: `render_provision()` (line 281).**

Rationale:
- `check_connection` already lives there (lines 314–321) — same pattern.
- The `site_url` guard (`if ( ! empty( $customer['site_url'] ) )`) is already present for `check_connection` and applies equally to scan.
- The provision view is the natural "per-customer operations" page.

New action name: `run_scan` — consistent with `check_connection` naming.

Button condition: same as `check_connection` — only render if `! empty( $customer['site_url'] )`.

Result surface: use `add_settings_error()` same as `check_connection` — show scan count on success, error message on failure.

---

## Suggestion Duplicate Guard

**Neither `ACB_Customer_Suggestions::create()` nor `generate_suggestions_from_scan()` has a duplicate guard.**

There is no UNIQUE constraint on `(customer_id, title)` in the DB schema.

**Impact:** Running scan twice on the same customer creates duplicate suggestion rows for the same topics.

**Required fix (blocking AC6-4):** Add a soft duplicate check in `generate_suggestions_from_scan()` before each `create()` call. Skip insertion if a row already exists with the same `customer_id` AND `title` AND `status NOT IN ('dismissed', 'blocked')`.

Rationale for the exclusion: dismissed and blocked suggestions should be re-suggestablable (the operator explicitly cleared them). `suggested`, `approved`, `generated`, and `failed` rows should block re-insertion of the same title.

**Implementation:** Add a `get_by_customer_and_title()` helper to `ACB_Customer_Suggestions`, or add an inline `$wpdb->get_var()` in `generate_suggestions_from_scan()`. The inline approach is simpler and keeps the fix local.

---

## Full `acb_customer_suggestions` Table Schema

Source: `includes/customers/class-acb-customer-db.php:72–86`

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL | AUTO_INCREMENT | PRIMARY KEY |
| `customer_id` | BIGINT UNSIGNED | NOT NULL | — | FK to customers table |
| `scan_id` | BIGINT UNSIGNED | NULL | NULL | FK to scans table, nullable |
| `title` | VARCHAR(255) | NOT NULL | — | Topic / article title |
| `summary` | TEXT | NULL | NULL | Rationale / summary |
| `source_payload` | LONGTEXT | NULL | NULL | Full suggestion JSON from analyzer |
| `status` | VARCHAR(20) | NOT NULL | `'suggested'` | One of 6 status constants |
| `connector_post_id` | BIGINT UNSIGNED | NULL | NULL | WP post ID on connector site (set after publish) |
| `connector_edit_url` | VARCHAR(500) | NULL | NULL | Admin edit URL on connector site |
| `connector_published_at` | DATETIME | NULL | NULL | Timestamp when published to connector |
| `created_at` | DATETIME | NOT NULL | — | Set on insert |
| `updated_at` | DATETIME | NOT NULL | — | Updated on every status change |

No UNIQUE constraints beyond PRIMARY KEY. No index on `customer_id` in the CREATE statement (though `dbDelta` may add one depending on WP version).

---

## Blocker List for Slice 6 Implementation

| ID | Issue | Blocking AC | Resolution |
|---|---|---|---|
| B1 | No duplicate guard in `generate_suggestions_from_scan()` | AC6-4 | Add inline `$wpdb->get_var()` check in `generate_suggestions_from_scan()` before `create()` |
| B2 | No "Run Scan" admin button | AC6-1, AC6-9 | Add `run_scan` action handler in `handle_post_actions()` + button in `render_provision()` |
| B3 | No suggestion list in admin | AC6-5, AC6-6, AC6-10 | Add `render_suggestions()` helper called from `render_provision()` with approve/dismiss forms |

No DB schema changes needed. No new classes needed. No changes to gap analyzer, adapter, or scan storage classes.

---

## Non-Blockers / Notes

- `ACB_Customer_Suggestions::get_by_customer()` already exists (`class-acb-customer-suggestions.php:87`) — ready to use for the suggestion list.
- `ACB_Customer_Suggestions::update_status()` already exists (line 103) — ready to use for approve/dismiss.
- The `source_payload` LONGTEXT column stores the full suggestion JSON including `priority`, `type`, `target_category`, `link_from`, `link_to` — all available for display in the admin list.
- `ACB_Content_Gap_Analyzer::get_priority_badge()` exists (line 1048) — can be used in the suggestion list HTML.
- `render_provision()` already calls `settings_errors( 'acb_customers' )` — scan success/failure messages will surface automatically.
- U3 (source-post architecture for customer generation) remains open — not blocking Slice 6.
- U4 (gap analyzer configuration beyond site_data) — resolved: no extra config needed.

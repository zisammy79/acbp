# SLICE 3 READINESS

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-13
**Authored by:** Claude (final review)

---

## Current State

**Slice 3 is cleared to proceed.**

Slice 2 verdict is PASS. Steps 2B, 2C, and 2F are complete with evidence.

---

## Slice 2 Closeout (Completed)

Slice 2 closeout is complete and documented in:
- `runs/2026-04-09__acb-parent-connector-split/SLICE2_FINAL_VERDICT.md`
- `runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md`

---

## Recommended Slice 3 Goal (once Slice 2 is complete)

**Post-ID traceability — GAP-7**

Close the gap where `ACB_Remote_Connector::call_publish()` returns `{post_id, edit_url}`
from the connector but the parent discards this data instead of persisting it to the
suggestion record.

---

## Why This Is the Next Highest-Value Slice

1. **It is the only remaining named gap.** GAPs 1–6 are fully or substantially addressed
   across Slices 1 and 2. GAP-7 is the one open item from the original discovery.

2. **The data is already flowing — it's just being discarded.** The connector's publish
   response already includes `post_id`, `edit_url`, and `created_at`. The parent's
   `call_publish()` method returns this to its caller. The issue is that the caller
   (in the orchestrator or suggestion workflow) does not store it. Closing this gap
   requires tracing the call path and adding a DB write — no new protocol changes.

3. **Without it, published articles are untraceable on the parent side.** The parent
   has no record of which connector post corresponds to which suggestion. This breaks:
   - Content refresh (can't find the published post to refresh it)
   - Analytics (can't correlate parent suggestion to connector article metrics)
   - Operator auditing (no edit_url stored for follow-up)

4. **The fix is contained.** Unlike auth hardening (cross-cutting) or the disconnect
   flow (two-sided), post_id traceability is a single data flow: add a column or
   JSON field to the suggestion record, write the publish response into it.

---

## Files / Modules to Inspect First

Priority order for discovery:

1. **`includes/customers/class-acb-remote-connector.php`**
   — `call_publish()` return value: what does it return to its caller? Is the return
   value used or discarded by the orchestrator?

2. **`includes/class-orchestrator.php`**
   — Find the call site of `ACB_Remote_Connector::call_publish()`. What happens to
   the return value?

3. **`includes/customers/class-acb-customer-suggestions.php`**
   — What fields does the suggestion record have? Is there a `connector_post_id` or
   `connector_edit_url` column? Where is suggestion state updated after publish?

4. **`includes/customers/class-acb-customer-db.php`**
   — Check the DB schema for the suggestions table. Is a column for post_id present
   or does it need to be added?

5. **`acb-site-connector/includes/class-connector-publisher.php`**
   — Verify the publish response schema at the connector side. Confirm `post_id`,
   `post_status`, `edit_url`, `created_at` are all returned.

---

## Key Risks

| Risk | Description | Mitigation approach |
|---|---|---|
| Schema change required | If `connector_post_id` column doesn't exist in the suggestions table, a DB migration is needed | Use `dbDelta()` for the migration; version-gate the column add |
| Call path is deep | `call_publish()` may be called from multiple places (orchestrator, cron, manual trigger) | Grep all call sites before touching anything; treat as read-only discovery first |
| Overwrite on re-publish | If a suggestion is re-published, should the post_id be overwritten or preserved? | Requires a decision; default should be "overwrite" with a logged notice |
| Connector version gating (GAP-5) | `MIN_CONNECTOR_VERSION` in `ACB_Remote_Connector` should be updated to 1.1.0 after Slice 2 is fully deployed | Tie to Slice 2 closeout or Slice 3 — confirm connector 1.1.0 is live on all connectors before enabling the gate |

---

## Whether Codex Can Proceed Directly or Claude Planning Is Needed

**Claude planning is required before Codex executes Slice 3.**

Reasons:
1. The call path from `call_publish()` to the suggestion record is not yet traced.
   NOTES.md §3 (GAP-7) flags this: "Need to trace caller in orchestrator first."
2. A DB schema decision is pending (new column vs. JSON blob vs. existing field).
3. The suggestion update path may involve the review workflow (which has its own
   state machine); a plan must confirm no regression against the approval flow.

**Recommended Slice 3 intake sequence:**
1. Complete Slice 2 closeout (2B, 2C, 2F).
2. Claude Stage B: trace `call_publish()` call path; produce `SLICE3_SPEC.md`.
3. Human approval of schema decision.
4. Codex Stage C: implement the column add, the write, and the validation.

---

## Separate Follow-Up Item (not Slice 3)

**`ACB_Quota_Manager::get_usage()` SQL syntax warning** (MariaDB reserved word conflict
on column name `year_month`). This is a pre-existing bug, not introduced by Slice 2.
It causes quota usage to always return 0, meaning quota limits are never enforced.
Fix: backtick-quote `` `year_month` `` in the query. Track and fix independently.
Do not bundle into Slice 3.

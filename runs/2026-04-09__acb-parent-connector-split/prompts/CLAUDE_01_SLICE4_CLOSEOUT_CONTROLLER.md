# CLAUDE — Slice 4 closeout controller

**Run:** `runs/2026-04-09__acb-parent-connector-split`  
**Role:** Intake-style framing, approval checkpoints, and human-facing closeout — **not** broad implementation.

## Situation (do not re-derive from memory)

- Slice 4 goal: fix `connector_edit_url` / `edit_url` in connector publish response; deploy connector; complete D3 (`MIN_CONNECTOR_VERSION` / protocol alignment) per `SLICE4_SPEC.md` and `SLICE4_PLAN.md`.  
- **Verdict remains PARTIAL** per `SLICE4_FINAL_VERDICT.md`: live verification blocked when QA customer was disconnected (`Customer not paired`); DB readback did not prove non-null `connector_edit_url`.

## Your job

1. **Read first:** `SLICE4_FINAL_VERDICT.md`, `SLICE4_VERIFICATION.md` (if present), latest Slice 4 section in `NOTES.md`, and the listed `logs/slice4-live-*.txt` files referenced in the verdict.  
2. **Produce a closeout work order** for the human:
   - What must be true for Slice 4 to move from PARTIAL → PASS (acceptance criteria in `SLICE4_SPEC.md`).  
   - Whether **pairing restoration** on the parent is a prerequisite before any connector E2E.  
   - Ordered **verification ladder**: cheapest checks first (e.g. `/status`, then publish, then DB readback), with explicit log paths to capture.  
3. **Gate:** state clearly that **Slice 5 must not start** until Slice 4 PASS criteria are evidenced or scope is formally reduced in an approved artifact.  
4. **Do not** edit `AI_CONSTITUTION.md`, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`, or `.cursor/rules/00-software-factory.mdc`.  
5. **Do not** implement plugin/runtime changes in this turn unless the human explicitly approved execution; prefer updated `SLICE4_*` or `NOTES.md` entries as *proposals* for human approval.

## Explicit non-goals

- Quota / `ACB_Quota_Manager` SQL warning — out of scope; do not thread it into Slice 4 closeout.  
- Protocol version churn beyond what Slice 4 already scoped (follow existing plan/spec).

## Deliverable format

- Mission Brief (1 paragraph)  
- Blocking vs non-blocking (with evidence cites)  
- Approval checkpoint: what humans must sign off before Codex runs destructive or live commands  
- Definition of Done for Slice 4 PASS

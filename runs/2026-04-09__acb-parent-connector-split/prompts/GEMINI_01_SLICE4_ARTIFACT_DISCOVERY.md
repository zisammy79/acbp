# GEMINI — Slice 4 artifact discovery (read-only)

**Run:** `runs/2026-04-09__acb-parent-connector-split`  
**Role:** Stage A — large-context synthesis only. Stay read-only unless explicitly narrow and low risk.

## Mission

Produce a concise **artifact map** for completing Slice 4 closeout: where requirements, evidence, blockers, and next verification steps live on disk. Do not re-plan the slice; index what already exists.

## Ground truth to anchor on

1. **Spec / intent:** `runs/2026-04-09__acb-parent-connector-split/SLICE4_SPEC.md`  
2. **Planned steps:** `runs/2026-04-09__acb-parent-connector-split/SLICE4_PLAN.md`  
3. **Current verdict:** `runs/2026-04-09__acb-parent-connector-split/SLICE4_FINAL_VERDICT.md` (**PARTIAL**)  
4. **Chronology / evidence pointers:** `runs/2026-04-09__acb-parent-connector-split/NOTES.md` (Slice 4 sections)

## Required outputs

- **Table:** artifact path → what it proves / who consumes it (Claude / Codex / Cursor / human).  
- **Blocker list:** cite exact log paths under `runs/2026-04-09__acb-parent-connector-split/logs/` (e.g. live status, E2E, DB readback) and the stated failure mode (e.g. customer disconnected).  
- **Gap list:** items marked “not yet evidenced” in `SLICE4_FINAL_VERDICT.md`.  
- **No code edits.** No edits to `AI_CONSTITUTION.md`, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`, or `.cursor/rules/00-software-factory.mdc`.

## Out of scope

- Slice 5 / `SLICE5_*` execution.  
- Quota SQL warning — do not analyze or propose fixes.  
- Rewriting protocol or implementation reports unless asked in a separate approved task.

## Handoff

Write or update a short discovery artifact if the run uses one (e.g. pointer list in `mailbox/gemini/ARTIFACTS.md` or a single `PLAN_INPUT`-style note) **only** if your workflow already expects it; otherwise return the map in chat and list files a human should open first.

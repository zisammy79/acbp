# CURSOR — Slice 4 local diff review

**Run:** `runs/2026-04-09__acb-parent-connector-split`  
**Role:** Local cockpit — navigation, micro-edits **only inside human-approved scope**, diff inspection, failure tracing from logs to source.

## Mission

Support Slice 4 **locally** by confirming the repo state matches the written plan and that there are no accidental regressions in the connector publish path — without expanding scope.

## Read before touching anything

1. `runs/2026-04-09__acb-parent-connector-split/SLICE4_SPEC.md`  
2. `runs/2026-04-09__acb-parent-connector-split/SLICE4_PLAN.md` (Steps 4C–4E, 4F)  
3. `runs/2026-04-09__acb-parent-connector-split/SLICE4_FINAL_VERDICT.md`  
4. Target files **only if asked to review or patch:**  
   - `acb-site-connector/includes/class-connector-publisher.php` (`edit_url` / `admin_url` vs `get_edit_post_link`)  
   - `acb-site-connector/acb-site-connector.php` (version header / constants)  
   - `includes/customers/class-acb-remote-connector.php` (`MIN_CONNECTOR_VERSION` — only if approved)  
   - `PROTOCOL.md` — only if approved for Slice 4 doc updates

Checklist-style review (no drive-by refactors):

- [ ] `get_edit_post_link` absent from publisher where Slice 4 requires it removed.  
- [ ] `edit_url` built with `admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' )` (or equivalent approved pattern).  
- [ ] Version strings consistent with `SLICE4_SPEC.md` / `SLICE4_PLAN.md` decisions (resolve any ambiguity against **current file contents**, not chat).  
- [ ] No secrets or live tokens in diffs or logs you touch.

## Do not

- Start Slice 5 or edit `SLICE5_*` as execution work.  
- Edit `AI_CONSTITUTION.md`, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`, or `.cursor/rules/00-software-factory.mdc`.  
- Touch quota / `ACB_Quota_Manager` SQL warning.  
- Run broad autonomous refactors; keep patches minimal and plan-aligned.

## Outputs

- Short summary: file → what you verified in the diff.  
- If you find spec drift (e.g. SPEC mentions `1.1.1`, PLAN says `1.1.0`), **flag it** and point to the artifact that should be updated under human approval — do not silently “pick” a version.

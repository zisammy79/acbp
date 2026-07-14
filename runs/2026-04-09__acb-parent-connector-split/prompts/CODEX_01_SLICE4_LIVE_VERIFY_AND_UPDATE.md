# CODEX — Slice 4 live verify and update

**Run:** `runs/2026-04-09__acb-parent-connector-split`  
**Role:** Plan-driven implementation hooks, command execution, and evidence capture — **only** within an approved plan and explicit human permission for live/SSH actions.

## Preconditions (read and confirm)

1. Human approved the execution steps (backup, deploy path, pairing state).  
2. `SLICE4_FINAL_VERDICT.md` currently **PARTIAL** — verify whether **parent customer is paired** before expecting `/status` or publish to succeed.  
3. Ground artifacts: `SLICE4_PLAN.md` (Steps 4K onward), `SLICE4_SPEC.md` (acceptance criteria), `NOTES.md` (Slice 4 live re-verification).

## In-scope actions (when approved)

- **Live / SSH:** confirm WP path, plugin slug, and connector version via `wp-cli` or equivalent; backup; deploy updated connector; verify activation.  
- **API checks:** connector `/status` with valid auth; parent-driven publish E2E if pairing is valid.  
- **DB readback:** confirm `connector_edit_url` (and related fields) non-null where AC5 requires.  
- **Evidence:** append command transcripts under `runs/2026-04-09__acb-parent-connector-split/logs/` with predictable names; update `SLICE4_IMPLEMENTATION_REPORT.md` / `SLICE4_FINAL_VERDICT.md` / `metrics.json` **only** as specified in the approved plan.

## Hard stops

- **Do not start Slice 5.**  
- **Do not** change quota / `ACB_Quota_Manager` / SQL warning behavior.  
- **Do not** edit `AI_CONSTITUTION.md`, `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`, or `.cursor/rules/00-software-factory.mdc`.  
- **Do not** paste secrets, bearer tokens, or customer PII into chat or committed files; redact in logs.

## If blocked at runtime

- Customer disconnected / `Customer not paired`: document state, stop publish E2E, and hand back to human/Claude for pairing restore — do not brute-force credentials.  
- SSH or path failures: capture full stderr; do not assume `/var/www/html` without confirmation.

## Verification ladder (default order)

1. Local `php -l` on touched PHP files (if any changes in scope).  
2. Live connector version + `/status` JSON.  
3. Publish E2E (only if paired).  
4. Parent DB readback vs connector response.  
5. Leak check on artifacts you create.

## Definition of Done (for this agent turn)

Commands actually run are listed with purpose; outcomes map to `SLICE4_SPEC.md` AC lines; **PARTIAL → PASS** only when `SLICE4_FINAL_VERDICT.md` can be updated with matching evidence.

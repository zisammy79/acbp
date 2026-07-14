# DISCOVERY: Software Factory Harness Inventory

## Existing Files

- `README.md`: Present
- `AI_CONSTITUTION.md`: Present (Core mandates and operating rules)
- `CLAUDE.md`: Present (Claude-specific instructions)
- `AGENTS.md`: Present (Agent definitions)
- `GEMINI.md`: Present (Gemini-specific instructions)
- `.cursor/rules/00-software-factory.mdc`: Present
- `.claude/`: Present
  - `settings.json`: Present
  - `settings.local.json`: Present
  - `settings.local.json.example`: Present
  - `agents/`: Present (Empty)
  - `hooks/`: Present (Empty)
- `scripts/`: Present
  - `sf`: Present (Run management CLI)
  - `sf_validate_run.py`: Present
  - `sf_collect_context.sh`: Present
  - `sf_merge_status.py`: Present
- `.githooks/`: Present
  - `pre-commit`: Present
- `runs/`: Present
  - `CURRENT_RUN.txt`: Present
  - `2026-04-09__harness-bootstrap/`: Present (Pilot run)

## Missing Files (Required by Mission)

- `.claude/agents/planner-reviewer.md`
- `.claude/agents/test-runner.md`
- `.claude/agents/code-reviewer.md`
- `.claude/agents/doc-auditor.md`
- `.claude/agents/security-auditor.md`
- `.claude/hooks/pretooluse_guard.py`
- `.claude/hooks/precompact_snapshot.sh`
- `.claude/hooks/posttooluse_log.sh`
- `.claude/hooks/userprompt_context.sh`

## Analysis

The base structure for the Software Factory harness is already in place. The core policy files (`AI_CONSTITUTION.md`, `CLAUDE.md`, etc.) are present and well-defined. The run management script `sf` is functional.

The primary gaps are the specialized agent definitions in `.claude/agents/` and the operational hooks in `.claude/hooks/`. These need to be implemented or merged if they exist elsewhere.

## Risks/Conflicts

- Merging existing docs with new harness rules: Need to ensure no project-specific context is lost.
- Hook implementation: Must ensure Python and shell scripts are compatible with the environment.
- Mailbox coordination: The `sf` script handles basic mailbox creation but the agents aren't using them yet.

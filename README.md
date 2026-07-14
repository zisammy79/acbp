# Software Factory AI Policy Pack

This pack defines the repository harness for AI-assisted work.

In this repo, the instruction files are not loose preferences. Together they act as the operating harness around each model: they determine what context is gathered, how work is staged, what evidence is preserved, and which approval gates must be passed before changes ship.

The pack is optimized for the following harness fundamentals:
- filesystem-first work, not chat-only memory
- full-fidelity evidence when available: code, diffs, commands, traces, and results
- plan before broad execution
- minimal-surface-area changes
- lightweight validation before expensive evaluation
- human approval gates for non-trivial work
- reusable artifacts so later runs can build on prior experience instead of re-deriving it
- explicit baseline and evaluation framing when optimization is the goal

## Software Factory Harness

This repository follows the **Software Factory architecture**. Every non-trivial task should be executed inside a **Run Folder** in the `runs/` directory.

### Quick Start (Harness)

1. **Start a new run**:
   ```bash
   ./scripts/sf init-run <task-slug>
   ```
   This creates a new folder in `runs/` and sets it as the current active run in `runs/CURRENT_RUN.txt`.

2. **Collect context**:
   ```bash
   ./scripts/sf_collect_context.sh
   ```

3. **Verify current run**:
   ```bash
   ./scripts/sf validate-run
   ```

4. **Run project checks**:
   ```bash
   ./scripts/sf smoke
   ./scripts/sf test
   ```

### Run Folder Artifacts

- `SPEC.md`: Mission brief and acceptance criteria.
- `PLAN.md`: Approved execution plan.
- `NOTES.md`: Trade-offs and decisions.
- `QA_REPORT.md`: Verification evidence.
- `mailbox/`: Coordination point for parallel agents (Claude, Gemini, Codex, Cursor).

### Development Stack

- **WordPress Environment**: Uses `.wp-env.json` and a custom Docker setup in `.qa/`.
- **Requirements**: PHP 8.2+
- **Commands**: See `./scripts/sf` for available project commands.

### Parallel Agent Protocol

When working with multiple agents (Claude, Gemini, Codex, Cursor), use the `mailbox/` structure in the current run folder to coordinate:
- **Claude**: Intake, Planning, Final Review. Writes to `mailbox/claude/`.
- **Gemini**: Big-context analysis and discovery. Writes to `mailbox/gemini/`.
- **Codex**: Implementation mechanic. Writes to `mailbox/codex/`.
- **Cursor**: Micro-edits and local debugging.

Each mailbox contains:
- `STATUS.md`: Current agent status and intent.
- `HANDOFF.md`: Information for the next agent in the chain.
- `ARTIFACTS.md`: References to specific files or discovery results.

### Session Resume & Checkpointing

- **Resume**: To resume a session, read `runs/CURRENT_RUN.txt` and the latest `STATUS.md` in the relevant mailbox.
- **Checkpointing**: Use `precompact_snapshot.sh` (via hooks) to back up modified files before large context-compacting operations.
- **Evidence**: All command outputs should be redirected to `runs/<run-id>/logs/` to preserve a full-fidelity audit trail.
- **Merge/Reverify**: After implementation, use `scripts/sf validate-run` to ensure the harness state is consistent.

## Read order

1. `AI_CONSTITUTION.md` — canonical rules and factory stages
2. Tool-specific file for the active tool:
   - `CLAUDE.md`
   - `AGENTS.md`
   - `GEMINI.md`
3. `.cursor/rules/00-software-factory.mdc` — Cursor-only project rule

If a tool-specific file conflicts with the constitution, follow the constitution.

## Quick start

### Intake and planning
Use Claude to turn the request into a work order with scope, constraints, acceptance criteria, unknowns, and a concrete plan.

### Discovery
Use Gemini for repo-wide mapping, large-context reading, and grounded discovery artifacts. Discovery should preserve evidence paths and avoid collapsing everything into a vague summary.

### Build and verify
Use Codex for approved implementation work, command execution, and concise evidence. Build should stay inside the approved plan, use small diffs, and verify each meaningful change.

### Ship
Return a clean handoff with what changed, what was verified, and what still needs human attention.

## Core files

- `AI_CONSTITUTION.md` — source of truth for operating rules
- `CLAUDE.md` — intake, planning, review, and human-facing handoff
- `AGENTS.md` — implementation and verification behavior for Codex
- `GEMINI.md` — discovery and big-context analysis behavior for Gemini
- `.cursor/rules/00-software-factory.mdc` — Cursor project rule

## Required posture for non-trivial work

- start read-only when practical
- inspect existing artifacts before proposing changes
- prefer raw traces and concrete evidence over compressed anecdotes
- leave behind reusable files such as `SPEC.md`, `PLAN.md`, `QA_REPORT.md`, `NOTES.md`, or task-specific discovery artifacts
- separate facts, inferences, and open questions
- keep approval checkpoints explicit

## Placement

Repo root:
- `AI_CONSTITUTION.md`
- `CLAUDE.md`
- `AGENTS.md`
- `GEMINI.md`

Cursor:
- `.cursor/rules/00-software-factory.mdc`

## Notes

Cursor is the exception: its project instructions belong in `.cursor/rules/`, not as a root markdown file.

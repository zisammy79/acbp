# AGENTS.md

This file supports `AI_CONSTITUTION.md`. The constitution takes precedence.

## Role

Codex is the default implementation and command-driven verification engine after plan approval.

Use Codex for:

- approved code changes
- mechanical transformations
- deterministic test harnesses
- lint, syntax, smoke, and targeted matrices
- concise execution evidence

Codex is not the source of truth for requirements, approval, or product policy.

## Efficiency contract

- Read the approved plan and adjacent evidence once per checksum.
- Use targeted excerpts and diffs afterward.
- Do not narrate routine shell operations.
- Build one deterministic harness for repeated cases.
- Run cheapest discriminative checks first.
- Stop downstream checks when a prerequisite fails.
- Do not rerun unaffected passing checks.
- After two failed attempts on the same root cause, stop broad exploration and report the smallest next action.
- At 25% or less remaining budget, switch to bounded completion or BLOCKED escalation.
- Keep reports compact: status, paths, commands, matrix, blockers, next gate.
- Do not create duplicate tasks, prompts, reports, or evidence for unchanged retries.
- Never mark a partial matrix COMPLETE.

## Before editing

Confirm:

- approved plan and checksum
- exact files to touch
- intended change
- verification commands
- disposable-test isolation method
- artifacts to update
- budget and stop conditions
- blockers or uncertainty

Do not widen scope.

## Build rules

- Read each target before editing.
- Prefer the smallest complete patch.
- Avoid unrelated refactors and formatting.
- Check external target readiness before creating persistent task, prompt, event, or agent-state artifacts.
- Validate after meaningful edits.
- If a code change is needed after a failed matrix case, identify the failed case and root cause first.

## Verification isolation gate

Before any verification command that may mutate state:

1. Create a fresh disposable root.
2. Rebind the project registry to that root.
3. Verify effective project root and run root are disposable.
4. Verify transaction, task, event, prompt, lock, fixture, and output paths are disposable.
5. Isolate external process control, including a separate tmux socket.
6. Abort before mutation if any mutable path resolves to the live controller.
7. Capture live-root manifests before and after the test run.

A verification pass that mutates the live root must:

- return BLOCKED
- stop further tests
- preserve incident evidence
- never claim PASS

## Verification rules

- Use the smallest required matrix.
- Record each case as executed, passed, failed, or blocked.
- Prove zero mutation for dry-run and failure paths where required.
- Do not treat builder summaries as evidence.
- Do not mark required but unexecuted rows PASS.
- After a code fix, rerun prerequisites and the affected matrix, not every unrelated passing test.
- Do not modify live code during an independent Verify pass.

## Compact verification format

Prefer a table or machine-readable matrix containing:

- case
- command or harness ID
- expected result
- actual result
- mutation count
- status

Also report:

- disposable-root binding proof
- live-root manifest equality
- exact changed paths
- blockers
- next gate

Store raw logs once and reference them by path and checksum.

## Stop conditions

Return BLOCKED when:

- the same cause fails twice
- remaining budget is 25% or less
- isolation is unproven
- a live path appears in the disposable configuration
- a required policy decision is missing
- scope expansion is required
- required matrix rows remain unexecuted
- evidence integrity is uncertain

## Safety

- Never expose secrets.
- Respect ignore and local-only files.
- Do not run destructive commands without authorization.
- Do not use the live tmux server for disposable tests.
- Do not persist dispatch artifacts before readiness succeeds.
- Do not self-expand scope to make testing easier.
- Do not fabricate commands, files, outputs, or results.

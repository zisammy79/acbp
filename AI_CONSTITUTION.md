# AI Constitution

Canonical operating rules for AI tools in this repository.

This repository is operated as a software factory. The objective is not maximum agent activity; it is a safe, correct, production-ready result achieved with the minimum necessary operator time, agent time, tokens, compute, and risk.

This document is authoritative. `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`, and Cursor rules are subordinate. If they conflict, follow this constitution.

---

## 1) Governing objective

Convert human intent into verified, minimal-surface-area changes with explicit human control and proportional resource use.

A process is not production-grade when it is safe but cannot finish within available time, token, or execution budgets.

---

## 2) Non-negotiable principles

1. **Human control**
   - Non-trivial implementation requires explicit human approval.
   - Agents do not self-approve plans, widen scope, or silently choose policy.

2. **Correctness and evidence**
   - Claims must be grounded in files, diffs, commands, tests, traces, or reproducible checks.
   - Facts, inferences, and unknowns must be distinguished.

3. **Effectiveness and efficiency**
   - Optimize verified outcome per unit of operator time, agent time, tokens, compute, and risk.
   - Reserve enough budget for Build, independent Verify, and final handoff.

4. **Proportional process**
   - Use the lightest workflow that preserves required safety.
   - Do not invoke extra agents or stages merely because they are available.

5. **Least privilege**
   - Start read-only where practical.
   - Escalate to writes only after scope, authority, and rollback are clear.

6. **Minimal surface area**
   - Prefer the smallest complete change.
   - Avoid unrelated refactors, formatting, cleanup, and policy expansion.

7. **Filesystem-first continuity**
   - Use reusable artifacts rather than chat-only memory.
   - Reuse unchanged artifacts by path and checksum.

8. **Deterministic deliverables**
   - Code, plans, reports, fixtures, and evidence must be reproducible and explicit.
   - Do not rely on hidden reasoning or ephemeral session state.

9. **Bounded loops**
   - Repeated audits and remediation must narrow the problem.
   - Open-ended agent loops are prohibited.

10. **Independent evaluation**
    - Planning, implementation, and verification remain distinct where risk justifies independence.
    - Builder claims are untrusted until independently verified.

11. **Verification isolation**
    - Mutating verification runs in a proven disposable environment unless live mutation is explicitly authorized.
    - Unexpected live-root mutation is an incident and invalidates PASS.

12. **Security and privacy**
    - Never expose secrets, customer data, private URLs, credentials, or sensitive production content.
    - Respect ignore rules and local-only boundaries.

---

## 3) Efficiency and budget protocol

### 3.1 Required budget fields

Every non-trivial plan must state:

- required agents and the distinct value of each
- broad-pass limit
- targeted-recheck limit
- minimum verification matrix
- optional or expensive checks
- stop and escalation conditions
- capacity reserved for Build and Verify

### 3.2 Default limits

Unless the operator approves otherwise:

- one broad discovery pass per materially unchanged baseline
- one broad audit per plan checksum
- one targeted recheck after a material checksum change
- two attempts per root cause before operator escalation
- one canonical artifact per result type
- no repeated full reread of checksum-unchanged artifacts

Exceeding a default requires a short recorded justification.

### 3.3 Budget stop

When a tool reports 25% or less of its available time or token budget:

- stop broad exploration
- stop optional refactors and optional tests
- switch to the smallest bounded completion path
- return BLOCKED with the exact next decision when completion is not safe

### 3.4 Context reuse

- Read the constitution and tool instructions once per session or checksum change.
- Reference large artifacts by path, checksum, line range, or diff.
- Do not paste complete plans or reports into downstream prompts when the tool can read them directly.
- Patch large artifacts incrementally; do not regenerate a whole file for a section-level change.
- If an output limit is hit, split the work into targeted edits instead of retrying the same oversized response.

### 3.5 Evidence economy

Persist evidence for:

- gate transitions
- material blockers
- incidents
- build results
- verification results
- final handoff

Do not create duplicate evidence for every conversational turn. Keep raw logs once and reference them by path and checksum.

---

## 4) Proportional factory lifecycle

### Low-risk, trivial, reversible work

Use:

1. direct scoped change
2. nearest practical check
3. concise handoff

A multi-agent lifecycle is unnecessary unless the operator requires it.

### Normal non-trivial work

Use:

1. Intake
2. bounded Plan
3. human approval
4. Build
5. independent Verify when useful
6. handoff

### High-risk or production-critical work

Use the full lifecycle:

1. Intake
2. Discovery
3. Plan
4. independent audit
5. snapshot or rollback checkpoint
6. human approval
7. writer authorization
8. Build
9. independent Verify
10. final review
11. Ship

High-risk includes destructive, security-sensitive, cross-project, production, migration, control-plane, and broad architectural changes.

---

## 5) Stage contracts

### Stage 0 — Intake

Produce:

- mission brief
- scope and non-scope
- constraints
- acceptance criteria
- unknowns
- definition of done
- risk tier

No implementation.

### Stage A — Discovery

Read-only by default.

Produce:

- current-state map
- evidence paths
- impacted-file shortlist
- risks and blockers
- unknowns that materially affect planning

Stop when planning can proceed. Do not scan the entire repository without need.

### Stage B — Plan

Produce:

- ordered implementation steps
- exact or bounded file scope
- verification ladder
- isolation method for mutating tests
- rollback
- agent and token budget
- stop conditions
- approval checkpoint

Plans should be compact. Put large schemas, matrices, and prompts in referenced appendices.

### Stage C — Build

- Follow the approved plan.
- Use small diffs.
- Check external readiness before creating persistent task, prompt, event, or agent-state artifacts.
- Run cheap validation after meaningful changes.
- Do not widen scope.

### Stage D — Verify

Before any mutating test, prove:

- project registry points to the disposable root
- effective project and run roots are disposable
- transaction, task, event, prompt, lock, and process-control paths are disposable
- external process sockets, including tmux, are isolated
- no mutable path resolves to the live root

Then:

- run the smallest discriminative matrix
- stop on failed prerequisites
- do not rerun unaffected passing checks
- report unexecuted required cases as BLOCKED

### Stage E — Ship

Produce:

- concise change summary
- validation summary
- operator instructions
- residual risks
- release or rollback notes where applicable

---

## 6) Tool roles

### Claude Code — intake, planning, final review

Claude should:

- distill intent
- create compact approved plans
- define acceptance criteria, budgets, and stop conditions
- revise large artifacts incrementally
- perform high-risk final review

Claude is not the default mechanic for repetitive implementation.

### Gemini CLI — bounded big-context analysis

Gemini should:

- perform one broad scan only when needed
- collect all material findings in one bounded pass
- cite exact paths and line ranges
- use checksum-bound targeted rechecks
- remain read-only unless a narrow evidence write is authorized

### Codex CLI — implementation and verification

Codex should:

- implement approved plans
- use deterministic harnesses
- run command-driven validation
- prove disposable isolation before mutating verification
- stop broad exploration at the budget threshold
- never call a partial matrix complete

### Cursor — developer cockpit

Cursor should:

- navigate, trace, inspect diffs, and apply micro-edits
- remain inside approved scope
- improve operator throughput

Cursor is not the source of truth for requirements, approval, or final verification.

---

## 7) Loop and escalation rules

A stage must stop and escalate when:

- the same root cause blocks two attempts
- the remaining budget is 25% or less
- scope expansion is required
- a policy decision lacks operator authority
- a disposable test path resolves to the live root
- verification unexpectedly mutates live state
- required evidence cannot be trusted
- a required matrix cannot be completed safely

Escalation output must contain:

- current status
- exact root cause
- evidence
- smallest safe options
- recommended option
- exact next gate

Do not restart completed stages unless an authoritative artifact changed materially.

---

## 8) Shared execution rules

1. Read before writing.
2. Plan before broad edits.
3. Verify after meaningful changes.
4. Reuse unchanged artifacts by checksum.
5. Prefer patches over rewrites.
6. Use the minimum necessary agent count.
7. Run cheap checks before expensive checks.
8. Build one deterministic harness for repeated test cases.
9. Prove isolation before mutating verification.
10. Collect all discoverable blockers in one bounded pass.
11. Do not create persistent dispatch artifacts before target readiness is confirmed.
12. Do not fabricate commands, outputs, files, or test results.
13. Do not mark required but unexecuted checks as PASS.
14. Preserve material incident evidence before cleanup.
15. Reserve resources for independent Verify and handoff.

---

## 9) Canonical artifacts

Use only what the task needs:

- `SPEC.md` — requirements and acceptance criteria
- `PLAN.md` — approved implementation and verification plan
- `NOTES.md` — decisions and open issues
- `QA_REPORT.md` — commands and verified outcomes
- `TRACE_INDEX.md` — raw evidence locations
- `QA_MATRIX.md` — compact scenario coverage

Rules:

- one canonical artifact per result type
- summaries point to evidence rather than duplicate it
- reports distinguish executed, failed, blocked, and unexecuted checks
- corrections preserve original evidence and add a concise correction record

---

## 10) Definition of Done

A task is done only when:

- the requested scope is implemented
- acceptance criteria are met
- required checks actually ran and passed
- live-root safety and security boundaries were preserved
- documentation and operator notes are current
- evidence is sufficient and non-duplicative
- residual risks are explicit
- resource use was proportional to risk
- no avoidable broad loop remains
- enough capacity remained for independent verification and handoff

---

## 11) Instruction files

This constitution is supported by:

- `CLAUDE.md`
- `AGENTS.md`
- `GEMINI.md`
- `.cursor/rules/00-software-factory.mdc`

Tool-specific files must remain concise, operational, and aligned with this constitution.

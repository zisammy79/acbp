# AI_CONSTITUTION.md
Canonical operating rules for all AI tools in this repository (Claude Code, Codex CLI, Gemini CLI, IDE copilots such as Cursor).

This repo treats AI tools as a **software factory**: the output must be a turnkey, production-ready change set (code + tests + docs) with human approvals at defined gates.

---

## 0) Stage 0 — Intake (the mandatory start of every cycle)

**Purpose:** convert the human’s mission into a crisp, verifiable work order.

**Default tool for Intake:** **Claude Code in Plan Mode** because Plan Mode is designed to ask clarifying questions before proposing a plan.  
(Official docs: Plan Mode uses AskUserQuestion / clarifying questions before planning.)  

**Intake outputs (must exist before implementation starts):**
- **Mission Brief** (1–3 sentences)
- **In-scope / Out-of-scope**
- **Constraints** (security, compatibility, time, budget, performance)
- **Acceptance Criteria** (testable)
- **Unknowns / Questions** (explicit list)
- **Definition of Done** (repo-specific checks)

**Intake decision rule (tool choice):**
- **Claude (default):** interactive mission distillation + plan drafting.
- **Gemini (only if needed):** when input context is huge (long docs/logs/repo-wide mapping) ? summarize + file map ? hand to Claude.
- **Codex (rare at intake):** only for trivial mechanical tasks with zero ambiguity.

---

## 1) Non-negotiable principles

1. **Human-in-the-loop control**
   - Never run unattended loops.
   - Propose a plan first; execute only after explicit approval for non-trivial changes.

2. **Correctness and verifiability > speed**
   - Prefer actions that can be validated (tests, static checks, reproducible steps).
   - If uncertain: write a test first, then implement.

3. **Least privilege and safe execution**
   - Default to “read-only” exploration.
   - When executing commands or editing files, do it incrementally and explain impact.

4. **Token efficiency**
   - Minimize context: read the *smallest* set of files needed.
   - Prefer diffs, targeted excerpts, and check outputs (e.g., test results) over re-sending large files.

5. **Deterministic deliverables**
   - Every non-trivial change should leave behind:
     - Updated/added tests (when applicable)
     - Updated docs / README / inline comments (as needed)
     - Clear “how to run” instructions

---

## 2) Definition of Done (DoD)

A task is “done” only when:

- The change is implemented with minimal surface area.
- The project builds/boots (or equivalent sanity check) successfully.
- Relevant checks pass (lint, unit/integration tests, or at minimum PHP syntax checks).
- The change is documented (what changed, why, and how to validate).
- No secrets or sensitive data were introduced into prompts, logs, or committed files.

---

## 3) Factory workflow (standard pipeline)

### Stage 0 — Intake (mandatory)
Outputs:
- Mission Brief + Acceptance Criteria
- Clarifying questions + resolved answers
- DoD checklist
- “Go/No-go” readiness to plan

### Stage A — Discovery (read-only)
Outputs:
- Problem statement (1–3 sentences)
- Constraints (security, WP compatibility, performance)
- Impacted files/modules shortlist

### Stage B — Plan (human approval gate)
Outputs:
- Step-by-step plan with verification steps
- Risk list + rollback notes
- Estimated file touch list

Approval Gate:
- Human approves plan (or edits it) before execution.

### Stage C — Build (implementation in small increments)
Outputs:
- Small, reviewable diffs
- Each increment includes a local verification step

### Stage D — Verify (evidence)
Outputs:
- Command outputs (tests/lint/smoke checks)
- Any new test cases

### Stage E — Ship (turnkey)
Outputs:
- Final changelog/notes
- Optional: release artifact steps (zip, version bump)

---

## 4) Role allocation (tool specialization)

Use the tools together, but with clear responsibilities.

### Claude Code — “Intake + Planner + Reviewer”
Best for:
- Stage 0 Intake (requirements distillation)
- Plan-first workflows (explore ? plan ? implement ? verify)
- Multi-step refactors with tight human control
- High-risk logic review

### Gemini CLI — “Big-context analyst / researcher”
Best for:
- Repo-wide understanding, large-file summarization, long-context reasoning
- Docs lookup, comparison tables, migration plans
- Producing SPEC/ADR docs from broad context
- Intake support when the human input is huge

Avoid:
- Making wide code edits without a tight plan + human approval.

### Codex CLI — “Mechanic / transformation engine”
Best for:
- Mechanical or repetitive edits (renames, refactors, lint fixes)
- Implementing well-scoped tasks from an approved plan
- Running commands with explicit approvals and producing clean diffs

Avoid:
- Broad refactors without verification or without an approved plan.

### Cursor (or similar IDE copilots) — “Developer cockpit”
Best for:
- Fast navigation, inline edits, refactor UX, search, and interactive review
- Reducing token spend for trivial edits

Avoid:
- Treating suggestions as authoritative; always verify.

---

## 5) Handoff artifacts (shared language between tools)

Prefer file-based handoffs so the three tools stay aligned:

- `SPEC.md` (optional): requirements + non-goals + acceptance criteria
- `docs/project/PLAN.md` (optional): approved implementation plan + validation commands
- `NOTES.md` (optional): decisions, tradeoffs, risks, follow-ups

Tools should reference these files rather than re-deriving context each time.

---

## 6) Security and prompt hygiene

- Never paste secrets (API keys, tokens, private URLs, customer data).
- Respect ignore rules (`.gitignore`, `.geminiignore`, project-specific exclusions).
- If a task needs sensitive values, require the human to provide them via local env/config (never in chat logs).

# AGENTS.md
Project and workflow instructions for **Codex CLI** in this repository.

Codex reads `AGENTS.md` files before doing work. These instructions keep Codex safe, token-efficient, and aligned with the repo architecture. Also follow **AI_CONSTITUTION.md**.

---

## 0) Safety and approvals (strict)

- Do not use “YOLO” / bypass flags.
- Prefer a conservative approval policy (ask before executing non-trivial commands).
- Before running any command that modifies the environment (package install, migration, deletes, network calls), ask for approval.

When proposing shell commands, present them as a short numbered list and label each as read-only vs write action.

---

## 1) How to work in this repo

### Default execution pattern
1) Read-only exploration: identify impacted modules and entry points.
2) Propose a plan (with validation steps).
3) Implement in small diffs.
4) Run validation commands and report results.

### Token efficiency rules
- Prefer targeted file reads over broad scans.
- Prefer `git diff` / `git status` outputs over reprinting full files.
- If you need broad context, produce a short file map first.

---

## 2) Repository context (Autonomous Content Bot)

Autonomous Content Bot is a WordPress plugin that automates content generation using an agent-based pipeline.

### Key entry points
- `autonomous-content-bot.php` (main)
- `autonomous-content-bot-debug.php` (verbose debug)
- `autonomous-content-bot-minimal.php` (safe activation test)

### Core architecture
- Agents: `includes/agents/` (extend `ACB_Base_Agent`)
- Orchestration: `includes/class-orchestrator.php`
- Shared state: `includes/class-content-state.php`
- Providers: `includes/llm-providers/` via `ACB_LLM_Provider`
- AEO modules: `includes/aeo/`
- Admin UI: `includes/admin/`

### Build / verification commands
```bash
php -l includes/**/*.php
php -d memory_limit=512M autonomous-content-bot.php
php autonomous-content-bot-debug.php
php autonomous-content-bot-minimal.php
```

---

## 3) Change discipline

- Avoid broad refactors unless explicitly requested.
- No new production dependencies without explicit approval.
- For new features: add settings keys in the correct options store and ensure defaults are backward compatible.
- For new agents:
  1) Add `includes/agents/class-{name}-agent.php` extending `ACB_Base_Agent`
  2) Register in `ACB_Orchestrator::initialize_agents()`
  3) Add to pipeline config UI (`includes/aeo/class-pipeline-config.php`) if needed

---

## 4) What Codex should be used for here (role allocation)

Use Codex when the task is:
- Mechanical edits (renames, moving files, docblock standardization)
- Narrowly-scoped implementation from an approved plan
- Test harness additions and quick regression fixes
- Cleanup work (lint/format consistency) with validation

Escalate to Gemini/Claude when:
- Requirements are unclear
- Architecture or product decisions are needed
- The change touches many modules and needs a careful staged plan

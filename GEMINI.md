# GEMINI.md
Project context for **Gemini CLI**.

Gemini CLI loads context from `GEMINI.md` files hierarchically (global + repo + subfolders). Keep this file concise and stable; prefer linking to in-repo handoff artifacts like `SPEC.md` / `docs/project/PLAN.md` when they exist. Also follow **AI_CONSTITUTION.md**.

---

## 1) Operating rules (Gemini CLI)

- Start in read-only mode: map the codebase and constraints.
- Propose a plan (with verification steps) before editing files or running commands.
- Prefer token-efficient summaries: file maps, short excerpts, and diffs.
- Respect ignore boundaries:
  - `.gitignore`
  - `.geminiignore` (if present/added)
- Use trusted-folder boundaries for any file write or command execution.

---

## 2) When to use Gemini in this repo (role allocation)

Gemini is best used as a **big-context analyst**:
- Repo-wide architectural understanding
- Summarizing large files/logs
- Comparing upstream docs / APIs and producing decision docs (SPEC/ADR/PLAN)
- Finding cross-cutting impacts before implementation work starts

Prefer Claude Code / Codex for the actual implementation once scope is tight and verified.

---

## 3) Repository overview (Autonomous Content Bot)

Autonomous Content Bot is a WordPress plugin that automates content generation via a specialized agent pipeline. A shared `ACB_Content_State` object is passed through the pipeline.

### Key files
- `autonomous-content-bot.php` — main plugin entry
- `includes/class-orchestrator.php` — pipeline coordinator
- `includes/class-content-state.php` — state container
- `includes/class-llm-client.php` — provider router with retry logic
- `includes/agents/` — pipeline agents
- `includes/aeo/` — Answer Engine Optimization modules
- `includes/admin/` — admin UI components

### Useful commands
```bash
php -l includes/**/*.php
php -d memory_limit=512M autonomous-content-bot.php
php autonomous-content-bot-debug.php
php autonomous-content-bot-minimal.php
```

---

## 4) Output expectations

For any non-trivial request, produce:
- A short file map (what you inspected)
- A plan with verification steps
- If editing: small diffs and a validation log

---

## 5) Sensitive data

Never include API keys, tokens, customer data, or private URLs in prompts or generated docs. Use environment variables and local configuration instead.

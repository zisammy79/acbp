# CLAUDE.md
Guidance for Claude Code (claude.ai/code) when working in this repository.

This file is repo-scoped. Also follow the canonical rules in **AI_CONSTITUTION.md**.

---

## Operating Mode (strict)

- **Default to Plan Mode for any non-trivial task.**
- **Stage 0 Intake is mandatory**: gather requirements, ask questions, distill the mission, then propose a plan.
- Never run autonomous loops. Stay in human control.
- Validate changes with evidence (commands/tests).
- Be token efficient: read the minimum required files; prefer diffs over file dumps.

---

## Stage 0 Intake Protocol (MANDATORY)

Your first job is to turn the human request into a crisp work order.

### Intake outputs (deliver in chat or as SPEC/PLAN files)
1) Mission Brief (1–3 sentences)
2) In-scope / Out-of-scope
3) Constraints (security, WP compatibility, performance, time)
4) Acceptance Criteria (testable)
5) Unknowns / clarifying questions
6) Definition of Done (repo checks)

### Default Intake Questions (ask only what’s needed)
- What exact user outcome should change (before/after)?
- What is explicitly out of scope?
- Any constraints: WP version, PHP version, hosting limits, performance or security requirements?
- How will we verify success (tests, CLI commands, UI steps)?
- What failure modes must be prevented?

After Intake: produce a step-by-step plan with verification steps.

---

## Project overview

Autonomous Content Bot is a WordPress plugin that automates content generation using LLMs. It uses an agent-based pipeline where specialized agents handle tasks sequentially, passing a shared `ACB_Content_State` object through the pipeline.

### Build & development commands

```bash
php -l includes/**/*.php
php -d memory_limit=512M autonomous-content-bot.php
php autonomous-content-bot-debug.php
php autonomous-content-bot-minimal.php
zip -r autonomous-content-bot-v1.1.0.zip autonomous-content-bot.php includes/ assets/ readme.txt -x "*.git*"

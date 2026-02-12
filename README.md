# Autonomous Content Bot (ACB) — WordPress Plugin

Autonomous Content Bot (ACB) is a WordPress plugin that automates the content lifecycle using LLMs. It generates **Gutenberg block–based** articles from selected topics, optionally produces images, enriches posts with internal links and table-of-contents, and can publish drafts or scheduled posts through a configurable, **agent-based pipeline**.

---

## Key Capabilities

- **Agent-based content pipeline** with a shared state object (`ACB_Content_State`) passed through sequential stages.
- **Multi-provider LLM support** (selected via plugin settings):
  - OpenAI: GPT-4o (power), GPT-4o Mini (speed)
  - Anthropic: Claude Opus 4 (power), Claude 3.5 Haiku (speed)
  - Google: Gemini 2.5 Pro (power), Gemini 2.0 Flash (speed)
- **Gutenberg-native output** (block HTML), designed to work cleanly with WP editor workflows.
- Optional modules (settings-driven), including:
  - Analytics-driven topic iteration
  - Content briefs and competitor/SERP strategy steps
  - Fact checking
  - Quality gate + review workflow
  - Answer Engine Optimization (AEO) modules (schema, llms.txt, publishing guards, etc.)
- Operational logging to file for debugging and traceability.

---

## Architecture Overview

ACB is structured as a “pipeline orchestrator” plus specialized agents.

### Core Design Patterns

1. **Agent Pattern**  
   Agents live in `includes/agents/` and implement a consistent interface via `ACB_Base_Agent`:
   - `execute(ACB_Content_State): ACB_Content_State`

2. **Strategy Pattern (LLM Providers)**  
   LLM providers implement `ACB_LLM_Provider` in `includes/llm-providers/`.

3. **Factory Pattern**  
   `ACB_LLM_Client` routes requests to the active provider and handles retry logic (including exponential backoff).

4. **State Container**  
   `ACB_Content_State` carries pipeline data across all stages (~40 properties).

### High-Level Pipeline

Content Analysis ? Topic Selection ? SEO Analysis ? Article Generation ?  
Image Prompt ? Image Generation ? Internal Linking ? TOC ? WordPress Publishing ? Social Promotion

> Optional phases are toggled via plugin settings (e.g., analytics, brief, competitor analysis, fact-checking, quality gate, review workflow).

---

## Directory Structure (Quick Map)

- `autonomous-content-bot.php` — plugin entry point, hooks, menus
- `includes/`
  - `class-orchestrator.php` — pipeline coordinator
  - `class-content-state.php` — pipeline state container
  - `class-llm-client.php` — provider factory + retries/backoff
  - `class-base-agent.php` — base agent contract
  - `agents/` — pipeline agents (article generation, image generation, publisher, etc.)
  - `llm-providers/` — provider adapters (OpenAI/Anthropic/Google)
  - `aeo/` — AEO modules (schema, llms.txt, quality gate, review workflow, etc.)
  - `admin/` — admin UI components (cockpit, wizard, planner)
- `assets/`
  - `css/`, `js/` — admin and frontend assets

---

## Requirements

- WordPress (self-hosted)
- PHP version compatible with your WordPress installation
- At least one supported LLM provider API key
- Ability for WordPress to write logs to:
  - `wp-content/acb-logs/`

> Exact minimum WP/PHP versions depend on your deployment baseline. Keep them aligned with your hosting and WordPress version policy.

---

## Installation

### Option A — Install as a plugin folder
1. Copy this repository into `wp-content/plugins/autonomous-content-bot/`
2. Ensure the plugin folder is readable by the web server
3. In WordPress Admin ? **Plugins**, activate **Autonomous Content Bot**

### Option B — Install from a ZIP release
1. Build a ZIP (see “Development Commands” below)
2. WordPress Admin ? **Plugins** ? **Add New** ? **Upload Plugin**
3. Upload and activate

---

## Configuration

In WordPress Admin, open ACB settings (menu name may vary depending on your admin integration).

Typical configuration:
- Select LLM provider (OpenAI / Anthropic / Google)
- Add API keys
- Choose “power” vs “speed” model tier (where supported)
- Enable/disable optional pipeline phases (AEO modules, analytics, review workflow, etc.)

### Settings Storage
- Main settings: WordPress option `acb_settings`
- AEO settings: WordPress option `acb_aeo_settings`

---

## Usage

1. Open the ACB dashboard (Admin UI cockpit).
2. Configure provider + keys.
3. Run a generation job:
   - Choose a topic or allow topic selection logic (depending on enabled modules).
4. Verify output:
   - Draft post created in WordPress
   - Gutenberg blocks render correctly
   - Images attached and featured image set (if enabled)
5. Review and publish according to your editorial workflow.

---

---

## Documentation Index

- `FINAL_REVIEW.md` - Phase 12 review summary
- `QA_REPORT.md` - QA evidence (includes Phase 12 Functional QA)
- `PLAN.md` - Phase 12 implementation plan
- `PATCH_PLAN.md` - Release patch plan + rollback notes
- `USER_JOURNEY.md` - Journey flows and CTAs
- `KEYWORDS.md` - Keyword intelligence notes
- `DISCOVERY_ACTION_MAP_v2.md` - UI action map (canonical)
- `COPY_AUDIT_v2.md` - Copy audit (canonical)
- `RISK_LIST_v2.md` - Risk list (canonical)
- `RISK_MITIGATION_PLAN.md` - Mitigations and follow-ups

Archived legacy docs live in `docs/archive/`.

---

## How To Release

See `PATCH_PLAN.md` for the release checklist and rollback notes, and `QA_REPORT.md` for the latest functional QA evidence.


## Output Format (Gutenberg Blocks)

ACB generates content as Gutenberg block HTML. Example:

```html
<!-- wp:heading {"level":2} -->
<h2>Section Title</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Content here...</p>
<!-- /wp:paragraph -->

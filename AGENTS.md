# Repository Guidelines

## Project Structure & Module Organization
- Root hosts the WordPress-facing entry points plus diagnostic helpers: `autonomous-content-bot.php`, `autonomous-content-bot-debug.php`, `autonomous-content-bot-minimal.php`, `publish_content.php`, `acb-error-detector.php`, and `check-requirements.php`. Any new entry-point script must follow the established bootstrapping order (constant definitions, `includes/` loader, orchestrator instantiation) and respect the debug/minimal helpers so troubleshooting remains predictable.
- Release bundles mirror the root layout. The ZIP artifacts we ship today are `autonomous-content-bot-install.zip` and `autonomous-content-bot-v10-fixed.zip`; regenerate them from the same directory structure and keep `PACKAGE_README.md`, `INSTALLATION_GUIDE.md`, `FEATURE_STATUS_REPORT.md`, and `FIXES_APPLIED.md` synchronized with any functional changes that land in those builds.
- `includes/` contains the reusable engine:
  - `class-*.php` files house shared helpers (`ACB_Orchestrator`, `ACB_LLM_Client`, `ACB_Content_State`, `ACB_Content_Planner`, schema/orchestrator utilities, etc.).
  - `includes/agents/` now implements the full pipeline (analytics, content analysis, topic selection, SEO, briefing, competitor/serp strategists, article generation, image prompt/image generator, internal linking, publisher, analytics refresh, social promotion, fact checking, etc.). Register every new agent in `ACB_Orchestrator::initialize_agents()` and expose an on/off toggle in `includes/aeo/class-pipeline-config.php` so the pipeline configuration UI and logs stay accurate.
  - `includes/aeo/` groups Answer Engine Optimization tooling (dashboard, schema, llms.txt/humans.txt generators, value gate, readability/originality checks, review workflow, pipeline config, multilingual helpers, content refresh manager, FAQ/truth pack/sources helpers). If you touch any AEO feature, double-check the API surface there, keep migration metadata consistent, and note pipeline dependencies in the documentation.
  - Provider adapters live under `includes/llm-providers/` and `includes/social-providers/`. Follow the existing naming pattern (`class-{provider}-client.php`), expose the agreed interface (`interface-llm-provider.php`, `interface-social-provider.php`), and keep retries/backoff logic centralized in `ACB_LLM_Client`.
  - Admin helpers (e.g., `includes/admin/class-content-planner-page.php`) wire the UI for scheduler/settings/analytics pages and should be touched only when adding new menu screens or metaboxes.
- `assets/` remains split by surface: `assets/css/` for `admin.css`, `aeo-admin.css`, `frontend.css` and `assets/js/` for `admin.js`, `aeo-admin.js`. Enqueue assets only in the contexts they target and avoid global loading on every admin page.
- Supporting docs such as `claude_prompt.md`, `GEMINI.md`, `FEATURE_STATUS_REPORT.md`, and `TROUBLESHOOTING.md` describe prompt recipes, Gemini integration tips, feature coverage, and common error resolutions. Update them whenever you adjust the related agents, prompts, or provider clients.

## Build, Test, and Development Commands
- `php -l includes/**/*.php` – syntax sanity check from the repo root before committing.
- `php -d memory_limit=512M autonomous-content-bot.php` – loads/configures the plugin to verify the full bootstrap path (same as the installer would).
- Run `php autonomous-content-bot-debug.php` or activate the debug plugin when new dependencies are introduced to ensure every file is loadable and logged cleanly; use `autonomous-content-bot-minimal.php` if you need a safe activation test with no agents.
- Before zipping a release, confirm the packaged entry points, `includes/`, and `assets/` match the non-zipped directory tree so `autonomous-content-bot-install.zip` and `autonomous-content-bot-v10-fixed.zip` stay consistent.

## Coding Style & Naming Conventions
- Stick to WordPress PHP coding standards: 4-space indent, `snake_case` functions, `StudlyCaps` classes, and explicit visibility on class properties/methods.
- Prefix helpers with `acb_`/`ACB_` to avoid collisions (matching existing helpers like `ACB_AEO_Module`).
- Keep methods short, add docblocks to public APIs, and keep business logic out of templates. Use the existing base agent (`ACB_Base_Agent`) to share helpers and ensure new agents implement the expected hooks (`run()`, API interactions, state updates).
- Sanitize inputs/escape outputs and wrap all user-facing strings in localization functions (`__()`, `_e()`), especially in admin notices and meta boxes.
- When wiring new admin screens or AJAX actions, scope JS/CSS loads via hooks/conditional checks rather than enqueueing everywhere.

## Documentation & Reporting
- Anytime behavior shifts (new agents, pipeline stage changes, LLM prompts, analytics integration, social posting, etc.), update `PACKAGE_README.md`, `INSTALLATION_GUIDE.md`, `FEATURE_STATUS_REPORT.md`, and `FIXES_APPLIED.md` so release bundles and troubleshooting guides remain accurate.
- Use `claude_prompt.md` and `GEMINI.md` as the canonical references for prompt engineering notes; revise them when you tweak prompts, providers, or any Gemini-specific client logic.
- `TROUBLESHOOTING.md`, `CRITICAL_ERROR_FIX.md`, and `acb-error-detector.php` detail runtime diagnostics—expand the docs if you introduce new failure modes or logging hooks.
- Document any manual testing performed (e.g., `dry run`, analytics-enabled run, social post scheduling) inside `FIXES_APPLIED.md` or `FEATURE_STATUS_REPORT.md` so QA has context.

## Testing Guidelines
- Manual validation continues to be the standard. Install the plugin (upload `autonomous-content-bot-install.zip`), configure API keys, run a manual generation, and verify the draft post, image attachments, internal linking, readability scores, and social snippets in the site.
- Inspect `wp-content/acb-logs` (and the WordPress debug log when enabled) for pipeline events and any `acb_log()` statements from new agents or provider clients.
- When dry-run mode is enabled, confirm that topics are generated and emailed (no article/image creation) before toggling the full pipeline.
- Exercise the review workflow, content refresh UI, and AEO dashboards after touching those areas to ensure caching/pipeline flags stay in sync; log findings in `FIXES_APPLIED.md` or `FEATURE_STATUS_REPORT.md`.

## Commit & Pull Request Guidelines
- Commit messages remain present-tense/imperative (e.g., `Add competitor analysis agent`, `Fix social promotion cron`). 
- Mention impacted agents, pipeline stages, or documentation in the commit message/reference for traceability.
- PRs should summarize the change, list manual testing performed, and link to any relevant issue tracker entry. Include screenshots only when UI elements change.

## Security & Configuration Tips
- Treat API keys (OpenAI/Anthropic/Google/Stability/Pexels/Unsplash/Twitter/LinkedIn) as secrets—never commit them. Store them via the admin UI or `acb_settings` and keep `wp-config.php` entries optional.
- Rotate or prune logs in `wp-content/acb-logs` during debugging. When enabling logging, keep the level as low as possible (info/debug only during investigations).
- Keep the `.claude/` settings file private, and do not expose any provider secrets when exporting settings for QA.
- Use `autonomous-content-bot-debug.php` and the error detector to reproduce activation failures safely before editing production code.

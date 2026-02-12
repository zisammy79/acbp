# Autonomous Content Bot - Architecture & Security Audit

This document provides a comprehensive overview of the Autonomous Content Bot plugin's architecture, administrative interface, data handling, and operational pipeline.

## 1. Architecture Overview

The plugin follows a modular architecture, centered around a main orchestrator class that directs a pipeline of specialized "agent" classes.

-   **Main Plugin File:** `autonomous-content-bot.php` is the entry point, responsible for loading dependencies, initializing hooks, and registering admin menus and settings.
-   **Orchestrator:** `includes/class-orchestrator.php` is the core of the plugin. It manages the content generation process by executing a sequence of agents.
-   **Agents:** Located in `includes/agents/`, each class is responsible for a specific task in the content creation pipeline (e.g., topic selection, article generation, image creation).
-   **Content State:** A `ACB_Content_State` object is passed through the pipeline, accumulating data as each agent performs its function.
-   **LLM Client:** `includes/class-llm-client.php` acts as a factory and router for different LLM providers (OpenAI, Anthropic, Google), abstracting the communication with these services.
-   **Admin UI:** The admin interface is built using a combination of traditional WordPress admin pages and a new "Content Cockpit" that provides a unified dashboard.
-   **AJAX Communication:** The plugin uses the WordPress `admin-ajax.php` mechanism for all client-server communication. It does not use the WordPress REST API.
-   **Settings:** All plugin settings are stored in a single WordPress option named `acb_settings`.
-   **AEO Module:** A significant "Answer Engine Optimization" (AEO) module (`includes/aeo/`) extends the plugin with features for schema markup, content freshness, and more.

## 2. Admin Page Inventory

The plugin's admin interface is consolidated under a main "Content AI" menu.

| Menu Title        | Menu Slug        | Callback Function/Method                 | URL                                        | Notes                                                              |
| ----------------- | ---------------- | ---------------------------------------- | ------------------------------------------ | ------------------------------------------------------------------ |
| Content AI        | `acb-cockpit`    | `ACB_Content_Cockpit::render_page`       | `admin.php?page=acb-cockpit`               | Main dashboard and hub for the plugin.                             |
| ↳ Dashboard       | `acb-cockpit`    | `ACB_Content_Cockpit::render_page`       | `admin.php?page=acb-cockpit`               | The default view of the Content AI hub.                            |
| ↳ Optimizer       | `acb-optimizer`  | `ACB_Content_Cockpit::render_optimizer_page` | `admin.php?page=acb-optimizer`             | Houses the AEO (Answer Engine Optimization) features.              |
| ↳ Planner         | `acb-planner`    | `ACB_Content_Cockpit::render_planner_page` | `admin.php?page=acb-planner`               | Interface for the Content Planner feature.                         |
| ↳ Settings        | `acb-settings`   | `ACB_Content_Cockpit::render_settings_page` | `admin.php?page=acb-settings`              | Access to the main plugin settings.                                |
| ↳ Logs            | `acb-logs`       | `ACB_Content_Cockpit::render_logs_page`  | `admin.php?page=acb-logs`                  | Displays plugin activity logs.                                     |
| *(Hidden)* Wizard  | `acb-onboarding` | `ACB_Onboarding_Wizard::render_wizard`   | `admin.php?page=acb-onboarding`            | Onboarding wizard for new users.                                   |
| *(Hidden Legacy)* | `autonomous-content-bot` | `Autonomous_Content_Bot::render_admin_page` | `admin.php?page=autonomous-content-bot`    | Legacy settings page, likely for backward compatibility.           |

## 3. REST Inventory (admin-ajax.php)

The plugin does not use the WordPress REST API. Instead, it relies on `admin-ajax.php` for asynchronous actions.

| Action Name                       | Handler                                            | Auth Check                                 | Typical Response                                  |
| --------------------------------- | -------------------------------------------------- | ------------------------------------------ | ------------------------------------------------- |
| `acb_manual_run`                  | `Autonomous_Content_Bot::handle_manual_run`        | `current_user_can('manage_options')`         | JSON status of the generation run.                |
| `acb_get_run_status`              | `Autonomous_Content_Bot::handle_get_run_status`    | `current_user_can('manage_options')`         | JSON with current run status.                     |
| `acb_test_connection`             | `Autonomous_Content_Bot::handle_test_connection`   | `current_user_can('manage_options')`         | JSON success/error for API connection test.       |
| `acb_test_social_connection`      | `Autonomous_Content_Bot::handle_test_social_connection` | `current_user_can('manage_options')`         | JSON success/error for social connection test.    |
| `acb_debug_test`                  | `Autonomous_Content_Bot::handle_debug_test`        | `current_user_can('manage_options')`         | JSON with debug information.                      |
| `acb_quick_generate`              | `ACB_Content_Cockpit::ajax_quick_generate`         | `check_ajax_referer`, `current_user_can('manage_options')` | JSON with new post data or error.               |
| `acb_gap_analysis`                | `ACB_Content_Cockpit::ajax_gap_analysis`           | `check_ajax_referer`, `current_user_can('manage_options')` | JSON with content gap analysis results.           |
| `acb_wizard_test_api`             | `ACB_Onboarding_Wizard::ajax_test_api`             | `check_ajax_referer`, `current_user_can('manage_options')` | JSON success/error for wizard API test.         |
| `acb_wizard_save_step`            | `ACB_Onboarding_Wizard::ajax_save_step`            | `check_ajax_referer`, `current_user_can('manage_options')` | JSON with next step URL.                          |
| `acb_wizard_generate_draft`       | `ACB_Onboarding_Wizard::ajax_generate_draft`       | `check_ajax_referer`, `current_user_can('manage_options')` | JSON with draft generation results.             |
| `acb_wizard_complete`             | `ACB_Onboarding_Wizard::ajax_complete`             | `check_ajax_referer`, `current_user_can('manage_options')` | JSON success.                                     |
| `acb_wizard_get_models`           | `ACB_Onboarding_Wizard::ajax_get_models`           | `check_ajax_referer`, `current_user_can('manage_options')` | JSON with available LLM models.                 |
| `acb_quick_approve`               | `ACB_Review_Workflow::ajax_quick_approve`          | `check_ajax_referer`, `current_user_can('edit_posts')`   | JSON success/error.                               |
| `acb_quick_reject`                | `ACB_Review_Workflow::ajax_quick_reject`           | `check_ajax_referer`, `current_user_can('edit_posts')`   | JSON success/error.                               |
| `acb_aeo_generate_faq`            | `ACB_AEO_FAQ::handle_ajax_generate_faq`            | `check_ajax_referer`, `current_user_can('edit_posts')`   | JSON with generated FAQ content.                  |
| `acb_aeo_generate_tldr`           | `ACB_AEO_FAQ::handle_ajax_generate_tldr`           | `check_ajax_referer`, `current_user_can('edit_posts')`   | JSON with generated TL;DR content.                |

## 4. Settings Inventory

All settings are stored as a single array in the `wp_options` table under the key `acb_settings`. The default values are defined in `Autonomous_Content_Bot::get_default_options()`.

| Setting Key                | Default Value       | Read/Write Locations                                       |
| -------------------------- | ------------------- | ---------------------------------------------------------- |
| `openai_api_key`           | `''`                | `autonomous-content-bot.php`, `class-acb-onboarding-wizard.php` |
| `anthropic_api_key`        | `''`                | `autonomous-content-bot.php`, `class-acb-onboarding-wizard.php` |
| `google_api_key`           | `''`                | `autonomous-content-bot.php`, `class-acb-onboarding-wizard.php` |
| `llm_provider`             | `'openai'`          | `autonomous-content-bot.php`, `class-acb-onboarding-wizard.php` |
| `power_model`              | `'gpt-4'`           | `autonomous-content-bot.php`, `class-acb-onboarding-wizard.php` |
| `speed_model`              | `'gpt-3.5-turbo'`   | `autonomous-content-bot.php`, `class-acb-onboarding-wizard.php` |
| `image_provider`           | `'openai'`          | `autonomous-content-bot.php`                               |
| `cron_enabled`             | `false`             | `autonomous-content-bot.php`                               |
| `cron_frequency`           | `'daily'`           | `autonomous-content-bot.php`                               |
| `posts_per_run`            | `1`                 | `autonomous-content-bot.php`                               |
| `dry_run`                  | `false`             | `autonomous-content-bot.php`                               |
| `min_word_count`           | `800`               | `autonomous-content-bot.php`                               |
| `max_word_count`           | `1500`              | `autonomous-content-bot.php`                               |
| `post_type`                | `'post'`            | `autonomous-content-bot.php`                               |
| `content_language`         | `'English'`         | `autonomous-content-bot.php`                               |
| `enable_analytics`         | `false`             | `autonomous-content-bot.php`                               |
| `enable_social_promotion`  | `false`             | `autonomous-content-bot.php`                               |
| `enable_schema_markup`     | `true`              | `autonomous-content-bot.php`                               |
| `enable_logging`           | `true`              | `autonomous-content-bot.php`                               |
| `log_level`                | `'info'`            | `autonomous-content-bot.php`                               |
| `enable_debug`             | `false`             | `autonomous-content-bot.php`                               |
| `targeted_llm_keywords`    | `''`                | `autonomous-content-bot.php`                               |

*(This is a partial list. See `get_default_options()` for the complete inventory).*

## 5. Pipeline Map

The content generation pipeline is managed by `ACB_Orchestrator::run_generation_cycle()`. The flow is as follows:

1.  **Initialize:** Create `ACB_Content_State` from a source post.
2.  **Analytics (Optional):** `ACB_Analytics_Agent` runs if `enable_analytics` is true.
3.  **Content Refresh (Optional):** `ACB_Content_Refresh_Agent` runs if `enable_content_refresh` is true.
4.  **Content Analysis:** `ACB_Content_Analysis_Agent` analyzes the source post.
5.  **Topic Selection:** `ACB_Topic_Selection_Agent` chooses a topic.
6.  ***(Dry Run Stop)***: If `dry_run` is enabled, the pipeline stops and sends an email.
7.  **SEO Analysis:** `ACB_SEO_Analysis_Agent` performs SEO analysis on the chosen topic.
8.  **Content Brief (Optional):** `ACB_Content_Brief_Agent` runs if `enable_content_brief` is true.
9.  **Competitor Analysis (Optional):** `ACB_Competitor_Analysis_Agent` runs if `enable_competitor_analysis` is true.
10. **SERP Strategy (Optional):** `ACB_SERP_Strategy_Agent` runs if `enable_serp_strategy` is true.
11. **Article Generation:** `ACB_Article_Generation_Agent` writes the article.
12. **Fact-Checking (Optional):** `ACB_Fact_Checking_Agent` runs if `enable_fact_checking` is true.
13. **Value Gate (Optional):** `ACB_Value_Gate` scores content quality if `enable_value_gate` is true.
14. **Image Prompt Generation:** `ACB_Image_Prompt_Agent` creates prompts for images.
15. **Image Generation:** `ACB_Image_Generation_Agent` creates images.
16. **Internal Linking (Optional):** `ACB_Internal_Linking_Agent` runs if `enable_internal_linking` is true.
17. **Table of Contents:** `ACB_Table_Of_Contents_Agent` generates a TOC.
18. **WordPress Publishing:** `ACB_WordPress_Publisher_Agent` saves the post to the database.
19. **Readability Check:** `ACB_Readability_Checker` analyzes the final content.
20. **Review Workflow:** `ACB_Review_Workflow` sends the post for human review if needed.
21. **Social Promotion (Optional):** `ACB_Social_Promotion_Agent` promotes the content if `enable_social_promotion` is true and other conditions are met.

## 6. Known Risk Areas + Missing Tests

-   **No Automated Tests:** The most significant risk is the complete lack of an automated testing suite. There is no `/tests` directory, PHPUnit configuration, or any other sign of testing. This makes it very difficult to safely refactor code or add new features without introducing regressions.
-   **Reliance on `admin-ajax.php`:** While secure when implemented correctly, `admin-ajax.php` is an older pattern. All AJAX handlers require careful checking for nonce validation (`check_ajax_referer`) and capability checks (`current_user_can`). The analysis shows good usage of these, but it's a manual process.
-   **Complex Interdependencies:** The orchestrator and agents are tightly coupled. A failure in one agent can halt the entire pipeline. The error handling seems robust with `try...catch` blocks in the orchestrator, but the complexity is high.
-   **API Key Security:** API keys are stored in the database. While this is standard for WordPress plugins, it's crucial that access is restricted and output is sanitized. The plugin appears to handle this correctly by not exposing keys on admin screens (using password fields).
-   **No Input Sanitization on `get_option`:** While the plugin sanitizes settings on save, it does not sanitize them on retrieval with `get_option`. This is a minor risk as the data should already be sanitized, but it's not best practice.

## 7. Suggested Verification Checklist

This is not a formal test plan, but a series of checks to verify core functionality.

**Setup & Configuration:**
- [ ] Complete the Onboarding Wizard. Do all API connection tests work?
- [ ] Manually configure all settings in the "Content AI" > "Settings" page. Do they save correctly?
- [ ] Verify that API keys are never displayed in plain text in the admin UI.

**Core Functionality:**
- [ ] Trigger a "Manual Run" from the settings page sidebar. Does it complete successfully?
- [ ] Use the "Quick Generate" feature on the dashboard. Does it create a post?
- [ ] Create a new item in the Content Planner and trigger "Generate Now". Is the post created?
- [ ] Enable "Dry Run" mode. Does a manual run result in an email with topics instead of a post?

**Security:**
- [ ] Attempt to use an AJAX action (e.g., quick generate) as a logged-out user. It should fail.
- [ ] Attempt to use an AJAX action as a subscriber-level user. It should fail.
- [ ] Enter malicious code (e.g., `<script>alert(1)</script>`) into text fields in the settings. The output should be properly escaped and the script should not execute.

**Pipeline & Agents:**
- [ ] Enable all optional features (fact-checking, competitor analysis, etc.) and run a generation. Does the pipeline complete?
- [ ] Check the logs (`Content AI` > `Logs`) for errors after a generation run.
- [ ] Verify that generated posts include images, a table of contents, and internal links (if enabled).
- [ ] If social promotion is enabled, verify that posts are shared to the configured platforms.

# WIZARD_FEASIBILITY.md

This document assesses the feasibility of implementing a comprehensive setup wizard, leveraging existing components and identifying missing UI pieces.

## Existing Pages/Components Reusable for a Setup Wizard

The plugin already features a robust onboarding wizard (`ACB_Onboarding_Wizard`) and a centralized `ACB_Content_Cockpit` that acts as a unified hub with tabbed navigation. These provide an excellent foundation for a comprehensive setup wizard.

### 1. `ACB_Onboarding_Wizard` (File: `includes/admin/class-acb-onboarding-wizard.php`)
This class is explicitly designed for a multi-step setup flow and is the primary component for a wizard.

*   **Existing Functionality:**
    *   **Redirection Logic:** Automatically redirects new users to the wizard if onboarding is not complete and API keys are missing. (`includes/admin/class-acb-onboarding-wizard.php:38-60`)
    *   **Admin Notice:** Displays a "Start Setup" banner for new installations. (`includes/admin/class-acb-onboarding-wizard.php:74-92`)
    *   **Multi-step UI:** Already supports a step-by-step navigation (`Welcome`, `API Keys`, `Models`, `First Draft`). (`includes/admin/class-acb-onboarding-wizard.php:94-131`)
    *   **API Key Configuration:** `render_step_api_keys` provides UI and AJAX for testing and saving OpenAI, Anthropic, and Google AI API keys. This is a critical first step for any setup. (`includes/admin/class-acb-onboarding-wizard.php:237-293`)
    *   **Model Selection:** `render_step_models` allows users to select LLM provider and specific power/speed models. (`includes/admin/class-acb-onboarding-wizard.php:295-369`)
    *   **First Draft Generation:** `render_step_first_draft` includes a dry-run feature to generate a sample article, testing the setup. (`includes/admin/class-acb-onboarding-wizard.php:540-555`)
    *   **Data Saving:** Uses `ajax_save_step` to persist settings. (`includes/admin/class-acb-onboarding-wizard.php:418-465`)

### 2. `Autonomous_Content_Bot` (File: `autonomous-content-bot.php`)
The main plugin file contains the core settings registration logic and rendering.

*   **Existing Functionality:**
    *   **`register_settings()`:** Defines numerous settings sections and fields covering API configuration, model selection, image generation, scheduling, generation settings, targeted LLM keywords, logging, analytics, social media promotion, schema markup, and re-optimization. These forms and fields could be pulled into or referenced by wizard steps for advanced configuration. (`autonomous-content-bot.php:433-1436`)
    *   **`render_admin_page()`:** Renders the classic settings page with tabbed navigation. The individual `render_xxx_field()` methods for each setting are highly reusable. (`autonomous-content-bot.php:1451-1798`)

### 3. `ACB_Content_Cockpit` (File: `includes/admin/class-acb-content-cockpit.php`)
This acts as the main dashboard and orchestrates the rendering of sub-pages.

*   **Existing Functionality:**
    *   **`render_settings()`:** Delegates to `Autonomous_Content_Bot::render_admin_page()`, meaning the entire settings interface is already integrated into the Cockpit. (`includes/admin/class-acb-content-cockpit.php:50`, `includes/admin/class-acb-content-cockpit.php:571-583`)
    *   **AJAX Handlers:** `ajax_quick_generate` (`includes/admin/class-acb-content-cockpit.php:608-659`), `ajax_gap_analysis` (`includes/admin/class-acb-content-cockpit.php:661-697`) demonstrate existing AJAX infrastructure that could be adapted for wizard-like interactions.

### 4. `ACB_AEO_Admin` (File: `includes/aeo/class-aeo-admin.php`)
This class manages all AEO-related settings and subtabs within the Optimizer section.

*   **Existing Functionality:**
    *   **`render_organization_page()`:** Provides comprehensive fields for Organization/Truth Pack details (name, address, social, etc.) and an "About Us Page Generator". This is crucial for establishing brand identity and authority during setup. (`includes/aeo/class-aeo-admin.php:2009-2584`)
    *   **`render_voice_page()`:** Allows defining a brand voice profile (tone, persona, do's/don'ts). This is a key configuration for content quality. (`includes/aeo/class-aeo-admin.php:2828-2997`)
    *   **`render_pipeline_config_page()`:** Offers granular control over the content generation pipeline stages, including "Quick Presets." This could be a powerful step for users to select their desired automation level. (`includes/aeo/class-aeo-admin.php:5808-5989`)
    *   **`render_schema_page()`:** Manages schema type toggles, important for initial SEO configuration. (`includes/aeo/class-aeo-admin.php:3737-3904`)
    *   **`render_humans_txt_page()` (`includes/aeo/class-aeo-admin.php:4277-4349`) / `render_llms_txt_page()` (`includes/aeo/class-aeo-admin.php:4099-4171`):** Allows generation and management of these important AI/LLM visibility files.

## Smallest-Diff Approach: "Wizard Mode" within Cockpit/Settings

Instead of creating entirely new admin pages, the most efficient approach would be to enhance the existing `ACB_Onboarding_Wizard` and potentially integrate deeper into the `ACB_Content_Cockpit`.

1.  **Extend `ACB_Onboarding_Wizard`:** Add more steps to the existing wizard. The current flow focuses heavily on API keys and models. New steps could integrate configurations for:
    *   **Organization/Truth Pack:** Pull the `render_organization_page` logic into a wizard step.
    *   **Brand Voice:** Integrate the `render_voice_page` into a wizard step.
    *   **Pipeline Preset Selection:** Allow users to choose a pipeline preset from `render_pipeline_config_page` as part of the initial setup.
    *   **Core Generation Settings:** Select post type, language, word count ranges from `Autonomous_Content_Bot::render_admin_page`.
    *   **Social Promotion Configuration:** Prompt for initial social platform connections (`Autonomous_Content_Bot::render_admin_page`).
2.  **"First-Run" Overlay in Cockpit:** For users who skip the initial wizard but haven't fully configured the plugin, a persistent, dismissible "Getting Started" banner or an overlay on the main `acb-cockpit` dashboard could guide them through key setup steps, linking directly to relevant sections within the existing settings and optimizer pages.
3.  **Contextual Setup Prompts:** Within the `acb-settings` and `acb-optimizer` pages, for unconfigured sections (e.g., no GA4 ID set, no social profiles enabled), display prominent "Setup Now" buttons that focus the user on that specific configuration.

## Missing Pieces that Truly Require New UI

While much can be reused, some aspects might benefit from slightly tailored or new UI for a more streamlined wizard experience:

1.  **Unified API Key/Provider Selection:** The current API key and model selection is good, but a single, more interactive step that dynamically shows available models *after* a key is entered and validated could improve UX. This might require a more complex AJAX-driven UI than currently present.
2.  **"Connect Social Accounts" OAuth Flow:** While API keys are handled, connecting to social accounts like Twitter, LinkedIn, Facebook often involves OAuth redirects. The current settings page only accepts tokens. A wizard step could guide users through the OAuth process (if not already handled by helper functions in respective social provider classes).
3.  **Data Import/Migration Step:** If the wizard needs to handle importing settings from other SEO plugins or migrating data, new UI would be needed for file uploads, mapping fields, or API integrations.
4.  **Interactive "Review & Confirm" Step:** A final summary page in the wizard that consolidates all choices made and allows for a quick review before final saving would be beneficial. This could visually present the configured pipeline, selected voice, etc. This would be a new composite UI.
5.  **"Post-Setup Next Steps" Guidance:** After wizard completion, a dedicated screen suggesting immediate next actions (e.g., "Create your first content plan," "Explore AEO recommendations") would be useful. This would be new static content, potentially within the Cockpit.
6.  **Progress Tracking in UI:** While the wizard has step indicators, a more persistent "setup completeness" tracker on the main dashboard could encourage users to finish configurations. This would be a new UI element.

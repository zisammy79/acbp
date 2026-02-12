# Risk List v2

This document identifies and triages risks related to security, performance, and data integrity, with a focus on the admin user experience.

---

## NOW (Immediate Threats)

These are high-impact issues that should be addressed immediately to prevent data loss, security vulnerabilities, or critical failures in the user experience.

### 1. Synchronous Blocking Generation in Planner
- **Risk:** The "Generate Now" action in the Content Planner blocks the UI for the entire duration of the content generation process.
- **Impact:** **High.** This will consistently lead to request timeouts on most server configurations, leaving the user with a broken request and no feedback. The user is unable to perform other actions while waiting, creating a frustrating and seemingly broken experience.
- **Location:**
  - **File:** `includes/admin/class-content-planner-page.php`
  - **Function:** `handle_generate_now()`
- **Acceptance Criteria:**
  - The "Generate Now" button must trigger a non-blocking AJAX request.
  - The UI must provide immediate feedback that the task has started (e.g., a "generating..." status on the planner item).
  - The page must remain fully interactive while generation is in progress.
  - The final status (success or failure) should be updated on the planner page without requiring a manual refresh. The AJAX-with-polling pattern from `assets/js/admin.js` should be used.

### 2. Unencrypted API Keys in Database
- **Risk:** All third-party LLM API keys are stored in plain text in the `wp_options` table.
- **Impact:** **Critical.** If the site's database is compromised, these keys can be stolen, leading to fraudulent usage, significant financial cost, and a breach of trust.
- **Location:**
  - **File:** `includes/admin/class-acb-onboarding-wizard.php` (saving logic in `ajax_save_step()`)
  - **File:** `autonomous-content-bot.php` (where settings are likely saved/retrieved)
- **Acceptance Criteria:**
  - API keys must not be stored in plain text in the database.
  - The recommended solution is to encourage users to define keys as constants in `wp-config.php` (e.g., `define('ACB_OPENAI_API_KEY', '...');`) and have the plugin read from these constants.
  - If keys *must* be stored in the DB, they must be encrypted at rest and decrypted only when needed for an API call.

---

## NEXT (Important to Fix)

These are medium-risk issues that degrade the user experience, cause performance problems on larger sites, or create inconsistent behavior.

### 1. Inconsistent Long-Running Task Handling
- **Risk:** Long-running tasks are handled differently across the plugin. The "Manual Run" uses a robust polling mechanism, while "Quick Generate" and AEO generators use simple, long-timeout AJAX requests.
- **Impact:** **Medium.** This leads to an inconsistent and unreliable user experience. Simple AJAX requests are prone to timing out and provide no progress feedback, while the polling method is much more resilient.
- **Location:**
  - **File:** `includes/admin/class-acb-content-cockpit.php` (Handler: `ajax_quick_generate()`)
  - **File:** `assets/js/aeo-admin.js` (Triggers: `acb_aeo_generate_tldr`, `acb_aeo_generate_faq`)
- **Acceptance Criteria:**
  - All long-running (> 5 seconds) AJAX actions must be standardized to use the background processing and status-polling pattern seen in the "Manual Run" feature (`assets/js/admin.js`).
  - The UI must provide consistent, real-time feedback for all generation and analysis tasks.

### 2. Uncached Dashboard Database Queries
- **Risk:** Cockpit dashboard widgets perform direct database queries on every page load to calculate statistics.
- **Impact:** **Medium.** On websites with a large number of posts, these queries (e.g., calculating schema coverage, finding orphan posts) can become very slow, significantly degrading the performance of the main plugin dashboard.
- **Location:**
  - **File:** `includes/admin/class-acb-content-cockpit.php`
  - **Functions:** `get_impact_data()`, `get_performance_summary()`
- **Acceptance Criteria:**
  - The results of the dashboard queries must be cached using the WordPress Transients API for a reasonable duration (e.g., 1-4 hours).
  - A button should be provided to manually clear the cache and refresh the dashboard statistics.

---

## LATER (Refinements & UX Improvements)

These are lower-risk issues that should be addressed to improve maintainability and prevent edge-case bugs.

### 1. Fragile FAQ State Management
- **Risk:** The FAQ editor on the post edit screen relies entirely on a hidden textarea to manage its state as a JSON string.
- **Impact:** **Low.** This is a common but fragile pattern. Malformed JSON (e.g., from a script conflict or unusual characters) can cause the editor to fail for a specific post. Changes are only saved with the main post, which can lead to lost work.
- **Location:**
  - **File:** `assets/js/aeo-admin.js`
  - **Functions:** `renderFaqList()`, `updateFaqJson()`
- **Acceptance Criteria:**
  - The `JSON.parse()` operation should be wrapped in a `try...catch` block to prevent the entire UI from breaking if the data is corrupt.
  - Consider adding an auto-save mechanism or a dedicated "Save FAQs" AJAX button to reduce the risk of losing work.

### 2. Hardcoded Model Lists in JavaScript
- **Risk:** The list of available "power" and "speed" models is hardcoded in the main settings JavaScript.
- **Impact:** **Low.** This creates a maintenance burden and a potential inconsistency. If models are updated on the backend, the JS file must also be updated, or users will see different options in the settings page versus the onboarding wizard (which gets models from PHP).
- **Location:**
  - **File:** `assets/js/admin.js`
  - **Function:** `updateModelOptions()`
- **Acceptance Criteria:**
  - The `updateModelOptions()` function must be refactored to fetch the available models from the backend (via `wp_localize_script` or a new AJAX endpoint) instead of relying on a hardcoded object. This will ensure model lists are always in sync across the plugin.

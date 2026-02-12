# Archived - canonical: RISK_LIST_v2.md
# This file is kept for history only.

# Risk List

This document identifies the highest-risk runtime areas in the plugin, focusing on potential for errors, data loss, security vulnerabilities, and performance bottlenecks.

## High Risk

### 1. Synchronous Long-Running Operations
- **Area:** Content Planner (`includes/admin/class-content-planner-page.php`)
- **Action:** The "Generate Now" button triggers a full content generation cycle within a standard synchronous POST request.
- **Risk:** **High probability of PHP or browser timeouts.** A user clicking this button will be stuck on a loading screen for minutes. If the request times out, the server-side process might continue, but the UI will not receive a response, leading to a confusing user experience and potentially incomplete operations (e.g., the planner status is not updated). There is no `set_time_limit()` call in this specific handler.
- **Recommendation:** Refactor this action to use the AJAX-with-polling pattern seen in `assets/js/admin.js` for the "Manual Run" feature. This provides a non-blocking UI and reliable status updates.

### 2. Unencrypted API Keys
- **Area:** Onboarding Wizard & Settings (`includes/admin/class-acb-onboarding-wizard.php`, `autonomous-content-bot.php`)
- **Action:** API keys for LLM providers are saved to the `wp_options` table.
- **Risk:** **High security risk.** The API keys are stored in plain text in the database (`acb_settings` option). If the database is compromised, all API keys will be exposed, which can lead to significant financial loss and security breaches.
- **Recommendation:** Encrypt the API keys before storing them in the database. Use WordPress's built-in functions or a dedicated encryption library. At a minimum, define them in `wp-config.php` and have the plugin read them from constants.

## Medium Risk

### 1. AJAX Actions Triggering Generation Pipelines
- **Area:** Cockpit (`ajax_quick_generate`), Post Edit Screen (`ajax_quick_generate`, `acb_aeo_generate_faq`), Settings (`acb_manual_run`)
- **Action:** Several AJAX handlers trigger calls to external LLM APIs and perform complex processing.
- **Risk:** **High potential for failure.** These actions depend on external network services and can be resource-intensive. While they use AJAX to avoid blocking the entire page, errors can still occur. Error messages sent to the user can sometimes be raw exception messages (`$e->getMessage()`), which are not user-friendly and may leak internal path information. The `acb_manual_run` action has a robust polling mechanism, but others do not.
- **Recommendation:** Standardize all long-running AJAX actions to use the polling pattern. Sanitize all error messages before displaying them to the user to avoid leaking information.

### 2. Client-Side State Management
- **Area:** AEO FAQ Editor (`assets/js/aeo-admin.js`)
- **Action:** The FAQ list is managed on the client side by serializing and deserializing a JSON object into a hidden `<textarea>`.
- **Risk:** **Potential for data loss or corruption.** This pattern is fragile. If the JSON becomes malformed for any reason (e.g., a script conflict, a copy-paste error), the FAQ editor may fail to load or save data correctly for that post. Data is only saved when the post itself is saved, so changes can be lost if the user navigates away.
- **Recommendation:** Add more robust validation and error handling around the `JSON.parse` and `JSON.stringify` calls. Consider storing the data in a more structured way, perhaps using a custom database table instead of a single JSON blob in `postmeta`, especially if FAQs are intended to be reusable.

### 3. Database & Filesystem Performance
- **Area:** Cockpit Dashboard (`get_impact_data`), Content Scan (`acb_scan_existing_content`)
- **Action:** Dashboard widgets and content scanners query all posts and postmeta.
- **Risk:** **Performance degradation on large sites.** The queries to calculate stats like "Schema Coverage" or "Orphan Pages" scan the entire `posts` and `postmeta` tables. On a site with tens of thousands of posts, these queries could become very slow and make the dashboard unusable.
- **Recommendation:** Implement caching for the dashboard widgets. For the full content scan, use a background process that saves the results, rather than calculating them on every page load or click.

## Low Risk

### 1. Inconsistent Model Data
- **Area:** `assets/js/admin.js` vs. `includes/admin/class-acb-onboarding-wizard.php`
- **Action:** The main settings page has a hardcoded list of LLM models in JavaScript, while the onboarding wizard generates the list from PHP.
- **Risk:** **Maintenance overhead and inconsistency.** If new models are added to the backend, the JavaScript file must be manually updated. A user might see different model options in the wizard versus the settings page.
- **Recommendation:** Remove the hardcoded model list from `admin.js`. Have it fetch the available models from the backend via an AJAX call or `wp_localize_script`, just as the onboarding wizard does.

### 2. Redirect Logic
- **Area:** Onboarding Wizard (`maybe_redirect_to_wizard`)
- **Action:** Redirects users to the setup wizard if it hasn't been completed.
- **Risk:** **Potential for redirect loops.** The logic seems sound (it checks if the user is already on the wizard page), but any changes to these conditions could inadvertently cause a redirect loop, locking users out of the admin area.
- **Recommendation:** Add a counter or a specific URL parameter to break out of a redirect loop if it occurs more than a few times in a row.

# Copy Audit v2

This document audits user-facing strings for typos, clarity, and internationalization (i18n) gaps.

---

### Onboarding Wizard
**File:** `includes/admin/class-acb-onboarding-wizard.php`

**Strings & Recommendations:**
- **Consistency:** The wizard uses two different names for the plugin.
  - **Before:** "Welcome to **Autonomous Content Bot**!" and "Welcome to **Content Bot**!"
  - **Suggested:** Use "**Autonomous Content Bot**" consistently.
- **Consistency:** The term for the generated output is inconsistent.
  - **Before:** "...generate your first test **article**" (in step 1 text) vs. "Generate First **Draft**" (on step 4 button).
  - **Suggested:** Standardize on "**Draft**" as it more accurately reflects the dry-run nature of the test. e.g., "Generate a sample draft".
- **i18n:** All strings in this file are correctly wrapped in WordPress localization functions like `__()` and `esc_html_e()`. This is good practice.

---

### Content Planner
**File:** `includes/admin/class-content-planner-page.php`

**Strings & Recommendations:**
- **Clarity:** The copy in the planner is excellent. It uses clear labels, helpful tooltips with icons (`?`), and good visual cues for status (emojis and colors).
- **Confirmation Dialog:** The delete confirmation is a native browser dialog.
  - **Text:** `return confirm('Delete this item?');`
  - **Recommendation:** This is functional, but for a more integrated feel, consider replacing it with a custom modal dialog that matches the WordPress admin UI. This is a minor refinement.
- **i18n:** All strings in this file are correctly wrapped in WordPress localization functions.

---

### AEO Meta Box & Pages (Client-Side)
**File:** `assets/js/aeo-admin.js`

**Strings & Recommendations:**
- **i18n:** **Excellent.** This script makes good use of the `acbAeoFaq.i18n` object, which is populated via `wp_localize_script`. This allows strings like "Word count:", "TL;DR generated successfully.", and confirmation prompts to be translated.
  - **Example:** `alert(acbAeoFaq.i18n.select_set || 'Please select an FAQ set first.');`
- **Clarity:** The helper text is very effective.
  - **Example:** `(aim for 40-70 words)` next to the TL;DR word count. This provides clear, immediate guidance to the user.

---

### General Settings & Cockpit (Client-Side)
**File:** `assets/js/admin.js`

**Strings & Recommendations:**
- **i18n Gap:** **Major issue.** Many user-facing strings are hardcoded in English within the JavaScript file, making them untranslatable.
  - **Location:** `$(document).ready(...)` function.
  - **Hardcoded Strings:**
    - `'Hide'` / `'Show'`
    - `'Testing...'`
    - `'Connection successful!'`
    - `'Connection failed'`
    - `'Running diagnostics...'`
    - `'Debug test failed'`
    - `'Scanning...'`
    - `'Analyzing published posts...'`
    - `'Analyzing...'`
    - `'Please enter a competitor URL.'`
    - `'No gaps identified.'`
- **Recommendation:**
  - **Action:** Move all hardcoded strings into the `acbAdmin.strings` object that is already being localized via `wp_localize_script`.
  - **Example (Before):** `$status.removeClass('success error').addClass('loading').text('Testing...').show();`
  - **Example (Suggested):** `$status.removeClass('success error').addClass('loading').text(acbAdmin.strings.testing).show();` (where `testing: 'Testing...'` is defined in the localized object in PHP).
- **Consistency:** The various AJAX failure messages are slightly different.
  - **Examples:** "Request failed. Please try again.", "Analysis failed.", "Scan failed."
  - **Recommendation:** Standardize failure messages for better consistency. For example, have a generic "Request failed. Please try again." and append a more specific error from the server response if available.

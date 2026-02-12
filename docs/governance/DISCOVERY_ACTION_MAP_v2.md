# Action Map v2

This document maps user interface controls to their corresponding handlers, routes, and security checks, with a focus on admin AJAX flows and redirects.

| Screen / Feature | File Path | Handler Function/Method | Route / AJAX Action | Nonce & Capability | Expected Result |
|---|---|---|---|---|---|
| **Onboarding Redirect** | `includes/admin/class-acb-onboarding-wizard.php` | `maybe_redirect_to_wizard()` | `admin_init` hook | N/A (Fires on init) | Redirects user to the onboarding page if setup is not complete. |
| **Onboarding: API Test** | `includes/admin/class-acb-onboarding-wizard.php` | `ajax_test_api()` | `acb_wizard_test_api` | `acb_wizard_nonce` / `manage_options` | Tests a single API key against the provider's endpoint. |
| **Onboarding: Save Step** | `includes/admin/class-acb-onboarding-wizard.php` | `ajax_save_step()` | `acb_wizard_save_step` | `acb_wizard_nonce` / `manage_options` | Saves API keys or model settings and provides the URL for the next step. |
| **Onboarding: Gen. Draft** | `includes/admin/class-acb-onboarding-wizard.php` | `ajax_generate_draft()` | `acb_wizard_generate_draft` | `acb_wizard_nonce` / `manage_options` | Runs a "dry-run" of the generation pipeline to generate topic suggestions. |
| **Onboarding: Complete** | `includes/admin/class-acb-onboarding-wizard.php` | `ajax_complete()` | `acb_wizard_complete` | `acb_wizard_nonce` / `manage_options` | Sets `acb_onboarding_completed` option to `true` and redirects to the cockpit. |
| **Cockpit: Quick Generate** | `includes/admin/class-acb-content-cockpit.php` | `ajax_quick_generate()` | `acb_quick_generate` | `acb_cockpit_nonce` / `manage_options` | Creates a draft post from a topic and updates a transient (`acb_run_status`) with the status. |
| **Planner: Add/Update** | `includes/admin/class-content-planner-page.php` | `handle_actions()` | POST, `acb_action` = `add_item` or `update_item` | `acb_planner_nonce` / `manage_options` | Creates or updates a content plan item. JS AJAX call reloads the page on completion. |
| **Planner: Delete** | `includes/admin/class-content-planner-page.php` | `handle_actions()` | POST, `acb_action` = `delete_item` | `acb_planner_nonce` / `manage_options` | Deletes a content plan item after a JS `confirm()` dialog. |
| **Planner: Generate Now**| `includes/admin/class-content-planner-page.php`| `handle_generate_now()` | POST, `acb_action` = `generate_now` | `acb_planner_nonce` / `manage_options` | **Synchronous POST request** that runs the full, long-running generation pipeline. |
| **Settings: Manual Run** | `assets/js/admin.js` (client) | Assumed: `acb_manual_run()` (server) | `acb_manual_run` | `acbAdmin.nonce` / `manage_options` | Triggers a manual generation run. Client polls `acb_get_run_status` for progress. |
| **AEO: Content Gaps** | `includes/admin/class-acb-content-cockpit.php` | `ajax_gap_analysis()` | `acb_gap_analysis` | `acbCockpitNonce` (from JS) / `manage_options` | Fetches an external URL to analyze it for content gaps and keywords. |
| **AEO: Scan Existing**| `assets/js/admin.js` (client) | Assumed: `acb_scan_existing_content()` (server) | `acb_scan_existing_content` | `acbGapNonce` (from JS) / `manage_options` | Scans existing posts to find optimization opportunities, keywords, and questions. |
| **Post Editor: Gen. TL;DR**| `assets/js/aeo-admin.js` (client) | Assumed: `acb_aeo_generate_tldr()` (server) | `acb_aeo_generate_tldr` | `acbAeoFaq.nonce` / `manage_options` | Generates a "Too Long; Didn't Read" summary for the current post. |
| **Post Editor: Gen. FAQs**| `assets/js/aeo-admin.js` (client) | Assumed: `acb_aeo_generate_faq()` (server) | `acb_aeo_generate_faq` | `acbAeoFaq.nonce` / `manage_options`| Generates a set of FAQs from the post content, overwriting any existing FAQs in the editor. |
| **Post Editor: FAQ Editor**| `assets/js/aeo-admin.js` (client) | `updateFaqJson()` | N/A (Client-side) | N/A | Manipulates a hidden textarea (`#acb_faq_items_json`) that is saved with the post. |

# Archived - canonical: DISCOVERY_ACTION_MAP_v2.md
# This file is kept for history only.

# Action Map

This document maps user interface controls to their corresponding handlers and security checks.

| Screen/Page | Control | Handler/Route | Nonce/Capability | Expected Result |
|---|---|---|---|---|
| **Onboarding Wizard** (`/wp-admin/admin.php?page=acb-onboarding`) | | | | |
| Step 2: API Keys | "Test" button | `wp_ajax_acb_wizard_test_api` | `acb_wizard_nonce` / `manage_options` | Tests a single API key and shows a success/error status. |
| Step 2 & 3 | "Continue" button | `wp_ajax_acb_wizard_save_step` | `acb_wizard_nonce` / `manage_options` | Saves the settings for the current step and redirects to the next. |
| Step 4: First Draft | "Generate First Draft" button | `wp_ajax_acb_wizard_generate_draft` | `acb_wizard_nonce` / `manage_options` | Runs a "dry-run" of the generation pipeline and shows suggested topics. |
| Step 4: First Draft | "Finish Setup" button | `wp_ajax_acb_wizard_complete` | `acb_wizard_nonce` / `manage_options` | Sets an option to mark onboarding as complete and redirects to the cockpit. |
| **Content Cockpit** (`/wp-admin/admin.php?page=acb-cockpit`) | | | | |
| Dashboard Widget | "Generate Now" button (`#acb-quick-generate-btn`) | `wp_ajax_acb_quick_generate` | `acb_cockpit_nonce` / `manage_options` | Creates a new draft post from the provided topic. Sets a transient for status. |
| **Content Planner** (`/wp-admin/admin.php?page=acb-planner`) | | | | |
| Add/Edit Modal | "Save Item" button | POST to page, `acb_action` = `add_item` or `update_item` | `acb_planner_nonce` / `manage_options` | Creates or updates a content plan item in the database. (JS submits via AJAX and reloads). |
| Planner Table | "Delete" button | POST to page, `acb_action` = `delete_item` | `acb_planner_nonce` / `manage_options` | Deletes a content plan item after a JS `confirm()`. |
| Planner Table | "Generate Now" button | POST to page, `acb_action` = `generate_now` | `acb_planner_nonce` / `manage_options` | Runs the full generation pipeline for the specified topic. **High-risk synchronous request.** |
| **Plugin Settings** (inferred from `assets/js/admin.js`) | | | | |
| Settings Page | "Run Now" button (`#acb-manual-run`) | `wp_ajax_acb_manual_run` | `acbAdmin.nonce` / `manage_options` | Triggers a manual generation run. Uses a separate AJAX call (`acb_get_run_status`) to poll for status. |
| Settings Page | "Test Connection" button (`#acb-test-connection`) | `wp_ajax_acb_test_connection` | `acbAdmin.nonce` / `manage_options` | Tests the connection to the configured LLM provider. |
| Settings Page | "Run Diagnostics" button (`#acb-debug-test`) | `wp_ajax_acb_debug_test` | `acbAdmin.nonce` / `manage_options` | Runs a series of diagnostic checks. |
| **AEO Optimizer** (`/wp-admin/admin.php?page=acb-optimizer`) | | | | |
| Content Gaps Tab | "Analyze" button (`#acb-run-gap-analysis`) | `wp_ajax_acb_gap_analysis` | `acbCockpitNonce` / `manage_options` | Fetches a competitor URL and analyzes it for content gaps. |
| Content Gaps Tab | "Scan Now" button (`#acb-scan-existing-btn`) | `wp_ajax_acb_scan_existing_content` | `acbGapNonce` / `manage_options` | Scans all existing posts to find optimization opportunities. |
| **Post Edit Screen** (inferred from `assets/js/aeo-admin.js`) | | | | |
| AEO Meta Box | "Generate TL;DR" button | `wp_ajax_acb_aeo_generate_tldr` | `acbAeoFaq.nonce` / `manage_options` | Generates a "Too Long; Didn't Read" summary for the post. |
| AEO Meta Box | "Generate FAQs" button | `wp_ajax_acb_aeo_generate_faq` | `acbAeoFaq.nonce` / `manage_options` | Generates a set of FAQs based on the post content, overwriting existing ones. |
| AEO Meta Box | FAQ Editor (various controls) | Client-side only | N/A | Manipulates a JSON string in a hidden textarea, which is saved with the post. |

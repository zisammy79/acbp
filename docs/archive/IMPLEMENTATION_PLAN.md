# Archived - canonical: docs/dev/ENGINEERING_HISTORY.md
# This file is kept for history only.

# Implementation Plan — NOW Items

**Scope:** N1–N4 from RISK_MITIGATION_PLAN.md
**Constraint:** Minimal diffs, no refactors, no new features

---

## Step 1: N2 — Add `set_time_limit()` to Planner Generate Now

**Why first:** Smallest change, zero risk, unblocks confidence in remaining edits.

**File:** `includes/admin/class-content-planner-page.php`

**Edit:** Inside `handle_generate_now()`, immediately after the capability check, add:
```php
if ( function_exists( 'set_time_limit' ) ) {
    set_time_limit( 300 );
}
```

**Verify:**
```bash
php -l includes/admin/class-content-planner-page.php
```

---

## Step 2: N1 — Sanitize AJAX error messages (9 edits across 5 files)

**Edit pattern A (7 instances):** Replace raw `$e->getMessage()` with log + generic message.

| # | File | Line | Handler | Generic message |
|---|------|------|---------|-----------------|
| 1 | `includes/admin/class-acb-content-cockpit.php` | 849 | `ajax_quick_generate` | `'Content generation failed. Check the plugin logs for details.'` |
| 2 | `includes/admin/class-acb-content-cockpit.php` | 882 | `ajax_gap_analysis` | `'Gap analysis failed. Check the plugin logs for details.'` |
| 3 | `includes/admin/class-acb-onboarding-wizard.php` | 627 | `ajax_generate_draft` | `'Draft generation failed. Check the plugin logs for details.'` |
| 4 | `autonomous-content-bot.php` | 2106 | `handle_social_post_action` | `'Social posting failed. Check the plugin logs for details.'` |
| 5 | `autonomous-content-bot.php` | 2161 | `handle_promote_to_social` | `'Social promotion failed. Check the plugin logs for details.'` |
| 6 | `includes/aeo/class-aeo-admin.php` | 4628 | `ajax_scan_existing_content` | `'Content scan failed. Check the plugin logs for details.'` |

Each becomes:
```php
acb_log( 'error', 'handler_name failed: ' . $e->getMessage() );
wp_send_json_error( array( 'message' => __( 'Generic message here.', 'autonomous-content-bot' ) ) );
```

**Edit pattern B (1 instance — wizard test API):**

| # | File | Line | Handler |
|---|------|------|---------|
| 7 | `includes/admin/class-acb-onboarding-wizard.php` | 515 | `ajax_test_api` |

Keep connection-test errors user-visible (they're expected UX), but strip file paths:
```php
$safe_msg = wp_strip_all_tags( $e->getMessage() );
if ( strlen( $safe_msg ) > 200 ) {
    $safe_msg = substr( $safe_msg, 0, 200 ) . '...';
}
wp_send_json_error( array( 'message' => $safe_msg ) );
```

**Edit pattern C (2 instances — AEO FAQ):**

| # | File | Line | Handler |
|---|------|------|---------|
| 8 | `includes/aeo/class-aeo-faq.php` | 350 | `generate_faq_for_post` |
| 9 | `includes/aeo/class-aeo-faq.php` | 493 | `generate_tldr_for_post` |

Replace concatenated strings:
```php
// Line 350: was 'Failed to generate FAQs: ' . $e->getMessage()
acb_log( 'error', 'FAQ generation failed: ' . $e->getMessage() );
wp_send_json_error( __( 'Failed to generate FAQs. Check the plugin logs for details.', 'autonomous-content-bot' ), 500 );

// Line 493: was 'Failed to generate TL;DR: ' . $e->getMessage()
acb_log( 'error', 'TL;DR generation failed: ' . $e->getMessage() );
wp_send_json_error( __( 'Failed to generate summary. Check the plugin logs for details.', 'autonomous-content-bot' ), 500 );
```

**Verify:**
```bash
php -l includes/admin/class-acb-content-cockpit.php
php -l includes/admin/class-acb-onboarding-wizard.php
php -l autonomous-content-bot.php
php -l includes/aeo/class-aeo-admin.php
php -l includes/aeo/class-aeo-faq.php
```

---

## Step 3: N3 — Wrap FAQ JSON.parse calls in try-catch

**File:** `assets/js/aeo-admin.js`

**Edit:** Find each bare `JSON.parse(...)` call and wrap it. There are 4 instances at approximately lines 125, 144, 166, and in AJAX success handlers.

**Pattern:**
```javascript
// Before:
var currentFaqs = JSON.parse($faqJsonInput.val() || '[]');

// After:
var currentFaqs;
try {
    currentFaqs = JSON.parse($faqJsonInput.val() || '[]');
} catch (e) {
    currentFaqs = [];
    console.warn('ACB: Could not parse FAQ data, resetting.');
}
```

**Verify:** No PHP lint needed (JS file). Manual check: paste malformed JSON into textarea, confirm editor loads with empty list instead of crashing.

---

## Step 4: N4 — Update QA_REPORT.md

**File:** `QA_REPORT.md`

**Edits:**
1. **R6.2 row** (line ~409): Change `**FAIL** (pre-existing bug)` to `**PASS**`. Update evidence to note chat() boundary normalization fix.

2. **R6.2 Failure Analysis** (lines ~412-413): Replace with:
   ```
   **R6.2 Fix Applied:** chat() boundary in class-llm-client.php now normalizes
   string arguments to messages array. The orchestrator's call convention
   chat($system, $user) is handled transparently.
   ```

3. **R7.11** (line ~429): Remove "(backward-compat)" note. Update to confirm canonical `page=acb-optimizer&subtab=review` URL.

4. **Summary table** (line ~458): Change `47 PASS, 1 FAIL (pre-existing bug)` to `48 PASS, 0 FAIL`.

5. **Known Issues** (lines ~460-464):
   - Remove issue 1 (review workflow legacy redirects — fixed)
   - Remove issue 2 (gap analysis orchestrator bug — fixed)
   - Add new section noting N1–N3 hardening applied with this release

---

## Step 5: Final verification

```bash
# Lint all modified PHP files
php -l includes/admin/class-content-planner-page.php
php -l includes/admin/class-acb-content-cockpit.php
php -l includes/admin/class-acb-onboarding-wizard.php
php -l autonomous-content-bot.php
php -l includes/aeo/class-aeo-admin.php
php -l includes/aeo/class-aeo-faq.php

# Verify no regressions in chat() normalization
grep -n 'function chat' includes/class-llm-client.php

# Verify review redirects are canonical
grep -n 'acb-aeo-review-queue' includes/aeo/class-review-workflow.php
# Expected: 0 matches (all replaced)

# Verify no raw getMessage() in AJAX error responses
grep -rn 'wp_send_json_error.*getMessage' includes/ autonomous-content-bot.php
# Expected: 0 matches
```

---

## Rollback

All changes are additive guards (log lines, try-catch, set_time_limit). To rollback:
- Revert each file to its pre-edit state via `git checkout -- <file>`
- No database migrations, no option changes, no new files created

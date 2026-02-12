# Risk Mitigation Plan

**Source:** docs/governance/DISCOVERY_ACTION_MAP_v2.md, docs/governance/COPY_AUDIT_v2.md, docs/governance/RISK_LIST_v2.md (Gemini audit)
**Validated against:** Actual codebase on 2026-02-11
**Scope:** Minimal-diff hardening; no new features

---

## Status of Previously Identified Fixes

| Item | Status | Notes |
|------|--------|-------|
| LLM Client `chat()` TypeError | **ALREADY FIXED** | `class-llm-client.php:285` — string normalization implemented |
| Review workflow legacy redirects | **ALREADY FIXED** | `class-review-workflow.php:512,540,567` — all 3 now use `page=acb-optimizer&subtab=review` |
| docs/project/QA_REPORT.md reflects fixes | **STALE** | Still shows 47/48 PASS; needs update to 48/48 |

---

## NOW — Must-fix before release

### N1. Sanitize AJAX error messages (information disclosure)

**Risk:** 9 `wp_send_json_error` calls pass raw `$e->getMessage()` to the frontend, leaking internal paths, provider names, class names, and error chains (OWASP A01:2021 — Broken Access Control / Information Disclosure).

**Impact:** Medium-High. Authenticated users only (all handlers have `current_user_can`), but any admin-level user sees internal architecture details.

**Files & lines:**

| # | File | Line(s) | Handler |
|---|------|---------|---------|
| 1 | `includes/admin/class-acb-content-cockpit.php` | 849 | `ajax_quick_generate()` |
| 2 | `includes/admin/class-acb-content-cockpit.php` | 882 | `ajax_gap_analysis()` |
| 3 | `includes/admin/class-acb-onboarding-wizard.php` | 515 | `ajax_test_api()` |
| 4 | `includes/admin/class-acb-onboarding-wizard.php` | 627 | `ajax_generate_draft()` |
| 5 | `autonomous-content-bot.php` | 2106 | `handle_social_post_action()` |
| 6 | `autonomous-content-bot.php` | 2161 | `handle_promote_to_social()` |
| 7 | `includes/aeo/class-aeo-admin.php` | 4628 | `ajax_scan_existing_content()` |
| 8 | `includes/aeo/class-aeo-faq.php` | 350 | `generate_faq_for_post()` |
| 9 | `includes/aeo/class-aeo-faq.php` | 493 | `generate_tldr_for_post()` |

**Patch approach:** For each instance, replace:
```php
wp_send_json_error( array( 'message' => $e->getMessage() ) );
```
with:
```php
acb_log( 'error', 'Handler_name failed: ' . $e->getMessage() );
wp_send_json_error( array( 'message' => __( 'An unexpected error occurred. Check the plugin logs for details.', 'autonomous-content-bot' ) ) );
```

Exception: For `ajax_test_api()` (wizard line 515), keep a user-friendly version of the message since API connection test errors are expected and informative (e.g., "Invalid API key"). Use a whitelist approach:
```php
$safe_msg = ( strpos( $e->getMessage(), 'API' ) !== false || strpos( $e->getMessage(), 'key' ) !== false )
    ? $e->getMessage()
    : __( 'Connection test failed. Check plugin logs.', 'autonomous-content-bot' );
```

**Acceptance criteria:**
- [ ] All 9 instances replaced
- [ ] `php -l` passes on all 5 files
- [ ] AJAX error responses contain generic message (no file paths, class names, or stack traces)
- [ ] Real errors logged via `acb_log()` for debugging
- [ ] Wizard "Test" button still shows useful API errors (invalid key, rate limit)

**Backward-compat:** None required. Error message format (`{message: string}`) unchanged; only content differs.

---

### N2. Add `set_time_limit()` to Planner "Generate Now"

**Risk:** `class-content-planner-page.php` `handle_generate_now()` triggers a full 16-agent pipeline via synchronous POST with no `set_time_limit()`. Default PHP timeout (~30s) will kill the process mid-pipeline on most hosts, leaving orphaned state.

**Impact:** High probability of user-visible failure on standard hosting.

**File:** `includes/admin/class-content-planner-page.php`, inside `handle_generate_now()` (around line 250)

**Patch approach:** Add one line at the top of the handler, matching the pattern used in `ajax_quick_generate()`:
```php
if ( function_exists( 'set_time_limit' ) ) {
    set_time_limit( 300 );
}
```

**Acceptance criteria:**
- [ ] `set_time_limit(300)` present in `handle_generate_now()`
- [ ] `php -l` passes
- [ ] "Generate Now" button completes without PHP timeout on test site

**Backward-compat:** None. `set_time_limit` is guarded by `function_exists`.

---

### N3. Wrap FAQ `JSON.parse` calls in try-catch

**Risk:** 4 `JSON.parse()` calls in `assets/js/aeo-admin.js` lack error handling. Malformed JSON in the hidden textarea crashes the FAQ editor silently, preventing saves.

**Impact:** Medium. Data loss possible if editor breaks mid-edit. Editor becomes non-functional.

**File:** `assets/js/aeo-admin.js`, lines 125, 144, 166, and AJAX response handling

**Patch approach:** Wrap each `JSON.parse()` in try-catch, falling back to empty array:
```javascript
try {
    var currentFaqs = JSON.parse($faqJsonInput.val() || '[]');
} catch (e) {
    var currentFaqs = [];
    console.warn('ACB: Invalid FAQ JSON, resetting to empty list.');
}
```

**Acceptance criteria:**
- [ ] All 4 `JSON.parse` calls wrapped in try-catch
- [ ] Malformed textarea value results in empty FAQ list (not a crash)
- [ ] Console warning logged for debugging

**Backward-compat:** None. Behavior unchanged for valid JSON.

---

### N4. Update docs/project/QA_REPORT.md to reflect already-applied fixes

**Risk:** Report is stale — shows 47/48 PASS but both fixes (chat() normalization, review redirects) are already in the code.

**File:** `docs/project/QA_REPORT.md`

**Patch approach:**
- R6.2: Change from FAIL to PASS, note the chat() boundary fix
- R7.11: Remove "(backward-compat)" note, confirm canonical URL
- Summary: Update to 48/48 PASS
- Known Issues: Remove items 1 and 2 as resolved; add new known issues from this plan

**Acceptance criteria:**
- [ ] Summary shows 48/48 runtime PASS
- [ ] Known Issues section updated

---

## NEXT — Scheduled hardening (post-release)

### X1. Encrypt API keys at rest

**Risk:** API keys stored plaintext in `wp_options` (`acb_settings`). Database compromise exposes all keys.

**Impact:** High security risk, but requires careful migration and testing.

**Files:** `class-acb-onboarding-wizard.php` (save), `autonomous-content-bot.php` (save), `class-llm-client.php` (read)

**Approach:** Encrypt with `sodium_crypto_secretbox` using `wp_salt('auth')` as key material. Add transparent decrypt on read. Migration: auto-encrypt on first read if plaintext detected.

**Backward-compat:** Must handle existing plaintext keys during upgrade (detect + migrate).

---

### X2. Convert Planner "Generate Now" to async AJAX

**Risk:** Even with `set_time_limit(300)`, the synchronous POST blocks the browser with no progress feedback. User may close tab, causing orphaned state.

**Impact:** UX degradation on any long generation.

**Files:** `class-content-planner-page.php`, `assets/js/admin.js`

**Approach:** Convert form POST to AJAX call using the same transient-based polling pattern as `ajax_quick_generate()` in the Cockpit.

**Backward-compat:** Form fallback for JS-disabled browsers (progressive enhancement).

---

## LATER — Architectural changes

### L1. Dashboard query performance caching

**Risk:** `get_impact_data()` and content scan queries scan entire `posts`/`postmeta` tables. Slow on large sites.

**Approach:** Cache results in transients with 1-hour expiry. Invalidate on post save/delete hooks.

### L2. Consolidate model lists (JS ↔ PHP)

**Risk:** `admin.js` lines 255-288 duplicate the model list from `class-acb-onboarding-wizard.php` lines 413-455. Adding a model requires editing both files.

**Approach:** Use `wp_localize_script` to pass models from PHP to JS on the settings page, matching the wizard's existing pattern.

### L3. Internationalize hardcoded JS strings

**Risk:** Multiple English strings in `admin.js` are not translatable (from docs/governance/COPY_AUDIT_v2.md).

**Approach:** Move strings into `acbAdmin.strings` via `wp_localize_script`, matching the `aeo-admin.js` pattern.

# QA Protocol — ACB v2.1.0

**Branch:** `release/v2.1.0-qa-ready`
**Date:** 2026-02-20
**Inputs:** `UI_ACTION_MAP.md`, `COVERAGE_PROOF.md`, `COPY_STRING_REPORT.md`, `WIZARD_FEASIBILITY.md`, `QA_REPORT.md`, `USER_JOURNEY.md`

---

## Prerequisites

- WordPress 6.x installed locally
- PHP 8.1+
- Plugin activated in `wp-admin/plugins.php`
- At least one valid LLM API key (OpenAI, Anthropic, or Google)
- At least 2 published posts (for scan/gap analysis)
- Browser developer console open for JS error monitoring
- `wp-config.php` has `define('WP_DEBUG', true);` and `define('WP_DEBUG_LOG', true);`

---

## Pre-QA: CLI Verification

Run these before manual testing.

```bash
# 1. PHP Lint — all files modified in v2.1.0
php -l includes/aeo/class-content-gap-analyzer.php
php -l includes/aeo/class-aeo-admin.php
php -l includes/admin/class-content-planner-page.php
php -l includes/agents/class-social-promotion-agent.php
php -l includes/admin/class-acb-onboarding-wizard.php
php -l autonomous-content-bot.php
# EXPECT: No syntax errors detected (6/6)

# 2. Version bump
grep -n "ACB_VERSION" autonomous-content-bot.php
# EXPECT: '2.1.0'

# 3. Discovery scan includes pages
grep -n "post_type" includes/aeo/class-content-gap-analyzer.php | grep page
# EXPECT: array( 'post', 'page' )

# 4. Per-page AEO score
grep -n "compute_page_score" includes/aeo/class-content-gap-analyzer.php
# EXPECT: method definition + call site

# 5. Keywords tab removed from Settings
grep -c "llm_keywords" autonomous-content-bot.php
# EXPECT: 2 hits max (sanitizer + default only, no tab/section/render)

# 6. Recommended Topics on Planner
grep -n "Recommended Topics" includes/admin/class-content-planner-page.php
# EXPECT: heading string present

# 7. Promotion handlers use correct constructor
grep -n "ACB_LLM_Client" includes/aeo/class-aeo-admin.php | grep -i "preview\|promote"
# EXPECT: lines in ajax_preview and ajax_manual_promote

# 8. Public wrapper methods exist
grep -n "function generate_preview_for_post\|function promote_post" includes/agents/class-social-promotion-agent.php
# EXPECT: 2 public method definitions

# 9. Snippet storage
grep -n "_acb_promotion_snippets" includes/aeo/class-aeo-admin.php
# EXPECT: update_post_meta call

# 10. socialEnabled localized
grep -n "socialEnabled" autonomous-content-bot.php
# EXPECT: present in wp_localize_script

# 11. Promotion Pack fallback
grep -n "Promotion Pack" assets/js/admin.js
# EXPECT: heading string present

# 12. Copy fixes applied
grep -n "an available FAQ set" includes/aeo/class-aeo-admin.php
# EXPECT: match (not "first available")
grep -n "AIzaSyC" includes/admin/class-acb-onboarding-wizard.php
# EXPECT: placeholder includes example
grep -n "before publishing" includes/aeo/class-aeo-admin.php
# EXPECT: match in review workflow disabled message

# 13. No debug output
grep -rn "var_dump\|print_r\|error_log.*debug" \
  includes/aeo/class-content-gap-analyzer.php \
  includes/admin/class-content-planner-page.php \
  includes/agents/class-social-promotion-agent.php \
  includes/aeo/class-aeo-admin.php
# EXPECT: 0 matches

# 14. No orphan AJAX registrations
grep -c "add_action.*wp_ajax" includes/aeo/class-aeo-admin.php
grep -c "add_action.*admin_post" includes/aeo/class-aeo-admin.php
# Cross-reference: all registered actions have handler methods

# 15. Wizard step count
grep -c "render_step_" includes/admin/class-acb-onboarding-wizard.php
# EXPECT: 8

# 16. All handlers registered with nonce + cap check
grep -n "acb_save_discovery_keywords\|acb_recheck_quality\|acb_preview_promotion\|acb_manual_promote" includes/aeo/class-aeo-admin.php
# EXPECT: Each appears in constructor (admin_post/wp_ajax) AND in handler method
```

---

## Manual Admin QA Steps

### QA Path 1: Fresh Install Wizard (8 Steps)

**Precondition:** Delete `acb_onboarding_completed` option.

| # | Action | Expected Result |
|---|--------|-----------------|
| 1.1 | Navigate to `?page=acb-cockpit` | Redirected to `?page=acb-onboarding` |
| 1.2 | Complete all 8 steps | Each step loads, saves, and advances |
| 1.3 | Click "Finish Setup" | `acb_onboarding_completed` set to true |
| 1.4 | Redirect after completion | Goes to `?page=acb-optimizer&subtab=gaps&first_scan=1` |
| 1.5 | Scan auto-triggers | Spinner appears, results load automatically |

### QA Path 2: Discovery Hub

| # | Action | Expected Result |
|---|--------|-----------------|
| 2.1 | Navigate to `?page=acb-optimizer&subtab=gaps` | AEO Readiness Score card + Top Issues list visible |
| 2.2 | Click "Scan Now" | Results include both posts and pages; Score column visible with color coding |
| 2.3 | Inspect scan results table | Columns: Title, Keywords, AEO Questions, Priority, Impact, **Score** |
| 2.4 | Save keywords in sidebar editor | Success redirect with `?status=keywords_saved` |
| 2.5 | Inspect Branch CTA | Two buttons: "Optimize Existing Content" → quality, "Generate New Content" → planner |

### QA Path 3: Content Planner + Recommendations

| # | Action | Expected Result |
|---|--------|-----------------|
| 3.1 | Navigate to `?page=acb-planner` | Planner table + stat cards visible |
| 3.2 | Inspect below table | "Recommended Topics" section with up to 6 cards (or hidden if no suggestions) |
| 3.3 | Inspect recommendation card | Topic, rationale, impact estimate, confidence label |
| 3.4 | Click "Add to Planner" on a card | Item appears in planner table |
| 3.5 | Inspect Settings page | NO "LLM Keywords" tab in tab bar |

### QA Path 4: Review Gate

| # | Action | Expected Result |
|---|--------|-----------------|
| 4.1 | Navigate to `?page=acb-optimizer&subtab=review` | Review Queue with pending posts |
| 4.2 | Click on a post to review | Single post review page loads |
| 4.3 | Inspect improvement suggestions | Checklist of actionable items based on quality errors |
| 4.4 | Click "Re-check Quality" (revision_requested only) | Quality score re-evaluated, notice shown |
| 4.5 | Click "Approve" | JavaScript confirm dialog: "Publish this post now?" |
| 4.6 | Confirm approval | Post published, redirect with success notice |

### QA Path 5: Promotion + Promotion Pack

| # | Action | Expected Result |
|---|--------|-----------------|
| 5.1 | On review page, click "Generate Promotion Snippets" | Snippet cards rendered without fatal error |
| 5.2 | Inspect snippet cards | Platform name, snippet text, character count, Copy button |
| 5.3 | Check post meta | `_acb_promotion_snippets` meta value present |
| 5.4 | With `enable_social_promotion` OFF | "Promotion Pack" label + copy instructions (no Send button) |
| 5.5 | With `enable_social_promotion` ON | "Send to Social Media" button shown |
| 5.6 | Click "Send to Social Media" | Posts to configured platforms, per-platform status shown |

### QA Path 6: URL Backward Compatibility

| # | URL | Expected |
|---|-----|----------|
| 6.1 | `?page=acb-aeo-content-gaps` | Content Gaps page renders |
| 6.2 | `?page=acb-aeo-review-queue` | Review Queue renders |
| 6.3 | `?page=acb-aeo-quality-gate` | Quality Gate renders |
| 6.4 | `?page=autonomous-content-bot` | Settings page renders (legacy) |
| 6.5 | `?page=acb_planner` | Planner renders (legacy underscore) |

### QA Path 7: Edge Cases

| # | Scenario | Expected |
|---|----------|----------|
| 7.1 | Discovery scan with no published posts | "No posts found" message, no JS error |
| 7.2 | Planner with no gap suggestions | Recommended Topics section hidden |
| 7.3 | Promotion snippets with social disabled | Promotion Pack fallback shown |
| 7.4 | Re-check Quality on trashed post | Graceful error message |
| 7.5 | Browser console during all QA paths | No JS errors logged |

---

## Sign-Off

| Tester | Date | Result | Notes |
|--------|------|--------|-------|
| | | | |

# Archived - canonical: docs/dev/ENGINEERING_HISTORY.md
# This file is kept for history only.

# Copy Tweaks — ACB Plugin Phase 9

**Date:** 2026-02-10
**Scope:** Minimal fixes only. All `__()` / `esc_html_e()` wrappers preserved.

---

## Branding Assessment

Three names are used intentionally in different contexts — no standardization needed:

| Name | Context | Files |
|------|---------|-------|
| "Autonomous Content Bot" | Plugin Name header, formal contexts | `autonomous-content-bot.php:3,1346` |
| "Content AI" | Admin menu label, cockpit heading | `autonomous-content-bot.php:321`, `class-acb-content-cockpit.php:117` |
| "Content Bot" | Wizard, friendly short name, logs | `class-acb-onboarding-wizard.php:112,246`, `autonomous-content-bot.php:1489` |

**Decision:** No changes. Pattern is consistent within each context.

---

## Changes Applied

### 1. Arrow symbols in impact card CTAs

The `→` character in CTA link text is a visual navigation cue. These are consistently used across all 4 impact card CTAs, so they form a deliberate pattern. However, the arrow is part of the translatable string, which means translators must include it — moving it outside the `__()` wrapper is cleaner.

| # | File:Line | Before | After | Reason |
|---|-----------|--------|-------|--------|
| 1 | `class-acb-content-cockpit.php:208` | `__( 'Add schema markup →' )` | `__( 'Add schema markup' ) . ' →'` | Arrow outside translatable string |
| 2 | `class-acb-content-cockpit.php:225` | `__( 'Refresh stale content →' )` | `__( 'Refresh stale content' ) . ' →'` | Arrow outside translatable string |
| 3 | `class-acb-content-cockpit.php:242` | `__( 'Improve linking →' )` | `__( 'Improve linking' ) . ' →'` | Arrow outside translatable string |
| 4 | `class-acb-content-cockpit.php:258` | `__( 'Review quality gate →' )` | `__( 'Review quality gate' ) . ' →'` | Arrow outside translatable string |

### 2. Workflow banner dynamic CTA arrow

| # | File:Line | Before | After | Reason |
|---|-----------|--------|-------|--------|
| 5 | `class-acb-content-cockpit.php:189` | `<?php echo esc_html( $impact_data['next_action']['label'] ); ?> →` | *(no change)* | Arrow is already outside the translatable string — correct pattern |

**No change needed** — already correct.

---

## Strings Reviewed (No Change Needed)

These were audited and found to be clear, specific, and properly localized:

| File:Line | String | Verdict |
|-----------|--------|---------|
| cockpit:268 | "Scan existing content or analyze competitors to find keyword gaps and new topic ideas." | Clear, action-specific |
| cockpit:283 | "Generate an article instantly from a topic." | Clear |
| cockpit:310 | "No active generation. Ready to create content." | Clear |
| cockpit:418 | "No generated articles yet. Use Quick Generate to create your first!" | Clear, action-oriented |
| cockpit:455 | "Automatically share new articles to social media after publishing." | Clear |
| planner:56 | "Be specific - better topics lead to better articles." | Clear, helpful |
| planner:73 | "Additional context for the AI when generating this content." | Clear |
| planner:106 | "No planned content items. Click \"Add New\" to create one." | Clear, action-oriented |
| aeo-admin:4532 | "Analyze your published posts to find missing SEO keywords and AEO question opportunities." | Clear, specific |
| aeo-admin:4543 | "Enter a competitor URL to discover topics and keywords they cover that you might be missing." | Clear, specific |
| wizard:98 | "Complete the quick setup wizard to start generating AI-powered content." | Clear |

---

## Total Changes: 4

All changes are mechanical (moving `→` outside translatable strings). No content rewrites, no branding changes, no new strings added.

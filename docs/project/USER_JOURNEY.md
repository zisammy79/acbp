# User Journey — Autonomous Content Bot

**Date:** 2026-02-10
**Version:** 1.1.0

---

## Journey Overview

```
┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐
│  1.Setup │───>│2.Discover│───>│  3.Plan  │───>│4.Generate│───>│5.Optimize│───>│6.Promote │
│  Wizard  │    │  Gaps    │    │ Planner  │    │ Pipeline │    │   AEO    │    │  Social  │
└──────────┘    └──────────┘    └──────────┘    └──────────┘    └──────────┘    └──────────┘
     │               │               │               │               │               │
  API key        Scan posts      Add items       Quick Gen       Schema, FAQ      Twitter,
  + models       + Competitor    + dates         or Planner      Voice, Quality   LinkedIn
                 gap analysis    + notes         "Gen Now"       llms/humans.txt  auto-share
```

---

## Step 1: Setup (Onboarding Wizard)

### Evidence
- **File:** `includes/admin/class-acb-onboarding-wizard.php`
- **Auto-redirect:** `maybe_redirect_to_wizard()` (line 38) checks `get_option('acb_onboarding_completed')` — if false and user visits any ACB page, redirects to wizard
- **Skip condition:** If any API key is already set (line 91), the onboarding notice is suppressed
- **4-step wizard:** Step indicator rendered at lines 114-117

### URL
`admin.php?page=acb-onboarding` (auto-redirect on first plugin page visit)

### Pre-conditions
- Plugin activated
- No API key configured yet

### Actions
| Action | Trigger | Handler |
|--------|---------|---------|
| Test API key | `.acb-test-api` button | AJAX `acb_wizard_test_api` (line 28) |
| Save step | `.acb-wizard-save` button | AJAX `acb_wizard_save_step` (line 29) |
| Get models for provider | Provider dropdown change | AJAX `acb_wizard_get_models` (line 32) |
| Generate test draft | `.acb-generate-draft` button | AJAX `acb_wizard_generate_draft` (line 30) |
| Complete wizard | `.acb-complete-wizard` button | AJAX `acb_wizard_complete` (line 31) → redirects to `?page=acb-cockpit` |

### Happy Path
1. Activate plugin → auto-redirect to wizard
2. Step 1 (Welcome): Read intro → click "Continue"
3. Step 2 (API Keys): Select provider, enter API key, click "Test" → success indicator
4. Step 3 (Models): Select power/speed models → click "Continue"
5. Step 4 (Test): Click "Generate First Draft" (optional) → view result → click "Go to Dashboard"
6. → Dashboard loads

### Failure Paths
| Condition | Error Message | Source |
|-----------|--------------|--------|
| Invalid API key | Test returns error via AJAX | `ajax_test_api()` |
| No published posts for draft | "No published posts found" | wizard line 583 |
| LLM request fails | Error message from LLM provider | `ajax_generate_draft()` |

---

## Step 2: Discover (Content Gaps)

### Evidence
- **File:** `includes/aeo/class-aeo-admin.php` → `render_content_gaps_page()` (Content Gaps subtab)
- **File:** `includes/aeo/class-content-gap-analyzer.php` → `scan_existing_content()`, `get_suggestions()`
- **Scan AJAX:** `ajax_scan_existing_content()` at line 4609, registered at line 55
- **Gap analysis AJAX:** `ajax_gap_analysis()` in `class-acb-content-cockpit.php:28`

### URLs
- `admin.php?page=acb-optimizer&subtab=gaps`

### Entry Points
| Entry | Location | Evidence |
|-------|----------|---------|
| Workflow banner "Discover" | Dashboard | `class-acb-content-cockpit.php:159` |
| "Find Keyword Gaps" button | Dashboard Discover CTA card | `class-acb-content-cockpit.php:269-271` |
| Optimizer → Content Gaps subtab | Optimizer page | subtab_groups at line 515 |

### Actions
| Action | Trigger | Handler | Nonce |
|--------|---------|---------|-------|
| Scan existing content | `#acb-scan-existing-btn` | AJAX `acb_scan_existing_content` | `acb_scan_existing_nonce` (line 4553/4610) |
| Competitor gap analysis | `#acb-run-gap-analysis` | AJAX `acb_gap_analysis` | `acb_cockpit_nonce` (line 4554) |
| Refresh gap suggestions | Form submit | `handle_refresh_content_gaps()` | `acb_refresh_content_gaps` (line 4398/4567) |
| Import GSC queries | Form submit | `handle_import_gsc_queries()` | `acb_import_gsc_queries` (line 4488/4582) |
| Clear GSC queries | Form submit | `handle_clear_gsc_queries()` | `acb_clear_gsc_queries` (line 4508/4598) |

### Phase 12 Additions
- Optional Google Ads Keyword Intelligence enriches gap outputs with volume/competition when enabled.

### Happy Path
1. Click "Find Keyword Gaps" on Dashboard (or workflow banner "Discover")
2. Content Gaps page loads with existing gap suggestions
3. Click "Scan Now" → spinner → results table with: Post title, Suggested Keywords, AEO Questions, Priority badge
4. Enter competitor URL → click "Analyze" → topics and keyword tags displayed
5. → User identifies gaps and proceeds to Plan step

### Completion + Next CTA
- **Completion:** Scan results table and/or competitor gap results are rendered.
- **Next CTA:** "Plan These Topics →" (scan results) and "Add to Planner →" (competitor gaps).

### Failure Paths
| Condition | Error Message | Source |
|-----------|--------------|--------|
| No published posts | "No published posts found to scan." | `class-aeo-admin.php:4623` |
| LLM unavailable | Falls back to rule-based analysis | `class-content-gap-analyzer.php` |
| Empty competitor URL | Alert: "Please enter a competitor URL." | `admin.js:360-361` (JS validation) |
| Invalid competitor URL | AJAX error message | `ajax_gap_analysis()` |

---

## Step 3: Plan (Content Planner)

### Evidence
- **File:** `includes/admin/class-content-planner-page.php`
- **Nonce:** `acb_planner_action` / `acb_planner_nonce` (lines 45, 141, 153, 214, 217)
- **ThickBox modal:** lines 43-82
- **AJAX submit:** lines 191-206

### URL
`admin.php?page=acb-planner`

### Entry Points
| Entry | Location | Evidence |
|-------|----------|---------|
| Workflow banner "Plan" | Dashboard | `class-acb-content-cockpit.php:160` |
| "Planner" tab | Nav tabs | `class-acb-content-cockpit.php:99` |
| "View Planner" button | Dashboard Planner Stats widget | `class-acb-content-cockpit.php:347` |

### Actions
| Action | Trigger | Handler |
|--------|---------|---------|
| Add item | "Add New" button → ThickBox modal → AJAX submit | `handle_actions()` case `add_item` (line 227) |
| Edit item | "Edit" button → ThickBox modal pre-filled → AJAX submit | `handle_actions()` case `update_item` (line 231) |
| Delete item | "Delete" button → confirm dialog → form submit | `handle_actions()` case `delete_item` (line 235) |
| Generate Now | "Generate Now" button → form submit | `handle_generate_now()` (line 245) |

### Phase 12 Additions
- Trend column (↑/→/↓ + volume) appears when keyword intelligence is enabled.

### Happy Path
1. Click "Planner" tab or workflow banner "Plan"
2. Stats cards show: Total, Pending, Overdue, Generated
3. Click "Add New" → modal opens
4. Fill Topic, Target Date, Notes → click "Save Item"
5. Modal closes (AJAX + `tb_remove()`), page reloads, item appears in table
6. Repeat to build content calendar
7. → Click "Generate Now" on a pending item to proceed to Generate step

### Completion + Next CTA
- **Completion:** Pending count shows items ready to generate ("items ready to generate").
- **Next CTA:** Use existing "Generate Now" action per item.

### Failure Paths
| Condition | Error Message | Source |
|-----------|--------------|--------|
| Empty planner | "No planned content items. Click 'Add New' to create one." | line 106 |
| Nonce expired | "Security check failed" | line 218 |
| Save fails (AJAX) | Alert: "Save failed. Please try again." | line 204 |

---

## Step 4: Generate

### Evidence
- **Quick Generate:** `class-acb-content-cockpit.php` → inline JS at lines 469-498, AJAX `acb_quick_generate` (line 27)
- **Planner Generate Now:** `class-content-planner-page.php` → `handle_generate_now()` (line 245)
- **Manual Run (Settings):** `autonomous-content-bot.php:208` → AJAX `acb_manual_run`
- **Pre-condition check:** All 3 paths fetch a random published post: cockpit line 799, planner line 253, wizard line 576

### URLs
- Dashboard: `admin.php?page=acb-cockpit` (Quick Generate widget)
- Planner: `admin.php?page=acb-planner` (Generate Now button per item)
- Settings: `admin.php?page=acb-settings` (Manual Run button)

### Entry Points
| Entry | Location | Evidence |
|-------|----------|---------|
| Workflow banner "Generate" | Dashboard | `class-acb-content-cockpit.php:161` |
| Quick Generate widget | Dashboard | `class-acb-content-cockpit.php:278-291` |
| Planner "Generate Now" | Planner row action | `class-content-planner-page.php:139-145` |
| Manual Run button | Settings page | `autonomous-content-bot.php` |

### Pre-conditions (confirmed in code)
1. **API key configured** — Orchestrator requires API key to call LLM
2. **At least 1 published post** — All 3 generation paths check `empty($source_posts)`:
   - Cockpit: `class-acb-content-cockpit.php:806` → "No published posts available as source."
   - Planner: `class-content-planner-page.php:260-261` → "No published posts found to use as inspiration."
   - Wizard: `class-acb-onboarding-wizard.php:583`

### Actions
| Action | Trigger | Handler | Nonce |
|--------|---------|---------|-------|
| Quick Generate | `#acb-quick-generate-btn` | AJAX `acb_quick_generate` | `acb_cockpit_nonce` (line 484) |
| Generate from Planner | "Generate Now" form submit | `handle_generate_now()` | `acb_planner_action` (line 141) |
| Manual Run | `#acb-manual-run` | AJAX `acb_manual_run` | `acb_admin_nonce` (line 1277) |

### Happy Path (Quick Generate)
1. On Dashboard, enter topic in Quick Generate input
2. Click "Generate Now" → button disables, spinner shows "Running content pipeline..."
3. 16-agent pipeline runs (may take 30-120 seconds)
4. Success → green checkmark + "Edit Post" link
5. Click "Edit Post" → opens WordPress post editor with generated content

### Completion + Next CTA
- **Completion:** Post created and success message displayed.
- **Next CTA:** "Optimize with AEO →" (available on Quick Generate success and Planner success notice).

### Failure Paths
| Condition | Error Message | Source |
|-----------|--------------|--------|
| Empty topic | Alert: "Please enter a topic." | cockpit inline JS line 472 |
| No published posts | "No published posts available as source." | cockpit line 812 |
| LLM API error | Error message from provider | orchestrator |
| Timeout (>5min) | AJAX timeout error | admin.js line 134 |

---

## Step 5: Optimize (AEO)

### Evidence
- **File:** `includes/aeo/class-aeo-admin.php` — 13 render methods, 25+ form handlers
- **Subtab groups:** `class-acb-content-cockpit.php:512-534`
- **All redirects:** `$this->optimizer_url('subtab')` — 36 calls (see docs/project/QA_REPORT.md Part A, Section C)

### URL
`admin.php?page=acb-optimizer` (with `&subtab=X` for each feature)

### Entry Points
| Entry | Location | Evidence |
|-------|----------|---------|
| Workflow banner "Optimize" | Dashboard | `class-acb-content-cockpit.php:162` |
| Impact card CTAs | Dashboard | Lines 207, 224, 241, 257 |
| "Optimizer" tab | Nav tabs | `class-acb-content-cockpit.php:94` |

### Available Actions (by subtab group)

**Discover:**
| Subtab | Key Actions |
|--------|------------|
| `gaps` | Scan existing content, competitor gap analysis, refresh suggestions, import/clear GSC queries |
| `review` | Approve/reject/request revision on generated posts |

**Quality:**
| Subtab | Key Actions |
|--------|------------|
| `quality` | Configure quality gate threshold, minimum scores, auto-hold settings |
| `voice` | Save voice profile (tone, style, audience) |
| `pipeline` | Configure pipeline stages, apply presets |

**Optimize:**
| Subtab | Key Actions |
|--------|------------|
| `schema` | Configure schema markup types |
| `faq` | Create/edit/delete FAQ sets, generate FAQs via LLM |
| `organization` | Save org settings, generate About page |
| `visibility` | Save cornerstone pages, virtual robots settings |
| `llms` | Generate/edit/write llms.txt file |
| `humans` | Generate/edit/write humans.txt file |
| `performance` | Compare before/after GA4 performance for ACB content |

**Maintain:**
| Subtab | Key Actions |
|--------|------------|
| `refresh` | Scan for stale content, queue refreshes, execute refreshes, configure settings |

### Happy Path
1. Click "Optimize" in workflow banner or nav tab
2. Overview (AEO Dashboard) shows scores and feature status
3. Navigate subtab groups: Discover → Quality → Optimize → Maintain
4. Configure settings per subtab → save → redirect to same subtab with success notice
5. → Proceed to Promote step

### Completion + Next CTA
- **Completion:** AEO dashboard shows "All caught up!" banner.
- **Next CTA:** "Share Your Content →".

### Failure Paths
| Condition | Error Message | Source |
|-----------|--------------|--------|
| Form validation error | Redirect with `?status=error` query param | Various handlers |
| Unauthorized user | "Unauthorized" wp_die | Capability checks in each handler |
| Nonce expired | WordPress nonce failure | `check_admin_referer()` in each handler |

---

## Step 6: Promote (Social Sharing)

### Evidence
- **File:** `includes/admin/class-acb-content-cockpit.php` → Social Promotion widget at lines 422-462
- **Widget ID:** `#acb-promote-widget`
- **Settings check:** `$acb_options['enable_social_promotion']`, `twitter_api_key`, `linkedin_access_token` (lines 430-432)
- **Social test:** AJAX `acb_test_social_connection` (`autonomous-content-bot.php:211`)

### URL
- Dashboard scroll: `#acb-promote-widget` (on `admin.php?page=acb-cockpit`)
- Settings: `admin.php?page=acb-settings` (social configuration)

### Entry Points
| Entry | Location | Evidence |
|-------|----------|---------|
| Workflow banner "Promote" | Dashboard | `class-acb-content-cockpit.php:163` → `#acb-promote-widget` |
| Social Promotion widget | Dashboard | `class-acb-content-cockpit.php:422-462` |

### Actions
| Action | Trigger | Handler |
|--------|---------|---------|
| View social status | Load Dashboard | Widget renders automatically |
| Configure social | "Configure Social" / "Set Up Social Sharing" button | Links to `?page=acb-settings` |
| Test social connection | Settings page button | AJAX `acb_test_social_connection` |

### Phase 12 Additions
- Facebook Page and Instagram Business posting available via Meta Graph API.
- Instagram requires an image (featured image preferred; falls back to site icon).

### Happy Path (configured)
1. Click "Promote" in workflow banner → page scrolls to Social Promotion widget
2. Widget shows: "Twitter/X connected ✓", "LinkedIn connected ✓", "{N} social posts sent"
3. Click "Configure Social" → Settings page to adjust

### Completion + Next CTA
- **Completion:** Social configured and `{N} social posts sent` > 0.
- **Next CTA:** "Discover More Topics →" (loop back to Content Gaps).

### Happy Path (not configured)
1. Widget shows: "Automatically share new articles to social media after publishing."
2. Click "Set Up Social Sharing" → Settings page
3. Configure Twitter API key and/or LinkedIn access token
4. Return to Dashboard → widget now shows connected status

### Failure Paths
| Condition | Result | Source |
|-----------|--------|--------|
| No social providers configured | Setup prompt shown in widget | cockpit line 454-460 |
| Social posting disabled in settings | Widget may show unconfigured state | `enable_social_promotion` check at line 430 |

---

## Complete URL Reference

| Page | URL | File |
|------|-----|------|
| Dashboard | `admin.php?page=acb-cockpit` | `class-acb-content-cockpit.php` |
| Optimizer (Overview) | `admin.php?page=acb-optimizer` | `class-acb-content-cockpit.php` → `class-aeo-admin.php` |
| Optimizer (Content Gaps) | `admin.php?page=acb-optimizer&subtab=gaps` | `class-aeo-admin.php` |
| Optimizer (Review Queue) | `admin.php?page=acb-optimizer&subtab=review` | `class-aeo-admin.php` |
| Optimizer (Quality Gate) | `admin.php?page=acb-optimizer&subtab=quality` | `class-aeo-admin.php` |
| Optimizer (Voice) | `admin.php?page=acb-optimizer&subtab=voice` | `class-aeo-admin.php` |
| Optimizer (Pipeline) | `admin.php?page=acb-optimizer&subtab=pipeline` | `class-aeo-admin.php` |
| Optimizer (Schema) | `admin.php?page=acb-optimizer&subtab=schema` | `class-aeo-admin.php` |
| Optimizer (FAQ Sets) | `admin.php?page=acb-optimizer&subtab=faq` | `class-aeo-admin.php` |
| Optimizer (Organization) | `admin.php?page=acb-optimizer&subtab=organization` | `class-aeo-admin.php` |
| Optimizer (Visibility) | `admin.php?page=acb-optimizer&subtab=visibility` | `class-aeo-admin.php` |
| Optimizer (llms.txt) | `admin.php?page=acb-optimizer&subtab=llms` | `class-aeo-admin.php` |
| Optimizer (humans.txt) | `admin.php?page=acb-optimizer&subtab=humans` | `class-aeo-admin.php` |
| Optimizer (Content Refresh) | `admin.php?page=acb-optimizer&subtab=refresh` | `class-aeo-admin.php` |
| Planner | `admin.php?page=acb-planner` | `class-content-planner-page.php` |
| Settings | `admin.php?page=acb-settings` | `autonomous-content-bot.php` |
| Logs | `admin.php?page=acb-logs` | `autonomous-content-bot.php` |
| Onboarding Wizard | `admin.php?page=acb-onboarding` | `class-acb-onboarding-wizard.php` |

### Legacy URLs (backward-compat, still resolve)

| Legacy URL | Maps To | Hidden Page (line) |
|-----------|---------|-------------------|
| `?page=acb-aeo` | `?page=acb-optimizer` (Overview) | `class-aeo-admin.php:61` |
| `?page=acb-aeo-organization` | `?page=acb-optimizer&subtab=organization` | line 62 |
| `?page=acb-aeo-voice` | `?page=acb-optimizer&subtab=voice` | line 63 |
| `?page=acb-aeo-schema` | `?page=acb-optimizer&subtab=schema` | line 64 |
| `?page=acb-aeo-faq-sets` | `?page=acb-optimizer&subtab=faq` | line 65 |
| `?page=acb-aeo-visibility` | `?page=acb-optimizer&subtab=visibility` | line 66 |
| `?page=acb-aeo-llms-txt` | `?page=acb-optimizer&subtab=llms` | line 67 |
| `?page=acb-aeo-humans-txt` | `?page=acb-optimizer&subtab=humans` | line 68 |
| `?page=acb-aeo-quality-gate` | `?page=acb-optimizer&subtab=quality` | line 69 |
| `?page=acb-aeo-content-gaps` | `?page=acb-optimizer&subtab=gaps` | line 70 |
| `?page=acb-aeo-review-queue` | `?page=acb-optimizer&subtab=review` | line 71 |
| `?page=acb-aeo-pipeline` | `?page=acb-optimizer&subtab=pipeline` | line 72 |
| `?page=acb-aeo-content-refresh` | `?page=acb-optimizer&subtab=refresh` | line 73 |

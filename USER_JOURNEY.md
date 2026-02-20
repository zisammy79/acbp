# User Journey — Autonomous Content Bot

**Date:** 2026-02-20
**Version:** 2.1.0

---

## Journey Overview

```mermaid
flowchart LR
    A[1. Setup\nWizard] --> B[2. Discover\nHub]
    B --> C{Branch}
    C -->|Optimize existing| D[3a. Quality\nGate]
    C -->|Generate new| E[3b. Plan\n& Generate]
    E --> F[4. Review\nQueue]
    D --> F
    F -->|Revision requested| F
    F -->|Approved| G[5. Publish]
    G --> H[6. Promote\nSocial]
    H -->|Loop| B
```

```
┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐
│  1.Setup │───>│2.Discover│──┐ │ 3.Plan / │───>│4.Review  │───>│5.Publish │───>│6.Promote │
│  Wizard  │    │   Hub    │  │ │ Generate │    │  Queue   │    │          │    │  Social  │
└──────────┘    └──────────┘  │ └──────────┘    └──────────┘    └──────────┘    └──────────┘
     │               │       │       ▲               │  ▲                            │
  8 steps        AEO score   │  Planner +        Revision                        Loop back
  soft gate      Keywords    │  Quick Gen        Requested                       to Discover
  → Discovery    Impact col  │                   Re-check
                 Branch CTA──┘
                   ├─ Optimize Existing → Quality Gate
                   └─ Generate New → Planner
```

---

## Step 1: Setup (Onboarding Wizard)

**Where:** `admin.php?page=acb-onboarding`

### Soft Gate

`maybe_redirect_to_wizard()` redirects to the wizard when `get_option('acb_onboarding_completed')` is false and the user visits any of these pages:

| Gated Page Slug |
|-----------------|
| `autonomous-content-bot` |
| `acb-cockpit` |
| `acb_planner` |
| `acb-planner` |
| `acb-optimizer` |
| `acb-settings` |
| `acb-logs` |

The gate is bypassed when the user is already on `acb-onboarding`.

### 8-Step Progress Indicator

| Step | Label | Key Action |
|------|-------|------------|
| 1 | Welcome | Read intro |
| 2 | Prerequisites | Verify PHP version, WP version, memory, permalinks, cURL |
| 3 | API Keys | Select provider, enter key, test connection |
| 4 | Google | Connect Google Analytics ID + Search Console site URL |
| 5 | Brand | Set organization name/description/industry + targeted LLM keywords (dual-write to `acb_aeo_settings` and `acb_settings`) |
| 6 | Models | Select power/speed models for the chosen provider |
| 7 | Publishing | Configure post status default + social promotion preferences |
| 8 | First Draft | Generate a test draft (optional) |

### User Actions

| Action | Trigger | Handler |
|--------|---------|---------|
| Test API key | `.acb-test-api` button | AJAX `acb_wizard_test_api` |
| Save step | `.acb-wizard-save` button | AJAX `acb_wizard_save_step` |
| Get models | Provider dropdown change | AJAX `acb_wizard_get_models` |
| Generate draft | `.acb-generate-draft` button | AJAX `acb_wizard_generate_draft` |
| Complete wizard | `.acb-complete-wizard` button | AJAX `acb_wizard_complete` |

### Done When

`acb_onboarding_completed` option is set to `true`.

### Next Step

Completion redirects to: `admin.php?page=acb-optimizer&subtab=gaps&first_scan=1` (Discovery Hub with auto-scan).

---

## Step 2: Discover (Discovery Hub)

**Where:** `admin.php?page=acb-optimizer&subtab=gaps`

This is the canonical hub for content intelligence. It combines AEO readiness scoring, keyword management, content scanning, competitor analysis, and deterministic branching.

### Entry Points

| Entry | Location |
|-------|----------|
| Wizard completion redirect | Auto (with `first_scan=1`) |
| Workflow banner "Discover" | Dashboard (`class-acb-content-cockpit.php`) |
| "Find Keyword Gaps" CTA card | Dashboard |
| Optimizer subtab "Content Gaps" | Optimizer page |

### Page Layout (top to bottom)

1. **AEO Readiness Score card** — letter grade + percentage, with "View Dashboard" button, plus **Top Issues** list showing breakdown components scoring below 50%
2. **Content Suggestions table** — existing gap suggestions with columns: Topic, Keywords, Volume, AEO Questions, Priority badge, **Impact score**, **AEO Score** (per-page, color-coded)
3. **Scan Existing Content** — AJAX scan of published posts and pages, with per-page AEO score (0-100)
4. **Competitor Gap Analysis** — enter competitor URL, AJAX analysis
5. **Branching CTA** — "Choose Your Next Step" (see below)
6. **Sidebar: GSC Import** — import/clear Google Search Console queries
7. **Sidebar: Targeted LLM Keywords editor** — textarea, posts to `acb_save_discovery_keywords`, success notice on `?status=keywords_saved`

### Impact Scoring (deterministic)

Impact scores appear in two places with slightly different input signals:

| Context | Formula | Fallback |
|---------|---------|----------|
| PHP suggestions table | `min(100, round(keyword_score / 50))` | Priority map: high=80, medium=50, low=20, default=30 |
| JS scan results | `Math.min(100, Math.round(keyword_volume / 50))` | Same priority map |

- `keyword_score` (PHP) = `volume * (1 + (100 - competition) / 100)` — factors in competition
- `keyword_volume` (JS) = raw search volume from scan results — no competition factor
- Color: green (#00a32a) at >= 70, yellow (#dba617) at >= 40, red (#d63638) below 40

### Scan Details

- Queries both **posts and pages** (`post_type => array('post', 'page')`)
- Batched: 50 items per query, max 200 total (4 batches)
- Each scanned item includes a **per-page AEO score** (0-100) computed from 7 components:
  - Word count (20), Headings H2/H3 (15), Quality score from meta (20), FAQ schema (15), Freshness (10), TL;DR presence (10), Internal links (10)
- Score column in JS results: green >= 70, yellow >= 40, red < 40

### Auto-Scan Trigger

When the URL contains `first_scan=1`, `admin.js` programmatically clicks `#acb-scan-existing-btn` on page load. This fires automatically after wizard completion.

### User Actions

| Action | Trigger | Handler | Nonce |
|--------|---------|---------|-------|
| Scan existing content | `#acb-scan-existing-btn` | AJAX `acb_scan_existing_content` | `acb_scan_existing_nonce` |
| Competitor gap analysis | `#acb-run-gap-analysis` | AJAX `acb_gap_analysis` | `acb_cockpit_nonce` |
| Save keywords | Keywords editor form | `admin_post` `acb_save_discovery_keywords` | `acb_save_discovery_keywords_nonce` |
| Refresh suggestions | Form submit | `handle_refresh_content_gaps()` | `acb_refresh_content_gaps` |
| Import GSC queries | Form submit | `handle_import_gsc_queries()` | `acb_import_gsc_queries` |

### Done When

Scan results and/or competitor analysis are displayed, and keywords are saved.

### Next Step — Deterministic Branch CTA

After scanning/analysis, a "Choose Your Next Step" section presents two buttons:

| Button Label | Target URL | Use Case |
|-------------|-----------|----------|
| **Optimize Existing Content** | `admin.php?page=acb-optimizer&subtab=quality` | Improve quality of existing posts via Quality Gate |
| **Generate New Content** | `admin.php?page=acb-planner` | Plan and generate new articles |

Both are static anchor links — no conditional logic.

---

## Step 3: Plan & Generate

### 3a. Plan (Content Planner)

**Where:** `admin.php?page=acb-planner`

### Entry Points

| Entry | Location |
|-------|----------|
| Branch CTA "Generate New Content" | Discovery Hub |
| Workflow banner "Plan" | Dashboard |
| "Planner" nav tab | Top nav |

### Recommended Topics

Below the planner items table, a **Recommended Topics** section shows up to 6 gap suggestions from `ACB_Content_Gap_Analyzer::get_suggestions()`. Each card displays:

- **Topic** (bold) + rationale text
- **Impact estimate**: uses `keyword_score` when available, else priority-based fallback (high=80, medium=50, low=20)
- **Inputs shown**: "Based on: volume X, competition Y" when Google Ads data available, or "Based on: content analysis" when not
- **Confidence label**: "High confidence" when keyword metrics present, "Estimate (no external data)" when absent
- **"Add to Planner" button**: submits a form POST reusing existing `handle_actions()` case `add_item` with topic as subject, rationale as notes, and target date = today + 7 days

### User Actions

| Action | Trigger | Handler |
|--------|---------|---------|
| Add item | "Add New" → ThickBox modal → AJAX submit | `handle_actions()` case `add_item` |
| Add recommended topic | "Add to Planner" on recommendation card | `handle_actions()` case `add_item` |
| Edit item | "Edit" → ThickBox modal → AJAX submit | `handle_actions()` case `update_item` |
| Delete item | "Delete" → confirm → form submit | `handle_actions()` case `delete_item` |
| Generate Now | "Generate Now" per row → form submit | `handle_generate_now()` |

### Done When

Pending items appear in the planner table with "items ready to generate" count.

### Next Step

Click "Generate Now" on a pending item.

---

### 3b. Generate

**Where:** Dashboard (`admin.php?page=acb-cockpit`) or Planner

Three generation paths exist:

| Path | Trigger | Handler |
|------|---------|---------|
| Quick Generate | `#acb-quick-generate-btn` on Dashboard | AJAX `acb_quick_generate` |
| Planner "Generate Now" | Per-item form submit | `handle_generate_now()` |
| Manual Run | Settings page button | AJAX `acb_manual_run` |

All paths require: (1) API key configured, (2) at least one published post as source.

### Done When

Post created — success message with "Edit Post" link displayed.

### Next Step

"Optimize with AEO" CTA appears on both Quick Generate success and Planner success notice.

---

## Step 4: Review Queue

**Where:** `admin.php?page=acb-optimizer&subtab=review`

### Entry Points

| Entry | Location |
|-------|----------|
| "Optimize with AEO" CTA | After generation success |
| Optimizer subtab "Review Queue" | Optimizer page |
| Workflow banner "Optimize" | Dashboard |

### Queue Listing

Each post in the queue shows:
- Title, author, date, status badge
- **Revision Requested badge** — yellow (#f0b849) badge when status is `revision_requested`, with the last revision note from history

### Single Post Review Page

When viewing an individual post for review:

1. **Improvement Suggestions block** — matches quality gate errors against a suggestion map:

   | Error Substring | Suggestion |
   |----------------|-----------|
   | `Word count` | Add more content to reach the minimum word count. |
   | `duplication` | Rewrite duplicated sections to improve originality. |
   | `headings` | Add more H2/H3 headings to improve structure. |
   | `lists` | Include bullet or numbered lists for readability. |
   | `TL;DR` | Add a TL;DR summary near the top of the article. |
   | `Reading ease` | Simplify sentences and use shorter paragraphs. |
   | `similar` | Differentiate this content from existing posts. |

   If no errors match: "All quality checks passed."

2. **Re-check Quality form** — visible only when status is `revision_requested`. Posts to `acb_recheck_quality`. Creates a minimal `ACB_Content_State` with just `generated_article_html = $post->post_content` and calls `ACB_Value_Gate::evaluate()`. On success, shows notice: "Quality score re-checked."

3. **Preview button** — opens post preview before approve actions

4. **Approve form** — includes optional notes textarea, "Publish immediately" checkbox, and Approve button with confirm dialog: `"Publish this post now?"`

### User Actions

| Action | Trigger | Handler |
|--------|---------|---------|
| Approve | Approve button (with confirm dialog) | `admin_post` `acb_approve_post` |
| Request revision | Revision form submit | `admin_post` `acb_request_revision` |
| Reject | Reject form submit | `admin_post` `acb_reject_post` |
| Re-check quality | Re-check button (revision_requested only) | `admin_post` `acb_recheck_quality` |

### Done When

Post is approved (status changes, redirect to review queue with `?status=approved`).

### Next Step

Post is published. Promotion Preview card appears on the single review page.

---

## Step 5: Publish & Promote

**Where:** Single post review page (`admin.php?page=acb-optimizer&subtab=review&post_id=X`) and Dashboard (`#acb-promote-widget`)

### Promotion Preview Card (on single post review page)

Appears after the approve/reject actions. Contains:
- Hidden fields: `acb-promotion-post-id`, `acb-promotion-preview-nonce`
- "Generate Promotion Snippets" button (`#acb-generate-snippets-btn`)
- Results container (`#acb-promotion-preview-results`)

### User Actions

| Action | Trigger | Handler | Pre-conditions |
|--------|---------|---------|----------------|
| Generate snippets | `#acb-generate-snippets-btn` | AJAX `acb_preview_promotion_snippets` | Post exists (social not required) |
| Copy snippet | Per-platform "Copy" button | JS clipboard API | Snippets generated |
| Send to social | "Send to Social Media" button (`#acb-manual-promote-btn`) | AJAX `acb_manual_promote` | Post published + social enabled |

**Snippet storage:** After generation, snippets are stored in post meta `_acb_promotion_snippets`.

### Manual Promote Safety Checks (in order)

1. Nonce validation (`acb_promotion_preview_nonce`)
2. Capability check (`manage_options`)
3. Post exists and status is `publish`
4. `enable_social_promotion` is enabled in `acb_settings`

If any check fails, returns error with specific message (e.g., "Post must be published first." or "Social promotion is not enabled. Configure it in Settings.").

### Snippet Preview Output

Each platform renders a card with:
- Platform name (bold)
- Snippet text
- Character count
- Copy button

After all cards:
- **Social enabled** (`acbAdmin.socialEnabled` truthy): "Send to Social Media" button for actual promotion
- **Social disabled** (Promotion Pack mode): "Promotion Pack" heading + "Copy these snippets for manual posting" instructions — no Send button

### Social Promotion Widget (Dashboard)

**Where:** `#acb-promote-widget` on Dashboard

| State | Display |
|-------|---------|
| Configured | Connected status per provider, `{N} social posts sent` count |
| Not configured | Setup prompt with "Set Up Social Sharing" → Settings page |

### Done When

Snippets generated and promotion sent (success message displayed).

### Next Step

"Discover More Topics" CTA loops back to Discovery Hub.

---

## Settings Cross-Links

| Source | Link Text | Target |
|--------|-----------|--------|
| Dashboard > Discover CTA card | "Find Keyword Gaps" | `admin.php?page=acb-optimizer&subtab=gaps` |
| Social Promotion widget | "Configure Social" / "Set Up Social Sharing" | `admin.php?page=acb-settings` |

**Note:** The Settings > LLM Keywords tab has been removed. Keywords are managed exclusively on the Discovery Hub page. The `acb_settings['targeted_llm_keywords']` option key is shared — Discovery's `handle_save_discovery_keywords()` writes to it.

---

## Complete URL Reference

| Page | URL | File |
|------|-----|------|
| Dashboard | `admin.php?page=acb-cockpit` | `class-acb-content-cockpit.php` |
| Optimizer (Overview) | `admin.php?page=acb-optimizer` | `class-acb-content-cockpit.php` → `class-aeo-admin.php` |
| Discovery Hub | `admin.php?page=acb-optimizer&subtab=gaps` | `class-aeo-admin.php` |
| Review Queue | `admin.php?page=acb-optimizer&subtab=review` | `class-aeo-admin.php` |
| Quality Gate | `admin.php?page=acb-optimizer&subtab=quality` | `class-aeo-admin.php` |
| Voice | `admin.php?page=acb-optimizer&subtab=voice` | `class-aeo-admin.php` |
| Pipeline | `admin.php?page=acb-optimizer&subtab=pipeline` | `class-aeo-admin.php` |
| Schema | `admin.php?page=acb-optimizer&subtab=schema` | `class-aeo-admin.php` |
| FAQ Sets | `admin.php?page=acb-optimizer&subtab=faq` | `class-aeo-admin.php` |
| Organization | `admin.php?page=acb-optimizer&subtab=organization` | `class-aeo-admin.php` |
| Visibility | `admin.php?page=acb-optimizer&subtab=visibility` | `class-aeo-admin.php` |
| llms.txt | `admin.php?page=acb-optimizer&subtab=llms` | `class-aeo-admin.php` |
| humans.txt | `admin.php?page=acb-optimizer&subtab=humans` | `class-aeo-admin.php` |
| Performance | `admin.php?page=acb-optimizer&subtab=performance` | `class-aeo-admin.php` |
| Content Refresh | `admin.php?page=acb-optimizer&subtab=refresh` | `class-aeo-admin.php` |
| Planner | `admin.php?page=acb-planner` | `class-content-planner-page.php` |
| Settings | `admin.php?page=acb-settings` | `autonomous-content-bot.php` |
| Logs | `admin.php?page=acb-logs` | `autonomous-content-bot.php` |
| Onboarding Wizard | `admin.php?page=acb-onboarding` | `class-acb-onboarding-wizard.php` |

### Legacy URLs (backward-compat, still resolve)

| Legacy URL | Maps To |
|-----------|---------|
| `?page=acb-aeo` | Overview |
| `?page=acb-aeo-organization` | `&subtab=organization` |
| `?page=acb-aeo-voice` | `&subtab=voice` |
| `?page=acb-aeo-schema` | `&subtab=schema` |
| `?page=acb-aeo-faq-sets` | `&subtab=faq` |
| `?page=acb-aeo-visibility` | `&subtab=visibility` |
| `?page=acb-aeo-llms-txt` | `&subtab=llms` |
| `?page=acb-aeo-humans-txt` | `&subtab=humans` |
| `?page=acb-aeo-quality-gate` | `&subtab=quality` |
| `?page=acb-aeo-content-gaps` | `&subtab=gaps` |
| `?page=acb-aeo-review-queue` | `&subtab=review` |
| `?page=acb-aeo-pipeline` | `&subtab=pipeline` |
| `?page=acb-aeo-content-refresh` | `&subtab=refresh` |

# Changelog - Autonomous Content Bot

## Version 2.2.0 (parent) / 1.3.0 (ACB Site Connector) - 2026-07-15

`Version:` headers were frozen at `2.1.0` / `1.2.1` for roughly five
months while this work shipped; this entry documents everything since
the last dated entry below (`2.1.0 - 2026-02-20`), derived from git
history (commit hashes cited are spot-checkable in this repo). Both
customer-pack artifacts (`acb-customer-pack-fresco`,
`acb-connector-pack-fresco`) ship for the first time in this window and
stay at their initial `1.0.0` — see `build/RELEASE_POLICY.md`.

### 🧩 Customer & pipeline architecture (undocumented until now)
- Customer manager, pairing manager (API-key pairing + rotation), and
  remote-connector client added on the parent side, including a hard
  minimum-connector-version gate (`ACB_Remote_Connector::MIN_CONNECTOR_VERSION`).
- Article-run lifecycle (`ACB_Article_Run`) and the Fresco Lighthouse
  Month 1 pipeline foundation landed (`0e2e6cd`, `ba97335`, `4d7b571`,
  `5774db0`), including brief-checksum tracking for seeded/unpublished
  runs.
- AEO lifecycle hardening: audit table + upgrade hooks, lifecycle state
  transitions, schema/keyword/format score enhancements, background
  crawler + async scan flow, Discovery dashboard, critique-agent pipeline
  wiring, review-queue improve/publish actions, and async promotion pack
  flow (`b10b101` through `0e24161`, the "INC-0..9" series), plus a
  crawler stabilization hotfix and security-endpoint-list update
  (`da2db5a`).
- Customer scan workflow completed (`0b4ff94`, "Complete Slice 6 customer
  scan workflow").

### 🏗️ Canonical, reproducible release tooling (ACBP-S1)
- Added `build/build-release.sh` / `build/verify-release.sh`: clean
  checkout via `git archive HEAD`, dirty-tree refusal, product manifests,
  manifest↔zip match, factory/ops/debug path exclusion, secret-shape
  scan, double-build byte-reproducibility, and `php -l` on every shipped
  file (`30e4581`). Corrected a load-status defect found in independent
  verification (`fcb25d9`).

### 🔌 De-Fresco load path (ACBP-S2)
- Replaced hardcoded Fresco `require`s in both the parent and connector
  loaders with a customer-module registry filter
  (`acb_customer_module_definitions` /
  `acb_connector_customer_module_definitions`) (`8f6d564`).
- Customer identity pins moved from hardcoded constants to
  option-seeded configuration (`0c9fe56`).
- **Install-defect fix (ACBP-S2b)**: `acb-error-detector.php` is
  loader-required product runtime code
  (`autonomous-content-bot.php`) that the original S1 manifest
  miscategorized as a debug-only variant, making the packaged parent
  plugin fatal on a clean install; it now ships correctly, and
  `verify-release.sh` gained a runtime require-resolution gate to catch
  this class of defect going forward (`e21980e`).

### 📦 Customer pack extraction (ACBP-S3)
- All Fresco-specific classes, strings, and module definitions moved out
  of the product into two standalone customer pack plugins,
  `acb-customer-pack-fresco` and `acb-connector-pack-fresco`, registered
  purely through the registry filters above; the product ships zero
  Fresco code (`f013028`).
- Every customer literal swept from generic product code (`4172e91`).
- The customer-string check in `verify-release.sh` was flipped from a
  recorded allowlist exception to a hard FAIL gate on the two PRODUCT
  zips (`5e14705`).
- A fresco-configured install without the pack installed surfaces the
  module as unavailable and never fatals (fixture C contract,
  `ea2de78`); a dangling `FRESCO_*` constant reference in a diagnostic
  script found in independent verification was repaired (`8470d90`).

### 🖥️ Delivery Runs dashboard (ACBP-UX1)
- New read-only admin screen: Delivery Runs list, filters, and detail
  view (`28f6b98`).
- Action handlers: advance (routes through the existing
  `ACB_Customer_M12_Pipeline::execute()` entry point, mapped per stage,
  no new pipeline logic), retry, and gate-checked approve, all
  nonce/capability-guarded (`6221f24`).
- `ACB_Article_Run::get_all()` read accessor added to support the list
  view (`f336cef`).

### 🔧 Release management foundation (ACBP-REL1, this entry)
- `build/RELEASE_POLICY.md` and `build/RELEASE_PROCESS.md` added.
- Compatibility-floor declaration (`Requires Product Version:` /
  `Requires Connector Version:`) added to both customer packs, checked
  (warn-only) by `build/verify-release.sh`.

## Version 2.1.0 - 2026-02-20

### 🔧 Updates
- Orchestrator: `update_run_status` now captures `stage_id`, `agent_name`, and `updated_at`; all callers updated.
- AEO Admin: canonical schema coverage helper for posts/pages; schema % unified between Cockpit and Optimizer.
- Cockpit: Test Provider UX added; admin message capture improved for provider test errors.

## Version 2.0.0 - 2026-02-03

### 🎉 Major Release: Complete AEO Evolution (F16-F21)

This release completes the 21-feature AEO roadmap with comprehensive Answer Engine Optimization capabilities.

---

#### AEO Dashboard Enhancement (F21)
- **AEO Readiness Score**: New 0-100 composite score measuring overall AEO health
- **Score Breakdown Panel**: Visual progress bars for 8 weighted factors (Truth Pack, Schema, LLM Files, Crawl Health, Quality, Freshness, FAQ, Review)
- **Letter Grades**: A-F grading with color-coded indicators
- **Feature Status Checklist**: Quick view of enabled/disabled AEO features
- **Recommendations Engine**: Actionable improvement suggestions with priority levels (high/medium/low)
- **Recent Activity Feed**: Chronological list of generated posts, reviews, and refreshes
- **Content Quality Metrics**: Readability and originality score averages with visual indicators
- **Enhanced Quick Actions**: Icon-enhanced buttons for all AEO features

#### Smart Content Refresh & Update Automation (F20)
- **Staleness Scoring Algorithm**: 0-100 score based on age (30%), traffic (20%), content quality (25%), SEO factors (25%)
- **Refresh Types**: seo_update, content_expand, fact_check, full_rewrite
- **Queue Management**: Add/remove posts from refresh queue with priority handling
- **Automated Scanning**: Optional daily cron scan for stale content candidates
- **LLM-Powered Refresh**: Generates updated content with before/after tracking
- **History Tracking**: Complete refresh history with timestamps and details
- **Review Integration**: Optionally routes refreshed content through review workflow
- **Admin UI**: 4-tab interface (Queue, Candidates, History, Settings)

#### Granular Pipeline Customization UI (F19)
- **18 Pipeline Stages**: Full visualization of all content generation phases
- **Stage Categories**: core, analysis, enhancement, quality, media, seo, distribution
- **Dependency Mapping**: Shows stage dependencies with "depends on" relationships
- **Enable/Disable Toggles**: Per-stage control with required stage protection
- **5 Presets**: minimal, balanced, comprehensive, seo_focused, quality_first
- **Phase Grouping**: Visual organization by pipeline phase (0-9)
- **Live Summary**: Shows enabled/total stages count in dashboard

#### Human Review & Approval Workflow (F18)
- **Review Statuses**: pending_review, approved, rejected, revision_requested
- **Quality Threshold Routing**: Auto-routes low-scoring content to review queue
- **Posts List Integration**: Review status column and row actions
- **Review Meta Box**: Sidebar widget showing status, history, and actions
- **Email Notifications**: Alerts reviewers when content needs attention
- **Review History**: Complete audit trail of all review actions with timestamps
- **Bulk Actions**: Approve/reject multiple posts at once
- **Role-Based Access**: Respects WordPress edit_others_posts capability

#### Plagiarism/Originality Checks (F17)
- **MinHash Fingerprinting**: Fast similarity detection using 128-hash signatures
- **Similarity Scoring**: 0-100 originality score (higher = more unique)
- **Threshold Warnings**: Configurable threshold (default 70%) triggers alerts
- **Cross-Post Comparison**: Compares against existing site content
- **Quality Gate Integration**: Originality score factors into quality assessment
- **Post Meta Storage**: Results saved to `_acb_originality_score` and `_acb_similar_posts`
- **Admin Display**: Shows originality score in post meta box

#### SERP Feature Strategy Agent (F16)
- **Featured Snippet Optimization**: Generates snippet-ready paragraph, list, and table formats
- **PAA Expansion**: Creates People Also Ask style Q&A content
- **Definition Boxes**: Structures "What is X" definitions for knowledge panels
- **How-To Steps**: Formats step-by-step content for how-to rich results
- **Comparison Tables**: Generates structured comparison data
- **Quick Facts**: Creates scannable fact boxes for featured snippets
- **Article Integration**: Strategy injected into article generation prompts

### 🗂️ File Changes

```
New Files (F16-F21):
├── includes/agents/class-serp-strategy-agent.php (~400 lines)
├── includes/aeo/class-originality-checker.php (~350 lines)
├── includes/aeo/class-review-workflow.php (~650 lines)
├── includes/aeo/class-pipeline-config.php (~500 lines)
├── includes/aeo/class-content-refresh-manager.php (~700 lines)

Modified Files:
├── includes/class-orchestrator.php
│   ├── Added Phase 3d: SERP Strategy Agent
│   ├── Added Phase 8b: Originality Check
│   ├── Added Phase 8c: Review Workflow Check
│   └── Social promotion conditional on review status
├── includes/class-content-state.php
│   ├── Added serp_strategy property
│   └── Added pending_human_review property
├── includes/agents/class-article-generation-agent.php
│   └── Added SERP strategy integration in prompts
├── includes/aeo/class-aeo-module.php
│   └── Added loaders for all new classes
├── includes/aeo/class-aeo-admin.php (major changes)
│   ├── Added 5 new submenu pages with badges
│   ├── Added render methods for all new features
│   ├── Added action handlers for all operations
│   ├── Added calculate_aeo_readiness_score() method
│   ├── Added get_recent_activity() method
│   ├── Added generate_recommendations() method
│   ├── Added get_feature_status() method
│   ├── Added get_content_quality_metrics() method
│   └── Enhanced dashboard with all new components
```

### 📊 New Database Keys

```
Options:
- acb_smart_refresh_queue (refresh queue items)
- acb_refresh_history (refresh history log)
- acb_originality_hashes (MinHash signature cache)

Post Meta:
- _acb_review_status (pending_review|approved|rejected|revision_requested)
- _acb_review_history (serialized action history)
- _acb_originality_score (0-100 uniqueness score)
- _acb_similar_posts (IDs of similar posts found)
- _acb_last_refresh (timestamp of last refresh)
- _acb_refresh_history (post-specific refresh log)
- _acb_serp_strategy (SERP feature recommendations)
```

---

## Version 1.3.4 - 2026-02-03

### 🎉 New Features

#### Competitive Content Analysis Agent (F15)
- **Competitor URL Analysis**: Fetch and analyze competitor content before writing
- **NO SERP Scraping**: Uses only user-provided URLs (privacy-safe)
- **Content Extraction**: Extracts headings, word count, FAQ patterns, schema types, media usage
- **LLM Insights**: Generates "what to cover" + "how to differentiate" recommendations
- **Rate Limited**: Max 3 URLs per run, 2-second delay between requests
- **Cached**: 1-hour transient cache to minimize bandwidth
- **Article Integration**: Insights injected into article generation prompt
- **Disabled by Default**: Opt-in feature (privacy + bandwidth concerns)
- **Settings**: Enable toggle + competitor URLs textarea (one per line)

### 🗂️ File Changes

```
New Files:
├── includes/agents/class-competitor-analysis-agent.php (~550 lines)

Modified Files:
├── includes/class-orchestrator.php
│   ├── Registered competitor_analysis agent
│   └── Added Phase 3c: Competitor Analysis
├── includes/class-content-state.php
│   └── Added competitor_analysis property
├── includes/agents/class-article-generation-agent.php
│   ├── Added format_competitor_insights_for_prompt() method
│   └── Uses competitor insights in user prompt
├── includes/agents/class-wordpress-publisher-agent.php
│   └── Saves competitor analysis to post meta
├── autonomous-content-bot.php
│   ├── Added enable_competitor_analysis setting
│   ├── Added competitor_urls textarea setting
│   └── Added sanitization for new settings
```

---

## Version 1.3.3 - 2026-02-03

### 🎉 New Features

#### Advanced Content Brief Agent (F14)
- **Pre-Writing Intelligence**: New agent runs before article generation to create comprehensive briefs
- **Keyword Intent Analysis**: Identifies informational/transactional/navigational intent
- **Structured Outline**: Generates H2/H3 article structure with descriptions
- **PAA Questions**: People Also Ask style questions to address in content
- **Internal Link Plan**: Suggests which pages to link and anchor text
- **Schema Recommendations**: Suggests schema types based on topic analysis
- **Voice Profile Integration**: Incorporates brand voice guidelines
- **Stored for Reference**: Brief saved to `_acb_content_brief` post meta
- **Optional Feature**: Enable via ACB Settings → Analytics & Optimization

### 🗂️ File Changes

```
New Files:
├── includes/agents/class-content-brief-agent.php (complete agent ~450 lines)

Modified Files:
├── includes/class-orchestrator.php
│   ├── Registered content_brief agent
│   └── Added Phase 3b: Content Brief Generation
├── includes/class-content-state.php
│   └── Added content_brief property
├── includes/agents/class-article-generation-agent.php
│   ├── Added format_brief_for_prompt() method
│   └── Uses brief in user prompt if available
├── includes/agents/class-wordpress-publisher-agent.php
│   └── Saves content brief to post meta
├── autonomous-content-bot.php
│   ├── Added enable_content_brief default setting
│   ├── Added settings field
│   └── Added sanitization
```

---

## Version 1.3.2 - 2026-02-03

### 🎉 New Features

#### Sources/Citations Block (F13)
- **Manual Sources Management**: Metabox UI for adding sources with URL + label
- **Post Meta Storage**: Sources stored in `_acb_sources` meta field
- **Shortcode Rendering**: `[acb_sources]` with list or compact style options
- **Schema.org Integration**: Optional citation markup per post
- **Article Schema Enhancement**: Citations included in Article/BlogPosting schema
- **Helper Methods**: Static methods for programmatic source management
- **Domain Extraction**: Auto-generates label from URL domain if not provided

### 🗂️ File Changes

```
New Files:
├── includes/aeo/class-aeo-sources.php (complete sources module)

Modified Files:
├── includes/aeo/class-aeo-module.php
│   ├── Added class-aeo-sources.php require
│   └── Added ACB_AEO_Sources::instance() initialization
├── includes/aeo/class-aeo-schema.php
│   └── Added citation property to Article schema
```

---

## Version 1.3.1 - 2026-02-03

### 🎉 New Features

#### Readability & Accessibility Checks (F6 Enhancement)
- **Flesch Reading Ease**: Automatic calculation of reading ease score (0-100 scale)
- **Flesch-Kincaid Grade Level**: US school grade level estimation
- **Post Meta Box**: Sidebar widget showing readability scores + accessibility status
- **Accessibility Checks**:
  - Heading hierarchy validation (H2→H3, no skipping levels)
  - Image alt text presence detection
  - Empty link warnings
  - Long paragraph detection (>150 words)
  - Table header (th) element check
- **Quality Gate Integration**: Readability adds configurable bonus points to quality score
- **Admin Settings** (AEO → Quality Gate):
  - Enable/disable strict mode (block publish on failure)
  - Minimum reading ease threshold (20-80, default: 50)
  - Configurable score weight (0-20 points)
- **Pipeline Integration**:
  - Results automatically saved to post meta after publishing
  - Results logged during content generation
  - Strict mode reverts published post to draft if checks fail

### 🔧 Technical Improvements

- Value Gate now includes optional readability scoring component
- Orchestrator runs readability analysis after WordPress publishing phase
- Readability results stored in `_acb_readability_results` post meta

### 🗂️ File Changes

```
Modified Files:
├── includes/aeo/class-aeo-admin.php
│   ├── Added readability settings to Quality Gate page
│   └── Updated handle_save_quality_gate() with new fields
├── includes/aeo/class-value-gate.php
│   ├── Added readability scoring integration
│   └── Added accessibility failure detection in strict mode
├── includes/class-orchestrator.php
│   ├── Added run_readability_check() method
│   └── Integrated into pipeline after publishing
```

---

## Version 1.3.0 - 2026-02-01

### 🎉 New Features

#### 1. AEO Dashboard (F12)
- **Centralized Dashboard**: New landing page for the AEO menu showing all key metrics at a glance
- **Schema Coverage**: Real-time calculation of posts with FAQ schema, Organization status
- **Crawl Health Summary**: Pass/Warn/Fail counts from crawlability diagnostics
- **FAQ Coverage Stats**: Total posts with FAQs attached, number of FAQ sets available
- **Quality Gate Metrics**: Pass rate percentage, average quality scores, total evaluated posts
- **Content Refresh Stats**: Recently refreshed posts (30 days), posts flagged for refresh
- **LLM Files Status**: Quick indicators for llms.txt and humans.txt configuration
- **Truth Pack Status**: About page existence and publication status
- **Schema Self-Test Panel**: Real-time validation of JSON-LD encoding and required fields
- **Quick Actions**: One-click access to common AEO tasks

#### 2. Complete AEO Feature Set (F1-F11)
All essential AEO features now operational:
- **F1 - Critical Schema**: Organization, Person, FAQPage, Product (WooCommerce) schemas
- **F2 - FAQ Module**: Reusable FAQ sets, AI generation, shortcode, Gutenberg block
- **F3 - Truth Pack**: Business facts settings, About/LLM page generator
- **F4 - Crawlability**: Diagnostics page, robots.txt analysis, AI bot detection
- **F5 - Snippet Optimization**: TL;DR sections, question headings, featured snippet structure
- **F6 - Value Gate + Readability**: Quality scoring (word count, duplication, structure, lists, callouts) + Flesch readability + accessibility checks
- **F7 - Performance Helpers**: Alt text, lazy loading, speed hints widget
- **F8 - Internal Linking**: Cornerstone pages, Truth Pack priority, configurable max links
- **F9 - llms.txt**: Generator with virtual endpoint and physical file option
- **F10 - humans.txt**: Author information generator
- **F11 - Multilingual**: WPML/Polylang detection, per-language organization details

### 🔧 Technical Improvements

- **Admin Menu Restructure**: Dashboard is now the default AEO landing page
- **Organization page moved** to `/wp-admin/admin.php?page=acb-aeo-organization`
- **Optimized DB queries**: Dashboard stats use single efficient queries
- **Schema self-test**: Validates JSON encoding and required fields on demand

### 🗂️ File Changes

```
Modified Files:
├── includes/aeo/class-aeo-admin.php
│   ├── Added render_dashboard_page() method
│   ├── Added gather_dashboard_stats() method
│   ├── Updated menu structure (Dashboard as default)
│   └── Updated redirect URLs for organization page
```

---

## Version 1.2.0 - 2026-02-01

### 🎉 New Features

#### 1. Advanced SEO (AEO) Module
- **Consolidated AEO Settings**: New top-level admin menu "AEO" with dedicated sections for Organization, FAQ, and Visibility.
- **Improved Schema Markup**:
    - Replaced old schema injection method; now correctly uses `wp_head` for JSON-LD.
    - Site-wide `Organization` schema with configurable details (name, logo, contact, social profiles).
    - `Person` schema for post authors on singular pages.
    - `FAQPage` schema automatically generated on pages with FAQ content.
    - `Product` schema support for WooCommerce product pages (if WooCommerce is active).
- **FAQ & Q&A Module**:
    - New metabox on post/page edit screens for managing FAQs.
    - AI-powered generation of FAQs from post content using existing LLM providers.
    - Manual adding, editing, and deleting of FAQ items.
    - FAQs stored in post meta (`_acb_faq_items`).
    - Frontend rendering via `[acb_faq]` shortcode and Gutenberg block.
- **About Us Page Generator**:
    - Admin wizard to generate or update a dedicated "About Us" page using configured organization details.
    - Generated page is set as `draft` and `noindex` by default for safety.
- **Crawlability & Visibility Audit**:
    - "AEO -> Visibility" admin screen for auditing site indexability and `robots.txt` configuration.
    - Checks for `noindex` meta tags on the homepage.
    - Analyzes `robots.txt` for specific AI bot user-agents (GPTBot, OAI-SearchBot, Google-Extended, ClaudeBot, etc.).
    - Provides recommended `robots.txt` snippets for blocking or allowing AI bot access.

### 🔧 Technical Improvements

#### Core Plugin & AEO Module
- New AEO module (`includes/aeo/`) introduced for modular development of advanced SEO features.
- Removed outdated schema injection logic from `ACB_WordPress_Publisher_Agent`.
- Centralized `wp_head` injection for all AEO-managed schema.

#### Localization
- All new strings are translatable using `__( 'Text', 'autonomous-content-bot' )`.

### 🗂️ File Structure Changes

```
New Files:
├── includes/
│   └── aeo/
│       ├── class-aeo-admin.php
│       ├── class-aeo-faq.php
│       ├── class-aeo-module.php
│       └── class-aeo-schema.php
├── assets/
│   ├── css/
│   │   └── aeo-admin.css
│   └── js/
│       └── aeo-admin.js

Modified Files:
├── autonomous-content-bot.php
├── includes/agents/class-wordpress-publisher-agent.php
├── includes/aeo/class-aeo-schema.php (existing file within new module)
├── CHANGELOG.md (this file)
```

### 📊 Configuration Options

#### New AEO Settings
- **`acb_aeo_settings` (option)**: Stores all AEO-specific configurations, including:
    - `organization_details`: (name, description, logo, phone, address, social profiles).
    - `about_page_id`: ID of the generated "About Us" page.
- **Post Meta Keys**:
    - `_acb_faq_items`: Stores FAQ question/answer pairs (JSON array).

#### Security & Stability Hardening (Phase 10)
- **Error sanitization (N1):** 9 AJAX error handlers no longer leak internal file paths,
  class names, or stack traces to the browser; exceptions are logged server-side via
  `acb_log()` and a generic user-facing message is returned
- **Planner timeout guard (N2):** `handle_generate_now()` now calls `set_time_limit(300)`
  to prevent mid-pipeline PHP timeouts on standard hosting
- **FAQ editor resilience (N3):** All `JSON.parse` calls in `aeo-admin.js` are wrapped in
  try-catch, preventing the editor from crashing on malformed post-meta JSON
- **LLM client boundary fix:** `ACB_LLM_Client::chat()` normalizes string arguments to a
  messages array, fixing the gap-analysis TypeError
- **Review workflow redirects:** 3 legacy `page=acb-aeo-review-queue` redirects replaced
  with canonical `page=acb-optimizer&subtab=review`

**QA:** 137 static checks PASS, 48 runtime smoke tests PASS, 12 hardening checks PASS
(60/60, 0 FAIL). Full report in QA_REPORT.md.

---
# Changelog - Autonomous Content Bot

## Version 1.1.0 - 2026-01-28

### 🎉 New Features

#### 1. AI-Driven Content Calendar & Planning
- **Content Planner Page**: New admin interface for scheduling and managing content generation
- **Visual Dashboard**: Statistics showing total items, pending, overdue, and generated content
- **CRUD Operations**: Add, edit, delete, and manually trigger content generation
- **Smart Scheduling**: Automatically fetches planned topics during cron runs
- **Topic Override**: Planned topics take priority over random topic generation

**Files Added:**
- `includes/class-content-planner.php` - Content planner data model
- `includes/admin/class-content-planner-page.php` - Admin UI for content planning

#### 2. Automated Schema Markup Generation
- **JSON-LD Integration**: Automatically adds structured data to generated articles
- **Smart Type Detection**: AI suggests optimal schema type (Article, HowTo, Review, etc.)
- **SEO Enhancement**: Includes keywords, author, publisher, images in schema
- **Configurable**: Enable/disable and set default schema types via settings

**Features:**
- Article, BlogPosting, NewsArticle, HowTo, Review schema types
- Auto-detection based on content keywords
- Includes datePublished, dateModified, author, publisher
- Featured image and word count integration

**Files Added:**
- `includes/class-schema-generator.php` - Schema markup generator

#### 3. Performance-Based Content Re-optimization
- **Analytics Integration**: Identifies underperforming posts using GA4 and GSC data
- **AI-Powered Suggestions**: LLM generates improvement recommendations
- **Auto-Rewrite**: Optional automatic content rewriting for poor performers
- **Configurable Thresholds**: Set minimum sessions, max bounce rate criteria
- **Safe Defaults**: Re-optimized content saved as draft for review

**Features:**
- Flags posts with low traffic, high bounce rate, poor engagement
- Uses Speed Model for analysis, Power Model for rewriting
- Maintains Gutenberg block format during rewrite
- Tracks re-optimization date in post meta

**Files Modified:**
- `includes/agents/class-content-refresh-agent.php` - Enhanced with re-optimization logic

---

### 🔧 Technical Improvements

#### Main Plugin File Enhancements
- Added Content Planner submenu to admin navigation
- New settings sections for Schema Markup and Re-optimization
- Enhanced `run_scheduled_generation()` to prioritize planned content
- Sanitization for new schema and re-optimization settings

#### WordPress Publisher Agent
- Integrated schema markup injection after post creation
- Auto-detects and applies optimal schema type
- Stores schema type in post meta

#### Topic Selection Agent
- Support for planned topic override via filter hook
- Bypasses random selection when planned topic exists

#### Settings UI
- Schema Markup section with enable toggle and type selector
- Content Re-optimization section with threshold controls
- Auto-rewrite toggle with caution warning

---

### 📊 Configuration Options

#### Schema Markup Settings
- **Enable Schema Markup**: Toggle JSON-LD generation (default: enabled)
- **Default Schema Type**: Article, BlogPosting, NewsArticle, HowTo, Review

#### Re-optimization Settings
- **Enable Re-optimization**: Toggle performance-based improvements (default: disabled)
- **Minimum Sessions (GA4)**: Threshold for low traffic (default: 100)
- **Maximum Bounce Rate**: Threshold for poor engagement (default: 70%)
- **Auto-Rewrite Content**: Automatically rewrite without approval (default: disabled)

---

### 🗂️ File Structure Changes

```
New Files:
├── includes/
│   ├── class-content-planner.php
│   ├── class-schema-generator.php
│   └── admin/
│       └── class-content-planner-page.php
└── CHANGELOG.md

Modified Files:
├── autonomous-content-bot.php (main plugin file)
├── includes/agents/
│   ├── class-wordpress-publisher-agent.php
│   ├── class-topic-selection-agent.php
│   └── class-content-refresh-agent.php
```

---

### 🔄 Database & Storage

#### New WordPress Options
- `acb_planned_content`: Stores planned content items (array)

#### New Post Meta Keys
- `_acb_schema_type`: Stores applied schema type
- `_acb_reoptimized`: Timestamp of last re-optimization

---

### 📝 Usage Examples

#### Adding Planned Content
1. Navigate to **Content Bot → Content Planner**
2. Click **Add New**
3. Enter topic, target date, and optional notes
4. Save item
5. Item will auto-generate on or after target date during cron

#### Manual Generation
1. Go to **Content Planner**
2. Find pending item
3. Click **Generate Now**
4. Post is created immediately and marked as generated

#### Viewing Schema Markup
1. Generate a post with schema enabled
2. View source of published post
3. Look for `<script type="application/ld+json">` tag at end of content

#### Re-optimizing Content
1. Enable re-optimization in settings
2. Configure thresholds (min sessions, max bounce rate)
3. Enable analytics integration (GA4 + GSC)
4. Agent automatically identifies and queues underperforming posts
5. With auto-rewrite enabled, posts are rewritten and saved as drafts

---

### 🚀 Upgrade Notes

#### From Version 1.0.0 to 1.1.0

1. **Backup**: Always backup your database and files first
2. **Deactivate**: Deactivate the old plugin version
3. **Upload**: Upload the new plugin zip
4. **Activate**: Activate the updated plugin
5. **Configure**: Visit Settings to configure new features
6. **Test**: Run a manual generation to verify all features work

#### Settings to Review
- Check **Schema Markup** section - enabled by default
- Review **Content Re-optimization** - disabled by default for safety
- Configure **Content Planner** with your upcoming topics

#### No Breaking Changes
- All existing features remain functional
- Settings are preserved during upgrade
- No database migrations required
- Backwards compatible with existing generated content

---

### 🛠️ Developer Notes

#### New Filter Hooks
- `acb_override_chosen_topic`: Override topic selection with planned topic

#### New Classes
- `ACB_Content_Planner`: Manages planned content CRUD
- `ACB_Content_Planner_Page`: Renders admin UI
- `ACB_Schema_Generator`: Generates JSON-LD markup

#### Agent Methods Added
- `ACB_WordPress_Publisher_Agent::inject_schema_markup()`
- `ACB_Content_Refresh_Agent::run_reoptimization()`
- `ACB_Content_Refresh_Agent::generate_suggestions()`
- `ACB_Content_Refresh_Agent::reoptimize_post()`

---

### 📈 Performance Impact

#### Token Usage
- **Content Planner**: No LLM calls (pure WordPress operations)
- **Schema Generation**: No LLM calls (template-based generation)
- **Re-optimization Analysis**: ~1,000 tokens per post (Speed Model)
- **Re-optimization Rewrite**: ~3,000-4,000 tokens per post (Power Model)

#### Estimated Costs (GPT-4)
- Content Planning: $0.00
- Schema Generation: $0.00
- Re-optimization Suggestions: ~$0.01 per post
- Auto-Rewrite: ~$0.09 per post

---

### 🐛 Bug Fixes

- None (new feature release)

---

### 📚 Documentation

For detailed documentation on new features:
- See `INSTALLATION_GUIDE.md` for setup instructions
- See `FEATURE_STATUS_REPORT.md` for technical details
- See inline code comments for developer documentation

---

### 🔮 Coming Soon

Potential future enhancements:
- Bulk re-optimization queue
- Content calendar visual timeline
- A/B testing for re-optimized content
- Schema preview in editor
- Export/import planned content

---

**Full Diff:** [View changes](https://github.com/yourrepo/compare/v1.0.0...v1.1.0)

**Requires PHP:** 7.4+
**Requires WordPress:** 5.8+
**Tested up to:** WordPress 6.4+
**License:** GPL v2 or later

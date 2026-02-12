# Keyword Recommendations — Autonomous Content Bot

**Date:** 2026-02-10
**Version:** 1.1.0
**Constraint:** Every recommendation is grounded in an implemented feature with file citation.

---

## Cluster 1: AI Content Generation

### Grounding
- **16-agent pipeline:** `includes/class-orchestrator.php` (ACB_Orchestrator, line 19) orchestrates 16 agents in `includes/agents/`:
  - Topic Selection, Content Brief, Content Analysis, Competitor Analysis, SEO Analysis, SERP Strategy, Article Generation, Fact Checking, Image Prompt, Image Generation, Internal Linking, Table of Contents, Content Refresh, Social Promotion, Analytics, WordPress Publisher
- **Quick Generate widget:** `includes/admin/class-acb-content-cockpit.php:278-291`
- **Planner Generate Now:** `includes/admin/class-content-planner-page.php:245-287`
- **3 LLM providers:** OpenAI, Anthropic, Google (`includes/class-llm-client.php:21`)

### Keywords
| Keyword | Intent | Search Volume Est. |
|---------|--------|-------------------|
| AI blog writer WordPress plugin | Transactional | Medium |
| automated content generation WordPress | Transactional | Medium |
| AI article generator with fact checking | Informational/Transactional | Low-Medium |
| multi-agent content pipeline WordPress | Informational | Low |
| LLM content generation plugin | Transactional | Low |

### Suggested Page Title / H1
**Title:** "AI Content Generation for WordPress — 16-Agent Pipeline"
**H1:** "Generate Blog Posts Automatically with AI"

### Meta Description Template
"Autonomous Content Bot uses a 16-agent AI pipeline to generate, fact-check, optimize, and publish blog posts on WordPress. Supports OpenAI, Anthropic, and Google."

### FAQ (AEO-optimized)
1. **How does AI content generation work in WordPress?** The plugin uses a 16-agent pipeline where specialized AI agents handle topic selection, content briefs, article writing, fact checking, SEO analysis, image generation, and publishing — all triggered with one click.
2. **Can I control the topic of AI-generated articles?** Yes. Use the Quick Generate widget to enter a specific topic, or add items to the Content Planner with topics and notes for scheduled generation.
3. **Which AI providers are supported?** OpenAI (GPT-4.1, GPT-4o, o3), Anthropic (Claude Opus 4, Claude Sonnet 4), and Google (Gemini 2.5 Pro, Gemini 2.5 Flash).
4. **Does AI-generated content get fact-checked?** Yes. The Fact Checking Agent verifies claims against reliable sources and adds citation markers before publishing.
5. **Can I schedule AI content generation?** Yes. The Content Planner lets you schedule topics with target dates. Use cron-based auto-generation or click "Generate Now" on individual items.

---

## Cluster 2: Answer Engine Optimization (AEO)

### Grounding
- **AEO module:** `includes/aeo/class-aeo-admin.php` — entire file (~5800 lines) implements AEO features
- **Voice profile:** `render_voice_page()` + `handle_save_voice_profile()` (line 3776)
- **Schema markup:** `render_schema_page()` + `handle_save_schema_settings()` (line 3258)
- **FAQ schema:** `render_faq_sets_page()` + `includes/aeo/class-aeo-faq.php`
- **llms.txt:** `render_llms_txt_page()` + `handle_generate_llms_txt()` (line 4079)
- **humans.txt:** `render_humans_txt_page()` + `handle_generate_humans_txt()` (line 4289)
- **Visibility settings:** `render_visibility_page()` — cornerstone pages, virtual robots

### Keywords
| Keyword | Intent | Search Volume Est. |
|---------|--------|-------------------|
| answer engine optimization WordPress | Transactional | Low-Medium |
| optimize content for ChatGPT | Informational | Medium |
| AEO WordPress plugin | Transactional | Low |
| llms.txt generator WordPress | Transactional | Low |
| optimize for AI search engines | Informational | Medium |

### Suggested Page Title / H1
**Title:** "Answer Engine Optimization (AEO) for WordPress"
**H1:** "Optimize Your Content for AI Search Engines"

### Meta Description Template
"Make your WordPress content visible to AI assistants and answer engines. Schema markup, FAQ generation, Voice profiles, llms.txt, and humans.txt — all built in."

### FAQ (AEO-optimized)
1. **What is Answer Engine Optimization (AEO)?** AEO optimizes content so AI assistants (ChatGPT, Gemini, Claude) can find, understand, and cite your content when answering user questions.
2. **How do I create an llms.txt file?** The plugin generates an llms.txt file automatically based on your site structure and content. Navigate to Optimizer → llms.txt and click "Generate."
3. **Does this plugin generate FAQ schema?** Yes. The FAQ Sets feature creates structured FAQ content with proper schema.org markup that search engines and AI assistants can parse.
4. **What is a Voice profile in AEO?** A Voice profile defines your brand's tone, style, and target audience. The plugin uses this to ensure AI-generated content matches your brand voice.
5. **How does schema markup help with AI visibility?** Schema markup provides structured data that AI crawlers use to understand your content's context, relationships, and key facts.

---

## Cluster 3: Content Gap Analysis

### Grounding
- **Content Gap Analyzer:** `includes/aeo/class-content-gap-analyzer.php` — `scan_existing_content()`, `get_suggestions()`, `analyze_competitor()`
- **Scan Existing Content UI:** `includes/aeo/class-aeo-admin.php:4527-4538` — `#acb-scan-existing-btn`
- **Competitor Gap Analysis UI:** `includes/aeo/class-aeo-admin.php:4540-4550` — `#acb-run-gap-analysis`
- **JS handlers:** `assets/js/admin.js:306-397`
- **GSC import:** `handle_import_gsc_queries()` at `class-aeo-admin.php:4578`
- **Keyword intelligence (optional):** `includes/class-google-ads-client.php` — Keyword Planner metrics enrichment

### Phase 12: Keyword Intelligence
When enabled, Google Ads Keyword Planner metrics enrich gap suggestions with search volume, competition, and trend direction. This is used to surface higher-value keywords in Discover and adds optional volume/trend cues in Planner and scan results.

### Keywords
| Keyword | Intent | Search Volume Est. |
|---------|--------|-------------------|
| content gap analysis WordPress plugin | Transactional | Low-Medium |
| find missing keywords in existing posts | Informational | Medium |
| competitor keyword gap finder | Transactional | Medium |
| SEO content audit tool WordPress | Transactional | Low-Medium |
| AI keyword suggestion for existing content | Informational | Low |

### Suggested Page Title / H1
**Title:** "Content Gap Analysis — Find Missing Keywords & Topics"
**H1:** "Discover Keyword Gaps in Your Existing Content"

### Meta Description Template
"Scan your published posts to find missing SEO keywords and AEO opportunities. Analyze competitor URLs to discover topics you're not covering. AI-powered + rule-based analysis."

### FAQ (AEO-optimized)
1. **How does content gap analysis work?** The plugin scans your published posts using AI (or rule-based fallback) to identify keywords you should target, AEO questions you could answer, and priority improvements.
2. **Can I analyze competitor content?** Yes. Enter a competitor URL on the Content Gaps page and click "Analyze" to discover topics and keywords they cover that you might be missing.
3. **Does it integrate with Google Search Console?** You can manually import GSC queries by pasting them into the import field. The plugin then cross-references them with your content to find gaps.
4. **What does the priority rating mean?** Posts are rated High, Medium, or Low priority based on factors like keyword coverage, heading structure, FAQ presence, and tag alignment.

---

## Keyword-to-Action Bridge

**Purpose:** Connect keyword/AEO outputs directly to the Planning step.

**Existing outputs (no new features):**
- Scan Existing Content → Suggested Keywords + AEO Questions (table output)
- Competitor Gap Analysis → Topics + Keywords (list/tag output)

**CTA bridge to Planner:**
- After scan results: "Plan These Topics →"
- After competitor results: "Add to Planner →"

These CTAs move identified gaps into the Content Planner for scheduling and generation.

---

## Cluster 4: Schema & Structured Data

### Grounding
- **Schema settings:** `includes/aeo/class-aeo-admin.php` → `render_schema_page()`, `handle_save_schema_settings()` (line 3258)
- **Schema generator:** `includes/class-schema-generator.php` (ACB_Schema_Generator, line 12)
- **FAQ schema:** `includes/aeo/class-aeo-faq.php` — `handle_ajax_generate_faq()` (line 32), `handle_ajax_generate_tldr()` (line 33)
- **Organization schema:** `render_organization_page()`, `handle_generate_about_page()` (line 3298)
- **Dashboard metric:** Schema Coverage % panel at `class-acb-content-cockpit.php:197-210`

### Keywords
| Keyword | Intent | Search Volume Est. |
|---------|--------|-------------------|
| schema markup WordPress plugin | Transactional | High |
| FAQ schema generator | Transactional | Medium |
| organization schema WordPress | Informational | Low |
| automated schema markup | Transactional | Low-Medium |
| structured data for AI search | Informational | Low-Medium |

### Suggested Page Title / H1
**Title:** "Schema Markup for WordPress — Automated Structured Data"
**H1:** "Add Schema Markup to Your WordPress Site"

### Meta Description Template
"Generate schema markup automatically for your WordPress content. FAQ schema, Organization schema, and structured data that helps search engines and AI assistants understand your content."

### FAQ (AEO-optimized)
1. **What types of schema does the plugin support?** The plugin generates FAQ schema, Organization schema, and general article structured data. The Schema settings page lets you configure which types to apply.
2. **Can the plugin generate FAQ content automatically?** Yes. The FAQ Sets feature uses AI to generate FAQ questions and answers based on your content, with proper schema.org markup.
3. **How does schema help SEO?** Schema markup provides structured data that search engines use for rich results (FAQ dropdowns, knowledge panels, etc.), improving click-through rates.

---

## Cluster 5: Content Quality & Review

### Grounding
- **Quality Gate:** `includes/aeo/class-aeo-admin.php` → `render_quality_gate_page()`, `handle_save_quality_gate()` (line 3812)
- **Review Workflow:** `includes/aeo/class-review-workflow.php` — approve/reject/request revision flow
- **Review Queue UI:** `render_review_queue_page()` in `class-aeo-admin.php`
- **Quality score display:** Dashboard panel at `class-acb-content-cockpit.php:247-260`
- **AJAX approve/reject:** `ajax_quick_approve()`, `ajax_quick_reject()` at `class-review-workflow.php:121-122`

### Keywords
| Keyword | Intent | Search Volume Est. |
|---------|--------|-------------------|
| AI content quality checker WordPress | Transactional | Low |
| content review workflow plugin | Transactional | Low |
| quality gate for AI content | Informational | Low |
| automated content approval WordPress | Informational | Low |
| AI content scoring | Informational | Low-Medium |

### Suggested Page Title / H1
**Title:** "Content Quality Gate — Score and Review AI Content"
**H1:** "Ensure AI Content Quality Before Publishing"

### Meta Description Template
"Set quality thresholds for AI-generated content. Articles below your score are held as drafts for human review. Approve, reject, or request revisions from the Review Queue."

### FAQ (AEO-optimized)
1. **What is a content quality gate?** A quality gate scores AI-generated content against configurable thresholds. Content below the minimum score is held as a draft for human review instead of auto-publishing.
2. **How does the review workflow work?** Generated articles enter the Review Queue where editors can approve (publish), reject (trash), or request revisions with feedback notes.
3. **Can I set different quality thresholds?** Yes. The Quality Gate settings page lets you configure minimum quality scores and which quality factors to evaluate.

---

## Cluster 6: Content Refresh & Maintenance

### Grounding
- **Content Refresh Agent:** `includes/agents/class-content-refresh-agent.php` (line 23)
- **Refresh settings:** `includes/aeo/class-aeo-admin.php` → `render_content_refresh_page()`, `handle_save_refresh_settings()` (line 5725)
- **Refresh actions:** `handle_scan_refresh_candidates()` (line 5755), `handle_queue_refresh()` (line 5773), `handle_execute_refresh()` (line 5796)
- **Dashboard metric:** Content Freshness panel at `class-acb-content-cockpit.php:213-227` showing stale post count

### Keywords
| Keyword | Intent | Search Volume Est. |
|---------|--------|-------------------|
| content freshness tool WordPress | Transactional | Low |
| update old blog posts automatically | Informational | Medium |
| content refresh plugin WordPress | Transactional | Low |
| stale content finder | Informational | Low-Medium |
| AI content updater | Transactional | Low |

### Suggested Page Title / H1
**Title:** "Content Refresh — Keep Your Blog Posts Fresh & Relevant"
**H1:** "Automatically Find and Refresh Stale Content"

### Meta Description Template
"Scan your WordPress site for outdated posts, queue them for AI-powered refresh, and keep your content fresh. Configurable staleness thresholds and automatic detection."

### FAQ (AEO-optimized)
1. **How does content refresh detection work?** The plugin scans your posts for staleness based on configurable criteria (age, performance metrics, content changes in your niche). Stale posts appear in the Candidates list.
2. **Can the plugin update old posts automatically?** Yes. Queue stale posts for refresh, then execute the refresh which uses AI to update content while preserving the original structure and SEO value.
3. **How often should I refresh content?** The Content Refresh dashboard shows how many posts need attention. Configure your staleness threshold in the Refresh Settings tab based on your publishing frequency and niche.

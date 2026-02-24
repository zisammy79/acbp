# ACB Product Roadmap — GEO & AEO Features

**Date**: 2026-02-23
**Context**: Prioritized roadmap for ACB beyond v2.1.0 stabilization. Only the Truth Pack guardrail (marked below) is included in the v2.1.0 stabilization cycle. All others are roadmap-only.

## Tier 1 — Must-Have (Post-Stabilization)

### 1. AI Visibility Monitoring
- **Description**: "Was my site cited/mentioned by AI?" — prompt packs that query LLMs about the site's domain, track citation history over time, and surface trends.
- **Data Sources**: LLM API calls (Anthropic, OpenAI, Google), site URL + brand keywords.
- **Minimal Implementation Path**: New admin subtab under Optimizer. Scheduled cron sends prompt pack queries (3-5 prompts per brand keyword). Store results in custom table or postmeta. Display citation history chart + change indicators.
- **Risk**: Medium. Requires LLM API credits per scan. Rate limiting needed.
- **Scope**: ~2-3 weeks. New class + admin page + cron job.
- **Status**: Roadmap only; not part of stabilization.

### 2. Unified AEO Scoring Model
- **Description**: Single composite AEO score with category breakdown (Content Quality, Schema Coverage, Internal Linking, FAQ Completeness, Freshness) + visual gauges.
- **Data Sources**: Existing meta keys (`_acb_quality_score`, `_acb_faq_items`, `_acb_inbound_links`, `_acb_last_refresh`).
- **Minimal Implementation Path**: New scoring class that aggregates existing metrics with configurable weights. Dashboard widget with progress bar per category. Per-post score column in wp-admin post list.
- **Risk**: Low. Uses only existing data.
- **Scope**: ~1-2 weeks. New class + dashboard widget + post list column.
- **Status**: Roadmap only; not part of stabilization.

### 3. LLM Extractable Facts Block
- **Description**: Structured "Key Facts" block template in generated content optimized for LLM extraction. FAQ enforcement ensures every generated article includes FAQ section.
- **Data Sources**: Generation pipeline (article-generation-agent prompt).
- **Minimal Implementation Path**: Add "Key Facts" HTML block template to generation prompt instructions. Post-process agent validates presence. FAQ enforcement already partially exists via `$strategy['faq_expansion']`.
- **Risk**: Low. Prompt-only change.
- **Scope**: ~3-5 days.
- **Status**: Roadmap only; deferred to v2.2.0. Generation prompt already instructs structuring for AI extraction.

### 4. llms.txt Truth Pack Guardrail
- **Description**: Use the existing llms.txt content as a "Truth Pack" — canonical site facts injected into generation prompts so the LLM references the organization correctly and doesn't invent claims.
- **Data Sources**: `ACB_AEO_LLMS_TXT::instance()->get_content()` (existing, class-aeo-llms-txt.php).
- **Minimal Implementation Path**: New `get_truth_pack_block()` method in article-generation-agent.php. Inject capped (1500 chars) llms.txt content into system prompt.
- **Risk**: Low. ~300 tokens added to prompt. No new deps.
- **Scope**: ~2-3 hours.
- **Status**: **INCLUDED in v2.1.0 stabilization as P1-I.**

## Tier 2 — Differentiators (Future)

### 5. PDF Export for Audits
- **Description**: Export AEO audit results, quality reports, and improvement recommendations as branded PDF documents.
- **Data Sources**: Existing AEO metrics, quality scores, schema coverage data.
- **Minimal Implementation Path**: PHP PDF library (TCPDF or Dompdf — would be a new dep). Admin button to trigger export. Template-based rendering.
- **Risk**: Medium. Introduces new PHP dependency.
- **Scope**: ~1-2 weeks.
- **Status**: Roadmap only.

### 6. Trend-Assisted Topic Backlog (Planner "Trend Assist")
- **Description**: Planner integration that suggests topics based on trending searches, seasonal patterns, and content gap analysis results.
- **Data Sources**: Google Trends API or similar, existing gap analysis results, planner items.
- **Minimal Implementation Path**: New data source class for trend data. Planner UI "Suggest Topics" button. Ranked suggestions with relevance scores.
- **Risk**: Medium. External API dependency (Google Trends).
- **Scope**: ~2-3 weeks.
- **Status**: Roadmap only.

### 7. Competitor Comparison ("vs" Pages)
- **Description**: Generate factual, white-hat comparison pages (e.g., "Product A vs Product B") using existing competitor analysis agent + LLM generation.
- **Data Sources**: Competitor analysis agent, SEO keywords, existing generation pipeline.
- **Minimal Implementation Path**: New content template type in planner. Modified generation prompt for comparison structure. Existing agents handle research + generation.
- **Risk**: Low-Medium. Must ensure factual accuracy (no claims without evidence).
- **Scope**: ~1-2 weeks.
- **Status**: Roadmap only; white-hat approach only.

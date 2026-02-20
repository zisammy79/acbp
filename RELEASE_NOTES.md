# Release Notes — Autonomous Content Bot v2.1.0

**Date:** 2026-02-20

## What's New

### Discovery Hub Improvements
- Content scan now includes **pages** in addition to posts
- Batched scanning (up to 200 items) for large sites
- Per-page **AEO Score** (0-100) based on word count, headings, FAQ schema, freshness, internal links, and more
- **Top Issues** list highlights weak areas below the AEO Readiness Score card

### Content Planner — Recommended Topics
- The Planner now shows up to 6 **Recommended Topics** from your content gap analysis
- Each recommendation includes impact estimate, confidence label, and one-click "Add to Planner"
- Works with or without Google Ads keyword data

### Promotion Pack
- Generate social media snippets for any post — **no social integration required**
- Copy snippets manually when social promotion is not configured
- When social is enabled, the existing "Send to Social Media" flow remains

### Bug Fixes
- Fixed fatal error in promotion snippet generation (incorrect constructor arguments)
- Fixed fatal error in manual promote handler (private method access)
- Promotion snippets now stored in post meta for persistence

### Housekeeping
- LLM Keywords tab removed from Settings (use Discovery Hub instead)
- Minor copy improvements across wizard and optimizer

# Fresco Premium Content Method

This file is the Fresco/coffee/Hebrew supplement to `docs/PREMIUM_CONTENT_METHOD.md`.

## Why the old output failed

- SEO checklist compliance alone was not enough.
- The old article felt generic, visually plain, repetitive, and weak on coffee authority.
- The Gemini benchmark was better because it behaved like a reader experience and a commercial asset.

## Two-stage workflow

1. Human-facing commercial article generation
   - Prefer Gemini CLI for native Hebrew, editorial flow, premium structure, and coffee-expert framing.
   - ACBP supplies a deterministic brief with topic, keyphrase, brand/tone, links, facts, required components, and no-invention rules.
2. Technical SEO / Yoast / WordPress pass
   - Enforce focus keyphrase, metadata, slug, H1/H2 hygiene, internal links, FAQ/AEO readiness, Gutenberg safety, scoped CSS, and no script/global CSS.
   - This pass must not degrade readability or turn the article into filler.

## Required article package

- Scoped Fresco CSS and RTL branded container
- Hero image with useful alt text
- Strong H1 and benefit-led subtitle
- Reader promise and summary/direct-answer box near the top
- TOC with valid anchors
- Native Hebrew section flow
- Practical table/checklist or comparison block
- Expert tip / warning / practical note box
- FAQ cards
- Final CTA with product/category/shop/support links

## Hebrew quality rules

- Native Israeli Hebrew only
- No generic AI phrasing, no duplicate section intent, no repeated “מהו...” sections
- No overload of “בנוסף”, “כמו כן”, “ראשית”, “שנית”, “לבסוף”
- Fail or flag weak phrases such as:
  - `מגוון רחב`
  - `חוויה ייחודית`
  - `מתנה מושלמת`
  - `לכל חובב קפה`
  - `אל תחמיצו`
  - `פתרון אידיאלי`
  - `איכותי במיוחד`

## Coffee expertise rules

- Topic-appropriate sensory and practical coffee language is required.
- Use concrete terms where relevant: ארומה, חומציות, גוף, סיומת, דרגת קלייה, שיטת חליטה, טריות, תערובת, יחס קפה-מים, זמן מיצוי.
- Generic ecommerce copy without coffee authority fails for coffee-selection topics.

## SEO / AEO rules

- Focus keyphrase in SEO title, meta description, slug, H1/opening, first 100–150 words, at least one H2, image alt, and summary/CTA.
- No duplicate H1 or duplicate H2.
- FAQ with 3–5 useful questions.
- Direct answer near the top.
- Practical table/checklist for buying/choosing/tasting/process topics.

## Visual and commercial asset rules

- Fail if missing scoped CSS, branded shell, summary, TOC, table/checklist, tip box, FAQ, CTA, internal Fresco link, image alt, or anchor integrity.
- Fail on `<script>`, placeholder text, placeholder links, or raw planning notes.
- Reader journey must move forward: promise → what it is → who it fits → how to use/compare → expert guidance → FAQ → CTA.

## Gemini role in the pipeline

- Preferred roles:
  - `generate_native_hebrew_article`
  - `rewrite_to_native_hebrew`
  - `premium_visual_html_pass`
  - `coffee_expertise_enrichment`
  - `reader_experience_rewrite`
  - `aesthetic_article_review`
  - `commercial_asset_review`
  - `targeted_repair_from_gate_failures`
- Gemini never bypasses deterministic ACBP gates.

## Fallback behavior

- If Gemini CLI is unavailable or fails, do not publish.
- Use the deterministic premium template only if it still passes all gates.
- Mark the run `PASS_WITH_LIMITATIONS` when the selected method expected Gemini but fell back locally.

## Definition of done

- Local sample exists
- QA report exists
- No WordPress/live publish action occurred
- Premium HTML passes SEO, AEO, Hebrew quality, coffee expertise, visual structure, and commercial asset gates
- Gemini behavior is either verified or explicitly fallback-handled

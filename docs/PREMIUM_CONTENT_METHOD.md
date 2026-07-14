# Premium Content Method

## Universal lesson

The Fresco/Gemini comparison showed that a passing SEO article is not enough. ACBP must generate a complete reader experience and a publishable commercial asset, then run a separate technical SEO/AEO/CMS pass without degrading human quality.

This method applies to all customers, all topics, and all supported languages.

## Adapter model

1. Universal premium content method
   - reader journey
   - visual hierarchy
   - SEO/AEO structure
   - commercial asset packaging
   - CMS safety
   - deterministic gates
2. Customer adapter
   - brand voice
   - wrapper class and style palette
   - CTA rules
   - allowed internal links
   - CMS constraints
   - prohibited claims
3. Domain adapter
   - expertise vocabulary
   - trust signals
   - risk level
   - prohibited unsupported claims
4. Language adapter
   - native fluency rules
   - weak phrases
   - repetitive-intent patterns
   - RTL/LTR shell
   - localized CTA and summary style
5. Gemini CLI quality stage
   - generation/rewrite/review/repair
   - bounded execution
   - deterministic ACBP gates remain authoritative

## Two-stage workflow

1. Human-facing commercial asset generation
   - optimize for native language, reader journey, domain expertise, visual hierarchy, trust, and conversion path
2. Technical SEO/AEO/CMS pass
   - optimize for metadata, keyphrase coverage, heading hygiene, internal links, FAQ/schema readiness, alt text, scoped CSS, mobile safety, and no-script CMS compatibility

Stage 2 must not damage Stage 1 quality.

## Required default components

- focus keyphrase
- SEO title
- meta description
- slug recommendation
- strong H1
- subtitle or intro promise
- direct-answer / summary box
- TOC
- scannable sections
- practical table/checklist/comparison/process block
- tip / warning / expert note
- FAQ
- final CTA
- internal links
- image alt text
- scoped CSS if custom styling is used

## Universal quality gates

- SEO gate
  - keyphrase in title, meta, H1/opening, intro, H2, alt, and summary or CTA
- AEO gate
  - direct answer, summary, FAQ, table/checklist, extractable headings
- Native language gate
  - weak-phrase overload, repetitive intent, translation-like structure, paragraph length
- Domain expertise gate
  - topic-appropriate vocabulary and practical guidance
- Reader experience gate
  - each section moves the reader forward
- Commercial asset gate
  - brand fit, premium structure, specific CTA
- Visual/CMS gate
  - scoped CSS, no script, no global CSS collisions, valid anchors, internal links, alt text
- Publishing-readiness gate
  - factuality flags, image/licensing flags, H1 uniqueness, FAQ/schema readiness, plugin-scoring readiness where available

## Gemini CLI role

- preferred for native-language generation, rewrite, editorial flow, aesthetic structure, domain-expertise enrichment, CTA polish, and targeted repair
- must be bounded
- must never bypass deterministic gates

## Current Gemini fallback policy

- if Gemini CLI is unavailable, interactive-only, unauthenticated, times out, or returns invalid output:
  - do not publish
  - use deterministic fallback only if the gates still pass
  - report `PASS_WITH_LIMITATIONS` unless Gemini-backed output is actually verified

## Definition of done

- local artifact exists
- QA evidence exists
- no WordPress/live publish action occurred
- universal method works beyond Fresco, beyond coffee, and beyond Hebrew
- customer/domain/language adapters are explicit
- Gemini behavior is verified or honestly classified

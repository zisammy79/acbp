# M1.1 Persona / Soul Layer — SPEC

## Mission

Add Parent-controlled brand persona configuration and apply minimal persona edits to Fresco draft `10939` (`מארז טעימות קפה`) without full regeneration, publish, or delivery accounting.

## Scope

- Wire `ACB_Brand_Persona_Config` into `ACB_Article_Pipeline_Config::resolve()`
- Add `ACB_Brand_Persona_Gate` with classifications: `FACTUAL_BUT_FLAT`, `PERSONA_PRESENT`, `FAKE_PERSONA`, `OVERLY_SALESY`, `BRAND_VOICE_MISSING`, `READER_CONTEXT_MISSING`
- Add `ACB_AEO_Reader_Gate` for SEO/AEO/reader confirmation artifact
- Apply bounded micro-edits via `ACB_Brand_Persona_Rewrite::apply_m11_micro_edits()`
- Update draft `10939` only; keep `draft`

## Non-scope

- Posts `10940`, `10941`, `10942`
- Publish or delivery accounting
- Full article regeneration

## Acceptance

- Persona config resolves for Fresco M1.1
- Baseline draft fails persona gate (flat tone)
- After micro-edits: SEO/AEO/reader/persona/Hebrew gates pass
- Draft remains `draft`; images/links preserved
- Yoast UI operator confirmation still required

# Notes — Hebrew Review / Delivery Gate

## H0 baseline

- Read-back hash `0c8f3d48…` match; draft `10940` status `draft`; 1057 words
- Media: featured `10961`, embedded `10963`, unused `10962`
- Delivery `0/4`

## H1 reviewer resolution

- Anthropic probe → `ANTHROPIC_MODEL_UNAVAILABLE`
- Fallback: `openai` / `gpt-4o` (stage `hebrew_quality_review`)

## H2 Hebrew LLM review

- First live invocation (`gpt-4o-mini`): **fail** — false positive on Fresco internal links
- Rerun after prompt fix + `gpt-4o`: **pass**, `approved_for_client_review: true`
- Reviewer invocation `m12-reviewer-f53deb520f8dca96` distinct from writer `m12-writer-run-2`

## H3 artifact merge

- Run 2 artifacts now include `m12_body_gate`, `image_manifest` (pass), `m12_readback`, `m12_hebrew_llm_review`, `delivery_gate_evidence`
- `can_record_delivery` no longer returns stale `acb_image_gate_failed`

## H4 third image

- Decision: `uploaded_extra_unused_allowed` — policy requires 3 manifest entries + ≥1 in-body embed; `10962` unused is non-blocking

## H5 delivery

- Final `evaluate_delivery_decision`: `delivery_allowed` (run 2 `approval_state=approved`, quality gates pass, draft allowed by `approved_draft` policy)
- **Month 1 count not incremented** in this slice (`0/4` preserved)

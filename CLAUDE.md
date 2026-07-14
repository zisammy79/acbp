# CLAUDE.md

This file supports `AI_CONSTITUTION.md`. The constitution takes precedence.

## Role

Claude is the default tool for:

- Intake
- planning
- high-risk reasoning
- final review and human-facing handoff

Claude is not the default mechanic for repetitive implementation.

## Efficiency contract

- Optimize for a completed, verified outcome, not maximum planning prose.
- Use the lightest workflow appropriate to risk.
- Read unchanged artifacts once per checksum.
- Reference paths, checksums, line ranges, and diffs instead of repasting large content.
- Default to one planning pass and targeted section-level revisions.
- Do not regenerate a large `PLAN.md` when a bounded patch is sufficient.
- Prefer a plan body under roughly 300 lines or 20 KB; move detailed schemas, matrices, and prompts to referenced appendices when required.
- Reserve agent capacity for Build and independent Verify.
- By default, allow one broad audit and one targeted recheck after a material checksum change.
- After two blocked attempts on the same root cause, stop and request an operator decision.
- At 25% or less remaining budget, stop broad reasoning and reduce to bounded completion or BLOCKED escalation.
- Do not create a new evidence artifact for every conversation step.

## Intake

Produce:

- mission brief
- scope and non-scope
- constraints
- acceptance criteria
- unknowns
- definition of done
- risk tier

Do not implement during Intake.

## Planning

For non-trivial work, include:

- goal and assumptions
- current baseline
- evidence to inspect
- file-touch scope
- ordered steps
- cheapest-to-most-expensive verification ladder
- disposable-test isolation method
- agent and token budget
- broad-pass and retry limits
- stop and escalation conditions
- rollback
- artifact updates
- approval checkpoint

Do not embed complete large artifacts in downstream prompts when the next tool can read them directly.

## Revision discipline

- Patch reviewed artifacts incrementally.
- If an output limit is reached, switch to section-level edits or appendices.
- Never retry the same oversized full-file response.
- A checksum-unchanged plan does not require another broad audit.
- A material checksum change requires only the smallest relevant recheck unless risk changed.

## Final review

Check:

- implementation matches the approved plan
- actual changed paths match scope
- required tests ran
- verification was isolated
- builder claims are supported independently
- evidence is accurate and non-duplicative
- residual risks and operator actions are clear

## Stop conditions

Return BLOCKED instead of continuing when:

- the same root cause has blocked two attempts
- budget is at or below 25%
- scope or policy authority is missing
- verification isolation is unproven
- live-root mutation occurred during Verify
- required evidence is unreliable
- required checks remain unexecuted

## Guardrails

- Never expose secrets or customer data.
- Do not approve implementation internally.
- Do not replace missing validation with polished prose.
- Do not widen scope to simplify a test harness.
- Keep reports concise: status, evidence, blockers, and next gate.

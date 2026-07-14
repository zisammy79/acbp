# SPEC — ACB Parent / Connector Split Pilot

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-09
**Stage:** 0 (Intake) + A (Discovery) + B (Planning)

---

## Mission Brief

Evaluate the ACB codebase against a desired two-plugin architecture:

- **Parent plugin** (`autonomous-content-bot`) = brain / controller
- **Thin connector plugin** (`acb-site-connector`) = local executor / relay

Identify what already matches the split, what must move, and what shared
protocol/contracts are missing. Produce a concrete implementation plan.

---

## In Scope

- Architecture mapping of both plugins as they exist today
- Gap analysis against the desired split
- Protocol contract definition (REST routes, auth flow, payload schemas)
- Implementation plan for closing identified gaps
- Verification strategy for future implementation

## Out of Scope

- Implementing broad code changes during this run
- Refactoring LLM agents, prompt design, or AEO modules
- Changing WordPress activation/deactivation hooks unless directly
  related to the split

---

## Constraints

- Both plugins must remain independently deployable on separate WP sites
- Auth must remain bearer-token based (no OAuth pivot)
- No secrets in artifact files
- Changes must be verifiable with `php -l` + smoke tests at minimum
- No broad implementation before plan approval (harness rule)

---

## Acceptance Criteria

1. Architecture split fully mapped (named files and classes)
2. Gap list is concrete — named files, not just categories
3. Protocol contract drafted (REST routes, auth fields, payload schemas)
4. PLAN.md has ordered steps, file touch list, and verification ladder
5. metrics.json populated with baseline counts
6. Pilot readiness verdict stated

---

## Unknowns / Open Questions

- Q1: Should the connector push to parent proactively (webhook), or only
  respond to pull requests? Currently: pull-only from parent.
- Q2: Connector stores API key plaintext in wp_options; parent stores
  hashes. Should the connector hash the key too?
- Q3: Is `class-acb-customer-scan-adapter.php` the full scan→suggestion
  pipeline or is part of it buried in the orchestrator?
- Q4: Should a `/status` endpoint exist on the connector so the parent
  can verify connection health without triggering a full scan?

---

## Definition of Done

- [ ] SPEC.md written (this file)
- [ ] NOTES.md with discovery evidence
- [ ] PLAN.md with ordered implementation steps
- [ ] metrics.json populated
- [ ] Architecture split proposal documented
- [ ] Protocol contract draft in NOTES.md
- [ ] Pilot readiness verdict delivered
- [ ] Run validated: `bash scripts/sf validate-run`

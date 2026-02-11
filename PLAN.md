# PLAN.md — Post-Discovery Hardening

**Supersedes:** Previous plan (chat() fix + review redirects — both already applied)
**Source:** Gemini audit validated against actual codebase 2026-02-11
**Deliverables:** RISK_MITIGATION_PLAN.md, IMPLEMENTATION_PLAN.md, TEST_UPDATES.md

---

## Validated Findings Summary

| Gemini Claim | Validated? | Disposition |
|---|---|---|
| Onboarding wizard exists with 5 AJAX handlers | CONFIRMED | All have proper security (nonce + cap + sanitize) |
| API keys stored plaintext | CONFIRMED | Deferred to NEXT (encryption needs migration) |
| Planner "Generate Now" sync timeout | CONFIRMED | **NOW — N2** (add `set_time_limit`) |
| AJAX error messages leak internals | CONFIRMED (9 instances, 5 files) | **NOW — N1** |
| FAQ JSON.parse lacks error handling | CONFIRMED (4 instances) | **NOW — N3** |
| Hardcoded model lists duplicated | CONFIRMED | Deferred to LATER |
| Redirect loop risk in wizard | CONFIRMED safe (multiple guards) | No action needed |
| chat() TypeError in gap analysis | ALREADY FIXED | QA report update only |
| Review workflow legacy redirects | ALREADY FIXED | QA report update only |

---

## Implementation Order

| Step | Item | Files | Diff Size |
|---|---|---|---|
| 1 | N2: set_time_limit in planner | 1 file, 3 lines | Tiny |
| 2 | N1: Sanitize 9 AJAX error messages | 5 files, ~27 lines | Small |
| 3 | N3: FAQ JSON.parse try-catch | 1 file, ~16 lines | Small |
| 4 | N4: Update QA_REPORT.md | 1 file | Doc only |
| 5 | Final lint + grep verification | 0 files | Commands only |

**Total estimated diff:** ~46 lines across 7 files. No new files. No architectural changes.

See IMPLEMENTATION_PLAN.md for exact edits and commands.
See TEST_UPDATES.md for new runtime tests (R9, R10, R11 — 12 new tests).
See RISK_MITIGATION_PLAN.md for full NOW/NEXT/LATER triage with acceptance criteria.

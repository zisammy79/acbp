ACBP Slice 6 runtime fixture follow-up.

Goal:
Resolve the runtime verification blockers from run 2026-05-25__acbp-slice6-followup without expanding scope.

Previous result:
- Slice 6 source files were committed in commit 0b4ff94: Complete Slice 6 customer scan workflow.
- V1 PHP lint PASS.
- V2 static markers PASS.
- V3 was reclassified as ENV-FAIL because suggestions were not created due to missing QA fixture/customer/API conditions.
- V4 was reclassified as FIXTURE-FAIL because the Post B fixture did not match the analyzer answer-pattern expectation and the score assertion appears to be a test-script/serialization issue.
- V5–V7 remain PENDING.
- V8 was reclassified as ENV-FAIL because customer id 4 was missing in the QA Docker DB.

Scope:
1. Inspect the QA Docker/WP fixture setup.
2. Determine the minimal fixture setup required for customer id 4.
3. Correct the V4 test fixture expectations.
4. Produce a plan to rerun V3, V4, V8, and optionally V5–V7 if admin nonce/session is available.
5. Prefer fixture/test harness changes over source changes.
6. Do not modify production config.
7. Do not touch .env or secrets.
8. Do not expand into AEO INC-0–INC-9.
9. Claude plans/reviews only.
10. Gemini discovery is read-only.
11. Codex may execute only after PLAN.md is reviewed, sf approve-plan latest is run, and sf lock-writer codex latest is active.

Expected deliverables:
- PLAN.md
- DISCOVERY.md if Gemini is used
- QA_REPORT.md
- NOTES.md
- metrics.json

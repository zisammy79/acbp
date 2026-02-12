# PATCH_PLAN.md — Phase 12 Release

## Summary
- Release engineering pass for Phase 12: functional QA evidence, final review consolidation, and release packaging.
- No feature or behavior changes beyond version bump and documentation updates.

## Files Touched
- `autonomous-content-bot.php` — bump Version and `ACB_VERSION` to 2.0.1.
- `docs/project/QA_REPORT.md` — append “Phase 12 Functional QA” section.
- `docs/project/FINAL_REVIEW.md` — append Stage D audit (merged from prior Phase 12 audit notes).
- `.gitignore` — add local temp and release artifact ignores.
- `PATCH_PLAN.md` — this file.

## Rollback Notes
- To rollback: revert the release commit and delete tag `v2.0.1`.
- Remove generated artifacts under `releases/` and `/tmp` if desired.

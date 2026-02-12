# RELEASE.md

Sources merged:
- docs/project/PATCH_PLAN.md
- docs/project/QA_REPORT.md

## Release Overview
Use this guide to produce a WordPress installable ZIP, generate patches, and tag a release. The authoritative step list and rollback notes live in `docs/project/PATCH_PLAN.md`, and QA evidence lives in `docs/project/QA_REPORT.md`.

## Standard Flow
1. Confirm QA is complete in `docs/project/QA_REPORT.md`.
2. Follow the release checklist in `docs/project/PATCH_PLAN.md`.
3. Produce artifacts (ZIP, SHA256, patches) in a clean working tree.
4. Tag and push only after docs and QA are updated.

## Rollback
See `docs/project/PATCH_PLAN.md` for rollback notes and the exact files touched in the release commit.

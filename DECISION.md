# Ship Decision — ACB v2.1.0

**Branch:** `release/v2.1.0-qa-ready`
**Date:** 2026-02-20

---

## Verdict: SHIP NOW

---

## Evidence

### Journey Completeness — All 7 stages verified end-to-end

| Stage | Status | Evidence |
|-------|--------|----------|
| 1. Setup Wizard | Complete | 8 steps, soft gate, redirects to Discovery with `first_scan=1` (WIZARD_FEASIBILITY.md) |
| 2. Discover | Complete | Scan posts+pages, batched, per-page AEO score, keywords editor, branch CTA (QA_REPORT.md G2-G3, UI_ACTION_MAP.md Content Gaps section) |
| 3. Plan | Complete | Recommended topics with impact estimates, Add to Planner action (QA_REPORT.md G5) |
| 4. Generate | Complete | Quick Generate, Planner Generate Now, Manual Run — 3 paths (COVERAGE_PROOF.md AJAX section) |
| 5. Review | Complete | Quality gate, suggestions, re-check quality, approve/reject/revision with confirm dialog (UI_ACTION_MAP.md Review Queue section, QA_REPORT.md R7.11) |
| 6. Publish | Complete | Confirm dialog, publish immediately checkbox (UI_ACTION_MAP.md Detail View) |
| 7. Promote | Complete | Snippet generation (no social gate), Promotion Pack fallback, manual promote (social required), snippet storage (QA_REPORT.md G6-G10) |

### Security — 100% nonce + capability coverage

- 30 admin_post actions: all have `check_admin_referer()` + `current_user_can()` (COVERAGE_PROOF.md)
- 20 AJAX actions: all have `check_ajax_referer()` + capability check (COVERAGE_PROOF.md)
- 0 orphan handler registrations (verified by codebase exploration)

### No Dead Routes

- 20 admin menu routes: all render correctly (COVERAGE_PROOF.md)
- 13 legacy backward-compat pages: all resolve (QA_REPORT.md section F)
- 13 optimizer subtabs: all dispatch correctly (QA_REPORT.md R3)

### No Dangling UI Controls

- 273 UI elements mapped in UI_ACTION_MAP.md — all have valid handlers
- Promotion Pack fallback verified for disabled-social state
- Empty-state handling verified for planner recommendations

### Code Quality

- PHP lint: all modified files pass `php -l` (QA_REPORT.md G1)
- No debug output in modified files (QA_REPORT.md G11)
- AJAX error messages sanitized — no stack traces leak to browser (QA_REPORT.md R9)

---

## Remaining Items (non-blocking, shipping with this release)

| Item | Severity | Status |
|------|----------|--------|
| 3 copy string fixes | Cosmetic | Applied in this release |
| Version bump 2.0.1 → 2.1.0 | Release hygiene | Applied in this release |
| README.md journey update | Documentation | Applied in this release |

## Known Tech Debt (tracked, not blocking)

| Item | Tracking |
|------|----------|
| WordPress readme.txt | Not on wordpress.org yet — future |
| Hardcoded model lists (duplicate in JS + PHP) | QA_REPORT.md Known Issues |
| API keys stored in plaintext | QA_REPORT.md Known Issues |
| Planner "Generate Now" is synchronous | QA_REPORT.md Known Issues |

---

## Blockers: NONE

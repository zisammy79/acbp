# Stage 0 — Intake
## Run: 2026-05-28__acbp-slice7-admin-http-session-validation

---

## Mission Brief

Validate ACBP admin-side checks V5, V6, and V7 through a real authenticated admin
HTTP/session path against the local QA Docker environment. Slice 6 deferred these three
checks because CLI-only probing did not provide a faithful full admin HTTP/session
validation path. The prior CLI probe returned an unclear error signal for V5 and never
attempted V6 or V7. This slice must prove the capability check, nonce verification,
handler invocation, and DB mutation paths using an actual admin browser-equivalent curl
session (cookie + nonce from provision page HTML). WP-CLI Reflection fixtures may be
run as supporting depth evidence but do not substitute for the HTTP path.

---

## In Scope

- V5: admin HTTP POST `run_scan` action for customer id=4
- V6: suggestion DB state for customer id=4 (existence, pre-condition for V7)
- V7: admin HTTP POST `approve_suggestion` and `dismiss_suggestion` for suggestions
  belonging to customer id=4
- Supporting WP-CLI Reflection fixtures (secondary evidence only)
- Run artifacts: PLAN.md, QA_REPORT.md, NOTES.md, metrics.json, RUN_STATE.json update

---

## Out of Scope

- V1, V2, V3, V4, V8 — already PASS in Slice 6; do not reopen
- Source PHP changes under `includes/` or `autonomous-content-bot.php`
- Browser/Playwright automation
- Production environment access
- Any validation of browser UI rendering beyond signal extraction from HTML response
- Slice 6 run folder changes

---

## Constraints

- Admin password must not appear in any script, artifact, or log; use `ACB_QA_ADMIN_PASS` env var
- Cookie jar values (session tokens) must not be committed or logged
- Nonce value must not be logged; captured into shell variable and used inline only
- No source files under `includes/` modified
- No commits or pushes during this run
- Controller stage transitions: `VERIFY` if all checks pass; `BLOCKED` if any fail or auth
  cannot be established

---

## Acceptance Criteria

### V5
1. Admin HTTP session established (GET `/wp-admin/admin.php` returns 200)
2. Nonce extracted from provision page HTML
3. POST `run_scan` returns HTTP 200
4. Response HTML contains `id="setting-error-acb_customers_scan"`
5. Response HTML contains "API key not available in plaintext"
6. Response HTML does NOT contain auth failure indicators

### V6
1. `wp_acb_suggestions` has ≥ 1 row with `customer_id=4` and `status='suggested'`

### V7
1. POST `approve_suggestion` returns HTTP 200 + "Suggestion approved." in HTML
2. DB row N: `status='approved'`
3. POST `dismiss_suggestion` returns HTTP 200 + "Suggestion dismissed." in HTML
4. DB row M: `status='dismissed'`
5. No collateral mutation: `v7_collateral_mutations=0`

### Additional
6. No source PHP files modified
7. No credentials or session tokens in any artifact
8. QA_REPORT.md contains Final Classification section

---

## Unknowns / Blocking Questions

- **None at planning time.** The QA admin URL, port (8088), and admin username (`admin`)
  are documented in `.qa/README-QA.md`. The handler code is confirmed in source.
  The only runtime unknown is whether the QA Docker containers are currently running —
  confirmed at Step 2 of execution.

---

## Definition of Done

1. Codex readonly source verification completed with no discrepancies.
2. Admin HTTP session established and verified.
3. V5, V6, V7 acceptance criteria all met.
4. `QA_REPORT.md` written with full evidence table and Final Classification section.
5. `metrics.json` written with `v5`, `v6`, `v7` outcomes and
   `full_http_session_validated` field.
6. `NOTES.md` has chronological execution log.
7. `RUN_STATE.json` updated to `stage=VERIFY` (pass) or `stage=BLOCKED` (fail).
8. No source PHP files modified. No secrets in any artifact.

---

## Ready for Planning

- [x] yes

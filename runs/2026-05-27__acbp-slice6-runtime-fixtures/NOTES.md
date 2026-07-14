# Notes

## Chronology

- [2026-05-28T13:40:00Z] Read `RUN_STATE.json`, `PLAN.md`, and existing run artifacts before edits.
- [2026-05-28T13:40:30Z] Created fixture files under `.qa/fixtures/` per approved plan.
- [2026-05-28T13:42:31Z] Verified QA runtime health via `./scripts/sf smoke` and docker status.
- [2026-05-28T13:42:49Z] Confirmed `wp_acb_customers` table exists after `ACB_Customer_DB::create_tables()`.
- [2026-05-28T13:42:54Z] Ran customer fixture script; result `customer_id_4=repaired`.
- [2026-05-28T13:43:23Z] V8 customer-check path passed (`acb_api_key_unavailable`, not `acb_customer_invalid`).
- [2026-05-28T13:43:23Z] V8 version-gate subtest failed (`v8_gate=FAIL`).
- [2026-05-28T13:43:23Z] V4 fixture test passed (`postA_found=yes`, `postA_score_int=yes`, `postB_present=no`, `v4=PASS`).
- [2026-05-28T13:43:23Z] V3 duplicate guard passed (`created1=1`, `created2=0`, `v3=PASS`).
- [2026-05-28T13:43:33Z] V5–V7 nonce feasibility probe succeeded (`nonce=352f65429f`).
- [2026-05-28T13:43:54Z] Direct WP-CLI admin handler probe callable but returned error scan outcome; marked V5–V7 deferred.

## Decisions

- Stayed within fixture-only scope; no source PHP changes under `includes/` or plugin bootstrap files.
- Used UPSERT-style fixture script for customer id=4 to handle pre-existing malformed records safely.
- Marked V5–V7 as `DEFERRED` in metrics due to incomplete end-to-end runtime behavior in CLI context.

## Follow-ups

- Re-run V8 gate in an environment with valid paired API key state that can reach version enforcement path.
- Execute V5–V7 via full admin HTTP flow (logged-in browser/session) to avoid CLI render-path SQL warning side effects.

- [2026-05-27T20:18:55Z] Dispatched custom to claude-plan via tmux. submit=yes

- [2026-05-28T12:54:52Z] Dispatched claude/plan to claude-plan via tmux. submit=no

- [2026-05-28T12:57:21Z] Dispatched claude/plan to claude-plan via tmux. submit=yes

- [2026-05-28T12:57:52Z] Dispatched gemini/discovery to gemini-discovery via tmux. submit=yes

- Approved plan at 2026-05-28T13:26:15Z.

- Locked active writer to codex at 2026-05-28T13:26:15Z.

- Approved plan at 2026-05-28T13:27:34Z.

- Locked active writer to codex at 2026-05-28T13:27:34Z.

- [2026-05-28T13:32:03Z] Dispatched codex/build to codex-build via tmux. submit=no

- Unlocked active writer at 2026-05-28T13:49:25Z.

- Completed stage BLOCKED at 2026-05-28T13:49:25Z.

- [2026-05-28T13:50:09Z] Dispatched claude/review to claude-plan via tmux. submit=no

- Locked active writer to codex at 2026-05-28T13:57:02Z.

- [2026-05-28T13:58:00Z] Applied minimal V8b eval-file patch scope (fixtures + run artifacts only).
- [2026-05-28T13:58:16Z] Ran `.qa/fixtures/setup-customer-id5.php`; output `customer_id_5=repaired`.
- [2026-05-28T13:58:16Z] Ran `.qa/fixtures/v8-gate-check.php`; output `v8_gate_error_code=acb_customer_invalid`, `v8_gate=FAIL`.
- Decision: retained `v8=FAIL`; run remains blocked on V8b despite eval-file rerun.

- Unlocked active writer at 2026-05-28T14:00:35Z.

- Locked active writer to codex at 2026-05-28T14:15:14Z.

- Locked active writer to codex at 2026-05-28T14:16:18Z.
- [2026-05-28T14:19:00Z] V8c diagnostic run constrained to `.qa/fixtures` and run artifacts only.
- [2026-05-28T14:19:35Z] Added safe diagnostics to `v8-gate-check.php` to print customer row presence and non-secret field presence.
- [2026-05-28T14:19:35Z] Confirmed `call_scan(5)` customer predicate inputs are satisfied (`site_url` present, `api_key_hash` present, row exists).
- [2026-05-28T14:19:35Z] V8 gate now returns `acb_version_mismatch`; classified V8 as PASS for gate test.
- Root cause: `acb_customer_invalid` is emitted only when pairing-shape fields are missing; current fixture state now satisfies those fields and reaches the intended version gate path.

- Unlocked active writer at 2026-05-28T14:23:06Z.

# PLAN — ACB Parent / Connector Split: Gap Closure

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-09
**Stage:** B — Plan (awaiting human approval before Stage C / Build)

---

## Goal

Close the 7 identified gaps between the current ACB codebase and the target
parent/connector architecture. Structural split already exists; gaps are in
protocol completeness, security, documentation, and operational UX.

---

## Assumptions

1. Parent and connector remain separate WordPress plugins on separate WP installations.
2. Auth model stays pull-based: parent calls connector, not the reverse.
3. Both plugins must still function independently (connector fails gracefully if unpaired).
4. No changes to LLM agents, orchestrator logic, or AEO modules — out of scope.
5. `php -l` + `bash scripts/sf smoke` are the minimum verification gate.

---

## Baseline / Current State

- Parent: 67 PHP files, ~33,891 LOC
- Connector: 7 PHP files, ~487 LOC
- Parent REST routes: 2 (`/pair`, `/ping`)
- Connector REST routes: 2 (`/scan`, `/publish`)
- Pairing flow: complete and working
- Scan/publish protocol: working but undocumented
- Gaps: 7 identified (see NOTES.md §3)

---

## Evidence to Inspect Before Build

Before implementing any step, the builder must read:

| Evidence | File | Why |
|---|---|---|
| Customers admin page | `includes/admin/class-acb-customers-page.php` | Confirm GAP-3 (no ping UI) |
| Orchestrator publish call | `includes/class-orchestrator.php` | Confirm GAP-7 (post_id storage) |
| Customer scans store | `includes/customers/class-acb-customer-scans.php` | Confirm how scan results are stored |
| Remote connector full file | `includes/customers/class-acb-remote-connector.php` | Confirm call_publish return handling |

---

## File Touch List

```
PROTOCOL.md                                            [new]
acb-site-connector/includes/class-connector-rest.php   [modify: add /status, /disconnect]
acb-site-connector/includes/class-connector-auth.php   [modify: harden key storage — decision pending Q2/Q3]
acb-site-connector/admin/class-connector-settings-page.php [modify: disconnect UI]
includes/admin/class-acb-customers-page.php            [modify: ping/check-connection + revoke UI]
includes/customers/class-acb-remote-connector.php      [modify: add call_status(), version gate]
includes/customers/class-acb-customers-rest.php        [possibly: document /ping, no logic change needed]
```

---

## Ordered Steps

### Step 1 — Protocol Documentation (GAP-4)
**Files:** `PROTOCOL.md` (new)
**Action:** Create a concise protocol document defining all REST routes, auth flow,
pairing sequence, payload schemas, error codes, and versioning policy.
Draft exists in NOTES.md §4. Finalize and commit.
**Why first:** All subsequent steps must reference this. Prevents drift.
**Verify:** File exists, is readable, no secrets.

### Step 2 — Connector `/status` Endpoint (GAP-1)
**Files:** `acb-site-connector/includes/class-connector-rest.php`
**Action:** Add `GET acb-connector/v1/status` route. Handler reads from
`ACB_Connector_Auth::get_credentials()`. Requires auth (Bearer token).
Returns `{paired, customer_id, connector_version, last_scan_at, last_article_at}`.
**Verify:** `php -l class-connector-rest.php`; curl test against a live instance.

### Step 3 — Parent: `call_status()` + version gate (GAP-1 + GAP-5)
**Files:** `includes/customers/class-acb-remote-connector.php`
**Action:**
- Add `call_status(int $customer_id)` method mirroring `call_scan` structure.
- Add `check_connector_version(int $customer_id, string $min_version)` helper.
- Gate `call_scan()` and `call_publish()` with version check (configurable min).
**Verify:** `php -l class-acb-remote-connector.php`.

### Step 4 — Admin UI: Check Connection (GAP-3)
**Files:** `includes/admin/class-acb-customers-page.php`
**Action:** Add a "Check Connection" admin action that calls `call_status()` for
a given customer and displays result inline. No page reload required (AJAX or
simple POST + redirect). Prerequisite: read the file first (Q1 from NOTES).
**Verify:** `php -l`, manual admin test.

### Step 5 — Disconnect / Revoke Flow (GAP-6)
**Files:**
- `acb-site-connector/includes/class-connector-rest.php` — add `POST /disconnect` (authenticated)
- `acb-site-connector/admin/class-connector-settings-page.php` — add "Disconnect" button
- `includes/admin/class-acb-customers-page.php` — add "Revoke API Key" action on parent
- `includes/customers/class-acb-pairing-manager.php` — add `revoke_api_key(int $customer_id)`
**Sequence:**
1. Parent "Revoke" clears the customer's `api_key_hash`, sets `status = pending`
2. Connector "Disconnect" clears wp_options credentials
These are independent actions; both should work without the other.
**Verify:** `php -l` all touched files.

### Step 6 — API Key Security Hardening (GAP-2) [DECISION REQUIRED]
**Decision gate:** Q3 — does the connector hash the stored API key?

Option A (current): Store plaintext. Simpler. Risk: wp_options exposure.
Option B (hardened): Store `hash('sha256', $api_key)`. Incoming Bearer is hashed
before `hash_equals()` comparison. More secure. Breaking change to existing pairs
(must re-pair after upgrade).

**Recommendation:** Option B. Document upgrade path in PROTOCOL.md.
**Files:** `acb-site-connector/includes/class-connector-auth.php`
**Verify:** `php -l`; pairing integration test.

### Step 7 — Publish Traceability (GAP-7) [DEPENDS ON ORCHESTRATOR READ]
**Files:** TBD — depends on evidence from `class-orchestrator.php`
**Action:** Ensure `post_id` and `edit_url` from `call_publish()` response are stored
in the corresponding suggestion record via `ACB_Customer_Suggestions::update()`.
**Verify:** `php -l`; trace suggestion DB record after a test publish.

---

## Verification Ladder

| Level | Command | When |
|---|---|---|
| Syntax | `php -l <file>` | After every file edit |
| Smoke | `bash scripts/sf smoke` | After each step completes |
| REST | `curl -s -X GET .../wp-json/acb-connector/v1/status -H "Authorization: Bearer <key>"` | After Step 2 |
| Integration | Pairing flow end-to-end on test instance | After Step 6 |
| Admin UI | Manual click test in WP admin | After Steps 4, 5 |
| Regression | Full smoke of both plugins | After all steps |

---

## Artifact Update Plan

| Artifact | When |
|---|---|
| `PROTOCOL.md` | Step 1 (create) |
| `QA_REPORT.md` | After verification at each step |
| `NOTES.md` | Update §7 open questions as resolved |
| `metrics.json` | Update after Step 7 (final counts) |
| `mailbox/claude/HANDOFF.md` | End of run |

---

## Risks / Rollback

| Risk | Mitigation |
|---|---|
| API key hashing (Step 6) breaks existing pairs | Document re-pair requirement; gate on plugin version bump |
| Disconnect flow (Step 5) accidentally revokes active customers | Require confirmation step in admin UI; add `are_you_sure` nonce check |
| Version gate (Step 3) locks out valid connectors | Make minimum version configurable; default to `1.0.0` (passes all current) |
| Admin UI changes (Steps 4, 5) add surface for CSRF | Use WP nonces on all admin-post actions |

---

## Priority Order (Pareto)

| Priority | Gap | Effort | Value |
|---|---|---|---|
| P1 | GAP-4: Protocol doc | Low | High — unblocks everything |
| P2 | GAP-1: /status endpoint | Low | High — enables health checks |
| P3 | GAP-3: Ping UI | Medium | High — operational value |
| P4 | GAP-6: Disconnect/revoke | Medium | Medium — completeness |
| P5 | GAP-5: Version gate | Low | Medium — safety net |
| P6 | GAP-2: Key hardening | Medium | Medium — security |
| P7 | GAP-7: post_id traceability | Low (after read) | Low-Medium |

---

## Approval Checkpoint

**This plan must be approved by a human before Stage C (Build) begins.**

Questions requiring decision before build:
1. Should the connector hash the stored API key? (Step 6, GAP-2)
2. Is the push/webhook model in scope for this release? (Q1 in NOTES)
3. Should Step 7 (post_id traceability) be deferred to a separate run?

Once approved, the recommended Stage C lead tool is **Codex CLI** for mechanical
implementation, with **Cursor** for micro-edit refinement and diff review.

# STAGE C PACKET — Slice 1: Status / Ping / Protocol Scaffold

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-09
**Slice:** 1 of N
**Lead tool:** Codex CLI
**Review tool:** Cursor (diff review), Claude (final)

---

## Approved Scope

Slice 1 closes three gaps from the pilot run, in this order:

| Gap | Description | Slice 1 |
|---|---|---|
| GAP-1 | No `/status` endpoint on connector | IN SCOPE |
| GAP-3 | `ping` not wired to parent admin UI | IN SCOPE |
| GAP-4 | No protocol contract document | IN SCOPE |
| GAP-5 | Version compatibility scaffold only | IN SCOPE (scaffold, not full gate) |
| GAP-2 | API key security hardening | OUT — deferred |
| GAP-6 | Disconnect / revoke flow | OUT — deferred |
| GAP-7 | post_id traceability | OUT — deferred |

---

## Explicit Non-Goals for Slice 1

- Do NOT implement key hashing, token rotation changes, or encryption changes
- Do NOT add a disconnect or revoke flow
- Do NOT add a webhook or push-to-parent mechanism
- Do NOT refactor `call_scan()` or `call_publish()` beyond adding the version scaffold
- Do NOT add a version hard-gate that blocks scan/publish on existing connectors
- Do NOT add AJAX — simple POST + redirect is acceptable for the admin UI
- Do NOT touch LLM agents, orchestrator, AEO modules, or scan adapter

---

## Exact File Touch List

```
acb-site-connector/includes/class-connector-rest.php     MODIFY
includes/customers/class-acb-remote-connector.php        MODIFY
includes/admin/class-acb-customers-page.php              MODIFY
PROTOCOL.md                                              CREATE (repo root)
```

No other files. No new files beyond PROTOCOL.md.

---

## Exact Endpoints Involved

### New endpoint (connector)
```
GET {connector_site}/wp-json/acb-connector/v1/status
Authorization: Bearer <api_key>
Response: 200 OK — see schema below
```

### Existing endpoint (parent) — no change, just documented
```
GET {parent_site}/wp-json/acb/v1/ping
Authorization: Bearer <api_key>
Response: 200 OK — existing behavior
```

---

## Expected Request / Response Schemas

### GET acb-connector/v1/status

**Request headers:**
```
Authorization: Bearer <api_key>
```

**Request body:** none

**Response (200):**
```json
{
  "paired": true,
  "customer_id": 42,
  "connector_version": "1.0.0",
  "last_scan_at": "2026-04-09T10:00:00+00:00",
  "last_article_at": "2026-04-09T11:00:00+00:00"
}
```

**Fields:**
- `paired` (bool) — true if credentials exist and api_key is non-empty
- `customer_id` (int|null) — from stored credentials; null if not paired
- `connector_version` (string) — `ACB_CONNECTOR_VERSION` constant
- `last_scan_at` (string|null) — ISO8601 from `ACB_Connector_Auth::get_credentials()['last_scan_at']`
- `last_article_at` (string|null) — from `get_credentials()['last_article']['created_at']` if set

**Error (401):**
```json
{"code":"acb_unauthorized","message":"Invalid or missing API key.","data":{"status":401}}
```

---

## UI Touchpoints

### Parent admin — Check Connection

**Location:** `ACB_Customers_Page::render_provision()` and `handle_post_actions()`

**Where:** The provision view (`?page=acb-customers&action=provision&id=N`) already shows:
- Pairing Token form (action: `generate_token`)
- Rotate API Key form (action: `rotate_key`)

**What to add:**
1. A third form in `render_provision()` — guarded by `! empty( $customer['site_url'] )`:
   - action value: `check_connection`
   - hidden field: `customer_id`
   - submit label: "Check Connection"
   - nonce: reuse existing `acb_customers_action` nonce action (same nonce key `acb_customers_nonce`)

2. A handler branch in `handle_post_actions()` for `$action === 'check_connection'`:
   - Call `ACB_Remote_Connector::call_status( $customer_id )`
   - On WP_Error: `add_settings_error(..., 'error')`
   - On success: `add_settings_error(..., 'success')` showing connector_version and last_scan_at
   - Optionally append a version-compat warning if connector_version < ACB_CONNECTOR_MIN_VERSION

**No AJAX needed.** POST + redirect via WP's standard admin form pattern.

---

## Version Compatibility Scaffold

**Location:** `ACB_Remote_Connector` class in `includes/customers/class-acb-remote-connector.php`

**What to add:**
- Class constant: `MIN_CONNECTOR_VERSION = '1.0.0'`
- Static method: `check_min_version( string $installed ): bool` — wraps `version_compare( $installed, self::MIN_CONNECTOR_VERSION, '>=' )`
- In Slice 1: call this in `call_status()` after a successful response; if version fails, still return the status payload but include a `version_warning` key. Do NOT block scan/publish yet.

---

## Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| `/status` called before pairing — returns 401 | Expected | Auth gate handles it; document in PROTOCOL.md |
| Admin check_connection called on unpaired customer | Low | Guard render with `! empty( $customer['site_url'] )` |
| Connector `last_article` field is null on first use | Normal | Handle null gracefully in handler and response |
| `version_compare` returns unexpected result on malformed version string | Low | Validate format before compare; treat malformed as fail |

---

## Rollback Notes

All changes are additive:
- Adding a new REST route to `class-connector-rest.php` is non-breaking (does not touch scan/publish)
- Adding `call_status()` to `ACB_Remote_Connector` is non-breaking (no existing callers)
- Adding `check_connection` form + handler in customers page is non-breaking (new action only)
- Creating PROTOCOL.md is purely additive (docs only)

Rollback = revert the 3 file changes. No DB migrations. No option changes. No schema changes.

---

## Smallest Acceptable Implementation Shape

Slice 1 is complete when:
1. `GET acb-connector/v1/status` returns a valid JSON payload when called with a valid Bearer token
2. `ACB_Remote_Connector::call_status()` is callable and returns either `WP_Error` or the status array
3. The provision page shows a "Check Connection" form that displays connector version and last scan on success
4. `PROTOCOL.md` exists at repo root with Slice 1 contract content
5. All 3 modified PHP files pass `php -l`
6. `bash scripts/sf smoke` passes

---

## Handoff Note for Codex

Read `STAGE_C_PLAN.md` for the ordered steps and exact code-level instructions.
Read `STAGE_C_VERIFICATION.md` for the exact verification commands after each step.
Read `PROTOCOL_CONTRACT_DRAFT.md` for the content to put in `PROTOCOL.md`.

Execute steps in order. Run `php -l` after every file edit. Append results to
`runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md` after each step.
Do not expand scope. Do not refactor surrounding code.

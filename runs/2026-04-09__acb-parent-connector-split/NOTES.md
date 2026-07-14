# NOTES — ACB Parent / Connector Split Discovery

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-09
**Stage:** A (Discovery) — read-only analysis

All claims below are grounded in direct file reads. Inferences are marked [INFERRED].

---

## 1. Current Architecture Map

### Parent Plugin — `autonomous-content-bot.php` + `includes/`

| Layer | Files | Status |
|---|---|---|
| Customer CRUD | `includes/customers/class-acb-customer-manager.php` | In parent ✓ |
| Customer DB schema | `includes/customers/class-acb-customer-db.php` | In parent ✓ |
| Quota enforcement | `includes/customers/class-acb-quota-manager.php` | In parent ✓ |
| Pairing manager | `includes/customers/class-acb-pairing-manager.php` | In parent ✓ |
| Remote connector client | `includes/customers/class-acb-remote-connector.php` | In parent ✓ |
| Scan adapter | `includes/customers/class-acb-customer-scan-adapter.php` | In parent ✓ |
| Suggestions | `includes/customers/class-acb-customer-suggestions.php` | In parent ✓ |
| Scans storage | `includes/customers/class-acb-customer-scans.php` | In parent ✓ |
| Customers REST | `includes/customers/class-acb-customers-rest.php` | In parent ✓ |
| LLM providers | `includes/llm-providers/` (3 providers + interface) | In parent ✓ |
| LLM client (factory) | `includes/class-llm-client.php` | In parent ✓ |
| Orchestrator | `includes/class-orchestrator.php` | In parent ✓ |
| Agents (15+) | `includes/agents/class-*.php` | In parent ✓ |
| AEO modules | `includes/aeo/class-*.php` (lifecycle, crawlers, etc.) | In parent ✓ |
| Review workflow | `includes/aeo/class-review-workflow.php` | In parent ✓ |
| Admin UI | `includes/admin/class-acb-*.php` | In parent ✓ |

**Parent REST routes (namespace: `acb/v1`):**
- `POST /pair` — pairing token exchange (unauthenticated)
- `GET  /ping` — connection health check (bearer-authenticated)

**Parent calls to connector (outbound HTTP):**
- `POST {site_url}/wp-json/acb-connector/v1/scan`
- `POST {site_url}/wp-json/acb-connector/v1/publish`

---

### Connector Plugin — `acb-site-connector/`

| Layer | Files | Status |
|---|---|---|
| Credential storage | `includes/class-connector-auth.php` | In connector ✓ |
| Pairing flow | `includes/class-connector-pairing.php` | In connector ✓ |
| Site scanner | `includes/class-connector-scanner.php` | In connector ✓ |
| Publisher | `includes/class-connector-publisher.php` | In connector ✓ |
| REST routes | `includes/class-connector-rest.php` | In connector ✓ |
| Admin settings page | `admin/class-connector-settings-page.php` | In connector ✓ |

**Connector REST routes (namespace: `acb-connector/v1`):**
- `POST /scan` — returns site content payload
- `POST /publish` — creates local draft, returns `{post_id, post_status, edit_url}`

**Auth on connector side:**
- Bearer token validation in `ACB_Connector_Auth::validate_request()`
- Uses `hash_equals($creds['api_key'], $api_key)` — plaintext comparison

---

## 2. What Already Matches the Goal Split

FACT: The structural separation already exists.
- Parent has all brain logic: LLM, agents, orchestration, quota, customer DB, review workflow.
- Connector has only local executor logic: scan, publish, auth credential storage.
- Communication is REST + bearer token, direction is parent→connector (pull model).
- Pairing flow is complete end-to-end: token generation (parent) → exchange (connector calls parent) → API key stored on both sides.
- Quota enforcement happens entirely on parent before calling connector. Correct placement.
- Scan-to-suggestion pipeline runs entirely on parent. Correct placement.

---

## 3. Gap Analysis — What Is Missing

### GAP-1: No `/status` endpoint on connector [HIGH PRIORITY]
- **Evidence:** `class-connector-rest.php` registers only `/scan` and `/publish`.
- **Impact:** Parent cannot verify a customer's connection is live without triggering a full scan.
- **Needed:** `GET acb-connector/v1/status` → `{paired: true, customer_id: int, connector_version: string, last_scan_at: string|null, last_article_at: string|null}`

### GAP-2: API key stored plaintext in connector wp_options [SECURITY]
- **Evidence:** `ACB_Connector_Auth::store_credentials()` writes `'api_key' => $api_key` directly.
  Parent stores only `api_key_hash` in the DB.
- **Impact:** If wp_options is exposed (DB dump, option export), the full bearer token leaks.
- **Needed:** Store a hashed form + the token separately, or accept the current model as
  intentional (connector needs the plaintext to send to parent... wait, no — the
  connector receives calls FROM the parent, so it validates incoming tokens against its
  stored copy). [INFERRED: plaintext storage is necessary for `hash_equals` comparison
  against the incoming Bearer token — unless we pre-hash both sides.]
- **Risk:** If the API key is hashed on the connector, the connector can no longer compare
  against the incoming plaintext Bearer. Would need constant-time hash of incoming token
  before comparing to stored hash. This is feasible.

### GAP-3: `acb/v1/ping` not wired to parent admin UI [UX]
- **Evidence:** `class-acb-customers-rest.php` registers `/ping` (GET, authenticated) but
  `includes/admin/class-acb-customers-page.php` has not been read yet — unknown if there
  is a "Check Connection" action. [EVIDENCE INCOMPLETE — mark as suspected gap.]
- **Impact:** Parent admin cannot quickly verify a customer's connector is live.
- **Needed:** Admin action button → calls parent's remote connector client → GET ping → shows result.

### GAP-4: No protocol contract document [DOCUMENTATION]
- **Evidence:** No `PROTOCOL.md` or shared schema file exists in either plugin or the repo root.
- **Impact:** Connector versioning, payload changes, or new endpoints are undocumented.
  Any implementation divergence is invisible until runtime.
- **Needed:** `PROTOCOL.md` defining: REST namespaces, auth method, pairing flow,
  scan payload schema, publish payload schema, status endpoint schema, error codes.

### GAP-5: No connector version gating on parent [COMPATIBILITY]
- **Evidence:** `ACB_Pairing_Manager::exchange_token()` stores `connector_version` in the
  customer record. `ACB_Remote_Connector::call_scan()` and `call_publish()` do not check it.
- **Impact:** Parent may call endpoints that don't exist in older connector versions.
- **Needed:** Version check before calling connector endpoints; return graceful error if
  connector is below minimum required version.

### GAP-6: No disconnect/unpair flow [COMPLETENESS]
- **Evidence:** `ACB_Connector_Auth::clear_credentials()` exists but is not called from
  any REST endpoint or admin action. No `POST acb-connector/v1/disconnect` endpoint exists.
- **Impact:** Unpair requires manual DB edit or plugin reinstall.
- **Needed:** Connector admin UI "Disconnect" button + parent admin "Revoke" action.

### GAP-7: Connector publish response not stored in suggestion record [TRACEABILITY]
- **Evidence:** `ACB_Remote_Connector::call_publish()` returns the connector's `{post_id, edit_url}`
  but the caller (presumably the orchestrator or suggestion workflow) must handle storage.
  [EVIDENCE INCOMPLETE — orchestrator/suggestion update path not fully traced.]
- **Impact:** May lose the connector's post_id if the caller discards the response.

---

## 4. Proposed Protocol Contract (Draft)

### Auth
- Direction: Parent → Connector
- Method: HTTP Bearer token
- Header: `Authorization: Bearer <api_key>`
- Key lifecycle: generated during pairing, stored plaintext on connector, hashed on parent

### REST Namespaces
- Parent exposes: `acb/v1`
- Connector exposes: `acb-connector/v1`

### Pairing Flow (already implemented)
1. Parent admin generates pairing token (48hr expiry)
2. Connector admin enters parent URL + token
3. Connector POSTs `{pairing_token, site_url, connector_version}` to `POST acb/v1/pair`
4. Parent validates token, generates API key, returns `{customer_id, api_key}`
5. Connector stores credentials in wp_options

### Scan Payload Schema (connector → parent, via POST body response)
```
{
  site_url: string,
  scanned_at: ISO8601,
  connector_version: string,
  post_count: int,
  posts: [{
    id: int, type: string, title: string, url: string,
    excerpt: string, categories: string[], tags: string[],
    published_at: ISO8601, modified_at: ISO8601, word_count: int
  }]
}
```

### Publish Payload Schema (parent → connector, POST body)
```
{
  title: string (required),
  content: string (required),
  excerpt: string (optional),
  categories: string[] (optional),
  tags: string[] (optional),
  meta: {key: value} (optional)
}
```

### Publish Response Schema (connector → parent)
```
{
  post_id: int,
  post_status: "draft",
  edit_url: string,
  created_at: ISO8601
}
```

### Status Endpoint (MISSING — to be added)
```
GET acb-connector/v1/status → {
  paired: bool,
  customer_id: int,
  connector_version: string,
  last_scan_at: ISO8601|null,
  last_article_at: ISO8601|null
}
```

### Error Codes
- `acb_unauthorized` (401) — invalid/missing Bearer token
- `acb_forbidden` (403) — suspended customer
- `acb_scan_failed` — scan error
- `acb_missing_title` / `acb_missing_content` (400) — publish validation

---

## 5. File Touch Candidates for Implementation

| Gap | Files to create or modify |
|---|---|
| GAP-1 (status endpoint) | `acb-site-connector/includes/class-connector-rest.php` |
| GAP-2 (key security) | `acb-site-connector/includes/class-connector-auth.php` |
| GAP-3 (ping UI) | `includes/admin/class-acb-customers-page.php`, `includes/customers/class-acb-remote-connector.php` |
| GAP-4 (protocol doc) | `PROTOCOL.md` (new) |
| GAP-5 (version gating) | `includes/customers/class-acb-remote-connector.php` |
| GAP-6 (disconnect) | `acb-site-connector/includes/class-connector-rest.php`, `acb-site-connector/admin/class-connector-settings-page.php`, `includes/admin/class-acb-customers-page.php` |
| GAP-7 (post_id storage) | Need to trace caller in orchestrator first |

---

## 6. Evidence Paths for Later Stages

- Scan payload schema: `acb-site-connector/includes/class-connector-scanner.php:13–65`
- Publish payload schema: `acb-site-connector/includes/class-connector-publisher.php:13–60`
- Remote connector calls: `includes/customers/class-acb-remote-connector.php`
- Parent REST routes: `includes/customers/class-acb-customers-rest.php`
- Auth flow: `acb-site-connector/includes/class-connector-auth.php` + `acb-site-connector/includes/class-connector-pairing.php`
- Quota enforcement: `includes/customers/class-acb-quota-manager.php`

---

## 7. Open Questions (Unresolved)

- Q1: `includes/admin/class-acb-customers-page.php` — does it have a "ping/check connection" action? Not yet read.
- Q2: Where does the orchestrator call `ACB_Remote_Connector::call_publish()`? Does it store `post_id` on the suggestion? Not traced.
- Q3: Should API key hashing on the connector use SHA-256 + constant-time compare of hashed incoming token? Feasible but requires protocol doc update.
- Q4: Is push model (connector → parent webhook) in scope for this pilot? Current answer: no.

---

## Stage C (Slice 1) Build Notes — 2026-04-11

- Implemented connector `/status` route and handler, parent `call_status()` + version scaffold, and admin "Check Connection" wiring.
- Created `PROTOCOL.md` from approved contract draft (Slice 1 only).
- Live `/status` checks: valid-token request BLOCKED because `acb_connector_credentials` option missing in local QA WP instance. Invalid/no-auth requests returned 404 `rest_no_route` (connector route not active on local WP instance).
- Manual wp-admin verification BLOCKED due to no interactive browser in this environment.

---

## Remote Deployment (Slice 1) — Build Complete — 2026-04-11
- Built parent zip: `dist/autonomous-content-bot-2.1.0-slice1.zip`
- Built connector zip: `dist/acb-site-connector-1.0.0.zip`
- Awaiting SSH details for po-m.site (user/host/wp_path) to run remote audit/install.
- Connector site deployment (asi2000s.com) intentionally not started per instructions.

---

## Remote Live Re-Verification — 2026-04-11
- /status route on asi2000s.com returns 401 without auth (route live).
- Valid/invalid/no-auth checks completed; valid-token used in-memory only.
- Parent call_status(3) returned expected payload.
- Admin UI "Check Connection" not re-verified in this step.

---

## Slice 1 Finalization — 2026-04-11
- Manual wp-admin UI verification for "Check Connection" is still missing.
- No evidence beyond `logs/parent-admin-ui-check.txt` (marked NOT COMPLETED).
- Verdict remains PARTIAL pending UI confirmation on po-m.site.

---

## Manual UI Verification Received — 2026-04-11
- Page: https://po-m.site/wp-admin/admin.php?page=acb-customers&action=provision&id=3
- Customer/site: asi200s
- Check Connection visible: yes
- Submission: success
- Message: "Connector is live. Version: 1.0.0. Last scan: never."
- Errors: none
- Screenshots: captured (before/after)
- Verdict: PASS


---

## 5. Slice 2A — API Key Hash Migration (2026-04-12)

- Updated connector auth to support legacy `api_key` and migrate to `api_key_hash` on first successful auth.
- Added in-memory compatibility marker so `/status` continues to report paired after migration.
- Validation now hashes incoming bearer and compares to stored `api_key_hash`.
- Redacted a literal fixture token string from `READY_FOR_REVERIFY_PROMPT.md` (now placeholder `TEST_TOKEN`).

---

## Slice 2 Closeout Notes — 2026-04-13

- Added connector `POST /disconnect` endpoint with auth gate; clears credentials locally.
- Repeated disconnect after a successful authenticated disconnect returns 401 (controlled failure).
- Post-disconnect state: `acb_connector_credentials` is empty; `api_key_hash` absent.
- Post-disconnect `/status`, `/scan`, `/publish` return 401 as expected.
- Connector admin UI now includes a Disconnect button when paired (server-side render proof).
- Connector version bumped to 1.1.0; PROTOCOL.md updated to reflect hash storage and disconnect endpoint.
- SQL warning from `ACB_Quota_Manager::get_usage()` appeared during render checks; pre-existing and out of scope.

---

## Slice 2D — Step 2D Runtime Verification (2026-04-12)
- Local QA customer seeded (ID 1) with hash + encrypted key for test; no key material printed.
- Revoke executed via wp-cli with HTTP calls blocked: succeeded locally (`HTTP_CALLED=no`).
- Persisted state confirmed: status `disconnected`, `api_key_hash` NULL, encrypted secret removed.
- Post-revoke auth fails with previously valid key.
- Pre-revoke auth OK confirms Step 2A path intact when revoke not invoked.
- Leak check: placeholders only; no live tokens in artifacts.

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2d-precheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2d-revoke.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2d-state-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2d-post-revoke-auth.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2d-no-regression.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2d-leak-check.txt`

---

## Slice 3 — Traceability (2026-04-13)

- Added traceability columns to `acb_customer_suggestions` and verified via DESCRIBE.
- `update_connector_result()` writes connector post_id/edit_url/published_at and parsed timestamp.
- Real-row before/after proof recorded (suggestion id + fields changed).
- Orchestrator writes connector response fields and assigns `$state->published_post_id`.
- E2E publish test blocked: customer not paired in QA DB (no connector), but static + unit-style checks PASS.
- D3 deferred: MIN_CONNECTOR_VERSION remains 1.0.0; no connector-side version bump.
- Smoke check is supporting only; docker permission denied noted as non-scope.
- Leak scan: placeholders only.

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3a-php-lint.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3a-schema-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-precheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3b-php-lint.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3b-method-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3b-write-read.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3b-null-handling.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3c-php-lint.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3c-orchestrator-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3c-e2e-suggestion.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3c-zero-sugid.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3d-version-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3e-protocol-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-smoke.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-leak-check.txt`

---

## Slice 3 — E2E Rerun (2026-04-13)

- SSH target: `root@po-m.site`; resolved WP path `/var/www/html` via wp-cli.
- E2E publish succeeded (connector returned post_id, created_at), but edit_url missing.
- `$state->published_post_id` remained 0, indicating live parent code not reflecting Slice 3 D4.
- DB readback failed because traceability columns are missing on live parent schema.
- Quota SQL warning occurred during publish (usage_log insert syntax error); treated as pre-existing/non-scope.

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3c-e2e-suggestion-rerun.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3c-e2e-db-readback.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3c-e2e-postcheck.txt`

---

## Slice 3 — Live Parent Fix + Rerun (2026-04-13)

- Root cause: live parent code and DB schema were out of date (DB_VERSION 1.0; traceability columns missing; update_connector_result absent).
- Deployed updated parent plugin by replacing `/wp-content/plugins/autonomous-content-bot` with Slice 3 build; reactivated plugin.
- Ran `ACB_Customer_DB::create_tables()` + `update_table_version()` to migrate schema.
- Live schema now includes connector columns; db_version 1.1.
- E2E publish rerun succeeded; `connector_post_id` and `connector_published_at` persisted; `connector_edit_url` null (connector response missing edit_url).
- `$state->published_post_id` now set (826).
- Quota SQL warning appeared during publish; pre-existing and out of scope.

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-audit.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-code-deploy.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-schema-fix.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-postcheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-rerun.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-db-readback.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-leak-check.txt`

---

## Slice 4 — Local Fix + Deployment Attempt (2026-04-13)

- Connector edit_url fix applied locally (`admin_url()` replaces `get_edit_post_link()`).
- Connector version already at `1.1.0` (header + constant).
- Connector zip built: `acb-site-connector-1.1.0.zip` (contents checked; no secrets).
- SSH to `asi2000s.com` timed out during pre-deploy plugin list check.
- Backup/deploy/activation/status/E2E/DB readback not executed.
- `MIN_CONNECTOR_VERSION` not bumped; `PROTOCOL.md` left unchanged (D3 remains deferred).

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-precheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-connector-code-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-version-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-leak-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-build.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-backup.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-deploy.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-activation-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-e2e-rerun.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-db-readback.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-protocol-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-postcheck.txt`

---

## Slice 4 — Live Re-Verification (2026-04-14)

- Manual connector update on asi2000s.com acknowledged (wp-admin upload; plugin active at 1.1.0).
- Live status check failed: QA customer disconnected; `api_key_hash` absent.
- Publish rerun failed: `Customer not paired`.
- DB readback: connector fields null for latest suggestion.
- MIN_CONNECTOR_VERSION remains 1.0.0 (D3 not bumped in this rerun-only scope).

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-version-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-status-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-e2e-rerun.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-db-readback.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-postcheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-live-leak-check.txt`

---

Cursor rule placement validated. AI_CONSTITUTION.md already includes Cursor in the factory hierarchy; Cursor-specific instructions belong only in .cursor/rules/00-software-factory.mdc. No constitution rewrite required.

Slice 4 prompt files created under runs/2026-04-09__acb-parent-connector-split/prompts/. No runtime code or constitution files changed.

---

## Slice 4 — Closeout Attempt (2026-05-18)

- Scope held to Slice 4 verification/artifacts only; no runtime code changes.
- Parent pairing prerequisite check (customer id 3 / `https://www.asi2000s.com`) returned:
  - `status: disconnected`
  - `api_key_hash_present: no`
  - `connector_version: 1.0.0`
- Parent status call check returned: `acb_customer_invalid` / `Customer not paired.`
- Per closeout plan, execution stopped before publish and DB persistence checks.
- Connector admin connected-state confirmation was not run because pairing prerequisite failed at parent gate.

Evidence logs:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-closeout-precheck.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-closeout-pairing-parent.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-closeout-status-check.txt`

Outcome:
- Slice 4 remains **PARTIAL** (blocked on pairing restoration).
- Slice 5 remains **NOT READY**.

### Operator-confirmed rerun (same date)
- Operator reported parent/connector admin screens as connected/active.
- Hidden gate recheck from parent wp-cli still returned:
  - `status: disconnected`
  - `api_key_hash_present: no`
  - `call_status_error: acb_customer_invalid / Customer not paired`
- Per scope rules, downstream live checks were not executed.
- New evidence: `runs/2026-04-09__acb-parent-connector-split/logs/slice4-closeout-gate-check.txt`

### Customer id resolution (2026-05-18)
- Read-only check on `po-m.site` found two rows for `site_url` containing `asi2000s.com`:
  - id `3`: `disconnected`, connector `1.0.0`, no `api_key_hash` (stale/unpaired)
  - id `4`: `active`, connector `1.1.0`, `api_key_hash` present (active pair)
- `ACB_Remote_Connector::call_status(4)` succeeded and returned:
  - `paired: true`
  - `customer_id: 4`
  - `connector_version: 1.1.0`
- Recommendation for Slice 4 live verification target: use customer id `4` (not id `3`).

Evidence:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-customer-id-resolution.txt`

### Slice 4 closeout completion with customer id 4 (2026-05-18)
- Executed Slice 4 live verification against active paired customer id `4`.
- `call_status(4)` returned `paired=true`, `connector_version=1.1.0`.
- Publish flow succeeded; response contained non-null `edit_url`:
  - `https://www.asi2000s.com/wp-admin/post.php?post=829&action=edit`
- DB readback for suggestion id `4` confirmed:
  - `connector_post_id=829` present
  - `connector_published_at` present
  - `connector_edit_url` present
  - `connector_edit_url` exactly matches connector response
  - `state.published_post_id=829` (matches published post id)
- Slice 4 is now PASS.

Evidence:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-id4-status-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice4-id4-publish-db-check.txt`

### Slice 5 U3 pre-gate inventory (2026-05-18)
- Read-only parent DB inventory executed on `po-m.site` for all `acb_customers` rows.
- Classification summary:
  - Group 1 (active + paired + version >= 1.1.0): `1` (customer id `4`)
  - Group 2 (active + paired + version < 1.1.0): `0`
  - Group 3 (active but not paired): `0`
  - Group 4 (inactive/disconnected/stale): `3` (includes customer id `3`, disconnected)
- U3 conclusion: cleared for current active paired customers; hard-gating to `1.1.0` is safe based on this inventory snapshot.

Evidence:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice5-active-connector-inventory.txt`

### Slice 5 follow-up: contract alignment + negative proof (2026-05-19)
- Renamed Slice 5 error codes to approved contract:
  - `acb_publish_invalid_response` -> `acb_edit_url_missing`
  - `acb_connector_version_blocked` -> `acb_version_mismatch`
- Updated protocol to document `acb_version_mismatch` and `acb_edit_url_missing`.
- Negative gate proof:
  - Local reflection against updated source returned `acb_version_mismatch` with status `426` for connector version `1.0.0`.
  - Controlled remote toggle on customer id `4` restored connector version from `1.0.0` back to `1.1.0` and left final state restored.
- Post-restore id `4` checks passed (`call_status(4)` with `1.1.0`, publish positive path with non-empty `edit_url`).

Evidence:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice5-contract-fix-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice5-negative-version-gate-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice5-post-restore-id4-check.txt`

### Slice 5 remote parity + live gate closure (2026-05-19)
- Live parity check on `po-m.site` initially failed: remote `class-acb-remote-connector.php` was stale.
- Deployed only `includes/customers/class-acb-remote-connector.php` to live parent (backup created first).
- Post-deploy parity re-check passed:
  - remote markers present (`MIN_CONNECTOR_VERSION=1.1.0`, `acb_version_mismatch`, `acb_edit_url_missing`, hard-gate calls)
  - remote checksum matches local checksum exactly.
- Live negative gate proof on customer id `4`:
  - temporary `connector_version=1.0.0`
  - `call_publish(4, ...)` returned `acb_version_mismatch` (status `426`)
  - immediately restored to `1.1.0`
  - post-restore `call_status(4)` passed with runtime `1.1.0`
- Live post-parity positive regression:
  - `call_status(4)` PASS
  - publish PASS with non-empty `edit_url`

Evidence:
- `runs/2026-04-09__acb-parent-connector-split/logs/slice5-remote-parity-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice5-live-negative-gate-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice5-live-post-parity-positive-check.txt`

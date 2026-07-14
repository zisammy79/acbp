# PLAN.md — ACB Customers Feature

**Feature:** ACB Customers + ACB Site Connector
**Status:** Stage B — Approved. Ready for Stage C (Build) after human sign-off on this file.
**Date:** 2026-03-31
**Spec:** `docs/project/customers/SPEC.md`
**REST Contract:** `docs/project/customers/REST_CONTRACT.md`

---

## Goal

Add a fully functional "ACB Customers" management capability to the parent ACB plugin, and produce a lightweight "ACB Site Connector" plugin that customers install on their own WordPress sites. All generation, quota, and intelligence remain on the parent. The connector is a thin authenticated relay.

---

## Assumptions

1. Parent ACB is running on a publicly accessible WP installation (connector must reach it via HTTPS).
2. Customer WP sites are also publicly accessible (parent must reach connector REST endpoints).
3. Existing `dbDelta()` pattern (used in `acb_aeo_audits`) is the safe migration path for new tables.
4. Existing `class-orchestrator.php` runs the pipeline; customer generation is a new caller path, not a rewrite.
5. Existing `class-content-gap-analyzer.php` compatibility with connector scans is not guaranteed; add a small adapter/normalizer layer on the parent side and only touch the analyzer if a tiny safe change is required.
6. No third-party billing or licensing library is introduced in MVP.
7. ACB Site Connector lives in this repo at `acb-site-connector/` and is separately installable.
8. HTTPS is required in production; local development exceptions are allowed for `localhost`, `127.0.0.1`, and `*.local`.
9. Parent stores connector API key encrypted at rest for outbound calls; pairing fails with `acb_crypto_unavailable` if crypto is unavailable.

---

## File Touch List

### Parent ACB Plugin — New Files

```
includes/customers/
  class-acb-customer-db.php          DB schema creation, table name constants
  class-acb-customer-manager.php     CRUD operations for acb_customers
  class-acb-quota-manager.php        check(), increment(), reset(), get_usage()
  class-acb-pairing-manager.php      generate_pairing_token(), exchange_token(), rotate_key()
  class-acb-remote-connector.php     HTTP client: call_scan(), call_publish() on customer site
  class-acb-customers-rest.php       REST route registration + handlers for /pair, /ping
  class-acb-customer-suggestions.php Suggestion storage (reused or new table)

includes/admin/
  class-acb-customers-page.php       Admin menu, list view, add/edit/detail/provision screens
```

### Parent ACB Plugin — Modified Files

```
autonomous-content-bot.php
  → require_once new customer module files
  → register ACB_Customers_Page menu hook
  → register REST routes hook (rest_api_init)
  → register daily quota rollover cron event (wp_schedule_event)

includes/class-orchestrator.php
  → accept optional $customer_id parameter in run() or equivalent entry point
  → pass customer context to publisher agent so article can be routed to customer site
  (minimal change: one optional parameter + one conditional branch in publisher handoff)
```

### Parent ACB Plugin — Files Read But Not Modified

```
includes/aeo/class-content-gap-analyzer.php  (reused as-is or with minimal input adaptation)
includes/class-llm-client.php                (reused as-is)
includes/class-base-agent.php                (reused as-is)
All existing agent files                     (reused as-is)
```

---

### ACB Site Connector — New Plugin (separate directory)

```
acb-site-connector/
  acb-site-connector.php              Plugin bootstrap, constants, load sequence
  includes/
    class-connector-auth.php          validate_request(), store_credentials(), clear_credentials()
    class-connector-scanner.php       scan_site(): crawl posts/pages, return structured payload
    class-connector-publisher.php     create_draft($article_data): create WP post, return post ID
    class-connector-rest.php          Register REST routes: /scan, /publish
    class-connector-pairing.php       do_pair($parent_url, $pairing_token): call parent /pair endpoint
  admin/
    class-connector-settings-page.php Settings page UI: connection form, status, last sync info
  assets/
    css/connector-admin.css           Minimal styles for settings page
```

---

## Ordered Implementation Phases

### Phase 1 — DB Foundation (parent plugin)

**Goal:** All new tables exist and can be created/upgraded cleanly.

Steps:
1. Create `includes/customers/class-acb-customer-db.php`.
   - Define table name constants: `ACB_TABLE_CUSTOMERS`, `ACB_TABLE_USAGE_LOG`, `ACB_TABLE_SCANS`.
   - Implement `create_tables()` using `dbDelta()` with exact schemas from SPEC.md (including `acb_customer_suggestions` if new table is used).
   - Implement `get_table_version()` / `update_table_version()` via `wp_options`.
2. Hook `ACB_Customer_DB::create_tables()` to plugin `register_activation_hook` and a version-checked `plugins_loaded` handler.
3. Add `autonomous-content-bot.php` require for the new DB class.

Verification:
```bash
# After activating plugin on a test WP install:
wp db query "SHOW TABLES LIKE '%acb_customer%';"
# Expected: acb_customers, acb_usage_log, acb_customer_scans, acb_customer_suggestions (if used)
wp db query "DESCRIBE $(wp eval 'echo $GLOBALS[\"wpdb\"]->prefix;')acb_customers;"
```

---

### Phase 2 — Customer Manager + Quota Manager (parent plugin)

**Goal:** Core business logic classes exist and are unit-testable in isolation.

Steps:
1. Create `includes/customers/class-acb-customer-manager.php`.
   - `create($data)`: validates, inserts row, returns customer_id.
   - `get($id)`, `get_all()`, `update($id, $data)`, `delete($id)`.
   - `set_status($id, $status)`.
2. Create `includes/customers/class-acb-quota-manager.php`.
   - `check($customer_id)`: returns `true` (allowed) or `WP_Error` (blocked). Respects NULL limit = unlimited.
   - `increment($customer_id)`: UPSERT into `acb_usage_log` for current `YYYY-MM`.
   - `get_usage($customer_id, $year_month = null)`: returns current count.
   - `reset_all_for_new_month()`: sets `articles_generated = 0` for all records in current month if not already reset. Idempotent.
3. Add suggestion storage:
   - First check for existing ACB suggestion/planner storage that can be reused with minimal changes and a customer context.
   - If none: create `includes/customers/class-acb-customer-suggestions.php` for CRUD on `acb_customer_suggestions`.
4. Register cron: `acb_daily_quota_rollover` event. Schedule daily (idempotent month rollover in code).
5. Hook `ACB_Quota_Manager::reset_all_for_new_month()` to the daily cron event.

Verification:
```bash
# Manual WP-CLI test:
wp eval "ACB_Customer_Manager::create(['name' => 'Test Co', 'monthly_limit' => 5]);"
wp eval "var_dump(ACB_Quota_Manager::check(1));"       # true (0 < 5)
wp eval "ACB_Quota_Manager::increment(1);"
wp eval "var_dump(ACB_Quota_Manager::get_usage(1));"   # 1
# Repeat increment 4 more times, then:
wp eval "var_dump(ACB_Quota_Manager::check(1));"       # WP_Error quota_exceeded
```

---

### Phase 3 — Pairing Manager + REST Routes (parent plugin)

**Goal:** Parent can issue pairing tokens and exchange them for API keys via REST.

Steps:
1. Create `includes/customers/class-acb-pairing-manager.php`.
   - `generate_pairing_token($customer_id)`: generates 32-byte random token, stores SHA-256 hash + 48h expiry, returns plaintext token.
   - `exchange_token($pairing_token, $site_url, $connector_version)`: validates hash + expiry + status=pending → generates `api_key`, stores hash, clears pairing fields, sets status=active, records site_url. Returns `[customer_id, api_key]` or `WP_Error`.
   - `rotate_key($customer_id)`: generates new api_key, stores new hash, invalidates old. Returns new plaintext key once.
   - `validate_api_key($customer_id, $api_key)`: compare SHA-256(key) to stored hash.
2. Create `includes/customers/class-acb-customers-rest.php`.
   - Register namespace: `acb/v1`.
   - `POST /acb/v1/pair`: no auth required; validate pairing token; return `{customer_id, api_key}`.
   - `GET /acb/v1/ping`: requires API key; validate key; return `{status: ok, customer_id}`.
   - Auth middleware: `validate_customer_request($request)` — extracts `Authorization: Bearer` header, finds customer by matching hash, returns customer record or `WP_Error`.
3. Hook `register_rest_routes` to `rest_api_init`.

Verification:
```bash
# Generate a pairing token for customer ID 1:
wp eval "echo ACB_Pairing_Manager::generate_pairing_token(1);"

# Exchange it:
curl -s -X POST https://parent.local/wp-json/acb/v1/pair \
  -H "Content-Type: application/json" \
  -d '{"pairing_token":"<token>","site_url":"https://customer.local","connector_version":"1.0.0"}'
# Expected: {"customer_id":1,"api_key":"<key>"}

# Ping with the returned key:
curl -s https://parent.local/wp-json/acb/v1/ping \
  -H "Authorization: Bearer <key>"
# Expected: {"status":"ok","customer_id":1}

# Attempt replay of used pairing token:
curl -s -X POST https://parent.local/wp-json/acb/v1/pair \
  -H "Content-Type: application/json" \
  -d '{"pairing_token":"<same_token>","site_url":"https://customer.local","connector_version":"1.0.0"}'
# Expected: 4xx error, token already used
```

---

### Phase 4 — ACB Site Connector Plugin (skeleton + pairing + scan + publish)

**Goal:** Connector plugin installs, pairs, accepts scan trigger, accepts article push.

Steps:
1. Create `acb-site-connector.php` plugin bootstrap.
   - Define `ACB_CONNECTOR_VERSION`, `ACB_CONNECTOR_DIR`.
   - Load class files. Register activation/deactivation hooks.
2. Create `includes/class-connector-auth.php`.
   - `validate_request($request)`: extract Authorization header, compare to stored `api_key`. Return `true` or `WP_Error`.
   - `store_credentials($parent_url, $customer_id, $api_key)`: save to `wp_options`.
   - `get_credentials()`: return stored array or null.
   - `clear_credentials()`: delete from options.
3. Create `includes/class-connector-pairing.php`.
   - `do_pair($parent_url, $pairing_token)`: POST to `{parent_url}/wp-json/acb/v1/pair` with local `site_url` + `connector_version`. On success: call `store_credentials()`. Return result or `WP_Error`.
4. Create `includes/class-connector-scanner.php`.
   - `scan_site()`: query WP for published posts and pages (ID, title, URL, excerpt, categories, publish date). Return as JSON-serializable array. Cap at 500 items for MVP.
5. Create `includes/class-connector-publisher.php`.
   - `create_draft($article_data)`: accept `{title, content, excerpt, categories, tags, meta}`. Insert as `post_status=draft`. Return `{post_id, edit_url}`.
6. Create `includes/class-connector-rest.php`.
   - Register namespace: `acb-connector/v1`.
   - `POST /acb-connector/v1/scan`: auth required; call `scan_site()`; return payload.
   - `POST /acb-connector/v1/publish`: auth required; call `create_draft($body)`; return `{post_id, edit_url}`.
7. Create `admin/class-connector-settings-page.php`.
   - Settings page under Tools or Settings menu (configurable).
   - Form: parent URL + pairing token + Connect button.
   - Status display: connected badge, customer ID, last scan, last article.
   - Test Connection button (AJAX → GET /acb/v1/ping).
   - Disconnect button (clears credentials).

Verification:
```bash
# On customer WP install:
wp plugin activate acb-site-connector

# Trigger scan directly (simulate parent call):
curl -s -X POST https://customer.local/wp-json/acb-connector/v1/scan \
  -H "Authorization: Bearer <api_key>"
# Expected: JSON array of posts/pages

# Trigger publish:
curl -s -X POST https://customer.local/wp-json/acb-connector/v1/publish \
  -H "Authorization: Bearer <api_key>" \
  -H "Content-Type: application/json" \
  -d '{"title":"Test Article","content":"<p>Hello world.</p>","excerpt":"Test"}'
# Expected: {"post_id":123,"edit_url":"https://customer.local/wp-admin/post.php?post=123&action=edit"}

# Verify draft exists:
wp post get 123 --field=post_status
# Expected: draft

# Missing/invalid auth:
curl -s -X POST https://customer.local/wp-json/acb-connector/v1/scan
# Expected: 401 Unauthorized
```

---

### Phase 5 — Remote Connector Client + Orchestrator Integration (parent plugin)

**Goal:** Parent can trigger scan and push articles to customer sites. Generation pipeline uses customer context.

Steps:
1. Create `includes/customers/class-acb-remote-connector.php`.
   - `call_scan($customer_id)`: GET customer record, call `POST {site_url}/wp-json/acb-connector/v1/scan` with API key header, store result in `acb_customer_scans`, return scan record ID or `WP_Error`.
   - `call_publish($customer_id, $article_data)`: call `POST {site_url}/wp-json/acb-connector/v1/publish` with API key header, return `{post_id, edit_url}` or `WP_Error`.
   - HTTP via `wp_remote_post()` / `wp_remote_get()`. Timeout: 30s for scan, 15s for publish.
   - On HTTP failure or non-2xx: return `WP_Error` with response code + body.
2. Modify `includes/class-orchestrator.php`.
   - Add optional `$customer_id` parameter to the main `run()` method (or equivalent entry point).
   - If `$customer_id` is set: after pipeline completes, pass article output to `ACB_Remote_Connector::call_publish($customer_id, $article_data)` instead of (or in addition to) local WP publisher.
   - If publish to customer site fails: log error, do not increment quota.
3. Integrate quota gate: before calling `$orchestrator->run(...)` for a customer, call `ACB_Quota_Manager::check($customer_id)`. On `WP_Error`: mark suggestion blocked, return early.
4. On successful `call_publish()`: call `ACB_Quota_Manager::increment($customer_id)`.

Verification:
```bash
# Full end-to-end test (two local WP installs):
# 1. Create customer on parent, pair connector on customer site.
# 2. Trigger scan from parent admin UI.
# 3. Approve a suggestion for customer with limit = 1.
# 4. Confirm article appears as draft on customer site.
# 5. Try to generate a second article — confirm hard block.
wp eval "var_dump(ACB_Quota_Manager::check(1));" # WP_Error quota_exceeded
```

---

### Phase 6 — Parent Admin UI

**Goal:** All customer management screens exist and are functional.

Steps:
1. Create `includes/admin/class-acb-customers-page.php`.
   - Register top-level admin menu: "ACB Customers" with dashicon `dashicons-groups`.
   - List view: table with columns: Name, Site URL, Status, Usage (X / limit), Last Scan, Actions (View/Edit, Provision, Suspend, Delete).
   - Add Customer screen: form with Name, Monthly Limit fields.
   - Customer Detail/Edit screen: edit fields + tabbed sub-sections: Suggestions, Generation Log, Scan History, Connection Info.
   - Provision screen: display parent site URL (auto-filled), pairing token (masked after first view), copy button, regenerate token button.
   - Suggestions sub-section: list with status badges, Approve / Dismiss buttons (AJAX), blocked status clearly labeled "Blocked — monthly limit reached".
2. Add AJAX handlers for: approve suggestion, dismiss suggestion, trigger scan, regenerate pairing token, rotate API key, suspend/activate customer.
3. Hook menu registration to `admin_menu`.

Verification:
- Manual: navigate all screens, verify CRUD operations, verify blocked suggestion label.
- Check: no PHP errors or warnings in debug log.
- Check: all AJAX actions return proper JSON and include nonce validation.

---

### Phase 7 — Hardening, Cron, and Regression Check

**Goal:** Production-ready: cron works, key rotation works, no regressions.

Steps:
1. Verify daily rollover cron event is scheduled correctly.
   ```bash
   wp cron event list | grep acb_daily_quota_rollover
   ```
2. Test cron manually:
   ```bash
   wp cron event run acb_daily_quota_rollover
   wp eval "var_dump(ACB_Quota_Manager::get_usage(1));" # should be 0 after reset
   ```
3. Test API key rotation: rotate key in UI, verify old key rejected, new key accepted.
4. Test customer suspension: suspend customer, verify scan and generate calls return error.
5. Regression: run existing ACB generation flow (non-customer path) end to end. Verify no change in behavior.
6. Test connector version mismatch: send old `connector_version` in pairing — parent should log but not block (warning only for MVP).
7. PHP lint all new files:
   ```bash
   find includes/customers includes/admin/class-acb-customers-page.php -name "*.php" | xargs php -l
   find /path/to/acb-site-connector -name "*.php" | xargs php -l
   ```
8. Verify no secrets, tokens, or customer data hardcoded in any committed file.

---

## Verification Strategy Summary

| Phase | Method | Pass Criteria |
|---|---|---|
| 1 — DB | wp-cli SHOW TABLES, DESCRIBE | All required tables exist with correct columns |
| 2 — CRUD/Quota | wp-cli eval | CRUD works; quota blocks at limit; check returns WP_Error |
| 3 — REST/Auth | curl | Pair works once; replay rejected; ping succeeds; missing auth rejected |
| 4 — Connector | curl on customer site | Scan returns post list; publish creates draft; no-auth returns 401 |
| 5 — Integration | Two-WP-install test | Full flow: pair → scan → approve → generate → draft appears |
| 6 — Admin UI | Manual browser + debug log | All screens render; AJAX works; no PHP errors |
| 7 — Hardening | wp-cli cron + curl + php -l | Cron resets quota; key rotation works; old key rejected; no lint errors |

---

## Risks and Rollback

| Risk | Mitigation |
|---|---|
| `class-orchestrator.php` change breaks existing non-customer generation | Make `$customer_id` parameter optional with default `null`; existing call sites unchanged; add regression test |
| `dbDelta()` migration fails on existing installs | Follow exact dbDelta rules (no `NOT NULL` without `DEFAULT` on existing cols); test on fresh and upgraded installs |
| Customer site unreachable during scan/publish | `wp_remote_*` timeouts return `WP_Error`; store failure status in scan record; surface in admin UI; no crash |
| Analyzer input mismatch for connector scans | Add a small adapter/normalizer layer before calling `class-content-gap-analyzer.php`; avoid broad refactors |
| Pairing token brute-force | 32-byte random token = 256-bit entropy; expiry 48h; single-use; rate limiting via WP's existing REST rate behavior |
| API key in transit (non-HTTPS customer site) | Require HTTPS in production; allow local dev exceptions (`localhost`, `127.0.0.1`, `*.local`) and warn in UI |
| Connector plugin update breaks REST contract | Version-check on pairing (`connector_version` stored); REST_CONTRACT.md defines stable contract; breaking changes require version bump |

**Rollback:**
- All new tables are additive. Deactivating the customer feature (or entire plugin) does not destroy existing ACB data.
- Deactivate connector plugin on customer site: connector REST routes disappear, no WP content is affected.
- Remove customer tables via uninstall hook if full removal is needed.

---

## Approval Checkpoint

This plan is ready for Stage C (Build) once the following are confirmed:

- [ ] Human has reviewed and approved this PLAN.md
- [ ] Human has reviewed and approved SPEC.md
- [ ] Human has reviewed and approved REST_CONTRACT.md
- [ ] Preferred build agent (Codex CLI) is available for Phase 1–7 execution
- [ ] Two-WP local test environment is available for Phase 5 integration testing

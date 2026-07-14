# Discovery
## Run: 2026-05-28__acbp-slice7-admin-http-session-validation

---

## Problem Statement

ACBP Slice 6 deferred V5–V7 because the WP-CLI probe used `render_page()` (HTML output,
SQL warnings in CLI context) without a clear PASS criterion for expected scan errors.
V6 and V7 were never attempted. This run validates V5–V7 through the authenticated admin
HTTP/session path that the handlers were designed for.

---

## Impacted Files / Modules

| File | Role | Key Lines |
|------|------|-----------|
| `includes/admin/class-acb-customers-page.php` | Page renderer + POST handler | 28–187 |
| `includes/customers/class-acb-remote-connector.php` | Scan + status + publish client | 33–86, 191–233 |
| `includes/customers/class-acb-pairing-manager.php` | API key secret retrieval | grep: `get_api_key_secret` |
| `includes/customers/class-acb-customer-suggestions.php` | Suggestion create + update_status | 1–130 |
| `.qa/docker-compose.yml` | QA environment definition | WP_PORT, container names |
| `.qa/README-QA.md` | QA admin URL, credentials documentation | — |
| `.qa/fixtures/setup-customer-id4.php` | Customer id=4 fixture (Slice 6) | — |
| `.qa/fixtures/v3-duplicate-guard-payload.json` | V3-proven payload for re-seeding suggestions | — |

---

## Admin Page Architecture

### Entry point
- Menu slug: `acb-customers` (registered in `autonomous-content-bot.php`)
- Admin URL: `http://localhost:${WP_PORT}/wp-admin/admin.php?page=acb-customers&action=provision&id=<customer_id>`
- Page callback: `ACB_Customers_Page::render_page()` (public static)

### Security path
```
render_page() [line 28]
  → current_user_can('manage_options') [line 29]
      fails → wp_die('Unauthorized')
  → handle_post_actions() [line 33]
      → empty($_POST['acb_customers_action']) → return early [line 55]
      → wp_verify_nonce($_POST['acb_customers_nonce'], 'acb_customers_action') [line 59]
          fails → return early (no settings_error added) [line 61]
      → route to action branch by $action value [lines 65–186]
```

**Signal for "nonce passed + handler entered":** `$wp_settings_errors` contains an entry
with `code='acb_customers_scan'` (set only inside the `run_scan` branch at lines 161–173)
or `code='acb_customers_suggestion'` (set inside approve/dismiss at lines 179, 185).

### Nonce field in HTML
`wp_nonce_field('acb_customers_action', 'acb_customers_nonce')` outputs:
```html
<input type="hidden" id="acb_customers_nonce" name="acb_customers_nonce" value="<token>" />
```
Extraction grep: `name="acb_customers_nonce" value="[^"]*"` → then `value="[^"]*"` → trim.

---

## V5 Call Chain (QA Environment)

```
handle_post_actions() [run_scan branch, line 157]
  → ACB_Remote_Connector::call_scan(4) [line 159]
      → ACB_Customer_Manager::get(4)        → row exists (Slice 6 fixture)
      → status != 'suspended'               → passes
      → enforce_min_connector_version(4, $customer)
          → connector_version='1.1.0' >= '1.1.0' → returns true
      → get_customer_api_key(4)
          → ACB_Pairing_Manager::get_api_key_secret(4)
              → plaintext key not stored → returns WP_Error('acb_api_key_unavailable',
                                           'API key not available in plaintext.')
      → is_wp_error($api_key) → true → return $api_key [line 48]
  → is_wp_error($result) → true
  → add_settings_error('acb_customers', 'acb_customers_scan',
                        'API key not available in plaintext.', 'error') [line 161]
```

**HTML signal in response:**
```html
<div id="setting-error-acb_customers_scan" class="notice notice-error settings-error is-dismissible">
  <p><strong>API key not available in plaintext.</strong></p>
</div>
```

---

## V7 DB Mutation Chain

```
handle_post_actions() [approve_suggestion branch, line 176]
  → ACB_Customer_Suggestions::update_status($suggestion_id, 'approved') [line 178]
      → UPDATE wp_acb_suggestions SET status='approved' WHERE id=$suggestion_id
  → add_settings_error('acb_customers', 'acb_customers_suggestion',
                        'Suggestion approved.', 'success') [line 179]

handle_post_actions() [dismiss_suggestion branch, line 182]
  → ACB_Customer_Suggestions::update_status($suggestion_id, 'dismissed') [line 184]
      → UPDATE wp_acb_suggestions SET status='dismissed' WHERE id=$suggestion_id
  → add_settings_error('acb_customers', 'acb_customers_suggestion',
                        'Suggestion dismissed.', 'success') [line 185]
```

**HTML signal for approve:** `<p><strong>Suggestion approved.</strong></p>`
**HTML signal for dismiss:** `<p><strong>Suggestion dismissed.</strong></p>`

---

## QA Environment

| Property | Value |
|----------|-------|
| Admin URL | `http://localhost:8088/wp-admin` |
| WP_PORT | `8088` (from `.qa/.env`) |
| Admin username | `admin` (documented in `.qa/README-QA.md`) |
| Admin password | QA-only; set via `ACB_QA_ADMIN_PASS` env var; never in artifacts |
| WP container | `acb_qa_wp` |
| DB container | `acb_qa_db` |
| Plugin path in container | `/var/www/html/wp-content/plugins/autonomous-content-bot` |
| WP-CLI | `docker compose -f .qa/docker-compose.yml run --rm wpcli wp ...` |

---

## Why Slice 6 CLI Probe Was Insufficient

1. `render_page()` called without admin HTTP context outputs full page HTML in WP-CLI,
   including SQL warnings and nav menus — noisy signal extraction.
2. No `ReflectionMethod` was used; `handle_post_actions()` is `private` and could not be
   invoked directly. The probe output (`v5_scan_message=error`) came from calling
   `render_page()` which internally produced HTML, not a clean key=value signal.
3. PASS criterion was undefined — the expected `WP_Error('acb_api_key_unavailable')` was
   treated as an ambiguous error rather than a deterministic controlled outcome.
4. V6 and V7 were never attempted in any path.

---

## Why HTTP Session Path Is the Right Target

1. The handlers (`run_scan`, `approve_suggestion`, `dismiss_suggestion`) are page-level
   POST handlers invoked during an HTTP request to `admin.php`. They are designed for
   this context, not for WP-CLI.
2. `wp_verify_nonce()` validates the nonce against the user's session token. In a real
   HTTP session (cookie-authenticated), the session token is set; in WP-CLI, it is `''`.
   Only an HTTP-path test validates the nonce the way it is used in production.
3. The curl approach exercises the complete path: TCP connection → WP bootstrap →
   cookie authentication → `current_user_can()` → `wp_verify_nonce()` → handler →
   DB mutation → `add_settings_error()` → HTML response.

---

## Residual Risks and Confounds

1. **V5 scan outcome is an expected controlled error** (`acb_api_key_unavailable`), not a
   product success. The acceptance criterion is that the handler was reached and the error
   is from the scan layer (not from auth or nonce failure).

2. **WP-CLI Reflection fixtures** (supporting, secondary only): nonces created via WP-CLI
   `wp_create_nonce()` with `--user=admin` use an empty session token (WP-CLI has no HTTP
   session). These nonces are self-consistent within the same eval process but are NOT
   interchangeable with nonces created during an HTTP session. The HTTP path is therefore
   the authoritative test.

3. **V7 suggestion availability**: if the DB was reset after Slice 6, `status='suggested'`
   rows may not exist. The plan includes a re-seeding step using the V3-proven fixture.

4. **Cookie jar security**: cookie jar contains the `wordpress_logged_in_*` session token.
   It is ephemeral (mktemp, deleted after Step 13). Never committed.

---

## Suggested Verification Targets

1. `auth_check_http_code=200` — confirms session is live before any POST
2. `id="setting-error-acb_customers_scan"` in V5 HTML response — confirms handler reached
3. "API key not available in plaintext" in V5 HTML response — confirms expected error
4. `v7_approve_db_status=approved` via WP-CLI — confirms DB mutation
5. `v7_dismiss_db_status=dismissed` via WP-CLI — confirms DB mutation
6. `v7_collateral_mutations=0` via WP-CLI — confirms no unintended mutations

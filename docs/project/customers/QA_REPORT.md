# QA_REPORT.md — Stage D Verification

**Feature:** ACB Customers + ACB Site Connector (MVP)  
**Date:** 2026-03-31  
**Scope:** Stage D (Verify) — static checks + inspection only (no WP runtime)

---

## Verified by Execution

**PHP lint (passed):**
- `autonomous-content-bot.php`
- `includes/class-orchestrator.php`
- `includes/aeo/class-content-gap-analyzer.php`
- `includes/customers/class-acb-customer-db.php`
- `includes/customers/class-acb-customer-manager.php`
- `includes/customers/class-acb-customer-suggestions.php`
- `includes/customers/class-acb-quota-manager.php`
- `includes/customers/class-acb-pairing-manager.php`
- `includes/customers/class-acb-customers-rest.php`
- `includes/customers/class-acb-customer-scan-adapter.php`
- `includes/customers/class-acb-customer-scans.php`
- `includes/customers/class-acb-remote-connector.php`
- `includes/admin/class-acb-customers-page.php`
- `acb-site-connector/acb-site-connector.php`
- `acb-site-connector/includes/class-connector-auth.php`
- `acb-site-connector/includes/class-connector-pairing.php`
- `acb-site-connector/includes/class-connector-rest.php`
- `acb-site-connector/includes/class-connector-scanner.php`
- `acb-site-connector/includes/class-connector-publisher.php`
- `acb-site-connector/admin/class-connector-settings-page.php`

No other runtime execution was available in this environment.

---

## Runtime Verification Attempts (Partial)

**Connectivity check (executed):**
- `curl -sS -I "$PARENT_BASE_URL"` → `301` to https://po-m.site (https://www.po-m.site)
- `curl -sS -I "$CUSTOMER_BASE_URL"` → `503` with `retry-after: 600` (https://www.asi2000s.com)

**REST index check (executed):**
- `curl -sS "https://po-m.site/wp-json/"` → `200` (REST index JSON)
- `curl -sS "$CUSTOMER_BASE_URL/wp-json/"` → REST index JSON returned (despite prior 503 on HEAD)

**App-password auth (failed):**
- `curl -sS -o /dev/null -w "%{http_code}" -u "$PARENT_APP_USER:$PARENT_APP_PASSWORD" "https://po-m.site/wp-json/wp/v2/users/me"` → `401`
- `curl -sS -o /dev/null -w "%{http_code}" -u "$CUSTOMER_APP_USER:$CUSTOMER_APP_PASSWORD" "$CUSTOMER_BASE_URL/wp-json/wp/v2/users/me"` → `401`

**Result:** Runtime verification blocked at authenticated steps due to app-password auth failures (401). Customer site also intermittently returns 503 on HEAD.

---

## Verified by Inspection Only

**REST contract alignment:**
- Parent routes `/acb/v1/pair` and `/acb/v1/ping` match `REST_CONTRACT.md`.
- Connector routes `/acb-connector/v1/scan` and `/acb-connector/v1/publish` match `REST_CONTRACT.md`.

**Quota enforcement placement:**
- Quota check occurs before generation in `ACB_Orchestrator::run_generation_cycle(...)` when `customer_id` is provided.

**Remote publish default draft:**
- Connector publisher always uses `post_status = draft`.

**Suspended customer handling:**
- Parent REST auth rejects suspended customers.
- Remote scan/publish reject suspended customers with `acb_forbidden`.

**Failed-scan handling:**
- Remote scan errors are stored with status `failed`.

**Key rotation flow:**
- Admin UI provides Rotate Key action and one-time display.

**Crypto failure path:**
- Pairing fails with `acb_crypto_unavailable` if OpenSSL is missing.

**Local HTTPS exceptions:**
- `localhost`, `127.0.0.1`, and `*.local` accepted in pairing URL checks.

**Status vocabulary consistency:**
- Suggestions use `suggested`, `approved`, `dismissed`, `blocked`, `generated`, `failed` in schema, constants, and orchestrator updates.

**Additive customer flow:**
- Customer-aware branch is optional; non-customer generation path remains unchanged.

---

## Unverified (No WP Runtime Available)

**Parent/connector runtime behaviors not executed:**
- Database table creation via activation.
- REST route execution on live WP.
- Pairing flow, key rotation, ping, scan, publish.
- Cron scheduling and rollover execution.
- Admin UI screen rendering and form actions.

---

## Pending Runtime Scenarios (Stage D Execution)

**Parent WP (`https://po-m.site`)**
1. Activate parent plugin, confirm tables exist.
2. Create customer, provision pairing token.
3. Pair connector from customer site.
4. Verify `/acb/v1/ping` with API key.
5. Run scan and confirm `acb_customer_scans` insert.
6. Generate suggestions and verify `acb_customer_suggestions` entries.
7. Approve suggestion, confirm quota check and publish to connector.
8. Verify quota increment and over-limit block.
9. Rotate API key; confirm old key rejected, new key accepted.
10. Suspend customer; confirm scan/publish blocked.
11. Verify daily cron `acb_daily_quota_rollover` runs and idempotent reset.

**Customer WP (`https://www.asi2000s.com`)**
1. Activate connector plugin.
2. Pair with parent using token.
3. Call `/acb-connector/v1/scan` and verify payload.
4. Call `/acb-connector/v1/publish` and verify draft creation.

---

## Defects Found

None during static verification.

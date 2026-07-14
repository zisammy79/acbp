# STAGE C IMPLEMENTATION REPORT — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11

## Files Changed
- `acb-site-connector/includes/class-connector-rest.php`
- `includes/customers/class-acb-remote-connector.php`
- `includes/admin/class-acb-customers-page.php`
- `PROTOCOL.md`
- `runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md`
- `runs/2026-04-09__acb-parent-connector-split/NOTES.md`
- `runs/2026-04-09__acb-parent-connector-split/metrics.json`

## Endpoints Added/Updated
- **Added:** `GET {connector_site}/wp-json/acb-connector/v1/status`
- **Documented:** `GET {parent_site}/wp-json/acb/v1/ping` (existing)

## Commands Run
- `bash scripts/sf smoke` (pre-flight)
- `ls -la PROTOCOL.md`
- `grep -c "acb-connector/v1/status" PROTOCOL.md`
- `grep -c "ACB_CONNECTOR_MIN_VERSION\|MIN_CONNECTOR_VERSION\|1\.0\.0" PROTOCOL.md`
- `grep -c "Authorization: Bearer" PROTOCOL.md`
- `grep -c "connector_version" PROTOCOL.md`
- `grep -iE "api_key|bearer [a-f0-9]{10,}|password|secret" PROTOCOL.md`
- `php -l acb-site-connector/includes/class-connector-rest.php`
- `grep -n "acb-connector/v1.*status\|handle_status" acb-site-connector/includes/class-connector-rest.php`
- `grep -A 5 "acb-connector/v1.*status" acb-site-connector/includes/class-connector-rest.php`
- `grep -n "connector_version\|last_scan_at\|last_article_at\|customer_id\|paired" acb-site-connector/includes/class-connector-rest.php`
- `php -l includes/customers/class-acb-remote-connector.php`
- `grep -n "MIN_CONNECTOR_VERSION" includes/customers/class-acb-remote-connector.php`
- `grep -n "public static function check_min_version\|public static function call_status" includes/customers/class-acb-remote-connector.php`
- `grep -n "version_compare" includes/customers/class-acb-remote-connector.php`
- `grep -n "public static function call_scan\|public static function call_publish" includes/customers/class-acb-remote-connector.php`
- `php -l includes/admin/class-acb-customers-page.php`
- `grep -n "check_connection\|call_status\|acb_customers_check" includes/admin/class-acb-customers-page.php`
- `grep -n "check_connection\|Check Connection" includes/admin/class-acb-customers-page.php`
- `grep -n "acb_customers_action\|acb_customers_nonce" includes/admin/class-acb-customers-page.php | tail -10`
- `grep -n "site_url.*check_connection\|check_connection.*site_url\|empty.*site_url" includes/admin/class-acb-customers-page.php`
- `grep -n "'create'\|'update'\|'generate_token'\|'rotate_key'" includes/admin/class-acb-customers-page.php`
- `docker compose -f .qa/docker-compose.yml run --rm wpcli wp option get acb_connector_credentials --format=json --allow-root` (redacted handling; see logs)
- `curl -s -X GET http://localhost:8088/wp-json/acb-connector/v1/status -H "Authorization: Bearer <token>" | python3 -m json.tool`
- `curl -s -X GET http://localhost:8088/wp-json/acb-connector/v1/status -H "Authorization: Bearer invalidtoken" | python3 -m json.tool`
- `curl -s -X GET http://localhost:8088/wp-json/acb-connector/v1/status | python3 -m json.tool`
- `bash scripts/sf smoke` (post-slice)

## Log File Paths
- `runs/2026-04-09__acb-parent-connector-split/logs/stage-c-pre-smoke.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/protocol-checks.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/php-lint-rest.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/connector-route-grep.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/php-lint-remote-connector.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/remote-connector-grep.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/php-lint-admin-page.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/admin-page-grep.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/bearer-token-source.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/connector-status-valid.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/connector-status-invalid.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/connector-status-noauth.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/stage-c-post-smoke.txt`

## Bearer Token Source (Redacted)
- Source: WordPress option `acb_connector_credentials` (connector site).
- Retrieval method: `wp option get acb_connector_credentials --format=json --allow-root` via wp-cli in the QA stack, with full redaction of `api_key` written to `runs/2026-04-09__acb-parent-connector-split/logs/bearer-token-source.txt`.
- Result: **No api_key found** (see log). Valid-token /status check **BLOCKED**.

## UI Verification Method
- Manual browser verification requested; **blocked** due to no interactive browser in this environment.
- Details in `runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt`.

## Pass/Fail Summary
- PROTOCOL.md creation + checks: **PASS**
- PHP lint (3 files): **PASS**
- Grep checks for new route/methods/UI: **PASS**
- Live /status checks:
  - Valid token: **BLOCKED** (no credential option found)
  - Invalid token: **FAIL** (404 `rest_no_route` — connector route not active on local WP)
  - No auth: **FAIL** (404 `rest_no_route` — connector route not active on local WP)
- Manual UI check: **BLOCKED**
- Post-slice smoke: **PASS**

## Blockers / Follow-ups
- Local QA WP instance does not have a connector pairing record (`acb_connector_credentials` option missing); cannot perform valid-token /status check.
- Local QA WP instance appears to be running the parent plugin only; `/wp-json/acb-connector/v1/status` returns 404 (connector route not active).
- Manual wp-admin UI verification cannot be performed without a browser.

## Recommendation
**Not ready for Slice 2** until:
- Connector plugin is active and paired in the local QA WP instance, allowing valid-token /status verification.
- Manual wp-admin verification is completed for the new "Check Connection" flow.

---

## Remote Live Re-Verification (Post-Stage C)

**Date:** 2026-04-11

**Logs:**
- `runs/2026-04-09__acb-parent-connector-split/logs/remote-status-route-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/remote-status-valid.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/remote-status-invalid.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/remote-status-noauth.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/remote-call-status.txt`

**Results:**
- `/status` route live: PASS (401 without auth)
- Valid token: PASS (200 with expected fields)
- Invalid token: PASS (401 acb_unauthorized)
- No-auth: PASS (401 acb_unauthorized)
- Parent call_status(): PASS

**Token handling:** Retrieved via SSH + wp-cli from parent (customer_id 3), used in-memory only, not written to disk.

**Outstanding:** Admin UI Check Connection not re-verified in this step.

---

## Slice 1 Finalization — 2026-04-11
- Manual UI verification evidence for "Check Connection" not present.
- See `runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt` (NOT COMPLETED).
- Final verdict remains PARTIAL pending UI confirmation.

---

## Slice 1 Final Verdict Update — 2026-04-11
- Manual UI verification received (PASS). See `runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt`.
- Final Slice 1 verdict: PASS.

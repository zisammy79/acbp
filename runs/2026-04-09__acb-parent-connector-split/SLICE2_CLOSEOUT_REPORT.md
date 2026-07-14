# SLICE2_CLOSEOUT_REPORT — Step 2B/2C/2F Closeout

**Run:** `runs/2026-04-09__acb-parent-connector-split`  
**Date:** 2026-04-13  
**Scope:** Step 2B, Step 2C, Step 2F only

---

## Files Changed
- `acb-site-connector/includes/class-connector-rest.php`
- `acb-site-connector/admin/class-connector-settings-page.php`
- `acb-site-connector/acb-site-connector.php`
- `PROTOCOL.md`
- `runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md`
- `runs/2026-04-09__acb-parent-connector-split/NOTES.md`
- `runs/2026-04-09__acb-parent-connector-split/metrics.json`
- `runs/2026-04-09__acb-parent-connector-split/SLICE2_FINAL_VERDICT.md`
- `runs/2026-04-09__acb-parent-connector-split/SLICE3_READINESS.md`

## Steps Completed
- Step 2B — Connector `POST /disconnect` endpoint
- Step 2C — Connector admin “Disconnect” button + handler
- Step 2F — PROTOCOL.md updates + version 1.1.0 consistency

## Commands Run
- `php -l acb-site-connector/includes/class-connector-rest.php`
- `grep -n "disconnect\|handle_disconnect" acb-site-connector/includes/class-connector-rest.php`
- `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval 'do_action("rest_api_init"); ...' --allow-root`
- `docker compose -f .qa/docker-compose.yml exec -T wp curl -s -D - -X POST http://localhost/wp-json/acb-connector/v1/disconnect`
- `docker compose -f .qa/docker-compose.yml exec -T wp curl -s -D - -X POST http://localhost/wp-json/acb-connector/v1/disconnect -H "Authorization: Bearer ${TOKEN}"`
- `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval 'var_dump(get_option("acb_connector_credentials")); ...' --allow-root`
- `docker compose -f .qa/docker-compose.yml exec -T wp curl -s -D - http://localhost/wp-json/acb-connector/v1/status -H "Authorization: Bearer ${TOKEN}"`
- `docker compose -f .qa/docker-compose.yml exec -T wp curl -s -D - -X POST http://localhost/wp-json/acb-connector/v1/scan -H "Authorization: Bearer ${TOKEN}"`
- `docker compose -f .qa/docker-compose.yml exec -T wp curl -s -D - -X POST http://localhost/wp-json/acb-connector/v1/publish -H "Authorization: Bearer ${TOKEN}"`
- `php -l acb-site-connector/admin/class-connector-settings-page.php`
- `php -l acb-site-connector/acb-site-connector.php`
- `grep -n "acb_connector_disconnect\|handle_disconnect_request" acb-site-connector/admin/class-connector-settings-page.php acb-site-connector/acb-site-connector.php`
- `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval 'ACB_Connector_Settings_Page::render_page(); ...' --allow-root`
- `grep -c "api_key_hash\|POST /disconnect\|1.1.0" PROTOCOL.md`
- `grep -n "1\.1\.0" PROTOCOL.md`
- `grep -n "Version:\|ACB_CONNECTOR_VERSION" acb-site-connector/acb-site-connector.php`
- `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval 'ACB_Customers_Page::render_page(); ...' --allow-root`
- `rg -n "TEST_TOKEN|legacytoken123|Bearer " runs/2026-04-09__acb-parent-connector-split`

## Log File Paths
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2b-php-lint.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2b-route-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2b-invalid-disconnect.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2b-disconnect.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2b-repeated-disconnect.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2b-disconnect-clear-state.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2b-post-disconnect-401.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2c-php-lint.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2c-render-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2c-ui-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2f-protocol-check.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2-closeout-no-regression.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2-closeout-leak-check.txt`

## Verification Results

**Disconnect REST verification:** PASS  
Evidence: `logs/slice2b-disconnect.txt`, `logs/slice2b-invalid-disconnect.txt`, `logs/slice2b-post-disconnect-401.txt`

**Repeated disconnect behavior:** Controlled failure (401 after successful disconnect).  
Evidence: `logs/slice2b-repeated-disconnect.txt`

**Cleared-state proof:** PASS  
- `acb_connector_credentials` empty; `api_key_hash` absent; `api_key` absent.  
Evidence: `logs/slice2b-disconnect-clear-state.txt`

**Connector UI verification:** PASS (server-side render)  
Evidence: `logs/slice2c-render-check.txt`  
Manual UI: Not run (`logs/slice2c-ui-check.txt`)

**Protocol update verification:** PASS  
Evidence: `logs/slice2f-protocol-check.txt`

**No-regression verification:** PASS  
Evidence: `logs/slice2-closeout-no-regression.txt` (Revoke present; Rotate absent)

**Leak-check:** PASS  
Evidence: `logs/slice2-closeout-leak-check.txt` (placeholders only)

## SQL Warning (Non-Blocking)
The pre-existing `ACB_Quota_Manager::get_usage()` SQL warning appears during render checks.
It is documented as out of scope for Slice 2.

## Final Slice 2 Recommendation
**PASS**

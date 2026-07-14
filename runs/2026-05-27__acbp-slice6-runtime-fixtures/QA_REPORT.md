# QA Report

## Commands Run

| Command | Purpose | Result |
|---------|---------|--------|
| `docker compose -f .qa/docker-compose.yml ps` | Verify QA containers are up (Step 1) | PASS: `acb_qa_db` and `acb_qa_wp` Up |
| `./scripts/sf smoke` | Fast smoke + syntax checks (Step 1) | PASS: plugin main file and includes checks passed |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval 'ACB_Customer_DB::create_tables();' --allow-root` | Ensure customer tables exist (Step 2) | PASS: command completed with no fatal |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval 'global $wpdb; var_dump($wpdb->get_var("SHOW TABLES LIKE \"{$wpdb->prefix}acb_customers\""));' --allow-root` | Verify `wp_acb_customers` exists (Step 2) | PASS: `string(16) "wp_acb_customers"` |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval-file /var/www/html/wp-content/plugins/autonomous-content-bot/.qa/fixtures/setup-customer-id4.php --allow-root` | Create/repair customer id=4 (Step 4) | PASS: `customer_id_4=repaired` |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '...ACB_Remote_Connector::call_scan(4)...' --allow-root` | V8 customer-check path (Step 5A) | PASS: `v8_error_code=acb_api_key_unavailable`, `v8_customer_check=PASS_past_customer_check` |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '...analyze_scan_posts...' --allow-root` | V4 fixture regression check (Step 7) | PASS: `postA_found=yes`, `postA_score_int=yes`, `postB_present=no`, `v4=PASS` |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '...generate_suggestions_from_scan...' --allow-root` | V3 duplicate guard (Step 9) | PASS: `created1=1`, `created2=0`, `v3=PASS` |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval 'echo "nonce=" . wp_create_nonce("acb-run-scan") . "\n";' --user=admin --allow-root` | V5–V7 feasibility nonce probe (Step 10) | PASS: nonce returned (`nonce=352f65429f`) |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '...ACB_Customers_Page::render_page()...' --allow-root` | V5 direct handler probe without browser (Step 10) | DEFERRED: handler callable (`v5_handler_called=yes`) but scan outcome `v5_scan_message=error` |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval-file /var/www/html/wp-content/plugins/autonomous-content-bot/.qa/fixtures/setup-customer-id5.php --allow-root` | V8c fixture repair for customer id=5 | PASS: `customer_id_5=repaired` |
| `docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval-file /var/www/html/wp-content/plugins/autonomous-content-bot/.qa/fixtures/v8-gate-check.php --allow-root` | V8c gate check with diagnostics | PASS: `v8_gate_error_code=acb_version_mismatch`, `v8_gate=PASS` |

## V8c Diagnostic + Fixture Correction

### Predicate identified (read-only)

`ACB_Remote_Connector::call_scan()` returns `acb_customer_invalid` when any of these are true:
- customer row missing
- `site_url` empty
- `api_key_hash` empty

### Diagnostic output (safe)

```text
v8_customer_id=5
v8_db_row_exists=yes
v8_db_status=active
v8_db_site_url_present=yes
v8_db_api_key_hash_present=yes
v8_db_connector_version=0.9.0
v8_manager_get_exists=yes
v8_manager_status=active
v8_manager_site_url_present=yes
v8_manager_api_key_hash_present=yes
v8_manager_connector_version=0.9.0
v8_gate_error_code=acb_version_mismatch
v8_gate=PASS
```

### Classification

- V8 is now **PASS** (gate reached and returned expected `acb_version_mismatch`).

## Evidence Paths

- `.qa/fixtures/setup-customer-id4.php`
- `.qa/fixtures/v3-duplicate-guard-payload.json`
- `.qa/fixtures/v4-scan-posts-payload.json`
- `.qa/fixtures/setup-customer-id5.php`
- `.qa/fixtures/v8-gate-check.php`

## Failures

- V5–V7 remain deferred due admin-session/runtime path constraints in CLI-only probing.

## Rerun Results

- Re-ran V8 using eval-file fixtures and added fixture-local diagnostics.
- V8 now consistently reaches version gate and passes test condition.

## Residual Risks

- V5–V7 still require full admin HTTP/session validation.

# LIVE VERIFICATION ENABLEMENT — Slice 1 /status Endpoint

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Purpose:** Step-by-step instructions to make `/status` live curl tests possible.

All commands assume working directory: `/home/media/Downloads/acbp2-v14-cli`

---

## Prerequisites

QA stack must be running:
```bash
docker compose -f .qa/docker-compose.yml ps
```
Expected: `acb_qa_db` and `acb_qa_wp` both show STATUS `Up`.
If not: `docker compose -f .qa/docker-compose.yml up -d`

---

## Phase 1 — Activate Connector Plugin (clears B1)

### Why it is not active
`.qa/docker-compose.yml` mounts only the parent plugin:
```
../:/var/www/html/wp-content/plugins/autonomous-content-bot
```
The connector plugin at `acb-site-connector/` is inside that mount but not visible
to WordPress as a standalone plugin.

### Step 1.1 — Copy connector into WP plugins directory

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  bash -c "cp -r /var/www/html/wp-content/plugins/autonomous-content-bot/acb-site-connector \
  /var/www/html/wp-content/plugins/acb-site-connector" \
  --allow-root
```

Expected: silent exit (no output = success).

### Step 1.2 — Activate the connector plugin

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp plugin activate acb-site-connector --allow-root
```

Expected output:
```
Plugin 'acb-site-connector' activated.
```

### Step 1.3 — Confirm plugin is active

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp plugin list --status=active --allow-root | grep connector
```

Expected: `acb-site-connector` appears with status `active`.

### Step 1.4 — Confirm REST route is now registered

```bash
curl -s http://localhost:8088/wp-json/acb-connector/v1/ | python3 -m json.tool | head -20
```

Expected: JSON listing that includes a route for `/acb-connector/v1/status`.

OR: test that the endpoint now returns 401 (not 404):
```bash
curl -s -o /dev/null -w "%{http_code}" \
  http://localhost:8088/wp-json/acb-connector/v1/status
```

Expected: `401` (not `404`). A 401 means the route exists but auth failed.
A 404 means the plugin is still not active.

---

## Phase 2 — Inject Test Credentials (clears B2)

### Why credentials are missing
The connector has never been paired. `acb_connector_credentials` wp_option does not exist.

### What the auth check does
`ACB_Connector_Auth::validate_request()` reads `get_option('acb_connector_credentials')`,
extracts `api_key`, and runs `hash_equals($creds['api_key'], $incoming_bearer)`.
So if we set a known `api_key` value in wp_options, curl with that value passes auth.

### Step 2.1 — Set synthetic test credentials

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp option add acb_connector_credentials \
  '{"parent_url":"http://localhost:8088","customer_id":1,"api_key":"acb-qa-test-token-slice1","connected_at":"2026-04-11 00:00:00","last_scan_at":null,"last_article":null}' \
  --format=json --allow-root
```

Expected: `Success: Added 'acb_connector_credentials' option.`

If the option already exists from a previous attempt:
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp option update acb_connector_credentials \
  '{"parent_url":"http://localhost:8088","customer_id":1,"api_key":"acb-qa-test-token-slice1","connected_at":"2026-04-11 00:00:00","last_scan_at":null,"last_article":null}' \
  --format=json --allow-root
```

### Step 2.2 — Confirm option is set (redacted check)

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp option get acb_connector_credentials --format=json --allow-root \
  | python3 -c "import sys,json; d=json.load(sys.stdin); d['api_key']='[REDACTED]'; print(json.dumps(d, indent=2))"
```

Expected output (api_key redacted):
```json
{
  "parent_url": "http://localhost:8088",
  "customer_id": 1,
  "api_key": "[REDACTED]",
  "connected_at": "2026-04-11 00:00:00",
  "last_scan_at": null,
  "last_article": null
}
```

Save this output (with api_key redacted) to:
`runs/2026-04-09__acb-parent-connector-split/logs/bearer-token-source.txt`
(overwrite the existing file — it currently shows the error from the initial attempt)

---

## Phase 3 — Run Live /status Checks

The test token is: `acb-qa-test-token-slice1`

### Step 3.1 — Valid token (expect 200)

```bash
curl -s -X GET \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer acb-qa-test-token-slice1" \
  | python3 -m json.tool
```

**Expected 200 response:**
```json
{
  "paired": true,
  "customer_id": 1,
  "connector_version": "1.0.0",
  "last_scan_at": null,
  "last_article_at": null
}
```

Save full output to:
`runs/2026-04-09__acb-parent-connector-split/logs/connector-status-valid.txt`
(overwrite existing file)

**What a successful response proves:**
- Route `GET acb-connector/v1/status` is registered and reachable
- Auth passes correctly for a valid bearer token
- `ACB_Connector_Auth::get_credentials()` reads wp_options correctly
- All 5 response fields are present
- `paired: true` because `api_key` is non-empty in credentials
- `connector_version: "1.0.0"` matches `ACB_CONNECTOR_VERSION` constant

### Step 3.2 — Invalid token (expect 401)

```bash
curl -s -X GET \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  -H "Authorization: Bearer invalidtoken123" \
  | python3 -m json.tool
```

**Expected 401 response:**
```json
{
  "code": "acb_unauthorized",
  "message": "Invalid or missing API key.",
  "data": {
    "status": 401
  }
}
```

Save output to:
`runs/2026-04-09__acb-parent-connector-split/logs/connector-status-invalid.txt`
(overwrite existing file — currently shows 404 from when route wasn't active)

### Step 3.3 — No auth header (expect 401)

```bash
curl -s -X GET \
  http://localhost:8088/wp-json/acb-connector/v1/status \
  | python3 -m json.tool
```

**Expected 401 response:** same as Step 3.2.

Save output to:
`runs/2026-04-09__acb-parent-connector-split/logs/connector-status-noauth.txt`
(overwrite existing)

---

## Phase 4 — Set last_scan_at to verify non-null field (optional but good)

To confirm `last_scan_at` renders correctly when set:

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp option update acb_connector_credentials \
  '{"parent_url":"http://localhost:8088","customer_id":1,"api_key":"acb-qa-test-token-slice1","connected_at":"2026-04-11 00:00:00","last_scan_at":"2026-04-11T10:00:00+00:00","last_article":{"post_id":42,"title":"Test Article","created_at":"2026-04-11T11:00:00+00:00"}}' \
  --format=json --allow-root
```

Re-run Step 3.1. Expected response now shows non-null `last_scan_at` and `last_article_at`.

---

## Failure Conditions

| Symptom | Likely cause | Action |
|---|---|---|
| Still 404 after activation | Plugin copy failed or plugin not found | Re-run Step 1.1; verify `ls` in container shows the dir |
| 401 `acb_unauthorized` on valid token | Option not set or api_key mismatch | Re-check Step 2.1; verify option value |
| `hash_equals()` always fails | Token string mismatch (whitespace?) | Try `wp option get` and compare exactly |
| Missing fields in response | Code not deployed (cached) | Verify correct php file: `grep handle_status acb-site-connector/includes/class-connector-rest.php` |
| `paired: false` in 200 response | credentials['api_key'] is empty in option | Verify the JSON in Step 2.1 was set with non-empty api_key |

---

## Unknown: Does the WP REST API Namespace Discovery Work?

If Step 1.4 doesn't show the status route in the namespace listing, check:
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'do_action("rest_api_init"); echo json_encode(rest_get_server()->get_routes(), JSON_PRETTY_PRINT);' \
  --allow-root 2>/dev/null | grep acb-connector
```
Expected: lines containing `/acb-connector/v1/status`.

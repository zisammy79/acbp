# STAGE C BLOCKER RESOLUTION PLAN — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Current Slice 1 status:** PARTIAL — static checks PASS, live checks BLOCKED

---

## Blocker List

| ID | Blocker | Type | Owner |
|---|---|---|---|
| B1 | Connector plugin not active on QA WP instance | Environment | Human / Infra |
| B2 | No `acb_connector_credentials` in QA — connector never paired | Config | Human (depends on B1) |
| B3 | Manual wp-admin UI verification requires browser | Access | Human (browser session) |

---

## B1 — Connector plugin not active on QA WP

### Evidence
- `curl .../wp-json/acb-connector/v1/status` returns `rest_no_route` 404 even with invalid Bearer token (route not registered at all)
- Log: `runs/2026-04-09__acb-parent-connector-split/logs/connector-status-invalid.txt`

### Root Cause
The `.qa/docker-compose.yml` mounts the repo root as a single plugin:
```yaml
- ../:/var/www/html/wp-content/plugins/autonomous-content-bot
```
This means WordPress sees only the parent plugin. The connector plugin at
`acb-site-connector/` is nested inside the parent plugin directory and is
**invisible to WordPress as a standalone plugin**. It is never activated and
its `rest_api_init` hook never fires.

### Classification
**Environment** — no code defect. The connector plugin code is correct (confirmed by
grep: route registered in `class-connector-rest.php:27`, all 5 handler fields present).

### Minimal Actions to Clear B1

**Option A — Copy into WP plugins dir (fastest, no docker-compose edit required)**

Run via wp-cli inside the existing QA stack:

```bash
# Step 1: Copy connector plugin to WP plugins directory inside container
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  bash -c "cp -r /var/www/html/wp-content/plugins/autonomous-content-bot/acb-site-connector \
  /var/www/html/wp-content/plugins/acb-site-connector" \
  --allow-root

# Step 2: Activate the connector plugin
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp plugin activate acb-site-connector --allow-root
```

Limitation: the copied version is disconnected from the repo. If connector code changes,
re-copy is needed. Acceptable for one-shot live verification.

**Option B — Add volume mount to docker-compose (proper, persistent)**

Edit `.qa/docker-compose.yml`: in both the `wp` and `wpcli` services, add a second
volume mount alongside the existing parent mount:

```yaml
- ../acb-site-connector:/var/www/html/wp-content/plugins/acb-site-connector
```

Then restart the stack:
```bash
docker compose -f .qa/docker-compose.yml down && docker compose -f .qa/docker-compose.yml up -d
docker compose -f .qa/docker-compose.yml run --rm wpcli wp plugin activate acb-site-connector --allow-root
```

Benefit: changes to `acb-site-connector/` in the repo are immediately reflected.
Recommended for ongoing development.

**Recommendation:** Do Option A now (immediate unblocking), then Option B for the
long-term dev environment. Option B does require a docker-compose edit; note that for
the harness this is a config change, not a code change.

---

## B2 — No `acb_connector_credentials` option

### Evidence
```
Error: Could not get 'acb_connector_credentials' option. Does it exist?
```
Log: `runs/2026-04-09__acb-parent-connector-split/logs/bearer-token-source.txt`

### Root Cause
Connector plugin was never paired with any parent. The option is only created by
`ACB_Connector_Auth::store_credentials()` which is called during
`ACB_Connector_Pairing::do_pair()`.

### Classification
**Config** — no code defect. Depends on B1 (connector plugin must be active first).

### Minimal Action to Clear B2

**Option A — Direct option injection (fastest, bypasses full pairing for testing)**

Set a synthetic credential record directly via wp-cli. This avoids needing a full
pairing exchange:

```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp option add acb_connector_credentials \
  '{"parent_url":"http://localhost:8088","customer_id":1,"api_key":"acb-qa-test-token-slice1","connected_at":"2026-04-11 00:00:00","last_scan_at":null,"last_article":null}' \
  --format=json --allow-root
```

This sets the api_key to the known string `acb-qa-test-token-slice1`. The connector's
`ACB_Connector_Auth::validate_request()` uses `hash_equals($creds['api_key'], $incoming_bearer)`,
so curl with `Authorization: Bearer acb-qa-test-token-slice1` will pass auth.

SECURITY NOTE: This is a test-only synthetic token. Do not commit it. Do not use it
in production. The `acb_connector_credentials` option is WP-side only and not in git.

**Option B — Full pairing flow (realistic, but requires parent customer record)**

1. Create a customer on the parent:
   ```bash
   docker compose -f .qa/docker-compose.yml run --rm wpcli \
     wp eval 'echo ACB_Customer_Manager::create(["name"=>"QA Test Customer"]);' --allow-root
   ```
2. Generate a pairing token via the parent admin UI (provision page)
3. Use the connector admin UI to enter parent URL + token
4. Pairing exchange runs: `POST acb/v1/pair`

Option B is realistic but requires B1 resolved + browser access for the admin UI.
Not recommended as the immediate unblocking path.

**Recommendation:** Use Option A for live verification. Document token source in
`logs/bearer-token-source.txt` (replace current content; redact any real keys).

---

## B3 — Manual wp-admin UI verification blocked

### Evidence
`runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt`:
```
Manual UI verification (requested): NOT COMPLETED
Reason: No interactive browser available in this environment.
```

### Root Cause
**Access constraint** — no code defect. The admin page UI code is confirmed correct
from grep evidence (lines 117, 300–305 of `class-acb-customers-page.php`). The form
exists, is guarded by `! empty( $customer['site_url'] )`, and uses correct nonce.

### Classification
**Access** — requires a browser session at `http://localhost:8088/wp-admin/`.

### Minimal Action to Clear B3

A human with browser access to `http://localhost:8088/wp-admin/` follows the
`MANUAL_VERIFICATION_CHECKLIST.md` in this run folder. No code change needed.

**Pre-condition:** B1 must be resolved first (connector active). B2 (credentials)
is not strictly required for UI testing — the "Check Connection" call will return a
WP_Error if the connector has no credentials, which is a valid testable state.

However, for a meaningful end-to-end UI test, B2 should also be resolved so that
the "Check Connection" flow returns a success notice.

---

## Dependency Order

```
B1 (activate connector plugin)
  └─> B2 (inject/create credentials)
        └─> [live curl tests possible]
              └─> B3 (browser UI verification — can run in parallel once B1 done)
```

---

## Stop Here vs Continue Later

| Decision | Recommendation |
|---|---|
| Start Slice 2? | NO. Slice 1 live verification is incomplete. |
| Mark Slice 1 as done? | NO. Mark as PARTIAL-BLOCKED-PENDING-LIVE-VERIFY. |
| Unblock B1+B2 immediately? | YES — commands are in this file. Option A takes < 5 minutes. |
| Defer B3 (UI check)? | ACCEPTABLE if B1+B2 live curl checks pass. B3 can be done in the same browser session. |

**Recommended sequence:** Human resolves B1 → B2 → runs LIVE_VERIFICATION_ENABLEMENT.md
commands → opens browser for B3 → Codex runs READY_FOR_REVERIFY_PROMPT.md.

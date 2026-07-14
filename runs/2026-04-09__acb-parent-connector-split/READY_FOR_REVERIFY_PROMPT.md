# READY_FOR_REVERIFY_PROMPT — Slice 1 Live Verification

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Purpose:** Copy-paste prompt for Codex when live verification is unblocked.

USE THIS PROMPT WHEN:
- Connector plugin is active in QA WP (B1 resolved)
- `acb_connector_credentials` option is set with known test API key (B2 resolved)
- Browser-capable session is available for UI checks (B3 — run in parallel)

DO NOT USE until all three conditions above are met.

---

## READY-TO-PASTE CODEX PROMPT

```
MODE: Live verification — Slice 1 re-run (blocked checks only)

RUN: runs/2026-04-09__acb-parent-connector-split
DATE: <insert date when running>

CONTEXT:
Slice 1 code implementation is complete. Static checks all passed.
Live curl checks were previously BLOCKED because the connector plugin
was not active in the QA environment. That has now been resolved.

DO NOT re-run static checks (php -l, grep, smoke) — they are already PASS.
DO NOT re-implement any code.

MISSION:
Re-run only the blocked live checks. Capture raw outputs. Update artifacts.
Determine final Slice 1 verdict: PASS, PARTIAL, or FAIL.

WORKING DIRECTORY: /home/media/Downloads/acbp2-v14-cli

PRE-FLIGHT CONFIRMATION (run first, stop if these fail):

  1. Confirm connector plugin is active:
     docker compose -f .qa/docker-compose.yml run --rm wpcli \
       wp plugin list --status=active --allow-root | grep acb-site-connector
     Expected: acb-site-connector appears.

  2. Confirm credentials option exists:
     docker compose -f .qa/docker-compose.yml run --rm wpcli \
       wp option get acb_connector_credentials --format=json --allow-root \
       | python3 -c "import sys,json; d=json.load(sys.stdin); d['api_key']='[REDACTED]'; print(json.dumps(d, indent=2))"
     Expected: JSON with [REDACTED] api_key, non-empty parent_url and customer_id.
     If this fails: stop. The blocker resolution prerequisites are not met.

  3. Confirm route is reachable (expect 401, not 404):
     curl -s -o /dev/null -w "%{http_code}" \
       http://localhost:8088/wp-json/acb-connector/v1/status
     Expected: 401. If 404: connector plugin not active — stop.

LIVE CHECKS (run in this order):

LIVE-1: Valid token — expect 200
  TEST_TOKEN="TEST_TOKEN"
  curl -s -X GET \
    http://localhost:8088/wp-json/acb-connector/v1/status \
    -H "Authorization: Bearer ${TEST_TOKEN}" \
    | python3 -m json.tool \
    | tee runs/2026-04-09__acb-parent-connector-split/logs/connector-status-valid.txt

  Pass condition: HTTP 200 response with all 5 fields present:
    "paired", "customer_id", "connector_version", "last_scan_at", "last_article_at"
  And: "paired" is true, "connector_version" is "1.0.0"

LIVE-2: Invalid token — expect 401
  curl -s -X GET \
    http://localhost:8088/wp-json/acb-connector/v1/status \
    -H "Authorization: Bearer invalidtoken123" \
    | python3 -m json.tool \
    | tee runs/2026-04-09__acb-parent-connector-split/logs/connector-status-invalid.txt

  Pass condition: HTTP 401, code "acb_unauthorized"

LIVE-3: No auth header — expect 401
  curl -s -X GET \
    http://localhost:8088/wp-json/acb-connector/v1/status \
    | python3 -m json.tool \
    | tee runs/2026-04-09__acb-parent-connector-split/logs/connector-status-noauth.txt

  Pass condition: HTTP 401, code "acb_unauthorized"

LIVE-4: Verify non-null fields (optional but recommended)
  # First update credentials to add last_scan_at and last_article
  docker compose -f .qa/docker-compose.yml run --rm wpcli \
    wp option update acb_connector_credentials \
    '{"parent_url":"http://localhost:8088","customer_id":1,"api_key":"TEST_TOKEN","connected_at":"2026-04-11 00:00:00","last_scan_at":"2026-04-11T10:00:00+00:00","last_article":{"post_id":42,"title":"Test Article","created_at":"2026-04-11T11:00:00+00:00"}}' \
    --format=json --allow-root

  curl -s -X GET \
    http://localhost:8088/wp-json/acb-connector/v1/status \
    -H "Authorization: Bearer TEST_TOKEN" \
    | python3 -m json.tool

  Pass condition: "last_scan_at" and "last_article_at" are non-null ISO8601 strings.

AFTER LIVE CHECKS:

Step 1: Append to runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md:

  ## Slice 1 — Live /status Re-verification — <date>
  **Command:** curl live checks (LIVE-1 through LIVE-4)
  **Logs:**
  - Valid token: runs/2026-04-09__acb-parent-connector-split/logs/connector-status-valid.txt
  - Invalid token: runs/2026-04-09__acb-parent-connector-split/logs/connector-status-invalid.txt
  - No auth: runs/2026-04-09__acb-parent-connector-split/logs/connector-status-noauth.txt
  **Result:** PASS / PARTIAL / FAIL
  **Notes:** <paste any anomalies>

Step 2: If browser UI verification was also completed (MANUAL_VERIFICATION_CHECKLIST.md),
  append that section too (see the checklist for the format).

Step 3: Update metrics.json — change:
  "slice_1": {
    "status": "pass",      <- update from "partial"
    "blocked": [],         <- clear blocked list
    "logs_dir": "runs/2026-04-09__acb-parent-connector-split/logs"
  }
  If LIVE-1 fails: keep "partial" and note which checks failed.

Step 4: Final verdict decision:
  - ALL live checks pass + UI checks pass: slice_1 status = "pass"
  - Live checks pass, UI not yet done: slice_1 status = "partial-ui-pending"
  - Any live check fails unexpectedly: slice_1 status = "fail" — stop, diagnose

Step 5: Update mailbox/claude/STATUS.md with final verdict.

VERDICT CRITERIA:

  PASS: LIVE-1 200 with all 5 fields, LIVE-2 401, LIVE-3 401
  PARTIAL: Some live checks pass but UI not verified
  FAIL: LIVE-1 returns non-200, or any field missing from 200 response

DO NOT PROCEED TO SLICE 2 until verdict is PASS or PARTIAL-UI-PENDING.
```

---

## Notes for Human Before Running

- Replace `TEST_TOKEN` with whatever token value was set in Step 2.1
  of `LIVE_VERIFICATION_ENABLEMENT.md` (or whatever `api_key` is in wp_options).
- The `customer_id` in the synthetic credentials should match a real customer record
  in the parent's DB if you want the full end-to-end UI flow to work.
- Browser UI checks (MANUAL_VERIFICATION_CHECKLIST.md) can run concurrently with this prompt.
- If you add the second volume mount to docker-compose (Option B from BLOCKER_RESOLUTION_PLAN),
  restart the stack before running this prompt.

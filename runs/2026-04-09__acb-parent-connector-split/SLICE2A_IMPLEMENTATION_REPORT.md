# SLICE2A_IMPLEMENTATION_REPORT — Step 2A (API Key Hash Migration)

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-12
**Scope:** Step 2A only (legacy `api_key` support + in-place migration to `api_key_hash`).

## Files Changed
- `acb-site-connector/includes/class-connector-auth.php`
- `runs/2026-04-09__acb-parent-connector-split/READY_FOR_REVERIFY_PROMPT.md` (redaction only)

## Functions Changed
- `ACB_Connector_Auth::store_credentials()`
- `ACB_Connector_Auth::get_credentials()`
- `ACB_Connector_Auth::validate_request()`

## Migration Logic Summary
- Accept legacy `api_key` if present.
- On first successful auth when `api_key_hash` is missing:
  - compute `api_key_hash = hash(sha256, api_key)`
  - persist `api_key_hash`
  - remove plaintext `api_key`
- All subsequent auth requests compare `hash(sha256, incoming)` to stored `api_key_hash`.
- `get_credentials()` provides in-memory compatibility marker (`api_key=__hashed__`) when only `api_key_hash` exists to preserve `/status` paired state without storing plaintext.

## Commands Run
- `php -l acb-site-connector/includes/class-connector-auth.php`
- `curl -sS -D - -H "Authorization: Bearer INVALID_TOKEN" http://localhost:8088/wp-json/acb-connector/v1/status`
- `curl -sS -D - http://localhost:8088/wp-json/acb-connector/v1/status`
- `rg -n "TEST_TOKEN" runs/2026-04-09__acb-parent-connector-split`
- `rg -n "legacytoken123" runs/2026-04-09__acb-parent-connector-split`

## Log File Paths
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-php-lint.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-legacy-migration.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-hash-followup.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-invalid-token.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-noauth.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice2a-leak-check.txt`

## Scenario Results
- **Legacy plaintext path:** PASS — migration ran once; plaintext removed; hash stored. (See `logs/slice2a-legacy-migration.txt`)
- **Hashed follow-up path:** PASS — auth succeeds via hash path; migration did not re-run. (See `logs/slice2a-hash-followup.txt`)
- **Invalid token path:** PASS — HTTP 401; `acb_unauthorized` / "Invalid or missing API key." (See `logs/slice2a-invalid-token.txt`)
- **No auth path:** PASS — HTTP 401; `acb_unauthorized` / "Invalid or missing API key." (See `logs/slice2a-noauth.txt`)
- **/status no-regression:** PASS — `/status` returns paired true with expected fields after migration. (See `logs/slice2a-legacy-migration.txt`, `logs/slice2a-hash-followup.txt`)

## Redaction / Secret Handling
- A literal fixture token string was found in `READY_FOR_REVERIFY_PROMPT.md` and replaced with the placeholder `TEST_TOKEN`.
- Leak checks confirmed no literal fixture token values remain in artifacts. (See `logs/slice2a-leak-check.txt`)

## Step 2A Verdict
**PASS**

## Recommendation
Proceed to the next Slice 2 step.

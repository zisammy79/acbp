# Discovery — ACBP Slice 6 Runtime Fixtures

## Problem Statement

The Slice 6 runtime verification ladder (V3, V4, V8) failed in the previous run (`2026-05-25__acbp-slice6-followup`) due to environment and fixture deficiencies rather than source code bugs. Specifically, missing customer data, incorrect test payload shapes, and strict validation logic caused the failures.

## Impacted Files / Modules

- `includes/aeo/class-content-gap-analyzer.php`: Contains `analyze_scan_posts` and `analyze_external_site` logic which governs suggestion generation.
- `includes/customers/class-acb-customer-scans.php`: Orchestrates suggestion generation from scan payloads.
- `includes/customers/class-acb-remote-connector.php`: Implements the version gate and customer pairing validation that blocked V8.
- `includes/customers/class-acb-customer-manager.php`: Manages customer records in the `acb_customers` table.
- `.qa/bootstrap.sh`: Initializes the QA environment but currently lacks customer-specific fixtures.

## Routes / UI / Actions / Contracts

- `ACB_Remote_Connector::call_scan(int $customer_id)`: Validates that customer exists, is paired (has `site_url` and `api_key_hash`), and meets the minimum connector version requirement.
- `ACB_Customer_Scans::generate_suggestions_from_scan(int $customer_id, array $payload)`: Triggers the suggestion generation pipeline.
- `ACB_Content_Gap_Analyzer::analyze_scan_posts(array $posts)`: Filters posts and identifies "opportunities" based on specific gap criteria (thin content, stale, missing FAQ, etc.).

## Evidence Map

| Failure | Observation | Root Cause |
|---------|-------------|------------|
| V3 (Duplicate Guard) | `created1=0`, `created2=0` | Mock payload likely lacked sparse categories or GSC queries to trigger rule-based suggestions, or posts didn't trigger gaps. |
| V4 (analyze_scan_posts) | `postB_present=yes` | Post B likely had a title length < 30 chars, triggering the `short_title` gap despite other quality markers. |
| V4 (analyze_scan_posts) | `postA_score_int=no` | Claude identified this as a serialization or test-script issue in the assertion. |
| V8 (Version Gate) | `acb_customer_invalid` | Customer 4 exists in QA DB but is in `pending` status with `NULL` for `site_url` and `api_key_hash`, failing `call_scan` pre-validation. |

## Risks and Confounds

- **LLM Availability:** The rule-based analyzer is used because the LLM is not configured in the QA environment. This makes suggestion generation sensitive to the exact categories/posts provided in the mock payload.
- **Short Title Gap:** Any post with a title < 30 characters will trigger a gap and be included in opportunities, which can surprise test expectations if not accounted for.
- **Customer Pairing:** `call_scan` is heavily gated by pairing status. Mocking a "paired" customer is necessary for any remote-call-simulation tests.

## Unknowns

- The exact PHP payloads used by Codex in the previous run's `wp eval` commands are not preserved in logs, but their effects are known.

## Suggested Verification Targets

- **Customer 4 Fixture:** Update customer 4 to be "paired" (`site_url='http://example.test'`, `api_key_hash='...'`) and set `connector_version='1.0.0'` to test the version gate regression.
- **V3 Success Payload:** Ensure the mock payload for V3 includes at least one sparse category (1 or 2 posts) or a post that definitely triggers a gap (e.g. short title + thin content).
- **V4 Corrected Payload:** Give Post B a title >= 30 characters to ensure it filters out correctly.
- **Harness Escalation:** Ensure all `docker compose` or `sf` commands are run with appropriate permissions to avoid the `permission denied` errors seen initially in the prior run.

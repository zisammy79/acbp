# SPEC — po-m.site Create Customer Debug

**Run:** `runs/2026-04-11__pom-create-customer-debug`
**Date:** 2026-04-11
**Target:** https://po-m.site
**Symptom:** ACB Customers admin page shows "Failed to create customer" when creating a customer.

## Goals
- Identify the failing request, endpoint/handler, and response.
- Map the failure to exact server-side code path.
- Determine root cause and smallest safe fix (if defect confirmed).

## Constraints
- Start with wp-json / HTTP-level debugging (no SSH initially).
- No code edits until root cause is confirmed.
- Redact secrets/nonces/cookies in artifacts.

## Non-Goals
- No connector deployment.
- No pairing.
- No unrelated refactors.

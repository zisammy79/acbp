# SPEC — po-m.site Create Customer Failure

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11
**Target:** https://po-m.site
**Symptom:** ACB Customers page shows "Failed to create customer"

## Goals
- Identify exact runtime request/handler for create-customer.
- Reproduce failure against po-m.site with HTTP-level evidence.
- Trace to root cause and implement smallest safe fix.

## Constraints
- Confirm actual runtime path (wp-admin/admin-post/admin-ajax/wp-json) before reproduction.
- No code edits until failure is captured end-to-end.
- Redact secrets/nonces/cookies in artifacts.

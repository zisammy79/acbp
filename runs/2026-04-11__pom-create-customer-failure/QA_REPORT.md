# QA_REPORT — po-m.site Create Customer Failure

**Run:** `runs/2026-04-11__pom-create-customer-failure`
**Date:** 2026-04-11

## Checks
- Pending: request reproduction and response capture.

## Pre-fix Reproduction — 2026-04-11
**Command:** server-side create via wp-cli eval
**Output:** `runs/2026-04-11__pom-create-customer-failure/logs/create-customer-pre.txt`
**Result:** FAIL (`acb_customer_create_failed`)

## Root Cause Evidence — 2026-04-11
**Command:** table creation attempt + DB error
**Output:** `runs/2026-04-11__pom-create-customer-failure/logs/create-tables.txt`
**Result:** FAIL (usage_log schema error, customers table missing)

## Fix Verification — 2026-04-11
**Command:** php -l + create_tables + create customer
**Outputs:**
- `runs/2026-04-11__pom-create-customer-failure/logs/php-lint-class-acb-customer-db.txt`
- `runs/2026-04-11__pom-create-customer-failure/logs/php-lint-remote-class-acb-customer-db.txt`
- `runs/2026-04-11__pom-create-customer-failure/logs/create-tables-post-fix.txt`
- `runs/2026-04-11__pom-create-customer-failure/logs/create-customer-post.txt`
**Result:** PASS (create returns new customer ID)

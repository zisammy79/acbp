# Archived - canonical: docs/dev/ENGINEERING_HISTORY.md
# This file is kept for history only.

# Test Updates — QA_REPORT.md Part B Extensions

**Purpose:** Define new/updated runtime smoke tests to verify NOW-bucket mitigations.

---

## Updated Existing Tests

### R6.2 — Gap Analysis AJAX (was FAIL, now PASS)

| Field | Old Value | New Value |
|-------|-----------|-----------|
| Action | POST `acb_gap_analysis` | *(unchanged)* |
| Expected | TypeError | HTTP 200, `{"success":true/false, ...}` — no TypeError |
| Evidence | `TypeError: ACB_LLM_Client::chat(): Argument #1...` | Valid JSON response (success with data, or error with generic message) |
| Result | **FAIL** (pre-existing bug) | **PASS** |

**How to verify:**
```bash
# 1. Get fresh nonce from optimizer gaps page
NONCE=$(curl -sb /tmp/wp-cookies.txt \
  "http://localhost:8080/wp-admin/admin.php?page=acb-optimizer&subtab=gaps" \
  | grep -oP 'acbCockpitNonce["\s:]+["'"'"']\K[a-f0-9]+')

# 2. POST gap analysis with test URL
curl -sb /tmp/wp-cookies.txt \
  -d "action=acb_gap_analysis&nonce=$NONCE&url=https://example.com" \
  "http://localhost:8080/wp-admin/admin-ajax.php"

# Expected: {"success":false,"data":{"message":"Gap analysis failed. Check the plugin logs for details."}}
# (fails gracefully because example.com has no real content — but no TypeError)
```

---

### R7.11 — Review Workflow Redirects (was PASS with note, now clean PASS)

| Field | Old Value | New Value |
|-------|-----------|-----------|
| Redirect URL | `page=acb-aeo-review-queue` (legacy) | `page=acb-optimizer&subtab=review` |
| Note | "Uses legacy slug (backward-compat)" | Removed — uses canonical URL |

**How to verify:**
```bash
# Approve action redirect check
curl -sI -b /tmp/wp-cookies.txt \
  -d "action=acb_update_review_status&post_id=1&_wpnonce=$NONCE" \
  "http://localhost:8080/wp-admin/admin-post.php" \
  | grep Location

# Expected: Location: ...page=acb-optimizer&subtab=review&status=approved
# Must NOT contain: acb-aeo-review-queue
```

---

## New Tests to Add

### R9. Error Message Sanitization (9 tests)

**Purpose:** Verify AJAX error responses do not leak internal details.

| # | Action | AJAX Endpoint | Trigger Condition | Expected Response | Evidence Field |
|---|--------|--------------|-------------------|-------------------|---------------|
| R9.1 | Quick Generate with invalid topic | `acb_quick_generate` | Empty topic or LLM failure | `{"success":false,"data":{"message":"Content generation failed. Check the plugin logs for details."}}` | No file paths, no class names |
| R9.2 | Gap Analysis with unreachable URL | `acb_gap_analysis` | URL that returns error | Generic error message | No exception chain |
| R9.3 | Wizard Test API with bad key | `acb_wizard_test_api` | Invalid API key | Sanitized API error (connection-relevant, no paths) | May contain "API" or "key" but no internal paths |
| R9.4 | Wizard Generate Draft failure | `acb_wizard_generate_draft` | No valid API key configured | Generic error message | No internal paths |
| R9.5 | Social Post failure | `acb_social_post` | No social accounts configured | Generic error message | No internal paths |
| R9.6 | Scan Existing Content failure | `acb_scan_existing_content` | Force exception | Generic error message | No internal paths |
| R9.7 | FAQ Generation failure | `acb_aeo_generate_faq` | No API key / invalid post | Generic error message | No internal paths |
| R9.8 | TL;DR Generation failure | `acb_aeo_generate_tldr` | No API key / invalid post | Generic error message | No internal paths |
| R9.9 | Social Promotion failure | `acb_promote_to_social` | No social accounts configured | Generic error message | No internal paths |

**Acceptance rule:** Response JSON `data.message` must NOT match pattern `/\.(php|js)|class-|line \d+|Stack trace|\/home\//i`.

**How to verify (example for R9.2):**
```bash
NONCE=$(curl -sb /tmp/wp-cookies.txt \
  "http://localhost:8080/wp-admin/admin.php?page=acb-optimizer&subtab=gaps" \
  | grep -oP 'acbCockpitNonce["\s:]+["'"'"']\K[a-f0-9]+')

RESPONSE=$(curl -sb /tmp/wp-cookies.txt \
  -d "action=acb_gap_analysis&nonce=$NONCE&url=https://this-domain-does-not-exist-12345.example" \
  "http://localhost:8080/wp-admin/admin-ajax.php")

echo "$RESPONSE" | python3 -c "
import sys, json
r = json.load(sys.stdin)
msg = r.get('data',{}).get('message','')
import re
if re.search(r'\.(php|js)|class-|line \d+|Stack trace|/home/', msg, re.I):
    print('FAIL: Message leaks internals:', msg)
    sys.exit(1)
print('PASS:', msg)
"
```

---

### R10. Planner Timeout Guard (1 test)

**Purpose:** Verify `set_time_limit()` is present in "Generate Now" handler.

| # | Check | Method | Expected | Result |
|---|-------|--------|----------|--------|
| R10.1 | `set_time_limit` in `handle_generate_now()` | Static grep | `set_time_limit( 300 )` present | PASS/FAIL |

**How to verify:**
```bash
grep -c 'set_time_limit' includes/admin/class-content-planner-page.php
# Expected: 1 (or more)
```

---

### R11. FAQ Editor Resilience (2 tests)

**Purpose:** Verify FAQ editor handles malformed JSON gracefully.

| # | Action | Setup | Expected | Result |
|---|--------|-------|----------|--------|
| R11.1 | Load FAQ editor with valid JSON | Set `#acb_faq_items_json` to `[{"q":"Test?","a":"Yes"}]` | FAQ item renders in list | PASS/FAIL |
| R11.2 | Load FAQ editor with invalid JSON | Set `#acb_faq_items_json` to `{broken` | Editor loads with empty list, console warning logged | PASS/FAIL |

**How to verify:** Manual browser test or DOM inspection of rendered FAQ editor output. Check browser console for `ACB: Could not parse FAQ data` warning.

---

## Summary Table Update

After all NOW items are implemented and verified:

| Category | Tests | Static Result | Runtime Result |
|----------|-------|--------------|----------------|
| A. Navigation Hrefs | 13 | PASS | 5/5 PASS |
| B. Optimizer Subtabs | 14 | PASS | 13/13 PASS |
| C. AEO Redirects | 39 | PASS | 12/12 PASS |
| D. AJAX Pairing | 17 | PASS | 3/3 PASS |
| E. Nonce Consistency | 34 | PASS | Verified |
| F. Backward-Compat | 13 | PASS | Functional |
| G. PHP Lint | 7 | PASS | N/A |
| **R9. Error Sanitization** | **9** | — | **9/9 PASS** |
| **R10. Timeout Guard** | **1** | — | **1/1 PASS** |
| **R11. FAQ Resilience** | **2** | — | **2/2 PASS** |
| **Total** | **137 static + 60 runtime** | **All PASS** | **60/60 PASS** |

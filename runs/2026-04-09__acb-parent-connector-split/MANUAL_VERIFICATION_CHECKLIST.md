# MANUAL VERIFICATION CHECKLIST — Slice 1 Admin UI

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Purpose:** Browser-based verification of the "Check Connection" UI added in Slice 1.
**Executor:** Human with browser access to `http://localhost:8088/wp-admin/`

Pre-condition: B1 (connector active) and B2 (credentials injected) must be resolved
before running Check 3. Checks 1 and 2 can run independently.

---

## Pre-Flight

Open browser to:
```
http://localhost:8088/wp-admin/
```
Log in as admin. Confirm the "ACB Customers" menu item appears in the left sidebar.

---

## Check 1 — Provision page renders without error

**Page:**
```
http://localhost:8088/wp-admin/admin.php?page=acb-customers
```

**Action:** Observe the customer list.

**What to confirm:**
- Page loads without PHP errors
- Customer table renders with columns: Name, Site URL, Status, Usage, Last Scan, Actions
- "View" and "Provision" links appear in Actions column

**Success criteria:** Page loads cleanly with no PHP error output visible.

**Failure criteria:** White screen, PHP fatal, or missing table.

**Evidence to capture:**
Note in log: "Customer list renders: YES/NO. Error text if any: ..."

---

## Check 2 — "Check Connection" button absent for unpaired customer

**Pre-condition:** There must be at least one customer with an empty `site_url` (status `pending`).
If none, create one first via "Add Customer" or via:
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'var_dump(ACB_Customer_Manager::create(["name"=>"Unpaired QA Test"]));' --allow-root
```

**Page:**
```
http://localhost:8088/wp-admin/admin.php?page=acb-customers&action=provision&id=<UNPAIRED_CUSTOMER_ID>
```
Replace `<UNPAIRED_CUSTOMER_ID>` with the ID of a customer that has no `site_url`.

**Action:** Observe the provision page for this customer.

**What to confirm:**
- "Generate Pairing Token" button is present
- "Rotate API Key" button is present
- **"Check Connection" button is NOT present** (it is guarded by `! empty( $customer['site_url'] )`)

**Success criteria:** No "Check Connection" button visible.

**Failure criteria:** "Check Connection" button appears for unpaired customer.

**Evidence to capture:**
Screenshot or note: "Check Connection absent for unpaired: YES/NO"

---

## Check 3 — "Check Connection" button present for paired customer

**Pre-condition:** B1 + B2 must be resolved. A customer record with a `site_url` must exist.

**Setup:** Create a test customer with a `site_url` set, or find an existing one. If none:
```bash
# Create customer
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'var_dump(ACB_Customer_Manager::create(["name"=>"Paired QA Test"]));' --allow-root

# Note the returned customer ID (e.g., 1), then set site_url
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'ACB_Customer_Manager::update(1, ["site_url"=>"http://localhost:8088","status"=>"active"]);' --allow-root
```

**Page:**
```
http://localhost:8088/wp-admin/admin.php?page=acb-customers&action=provision&id=<PAIRED_CUSTOMER_ID>
```

**Action:** Observe the provision page for this customer.

**What to confirm:**
- "Generate Pairing Token" button is present
- "Rotate API Key" button is present
- **"Check Connection" button IS present** (below Rotate API Key)

**Success criteria:** "Check Connection" button is visible.

**Failure criteria:** Button absent for a paired customer.

**Evidence to capture:**
Screenshot or note: "Check Connection present for paired customer: YES/NO"

---

## Check 4 — "Check Connection" returns success notice

**Pre-condition:** Checks 1–3 pass. B1 + B2 resolved. Customer with `site_url = http://localhost:8088`.

**Note:** Because the QA instance has the parent + connector on the same WP site, the
`call_status()` request will loop back to the same WP. Ensure that:
- The connector's `acb_connector_credentials` `api_key` matches what the parent's
  `ACB_Pairing_Manager::get_api_key_secret(customer_id)` will provide.
- If using synthetic credentials (Option A from BLOCKER_RESOLUTION_PLAN), the parent
  also needs a matching customer with the key in `acb_customer_api_keys` wp_option.
  This is a same-host testing limitation. If auth fails end-to-end, the UI error notice
  is still a valid test (it proves the form + handler execute correctly).

**Action:** Click "Check Connection" on the provision page for the paired customer.

**Possible outcomes:**

**Outcome A — Full success (B1+B2+parent key all aligned):**
Green admin notice appears:
```
Connector is live. Version: 1.0.0. Last scan: never.
```
(or with actual last_scan_at if set)

**Outcome B — Auth error (credentials not aligned end-to-end):**
Red admin notice appears with `call_status()` WP_Error message.
This is acceptable for this check — it proves the form → handler → call_status()
chain executes. The error is environmental, not a code defect.

**Outcome C — "Customer not paired" error:**
Means `ACB_Customer_Manager::get()` returns a customer with empty `site_url` or
`api_key_hash`. Check the customer record setup.

**Success criteria (minimum):** Any admin notice appears after clicking — green or red.
No PHP fatal. Page reloads to provision view.

**Full success criteria:** Green notice with connector version and last scan.

**Failure criteria:** PHP fatal, white screen, or page does not reload.

**Evidence to capture:**
Note: "Notice type (success/error): ... Message text: ..."

---

## Check 5 — Existing actions still work

**Action:** On any customer's provision page, click "Generate Pairing Token".

**Success criteria:** Page reloads with a pairing token displayed (or a transient-based token visible) — same behavior as before Slice 1.

**Purpose:** Regression check. Ensure the new `check_connection` branch in
`handle_post_actions()` did not break existing action branches.

**Failure criteria:** Token generation fails or PHP error appears.

---

## How to Log Results Into QA_REPORT.md

After completing browser checks, append to
`runs/2026-04-09__acb-parent-connector-split/QA_REPORT.md`:

```markdown
## Slice 1 — Manual UI Verification — <date>
**Executor:** <name or "browser session">

| Check | Result | Notes |
|---|---|---|
| Check 1: Provision page loads | PASS/FAIL | |
| Check 2: No button for unpaired | PASS/FAIL | |
| Check 3: Button present for paired | PASS/FAIL | |
| Check 4: Check Connection click | PASS/PARTIAL/FAIL | Notice text: ... |
| Check 5: Existing actions regress | PASS/FAIL | |

**Overall UI verdict:** PASS / PARTIAL / FAIL
```

Also save notes as:
`runs/2026-04-09__acb-parent-connector-split/logs/parent-admin-ui-check.txt`
(overwrite the current placeholder)

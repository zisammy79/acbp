# SPEC.md — ACB Customers Feature

**Feature:** ACB Customers + ACB Site Connector
**Status:** Stage B — Approved for planning
**Date:** 2026-03-31
**Scope:** MVP only. Multi-site per customer is explicitly deferred.

---

## 1. Overview

The parent ACB plugin gains a new "ACB Customers" section. Each customer represents one external WordPress site. The customer installs a lightweight plugin called **ACB Site Connector** on their site. The connector authenticates to the parent, exposes a local site scan, and receives generated articles as drafts. All intelligence — generation, gap analysis, quota, orchestration — lives exclusively on the parent.

For development in this repo, the connector plugin lives at `acb-site-connector/` as a separately installable WordPress plugin.

---

## 2. Actors and Responsibilities

### Parent ACB Plugin (control center)
- Manage customer records (create, edit, suspend, delete)
- Issue and revoke per-customer API keys
- Trigger site scans on customer sites
- Run content gap analysis on scan results
- Run the full orchestrator/agent pipeline for article generation
- Push finished articles to customer site as drafts
- Enforce per-customer monthly article limits (hard block)
- Log all usage per customer per month
- Display customer status, usage, scan history, and suggestion queue

### ACB Site Connector (customer-side relay)
- Pair with parent using a one-time token; obtain permanent API key
- Validate all incoming requests from parent (API key check)
- Crawl local WP site and return scan payload on demand
- Receive generated article from parent and create a local draft post
- Show connection status, last scan, last received article in a minimal settings page
- No LLM calls. No pipeline. No quota logic. No generation of any kind.

---

## 3. Data Model

All tables use the WordPress table prefix (`$wpdb->prefix`). Schemas are created via `dbDelta()`.

### `{prefix}acb_customers`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED NOT NULL AUTO_INCREMENT | PK |
| `name` | VARCHAR(255) NOT NULL | Display name |
| `site_url` | VARCHAR(500) DEFAULT NULL | Set on successful pairing |
| `api_key_hash` | VARCHAR(64) DEFAULT NULL | SHA-256 of issued API key; NULL until paired |
| `pairing_token_hash` | VARCHAR(64) DEFAULT NULL | SHA-256 of one-time pairing token; NULL after use |
| `pairing_token_expires` | DATETIME DEFAULT NULL | Expiry of pairing token (48h from creation) |
| `status` | VARCHAR(20) NOT NULL DEFAULT 'pending' | `pending`, `active`, `suspended`, `disconnected` |
| `monthly_limit` | INT UNSIGNED DEFAULT NULL | NULL = unlimited |
| `connector_version` | VARCHAR(20) DEFAULT NULL | Reported by connector on pair |
| `created_at` | DATETIME NOT NULL | |
| `updated_at` | DATETIME NOT NULL | |

**Notes:**
- `api_key_hash` and `pairing_token_hash` store SHA-256(key) only. Plaintext is never stored.
- `site_url` populated on first successful pairing, not at customer creation.
- Schema is intentionally extensible: a future `customer_sites` table can reference `acb_customers.id` without altering this table.

---

### `{prefix}acb_usage_log`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED NOT NULL AUTO_INCREMENT | PK |
| `customer_id` | BIGINT UNSIGNED NOT NULL | FK → acb_customers.id |
| `year_month` | CHAR(7) NOT NULL | Format: `YYYY-MM` |
| `articles_generated` | INT UNSIGNED NOT NULL DEFAULT 0 | |
| `last_updated` | DATETIME NOT NULL | |

**Unique key:** `(customer_id, year_month)`
**Quota logic:** UPSERT on each successful generation increment.

---

### `{prefix}acb_customer_scans`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED NOT NULL AUTO_INCREMENT | PK |
| `customer_id` | BIGINT UNSIGNED NOT NULL | FK → acb_customers.id |
| `scanned_at` | DATETIME NOT NULL | |
| `post_count` | INT UNSIGNED DEFAULT 0 | Number of posts/pages found |
| `status` | VARCHAR(20) NOT NULL DEFAULT 'pending' | `pending`, `complete`, `failed` |
| `scan_payload` | LONGTEXT DEFAULT NULL | JSON: structured post/page list |

**Retention:** MVP keeps all scan records. Pruning can be added later.

---

### `{prefix}acb_customer_suggestions` (MVP)

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED NOT NULL AUTO_INCREMENT | PK |
| `customer_id` | BIGINT UNSIGNED NOT NULL | FK → acb_customers.id |
| `scan_id` | BIGINT UNSIGNED DEFAULT NULL | FK → acb_customer_scans.id |
| `title` | VARCHAR(255) NOT NULL | Topic/title |
| `summary` | TEXT DEFAULT NULL | Rationale/summary |
| `source_payload` | LONGTEXT DEFAULT NULL | JSON payload snapshot (optional) |
| `status` | VARCHAR(20) NOT NULL DEFAULT 'suggested' | `suggested`, `approved`, `dismissed`, `blocked`, `generated`, `failed` |
| `created_at` | DATETIME NOT NULL | |
| `updated_at` | DATETIME NOT NULL | |

**Notes:**
- Minimal additive storage for MVP. If an existing suggestion system is reused, this table may be bypassed.

---

## 4. Auth Model

### Pairing (one-time)

1. ACB Admin creates customer record → parent generates a 32-byte random `pairing_token` (hex-encoded, 64 chars).
2. Parent stores `SHA-256(pairing_token)` in `acb_customers.pairing_token_hash`. Token expires in 48 hours.
3. Admin shares with customer: **parent site URL** + **pairing token** (via copy-paste in the admin UI).
4. Customer installs ACB Site Connector, enters parent URL + pairing token in settings, clicks "Connect".
5. Connector POSTs to parent: `POST /wp-json/acb/v1/pair` with `{pairing_token, site_url, connector_version}`.
6. Parent validates: token hash matches, not expired, status is `pending`.
7. Parent generates a new 32-byte random `api_key`. Stores `SHA-256(api_key)` in `api_key_hash`. Clears pairing token fields. Sets `status = active`. Records `site_url` and `connector_version`.
8. Parent returns `{customer_id, api_key}` in the response body (plaintext, one-time delivery).
9. Connector stores `customer_id`, `api_key` (plaintext), and `parent_url` in `wp_options`.

### Ongoing Auth (bidirectional)

All subsequent requests between parent and connector use:

```
Authorization: Bearer <api_key>
```

- **Connector → Parent:** Connector sends its stored `api_key` in the Authorization header. Parent hashes the received key and compares to stored `api_key_hash`.
- **Parent → Connector:** Parent sends the customer's `api_key` in the Authorization header. Connector compares the received value to its stored plaintext `api_key`.

One key, two directions. No OAuth. No token refresh for MVP.

**Outbound storage (parent → connector):**
- Parent stores the connector API key encrypted at rest for outbound calls.
- If server crypto support is unavailable, pairing fails with `acb_crypto_unavailable`.

### Key Rotation

ACB Admin can trigger key rotation from the customer detail screen:
1. Parent generates a new `api_key`, stores new hash, clears old hash.
2. Admin is shown new key once. Must re-enter in connector settings manually.
3. Old key is immediately invalidated.

---

## 5. Quota Model

- `monthly_limit` stored per customer (INT, NULL = unlimited).
- Usage tracked in `acb_usage_log` per `(customer_id, year_month)`.
- **Enforcement:** parent-only, hard block, checked before pipeline starts.
- **Flow:**
  1. Admin approves suggestion → triggers generation.
  2. `ACB_Quota_Manager::check($customer_id)` runs first.
  3. If `articles_generated >= monthly_limit`: return error, mark suggestion status `blocked_quota`, do not start pipeline.
  4. If check passes: run orchestrator pipeline.
  5. On successful article push to connector: `ACB_Quota_Manager::increment($customer_id)`.
  6. Increment is not called if pipeline fails or push fails.
- **Monthly reset:** A daily WP-Cron event runs and performs an idempotent month rollover check. On the first run in a new month, it resets or initializes `articles_generated = 0` for the new `year_month`.

---

## 6. Customer Lifecycle

```
CREATE CUSTOMER
  → Admin fills name + optional monthly limit
  → Parent creates DB record (status: pending), generates pairing token
  → Admin copies parent URL + pairing token from provision screen

PROVISION CONNECTOR
  → Customer downloads ACB Site Connector (generic plugin, same for all)
  → Customer installs on their WP site
  → Customer enters parent URL + pairing token in connector settings page
  → Connector calls parent /pair endpoint
  → On success: status → active, api_key issued, site_url stored

SCAN SITE
  → Admin or cron triggers scan for customer
  → Parent calls connector POST /wp-json/acb-connector/v1/scan
  → Connector crawls local posts/pages, returns JSON payload
  → Parent stores in acb_customer_scans

SUGGEST ARTICLES
  → Parent runs content gap analysis on scan payload (reuses class-content-gap-analyzer.php)
  → Parent normalizes connector scan payload into the analyzer's expected input shape (adapter layer)
  → Suggestions stored and shown in customer detail view (per-customer list)
  → Each suggestion has status: suggested | approved | dismissed | blocked | generated | failed

GENERATE ARTICLE
  → Admin approves a suggestion
  → Quota check runs (hard block if exceeded)
  → Orchestrator pipeline runs centrally on parent (reuses existing agents)
  → On completion: parent calls connector POST /wp-json/acb-connector/v1/publish
  → Connector creates local draft post, returns WP post ID
  → Parent logs the generation event, increments usage counter
  → Suggestion status → generated

MONITOR / MANAGE
  → Admin views customers list: status, usage (X / limit), last scan date
  → Admin views customer detail: suggestions, generation log, connection info
  → Admin can suspend customer (blocks new generation and scan calls)
  → Admin can rotate API key if needed
```

---

## 7. Parent Admin UI — Minimum Viable Screens

| Screen | Path | Purpose |
|---|---|---|
| Customers List | `admin.php?page=acb-customers` | Table: name, site URL, status badge, usage, last scan, actions |
| Add Customer | `admin.php?page=acb-customers&action=add` | Form: name, monthly limit |
| Customer Detail / Edit | `admin.php?page=acb-customers&action=edit&id=N` | Edit fields; view scan history, suggestions, generation log |
| Provision Screen | `admin.php?page=acb-customers&action=provision&id=N` | Show parent URL, pairing token (one-time display), copy helpers |
| Suggestions View | Sub-section of Customer Detail | List of gap suggestions with Approve / Dismiss; blocked status visible |

All screens are sub-pages under a single top-level "ACB Customers" menu entry.

---

## 8. ACB Site Connector — Settings Page

| Element | Purpose |
|---|---|
| Parent Site URL | Input: URL of the parent ACB installation |
| Pairing Token | Input: one-time token from parent (cleared after use) |
| Connect button | Triggers pairing call |
| Connection Status | Badge: Connected (green) / Disconnected / Pending |
| Customer ID | Display-only, shown after pairing |
| Last Scan | Timestamp |
| Last Received Article | Post title + timestamp |
| Test Connection button | Re-pings parent to verify API key is still valid |
| Disconnect button | Clears stored credentials (does not notify parent) |

---

## 9. Non-Goals (MVP)

- Multi-site per customer
- Customer self-service portal
- Billing/payment integration
- Customer-initiated generation requests
- Webhook push from connector to parent (all communication is parent-initiated or pairing-initiated)
- OAuth or token refresh
- Image generation on customer site
- Social promotion for customer articles
- AEO scoring for customer sites
- Analytics beyond generation count

---

## 10. Transport Requirements

- Production: HTTPS required for parent and customer sites.
- Local development exceptions allowed for `localhost`, `127.0.0.1`, and `*.local`.

---

## 11. Acceptance Criteria

1. ACB Admin can create, edit, suspend, and delete customer records.
2. A generic ACB Site Connector plugin can be installed on any WP site and paired using a one-time token.
3. Pairing establishes a permanent API key; the one-time token is invalidated immediately after use.
4. Expired or already-used pairing tokens are rejected.
5. Parent can trigger a scan on the customer site and store the result.
6. Content gap suggestions are generated from scan results and displayed per customer.
7. Admin can approve a suggestion, triggering central generation via the existing orchestrator pipeline.
8. Generated article is pushed to the customer site as a WordPress draft.
9. Per-customer monthly limit is enforced with a hard block before generation starts.
10. Over-limit suggestions show status "Blocked — monthly limit reached" in the parent UI.
11. Usage counter increments only on successful article push, not on failed attempts.
12. Monthly usage resets on the 1st of each month via cron (idempotent).
13. Admin can rotate a customer's API key; old key is immediately invalidated.
14. All REST endpoints reject requests with missing or invalid API keys.
15. No existing ACB functionality is broken (existing AJAX handlers, pipeline, AEO, settings).
16. ACB Site Connector contains no LLM calls, no pipeline code, and no quota logic.

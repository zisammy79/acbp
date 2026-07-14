# REMOTE VERSION AUDIT TEMPLATE — Slice 1

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date of audit:** [fill in when run]
**Executor:** [fill in]

Fill this in BEFORE deployment (current state) and AFTER deployment (target state).
One row per site per plugin.

---

## Pre-Deployment Audit

### po-m.site — Parent plugin

| Field | Expected | Actual (fill in) |
|---|---|---|
| Target role | Parent / ACB brain | |
| Plugin slug | `autonomous-content-bot` | |
| WP plugin file | `autonomous-content-bot/autonomous-content-bot.php` | |
| Expected version (post-deploy) | 2.1.0 (Slice 1 build) | |
| Current installed version | [check] | |
| Active / Inactive | Active | |
| Installation method | SSH + wp-cli + zip upload | |
| Customer tables present | Yes (`acb_customers`, `acb_usage_log`, etc.) | |
| REST namespace `acb/v1` reachable | Yes | |
| `acb/v1/pair` route registered | Yes | |
| `acb/v1/ping` route registered | Yes | |
| Notes / blockers | | |

**Audit commands (run over SSH or local wp-cli):**
```bash
# Version + status
ssh <user>@po-m.site "wp plugin get autonomous-content-bot --format=json --path=<wp_path>"

# REST namespace
curl -s https://po-m.site/wp-json/ | python3 -m json.tool | grep -E "acb|namespace"

# Customer tables
ssh <user>@po-m.site "wp db query 'SHOW TABLES LIKE \"%acb_%\"' --path=<wp_path>"
```

---

### po-m.site — Connector plugin (should NOT be installed here)

| Field | Expected | Actual (fill in) |
|---|---|---|
| Plugin slug | `acb-site-connector` | |
| Should be present | NO — connector belongs on customer sites only | |
| Notes | If present, deactivate and document | |

---

### asi2000s.com — Connector plugin

| Field | Expected | Actual (fill in) |
|---|---|---|
| Target role | Customer connector / executor | |
| Plugin slug | `acb-site-connector` | |
| WP plugin file | `acb-site-connector/acb-site-connector.php` | |
| Expected version (post-deploy) | 1.0.0 | |
| Current installed version | [check — likely not installed] | |
| Active / Inactive | Active | |
| Installation method | Browser upload via wp-admin | |
| `acb_connector_credentials` set | [check after pairing] | |
| REST namespace `acb-connector/v1` reachable | Yes (401, not 404) | |
| `/status` route registered | Yes | |
| `/scan` route registered | Yes | |
| `/publish` route registered | Yes | |
| Notes / blockers | | |

**Audit commands:**
```bash
# Connector route health (401 = active, 404 = not active)
curl -s -o /dev/null -w "%{http_code}" \
  https://asi2000s.com/wp-json/acb-connector/v1/status
echo ""

# Route list
curl -s https://asi2000s.com/wp-json/ | python3 -m json.tool | grep "acb-connector"

# Version via WP REST plugin API (requires app password)
curl -s https://asi2000s.com/wp-json/wp/v2/plugins/acb-site-connector%2Facb-site-connector \
  -H "Authorization: Basic <base64(user:app_password)>" \
  | python3 -m json.tool | grep "version\|status"
```

---

### asi2000s.com — Parent plugin (should NOT be installed here)

| Field | Expected | Actual (fill in) |
|---|---|---|
| Plugin slug | `autonomous-content-bot` | |
| Should be present | NO — parent belongs on po-m.site only | |
| Notes | If present, investigate. Do not deactivate without understanding. | |

---

## Post-Deployment Audit

Re-run the same checks after install. Fill in "Actual (post-deploy)" column.

### po-m.site — Parent plugin (post-deploy)

| Check | Expected | Result | Notes |
|---|---|---|---|
| Version | 2.1.0 | | |
| Status | Active | | |
| `call_status()` method exists | Yes | | `grep -n call_status includes/customers/class-acb-remote-connector.php` |
| `MIN_CONNECTOR_VERSION` defined | Yes | | |
| `check_connection` action in admin page | Yes | | |
| Customer table schema up to date | Yes | | |
| REST routes: pair, ping | Yes | | |
| Smoke check on remote (optional) | Pass | | |

### asi2000s.com — Connector plugin (post-deploy)

| Check | Expected | Result | Notes |
|---|---|---|---|
| Version | 1.0.0 | | |
| Status | Active | | |
| `/status` returns 401 (not 404) | Yes | | |
| `/scan` returns 401 (not 404) | Yes | | |
| `/publish` returns 401 (not 404) | Yes | | |
| After pairing: `/status` returns 200 | Yes | | see REMOTE_REVERIFY_PLAN.md |

---

## Pairing Audit (run after pairing exchange)

| Field | Expected | Actual |
|---|---|---|
| Parent has customer record for asi2000s.com | Yes | |
| Customer status on parent | `active` | |
| Customer `site_url` on parent | `https://asi2000s.com` | |
| Customer `connector_version` on parent | `1.0.0` | |
| Connector `acb_connector_credentials` set | Yes | |
| Connector `parent_url` in credentials | `https://po-m.site` | |
| Connector `customer_id` in credentials | [matches parent ID] | |

---

## Audit Log Location

Save completed audit as:
`runs/2026-04-09__acb-parent-connector-split/logs/remote-version-audit-<date>.txt`

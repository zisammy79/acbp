# ACBP WordPress Client-Site Operations

Reusable scaffolding for **connected WordPress/WooCommerce client sites**: plugin lifecycle management, provider migration planning, secret-safe evidence, and gated execution.

Fresco Cafe (`fresco.cafe`) Cheetah → ShipOS is the first case study; the tools are **not** Fresco-only.

## Supported access paths (priority order)

| Path | Good for | Not sufficient for |
|------|----------|-------------------|
| **WP-CLI** (preferred) | install, activate, options backup, zone edits, rollback | — |
| **WordPress admin REST** (Application Password) | plugin list/install/activate, some settings | Cheetah option reads, serialized DB |
| **wp-admin manual** | plugin settings UI, masked-token recovery attempts | automation at scale |
| **WooCommerce REST** | system status, zones/methods discovery, order readback | plugin install, plugin options, backups |
| **DB panel (read-only)** | credential recovery from `wp_options` | writes without backup |

## Plugin lifecycle stages

1. **Scan** — installed/active plugins, versions, business-critical classification  
2. **Recommend** — install / configure / update / deactivate / delete / retain / manual / blocked  
3. **Execute (gated)** — default **dry-run**; apply requires explicit per-action approval flags  

### Approval gates (never combine)

| Flag | Action |
|------|--------|
| `WRITE_APPROVED=true` | any write |
| `MANUAL_BACKUP_CONFIRMED=true` | any mutating action |
| `INSTALL_PLUGIN_APPROVED=true` | install / activate |
| `CONFIGURE_PLUGIN_APPROVED=true` | plugin settings |
| `UPDATE_PLUGIN_APPROVED=true` | plugin update |
| `DEACTIVATE_PLUGIN_APPROVED=true` | deactivate old provider |
| `DELETE_PLUGIN_APPROVED=true` | **destructive** file delete (separate cleanup phase) |
| `SHIPOS_LIVE_TEST_APPROVED=true` | live shipment creation |

**Deactivate ≠ delete.** Deactivate is cutover rollback; delete is post-monitoring cleanup.

## Data / settings migration

1. Discover old plugin option names (WP-CLI, DB, or manual)  
2. Classify: credentials, sender profile, shipping methods, order meta, UI flags  
3. Redact with `redact_secrets.py` / `decode_wp_option.php`  
4. Map fields in manifest fixture → generate `DATA_MIGRATION_PLAN`  
5. Verify checkout + stored config after any write  

## Tools

```bash
# Check operator inputs — writes MISSING_OPERATOR_INPUTS.md when blocked
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py check-inputs \
  --site fresco \
  --run-dir runs/2026-06-25__fresco-cheetah-shipos-rest-cutover \
  --env-file .env.production

# Expected when ready: stdout prints INPUT_CHECK_PASS only
```

**Operator input policy:** If credentials or approvals are missing, fill gitignored `.env.production` locally (copy from `.env.production.example`). The system generates `MISSING_OPERATOR_INPUTS.md` with exact field names and line templates. **Never paste secrets into chat, reports, or git.**

```bash
# Initialize run state (dry)
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py init \
  --run-dir runs/YYYY-MM-DD__client-op \
  --client Fresco --site-url https://fresco.cafe \
  --wc-rest --wp-admin-rest

# Scan / recommend / execute (fixture or live scan JSON)
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py scan --fixture tools/acbp_wp_site_ops/fixtures/fresco-cheetah-shipos.scan.sample.json
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py recommend --fixture ...
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py execute --fixture ...   # dry-run
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py map-migration --fixture ...

# Redaction / option decode
python3 tools/acbp_wp_site_ops/redact_secrets.py input.json -o out.redacted.json
php tools/acbp_wp_site_ops/decode_wp_option.php --redact options-export.txt

# Tests (no production)
bash tools/acbp_wp_site_ops/tests/test_dry_run.sh
```

## PASS / BLOCKED classification

| Status | Meaning |
|--------|---------|
| `PASS` | End-to-end verified on target environment |
| `PASS_WITH_LIMITATIONS` | Discovery/plan complete; live shipment or cache-verified checkout not done |
| `BLOCKED_NEEDS_OPERATOR_INPUTS` | Missing `.env.production` or approval flags |
| `BLOCKED_NEEDS_SECRETS` | Env file exists but secret fields empty |
| `BLOCKED_NO_SAFE_WRITE_PATH` | No WP-CLI or approved admin REST |
| `BLOCKED_NEEDS_DB_PANEL_OR_SERVER_ACCESS` | Options/credentials not exposed via REST |

## ACBP business alignment

This capability supports ongoing **client website maintenance**: WooCommerce ops, plugin migration/replacement, conversion-path protection, auditable operations, and repeatable playbooks for future customers.

See also:

- `runbook-wordpress-plugin-lifecycle.md`
- `runbook-wordpress-shipping-migration.md`
- `fresco-cheetah-shipos-case-study.redacted.md`

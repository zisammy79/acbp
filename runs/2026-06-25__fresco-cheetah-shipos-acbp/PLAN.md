# PLAN — Fresco Cheetah → ShipOS (ACBP Client-Site Ops)

**Run ID:** `2026-06-25__fresco-cheetah-shipos-acbp`  
**Client:** Fresco — `https://fresco.cafe`  
**Mode:** dry-run default; no production writes this run

## Goal

Execute or prepare production-safe Cheetah → ShipOS migration using ACBP reusable `tools/acbp_wp_site_ops/`, with Fresco as adapter/case study.

## Scope

- Read-only production discovery (public + WC + WP Admin REST)
- Credential recovery planning (no raw secrets in repo)
- Plugin lifecycle + data migration plans
- Reusable scaffolding + dry-run tests

## Non-scope

- Production plugin install/configure/deactivate/delete
- Live test orders or shipments
- Editing vendor plugin source

## Phases (this run)

| Phase | Status |
|-------|--------|
| 1 Init | done |
| 1.5 Local Cheetah review | done — see `LOCAL_CHEETAH_WORK_REVIEW.md` |
| 2 WC/public discovery | done — `PROD_DISCOVERY_SUMMARY.md` |
| 3 WP Admin REST capability | done — `WP_ADMIN_REST_CAPABILITY_REPORT.md` |
| 4 Credential recovery | partial — `CREDENTIAL_RECOVERY_REPORT.md` |
| 5–7 Migration decision | blocked on secrets + backup approval |
| 8–14 Cutover | not executed |
| 15 Reusable deliverables | done — `tools/acbp_wp_site_ops/` |
| 16 Tests | done — `tests/test_dry_run.sh` PASS |

## Access (updated from local review)

| Path | Available |
|------|-----------|
| WC REST | yes |
| WP Admin REST | yes (super admin) |
| WP-CLI | no (SSH unreachable) |
| DB panel | operator-dependent |

## Cutover prerequisites (before any write)

1. `MANUAL_BACKUP_CONFIRMED=true` (UpdraftPlus or host backup)
2. `SHIPOS_LICENSE_KEY`
3. Fresh `CHEETAH_TOKEN` (+ customer number from production)
4. Per-action approval flags
5. Elementor checkout browser test plan

## Rollback

Documented in `SHIPPING_ZONE_MIGRATION_PLAN.md` and local `ROLLBACK.md` pattern.

## Next gate

Operator provides backup confirmation + secrets → gated REST install of `wc-shipos-delivery` → manual/ShipOS REST configure → checkout verify → deactivate Cheetah.

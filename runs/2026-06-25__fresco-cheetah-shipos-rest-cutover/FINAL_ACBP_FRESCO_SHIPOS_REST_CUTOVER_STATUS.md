# FINAL_ACBP_FRESCO_SHIPOS_REST_CUTOVER_STATUS

## Status

**BLOCKED_NEEDS_OPERATOR_INPUTS**

## Operator prompt

**`MISSING_OPERATOR_INPUTS.md`** — exact fields to fill in `.env.production`. Do not paste secrets into chat or reports.

## Branch / commit

- Branch: `feature/fresco-lighthouse-completion`
- Commit: `c8a791a`

## Run folder

`runs/2026-06-25__fresco-cheetah-shipos-rest-cutover/`

## Phase reached

**Phase 1 (preflight) only** — stopped before REST install.

## Production writes performed

**None.**

## Preflight results (read-only)

| Check | Result |
|-------|--------|
| `.env.production` | missing |
| WP Admin REST | pass (200) |
| Cheetah active | yes v0.0.102 |
| ShipOS installed | no |
| Zone 1 home ₪39 | yes instance 14 |
| Zone 1 pickup ₪27 | yes instance 1 |
| Checkout `/תשלום/` | reachable (302 empty cart) |

## ShipOS install/config status

| Item | Status |
|------|--------|
| Install | **not attempted** |
| Activate | **not attempted** |
| License | missing from env |
| Cheetah carrier | missing from env |
| Configuration | **not attempted** |

## Shipping zone status

Unchanged from prior discovery. No migration performed.

## Checkout validation status

**Not started** — requires ShipOS install first. Browser test checklist from prior run still applies.

## Test order / shipment status

| Item | Status |
|------|--------|
| Test order | not created |
| Live shipment | not created (`SHIPOS_LIVE_TEST_APPROVED` not set) |

## Old plugin status

| Plugin | Status |
|--------|--------|
| `cheetah-integration-wp` | **active** (unchanged) |
| Delete | not performed (deferred) |

## Blockers

See **`MISSING_OPERATOR_INPUTS.md`** for exact prompts. Summary: `.env.production` missing; 9 required fields/approvals incomplete.

## Rollback

N/A — no production changes.

## Next gate

```bash
cp .env.production.example .env.production && chmod 600 .env.production
# Fill per MISSING_OPERATOR_INPUTS.md — never in chat/reports
python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py check-inputs \
  --site fresco \
  --run-dir runs/2026-06-25__fresco-cheetah-shipos-rest-cutover \
  --env-file .env.production
```

When stdout shows `INPUT_CHECK_PASS`, proceed to Phase 2.

Credential recovery guides (prior run): `DB_PANEL_CHEETAH_EXTRACTION.md`, `MANUAL_WP_ADMIN_CHEETAH_EXTRACTION.md`

## When unblocked — execution order

1. Phase 2: `POST /wp-json/wp/v2/plugins` → `wc-shipos-delivery` active  
2. Phase 3: ShipOS manual config per `MANUAL_SHIPOS_ADMIN_CONFIGURATION.md` (official 18-step guide + Fresco checkout/zone steps)  
3. Phase 4: Add ShipOS zone methods; disable old only after checkout shows ShipOS rates  
4. Phase 5: Elementor browser checkout validation  
5. Phase 6: Non-paid test order; manual shipment only if `SHIPOS_LIVE_TEST_APPROVED=true`  
6. Phase 7: Deactivate Cheetah only with `DEACTIVATE_PLUGIN_APPROVED=true`

# SLICE4_SPEC — 2026-04-13

## Mission Brief
Slice 4 closes the `connector_edit_url` gap discovered in Slice 3 live E2E and completes D3 (MIN_CONNECTOR_VERSION enforcement) that was deferred in Slice 3. The connector publisher uses `get_edit_post_link()` which silently returns `""` in a REST context because no WP user is logged in. This means every live publish produces a NULL `connector_edit_url` in the parent DB. The fix is connector-side: replace the capability-gated function with `admin_url()`. The fix requires a connector version bump and remote deployment to asi2000s.com, which then unblocks D3.

## Problem Statement
- `acb-site-connector/includes/class-connector-publisher.php:56`: `'edit_url' => get_edit_post_link( (int) $post_id, 'raw' )`
- `get_edit_post_link()` requires `edit_post` capability for the current user. In a REST API request authenticated by Bearer token, `get_current_user_id()` returns 0. No capability → returns `""`.
- Confirmed in Slice 3 live E2E: `result_edit_url: missing`, `connector_edit_url: null` in DB readback.
- Fix is deterministic: `admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' )` requires no capability check and always returns the correct admin URL.

## In-Scope
- S1. Fix `edit_url` in connector publisher (`class-connector-publisher.php:56`)
- S2. Bump connector plugin version to `1.1.1` in `acb-site-connector/acb-site-connector.php`
- S3. Build and deploy updated connector zip to asi2000s.com
- S4. Bump `MIN_CONNECTOR_VERSION` to `'1.1.0'` in parent `class-acb-remote-connector.php` (D3 completion)
- S5. Live E2E verification: confirm `connector_edit_url` non-null after connector upgrade
- S6. Update `PROTOCOL.md` §10 (open items) and §7 (version table)

## Out-of-Scope
- Quota SQL warning (`ACB_Quota_Manager::get_usage()` / `year_month` not backtick-quoted) — tracked separately
- Scan payload contract hardening — future slice
- Review/approval lifecycle alignment — future slice
- Customer analytics/logs enrichment — future slice
- Hard gating (reject publish if connector below MIN_CONNECTOR_VERSION) — D3 sets the version; hard reject logic is future work unless explicitly approved

## Constraints
- C1. Must not break existing connector authentication or publish flow
- C2. Connector version bump follows semver: fix = patch → `1.1.1` (connector was `1.0.0` at Slice 1; `1.1.0` skipped — verify correct next version below)
- C3. `MIN_CONNECTOR_VERSION` bump is non-blocking (version warning only, no hard reject) — matches existing `call_status()` behavior
- C4. Live connector deployment to asi2000s.com requires SSH access; standard zip deploy or WP CLI install
- C5. No new DB schema changes required on parent side
- C6. No changes to parent publish flow other than D3 constant

## Acceptance Criteria
- AC1. `get_edit_post_link` is not present in `class-connector-publisher.php`
- AC2. `admin_url('post.php?post=...&action=edit')` replaces it; correct post_id interpolated
- AC3. Connector plugin version string updated to `1.1.1` (or correct next version)
- AC4. Live connector on asi2000s.com is running the new version (confirmed via `/acb-connector/v1/status` response)
- AC5. Live E2E publish produces non-null `connector_edit_url` in parent DB
- AC6. `MIN_CONNECTOR_VERSION` in parent is `'1.1.0'` (or matching deployed connector version)
- AC7. `PROTOCOL.md` reflects updated versions and D3 closed

## Version Note
Connector was at `1.0.0` when Slice 1 deployed it. No intermediate connector release was ever deployed. `1.1.0` is the natural next version; `1.1.1` is a patch on that. Codex should verify current version string in `acb-site-connector/acb-site-connector.php` and choose the next correct semver. If current is `1.0.0`, bump to `1.1.0` (minor, since this adds a behavioral fix to a published response field). Document the decision.

## Unknowns
- U1. Current version string in `acb-site-connector/acb-site-connector.php` — must confirm before bump
- U2. SSH path and WP install path on asi2000s.com — confirm via `wp --info` or `/var/www/html` assumption
- U3. Whether asi2000s.com uses `plugin install` workflow or direct file replacement (see Slice 3 deploy notes for po-m.site pattern)
- U4. Whether `admin_url()` is defined at REST API execution time on the connector (it should be; `admin_url()` is a core WP function available after `init`)

## Definition of Done
- [ ] `get_edit_post_link` removed from connector publisher; `admin_url` replacement in place
- [ ] Connector version bumped
- [ ] Connector zip built and deployed to asi2000s.com
- [ ] Connector `/status` on asi2000s.com returns updated version
- [ ] Live E2E publish: `connector_edit_url` non-null in parent DB readback
- [ ] `MIN_CONNECTOR_VERSION` updated in parent
- [ ] `PROTOCOL.md` updated
- [ ] `SLICE4_IMPLEMENTATION_REPORT.md` written
- [ ] `SLICE4_FINAL_VERDICT.md` written
- [ ] `metrics.json` updated with slice_4 result

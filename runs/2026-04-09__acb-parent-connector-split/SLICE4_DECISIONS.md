# SLICE4_DECISIONS — 2026-04-13

## Decision Log

---

### D4-1 — Use `admin_url()` instead of `get_edit_post_link()`
**Status: APPROVED — 2026-04-13**

**Question:** How should `edit_url` be constructed in `class-connector-publisher.php`?

**Options:**
| Option | Approach | Tradeoff |
|--------|----------|----------|
| A | `admin_url( 'post.php?post=' . (int)$post_id . '&action=edit' )` | Always returns a URL; no capability check; URL is stable |
| B | `get_edit_post_link( $post_id, 'raw' )` (current) | Returns `""` unless current user has `edit_post` cap; broken in REST |
| C | `wp_nonce_url( admin_url(...), 'update-post_' . $post_id )` | Adds nonce; nonce invalid in REST context; same user issue |
| D | Auth connector request as a WP admin user | Sets `wp_set_current_user()` to an admin ID before publish; invasive; could affect capability checks elsewhere |

**Recommendation: Option A.**
`admin_url()` is a core WP function, always available after `init`, requires no capability check, and produces the standard `/wp-admin/post.php?post=N&action=edit` URL that parent admin UI expects. It is semantically equivalent to what `get_edit_post_link( $post_id, 'raw' )` would return for an authorized user.

**Risk:** None material. `admin_url()` is unconditional and always returns a valid URL given a non-zero `$post_id`. If `$post_id` is 0 (publish failed), this code is not reached.

---

### D4-2 — Connector version: bump to `1.1.0`
**Status: APPROVED — 2026-04-13**

**Question:** What version should the updated connector be released as?

**Options:**
| Option | Version | Rationale |
|--------|---------|-----------|
| A | `1.1.0` | Minor version bump: behavioral fix to a published response field (`edit_url`). This is the natural next version after `1.0.0`; no intermediate releases were ever deployed. |
| B | `1.0.1` | Patch: signals a bug fix only, not a minor feature. |
| C | `2.0.0` | Major: overkill; no breaking changes. |

**Recommendation: Option A (`1.1.0`).**
The `edit_url` fix changes the connector's published API response from an always-empty string to a correctly populated URL. While it is technically a bug fix, using `1.1.0` is appropriate because:
1. Slices 2 and 3 added meaningful new behavior to the connector (hash-based auth, version response field, etc.) even though those were parent-side wired. The connector's feature set has advanced beyond a patch.
2. `MIN_CONNECTOR_VERSION` was already intended to be `1.1.0` (D3 target); aligning the actual version with the intended gate simplifies the version matrix.
3. If current connector is `1.0.0`, bumping to `1.1.0` correctly signals minor improvement.

Codex must confirm the current version string before bumping and document the actual bump applied.

---

### D4-3 — MIN_CONNECTOR_VERSION: bump to `1.1.0` (D3 completion)
**Status: APPROVED CONDITIONALLY — 2026-04-13**
Condition: execute Step 4G only after live deployment (Step 4L) succeeds and V10 confirms `1.1.0` active on asi2000s.com. If deployment fails, defer D3 again.

**Question:** Should `MIN_CONNECTOR_VERSION` be bumped in this slice, now that asi2000s.com will be upgraded?

**Context from Slice 3:** D3 was deferred because the live connector was on `1.0.0` and unconfirmed for upgrade. Slice 4 deploys `1.1.0` to asi2000s.com, removing the blocker.

**Recommendation: Yes — bump to `'1.1.0'`.**
- The only known live customer (asi2000s.com) will be on `1.1.0` after Slice 4 deployment.
- The version warning in `call_status()` is non-blocking (informational only); bumping MIN_CONNECTOR_VERSION does not break anything.
- D3 completion is the intended outcome of Slice 4; deferring again would leave the tracking constant permanently stale.

**Condition:** Do not execute Step 4G until Step 4L (deployment) succeeds and V10 (post-deploy plugin list) confirms `1.1.0` is live. If deployment fails, revert D4-3 and defer D3 again.

---

### D4-4 — Hard-reject publish below MIN_CONNECTOR_VERSION: Deferred
**Status: DEFERRED — 2026-04-13 (human-confirmed)**

**Question:** Should the parent hard-reject `call_publish()` if the connector is below `MIN_CONNECTOR_VERSION`?

**Current behavior:** `call_status()` annotates with `version_warning` (non-blocking). `call_publish()` has no version gate.

**Recommendation: Defer.** Hard-reject logic requires:
1. Defining an error code and surfacing it in admin UI
2. Deciding whether to fail-fast or warn-and-proceed
3. User-visible messaging for site operators

This is a distinct feature beyond the `edit_url` fix and D3 constant. It should be a separate slice with explicit scope and UI mockup approval. Slice 4 does not include it.

---

### D4-5 — Remote deployment method: direct file replacement (no `wp plugin install`)
**Status: APPROVED — 2026-04-13**
Approved with safeguards: backup existing connector folder before replacement; verify final folder name/path via plugin list before replacing; confirm activation after replacement.

**Question:** Should connector deployment use `wp plugin install <zip>` or direct file replacement?

**Recommendation: Direct file replacement**, consistent with the Slice 3 po-m.site deployment.

**Reason:** `wp plugin install` may extract the zip into a differently-named folder (e.g., `acb-site-connector-1.1.0` or `acb-site-connector-new`), causing a duplicate plugin conflict if the existing folder is not first removed. Direct replacement:
1. Backup existing plugin folder to `/tmp/` before touching anything
2. Deactivate old plugin
3. Confirm actual installed folder name via `wp plugin list` (Step 4K)
4. Remove existing plugin folder
5. Upload and unzip into the confirmed folder name
6. Activate and verify `status: active` and correct version string

**Rollback:** If activation fails, restore from `/tmp/<folder>-backup-<timestamp>`.

**Risk:** Requires SSH access and folder-level write permission. Standard for root-level WP management.

---

## Decision Summary Table
| ID | Decision | Status |
|----|----------|--------|
| D4-1 | Use `admin_url()` for `edit_url` | APPROVED |
| D4-2 | Bump connector to `1.1.0` | APPROVED |
| D4-3 | Bump MIN_CONNECTOR_VERSION to `1.1.0` | APPROVED CONDITIONALLY (post-deploy) |
| D4-4 | Hard-reject below MIN_CONNECTOR_VERSION | DEFERRED (human-confirmed) |
| D4-5 | Direct file replacement with backup safeguard | APPROVED |

## Human Approval — 2026-04-13
- [x] D4-1 approved
- [x] D4-2 approved
- [x] D4-3 approved conditionally (after deployment confirmed)
- [x] D4-4 deferred acknowledged
- [x] D4-5 approved with backup/verify/confirm safeguards

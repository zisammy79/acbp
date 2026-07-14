# SLICE 2 SPEC — Auth Hardening and Pairing Lifecycle

**Run:** `runs/2026-04-09__acb-parent-connector-split`
**Date:** 2026-04-11
**Preceded by:** Slice 1 — PASS
**Stage:** B (Planning) — no implementation yet

---

## Mission Brief

Slice 2 closes the remaining auth and lifecycle gaps from the pilot:
- GAP-2: Connector stores API key in plaintext in `wp_options`
- GAP-6: No disconnect / revoke flow on either side

It also formalizes the pairing token lifecycle in documentation and adds
the missing re-pair path through key rotation.

---

## Problem Statement

### Why plaintext connector storage is insufficient

**FACT:** `ACB_Connector_Auth::store_credentials()` (line 22–31) writes the API key
verbatim: `'api_key' => $api_key`.

`wp_options` is stored in the WordPress database (`wp_options` table). Any actor with:
- DB read access (DB backup, phpMyAdmin, hosting panel)
- WP admin access that can export options (plugins like "Export Options")
- A misconfigured or compromised WP installation

…can read the plaintext API key and impersonate the parent plugin to the connector.

The key grants full access to all three connector endpoints: `/status`, `/scan`, `/publish`.
A compromised key allows an attacker to read the entire site's content inventory
and inject arbitrary draft posts.

**CONTRAST with parent side (already hardened):**
`ACB_Pairing_Manager::store_api_key_secret()` (line 230–239) encrypts using
AES-256-CBC with a key derived from WordPress's `AUTH_KEY` (or `wp_salt('auth')`).
The parent stores only the SHA-256 hash in the customer DB row for inbound validation.
The plaintext is encrypted at rest, separated from the hash.

**What the runtime requires:**
The connector needs to validate an incoming Bearer token from the parent. It does NOT
need to produce the original plaintext key. Therefore:

→ The connector only needs a non-reversible representation (hash) to validate incoming tokens.
→ Storing SHA-256 hash of the key is sufficient and correct.
→ The key itself (plaintext) is never needed again after the pairing exchange.

### What must remain reversible vs non-reversible

| Item | Reversible needed? | Current state | Target state |
|---|---|---|---|
| Connector stored API key | NO — only validate incoming token | Plaintext (reversible) | SHA-256 hash (non-reversible) |
| Parent outbound API key copy | YES — must send it to connector | Encrypted (AES-256-CBC) ✓ | No change |
| Pairing token | NO — one-time use | SHA-256 hashed in DB ✓ | No change |
| Customer status / site_url | N/A (not secret) | Plaintext in DB ✓ | No change |

### Why the disconnect gap matters

`ACB_Connector_Auth::clear_credentials()` exists at line 41 but is called from nowhere.
There is no REST endpoint, no admin action, no admin UI button to disconnect.

Consequences:
- A compromised key can only be invalidated by the parent rotating the key (parent side).
  But the connector still holds the old plaintext key and would accept new calls using it
  until the connector admin manually reinstalls or edits `wp_options`.
- There is no clean operator workflow for "remove this customer's connector."
- On the parent side, `rotate_key()` generates a new key and shows it to the admin once,
  but there is no mechanism to propagate the new key to the connector. The admin must
  manually re-enter it on the connector side.

---

## In Scope

1. **Connector key storage hardening** (GAP-2)
   - Replace plaintext `api_key` in `acb_connector_credentials` with SHA-256 hash
   - Update `validate_request()` to compare `hash('sha256', incoming)` against stored hash
   - Define migration strategy for existing plaintext credentials

2. **Disconnect / revoke flow** (GAP-6)
   - Connector: `POST acb-connector/v1/disconnect` — authenticated, calls `clear_credentials()`
   - Connector admin: "Disconnect" button in settings page
   - Parent: `revoke_api_key(int $customer_id)` method in `ACB_Pairing_Manager`
   - Parent admin: "Revoke" action in provision page
   - Both sides operate independently — no remote call during revoke/disconnect

3. **PROTOCOL.md updates**
   - Update §2 auth section to reflect hash-based connector storage
   - Add disconnect endpoint to §5

---

## Out of Scope

- Webhook / push model
- Automated key propagation on rotation (parent notifying connector)
- Short-lived token / refresh token model
- Signed tokens / JWT
- post_id traceability (Slice 3)
- Analytics expansion
- Broad refactor of admin UI beyond the revoke/disconnect actions
- Hard version gating for scan/publish (deferred)

---

## Acceptance Criteria

1. `ACB_Connector_Auth::store_credentials()` stores `hash('sha256', $api_key)` as `api_key_hash`, NOT plaintext
2. `ACB_Connector_Auth::validate_request()` hashes incoming Bearer token before comparison
3. `wp_options` dump of `acb_connector_credentials` does not expose plaintext API key
4. `POST acb-connector/v1/disconnect` endpoint exists, requires auth, returns 200 on success
5. Connector admin settings page shows "Disconnect" button and handles it
6. Parent `ACB_Pairing_Manager::revoke_api_key()` exists and clears hash + encrypted key + sets status to `disconnected`
7. Parent provision page has "Revoke" action that calls `revoke_api_key()`
8. After revoke: parent calls to connector return `acb_customer_invalid` (key unavailable)
9. After disconnect: connector rejects all Bearer tokens with 401
10. Migration strategy: documented; connectors with existing plaintext credentials handled
11. `PROTOCOL.md` updated to reflect new storage model and disconnect endpoint
12. All modified PHP files pass `php -l`
13. `bash scripts/sf smoke` passes

---

## Definition of Done

- All 13 acceptance criteria above met
- QA_REPORT.md updated with Slice 2 verification evidence
- metrics.json updated with slice_2 status
- PROTOCOL.md §2 and §5 updated

---

## Unknowns / Decisions Required

See `SLICE2_DECISIONS.md` for full decision framework. The key blocking decisions:

- D1: Migration approach — force re-pair vs auto-migrate on first auth
- D2: Disconnect scope — parent-only revoke, or parent calls connector's disconnect during revoke?
- D3: Key rotation UX — should rotate_key() on parent produce a new pairing token (so connector can re-pair cleanly) or just show the new key and require manual connector update?

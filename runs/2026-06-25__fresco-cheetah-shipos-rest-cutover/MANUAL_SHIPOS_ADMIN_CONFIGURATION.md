# MANUAL_SHIPOS_ADMIN_CONFIGURATION

**Customer:** Fresco Cafe — `https://fresco.cafe`  
**Plugin:** Deliver via ShipOS for WooCommerce (`wc-shipos-delivery`)  
**Source:** Official ShipOS WooCommerce guide + Fresco cutover constraints  
**Use when:** REST auto-config blocked, schema unknown, or `BLOCKED_MANUAL_SHIPOS_ADMIN_CONFIGURATION_REQUIRED`

---

## Prerequisites (operator)

- [ ] wp-admin administrator access confirmed
- [ ] Copy `.env.production.example` → `.env.production` (`chmod 600`)
- [ ] Run `check-inputs` — must print `INPUT_CHECK_PASS` before any write
- [ ] All secrets in `.env.production` only — **never in reports or chat**

If credentials or approvals are missing, fill `.env.production`; the system will not request secrets in reports or chat. See `MISSING_OPERATOR_INPUTS.md`.

- [ ] Full site backup completed (`MANUAL_BACKUP_CONFIRMED=true` in `.env.production`)

---

## Phase A — Install and account connection

### 1. Confirm wp-admin administrator access

Log in via Fresco's hidden login URL (WPS Hide Login). Confirm administrator role.

### 2. Install and activate plugin

**Path:** Plugins → Add New → search **“ShipOS”** → Install → Activate.

Alternative slug: `wc-shipos-delivery` (“Deliver via Shipos for WooCommerce”).

REST alternative (when approved): `POST /wp-json/wp/v2/plugins` with `{"slug":"wc-shipos-delivery","status":"active"}`.

### 3. Connect ShipOS account

In plugin settings, either:

- connect to an **existing** ShipOS account, or
- **create** a new ShipOS account.

Complete OAuth/login flow in browser. Do not paste account passwords into ACBP reports.

### 4. Open ShipOS settings

Navigate to the plugin's ShipOS / Shipos Delivery settings screen (typically WooCommerce → Settings → Shipos Delivery, or dedicated admin menu entry).

---

## Phase B — Cheetah carrier connection

### 5. Add connected shipping company

Click **Add** / **הוספה +** under connected shipping companies.

### 6. Select Cheetah carrier

Choose **Cheetah** / **צ׳יטה** as the carrier.

### 7. Connection name

Set a unique connection name, e.g. **`Fresco Cheetah`**.

### 8. Cheetah customer number

Enter the production Cheetah customer number (`CHEETAH_CUSTOMER_NUMBER`).

### 9. Cheetah token

Enter the Cheetah API token (`CHEETAH_TOKEN`). **Token is mandatory for Cheetah** — expired staging tokens must not be used.

### 10. Fresco business pickup address

Configure Fresco's business pickup/sender address as required by ShipOS for label creation and carrier handoff.

---

## Phase C — Print and order behavior

### 11. Print format

Confirm with Fresco operations, then set:

| Option | When to use |
|--------|-------------|
| **Thermal printer** | Warehouse uses label printer |
| **A4 sticker sheet (8 labels/page)** | Office prints on A4 sheets |

### 12. Order-status behavior

- **Do not** enable automatic WooCommerce status changes unless Fresco explicitly confirms desired behavior.
- Default: manual control during cutover.

### 13. Order sync statuses

| Setting | Default | Notes |
|---------|---------|-------|
| Sync trigger status | **processing** / **בטיפול** | ShipOS default |
| Additional statuses | none | Add only if Fresco confirms |

### 14. Automatic shipment creation

Keep **disabled** for initial cutover. Matches `dvsfw_automatic_status` / auto-create = off.

### 15. First shipment — manual only

Create the **first shipment manually** only after:

- `SHIPOS_LIVE_TEST_APPROVED=true`, or
- explicit operator/business approval recorded in run folder

---

## Phase D — Shipment verification (post-config)

### 16. Verify shipment creation paths

After one approved test order exists, confirm a shipment can be created from:

- [ ] WooCommerce → Orders (bulk/list actions)
- [ ] Individual order screen
- [ ] ShipOS app → Orders screen

### 17. Verify ShipOS Shipments screen

Confirm the shipment appears on **ShipOS → Shipments** and status updates propagate.

### 18. Auto-shipment gate

**Do not** enable automatic shipment creation until:

1. One manual shipment completes successfully end-to-end, **and**
2. Fresco business approves enabling auto-create

---

## Phase E — Fresco checkout and shipping zones (cutover-specific)

These steps are **in addition** to the official ShipOS guide:

### E1. Google Maps API key (if map pickup enabled)

Only if pickup map UI is required at checkout — reuse valid production key if available.

### E2. Preserve customer-facing shipping rates (zone ישראל)

| Method | Title | Price |
|--------|-------|-------|
| Home delivery | שליח עד הבית | ₪39 |
| Pickup | לנקודת איסוף הקרובה לביתך, עד 3 ק"ג | ₪27 |

Add ShipOS shipping methods with matching titles/prices. **Do not delete** old Cheetah flat_rate instances until ShipOS rates appear in checkout.

### E3. Elementor checkout verification

Fresco checkout is Elementor at `/תשלום/` — not classic shortcode.

Manual browser checklist:

1. Incognito + shippable product in cart
2. Israeli shipping address
3. Home delivery ₪39 visible
4. Pickup ₪27 visible
5. Pickup point UI works if enabled
6. Mobile viewport check
7. Do not complete payment

If LiteSpeed/Cloudflare cache cannot be purged, mark checkout `PARTIAL_CACHE_NOT_PURGED`.

### E4. Old Cheetah plugin

- **Deactivate** `cheetah-integration-wp` only after E3 passes and `DEACTIVATE_PLUGIN_APPROVED=true`
- **Do not delete** plugin files during initial cutover

---

## Rollback

1. Deactivate `wc-shipos-delivery`
2. Reactivate `cheetah-integration-wp`
3. Re-enable flat_rate instances **1** and **14** in zone ישראל; disable ShipOS methods
4. Purge cache
5. Re-verify `/תשלום/`

---

## Status gates

| Outcome | When |
|---------|------|
| `BLOCKED_MANUAL_SHIPOS_ADMIN_CONFIGURATION_REQUIRED` | Install succeeded but steps 3–15 cannot be completed via REST/CLI |
| `PASS_WITH_LIMITATIONS` | Config + checkout OK; manual shipment not yet approved |
| `PASS` | Config + checkout + manual shipment verified + Cheetah safely deactivated |

---

## Related artifacts

- `runs/2026-06-25__fresco-cheetah-shipos-acbp/DB_PANEL_CHEETAH_EXTRACTION.md`
- `runs/2026-06-25__fresco-cheetah-shipos-acbp/CHECKOUT_BROWSER_TEST.md`
- `runs/2026-06-25__fresco-cheetah-shipos-acbp/SHIPPING_ZONE_MIGRATION_PLAN.md`
- `tools/acbp_wp_site_ops/runbook-wordpress-shipping-migration.md`

# MANUAL_SHIPOS_ADMIN_CONFIGURATION

**Authoritative version:** `runs/2026-06-25__fresco-cheetah-shipos-rest-cutover/MANUAL_SHIPOS_ADMIN_CONFIGURATION.md`

This file incorporates the official ShipOS WooCommerce guide (18 steps) plus Fresco-specific checkout/zone constraints.

Quick reference — official ShipOS steps:

1. Confirm wp-admin administrator access  
2. Plugins → Add New → “ShipOS” → Install → Activate  
3. Connect existing or create ShipOS account  
4. Open ShipOS settings  
5. Add / הוספה + connected shipping company  
6. Select Cheetah / צ׳יטה  
7. Connection name (e.g. “Fresco Cheetah”)  
8. Cheetah customer number  
9. Cheetah token (required)  
10. Fresco business pickup address  
11. Print format: thermal or A4 8-label sheet  
12. Order-status behavior: no auto-change unless Fresco confirms  
13. Order sync statuses: default processing / בטיפול  
14. Automatic shipment creation: **disabled** for cutover  
15. First shipment: manual only after approval  
16. Verify creation from WC Orders, order screen, ShipOS app Orders  
17. Verify ShipOS Shipments screen  
18. Enable auto-shipment only after manual shipment passes + business approval  

Fresco additions: preserve ₪39/₪27 zone rates, Elementor checkout browser test, Cheetah deactivate gate.

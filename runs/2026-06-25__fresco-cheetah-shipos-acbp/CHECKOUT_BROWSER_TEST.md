# CHECKOUT_BROWSER_TEST

**Checkout URL:** https://fresco.cafe/תשלום/  
**Type:** Elementor  
**Automated check (2026-06-25):** HTTP 302 to cart when empty — no fatal detected at HEAD level

## Status

**blocked** — manual browser test required before cutover sign-off; not executed by agent.

## Checklist (operator)

1. [ ] Open site in incognito
2. [ ] Add shippable product to cart
3. [ ] Go to `/תשלום/`
4. [ ] Enter Israeli address
5. [ ] Confirm home delivery **שליח עד הבית** ₪39
6. [ ] Confirm pickup **לנקודת איסוף…** ₪27
7. [ ] If pickup map enabled — open modal, select point, confirm persists in order review
8. [ ] Test mobile viewport
9. [ ] Do **not** complete payment

## Post-cutover (ShipOS)

Repeat checklist with ShipOS methods; compare to pre-cutover behavior.

## Cache

| Condition | Mark |
|-----------|------|
| Cache purged after write | full verify |
| Cloudflare/LiteSpeed purge unavailable | `PARTIAL_CACHE_NOT_PURGED` |

Current run: no production writes — pre-cutover baseline only.

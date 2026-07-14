# CLIENT_SUMMARY — Fresco Shipping Integration

## What we checked

We reviewed your live website's shipping setup and confirmed the current Cheetah delivery plugin is still active. We also checked shipping prices for home delivery (₪39) and pickup points (₪27) in the Israel delivery zone. No changes were made to your live store during this work.

## What changed

**Nothing on the live website.** This was a safe planning and discovery pass only.

## What remains blocked

Moving to ShipOS requires:

1. A verified full-site backup before any change  
2. Your ShipOS license key  
3. A valid Cheetah connection token (the old one may be expired)  
4. A planned checkout test on your Elementor payment page  

## What we need from you

Fill the gitignored file `.env.production` on the operator machine (copy from `.env.production.example`). **Do not send secrets in email or chat.** The technical team uses `MISSING_OPERATOR_INPUTS.md` for an exact checklist of which fields to fill.

- Confirm a recent backup is available (or run one via UpdraftPlus) — then set `MANUAL_BACKUP_CONFIRMED=true` in `.env.production`
- Add ShipOS license, Cheetah customer number, and Cheetah token to `.env.production` only
- Set approval flags to `true` only when you explicitly approve each step

## Risk level

**Medium** until migration is complete — you are on an older Cheetah integration that is no longer the supported path, but it is still working today.

## Business impact on orders

Orders can still be placed with current shipping options. Until ShipOS is live and tested, there is no improvement to fulfillment automation — but also **no disruption** from this planning pass.

## Next business decision

Approve proceeding with backup + credentials so we can install ShipOS, mirror your current shipping prices, test checkout, and only then switch off the old Cheetah plugin.

# SPEC — M1.2 Quality Generation + Customer Site Guard

## Scope

Wire minimum M1.2 customer pipeline capabilities:

- Customer-site identity guard (`ACB_Customer_Site_Guard`)
- Research packet builder (Fresco sources only)
- Hebrew LLM generation + independent review
- Stock image acquisition (Pexels/Unsplash; no AI substitution)
- Authenticated Fresco draft read-back/update
- M1.2 run 2 / draft 10940 only

## Site identity

| Role | URL |
|------|-----|
| Customer | `https://fresco.cafe` |
| Parent control plane | `https://po-m.site` |

Guard blocks `WRONG_SITE_SCAN_BLOCKED` when Parent is used as customer data source.

## Non-goals

Unchanged from intake: no M1.1/M1.3/M1.4 regeneration, no publish, no connector packaging changes.

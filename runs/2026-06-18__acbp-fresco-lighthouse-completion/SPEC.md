# SPEC — ACBP Fresco Lighthouse Completion

## Mission

Restore Parent-controlled article lifecycle for Fresco, enforce publication gates, deliver one gold Hebrew article through the full pipeline, and establish tenant-safe client Alpha surfaces.

## Scope

- Article run DB + lifecycle artifacts
- Publication authorization gate on `ACB_Remote_Connector::call_publish()`
- Emergency-only `customer_publish_via_stdin.php`
- Hebrew editorial stage (deterministic gate)
- Claim ledger, SEO/AEO, image manifest, internal-link validation
- Delivery accounting (4/month, 48/year; product work separate)
- Client roles + `acb-client/v1` REST + Alpha portal page
- Fresco M1.1 gold article via Parent run
- Month 1 run seeding for M1.2–M1.4 briefs

## Non-scope

- Full performance UI / GSC / GA wiring
- Connector deploy to Fresco child (Parent gate is primary)
- Public publish of gold article
- Stale customer row cleanup (ID 5)

## Business constraints

- Four quality-approved articles/month; failed runs do not count
- Product/category copy tracked separately
- Native Hebrew production path; no translation default

## Acceptance criteria

- G0 live baseline verified
- Routine bypass blocked
- Gold article Parent run + WordPress draft + read-back hash
- Tenant authorization foundation implemented
- Required local/disposable tests executed

## Risk tier

High (live Parent deploy + authorized Fresco draft mutation)

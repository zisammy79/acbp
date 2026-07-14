# ACBP M1.2 Yoast SEO + Readability Optimization Gate

**Run:** `2026-06-19__acbp-m12-yoast-optimization`  
**Customer:** Fresco (`6`) — `https://fresco.cafe`  
**Draft:** `10940` (draft only)  
**Branch:** `feature/fresco-lighthouse-completion`

## Goal

Formalize Yoast SEO metadata + readability gates before client-review readiness and delivery evaluation. Apply minimal readability rewrite to draft `10940` only.

## Gates

| Gate | Scope |
|------|--------|
| Y0 | Baseline read-back, operator Yoast values, no mutation |
| Y1 | Yoast SEO metadata artifact |
| Y2 | SEO content checks (focus keyphrase, meta, links) |
| Y3 | Readability metrics (passive ≤10%, long ≤25%) |
| Y4 | Minimal targeted rewrite |
| Y5 | Independent Hebrew + SEO review |
| Y6 | Update draft `10940` only |
| Y7 | Read-back + Yoast verification |
| Y8 | Delivery blocked when Yoast fails; no accounting in slice |
| Y9 | 15 targeted tests |
| Y10 | Evidence under `evidence/` |

## Non-goals

No publish, no full regeneration, no other drafts, no delivery increment.

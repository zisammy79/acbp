# M1.2 Image Upload, Draft Update, and Authenticated Read-Back

## Goal

Reuse the existing M1.2 generation candidate; upload real stock images to `fresco.cafe`; update draft `10940` only; verify authenticated read-back; keep delivery accounting blocked unless all gates pass.

## Scope

- Customer ID 6 (`https://fresco.cafe`)
- Run/revision ID 2, draft post `10940`
- Connector `1.2.0`
- Parent control plane `https://po-m.site` (deploy/exec only)

## Non-scope

Regeneration, publish, delivery increment without full gates, `po-m.site` media targets, OpenAI images, other drafts (`10939`, `10941`, `10942`).

## Acceptance

| Gate | Criterion |
|------|-----------|
| I0 | Read-only baseline recorded |
| I1 | Customer-site + media-target guard PASS |
| I2 | Provider matrix with precise statuses |
| I3 | Non-empty manifest, licence + Hebrew alt |
| I4 | Media uploaded to Fresco REST |
| I5 | Draft `10940` updated, status `draft` |
| I6 | Authenticated read-back hash/word-count verify |
| I7 | Delivery remains `0/4` |
| I8 | 15 targeted tests |
| I9 | Evidence under `evidence/` |

## Success definition

Valid draft update + authenticated read-back even if delivery blocked for Hebrew LLM review.

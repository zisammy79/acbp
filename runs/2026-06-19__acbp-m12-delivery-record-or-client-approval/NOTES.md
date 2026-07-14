# Notes

## Policy resolution (code-backed)

| Rule | Value |
|------|-------|
| Post state policy | `approved_draft` |
| Publication required | no |
| Operator approval required | yes (`approval_state`) |
| Client approval required | not in schema |
| Client-review-ready counts | no |
| Approved draft counts | yes, when gates + operator approval pass |

**Expected decision if live gates unchanged:** `DELIVERY_RECORDED` → `0/4 → 1/4` once via `record_article_delivery`.

## Live execution

SSH to Parent (`po-m.site:22`) intermittently **connection refused**; D0/D1–D4 live harnesses could not complete. Evidence files contain connection errors only.

## No-publish guarantee

No live mutation occurred; draft `10940` state unchanged on Fresco.

# M1.2 Delivery Record or Client Approval

## Goal

Apply evidence-backed delivery accounting decision for run 2 without publishing draft `10940`.

## Decisions

One of: `DELIVERY_RECORDED`, `CLIENT_REVIEW_READY_NOT_COUNTED`, `DELIVERY_BLOCKED_PENDING_CLIENT_APPROVAL`, `DELIVERY_BLOCKED_PENDING_PUBLICATION`, `DELIVERY_BLOCKED_POLICY_UNDEFINED`.

## Policy (from code)

- `delivery_requires_publish_or_approved_state`: `approved_draft`
- `delivery_requires_readback`: true
- Operator `approval_state=approved` required to count
- No separate client-approval gate in schema
- Single count per run via `has_counted_delivery`

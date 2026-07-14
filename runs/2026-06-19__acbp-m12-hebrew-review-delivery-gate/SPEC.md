# M1.2 Hebrew LLM Review, Artifact Merge, Delivery Gate

## Goal

Execute independent Hebrew LLM review on read-back content; merge image/read-back/review artifacts into run 2; fix stale `acb_image_gate_failed`; re-evaluate delivery without publishing.

## Acceptance

| Gate | Criterion |
|------|-----------|
| H0 | Read-only baseline |
| H1 | Stage-scoped reviewer resolution with fallback |
| H2 | Independent Hebrew LLM review on read-back |
| H3 | Artifact merge; image gate no longer stale |
| H4 | Third-image policy decision recorded |
| H5 | Honest delivery re-evaluation |
| H6 | 15 targeted tests |
| H7 | Evidence under `evidence/` |

# NOTES

## R0 baseline (local + live)

| Item | Value |
|------|-------|
| Branch | `feature/fresco-lighthouse-completion` |
| Commit (pre-commit) | `5774db0` |
| Live Parent settings | `content_language=Hebrew`, `min_word_count=800`, `max_word_count=1500`, `image_provider=openai` |
| Connector live | v1.2.0 (Parent `call_status(6)`) |
| June delivery before | 4/4 |
| Runs/posts | 1/10939, 2/10940, 3/10941, 4/10942 — drafts except 10939 publish |

## Implementation

- New: `class-acb-article-pipeline-config.php`, `class-acb-connector-readback.php`
- Patched: `class-acb-article-pipeline.php`, `class-acb-delivery-accounting.php`, `class-acb-publication-gate.php`, `autonomous-content-bot.php`
- Live Parent files deployed via SCP (customer module + bootstrap require)

## M1.2 verification (Outcome A)

- `process_run(2)` → **blocked** `acb_word_count_failed` (304 &lt; 800)
- Effective config snapshot stored (`min_word_count=800`)
- Delivery `can_record` → `acb_word_count_gate_failed`
- `reconcile_month(6, 2026-06)` corrected 4 prior counted deliveries → **0/4** remaining

## Residual

- Image gate blocks when pipeline reaches image stage (unit-tested); M1.2 stopped at word count first.
- Connector read-back auth required for draft posts (`acb_readback_auth_required`) — blocks delivery until authenticated read-back path exists.
- Orchestrator / stock image wiring for customer pipeline not in this slice.

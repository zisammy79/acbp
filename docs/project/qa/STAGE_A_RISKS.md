# Stage A Risks / Notes

## Tooling / Process
- The agent hit “malformed function call” during file creation. Mitigation: write files via shell/heredocs (done) and avoid Todo/Tool wrappers.

## Anchor drift vs older assumptions
- handle_get_run_status is around ~L2322 (not ~2230). Update any docs accordingly.
- test_connection() is around ~L427. Update any plan references accordingly.

## Functional risks to watch during implementation
- Quick Generate already sanitizes errors; ensure new message_admin stays admin-only (strip for non-admins at endpoint).
- Linking agent expects ACB_Content_State with certain fields; Fix Orphans should set at least:
  - published_post_id
  - generated_article_html
  and tolerate missing optional fields.
- Logging hygiene: earlier grep excluded agents; ensure final grep covers *all* includes/, including includes/agents/.

No blockers identified; proceed to Stage B (plan packaging) and Stage C (implementation) with manual approval gates.

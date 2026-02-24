# Stage A Endpoint Map (Observed + Planned)

## Observed (exists today)
| UI / Feature | Action | Handler | File (anchor) | Notes |
|---|---|---|---|---|
| Quick Generate | wp_ajax_acb_quick_generate | ajax_quick_generate | includes/admin/class-acb-content-cockpit.php (~L902–926 catch) | Currently sanitizes errors; needs admin-only detail + provider test |
| Run status poll | wp_ajax_acb_get_run_status | handle_get_run_status | autonomous-content-bot.php (~L2322) | Returns idle when transient missing |

## Planned (to be added in stabilization phases)
| UI / Feature | Action | Handler | Where to implement | Notes |
|---|---|---|---|---|
| Test Provider + Model | wp_ajax_acb_test_provider | ajax_test_provider | class-acb-content-cockpit.php + admin.js | Calls ACB_LLM_Client::test_connection(); admin-only |
| Reindex link graph | wp_ajax_acb_reindex_links | ajax_reindex_links | class-acb-content-cockpit.php + admin.js | Computes _acb_inbound_links/_acb_outbound_links |
| Fix Orphans (Top 5) | wp_ajax_acb_fix_orphans | ajax_fix_orphans | class-acb-content-cockpit.php + admin.js | Runs internal linking agent, then reindexes |
| Test GA connection | (use existing performance refresh endpoint) | (existing handler) | aeo-admin.php + admin.js | Button should surface GA API error if misconfigured |

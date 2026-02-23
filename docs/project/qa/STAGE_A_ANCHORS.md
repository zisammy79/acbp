# Stage A Anchors — ACB v2.1.0 Stabilization
Branch: release/v2.1.0-qa-ready
Date: 2026-02-22 (anchors captured from discovery output)

## P0-A — Quick Generate + Run Status
- Quick Generate catch block (ajax_quick_generate / ajax_quick_generate handler)
  - File: includes/admin/class-acb-content-cockpit.php
  - Anchor: ~L902–L926 (catch block inside ajax_quick_generate)
  - Notes: uses acb_log() and sanitized messages; plan adds message_admin (admin-only) + provider test action.
- Run status endpoint
  - File: autonomous-content-bot.php
  - Anchor: handle_get_run_status around ~L2322 (acb_get_run_status AJAX)
  - Notes: returns idle if transient missing.

## P0-E — Schema Coverage 0% bug (phantom meta reads)
- Phantom read: _acb_schema_type
  - File: includes/admin/class-acb-content-cockpit.php
  - Anchor: ~L713
- Phantom read: _acb_faq_schema
  - File: includes/aeo/class-aeo-admin.php
  - Anchor: ~L1390
- Legacy/buggy refresh meta key
  - File: includes/aeo/class-aeo-admin.php
  - Anchor: ~L773 reads _acb_last_refresh_date (never written)
- Correct refresh meta key (LIVE)
  - File: includes/aeo/class-content-refresh-manager.php
  - Anchor: META_LAST_REFRESH constant (writes _acb_last_refresh)
  - Also referenced in includes/admin/class-acb-content-cockpit.php ~L722

## P0-D — Orchestrator run status enrichment
- update_run_status signature
  - File: includes/class-orchestrator.php
  - Anchor: ~L578 (currently update_run_status(string $message, string $status='running'))
- Example callers inside run_generation_cycle()
  - File: includes/class-orchestrator.php
  - Anchors: e.g. ~L88, ~L187, ~L215, ~L233, ~L262, ~L309, ~L329, ~L440

## P0-F — Quality Gate enablement split (confirmed)
- Master switch enable_value_gate read from acb_settings
  - File: includes/class-orchestrator.php
  - Anchor: run_value_gate() ~L307
- Detailed config stored under acb_aeo_settings['value_gate']
  - File: includes/aeo/class-aeo-admin.php
  - Anchor: (value gate settings management) — see class methods in this file

## P0-I — Logging hygiene (stray error_log)
- File: includes/agents/class-social-promotion-agent.php
  - Anchor: ~L580 error_log("ACB: Provider ... not configured ...")
- File: includes/aeo/class-aeo-schema.php
  - Anchors: ~L280 error_log('ACB AEO: JSON-LD encoding failed')
            ~L301 error_log(sprintf('ACB AEO: %s schema missing required field: %s', ...))

## Internal Linking Agent — exists and reusable
- File: includes/agents/class-internal-linking-agent.php
  - Class: ACB_Internal_Linking_Agent
  - Constructor: inherited from ACB_Base_Agent (__construct(ACB_LLM_Client $llm_client, array $options))
  - execute signature: execute(ACB_Content_State $state): ACB_Content_State
- Base agent: includes/class-base-agent.php
- State object: includes/class-content-state.php (fields used by linking agent)

## LLM Client test hook — exists
- File: includes/class-llm-client.php
- Anchor: test_connection() ~L427
- Return shape: array{ success: bool, message: string }

# CODEX_T001 Phase 1 Probe Result

- Task: `T001`
- Phase: `1`
- Run: `2026-06-19__acbp-runtime-quality-wiring`
- Mode: read-only probe
- Status: `PASS`

## 1. Source code findings

### `includes/customers/class-acb-article-pipeline-config.php`
- `resolve()` reads live Parent `acb_settings` and sets `min_word_count` from `acb_settings['min_word_count'] ?? 800` at line 28.
- `has_open_stock_provider()` at line 97 returns true if either `pexels_api_key` or `unsplash_api_key` is non-empty.
- `evaluate_word_count()` at lines 118-149 enforces the minimum word count and adds a second blocker when headings exist without sufficient depth.
- `evaluate_image_manifest()` at lines 155-247:
  - passes immediately when images are not required;
  - returns blocker `IMAGE_PIPELINE_NOT_WIRED` or `IMAGE_PROVIDER_NOT_WIRED` when manifest is empty but required;
  - rejects AI providers (`openai`, `dalle`, `stability`, `gemini`) at lines 204-207 when `effective_values['allow_ai_images']` is empty.
- Important gap: `resolve()` does not populate `allow_ai_images` into `effective_values`, so later checks treat it as false/empty unless another caller injects it.

### `includes/customers/class-acb-customer-stock-images.php`
- `diagnose_providers()` at lines 17-69 marks:
  - `openai` as `POLICY_CONFLICT` when parent provider is AI;
  - `pexels`/`unsplash` as `READY` only when their key is present;
  - `openverse`/`wikimedia` as `NOT_IMPLEMENTED`.
- `acquire_manifest()` at lines 77-159 is the stock-image entry point for customer flows.
- `image_provider` values treated as AI-only are `openai`, `dalle`, `stability`, `gemini` at line 88.
- When both `pexels_api_key` and `unsplash_api_key` are empty:
  - returns `WP_Error('IMAGE_PROVIDER_POLICY_CONFLICT')` at lines 100-101 if parent provider is AI and AI images are not allowed;
  - otherwise returns `WP_Error('IMAGE_PROVIDER_CREDENTIALS_MISSING')` at line 103.
- `fetch_stock_photo()` returns `WP_Error('IMAGE_PROVIDER_NOT_WIRED')` at line 228 if neither stock provider is available.

### `includes/agents/class-image-generation-agent.php`
- `generate_image_ai()` at lines 196-229 routes `image_provider=openai` to `$this->llm_client->generate_image(...)` and marks the result source as `openai`.
- This class does have a stock-photo fallback path, but it is agent-local:
  - `generate_image_with_fallback()` at lines 163-187 tries AI then stock, or stock then AI if `prefer_stock_photos` is set.
- This class is not the customer M1.2 stock-image wiring used by the customer-specific pipelines.

### `includes/aeo/class-pipeline-config.php`
- References `min_word_count` and `image_provider` in the admin pipeline configuration UI.
- No reference to `allow_ai_images`.
- No customer-runtime routing for stock-image policy found here.

### `includes/customers/class-acb-customer-m12-pipeline.php`
- Calls `ACB_Customer_Stock_Images::acquire_manifest()` at line 159.
- This is a direct customer M1.2 pipeline path, not orchestrator routing.
- It passes the resulting manifest into `ACB_Article_Pipeline::process_run()` at line 204.

### `includes/customers/class-acb-customer-m12-image-readback-pipeline.php`
- Calls `ACB_Customer_Stock_Images::diagnose_providers()` at line 89.
- Calls `ACB_Customer_Stock_Images::acquire_manifest()` at line 120.
- Evaluates the manifest with `ACB_Article_Pipeline_Config::evaluate_image_manifest()` at line 155.
- This is additional customer M1.2 stock-image wiring outside the main orchestrator.

### `includes/customers/class-acb-customer-m11-completion-pipeline.php`
- Calls `ACB_Customer_Stock_Images::acquire_manifest()` at line 165.
- Calls `ACB_Article_Pipeline_Config::evaluate_image_manifest()` at line 170.
- Injects images into HTML via `ACB_Customer_Stock_Images::inject_images_into_html()` at line 175.

### `includes/class-orchestrator.php`
- The generic orchestrator initializes `ACB_Image_Generation_Agent` at line 68 and runs it at line 178.
- No direct call to `ACB_Customer_Stock_Images`.
- No customer-path routing method that switches between AI and stock providers was found in this class.
- For customer runs, the orchestrator publishes generated HTML via `publish_to_customer()`; it does not own the stock-image acquisition path used by the customer M1.2 slices.

## 2. Credential/policy probe result

- `pexels_api_key` present on live Parent: `YES` (`len=56`, from live WP probe)
- `unsplash_api_key` present on live Parent: `YES` (`len=43`, from live WP probe)
- `allow_ai_images` value on live Parent: `NOT_SET` (live WP probe)
- `image_provider` value on live Parent: `openai` (live WP probe)
- `min_word_count` value on live Parent: `800` (live WP probe)
- `require_featured_image` on live Parent: `false` (live WP probe)
- `require_in_body_images` on live Parent: `false` (live WP probe)

Interpretation:
- Live credentials are present for both stock providers.
- The previously known blocker is not missing stock credentials.
- `allow_ai_images` is not set live, and the customer runtime code also does not propagate it into `effective_values`.

## 3. Orchestrator/customer path wiring status

- Does any customer pipeline class call `ACB_Customer_Stock_Images`? `YES`
- Does the orchestrator route to stock images for the customer path? `NO`
- Entry point for image acquisition in the customer flow:
  - Class: `ACB_Customer_M12_Pipeline`
  - Method: `execute()`
  - Call: `ACB_Customer_Stock_Images::acquire_manifest()`

Additional direct callers:
- `ACB_Customer_M12_Image_Readback_Pipeline::execute()`
- `ACB_Customer_M11_Completion_Pipeline::execute()`

## 4. Content depth confirmation

- Is the 304-word count confirmed in prior evidence? `YES`
- Evidence: `runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json`
- Is there a content-depth fix already coded in this branch? `YES`, but not in the failed 304-word live artifact.
- Evidence for fix-coded state:
  - `runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json` shows candidate `word_count: 1057` and body gate pass.
  - `runs/2026-06-19__acbp-m12-quality-generation/evidence/m12_generation_dry_run.json` shows an older too-short generation at `221` words.
- Which file/method enforces `min_word_count=800`?
  - `includes/customers/class-acb-article-pipeline-config.php` `resolve()` and `evaluate_word_count()`
  - `includes/customers/class-acb-customer-article-body-gate.php` `evaluate()`

Interpretation:
- The 304-word failure is confirmed in prior verification evidence.
- A longer candidate exists in later evidence, so a content-depth fix exists in branch artifacts/workflow, but the failed live verification snapshot still reflects the short draft path.

## 5. Commands run

1. `pwd && rg --files -g 'AGENTS.md' -g 'AI_CONSTITUTION.md' -g 'CODEX_T001_PHASE1_PROBE_PROMPT.md' -g 'PLAN*' -g '*CHECKSUM*' runs/2026-06-19__acbp-runtime-quality-wiring .`
   - Confirmed repo root, located prompt, constitution, and run plan files.
2. `sed -n '1,240p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T001_PHASE1_PROBE_PROMPT.md`
   - Read full Phase 1 probe contract.
3. `sed -n '1,240p' AI_CONSTITUTION.md`
   - Read governing repo rules.
4. `sed -n '1,260p' runs/2026-06-19__acbp-runtime-quality-wiring/PLAN.md`
   - Read run plan context.
5. `ls -la runs/2026-06-19__acbp-m12-image-readback/evidence ...`
   - Listed prior evidence directories.
6. `sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json ...`
   - Confirmed prior provider matrix and image manifest evidence.
7. `nl -ba includes/customers/class-acb-article-pipeline-config.php | sed -n '1,280p'`
   - Inspected config resolver and gates.
8. `nl -ba includes/customers/class-acb-customer-stock-images.php | sed -n '1,320p'`
   - Inspected stock-image acquisition logic.
9. `nl -ba includes/agents/class-image-generation-agent.php | sed -n '1,320p'`
   - Inspected generic image agent fallback behavior.
10. `nl -ba includes/aeo/class-pipeline-config.php | sed -n '1,260p'`
    - Inspected AEO pipeline config references.
11. `rg -n "ACB_Customer_Stock_Images|allow_ai_images|image_provider|min_word_count|M12|m12" includes/customers includes/class-orchestrator.php includes | sed -n '1,260p'`
    - Located customer callers, gates, and orchestrator references.
12. `nl -ba includes/class-orchestrator.php | sed -n '1,320p'`
    - Confirmed no direct customer stock-image routing in orchestrator.
13. `which wp || true && rg -n "po-m\\.site|acb_settings|wp-cli|wordpress root|--path=|parent_control_plane_url" ...`
    - Confirmed local `wp` binary and gathered prior path hints.
14. `nl -ba includes/customers/class-acb-customer-m12-pipeline.php ...`
    - Confirmed direct stock-image entry point in M1.2 pipeline.
15. `sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json ...`
    - Confirmed 304-word failure and 221-word dry-run evidence.
16. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'echo CONNECTED'`
    - Result: `CONNECTED`
17. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval ...'`
    - Result final JSON:
      `{"image_provider":"openai","allow_ai_images":"NOT_SET","pexels_api_key":"SET (len=56)","unsplash_api_key":"SET (len=43)","min_word_count":800,"require_featured_image":false,"require_in_body_images":false}`
    - Note: command output included plugin bootstrap logs before the final JSON.
18. `rg -n "allow_ai_images" includes autonomous-content-bot.php`
    - Found only two runtime references; no resolver population.
19. `nl -ba includes/customers/class-acb-customer-article-body-gate.php | sed -n '1,200p'`
    - Confirmed separate 800-word body gate.
20. `git status --short ... && find runs/2026-06-19__acbp-runtime-quality-wiring/evidence ...`
    - Checked workspace state and current evidence file list.

## 6. No-mutation proof

- No PHP source files were modified.
- No WordPress options were updated.
- No database write commands were run.
- No external API calls to Pexels, Unsplash, OpenAI, Anthropic, or Google were made.
- Only read-only commands were used:
  - local file reads/searches
  - `ssh ... echo CONNECTED`
  - `ssh ... wp eval` with read-only `get_option(...)`
- The only file written in this probe is this required evidence artifact:
  - `runs/2026-06-19__acbp-runtime-quality-wiring/evidence/CODEX_T001_PHASE1_PROBE_RESULT.md`

## 7. Recommendation for Phase 2

Recommended next operator action: `do_not_proceed`

Reason:
- Live Pexels and Unsplash credentials are already configured.
- Live `image_provider` is still `openai`, but the customer M1.2 path already bypasses that by calling `ACB_Customer_Stock_Images` directly.
- The shortfall confirmed in prior failed live evidence is content depth (`304 < 800`), not missing stock credentials.
- `allow_ai_images` is unset, but that matters only for AI manifest entries; the stock-image pipeline itself is available and was previously evidenced as ready.

Secondary operator choices are not the primary next step:
- `configure_credentials`: not needed based on live probe.
- `set_allow_ai_images`: not required for the stock-image path and not the root blocker in the confirmed failed live verification.
- `declare_images_not_required`: not supported by the main diagnosis; the content-depth gate already blocks before images matter in the failed verification artifact.

## 8. SF_RESULT_JSON

```json
{
  "sf_result": {
    "task_id": "T001",
    "phase": 1,
    "run_id": "2026-06-19__acbp-runtime-quality-wiring",
    "status": "PASS",
    "mutation_occurred": false,
    "credential_probe": {
      "pexels_api_key_present": true,
      "unsplash_api_key_present": true,
      "allow_ai_images": "NOT_SET",
      "image_provider": "openai",
      "credential_source": "live_wp"
    },
    "orchestrator_wiring": {
      "customer_pipeline_calls_stock_images": true,
      "orchestrator_routes_stock": false,
      "entry_point_class": "ACB_Customer_M12_Pipeline",
      "entry_point_method": "execute"
    },
    "content_depth": {
      "word_count_304_confirmed": true,
      "content_fix_coded_in_branch": true,
      "min_word_count_enforced_by": "includes/customers/class-acb-article-pipeline-config.php::evaluate_word_count and includes/customers/class-acb-customer-article-body-gate.php::evaluate"
    },
    "allow_ai_images_gate": {
      "enforced_in": [
        "includes/customers/class-acb-article-pipeline-config.php:204",
        "includes/customers/class-acb-customer-stock-images.php:90"
      ],
      "current_value": "NOT_SET"
    },
    "blockers": [],
    "phase2_recommendation": "do_not_proceed",
    "files_inspected": [
      "includes/customers/class-acb-article-pipeline-config.php",
      "includes/customers/class-acb-customer-stock-images.php",
      "includes/agents/class-image-generation-agent.php",
      "includes/aeo/class-pipeline-config.php",
      "includes/customers/class-acb-customer-m12-pipeline.php",
      "includes/customers/class-acb-customer-m12-image-readback-pipeline.php",
      "includes/customers/class-acb-customer-m11-completion-pipeline.php",
      "includes/customers/class-acb-customer-article-body-gate.php",
      "includes/class-orchestrator.php",
      "runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json",
      "runs/2026-06-19__acbp-m12-image-readback/evidence/provider_matrix.json",
      "runs/2026-06-19__acbp-m12-image-readback/evidence/image_manifest.json",
      "runs/2026-06-19__acbp-m12-quality-generation/evidence/m12_generation_dry_run.json",
      "runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json"
    ],
    "commands_run": [
      "pwd && rg --files -g 'AGENTS.md' -g 'AI_CONSTITUTION.md' -g 'CODEX_T001_PHASE1_PROBE_PROMPT.md' -g 'PLAN*' -g '*CHECKSUM*' runs/2026-06-19__acbp-runtime-quality-wiring .",
      "sed -n '1,240p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T001_PHASE1_PROBE_PROMPT.md",
      "sed -n '1,240p' AI_CONSTITUTION.md",
      "sed -n '1,260p' runs/2026-06-19__acbp-runtime-quality-wiring/PLAN.md",
      "ls -la runs/2026-06-19__acbp-m12-image-readback/evidence && ls -la runs/2026-06-19__acbp-m12-quality-generation/evidence && ls -la runs/2026-06-19__acbp-runtime-quality-wiring/evidence",
      "sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json",
      "sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/evidence/provider_matrix.json",
      "sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/evidence/image_manifest.json",
      "nl -ba includes/customers/class-acb-article-pipeline-config.php | sed -n '1,280p'",
      "nl -ba includes/customers/class-acb-customer-stock-images.php | sed -n '1,320p'",
      "nl -ba includes/agents/class-image-generation-agent.php | sed -n '1,320p'",
      "nl -ba includes/aeo/class-pipeline-config.php | sed -n '1,260p'",
      "rg -n \"ACB_Customer_Stock_Images|allow_ai_images|image_provider|min_word_count|M12|m12\" includes/customers includes/class-orchestrator.php includes | sed -n '1,260p'",
      "nl -ba includes/class-orchestrator.php | sed -n '1,320p'",
      "which wp || true && rg -n \"po-m\\\\.site|acb_settings|wp-cli|wordpress root|--path=|parent_control_plane_url\" ...",
      "nl -ba includes/customers/class-acb-customer-m12-pipeline.php | sed -n '1,260p'",
      "nl -ba includes/customers/class-acb-customer-m12-image-readback-pipeline.php | sed -n '1,240p'",
      "nl -ba includes/customers/class-acb-customer-m11-completion-pipeline.php | sed -n '140,210p'",
      "sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json",
      "sed -n '1,220p' runs/2026-06-19__acbp-m12-quality-generation/evidence/m12_generation_dry_run.json",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'echo CONNECTED'",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval ...'",
      "rg -n \"allow_ai_images\" includes autonomous-content-bot.php",
      "nl -ba includes/customers/class-acb-customer-article-body-gate.php | sed -n '1,200p'",
      "git status --short /home/media/Downloads/acbp2-v14-cli && find /home/media/Downloads/acbp2-v14-cli/runs/2026-06-19__acbp-runtime-quality-wiring/evidence -maxdepth 1 -type f -printf '%f\\n' | sort"
    ]
  }
}
```

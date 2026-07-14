# Codex Phase 1 Probe — T001 Read-Only Credential/Config/Orchestrator Inspection

**Task:** T001 Phase 1 — Read-only probe only  
**Run:** `2026-06-19__acbp-runtime-quality-wiring`  
**Project path:** `/home/media/Downloads/acbp2-v14-cli`  
**Dispatched by:** Claude Manager  
**Permission level:** READ-ONLY — no code changes, no settings changes, no data mutation

---

## Role

You are Codex in read-only probe mode. Your only job is to inspect files and live WP settings and return a structured evidence report. You must not modify any code, settings, or data.

## Mission

Identify whether the M1.2 image pipeline blocker is:
1. Missing Pexels/Unsplash credentials in the live Parent WordPress install
2. `allow_ai_images` being false/true and where that is enforced
3. Orchestrator/customer path wiring not existing for stock images
4. Content depth (word count) issue

Return a complete `SF_RESULT_JSON` block so Claude Manager can ask the operator for the Phase 2 decision.

## Known state (do not re-derive — trust these)

From prior run evidence:
- Branch: `feature/fresco-lighthouse-completion` @ `5774db0`
- Live Parent WordPress site: `po-m.site` (plugin deployed)
- Customer ID: 6 — `fresco.cafe`
- Draft post ID: 10940
- Live `image_provider` setting (from last verification): `openai`
- M1.2 word count (last live check): 304 words (minimum is 800)
- `ACB_Customer_Stock_Images` class introduced in `acbp2-v14-cli` (deployed to Parent)
- Last evidence file for image readback: `runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json`

---

## Files to inspect (local source)

Inspect these files in `/home/media/Downloads/acbp2-v14-cli/`:

1. `includes/customers/class-acb-article-pipeline-config.php`
   - Find `has_open_stock_provider()` — what does it check?
   - Find `allow_ai_images` gate — exact condition and line
   - Find image manifest gate — what blocks/passes

2. `includes/customers/class-acb-customer-stock-images.php`
   - What `image_provider` values trigger stock fallback?
   - What happens when `pexels_api_key` and `unsplash_api_key` are both empty?
   - What WP_Error codes are returned?

3. `includes/agents/class-image-generation-agent.php`
   - What does `image_provider=openai` trigger?
   - Is there a stock-image fallback path in this class?

4. `includes/aeo/class-pipeline-config.php`
   - Does it reference `allow_ai_images` or image provider?

5. Any customer M1.2 pipeline class (search for `m12` or `M12` in `includes/customers/`)
   - Does it call `ACB_Customer_Stock_Images`?
   - Is there an orchestrator method that wires in stock images for customer runs?

6. `includes/class-orchestrator.php`
   - Does the orchestrator call a stock image agent/pipeline for the customer path?
   - Is there a method for routing between AI vs. stock image providers?

---

## Live WP settings to check (via wp-cli on po-m.site)

Run these WP CLI commands. Do NOT print secret values — only print whether keys are present/absent and their length.

```bash
# Get all acb_settings (redact key values)
wp option get acb_settings --format=json --path=/path/to/wordpress 2>&1

# Check specifically for image-related keys existence (do not print values)
wp eval 'echo json_encode(array(
  "image_provider"      => get_option("acb_settings")["image_provider"] ?? "NOT_SET",
  "allow_ai_images"     => isset(get_option("acb_settings")["allow_ai_images"]) ? (bool)get_option("acb_settings")["allow_ai_images"] : "NOT_SET",
  "pexels_api_key"      => !empty(get_option("acb_settings")["pexels_api_key"]) ? "SET (len=".strlen(get_option("acb_settings")["pexels_api_key"]).")" : "EMPTY",
  "unsplash_api_key"    => !empty(get_option("acb_settings")["unsplash_api_key"]) ? "SET (len=".strlen(get_option("acb_settings")["unsplash_api_key"]).")" : "EMPTY",
  "min_word_count"      => get_option("acb_settings")["min_word_count"] ?? "NOT_SET",
  "images_required"     => get_option("acb_settings")["require_featured_image"] ?? false,
  "require_in_body_images" => get_option("acb_settings")["require_in_body_images"] ?? false
));' --path=/path/to/wordpress
```

If you have SSH access to `po-m.site`, adapt the `--path` accordingly to the actual WordPress root. If wp-cli is not available via SSH in this session, note that as a blocker and inspect what is available locally (e.g. `config/projects.json`, any `.env` file in acbp2-v14-cli, or the last live evidence JSON).

---

## Evidence already available (inspect before running live)

Check these artifacts for clues that avoid live WP calls:

```
runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json
runs/2026-06-19__acbp-m12-image-readback/evidence/provider_matrix.json
runs/2026-06-19__acbp-m12-image-readback/evidence/image_manifest.json
runs/2026-06-19__acbp-m12-quality-generation/evidence/ (list contents)
runs/2026-06-19__acbp-runtime-quality-wiring/evidence/ (list contents)
```

---

## Scope boundary (hard stops)

**STOP immediately and return BLOCKED if you are about to:**
- Modify any PHP file
- Modify any WordPress option or database row
- Make any API call (Pexels, Unsplash, OpenAI, Anthropic, Google)
- Regenerate or update any draft post
- Push or deploy any file
- Run `wp post update`, `wp option update`, or any write WP CLI command

The only permitted WP CLI commands are `wp option get`, `wp eval` (read-only expressions), `wp eval-file` with read-only scripts previously approved.

---

## Required output

Return ALL of the following. Missing items will block Phase 2 approval.

### 1. Source code findings

For each inspected file, report:
- File path (relative to `/home/media/Downloads/acbp2-v14-cli/`)
- Key lines / method names found
- What happens when `pexels_api_key` and `unsplash_api_key` are empty
- What `allow_ai_images` controls exactly

### 2. Credential/policy probe result

- `pexels_api_key` present on live Parent: YES / NO / UNKNOWN (with reason)
- `unsplash_api_key` present on live Parent: YES / NO / UNKNOWN (with reason)
- `allow_ai_images` value on live Parent: true / false / NOT_SET / UNKNOWN
- `image_provider` value on live Parent: (value or UNKNOWN)

### 3. Orchestrator/customer path wiring status

- Does any customer pipeline class (M1.2 or higher) call `ACB_Customer_Stock_Images`? YES/NO
- Does the orchestrator route to stock images for the customer path? YES/NO
- Which class/method is the entry point for image acquisition in the customer flow?

### 4. Content depth confirmation

- Is the 304-word count confirmed in prior evidence? YES/NO
- Is there a content-depth fix already coded in this branch? YES/NO
- Which file/method enforces `min_word_count=800`?

### 5. Commands run

List every command executed with its output (truncated if long).

### 6. No-mutation proof

Confirm no file was written, no WP option was updated, no API call was made.

### 7. Recommendation for Phase 2

State clearly which of these is the next required operator action:
1. Configure Pexels/Unsplash credentials on live Parent
2. Set `allow_ai_images=true` in Parent settings
3. Declare images not required (skip image gate)
4. Do not proceed

### 8. SF_RESULT_JSON

Return a machine-readable result block:

```json
{
  "sf_result": {
    "task_id": "T001",
    "phase": 1,
    "run_id": "2026-06-19__acbp-runtime-quality-wiring",
    "status": "PASS | BLOCKED | PARTIAL",
    "mutation_occurred": false,
    "credential_probe": {
      "pexels_api_key_present": true,
      "unsplash_api_key_present": false,
      "allow_ai_images": false,
      "image_provider": "openai",
      "credential_source": "live_wp | local_evidence | unknown"
    },
    "orchestrator_wiring": {
      "customer_pipeline_calls_stock_images": false,
      "orchestrator_routes_stock": false,
      "entry_point_class": null,
      "entry_point_method": null
    },
    "content_depth": {
      "word_count_304_confirmed": true,
      "content_fix_coded_in_branch": false,
      "min_word_count_enforced_by": "class-acb-article-pipeline-config.php"
    },
    "allow_ai_images_gate": {
      "enforced_in": ["class-acb-article-pipeline-config.php:204", "class-acb-customer-stock-images.php:90"],
      "current_value": false
    },
    "blockers": [],
    "phase2_recommendation": "configure_credentials | set_allow_ai_images | declare_images_not_required | do_not_proceed",
    "files_inspected": [],
    "commands_run": []
  }
}
```

Fill in actual observed values. Return this block verbatim at the end of your output.

---

## Return to Claude Manager

When done, write your output to:
```
runs/2026-06-19__acbp-runtime-quality-wiring/evidence/CODEX_T001_PHASE1_PROBE_RESULT.md
```

Then report to Claude Manager that Phase 1 is complete and await the operator decision.

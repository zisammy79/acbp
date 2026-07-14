# T002 Phase 1 — Content-Depth Live Verification Result

Task: `T002`  
Phase: `1`  
Run: `2026-06-19__acbp-runtime-quality-wiring`  
Permission mode: `read_only`

## Decision

`BLOCKED`

Reason: the required live draft check on `po-m.site` returned `{"error":"post_not_found"}` for `get_post(10940)`, so the current live draft state required by the decision matrix could not be established on the approved host. Local task metadata also conflicts with the prompt: the prompt requires confirmation on `po-m.site`, while the task record describes draft `10940` as living on `fresco.cafe`.

## Live draft state

- Required host checked: `po-m.site`
- Command result for draft `10940`: `post_not_found`
- Current word count from required wp-cli check: unavailable
- Post status: unavailable
- Post modified timestamp: unavailable
- Image-readback update to `1057` words: not confirmed live on the approved host

## Deployed code state

- `evaluate_word_count()` present in deployed plugin: `YES`
- `ACB_Customer_Article_Body_Gate` deployed: `YES`
- Required customer pipeline files present on live WP: `YES`

Evidence:
- `grep` on deployed `class-acb-article-pipeline-config.php` showed `public static function evaluate_word_count(...)` and `min_word_count` handling.
- Deployed customer includes directory lists:
  - `class-acb-customer-article-body-gate.php`
  - `class-acb-customer-m12-pipeline.php`
  - `class-acb-customer-m12-image-readback-pipeline.php`
  - `class-acb-customer-stock-images.php`
  - other related customer pipeline files

## Run record state

- Prompt-supplied sample query was schema-stale: it referenced non-existent column `run_id`
- Corrected live read-only query by actual branch schema returned:
  - `id=2`
  - `customer_id=6`
  - `roadmap_slot=M1.2`
  - `article_number=2`
  - `pipeline_status=images`
  - `workflow_status=blocked`
  - `connector_post_id=10940`
  - `updated_at=2026-06-18 15:51:51`
- Current live DB word count in run table: unavailable from queried columns

## Local evidence reconciliation

- Earlier runtime-quality snapshot: `304` words in `runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json`
- Later image-readback evidence claims `1057` words for draft `10940` in `runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json`
- QA report for image-readback also states draft `10940` on `fresco.cafe` was updated and read back at `1057` words
- Because the required live `po-m.site` post lookup returned `post_not_found`, the ambiguity is not resolved within the approved Phase 1 scope

## Regeneration decision

- Decision: `BLOCKED`
- Exact reason: required live state could not be checked successfully on the prompt’s required host because post `10940` does not exist there
- Regeneration command: not applicable while blocked

## Commands run

1. `sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002_CONTENT_DEPTH_VERIFY_PROMPT.md`
2. `rg -n "M1\\.2|10940|content-depth|T002" runs/2026-06-19__acbp-runtime-quality-wiring -g '*.md'`
3. `sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json`
4. `sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json`
5. `sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/QA_REPORT.md`
6. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval '\''$post = get_post(10940); if (!$post) { echo json_encode(["error" => "post_not_found"]); exit; } $content = $post->post_content; $word_count = str_word_count(wp_strip_all_tags($content)); echo json_encode(["post_id" => 10940, "post_status" => $post->post_status, "word_count" => $word_count, "modified" => $post->post_modified, "title_len" => strlen($post->post_title), "content_len" => strlen($content)]);'\'''`
7. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'grep -n "evaluate_word_count\|ACB_Customer_Article_Body_Gate\|min_word_count" /var/www/html/wp-content/plugins/autonomous-content-bot/includes/customers/class-acb-article-pipeline-config.php 2>/dev/null | head -20'`
8. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'ls /var/www/html/wp-content/plugins/autonomous-content-bot/includes/customers/ 2>/dev/null | sort'`
9. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval '\''global $wpdb; $row = $wpdb->get_row($wpdb->prepare("SELECT run_id, status, word_count, article_status, post_id FROM {$wpdb->prefix}acb_article_runs WHERE customer_id=%d AND run_number=%d", 6, 2), ARRAY_A); echo json_encode($row ?: ["error" => "run_record_not_found"]);'\'''`
10. `rg -n "CREATE TABLE .*acb_article_runs|acb_article_runs|run_number|article_status|word_count" -S includes scripts | head -200`
11. `rg -n "10940|draft_post_id|post_id" runs/2026-06-19__acbp-m12-image-readback runs/2026-06-19__acbp-runtime-quality-wiring -g '*.json' -g '*.md' | head -200`
12. `sed -n '1,240p' includes/customers/class-acb-article-run-db.php`
13. `sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002_m12_content_depth_live_verification.json`
14. `sed -n '1,120p' runs/2026-06-19__acbp-runtime-quality-wiring/GATES/g_m12_content_depth_live_verification.json`
15. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval '\''global $wpdb; $row = $wpdb->get_row($wpdb->prepare("SELECT id, customer_id, roadmap_slot, article_number, pipeline_status, workflow_status, connector_post_id, updated_at FROM {$wpdb->prefix}acb_article_runs WHERE customer_id=%d AND roadmap_slot=%s", 6, "M1.2"), ARRAY_A); echo json_encode($row ?: ["error" => "run_record_not_found"]);'\'''`

## Mutation / no-mutation proof

- No source files were modified.
- No WordPress write command was run.
- No regeneration command was run.
- No `wp post update`, `wp option update`, publish action, or `process_run(2)` invocation occurred.
- All remote commands were read-only inspections: `wp eval` with `get_post` or `SELECT`, `grep`, and `ls`.
- Result file write was limited to the approved path for this task.

## Result file path

`runs/2026-06-19__acbp-runtime-quality-wiring/evidence/CODEX_T002_CONTENT_DEPTH_VERIFY_RESULT.md`

## Files inspected

- `runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002_CONTENT_DEPTH_VERIFY_PROMPT.md`
- `runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json`
- `runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json`
- `runs/2026-06-19__acbp-m12-image-readback/QA_REPORT.md`
- `runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002_m12_content_depth_live_verification.json`
- `runs/2026-06-19__acbp-runtime-quality-wiring/GATES/g_m12_content_depth_live_verification.json`
- `includes/customers/class-acb-article-run-db.php`

## SF_RESULT_JSON

```json
{
  "sf_result": {
    "task_id": "T002",
    "phase": 1,
    "run_id": "2026-06-19__acbp-runtime-quality-wiring",
    "status": "BLOCKED",
    "mutation_occurred": false,
    "draft_state": {
      "post_id": 10940,
      "word_count_live": null,
      "post_status": null,
      "image_readback_update_confirmed": false,
      "modified_at": null
    },
    "deployed_code": {
      "evaluate_word_count_present": true,
      "article_body_gate_present": true,
      "customer_pipeline_files_present": true
    },
    "run_record": {
      "run_number": 2,
      "customer_id": 6,
      "db_status": "workflow_status=blocked; pipeline_status=images",
      "db_word_count": null
    },
    "regeneration_decision": "BLOCKED",
    "regeneration_command_if_needed": null,
    "commands_run": [
      "sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002_CONTENT_DEPTH_VERIFY_PROMPT.md",
      "rg -n \"M1\\\\.2|10940|content-depth|T002\" runs/2026-06-19__acbp-runtime-quality-wiring -g '*.md'",
      "sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json",
      "sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json",
      "sed -n '1,220p' runs/2026-06-19__acbp-m12-image-readback/QA_REPORT.md",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp eval get_post(10940) read-only check",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site grep deployed content-depth markers",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site ls deployed customer pipeline files",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp eval stale-schema run-record query",
      "rg -n \"CREATE TABLE .*acb_article_runs|acb_article_runs|run_number|article_status|word_count\" -S includes scripts | head -200",
      "rg -n \"10940|draft_post_id|post_id\" runs/2026-06-19__acbp-m12-image-readback runs/2026-06-19__acbp-runtime-quality-wiring -g '*.json' -g '*.md' | head -200",
      "sed -n '1,240p' includes/customers/class-acb-article-run-db.php",
      "sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002_m12_content_depth_live_verification.json",
      "sed -n '1,120p' runs/2026-06-19__acbp-runtime-quality-wiring/GATES/g_m12_content_depth_live_verification.json",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp eval corrected run-record query"
    ],
    "files_inspected": [
      "runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002_CONTENT_DEPTH_VERIFY_PROMPT.md",
      "runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json",
      "runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json",
      "runs/2026-06-19__acbp-m12-image-readback/QA_REPORT.md",
      "runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002_m12_content_depth_live_verification.json",
      "runs/2026-06-19__acbp-runtime-quality-wiring/GATES/g_m12_content_depth_live_verification.json",
      "includes/customers/class-acb-article-run-db.php"
    ]
  }
}
```

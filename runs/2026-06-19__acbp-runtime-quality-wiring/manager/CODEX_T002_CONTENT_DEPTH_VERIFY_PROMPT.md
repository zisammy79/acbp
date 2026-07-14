# Codex T002 — M1.2 Content-Depth Live Verification (Read-Only Phase 1)

**Task:** T002 Phase 1 — Read-only live verification only  
**Run:** `2026-06-19__acbp-runtime-quality-wiring`  
**Project path:** `/home/media/Downloads/acbp2-v14-cli`  
**Dispatched by:** Claude Manager  
**Permission level:** READ-ONLY — no code changes, no wp write commands, no regeneration

---

## Role

You are Codex in read-only verification mode. Your goal is to determine the current live state of M1.2 draft 10940 and whether regeneration is actually needed. Return a structured evidence report. Do not modify anything.

## Background (do not re-derive)

From T001 Phase 1 probe (evidence/CODEX_T001_PHASE1_PROBE_RESULT.md):
- Stock image pipeline wiring confirmed present: `ACB_Customer_M12_Pipeline::execute()` → `ACB_Customer_Stock_Images::acquire_manifest()`
- Pexels API key: SET (len=56); Unsplash API key: SET (len=43) — credentials ready
- `allow_ai_images`: NOT_SET on live Parent (irrelevant for stock path)
- `image_provider=openai` on live Parent (customer M1.2 path bypasses this)
- `min_word_count=800` enforced by `class-acb-article-pipeline-config.php::evaluate_word_count()`
- T001 closed: NO_IMPLEMENTATION_REQUIRED

**Known ambiguity T002 must resolve:**
Two conflicting pieces of evidence exist for draft 10940's word count:

| Source | Word count | Timestamp |
|--------|-----------|-----------|
| `runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json` | 304 words | Earlier |
| `runs/2026-06-19__acbp-m12-image-readback/QA_REPORT.md` | 1057 words (read-back confirmed) | Later |

The image-readback run claims it updated draft 10940 to 1057 words. The runtime-quality-wiring verification was captured before that update. T002 must determine which reflects the current live state.

---

## Phase 1 — Read-only verification steps

### Step 1: Check current draft 10940 word count on live WP

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'wp --path=/var/www/html --allow-root eval '\''
    $post = get_post(10940);
    if (!$post) { echo json_encode(["error" => "post_not_found"]); exit; }
    $content = $post->post_content;
    $word_count = str_word_count(wp_strip_all_tags($content));
    echo json_encode([
      "post_id"    => 10940,
      "post_status"=> $post->post_status,
      "word_count" => $word_count,
      "modified"   => $post->post_modified,
      "title_len"  => strlen($post->post_title),
      "content_len"=> strlen($content)
    ]);
  '\'''
```

### Step 2: Confirm content-depth fix is deployed to live WP

Check whether the deployed Parent plugin includes the `evaluate_word_count()` method and `ACB_Customer_Article_Body_Gate`:

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'grep -n "evaluate_word_count\|ACB_Customer_Article_Body_Gate\|min_word_count" \
   /var/www/html/wp-content/plugins/autonomous-content-bot/includes/customers/class-acb-article-pipeline-config.php 2>/dev/null | head -20'
```

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'ls /var/www/html/wp-content/plugins/autonomous-content-bot/includes/customers/ 2>/dev/null | sort'
```

### Step 3: Confirm image-readback evidence is reliable

Read the image-readback live evidence to verify the word count claim:

```bash
cat runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json | \
  python3 -c "import json,sys; d=json.load(sys.stdin); print(json.dumps({k: d.get(k) for k in ['word_count','post_id','draft_post_id','result','status']}, indent=2))" 2>/dev/null || \
  grep -i "word_count\|post_id\|1057\|draft" runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json | head -20
```

### Step 4: Check M1.2 run record status on live WP

Read the current run record for customer 6, run 2:

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'wp --path=/var/www/html --allow-root eval '\''
    global $wpdb;
    $row = $wpdb->get_row(
      $wpdb->prepare("SELECT run_id, status, word_count, article_status, post_id FROM {$wpdb->prefix}acb_article_runs WHERE customer_id=%d AND run_number=%d", 6, 2),
      ARRAY_A
    );
    echo json_encode($row ?: ["error" => "run_record_not_found"]);
  '\'''
```

---

## Scope boundary (hard stops)

**STOP immediately and return BLOCKED if you are about to:**
- Modify any PHP file
- Run `wp post update`, `wp option update`, `wp eval` with any write expression
- Trigger `process_run(2)` or any generation pipeline
- Deploy any file
- Make any external API call

---

## Decision matrix — determine regeneration need

After running the above steps, apply this decision matrix:

| Live draft word count | Run record status | Action |
|----------------------|-------------------|--------|
| ≥ 800 words | Any | No regeneration needed — proceed to delivery gate |
| < 800 words | `word_count_failed` or null | Regeneration needed — STOP and report for operator approval |
| Post not found | — | BLOCKED — escalate to operator |

**If regeneration is needed:**  
STOP. Do NOT run `process_run(2)`. Report to Claude Manager with your evidence and the exact command that would need to be run for operator review.

**If regeneration is NOT needed:**  
Report the current draft state and confirm that delivery gate verification can proceed.

---

## Required output

### 1. Live draft state

- Current word count of draft 10940 (from wp-cli)
- Post status (draft / publish / etc.)
- Post modified timestamp
- Whether image-readback update (1057 words) is confirmed live

### 2. Deployed code state

- Is `evaluate_word_count()` present in deployed plugin? YES/NO
- Is `ACB_Customer_Article_Body_Gate` deployed? YES/NO
- Are all required customer pipeline files present on live WP?

### 3. Run record state

- M1.2 run record status on live WP
- Current word count in run record (if stored)

### 4. Regeneration decision

State clearly:
- `REGENERATION_REQUIRED` — draft < 800 words, process_run(2) needed (operator must approve)
- `REGENERATION_NOT_REQUIRED` — draft ≥ 800 words, proceed to delivery gate
- `BLOCKED` — unexpected state, escalate

If `REGENERATION_REQUIRED`, include the exact command that would need operator approval:
```bash
# Requires operator approval before running:
ACB_DRY_RUN=0 ACB_CUSTOMER_ID=6 wp eval-file scripts/fresco_m12_regen.php --path=/var/www/html --allow-root
# OR:
# ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval "..."'
```

### 5. Commands run and no-mutation proof

List every command. Confirm no write occurred.

### 6. SF_RESULT_JSON

```json
{
  "sf_result": {
    "task_id": "T002",
    "phase": 1,
    "run_id": "2026-06-19__acbp-runtime-quality-wiring",
    "status": "PASS | BLOCKED",
    "mutation_occurred": false,
    "draft_state": {
      "post_id": 10940,
      "word_count_live": 0,
      "post_status": "draft",
      "image_readback_update_confirmed": false,
      "modified_at": ""
    },
    "deployed_code": {
      "evaluate_word_count_present": false,
      "article_body_gate_present": false,
      "customer_pipeline_files_present": false
    },
    "run_record": {
      "run_number": 2,
      "customer_id": 6,
      "db_status": "",
      "db_word_count": null
    },
    "regeneration_decision": "REGENERATION_REQUIRED | REGENERATION_NOT_REQUIRED | BLOCKED",
    "regeneration_command_if_needed": null,
    "commands_run": [],
    "files_inspected": []
  }
}
```

---

## Return to Claude Manager

Write your result to:
```
runs/2026-06-19__acbp-runtime-quality-wiring/evidence/CODEX_T002_CONTENT_DEPTH_VERIFY_RESULT.md
```

Then report to Claude Manager. If `REGENERATION_REQUIRED`, Claude Manager will stop and ask the operator for Phase 2 approval before any write to the live WP database.

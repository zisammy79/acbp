# Codex T002B — M1.2 Post Identity Reconciliation (Read-Only)

**Task:** T002B — read-only post identity reconciliation  
**Run:** `2026-06-19__acbp-runtime-quality-wiring`  
**Project path:** `/home/media/Downloads/acbp2-v14-cli`  
**Dispatched by:** Claude Manager  
**Permission level:** READ-ONLY — no code changes, no WP writes, no regeneration, no publish

---

## Why T002B exists

T002 probed `po-m.site` for `get_post(10940)` and received `post_not_found`. This was a manager prompt error. Source-code inspection confirms:

- `connector_post_id` is a post ID on **`fresco.cafe`** (the customer site), not on `po-m.site` (the Parent control plane)
- `ACB_Connector_Readback::fetch_post()` calls `https://fresco.cafe/wp-json/wp/v2/posts/{id}` via REST
- `ACB_Customer_Site_Guard` hardcodes `FRESCO_HOST = 'fresco.cafe'` and `FRESCO_SITE_URL = 'https://fresco.cafe'`
- The M1.2 image-readback run (2026-06-18) confirmed the connector posted to `fresco.cafe` and the response showed media IDs on `fresco.cafe`

T002B must find and read post 10940 on `fresco.cafe`.

---

## Known state (do not re-derive)

| Item | Value | Source |
|------|-------|--------|
| Run record `connector_post_id` | 10940 | Live DB query (T002) |
| Run record `pipeline_status` | `images` | Live DB query (T002) |
| Run record `workflow_status` | `blocked` | Live DB query (T002) |
| Image-readback claimed word count | 1057 | `m12_image_readback_live.json` |
| Runtime-quality snapshot word count | 304 | `m12_verification_live.json` |
| Customer site | `https://fresco.cafe` | `ACB_Customer_Site_Guard::FRESCO_SITE_URL` |
| Parent site | `https://po-m.site` | `ACB_Customer_Site_Guard::PARENT_CONTROL_PLANE_URL` |
| Parent WP path (confirmed) | `/var/www/html` | T001 probe |
| Connector uses | REST API (`wp-json/wp/v2/posts/{id}`) | `class-acb-connector-readback.php:34` |
| Draft posts need auth | YES (`context=edit` required) | `class-acb-connector-readback.php:52` |

---

## Step 1 — Find the fresco.cafe WordPress root on the server

From the Parent server (`po-m.site`), determine whether `fresco.cafe` is hosted on the same machine:

```bash
# Search all wp-config.php files for a fresco DB
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'find /var/www /srv /home -maxdepth 6 -name wp-config.php 2>/dev/null | head -20'
```

```bash
# Check common web roots for a fresco install
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'ls -la /var/www/ 2>/dev/null && ls -la /srv/ 2>/dev/null | head -30'
```

```bash
# Check vhost configs to find fresco.cafe document root
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'grep -r "fresco\.cafe\|fresco_cafe" /etc/nginx /etc/apache2 /etc/httpd 2>/dev/null | head -20'
```

---

## Step 2A — If fresco.cafe is on the same server (preferred path)

If Step 1 identifies a fresco.cafe WP root (e.g. `/var/www/fresco/` or `/var/www/fresco.cafe/`), run a direct wp-cli read:

```bash
FRESCO_PATH="<path from Step 1>"

ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  "wp --path=${FRESCO_PATH} --allow-root eval '
    \$post = get_post(10940);
    if (!\$post) { echo json_encode([\"error\" => \"post_not_found_on_fresco\"]); exit; }
    \$content = \$post->post_content;
    \$word_count = str_word_count(wp_strip_all_tags(\$content));
    echo json_encode([
      \"post_id\"     => 10940,
      \"post_status\" => \$post->post_status,
      \"word_count\"  => \$word_count,
      \"modified\"    => \$post->post_modified,
      \"title_len\"   => strlen(\$post->post_title),
      \"content_len\" => strlen(\$content)
    ]);
  '"
```

Also check the multisite `wp_blogs` table:

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  "wp --path=/var/www/html --allow-root db query 'SELECT blog_id, domain, path FROM wp_blogs LIMIT 20;' 2>/dev/null"
```

If multisite: repeat the `get_post(10940)` check against each blog that matches `fresco.cafe`.

---

## Step 2B — If fresco.cafe is NOT on the same server (REST path)

Try an unauthenticated REST read first (works only if the post is published):

```bash
curl -s --max-time 10 \
  "https://fresco.cafe/wp-json/wp/v2/posts/10940" \
  -H "Accept: application/json" | \
  python3 -c "import json,sys; d=json.load(sys.stdin); print(json.dumps({
    'id': d.get('id'),
    'status': d.get('status'),
    'title_len': len(d.get('title',{}).get('rendered','')),
    'content_word_count': len(d.get('content',{}).get('rendered','').split()),
    'modified': d.get('modified')
  }, indent=2))" 2>/dev/null || echo "REST_FAILED_OR_DRAFT"
```

If unauthenticated returns 401 (draft post), check whether the Parent WP has readback credentials configured — **without printing the credential values**:

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  "wp --path=/var/www/html --allow-root eval '
    \$creds = apply_filters(\"acb_connector_readback_credentials\", [], 6);
    \$from_option = get_option(\"acb_settings\")[\"connector_readback_user\"] ?? null;
    echo json_encode([
      \"filter_returned_creds\" => !empty(\$creds) ? \"SET (keys=\" . implode(\",\",array_keys(\$creds)) . \")\" : \"EMPTY\",
      \"option_readback_user\"  => \$from_option ? \"SET (len=\" . strlen(\$from_option) . \")\" : \"NOT_SET\"
    ]);
  '"
```

---

## Step 3 — Check what post the run record's connector_post_id points to locally

Even if post 10940 cannot be read live from fresco.cafe, verify the run record linkage is internally consistent:

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  "wp --path=/var/www/html --allow-root db query \
   \"SELECT id, customer_id, roadmap_slot, article_number, pipeline_status, workflow_status, connector_post_id, content_hash, readback_hash, updated_at FROM wp_acb_article_runs WHERE customer_id=6 AND roadmap_slot='M1.2' LIMIT 1;\" \
   2>/dev/null"
```

Also cross-check `artifacts_json` for any stored post reference:

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  "wp --path=/var/www/html --allow-root eval '
    global \$wpdb;
    \$row = \$wpdb->get_var(\$wpdb->prepare(
      \"SELECT artifacts_json FROM {\$wpdb->prefix}acb_article_runs WHERE customer_id=%d AND roadmap_slot=%s LIMIT 1\",
      6, \"M1.2\"
    ));
    \$a = \$row ? json_decode(\$row, true) : [];
    echo json_encode([
      \"connector_post_id_in_artifacts\" => \$a[\"connector_post_id\"] ?? \"NOT_SET\",
      \"draft_post_id_in_artifacts\"     => \$a[\"draft_post_id\"] ?? \"NOT_SET\",
      \"content_hash_in_artifacts\"      => !empty(\$a[\"content_hash\"]) ? \"SET (len=\".strlen(\$a[\"content_hash\"]).\")\" : \"NOT_SET\",
      \"readback_hash_in_artifacts\"     => !empty(\$a[\"readback_hash\"]) ? \"SET (len=\".strlen(\$a[\"readback_hash\"]).\")\" : \"NOT_SET\"
    ]);
  '"
```

---

## Step 4 — Inspect prior local evidence for post 10940 on fresco.cafe

Cross-reference the image-readback evidence to confirm whether draft 10940 was confirmed on `fresco.cafe`:

```bash
grep -n "10940\|word_count\|post_status\|fresco\|draft_post_id" \
  runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json | head -30
```

```bash
grep -n "10940\|word_count\|post_status\|fresco\|draft_post_id" \
  runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json | head -30
```

---

## Scope boundary (hard stops)

**STOP immediately and return BLOCKED if you are about to:**
- Run `wp post update`, `wp option update`, or any DB write command
- Make any write request to `fresco.cafe` or `po-m.site`
- Print API keys, passwords, or credential values
- Trigger `process_run(2)`, regeneration, or any generation pipeline
- Publish or change post status
- Switch to a different environment without manager approval

**Escalate immediately if:**
- Post 10940 is not found on `fresco.cafe` by any available method
- Multiple conflicting posts with ID 10940 are found across environments
- `fresco.cafe` is confirmed to be on a different server AND authenticated REST fails AND credentials are not configured in Parent WP
- The `connector_post_id` in the run record does not match any reachable post

---

## Required output

### 1. Target environment determination
- Is `fresco.cafe` on the same server as `po-m.site`? YES / NO / UNKNOWN
- What is the fresco.cafe WP root path (if same server)?
- Is multisite detected?

### 2. Post 10940 state on fresco.cafe
- Found: YES / NO / UNKNOWN
- Method used: direct wp-cli / unauthenticated REST / authenticated REST / not reached
- word count (if found)
- post_status (draft / publish / etc.)
- post_modified timestamp
- Which evidence snapshot is correct (304 or 1057)?

### 3. Run record linkage
- `connector_post_id` in live DB: (value)
- `connector_post_id` in `artifacts_json`: (value or NOT_SET)
- Is the run record internally consistent? YES / NO

### 4. Readback credentials status (presence only — no values)
- `acb_connector_readback_credentials` filter configured: YES / NO / UNKNOWN
- Fallback option `connector_readback_user` set: YES / NO / UNKNOWN

### 5. Regeneration pre-determination
Based on findings, state:
- `POST_FOUND_WORD_COUNT_OK` — post ≥ 800 words, no regeneration needed
- `POST_FOUND_WORD_COUNT_LOW` — post found but < 800 words, regeneration needed (operator must approve)
- `POST_NOT_FOUND` — post 10940 not found on fresco.cafe; escalate to operator
- `IDENTITY_CONFLICT` — multiple targets, conflicting evidence; escalate
- `BLOCKED_AUTH_REQUIRED` — draft post exists but authenticated readback is not configured
- `BLOCKED_ENVIRONMENT` — fresco.cafe is not reachable from this probe

### 6. Commands run and no-mutation proof

List every command. Confirm no write occurred.

### 7. SF_RESULT_JSON

```json
{
  "sf_result": {
    "task_id": "T002B",
    "phase": 1,
    "run_id": "2026-06-19__acbp-runtime-quality-wiring",
    "status": "PASS | BLOCKED",
    "mutation_occurred": false,
    "target_environment": {
      "fresco_on_same_server": null,
      "fresco_wp_path": null,
      "multisite_detected": false
    },
    "post_10940_on_fresco": {
      "found": null,
      "method": null,
      "word_count": null,
      "post_status": null,
      "modified_at": null,
      "correct_snapshot": null
    },
    "run_record": {
      "db_connector_post_id": 10940,
      "artifacts_connector_post_id": null,
      "internally_consistent": null
    },
    "readback_credentials": {
      "filter_configured": null,
      "fallback_option_set": null
    },
    "regeneration_pre_determination": null,
    "escalation_required": false,
    "escalation_reason": null,
    "commands_run": [],
    "files_inspected": []
  }
}
```

---

## Return to Claude Manager

Write your result to:
```
runs/2026-06-19__acbp-runtime-quality-wiring/evidence/CODEX_T002B_POST_IDENTITY_RESULT.md
```

If all findings are clean and no write is required, Claude Manager will proceed to the regeneration decision gate without further operator input. If any escalation condition is triggered, STOP and report — do not guess or work around.

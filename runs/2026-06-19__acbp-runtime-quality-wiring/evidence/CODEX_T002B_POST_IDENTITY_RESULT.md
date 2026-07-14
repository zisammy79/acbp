# T002B Phase 1 — Post Identity Reconciliation Result

Task: `T002B`  
Phase: `1`  
Run: `2026-06-19__acbp-runtime-quality-wiring`  
Permission mode: `read_only`

## Decision

`BLOCKED_AUTH_REQUIRED`

Reason: `fresco.cafe` is reachable via read-only REST, but post `10940` requires authenticated access and Parent WP does not have readback credentials configured. No write was attempted.

## 1. Target environment determination

- Is `fresco.cafe` on the same server as `po-m.site`? `NO`, based on the available server evidence
- `fresco.cafe` WP root path on the Parent server: `not found`
- Is multisite detected on `po-m.site`? `NO`

Evidence:
- `find /var/www /srv /home ... -name wp-config.php` returned only `/var/www/html/wp-config.php`
- `/var/www` contains only `html` and `html.old`
- Vhost grep for `fresco.cafe` returned no matches in `/etc/nginx`, `/etc/apache2`, or `/etc/httpd`
- `wp eval` on Parent returned `{"is_multisite":false,"site_url":"https:\/\/po-m.site"}`

## 2. Post 10940 state on fresco.cafe

- Found: `UNKNOWN`
- Method used: `unauthenticated REST`
- Live word count: `unavailable`
- `post_status`: `unavailable`
- `post_modified`: `unavailable`
- Correct snapshot (`304` vs `1057`): `UNRESOLVED_LIVE_AUTH_BLOCKED`

Evidence:
- Read-only request to `https://fresco.cafe/wp-json/wp/v2/posts/10940` returned:
  - `{"code":"rest_forbidden","message":"אין לך הרשאות לעשות את זה.","data":{"status":401}}`
- This is consistent with a draft/private post requiring authenticated readback.
- Local evidence still supports the later `1057`-word claim more strongly than the older `304` snapshot, but live confirmation was not possible in this probe:
  - `runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json` shows `draft_post_id=10940`, `word_count=1057`, and multiple `fresco.cafe` upload/readback artifacts
  - `runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json` records the earlier `304`-word gate failure

## 3. Run record linkage

- `connector_post_id` in live DB: `10940`
- `connector_post_id` in `artifacts_json`: `NOT_SET`
- Run record internally consistent: `YES`

Evidence:
- Live DB query returned:
  - `id=2`
  - `customer_id=6`
  - `roadmap_slot=M1.2`
  - `article_number=2`
  - `pipeline_status=images`
  - `workflow_status=blocked`
  - `connector_post_id=10940`
  - `content_hash=3aee396d96cbf9aa4eb49b80e7997b10bd044b39cbf54e802ef450b15ae58659`
  - `readback_hash=3aee396d96cbf9aa4eb49b80e7997b10bd044b39cbf54e802ef450b15ae58659`
  - `updated_at=2026-06-18 15:51:51`
- `artifacts_json` did not duplicate the post linkage fields, but the row-level linkage is coherent and the equal `content_hash`/`readback_hash` values support a completed readback in an earlier slice

## 4. Readback credentials status

- `acb_connector_readback_credentials` filter configured: `NO`
- Fallback option `connector_readback_user` set: `NO`

Evidence:
- Parent WP credentials-presence probe returned:
  - `{"filter_returned_creds":"EMPTY","option_readback_user":"NOT_SET"}`

## 5. Regeneration pre-determination

- Result: `BLOCKED_AUTH_REQUIRED`
- Why:
  - `fresco.cafe` is not hosted in the discovered Parent WP environment
  - unauthenticated REST to post `10940` returned `401`
  - Parent WP does not expose readback credentials through the configured filter or fallback option
- Regeneration need: `not determinable in this probe`

## 6. Commands run

1. `sed -n '1,240p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002B_POST_IDENTITY_PROBE_PROMPT.md`
2. `rg -n "T002B|10940|fresco.cafe|post identity" runs/2026-06-19__acbp-runtime-quality-wiring -g '*.md' -g '*.json'`
3. `sed -n '240,330p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002B_POST_IDENTITY_PROBE_PROMPT.md`
4. `sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002B_m12_post_identity_reconciliation.json`
5. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'find /var/www /srv /home -maxdepth 6 -name wp-config.php 2>/dev/null | head -20'`
6. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'ls -la /var/www/ 2>/dev/null && ls -la /srv/ 2>/dev/null | head -30'`
7. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'grep -r "fresco\.cafe\|fresco_cafe" /etc/nginx /etc/apache2 /etc/httpd 2>/dev/null | head -20'`
8. `grep -n "10940\|word_count\|post_status\|fresco\|draft_post_id" runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json | head -30`
9. `grep -n "10940\|word_count\|post_status\|fresco\|draft_post_id" runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json | head -30`
10. `sed -n '1,160p' includes/customers/class-acb-connector-readback.php && printf '\n---\n' && sed -n '1,140p' includes/customers/class-acb-customer-site-guard.php`
11. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root db query "SELECT blog_id, domain, path FROM wp_blogs LIMIT 20;" 2>/dev/null'`
12. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root db query "SELECT id, customer_id, roadmap_slot, article_number, pipeline_status, workflow_status, connector_post_id, content_hash, readback_hash, updated_at FROM wp_acb_article_runs WHERE customer_id=6 AND roadmap_slot=\"M1.2\" LIMIT 1;" 2>/dev/null'`
13. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval '\''global $wpdb; $row = $wpdb->get_var($wpdb->prepare("SELECT artifacts_json FROM {$wpdb->prefix}acb_article_runs WHERE customer_id=%d AND roadmap_slot=%s LIMIT 1", 6, "M1.2")); $a = $row ? json_decode($row, true) : []; echo json_encode(["connector_post_id_in_artifacts" => $a["connector_post_id"] ?? "NOT_SET", "draft_post_id_in_artifacts" => $a["draft_post_id"] ?? "NOT_SET", "content_hash_in_artifacts" => !empty($a["content_hash"]) ? "SET (len=".strlen($a["content_hash"]).")" : "NOT_SET", "readback_hash_in_artifacts" => !empty($a["readback_hash"]) ? "SET (len=".strlen($a["readback_hash"]).")" : "NOT_SET"]);'\'''`
14. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval '\''$creds = apply_filters("acb_connector_readback_credentials", [], 6); $from_option = get_option("acb_settings")["connector_readback_user"] ?? null; echo json_encode(["filter_returned_creds" => !empty($creds) ? "SET (keys=" . implode(",",array_keys($creds)) . ")" : "EMPTY", "option_readback_user" => $from_option ? "SET (len=" . strlen($from_option) . ")" : "NOT_SET"]);'\'''`
15. `curl -s --max-time 10 "https://fresco.cafe/wp-json/wp/v2/posts/10940" -H "Accept: application/json"`
16. `ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site 'wp --path=/var/www/html --allow-root eval '\''echo json_encode(["is_multisite" => is_multisite(), "site_url" => get_site_url()]);'\'''`

## 7. No-mutation proof

- No code files were modified.
- No WordPress write command was run.
- No post update, option update, publish, regeneration, or `process_run(2)` action occurred.
- All remote activity was read-only: `find`, `ls`, `grep`, `db query`, `wp eval` reads, and one unauthenticated `GET` request to the REST API.
- The only file written was the approved result artifact at the path below.

## Result file path

`runs/2026-06-19__acbp-runtime-quality-wiring/evidence/CODEX_T002B_POST_IDENTITY_RESULT.md`

## Files inspected

- `runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002B_POST_IDENTITY_PROBE_PROMPT.md`
- `runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002B_m12_post_identity_reconciliation.json`
- `runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json`
- `runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json`
- `includes/customers/class-acb-connector-readback.php`
- `includes/customers/class-acb-customer-site-guard.php`

## SF_RESULT_JSON

```json
{
  "sf_result": {
    "task_id": "T002B",
    "phase": 1,
    "run_id": "2026-06-19__acbp-runtime-quality-wiring",
    "status": "BLOCKED",
    "mutation_occurred": false,
    "target_environment": {
      "fresco_on_same_server": false,
      "fresco_wp_path": null,
      "multisite_detected": false
    },
    "post_10940_on_fresco": {
      "found": null,
      "method": "unauthenticated REST",
      "word_count": null,
      "post_status": null,
      "modified_at": null,
      "correct_snapshot": null
    },
    "run_record": {
      "db_connector_post_id": 10940,
      "artifacts_connector_post_id": null,
      "internally_consistent": true
    },
    "readback_credentials": {
      "filter_configured": false,
      "fallback_option_set": false
    },
    "regeneration_pre_determination": "BLOCKED_AUTH_REQUIRED",
    "escalation_required": true,
    "escalation_reason": "fresco.cafe post 10940 is reachable only through authenticated readback; unauthenticated REST returned 401 and Parent WP has no readback credentials configured.",
    "commands_run": [
      "sed -n '1,240p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002B_POST_IDENTITY_PROBE_PROMPT.md",
      "rg -n \"T002B|10940|fresco.cafe|post identity\" runs/2026-06-19__acbp-runtime-quality-wiring -g '*.md' -g '*.json'",
      "sed -n '240,330p' runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002B_POST_IDENTITY_PROBE_PROMPT.md",
      "sed -n '1,220p' runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002B_m12_post_identity_reconciliation.json",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site find wp-config roots",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site list /var/www and /srv",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site grep vhost configs for fresco.cafe",
      "grep image-readback evidence for 10940 and word_count",
      "grep runtime-quality evidence for 10940 and word_count",
      "sed connector-readback and customer-site-guard source excerpts",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp db query wp_blogs",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp db query acb_article_runs linkage",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp eval artifacts_json read",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp eval credentials presence read",
      "curl -s --max-time 10 https://fresco.cafe/wp-json/wp/v2/posts/10940",
      "ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site wp eval is_multisite/site_url read"
    ],
    "files_inspected": [
      "runs/2026-06-19__acbp-runtime-quality-wiring/manager/CODEX_T002B_POST_IDENTITY_PROBE_PROMPT.md",
      "runs/2026-06-19__acbp-runtime-quality-wiring/TASKS/T002B_m12_post_identity_reconciliation.json",
      "runs/2026-06-19__acbp-m12-image-readback/evidence/m12_image_readback_live.json",
      "runs/2026-06-19__acbp-runtime-quality-wiring/evidence/m12_verification_live.json",
      "includes/customers/class-acb-connector-readback.php",
      "includes/customers/class-acb-customer-site-guard.php"
    ]
  }
}
```

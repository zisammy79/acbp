# Codex T002C — M1.2 Authenticated Fresco Readback (Read-Only)

**Task:** T002C Phase 1 — authenticated REST readback of post 10940 on fresco.cafe  
**Run:** `2026-06-19__acbp-runtime-quality-wiring`  
**Project path:** `/home/media/Downloads/acbp2-v14-cli`  
**Dispatched by:** Claude Manager  
**Permission level:** READ-ONLY — authenticated GET request only; no writes; no publish; no post mutation; no credential printing

---

## Why T002C exists

T002B confirmed:
- `fresco.cafe` is a separate server (not hosted on `po-m.site`)
- `po-m.site` is not multisite
- Unauthenticated REST `GET https://fresco.cafe/wp-json/wp/v2/posts/10940` returned **401** (post exists as a draft; authentication required)
- Parent WP has **no readback credentials configured** via filter or option
- The 401 (not 404) confirms the post exists — only auth is missing

T002C resolves this by using credentials sourced from the local environment.

---

## Known state (do not re-derive)

| Item | Value | Source |
|------|-------|--------|
| Target post | 10940 | `wp_acb_article_runs.connector_post_id` |
| Target host | `https://fresco.cafe` | `ACB_Customer_Site_Guard::FRESCO_SITE_URL` |
| REST endpoint | `https://fresco.cafe/wp-json/wp/v2/posts/10940?context=edit` | `class-acb-connector-readback.php:185` |
| Auth method | WP Application Password (HTTP Basic Auth) | `class-acb-connector-readback.php:fetch_post_authenticated` |
| Unauthenticated result | 401 — `"אין לך הרשאות לעשות את זה."` | T002B |
| Expected word count (local evidence) | 1057 (from image-readback run) | `m12_image_readback_live.json` |
| Earlier word count (local evidence) | 304 (from runtime-quality-wiring verification) | `m12_verification_live.json` |
| `content_hash` = `readback_hash` | `3aee396d96cbf9aa4eb49b80e7997b10bd044b39cbf54e802ef450b15ae58659` | T002B live DB |

---

## Step 1 — Locate credentials (do not print values)

Check these sources in order. Stop at the first source that yields valid credentials. Do not print any credential value — only report whether each source is present and what keys it contains.

### 1a. Environment variables

```bash
# Check for any ACB / fresco / WP readback-related env vars (names only, not values)
printenv | grep -iE 'ACB|FRESCO|WP_APP|READBACK|CONNECTOR|APPLICATION_PASSWORD' | cut -d= -f1 | sort
```

If you find a matching variable, note its name. Use its value in Step 2 without printing it.

### 1b. Local .env or credentials file

```bash
# Check for .env files in the project and parent directories
find /home/media/Downloads/acbp2-v14-cli /home/media/Downloads -maxdepth 3 \
  -name '.env' -o -name '.env.local' -o -name 'credentials.json' \
  -o -name '.acb_credentials' -o -name 'fresco_credentials' \
  -o -name '*.credentials' 2>/dev/null | head -10
```

If a relevant file is found, inspect its keys (not values):

```bash
# List keys only — do NOT print values
grep -iE 'fresco|acb|wp_app|readback|connector|application_password' \
  <path_from_above> | cut -d= -f1 | sort 2>/dev/null
```

### 1c. SSH environment on po-m.site

```bash
ssh -o BatchMode=yes -o ConnectTimeout=8 root@po-m.site \
  'printenv | grep -iE "ACB|FRESCO|WP_APP|READBACK|CONNECTOR|APPLICATION_PASSWORD" | cut -d= -f1 | sort'
```

### 1d. No credentials found

If no credentials are found in 1a–1c: **STOP immediately.** Do not attempt to guess, derive, or prompt for credentials. Return `BLOCKED_CREDENTIALS_MISSING` and list every source checked.

---

## Step 2 — Authenticated REST readback (only if credentials found in Step 1)

Using the credentials found in Step 1, make a single authenticated GET request. The format is WP Application Password over HTTP Basic Auth.

**Do not print the credential values** in any output, command log, or result file. Use shell variable substitution to keep them out of logs.

```bash
# Use variables — do not echo credentials
WP_USER="<value of credential variable — do not print>"
WP_PASS="<value of app-password variable — do not print>"

RESPONSE=$(curl -s --max-time 15 \
  "https://fresco.cafe/wp-json/wp/v2/posts/10940?context=edit" \
  -H "Accept: application/json" \
  -u "${WP_USER}:${WP_PASS}")

# Extract only the safe fields — do not dump the full response
echo "$RESPONSE" | python3 -c "
import json, sys, re
d = json.load(sys.stdin)
raw = d.get('content', {}).get('raw', '') or d.get('content', {}).get('rendered', '')
stripped = re.sub(r'<[^>]+>', ' ', raw)
word_count = len(stripped.split())
print(json.dumps({
  'post_id':    d.get('id'),
  'post_status':d.get('status'),
  'post_type':  d.get('type'),
  'title_len':  len(d.get('title', {}).get('raw', '')),
  'word_count': word_count,
  'modified':   d.get('modified'),
  'link':       d.get('link')
}, indent=2))
" 2>/dev/null || echo '{"error":"parse_failed","raw_status":"see_below"}'

# Report HTTP status code separately (safe to print)
HTTP_STATUS=$(curl -s -o /dev/null -w "%{http_code}" --max-time 15 \
  "https://fresco.cafe/wp-json/wp/v2/posts/10940?context=edit" \
  -u "${WP_USER}:${WP_PASS}")
echo "HTTP_STATUS: ${HTTP_STATUS}"
```

---

## Step 3 — Content depth fix visibility

If Step 2 returns a word count, determine whether the content depth fix is visible:

- word count ≥ 800 → content depth fix confirmed active (`WORD_COUNT_OK`)
- word count < 800 → content depth fix not reflected in live post (`WORD_COUNT_LOW`)
- word count unavailable → `UNRESOLVED`

Also check whether the response body includes structure consistent with the 1057-word candidate (multi-section Hebrew article with multiple headings) vs. the 304-word seed (short placeholder). Do this by checking:

```bash
# Count headings in raw content (safe — no credential use)
echo "$RESPONSE" | python3 -c "
import json, sys, re
d = json.load(sys.stdin)
raw = d.get('content', {}).get('raw', '')
headings = re.findall(r'<h[1-6][\s>]', raw)
print(json.dumps({'heading_count': len(headings), 'content_starts_with': raw[:120].replace(chr(10),' ')}))
" 2>/dev/null
```

---

## Scope boundary (absolute hard stops)

**STOP immediately and return BLOCKED if you are about to:**
- Print any credential value, application password, or secret in any form (partial, masked, or full)
- Make any `PUT`, `POST`, `PATCH`, or `DELETE` request to `fresco.cafe`
- Run `wp post update`, `wp option update`, or any DB write
- Trigger regeneration, `process_run(2)`, or any generation pipeline
- Change post status, content, or metadata
- Use credentials from any source not listed in Step 1a–1c

---

## Required output

### 1. Credential source

- Which Step-1 source yielded credentials: `env_var` / `local_file` / `ssh_env` / `none`
- Variable/key names found (not values): list them
- If none: which sources were checked and found empty

### 2. Authenticated readback result (if credentials found)

- HTTP status returned: (code)
- `post_id`: (value)
- `post_status`: (value)
- `post_type`: (value)
- `title_len`: (value)
- `word_count`: (value)
- `modified`: (value)
- `heading_count`: (value)
- `content_starts_with`: (first 120 chars, safe to print)

### 3. Content depth determination

- Result: `WORD_COUNT_OK` (≥ 800) / `WORD_COUNT_LOW` (< 800) / `UNRESOLVED`
- Which prior evidence snapshot is correct (304 or 1057)?

### 4. Commands run and no-mutation proof

List every command. Confirm no write occurred. Confirm no credential value appears in the command list.

### 5. SF_RESULT_JSON

```json
{
  "sf_result": {
    "task_id": "T002C",
    "phase": 1,
    "run_id": "2026-06-19__acbp-runtime-quality-wiring",
    "status": "PASS | BLOCKED",
    "mutation_occurred": false,
    "credential_source": "env_var | local_file | ssh_env | none",
    "credential_keys_found": [],
    "post_10940_authenticated": {
      "http_status": null,
      "post_id": null,
      "post_status": null,
      "post_type": null,
      "title_len": null,
      "word_count": null,
      "modified": null,
      "heading_count": null,
      "content_starts_with": null
    },
    "content_depth": {
      "result": null,
      "correct_snapshot": null,
      "min_word_count": 800
    },
    "commands_run": [],
    "files_inspected": []
  }
}
```

---

## Return to Claude Manager

Write your result to:
```
runs/2026-06-19__acbp-runtime-quality-wiring/evidence/CODEX_T002C_AUTHENTICATED_READBACK_RESULT.md
```

Claude Manager will review the `SF_RESULT_JSON` and determine whether to advance the content-depth gate or escalate to the operator. No regeneration or delivery action will occur without explicit operator approval after this probe.

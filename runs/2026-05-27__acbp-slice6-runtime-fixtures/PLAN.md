# Plan — acbp Slice 6 Runtime Fixtures
## Run: 2026-05-27__acbp-slice6-runtime-fixtures

---

## Context

The prior run `2026-05-25__acbp-slice6-followup` committed Slice 6 source files (commit 0b4ff94)
and passed V1 (PHP lint) and V2 (static markers). Three runtime checks remain unresolved:

| Check | Status | Root cause (confirmed by code inspection) |
|-------|--------|-------------------------------------------|
| V3 duplicate guard | ENV-FAIL | Test payload produced 0 opportunities; ACB DB tables may not be initialized in QA runtime |
| V4 analyze_scan_posts | FIXTURE-FAIL | Post B excerpt lacks FAQ-pattern match → included in output; Post A score = 0 → truthiness check fails |
| V8 version gate | ENV-FAIL | Customer ID 4 absent in QA Docker DB → `ACB_Customer_Manager::get(4)` returns null → early `acb_customer_invalid` |

V5–V7 (live scan trigger / duplicate / triage) remain PENDING and depend on V3/V8 passing and
admin session availability.

No source file changes are required. All fixes are QA fixture / test-payload changes only.

---

## Root Cause Detail

### V8
`ACB_Remote_Connector::call_scan(4)` (class-acb-remote-connector.php:34) calls
`ACB_Customer_Manager::get(4)`. That returns null because no row with id=4 exists in
`wp_acb_customers`. The function short-circuits with `acb_customer_invalid` before reaching the
version gate.

Fix: INSERT a customer row with id=4 (`site_url`, `api_key_hash`, `status='active'`,
`connector_version='1.1.0'`). To test version-gate *rejection*, a second variant with
`connector_version='0.9.0'` triggers the 426 path.

### V3
`ACB_Customer_Scans::generate_suggestions_from_scan(4, $payload)` (class-acb-customer-scans.php:64)
calls `analyze_external_site($site_data)` then `analyze_scan_posts($posts)`. If the test
payload's posts have no detectable gaps, zero suggestions are created on both runs →
`created1=0, created2=0`.

Fix: Craft a payload with ≥1 post that triggers gaps in `analyze_scan_posts`. A post with
word_count=300, stale modified_at (>12 months ago), no categories, no tags, short title,
no excerpt produces: stale_content, no_categories, no_tags, short_title, missing_faq gaps →
definitely included in output. Also ensure ACB DB tables exist before running (Step 3).

### V4 — two separate issues

**postA_score_int=no**: `analyze_scan_posts` scores are PHP ints (`$seo=0`, `min(100,0)=0`).
A truthiness check (`$score ? 'yes' : 'no'`) returns `'no'` for 0. Fix: ensure Post A has
word_count 200–399 → `seo_score_basic=6` (non-zero int). Both type check and truthiness check
then pass.

**postB_present=yes** (expected: no): Post B's excerpt does not match the FAQ answer-pattern
regex `/\b(what|how|why|when|where|can|do|does|is|are|should)\b.*[.?!]/i` (class-content-gap-analyzer.php:1147)
→ `missing_faq` gap is added → Post B IS included in output. Fix: give Post B an excerpt that
matches the pattern AND sufficient word_count/freshness/categories/tags/title length so all other
gaps are also satisfied → `$gaps=[]` → filtered at lines 1161–1163.

---

## Goal

Unblock V3, V4, V8 via fixture-only changes. Do not modify any source PHP file. Produce all
required run artifacts. Assess V5–V7 feasibility after core fixes pass.

---

## Assumptions

1. QA Docker containers are reachable (`docker compose -f .qa/docker-compose.yml`) and the plugin
   is activated.
2. The `wp_acb_customers` table exists (plugin was activated at least once). If not, Step 3 calls
   `ACB_Customer_DB::create_tables()` before any INSERT.
3. Customer id=4 does not yet exist (INSERT will not conflict). If it already exists but is
   malformed, Codex must inspect the existing row and update rather than insert.
4. V5–V7 (live HTTP admin flow) are stretch goals; they require admin nonce retrieval via
   `wp eval --user=admin` and a running WP server on a known WP_URL.
5. No `.env`, `wp-config.php`, or production config files will be touched.
6. Claude is planner/reviewer only. No source execution, no docker commands, no commits, no
   RUN_STATE.json changes by Claude. Codex executes only after human review,
   `sf approve-plan latest`, and `sf lock-writer codex latest`.

---

## Baseline / Current State

- V1 PHP lint: PASS (all Slice 6 files)
- V2 static markers: PASS (all markers present)
- V3: FAIL (created1=0, created2=0)
- V4: FAIL (postB_present=yes, postA_score_int=no)
- V8: FAIL (acb_customer_invalid)
- V5, V6, V7: PENDING

Source commit: 0b4ff94 (Complete Slice 6 customer scan workflow)

---

## File Touch List

| File | Action | Writer |
|------|--------|--------|
| `runs/2026-05-27__acbp-slice6-runtime-fixtures/PLAN.md` | Write (this document) | Claude |
| `runs/2026-05-27__acbp-slice6-runtime-fixtures/NOTES.md` | Append decisions + follow-ups | Codex |
| `.qa/fixtures/setup-customer-id4.php` | Create — WP-CLI eval script for customer fixture | Codex |
| `.qa/fixtures/v3-duplicate-guard-payload.json` | Create — test payload for V3 | Codex |
| `.qa/fixtures/v4-scan-posts-payload.json` | Create — corrected Post A + Post B data | Codex |
| `runs/2026-05-27__acbp-slice6-runtime-fixtures/QA_REPORT.md` | Write rerun results | Codex |
| `runs/2026-05-27__acbp-slice6-runtime-fixtures/metrics.json` | Update pass/fail counts | Codex |

**Not touched:** `includes/`, `autonomous-content-bot.php`, `.env`, `wp-config.php`, `RUN_STATE.json`.

---

## Ordered Execution Steps

> All steps below are executed by **Codex** after plan approval and writer lock.
> Claude does not run any of these commands.

### Step 1 — Verify containers
```bash
docker compose -f .qa/docker-compose.yml ps
./scripts/sf smoke
```
Expected: wp, db, wpcli services UP; plugin active.

### Step 2 — Ensure ACB DB tables exist
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'ACB_Customer_DB::create_tables();' --allow-root
```
Verify:
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'global $wpdb; var_dump($wpdb->get_var("SHOW TABLES LIKE \"{$wpdb->prefix}acb_customers\""));' \
  --allow-root
```
Expected: non-null string (table name).

### Step 3 — Write `.qa/fixtures/setup-customer-id4.php`

Codex writes this file (do not run it yet):

```php
<?php
// QA fixture: insert or repair customer id=4 for Slice 6 runtime tests.
// Gemini discovery indicated id=4 may already exist but be unpaired/malformed,
// so this fixture UPSERTs rather than inserting only when absent.
global $wpdb;
$table = $wpdb->prefix . 'acb_customers';
$now   = current_time( 'mysql' );

$fields = array(
    'name'              => 'QA Test Customer',
    'site_url'          => 'http://qa-connector.test',
    'api_key_hash'      => hash( 'sha256', 'qa-test-api-key' ), // NOTE: hash('sha256', ...), NOT sha256()
    'status'            => 'active',
    'connector_version' => '1.1.0',
    'updated_at'        => $now,
);

$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", 4 ) );

if ( ! $exists ) {
    $fields['id']         = 4;
    $fields['monthly_limit'] = null;
    $fields['created_at'] = $now;
    $result = $wpdb->insert( $table, $fields );
    if ( false === $result ) {
        echo "customer_id_4=failed\n";
        echo "last_error=" . $wpdb->last_error . "\n";
    } else {
        echo "customer_id_4=created\n";
    }
} else {
    $result = $wpdb->update( $table, $fields, array( 'id' => 4 ) );
    if ( false === $result ) {
        echo "customer_id_4=failed\n";
        echo "last_error=" . $wpdb->last_error . "\n";
    } else {
        echo "customer_id_4=repaired\n";
    }
}
```

### Step 4 — Run customer fixture
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval-file /var/www/html/wp-content/plugins/autonomous-content-bot/.qa/fixtures/setup-customer-id4.php \
  --allow-root
```
Expected output: `customer_id_4=created` or `customer_id_4=repaired`.
If `customer_id_4=failed`: the script prints `last_error=...`; inspect that message and fix before continuing.

### Step 5 — Rerun V8: customer check + version gate

**Sub-test A — customer check passes (id=4 inserted or repaired to paired/active state):**
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
$result = ACB_Remote_Connector::call_scan( 4 );
if ( is_wp_error( $result ) ) {
    $code = $result->get_error_code();
    echo "v8_error_code=" . $code . "\n";
    echo "v8_customer_check=" . ( $code === "acb_customer_invalid" ? "FAIL_still_invalid" : "PASS_past_customer_check" ) . "\n";
} else {
    echo "v8_customer_check=PASS_scan_id_" . $result . "\n";
}
' --allow-root
```
Expected: error code is **not** `acb_customer_invalid` (e.g. `acb_scan_failed` from HTTP
unreachable is acceptable — it means customer check and version gate both passed).

**Sub-test B — version gate rejects connector v0.9.0:**
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
global $wpdb;
$t   = $wpdb->prefix . "acb_customers";
$now = current_time( "mysql" );
$wpdb->query(
    "INSERT IGNORE INTO {$t}
     (id, name, site_url, api_key_hash, status, connector_version, monthly_limit, created_at, updated_at)
     VALUES (5, \"QA Gate Test\", \"http://qa-old.test\",
             \"" . hash("sha256","old-key") . "\", \"active\", \"0.9.0\", NULL, \"{$now}\", \"{$now}\")"
);
$r = ACB_Remote_Connector::call_scan( 5 );
$ok = is_wp_error( $r ) && $r->get_error_code() === "acb_version_mismatch";
echo "v8_gate=" . ( $ok ? "PASS" : "FAIL" ) . "\n";
' --allow-root
```
Expected: `v8_gate=PASS`.

### Step 6 — Write `.qa/fixtures/v4-scan-posts-payload.json`

Codex writes this file:

```json
[
  {
    "id": 1,
    "title": "SEO Tips",
    "word_count": 300,
    "modified_at": "2024-01-01T00:00:00Z",
    "categories": [],
    "tags": [],
    "excerpt": "",
    "url": "http://qa-test.local/post-a",
    "type": "post"
  },
  {
    "id": 2,
    "title": "How to Optimize Your Content for Search Engines",
    "word_count": 900,
    "modified_at": "2026-04-01T00:00:00Z",
    "categories": ["SEO"],
    "tags": ["search", "content"],
    "excerpt": "What is content optimization? It is the process of making your content easier to find.",
    "url": "http://qa-test.local/post-b",
    "type": "post"
  }
]
```

**Post A scoring verification:**
- word_count=300 → seo+6, aeo+6
- modified_at 2024-01-01 → >12 months → stale_content gap
- categories=[] → no_categories gap
- tags=[] → no_tags gap
- title "SEO Tips" (8 chars) → short_title gap
- excerpt="" → missing_faq gap
- seo_score_basic = 6 (non-zero int) ✓; gaps non-empty → included in output ✓

**Post B scoring verification:**
- word_count=900 → seo+20, aeo+20
- modified_at 2026-04-01 → ~2 months ago → seo+15
- categories non-empty → seo+10
- tags non-empty → seo+10, aeo+10
- title 49 chars (30–70) → seo+15
- excerpt non-empty → seo+10, aeo+10
- excerpt "What is content optimization?..." matches `/\bwhat\b.*[?]/i` → aeo+20
- seo=80, aeo=60; gaps=[] → **filtered out** ✓

### Step 7 — Run V4 test
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
$posts   = json_decode( file_get_contents(
    "/var/www/html/wp-content/plugins/autonomous-content-bot/.qa/fixtures/v4-scan-posts-payload.json"
), true );
$results = ACB_Content_Gap_Analyzer::analyze_scan_posts( $posts );
$postA        = null;
$postB_present = false;
foreach ( $results as $r ) {
    if ( (int) ( $r["source_post_id"] ?? 0 ) === 1 ) { $postA = $r; }
    if ( (int) ( $r["source_post_id"] ?? 0 ) === 2 ) { $postB_present = true; }
}
echo "postA_found="      . ( $postA ? "yes" : "no" ) . "\n";
echo "postA_score_int="  . ( $postA && is_int( $postA["seo_score_basic"] ) && $postA["seo_score_basic"] > 0 ? "yes" : "no" ) . "\n";
echo "postB_present="    . ( $postB_present ? "yes" : "no" ) . "\n";
echo "v4=" . ( $postA && is_int( $postA["seo_score_basic"] ) && $postA["seo_score_basic"] > 0 && ! $postB_present ? "PASS" : "FAIL" ) . "\n";
' --allow-root
```
Expected: `postA_found=yes`, `postA_score_int=yes`, `postB_present=no`, `v4=PASS`.

### Step 8 — Write `.qa/fixtures/v3-duplicate-guard-payload.json`

Codex writes this file:

```json
{
  "site_url": "http://qa-test.local",
  "posts": [
    {
      "id": 10,
      "title": "QA Post",
      "word_count": 300,
      "modified_at": "2024-01-01T00:00:00Z",
      "categories": [],
      "tags": [],
      "excerpt": "",
      "url": "http://qa-test.local/qa-post",
      "type": "post"
    }
  ]
}
```

Note: title is "QA Post" (7 chars) not "QA" (2 chars) to avoid any edge case where a very short
title might be sanitized away. The post still triggers stale_content, no_categories, no_tags,
short_title, missing_faq gaps → included in output → suggestion created.

### Step 9 — Run V3 duplicate guard test
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli wp eval '
$payload  = json_decode( file_get_contents(
    "/var/www/html/wp-content/plugins/autonomous-content-bot/.qa/fixtures/v3-duplicate-guard-payload.json"
), true );
$created1 = ACB_Customer_Scans::generate_suggestions_from_scan( 4, $payload, 0 );
$created2 = ACB_Customer_Scans::generate_suggestions_from_scan( 4, $payload, 0 );
echo "created1=" . $created1 . "\n";
echo "created2=" . $created2 . "\n";
echo "v3=" . ( $created1 > 0 && $created2 === 0 ? "PASS" : "FAIL" ) . "\n";
' --allow-root
```
Expected: `created1≥1`, `created2=0`, `v3=PASS`.

If `created1=0` despite the fixture: verify Step 7 succeeded (same post shape), inspect
`$wpdb->last_error`, and check that `ACB_Customer_Suggestions::STATUS_SUGGESTED` constant is
defined. Do not change source files; fix the payload or the fixture SQL.

### Step 10 — Assess V5–V7 feasibility
Attempt admin nonce retrieval without a browser session:
```bash
docker compose -f .qa/docker-compose.yml run --rm wpcli \
  wp eval 'echo wp_create_nonce("acb-run-scan");' --user=admin --allow-root
```
If this succeeds, use the nonce to call the run-scan handler directly via `wp eval` for customer
id=4 (V5), verify suggestion count incremented (V6), and exercise triage approve/dismiss action
(V7). Document all command output in QA_REPORT.md. If nonce retrieval fails or the handler
requires HTTP context unavailable via WP-CLI, mark V5–V7 as DEFERRED with evidence.

### Step 11 — Write QA_REPORT.md
Fill in the full evidence table (commands run, actual output, PASS/FAIL per check) following the
format used in `runs/2026-05-25__acbp-slice6-followup/QA_REPORT.md`.

### Step 12 — Update metrics.json
```json
{
  "v1": "PASS",
  "v2": "PASS",
  "v3": "<PASS|FAIL>",
  "v4": "<PASS|FAIL>",
  "v5": "<PASS|DEFERRED>",
  "v6": "<PASS|DEFERRED>",
  "v7": "<PASS|DEFERRED>",
  "v8": "<PASS|FAIL>",
  "fixtures_created": [
    ".qa/fixtures/setup-customer-id4.php",
    ".qa/fixtures/v3-duplicate-guard-payload.json",
    ".qa/fixtures/v4-scan-posts-payload.json"
  ]
}
```

### Step 13 — Append to NOTES.md
Append chronological entries for: fixture approach decisions, any deviations from this plan, and
V5–V7 outcome.

---

## Verification Ladder

| Check | Pass condition | Fail action |
|-------|----------------|-------------|
| Containers UP | All 3 services running | `./scripts/sf smoke` then retry |
| ACB tables exist | `wp_acb_customers` non-null | Re-run `create_tables()` |
| V8a customer check | Error code ≠ `acb_customer_invalid` | Re-inspect customer row |
| V8b version gate | `v8_gate=PASS` | Re-inspect `enforce_min_connector_version` |
| V4 postA found + score | `postA_found=yes`, `postA_score_int=yes` | Check word_count ≥ 200 in fixture |
| V4 postB absent | `postB_present=no` | Fix Post B excerpt to match FAQ pattern |
| V3 first run | `created1 ≥ 1` | Debug payload; check table exists; inspect `$wpdb->last_error` |
| V3 second run | `created2 = 0` | Inspect `is_duplicate` closure query |

---

## Risks / Rollback

| Risk | Likelihood | Mitigation |
|------|-----------|------------|
| Customer id=4 already exists but unpaired/malformed | Medium (Gemini discovery flagged) | Fixture script detects existing row and UPSERTs all required fields; reports `repaired` |
| `wp_acb_customers` table absent | Medium | Step 2 calls `create_tables()` before INSERT |
| V3 suggestion title "" after sanitize | Low | Fixture uses "QA Post" (7 chars) |
| V4 Post B freshness changes with calendar date | Low | If 2026-04-01 is no longer <6 months, use `date('Y-m-d', strtotime('-2 months'))` inline |
| V5–V7 require HTTP admin session | Medium | Mark DEFERRED with command output as evidence |
| Docker volume reset between runs | Low | Step 2 guards re-initialization |

**Rollback**: all changes are new files under `.qa/fixtures/` and run-folder artifacts. No source
file is modified. Rollback = delete the three fixture files; run-folder artifacts are append-only.
No `git revert` of source code is needed.

---

## Approval Checkpoint

- Plan approved: **no**
- Active writer: **unset**

Codex executes only after:
1. Human reviews this PLAN.md
2. `sf approve-plan latest` is run
3. `sf lock-writer codex latest` is active

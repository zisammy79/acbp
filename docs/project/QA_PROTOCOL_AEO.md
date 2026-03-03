# QA_PROTOCOL_AEO.md
# AEO Lifecycle — QA Pass/Fail Protocol

**Branch**: release/v2.1.0-qa-ready
**Protocol date**: 2026-03-03
**Companion**: `docs/project/PLAN_AEO_LIFECYCLE.md`
**Evidence format**: Each PASS must be accompanied by the specified screenshot, CLI output, or log snippet appended to `QA_REPORT.md`.

---

## Evidence Format

For each check, append a block to `QA_REPORT.md` in this format:

```
### QA-[N] <check name>
- Increment: INC-N
- Date: YYYY-MM-DD
- Tester: <name or "automated">
- Result: PASS | FAIL
- Evidence:
  [CLI output / screenshot path / log excerpt]
- Notes: <optional>
```

A FAIL blocks Stage C progress for the affected increment. No skips permitted.

---

## §1 — Discovery Dashboard Behaviors

### QA-1.1 Discovery tab is default Optimizer landing

**Steps:**
1. Navigate to `wp-admin/admin.php?page=acb-optimizer` (no `subtab` parameter).
2. Observe which tab is active.

**PASS**: Page renders with Discovery (gaps) subtab active. URL in browser shows no manual
subtab override. "AEO Overview" tab is visible but not active.

**FAIL**: Any other tab is default, or page shows 404/white screen.

**Evidence required**: Screenshot of full Optimizer page showing active tab highlight on Discovery.

---

### QA-1.2 Pill/tag keyword add

**Steps:**
1. Navigate to Discovery tab.
2. Click the keyword input field. Type `answer engine optimization`. Press Enter.
3. Observe pill creation.
4. Type `llm seo`, press comma.
5. Observe second pill.

**PASS**: Both pills render with × remove button. Hidden textarea value contains both
keywords (comma-separated or newline-separated matching the parse rule).

**FAIL**: Pills do not appear, or textarea not updated.

**Evidence required**: Screenshot of pills rendered + browser DevTools showing hidden textarea value.

---

### QA-1.3 Pill/tag keyword remove

**Steps:**
1. With pills from QA-1.2, click the × on `llm seo`.
2. Observe pill removal.

**PASS**: `llm seo` pill removed. `answer engine optimization` pill remains. Textarea updated.

**FAIL**: Wrong pill removed, or textarea not updated.

---

### QA-1.4 Keywords saved persistently

**Steps:**
1. With pills from QA-1.2 (after removing `llm seo`), click "Save Keywords".
2. Navigate away; return to Discovery tab.

**PASS**:
```bash
wp eval 'echo get_option("acb_settings")["targeted_llm_keywords"] ?? "MISSING";'
# Expected output contains: answer engine optimization
```

**FAIL**: Option missing or different from what was entered.

**Evidence required**: CLI output of the `wp eval` command.

---

### QA-1.5 Async dashboard stats load (skeleton → real)

**Steps:**
1. Open Discovery tab with browser DevTools Network tab open.
2. Observe page load.
3. Wait up to 8 s.

**PASS**:
- On load: stat cells show shimmer/skeleton placeholders.
- Within 8 s: stat cells replaced with numeric values (Readiness %, Posts Scored, etc.).
- Network tab shows POST to `admin-ajax.php` with `action=acb_load_dashboard_metrics`.
- Response is valid JSON with `{readiness, posts_scored, posts_with_schema, avg_score}`.

**FAIL**: Stats never load (skeleton persists beyond 8 s) or page throws JS error.
Acceptable: stats show `—` if server AJAX returns no data (not a FAIL).

**Evidence required**: Network tab screenshot showing the AJAX call + 200 response.

---

### QA-1.6 Async keyword metrics load (skeleton cells → real)

**Steps:**
1. Ensure targeted keywords list is non-empty (from QA-1.4).
2. Open Discovery tab; observe strategy table Volume/Trend/Competition columns.
3. Wait up to 8 s.

**PASS**:
- On load: Volume/Trend/Competition cells show `—` placeholder (skeleton state).
- AJAX call to `acb_load_keyword_metrics` fires with keyword list as POST param.
- Cells update with values OR remain `—` if metrics unavailable (Google Ads unconfigured).
- No JS error thrown.

**FAIL**: JS error prevents table from rendering, or skeleton cells remain while AJAX call errors out with non-200.

**Evidence required**: Network tab screenshot showing `acb_load_keyword_metrics` request/response.

---

## §2 — Crawler Behaviors

### QA-2.1 Scan trigger is non-blocking

**Steps:**
1. Navigate to Discovery tab.
2. Open browser DevTools Network tab.
3. Click "Scan Content".

**PASS**: HTTP response from `acb_scan_existing_content` returns in < 2 s with JSON
`{state: 'running', offset: 0, total: N, pct: 0}`.

**FAIL**: Response takes > 5 s (indicates synchronous scan still running inline).

**Evidence required**: Network tab timing screenshot for the scan trigger request.

---

### QA-2.2 Scan progress bar increments

**Steps:**
1. With a site that has ≥20 published posts.
2. Trigger scan from Discovery tab.
3. Watch progress bar for 30 s.

**PASS**: Progress bar increments (pct increases) on successive polls. Poll interval ≈ 3 s.

**FAIL**: Progress bar frozen at 0% for > 15 s after trigger.

Note: On low-traffic test sites without real WP-Cron, use:
```bash
wp cron event run acb_background_crawl
```
Then observe status via:
```bash
wp option get acb_crawl_status --format=json
```

**Evidence required**: CLI output of `acb_crawl_status` option at start and mid-scan.

---

### QA-2.3 Scan completes; audit table populated

**Steps:**
1. Run a full scan to completion.

**PASS**:
```bash
wp option get acb_crawl_status --format=json
# Expected: {"state":"complete", ...}

wp db query "SELECT COUNT(*) as c FROM $(wp eval 'global $wpdb; echo $wpdb->prefix;')acb_aeo_audits WHERE target_keyword != ''"
# Expected: c > 0 (if targeted keywords match post content)

wp db query "SELECT COUNT(*) as c FROM $(wp eval 'global $wpdb; echo $wpdb->prefix;')acb_aeo_audits WHERE target_keyword = ''"
# Expected: c > 0 (general rows per post)
```

**FAIL**: Table empty after scan, or `state` never reaches `complete`.

**Evidence required**: Both `wp db query` outputs.

---

### QA-2.4 Lifecycle filtering: IN_REVIEW posts excluded from scan

**Steps:**
1. Create a test post:
```bash
wp post create --post_title="Crawler filter test" --post_status=draft --post_type=post
# Note the post_id returned
wp post meta update <post_id> _acbp_lifecycle_stage 2
```
2. Run a full scan batch.
3. Check audit table for this post.

**PASS**:
```bash
wp db query "SELECT COUNT(*) as c FROM {prefix}acb_aeo_audits WHERE post_id = <post_id>"
# Expected: 0 (excluded by lifecycle filter)
```

**FAIL**: Audit row created for the IN_REVIEW post.

**Evidence required**: `wp db query` showing 0 rows for the test post.

---

### QA-2.5 Keyword-specific rows: one row per (post_id, keyword) that matches content

**Steps:**
1. Set targeted keywords to include a keyword known to appear in a specific published post.
2. Run a scan.

**PASS**:
```bash
wp db query "SELECT post_id, target_keyword, aeo_score, keyword_in_headings, keyword_in_intro
             FROM {prefix}acb_aeo_audits
             WHERE target_keyword = '<your_keyword>' AND post_id = <known_post_id>"
# Expected: 1 row with aeo_score, keyword_in_headings, keyword_in_intro set
```

Also verify: a keyword NOT in that post's content produces no row:
```bash
wp db query "SELECT COUNT(*) FROM {prefix}acb_aeo_audits
             WHERE post_id = <known_post_id> AND target_keyword = '<keyword_not_in_content>'"
# Expected: 0
```

**FAIL**: Rows created for keywords not present in content, or no rows created for matches.

**Evidence required**: Both query outputs.

---

### QA-2.6 Stage DISCOVERED set by crawler

**Steps:**
1. Find a published post with no `_acbp_lifecycle_stage` meta:
```bash
wp post meta get <published_post_with_no_stage> _acbp_lifecycle_stage
# Expected: (empty)
```
2. Run a scan batch covering that post.
3. Check meta again.

**PASS**:
```bash
wp post meta get <post_id> _acbp_lifecycle_stage
# Expected: 0
```

**FAIL**: Meta not written, or written with value other than 0.

**Evidence required**: Before/after `wp post meta get` outputs.

---

### QA-2.7 Cancel scan

**Steps:**
1. Trigger a scan on a large dataset.
2. Immediately click "Cancel Scan".

**PASS**:
```bash
wp option get acb_crawl_status --format=json
# Expected: {"state":"cancelled", ...}
```
No further cron events scheduled for `acb_background_crawl`:
```bash
wp eval 'echo wp_next_scheduled("acb_background_crawl") ? "STILL SCHEDULED" : "CLEARED";'
# Expected: CLEARED
```

**FAIL**: Status not updated, or cron event persists.

---

## §3 — Strategy Labeling Correctness

### QA-3.1 "Generate New" label (no audit row)

**Steps:**
1. Set a targeted keyword that has zero rows in `acb_aeo_audits`.
2. Navigate to Discovery tab; observe strategy table.

**PASS**: Row shows "Generate New" label (orange/gray badge). Action link points to ACB
wizard pre-filled with keyword.

**FAIL**: Any other label shown for a keyword with no audit rows.

**Evidence required**: Screenshot of strategy table row + SQL confirming 0 rows:
```bash
wp db query "SELECT COUNT(*) FROM {prefix}acb_aeo_audits WHERE target_keyword = '<kw>'"
```

---

### QA-3.2 "Optimize Existing" label (aeo_score < 60)

**Steps:**
1. Insert a known row:
```bash
wp db query "INSERT INTO {prefix}acb_aeo_audits
  (post_id, aeo_score, target_keyword, last_scanned) VALUES
  (1, 45, 'optimize test kw', NOW())"
```
2. Add `optimize test kw` to targeted keywords list.
3. Navigate to Discovery tab.

**PASS**: Row shows "Optimize Existing" label (amber badge). Action link points to edit
URL for post_id 1.
```bash
wp post meta get 1 _acbp_lifecycle_stage
# Expected: 1 (RECOMMENDED, if prior stage was 0 or not set)
```

**FAIL**: Wrong label, or lifecycle stage not advanced to 1.

**Evidence required**: Screenshot of label + `wp post meta get` output.

---

### QA-3.3 "Well Optimized" label (aeo_score >= 60)

**Steps:**
1. Insert a known row:
```bash
wp db query "INSERT INTO {prefix}acb_aeo_audits
  (post_id, aeo_score, target_keyword, last_scanned) VALUES
  (1, 72, 'optimized test kw', NOW())"
```
2. Add `optimized test kw` to targeted keywords list.
3. Navigate to Discovery tab.

**PASS**: Row shows "Well Optimized" label (green badge). No action link needed.

**FAIL**: Wrong label shown.

**Evidence required**: Screenshot of label + confirming `aeo_score = 72` in DB.

---

### QA-3.4 Label determinism (reproducible from DB state)

**Steps:**
1. Note current DB row for a keyword.
2. Reload Discovery tab 3 times.

**PASS**: Label is identical on all 3 reloads. No randomness, no LLM calls during label render.

**FAIL**: Label differs between reloads, or a network call to an LLM endpoint is observed during label render.

**Evidence required**: DevTools Network tab screenshot confirming no LLM API calls during page load.

---

### QA-3.5 Multi-post keyword: highest score wins

**Steps:**
1. Insert two rows for the same keyword, different posts:
```bash
wp db query "INSERT INTO {prefix}acb_aeo_audits
  (post_id, aeo_score, target_keyword, last_scanned) VALUES
  (10, 40, 'multi test kw', NOW()),
  (20, 75, 'multi test kw', NOW())"
```
2. Navigate to Discovery tab.

**PASS**: Label shows "Well Optimized" (because max score = 75 ≥ 60). Action references post 20.

**FAIL**: Label shows "Optimize Existing" (incorrectly using min score), or wrong post linked.

---

## §4 — Critique/Improve Flow

### QA-4.1 Critique result has exactly 3 improvements

**Steps:**
1. Run Quick Generate to create a new post.
2. Check post meta:

**PASS**:
```bash
wp post meta get <new_post_id> _acb_critique_result
# Expected: valid JSON with keys "score" (int) and "improvements" (array of length 3)

wp eval '
$r = json_decode(get_post_meta(<new_post_id>, "_acb_critique_result", true), true);
echo count($r["improvements"] ?? []) === 3 ? "PASS: 3 improvements\n" : "FAIL: " . count($r["improvements"] ?? []) . "\n";
echo isset($r["score"]) && is_int($r["score"]) ? "PASS: score is int\n" : "FAIL: score\n";
'
```

**FAIL**: `improvements` array has ≠ 3 elements, or `score` is not an integer 0–100.

**Evidence required**: `wp eval` output.

---

### QA-4.2 Critique panel renders in Review Queue

**Steps:**
1. Open Review Queue for a post with `_acb_critique_result` meta set (from QA-4.1).
2. Observe post card.

**PASS**:
- Score badge visible (green/amber/red per threshold).
- Exactly 3 checkbox items visible, all checked by default.
- "Apply Improvements" button visible.
- "Confirm & Proceed" button visible.

**FAIL**: Panel absent, fewer than 3 checkboxes, or buttons missing.

**Evidence required**: Screenshot of full critique panel in Review Queue.

---

### QA-4.3 Apply Improvements uses only selected checkboxes

**Steps:**
1. In Review Queue for a post with critique, uncheck improvement #2 (middle checkbox).
2. Click "Apply Improvements".
3. Observe AJAX request in DevTools.

**PASS**:
- POST to `acb_apply_improvements` contains `improvements[]=0` and `improvements[]=2` (indices 0 and 2 only).
- Response returns `{success: true, preview: "..."}`.
- Preview text updates inline in the card.
- `_acbp_lifecycle_stage` remains 2:
```bash
wp post meta get <post_id> _acbp_lifecycle_stage
# Expected: 2
```

**FAIL**: All 3 improvements sent despite one unchecked, or lifecycle stage changed.

**Evidence required**: DevTools POST body screenshot + `wp post meta get` output.

---

### QA-4.4 Confirm & Proceed publishes post and advances lifecycle

**Steps:**
1. Click "Confirm & Proceed" on a post with `_acbp_lifecycle_stage = 2`.

**PASS**:
```bash
wp post get <post_id> --field=post_status
# Expected: publish

wp post meta get <post_id> _acbp_lifecycle_stage
# Expected: 3
```
- "Published!" notice appears in card.
- Both buttons become disabled.

**FAIL**: Post status not `publish`, or stage not 3.

**Evidence required**: `wp post get` + `wp post meta get` outputs.

---

### QA-4.5 Confirm & Proceed buttons disabled after publish

**Steps:**
1. After QA-4.4, reload Review Queue. Find the now-published post (if still shown).

**PASS**: Both "Apply Improvements" and "Confirm & Proceed" buttons are `disabled` or absent.

**FAIL**: Buttons remain active on an already-published post.

---

### QA-4.6 Auto-improve OFF by default

**Steps:**
1. Verify setting:
```bash
wp eval 'echo get_option("acb_settings")["enable_auto_improve"] ?? "NOT SET";'
# Expected: NOT SET or empty (falsy)
```
2. Run Quick Generate. Check meta:
```bash
wp post meta get <new_post_id> _acb_improvements_applied
# Expected: 0
```

**PASS**: Both checks above confirm auto-improve did not run.

**FAIL**: `_acb_improvements_applied = 1` without explicitly enabling the setting.

---

## §5 — Promotion Pack Async Flow

### QA-5.1 Publish response is non-blocking (no LLM inline)

**Steps:**
1. Open DevTools Network tab.
2. Use "Confirm & Proceed" to publish a post (see QA-4.4).
3. Measure response time for the `acb_confirm_and_publish` AJAX call.

**PASS**: Response time < 2 s. No outbound call to LLM API endpoint visible in Network tab during this request.

**FAIL**: Response takes > 5 s, or LLM API call visible in same network waterfall.

**Evidence required**: Network tab waterfall screenshot with timing for `acb_confirm_and_publish`.

---

### QA-5.2 Pending status set immediately after publish

**Steps:**
1. Immediately after publish (QA-5.1), before cron fires:

**PASS**:
```bash
wp post meta get <post_id> _acb_promotion_pack_generated
# Expected: pending
```
And no `_acb_promotion_pack` meta yet:
```bash
wp post meta get <post_id> _acb_promotion_pack
# Expected: (empty)
```

**FAIL**: Status is not `pending`, or pack meta already populated (would mean inline LLM ran).

**Evidence required**: Both `wp post meta get` outputs with timestamps.

---

### QA-5.3 Cron callback generates snippets (success path)

**Steps:**
1. Manually fire the cron callback:
```bash
wp cron event run acb_generate_promotion_pack --due-now
# or: wp eval 'ACB_Promotion_Pack::instance()->generate_pack(<post_id>);'
```
2. Check results:

**PASS**:
```bash
wp post meta get <post_id> _acb_promotion_pack_generated
# Expected: 1

wp post meta get <post_id> _acb_promotion_pack --format=json
# Expected: JSON array with ≥1 snippet objects, each having network + text keys
```

**FAIL**: Status remains `pending` or set to `failed` without log entry.

**Evidence required**: `wp post meta get` outputs + `wp eval 'print_r(json_decode(get_post_meta(<post_id>, "_acb_promotion_pack", true), true));'`.

---

### QA-5.4 Failed path sets 'failed' status

**Steps:**
1. Temporarily break LLM configuration (e.g., set invalid API key).
2. Fire cron callback for a post:
```bash
wp eval 'ACB_Promotion_Pack::instance()->generate_pack(<post_id>);'
```

**PASS**:
```bash
wp post meta get <post_id> _acb_promotion_pack_generated
# Expected: failed

# Log entry present:
wp eval 'print_r(get_option("acb_log", []));' | grep "promotion"
# or check debug.log for acb_log output
```

**FAIL**: Status left as `pending`, or exception not caught (PHP fatal).

**Evidence required**: `wp post meta get` output + log evidence.

---

### QA-5.5 Promotion Pack page shows correct states

**Steps:**
1. Create three test posts: one `pending`, one `failed`, one with status `1`.
2. Navigate to Optimizer > Promotion Pack.

**PASS**:
- `pending` post: "Generating…" spinner row visible; no snippet cards.
- `failed` post: error notice visible; "Regenerate" button present; no snippet cards.
- Successful post (status `1`): snippet cards visible with network badge + textarea +
  copy button + char count.

**FAIL**: Any state shows wrong UI, or page throws error.

**Evidence required**: Screenshot showing all three states on the Promotion Pack page.

---

### QA-5.6 Regenerate re-queues cron job

**Steps:**
1. On a `failed` post in Promotion Pack page, click "Regenerate".

**PASS**:
- Row HTML updates to "Generating…" spinner.
- Meta resets:
```bash
wp post meta get <post_id> _acb_promotion_pack_generated
# Expected: pending
```
- Cron event scheduled:
```bash
wp eval 'echo wp_next_scheduled("acb_generate_promotion_pack", [<post_id>]) ? "SCHEDULED" : "NOT";'
# Expected: SCHEDULED
```

**FAIL**: Status not reset to `pending`, or cron event not scheduled.

**Evidence required**: `wp post meta get` + `wp eval` cron check.

---

### QA-5.7 Copy button writes to clipboard

**Steps:**
1. On a successful post in Promotion Pack page, click the copy button for a snippet.

**PASS**: "Copied!" flash message appears for ≈ 2 s. Browser clipboard contains the
snippet text (paste into a text editor to verify).

**FAIL**: No feedback, or clipboard empty.

---

### QA-5.8 No duplicate scheduled jobs

**Steps:**
1. Click "Regenerate" twice in quick succession on the same post.

**PASS**:
```bash
wp eval '
$jobs = _get_cron_array();
$count = 0;
foreach ($jobs as $timestamp => $hooks) {
    if (isset($hooks["acb_generate_promotion_pack"])) {
        foreach ($hooks["acb_generate_promotion_pack"] as $key => $data) {
            if (in_array(<post_id>, $data["args"] ?? [])) $count++;
        }
    }
}
echo "Scheduled count: $count\n";
'
# Expected: 1
```

**FAIL**: Two or more scheduled events for the same `post_id`.

---

## §6 — Lifecycle Transitions and Invariants

### QA-6.1 Full lifecycle walkthrough

**Steps**: Run the following sequence and verify stage at each step.

```bash
# 1. Create a test post directly (no stage)
wp post create --post_title="Lifecycle test" --post_status=draft --post_type=post
# Note <pid>

# 2. Crawl touches it → DISCOVERED
wp eval 'ACB_Lifecycle::init_stage(<pid>, ACB_Lifecycle::STAGE_DISCOVERED);'
wp post meta get <pid> _acbp_lifecycle_stage  # Expected: 0

# 3. Strategy table "Optimize Existing" → RECOMMENDED
wp eval 'ACB_Lifecycle::set_stage(<pid>, ACB_Lifecycle::STAGE_RECOMMENDED);'
wp post meta get <pid> _acbp_lifecycle_stage  # Expected: 1

# 4. ACB draft created → IN_REVIEW (reset to simulate)
wp eval 'update_post_meta(<pid>, "_acbp_lifecycle_stage", 1);
         ACB_Lifecycle::set_stage(<pid>, ACB_Lifecycle::STAGE_IN_REVIEW);'
wp post meta get <pid> _acbp_lifecycle_stage  # Expected: 2

# 5. Publish → PUBLISHED
wp publish post <pid>
wp post meta get <pid> _acbp_lifecycle_stage  # Expected: 3

wp post delete <pid> --force
```

**PASS**: All 4 stage values match expectations at each step.

**FAIL**: Any stage mismatch.

**Evidence required**: Each `wp post meta get` output.

---

### QA-6.2 Invalid transitions are blocked

**Steps**:
```bash
# Set up post at stage 0
wp post create --post_title="Transition block test" --post_status=draft
wp eval 'ACB_Lifecycle::init_stage(<pid>, ACB_Lifecycle::STAGE_DISCOVERED);'

# Attempt to skip to PUBLISHED (0 → 3, not allowed)
wp eval 'ACB_Lifecycle::set_stage(<pid>, ACB_Lifecycle::STAGE_PUBLISHED);'
wp post meta get <pid> _acbp_lifecycle_stage
# Expected: 0 (unchanged)

# Attempt backward (0 → 3, then try 3 → 0)
wp eval '
ACB_Lifecycle::set_stage(<pid>, ACB_Lifecycle::STAGE_RECOMMENDED); // 0→1
ACB_Lifecycle::set_stage(<pid>, ACB_Lifecycle::STAGE_IN_REVIEW);   // 1→2
ACB_Lifecycle::set_stage(<pid>, ACB_Lifecycle::STAGE_PUBLISHED);   // 2→3
ACB_Lifecycle::set_stage(<pid>, ACB_Lifecycle::STAGE_RECOMMENDED); // 3→1 (invalid)
echo ACB_Lifecycle::get_stage(<pid>); // Expected: 3
'
wp post delete <pid> --force
```

**PASS**: Stage remains 0 after skip attempt; stage remains 3 after backward attempt.

**FAIL**: Stage advances on an invalid transition.

**Evidence required**: `wp eval` outputs showing final stage values.

---

### QA-6.3 init_stage rejects second call on same post

**Steps**:
```bash
wp eval '
$pid = wp_insert_post(["post_title"=>"Init test","post_status"=>"draft"]);
ACB_Lifecycle::init_stage($pid, ACB_Lifecycle::STAGE_DISCOVERED);  // sets 0
ACB_Lifecycle::init_stage($pid, ACB_Lifecycle::STAGE_IN_REVIEW);   // should be ignored
$s = ACB_Lifecycle::get_stage($pid);
echo $s === 0 ? "PASS: init blocked second call\n" : "FAIL: stage=$s\n";
wp_delete_post($pid, true);
'
```

**PASS**: Stage remains 0 after second `init_stage` call.

**FAIL**: Stage changed to 2 by second call.

---

### QA-6.4 Non-ACB post publish does not gain lifecycle meta

**Steps**:
1. Create and publish a post manually (not via ACB pipeline):
```bash
wp post create --post_title="Non-ACB post" --post_status=publish --post_type=post
# Note <pid>
```

**PASS**:
```bash
wp post meta get <pid> _acbp_lifecycle_stage
# Expected: (empty / not set)
```

**FAIL**: Meta set on non-ACB post.

**Evidence required**: `wp post meta get` output confirming empty.

---

### QA-6.5 Stage values are exclusively 0–3 in database

After all increments implemented and several posts processed:

**PASS**:
```bash
wp db query "SELECT DISTINCT meta_value FROM $(wp eval 'global $wpdb; echo $wpdb->prefix;')postmeta
             WHERE meta_key = '_acbp_lifecycle_stage'"
# Expected: only rows with values 0, 1, 2, or 3 (and no nulls or other values)
```

**FAIL**: Any value outside {0, 1, 2, 3} found.

---

### QA-6.6 Lifecycle meta key spelling is exact

**PASS**:
```bash
wp db query "SELECT COUNT(*) as c FROM $(wp eval 'global $wpdb; echo $wpdb->prefix;')postmeta
             WHERE meta_key = '_acbp_lifecycle_stage'"
# Expected: c > 0

# No typo variants:
wp db query "SELECT DISTINCT meta_key FROM $(wp eval 'global $wpdb; echo $wpdb->prefix;')postmeta
             WHERE meta_key LIKE '%lifecycle%' OR meta_key LIKE '%acbp%'"
# Expected: only '_acbp_lifecycle_stage' in results
```

**FAIL**: Typo variants found (`_acb_lifecycle`, `_acbp_stage`, etc.).

---

## §7 — Security Spot Checks

### QA-7.1 All new AJAX endpoints require nonce + cap

For each new AJAX action added in INC-4 through INC-9:

| Action | Nonce key | Cap |
|--------|-----------|-----|
| `acb_scan_existing_content` | `acb_aeo_nonce` | `manage_options` |
| `acb_load_dashboard_metrics` | (localized nonce) | `manage_options` |
| `acb_load_keyword_metrics` | (localized nonce) | `manage_options` |
| `acb_apply_improvements` | `acb_improve_{post_id}` | `manage_options` |
| `acb_confirm_and_publish` | `acb_confirm_{post_id}` | `manage_options` |
| `acb_regenerate_promotion_pack` | `acb_promo_nonce` | `manage_options` |
| `acb_generate_promotion_pack_now` | `acb_promo_nonce` | `manage_options` |

**PASS for each**:
```bash
# Test without nonce (should die with -1 or 403):
curl -s -X POST "https://<site>/wp-admin/admin-ajax.php" \
  -d "action=<action_name>&post_id=1" | grep -E '"\-1"|"error"'
# Expected: error response
```

**FAIL**: AJAX handler responds with `{success:true}` without valid nonce.

---

### QA-7.2 No unescaped output in new HTML

**PASS**: Code review of all new PHP render methods confirms:
- Post titles, meta values, and user input rendered via `esc_html()` or `esc_attr()`.
- AJAX JSON values sanitized before storage; re-read and re-escaped on render.
- No `echo $_POST[...]` patterns in render methods.

**Automated check**:
```bash
grep -rn '<?php echo \$_\|echo.*\$_POST\|echo.*\$_GET' \
  includes/aeo/class-acb-discovery-dashboard.php \
  includes/aeo/class-acb-promotion-pack.php \
  includes/aeo/class-aeo-admin.php
# Expected: 0 results
```

**FAIL**: Any direct echo of unsanitized POST/GET data.

---

## §8 — Regression: Existing AEO Features

These checks ensure increments do not break existing AEO functionality.

### QA-8.1 AEO Overview tab still works

**PASS**: Navigate to `admin.php?page=acb-optimizer&subtab=dashboard` → Overview renders
with readiness score and existing widgets. No 404 or white screen.

### QA-8.2 Quality gate stale detection still fires

**PASS**: Edit a published post with `_acb_quality_score` → `_acb_quality_stale = 1` set
(from PLAN.md Phase 3, already implemented). Verify this still works after INC-5/INC-6.

### QA-8.3 Gap analyzer synchronous scan still accessible

**PASS**: Direct call to existing Gaps subtab (not Discovery):
`admin.php?page=acb-optimizer&subtab=gaps` now renders Discovery dashboard.
Old gap page accessible at `admin.php?page=acb-optimizer&subtab=content-gaps` (or
whichever subtab it moved to).

Note: if the old `render_content_gaps_page()` is no longer reachable via any subtab,
this is acceptable as long as GSC import sidebar is present in the Discovery dashboard.

### QA-8.4 Schema coverage % unchanged after INC-3

**PASS**: Schema coverage % shown in AEO Overview is identical before and after INC-3.
(INC-3 adds new checks to `compute_page_score()` but does NOT change
`get_canonical_schema_coverage()` or the Overview stats queries.)

---

## Evidence Appendix Template

Copy and fill in `QA_REPORT.md` for each check:

```markdown
### QA-[N] <Check Name>
- Increment: INC-N
- Date: YYYY-MM-DD HH:MM UTC
- Tester: <name>
- Environment: WP <version>, PHP <version>, ACB <version>, branch release/v2.1.0-qa-ready
- Result: PASS
- Evidence:
  ```
  <CLI output / log snippet>
  ```
  Screenshot: docs/screenshots/QA-[N]-<desc>.png
- Notes:
```

# PLAN_AEO_LIFECYCLE.md
# AEO Lifecycle — Stage B Implementation Plan

**Branch**: release/v2.1.0-qa-ready
**Plan date**: 2026-03-03
**Stage**: B (Plan) — Stage C (Implementation) requires explicit approval
**Source of truth**: Stage A deliverables + `docs/project/qa/STAGE_A_ANCHORS.md`
**Companion**: `docs/project/QA_PROTOCOL_AEO.md`

---

## Baseline (confirmed by Stage A)

| Surface | Count / Status |
|---------|---------------|
| wp_ajax actions | 22 |
| admin_post handlers | 31 |
| Transients | 9 (2 literal + 7 dynamic patterns) |
| Post meta keys | 36 unique (109 occurrences) |
| `_acbp_lifecycle_stage` | **NOT PRESENT** — must be introduced |
| `transition_post_status` hook | **NOT REGISTERED** — must be added |
| Custom DB tables | **NONE** — must create `{prefix}acb_aeo_audits` |

---

## Endpoint Totals

### Baseline (Stage A, confirmed)
| Surface | Count |
|---------|-------|
| `wp_ajax_acb_*` actions | 22 |
| `admin_post_acb_*` handlers | 31 |

### New endpoints added in Stage C (per increment)
| Increment | New `wp_ajax_acb_*` | New `admin_post_acb_*` | Notes |
|-----------|--------------------|-----------------------|-------|
| INC-0 | 0 | 0 | Hardens existing handlers only |
| INC-1–5 | 0 | 0 | No new public surfaces |
| INC-6 | `acb_load_dashboard_metrics`, `acb_load_keyword_metrics`, `acb_mark_recommended` | 0 | `acb_save_discovery_keywords` already in baseline-31 (aeo-admin.php L55) |
| INC-7 | 0 | 0 | Pipeline only |
| INC-8 | `acb_apply_improvements`, `acb_confirm_and_publish` | 0 | |
| INC-9 | `acb_regenerate_promotion_pack`, `acb_generate_promotion_pack_now` | 0 | |
| **Total new** | **7** | **0** | |

### Post-Stage-C totals
| Surface | Count |
|---------|-------|
| `wp_ajax_acb_*` actions | **29** |
| `admin_post_acb_*` handlers | **31** (unchanged) |

---

## Architecture Decisions (explicit)

### A1. Lifecycle stage introduction strategy

`_acbp_lifecycle_stage` does not exist today. There is no migration of old posts.
New posts and newly-crawled posts acquire the meta lazily:

| Source | Stage | Method | Called from |
|--------|-------|--------|-------------|
| Background crawler (published, no meta) | 0 DISCOVERED | `init_stage()` | `process_batch()` |
| Publisher agent at `wp_insert_post()` | 2 IN_REVIEW | `init_stage()` | `create_post()` after line 1136 |
| `transition_post_status` → publish | 3 PUBLISHED | `set_stage()` | new hook in `class-aeo-module.php` |
| User clicks "Optimize Existing" CTA | 1 RECOMMENDED | `set_stage()` | `ajax_mark_recommended()` handler (INC-6) |

**Stage writes on render are prohibited.** Page load and table rendering are read-only
operations. No `set_stage()` or `init_stage()` call may appear inside any render method,
template loop, or AJAX read endpoint.

`init_stage()` is the **only** path that writes without a prior-stage check (initial
state only; accepts 0 or 2). All other writes go through `set_stage()` which calls
`can_transition()` and logs + no-ops on invalid transitions.
Old published posts that are never crawled or generated retain no meta — they are
treated as non-ACB content and remain fully eligible for scanning.

### A2. Keyword-specific audit rows

Targeted keywords are read from `get_option('acb_settings')['targeted_llm_keywords']`
(a raw textarea string). Parse rule (applied once per `process_batch()` call):

```php
$raw   = get_option('acb_settings', [])['targeted_llm_keywords'] ?? '';
$terms = array_values( array_unique( array_filter(
    array_map( 'trim', preg_split( '/[\n,]+/', strtolower( $raw ) ) )
) ) );
```

For each post in a crawler batch, for each keyword in `$terms`:
1. `stripos( $post->post_content, $keyword ) === false` → skip (no row written).
2. Compute `$keyword_subscore` (H1/H2 presence + first-100-words presence, 0–10 pts).
3. Merge with general post checks into `$data` array.
4. `ACB_Audit_Table::upsert( $post->ID, $keyword, $data )`.

A `keyword = ''` row is also upserted per post with the general (keyword-agnostic)
score for overall health display. Strategy label resolution uses keyword-specific rows
only (`keyword != ''`).

### A3. Async engine choice

**Choice: native WP-Cron single events** (`wp_schedule_single_event`).

Rationale:
- Plugin already uses WP-Cron for `acb_generation_cron` (lines 1411, 1615, 2422, 2494
  of `autonomous-content-bot.php`).
- Zero new dependencies. Action Scheduler requires WooCommerce or standalone install.
- `WP_Background_Process` (Delicious Brains) is a third-party library not present.

**Failure modes and mitigations:**

| Failure | Mitigation |
|---------|-----------|
| Low-traffic site: cron never fires | Admin "Run Now" button in Discovery/Promotion Pack page that calls handler directly (AJAX, gated behind `manage_options`) |
| Batch throws exception | `try/catch` in `process_batch()`; mark status `failed`; log via `acb_log()` |
| Promotion LLM call fails | `_acb_promotion_pack_generated = 'failed'`; "Regenerate" re-queues |
| Server restart between batches | Status option `{state:'running', offset:N}` allows resume; next admin page load re-schedules if state is `running` and no `wp_next_scheduled` exists |

### A4. Duplicate-job prevention

**Crawler (`acb_background_crawl`):**
```php
// In schedule_crawl():
if ( ACB_Background_Crawler::is_running() ) { return; }
if ( wp_next_scheduled( self::CRON_HOOK ) ) { return; }
wp_schedule_single_event( time() + 5, self::CRON_HOOK );
update_option( self::STATUS_OPTION, ['state'=>'running','offset'=>0,'total'=>$n,'started'=>time()] );
```

**Promotion pack (`acb_generate_promotion_pack`):**
```php
// In on_publish():
$gen = get_post_meta( $post->ID, '_acb_promotion_pack_generated', true );
if ( $gen === '1' || $gen === 'pending' ) { return; }
if ( wp_next_scheduled( self::GENERATE_HOOK, [ $post->ID ] ) ) { return; }
update_post_meta( $post->ID, '_acb_promotion_pack_generated', 'pending' );
wp_schedule_single_event( time() + 5, self::GENERATE_HOOK, [ $post->ID ] );
```

Note: `wp_next_scheduled` accepts an `$args` array and matches per job instance,
so `acb_generate_promotion_pack` dedup is per-post.

---

## Increment List

| # | Name | Closes gaps | New files | Modified files |
|---|------|-------------|-----------|---------------|
| **INC-0** | **Security Normalization** | — | — | `class-aeo-admin.php`, `class-review-workflow.php`, `class-acb-content-cockpit.php`, `autonomous-content-bot.php` |
| INC-1 | Custom audit table | AC3 | `class-acb-audit-table.php` | `autonomous-content-bot.php`, `class-aeo-module.php` |
| INC-2 | Lifecycle class | AC8 | `class-acb-lifecycle.php` | `class-aeo-module.php` |
| INC-3 | Score enhancement | AC4 | — | `class-content-gap-analyzer.php` |
| INC-4 | Background crawler | AC2 | `class-acb-background-crawler.php` | `class-content-gap-analyzer.php`, `class-aeo-admin.php`, `class-aeo-module.php`, `admin.js` |
| INC-5 | Stage writes | AC8 (wire) | — | `class-wordpress-publisher-agent.php`, `class-aeo-module.php`, `class-review-workflow.php` |
| INC-6 | Discovery dashboard | AC1, AC5 | `class-acb-discovery-dashboard.php` | `class-acb-content-cockpit.php`, `class-aeo-admin.php`, `admin.css`, `admin.js` |
| INC-7 | Critique agent | AC6 (pipeline) | `class-content-critique-agent.php` | `class-content-state.php`, `class-orchestrator.php`, `class-wordpress-publisher-agent.php`, `autonomous-content-bot.php` |
| INC-8 | Review & Improve UI | AC6 (UI) | — | `class-aeo-admin.php`, `admin.js` |
| INC-9 | Promotion pack async | AC7 | `class-acb-promotion-pack.php` | `class-aeo-module.php`, `class-acb-content-cockpit.php`, `autonomous-content-bot.php`, `admin.css`, `admin.js` |

---

## INC-0: Security Normalization

### Objective
Audit all 31 `admin_post_acb_*` handlers and 22 `wp_ajax_acb_*` handlers for (a) missing
nonce checks, (b) missing capability checks, and (c) inconsistent check ordering. Retrofit
any gaps. Establish the canonical security template that all INC-1–INC-9 handlers must follow.
This increment adds no new endpoints and makes no feature changes.

### Scope boundary
Only security hardening of existing handlers. No logic changes. No UI changes except
adding missing `wp_nonce_field()` calls to forms whose corresponding handlers use
`check_admin_referer()`.

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-aeo-admin.php` | MODIFY (normalize ordering + form nonce fields) | ~20 |
| `includes/aeo/class-review-workflow.php` | MODIFY (normalize ordering; document review_capability) | ~5 |
| `includes/admin/class-acb-content-cockpit.php` | MODIFY (normalize ordering) | ~2 |
| `autonomous-content-bot.php` | MODIFY (normalize ordering) | ~3 |

### Audit methodology

Run these greps to produce the findings list before patching:

```bash
# 1. Find handlers where cap check appears BEFORE nonce check (inverted order)
grep -n "current_user_can" includes/aeo/class-aeo-admin.php \
  includes/aeo/class-review-workflow.php \
  includes/admin/class-acb-content-cockpit.php \
  autonomous-content-bot.php \
  | awk -F: '{print $1":"$2}' > /tmp/cap_lines.txt

grep -n "check_ajax_referer\|check_admin_referer\|wp_verify_nonce" \
  includes/aeo/class-aeo-admin.php \
  includes/aeo/class-review-workflow.php \
  includes/admin/class-acb-content-cockpit.php \
  autonomous-content-bot.php \
  | awk -F: '{print $1":"$2}' > /tmp/nonce_lines.txt
# Compare: any cap line that precedes its nearest nonce line within the same function = flag

# 2. Find admin_post forms missing wp_nonce_field
grep -n 'action.*admin_post_acb' includes/aeo/class-aeo-admin.php \
  | grep -oP 'value="[^"]+"' | sort -u > /tmp/post_actions.txt
# For each action found, search for its nonce_field call within the same form block
```

### Canonical security template (all new INC-1–INC-9 handlers must follow this)

```php
// wp_ajax_* handler:
public function ajax_my_handler(): void {
    check_ajax_referer( 'acb_my_nonce_action', 'nonce' );   // 1. nonce FIRST
    if ( ! current_user_can( 'manage_options' ) ) {         // 2. cap SECOND
        wp_send_json_error( [ 'message' => 'Permission denied.' ] );
        return;
    }
    // sanitize inputs, do work, return JSON
}

// admin_post_* handler:
public function handle_my_action(): void {
    check_admin_referer( 'acb_my_nonce_action' );           // 1. nonce FIRST
    if ( ! current_user_can( 'manage_options' ) ) {         // 2. cap SECOND
        wp_die( esc_html__( 'Unauthorized.', 'autonomous-content-bot' ) );
    }
    // sanitize inputs, do work, redirect
}

// Corresponding form must include:
wp_nonce_field( 'acb_my_nonce_action' );
```

### Normalization changes

**Order normalization** — for every handler where `current_user_can()` currently precedes
the nonce check, swap the order so nonce runs first. This applies to:
- `class-aeo-admin.php`: handlers where cap appears before `check_admin_referer()` (e.g.
  `handle_import_gsc_queries()`, `handle_clear_gsc_queries()`, `handle_save_discovery_keywords()`,
  and others sharing this pattern — exact list from grep audit above).
- `class-review-workflow.php`: cap check (`$this->settings['review_capability']`) before
  nonce check pattern in `handle_approve_post()`, `handle_reject_post()`,
  `handle_request_revision()`.

**`review_capability` hardening** — The configurable `review_capability` defaults to
`'edit_others_posts'` (line 96). This is a legitimate WP capability. Add a guard in the
constructor to prevent it being set below editor level:
```php
$cap = $settings['review_capability'] ?? 'edit_others_posts';
// Disallow caps weaker than editor on safety grounds
$allowed_caps = ['edit_others_posts', 'manage_options', 'publish_posts'];
$this->settings['review_capability'] = in_array($cap, $allowed_caps, true)
    ? $cap : 'edit_others_posts';
```

**Form nonce fields** — Verify every form whose `action` value resolves to an
`admin_post_acb_*` handler includes `wp_nonce_field('acb_XXX')` where `acb_XXX` matches
the string expected by `check_admin_referer('acb_XXX')` in the handler. Patch any missing.

### Data changes
None. No new options, meta keys, or tables.

### Verification

```bash
php -l includes/aeo/class-aeo-admin.php
php -l includes/aeo/class-review-workflow.php
php -l includes/admin/class-acb-content-cockpit.php
php -l autonomous-content-bot.php

# Confirm nonce-before-cap order in patched files
# For each handler: nonce line number < cap line number within the same function
grep -n "check_ajax_referer\|check_admin_referer\|wp_verify_nonce\|current_user_can" \
  includes/aeo/class-aeo-admin.php | head -60
# Visual inspection: every check_*referer line should precede the nearest current_user_can
```

Manual QA (see QA_PROTOCOL_AEO.md §0):
- PASS: POST to any `admin_post_acb_*` with no nonce → `wp_die()` fires (400/redirect).
- PASS: POST with valid nonce but from user without `manage_options` → denied.
- PASS: `ajax_quick_approve` and `ajax_quick_reject` in review-workflow still work for
  users with `edit_others_posts` (confirm `review_capability` default unchanged).

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| Swapping order breaks existing form submissions | Order swap is purely cosmetic — both calls must pass for handler to proceed |
| `review_capability` guard too restrictive | Allowed list includes the 3 most common use cases; expand if needed |

**Rollback**: Revert order swaps. All functionality is preserved; only check order changes.

---

## INC-1: Custom Audit Table

### Objective
Create the `{prefix}acb_aeo_audits` DB table and register creation/upgrade hooks.
All subsequent increments depend on this table.

### Scope boundary
Only creates the table utility class and wires `activate` + `admin_init` upgrade check.
No data is written yet.

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-acb-audit-table.php` | CREATE | ~120 |
| `autonomous-content-bot.php` | MODIFY (activate ~L2469, deactivate ~L2492) | ~8 |
| `includes/aeo/class-aeo-module.php` | MODIFY (`load_dependencies()` ~L94) | ~3 |

### Schema

```sql
CREATE TABLE {prefix}acb_aeo_audits (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  post_id         BIGINT UNSIGNED NOT NULL,
  aeo_score       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  target_keyword  VARCHAR(255) NOT NULL DEFAULT '',
  schema_present  TINYINT(1) NOT NULL DEFAULT 0,
  keyword_in_headings TINYINT(1) NOT NULL DEFAULT 0,
  keyword_in_intro TINYINT(1) NOT NULL DEFAULT 0,
  ae_format_score SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  last_scanned    DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
  raw_data        LONGTEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY post_keyword (post_id, target_keyword(191)),
  KEY idx_aeo_score (aeo_score),
  KEY idx_last_scanned (last_scanned)
) {charset_collate};
```

### Methods on `ACB_Audit_Table` (static)

- `create_table()` — runs `dbDelta`; idempotent; called on activate + upgrade check.
- `upsert( $post_id, $keyword, array $data )` — `INSERT ... ON DUPLICATE KEY UPDATE`.
- `get_by_post( $post_id )` — returns all rows for a post.
- `get_by_keyword( $keyword )` — returns all rows for a keyword.
- `delete_by_post( $post_id )` — bulk delete.
- `get_low_score_posts( $threshold = 60, $limit = 50 )` — for crawler prioritization.
- `table_exists()` — quick sanity check using `$wpdb->get_var`.

### Data changes
- New table `{prefix}acb_aeo_audits`.
- New option `acb_db_version` (value `'1.0'`).

### Uninstall behavior (explicit policy)

**Default: the audit table is NOT dropped on plugin deactivate or uninstall.**

Rationale: audit history is user data. Accidental deactivation (e.g. during a WP update)
must not destroy months of crawl data. The table is small (BIGINT + SMALLINT columns) and
poses no storage risk.

`deactivate()` only clears scheduled cron hooks — it does NOT drop the table or delete the
option.

**Optional manual cleanup** (if user wants a full wipe):
```sql
-- Run in phpMyAdmin or via WP-CLI:
DROP TABLE IF EXISTS {prefix}acb_aeo_audits;
DELETE FROM {prefix}options WHERE option_name = 'acb_db_version';
```
Or via WP-CLI:
```bash
wp db query "DROP TABLE IF EXISTS $(wp eval 'global $wpdb; echo $wpdb->prefix;')acb_aeo_audits"
wp option delete acb_db_version
```

A future uninstall hook (`register_uninstall_hook`) may offer an opt-in "Delete all ACB data"
checkbox — that is out of scope for Stage C.

### `autonomous-content-bot.php` changes
- `activate()` (~L2469): after `flush_rewrite_rules()` add:
  ```php
  ACB_Audit_Table::create_table();
  update_option( 'acb_db_version', '1.0' );
  ```
- `deactivate()` (~L2492): add:
  ```php
  wp_clear_scheduled_hook( 'acb_background_crawl' );
  wp_clear_scheduled_hook( 'acb_generate_promotion_pack' );
  ```
- `admin_init` hook (new, register in constructor): check `get_option('acb_db_version') !== '1.0'` → run `create_table()` + update option.

### `class-aeo-module.php` changes
- `load_dependencies()` (~L94): add before `class-aeo-admin.php`:
  ```php
  require_once $aeo_dir . 'class-acb-audit-table.php';
  ```

### Verification

```bash
# Syntax
php -l includes/aeo/class-acb-audit-table.php
php -l autonomous-content-bot.php
php -l includes/aeo/class-aeo-module.php

# Table creation (WP-CLI, run inside WP install)
wp plugin deactivate autonomous-content-bot && wp plugin activate autonomous-content-bot
wp db query "SHOW TABLES LIKE '$(wp eval 'global $wpdb; echo $wpdb->prefix;')acb_aeo_audits'" 2>/dev/null
# Expected: one row with table name

# Idempotency
wp eval 'ACB_Audit_Table::create_table(); echo "OK\n";'
# Expected: no errors, table still exists
```

Manual QA:
- PASS: Activate plugin → no PHP errors in `debug.log`.
- PASS: `acb_db_version` option = `'1.0'` in `wp_options`.
- PASS: Table columns match schema (verify via `DESCRIBE {prefix}acb_aeo_audits`).

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| `dbDelta` column mismatch on upgrade | `dbDelta` is additive-only; non-destructive |
| `charset_collate` undefined if called outside WP | Always called via WP admin/CLI |

**Rollback**: `wp db query "DROP TABLE IF EXISTS {prefix}acb_aeo_audits"` + delete
`acb_db_version` option + revert `autonomous-content-bot.php` and `class-aeo-module.php`.

---

## INC-2: Lifecycle Class

### Objective
Create `ACB_Lifecycle` with constants, transition table, `init_stage()` / `set_stage()` guards.
No stage is written to any post yet (that happens in INC-5).

### Scope boundary
Class creation and `class-aeo-module.php` require only.

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-acb-lifecycle.php` | CREATE | ~90 |
| `includes/aeo/class-aeo-module.php` | MODIFY (`load_dependencies()`) | ~2 |

### Constants + allowed transition matrix

```php
const META_KEY           = '_acbp_lifecycle_stage';
const STAGE_DISCOVERED   = 0;
const STAGE_RECOMMENDED  = 1;
const STAGE_IN_REVIEW    = 2;
const STAGE_PUBLISHED    = 3;

private static $transitions = [
    self::STAGE_DISCOVERED  => [ self::STAGE_RECOMMENDED ],
    self::STAGE_RECOMMENDED => [ self::STAGE_IN_REVIEW ],
    self::STAGE_IN_REVIEW   => [ self::STAGE_PUBLISHED ],
    self::STAGE_PUBLISHED   => [],
];
```

### Method contracts

**`init_stage( int $post_id, int $stage ): void`**
- Asserts `$stage` is `STAGE_DISCOVERED` (0) or `STAGE_IN_REVIEW` (2). Any other value:
  `acb_log('error', ...)` + return.
- Reads existing meta. If already set: `acb_log('warning', ...)` + return (no overwrite).
- Writes meta directly (`update_post_meta`). No `can_transition()` call.

**`set_stage( int $post_id, int $stage ): bool`**
- Reads current stage (`get_post_meta($post_id, self::META_KEY, true)`). Treats empty/absent as `null`.
- If `$current === null` and `$stage !== STAGE_DISCOVERED`: log + return `false`.
- Calls `can_transition( $current, $stage )`. If false: `acb_log('warning', ...)` + return `false`.
- Writes meta. Returns `true`.

**`can_transition( ?int $cur, int $target ): bool`**
- `$cur === null`: only `STAGE_DISCOVERED` is valid target.
- Otherwise: `in_array( $target, self::$transitions[$cur] ?? [] )`.

**`get_stage( int $post_id ): ?int`**
- Returns `(int) get_post_meta(...)` or `null` if meta absent.

**`is_crawl_eligible( int $post_id ): bool`**
- Returns `true` if `get_stage($post_id) !== STAGE_IN_REVIEW (2)`.
- Posts with no meta (null) return `true`.

**`get_stage_label( int $stage ): string`**
- Map: `[0=>'discovered', 1=>'recommended', 2=>'in-review', 3=>'published']`.
- Unknown stage: `'unknown'`.

### Data changes
- New post meta key `_acbp_lifecycle_stage` (written by INC-5). No data written in INC-2.

### Verification

```bash
php -l includes/aeo/class-acb-lifecycle.php
php -l includes/aeo/class-aeo-module.php

# Smoke test via wp eval
wp eval '
$pid = 99999;
ACB_Lifecycle::init_stage($pid, ACB_Lifecycle::STAGE_DISCOVERED);
$s = ACB_Lifecycle::get_stage($pid);
echo $s === 0 ? "PASS: init DISCOVERED\n" : "FAIL: got $s\n";
delete_post_meta($pid, ACB_Lifecycle::META_KEY);

ACB_Lifecycle::init_stage($pid, ACB_Lifecycle::STAGE_IN_REVIEW);
ACB_Lifecycle::set_stage($pid, ACB_Lifecycle::STAGE_PUBLISHED); // invalid — skip RECOMMENDED
$s2 = ACB_Lifecycle::get_stage($pid);
echo $s2 === 2 ? "PASS: no invalid skip\n" : "FAIL: skipped to $s2\n";
delete_post_meta($pid, ACB_Lifecycle::META_KEY);
'
```

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| Constants used before class loaded | `load_dependencies()` loads this before any consumer |

**Rollback**: Remove `require_once` from `class-aeo-module.php`; delete file.

---

## INC-3: Score Enhancement

### Objective
Add three new scoring checks to `compute_page_score()` while maintaining the 0–100 ceiling.
No breaking change to callers — adds an optional `$keyword = ''` parameter.

### Scope boundary
Only `class-content-gap-analyzer.php`. No DB writes in this increment.

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-content-gap-analyzer.php` | MODIFY (`compute_page_score()` ~L702) | ~55 |

### Score rebalance

| Check | Old weight | New weight | Notes |
|-------|-----------|-----------|-------|
| Word count | 20 | 15 | |
| Headings | 15 | 10 | |
| Quality score | 20 | 15 | |
| FAQ schema | 15 | 10 | |
| Freshness | 10 | 8 | |
| TL;DR | 10 | 7 | |
| Internal links | 10 | 8 | |
| **Schema/JSON-LD** (NEW) | — | **12** | |
| **Keyword in H1-H2 + first 100w** (NEW) | — | **10** | requires `$keyword` |
| **AE-friendly format** (NEW) | — | **5** | |
| **Total** | **100** | **100** | |

### New check implementations

**Schema/JSON-LD (12 pts):**
```php
$has_schema = (bool) get_post_meta( $post->ID, '_acb_schema_markup', true )
           || (bool) preg_match( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>/i', $content );
$score += $has_schema ? 12 : 0;
```

**Keyword in H1/H2 + first 100 words (10 pts, only if `$keyword !== ''`):**
```php
if ( $keyword !== '' ) {
    $kw_lower    = strtolower( $keyword );
    $h1h2_text   = '';
    preg_match_all( '/<h[12][^>]*>(.*?)<\/h[12]>/is', $content, $hm );
    foreach ( $hm[1] as $ht ) { $h1h2_text .= ' ' . wp_strip_all_tags( $ht ); }
    $words_100   = implode( ' ', array_slice(
        str_word_count( wp_strip_all_tags( $content ), 1 ), 0, 100
    ) );
    $score += ( stripos( $h1h2_text, $kw_lower ) !== false ) ? 5 : 0;
    $score += ( stripos( $words_100, $kw_lower ) !== false ) ? 5 : 0;
}
```

**AE-friendly format (5 pts):**
```php
// Short paragraphs: ≥3 paragraphs each ≤60 words → 2 pts
$paras     = preg_split( '/<\/?p[^>]*>/i', $content );
$short     = 0;
foreach ( $paras as $p ) {
    $wc = str_word_count( wp_strip_all_tags( $p ) );
    if ( $wc > 0 && $wc <= 60 ) { $short++; }
}
$score += ( $short >= 3 ) ? 2 : 0;
// Question headings: ≥2 H2/H3 ending with '?' → 3 pts; ≥1 → 1 pt
$q_headings = 0;
preg_match_all( '/<h[23][^>]*>(.*?)<\/h[23]>/is', $content, $qm );
foreach ( $qm[1] as $ht ) {
    if ( str_ends_with( trim( wp_strip_all_tags( $ht ) ), '?' ) ) { $q_headings++; }
}
$score += ( $q_headings >= 2 ) ? 3 : ( ( $q_headings >= 1 ) ? 1 : 0 );
```

### Signature change

```php
// Before:
public static function compute_page_score( WP_Post $post ): int

// After:
public static function compute_page_score( WP_Post $post, string $keyword = '' ): int
```

All existing callers pass no `$keyword` — behavior is unchanged for them.
`keyword_subscore` check scores 0 when `$keyword === ''`.

### Verification

```bash
php -l includes/aeo/class-content-gap-analyzer.php

# Score invariant: always 0-100
wp eval '
$post = get_post( <any_post_id> );
$s    = ACB_Content_Gap_Analyzer::compute_page_score( $post );
echo ( $s >= 0 && $s <= 100 ) ? "PASS: $s\n" : "FAIL: $s\n";
$s2   = ACB_Content_Gap_Analyzer::compute_page_score( $post, "test keyword" );
echo ( $s2 >= 0 && $s2 <= 100 ) ? "PASS keyword: $s2\n" : "FAIL keyword: $s2\n";
'
```

Manual QA:
- PASS: Post with inline `<script type="application/ld+json">` scores 12 pts for schema.
- PASS: Post with keyword in H1 scores 5 pts for that check (not 0).
- PASS: Existing callers return same or higher score (rebalance may shift values; no caller
  contract requires a specific score).

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| `str_ends_with` requires PHP 8.0 (why this was ever a concern) | Plugin floor is PHP 8.2+, already above the 8.0 minimum — `str_ends_with` is safe to use natively; no version check or `substr()` workaround needed |
| Score inflation on high-quality posts | `min(100, $score)` already present at end of function |

**Rollback**: Revert `compute_page_score()` to previous body. No data written.

---

## INC-4: Background Crawler

### Objective
Replace the synchronous `scan_existing_content()` path with an async WP-Cron batch
crawl that writes to `acb_aeo_audits`. Crawler respects lifecycle filtering and writes
per-keyword audit rows.

### Scope boundary
New crawler class; refactor AJAX handler for scan; JS polling. Does NOT change the
synchronous scoring logic (that's INC-3). `scan_existing_content()` is preserved for
non-crawler callers (its transient cache is still set — this is a coexistence, not
a removal).

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-acb-background-crawler.php` | CREATE | ~160 |
| `includes/aeo/class-content-gap-analyzer.php` | MODIFY (add `meta_query` to scan loop, ~L591) | ~15 |
| `includes/aeo/class-aeo-admin.php` | MODIFY (refactor `ajax_scan_existing_content()` ~L4841) | ~30 |
| `includes/aeo/class-aeo-module.php` | MODIFY (require + register cron + init) | ~8 |
| `assets/js/admin.js` | MODIFY (polling scan handler ~L342) | ~40 |

### `ACB_Background_Crawler` class design

**Constants:**
```php
const CRON_HOOK    = 'acb_background_crawl';
const BATCH_SIZE   = 10;
const STATUS_OPTION = 'acb_crawl_status';
```

**`schedule_crawl(): void`**
- Dedup guard: `if ( self::is_running() || wp_next_scheduled( self::CRON_HOOK ) ) return;`
- Count total eligible posts (same query as `process_batch`, `COUNT(*)` only).
- `update_option( STATUS_OPTION, ['state'=>'running','offset'=>0,'total'=>$n,'started'=>time()] )`.
- `wp_schedule_single_event( time() + 5, self::CRON_HOOK )`.

**`process_batch(): void`**
```
1. Read status option → get $offset.
2. Load targeted keywords from acb_settings (parse rule from A2).
3. get_posts([
     'post_type'      => ['post','page'],
     'post_status'    => 'publish',
     'posts_per_page' => BATCH_SIZE,
     'offset'         => $offset,
     'meta_query'     => [
       'relation' => 'OR',
       ['key' => ACB_Lifecycle::META_KEY, 'compare' => 'NOT EXISTS'],
       ['key' => ACB_Lifecycle::META_KEY, 'value' => ACB_Lifecycle::STAGE_IN_REVIEW,
        'compare' => '!=', 'type' => 'NUMERIC'],
     ],
   ]).
4. For each $post:
   a. If ACB_Lifecycle::get_stage($post->ID) === null:
        ACB_Lifecycle::init_stage($post->ID, ACB_Lifecycle::STAGE_DISCOVERED).
   b. $general_data = compute_general_scores($post).
   c. ACB_Audit_Table::upsert($post->ID, '', $general_data).
   d. For each $keyword in $terms:
        if stripos($post->post_content, $keyword) === false → continue.
        $kw_score = compute_keyword_subscore($post->post_content, $keyword).
        $kw_data  = array_merge($general_data, ['keyword_in_headings'=>..., 'keyword_in_intro'=>...,
                      'aeo_score' => $general_data['base_score'] + $kw_score]).
        ACB_Audit_Table::upsert($post->ID, $keyword, $kw_data).
5. $new_offset = $offset + BATCH_SIZE.
6. If $new_offset < $total:
     update status['offset'] = $new_offset.
     wp_schedule_single_event(time()+5, self::CRON_HOOK).
   Else:
     update status['state'] = 'complete'.
```

Private helpers:
- `compute_general_scores( WP_Post $post ): array` — calls `ACB_Content_Gap_Analyzer::compute_page_score($post)` and extracts schema/AE-format sub-flags.
- `compute_keyword_subscore( string $content, string $keyword ): int` — runs the keyword check from INC-3 (0–10 pts).

**`cancel_crawl(): void`** — `wp_clear_scheduled_hook(self::CRON_HOOK)` + status `'cancelled'`.

**`get_status(): array`** — returns option; adds `pct` key: `(int)($offset/$total*100)`.

**`is_running(): bool`** — `get_option(STATUS_OPTION)['state'] === 'running'`.

**`run_now(): void`** — calls `process_batch()` directly (for admin AJAX "run now" fallback).

### `class-content-gap-analyzer.php` changes
Add lifecycle `meta_query` to the `get_posts()` call at ~L591 (same pattern as A4 decision):
```php
'meta_query' => [
    'relation' => 'OR',
    ['key' => ACB_Lifecycle::META_KEY, 'compare' => 'NOT EXISTS'],
    ['key' => ACB_Lifecycle::META_KEY, 'value' => ACB_Lifecycle::STAGE_IN_REVIEW,
     'compare' => '!=', 'type' => 'NUMERIC'],
],
```
Also add `'post_status' => 'publish'` (already present at L593 — verify not changed by other diffs).

### `ajax_scan_existing_content()` refactor (~L4841)
```php
$action = sanitize_key( $_POST['scan_action'] ?? 'start' );
check_ajax_referer( 'acb_aeo_nonce', 'nonce' );
if ( ! current_user_can( 'manage_options' ) ) { wp_die( -1 ); }

switch ( $action ) {
    case 'status': wp_send_json_success( ACB_Background_Crawler::get_status() ); break;
    case 'cancel': ACB_Background_Crawler::cancel_crawl(); wp_send_json_success(); break;
    case 'run_now': ACB_Background_Crawler::instance()->run_now(); wp_send_json_success( ACB_Background_Crawler::get_status() ); break;
    default:
        ACB_Background_Crawler::instance()->schedule_crawl();
        wp_send_json_success( ACB_Background_Crawler::get_status() );
}
```

### `admin.js` polling changes (~L342)
Replace single AJAX wait with:
```javascript
function acbPollCrawl() {
    $.post(ajaxurl, { action: 'acb_scan_existing_content', scan_action: 'status', nonce: acbData.nonce })
      .done(function(r) {
          var s = r.data;
          var pct = s.pct || 0;
          $('.acb-scan-progress-bar').css('width', pct + '%').text(pct + '%');
          if (s.state === 'complete' || s.state === 'cancelled' || s.state === 'failed') {
              clearInterval(acbCrawlPoll);
              $('.acb-scan-status').text(s.state);
          }
      });
}
// On "Scan Content" click: POST start, then setInterval(acbPollCrawl, 3000)
```

### New/changed UI actions

| Button | JS action | Handler | Auth |
|--------|-----------|---------|------|
| Scan Content | `acb_scan_existing_content` + `scan_action=start` | `ajax_scan_existing_content()` | nonce + `manage_options` |
| Cancel Scan | `acb_scan_existing_content` + `scan_action=cancel` | same | same |
| Run Now (fallback) | `acb_scan_existing_content` + `scan_action=run_now` | same | same |
| Poll status | `acb_scan_existing_content` + `scan_action=status` | same | same |

### Data changes
- New option `acb_crawl_status` (array; updated per batch).
- New rows in `{prefix}acb_aeo_audits` (one per `(post_id, keyword)` pair found).
- New meta `_acbp_lifecycle_stage = 0` on published posts without prior stage.

### Verification

```bash
php -l includes/aeo/class-acb-background-crawler.php
php -l includes/aeo/class-content-gap-analyzer.php
php -l includes/aeo/class-aeo-admin.php
php -l includes/aeo/class-aeo-module.php

# Trigger crawl via WP-CLI
wp eval 'ACB_Background_Crawler::instance()->schedule_crawl();'
wp eval 'echo wp_next_scheduled("acb_background_crawl") ? "SCHEDULED\n" : "NOT SCHEDULED\n";'
wp cron event run acb_background_crawl
wp eval 'print_r(ACB_Background_Crawler::get_status());'

# Verify audit rows
wp db query "SELECT COUNT(*) FROM $(wp eval 'global $wpdb; echo $wpdb->prefix;')acb_aeo_audits WHERE target_keyword != ''"
# Expected: > 0 rows if targeted keywords match content

# Lifecycle stage on crawled post
wp post meta get <any_published_post_id> _acbp_lifecycle_stage
# Expected: 0
```

Manual QA:
- PASS: Click "Scan Content" → progress bar increments every 3 s.
- PASS: No HTTP timeout on scan trigger request (returns immediately with status JSON).
- PASS: `acb_crawl_status` option shows `state=complete` when done.
- PASS: Cancel button stops polling and marks `state=cancelled`.
- PASS: Posts with no prior stage get `_acbp_lifecycle_stage = 0`.

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| Cron never fires (low-traffic) | "Run Now" button calls handler directly |
| Race: two admins click scan simultaneously | `is_running()` + `wp_next_scheduled()` dedup |
| Audit table not yet created | `ACB_Audit_Table::table_exists()` guard in `process_batch()` |
| Large post count, slow batch | BATCH_SIZE=10, 5 s between batches; adjustable constant |

**Rollback**: Remove `require_once` + cron hook from `class-aeo-module.php`; revert
`ajax_scan_existing_content()` to synchronous call; revert `admin.js` polling; revert
`meta_query` addition in `class-content-gap-analyzer.php`.

---

## INC-5: Stage Writes

### Objective
Wire the four lifecycle stage write points so `_acbp_lifecycle_stage` is set on posts
from the moment they are created through publication.

### Scope boundary
Only the three listed files. No new AJAX. No UI change.

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/agents/class-wordpress-publisher-agent.php` | MODIFY (`create_post()` after ~L1136) | ~5 |
| `includes/aeo/class-aeo-module.php` | MODIFY (add `transition_post_status` hook + handler) | ~20 |
| `includes/aeo/class-review-workflow.php` | MODIFY (remove any stage write from `approve_post()`) | ~3 |

### Publisher agent change (`create_post()` method, after `wp_insert_post()` at ~L1136)
```php
$post_id = wp_insert_post( $post_data, true );
if ( ! is_wp_error( $post_id ) && $post_id > 0 ) {
    ACB_Lifecycle::init_stage( $post_id, ACB_Lifecycle::STAGE_IN_REVIEW );
}
return $post_id;
```
This sets stage=2 the moment the draft is created — before any publish action.

### `class-aeo-module.php` — `transition_post_status` hook

In `init_modules()`, register:
```php
add_action( 'transition_post_status', [ $this, 'on_post_status_transition' ], 5, 3 );
```

New method:
```php
public function on_post_status_transition( string $new, string $old, WP_Post $post ): void {
    if ( $new !== 'publish' || $old === 'publish' ) { return; }
    if ( ! in_array( $post->post_type, [ 'post', 'page' ], true ) ) { return; }
    ACB_Lifecycle::set_stage( $post->ID, ACB_Lifecycle::STAGE_PUBLISHED );
}
```

Priority 5 ensures lifecycle stage is set before promotion pack fires (priority 20, INC-9).
`set_stage()` silently no-ops if current stage is not `IN_REVIEW(2)` (non-ACB publish events are not affected — they have no stage meta, and `set_stage()` logs + returns `false` for `null → 3` which is not a valid transition).

Wait — actually there's an issue: if a non-ACB post is published, `get_stage()` returns null, and `can_transition(null, 3)` would fail... But we probably want the promotion pack to fire on ALL publishes (not just ACB ones). Let me re-examine.

Actually no — the promotion pack and lifecycle stage are separate concerns:
- Lifecycle stage is ONLY written for ACB posts (those that went through `init_stage` first).
- `set_stage(post_id, PUBLISHED)` for a non-ACB post returns `false` and logs warning.
- That's fine — the lifecycle meta is intentionally absent for non-ACB posts.

### `class-review-workflow.php` change
The existing `approve_post()` at ~L207 calls `wp_update_post(['post_status' => 'publish'])`.
This fires `transition_post_status`, which will now set stage=3 via the new hook.
No direct stage write needed here. Verify that no other stage writes are in this file:
```bash
grep -n "lifecycle\|_acbp_lifecycle\|STAGE_" includes/aeo/class-review-workflow.php
```
Expected: 0 results. If any old stage writes exist from prior work, remove them.

### Data changes
- `_acbp_lifecycle_stage = 2` written to new ACB draft posts at creation.
- `_acbp_lifecycle_stage = 3` written when post status transitions to `publish`.

### Verification

```bash
php -l includes/agents/class-wordpress-publisher-agent.php
php -l includes/aeo/class-aeo-module.php
php -l includes/aeo/class-review-workflow.php

# Full lifecycle flow test
wp eval '
// Simulate draft creation (runs publisher agent init_stage)
$pid = wp_insert_post(["post_title"=>"Test LC","post_status"=>"draft","post_type"=>"post"]);
ACB_Lifecycle::init_stage($pid, ACB_Lifecycle::STAGE_IN_REVIEW);
$s1 = ACB_Lifecycle::get_stage($pid);
echo $s1 === 2 ? "PASS stage=2 after draft\n" : "FAIL s1=$s1\n";

// Publish
wp_publish_post($pid);
$s2 = ACB_Lifecycle::get_stage($pid);
echo $s2 === 3 ? "PASS stage=3 after publish\n" : "FAIL s2=$s2\n";

wp_delete_post($pid, true);
'
```

Manual QA:
- PASS: Run Quick Generate → new draft post has `_acbp_lifecycle_stage = 2`.
- PASS: Publish that post via Review Queue → `_acbp_lifecycle_stage = 3`.
- PASS: Publish an unrelated non-ACB post → no `_acbp_lifecycle_stage` meta written.

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| `ACB_Lifecycle` not loaded when publisher agent runs | `class-acb-lifecycle.php` required in `load_dependencies()` (INC-2); publisher agent called later in pipeline |
| Non-ACB publish fires warning log | Expected; log level `warning` is acceptable; suppress with `is_crawl_eligible()` check if too noisy |

**Rollback**: Revert publisher agent `create_post()` change; remove `transition_post_status` hook; no data deletion needed (meta remains on posts but is inert).

---

## INC-6: Discovery Dashboard

### Objective
Create the Discovery dashboard as the default Optimizer landing page with pill/tag
keywords, a strategy table with deterministic labels, skeleton-loaded metrics, and an
async metrics endpoint.

### Scope boundary
New dashboard class; cockpit routing; CSS/JS additions. Does NOT change the existing
AEO Overview or Gaps pages (they remain accessible via subtabs).

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-acb-discovery-dashboard.php` | CREATE | ~270 |
| `includes/admin/class-acb-content-cockpit.php` | MODIFY (default subtab ~L541, case ~L628) | ~10 |
| `includes/aeo/class-aeo-admin.php` | MODIFY (add 2 AJAX handlers: metrics + keyword metrics) | ~50 |
| `includes/aeo/class-aeo-module.php` | MODIFY (require) | ~2 |
| `assets/css/admin.css` | MODIFY | ~50 |
| `assets/js/admin.js` | MODIFY (pill IIFE + two async loaders) | ~60 |

### `ACB_Discovery_Dashboard::render()` structure

**Section 1 — Readiness Score banner**
Static HTML shell with `.acb-metrics-skeleton` cells for each stat (filled async).
Stat cells: Readiness %, Posts Scored, Posts w/ Schema, Avg Score.

**Section 2 — Targeted Keywords (pill UI)**
```html
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="acb_save_discovery_keywords">
  <input type="hidden" name="_wpnonce" value="<?php wp_nonce_field('acb_save_keywords'); ?>">
  <textarea name="targeted_llm_keywords" class="acb-keywords-hidden" id="acb-keywords-hidden"></textarea>
  <div class="acb-pill-list" id="acb-pill-list"></div>
  <input type="text" class="acb-pill-input" placeholder="Add keyword, press Enter">
  <button type="submit">Save Keywords</button>
</form>
```
Pills are seeded from `get_option('acb_settings')['targeted_llm_keywords']` (PHP pre-populates hidden textarea on render).

**Section 3 — Strategy Table**
```html
<table class="acb-strategy-table widefat">
<thead>
  <tr><th>Keyword</th><th>Strategy</th><th>AEO Score</th>
      <th>Volume</th><th>Trend</th><th>Competition</th><th>Action</th></tr>
</thead>
<tbody>
<?php foreach ($keywords as $kw): ?>
  <tr data-keyword="<?php echo esc_attr($kw); ?>">
    <td><?php echo esc_html($kw); ?></td>
    <td><?php echo self::render_strategy_label($kw); ?></td>
    <td><?php echo self::get_keyword_aeo_score($kw); ?></td>
    <td class="acb-skeleton-cell acb-kw-volume">—</td>
    <td class="acb-skeleton-cell acb-kw-trend">—</td>
    <td class="acb-skeleton-cell acb-kw-competition">—</td>
    <td><?php echo self::render_strategy_action($kw); ?></td>
  </tr>
<?php endforeach; ?>
</tbody>
</table>
```

**Deterministic strategy label method (read-only — NO side effects):**
```php
private static function render_strategy_label( string $keyword ): string {
    global $wpdb;
    $table = $wpdb->prefix . 'acb_aeo_audits';
    $row   = $wpdb->get_row( $wpdb->prepare(
        "SELECT post_id, MAX(aeo_score) AS max_score FROM {$table}
         WHERE target_keyword = %s GROUP BY post_id ORDER BY max_score DESC LIMIT 1",
        strtolower( $keyword )
    ) );
    if ( ! $row ) {
        return '<span class="acb-strategy-label acb-strategy-label--generate">Generate New</span>';
    }
    if ( (int) $row->max_score < 60 ) {
        return '<span class="acb-strategy-label acb-strategy-label--optimize">Optimize Existing</span>';
    }
    return '<span class="acb-strategy-label acb-strategy-label--optimized">Well Optimized</span>';
}
```
Label is a **pure read** of DB state. No `set_stage()` or `init_stage()` call.
Stage=1 (RECOMMENDED) is written only when the user clicks the "Optimize Existing" CTA
(see `render_strategy_action()` and `ajax_mark_recommended()` below).

**`render_strategy_action()` — generates the Action column cell:**
```php
private static function render_strategy_action( string $keyword ): string {
    global $wpdb;
    $table = $wpdb->prefix . 'acb_aeo_audits';
    $row   = $wpdb->get_row( $wpdb->prepare(
        "SELECT post_id, MAX(aeo_score) AS max_score FROM {$table}
         WHERE target_keyword = %s GROUP BY post_id ORDER BY max_score DESC LIMIT 1",
        strtolower( $keyword )
    ) );
    if ( ! $row ) {
        // Generate New: link to ACB wizard
        $url = add_query_arg(['page'=>'acb-wizard','keyword'=>urlencode($keyword)], admin_url('admin.php'));
        return '<a href="' . esc_url($url) . '" class="button button-small">Generate Content</a>';
    }
    if ( (int) $row->max_score < 60 ) {
        // Optimize Existing: CTA that sets RECOMMENDED via AJAX, then links to post edit
        $edit_url = get_edit_post_link( (int) $row->post_id, 'raw' );
        $nonce    = wp_create_nonce( 'acb_mark_recommended_' . (int) $row->post_id );
        return sprintf(
            '<button class="button button-small acb-mark-recommended"
                     data-post-id="%d" data-nonce="%s" data-edit-url="%s">
               Optimize Existing
             </button>',
            (int) $row->post_id,
            esc_attr( $nonce ),
            esc_url( $edit_url )
        );
    }
    return '—'; // Well Optimized — no action required
}
```

**`ajax_mark_recommended()` handler** (in `class-aeo-admin.php`):
```php
public function ajax_mark_recommended(): void {
    $post_id = (int)( $_POST['post_id'] ?? 0 );
    check_ajax_referer( 'acb_mark_recommended_' . $post_id, 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Permission denied.' ] );
        return;
    }
    ACB_Lifecycle::set_stage( $post_id, ACB_Lifecycle::STAGE_RECOMMENDED );
    wp_send_json_success( [ 'post_id' => $post_id ] );
}
```
On AJAX success, JS opens `data-edit-url` in a new tab (or redirects). The stage write
happens on the server as a direct result of the user's click — never during render.

Register in constructor: `add_action( 'wp_ajax_acb_mark_recommended', [ $this, 'ajax_mark_recommended' ] );`

**Section 4 — Scanner card**
Existing scan trigger button with progress bar; status from `ACB_Background_Crawler::get_status()`.

**Section 5 — GSC import sidebar**
Lifted from `render_content_gaps_page()` without modification.

### AJAX: `acb_load_dashboard_metrics`
Handler `ajax_load_dashboard_metrics()` in `class-aeo-admin.php`:
- Validates nonce + `manage_options`.
- Calls `$this->gather_dashboard_stats()` (existing method).
- Returns JSON `{readiness, posts_scored, posts_with_schema, avg_score}`.

### AJAX: `acb_load_keyword_metrics`
Handler `ajax_load_keyword_metrics()` in `class-aeo-admin.php`:
- Validates nonce + `manage_options`.
- `$keywords = array_map('sanitize_text_field', (array)($_POST['keywords'] ?? []))`.
- For each keyword: check transient `'acb_kw_metrics_' . md5($kw)`. On miss: attempt
  `ACB_Google_Ads_Client` lookup if configured; else `['volume'=>null,'trend'=>null,'competition'=>null]`.
  Cache hit/miss result for 12 h.
- Returns JSON keyed by keyword.

### `class-acb-content-cockpit.php` changes
- ~L541: change `$default_subtab = 'dashboard'` to `$default_subtab = 'gaps'`.
- ~L628: change `case 'gaps':` body from `$aeo_admin->render_content_gaps_page()` to
  `ACB_Discovery_Dashboard::render()`.

### `admin.js` additions
1. **Pill IIFE**: seeds pills from hidden textarea on load, Enter/comma adds pill,
   click-× removes, updates hidden textarea on every change.
2. **Dashboard metrics loader**: on DOM ready, if `.acb-metrics-skeleton` present,
   POST `acb_load_dashboard_metrics`, replace skeleton cells.
3. **Keyword metrics loader**: on DOM ready, if `.acb-strategy-table` present, collect
   keyword list, POST `acb_load_keyword_metrics`, fill `.acb-skeleton-cell` per row.
   8 s timeout → leave `—` in place.
4. **Mark Recommended handler**: delegate click on `.acb-mark-recommended` → POST
   `acb_mark_recommended` with `post_id` + per-post nonce. On success open `data-edit-url`
   in new tab; button becomes disabled with "Recommended ✓" text.

### New/changed UI actions

| Surface | Route | Notes |
|---------|-------|-------|
| Discovery tab | `admin.php?page=acb-optimizer&subtab=gaps` | New default landing |
| Dashboard metrics AJAX | `wp_ajax_acb_load_dashboard_metrics` | nonce + manage_options; **new** |
| Keyword metrics AJAX | `wp_ajax_acb_load_keyword_metrics` | nonce + manage_options; **new** |
| Mark Recommended AJAX | `wp_ajax_acb_mark_recommended` | nonce (`acb_mark_recommended_{post_id}`) + manage_options; **new** |
| Save keywords form | `admin_post_acb_save_discovery_keywords` | **existing** handler (baseline-31) |

### Data changes
- Transients `acb_kw_metrics_{md5}` (12 h TTL, per keyword). Adds ≤N transients where N = keyword list length.

### Verification

```bash
php -l includes/aeo/class-acb-discovery-dashboard.php
php -l includes/aeo/class-aeo-admin.php
php -l includes/admin/class-acb-content-cockpit.php

# Strategy label determinism test
wp eval '
global $wpdb;
$wpdb->insert( $wpdb->prefix."acb_aeo_audits",
  ["post_id"=>1,"aeo_score"=>45,"target_keyword"=>"test kw","last_scanned"=>current_time("mysql")] );
// Navigate to Discovery; expect "Optimize Existing" for "test kw"
$wpdb->delete( $wpdb->prefix."acb_aeo_audits", ["target_keyword"=>"test kw"] );
'
```

Manual QA (see QA_PROTOCOL_AEO.md §1):
- PASS: Optimizer loads on Discovery tab by default.
- PASS: Add keyword via pill → pill appears → save → option updated.
- PASS: Skeleton cells fill within 8 s (or show `—` on miss).
- PASS: "Generate New" label for keyword with no audit rows.
- PASS: "Optimize Existing" label for keyword with `aeo_score < 60`.
- PASS: "Well Optimized" label for keyword with `aeo_score >= 60`.
- PASS: Page load does NOT write `_acbp_lifecycle_stage` to any post (render is read-only).
- PASS: Clicking "Optimize Existing" CTA → AJAX fires → post gains `_acbp_lifecycle_stage = 1`.

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| `gather_dashboard_stats()` is private | Change to protected, or call via existing public wrapper |
| `ACB_Google_Ads_Client` not configured → all metrics null | UI shows `—`; acceptable |
| Strategy table empty (no keywords) | Render "No targeted keywords set" notice with link to pill input |

**Rollback**: Revert cockpit default subtab and `case 'gaps'`; remove `require_once`;
remove AJAX registrations; delete new file.

---

## INC-7: Critique Agent (Pipeline)

### Objective
Add `ACB_Content_Critique_Agent` to the pipeline. Agent runs after article generation,
stores critique result as post meta (score + exactly 3 improvements). Auto-improve is
opt-in and off by default.

### Scope boundary
New agent file; orchestrator wiring; state properties; post meta persistence. No UI yet (that's INC-8).

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/agents/class-content-critique-agent.php` | CREATE | ~180 |
| `includes/class-content-state.php` | MODIFY (add 2 properties) | ~6 |
| `includes/class-orchestrator.php` | MODIFY (register agent + insert run step) | ~8 |
| `includes/agents/class-wordpress-publisher-agent.php` | MODIFY (persist critique meta ~L87) | ~10 |
| `autonomous-content-bot.php` | MODIFY (`load_dependencies()` ~L118) | ~3 |

### `ACB_Content_Critique_Agent::execute()` contract

```
Input: ACB_Content_State with generated_article_html set.
1. Validate state (generated_article_html).
2. Build critique prompt: system prompt requires JSON response:
   {"score": <int 0-100>, "improvements": [
     {"area": "<string>", "suggestion": "<string>"},
     {"area": "<string>", "suggestion": "<string>"},
     {"area": "<string>", "suggestion": "<string>"}
   ]}
   Exactly 3 improvements. If LLM returns ≠3, retry once; on second failure truncate/pad to 3.
3. Store in $state->critique_result.
4. If acb_settings['enable_auto_improve'] === true AND $state->critique_result['score'] < 80:
     Build revision prompt with article + all 3 improvements.
     LLM returns revised article.
     $state->generated_article_html = $revised.
     $state->improvements_applied   = true.
5. Return $state.
```

Auto-improve default: `get_option('acb_settings')['enable_auto_improve'] ?? false`.

### `ACB_Content_State` additions (after last property ~L229)
```php
public $critique_result    = null;  // array|null — {score:int, improvements:[{area,suggestion}×3]}
public $improvements_applied = false; // bool — true only if auto-improve ran
```

### `class-orchestrator.php` changes
- `initialize_agents()` (~L64): add `'content_critique' => new ACB_Content_Critique_Agent(...)`.
- `run_generation_cycle()`: after `run_agent('article_generation', $state)`:
  ```php
  $state = $this->run_agent( 'content_critique', $state );
  ```

### `class-wordpress-publisher-agent.php` changes
After `$state->published_post_id = $post_id` (~L87):
```php
if ( ! empty( $state->critique_result ) ) {
    update_post_meta( $post_id, '_acb_critique_result',
        wp_json_encode( $state->critique_result ) );
    update_post_meta( $post_id, '_acb_critique_score',
        (int)( $state->critique_result['score'] ?? 0 ) );
    update_post_meta( $post_id, '_acb_improvements_applied',
        $state->improvements_applied ? 1 : 0 );
}
```

### Data changes
- New post meta keys: `_acb_critique_result` (JSON string), `_acb_critique_score` (int),
  `_acb_improvements_applied` (0|1).

### Verification

```bash
php -l includes/agents/class-content-critique-agent.php
php -l includes/class-content-state.php
php -l includes/class-orchestrator.php
php -l includes/agents/class-wordpress-publisher-agent.php
php -l autonomous-content-bot.php

# After Quick Generate:
wp post meta get <new_post_id> _acb_critique_result
# Expected: valid JSON with score (int) + improvements array of length 3
wp post meta get <new_post_id> _acb_critique_score
# Expected: int 0-100
```

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| LLM returns < or > 3 improvements | Retry once; truncate/pad to exactly 3 |
| Critique LLM failure breaks pipeline | Catch exception; set `$state->critique_result = null`; log; continue |
| Auto-improve doubles LLM cost | Off by default; Settings checkbox clearly labeled |

**Rollback**: Remove agent from `initialize_agents()`; remove `run_agent('content_critique'...)`;
remove meta writes from publisher; revert state properties.

---

## INC-8: Review & Improve UI

### Objective
Add the interactive Review & Improve UI to the review queue: 3 improvement checkboxes,
"Apply Improvements" AJAX button (selected-only LLM revision), "Confirm & Proceed" AJAX
button (publishes post via `wp_publish_post`, which fires the `transition_post_status`
hook set in INC-5).

### Scope boundary
`class-aeo-admin.php` render + AJAX handlers; `admin.js` click handlers.

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-aeo-admin.php` | MODIFY (render_review_queue_page, 2 AJAX handlers) | ~90 |
| `assets/js/admin.js` | MODIFY (Apply + Confirm handlers) | ~50 |

### Critique panel render (inside review queue post card)

When `get_post_meta($post_id, '_acb_critique_result', true)` is set:
```html
<div class="acb-critique-panel">
  <h4>AI Critique
    <span class="acb-critique-score acb-critique-score--<?php echo $badge_class; ?>">
      <?php echo $score; ?>/100
    </span>
    <?php if ($improvements_applied): ?>
      <span class="acb-badge">Auto-improved</span>
    <?php endif; ?>
  </h4>
  <form class="acb-improve-form" data-post-id="<?php echo esc_attr($post_id); ?>">
    <?php foreach ($improvements as $i => $imp): ?>
    <label class="acb-improvement-item">
      <input type="checkbox" name="improvement[]" value="<?php echo esc_attr($i); ?>" checked>
      <strong><?php echo esc_html($imp['area']); ?></strong>:
      <?php echo esc_html($imp['suggestion']); ?>
    </label>
    <?php endforeach; ?>
    <?php wp_nonce_field('acb_improve_' . $post_id, 'acb_improve_nonce'); ?>
    <button type="button" class="button acb-apply-improvements">Apply Improvements</button>
    <button type="button" class="button button-primary acb-confirm-proceed">Confirm &amp; Proceed</button>
    <span class="acb-improve-notice" style="display:none;"></span>
  </form>
</div>
```

Badge class: `green` (≥80), `amber` (60–79), `red` (<60).
Both buttons disabled if `_acbp_lifecycle_stage >= 3`.

### AJAX: `acb_apply_improvements`

Handler `ajax_apply_improvements()`:
```
1. check_ajax_referer('acb_improve_' . $post_id, 'nonce').
2. current_user_can('manage_options') or die.
3. $selected = array_map('intval', (array)($_POST['improvements'] ?? [])).
4. Validate: count($selected) >= 1 and all in range 0-2.
5. $critique = json_decode(get_post_meta($post_id, '_acb_critique_result', true), true).
6. $chosen = array_intersect_key($critique['improvements'], array_flip($selected)).
7. Build LLM prompt: original content + ONLY $chosen improvements.
8. $revised = LLM call → returns revised HTML.
9. wp_update_post(['ID'=>$post_id, 'post_content'=>$revised]).
10. update_post_meta($post_id, '_acb_critique_result', wp_json_encode(
      array_merge($critique, ['improvements_applied'=>true]))).
11. wp_send_json_success(['preview' => wp_trim_words(wp_strip_all_tags($revised), 50)]).
```

### AJAX: `acb_confirm_and_publish`

Handler `ajax_confirm_and_publish()`:
```
1. check_ajax_referer('acb_confirm_' . $post_id, 'nonce').
2. current_user_can('manage_options') or die.
3. $post = get_post($post_id); validate exists + post_type in [post, page].
4. wp_publish_post($post_id).
   → fires transition_post_status → INC-5 hook sets stage=3.
5. wp_send_json_success(['edit_url' => get_edit_post_link($post_id, 'raw')]).
```

Register both in `class-aeo-admin.php` constructor:
```php
add_action( 'wp_ajax_acb_apply_improvements',   [ $this, 'ajax_apply_improvements' ] );
add_action( 'wp_ajax_acb_confirm_and_publish',  [ $this, 'ajax_confirm_and_publish' ] );
```

### `admin.js` handlers

```javascript
// Apply Improvements
$('.acb-review-queue').on('click', '.acb-apply-improvements', function() {
    var $form = $(this).closest('.acb-improve-form');
    var post_id = $form.data('post-id');
    var improvements = $form.find('input[name="improvement[]"]:checked').map(function(){ return $(this).val(); }).get();
    if (!improvements.length) { alert('Select at least one improvement.'); return; }
    $(this).prop('disabled', true).text('Applying…');
    $.post(ajaxurl, {
        action: 'acb_apply_improvements',
        post_id: post_id,
        improvements: improvements,
        nonce: $form.find('#acb_improve_nonce').val()
    }).done(function(r) {
        $form.find('.acb-improve-notice').text('Applied: ' + r.data.preview).show();
    }).always(function() { $form.find('.acb-apply-improvements').prop('disabled', false).text('Apply Improvements'); });
});

// Confirm & Proceed
$('.acb-review-queue').on('click', '.acb-confirm-proceed', function() {
    var $form = $(this).closest('.acb-improve-form');
    var post_id = $form.data('post-id');
    if (!confirm('Publish this post?')) return;
    $(this).prop('disabled', true).text('Publishing…');
    $.post(ajaxurl, {
        action: 'acb_confirm_and_publish',
        post_id: post_id,
        nonce: acbNonces['confirm_' + post_id]  // localized per-post nonce
    }).done(function(r) {
        $form.find('.acb-improve-notice').text('Published!').show();
        $form.find('button').prop('disabled', true);
    });
});
```

### New/changed UI actions

| Button | AJAX action | Auth |
|--------|-------------|------|
| Apply Improvements | `acb_apply_improvements` | nonce (`acb_improve_{post_id}`) + `manage_options` |
| Confirm & Proceed | `acb_confirm_and_publish` | nonce (`acb_confirm_{post_id}`) + `manage_options` |

### Verification

```bash
php -l includes/aeo/class-aeo-admin.php

# After Quick Generate, open Review Queue:
# 1. Confirm 3 improvement checkboxes visible (all checked by default)
# 2. Uncheck improvement #2; click Apply; confirm LLM revision runs with 2 improvements
# 3. wp post meta get <post_id> _acbp_lifecycle_stage → still 2
# 4. Click Confirm & Proceed → post published
# 5. wp post meta get <post_id> _acbp_lifecycle_stage → 3
# 6. Both buttons disabled after publish
```

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| LLM revision fails | Return error JSON; show error notice; keep post content unchanged |
| `wp_publish_post` fires unintended hooks | Intended — `transition_post_status` is the correct mechanism |
| Per-post nonce localization complexity | Localize array of nonces via `wp_localize_script` for all posts on page |

**Rollback**: Remove AJAX registrations + methods from `class-aeo-admin.php`; revert
`admin.js` handlers; critique panel still renders (display-only without buttons).

---

## INC-9: Promotion Pack (Async)

### Objective
On post publish, enqueue async generation of social promotion snippets. `on_publish()`
must return immediately — no LLM call in the HTTP request. Cron callback generates
snippets. UI shows pending/failed/success states with Regenerate.

### Scope boundary
New promotion pack class; cockpit routing; deactivate cleanup; CSS/JS for UI.

### Files to touch

| File | Action | Est. LOC |
|------|--------|---------|
| `includes/aeo/class-acb-promotion-pack.php` | CREATE | ~190 |
| `includes/aeo/class-aeo-module.php` | MODIFY (require + init) | ~5 |
| `includes/admin/class-acb-content-cockpit.php` | MODIFY (subtab group + case) | ~10 |
| `autonomous-content-bot.php` | MODIFY (deactivate cleanup) | ~2 |
| `assets/css/admin.css` | MODIFY | ~45 |
| `assets/js/admin.js` | MODIFY (copy + regenerate handlers) | ~30 |

### `ACB_Promotion_Pack` class design

**Constants:**
```php
const GENERATE_HOOK = 'acb_generate_promotion_pack';
const META_PACK     = '_acb_promotion_pack';
const META_STATUS   = '_acb_promotion_pack_generated';  // 'pending'|'1'|'failed'
```

**Hook registrations (in constructor via `instance()`):**
```php
add_action( 'transition_post_status',                        [ $this, 'on_publish' ],       20, 3 );
add_action( self::GENERATE_HOOK,                             [ $this, 'generate_pack' ] );
add_action( 'wp_ajax_acb_regenerate_promotion_pack',         [ $this, 'ajax_regenerate' ] );
add_action( 'wp_ajax_acb_generate_promotion_pack_now',       [ $this, 'ajax_generate_now' ] );
```

**`on_publish( $new, $old, $post )`:**
```php
if ( $new !== 'publish' || $old === 'publish' ) return;
if ( ! in_array( $post->post_type, ['post','page'], true ) ) return;
$existing = get_post_meta( $post->ID, self::META_STATUS, true );
if ( $existing === '1' || $existing === 'pending' ) return;
if ( wp_next_scheduled( self::GENERATE_HOOK, [ $post->ID ] ) ) return;
update_post_meta( $post->ID, self::META_STATUS, 'pending' );
wp_schedule_single_event( time() + 5, self::GENERATE_HOOK, [ $post->ID ] );
```

**`generate_pack( int $post_id )`:**
```php
$post = get_post( $post_id );
if ( ! $post || $post->post_status !== 'publish' ) return;
try {
    $agent   = new ACB_Social_Promotion_Agent( acb_get_llm_client(), acb_get_options() );
    $snippets = $agent->generate_preview_for_post( $post );
    if ( ! empty( $snippets ) ) {
        update_post_meta( $post_id, self::META_PACK,   wp_json_encode( $snippets ) );
        update_post_meta( $post_id, self::META_STATUS, '1' );
    } else {
        update_post_meta( $post_id, self::META_STATUS, 'failed' );
        acb_log( 'warning', "Promotion pack empty for post $post_id" );
    }
} catch ( Exception $e ) {
    update_post_meta( $post_id, self::META_STATUS, 'failed' );
    acb_log( 'error', "Promotion pack failed for post $post_id: " . $e->getMessage() );
}
```

**`ajax_regenerate()`:**
```php
check_ajax_referer( 'acb_promo_nonce', 'nonce' );
current_user_can( 'manage_options' ) || wp_die( -1 );
$post_id = (int)( $_POST['post_id'] ?? 0 );
if ( ! $post_id ) { wp_send_json_error('Invalid post'); }
delete_post_meta( $post_id, self::META_PACK );
update_post_meta( $post_id, self::META_STATUS, 'pending' );
if ( ! wp_next_scheduled( self::GENERATE_HOOK, [$post_id] ) ) {
    wp_schedule_single_event( time() + 5, self::GENERATE_HOOK, [$post_id] );
}
wp_send_json_success();
```

**`ajax_generate_now()`** — deterministic "Run Now" for low-traffic sites:
```php
public function ajax_generate_now(): void {
    check_ajax_referer( 'acb_promo_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( [ 'message' => 'Permission denied.' ] );
        return;
    }
    $post_id = (int)( $_POST['post_id'] ?? 0 );
    if ( ! $post_id ) {
        wp_send_json_error( [ 'message' => 'Invalid post.' ] );
        return;
    }
    // Cancel any pending scheduled event to avoid duplicate runs
    wp_clear_scheduled_hook( self::GENERATE_HOOK, [ $post_id ] );
    // Run the cron callback synchronously within this request
    $this->generate_pack( $post_id );
    $status = get_post_meta( $post_id, self::META_STATUS, true );
    wp_send_json_success( [ 'status' => $status ] );
}
```
This calls `generate_pack()` directly in the HTTP request — the same code path as the
cron callback. The publish path is unchanged (still schedules async). "Generate Now" is
an admin-only escape hatch for sites without reliable cron traffic. It does NOT change
the default async architecture.

**`render_admin_page()`:**
```
Lists published posts where META_STATUS is set (pending/failed/1).
For each:
  - If 'pending': spinner row + "Generate Now" button (no snippet cards).
  - If 'failed':  error notice + "Regenerate" button + "Generate Now" button.
  - If '1':       snippet cards (network badge + readonly textarea + copy button + char count)
                  + "Regenerate" button.
  - Lifecycle stage badge (discovered/recommended/in-review/published).

"Generate Now" button: always present for pending/failed states.
Calls AJAX acb_generate_promotion_pack_now immediately (synchronous within request).
On response: if status='1', reload row HTML to show snippet cards.
            if status='failed', show error notice.
```

### `class-acb-content-cockpit.php` changes
- Add to `$subtab_groups`: `'Promote' => ['promotion' => 'Promotion Pack']`.
- Add `case 'promotion': ACB_Promotion_Pack::render_admin_page(); break;`.

### `autonomous-content-bot.php` deactivate changes
Add (already noted in INC-1 for forward compat):
```php
wp_clear_scheduled_hook( 'acb_generate_promotion_pack' );
```

### New/changed UI actions

| Surface | Route / Action | Notes |
|---------|---------------|-------|
| Promotion Pack page | `admin.php?page=acb-optimizer&subtab=promotion` | New |
| Regenerate | `wp_ajax_acb_regenerate_promotion_pack` | nonce (`acb_promo_nonce`) + manage_options; **new** |
| Generate Now | `wp_ajax_acb_generate_promotion_pack_now` | nonce (`acb_promo_nonce`) + manage_options; **new**; runs cron callback synchronously |

### CSS additions
```css
.acb-snippet-card { ... }
.acb-snippet-network { ... }
.acb-snippet-network--twitter, --linkedin, --facebook, --instagram { ... }
.acb-copy-snippet { ... }
.acb-lifecycle-badge { ... }
.acb-lifecycle-badge--discovered, --recommended, --in-review, --published { ... }
```

### `admin.js` additions
- Copy: `.acb-copy-snippet` click → `navigator.clipboard.writeText()` with "Copied!" flash.
- Regenerate: `.acb-regenerate-pack` click → POST `acb_regenerate_promotion_pack`; on
  success replace row HTML with "Generating…" spinner.
- Generate Now: `.acb-generate-now` click → POST `acb_generate_promotion_pack_now` with
  `post_id` + nonce; button shows spinner + disabled during request; on `status='1'`
  success replace row HTML with snippet cards; on failure show error notice inline.

### Data changes
- New post meta `_acb_promotion_pack` (JSON snippets array).
- New post meta `_acb_promotion_pack_generated` (`'pending'` | `'1'` | `'failed'`).

### Verification

```bash
php -l includes/aeo/class-acb-promotion-pack.php
php -l includes/aeo/class-aeo-module.php
php -l includes/admin/class-acb-content-cockpit.php

# Publish a post → confirm no LLM delay on publish response
wp eval '
$pid = wp_insert_post(["post_title"=>"Promo test","post_status"=>"draft","post_type"=>"post"]);
$t = microtime(true);
wp_publish_post($pid);
$elapsed = microtime(true) - $t;
echo $elapsed < 2.0 ? "PASS: fast publish ({$elapsed}s)\n" : "FAIL: slow publish ({$elapsed}s)\n";
echo get_post_meta($pid, "_acb_promotion_pack_generated", true) === "pending" ? "PASS: pending\n" : "FAIL\n";
'

# Run cron callback
wp cron event run acb_generate_promotion_pack --due-now
wp post meta get <post_id> _acb_promotion_pack_generated
# Expected: 1

# Verify snippets
wp post meta get <post_id> _acb_promotion_pack --format=json
# Expected: JSON array with ≥3 snippet objects
```

Manual QA (see QA_PROTOCOL_AEO.md §5):
- PASS: Publish via Confirm & Proceed → page returns without LLM delay.
- PASS: `_acb_promotion_pack_generated = 'pending'` immediately after publish.
- PASS: After cron fires → `= '1'`; Promotion Pack page shows snippet cards.
- PASS: Regenerate button re-queues job; status returns to `'pending'`.
- PASS: Copy buttons write to clipboard; "Copied!" flash appears.
- PASS: Lifecycle badge shows "published"; no "Mark as Promoted" button.

### Risks + rollback

| Risk | Mitigation |
|------|-----------|
| `acb_get_llm_client()` helper may not exist | Check if direct `new ACB_LLM_Client(acb_get_options())` is the correct pattern; verify in codebase |
| Cron never fires on low-traffic site | "Run Now" admin action (re-use existing pattern) |
| `generate_preview_for_post()` signature | Confirmed at line 256 of class-social-promotion-agent.php: accepts `WP_Post` |

**Rollback**: Remove hook registrations from `class-aeo-module.php`; revert cockpit
subtab; `wp clear_scheduled_hook acb_generate_promotion_pack`; deactivate plugin to
clear future scheduled events.

---

## Definition of Done Checklist

Run this checklist after all 9 increments are complete:

### Syntax + boot
- [ ] `for f in includes/aeo/class-acb-audit-table.php includes/aeo/class-acb-lifecycle.php includes/aeo/class-acb-background-crawler.php includes/aeo/class-acb-discovery-dashboard.php includes/agents/class-content-critique-agent.php includes/aeo/class-acb-promotion-pack.php autonomous-content-bot.php; do php -l "$f"; done`
- [ ] `php -d memory_limit=512M autonomous-content-bot.php` exits without fatal errors
- [ ] `grep -rn 'error_log(' includes/` returns 0 results

### Security
- [ ] Every new `wp_ajax_*` handler has `check_ajax_referer()` + `current_user_can('manage_options')`
- [ ] Every new `admin_post_*` handler has `check_admin_referer()` + cap check
- [ ] No user-supplied data rendered without `esc_html()` / `esc_attr()` / `wp_kses()`
- [ ] No direct `$wpdb->query()` with unsanitized input (all use `$wpdb->prepare()`)

### Database
- [ ] `SHOW TABLES LIKE '%acb_aeo_audits%'` returns one row
- [ ] `DESCRIBE {prefix}acb_aeo_audits` shows all 10 columns + 3 keys
- [ ] `UNIQUE KEY post_keyword` prevents duplicate `(post_id, keyword)` rows

### Lifecycle invariants
- [ ] `_acbp_lifecycle_stage` written only via `init_stage()` or `set_stage()`
- [ ] New ACB draft: stage = 2 (in-review)
- [ ] Publish transition: stage = 3 (published); only if previously 2
- [ ] Crawler: sets stage = 0 (discovered) for unmarked published posts
- [ ] Strategy table "Optimize Existing": sets stage = 1 (recommended) if stage was 0
- [ ] No stage = 4 or any value outside 0–3 exists in the database

### Feature behaviors
- [ ] Discovery tab is default Optimizer landing page
- [ ] Keyword pills add/remove synced to hidden textarea
- [ ] Strategy labels are deterministic from DB state (3-way: Generate/Optimize/Optimized)
- [ ] Background scan completes without HTTP timeout; progress bar reflects real state
- [ ] Critique result has exactly 3 improvements
- [ ] Apply Improvements uses only selected checkboxes; does not change lifecycle stage
- [ ] Confirm & Proceed publishes post; stage advances to 3
- [ ] Publish → `_acb_promotion_pack_generated = 'pending'` immediately (no LLM delay)
- [ ] Cron callback sets `= '1'` on success, `= 'failed'` on error
- [ ] Regenerate re-queues cron job

### Docs
- [ ] `QA_REPORT.md` has PASS evidence appended for each increment
- [ ] `CHANGELOG.md` or commit messages reference each INC-N

# SLICE6_PLAN — Scan Pipeline + Suggestion Triage
**Run:** `runs/2026-05-19__acbp-seo-aeo-generation-engine`
**Date:** 2026-05-19
**Status:** PENDING CODEX EXECUTION

---

## Goal

Wire the admin "Run Scan" trigger, add deterministic per-post SEO/AEO opportunity
detection to the existing scan pipeline, and surface the resulting suggestions in the
parent admin with approve/dismiss triage.

---

## Assumptions

- Slice 5 PASS is confirmed. `MIN_CONNECTOR_VERSION = 1.1.0` hard gate is live.
- Customer id 4 (`asi2000s.com`) is the live QA customer.
- Customer id 3 is stale/disconnected. Do not use.
- No schema changes needed — `source_payload LONGTEXT` absorbs all new per-post fields.
- No PROTOCOL.md changes — no new REST endpoints in Slice 6.
- Quota SQL warning is not touched.

---

## Corrections from Gemini Discovery Summary

The prompt supplied a Gemini discovery summary with several inaccuracies. Codex must use
the values below, confirmed against the actual source files.

| Gemini said | Actual code | File |
|---|---|---|
| statuses: `accepted`, `rejected`, `published` | `STATUS_APPROVED`, `STATUS_DISMISSED`, `STATUS_GENERATED` | `class-acb-customer-suggestions.php:15–18` |
| `acb_aeo_audits` table exists | Does not exist. Only 4 tables: `acb_customers`, `acb_usage_log`, `acb_customer_scans`, `acb_customer_suggestions` | `class-acb-customer-db.php:14–17` |

All status constant references in Slice 6 code must use `ACB_Customer_Suggestions::STATUS_*`.

---

## Current State

### What exists and works (no changes needed)

| Component | Location | State |
|---|---|---|
| `call_scan()` | `class-acb-remote-connector.php:33` | Fully implemented. Calls connector `/scan`, stores scan, calls `generate_suggestions_from_scan()`. |
| `generate_suggestions_from_scan()` | `class-acb-customer-scans.php:64` | Fully implemented. Calls adapter → gap analyzer → `create()`. **No duplicate guard.** |
| `ACB_Customer_Scan_Adapter::to_site_data()` | `class-acb-customer-scan-adapter.php:17` | Fully implemented. |
| `ACB_Content_Gap_Analyzer::analyze_external_site()` | `class-content-gap-analyzer.php:64` | LLM path + rule-based fallback. Both return same shape. |
| `ACB_Customer_Suggestions::create()` | `class-acb-customer-suggestions.php:35` | Works. No duplicate guard. |
| `ACB_Customer_Suggestions::get_by_customer()` | `class-acb-customer-suggestions.php:87` | Works. |
| `ACB_Customer_Suggestions::update_status()` | `class-acb-customer-suggestions.php:103` | Works. |
| `ACB_Content_Gap_Analyzer::get_priority_badge()` | `class-content-gap-analyzer.php:1048` | Available for admin UI. |

### Confirmed connector scan payload shape

Top-level: `site_url`, `scanned_at`, `connector_version`, `post_count`, `posts[]`

Per-post (from `class-connector-scanner.php:40–51`):

| Field | Type | Source |
|---|---|---|
| `id` | int | `$post->ID` |
| `type` | string | `post` or `page` |
| `title` | string | `$post->post_title` |
| `url` | string | `get_permalink()` |
| `excerpt` | string | `post_excerpt` or first 200 chars of content |
| `categories` | array of strings | category names |
| `tags` | array of strings | tag names |
| `published_at` | ISO 8601 string (UTC) | `get_post_time('c', true, $post)` |
| `modified_at` | ISO 8601 string (UTC) | `get_post_modified_time('c', true, $post)` |
| `word_count` | int | `str_word_count` of stripped content |

All fields are always present. `excerpt` always has content (falls back to stripped content).
`word_count` is always an int >= 0.

### What is missing (the three Slice 6 gaps)

| Gap | Blocking AC |
|---|---|
| No duplicate guard in `generate_suggestions_from_scan()` | AC6-4 |
| No per-post SEO/AEO opportunity detection | AC6-2, AC6-3 (new product goal) |
| No "Run Scan" admin button | AC6-1, AC6-9 |
| No suggestion list with approve/dismiss | AC6-5, AC6-6, AC6-10 |

---

## File Touch List

```
includes/aeo/class-content-gap-analyzer.php         ADD method analyze_scan_posts()
includes/customers/class-acb-customer-scans.php     MODIFY generate_suggestions_from_scan()
includes/admin/class-acb-customers-page.php          MODIFY handle_post_actions() + render_provision()
                                                     ADD render_suggestions()
```

No other files touched. No connector changes. No schema changes. No PROTOCOL.md changes.

---

## Ordered Steps

### Step 1 — Add `ACB_Content_Gap_Analyzer::analyze_scan_posts()`

File: `includes/aeo/class-content-gap-analyzer.php`
Location: Add the new static method immediately before the final closing `}` of the class
(after `get_priority_badge()`, before line 1062).

This method takes the raw `$posts` array from the connector scan payload and returns a list
of per-post opportunity objects. It is **purely deterministic** — no LLM, no DB reads.

```php
/**
 * Analyze per-post data from a connector scan for SEO/AEO opportunities.
 *
 * Input: the `posts` array from the connector scan payload.
 * Output: opportunity objects — only for posts that have at least one gap.
 * Sorted high → medium → low by priority.
 *
 * @param array $posts Per-post items from connector scan payload.
 * @return array Opportunity objects.
 */
public static function analyze_scan_posts( array $posts ): array {
    $opportunities = array();

    foreach ( $posts as $post ) {
        $word_count     = (int)    ( $post['word_count']  ?? 0 );
        $title          = (string) ( $post['title']       ?? '' );
        $excerpt        = (string) ( $post['excerpt']     ?? '' );
        $categories     = (array)  ( $post['categories']  ?? array() );
        $tags           = (array)  ( $post['tags']        ?? array() );
        $modified_at    = (string) ( $post['modified_at'] ?? '' );
        $source_url     = (string) ( $post['url']         ?? '' );
        $source_post_id = (int)    ( $post['id']          ?? 0 );
        $source_type    = (string) ( $post['type']        ?? 'post' );

        $gaps    = array();
        $actions = array();
        $seo     = 0;
        $aeo     = 0;

        // Word count (SEO+AEO weight 20)
        if ( $word_count >= 800 ) {
            $seo += 20;
            $aeo += 20;
        } elseif ( $word_count >= 400 ) {
            $seo += 12;
            $aeo += 12;
        } elseif ( $word_count >= 200 ) {
            $seo += 6;
            $aeo += 6;
        } else {
            $gaps[]    = 'thin_content';
            $actions[] = 'expand_content';
        }

        // Freshness (SEO weight 15)
        $months_old = 9999;
        if ( $modified_at !== '' ) {
            $ts = strtotime( $modified_at );
            if ( $ts ) {
                $months_old = (int) floor( ( time() - $ts ) / ( 30 * DAY_IN_SECONDS ) );
            }
        }
        if ( $months_old < 3 ) {
            $seo += 15;
        } elseif ( $months_old < 6 ) {
            $seo += 8;
        } elseif ( $months_old > 12 ) {
            $gaps[]    = 'stale_content';
            $actions[] = 'refresh_existing_article';
        }

        // Categories (SEO weight 10)
        if ( ! empty( $categories ) ) {
            $seo += 10;
        } else {
            $gaps[]    = 'no_categories';
            $actions[] = 'categorize_content';
        }

        // Tags (SEO+AEO weight 10)
        if ( ! empty( $tags ) ) {
            $seo += 10;
            $aeo += 10;
        } else {
            $gaps[]    = 'no_tags';
            $actions[] = 'add_tags';
        }

        // Title length (SEO weight 15)
        $title_len = (int) mb_strlen( $title );
        if ( $title_len >= 30 && $title_len <= 70 ) {
            $seo += 15;
        } elseif ( $title_len > 70 ) {
            $seo += 8;
        } else {
            $gaps[]    = 'short_title';
            $actions[] = 'optimize_title';
        }

        // Excerpt presence (SEO+AEO weight 10)
        if ( $excerpt !== '' ) {
            $seo += 10;
            $aeo += 10;
        }

        // AEO: answer-style pattern in excerpt (AEO weight 20)
        if ( $excerpt !== '' && preg_match(
            '/\b(what|how|why|when|where|can|do|does|is|are|should)\b.*[.?!]/i',
            $excerpt
        ) ) {
            $aeo += 20;
        } else {
            $gaps[]    = 'missing_faq';
            $actions[] = 'add_faq_section';
        }

        // AEO: question-form title (AEO weight 15)
        if ( $title !== '' && substr( rtrim( $title ), -1 ) === '?' ) {
            $aeo += 15;
        }

        $seo = min( 100, $seo );
        $aeo = min( 100, $aeo );

        if ( empty( $gaps ) ) {
            continue;
        }

        // Priority
        if ( $seo < 40 || $aeo < 40
            || ( in_array( 'thin_content', $gaps, true ) && in_array( 'stale_content', $gaps, true ) )
        ) {
            $priority = 'high';
        } elseif ( $seo < 65 || count( $gaps ) >= 2 ) {
            $priority = 'medium';
        } else {
            $priority = 'low';
        }

        // Human-readable reason
        $labels = array(
            'thin_content'  => 'thin content',
            'stale_content' => 'stale content',
            'no_categories' => 'no categories',
            'no_tags'       => 'no tags',
            'missing_faq'   => 'no answer-style structure',
            'short_title'   => 'short title',
        );
        $gap_descriptions = array_map( static fn( $g ) => $labels[ $g ] ?? $g, $gaps );
        $reason = 'Existing content has: ' . implode( ', ', $gap_descriptions ) . '.';

        $opportunities[] = array(
            'opportunity_type'  => 'refresh',
            'source_post_id'    => $source_post_id,
            'source_url'        => esc_url_raw( $source_url ),
            'source_type'       => sanitize_text_field( $source_type ),
            'title'             => sanitize_text_field( $title ),
            'word_count'        => $word_count,
            'modified_at'       => $modified_at,
            'seo_score_basic'   => $seo,
            'aeo_score_basic'   => $aeo,
            'gaps'              => $gaps,
            'suggested_actions' => array_values( array_unique( $actions ) ),
            'priority'          => $priority,
            'reason'            => $reason,
        );
    }

    usort( $opportunities, static function ( $a, $b ) {
        $order = array( 'high' => 0, 'medium' => 1, 'low' => 2 );
        return ( $order[ $a['priority'] ] ?? 2 ) <=> ( $order[ $b['priority'] ] ?? 2 );
    } );

    return $opportunities;
}
```

---

### Step 2 — Rewrite `ACB_Customer_Scans::generate_suggestions_from_scan()`

File: `includes/customers/class-acb-customer-scans.php`
Replace the existing method body (lines 64–91) entirely.

The new version:
- Adds a duplicate guard closure (inline, no new method needed)
- Keeps Path 1: new topic-gap suggestions from `analyze_external_site()`
- Adds Path 2: per-post opportunity detection from `analyze_scan_posts()`
- Path 2 uses `$opp['title']` as the suggestion title and `$opp['reason']` as the summary

```php
public static function generate_suggestions_from_scan( int $customer_id, array $payload, int $scan_id = 0 ): int {
    global $wpdb;

    $table   = $wpdb->prefix . ACB_Customer_DB::TABLE_SUGGESTIONS;
    $created = 0;

    $is_duplicate = static function ( string $title ) use ( $wpdb, $table, $customer_id ): bool {
        return (bool) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$table}
             WHERE customer_id = %d AND title = %s
             AND status NOT IN ('dismissed','blocked')
             LIMIT 1",
            $customer_id,
            $title
        ) );
    };

    // Path 1: new topic-gap suggestions.
    $site_data   = ACB_Customer_Scan_Adapter::to_site_data( $payload );
    $analysis    = ACB_Content_Gap_Analyzer::analyze_external_site( $site_data );
    $suggestions = $analysis['suggestions'] ?? array();

    foreach ( $suggestions as $suggestion ) {
        $title = sanitize_text_field( (string) ( $suggestion['topic'] ?? '' ) );
        if ( $title === '' || $is_duplicate( $title ) ) {
            continue;
        }
        $result = ACB_Customer_Suggestions::create( array(
            'customer_id'    => $customer_id,
            'scan_id'        => $scan_id ?: null,
            'title'          => $title,
            'summary'        => (string) ( $suggestion['rationale'] ?? '' ),
            'source_payload' => $suggestion,
            'status'         => ACB_Customer_Suggestions::STATUS_SUGGESTED,
        ) );
        if ( ! is_wp_error( $result ) ) {
            $created++;
        }
    }

    // Path 2: per-post SEO/AEO opportunity detection.
    $posts         = (array) ( $payload['posts'] ?? array() );
    $opportunities = ACB_Content_Gap_Analyzer::analyze_scan_posts( $posts );

    foreach ( $opportunities as $opp ) {
        $title = sanitize_text_field( (string) ( $opp['title'] ?? '' ) );
        if ( $title === '' || $is_duplicate( $title ) ) {
            continue;
        }
        $result = ACB_Customer_Suggestions::create( array(
            'customer_id'    => $customer_id,
            'scan_id'        => $scan_id ?: null,
            'title'          => $title,
            'summary'        => (string) ( $opp['reason'] ?? '' ),
            'source_payload' => $opp,
            'status'         => ACB_Customer_Suggestions::STATUS_SUGGESTED,
        ) );
        if ( ! is_wp_error( $result ) ) {
            $created++;
        }
    }

    return $created;
}
```

---

### Step 3 — Update `class-acb-customers-page.php`

File: `includes/admin/class-acb-customers-page.php`

#### 3a — Add three action handlers at the end of `handle_post_actions()`, before the closing `}`

The existing last handler ends at line 155 (closing of `check_connection` block). Add after it:

```php
        if ( $action === 'run_scan' ) {
            $customer_id = absint( $_POST['customer_id'] ?? 0 );
            $result      = ACB_Remote_Connector::call_scan( $customer_id );
            if ( is_wp_error( $result ) ) {
                add_settings_error( 'acb_customers', 'acb_customers_scan', $result->get_error_message(), 'error' );
                return;
            }
            add_settings_error(
                'acb_customers',
                'acb_customers_scan',
                sprintf(
                    /* translators: %d: scan ID */
                    __( 'Scan complete (scan #%d). Suggestions have been generated.', 'autonomous-content-bot' ),
                    (int) $result
                ),
                'success'
            );
        }

        if ( $action === 'approve_suggestion' ) {
            $suggestion_id = absint( $_POST['suggestion_id'] ?? 0 );
            ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_APPROVED );
            add_settings_error( 'acb_customers', 'acb_customers_suggestion', __( 'Suggestion approved.', 'autonomous-content-bot' ), 'success' );
        }

        if ( $action === 'dismiss_suggestion' ) {
            $suggestion_id = absint( $_POST['suggestion_id'] ?? 0 );
            ACB_Customer_Suggestions::update_status( $suggestion_id, ACB_Customer_Suggestions::STATUS_DISMISSED );
            add_settings_error( 'acb_customers', 'acb_customers_suggestion', __( 'Suggestion dismissed.', 'autonomous-content-bot' ), 'success' );
        }
```

#### 3b — Add "Run Scan" button in `render_provision()`

In `render_provision()`, after the existing `check_connection` form block (after line 321, the `<?php endif; ?>`), add:

```php
        <?php if ( ! empty( $customer['site_url'] ) ) : ?>
            <form method="post" style="margin-top:12px;">
                <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
                <input type="hidden" name="acb_customers_action" value="run_scan" />
                <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
                <?php submit_button( __( 'Run Scan', 'autonomous-content-bot' ), 'primary', 'submit', false ); ?>
            </form>
        <?php endif; ?>
```

#### 3c — Call `render_suggestions()` from `render_provision()`

At the end of `render_provision()`, before the final `<?php` closing, add:

```php
        <h2><?php esc_html_e( 'Content Suggestions', 'autonomous-content-bot' ); ?></h2>
        <?php self::render_suggestions( $customer_id ); ?>
```

#### 3d — Add `render_suggestions()` as a new private static method

Add after `render_provision()` (after line 323), before the class closing `}`:

```php
    private static function render_suggestions( int $customer_id ): void {
        $suggestions = ACB_Customer_Suggestions::get_by_customer( $customer_id );

        if ( empty( $suggestions ) ) {
            echo '<p><em>' . esc_html__( 'No suggestions yet. Run a scan to generate suggestions.', 'autonomous-content-bot' ) . '</em></p>';
            return;
        }

        $triageable = array( ACB_Customer_Suggestions::STATUS_SUGGESTED );

        echo '<table class="widefat striped" style="margin-top:12px;">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__( 'Title', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Type', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Priority', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Scores', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Summary', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Status', 'autonomous-content-bot' ) . '</th>';
        echo '<th>' . esc_html__( 'Actions', 'autonomous-content-bot' ) . '</th>';
        echo '</tr></thead><tbody>';

        foreach ( $suggestions as $row ) {
            $payload    = ! empty( $row['source_payload'] ) ? json_decode( $row['source_payload'], true ) : array();
            $payload    = is_array( $payload ) ? $payload : array();
            $priority   = (string) ( $payload['priority'] ?? 'medium' );
            $opp_type   = (string) ( $payload['opportunity_type'] ?? 'new_content' );
            $source_url = (string) ( $payload['source_url'] ?? '' );
            $seo        = isset( $payload['seo_score_basic'] ) ? (int) $payload['seo_score_basic'] : null;
            $aeo        = isset( $payload['aeo_score_basic'] ) ? (int) $payload['aeo_score_basic'] : null;
            $status     = (string) $row['status'];

            $score_html = '';
            if ( null !== $seo ) {
                $score_html = esc_html( "SEO {$seo} / AEO {$aeo}" );
            }

            $title_html = esc_html( $row['title'] );
            if ( $source_url !== '' ) {
                $title_html .= ' <a href="' . esc_url( $source_url ) . '" target="_blank" rel="noopener noreferrer">[view]</a>';
            }

            echo '<tr>';
            echo '<td>' . $title_html . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput -- title_html built with esc_html + esc_url
            echo '<td>' . esc_html( $opp_type ) . '</td>';
            echo '<td>' . ACB_Content_Gap_Analyzer::get_priority_badge( $priority ) . '</td>';
            echo '<td>' . esc_html( $score_html ) . '</td>';
            echo '<td>' . esc_html( wp_trim_words( (string) ( $row['summary'] ?? '' ), 20 ) ) . '</td>';
            echo '<td>' . esc_html( $status ) . '</td>';
            echo '<td>';

            if ( in_array( $status, $triageable, true ) ) {
                ?>
                <form method="post" style="display:inline;">
                    <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
                    <input type="hidden" name="acb_customers_action" value="approve_suggestion" />
                    <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
                    <input type="hidden" name="suggestion_id" value="<?php echo esc_attr( $row['id'] ); ?>" />
                    <?php submit_button( __( 'Approve', 'autonomous-content-bot' ), 'small', 'submit', false ); ?>
                </form>
                <form method="post" style="display:inline;margin-left:4px;">
                    <?php wp_nonce_field( 'acb_customers_action', 'acb_customers_nonce' ); ?>
                    <input type="hidden" name="acb_customers_action" value="dismiss_suggestion" />
                    <input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>" />
                    <input type="hidden" name="suggestion_id" value="<?php echo esc_attr( $row['id'] ); ?>" />
                    <?php submit_button( __( 'Dismiss', 'autonomous-content-bot' ), 'small delete', 'submit', false ); ?>
                </form>
                <?php
            }

            echo '</td></tr>';
        }

        echo '</tbody></table>';
    }
```

---

## Verification Ladder

Run each check in order. Stop at first failure.

### V1 — PHP lint (offline, no WP runtime needed)

```bash
php -l includes/aeo/class-content-gap-analyzer.php
php -l includes/customers/class-acb-customer-scans.php
php -l includes/admin/class-acb-customers-page.php
```

Expected: `No syntax errors detected` for all three.

### V2 — Static marker checks (offline)

```bash
# New method exists in gap analyzer
grep -n "analyze_scan_posts" includes/aeo/class-content-gap-analyzer.php
# Expected: 2 lines (declaration + docblock or just the function line)

# generate_suggestions_from_scan calls analyze_scan_posts
grep -n "analyze_scan_posts" includes/customers/class-acb-customer-scans.php
# Expected: 1 line (caller)

# run_scan action handler exists
grep -n "run_scan" includes/admin/class-acb-customers-page.php
# Expected: 2+ lines (action value in handler + hidden input in form)

# Triage handlers exist
grep -n "approve_suggestion\|dismiss_suggestion" includes/admin/class-acb-customers-page.php
# Expected: 4+ lines

# Status constants used (not the wrong Gemini names)
grep -n "STATUS_APPROVED\|STATUS_DISMISSED\|STATUS_SUGGESTED" includes/admin/class-acb-customers-page.php
# Expected: 2 lines (one per triage handler)

# No stale Gemini status names crept in
grep -n "accepted\|rejected\|published" includes/admin/class-acb-customers-page.php | grep -v "//\|__\|'pending'"
# Expected: 0 lines (none of the wrong constants)
```

### V3 — Duplicate-guard unit proof (offline script)

Create a test script that:
1. Bootstraps WP with `define('ABSPATH', ...); require WP_LOAD`
2. Calls `ACB_Customer_Scans::generate_suggestions_from_scan(4, $mock_payload, 0)` with a
   payload containing 2 posts
3. Records `$created_1`
4. Calls it again with the same payload
5. Records `$created_2`

Assert: `$created_2 === 0` (duplicate guard blocked all re-insertions).

### V4 — analyze_scan_posts unit proof (offline)

Call `ACB_Content_Gap_Analyzer::analyze_scan_posts($posts)` with a controlled array:
- Post A: word_count=50, no categories, no tags, modified_at=2 years ago → expect gaps: thin_content, no_categories, no_tags, stale_content, missing_faq; priority=high
- Post B: word_count=1000, categories=['Tech'], tags=['php'], modified_at=1 month ago, excerpt with "How to..." → expect 0 gaps → not in output

Assert:
- Post A appears in output with `priority = 'high'`
- Post B does not appear in output (no gaps)
- `seo_score_basic`, `aeo_score_basic` are integers 0–100
- `opportunity_type = 'refresh'` on all output items

### V5 — Live scan trigger on customer id 4

```
POST /wp-admin/admin.php?page=acb-customers&action=provision&id=4
Body: acb_customers_action=run_scan, customer_id=4, nonce=...
```

Check admin notice: `Scan complete (scan #N)` where N is a new integer.

Verify scan record:
```sql
SELECT id, customer_id, scanned_at, post_count, status
FROM wp_acb_customer_scans
WHERE customer_id = 4
ORDER BY id DESC LIMIT 1;
```
Expected: new row with `status = 'complete'`, `post_count > 0`.

Verify suggestions created:
```sql
SELECT id, title, status, LEFT(summary,60) AS summary_preview
FROM wp_acb_customer_suggestions
WHERE customer_id = 4
ORDER BY id DESC LIMIT 10;
```
Expected: rows with `status = 'suggested'`, mix of new-content (no `source_url`) and
per-post opportunity rows (have `source_url` in decoded `source_payload`).

### V6 — Live duplicate guard proof

Re-run scan on customer id 4 (second POST of `run_scan`).

Re-query `acb_customer_suggestions` for customer id 4.
Expected: row count unchanged (no new rows for titles that already exist).

### V7 — Live suggestion triage

Approve one suggestion via the admin UI.
```sql
SELECT id, status FROM wp_acb_customer_suggestions WHERE id = <approved_id>;
```
Expected: `status = 'approved'`.

Dismiss one suggestion via the admin UI.
```sql
SELECT id, status FROM wp_acb_customer_suggestions WHERE id = <dismissed_id>;
```
Expected: `status = 'dismissed'`.

### V8 — Regression: version gate still fires

Run the existing negative gate check:
- Temporarily set customer id 4 `connector_version = '1.0.0'`
- Call `ACB_Remote_Connector::call_scan(4)` or `call_publish(4, ...)`
- Assert `WP_Error` with code `acb_version_mismatch` and status 426
- Restore `connector_version = '1.1.0'`
- Assert customer status still passing

This is a no-code regression check. The gate logic was not touched.

---

## Artifact Update List

After Codex completes implementation:

| Artifact | Update |
|---|---|
| `QA_REPORT.md` | Create in run directory; log each V1–V8 check result with evidence |
| `SLICE6_IMPLEMENTATION_REPORT.md` | Create in run directory; summarise code changes, file list, verification results |
| `NOTES.md` | Create in run directory; record any surprises, deviations, or deferred items |
| `metrics.json` | Create in run directory; record suggestion count, scan post count, gaps breakdown |
| `SLICE6_FINAL_VERDICT.md` | Create after all AC6-1 through AC6-10 are confirmed PASS |

---

## Risks and Rollback

| Risk | Likelihood | Mitigation |
|---|---|---|
| LLM timeout during `analyze_external_site()` | Low (already has fallback) | Rule-based path fires; no regression. Per-post analysis (Path 2) is unaffected — it runs after LLM path regardless of LLM result. |
| `word_count = 0` for some posts | Low (connector always computes it) | `thin_content` gap fires — surfaced as an opportunity rather than a silent error. Acceptable. |
| Large site (500 posts) scoring loop is slow | Low (PHP loop over 500 items is < 50ms) | No batching needed. If needed in future, limit can be applied to `$posts` slice. |
| Duplicate guard SQL missing index on `(customer_id, title)` | Medium (no index declared in schema) | The `WHERE customer_id = %d AND title = %s` check will do a full-table scan on large suggestion sets. For Slice 6 scale (tens of suggestions per customer), this is acceptable. Index can be added in a later schema migration. |
| `render_suggestions()` builds HTML with `echo` inside a loop | Low (standard WP admin pattern) | All output uses `esc_html()`, `esc_url()`, `esc_attr()`. No XSS risk. |

**Rollback:**
- Revert 3 files to their state before this slice.
- No schema changes to undo.
- Any suggestion rows created can be deleted from `acb_customer_suggestions` with a targeted DELETE if needed.

---

## Acceptance Criteria Mapping

| AC | Criterion | Covered by |
|---|---|---|
| AC6-1 | "Run Scan" button triggers `call_scan()` | Step 3a (`run_scan` handler) + Step 3b (button) |
| AC6-2 | Scan → adapter → gap analyzer → suggestions | Step 2 (both paths in `generate_suggestions_from_scan`) |
| AC6-3 | Suggestions stored as `STATUS_SUGGESTED` | Step 2 (both paths use `STATUS_SUGGESTED`) |
| AC6-4 | No duplicates on re-scan | Step 2 (`$is_duplicate` closure) |
| AC6-5 | Admin lists suggestions with status, title, summary | Step 3c/3d (`render_suggestions`) |
| AC6-6 | Approve/dismiss transitions work | Step 3a (handlers) + Step 3d (forms in table) |
| AC6-7 | PHP lint passes | V1 |
| AC6-8 | Version gate still fires on id 3 | V8 |
| AC6-9 | Live `call_scan()` produces scan record | V5 |
| AC6-10 | Suggestions appear in admin for id 4 | V5 |

---

## Approval Checkpoint

**STOP. Do not begin implementation until human confirms:**

- [ ] Slice 6 scope as documented is approved
- [ ] Per-post opportunity detection (`analyze_scan_posts`) is the correct product direction
- [ ] Duplicate guard approach (title + customer_id, skip if not dismissed/blocked) is acceptable
- [ ] Three-file touch list is complete (no other files need changes)
- [ ] Status constants confirmed: `STATUS_APPROVED` / `STATUS_DISMISSED` / `STATUS_SUGGESTED` (not the Gemini variants)
- [ ] Connector version stays at `1.1.0` (no bump for Slice 6)

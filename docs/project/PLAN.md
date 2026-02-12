# docs/project/PLAN.md — Phase 12: Integration Expansion Cycle

**Mission:** Add 4 improvements — (A) UI button consistency, (B) Google Ads keyword intelligence, (C) GA4 before/after performance dashboard, (D) Facebook + Instagram social posting via Meta Graph API.

**Approach:** Correctness > speed. Security first for all OAuth/token handling. Minimal diffs where feasible; new integrations get new files.

---

## Architecture Overview

```
Phase A: UI Consistency        → CSS + markup only (no new files)
Phase B: Google Ads Keywords   → new class-google-ads-client.php + settings + UI wiring
Phase C: GA4 Performance       → new optimizer subtab + dashboard widget (reuses existing analytics agent)
Phase D: Meta Social           → new class-facebook-provider.php + class-instagram-provider.php + settings
```

---

## Phase A — UI Button Consistency Pass

**Goal:** Normalize button classes, sizes, spacing, and text conventions across all journey CTAs.

**Principle:** Copy + class changes only. No layout refactors.

### A.1 — Define standard CSS utility classes

**File:** `assets/css/admin.css`

Add:
```css
/* Button utilities */
.acb-btn-full-width     { width: 100%; }
.acb-btn-success        { background: #00a32a; border-color: #00a32a; color: #fff; }
.acb-btn-success:hover  { background: #008a20; border-color: #008a20; color: #fff; }
.acb-btn-danger         { color: #d63638; }
.acb-btn-danger:hover   { color: #a02020; }
.acb-btn-group          { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }
.acb-btn-group--stack   { flex-direction: column; }
.acb-card .acb-card-cta { margin-top: auto; }  /* push CTAs to bottom of flex cards */
```

**Est:** ~20 lines CSS

### A.2 — Replace inline style overrides with utility classes

**File:** `includes/aeo/class-aeo-admin.php`

| Location | Before | After |
|----------|--------|-------|
| Review Approve button (~line 4918) | `style="width: 100%; background: #00a32a; ..."` | `class="button button-large acb-btn-full-width acb-btn-success"` |
| Review Request Revision (~line 4932) | `style="width: 100%; margin-top: 10px;"` | `class="button button-large acb-btn-full-width"` |
| Review Reject (~line 4951) | `style="width: 100%; color: #d63638;"` | `class="button button-large acb-btn-full-width acb-btn-danger"` |
| Quick Approve (~line 4805) | `style="color: #00a32a;"` | `class="button button-small acb-btn-success"` (text-color variant) |
| Various dashboard card buttons | `style="margin-top: 15px;"` / `10px` / `15px 0 0 0` | Wrap in `<div class="acb-btn-group">` or use consistent `style="margin-top: 12px;"` |

**Est:** ~15 targeted line edits in aeo-admin, ~5 in cockpit

### A.3 — Standardize CTA text conventions

**Rules:**
- Navigation CTAs: Title Case + arrow → (e.g., "Plan These Topics →")
- Action buttons: Title Case, no arrow (e.g., "Generate Now", "Save Settings")
- Destructive: same casing, use `.acb-btn-danger` class

**File:** `includes/admin/class-acb-content-cockpit.php`

| Line | Before | After |
|------|--------|-------|
| ~207 | "Add schema markup →" | "Add Schema Markup →" (match line 188) |
| ~460 | `button button-primary button-small` | `button button-small` (don't combine primary+small) |

**Est:** ~5 text/class corrections

### A.4 — Verification

```bash
# V-A1: No inline width/color overrides on review buttons
grep -n 'style="width: 100%' includes/aeo/class-aeo-admin.php  # expect 0 matches
# V-A2: Utility classes exist
grep -n 'acb-btn-full-width' assets/css/admin.css  # expect 1+ matches
# V-A3: Consistent casing
grep -n 'Add schema markup' includes/admin/class-acb-content-cockpit.php  # expect 0 (lowercase gone)
# V-A4: PHP lint
php -l assets/css/admin.css  # N/A (CSS)
php -l includes/aeo/class-aeo-admin.php
php -l includes/admin/class-acb-content-cockpit.php
```

---

## Phase B — Google Ads Keyword Intelligence

**Goal:** Connect to Google Ads API (Keyword Planner) to fetch search volume, competition, and trend data for keywords. Use this to rank "ideal words" in the planner and optimizer.

### B.1 — New class: `includes/class-google-ads-client.php`

**Responsibilities:**
- Authenticate via OAuth 2.0 refresh-token flow (client_id, client_secret, refresh_token)
- Send `developer-token` header on every request
- Support optional `login-customer-id` header for MCC (manager account) setups
- Call `KeywordPlanIdeaService.GenerateKeywordIdeas` endpoint
- Return structured keyword data: search volume, competition (LOW/MEDIUM/HIGH), trend (monthly searches array), CPC

**API:** `https://googleads.googleapis.com/v23/customers/{customer_id}:generateKeywordIdeas`

**Auth:** OAuth 2.0 refresh-token flow + developer token header:
```
Authorization: Bearer {access_token}       ← exchanged from refresh_token via https://oauth2.googleapis.com/token
developer-token: {developer_token}
login-customer-id: {login_customer_id}     ← optional, for MCC accounts
```

**Token exchange:** `POST https://oauth2.googleapis.com/token` with `grant_type=refresh_token`, `client_id`, `client_secret`, `refresh_token`. Cache access token in transient (`acb_gads_access_token`, expires 5 min before actual expiry).

**Security (MANDATORY):**
- Never log tokens (`developer_token`, `refresh_token`, `client_secret`, `access_token`) via `$this->info()`, `$this->debug()`, `error_log()`, or any logging call
- Never include tokens in LLM prompts or state objects
- All token fields sanitized with `sanitize_text_field()` on save
- All rendered values escaped with `esc_attr()` / `esc_html()`

**Methods:**
```php
class ACB_Google_Ads_Client {
    private const API_VERSION = 'v23';

    public function __construct( array $options );
    public function is_configured(): bool;
    public function get_keyword_ideas( array $keywords, string $language_code = 'en', string $geo_target = '2840' ): array;
    public function get_keyword_metrics( array $keywords ): array;
    public function test_connection(): array;
    private function get_access_token(): string;  // refresh-token exchange + transient cache
    private function make_request( string $endpoint, array $data ): array;
}
```

> **Future adapter note:** Google Trends now has an official "Google Trends API (Alpha)" program. If access is granted, a `ACB_Trends_Client` adapter could supplement Keyword Planner data with real-time trending signals. Keep Keyword Planner as the primary source; Trends Alpha is optional/future.

**Return format for `get_keyword_ideas()`:**
```php
[
    [
        'keyword'           => 'content marketing strategy',
        'avg_monthly_searches' => 12100,
        'competition'       => 'MEDIUM',
        'competition_index' => 54,
        'low_top_of_page_bid'  => 2.50,
        'high_top_of_page_bid' => 8.75,
        'monthly_search_volumes' => [ /* last 12 months */ ],
        'trend_direction'   => 'rising',  // computed: rising/stable/declining
    ],
    // ...
]
```

**Est:** ~250 lines new file

### B.2 — Settings fields for Google Ads

**File:** `autonomous-content-bot.php`

Add to settings defaults:
```php
'google_ads_developer_token'   => '',
'google_ads_customer_id'       => '',
'google_ads_login_customer_id' => '',  // optional — MCC manager account ID
'google_ads_client_id'         => '',
'google_ads_client_secret'     => '',
'google_ads_refresh_token'     => '',
'enable_keyword_intelligence'  => false,
```

Add to sanitizer:
```php
$sanitized['google_ads_developer_token']   = sanitize_text_field( $input['google_ads_developer_token'] ?? '' );
$sanitized['google_ads_customer_id']       = sanitize_text_field( $input['google_ads_customer_id'] ?? '' );
$sanitized['google_ads_login_customer_id'] = sanitize_text_field( $input['google_ads_login_customer_id'] ?? '' );
$sanitized['google_ads_client_id']         = sanitize_text_field( $input['google_ads_client_id'] ?? '' );
$sanitized['google_ads_client_secret']     = sanitize_text_field( $input['google_ads_client_secret'] ?? '' );
$sanitized['google_ads_refresh_token']     = sanitize_text_field( $input['google_ads_refresh_token'] ?? '' );
$sanitized['enable_keyword_intelligence']  = ! empty( $input['enable_keyword_intelligence'] );
```

Add to settings page render (in the existing Analytics/API section). Render `client_secret`, `refresh_token`, and `developer_token` as `type="password"` fields.

**Est:** ~50 lines (defaults + sanitizer + settings render)

### B.3 — Wire into Content Gap Analyzer

**File:** `includes/aeo/class-content-gap-analyzer.php`

After gap analysis produces keyword suggestions, optionally enrich with Google Ads data:

```php
if ( $this->google_ads_client && $this->google_ads_client->is_configured() ) {
    $keywords_to_score = array_column( $suggestions, 'keyword' );
    $metrics = $this->google_ads_client->get_keyword_metrics( $keywords_to_score );
    // Merge metrics into suggestions, sort by score
    $suggestions = $this->rank_keywords_by_metrics( $suggestions, $metrics );
}
```

**Est:** ~40 lines

### B.4 — Wire into Planner UI

**File:** `includes/admin/class-content-planner-page.php`

When displaying planned items, show keyword intelligence data if available:
- Add a "Trend" column to the planner table showing ↑/→/↓ + monthly volume
- Color-code: green (rising), gray (stable), red (declining)

**Est:** ~25 lines (conditional column)

### B.5 — Wire into Scan Results (JS)

**File:** `assets/js/admin.js`

In the scan results table, add a "Volume" column if keyword metrics are returned:

**Est:** ~15 lines JS

### B.6 — AJAX endpoint for on-demand keyword lookup

**File:** `autonomous-content-bot.php` (or cockpit)

```php
add_action( 'wp_ajax_acb_keyword_metrics', array( $this, 'ajax_keyword_metrics' ) );
```

Handler: accepts `keywords[]` POST param, returns metrics JSON.
Security: `check_ajax_referer('acb_admin_nonce')` + `current_user_can('manage_options')`.

**Est:** ~30 lines

### B.7 — Verification

```bash
# V-B1: New class exists and parses
php -l includes/class-google-ads-client.php
# V-B2: Settings registered (7 keys: developer_token, customer_id, login_customer_id, client_id, client_secret, refresh_token, enable)
grep -n 'google_ads_developer_token' autonomous-content-bot.php  # 3+ matches (default, sanitize, render)
grep -n 'google_ads_refresh_token' autonomous-content-bot.php    # 3+ matches
# V-B3: AJAX endpoint registered
grep -n 'acb_keyword_metrics' autonomous-content-bot.php  # 1 match
# V-B4: Gap analyzer integration
grep -n 'google_ads_client' includes/aeo/class-content-gap-analyzer.php  # 1+ matches
# V-B5: Planner integration
grep -n 'trend_direction\|monthly_searches' includes/admin/class-content-planner-page.php  # 1+ matches
```

---

## Phase C — GA4 Performance Dashboard

**Goal:** Show before/after content performance for ACB-generated and ACB-optimized posts. New optimizer subtab + summary widget on main dashboard.

### C.1 — Post meta tracking: `_acb_optimized_at`

**File:** `includes/aeo/class-aeo-admin.php`

When AEO optimization actions are taken (FAQ added, schema updated, TL;DR generated), stamp the post:
```php
update_post_meta( $post_id, '_acb_optimized_at', current_time( 'mysql' ) );
```

Also stamp on initial generation:
**File:** `includes/agents/class-publisher-agent.php` (or wherever post is created)
```php
update_post_meta( $post_id, '_acb_generated_at', current_time( 'mysql' ) );
update_post_meta( $post_id, '_acb_generated_by', 'acb' );
```

**Est:** ~10 lines across 2 files

### C.2 — New method in Analytics Agent: `get_post_performance()`

**File:** `includes/agents/class-analytics-agent.php`

```php
public function get_post_performance( int $post_id, string $before_date, string $after_date ): array {
    // Fetch GA4 metrics for specific page path in two date ranges
    // Returns: [ 'before' => [...metrics], 'after' => [...metrics], 'change' => [...deltas] ]
}

public function get_acb_content_performance_summary(): array {
    // Query all posts with _acb_generated_by = 'acb'
    // For each, compare 30 days before optimization vs 30 days after
    // Return aggregate stats
}
```

**Est:** ~80 lines

### C.3 — New optimizer subtab: "Performance"

**File:** `includes/aeo/class-aeo-admin.php`

Add subtab in the "Optimize" group (after existing subtabs):
- Register: `'performance' => 'Performance'` in subtab definitions
- Render method: `render_performance_page()`

**UI:**
- Summary cards: Total ACB posts, Avg. engagement change, Avg. pageview change, Best performer
- Table: Post title | Generated | Optimized | Views (before/after) | Bounce (before/after) | Engagement (before/after) | Change %
- "Refresh Data" button (AJAX)

**AJAX:** `wp_ajax_acb_refresh_performance` → fetches fresh GA4 data, caches in transient (1 hour)

**Est:** ~200 lines (render + AJAX + caching)

### C.4 — Dashboard widget: "Content Performance"

**File:** `includes/admin/class-acb-content-cockpit.php`

Add a new widget card in the dashboard grid:
```php
<!-- Content Performance Widget -->
<div class="acb-card">
    <h3><span class="dashicons dashicons-chart-bar acb-heading-icon"></span> Content Performance</h3>
    <?php if ( $analytics_configured ) : ?>
        <div class="acb-grid-2">
            <div class="acb-stat-card--green">
                <span class="acb-stat-number"><?php echo esc_html( $perf['avg_engagement_change'] ); ?>%</span>
                <span class="acb-stat-label">Avg. Engagement Change</span>
            </div>
            <div class="acb-stat-card--blue">
                <span class="acb-stat-number"><?php echo esc_html( $perf['avg_pageview_change'] ); ?>%</span>
                <span class="acb-stat-label">Avg. Pageview Change</span>
            </div>
        </div>
        <p class="acb-card-cta"><a href="...subtab=performance">View Details →</a></p>
    <?php else : ?>
        <p>Connect Google Analytics to track content performance.</p>
        <p><a href="...page=acb-settings" class="button button-small">Configure Analytics</a></p>
    <?php endif; ?>
</div>
```

**Est:** ~40 lines

### C.5 — CSS additions

**File:** `assets/css/admin.css`

```css
.acb-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.acb-perf-table { width: 100%; border-collapse: collapse; }
.acb-perf-change--positive { color: #00a32a; }
.acb-perf-change--negative { color: #d63638; }
.acb-perf-change--neutral  { color: #50575e; }
```

**Est:** ~15 lines

### C.6 — Verification

```bash
# V-C1: Post meta stamps exist
grep -rn '_acb_optimized_at\|_acb_generated_at' includes/  # 2+ matches
# V-C2: Performance methods exist
grep -n 'get_post_performance\|get_acb_content_performance' includes/agents/class-analytics-agent.php  # 2 matches
# V-C3: Subtab registered
grep -n "'performance'" includes/aeo/class-aeo-admin.php  # 1+ matches
# V-C4: Dashboard widget
grep -n 'Content Performance' includes/admin/class-acb-content-cockpit.php  # 1 match
# V-C5: AJAX endpoint
grep -n 'acb_refresh_performance' includes/aeo/class-aeo-admin.php  # 1 match
# V-C6: PHP lint all modified files
php -l includes/agents/class-analytics-agent.php
php -l includes/aeo/class-aeo-admin.php
php -l includes/admin/class-acb-content-cockpit.php
```

---

## Phase D — Meta Social Integration (Facebook + Instagram)

**Goal:** Add Facebook Page posting and Instagram Business posting via Meta Graph API. Developer-mode tokens initially. Integrate with existing `ACB_Social_Promotion_Agent`.

**API version convention:** Both providers define a single class constant `const GRAPH_API_VERSION = 'v23.0';` — version is never scattered across methods.

### D.1 — New provider: `includes/social-providers/class-facebook-provider.php`

Implements `ACB_Social_Provider`. Uses Meta Graph API v23.0.

**API Endpoints:**
- Post: `POST https://graph.facebook.com/v23.0/{page_id}/feed`
- Test: `GET https://graph.facebook.com/v23.0/me?access_token={token}`
- Photo post: `POST https://graph.facebook.com/v23.0/{page_id}/photos`

**Credentials:**
- `facebook_page_id` — Facebook Page ID
- `facebook_page_access_token` — Long-lived Page Access Token

**Methods:**
```php
class ACB_Facebook_Provider implements ACB_Social_Provider {
    public function get_provider_id(): string;       // 'facebook'
    public function get_display_name(): string;      // 'Facebook'
    public function set_credentials( array $creds ); // page_id, page_access_token
    public function is_configured(): bool;
    public function post( $text, $options = [] );    // Post to page feed
    public function test_connection(): array;         // GET /me
    public function get_character_limit(): int;      // 63206
    public function get_credential_fields(): array;
}
```

**Security:**
- Token stored in `acb_settings` (same pattern as Twitter/LinkedIn)
- Never logged or included in LLM prompts
- `sanitize_text_field()` on save

**Est:** ~180 lines

### D.2 — New provider: `includes/social-providers/class-instagram-provider.php`

Implements `ACB_Social_Provider`. Uses Instagram Graph API (requires FB Page + linked IG Business account).

**API Endpoints:** (uses `self::GRAPH_API_VERSION` constant, shared with Facebook provider)
- Create container: `POST https://graph.facebook.com/v23.0/{ig_user_id}/media`
- Publish: `POST https://graph.facebook.com/v23.0/{ig_user_id}/media_publish`
- Test: `GET https://graph.facebook.com/v23.0/{ig_user_id}?fields=username`

**Credentials:**
- `instagram_business_id` — Instagram Business Account ID
- `facebook_page_access_token` — Reuses same Page Access Token (IG API requires it)

**Key difference from other providers:** Instagram requires a two-step publish flow (create media container → publish). Also requires an image for feed posts (carousel/image posts mandatory for feed; text-only not supported).

**Handling image requirement:**
- Use featured image from the WordPress post
- Fall back to a branded default image if no featured image
- Store `image_url` in post options

**Methods:**
```php
class ACB_Instagram_Provider implements ACB_Social_Provider {
    public function get_provider_id(): string;       // 'instagram'
    public function get_display_name(): string;      // 'Instagram'
    public function set_credentials( array $creds ); // ig_business_id, page_access_token
    public function is_configured(): bool;
    public function post( $text, $options = [] );    // Two-step: container → publish
    public function test_connection(): array;         // GET /{ig_user_id}
    public function get_character_limit(): int;      // 2200
    public function get_credential_fields(): array;
}
```

**Est:** ~220 lines

### D.3 — Register providers in Social Promotion Agent

**File:** `includes/agents/class-social-promotion-agent.php`

Add to `init_providers()`:
```php
require_once __DIR__ . '/../social-providers/class-facebook-provider.php';
require_once __DIR__ . '/../social-providers/class-instagram-provider.php';

// Initialize Facebook provider
if ( ! empty( $this->options['enable_facebook_promotion'] ) ) {
    $facebook = new ACB_Facebook_Provider();
    $facebook->set_credentials( array(
        'page_id'           => $this->options['facebook_page_id'] ?? '',
        'page_access_token' => $this->options['facebook_page_access_token'] ?? '',
    ) );
    if ( $facebook->is_configured() ) {
        $this->providers['facebook'] = $facebook;
    }
}

// Initialize Instagram provider
if ( ! empty( $this->options['enable_instagram_promotion'] ) ) {
    $instagram = new ACB_Instagram_Provider();
    $instagram->set_credentials( array(
        'ig_business_id'    => $this->options['instagram_business_id'] ?? '',
        'page_access_token' => $this->options['facebook_page_access_token'] ?? '',
    ) );
    if ( $instagram->is_configured() ) {
        $this->providers['instagram'] = $instagram;
    }
}
```

**Est:** ~25 lines

### D.4 — Update snippet generation for FB/IG

**File:** `includes/agents/class-social-promotion-agent.php`

Update the `generate_snippets()` system prompt to include Facebook and Instagram guidelines:
```
8. For Facebook: Can be longer (up to 500 characters), conversational, include a question or call-to-action
9. For Instagram: Include line breaks for readability, up to 2200 chars, add 3-5 relevant hashtags at the end
```

Update `$this->snippets_count` from 3 to dynamically match active provider count.

**Est:** ~15 lines

### D.5 — Settings fields for Meta platforms

**File:** `autonomous-content-bot.php`

Add to settings defaults:
```php
'enable_facebook_promotion'      => false,
'facebook_page_id'               => '',
'facebook_page_access_token'     => '',
'social_promotion_facebook_delay' => 0,
'enable_instagram_promotion'     => false,
'instagram_business_id'          => '',
'social_promotion_instagram_delay' => 0,
```

Add to sanitizer (7 fields).
Add to settings page render (Social section, after LinkedIn).

**Est:** ~50 lines

### D.6 — Connection test handler update

**File:** `autonomous-content-bot.php`

The existing `handle_test_social_connection()` AJAX handler needs to support `platform=facebook` and `platform=instagram`.

**Est:** ~20 lines

### D.7 — Update social promotion widget on dashboard

**File:** `includes/admin/class-acb-content-cockpit.php`

Show Facebook/Instagram status alongside Twitter/LinkedIn in the social promotion widget.

**Est:** ~10 lines

### D.8 — Verification

```bash
# V-D1: New provider files exist and parse
php -l includes/social-providers/class-facebook-provider.php
php -l includes/social-providers/class-instagram-provider.php
# V-D2: Providers implement interface
grep -n 'implements ACB_Social_Provider' includes/social-providers/class-facebook-provider.php  # 1 match
grep -n 'implements ACB_Social_Provider' includes/social-providers/class-instagram-provider.php  # 1 match
# V-D3: Registered in agent
grep -n 'facebook\|instagram' includes/agents/class-social-promotion-agent.php  # 4+ matches
# V-D4: Settings registered
grep -n 'facebook_page_id\|instagram_business_id' autonomous-content-bot.php  # 3+ matches each
# V-D5: Connection test handles new platforms
grep -n 'facebook\|instagram' autonomous-content-bot.php  # in test handler
# V-D6: All PHP files lint clean
php -l includes/agents/class-social-promotion-agent.php
php -l autonomous-content-bot.php
```

---

## Implementation Sequence

| Step | Phase | Description | Files | New Files | Est. Lines |
|------|-------|-------------|-------|-----------|------------|
| 1 | A.1 | CSS utility classes | admin.css | — | +20 |
| 2 | A.2-A.3 | Replace inline styles + text fixes | aeo-admin.php, cockpit.php | — | +20/-20 |
| 3 | B.1 | Google Ads client class | — | class-google-ads-client.php | +250 |
| 4 | B.2 | Google Ads settings | autonomous-content-bot.php | — | +30 |
| 5 | B.3-B.5 | Wire into gap analyzer + planner + JS | gap-analyzer.php, planner.php, admin.js | — | +80 |
| 6 | B.6 | Keyword metrics AJAX | autonomous-content-bot.php | — | +30 |
| 7 | C.1 | Post meta tracking | aeo-admin.php, publisher-agent.php | — | +10 |
| 8 | C.2 | Analytics agent performance methods | analytics-agent.php | — | +80 |
| 9 | C.3 | Performance subtab | aeo-admin.php | — | +200 |
| 10 | C.4 | Dashboard performance widget | cockpit.php | — | +40 |
| 11 | C.5 | Performance CSS | admin.css | — | +15 |
| 12 | D.1 | Facebook provider | — | class-facebook-provider.php | +180 |
| 13 | D.2 | Instagram provider | — | class-instagram-provider.php | +220 |
| 14 | D.3-D.4 | Register + snippet update | social-promotion-agent.php | — | +40 |
| 15 | D.5-D.6 | Meta settings + connection test | autonomous-content-bot.php | — | +70 |
| 16 | D.7 | Dashboard social widget update | cockpit.php | — | +10 |

**Total: ~1,295 lines across 10 existing files + 3 new files**

---

## New Files Created

| File | Purpose | Lines |
|------|---------|-------|
| `includes/class-google-ads-client.php` | Google Ads Keyword Planner API client | ~250 |
| `includes/social-providers/class-facebook-provider.php` | Facebook Page posting via Graph API | ~180 |
| `includes/social-providers/class-instagram-provider.php` | Instagram Business posting via Graph API | ~220 |

---

## Existing Files Modified

| File | Changes |
|------|---------|
| `assets/css/admin.css` | +utility button classes, +grid-2, +perf styles |
| `assets/js/admin.js` | +keyword volume column in scan results |
| `autonomous-content-bot.php` | +settings defaults/sanitizer/render for Google Ads + Meta |
| `includes/admin/class-acb-content-cockpit.php` | +performance widget, +social widget update, +button fixes |
| `includes/admin/class-content-planner-page.php` | +trend column |
| `includes/aeo/class-aeo-admin.php` | +performance subtab, +button class fixes, +post meta stamp |
| `includes/aeo/class-content-gap-analyzer.php` | +keyword enrichment from Google Ads |
| `includes/agents/class-analytics-agent.php` | +performance comparison methods |
| `includes/agents/class-social-promotion-agent.php` | +Facebook/Instagram provider init, +snippet update |

---

## Acceptance Criteria

| # | Criterion | How to verify |
|---|-----------|---------------|
| AC1 | All inline `style="width:100%"` and `style="color:#..."` removed from review buttons | `grep -n 'style="width: 100%' includes/aeo/class-aeo-admin.php` → 0 matches |
| AC2 | `.acb-btn-full-width`, `.acb-btn-success`, `.acb-btn-danger` classes exist in CSS | `grep` confirms presence |
| AC3 | Google Ads client can be instantiated and `is_configured()` returns bool | `php -l` passes; code review |
| AC4 | Settings page shows Google Ads developer token + customer ID fields | Code review of settings render |
| AC5 | Gap analyzer enriches keywords with volume data when Google Ads configured | Code review + `grep` |
| AC6 | Planner table shows trend column when data available | Code review |
| AC7 | `_acb_optimized_at` and `_acb_generated_at` post meta set on relevant actions | `grep -rn` confirms |
| AC8 | Performance optimizer subtab renders with summary cards + table | Code review |
| AC9 | Dashboard shows "Content Performance" widget | Code review |
| AC10 | `acb_refresh_performance` AJAX endpoint exists with nonce + cap checks | `grep` + code review |
| AC11 | Facebook provider implements `ACB_Social_Provider`, `post()` calls Graph API | Code review |
| AC12 | Instagram provider handles two-step publish flow | Code review |
| AC13 | Social promotion agent initializes FB + IG providers from settings | Code review |
| AC14 | All new settings sanitized properly | Code review of sanitizer |
| AC15 | No secrets in logs/LLM prompts — tokens never passed to `$this->info()` or similar | Code review |
| AC16 | All files pass `php -l` | `php -l` on all 12 files |

---

## Definition of Done

- [ ] All 16 acceptance criteria verified
- [ ] All verification commands pass (V-A through V-D)
- [ ] All PHP files pass `php -l`
- [ ] No inline style overrides remain on review/action buttons
- [ ] No secrets appear in logging calls
- [ ] docs/project/QA_REPORT.md updated with Phase 12 test results
- [ ] docs/project/PATCH_PLAN.md documents each change with exact search strings + rollback instructions

---

## Security Checklist

| Check | Rule |
|-------|------|
| Token storage | All API tokens stored via `sanitize_text_field()` in `acb_settings` wp_option |
| Nonce verification | All AJAX handlers use `check_ajax_referer( 'acb_admin_nonce', 'nonce' )` |
| Capability check | All handlers check `current_user_can( 'manage_options' )` |
| Output escaping | All rendered values use `esc_html()`, `esc_attr()`, `esc_url()` |
| No secrets in logs | Token values never passed to `$this->info()`, `$this->debug()`, or `error_log()` |
| Input validation | Enum fields whitelist-validated; integers bounded with `absint()` + `min/max` |
| API responses | External API responses validated before use; JSON decode errors caught |

---

## Risk Register

| # | Risk | Severity | Likelihood | Mitigation |
|---|------|----------|------------|------------|
| R1 | Google Ads API requires approved developer token | HIGH | HIGH | Document application process; test with test account token first |
| R2 | Google Ads API has rate limits (15,000 requests/day) | LOW | LOW | Cache keyword results in transient (24h); batch requests |
| R3 | Meta Graph API tokens expire (60-day long-lived) | MEDIUM | CERTAIN | Document token refresh process; add expiry warning in settings |
| R4 | Instagram requires image for feed posts | MEDIUM | CERTAIN | Use featured image; fallback to site logo; show warning if no image |
| R5 | Meta App Review required for production use | MEDIUM | CERTAIN | Build for dev mode; document review requirements in plugin docs |
| R6 | Service account credentials stored plaintext | EXISTING | — | Flag for future; out of scope this cycle |
| R7 | Large `class-aeo-admin.php` (337KB) hard to edit safely | LOW | LOW | Use targeted edits with unique search strings; always read with offset/limit |
| R8 | GA4 before/after comparison needs minimum 60 days of data | LOW | MEDIUM | Show "Insufficient data" message when < 30 days since optimization |

---

## Deliverables

| # | Deliverable | Type |
|---|-------------|------|
| 1 | 3 new PHP class files | Code |
| 2 | 10 modified existing files | Code |
| 3 | docs/project/PLAN.md (this file) | Docs |
| 4 | docs/project/PATCH_PLAN.md (change-by-change register) | Docs |
| 5 | docs/project/QA_REPORT.md update (Phase 12 section) | Docs |
| 6 | docs/project/USER_JOURNEY.md update (new integrations) | Docs |

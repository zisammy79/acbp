# OPERATIONS_GUIDE.md

Sources merged:
- docs/archive/docs/guides/OPERATIONS_GUIDE.md
- docs/archive/docs/guides/OPERATIONS_GUIDE.md
- docs/archive/docs/guides/OPERATIONS_GUIDE.md

## Autonomous Content Bot - Installation Guide

## 📦 Plugin Package Information

**File**: `autonomous-content-bot.zip`
**Size**: 137 KB
**Version**: 1.0.0
**WordPress Required**: 5.8+
**PHP Required**: 7.4+

---

## 🚀 Quick Installation

### Method 1: WordPress Admin Upload (Recommended)

1. **Login to WordPress Admin**
   - Go to your WordPress admin dashboard

2. **Navigate to Plugins**
   - Click `Plugins` → `Add New`

3. **Upload Plugin**
   - Click the `Upload Plugin` button at the top
   - Click `Choose File` and select `autonomous-content-bot.zip`
   - Click `Install Now`

4. **Activate**
   - Click `Activate Plugin` when installation completes

5. **Configure**
   - Go to `Content Bot` → `Settings` in the admin menu
   - Add your API keys (at minimum, one LLM provider is required)
   - Configure desired features

### Method 2: FTP/Manual Upload

1. **Extract the Zip File**
   - Extract `autonomous-content-bot.zip` on your computer
   - This will create an `acbp2` folder

2. **Upload via FTP**
   - Connect to your server via FTP
   - Navigate to `/wp-content/plugins/`
   - Upload the entire `acbp2` folder

3. **Activate**
   - Go to WordPress Admin → `Plugins`
   - Find "Autonomous Content Bot" in the list
   - Click `Activate`

4. **Configure**
   - Go to `Content Bot` → `Settings` in the admin menu

### Method 3: WP-CLI

```bash
# Upload to server first, then:
wp plugin install /path/to/autonomous-content-bot.zip --activate
```

---

## ⚙️ Initial Configuration

### Required Settings (Choose One LLM Provider)

**Option 1: OpenAI**
- Get API key from: https://platform.openai.com/api-keys
- Navigate to `Content Bot` → `Settings`
- Select "OpenAI" as LLM Provider
- Enter your API key in "OpenAI API Key" field
- Select models (e.g., GPT-4 for power, GPT-3.5 Turbo for speed)

**Option 2: Anthropic (Claude)**
- Get API key from: https://console.anthropic.com/
- Select "Anthropic (Claude)" as LLM Provider
- Enter your API key
- Select models (e.g., Claude Opus 4 for power, Claude Haiku for speed)

**Option 3: Google AI**
- Get API key from: https://makersuite.google.com/app/apikey
- Select "Google AI" as LLM Provider
- Enter your API key
- Select models (e.g., Gemini 2.5 Pro for power, Gemini Flash for speed)

### Image Generation (Optional but Recommended)

**Primary Provider** (choose one):
- **OpenAI DALL-E 3**: Use same OpenAI API key
- **Stability AI**: Get API key from https://platform.stability.ai/
- **Google Gemini Imagen**: Use same Google AI API key

**Fallback Providers** (free, requires API keys):
- **Pexels**: Get free API key from https://www.pexels.com/api/
- **Unsplash**: Get free API key from https://unsplash.com/developers

### Save Settings
- Click `Save Changes` at the bottom of the settings page

---

## 🧪 Testing the Installation

### 1. Test LLM Connection

1. Go to `Content Bot` → `Settings`
2. Scroll to API Configuration section
3. Click `Test Connection` button (via browser console or custom UI)
4. Should return: "Connection successful" message

### 2. Run Manual Generation

1. Create or select a blog post to use as inspiration
2. Go to `Content Bot` → `Settings`
3. Click `Generate Now` button
4. Check the logs: `Content Bot` → `Logs`
5. Verify a new draft post is created

### 3. Check Generated Content

1. Go to `Posts` → `All Posts`
2. Find the new draft post (will have `[Generated]` in title or custom meta)
3. Verify:
   - Article has rich formatting (headings, blockquotes, lists)
   - Three images are inserted
   - Content is unique and relevant

---

## 🔧 Advanced Features Configuration

### Enable Analytics & Optimization

**Requirements**:
- Google Cloud Service Account with Analytics Data API and Search Console API access
- GA4 Property ID
- Service account JSON credentials

**Setup**:
1. Go to `Content Bot` → `Settings` → Analytics & Optimization
2. Check "Enable Google Analytics Integration"
3. Enter GA4 Property ID (numeric only, e.g., 123456789)
4. Paste entire service account JSON credentials
5. Enter Search Console site URL
6. Enable "Content Refresh Queue" and/or "Smart Internal Linking" as desired
7. Save changes

### Enable Social Media Promotion

**Twitter/X Setup**:
1. Create app at: https://developer.twitter.com/
2. Generate API credentials (OAuth 1.0a)
3. In plugin settings → Social Media Promotion:
   - Check "Enable Social Promotion"
   - Check "Enable X (Twitter) Promotion"
   - Enter API Key, API Secret, Access Token, Access Token Secret
   - Set delay (0 for immediate posting)

**LinkedIn Setup**:
1. Create app at: https://www.linkedin.com/developers/
2. Generate OAuth 2.0 access token with `w_member_social` scope
3. Get Person URN from `/v2/me` endpoint
4. In plugin settings:
   - Check "Enable LinkedIn Promotion"
   - Enter Access Token and Person URN
   - Set delay (0 for immediate posting)

---

## 🎯 AEO (Answer Engine Optimization) Setup

The AEO module optimizes your site for AI crawlers and answer engines (ChatGPT, Gemini, Perplexity, etc.).

### 1. Access AEO Dashboard

1. Navigate to `AEO` in the admin menu
2. Dashboard shows overview of all AEO metrics
3. Check Schema Coverage, Crawl Health, FAQ stats

### 2. Configure Organization Details

1. Go to `AEO` → `Organization`
2. Fill in business information:
   - Organization/Brand Name (required)
   - Legal Name (if different)
   - Description
   - Logo URL
   - Phone, Email, Address
   - Hours of Operation
   - Service Areas
   - Founding Year
   - Price Range
3. Add Social Profiles (Facebook, Twitter, LinkedIn, Instagram, YouTube)
4. Toggle "Use LocalBusiness Schema" if you have a physical location
5. Click `Save Organization Details`

### 3. Generate About/LLM Page (Truth Pack)

1. On the Organization page, scroll to "About Us Page Generator"
2. Click `Generate/Update About Us Page`
3. Page is created as draft with noindex for safety
4. Edit and publish when ready

### 4. Create FAQ Sets

1. Go to `AEO` → `FAQ Sets`
2. Create sets with title and Q&A pairs
3. These can be attached to any post/page via metabox
4. Enable "Auto-append FAQ to generated posts" if desired

### 5. Run Visibility Audit

1. Go to `AEO` → `Visibility`
2. Review diagnostic results (pass/warn/fail)
3. Check robots.txt analysis for AI bot status
4. Review recommended robots.txt snippets
5. Configure cornerstone pages for internal linking
6. Set max links per article

### 6. Configure llms.txt

1. Go to `AEO` → `llms.txt`
2. Click `Generate from Site Data`
3. Edit content as needed
4. Click `Save Content` (stores in database, served virtually)
5. Optional: Click `Write File` to create physical /llms.txt

### 7. Configure humans.txt

1. Go to `AEO` → `humans.txt`
2. Click `Generate from Authors`
3. Edit content as needed
4. Save and optionally write physical file

### 8. Verify Schema Output

1. Return to `AEO` → `Dashboard`
2. Check "Schema Validation Self-Test" panel
3. All tests should show green (passed)
4. View page source on frontend to verify JSON-LD output

### Multilingual Sites (WPML/Polylang)

If a multilingual plugin is detected:
1. Language tabs appear on Organization page
2. Set organization details per language
3. Empty fields inherit from default language
4. Schema output auto-detects current language

### 9. Configure Pipeline (F19)

1. Go to `AEO` → `Pipeline Config`
2. Review all 18 pipeline stages
3. Enable/disable optional stages as needed
4. Or select a preset:
   - **Minimal**: Fast generation, core stages only
   - **Balanced**: Recommended for most sites
   - **Comprehensive**: All features enabled
   - **SEO Focused**: Emphasizes SEO stages
   - **Quality First**: Maximum quality checks

### 10. Set Up Review Workflow (F18)

1. Go to `AEO` → `Review Queue` → Settings tab
2. Enable "Require human review for AI content"
3. Set quality threshold (posts below this go to review)
4. Configure notification email
5. Posts pending review appear in Review Queue

### 11. Configure Content Refresh (F20)

1. Go to `AEO` → `Content Refresh` → Settings tab
2. Set staleness threshold (default: 60)
3. Enable "Auto-scan for stale content" for daily scans
4. Choose default refresh type
5. Enable "Submit refreshed content for review" if using review workflow
6. Click "Scan for Candidates" to find stale posts

### 12. Review AEO Dashboard (F21)

1. Return to `AEO` → `Dashboard`
2. Check your **AEO Readiness Score** (aim for 70+)
3. Review **Score Breakdown** to identify weak areas
4. Address items in **Recommendations** panel
5. Monitor **Recent Activity** for generation/review events

---

## 📋 Post-Installation Checklist

### Core Setup
- [ ] Plugin activated successfully
- [ ] At least one LLM provider API key configured
- [ ] LLM connection test passed
- [ ] Image generation configured (primary or fallback)
- [ ] Test generation completed successfully
- [ ] Draft post created with 3 images
- [ ] Logs are working (check `Content Bot` → `Logs`)

### AEO Module (Foundation)
- [ ] Organization details configured
- [ ] About/LLM page generated
- [ ] FAQ sets created (optional)
- [ ] Visibility audit reviewed
- [ ] Cornerstone pages marked
- [ ] llms.txt configured
- [ ] humans.txt configured
- [ ] Schema self-test passing

### AEO Module (Advanced F13-F21)
- [ ] Sources/Citations enabled on posts (F13)
- [ ] Content Brief Agent enabled (F14)
- [ ] Competitor URLs configured (F15)
- [ ] SERP Strategy Agent enabled (F16)
- [ ] Originality checks configured (F17)
- [ ] Review workflow enabled if needed (F18)
- [ ] Pipeline stages customized (F19)
- [ ] Content refresh settings configured (F20)
- [ ] AEO Readiness Score reviewed (F21)

### Advanced Features (Optional)
- [ ] Analytics integration configured
- [ ] Social promotion configured
- [ ] Scheduled generation enabled
- [ ] Content refresh auto-scan enabled
- [ ] Internal linking enabled
- [ ] Quality gate thresholds set

---

## 🔒 Security Recommendations

1. **API Keys**:
   - Never share your API keys
   - Use environment-specific keys (dev/prod)
   - Rotate keys periodically

2. **File Permissions**:
   - Ensure `/wp-content/acb-logs/` is not publicly accessible
   - `.htaccess` file protects logs automatically

3. **WordPress Security**:
   - Keep WordPress updated
   - Use strong admin passwords
   - Limit `manage_options` capability to trusted users

4. **Rate Limits**:
   - Monitor API usage to avoid hitting provider limits
   - Use "Posts Per Run" setting to control generation frequency

---

## 📁 Plugin File Structure

```
acbp2/
├── autonomous-content-bot.php         # Main plugin file
├── readme.txt                          # WordPress readme
├── publish_content.php                 # Helper script
├── assets/
│   ├── css/
│   │   ├── admin.css                  # Admin styles
│   │   ├── aeo-admin.css              # AEO admin styles
│   │   └── frontend.css               # Frontend styles
│   └── js/
│       ├── admin.js                   # Admin JavaScript
│       └── aeo-admin.js               # AEO admin scripts
└── includes/
    ├── class-orchestrator.php          # Pipeline controller
    ├── class-llm-client.php            # LLM factory/facade
    ├── class-base-agent.php            # Agent base class
    ├── class-content-state.php         # State container
    ├── class-content-planner.php       # Content planning
    ├── admin/
    │   └── class-content-planner-page.php # Planner UI
    ├── aeo/                             # AEO Module (F1-F21)
    │   ├── class-aeo-module.php        # AEO loader
    │   ├── class-aeo-admin.php         # Dashboard + admin pages (5700+ lines)
    │   ├── class-aeo-schema.php        # JSON-LD generation
    │   ├── class-aeo-faq.php           # FAQ management
    │   ├── class-aeo-sources.php       # Sources/Citations (F13)
    │   ├── class-aeo-llms-txt.php      # llms.txt generator
    │   ├── class-aeo-humans-txt.php    # humans.txt generator
    │   ├── class-aeo-multilingual.php  # WPML/Polylang support
    │   ├── class-value-gate.php        # Quality scanner
    │   ├── class-readability-checker.php # Flesch/accessibility (F6)
    │   ├── class-content-gap-analyzer.php # Content gaps
    │   ├── class-originality-checker.php # Plagiarism checks (F17)
    │   ├── class-review-workflow.php   # Human review (F18)
    │   ├── class-pipeline-config.php   # Pipeline UI (F19)
    │   └── class-content-refresh-manager.php # Smart refresh (F20)
    ├── llm-providers/
    │   ├── interface-llm-provider.php  # Provider interface
    │   ├── class-base-llm-provider.php # Provider base
    │   ├── class-openai-client.php     # OpenAI integration
    │   ├── class-anthropic-client.php  # Anthropic integration
    │   └── class-google-client.php     # Google AI integration
    ├── agents/
    │   ├── class-content-analysis-agent.php
    │   ├── class-topic-selection-agent.php
    │   ├── class-seo-analysis-agent.php
    │   ├── class-content-brief-agent.php    # Content Brief (F14)
    │   ├── class-competitor-analysis-agent.php # Competitor Analysis (F15)
    │   ├── class-serp-strategy-agent.php    # SERP Strategy (F16)
    │   ├── class-article-generation-agent.php
    │   ├── class-image-prompt-agent.php
    │   ├── class-image-generation-agent.php
    │   ├── class-internal-linking-agent.php
    │   ├── class-wordpress-publisher-agent.php
    │   ├── class-analytics-agent.php
    │   ├── class-content-refresh-agent.php
    │   └── class-social-promotion-agent.php
    └── social-providers/
        ├── interface-social-provider.php
        ├── class-twitter-provider.php
        └── class-linkedin-provider.php
```

---

## 🆘 Troubleshooting

### Plugin Won't Activate

**Error**: "Plugin file does not exist"
- **Fix**: Ensure folder is named `acbp2` inside `/wp-content/plugins/`
- **Fix**: Re-extract zip file and upload again

**Error**: "The plugin does not have a valid header"
- **Fix**: Ensure `autonomous-content-bot.php` is not corrupted
- **Fix**: Re-download and re-upload the plugin

### Generation Fails

**Error**: "No LLM provider configured"
- **Fix**: Add at least one API key (OpenAI, Anthropic, or Google)

**Error**: "API request failed: Unauthorized"
- **Fix**: Verify API key is correct and active
- **Fix**: Check API key permissions/quotas with provider

**Error**: "Image generation failed"
- **Fix**: Configure fallback APIs (Pexels/Unsplash)
- **Fix**: Check image API key validity

### No Draft Created

- **Check Logs**: Go to `Content Bot` → `Logs` for detailed errors
- **Check Source Post**: Ensure source post has sufficient content (>300 words)
- **Check Permissions**: Ensure WordPress can create posts

### Cron Not Running

- **Verify Cron**: Use plugin like "WP Crontrol" to verify schedule
- **Alternative**: Set up system cron instead of WP-Cron
- **Fix**: Disable and re-enable scheduled generation

---

## 📞 Support

For issues or questions:

1. **Check Logs**: `Content Bot` → `Logs` for detailed error messages
2. **Review Settings**: Ensure all required fields are filled
3. **Test Connection**: Use test buttons to verify API connectivity
4. **Documentation**: See `docs/dev/ENGINEERING_HISTORY.md` for advanced features

---

## 🎉 You're All Set!

Your Autonomous Content Bot plugin is now installed with the complete 21-feature AEO Evolution:

### Core Content Generation
✅ Generate SEO-optimized articles with AI
✅ Create and insert 3 relevant images per article
✅ Analyze content performance with Google Analytics
✅ Auto-promote on Twitter and LinkedIn
✅ Build strategic internal links

### AEO Foundation (F1-F12)
✅ Inject Organization, Person, FAQ, and Product schemas
✅ Generate llms.txt and humans.txt for AI crawlers
✅ Create Truth Pack (About/LLM page) for authoritative business info
✅ Run crawlability audits and detect AI bot access
✅ Quality gate with readability and accessibility checks
✅ Multilingual support for WPML/Polylang

### AEO Advanced (F13-F16)
✅ Sources/Citations with schema markup
✅ Content Brief Agent for pre-writing intelligence
✅ Competitor Analysis for differentiation insights
✅ SERP Feature Strategy for featured snippets

### AEO Enterprise (F17-F21)
✅ Originality checking with MinHash fingerprinting
✅ Human review workflow with approval routing
✅ Granular pipeline customization (18 stages, 5 presets)
✅ Smart content refresh with staleness scoring
✅ Enhanced dashboard with AEO Readiness Score

**Next Steps**:
1. Configure your Organization details in `AEO` → `Organization`
2. Run a Visibility Audit in `AEO` → `Visibility`
3. Review your AEO Readiness Score in `AEO` → `Dashboard`
4. Address any recommendations shown
5. Click `Generate Now` to create your first AI-powered article!

---

**Plugin Version**: 2.0.0
**Last Updated**: February 3, 2026
**Minimum Requirements**: WordPress 5.8+, PHP 7.4+

## Upgrade Guide - Autonomous Content Bot v1.1.0

## 🚀 Quick Upgrade Steps

### 1. Backup First (Critical!)
```bash
# Backup WordPress database
wp db export backup-$(date +%Y%m%d).sql

# Backup plugin files
cp -r wp-content/plugins/autonomous-content-bot backup-acb-plugin
```

### 2. Install Updated Plugin

**Via WordPress Admin (Recommended):**
1. Go to **Plugins → Installed Plugins**
2. Deactivate "Autonomous Content Bot"
3. Click **Delete** (settings are preserved)
4. Go to **Plugins → Add New → Upload Plugin**
5. Choose `autonomous-content-bot-v1.1.0.zip`
6. Click **Install Now**, then **Activate**

**Via FTP/File Manager:**
1. Deactivate plugin via WordPress admin
2. Delete `/wp-content/plugins/autonomous-content-bot/` directory
3. Upload new plugin folder to `/wp-content/plugins/`
4. Activate via WordPress admin

### 3. Verify Installation

After activation, check:
- ✅ New menu item: **Content Bot → Content Planner**
- ✅ Settings page loads without errors
- ✅ New sections: "Schema Markup" and "Content Re-optimization"
- ✅ All existing settings preserved

---

## 🎯 What's New

### Feature 1: Content Calendar & Planning
**Location:** Content Bot → Content Planner

**Quick Start:**
1. Click **Content Planner** in admin menu
2. Click **Add New** button
3. Enter:
   - **Topic**: "How to Optimize WordPress Performance"
   - **Target Date**: Tomorrow's date
   - **Notes**: Optional context
4. Click **Save Item**
5. Item will auto-generate during next cron run

**Manual Generation:**
- Click **Generate Now** button on any pending item
- Post generates immediately
- Item marked as "Generated" with link to post

### Feature 2: Schema Markup
**Location:** Content Bot → Settings → Schema Markup

**Quick Start:**
1. Scroll to **Schema Markup** section
2. Check **Enable Schema Markup** (enabled by default)
3. Select **Default Schema Type**:
   - Article (general content)
   - BlogPosting (blog posts)
   - NewsArticle (news content)
   - HowTo (tutorials)
   - Review (product reviews)
4. Click **Save Changes**

**How It Works:**
- Automatically adds JSON-LD to all new generated posts
- AI suggests optimal schema type based on content
- Includes author, dates, images, keywords in schema
- Improves rich snippets in search results

### Feature 3: Performance-Based Re-optimization
**Location:** Content Bot → Settings → Content Re-optimization

**Prerequisites:**
- Google Analytics 4 configured
- Search Console connected
- Analytics integration enabled

**Quick Start:**
1. Scroll to **Content Re-optimization** section
2. Configure thresholds:
   - **Minimum Sessions**: 100 (posts with fewer sessions flagged)
   - **Maximum Bounce Rate**: 70% (posts above this flagged)
3. **Enable Re-optimization**: Check this box
4. **Auto-Rewrite**: Keep unchecked initially (safe mode)
5. Click **Save Changes**

**How It Works:**
- Agent identifies underperforming posts from analytics
- Generates improvement suggestions using AI
- With auto-rewrite enabled: rewrites content automatically
- Re-optimized posts saved as drafts for review

---

## ⚙️ Configuration Recommendations

### For Bloggers (Small Sites)
```
Content Planner:
- Add 1-2 planned topics per week
- Review generated content before publishing

Schema Markup:
- Enable: ✅
- Default Type: BlogPosting

Re-optimization:
- Enable: ❌ (wait for more data)
- After 3 months: ✅
- Auto-Rewrite: ❌ (manual review recommended)
```

### For Publishers (Medium/Large Sites)
```
Content Planner:
- Add 5-10 planned topics per week
- Use notes field for SEO keywords

Schema Markup:
- Enable: ✅
- Default Type: Article or NewsArticle

Re-optimization:
- Enable: ✅
- Min Sessions: 500
- Max Bounce Rate: 60%
- Auto-Rewrite: ❌ initially, ✅ after testing
```

### For Agencies (Multiple Clients)
```
Content Planner:
- Plan content calendar 1 month ahead
- Use specific, branded topics

Schema Markup:
- Enable: ✅
- Default Type: Article (let AI auto-detect)

Re-optimization:
- Enable: ✅
- Configure per client's traffic levels
- Auto-Rewrite: ❌ (client approval required)
```

---

## 🔍 Testing New Features

### Test Content Planner
1. Add a test item with today's date
2. Click **Generate Now**
3. Verify post created successfully
4. Check item marked as "Generated"
5. Delete test post and item

### Test Schema Markup
1. Generate a test post
2. Publish the draft
3. View page source (Ctrl+U)
4. Search for "application/ld+json"
5. Verify schema data present
6. Test with [Google Rich Results Test](https://search.google.com/test/rich-results)

### Test Re-optimization (Safe Mode)
1. Enable re-optimization (auto-rewrite OFF)
2. Run manual generation
3. Check debug log for suggestions
4. Review `reoptimization_suggestion` in state
5. Manually review and apply suggestions

---

## 🐛 Troubleshooting

### Content Planner Not Showing
**Problem:** Menu item missing after upgrade

**Solution:**
```php
// Add to wp-config.php temporarily
define('WP_DEBUG', true);

// Check for PHP errors in debug.log
// Ensure PHP 7.4+ installed
```

### Schema Markup Not Appearing
**Problem:** No JSON-LD in post source

**Solution:**
1. Check Settings → Schema Markup is enabled
2. Regenerate the post (delete and create new)
3. Clear all caching plugins
4. Verify schema in post content (Edit post → Text editor)

### Re-optimization Not Working
**Problem:** No posts flagged for re-optimization

**Solution:**
1. Verify Analytics configured correctly
2. Check GA4 Property ID is correct
3. Ensure service account has permissions
4. Lower thresholds temporarily for testing:
   - Min Sessions: 10
   - Max Bounce Rate: 90%

### Cron Not Running Planned Content
**Problem:** Pending items not auto-generating

**Solution:**
```php
// Check cron status
wp cron event list

// Manual cron trigger for testing
wp cron event run acb_generation_cron

// Or via URL (disable WP_CRON first)
wget https://yoursite.com/wp-cron.php?doing_wp_cron
```

---

## 📊 Monitoring & Logs

### View Generation Logs
1. Go to **Content Bot → Logs**
2. Look for entries:
   - "Using planned topic: [topic]"
   - "Injecting schema markup"
   - "Starting content re-optimization"

### Check Planned Content Status
1. Go to **Content Planner**
2. Review statistics dashboard:
   - Total Items
   - Pending (awaiting generation)
   - Overdue (past target date)
   - Generated (completed)

### Monitor Re-optimization
1. Check post meta in database:
   ```sql
   SELECT post_id, meta_key, meta_value
   FROM wp_postmeta
   WHERE meta_key IN ('_acb_reoptimized', '_acb_schema_type');
   ```

---

## 🔄 Rollback Instructions

If issues occur, rollback to v1.0.0:

1. **Deactivate v1.1.0**
2. **Restore backup:**
   ```bash
   rm -rf wp-content/plugins/autonomous-content-bot
   cp -r backup-acb-plugin wp-content/plugins/autonomous-content-bot
   ```
3. **Activate old version**
4. **Restore database if needed:**
   ```bash
   wp db import backup-20260128.sql
   ```

**Note:** Planned content items will be lost (stored in `acb_planned_content` option)

---

## 🆘 Getting Help

### Debug Mode
Enable WordPress debug to see detailed errors:
```php
// Add to wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
define('SCRIPT_DEBUG', true);

// Check: wp-content/debug.log
```

### Common Error Messages

**"No published posts found"**
- Cause: Site has no published posts for inspiration
- Fix: Publish at least one post manually first

**"Failed to generate schema markup"**
- Cause: Invalid post ID or missing data
- Fix: Verify post exists and has content

**"Re-optimization failed: Class not found"**
- Cause: Incomplete file upload
- Fix: Re-upload plugin, check all files present

### Support Checklist
If reporting issues, provide:
- [ ] WordPress version
- [ ] PHP version
- [ ] Plugin version (should be 1.1.0)
- [ ] Error messages from debug.log
- [ ] Steps to reproduce
- [ ] Screenshot of settings page

---

## 📈 Performance Optimization

### Reduce Token Usage
```
Content Planner:
- Generate fewer posts per run (default: 1)

Schema Markup:
- No LLM calls (zero cost)

Re-optimization:
- Disable auto-rewrite initially
- Review suggestions before applying
```

### Caching Recommendations
```php
// Compatible with caching plugins:
- WP Super Cache: ✅
- W3 Total Cache: ✅
- Redis Object Cache: ✅

// Clear cache after:
- Schema settings change
- Re-optimization completion
- New post generation
```

---

## ✅ Post-Upgrade Checklist

- [ ] Plugin activated successfully
- [ ] All menu items visible
- [ ] Settings page loads
- [ ] New settings sections present
- [ ] Content Planner accessible
- [ ] Test generation successful
- [ ] Schema markup verified
- [ ] Logs show no errors
- [ ] Cron schedule active
- [ ] Backup confirmed
- [ ] Old plugin files removed
- [ ] Cache cleared

---

## 🎓 Best Practices

### Content Planning
1. Plan 1-2 weeks ahead
2. Use specific, SEO-focused topics
3. Add notes with target keywords
4. Review generated content before publishing

### Schema Markup
1. Let AI auto-detect type (more accurate)
2. Test with Google Rich Results Tool
3. Monitor search console for errors
4. Keep site icon updated (used in schema)

### Re-optimization
1. Start with suggestions only (no auto-rewrite)
2. Review AI suggestions for accuracy
3. Enable auto-rewrite after 10+ successful tests
4. Monitor analytics for improvement

---

**Upgrade completed successfully? Mark v1.1.0 live! 🎉**

**Questions?** Check `CHANGELOG.md` for detailed changes or `docs/guides/OPERATIONS_GUIDE.md` for common issues.

## Critical Error Troubleshooting Guide

## 🚨 Immediate Recovery Steps

### Step 1: Disable the Plugin
1. **Via FTP/File Manager:**
   - Connect to your server
   - Navigate to `/wp-content/plugins/`
   - Rename `autonomous-content-bot` to `autonomous-content-bot-disabled`
   - Site should be accessible again

2. **Via Database** (if you have phpMyAdmin):
   ```sql
   UPDATE wp_options
   SET option_value = ''
   WHERE option_name = 'active_plugins';
   ```

### Step 2: Find the Error Message

**Option A: Check WordPress Debug Log**
1. Enable debugging in `wp-config.php`:
   ```php
   define( 'WP_DEBUG', true );
   define( 'WP_DEBUG_LOG', true );
   define( 'WP_DEBUG_DISPLAY', false );
   ```
2. Check `/wp-content/debug.log` for error details

**Option B: Check PHP Error Log**
- cPanel: Error Log under Metrics
- Server: Usually `/var/log/apache2/error.log` or `/var/log/php_errors.log`

**Option C: Check Admin Email**
- WordPress sends critical error details to admin email
- Check spam folder too

---

## 🔍 Common Issues & Solutions

### Issue 1: PHP Version Too Old

**Error:** `Parse error: syntax error, unexpected ':'`

**Solution:**
The plugin requires **PHP 7.4 or higher**. Check your PHP version:
1. Create file `phpinfo.php` in your WordPress root:
   ```php
   <?php phpinfo(); ?>
   ```
2. Visit `https://yoursite.com/phpinfo.php`
3. Look for "PHP Version"
4. If < 7.4, upgrade PHP in cPanel or contact your host

**How to upgrade PHP:**
- cPanel: MultiPHP Manager → Select domain → Choose PHP 7.4+
- Plesk: PHP Settings → PHP version
- Contact host if unsure

---

### Issue 2: Missing PHP Extensions

**Error:** `Call to undefined function openssl_sign()` or similar

**Solution:**
The plugin requires these PHP extensions:
- ✅ `openssl` (for Google Analytics JWT)
- ✅ `json`
- ✅ `curl`

**Check extensions:**
1. Via phpinfo.php (see above)
2. Look for "openssl", "json", "curl" sections

**Enable missing extensions:**
- cPanel: Select PHP Extensions in MultiPHP Manager
- Contact host to enable extensions

---

### Issue 3: Memory Limit Too Low

**Error:** `Allowed memory size of X bytes exhausted`

**Solution:**
Increase PHP memory limit in `wp-config.php`:
```php
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );
```

Or in `.htaccess`:
```apache
php_value memory_limit 256M
```

---

### Issue 4: File Permissions

**Error:** `Failed to open stream` or `Permission denied`

**Solution:**
Set correct permissions:
```bash
# Files
find /path/to/wordpress/wp-content/plugins/autonomous-content-bot -type f -exec chmod 644 {} \;

# Directories
find /path/to/wordpress/wp-content/plugins/autonomous-content-bot -type d -exec chmod 755 {} \;
```

Or via FTP: Set folders to 755, files to 644

---

### Issue 5: Plugin Conflict

**Error:** Class already declared or function redefined

**Solution:**
1. Deactivate ALL other plugins
2. Activate Autonomous Content Bot alone
3. If it works, reactivate plugins one-by-one to find conflict

---

### Issue 6: Corrupted Upload

**Error:** Various syntax errors in different files

**Solution:**
1. Delete the plugin completely
2. Re-download fresh `autonomous-content-bot.zip`
3. Upload again
4. Don't extract locally then FTP - upload the ZIP directly via WordPress

---

### Issue 7: AEO Admin Menus Not Showing

**Problem:** "AEO" top-level menu or its submenus ("Organization", "Visibility") are not appearing in the WordPress admin.

**Solution:**
1.  **Verify AEO Module Files:** Ensure all files for the AEO module (`class-aeo-module.php`, `class-aeo-admin.php`, `class-aeo-schema.php`, `class-aeo-faq.php`) are correctly uploaded to `wp-content/plugins/autonomous-content-bot/includes/aeo/`.
2.  **Clear Caches:** Clear any caching plugins (e.g., LiteSpeed Cache, WP Super Cache, WP Rocket) and your browser cache.
3.  **Check Plugin Activation:** Deactivate and reactivate the "Autonomous Content Bot" plugin to ensure all hooks are re-initialized.

---

### Issue 8: FAQ Generation Failing

**Problem:** Clicking "Generate FAQs with AI" in the post/page metabox results in an error or no FAQs are generated.

**Solution:**
1.  **Check LLM API Keys:** Ensure you have configured a valid LLM API key (OpenAI, Anthropic, or Google AI) in `Content Bot -> Settings -> API & Models`.
2.  **Post Content Length:** The AI needs sufficient content to generate FAQs. Ensure the post you are trying to generate FAQs for has at least a few paragraphs of text (minimum ~100 words).
3.  **Review Logs:** Check `wp-content/acb-logs/acb.log` for any API errors or messages from the LLM client. Increase log level to `Debug` in `Content Bot -> Settings -> Logging` for more verbose output.
4.  **Internet Connection:** Ensure your WordPress site has a stable internet connection to reach the LLM provider's API.

---

### Issue 9: About Us Page Not Generating/Updating

**Problem:** Clicking "Generate/Update About Us Page" in `AEO -> Organization` settings results in an error or the page is not created/updated.

**Solution:**
1.  **Save Organization Details:** Ensure you have saved your organization details (Name, Description, etc.) in `AEO -> Organization` before attempting to generate the page.
2.  **User Capabilities:** Verify that the current WordPress user has the `publish_pages` capability (typically Administrator role).
3.  **Review Logs:** Check `wp-content/acb-logs/acb.log` for any errors during page creation or update.
4.  **Check Page Status:** If a page ID is stored, ensure the page hasn't been trashed or deleted manually.

---

### Issue 10: Schema Markup Not Appearing Correctly

**Problem:** After generating content, the JSON-LD schema is not visible in the page source or Google's Rich Results Test.

**Solution:**
1.  **Enable Schema Markup:** Ensure "Enable Schema Markup" is checked in `Content Bot -> Settings -> Schema Markup` (this still controls general Article/BlogPosting schema for non-AEO generated content, but for AEO features, the AEO module handles injection).
2.  **AEO Module Loaded:** Verify the AEO module files are correctly uploaded and active (see Issue 7).
3.  **Check `wp_head`:** The new AEO schema is injected into the `<head>` section of your site. View page source (Ctrl+U) and search for `<script type="application/ld+json"` within the `<head>` tags.
4.  **Clear Caches:** Clear any caching plugins (e.g., LiteSpeed Cache, WP Super Cache, WP Rocket) and your browser cache.
5.  **Test Tool:** Use Google's Rich Results Test tool (`https://search.google.com/test/rich-results`) to validate the schema output.
6.  **Conflicting Plugins:** Temporarily deactivate other SEO or schema plugins to rule out conflicts.

## 🛠️ Debug Plugin Test

I've created a special debug version to identify the exact issue:

### Using the Debug Plugin

1. **Download:** `autonomous-content-bot-debug.php` (see Downloads folder)

2. **Install:**
   - Upload to `/wp-content/plugins/autonomous-content-bot/`
   - Rename the old `autonomous-content-bot.php` to `autonomous-content-bot.php.bak`
   - Rename `autonomous-content-bot-debug.php` to `autonomous-content-bot.php`

3. **Activate:**
   - Go to Plugins → Activate "Autonomous Content Bot (Debug Mode)"
   - It will show exactly which file is causing the error

4. **Check Logs:**
   - Look at error_log or debug.log
   - Each file load is logged with ✓ or ✗

---

## 📋 System Requirements Checklist

Before activating, verify your server meets these requirements:

- [ ] **PHP Version**: 7.4 or higher *(Required)*
- [ ] **WordPress Version**: 5.8 or higher
- [ ] **PHP Extensions**:
  - [ ] openssl
  - [ ] json
  - [ ] curl
  - [ ] mbstring
- [ ] **PHP Memory**: 256M minimum (512M recommended)
- [ ] **Max Execution Time**: 60 seconds minimum
- [ ] **File Permissions**: Writable wp-content directory

**Quick Check Script:**
```php
<?php
echo 'PHP Version: ' . PHP_VERSION . "\n";
echo 'Memory Limit: ' . ini_get('memory_limit') . "\n";
echo 'Max Execution Time: ' . ini_get('max_execution_time') . "s\n";
echo 'OpenSSL: ' . (extension_loaded('openssl') ? 'YES' : 'NO') . "\n";
echo 'cURL: ' . (extension_loaded('curl') ? 'YES' : 'NO') . "\n";
echo 'JSON: ' . (extension_loaded('json') ? 'YES' : 'NO') . "\n";
?>
```

---

## 🔧 Manual Activation (Safe Mode)

If automatic activation fails, try manual loading:

### Create Custom Loader

1. Create file: `/wp-content/mu-plugins/acb-safe-loader.php`

```php
<?php
/**
 * Plugin Name: ACB Safe Loader
 * Description: Safely loads ACB with error handling
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Skip if already loaded
if ( defined( 'ACB_VERSION' ) ) return;

try {
    $acb_main = WP_PLUGIN_DIR . '/autonomous-content-bot/autonomous-content-bot.php';

    if ( file_exists( $acb_main ) ) {
        require_once $acb_main;
    }
} catch ( Throwable $e ) {
    // Log error
    error_log( 'ACB Load Error: ' . $e->getMessage() );

    // Show admin notice
    add_action( 'admin_notices', function() use ( $e ) {
        echo '<div class="notice notice-error"><p>';
        echo '<strong>Autonomous Content Bot Error:</strong><br>';
        echo esc_html( $e->getMessage() );
        echo '<br><small>File: ' . esc_html( $e->getFile() ) . ':' . $e->getLine() . '</small>';
        echo '</p></div>';
    });
}
```

This will show the exact error message in admin.

---

## 🆘 Still Having Issues?

### What to Provide for Support:

1. **PHP Version** (from phpinfo.php)
2. **Error Message** (from debug.log or email)
3. **WordPress Version**
4. **Hosting Provider**
5. **Other Active Plugins**

### Temporary Workaround:

If you need the site working immediately:
1. Keep the plugin deactivated
2. Contact your hosting support to:
   - Upgrade PHP to 7.4+
   - Enable required extensions
   - Increase memory limit

---

## ✅ Successful Activation Checklist

When the plugin activates successfully, you should see:

1. ✅ No critical error
2. ✅ "Content Bot" menu appears in WordPress admin
3. ✅ Settings page loads at "Content Bot → Settings"
4. ✅ No PHP errors in debug.log
5. ✅ Site remains accessible

---

## 🔄 After Fixing the Issue

Once you've identified and fixed the problem:

1. **Re-enable the plugin:**
   - Rename folder back to `autonomous-content-bot`
   - Or activate via Plugins page

2. **Verify activation:**
   - Check for "Content Bot" menu
   - Visit Settings page
   - Check Logs page

3. **Configure:**
   - Add at least one LLM API key
   - Test connection
   - Run test generation

---

**Most Common Solution:** Upgrade to PHP 7.4+ or PHP 8.0+

If your host doesn't support PHP 7.4+, you'll need to either:
- Upgrade your hosting plan
- Switch to a host that supports modern PHP (Recommended: Cloudways, WP Engine, Kinsta, SiteGround)

---

**Need More Help?**
Check the WordPress debug.log file - it will have the exact error message that caused the critical error. Share that message for specific troubleshooting.

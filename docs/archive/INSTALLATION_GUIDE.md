# Archived - canonical: docs/guides/OPERATIONS_GUIDE.md
# This file is kept for history only.

# Autonomous Content Bot - Installation Guide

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
4. **Documentation**: See `FEATURE3_IMPLEMENTATION.md` for advanced features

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

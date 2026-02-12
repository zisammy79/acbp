# Archived - canonical: docs/guides/OPERATIONS_GUIDE.md
# This file is kept for history only.

# Upgrade Guide - Autonomous Content Bot v1.1.0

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

**Questions?** Check `CHANGELOG.md` for detailed changes or `TROUBLESHOOTING.md` for common issues.

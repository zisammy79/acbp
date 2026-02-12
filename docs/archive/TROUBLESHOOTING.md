# Archived - canonical: docs/guides/OPERATIONS_GUIDE.md
# This file is kept for history only.

# Critical Error Troubleshooting Guide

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

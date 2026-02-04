<?php
/**
 * WordPress Plugin Requirements Checker
 * Upload this file to your WordPress root directory and visit it in your browser
 * Example: https://yoursite.com/check-requirements.php
 */

echo "<h1>WordPress Plugin Requirements Check</h1>";
echo "<style>body{font-family:monospace;padding:20px;} .ok{color:green;} .error{color:red;}</style>";

// PHP Version
echo "<h2>PHP Version</h2>";
$php_version = PHP_VERSION;
$php_ok = version_compare($php_version, '7.4.0', '>=');
echo "<p class='" . ($php_ok ? 'ok' : 'error') . "'>";
echo "PHP Version: <strong>$php_version</strong> ";
echo $php_ok ? '✓ OK' : '✗ FAIL (Requires PHP 7.4+)';
echo "</p>";

// Memory Limit
echo "<h2>Memory Settings</h2>";
$memory = ini_get('memory_limit');
$memory_bytes = wp_convert_hr_to_bytes($memory);
$memory_ok = $memory_bytes >= 256 * 1024 * 1024;
echo "<p class='" . ($memory_ok ? 'ok' : 'error') . "'>";
echo "Memory Limit: <strong>$memory</strong> ";
echo $memory_ok ? '✓ OK' : '✗ WARNING (Recommend 256M+)';
echo "</p>";

// Max Execution Time
$max_time = ini_get('max_execution_time');
$time_ok = $max_time >= 60 || $max_time == 0;
echo "<p class='" . ($time_ok ? 'ok' : 'error') . "'>";
echo "Max Execution Time: <strong>{$max_time}s</strong> ";
echo $time_ok ? '✓ OK' : '✗ WARNING (Recommend 60s+)';
echo "</p>";

// Extensions
echo "<h2>Required PHP Extensions</h2>";
$extensions = array('openssl', 'curl', 'json', 'mbstring');
foreach ($extensions as $ext) {
    $loaded = extension_loaded($ext);
    echo "<p class='" . ($loaded ? 'ok' : 'error') . "'>";
    echo "$ext: " . ($loaded ? '✓ Loaded' : '✗ NOT LOADED');
    echo "</p>";
}

// WordPress Version
if (file_exists('wp-includes/version.php')) {
    require_once 'wp-includes/version.php';
    echo "<h2>WordPress Version</h2>";
    $wp_ok = version_compare($wp_version, '5.8', '>=');
    echo "<p class='" . ($wp_ok ? 'ok' : 'error') . "'>";
    echo "WordPress: <strong>$wp_version</strong> ";
    echo $wp_ok ? '✓ OK' : '✗ FAIL (Requires 5.8+)';
    echo "</p>";
}

// File Permissions
echo "<h2>File Permissions</h2>";
$wp_content = 'wp-content';
if (is_writable($wp_content)) {
    echo "<p class='ok'>wp-content directory: ✓ Writable</p>";
} else {
    echo "<p class='error'>wp-content directory: ✗ NOT WRITABLE</p>";
}

// Helper function for memory conversion
function wp_convert_hr_to_bytes($value) {
    $value = strtolower(trim($value));
    $bytes = (int) $value;
    if (false !== strpos($value, 'g')) {
        $bytes *= GB_IN_BYTES;
    } elseif (false !== strpos($value, 'm')) {
        $bytes *= MB_IN_BYTES;
    } elseif (false !== strpos($value, 'k')) {
        $bytes *= KB_IN_BYTES;
    }
    return min($bytes, PHP_INT_MAX);
}

define('KB_IN_BYTES', 1024);
define('MB_IN_BYTES', 1024 * KB_IN_BYTES);
define('GB_IN_BYTES', 1024 * MB_IN_BYTES);

echo "<hr><p><small>Delete this file after checking requirements for security.</small></p>";

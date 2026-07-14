<?php
/**
 * Decode WordPress option values (JSON, plain string, PHP serialized) with secret redaction.
 *
 * Usage: php decode_wp_option.php [--redact] <file|-]
 */

declare(strict_types=1);

function acbp_redact_key(string $key, $value)
{
    if (!is_string($value) || $value === '') {
        return $value;
    }
    if (preg_match('/token|secret|password|passwd|api[_-]?key|license|consumer|auth|bearer|credential|private/i', $key)) {
        $len = strlen($value);
        return $len <= 6 ? '[redacted]' : "[present length={$len}]";
    }
    if (preg_match('/^eyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $value)) {
        return '[present length=' . strlen($value) . ']';
    }
    return $value;
}

function acbp_redact_tree($node, ?string $parentKey = null)
{
    if (is_array($node)) {
        $out = [];
        foreach ($node as $k => $v) {
            $out[$k] = acbp_redact_tree($v, is_string($k) ? $k : $parentKey);
        }
        return $out;
    }
    if (is_object($node)) {
        return acbp_redact_tree((array) $node, $parentKey);
    }
    return is_string($node) && $parentKey ? acbp_redact_key($parentKey, $node) : $node;
}

function acbp_decode_value(string $raw)
{
    $trim = trim($raw);
    if ($trim === '') {
        return '';
    }
    $json = json_decode($trim, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return $json;
    }
    if (preg_match('/^[aOsibd]:/', $trim)) {
        $un = @unserialize($trim, ['allowed_classes' => false]);
        if ($un === false && $trim !== 'b:0;') {
            throw new RuntimeException('Invalid PHP serialized input');
        }
        return $un;
    }
    return $trim;
}

$redact = in_array('--redact', $argv, true);
$args = array_values(array_filter($argv, static fn($a) => $a !== '--redact' && $a !== $argv[0]));
$source = $args[0] ?? '-';
$raw = $source === '-' ? stream_get_contents(STDIN) : file_get_contents($source);
if ($raw === false) {
    fwrite(STDERR, "Cannot read input\n");
    exit(2);
}

try {
    $decoded = acbp_decode_value($raw);
    if ($redact) {
        $decoded = acbp_redact_tree($decoded);
    }
    echo json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'decode_failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

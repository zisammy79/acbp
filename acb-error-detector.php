<?php

/**
 * Reads the last N lines of a file in a memory-efficient way.
 *
 * @param string $filepath The path to the file.
 * @param int $lines The number of lines to read.
 * @param int $buffer The buffer size.
 * @return array An array of the last N lines.
 */
function read_last_lines($filepath, $lines = 100, $buffer = 4096) {
    if (!file_exists($filepath)) {
        return [];
    }
    $f = fopen($filepath, "rb");
    if ($f === false) {
        return [];
    }

    fseek($f, -1, SEEK_END);
    if (fread($f, 1) != "\n") $lines -= 1;
    fseek($f, 0, SEEK_SET);

    $output = '';
    $chunk = '';

    while (ftell($f) > 0 && $lines >= 0) {
        $seek = min(ftell($f), $buffer);
        fseek($f, -$seek, SEEK_CUR);
        $output = ($chunk = fread($f, $seek)) . $output;
        fseek($f, -mb_strlen($chunk, '8bit'), SEEK_CUR);
        $lines -= substr_count($chunk, "\n");
    }

    while ($lines++ < 0) {
        $output = substr($output, strpos($output, "\n") + 1);
    }

    fclose($f);
    return explode("\n", $output);
}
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

    // Get file size
    fseek($f, 0, SEEK_END);
    $file_size = ftell($f);

    if ($file_size === 0) {
        fclose($f);
        return [];
    }

    // Check if file ends with newline
    fseek($f, -1, SEEK_END);
    if (fread($f, 1) != "\n") {
        $lines -= 1;
    }

    // Start reading from the end
    $output = '';
    $pos = $file_size;

    while ($pos > 0 && $lines >= 0) {
        $seek = min($pos, $buffer);
        $pos -= $seek;
        fseek($f, $pos, SEEK_SET);
        $chunk = fread($f, $seek);
        $output = $chunk . $output;
        $lines -= substr_count($chunk, "\n");
    }

    // Trim excess lines from the beginning
    while ($lines++ < 0) {
        $newline_pos = strpos($output, "\n");
        if ($newline_pos === false) {
            break;
        }
        $output = substr($output, $newline_pos + 1);
    }

    fclose($f);

    // Filter out empty lines at the end
    $result = explode("\n", $output);
    while (!empty($result) && trim(end($result)) === '') {
        array_pop($result);
    }

    return $result;
}
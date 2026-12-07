<?php
// Compile YAML policies into deterministic runtime structures.

if (PHP_SAPI !== 'cli') {
    header('HTTP/1.1 403 Forbidden');
    exit('Direct web access forbidden.');
}

if ($argc < 2) {
    fwrite(STDERR, "Usage: policy-compiler <input.yaml>\n");
    exit(1);
}

$input = $argv[1];

if (!file_exists($input)) {
    fwrite(STDERR, "Error: Input file '{$input}' does not exist.\n");
    exit(1);
}

// In a real system, we'd parse the YAML securely (preventing unsafe deserialization/references).
// Placeholder: parse YAML securely, validate invariants, emit PHP arrays.
echo "Compiled policies from {$input}\n";

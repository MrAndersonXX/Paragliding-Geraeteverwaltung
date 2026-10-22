<?php

/**
 * Maintenance tool for the language files in lang/.
 *
 *   php scripts/translations.php check              Compare every language with German (keys and {placeholders})
 *   php scripts/translations.php export en > en.csv Export one language as CSV (key, German reference, translation)
 *   php scripts/translations.php import en en.csv   Write lang/en.json from such a CSV after review by a translator
 */

const LANG_DIR = __DIR__ . '/../lang';
const REFERENCE = 'de';

function readCatalog(string $locale): array
{
    $path = LANG_DIR . '/' . $locale . '.json';
    if (!is_file($path)) {
        fwrite(STDERR, "Language file not found: {$path}" . PHP_EOL);
        exit(1);
    }
    $catalog = json_decode((string) file_get_contents($path), true);
    if (!is_array($catalog)) {
        fwrite(STDERR, "Invalid JSON in {$path}: " . json_last_error_msg() . PHP_EOL);
        exit(1);
    }
    return $catalog;
}

function placeholders(string $text): array
{
    preg_match_all('/\{(\w+)\}/', $text, $matches);
    $names = array_unique($matches[1]);
    sort($names);
    return $names;
}

function locales(): array
{
    return array_map(static fn (string $path): string => basename($path, '.json'), glob(LANG_DIR . '/*.json') ?: []);
}

$command = $argv[1] ?? '';
$locale = preg_replace('/[^a-z]/', '', strtolower($argv[2] ?? ''));
$reference = readCatalog(REFERENCE);

if ($command === 'check') {
    $problems = 0;
    foreach (locales() as $other) {
        if ($other === REFERENCE) {
            continue;
        }
        $catalog = readCatalog($other);
        foreach (array_diff_key($reference, $catalog) as $key => $text) {
            echo "[{$other}] missing: {$key}" . PHP_EOL;
            $problems++;
        }
        foreach (array_diff_key($catalog, $reference) as $key => $text) {
            echo "[{$other}] unknown key: {$key}" . PHP_EOL;
            $problems++;
        }
        foreach (array_intersect_key($catalog, $reference) as $key => $text) {
            if (placeholders((string) $text) !== placeholders((string) $reference[$key])) {
                echo "[{$other}] placeholder mismatch: {$key}" . PHP_EOL;
                $problems++;
            }
        }
    }
    echo $problems === 0 ? 'All language files are complete.' . PHP_EOL : "{$problems} problem(s) found." . PHP_EOL;
    exit($problems === 0 ? 0 : 1);
}

if ($command === 'export' && $locale !== '') {
    $catalog = $locale === REFERENCE ? $reference : readCatalog($locale);
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['key', REFERENCE, $locale], ',', '"', '');
    foreach ($reference as $key => $text) {
        fputcsv($output, [$key, $text, $catalog[$key] ?? ''], ',', '"', '');
    }
    exit(0);
}

if ($command === 'import' && $locale !== '' && isset($argv[3])) {
    $handle = fopen($argv[3], 'r');
    if ($handle === false) {
        fwrite(STDERR, "Cannot read {$argv[3]}" . PHP_EOL);
        exit(1);
    }
    $header = fgetcsv($handle, null, ',', '"', '');
    $column = array_search($locale, array_map(static fn ($name) => trim((string) $name, "\xEF\xBB\xBF \t"), $header ?: []), true);
    if ($column === false) {
        fwrite(STDERR, "Column '{$locale}' not found in CSV header." . PHP_EOL);
        exit(1);
    }
    $imported = [];
    while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
        $key = trim((string) ($row[0] ?? ''), "\xEF\xBB\xBF \t");
        $text = (string) ($row[$column] ?? '');
        if ($key !== '' && $text !== '' && isset($reference[$key])) {
            $imported[$key] = $text;
        }
    }
    fclose($handle);
    // Keep the key order of the reference file so diffs stay readable.
    $ordered = array_intersect_key(array_replace($reference, $imported), $imported);
    file_put_contents(LANG_DIR . '/' . $locale . '.json', json_encode($ordered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    echo 'Imported ' . count($ordered) . ' of ' . count($reference) . " texts into lang/{$locale}.json" . PHP_EOL;
    exit(0);
}

fwrite(STDERR, "Usage: php scripts/translations.php check | export <lang> | import <lang> <file.csv>" . PHP_EOL);
exit(1);

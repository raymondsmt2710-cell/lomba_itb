<?php
/**
 * Pantau Api — Stylesheet Loader
 *
 * Concatenates public/css/layers/*.css into one response and caches it by
 * mtime. Serving a single file matters here: the abstract names weak rural
 * connectivity as the main risk, and `@import` would cause a chain of blocking
 * round-trips. One request, cached, no build step.
 *
 * The layer files stay separate on disk so the design system stays readable.
 */

declare(strict_types=1);

const FG_CSS_DIR = __DIR__ . '/layers';

$files = glob(FG_CSS_DIR . '/*.css') ?: [];
sort($files, SORT_STRING);

if ($files === []) {
    http_response_code(500);
    header('Content-Type: text/css; charset=utf-8');
    echo '/* Pantau Api: no stylesheet layers found */';
    exit;
}

// Cache key = newest layer mtime, so edits invalidate automatically.
$newest = 0;
foreach ($files as $file) {
    $newest = max($newest, (int)@filemtime($file));
}

$etag = 'W/"fg-' . dechex($newest) . '-' . count($files) . '"';
$ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';

header('Content-Type: text/css; charset=utf-8');
header('Cache-Control: public, max-age=300, must-revalidate');
header('ETag: ' . $etag);

if ($ifNoneMatch === $etag) {
    http_response_code(304);
    exit;
}

echo "/* Pantau Api design system — generated from public/css/layers/ */\n";

foreach ($files as $file) {
    $css = @file_get_contents($file);
    if ($css === false) {
        continue;
    }
    // Strip BOM if a editor added one, keep the content otherwise verbatim.
    if (str_starts_with($css, "\xEF\xBB\xBF")) {
        $css = substr($css, 3);
    }
    echo "\n/* ---- " . basename($file) . " ---- */\n", $css;
}

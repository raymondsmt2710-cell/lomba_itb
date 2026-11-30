<?php
/**
 * Pantau Api — Development Router
 *
 * Works with PHP's built-in development server from either project root or public/:
 *   php -S localhost:8080 router.php
 *   php -S localhost:8080 -t public router.php
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

// Prevent path traversal outside known directories
$publicDir = realpath(__DIR__ . '/public');
$publicFile = realpath(__DIR__ . '/public' . $uri);

// Executable assets under /public (e.g. the CSS aggregator at /css/flameguard.php)
if (str_ends_with($uri, '.php') && $publicFile !== false
    && str_starts_with($publicFile, $publicDir . DIRECTORY_SEPARATOR) && is_file($publicFile)) {
    require $publicFile;
    return true;
}

if ($uri !== '/' && $publicFile !== false && str_starts_with($publicFile, $publicDir . DIRECTORY_SEPARATOR) && is_file($publicFile)) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($docRoot === $publicDir) {
        return false; // Built-in server with -t public can serve directly
    }

    $mimeMap = [
        'js'   => 'application/javascript; charset=utf-8',
        'css'  => 'text/css; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
    ];
    $ext = strtolower(pathinfo($publicFile, PATHINFO_EXTENSION));
    $mime = $mimeMap[$ext] ?? (mime_content_type($publicFile) ?: 'application/octet-stream');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($publicFile));
    readfile($publicFile);
    return true;
}

// Route API calls
if (str_starts_with($uri, '/api/')) {
    $apiDir  = realpath(__DIR__ . '/api');
    $apiFile = realpath(__DIR__ . $uri);
    if ($apiFile !== false && str_starts_with($apiFile, $apiDir . DIRECTORY_SEPARATOR) && is_file($apiFile) && str_ends_with($apiFile, '.php')) {
        require $apiFile;
        return true;
    }
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'API endpoint not found']);
    return true;
}

// Route coordinator pages
if ($uri === '/coordinator' || $uri === '/coordinator/') {
    header('Location: /coordinator/login.php');
    return true;
}
if (str_starts_with($uri, '/coordinator/')) {
    $coordDir  = realpath(__DIR__ . '/coordinator');
    $coordFile = realpath(__DIR__ . $uri);
    if ($coordFile !== false && str_starts_with($coordFile, $coordDir . DIRECTORY_SEPARATOR) && is_file($coordFile) && str_ends_with($coordFile, '.php')) {
        require $coordFile;
        return true;
    }
    http_response_code(404);
    echo '404 Not Found';
    return true;
}

// Home page
if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/public/index.php';
    return true;
}

http_response_code(404);
echo '404 Not Found';
return true;

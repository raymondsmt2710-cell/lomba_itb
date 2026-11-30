<?php
/**
 * Pantau Api — Application Configuration
 */

define('APP_NAME', 'Pantau Api');
define('APP_VERSION', '1.0.0');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost:8080');

// Upload settings
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);

// Session
define('SESSION_LIFETIME', 3600); // 1 hour

// Map defaults — centred on Bengkalis, Riau
define('MAP_DEFAULT_LAT', 1.38);
define('MAP_DEFAULT_LNG', 102.14);
define('MAP_DEFAULT_ZOOM', 10);

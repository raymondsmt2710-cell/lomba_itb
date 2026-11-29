<?php
/**
 * FlameGuard — Shared Helper Functions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/haversine.php';

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function severityBadge(string $severity): string
{
    $colors = [
        'low'      => 'bg-green-100 text-green-800',
        'medium'   => 'bg-yellow-100 text-yellow-800',
        'high'     => 'bg-orange-100 text-orange-800',
        'critical' => 'bg-red-100 text-red-800',
    ];
    $class = $colors[$severity] ?? 'bg-gray-100 text-gray-800';
    return sprintf(
        '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium %s">%s</span>',
        $class,
        ucfirst($severity)
    );
}

function statusBadge(string $status): string
{
    $colors = [
        'pending'  => 'bg-gray-100 text-gray-800',
        'verified' => 'bg-blue-100 text-blue-800',
        'handled'  => 'bg-indigo-100 text-indigo-800',
        'resolved' => 'bg-green-100 text-green-800',
        'false'    => 'bg-red-100 text-red-700',
    ];
    $class = $colors[$status] ?? 'bg-gray-100 text-gray-800';
    $label = $status === 'false' ? 'False Report' : ucfirst($status);
    return sprintf(
        '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium %s">%s</span>',
        $class,
        $label
    );
}

function timeAgo(string $datetime): string
{
    $now  = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);

    if ($diff->days > 30) return $then->format('d M Y');
    if ($diff->days > 0)  return $diff->days . ' day' . ($diff->days > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0)     return $diff->h . ' hour'  . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0)     return $diff->i . ' min'   . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'just now';
}

function handlePhotoUpload(array $file): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload size limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form upload size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload blocked by a server extension.',
        ];
        throw new RuntimeException($errorMessages[$file['error']] ?? 'File upload failed.');
    }
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        throw new RuntimeException('File too large. Maximum size is 5 MB.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        throw new RuntimeException('Invalid file type. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];
    if ($mime === false || !in_array($mime, array_values($allowedMimes), true) || getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Uploaded file is not a valid JPG, PNG, or WebP image.');
    }

    $filename = 'report_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest     = UPLOAD_DIR . $filename;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to save uploaded file.');
    }

    return 'uploads/' . $filename;
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

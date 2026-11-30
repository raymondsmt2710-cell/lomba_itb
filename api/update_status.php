<?php
/**
 * Pantau Api — API: Update Report Status (coordinator only)
 * POST /api/update_status.php
 */

require_once __DIR__ . '/../includes/helpers.php';

startSecureSession();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

if (!isLoggedIn()) {
    jsonResponse(['error' => 'Unauthorized'], 401);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    jsonResponse(['error' => 'Invalid JSON payload.'], 400);
}

$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? '');
if (!verifyCsrf((string)$csrf)) {
    jsonResponse(['error' => 'Invalid CSRF token. Please refresh the page.'], 403);
}

$reportId  = (int)($input['report_id'] ?? 0);
$newStatus = $input['status'] ?? '';
$validStatuses = ['pending','verified','handled','resolved','false'];

if ($reportId <= 0 || !in_array($newStatus, $validStatuses, true)) {
    jsonResponse(['error' => 'Invalid report ID or status.'], 422);
}

try {
    $pdo  = getDB();
    $check = $pdo->prepare('SELECT id FROM fire_reports WHERE id = ?');
    $check->execute([$reportId]);
    if (!$check->fetch()) {
        jsonResponse(['error' => 'Report not found.'], 404);
    }

    $stmt = $pdo->prepare('UPDATE fire_reports SET status = ? WHERE id = ?');
    $stmt->execute([$newStatus, $reportId]);

    jsonResponse(['success' => true, 'message' => 'Status updated.']);
} catch (Exception $e) {
    jsonResponse(['error' => 'Failed to update status.'], 500);
}

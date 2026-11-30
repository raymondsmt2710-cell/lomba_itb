<?php
/**
 * Pantau Api — API: Dispatch Equipment (coordinator only)
 * POST /api/dispatch_equipment.php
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

$reportId    = (int)($input['report_id'] ?? 0);
$equipmentId = (int)($input['equipment_id'] ?? 0);
$quantity    = (int)($input['quantity'] ?? 0);

if ($reportId <= 0 || $equipmentId <= 0 || $quantity <= 0) {
    jsonResponse(['error' => 'Invalid parameters.'], 422);
}

$pdo = null;
try {
    $pdo = getDB();
    $pdo->beginTransaction();

    // Verify report exists
    $reportCheck = $pdo->prepare('SELECT id FROM fire_reports WHERE id = ?');
    $reportCheck->execute([$reportId]);
    if (!$reportCheck->fetch()) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Report not found.'], 404);
    }

    // Check equipment stock
    $stmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? FOR UPDATE');
    $stmt->execute([$equipmentId]);
    $equip = $stmt->fetch();

    if (!$equip) {
        $pdo->rollBack();
        jsonResponse(['error' => 'Equipment not found.'], 404);
    }

    if ((int)$equip['quantity'] < $quantity) {
        $pdo->rollBack();
        jsonResponse(['error' => "Insufficient stock. Available: {$equip['quantity']}"], 422);
    }

    // Deduct stock
    $stmt = $pdo->prepare('UPDATE equipment SET quantity = quantity - ? WHERE id = ?');
    $stmt->execute([$quantity, $equipmentId]);

    // Record dispatch
    $stmt = $pdo->prepare('
        INSERT INTO dispatched_equipment (report_id, post_id, equipment_id, quantity_sent, dispatched_by)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $reportId,
        $equip['post_id'],
        $equipmentId,
        $quantity,
        $_SESSION['coordinator_id'],
    ]);

    $pdo->commit();

    jsonResponse([
        'success' => true,
        'message' => "Dispatched {$quantity}× {$equip['item_name']}.",
        'remaining_stock' => (int)$equip['quantity'] - $quantity,
    ]);

} catch (Exception $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['error' => 'Failed to dispatch equipment.'], 500);
}

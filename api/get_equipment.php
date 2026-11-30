<?php
/**
 * Pantau Api — API: Get Equipment for a Post
 * GET /api/get_equipment.php?post_id=N
 */

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$postId = (int)($_GET['post_id'] ?? 0);
if ($postId <= 0) {
    jsonResponse(['error' => 'Invalid post ID.'], 422);
}

try {
    $pdo = getDB();
    $equipment = getPostEquipment($pdo, $postId);
    jsonResponse(['equipment' => $equipment]);
} catch (Exception $e) {
    jsonResponse(['error' => 'Failed to load equipment.'], 500);
}

<?php
/**
 * Pantau Api — API: Get Reports (JSON for map)
 * GET /api/get_reports.php
 */

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

try {
    $pdo = getDB();

    // Reports.
    // Columns are listed explicitly rather than using `r.*` on purpose:
    // reporter_phone is personal data and must never reach an unauthenticated
    // caller. Selecting `*` would have leaked it in this public JSON endpoint
    // even though the page never renders it.
    $stmt = $pdo->query('
        SELECT
            r.id,
            r.reporter_name,
            r.latitude,
            r.longitude,
            r.severity,
            r.description,
            r.photo_path,
            r.status,
            r.nearest_post_id,
            r.distance_km,
            r.created_at,
            r.updated_at,
            cp.name AS post_name
        FROM fire_reports r
        LEFT JOIN community_posts cp ON r.nearest_post_id = cp.id
        ORDER BY r.created_at DESC
    ');
    $reports = $stmt->fetchAll();

    // Community posts
    $stmt2 = $pdo->query('SELECT * FROM community_posts ORDER BY name');
    $posts = $stmt2->fetchAll();

    jsonResponse([
        'reports' => $reports,
        'posts'   => $posts,
    ]);
} catch (Exception $e) {
    jsonResponse(['error' => 'Failed to load data.'], 500);
}

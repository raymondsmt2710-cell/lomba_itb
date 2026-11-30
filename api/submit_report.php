<?php
/**
 * Pantau Api — API: Submit Fire Report
 * POST /api/submit_report.php
 */

require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

try {
    $pdo = getDB();

    // Validate required fields
    $name      = trim($_POST['reporter_name'] ?? '');
    $phone     = trim($_POST['reporter_phone'] ?? '');
    $lat       = $_POST['latitude'] ?? '';
    $lng       = $_POST['longitude'] ?? '';
    $severity  = $_POST['severity'] ?? 'medium';
    $desc      = trim($_POST['description'] ?? '');

    $errors = [];
    if ($name === '')                               $errors[] = 'Reporter name is required.';
    if (!is_numeric($lat) || $lat < -90 || $lat > 90)   $errors[] = 'Valid latitude is required.';
    if (!is_numeric($lng) || $lng < -180 || $lng > 180)  $errors[] = 'Valid longitude is required.';
    if (!in_array($severity, ['low','medium','high','critical'], true))
                                                     $errors[] = 'Invalid severity level.';

    if (!empty($errors)) {
        jsonResponse(['error' => implode(' ', $errors)], 422);
    }

    $lat = (float)$lat;
    $lng = (float)$lng;

    // Handle photo upload
    $photoPath = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $photoPath = handlePhotoUpload($_FILES['photo']);
    }

    // Find nearest community post using Haversine
    $nearestResult = findNearestPost($pdo, $lat, $lng);
    $nearestPostId = $nearestResult ? (int)$nearestResult['post']['id'] : null;
    $distanceKm    = $nearestResult ? $nearestResult['distance_km'] : null;

    // Insert report
    $stmt = $pdo->prepare('
        INSERT INTO fire_reports
            (reporter_name, reporter_phone, latitude, longitude, severity,
             description, photo_path, nearest_post_id, distance_km)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $name,
        $phone ?: null,
        $lat,
        $lng,
        $severity,
        $desc ?: null,
        $photoPath,
        $nearestPostId,
        $distanceKm,
    ]);

    $reportId = (int)$pdo->lastInsertId();

    $response = [
        'success'   => true,
        'report_id' => $reportId,
        'message'   => 'Fire report submitted successfully.',
    ];

    if ($nearestResult) {
        $response['nearest_post'] = [
            'name'        => $nearestResult['post']['name'],
            'distance_km' => $distanceKm,
        ];
    }

    jsonResponse($response, 201);

} catch (RuntimeException $e) {
    jsonResponse(['error' => $e->getMessage()], 422);
} catch (Exception $e) {
    jsonResponse(['error' => 'An internal error occurred.'], 500);
}

<?php
/**
 * Pantau Api — Haversine Distance Calculator
 *
 * Finds the nearest community post to given coordinates and
 * returns its data along with the distance in kilometres.
 */

/**
 * Calculate the great-circle distance between two points
 * using the Haversine formula.
 *
 * @param float $lat1  Latitude of point 1 (degrees)
 * @param float $lon1  Longitude of point 1 (degrees)
 * @param float $lat2  Latitude of point 2 (degrees)
 * @param float $lon2  Longitude of point 2 (degrees)
 * @return float Distance in kilometres
 */
function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadiusKm = 6371.0;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2)
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
       * sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadiusKm * $c;
}

/**
 * Find the nearest community post to the given coordinates.
 *
 * @param PDO   $pdo
 * @param float $lat  Report latitude
 * @param float $lng  Report longitude
 * @return array|null  ['post' => row, 'distance_km' => float] or null
 */
function findNearestPost(PDO $pdo, float $lat, float $lng): ?array
{
    $stmt = $pdo->query('SELECT * FROM community_posts');
    $posts = $stmt->fetchAll();

    if (empty($posts)) {
        return null;
    }

    $nearest     = null;
    $minDistance  = PHP_FLOAT_MAX;

    foreach ($posts as $post) {
        $d = haversineDistance($lat, $lng, (float)$post['latitude'], (float)$post['longitude']);
        if ($d < $minDistance) {
            $minDistance = $d;
            $nearest    = $post;
        }
    }

    return [
        'post'        => $nearest,
        'distance_km' => round($minDistance, 3),
    ];
}

/**
 * Get equipment stock for a given post.
 *
 * @param PDO $pdo
 * @param int $postId
 * @return array
 */
function getPostEquipment(PDO $pdo, int $postId): array
{
    $stmt = $pdo->prepare('SELECT * FROM equipment WHERE post_id = ? ORDER BY item_name');
    $stmt->execute([$postId]);
    return $stmt->fetchAll();
}

<?php
/**
 * FlameGuard — Coordinator Dashboard
 */
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$pdo = getDB();

// Fetch counts
$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending'), 0)  AS pending,
        COALESCE(SUM(status = 'verified'), 0) AS verified,
        COALESCE(SUM(status = 'handled'), 0)  AS handled,
        COALESCE(SUM(status = 'resolved'), 0) AS resolved,
        COALESCE(SUM(status = 'false'), 0)    AS false_reports
    FROM fire_reports
")->fetch();

// Fetch reports with optional status filter
$statusFilter = $_GET['status'] ?? '';
$validStatuses = ['pending','verified','handled','resolved','false'];

$sql = '
    SELECT r.*, cp.name AS post_name
    FROM fire_reports r
    LEFT JOIN community_posts cp ON r.nearest_post_id = cp.id
';
$params = [];

if (in_array($statusFilter, $validStatuses, true)) {
    $sql .= ' WHERE r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Fetch posts
$posts = $pdo->query('SELECT * FROM community_posts ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>#dash-map { height: 400px; }</style>
</head>
<body class="bg-gray-100 min-h-screen">

    <!-- Top Bar -->
    <nav class="bg-gray-900 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-14">
            <div class="flex items-center space-x-3">
                <span class="text-2xl">🔥</span>
                <span class="text-white font-bold">FlameGuard</span>
                <span class="text-gray-400 text-sm">Coordinator Dashboard</span>
            </div>
            <div class="flex items-center space-x-4 text-sm">
                <span class="text-gray-300">👤 <?= e($_SESSION['coordinator_name']) ?></span>
                <a href="/" class="text-gray-400 hover:text-white transition">Public Map</a>
                <a href="/coordinator/logout.php" class="text-red-400 hover:text-red-300 transition">Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-6">

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-6">
            <a href="?status=" class="bg-white rounded-xl shadow p-4 text-center hover:shadow-md transition <?= $statusFilter === '' ? 'ring-2 ring-orange-500' : '' ?>">
                <p class="text-2xl font-bold text-gray-800"><?= $counts['total'] ?></p>
                <p class="text-xs text-gray-500 uppercase">All</p>
            </a>
            <a href="?status=pending" class="bg-white rounded-xl shadow p-4 text-center hover:shadow-md transition <?= $statusFilter === 'pending' ? 'ring-2 ring-orange-500' : '' ?>">
                <p class="text-2xl font-bold text-yellow-600"><?= $counts['pending'] ?></p>
                <p class="text-xs text-gray-500 uppercase">Pending</p>
            </a>
            <a href="?status=verified" class="bg-white rounded-xl shadow p-4 text-center hover:shadow-md transition <?= $statusFilter === 'verified' ? 'ring-2 ring-orange-500' : '' ?>">
                <p class="text-2xl font-bold text-blue-600"><?= $counts['verified'] ?></p>
                <p class="text-xs text-gray-500 uppercase">Verified</p>
            </a>
            <a href="?status=handled" class="bg-white rounded-xl shadow p-4 text-center hover:shadow-md transition <?= $statusFilter === 'handled' ? 'ring-2 ring-orange-500' : '' ?>">
                <p class="text-2xl font-bold text-indigo-600"><?= $counts['handled'] ?></p>
                <p class="text-xs text-gray-500 uppercase">Handled</p>
            </a>
            <a href="?status=resolved" class="bg-white rounded-xl shadow p-4 text-center hover:shadow-md transition <?= $statusFilter === 'resolved' ? 'ring-2 ring-orange-500' : '' ?>">
                <p class="text-2xl font-bold text-green-600"><?= $counts['resolved'] ?></p>
                <p class="text-xs text-gray-500 uppercase">Resolved</p>
            </a>
            <a href="?status=false" class="bg-white rounded-xl shadow p-4 text-center hover:shadow-md transition <?= $statusFilter === 'false' ? 'ring-2 ring-orange-500' : '' ?>">
                <p class="text-2xl font-bold text-red-500"><?= $counts['false_reports'] ?></p>
                <p class="text-xs text-gray-500 uppercase">False</p>
            </a>
        </div>

        <!-- Dashboard Map -->
        <div class="bg-white rounded-xl shadow p-4 mb-6">
            <h3 class="text-lg font-bold mb-3">🗺️ Overview Map</h3>
            <div id="dash-map" class="rounded-lg"></div>
        </div>

        <!-- Reports Table -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b flex items-center justify-between">
                <h3 class="text-lg font-bold">📋 Fire Reports <?= $statusFilter ? '(' . ucfirst($statusFilter) . ')' : '' ?></h3>
                <span class="text-sm text-gray-500"><?= count($reports) ?> reports</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reporter</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Severity</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nearest Post</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Distance</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($reports)): ?>
                        <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">No reports found.</td></tr>
                        <?php else: foreach ($reports as $r): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3 text-sm font-mono text-gray-500">#<?= $r['id'] ?></td>
                            <td class="px-4 py-3 text-sm font-medium">
                                <?= e($r['reporter_name']) ?>
                                <?php if ($r['reporter_phone']): ?>
                                    <br><span class="text-xs text-gray-400"><?= e($r['reporter_phone']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3"><?= severityBadge($r['severity']) ?></td>
                            <td class="px-4 py-3"><?= statusBadge($r['status']) ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?= e($r['post_name'] ?? '-') ?></td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?= $r['distance_km'] ? $r['distance_km'] . ' km' : '-' ?></td>
                            <td class="px-4 py-3 text-sm text-gray-500" title="<?= e($r['created_at']) ?>"><?= timeAgo($r['created_at']) ?></td>
                            <td class="px-4 py-3">
                                <a href="/coordinator/report.php?id=<?= $r['id'] ?>"
                                   class="inline-flex items-center gap-1 bg-orange-100 hover:bg-orange-200 text-orange-700 text-sm font-medium px-3 py-1.5 rounded-lg transition">
                                    👁️ View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Community Posts -->
        <div class="mt-6 bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b">
                <h3 class="text-lg font-bold">🏢 Community Posts &amp; Equipment</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-6">
                <?php foreach ($posts as $post):
                    $equip = getPostEquipment($pdo, (int)$post['id']);
                ?>
                <div class="border rounded-xl p-4">
                    <h4 class="font-bold text-gray-800 mb-1"><?= e($post['name']) ?></h4>
                    <p class="text-xs text-gray-500 mb-3"><?= e($post['address'] ?? '') ?></p>
                    <table class="w-full text-sm">
                        <?php foreach ($equip as $eq): ?>
                        <tr class="border-t">
                            <td class="py-1 text-gray-600"><?= e($eq['item_name']) ?></td>
                            <td class="py-1 text-right font-mono font-medium <?= (int)$eq['quantity'] < 3 ? 'text-red-600' : 'text-gray-800' ?>">
                                <?= $eq['quantity'] ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
    (function(){
        const map = L.map('dash-map').setView([<?= MAP_DEFAULT_LAT ?>, <?= MAP_DEFAULT_LNG ?>], <?= MAP_DEFAULT_ZOOM ?>);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const statusColors = { pending:'#ef4444', verified:'#f97316', handled:'#8b5cf6', resolved:'#22c55e', false:'#9ca3af' };

        function mkIcon(color) {
            return L.divIcon({
                className: '',
                html: `<div style="width:16px;height:16px;border-radius:50%;background:${color};border:2px solid white;box-shadow:0 0 4px rgba(0,0,0,.3);"></div>`,
                iconSize: [16,16], iconAnchor: [8,8]
            });
        }

        const postIcon = L.divIcon({
            className: '',
            html: '<div style="width:20px;height:20px;border-radius:4px;background:#3b82f6;border:2px solid white;box-shadow:0 0 4px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center;color:white;font-size:11px;font-weight:bold;">P</div>',
            iconSize: [20,20], iconAnchor: [10,10]
        });

        // Add reports
        const mapReports = <?= json_encode(array_map(static function ($r) {
            return [
                'id'       => (int)$r['id'],
                'name'     => $r['reporter_name'],
                'lat'      => (float)$r['latitude'],
                'lng'      => (float)$r['longitude'],
                'status'   => $r['status'],
                'severity' => $r['severity'],
            ];
        }, $reports), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        const mapPosts = <?= json_encode(array_map(static function ($p) {
            return [
                'name'    => $p['name'],
                'address' => $p['address'] ?? '',
                'lat'     => (float)$p['latitude'],
                'lng'     => (float)$p['longitude'],
            ];
        }, $posts), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function escHtml(str) {
            const d = document.createElement('div');
            d.textContent = str ?? '';
            return d.innerHTML;
        }

        function cap(str) {
            return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
        }

        mapReports.forEach(r => {
            const color = statusColors[r.status] || '#9ca3af';
            L.marker([r.lat, r.lng], { icon: mkIcon(color) })
             .bindPopup(`<strong>#${r.id} ${escHtml(r.name)}</strong><br>${cap(r.status)} | ${cap(r.severity)}<br><a href="/coordinator/report.php?id=${r.id}">Open →</a>`)
             .addTo(map);
        });

        mapPosts.forEach(p => {
            L.marker([p.lat, p.lng], { icon: postIcon })
             .bindPopup(`<strong>🏢 ${escHtml(p.name)}</strong><br><span style="font-size:11px;">${escHtml(p.address)}</span>`)
             .addTo(map);
        });
    })();
    </script>
</body>
</html>

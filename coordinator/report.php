<?php
/**
 * FlameGuard — Report Detail Page (Coordinator)
 * View report details, update status, dispatch equipment
 */
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$pdo = getDB();
$reportId = (int)($_GET['id'] ?? 0);

if ($reportId <= 0) {
    header('Location: /coordinator/dashboard.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT r.*, cp.name AS post_name, cp.address AS post_address,
           cp.latitude AS post_lat, cp.longitude AS post_lng
    FROM fire_reports r
    LEFT JOIN community_posts cp ON r.nearest_post_id = cp.id
    WHERE r.id = ?
');
$stmt->execute([$reportId]);
$report = $stmt->fetch();

if (!$report) {
    header('Location: /coordinator/dashboard.php');
    exit;
}

// Get equipment for nearest post
$equipment = [];
if ($report['nearest_post_id']) {
    $equipment = getPostEquipment($pdo, (int)$report['nearest_post_id']);
}

// Get dispatched equipment for this report
$stmt = $pdo->prepare('
    SELECT de.*, e.item_name, cp.name AS post_name, c.full_name AS coordinator_name
    FROM dispatched_equipment de
    JOIN equipment e ON de.equipment_id = e.id
    JOIN community_posts cp ON de.post_id = cp.id
    LEFT JOIN coordinators c ON de.dispatched_by = c.id
    WHERE de.report_id = ?
    ORDER BY de.dispatched_at DESC
');
$stmt->execute([$reportId]);
$dispatched = $stmt->fetchAll();

$allPosts = $pdo->query('SELECT * FROM community_posts ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report #<?= $report['id'] ?> — <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>#detail-map { height: 350px; }</style>
</head>
<body class="bg-gray-100 min-h-screen">

    <!-- Top Bar -->
    <nav class="bg-gray-900 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-14">
            <div class="flex items-center space-x-3">
                <a href="/coordinator/dashboard.php" class="text-gray-400 hover:text-white transition text-sm">← Dashboard</a>
                <span class="text-gray-600">|</span>
                <span class="text-white font-bold">Report #<?= $report['id'] ?></span>
            </div>
            <div class="flex items-center space-x-4 text-sm">
                <span class="text-gray-300">👤 <?= e($_SESSION['coordinator_name']) ?></span>
                <a href="/coordinator/logout.php" class="text-red-400 hover:text-red-300 transition">Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-5xl mx-auto px-4 py-6">
        <!-- Alert messages -->
        <div id="alert-box" class="hidden mb-4 px-4 py-3 rounded-lg text-sm"></div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Left Column: Report Details -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Report Card -->
                <div class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">
                                Report #<?= $report['id'] ?> — <?= e($report['reporter_name']) ?>
                            </h2>
                            <?php if ($report['reporter_phone']): ?>
                                <p class="text-sm text-gray-500">📞 <?= e($report['reporter_phone']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="text-right">
                            <?= severityBadge($report['severity']) ?>
                            <div class="mt-1"><?= statusBadge($report['status']) ?></div>
                        </div>
                    </div>

                    <?php if ($report['description']): ?>
                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                        <p class="text-sm text-gray-700"><?= nl2br(e($report['description'])) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($report['photo_path']): ?>
                    <div class="mb-4">
                        <img src="/<?= e($report['photo_path']) ?>"
                             alt="Fire report photo"
                             class="rounded-lg max-h-80 shadow border cursor-pointer hover:opacity-90 transition"
                             onclick="this.classList.toggle('max-h-80'); this.classList.toggle('max-h-none');">
                    </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500 block">📍 Coordinates</span>
                            <span class="font-mono"><?= $report['latitude'] ?>, <?= $report['longitude'] ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">🏢 Nearest Post</span>
                            <span class="font-medium"><?= e($report['post_name'] ?? 'N/A') ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">📏 Distance</span>
                            <span class="font-medium"><?= $report['distance_km'] ? $report['distance_km'] . ' km' : 'N/A' ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">🕐 Reported</span>
                            <span><?= e($report['created_at']) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Map -->
                <div class="bg-white rounded-xl shadow p-4">
                    <h3 class="text-lg font-bold mb-3">🗺️ Location Map</h3>
                    <div id="detail-map" class="rounded-lg"></div>
                </div>

                <!-- Dispatched Equipment Log -->
                <div class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="px-6 py-4 border-b">
                        <h3 class="text-lg font-bold">📦 Dispatched Equipment Log</h3>
                    </div>
                    <?php if (empty($dispatched)): ?>
                    <div class="px-6 py-8 text-center text-gray-400 text-sm">
                        No equipment dispatched yet.
                    </div>
                    <?php else: ?>
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Qty</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">From Post</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">By</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">When</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($dispatched as $d): ?>
                            <tr>
                                <td class="px-4 py-3 text-sm"><?= e($d['item_name']) ?></td>
                                <td class="px-4 py-3 text-sm font-mono"><?= $d['quantity_sent'] ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?= e($d['post_name']) ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?= e($d['coordinator_name'] ?? 'System') ?></td>
                                <td class="px-4 py-3 text-sm text-gray-500"><?= e($d['dispatched_at']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column: Actions -->
            <div class="space-y-6">

                <!-- Update Status -->
                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-lg font-bold mb-4">🔄 Update Status</h3>
                    <div class="space-y-2" id="status-buttons">
                        <?php
                        $statuses = [
                            'pending'  => ['label' => 'Pending',  'emoji' => '⏳', 'cls' => 'bg-gray-100 hover:bg-gray-200 text-gray-700'],
                            'verified' => ['label' => 'Verified', 'emoji' => '✅', 'cls' => 'bg-blue-100 hover:bg-blue-200 text-blue-700'],
                            'handled'  => ['label' => 'Handled',  'emoji' => '🛠️', 'cls' => 'bg-indigo-100 hover:bg-indigo-200 text-indigo-700'],
                            'resolved' => ['label' => 'Resolved', 'emoji' => '🎉', 'cls' => 'bg-green-100 hover:bg-green-200 text-green-700'],
                            'false'    => ['label' => 'False Report', 'emoji' => '❌', 'cls' => 'bg-red-100 hover:bg-red-200 text-red-700'],
                        ];
                        foreach ($statuses as $key => $s): ?>
                        <button onclick="updateStatus('<?= $key ?>')"
                                class="w-full text-left px-4 py-2.5 rounded-lg font-medium text-sm transition flex items-center gap-2 <?= $s['cls'] ?> <?= $report['status'] === $key ? 'ring-2 ring-offset-1 ring-orange-500' : '' ?>">
                            <?= $s['emoji'] ?> <?= $s['label'] ?>
                            <?php if ($report['status'] === $key): ?>
                                <span class="ml-auto text-xs opacity-60">(current)</span>
                            <?php endif; ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Dispatch Equipment -->
                <?php if ($report['nearest_post_id'] && !empty($equipment)): ?>
                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-lg font-bold mb-2">📦 Dispatch Equipment</h3>
                    <p class="text-xs text-gray-500 mb-4">From: <strong><?= e($report['post_name']) ?></strong></p>

                    <div class="space-y-3" id="dispatch-form">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Item</label>
                            <select id="dispatch-equipment" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                                <?php foreach ($equipment as $eq): ?>
                                <option value="<?= $eq['id'] ?>" data-stock="<?= $eq['quantity'] ?>">
                                    <?= e($eq['item_name']) ?> (stock: <?= $eq['quantity'] ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                            <input type="number" id="dispatch-qty" min="1" value="1"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 outline-none">
                        </div>
                        <button onclick="dispatchEquipment()"
                                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-medium py-2.5 rounded-lg transition text-sm">
                            🚚 Dispatch
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <!-- All Posts Quick View -->
                <div class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-lg font-bold mb-3">🏢 All Community Posts</h3>
                    <div class="space-y-3">
                        <?php foreach ($allPosts as $p):
                            $dist = haversineDistance(
                                (float)$report['latitude'], (float)$report['longitude'],
                                (float)$p['latitude'], (float)$p['longitude']
                            );
                        ?>
                        <div class="border rounded-lg p-3 <?= (int)$p['id'] === (int)$report['nearest_post_id'] ? 'border-orange-300 bg-orange-50' : '' ?>">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-sm"><?= e($p['name']) ?></span>
                                <span class="text-xs font-mono text-gray-500"><?= round($dist, 2) ?> km</span>
                            </div>
                            <?php if ((int)$p['id'] === (int)$report['nearest_post_id']): ?>
                                <span class="text-xs text-orange-600 font-medium">★ Nearest</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
    (function(){
        const reportLat = <?= (float)$report['latitude'] ?>;
        const reportLng = <?= (float)$report['longitude'] ?>;
        const reportId  = <?= (int)$report['id'] ?>;
        const csrfToken = <?= json_encode(csrfToken()) ?>;

        // Map
        const map = L.map('detail-map').setView([reportLat, reportLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // Report marker
        L.marker([reportLat, reportLng], {
            icon: L.divIcon({
                className: '',
                html: '<div style="width:20px;height:20px;border-radius:50%;background:#ef4444;border:3px solid white;box-shadow:0 0 8px rgba(0,0,0,.4);"></div>',
                iconSize: [20,20], iconAnchor: [10,10]
            })
        }).addTo(map).bindPopup('<strong>🔥 Report #' + reportId + '</strong>').openPopup();

        // Nearest post marker
        <?php if ($report['post_lat'] && $report['post_lng']): ?>
        const postName = <?= json_encode($report['post_name'] ?? '') ?>;
        const postPopupEl = document.createElement('strong');
        postPopupEl.textContent = '🏢 ' + postName;
        L.marker([<?= (float)$report['post_lat'] ?>, <?= (float)$report['post_lng'] ?>], {
            icon: L.divIcon({
                className: '',
                html: '<div style="width:20px;height:20px;border-radius:4px;background:#3b82f6;border:2px solid white;box-shadow:0 0 4px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center;color:white;font-size:11px;font-weight:bold;">P</div>',
                iconSize: [20,20], iconAnchor: [10,10]
            })
        }).addTo(map).bindPopup(postPopupEl);

        // Line between report and post
        L.polyline([
            [reportLat, reportLng],
            [<?= (float)$report['post_lat'] ?>, <?= (float)$report['post_lng'] ?>]
        ], { color: '#f97316', weight: 2, dashArray: '8,8' }).addTo(map);
        <?php endif; ?>

        // Status update
        window.updateStatus = async function(status) {
            if (!confirm(`Change status to "${status}"?`)) return;
            try {
                const res = await fetch('/api/update_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({ report_id: reportId, status: status })
                });
                const data = await res.json();
                if (data.success) {
                    showAlert('✅ ' + data.message, 'green');
                    setTimeout(() => location.reload(), 800);
                } else {
                    showAlert('❌ ' + (data.error || 'Failed'), 'red');
                }
            } catch (e) {
                showAlert('❌ Network error', 'red');
            }
        };

        // Dispatch equipment
        window.dispatchEquipment = async function() {
            const equipId = document.getElementById('dispatch-equipment').value;
            const qty     = parseInt(document.getElementById('dispatch-qty').value);

            if (!qty || qty < 1) { showAlert('❌ Enter a valid quantity.', 'red'); return; }

            const opt = document.getElementById('dispatch-equipment').selectedOptions[0];
            const stock = parseInt(opt.dataset.stock);
            if (qty > stock) { showAlert(`❌ Only ${stock} in stock.`, 'red'); return; }

            if (!confirm(`Dispatch ${qty} items?`)) return;

            try {
                const res = await fetch('/api/dispatch_equipment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({ report_id: reportId, equipment_id: parseInt(equipId), quantity: qty })
                });
                const data = await res.json();
                if (data.success) {
                    showAlert('✅ ' + data.message, 'green');
                    setTimeout(() => location.reload(), 800);
                } else {
                    showAlert('❌ ' + (data.error || 'Failed'), 'red');
                }
            } catch (e) {
                showAlert('❌ Network error', 'red');
            }
        };

        function showAlert(msg, color) {
            const box = document.getElementById('alert-box');
            const colorClasses = color === 'green'
                ? 'bg-green-50 border border-green-200 text-green-800'
                : 'bg-red-50 border border-red-200 text-red-800';
            box.className = `mb-4 px-4 py-3 rounded-lg text-sm ${colorClasses}`;
            box.textContent = msg;
            box.classList.remove('hidden');
            setTimeout(() => box.classList.add('hidden'), 5000);
        }
    })();
    </script>
</body>
</html>

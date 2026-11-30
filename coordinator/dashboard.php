<?php
/**
 * Pantau Api — Coordinator Dashboard
 *
 * The "field ops" surface: dense, calm, map-forward. A coordinator arrives
 * here to answer one question first — "is anything waiting on me?" — so the
 * pending count leads, then the map, then the queue.
 *
 * Composed from the component library; no bespoke layout markup.
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/ui.php';
requireLogin();

$pdo = getDB();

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

$statusFilter  = $_GET['status'] ?? '';
$validStatuses = ['pending', 'verified', 'handled', 'resolved', 'false'];

$sql = 'SELECT r.*, cp.name AS post_name
        FROM fire_reports r
        LEFT JOIN community_posts cp ON r.nearest_post_id = cp.id';
$params = [];
if (in_array($statusFilter, $validStatuses, true)) {
    $sql .= ' WHERE r.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY r.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$posts = $pdo->query('SELECT * FROM community_posts ORDER BY name')->fetchAll();

$filterLabel = in_array($statusFilter, $validStatuses, true)
    ? fgStatusLabel($statusFilter)
    : 'All reports';

fgHead('Dashboard');
fgNav('ops', 'dashboard', ['userName' => $_SESSION['coordinator_name'] ?? '']);

fgMainStart();
?>
<div class="container" style="padding-block:var(--sp-6)">

  <?php
  $pendingCount = (int)$counts['pending'];
  $headerActions = $pendingCount > 0
      ? fgButton(['label' => $pendingCount . ' waiting for you', 'href' => '?status=pending', 'icon' => 'clock'])
      : '<span class="badge badge-resolved">Queue clear</span>';

  fgPageHeader([
      'title' => 'Fire reports',
      'eyebrow' => 'Bengkalis, Riau · demonstration area',
      'lede' => 'Everything the community has reported, and what still needs a decision.',
      'actions' => $headerActions,
  ]);
  ?>

  <!-- Stat tiles double as the filter -->
  <div class="stat-tiles mb-6" role="navigation" aria-label="Filter reports by status">    <?php
    $tiles = [
        ['key' => '',         'label' => 'All',      'value' => $counts['total']],
        ['key' => 'pending',  'label' => fg_text('status.pending'),  'value' => $counts['pending']],
        ['key' => 'verified', 'label' => fg_text('status.verified'), 'value' => $counts['verified']],
        ['key' => 'handled',  'label' => fg_text('status.handled'),  'value' => $counts['handled']],
        ['key' => 'resolved', 'label' => fg_text('status.resolved'), 'value' => $counts['resolved']],
        ['key' => 'false',    'label' => fg_text('status.false'),    'value' => $counts['false_reports']],
    ];
    foreach ($tiles as $t) {
        echo fgStatTile([
            'key'    => $t['key'],
            'label'  => $t['label'],
            'value'  => $t['value'],
            'href'   => '?status=' . $t['key'],
            'active' => $statusFilter === $t['key'],
        ]);
    }
    ?>
  </div>

  <div class="split-dash mb-6">

    <?= fgCard([
        'head' => 'Overview map',
        'meta' => '<span class="t-xs">' . count($reports) . ' reports · ' . count($posts) . ' posts</span>',
        'body' => '<div style="padding:var(--sp-4)">'
            . '<div class="map-shell"><div id="dash-map" role="application" '
            . 'aria-label="Overview map of all fire reports"></div></div>'
            . fgMapLegend() . '</div>',
    ]) ?>

    <div class="stack">
      <?php if (empty($posts)): ?>
        <?= fgCard([
            'head' => 'Community posts',
            'pad' => true,
            'body' => fgEmptyState([
                'icon' => 'box',
                'title' => fg_text('empty.post.title'),
                'body' => fg_text('empty.post.body'),
                'compact' => true,
            ]),
        ]) ?>
      <?php else: foreach ($posts as $post):
          $equip = getPostEquipment($pdo, (int)$post['id']);
          $lowCount = 0;
          foreach ($equip as $eq) {
              if ((int)$eq['quantity'] < 3) $lowCount++;
          }
          $rows = '';
          foreach ($equip as $eq) {
              $qty = (int)$eq['quantity'];
              $rows .= '<div class="equip-row">'
                     . '<span class="equip-name">' . e($eq['item_name']) . '</span>'
                     . '<span class="equip-qty' . ($qty < 3 ? ' is-low' : '') . '">' . $qty . '</span>'
                     . '</div>';
          }
          if ($equip === []) {
              $rows = fgEmptyState([
                  'icon' => 'box', 'title' => fg_text('empty.equipment.title'),
                  'body' => fg_text('empty.equipment.body'), 'compact' => true,
              ]);
          }
      ?>
      <div class="post-card">
        <div class="post-card-head">
          <div class="row-between">
            <div>
              <p class="post-card-name"><?= e($post['name']) ?></p>
              <p class="post-card-addr"><?= e($post['address'] ?? '') ?></p>
            </div>
            <?php if ($lowCount > 0): ?>
              <span class="badge badge-high"><?= $lowCount ?> running low</span>
            <?php endif; ?>
          </div>
        </div>
        <?= $rows ?>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <?php
  $tableRows = [];
  foreach ($reports as $r) {
      $tableRows[] = [
          'cells' => [
              '<span class="cell-id">#' . (int)$r['id'] . '</span>',
              '<span class="cell-strong">' . e($r['reporter_name']) . '</span>'
                  . (!empty($r['reporter_phone'])
                      ? '<br><span class="t-xs t-muted t-mono">' . e($r['reporter_phone']) . '</span>'
                      : ''),
              fgSeverityBadge((string)$r['severity']),
              fgStatusBadge((string)$r['status']),
              e($r['post_name'] ?? '—'),
              '<span class="t-mono">' . e(fgKm($r['distance_km'] !== null ? (float)$r['distance_km'] : null)) . '</span>',
              '<span class="t-muted" title="' . e($r['created_at']) . '">'
                  . e(fgTimeAgo((string)$r['created_at'])) . '</span>',
              fgButton([
                  'label' => 'Open', 'tone' => 'secondary', 'size' => 'sm',
                  'href' => '/coordinator/report.php?id=' . (int)$r['id'],
              ]),
          ],
      ];
  }

  $emptyHtml = $statusFilter !== ''
      ? fgEmptyState([
          'icon' => 'check-circle',
          'title' => fg_text('empty.filter.title'),
          'body' => fg_text('empty.filter.body'),
          'cta' => ['href' => '?status=', 'label' => fg_text('empty.filter.cta')],
      ])
      : fgEmptyState([
          'icon' => 'smoke',
          'title' => fg_text('empty.reports.title'),
          'body' => fg_text('empty.reports.body'),
      ]);

  echo fgCard([
      'head' => e($filterLabel),
      'meta' => '<span class="t-xs">' . fg_text('label.shown', ['count' => count($reports)]) . '</span>'
          . ($statusFilter !== ''
              ? '<a class="btn btn-ghost btn-sm" href="?status=">Clear filter</a>'
              : ''),
      'body' => fgTable(
          [
              ['label' => 'ID'], ['label' => 'Reporter'], ['label' => 'Severity'],
              ['label' => 'Status'], ['label' => 'Nearest post'], ['label' => 'Distance'],
              ['label' => 'Reported'], ['label' => 'Actions', 'sr' => true],
          ],
          $tableRows,
          $emptyHtml
      ),
  ]);
  ?>

</div>
<?php
fgMainEnd();
fgFooter();

fgMapScripts();
?>
<script>
(function () {
  'use strict';
  const map = L.map('dash-map').setView(
    [<?= (float)MAP_DEFAULT_LAT ?>, <?= (float)MAP_DEFAULT_LNG ?>], <?= (int)MAP_DEFAULT_ZOOM ?>);
  window.FG_MAP.tiles(map);

  const esc = window.FG_MAP.esc;
  const colors = window.FG_MAP.STATUS_COLORS;
  const LABEL = {
    pending: 'Waiting for review', verified: 'Confirmed', handled: 'Being handled',
    resolved: 'Resolved', false: 'Not a fire'
  };

  const reports = <?= json_encode(array_map(static fn($r) => [
      'id' => (int)$r['id'], 'name' => $r['reporter_name'],
      'lat' => (float)$r['latitude'], 'lng' => (float)$r['longitude'],
      'status' => $r['status'], 'severity' => $r['severity'],
  ], $reports), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  const posts = <?= json_encode(array_map(static fn($p) => [
      'name' => $p['name'], 'address' => $p['address'] ?? '',
      'lat' => (float)$p['latitude'], 'lng' => (float)$p['longitude'],
  ], $posts), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  const points = [];

  reports.forEach((r) => {
    if (!isFinite(r.lat) || !isFinite(r.lng)) return;
    points.push([r.lat, r.lng]);
    L.marker([r.lat, r.lng], { icon: window.FG_MAP.reportIcon(colors[r.status] || '#9ca3af', false) })
      .bindPopup('<strong>#' + esc(r.id) + ' · ' + esc(r.name) + '</strong><br>' +
        '<span style="color:' + (colors[r.status] || '#9ca3af') + ';font-weight:600">● ' +
        esc(LABEL[r.status] || r.status) + '</span> · ' + esc(r.severity) + ' severity<br>' +
        '<a href="/coordinator/report.php?id=' + encodeURIComponent(r.id) + '">Open report</a>')
      .addTo(map);
  });

  posts.forEach((p) => {
    if (!isFinite(p.lat) || !isFinite(p.lng)) return;
    points.push([p.lat, p.lng]);
    L.marker([p.lat, p.lng], { icon: window.FG_MAP.postIcon() })
      .bindPopup('<strong>' + esc(p.name) + '</strong><br>' +
        '<span style="font-size:.75rem;color:#7d6e60">' + esc(p.address) + '</span>')
      .addTo(map);
  });

  window.FG_MAP.fit(map, points);
})();
</script>
</body>
</html>

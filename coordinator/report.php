<?php
/**
 * Pantau Api — Report Detail (Coordinator)
 *
 * The core coordination screen: read the sighting, set its status, then send
 * equipment from the nearest post. Report and map on the left, actions on the
 * right, so a coordinator works top-to-bottom.
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/ui.php';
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

$equipment = $report['nearest_post_id'] ? getPostEquipment($pdo, (int)$report['nearest_post_id']) : [];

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

$allStatuses = ['pending', 'verified', 'handled', 'resolved', 'false'];

fgHead('Report #' . (int)$report['id']);
fgNav('ops', 'dashboard', ['userName' => $_SESSION['coordinator_name'] ?? '']);

fgMainStart();
?>
<div class="container" style="padding-block:var(--sp-6)">

  <?php
  $headerActions = '<button type="button" class="btn btn-secondary btn-sm no-print" onclick="window.print()">'
        . fg_icon('print') . '<span>Print</span></button>'
      . fgButton(['label' => 'Public view', 'tone' => 'secondary', 'size' => 'sm',
                  'icon' => 'external', 'href' => '/', 'attrs' => 'target="_blank" rel="noopener"']);

  fgPageHeader([
      'back' => ['href' => '/coordinator/dashboard.php', 'label' => 'Back to dashboard'],
      'title' => 'Report #' . (int)$report['id'] . ' · ' . e($report['reporter_name']),
      'lede' => 'Reported ' . e(fgTimeAgo((string)$report['created_at'])) . '. '
              . 'Check what you can see here, then decide what happens next.',
      'actions' => $headerActions,
  ]);

  echo '<div id="alert-box" class="mb-4" hidden role="alert"></div>';
  ?>

  <div class="split">

    <!-- ─── Left: the evidence ──────────────────────────────────────── -->
    <div class="stack-lg">

      <?php
      $badges = fgStatusBadge((string)$report['status']) . ' ' . fgSeverityBadge((string)$report['severity']);

      $summary = '<div class="row row-wrap mb-4" style="gap:var(--sp-2)">' . $badges . '</div>';

      $summary .= !empty($report['description'])
          ? '<p class="panel-soft mb-4" style="color:var(--ash-700)">' . nl2br(e($report['description'])) . '</p>'
          : '<p class="panel-soft mb-4 t-muted t-small">This report came in without a description.</p>';

      if (!empty($report['photo_path'])) {
          $summary .= '<figure style="margin:0 0 var(--sp-4)">'
              . '<a href="/' . e($report['photo_path']) . '" target="_blank" rel="noopener">'
              . '<img src="/' . e($report['photo_path']) . '" alt="Photo attached to report #' . (int)$report['id'] . '" '
              . 'style="border-radius:var(--r-md);border:1px solid var(--ash-200);max-height:26rem;width:auto">'
              . '</a><figcaption class="t-xs t-muted mt-2">Photo submitted with the report.</figcaption></figure>';
      } else {
          $summary .= '<div class="mb-4">' . fgEmptyState([
              'icon' => 'camera', 'title' => fg_text('empty.photo.title'),
              'body' => fg_text('empty.photo.body'), 'compact' => true,
          ]) . '</div>';
      }

      $summary .= fgMetaGrid([
          ['label' => fg_text('label.coordinates'),
           'value' => fgCoord((float)$report['latitude'], (float)$report['longitude']), 'mono' => true],
          ['label' => fg_text('label.nearest_post'),
           'value' => $report['post_name'] ?? fg_text('label.not_assigned')],
          ['label' => fg_text('label.distance'),
           'value' => fgKm($report['distance_km'] !== null ? (float)$report['distance_km'] : null), 'mono' => true],
          ['label' => fg_text('label.contact'),
           'value' => $report['reporter_phone'] ?: fg_text('label.not_provided'), 'mono' => true],
      ]);

      echo fgCard(['pad' => true, 'body' => $summary]);
      ?>

      <?= fgCard([
          'head' => 'Location',
          'meta' => '<span class="t-xs">The report and its nearest post</span>',
          'body' => '<div style="padding:var(--sp-4)"><div class="map-shell">'
              . '<div id="detail-map" role="application" '
              . 'aria-label="Map showing the report location and nearest community post"></div>'
              . '</div></div>',
      ]) ?>

      <?php
      $logRows = [];
      foreach ($dispatched as $d) {
          $logRows[] = ['cells' => [
              '<span class="cell-strong">' . e($d['item_name']) . '</span>',
              '<span class="t-mono">' . (int)$d['quantity_sent'] . '</span>',
              e($d['post_name']),
              e($d['coordinator_name'] ?? 'System'),
              '<span class="t-muted">' . e(fgTimeAgo((string)$d['dispatched_at'])) . '</span>',
          ]];
      }

      echo fgCard([
          'head' => 'Equipment sent',
          'meta' => '<span class="t-xs">' . count($dispatched) . ' recorded</span>',
          'body' => fgTable(
              [
                  ['label' => 'Item'], ['label' => 'Qty'], ['label' => 'From post'],
                  ['label' => 'Recorded by'], ['label' => 'When'],
              ],
              $logRows,
              fgEmptyState([
                  'icon' => 'truck',
                  'title' => fg_text('empty.dispatch.title'),
                  'body' => fg_text('empty.dispatch.body'),
                  'compact' => true,
              ])
          ),
      ]);
      ?>
    </div>

    <!-- ─── Right: actions ─────────────────────────────────────────── -->
    <aside class="stack-lg no-print" aria-label="Actions for this report">

      <?php
      $statusBody = '<p class="t-xs t-muted mb-4">Changing this updates the public map '
                  . 'straight away, so neighbours see the same status you do.</p>'
                  . '<div class="status-actions" id="status-buttons">';

      foreach ($allStatuses as $key) {
          $isCurrent = $report['status'] === $key;
          $statusBody .= '<button type="button" class="status-btn' . ($isCurrent ? ' is-current' : '') . '"'
              . ' data-status="' . e($key) . '" onclick="updateStatus(\'' . e($key) . '\')"'
              . ($isCurrent ? ' disabled aria-current="true"' : '') . '>'
              . '<span class="status-dot" aria-hidden="true"></span>'
              . '<span>' . e(fgStatusLabel($key)) . '</span>'
              . ($isCurrent ? '<span class="current-tag">' . fg_t('label.current') . '</span>' : '')
              . '</button>';
      }
      $statusBody .= '</div><p class="t-xs t-muted mt-3" id="status-help">'
          . e(fgStatusHelp((string)$report['status'])) . '</p>';

      echo fgCard(['head' => 'Set the status', 'pad' => true, 'body' => $statusBody]);

      /* Dispatch ------------------------------------------------------ */
      if ($report['nearest_post_id'] && !empty($equipment)) {
          $options = '';
          foreach ($equipment as $eq) {
              $qty = (int)$eq['quantity'];
              $options .= '<option value="' . (int)$eq['id'] . '" data-stock="' . $qty . '"'
                  . ($qty === 0 ? ' disabled' : '') . '>'
                  . e($eq['item_name']) . ' — ' . $qty . ' in stock</option>';
          }

          $dispatchBody = '<p class="t-xs t-muted mb-4">From <strong>' . e($report['post_name'])
              . '</strong>. The amount is taken off the post\'s stock when you record it.</p>'
              . '<div class="stack">'
              . fgField(['id' => 'dispatch-equipment', 'label' => 'Item',
                  'control' => '<select class="select" id="dispatch-equipment">' . $options . '</select>'])
              . fgField(['id' => 'dispatch-qty', 'label' => 'How many', 'hint' => '',
                  'control' => fgInput(['id' => 'dispatch-qty', 'type' => 'number',
                                        'value' => '1', 'inputmode' => 'numeric', 'mono' => true])])
              . '<p class="field-hint" id="stock-hint"></p>'
              . fgButton(['label' => 'Record equipment sent', 'block' => true, 'icon' => 'truck',
                          'attrs' => 'onclick="dispatchEquipment()"'])
              . '</div>';

          echo fgCard(['head' => 'Send equipment', 'pad' => true, 'body' => $dispatchBody]);
      } elseif (!$report['nearest_post_id']) {
          echo fgCard([
              'head' => 'Send equipment', 'pad' => true,
              'body' => fgEmptyState([
                  'icon' => 'box',
                  'title' => 'No post assigned',
                  'body' => 'This report has no nearest post, so there is no stock to send from.',
                  'compact' => true,
              ]),
          ]);
      }

      /* Distances ----------------------------------------------------- */
      $distances = [];
      foreach ($allPosts as $p) {
          $distances[] = ['post' => $p, 'km' => haversineDistance(
              (float)$report['latitude'], (float)$report['longitude'],
              (float)$p['latitude'], (float)$p['longitude']
          )];
      }
      usort($distances, static fn($a, $b) => $a['km'] <=> $b['km']);

      $distHtml = '<p class="t-xs t-muted mb-4">Measured from where the fire was reported.</p><div class="distance-list">';
      foreach ($distances as $d) {
          $isNearest = (int)$d['post']['id'] === (int)$report['nearest_post_id'];
          $distHtml .= '<div class="distance-item' . ($isNearest ? ' is-nearest' : '') . '">'
              . '<span><span class="distance-name">' . e($d['post']['name']) . '</span>'
              . ($isNearest ? '<br><span class="nearest-tag">Nearest · assigned</span>' : '')
              . '</span><span class="distance-km">' . e(fgKm($d['km'])) . '</span></div>';
      }
      $distHtml .= '</div>';

      echo fgCard(['head' => 'Posts by distance', 'pad' => true, 'body' => $distHtml]);
      ?>
    </aside>
  </div>
</div>
<?php
fgMainEnd();
fgFooter();

fgMapScripts();
?>
<script>
(function () {
  'use strict';

  const reportId  = <?= (int)$report['id'] ?>;
  const reportLat = <?= (float)$report['latitude'] ?>;
  const reportLng = <?= (float)$report['longitude'] ?>;
  const csrfToken = <?= json_encode(csrfToken()) ?>;
  const colors    = window.FG_MAP.STATUS_COLORS;
  const statusNow = <?= json_encode((string)$report['status']) ?>;
  const esc       = window.FG_MAP.esc;

  /* ─── Map ─────────────────────────────────────────────────────────── */
  const map = L.map('detail-map').setView([reportLat, reportLng], 14);
  window.FG_MAP.tiles(map);

  L.marker([reportLat, reportLng], { icon: window.FG_MAP.reportIcon(colors[statusNow] || '#ef4444', false) })
    .addTo(map).bindPopup('<strong>Report #' + reportId + '</strong>').openPopup();

  <?php if (!empty($report['post_lat']) && !empty($report['post_lng'])): ?>
  const postLat = <?= (float)$report['post_lat'] ?>;
  const postLng = <?= (float)$report['post_lng'] ?>;
  const postName = <?= json_encode($report['post_name'] ?? '') ?>;

  L.marker([postLat, postLng], { icon: window.FG_MAP.postIcon() })
    .addTo(map)
    .bindPopup('<strong>' + esc(postName) + '</strong>');

  L.polyline([[reportLat, reportLng], [postLat, postLng]], {
    color: '#f97316', weight: 2, dashArray: '7,7', opacity: .85
  }).addTo(map);

  window.FG_MAP.fit(map, [[reportLat, reportLng], [postLat, postLng]]);
  <?php endif; ?>

  /* ─── Alerts ──────────────────────────────────────────────────────── */
  function showAlert(kind, title, body) {
    const box = document.getElementById('alert-box');
    if (!box) return;
    const icon = kind === 'success'
      ? '<path d="M9 12.5l2.2 2.2L15.5 10"/><circle cx="12" cy="12" r="9"/>'
      : '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/>';
    box.className = 'mb-4 alert alert-' + kind;
    box.hidden = false;
    box.innerHTML = '<span class="alert-icon"><svg class="icon" viewBox="0 0 24 24" fill="none" ' +
      'stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" ' +
      'aria-hidden="true">' + icon + '</svg></span>' +
      '<div class="alert-content">' +
      (title ? '<p class="alert-title">' + esc(title) + '</p>' : '') +
      '<div class="alert-body">' + esc(body || '') + '</div></div>';
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    setTimeout(() => { box.hidden = true; }, 7000);
  }

  async function postJson(url, payload) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
      body: JSON.stringify(payload)
    });
    return res.json();
  }

  /* ─── Status ──────────────────────────────────────────────────────── */
  window.updateStatus = async function (status) {
    const btn = document.querySelector('.status-btn[data-status="' + status + '"] span:nth-child(2)');
    const name = btn ? btn.textContent : status;

    if (!confirm('Set this report to "' + name + '"?')) return;

    try {
      const data = await postJson('/api/update_status.php', { report_id: reportId, status: status });
      if (data.success) {
        showAlert('success', 'Status updated', 'The public map now shows "' + name + '".');
        setTimeout(() => location.reload(), 800);
      } else {
        showAlert('danger', 'That did not work', data.error || 'Please try again.');
      }
    } catch (err) {
      showAlert('danger', 'We could not reach the server', 'The status was not changed. Check your connection.');
    }
  };

  /* ─── Dispatch ────────────────────────────────────────────────────── */
  const select = document.getElementById('dispatch-equipment');
  const qtyInput = document.getElementById('dispatch-qty');
  const hint = document.getElementById('stock-hint');

  function syncStockHint() {
    if (!select || !qtyInput || !hint) return;
    const opt = select.selectedOptions[0];
    if (!opt) return;
    const stock = parseInt(opt.dataset.stock, 10) || 0;
    qtyInput.max = String(stock);
    hint.textContent = stock === 0
      ? 'Nothing left of this item at the post.'
      : 'Available at this post: ' + stock + '.';
  }

  if (select) { select.addEventListener('change', syncStockHint); syncStockHint(); }

  window.dispatchEquipment = async function () {
    if (!select || !qtyInput) return;

    const equipmentId = parseInt(select.value, 10);
    const qty = parseInt(qtyInput.value, 10);
    const opt = select.selectedOptions[0];
    const stock = opt ? (parseInt(opt.dataset.stock, 10) || 0) : 0;

    if (!qty || qty < 1) {
      showAlert('danger', 'Check the amount', 'Enter at least 1 item.');
      return;
    }
    if (qty > stock) {
      showAlert('danger', 'Not enough in stock', 'There are only ' + stock + ' at this post.');
      return;
    }
    if (!confirm('Record ' + qty + ' × ' + (opt ? opt.textContent.trim() : 'item') + ' as sent?')) return;

    try {
      const data = await postJson('/api/dispatch_equipment.php', {
        report_id: reportId, equipment_id: equipmentId, quantity: qty
      });
      if (data.success) {
        showAlert('success', 'Equipment recorded', data.message || 'The stock has been updated.');
        setTimeout(() => location.reload(), 800);
      } else {
        showAlert('danger', 'That did not work', data.error || 'Please try again.');
      }
    } catch (err) {
      showAlert('danger', 'We could not reach the server', 'Nothing was recorded. Check your connection.');
    }
  };
})();
</script>
</body>
</html>

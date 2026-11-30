<?php
/**
 * Pantau Api — Map Bootstrap
 *
 * Loads Leaflet once and exposes a tiny `window.FG_MAP` namespace so page
 * scripts never repeat tile/tile-icon/popup plumbing.
 */

function fgMapScripts(): void
{
    ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
window.FG_MAP = (function () {
  'use strict';

  const STATUS_COLORS = {
    pending:  '#ef4444',
    verified: '#f97316',
    handled:  '#8b5cf6',
    resolved: '#22c55e',
    false:    '#9ca3af'
  };

  function tiles(map) {
    const layer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    });
    layer.addTo(map);
    return layer;
  }

  function reportIcon(color, isNew) {
    return L.divIcon({
      className: '',
      html: '<div class="map-pin' + (isNew ? ' is-new' : '') + '" style="background:' + color + '"></div>',
      iconSize: [12, 12],
      iconAnchor: [6, 6],
      popupAnchor: [0, -8]
    });
  }

  function postIcon() {
    return L.divIcon({
      className: '',
      html: '<div class="map-post">P</div>',
      iconSize: [14, 14],
      iconAnchor: [7, 7],
      popupAnchor: [0, -8]
    });
  }

  function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  function cap(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }

  /** Fit a map to every coordinate given, with sane limits. */
  function fit(map, points) {
    const valid = (points || []).filter((p) => isFinite(p[0]) && isFinite(p[1]));
    if (valid.length > 1) {
      map.fitBounds(valid, { padding: [30, 30], maxZoom: 13 });
    } else if (valid.length === 1) {
      map.setView(valid[0], 14);
    }
  }

  return { STATUS_COLORS, tiles, reportIcon, postIcon, esc, cap, fit };
})();
</script>
<?php
}

/**
 * Pantau Api — Public Page Interaction
 *
 * 1. Render the Leaflet map (reports + community posts)
 * 2. Let a resident set coordinates by tapping the map or using GPS
 * 3. Submit the report form and show the result
 * 4. Keep the stats, table and mobile cards in sync
 *
 * Every empty, loading and error state renders a human sentence from
 * window.FG_COPY (sourced from includes/ui/copy.php), never a bare blank.
 */

(function () {
    'use strict';

    const FG = window.FG_MAP || {};
    const COPY = window.FG_COPY || {};
    const cfg = window.FLAMEGUARD_CONFIG || { mapLat: 1.38, mapLng: 102.14, mapZoom: 10 };
    const REFRESH_MS = 30000;

    const $ = (id) => document.getElementById(id);
    const esc = FG.esc || ((s) => String(s == null ? '' : s));
    const cap = FG.cap || ((s) => (s ? s.charAt(0).toUpperCase() + s.slice(1) : ''));

    const mapEl = $('map');
    if (!mapEl || typeof L === 'undefined') {
        console.warn('Pantau Api: map unavailable.');
        return;
    }

    /* ─── Map ─────────────────────────────────────────────────────────── */

    const map = L.map(mapEl, { scrollWheelZoom: false, zoomControl: true })
        .setView([cfg.mapLat, cfg.mapLng], cfg.mapZoom);

    map.once('click', () => map.scrollWheelZoom.enable());
    mapEl.addEventListener('mouseleave', () => map.scrollWheelZoom.disable());

    if (FG.tiles) {
        FG.tiles(map);
    } else {
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
    }

    const layerReports = L.layerGroup().addTo(map);
    const layerPosts = L.layerGroup().addTo(map);
    const colors = FG.STATUS_COLORS || {
        pending: '#ef4444', verified: '#f97316', handled: '#8b5cf6',
        resolved: '#22c55e', false: '#9ca3af'
    };

    const STATUS_LABEL = {
        pending: 'Waiting for review', verified: 'Confirmed', handled: 'Being handled',
        resolved: 'Resolved', false: 'Not a fire'
    };

    /* ─── Pin the report location ─────────────────────────────────────── */

    let pin = null;

    function pinHere(lat, lng, label) {
        const latInput = $('input-lat');
        const lngInput = $('input-lng');
        if (latInput) latInput.value = lat.toFixed(7);
        if (lngInput) lngInput.value = lng.toFixed(7);

        if (pin) map.removeLayer(pin);
        pin = L.marker([lat, lng], {
            icon: L.divIcon({
                className: '',
                html: '<div class="map-pin is-new" style="background:#f59e0b;width:14px;height:14px"></div>',
                iconSize: [14, 14], iconAnchor: [7, 7]
            }),
            zIndexOffset: 1000
        }).addTo(map).bindPopup(esc(label)).openPopup();
    }

    map.on('click', (e) => pinHere(e.latlng.lat, e.latlng.lng, 'Fire location set here'));

    /* ─── GPS ─────────────────────────────────────────────────────────── */

    const gpsBtn = $('btn-gps');
    if (gpsBtn) {
        gpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('This browser cannot share your location. Tap the map instead.');
                return;
            }
            const label = gpsBtn.querySelector('span');
            const original = label ? label.textContent : gpsBtn.textContent;
            gpsBtn.disabled = true;
            if (label) label.textContent = 'Finding you…';

            const reset = () => {
                gpsBtn.disabled = false;
                if (label) label.textContent = original;
            };

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const { latitude, longitude } = pos.coords;
                    map.setView([latitude, longitude], 15);
                    pinHere(latitude, longitude, 'Your location');
                    reset();
                },
                () => {
                    alert('We could not find your location. Tap the map, or type the coordinates.');
                    reset();
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        });
    }

    /* ─── Photo picker ────────────────────────────────────────────────── */

    const dropzone = $('photo-input-zone');
    const photoInput = $('photo-input');
    const preview = $('photo-preview');

    function showPreview(file) {
        if (!preview || !file || !file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = (ev) => { preview.src = ev.target.result; preview.hidden = false; };
        reader.readAsDataURL(file);
    }

    if (dropzone && photoInput) {
        dropzone.addEventListener('click', () => photoInput.click());
        dropzone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); photoInput.click(); }
        });
        photoInput.addEventListener('change', () => {
            if (photoInput.files[0]) showPreview(photoInput.files[0]);
        });

        ['dragenter', 'dragover'].forEach((t) => dropzone.addEventListener(t, (e) => {
            e.preventDefault(); dropzone.classList.add('is-drag');
        }));
        ['dragleave', 'drop'].forEach((t) => dropzone.addEventListener(t, (e) => {
            e.preventDefault(); dropzone.classList.remove('is-drag');
        }));
        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (files && files.length) { photoInput.files = files; showPreview(files[0]); }
        });
    }

    /* ─── Alerts ──────────────────────────────────────────────────────── */

    function paintAlert(el, tone, title, body) {
        if (!el) return null;
        el.className = 'alert alert-' + tone + ' mb-6';
        el.hidden = false;
        el.innerHTML =
            '<span class="alert-icon">' + iconFor(tone) + '</span>' +
            '<div class="alert-content">' +
            (title ? '<p class="alert-title">' + esc(title) + '</p>' : '') +
            '<div class="alert-body">' + body + '</div></div>';
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return el;
    }

    function iconFor(tone) {
        const paths = {
            success: '<path d="M9 12.5l2.2 2.2L15.5 10"/><circle cx="12" cy="12" r="9"/>',
            danger: '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/>',
            info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.8h.01"/>'
        };
        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
               'stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
               (paths[tone] || paths.info) + '</svg>';
    }

    /* ─── Submit ──────────────────────────────────────────────────────── */

    const form = $('report-form');
    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const okBox = $('form-success');
            const errBox = $('form-error');
            const btn = $('btn-submit');
            if (okBox) okBox.hidden = true;
            if (errBox) errBox.hidden = true;

            const lat = $('input-lat') ? $('input-lat').value.trim() : '';
            const lng = $('input-lng') ? $('input-lng').value.trim() : '';
            const name = $('reporter_name') ? $('reporter_name').value.trim() : '';

            if (!name) {
                paintAlert(errBox, 'danger', 'We need a name',
                    'Please add your name so the post knows who to contact.');
                return;
            }
            if (!lat || !lng) {
                paintAlert(errBox, 'danger', 'We still need the location',
                    'Tap the map above where the fire is, or use your current location.');
                return;
            }

            const originalLabel = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.textContent = 'Sending your report…'; }

            try {
                const res = await fetch('/api/submit_report.php', {
                    method: 'POST', body: new FormData(form)
                });
                const data = await res.json();

                if (data.success) {
                    let body = 'Your report is number <strong>#' + Number(data.report_id) + '</strong>. ';
                    if (data.nearest_post) {
                        body += 'The closest post is <strong>' + esc(data.nearest_post.name) +
                                '</strong>, ' + esc(String(data.nearest_post.distance_km)) + ' km away. ';
                    }
                    body += esc(COPY.successNoPost || 'A coordinator will pick it up from the shared map.');
                    paintAlert(okBox, 'success', COPY.successTitle || 'Thank you — your report is in', body);

                    form.reset();
                    if (preview) { preview.hidden = true; preview.removeAttribute('src'); }
                    if (pin) { map.removeLayer(pin); pin = null; }
                    loadReports();
                } else {
                    paintAlert(errBox, 'danger', 'That did not go through',
                        esc(data.error || 'Please check the details and try again.'));
                }
            } catch (err) {
                paintAlert(errBox, 'danger', COPY.netError, esc(COPY.netErrorBody));
            } finally {
                if (btn) { btn.disabled = false; btn.innerHTML = originalLabel; }
            }
        });
    }

    /* ─── Render ──────────────────────────────────────────────────────── */

    function statusBadge(st) {
        return '<span class="badge badge-' + esc(st) + '">' + esc(STATUS_LABEL[st] || cap(st)) + '</span>';
    }

    function severityBadge(sev) {
        return '<span class="badge badge-' + esc(sev) + '">' + esc(cap(sev)) + '</span>';
    }

    function timeAgo(iso) {
        const then = new Date(String(iso).replace(' ', 'T')).getTime();
        if (isNaN(then)) return String(iso);
        const d = Math.max(0, Math.floor((Date.now() - then) / 1000));
        if (d < 60) return COPY.justNow || 'just now';
        if (d < 3600) return Math.floor(d / 60) + ' min ago';
        if (d < 86400) return Math.floor(d / 3600) + ' hr ago';
        if (d < 604800) return Math.floor(d / 86400) + ' days ago';
        return new Date(then).toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
    }

    function kmText(v) {
        if (v === null || v === undefined || v === '') return COPY.distUnknown || '—';
        const n = Number(v);
        return n < 1 ? Math.round(n * 1000) + ' m' : n.toFixed(2) + ' km';
    }

    /** Warm empty-state markup, mirroring includes/ui/components.php. */
    function emptyMarkup(title, body, ctaLabel, ctaHref, icon) {
        return '<div class="empty-state empty-state-compact">' +
            '<span class="empty-art" aria-hidden="true">' + svgIcon(icon || 'smoke') + '</span>' +
            '<p class="empty-title">' + esc(title) + '</p>' +
            (body ? '<p class="empty-body">' + esc(body) + '</p>' : '') +
            (ctaLabel && ctaHref
                ? '<a class="btn btn-secondary btn-sm mt-3" href="' + esc(ctaHref) + '">' + esc(ctaLabel) + '</a>'
                : '') +
            '</div>';
    }

    function svgIcon(name) {
        const paths = {
            smoke: '<path d="M4 16c0-2 1.6-3.5 3.5-3.5.3-2.3 2.2-4 4.5-4 2 0 3.7 1.2 4.3 2.9.2 0 .4-.1.7-.1A3 3 0 0 1 20 14.3"/><path d="M4 20h13M7 16.5V20M12 17v3"/>',
            alert: '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/>',
            refresh: '<path d="M20 11a8 8 0 1 0-.6 4"/><path d="M20 5v6h-6"/>'
        };
        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
               'stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
               (paths[name] || paths.smoke) + '</svg>';
    }

    async function loadReports() {
        let data;
        try {
            const res = await fetch('/api/get_reports.php', { headers: { Accept: 'application/json' } });
            data = await res.json();
        } catch (err) {
            const tbody = $('reports-table-body');
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="6" class="table-empty-cell">' +
                    emptyMarkup(COPY.loadError, COPY.loadErrorBody, COPY.retry, '#reports-section', 'alert') +
                    '</td></tr>';
            }
            return;
        }

        const reports = Array.isArray(data.reports) ? data.reports : [];
        const posts = Array.isArray(data.posts) ? data.posts : [];

        renderStats(reports);
        renderMap(reports, posts);
        renderTable(reports);
        renderCards(reports);
    }

    function renderStats(reports) {
        const set = (id, v) => { const el = $(id); if (el) el.textContent = v; };
        set('stat-total', reports.length);
        set('stat-pending', reports.filter((r) => r.status === 'pending').length);
        set('stat-active', reports.filter((r) => r.status === 'verified' || r.status === 'handled').length);
        set('stat-resolved', reports.filter((r) => r.status === 'resolved').length);
        set('hero-report-count', reports.length);
    }

    function renderMap(reports, posts) {
        layerReports.clearLayers();
        layerPosts.clearLayers();

        const newestPending = reports
            .filter((r) => r.status === 'pending')
            .sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)))[0];

        reports.forEach((r) => {
            const lat = Number(r.latitude), lng = Number(r.longitude);
            if (!isFinite(lat) || !isFinite(lng)) return;

            const color = colors[r.status] || '#9ca3af';
            const isNew = newestPending && r.id === newestPending.id;
            const icon = FG.reportIcon ? FG.reportIcon(color, isNew) : undefined;

            let html = '<div style="min-width:11rem">' +
                '<strong>#' + esc(r.id) + ' · ' + esc(r.reporter_name) + '</strong><br>' +
                '<span style="color:' + color + ';font-weight:600">● ' + esc(STATUS_LABEL[r.status] || cap(r.status)) + '</span>' +
                ' <span style="color:#a89a8c">|</span> ' + esc(cap(r.severity)) + ' severity';
            if (r.description) {
                html += '<p style="margin:.35rem 0 0;color:#5c4f43">' + esc(r.description) + '</p>';
            }
            if (r.photo_path) {
                html += '<img src="/' + esc(r.photo_path) + '" alt="Photo of the reported fire" ' +
                        'style="margin-top:.5rem;border-radius:6px;max-height:8rem;object-fit:cover">';
            }
            if (r.post_name) {
                html += '<p style="margin:.4rem 0 0;font-size:.75rem;color:#7d6e60">Nearest post: ' +
                        esc(r.post_name) + ' (' + esc(kmText(r.distance_km)) + ')</p>';
            }
            html += '<p style="margin:.2rem 0 0;font-size:.7rem;color:#a89a8c">' + esc(timeAgo(r.created_at)) + '</p></div>';

            const marker = L.marker([lat, lng], icon ? { icon: icon } : {});
            marker.bindPopup(html);
            layerReports.addLayer(marker);
        });

        posts.forEach((p) => {
            const lat = Number(p.latitude), lng = Number(p.longitude);
            if (!isFinite(lat) || !isFinite(lng)) return;
            const icon = FG.postIcon ? FG.postIcon() : undefined;
            const marker = L.marker([lat, lng], icon ? { icon: icon } : {});
            marker.bindPopup('<strong>' + esc(p.name) + '</strong><br>' +
                '<span style="font-size:.75rem;color:#7d6e60">' + esc(p.address || COPY.post) + '</span>');
            layerPosts.addLayer(marker);
        });
    }

    function renderTable(reports) {
        const tbody = $('reports-table-body');
        if (!tbody) return;

        if (!reports.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="table-empty-cell">' +
                emptyMarkup(COPY.emptyTitle, COPY.emptyBody, COPY.emptyCta, '#report-section', 'smoke') +
                '</td></tr>';
            return;
        }

        tbody.innerHTML = reports.map((r) => (
            '<tr class="is-clickable" tabindex="0" role="button"' +
            ' onclick="flyTo(' + Number(r.latitude) + ',' + Number(r.longitude) + ')"' +
            ' onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();flyTo(' +
            Number(r.latitude) + ',' + Number(r.longitude) + ')}"' +
            ' aria-label="Locate report ' + esc(r.id) + ' on the map">' +
            '<td class="cell-id">#' + esc(r.id) + '</td>' +
            '<td class="cell-strong">' + esc(r.reporter_name) + '</td>' +
            '<td>' + severityBadge(r.severity) + '</td>' +
            '<td>' + statusBadge(r.status) + '</td>' +
            '<td>' + esc(r.post_name || '—') + '</td>' +
            '<td class="t-small t-muted nowrap">' + esc(timeAgo(r.created_at)) + '</td>' +
            '</tr>'
        )).join('');
    }

    function renderCards(reports) {
        const box = $('reports-cards');
        if (!box) return;

        if (!reports.length) {
            box.innerHTML = emptyMarkup(COPY.emptyTitle, COPY.emptyBody, COPY.emptyCta, '#report-section', 'smoke');
            return;
        }

        box.innerHTML = reports.map((r) => (
            '<button type="button" class="report-card" style="text-align:left;cursor:pointer;width:100%" ' +
            'onclick="flyTo(' + Number(r.latitude) + ',' + Number(r.longitude) + ')" ' +
            'aria-label="Locate report ' + esc(r.id) + ' on the map">' +
            '<div class="report-card-top">' +
            '<span class="report-card-name">' + esc(r.reporter_name) + '</span>' +
            '<span class="cell-id">#' + esc(r.id) + '</span></div>' +
            '<div class="row row-wrap" style="gap:.375rem">' + severityBadge(r.severity) + statusBadge(r.status) + '</div>' +
            '<div class="row-between t-xs t-muted">' +
            '<span>' + esc(r.post_name || 'Nearest post —') + '</span>' +
            '<span class="nowrap">' + esc(timeAgo(r.created_at)) + '</span></div>' +
            '</button>'
        )).join('');
    }

    window.flyTo = function (lat, lng) {
        const y = Number(lat), x = Number(lng);
        if (!isFinite(y) || !isFinite(x)) return;
        map.flyTo([y, x], 15, { duration: 0.9 });
        const target = $('map-section');
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    loadReports();
    setInterval(loadReports, REFRESH_MS);
})();

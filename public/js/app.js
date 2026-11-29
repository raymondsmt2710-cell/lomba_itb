/**
 * FlameGuard — Main JavaScript (Public Page)
 * Handles map, form submission, GPS, and reports table.
 */

(function () {
    'use strict';

    // ─── Map Initialization ─────────────────────────────────────────
    const cfg = window.FLAMEGUARD_CONFIG || { mapLat: 1.38, mapLng: 102.14, mapZoom: 10 };
    const map = L.map('map').setView([cfg.mapLat, cfg.mapLng], cfg.mapZoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Marker group layers
    const reportMarkers = L.layerGroup().addTo(map);
    const postMarkers   = L.layerGroup().addTo(map);
    let   clickMarker   = null;

    // Status → marker colour
    const statusColors = {
        pending:  '#ef4444', // red
        verified: '#f97316', // orange
        handled:  '#8b5cf6', // purple
        resolved: '#22c55e', // green
        false:    '#9ca3af', // gray
    };

    function fireIcon(color) {
        return L.divIcon({
            className: '',
            html: `<div style="
                width:18px;height:18px;border-radius:50%;
                background:${color};border:2.5px solid white;
                box-shadow:0 0 6px rgba(0,0,0,.35);
            "></div>`,
            iconSize: [18, 18],
            iconAnchor: [9, 9],
        });
    }

    const postIcon = L.divIcon({
        className: '',
        html: `<div style="
            width:22px;height:22px;border-radius:4px;
            background:#3b82f6;border:2.5px solid white;
            box-shadow:0 0 6px rgba(0,0,0,.35);
            display:flex;align-items:center;justify-content:center;
            color:white;font-size:12px;font-weight:bold;
        ">P</div>`,
        iconSize: [22, 22],
        iconAnchor: [11, 11],
    });

    // ─── Map Click → set form coordinates ───────────────────────────
    map.on('click', function (e) {
        const { lat, lng } = e.latlng;
        document.getElementById('input-lat').value = lat.toFixed(7);
        document.getElementById('input-lng').value = lng.toFixed(7);

        if (clickMarker) map.removeLayer(clickMarker);
        clickMarker = L.marker([lat, lng], {
            icon: L.divIcon({
                className: '',
                html: '<div style="width:16px;height:16px;border-radius:50%;background:#f59e0b;border:3px solid white;box-shadow:0 0 8px rgba(0,0,0,.4);"></div>',
                iconSize: [16, 16], iconAnchor: [8, 8],
            })
        }).addTo(map).bindPopup('📍 Report location set here').openPopup();
    });

    // ─── GPS Button ─────────────────────────────────────────────────
    document.getElementById('btn-gps').addEventListener('click', function () {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }
        this.textContent = '⏳ Locating...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const { latitude, longitude } = pos.coords;
                document.getElementById('input-lat').value = latitude.toFixed(7);
                document.getElementById('input-lng').value = longitude.toFixed(7);
                map.setView([latitude, longitude], 14);

                if (clickMarker) map.removeLayer(clickMarker);
                clickMarker = L.marker([latitude, longitude], {
                    icon: L.divIcon({
                        className: '',
                        html: '<div style="width:16px;height:16px;border-radius:50%;background:#f59e0b;border:3px solid white;box-shadow:0 0 8px rgba(0,0,0,.4);"></div>',
                        iconSize: [16, 16], iconAnchor: [8, 8],
                    })
                }).addTo(map).bindPopup('📍 Your GPS location').openPopup();

                this.innerHTML = '📍 Use My GPS';
            },
            () => {
                alert('Could not get your location. Please enter coordinates manually or click on the map.');
                this.innerHTML = '📍 Use My GPS';
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    // ─── Photo Dropzone ─────────────────────────────────────────────
    const dropzone = document.getElementById('photo-dropzone');
    const photoInput = document.getElementById('photo-input');
    const photoPreview = document.getElementById('photo-preview');

    dropzone.addEventListener('click', () => photoInput.click());
    dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('border-orange-400', 'bg-orange-50'); });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('border-orange-400', 'bg-orange-50'));
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('border-orange-400', 'bg-orange-50');
        if (e.dataTransfer.files.length) {
            photoInput.files = e.dataTransfer.files;
            showPreview(e.dataTransfer.files[0]);
        }
    });
    photoInput.addEventListener('change', () => {
        if (photoInput.files[0]) showPreview(photoInput.files[0]);
    });

    function showPreview(file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            photoPreview.src = e.target.result;
            photoPreview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    // ─── Form Submission ────────────────────────────────────────────
    const form       = document.getElementById('report-form');
    const msgSuccess = document.getElementById('form-success');
    const msgError   = document.getElementById('form-error');

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        msgSuccess.classList.add('hidden');
        msgError.classList.add('hidden');

        const btn = document.getElementById('btn-submit');
        btn.disabled = true;
        btn.innerHTML = '⏳ Submitting...';

        const formData = new FormData(form);

        try {
            const res  = await fetch('/api/submit_report.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                let msg = `✅ ${esc(data.message)} (Report #${Number(data.report_id)})`;
                if (data.nearest_post) {
                    msg += `<br>📍 Nearest post: <strong>${esc(data.nearest_post.name)}</strong> (${esc(String(data.nearest_post.distance_km))} km)`;
                }
                msgSuccess.innerHTML = msg;
                msgSuccess.classList.remove('hidden');
                form.reset();
                photoPreview.classList.add('hidden');
                if (clickMarker) map.removeLayer(clickMarker);
                loadReports(); // refresh map & table
            } else {
                msgError.textContent = '❌ ' + (data.error || 'Submission failed.');
                msgError.classList.remove('hidden');
            }
        } catch (err) {
            msgError.textContent = '❌ Network error. Please try again.';
            msgError.classList.remove('hidden');
        }

        btn.disabled = false;
        btn.innerHTML = '🔥 Submit Fire Report';
    });

    // ─── Load Reports & Posts ───────────────────────────────────────
    async function loadReports() {
        try {
            const res  = await fetch('/api/get_reports.php');
            const data = await res.json();

            // Clear layers
            reportMarkers.clearLayers();
            postMarkers.clearLayers();

            // Stats
            const total    = data.reports.length;
            const pending  = data.reports.filter(r => r.status === 'pending').length;
            const active   = data.reports.filter(r => r.status === 'verified' || r.status === 'handled').length;
            const resolved = data.reports.filter(r => r.status === 'resolved').length;

            document.getElementById('stat-total').textContent    = total;
            document.getElementById('stat-pending').textContent  = pending;
            document.getElementById('stat-active').textContent   = active;
            document.getElementById('stat-resolved').textContent = resolved;

            // Add report markers
            data.reports.forEach(r => {
                const color = statusColors[r.status] || '#9ca3af';
                const marker = L.marker([r.latitude, r.longitude], { icon: fireIcon(color) });

                let popup = `<div class="text-sm">
                    <strong class="text-base">#${r.id} — ${esc(r.reporter_name)}</strong><br>
                    <span style="color:${color};font-weight:600;">● ${capitalize(r.status)}</span>
                    &nbsp;|&nbsp; Severity: <strong>${capitalize(r.severity)}</strong><br>`;
                if (r.description) popup += `<p class="mt-1 text-gray-600">${esc(r.description)}</p>`;
                if (r.photo_path) popup += `<img src="/${r.photo_path}" class="mt-2 rounded max-h-32" alt="Photo">`;
                if (r.post_name) popup += `<p class="mt-1 text-xs text-gray-500">📍 Nearest: ${esc(r.post_name)} (${r.distance_km} km)</p>`;
                popup += `<p class="text-xs text-gray-400 mt-1">${r.created_at}</p></div>`;

                marker.bindPopup(popup);
                reportMarkers.addLayer(marker);
            });

            // Add post markers
            data.posts.forEach(p => {
                const marker = L.marker([p.latitude, p.longitude], { icon: postIcon });
                marker.bindPopup(`<div class="text-sm">
                    <strong class="text-base">🏢 ${esc(p.name)}</strong><br>
                    <span class="text-gray-500 text-xs">${esc(p.address || '')}</span>
                </div>`);
                postMarkers.addLayer(marker);
            });

            // Populate table
            const tbody = document.getElementById('reports-table-body');
            if (data.reports.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">No reports yet.</td></tr>';
                return;
            }

            tbody.innerHTML = data.reports.map(r => `
                <tr class="hover:bg-gray-50 transition cursor-pointer" onclick="flyTo(${r.latitude}, ${r.longitude})">
                    <td class="px-4 py-3 text-sm font-mono text-gray-500">#${r.id}</td>
                    <td class="px-4 py-3 text-sm font-medium">${esc(r.reporter_name)}</td>
                    <td class="px-4 py-3">${severityBadge(r.severity)}</td>
                    <td class="px-4 py-3">${statusBadge(r.status)}</td>
                    <td class="px-4 py-3 text-sm text-gray-600">${esc(r.post_name || '-')}</td>
                    <td class="px-4 py-3 text-sm text-gray-600">${r.distance_km ? r.distance_km + ' km' : '-'}</td>
                    <td class="px-4 py-3 text-sm text-gray-500">${r.created_at}</td>
                </tr>
            `).join('');

        } catch (err) {
            console.error('Failed to load reports:', err);
        }
    }

    // ─── Helpers ────────────────────────────────────────────────────
    function esc(str) {
        if (!str) return '';
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function capitalize(str) {
        return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
    }

    function severityBadge(sev) {
        const cls = { low:'bg-green-100 text-green-800', medium:'bg-yellow-100 text-yellow-800', high:'bg-orange-100 text-orange-800', critical:'bg-red-100 text-red-800' };
        return `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${cls[sev] || ''}">${capitalize(sev)}</span>`;
    }

    function statusBadge(st) {
        const cls = { pending:'bg-gray-100 text-gray-800', verified:'bg-blue-100 text-blue-800', handled:'bg-indigo-100 text-indigo-800', resolved:'bg-green-100 text-green-800', false:'bg-red-100 text-red-700' };
        const lbl = st === 'false' ? 'False' : capitalize(st);
        return `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${cls[st] || ''}">${lbl}</span>`;
    }

    // Global function for table row clicks
    window.flyTo = function (lat, lng) {
        map.flyTo([lat, lng], 15, { duration: 1 });
    };

    // ─── Initial Load ───────────────────────────────────────────────
    loadReports();

    // Auto-refresh every 30 seconds
    setInterval(loadReports, 30000);

})();

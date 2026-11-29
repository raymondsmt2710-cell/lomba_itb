<?php
/**
 * FlameGuard — Public Home Page
 * Interactive map + fire report submission form
 */
require_once __DIR__ . '/../includes/helpers.php';
startSecureSession();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> — Community Fire Reporting</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        flame: { 50:'#fff7ed', 100:'#ffedd5', 200:'#fed7aa', 300:'#fdba74', 400:'#fb923c', 500:'#f97316', 600:'#ea580c', 700:'#c2410c', 800:'#9a3412', 900:'#7c2d12' }
                    }
                }
            }
        }
    </script>

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

    <style>
        #map { height: 500px; min-height: 350px; }
        .leaflet-popup-content { max-width: 280px; }
        @keyframes pulse-ring { 0% { transform: scale(0.8); opacity: 1; } 100% { transform: scale(2); opacity: 0; } }
        .fire-pulse { animation: pulse-ring 1.5s ease-out infinite; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen">

    <!-- Navigation -->
    <nav class="bg-gradient-to-r from-orange-600 to-red-700 shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-3">
                    <span class="text-3xl">🔥</span>
                    <div>
                        <h1 class="text-white font-bold text-xl leading-tight">FlameGuard</h1>
                        <p class="text-orange-200 text-xs">Community Fire Reporting</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="#map-section" class="text-orange-100 hover:text-white text-sm font-medium transition">Map</a>
                    <a href="#report-section" class="text-orange-100 hover:text-white text-sm font-medium transition">Report</a>
                    <a href="/coordinator/login.php"
                       class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg text-sm font-medium transition backdrop-blur">
                        Coordinator Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Banner -->
    <section class="bg-gradient-to-br from-orange-500 via-red-600 to-red-800 text-white py-16 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-4xl md:text-5xl font-extrabold mb-4">Spot Fire? Report It Instantly.</h2>
            <p class="text-lg md:text-xl text-orange-100 mb-8 max-w-2xl mx-auto">
                Help protect your community. Submit fire sightings with photos and location —
                coordinators verify and dispatch resources from the nearest post.
            </p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="#report-section"
                   class="bg-white text-red-700 hover:bg-orange-50 font-bold px-8 py-3 rounded-xl shadow-lg transition transform hover:scale-105">
                    📋 Submit a Report
                </a>
                <a href="#map-section"
                   class="border-2 border-white/60 hover:bg-white/10 text-white font-bold px-8 py-3 rounded-xl transition">
                    🗺️ View Live Map
                </a>
            </div>
        </div>
    </section>

    <!-- Stats Bar -->
    <section class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 py-4 grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
            <div>
                <p class="text-2xl font-bold text-orange-600" id="stat-total">-</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Total Reports</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-yellow-600" id="stat-pending">-</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Pending</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-blue-600" id="stat-active">-</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Active (Verified/Handled)</p>
            </div>
            <div>
                <p class="text-2xl font-bold text-green-600" id="stat-resolved">-</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Resolved</p>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section id="map-section" class="max-w-7xl mx-auto px-4 py-8">
        <h3 class="text-2xl font-bold mb-4 flex items-center gap-2">
            🗺️ <span>Live Fire Map</span>
        </h3>
        <p class="text-gray-600 mb-4">Red markers show fire reports. Blue markers show community posts. Click any marker for details.</p>
        <div id="map" class="rounded-xl shadow-lg border border-gray-200 z-10"></div>

        <!-- Legend -->
        <div class="mt-4 flex flex-wrap gap-4 text-sm text-gray-600">
            <span class="flex items-center gap-1">🔴 Pending</span>
            <span class="flex items-center gap-1">🟠 Verified</span>
            <span class="flex items-center gap-1">🟣 Handled</span>
            <span class="flex items-center gap-1">🟢 Resolved</span>
            <span class="flex items-center gap-1">⚪ False Report</span>
            <span class="flex items-center gap-1">🔵 Community Post</span>
        </div>
    </section>

    <!-- Report Form Section -->
    <section id="report-section" class="bg-white border-t">
        <div class="max-w-3xl mx-auto px-4 py-12">
            <h3 class="text-2xl font-bold mb-2 flex items-center gap-2">
                📋 <span>Submit Fire Report</span>
            </h3>
            <p class="text-gray-600 mb-6">No account needed. Click the map or use GPS to set location.</p>

            <!-- Success / Error messages -->
            <div id="form-success" class="hidden mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg"></div>
            <div id="form-error"   class="hidden mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg"></div>

            <form id="report-form" enctype="multipart/form-data" class="space-y-6">
                <!-- Reporter Info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Your Name *</label>
                        <input type="text" name="reporter_name" required
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition"
                               placeholder="Enter your name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone (optional)</label>
                        <input type="tel" name="reporter_phone"
                               class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition"
                               placeholder="08xxxxxxxxxx">
                    </div>
                </div>

                <!-- Location -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location *</label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input type="number" step="any" name="latitude" id="input-lat" required
                               class="border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition"
                               placeholder="Latitude">
                        <input type="number" step="any" name="longitude" id="input-lng" required
                               class="border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition"
                               placeholder="Longitude">
                        <button type="button" id="btn-gps"
                                class="bg-orange-100 hover:bg-orange-200 text-orange-700 font-medium px-4 py-2.5 rounded-lg transition flex items-center justify-center gap-2">
                            📍 Use My GPS
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Or click on the map above to set coordinates.</p>
                </div>

                <!-- Severity -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Severity *</label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="severity" value="low" class="peer hidden">
                            <div class="border-2 border-gray-200 peer-checked:border-green-500 peer-checked:bg-green-50 rounded-lg px-4 py-3 text-center transition hover:border-green-300">
                                <span class="text-2xl block">🟢</span>
                                <span class="text-sm font-medium">Low</span>
                                <span class="text-xs text-gray-500 block">Smoke/small</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="severity" value="medium" class="peer hidden" checked>
                            <div class="border-2 border-gray-200 peer-checked:border-yellow-500 peer-checked:bg-yellow-50 rounded-lg px-4 py-3 text-center transition hover:border-yellow-300">
                                <span class="text-2xl block">🟡</span>
                                <span class="text-sm font-medium">Medium</span>
                                <span class="text-xs text-gray-500 block">Visible fire</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="severity" value="high" class="peer hidden">
                            <div class="border-2 border-gray-200 peer-checked:border-orange-500 peer-checked:bg-orange-50 rounded-lg px-4 py-3 text-center transition hover:border-orange-300">
                                <span class="text-2xl block">🟠</span>
                                <span class="text-sm font-medium">High</span>
                                <span class="text-xs text-gray-500 block">Spreading</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="severity" value="critical" class="peer hidden">
                            <div class="border-2 border-gray-200 peer-checked:border-red-500 peer-checked:bg-red-50 rounded-lg px-4 py-3 text-center transition hover:border-red-300">
                                <span class="text-2xl block">🔴</span>
                                <span class="text-sm font-medium">Critical</span>
                                <span class="text-xs text-gray-500 block">Endangering</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="3"
                              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition resize-y"
                              placeholder="Describe what you see — fire size, direction, nearby landmarks..."></textarea>
                </div>

                <!-- Photo -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Photo (optional, max 5 MB)</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-orange-400 transition cursor-pointer"
                         id="photo-dropzone">
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="hidden" id="photo-input">
                        <p class="text-gray-500">📷 Click or drag a photo here</p>
                        <p class="text-xs text-gray-400 mt-1">JPG, PNG, or WebP</p>
                        <img id="photo-preview" class="hidden mt-4 mx-auto max-h-48 rounded-lg shadow" alt="Preview">
                    </div>
                </div>

                <!-- Submit -->
                <button type="submit" id="btn-submit"
                        class="w-full bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-600 hover:to-red-700 text-white font-bold py-3.5 rounded-xl shadow-lg transition transform hover:scale-[1.01] flex items-center justify-center gap-2">
                    🔥 Submit Fire Report
                </button>
            </form>
        </div>
    </section>

    <!-- Recent Reports Table -->
    <section class="max-w-7xl mx-auto px-4 py-8">
        <h3 class="text-2xl font-bold mb-4">📊 Recent Reports</h3>
        <div class="overflow-x-auto bg-white rounded-xl shadow border">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reporter</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Severity</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nearest Post</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Distance</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                    </tr>
                </thead>
                <tbody id="reports-table-body" class="divide-y divide-gray-200">
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">Loading reports...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-400 py-8">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-lg font-semibold text-white mb-1">🔥 FlameGuard v1.0</p>
            <p class="text-sm">Community-Based Forest Fire Reporting &amp; Mitigation Platform</p>
            <p class="text-xs mt-2">Team Ctrl Alt Delete — STACK 2026 | Bengkalis, Riau, Indonesia</p>
        </div>
    </footer>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script>
        window.FLAMEGUARD_CONFIG = <?= json_encode([
            'mapLat'  => MAP_DEFAULT_LAT,
            'mapLng'  => MAP_DEFAULT_LNG,
            'mapZoom' => MAP_DEFAULT_ZOOM,
        ]) ?>;
    </script>
    <script src="/js/app.js"></script>
</body>
</html>

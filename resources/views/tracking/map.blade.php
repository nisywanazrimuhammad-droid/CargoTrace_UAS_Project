@extends('layouts.app')

@section('title', 'Global Tracking Map')

@section('content')
<div class="space-y-4">
    <!-- Clean Minimalist Header Bar (Zero Clutter, Focus on Map) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200/90 shadow-sm">
        <div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-earth-americas text-sky-500"></i>
                Peta Pelacakan Global
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Monitoring geospasial real-time pelayaran hasil bumi &amp; bahan pangan lintas benua.
            </p>
        </div>

        <!-- Clean Shipment Selector -->
        <div class="flex items-center gap-2">
            <label for="shipmentSelector" class="text-xs font-semibold text-slate-600 hidden sm:inline">
                Rute Pengiriman:
            </label>
            <div class="relative min-w-[260px] sm:min-w-[320px]">
                <select id="shipmentSelector" onchange="onShipmentSelect(this.value)"
                    class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-medium text-slate-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition shadow-sm">
                    <option value="">🌍 Seluruh Armada Global (Tampilan Dunia)</option>
                    @foreach($shipments as $s)
                    <option value="{{ $s->id }}" {{ (isset($focusedShipmentId) && $focusedShipmentId == $s->id) ? 'selected' : '' }}>
                        {{ $s->shipment_number }} &bull; {{ $s->origin?->city }} &rarr; {{ $s->destination?->city }} ({{ $s->current_status }})
                    </option>
                    @endforeach
                </select>
            </div>
            <button type="button" onclick="resetGlobalView()" title="Reset Tampilan Dunia"
                class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl border border-slate-300 transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-globe"></i>
                <span class="hidden md:inline">Reset Dunia</span>
            </button>
        </div>
    </div>

    <!-- Clean Map Container (Without Workbench / Clutter) -->
    <div class="relative w-full rounded-2xl border border-slate-200 overflow-hidden shadow-lg bg-slate-900 group">
        <div id="globalMap" class="w-full h-[620px] sm:h-[680px] z-10"></div>

        <!-- Touchpad Navigation & Quick Zoom Floating Bar (Top Right) -->
        <div class="absolute top-4 right-4 z-20 flex items-center gap-1.5 pointer-events-auto">
            <!-- Touchpad Mode Toggle (Pan 360° vs Zoom) -->
            <button type="button" onclick="toggleGlobalTouchMode()" id="btnGlobalTouchMode" title="Klik untuk beralih antara Mode Geser 360° dan Mode Zoom Touchpad"
                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900/90 hover:bg-slate-800 text-sky-300 border border-slate-700/80 shadow-xl backdrop-blur-md transition-all flex items-center gap-2 ring-1 ring-sky-500/30">
                <i id="iconGlobalTouchMode" class="fa-solid fa-arrows-up-down-left-right text-sky-400"></i>
                <span id="textGlobalTouchMode">Touchpad: Geser 360&deg;</span>
            </button>

            <!-- Quick Zoom Buttons -->
            <button type="button" onclick="zoomInGlobalMap()" title="Perbesar Peta (+)"
                class="w-9 h-9 rounded-xl bg-slate-900/90 hover:bg-slate-800 text-white font-bold border border-slate-700/80 shadow-xl backdrop-blur-md transition flex items-center justify-center text-xs hover:text-sky-300">
                <i class="fa-solid fa-plus"></i>
            </button>
            <button type="button" onclick="zoomOutGlobalMap()" title="Perkecil Peta (-)"
                class="w-9 h-9 rounded-xl bg-slate-900/90 hover:bg-slate-800 text-white font-bold border border-slate-700/80 shadow-xl backdrop-blur-md transition flex items-center justify-center text-xs hover:text-sky-300">
                <i class="fa-solid fa-minus"></i>
            </button>
        </div>

        <!-- Floating High-Tech Map Telemetry & Marker Legend (Bottom Left) -->
        <div class="absolute bottom-6 left-4 z-20 hidden sm:flex flex-wrap items-center gap-2 bg-slate-950/85 backdrop-blur-md px-3.5 py-2 rounded-xl border border-slate-700/80 text-white text-[11px] shadow-2xl pointer-events-auto">
            <span class="font-bold text-slate-400 uppercase tracking-wider text-[10px] pr-1.5 border-r border-slate-700 flex items-center gap-1">
                <i class="fa-solid fa-satellite-dish text-sky-400"></i> Simbol Peta
            </span>
            <span class="flex items-center gap-1.5 font-medium text-emerald-300">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-400/50"></span> Asal (Origin)
            </span>
            <span class="flex items-center gap-1.5 font-medium text-indigo-300">
                <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 shadow-sm shadow-indigo-400/50"></span> Tujuan (Dest)
            </span>
            <span class="flex items-center gap-1.5 font-medium text-sky-300">
                <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Waypoint
            </span>
            <span class="flex items-center gap-1.5 font-medium text-rose-300">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span> Kendala (Exception)
            </span>
            <span class="flex items-center gap-1.5 font-medium text-amber-300">
                <i class="fa-solid fa-ship text-[11px]"></i> Kapal Aktif
            </span>
        </div>

        <!-- Non-intrusive Loading / Feedback Badge -->
        <div id="mapStatusBadge" class="hidden absolute top-4 left-14 z-20 bg-slate-900/90 backdrop-blur-md border border-slate-700 text-white text-xs px-3.5 py-2 rounded-xl shadow-xl flex items-center gap-2 pointer-events-none">
            <i class="fa-solid fa-compass fa-spin text-sky-400"></i>
            <span id="mapStatusText">Memuat koordinat rute...</span>
        </div>
    </div>

    <!-- Clean Touchpad & Navigation Guidance Bar (Enterprise Badge Dock) -->
    <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-white rounded-xl border border-slate-200/90 shadow-sm text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-800 bg-slate-100/90 px-3 py-1.5 rounded-lg border border-slate-200">
                <i class="fa-solid fa-arrows-up-down-left-right text-sky-600"></i>
                <span>Touchpad:</span>
                <span class="text-slate-600 font-normal">Geser 2 jari (360&deg;) untuk geser peta bebas</span>
            </span>
            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-800 bg-slate-100/90 px-3 py-1.5 rounded-lg border border-slate-200">
                <i class="fa-solid fa-magnifying-glass-plus text-emerald-600"></i>
                <span>Zoom:</span>
                <span class="text-slate-600 font-normal">Cubit (pinch) touchpad atau klik tombol Zoom</span>
            </span>
        </div>
        <div class="text-[11px] text-slate-500 flex items-center gap-1 font-medium">
            <i class="fa-solid fa-computer-mouse text-slate-400"></i>
            <span>Drag mouse &amp; klik marker untuk inspeksi voyage</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let globalMap = null;
    let baseMaps = {};
    let activeRouteLayer = null;
    let allFleetMarkers = null;

    // Tile URLs
    const esriImageryUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    const esriLabelsUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}';
    const osmUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

    // Official Attributions
    const esriAttribution = 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community';
    const esriLabelsAttribution = 'Labels &copy; Esri';
    const osmAttribution = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';

    function initGlobalMap() {
        // 1. Setup Base Layers
        // Default: Esri World Imagery + Esri World Boundaries and Places (Latin Alphabet Labels)
        const esriSatLayer = L.tileLayer(esriImageryUrl, {
            minZoom: 2,
            maxZoom: 18,
            attribution: esriAttribution
        });

        const esriLabelsLayer = L.tileLayer(esriLabelsUrl, {
            minZoom: 2,
            maxZoom: 18,
            attribution: esriLabelsAttribution
        });

        // Combined default Satellite layer with Latin labels
        const satelliteLatin = L.layerGroup([esriSatLayer, esriLabelsLayer]);

        // Alternative: Standard OpenStreetMap
        const osmLayer = L.tileLayer(osmUrl, {
            minZoom: 2,
            maxZoom: 18,
            attribution: osmAttribution
        });

        baseMaps = {
            "Satelit (Label Latin)": satelliteLatin,
            "OpenStreetMap": osmLayer
        };

        // 2. Initialize Leaflet Map
        // Initial broad global view: center [20, 15], zoom 2, minZoom 2, maxZoom 18, worldCopyJump true
        globalMap = L.map('globalMap', {
            center: [20, 15],
            zoom: 2,
            minZoom: 2,
            maxZoom: 18,
            zoomSnap: 0.25,
            zoomDelta: 0.5,
            worldCopyJump: true,
            layers: [satelliteLatin] // Default active layer
        });

        // Tile Loading Error Handler
        esriSatLayer.on('tileerror', function() {
            showStatusBadge('Peringatan: Gagal memuat beberapa tile satelit. Memakai cache lokal.', 3000);
        });

        osmLayer.on('tileerror', function() {
            showStatusBadge('Peringatan: Gagal memuat beberapa tile OpenStreetMap.', 3000);
        });

        activeRouteLayer = L.layerGroup().addTo(globalMap);
        allFleetMarkers = L.layerGroup().addTo(globalMap);

        // Enable laptop touchpad 2-finger panning (360° pan) and zoom (pinch / mode toggle / Ctrl)
        attachTouchpadNavigation(globalMap, 'globalMap', () => isGlobalTouchZoomMode);

        // Initial Load
        const initialShipmentId = document.getElementById('shipmentSelector').value;
        if (initialShipmentId) {
            loadShipmentRoute(initialShipmentId);
        } else {
            loadAllFleetMarkers();
        }
    }

    let isGlobalTouchZoomMode = false;

    function toggleGlobalTouchMode() {
        isGlobalTouchZoomMode = !isGlobalTouchZoomMode;
        const btn = document.getElementById('btnGlobalTouchMode');
        const icon = document.getElementById('iconGlobalTouchMode');
        const text = document.getElementById('textGlobalTouchMode');

        if (isGlobalTouchZoomMode) {
            btn.className = 'px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-950/90 hover:bg-emerald-900 text-emerald-300 border border-emerald-500/80 shadow-lg backdrop-blur-md transition-all flex items-center gap-1.5';
            icon.className = 'fa-solid fa-magnifying-glass-plus text-emerald-400';
            text.innerHTML = 'Touchpad: Mode Zoom (+/-)';
            showStatusBadge('Mode Zoom Aktif: Geser 2 jari ke atas untuk perbesar, ke bawah untuk perkecil.', 3000);
        } else {
            btn.className = 'px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-900/90 hover:bg-slate-800 text-sky-300 border border-slate-700/80 shadow-lg backdrop-blur-md transition-all flex items-center gap-1.5';
            icon.className = 'fa-solid fa-arrows-up-down-left-right text-sky-400';
            text.innerHTML = 'Touchpad: Geser 360&deg;';
            showStatusBadge('Mode Geser Aktif: Geser 2 jari (atas/bawah/kiri/kanan) untuk menggeser peta.', 3000);
        }
    }

    function zoomInGlobalMap() {
        if (globalMap) globalMap.zoomIn(1);
    }

    function zoomOutGlobalMap() {
        if (globalMap) globalMap.zoomOut(1);
    }

    /**
     * Touchpad Navigation Handler:
     * - Geser 360°: Geser 2 jari ke atas/bawah/kiri/kanan untuk menjelajah peta secara bebas
     * - Perbesar & perkecil: Cubit 2 jari (Pinch), atau aktifkan Mode Zoom, atau tahan tombol Ctrl
     * - Cancels browser back/forward swipe gesture
     */
    function attachTouchpadNavigation(map, containerId, getIsZoomMode) {
        const container = document.getElementById(containerId);
        if (!container || !map) return;

        // Disable default scrollWheelZoom so we can provide our smooth dual-action touchpad handler
        map.scrollWheelZoom.disable();

        let panX = 0;
        let panY = 0;
        let panRafId = null;
        let zoomAccumulator = 0;
        let zoomTimeout = null;

        container.addEventListener('wheel', function (e) {
            e.preventDefault();

            const isZoomActive = e.ctrlKey || (typeof getIsZoomMode === 'function' && getIsZoomMode());

            // A. Zoom Mode: Pinch-to-zoom on touchpad, Ctrl + Scroll, or when Zoom Mode is toggled
            if (isZoomActive) {
                const mousePoint = map.mouseEventToContainerPoint(e);
                const latlng = map.containerPointToLatLng(mousePoint);

                zoomAccumulator += e.deltaY;

                if (Math.abs(zoomAccumulator) >= 20) {
                    const step = zoomAccumulator < 0 ? 0.5 : -0.5;
                    const newZoom = Math.min(Math.max(map.getZoom() + step, map.getMinZoom()), map.getMaxZoom());
                    map.setZoomAround(latlng, newZoom);
                    zoomAccumulator = 0;
                }

                clearTimeout(zoomTimeout);
                zoomTimeout = setTimeout(function () {
                    zoomAccumulator = 0;
                }, 200);
                return;
            }

            // B. Default 360° Pan: Two-finger swipe in ANY direction (atas, bawah, kiri, kanan)
            let dx = e.deltaX;
            let dy = e.deltaY;

            if (e.deltaMode === 1) { // Line mode (Firefox)
                dx *= 30;
                dy *= 30;
            } else if (e.deltaMode === 2) { // Page mode
                dx *= 300;
                dy *= 300;
            }

            if (Math.abs(dx) > 0.5 || Math.abs(dy) > 0.5) {
                panX += dx;
                panY += dy;

                if (!panRafId) {
                    panRafId = requestAnimationFrame(function () {
                        map.panBy([panX, panY], { animate: false });
                        panX = 0;
                        panY = 0;
                        panRafId = null;
                    });
                }
            }
        }, { passive: false });
    }

    function showStatusBadge(message, autoHideMs = null) {
        const badge = document.getElementById('mapStatusBadge');
        const text = document.getElementById('mapStatusText');
        if (!badge || !text) return;
        text.innerText = message;
        badge.classList.remove('hidden');

        if (autoHideMs) {
            setTimeout(() => {
                badge.classList.add('hidden');
            }, autoHideMs);
        }
    }

    function hideStatusBadge() {
        const badge = document.getElementById('mapStatusBadge');
        if (badge) badge.classList.add('hidden');
    }

    function createMarkerIcon(type, iconClass, colorClass) {
        return L.divIcon({
            className: 'custom-map-marker',
            html: `
                <div class="relative flex items-center justify-center cursor-pointer transform hover:scale-110 transition-transform">
                    <div class="w-8 h-8 rounded-full ${colorClass} text-white flex items-center justify-center shadow-lg border-2 border-white text-xs font-bold">
                        <i class="fa-solid ${iconClass}"></i>
                    </div>
                </div>
            `,
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });
    }

    function formatDateTime(isoString) {
        if (!isoString) return '-';
        try {
            const d = new Date(isoString);
            return d.toLocaleString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                timeZoneName: 'short'
            });
        } catch (e) {
            return isoString;
        }
    }

    function loadAllFleetMarkers() {
        showStatusBadge('Memuat data seluruh armada...');
        globalMap.options.worldCopyJump = true;
        activeRouteLayer.clearLayers();
        allFleetMarkers.clearLayers();

        fetch('/tracking/map/data')
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(json => {
                hideStatusBadge();
                if (json.status !== 'success' || !json.data) return;

                json.data.forEach(shipment => {
                    const points = shipment.points || [];
                    if (points.length === 0) return;

                    // Plot Origin Marker
                    const origin = points.find(p => p.type === 'ORIGIN');
                    if (origin) {
                        const m = L.marker([origin.latitude, origin.longitude], {
                            icon: createMarkerIcon('ORIGIN', 'fa-anchor', 'bg-emerald-600')
                        });
                        m.bindPopup(buildPopupHtml(shipment, origin));
                        allFleetMarkers.addLayer(m);
                    }

                    // Plot Destination Marker
                    const dest = points.find(p => p.type === 'DESTINATION');
                    if (dest) {
                        const m = L.marker([dest.latitude, dest.longitude], {
                            icon: createMarkerIcon('DESTINATION', 'fa-flag-checkered', 'bg-indigo-600')
                        });
                        m.bindPopup(buildPopupHtml(shipment, dest));
                        allFleetMarkers.addLayer(m);
                    }

                    // Plot Active Vessel or Latest Point
                    const latestPoint = points[points.length - 1];
                    if (latestPoint && latestPoint.type !== 'DESTINATION') {
                        const isException = latestPoint.is_exception;
                        const icon = isException 
                            ? createMarkerIcon('EXCEPTION', 'fa-triangle-exclamation', 'bg-rose-600')
                            : createMarkerIcon('SHIP', 'fa-ship', 'bg-amber-500');

                        const m = L.marker([latestPoint.latitude, latestPoint.longitude], { icon: icon });
                        m.bindPopup(buildPopupHtml(shipment, latestPoint));
                        allFleetMarkers.addLayer(m);
                    }

                    // Lightweight guide polyline for all routes
                    if (shipment.polyline && shipment.polyline.length > 1) {
                        L.polyline(shipment.polyline, {
                            color: '#38bdf8',
                            weight: 2,
                            opacity: 0.5,
                            dashArray: '5, 5'
                        }).addTo(allFleetMarkers);
                    }
                });
            })
            .catch(err => {
                showStatusBadge('Gagal memuat armada: ' + err.message, 4000);
            });
    }

    function loadShipmentRoute(shipmentId) {
        if (!shipmentId) {
            loadAllFleetMarkers();
            return;
        }

        showStatusBadge('Memuat data rute pengiriman...');
        allFleetMarkers.clearLayers();
        activeRouteLayer.clearLayers();

        fetch('/shipments/' + shipmentId + '/route-data')
            .then(res => {
                if (res.status === 403) {
                    throw new Error('Akses ditolak: Anda hanya diizinkan melihat pengiriman milik Anda sendiri.');
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(json => {
                hideStatusBadge();
                if (json.status !== 'success' || !json.points) {
                    showStatusBadge('Tidak ada koordinat rute tersedia untuk pengiriman ini.', 4000);
                    return;
                }

                const shipment = json.shipment;
                const points = json.points;
                const isTransPacific = Boolean(json.is_trans_pacific);
                const toMapLng = (lng) => (isTransPacific && lng < 0) ? lng + 360 : lng;
                globalMap.options.worldCopyJump = !isTransPacific;

                const rawPolylineCoords = json.polyline || [];
                const polylineCoords = (isTransPacific && rawPolylineCoords.length > 0)
                    ? (Array.isArray(rawPolylineCoords[0]?.[0]) ? rawPolylineCoords.flat() : rawPolylineCoords)
                        .map(pt => [pt[0], toMapLng(pt[1])])
                    : rawPolylineCoords;
                const latLngs = [];

                points.forEach((p, idx) => {
                    if (typeof p.latitude !== 'number' || typeof p.longitude !== 'number' ||
                        isNaN(p.latitude) || isNaN(p.longitude)) {
                        return; // Skip invalid coordinates
                    }

                    const mappedLng = toMapLng(p.longitude);
                    latLngs.push([p.latitude, mappedLng]);

                    let icon;
                    if (p.type === 'ORIGIN') {
                        icon = createMarkerIcon('ORIGIN', 'fa-anchor', 'bg-emerald-600');
                    } else if (p.type === 'DESTINATION') {
                        icon = createMarkerIcon('DESTINATION', 'fa-flag-checkered', 'bg-indigo-600');
                    } else if (p.is_exception) {
                        icon = createMarkerIcon('EXCEPTION', 'fa-triangle-exclamation', 'bg-rose-600');
                    } else {
                        // Normal waypoint
                        icon = L.divIcon({
                            className: 'custom-wp-dot',
                            html: `
                                <div class="w-4 h-4 rounded-full bg-sky-500 border-2 border-white shadow hover:scale-125 transition-transform" title="${p.name}"></div>
                            `,
                            iconSize: [16, 16],
                            iconAnchor: [8, 8]
                        });
                    }

                    const marker = L.marker([p.latitude, mappedLng], { icon: icon });
                    marker.bindPopup(buildPopupHtml(shipment, p));
                    activeRouteLayer.addLayer(marker);
                });

                // Draw high-visibility route polyline
                if (polylineCoords.length > 1) {
                    // Glow backdrop
                    L.polyline(polylineCoords, {
                        color: '#38bdf8',
                        weight: 5,
                        opacity: 0.35,
                        lineCap: 'round'
                    }).addTo(activeRouteLayer);

                    // Core line
                    const line = L.polyline(polylineCoords, {
                        color: '#0284c7',
                        weight: 3,
                        opacity: 0.95,
                        dashArray: '6, 6',
                        lineCap: 'round'
                    }).addTo(activeRouteLayer);

                    // Automatic fitBounds to display the complete shipment route
                    globalMap.fitBounds(line.getBounds(), {
                        padding: [50, 50],
                        maxZoom: 8
                    });
                } else if (latLngs.length > 0) {
                    globalMap.setView(latLngs[0], 6);
                }
            })
            .catch(err => {
                showStatusBadge(err.message, 5000);
            });
    }

    function buildPopupHtml(shipment, point) {
        const isEx = point.is_exception;
        const statusColor = isEx ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700';

        return `
            <div class="p-3 text-slate-800 text-xs min-w-[210px] max-w-[260px]">
                <div class="flex items-center justify-between gap-1 mb-1">
                    <span class="font-bold font-mono text-[11px] text-blue-600">
                        ${shipment.shipment_number}
                    </span>
                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase ${statusColor}">
                        ${point.status || shipment.current_status}
                    </span>
                </div>
                <div class="font-bold text-slate-900 text-xs mt-1">
                    ${point.location_name || point.name}
                </div>
                <div class="text-[11px] text-slate-600 mt-1 leading-snug">
                    ${point.description || 'Tidak ada catatan tambahan.'}
                </div>
                <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] text-slate-400">
                    <span><i class="fa-regular fa-clock mr-1"></i>${formatDateTime(point.occurred_at)}</span>
                    <a href="/shipments/${shipment.id}" class="text-blue-600 font-bold hover:underline">Detail &rarr;</a>
                </div>
            </div>
        `;
    }

    function onShipmentSelect(shipmentId) {
        if (!shipmentId) {
            resetGlobalView();
        } else {
            loadShipmentRoute(shipmentId);
        }
    }

    function resetGlobalView() {
        document.getElementById('shipmentSelector').value = '';
        globalMap.options.worldCopyJump = true;
        globalMap.setView([20, 15], 2);
        loadAllFleetMarkers();
    }

    document.addEventListener('DOMContentLoaded', initGlobalMap);
</script>
@endpush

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
    <div class="relative w-full rounded-2xl border border-slate-200 overflow-hidden shadow-sm bg-slate-900">
        <div id="globalMap" class="w-full h-[620px] sm:h-[680px] z-10"></div>

        <!-- Non-intrusive Loading / Feedback Badge -->
        <div id="mapStatusBadge" class="hidden absolute top-4 left-14 z-20 bg-slate-900/85 backdrop-blur-md border border-slate-700 text-white text-xs px-3 py-1.5 rounded-xl shadow-lg flex items-center gap-2 pointer-events-none">
            <i class="fa-solid fa-compass fa-spin text-sky-400"></i>
            <span id="mapStatusText">Memuat koordinat rute...</span>
        </div>
    </div>

    <!-- Clean Touchpad & Navigation Guidance Bar -->
    <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-slate-500">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">
                <i class="fa-solid fa-arrows-left-right text-sky-500"></i> Touchpad: Geser 2 jari ke kiri/kanan untuk geser peta
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">
                <i class="fa-solid fa-magnifying-glass-plus text-emerald-600"></i> Touchpad: Geser 2 jari ke atas/bawah atau cubit untuk perbesar/perkecil
            </span>
        </div>
        <div class="text-[11px] text-slate-400">
            <i class="fa-solid fa-hand-pointer mr-1"></i> Klik &amp; drag mouse juga aktif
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

        // Enable laptop touchpad 2-finger panning (left/right) and zoom (up/down & pinch)
        attachTouchpadNavigation(globalMap, 'globalMap');

        // Initial Load
        const initialShipmentId = document.getElementById('shipmentSelector').value;
        if (initialShipmentId) {
            loadShipmentRoute(initialShipmentId);
        } else {
            loadAllFleetMarkers();
        }
    }

    /**
     * Touchpad Navigation Handler:
     * - Geser ke kiri & kanan: 2-finger horizontal swipe pans the map smoothly
     * - Perbesar & perkecil: 2-finger vertical scroll or pinch zooms in/out towards cursor
     * - Cancels browser back/forward swipe gesture
     */
    function attachTouchpadNavigation(map, containerId) {
        const container = document.getElementById(containerId);
        if (!container || !map) return;

        // Disable default scrollWheelZoom so we can provide our smooth dual-action touchpad handler
        map.scrollWheelZoom.disable();

        let panX = 0;
        let panRafId = null;
        let zoomAccumulator = 0;
        let zoomTimeout = null;

        container.addEventListener('wheel', function (e) {
            e.preventDefault();

            // A. Pinch-to-zoom on touchpad (e.ctrlKey === true)
            if (e.ctrlKey) {
                const zoomFactor = -e.deltaY * 0.01;
                const newZoom = Math.min(Math.max(map.getZoom() + zoomFactor, map.getMinZoom()), map.getMaxZoom());
                map.setZoom(newZoom);
                return;
            }

            let dx = e.deltaX;
            let dy = e.deltaY;

            if (e.deltaMode === 1) { // Line mode (Firefox)
                dx *= 30;
                dy *= 30;
            } else if (e.deltaMode === 2) { // Page mode
                dx *= 300;
                dy *= 300;
            }

            const absX = Math.abs(dx);
            const absY = Math.abs(dy);

            // B. Horizontal Touchpad Swipe -> Geser Peta ke Kiri / Kanan
            if (absX > absY * 0.7 && absX > 2) {
                panX += dx;
                if (!panRafId) {
                    panRafId = requestAnimationFrame(function () {
                        map.panBy([panX, 0], { animate: false });
                        panX = 0;
                        panRafId = null;
                    });
                }
            }
            // C. Vertical Touchpad Scroll -> Perbesar & Perkecil Peta (Zoom In / Out)
            else if (absY > 2) {
                zoomAccumulator += dy;

                if (Math.abs(zoomAccumulator) >= 28) {
                    const mousePoint = map.mouseEventToContainerPoint(e);
                    const latlng = map.containerPointToLatLng(mousePoint);

                    if (zoomAccumulator < 0) {
                        // Scroll up -> Perbesar (Zoom In towards cursor)
                        map.setZoomAround(latlng, Math.min(map.getZoom() + 0.5, map.getMaxZoom()));
                    } else {
                        // Scroll down -> Perkecil (Zoom Out from cursor)
                        map.setZoomAround(latlng, Math.max(map.getZoom() - 0.5, map.getMinZoom()));
                    }
                    zoomAccumulator = 0;
                }

                clearTimeout(zoomTimeout);
                zoomTimeout = setTimeout(function () {
                    zoomAccumulator = 0;
                }, 200);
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
                const polylineCoords = json.polyline || [];
                const latLngs = [];

                points.forEach((p, idx) => {
                    if (typeof p.latitude !== 'number' || typeof p.longitude !== 'number' ||
                        isNaN(p.latitude) || isNaN(p.longitude)) {
                        return; // Skip invalid coordinates
                    }

                    latLngs.push([p.latitude, p.longitude]);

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

                    const marker = L.marker([p.latitude, p.longitude], { icon: icon });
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
        globalMap.setView([20, 15], 2);
        loadAllFleetMarkers();
    }

    document.addEventListener('DOMContentLoaded', initGlobalMap);
</script>
@endpush

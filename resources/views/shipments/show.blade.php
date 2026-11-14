@extends('layouts.app')

@section('title', 'Shipment ' . $shipment->shipment_number)

@section('content')
<div class="space-y-6">

    <!-- Top Shipment Header Banner -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="font-mono text-xl sm:text-2xl font-black text-slate-900">{{ $shipment->shipment_number }}</span>
                    @php
                        $statusColors = [
                            'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
                            'BOOKED' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                            'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
                            'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        ];
                    @endphp
                    <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $statusColors[$shipment->current_status] ?? 'bg-slate-100 text-slate-700' }}">
                        {{ $shipment->current_status }}
                    </span>

                    @if($shipment->group_scenario)
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        <i class="fa-solid fa-layer-group mr-1"></i> {{ str_replace('_', ' ', $shipment->group_scenario) }}
                    </span>
                    @endif

                    @if($shipment->is_delayed)
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 flex items-center">
                        <i class="fa-solid fa-circle-exclamation mr-1 text-xs"></i> Delayed (+{{ $shipment->delay_hours }}h &bull; {{ $shipment->delay_severity }})
                    </span>
                    @else
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center">
                        <i class="fa-solid fa-check mr-1 text-xs"></i> On Schedule
                    </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                    <span><strong class="text-slate-700">Carrier:</strong> {{ $shipment->carrier->name }} ({{ $shipment->carrier->code }})</span>
                    <span>&bull;</span>
                    <span><strong class="text-slate-700">Customer:</strong> {{ $shipment->customer->name }}</span>
                    <span>&bull;</span>
                    <span><strong class="text-slate-700">Cargo:</strong> {{ str_replace('_', ' ', $shipment->cargo_type) }} ({{ number_format($shipment->weight, 0) }} kg / {{ $shipment->volume }} cbm)</span>
                </div>
            </div>

            <!-- Action Controls (Advance Lifecycle, Add Tracking, Report Exception) -->
            <div class="flex flex-wrap items-center gap-2">
                @if(!auth()->user()->isCustomer())
                    <!-- Status Advancement Button -->
                    @if($shipment->current_status !== \App\Models\Shipment::STATUS_DELIVERED)
                    @php
                        $nextStatus = \App\Models\Shipment::ALLOWED_TRANSITIONS[$shipment->current_status][0] ?? null;
                    @endphp
                    @if($nextStatus)
                    <button type="button" onclick="openTransitionModal('{{ $nextStatus }}')" class="px-3.5 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl text-xs font-semibold shadow-sm transition flex items-center">
                        <i class="fa-solid fa-forward-step mr-1.5"></i> Advance to {{ $nextStatus }}
                    </button>
                    @endif

                    <button type="button" onclick="document.getElementById('checkpointModal').classList.remove('hidden')" class="px-3 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                        <i class="fa-solid fa-map-pin mr-1.5"></i> Add Checkpoint
                    </button>
                    @else
                    <span class="px-3 py-1.5 bg-emerald-100 text-emerald-800 rounded-xl text-xs font-bold flex items-center">
                        <i class="fa-solid fa-lock mr-1.5"></i> Terminal Status (Delivered)
                    </span>
                    @endif
                @endif

                <!-- Report Incident Button (Available to all authenticated roles) -->
                <button type="button" onclick="document.getElementById('exceptionModal').classList.remove('hidden')" class="px-3 py-2 bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 rounded-xl text-xs font-semibold shadow-sm transition">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5 text-amber-600"></i> Report Incident
                </button>
            </div>
        </div>

        <!-- Strict Lifecycle Progress Bar (Slide 6) -->
        <div class="mt-6 pt-5 border-t border-slate-100">
            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                Shipment Lifecycle Stages (Strict Backend Transition Validation)
            </div>
            @php
                $stages = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
                $currentIndex = array_search($shipment->current_status, $stages);
            @endphp
            <div class="grid grid-cols-5 gap-2">
                @foreach($stages as $idx => $st)
                @php
                    $isPast = $idx < $currentIndex;
                    $isCurrent = $idx === $currentIndex;
                @endphp
                <div class="flex flex-col items-center text-center">
                    <div class="w-full h-1.5 rounded-full mb-2 {{ $isPast ? 'bg-emerald-500' : ($isCurrent ? 'bg-blue-600 animate-pulse' : 'bg-slate-200') }}"></div>
                    <span class="text-[10px] font-bold tracking-tight {{ $isCurrent ? 'text-blue-600' : ($isPast ? 'text-emerald-700' : 'text-slate-400') }}">
                        {{ $st }}
                    </span>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Map & Weather Grid (Slide 9) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Interactive Leaflet Map (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-5 flex flex-col">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3 px-1">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-map-location-dot text-blue-600"></i> Interactive Maritime Corridor GIS Map
                        @if($shipment->destination->code === 'GBLIV')
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                            <i class="fa-solid fa-anchor mr-1"></i> Liverpool Maritime UK
                        </span>
                        @endif
                    </h3>
                    <p class="text-xs text-slate-500">Pemantauan Alur Pelayaran, Titik Koordinat GPS &amp; Eksplorasi Wilayah Maritim</p>
                </div>

                <!-- Basemap Controls & Quick Actions -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <div class="bg-slate-100 p-1 rounded-xl flex items-center gap-1 border border-slate-200 text-xs">
                        <button type="button" onclick="setTileMode('dark')" id="btnTileDark"
                            class="px-2.5 py-1 rounded-lg font-medium transition text-white bg-slate-800 shadow-sm">
                            <i class="fa-solid fa-moon mr-1"></i> Dark Ops
                        </button>
                        <button type="button" onclick="setTileMode('satellite')" id="btnTileSat"
                            class="px-2.5 py-1 rounded-lg font-medium transition text-slate-600 hover:text-slate-900">
                            <i class="fa-solid fa-satellite mr-1"></i> Satelit
                        </button>
                        <button type="button" onclick="setTileMode('street')" id="btnTileStreet"
                            class="px-2.5 py-1 rounded-lg font-medium transition text-slate-600 hover:text-slate-900">
                            <i class="fa-solid fa-map mr-1"></i> Street
                        </button>
                    </div>

                    <button type="button" onclick="openRegionDrawer({{ $shipment->destination_id }})" 
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-building-wheat text-emerald-600"></i> Info Wilayah {{ $shipment->destination->city }}
                    </button>
                </div>
            </div>

            <!-- Professional ECDIS Maritime GPS Telemetry Bar (Cockpit HUD) -->
            <div class="bg-slate-950 text-slate-200 border-x border-t border-slate-800 rounded-t-2xl px-3 py-2.5 sm:px-4 sm:py-3 flex flex-wrap items-center justify-between gap-2 text-xs font-mono select-none shadow-md">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-950/90 border border-emerald-500/50 text-emerald-400 text-[11px] font-bold shadow-inner">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                        <i class="fa-solid fa-satellite"></i> DGPS LOCK [WGS-84]
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-300 bg-slate-900/80 px-2.5 py-1 rounded-lg border border-slate-800">
                        <span class="text-slate-500 text-[10px] uppercase font-bold tracking-wider">GPS POS:</span>
                        <span id="gpsLiveCoords" class="font-bold text-amber-300">
                            {{ sprintf("%02d°%02d'N", abs($shipment->destination->latitude), (abs($shipment->destination->latitude) - floor(abs($shipment->destination->latitude))) * 60) }}
                        </span>
                    </div>
                    <div class="hidden md:flex items-center gap-1.5 text-slate-300 bg-slate-900/80 px-2 py-1 rounded-lg border border-slate-800">
                        <span class="text-slate-500 text-[10px] uppercase font-bold">SOG:</span>
                        <span class="font-bold text-sky-300">18.5 Knots</span>
                    </div>
                    <div class="hidden md:flex items-center gap-1.5 text-slate-300 bg-slate-900/80 px-2 py-1 rounded-lg border border-slate-800">
                        <span class="text-slate-500 text-[10px] uppercase font-bold">COG:</span>
                        <span class="font-bold text-sky-300">318° NW</span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleGpsPoiLayer()" id="btnToggleGpsPoi" title="Tampilkan / Sembunyikan Fasilitas Wilayah (Dermaga, Silo, Karantina)"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-sans font-semibold bg-indigo-950 text-indigo-200 border border-indigo-500/50 hover:bg-indigo-900 transition flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-crosshairs text-indigo-400"></i>
                        <span>Fasilitas GPS: <b id="poiStatusText" class="text-emerald-400">ON</b></span>
                    </button>
                    <div class="text-[11px] text-slate-400 hidden lg:flex items-center gap-1">
                        <i class="fa-solid fa-radar text-sky-400"></i> ECDIS Active
                    </div>
                </div>
            </div>

            <!-- Map Container with Clean Floating Controls -->
            <div class="relative w-full rounded-b-2xl border-x border-b border-slate-800 overflow-hidden shadow-inner group">
                <div id="shipmentMap" class="w-full h-[480px] sm:h-[520px] z-10 map-dark-mode"></div>

                <!-- Touchpad-Friendly Zoom & Navigation Floating Bar -->
                <div class="absolute top-3 right-3 z-20 bg-slate-900/90 backdrop-blur-md border border-slate-700/80 rounded-2xl p-1.5 flex items-center gap-1 text-white shadow-xl pointer-events-auto">
                    <button type="button" onclick="zoomInShipmentMap()" title="Perbesar (Zoom In)" 
                        class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition text-sm flex items-center justify-center">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                    <button type="button" onclick="zoomOutShipmentMap()" title="Perkecil (Zoom Out)" 
                        class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition text-sm flex items-center justify-center">
                        <i class="fa-solid fa-minus"></i>
                    </button>
                    <div class="w-px h-5 bg-slate-700 mx-0.5"></div>
                    <button type="button" onclick="focusOnOrigin()" title="Pusatkan ke Pelabuhan Asal" 
                        class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-400 hover:text-emerald-300 text-xs font-semibold transition flex items-center gap-1">
                        <i class="fa-solid fa-anchor text-[11px]"></i> <span class="hidden sm:inline">Asal</span>
                    </button>
                    <button type="button" onclick="focusOnDestination()" title="Pusatkan ke Pelabuhan Tujuan" 
                        class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-indigo-400 hover:text-indigo-300 text-xs font-semibold transition flex items-center gap-1">
                        <i class="fa-solid fa-flag-checkered text-[11px]"></i> <span class="hidden sm:inline">Tujuan</span>
                    </button>
                    <button type="button" onclick="focusOnShip()" title="Pusatkan ke Kapal" 
                        class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 hover:text-amber-300 text-xs font-semibold transition flex items-center gap-1">
                        <i class="fa-solid fa-crosshairs text-[11px]"></i> <span class="hidden sm:inline">Kapal</span>
                    </button>
                    <button type="button" onclick="fitVoyageRoute()" title="Lihat Seluruh Rute" 
                        class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 hover:text-white transition flex items-center gap-1">
                        <i class="fa-solid fa-route text-[11px]"></i> <span class="hidden sm:inline">Rute</span>
                    </button>
                    <div class="w-px h-5 bg-slate-700 mx-0.5"></div>
                    <button type="button" onclick="toggleShipmentTouchpadZoom()" id="shipBtnScrollZoom" title="Kunci / Buka Zoom Scroll Touchpad" 
                        class="px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-lock text-slate-400"></i> <span class="hidden sm:inline">Scroll: Halaman</span>
                    </button>
                    <button type="button" onclick="toggleMapFullscreen()" title="Fullscreen" 
                        class="p-2 rounded-xl bg-slate-800 hover:text-white transition text-xs">
                        <i class="fa-solid fa-expand"></i>
                    </button>
                </div>
            </div>

            <!-- Legend & Inspection Guide -->
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 px-1">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-emerald-500 border border-white shadow-sm"></span> Asal ({{ $shipment->origin->code }})
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-indigo-600 border border-white shadow-sm"></span> Tujuan ({{ $shipment->destination->code }})
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-amber-400 border border-white shadow-sm animate-pulse"></span> Posisi Kapal
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-indigo-500 border border-white shadow-sm"></span> Fasilitas GPS Wilayah (Dermaga, Silo, Karantina)
                    </span>
                </div>
                <div class="text-[11px] text-slate-400">
                    <i class="fa-solid fa-crosshairs mr-1"></i> Arahkan kursor untuk koordinat GPS &bull; Klik fasilitas untuk spek &amp; cuaca live
                </div>
            </div>
        </div>

        <!-- Real-Time Weather Widget & Schedule Info (1 Col) -->
        <div class="space-y-4">
            <!-- Weather Card (Slide 9 External API Integration) -->
            <div class="bg-gradient-to-br from-sky-900 to-indigo-950 text-white rounded-2xl border border-sky-700/50 shadow-sm p-5 relative overflow-hidden">
                <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-sky-400/10 rounded-full blur-xl"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-sky-300">
                            <i class="fa-solid fa-cloud-sun mr-1"></i> Maritime Weather
                        </span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-sky-800/80 text-sky-200">
                            {{ $weather['source'] ?? 'Open-Meteo' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between my-2">
                        <div>
                            <div class="text-3xl font-black text-white">
                                {{ $weather['temperature'] ?? 28 }}&deg;C
                            </div>
                            <div class="text-xs text-sky-200 font-medium mt-0.5">
                                {{ $weather['condition'] ?? 'Clear skies' }}
                            </div>
                        </div>
                        <div class="text-4xl text-sky-300">
                            <i class="fa-solid fa-cloud-sun"></i>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-sky-800/60 text-xs">
                        <div>
                            <span class="text-sky-300/80 text-[10px] uppercase font-semibold">Wind Speed</span>
                            <div class="font-bold text-white">{{ $weather['wind_speed'] ?? 14 }} {{ $weather['wind_unit'] ?? 'km/h' }}</div>
                        </div>
                        <div>
                            <span class="text-sky-300/80 text-[10px] uppercase font-semibold">Humidity</span>
                            <div class="font-bold text-white">{{ $weather['humidity'] ?? 75 }}%</div>
                        </div>
                    </div>

                    <div class="mt-3 text-[10px] text-sky-300/60">
                        Location: {{ $timeline['current_location']['name'] }}
                    </div>
                </div>
            </div>

            <!-- Voyage Schedule Details -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
                <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-3">Schedule &amp; Delay Analysis</h4>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">Expected Departure</span>
                        <span class="font-semibold text-slate-800">{{ $shipment->expected_departure->format('M d, Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">Expected Arrival</span>
                        <span class="font-semibold text-slate-800">{{ $shipment->expected_arrival->format('M d, Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">Estimated Arrival (ETA)</span>
                        <span class="font-semibold {{ $shipment->is_delayed ? 'text-rose-600' : 'text-emerald-600' }}">
                            {{ $shipment->estimated_arrival?->format('M d, Y H:i') ?? '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between pb-2 border-b border-slate-100">
                        <span class="text-slate-500">Delay Duration</span>
                        <span class="font-bold {{ $shipment->delay_hours > 0 ? 'text-rose-600' : 'text-slate-800' }}">
                            {{ $shipment->delay_hours }} Hours
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Delay Reason</span>
                        <span class="text-slate-700 text-right max-w-[160px] truncate" title="{{ $shipment->delay_reason }}">
                            {{ $shipment->delay_reason ?? 'None (On Schedule)' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline & Exceptions Row (Slide 7 & 8) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Chronological Tracking Timeline (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-timeline text-blue-600"></i> Voyage Tracking Timeline
                    </h3>
                    <p class="text-xs text-slate-500">Chronological history separating normal milestones &amp; incidents</p>
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ $timeline['all']->count() }} Events Recorded</span>
            </div>

            <!-- Timeline List -->
            <div class="relative timeline-line pl-6 sm:pl-8 space-y-6 pt-2">
                @forelse($timeline['all'] as $event)
                <div class="relative group">
                    <!-- Icon Bubble -->
                    <div class="absolute -left-[1.85rem] sm:-left-[2.35rem] top-0 w-8 h-8 rounded-full border-2 flex items-center justify-center text-xs shadow-sm bg-white 
                        {{ $event->is_exception ? 'border-amber-500 text-amber-600' : 'border-blue-600 text-blue-600' }}">
                        @if($event->is_exception)
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        @elseif($event->status === 'DELIVERED')
                            <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        @elseif($event->status === 'IN_TRANSIT')
                            <i class="fa-solid fa-ship"></i>
                        @else
                            <i class="fa-solid fa-check"></i>
                        @endif
                    </div>

                    <!-- Event Content Card -->
                    <div class="bg-slate-50/80 rounded-xl p-3.5 border border-slate-200/70">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs text-slate-900">{{ $event->event_type }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $event->is_exception ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $event->status }}
                                </span>
                            </div>
                            <span class="text-[11px] text-slate-400 font-mono">
                                {{ $event->occurred_at->format('M d, Y H:i') }} ({{ $event->occurred_at->diffForHumans() }})
                            </span>
                        </div>

                        <p class="text-xs text-slate-700 mt-1">
                            {{ $event->description }}
                        </p>

                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-400">
                            @if($event->location_name)
                            <span><i class="fa-solid fa-location-dot mr-1"></i> {{ $event->location_name }}</span>
                            @endif
                            @if($event->latitude && $event->longitude)
                            <span class="font-mono text-[10px]">[{{ number_format($event->latitude, 3) }}, {{ number_format($event->longitude, 3) }}]</span>
                            @endif
                            @if($event->user)
                            <span><i class="fa-solid fa-user-pen mr-1"></i> {{ $event->user->name }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                @empty
                <div class="py-6 text-center text-slate-400 text-xs">
                    No tracking events registered yet.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Exceptions & Cargo Items (1 Col) -->
        <div class="space-y-6">
            <!-- Exceptions / Incidents Box -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Exceptions ({{ $shipment->exceptions->count() }})
                    </h4>
                </div>

                <div class="space-y-3">
                    @forelse($shipment->exceptions as $exc)
                    <div class="p-3 rounded-xl border {{ $exc->isOpen() ? 'border-amber-200 bg-amber-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="text-slate-800">{{ str_replace('_', ' ', $exc->exception_type) }}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $exc->isOpen() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $exc->status }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-1">
                            {{ $exc->description }}
                        </p>
                        @if($exc->resolution_notes)
                        <div class="mt-2 text-[10px] text-emerald-700 bg-emerald-50 p-2 rounded border border-emerald-200">
                            <strong>Resolution:</strong> {{ $exc->resolution_notes }}
                        </div>
                        @endif

                        @if(!auth()->user()->isCustomer() && $exc->isOpen())
                        <div class="mt-2 pt-2 border-t border-amber-200/60 flex justify-end">
                            <button type="button" onclick="openResolveModal('{{ $exc->id }}', '{{ $exc->exception_type }}')" class="px-2 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded text-[10px] font-semibold transition">
                                Update / Resolve &rarr;
                            </button>
                        </div>
                        @endif
                    </div>
                    @empty
                    <div class="py-4 text-center text-slate-400 text-xs">
                        No active exceptions recorded.
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Cargo Items Box -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
                <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <i class="fa-solid fa-boxes-packing text-blue-600"></i> Manifest Items ({{ $shipment->items->count() }})
                </h4>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($shipment->items as $item)
                    <div class="py-2.5 first:pt-0 last:pb-0">
                        <div class="font-semibold text-slate-800">{{ $item->description }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5 flex justify-between">
                            <span>Qty: {{ $item->quantity }} &bull; {{ $item->weight }} kg &bull; {{ $item->volume }} cbm</span>
                            @if($item->hs_code)
                            <span class="font-mono text-[10px] text-slate-400">HS: {{ $item->hs_code }}</span>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="py-4 text-center text-slate-400 text-xs">
                        Standard packaged freight manifest.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODALS ================= -->

<!-- 1. Lifecycle Status Transition Modal -->
<div id="transitionModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-base">Advance Shipment Status</h3>
            <button onclick="document.getElementById('transitionModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form action="{{ route('shipments.transition', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Target Status</label>
                <input type="text" id="targetStatusInput" name="status" readonly class="w-full bg-slate-100 border border-slate-300 rounded-xl px-3 py-2 text-sm font-bold text-blue-700">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Event Note / Description</label>
                <textarea name="description" rows="3" required placeholder="Milestone details (e.g. Vessel departed berth, customs cleared...)" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800 focus:outline-none focus:border-blue-500"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Port / Checkpoint Location</label>
                <select name="location_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                    <option value="">Keep current location</option>
                    @foreach($locations as $l)
                    <option value="{{ $l->id }}">{{ $l->name }} ({{ $l->city }}, {{ $l->country }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('transitionModal').classList.add('hidden')" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">Confirm Transition</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. Add Checkpoint Modal -->
<div id="checkpointModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-base">Add Tracking Checkpoint</h3>
            <button onclick="document.getElementById('checkpointModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form action="{{ route('tracking.store', $shipment->id) }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Event Type</label>
                <select name="event_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    <option value="CHECKPOINT">CHECKPOINT</option>
                    <option value="CUSTOMS_CHECK">CUSTOMS CHECK</option>
                    <option value="WEATHER_ALERT">WEATHER ALERT</option>
                    <option value="STATUS_UPDATE">STATUS UPDATE</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Location Name</label>
                <input type="text" name="location_name" placeholder="e.g. Strait of Malacca Waypoint" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Latitude</label>
                    <input type="number" step="0.000001" name="latitude" placeholder="3.123456" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Longitude</label>
                    <input type="number" step="0.000001" name="longitude" placeholder="101.123456" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Description</label>
                <textarea name="description" rows="2" required placeholder="Waypoint status or observation note..." class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800"></textarea>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('checkpointModal').classList.add('hidden')" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold">Save Checkpoint</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Report Exception Modal -->
<div id="exceptionModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-base text-amber-600 flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i> Report Shipment Incident
            </h3>
            <button onclick="document.getElementById('exceptionModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form action="{{ route('exceptions.store', $shipment->id) }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Exception Type (Slide 8)</label>
                <select name="exception_type" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    <option value="CUSTOMS_HOLD">CUSTOMS HOLD (Group A Main)</option>
                    <option value="WEATHER_DELAY">WEATHER DELAY (Group B Main)</option>
                    <option value="DOCUMENTATION_ISSUE">DOCUMENTATION ISSUE (Group C Main)</option>
                    <option value="PORT_CONGESTION">PORT CONGESTION</option>
                    <option value="DAMAGED">DAMAGED CARGO</option>
                    <option value="MISROUTED">MISROUTED</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Severity Level</label>
                <select name="severity" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    <option value="LOW">LOW (0-6 hours potential delay)</option>
                    <option value="MEDIUM" selected>MEDIUM (>6-24 hours potential delay)</option>
                    <option value="HIGH">HIGH (>24 hours potential delay)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Delay Impact (Hours)</label>
                <input type="number" step="0.5" min="0" name="delay_impact_hours" placeholder="e.g. 12" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Incident Description</label>
                <textarea name="description" rows="3" required placeholder="Describe what occurred, authorities involved, cargo inspection..." class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800"></textarea>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('exceptionModal').classList.add('hidden')" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-semibold shadow-sm">Report Incident</button>
            </div>
        </form>
    </div>
</div>

<!-- 4. Resolve Exception Modal -->
<div id="resolveModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-base" id="resolveModalTitle">Update Incident Status</h3>
            <button onclick="document.getElementById('resolveModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form id="resolveForm" method="POST" class="space-y-3">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">New Status</label>
                <select name="status" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    <option value="INVESTIGATING">INVESTIGATING</option>
                    <option value="RESOLVED" selected>RESOLVED</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Resolution Notes</label>
                <textarea name="resolution_notes" rows="3" required placeholder="Explain how the incident was solved, release stamps obtained..." class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800"></textarea>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('resolveModal').classList.add('hidden')" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-sm">Save Resolution</button>
            </div>
        </form>
    </div>
</div>

<!-- 5. Regional Port & Maritime Intelligence Modal ("Melihat apa saja yang ada di wilayah itu") -->
<div id="regionModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-md flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all max-h-[90vh] flex flex-col">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-5 sm:p-6 relative overflow-hidden flex-shrink-0">
            <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-blue-500/20 rounded-full blur-2xl"></div>
            <div class="flex items-start justify-between relative z-10">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-500/20 border border-indigo-400/40 text-amber-300 flex items-center justify-center text-xl shadow-inner">
                        <i class="fa-solid fa-anchor"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span id="regionCodeBadge" class="px-2 py-0.5 rounded font-mono font-bold text-xs bg-indigo-500/30 text-indigo-200 border border-indigo-400/30">
                                LOC
                            </span>
                            <span id="regionCountryBadge" class="text-xs text-slate-300">
                                Country
                            </span>
                        </div>
                        <h3 id="regionTitle" class="text-lg sm:text-xl font-black text-white mt-0.5">
                            Port &amp; Regional Hub
                        </h3>
                    </div>
                </div>
                <button type="button" onclick="closeRegionDrawer()" class="text-slate-400 hover:text-white text-2xl leading-none p-1">
                    &times;
                </button>
            </div>
        </div>

        <!-- Modal Body (Scrollable) -->
        <div class="p-6 overflow-y-auto space-y-5 text-slate-800">
            <!-- Loading Indicator -->
            <div id="regionLoading" class="py-12 text-center text-slate-400 space-y-3">
                <i class="fa-solid fa-compass fa-spin text-3xl text-blue-600"></i>
                <p class="text-xs font-semibold">Mengambil Data Maritim, Fasilitas &amp; Cuaca Wilayah...</p>
            </div>

            <div id="regionContent" class="hidden space-y-5">
                <!-- Description -->
                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80 text-xs text-slate-700 leading-relaxed" id="regionDesc">
                </div>

                <!-- Live Regional Weather & Maritime Conditions -->
                <div class="bg-gradient-to-br from-sky-900 to-indigo-950 text-white rounded-2xl p-4 border border-sky-700/50 relative overflow-hidden shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-sky-300 flex items-center gap-1.5">
                            <i class="fa-solid fa-satellite-dish"></i> Live Weather &amp; Sea Conditions (Open-Meteo)
                        </span>
                        <span id="weatherSourceBadge" class="text-[10px] font-mono text-sky-200 bg-sky-800/80 px-2 py-0.5 rounded">
                            Live API
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center pt-1">
                        <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                            <span class="text-[10px] text-sky-300 block">Suhu Udara</span>
                            <div class="text-xl font-black text-white" id="weatherTemp">--&deg;C</div>
                        </div>
                        <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                            <span class="text-[10px] text-sky-300 block">Kondisi Cuaca</span>
                            <div class="text-xs font-bold text-sky-100 truncate mt-1" id="weatherCond">Clear</div>
                        </div>
                        <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                            <span class="text-[10px] text-sky-300 block">Kecepatan Angin</span>
                            <div class="text-sm font-bold text-white mt-1" id="weatherWind">-- km/h</div>
                        </div>
                        <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                            <span class="text-[10px] text-sky-300 block">Kelembapan</span>
                            <div class="text-sm font-bold text-white mt-1" id="weatherHum">--%</div>
                        </div>
                    </div>
                </div>

                <!-- Facilities Checklist -->
                <div>
                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-warehouse text-blue-600"></i> Fasilitas Pelabuhan &amp; Infrastruktur Logistik
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs" id="regionFacilitiesList">
                        <!-- Populated by JS -->
                    </div>
                </div>

                <!-- Agricultural Commodities -->
                <div>
                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-wheat-awn text-amber-500"></i> Spesialisasi Komoditas Pangan &amp; Hasil Bumi
                    </h4>
                    <div class="flex flex-wrap gap-1.5" id="regionCommoditiesList">
                        <!-- Populated by JS -->
                    </div>
                </div>

                <!-- Active Shipments in Region -->
                <div>
                    <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-ship text-indigo-600"></i> Pengiriman Aktif di Wilayah Ini
                    </h4>
                    <div class="space-y-2" id="regionShipmentsList">
                        <!-- Populated by JS -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500 flex-shrink-0">
            <span>UN/LOCODE Maritime Geographical Registry</span>
            <button type="button" onclick="closeRegionDrawer()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition">
                Tutup Info Wilayah
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function openTransitionModal(status) {
        document.getElementById('targetStatusInput').value = status;
        document.getElementById('transitionModal').classList.remove('hidden');
    }

    function openResolveModal(id, type) {
        document.getElementById('resolveModalTitle').innerText = 'Resolve ' + type.replace(/_/g, ' ');
        document.getElementById('resolveForm').action = '/exceptions/' + id;
        document.getElementById('resolveModal').classList.remove('hidden');
    }

    // Regional Intelligence Drawer Functions
    function openRegionDrawer(locationId) {
        const modal = document.getElementById('regionModal');
        const loading = document.getElementById('regionLoading');
        const content = document.getElementById('regionContent');

        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        content.classList.add('hidden');

        fetch('/locations/' + locationId + '/details')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    const loc = data.location;
                    const weather = data.weather;
                    const shipments = data.active_shipments;

                    document.getElementById('regionCodeBadge').innerText = loc.code;
                    document.getElementById('regionCountryBadge').innerText = loc.city + ', ' + loc.country;
                    document.getElementById('regionTitle').innerText = loc.name;
                    document.getElementById('regionDesc').innerText = loc.description || 'Fasilitas pelabuhan maritim internasional.';

                    // Weather
                    document.getElementById('weatherTemp').innerHTML = (weather.temperature ?? 20) + '&deg;C';
                    document.getElementById('weatherCond').innerText = weather.condition ?? 'Normal Maritime Weather';
                    document.getElementById('weatherWind').innerText = (weather.wind_speed ?? 15) + ' ' + (weather.wind_unit ?? 'km/h');
                    document.getElementById('weatherHum').innerText = (weather.humidity ?? 70) + '%';
                    document.getElementById('weatherSourceBadge').innerText = weather.source ?? 'Open-Meteo';

                    // Facilities
                    const facList = document.getElementById('regionFacilitiesList');
                    facList.innerHTML = '';
                    (loc.facilities || []).forEach(fac => {
                        const item = document.createElement('div');
                        item.className = 'flex items-center gap-2 p-2 bg-slate-50 border border-slate-200/80 rounded-xl text-slate-700';
                        item.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-600 text-xs flex-shrink-0"></i> <span class="truncate">' + fac + '</span>';
                        facList.appendChild(item);
                    });

                    // Commodities
                    const comList = document.getElementById('regionCommoditiesList');
                    comList.innerHTML = '';
                    (loc.commodities || []).forEach(com => {
                        const tag = document.createElement('span');
                        tag.className = 'px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 text-amber-900 border border-amber-200/80 flex items-center gap-1';
                        tag.innerHTML = '<i class="fa-solid fa-leaf text-amber-600 text-[10px]"></i> ' + com;
                        comList.appendChild(tag);
                    });

                    // Shipments
                    const shipList = document.getElementById('regionShipmentsList');
                    shipList.innerHTML = '';
                    if (shipments && shipments.length > 0) {
                        shipments.forEach(s => {
                            const card = document.createElement('a');
                            card.href = '/shipments/' + s.id;
                            card.className = 'block p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 transition';
                            card.innerHTML = `
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-bold text-blue-600">${s.shipment_number}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">${s.current_status}</span>
                                </div>
                                <div class="text-[11px] text-slate-600 truncate">${(s.cargo_type || '').replace(/_/g, ' ')} &bull; Carrier: ${s.carrier ? s.carrier.name : '-'}</div>
                            `;
                            shipList.appendChild(card);
                        });
                    } else {
                        shipList.innerHTML = '<div class="text-xs text-slate-400 italic">Tidak ada kargo aktif lainnya yang tercatat saat ini.</div>';
                    }

                    loading.classList.add('hidden');
                    content.classList.remove('hidden');
                }
            })
            .catch(err => {
                loading.innerHTML = '<div class="text-rose-500 text-xs">Gagal memuat detail wilayah. Silakan coba kembali.</div>';
            });
    }

    function closeRegionDrawer() {
        document.getElementById('regionModal').classList.add('hidden');
    }

    // Leaflet.js Advanced Interactive GIS & ECDIS GPS Implementation
    let shipmentMap = null;
    let currentTileLayer = null;
    let vesselMarker = null;
    let originMarker = null;
    let destMarker = null;
    let fullVoyageBounds = null;
    let isShipmentTouchpadZoomActive = false;
    let gpsPoiLayerGroup = null;
    let isGpsPoiVisible = true;

    const osmUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    const satUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';

    function formatGpsCoords(lat, lng) {
        const latDir = lat >= 0 ? 'N' : 'S';
        const lngDir = lng >= 0 ? 'E' : 'W';
        const absLat = Math.abs(lat);
        const absLng = Math.abs(lng);
        const latDeg = Math.floor(absLat);
        const latMin = Math.floor((absLat - latDeg) * 60);
        const latSec = Math.floor(((absLat - latDeg) * 60 - latMin) * 60);
        const lngDeg = Math.floor(absLng);
        const lngMin = Math.floor((absLng - lngDeg) * 60);
        const lngSec = Math.floor(((absLng - lngDeg) * 60 - lngMin) * 60);
        return `${String(latDeg).padStart(2, '0')}°${String(latMin).padStart(2, '0')}'${String(latSec).padStart(2, '0')}"${latDir}, ${String(lngDeg).padStart(3, '0')}°${String(lngMin).padStart(2, '0')}'${String(lngSec).padStart(2, '0')}"${lngDir}`;
    }

    function toggleGpsPoiLayer() {
        isGpsPoiVisible = !isGpsPoiVisible;
        const btn = document.getElementById('btnToggleGpsPoi');
        const txt = document.getElementById('poiStatusText');
        if (isGpsPoiVisible) {
            if (gpsPoiLayerGroup && !shipmentMap.hasLayer(gpsPoiLayerGroup)) {
                shipmentMap.addLayer(gpsPoiLayerGroup);
            }
            txt.innerText = 'ON';
            txt.className = 'text-emerald-400';
            btn.className = 'px-2.5 py-1 rounded-lg text-[11px] font-sans font-semibold bg-indigo-950 text-indigo-200 border border-indigo-500/50 hover:bg-indigo-900 transition flex items-center gap-1.5 shadow-sm';
        } else {
            if (gpsPoiLayerGroup && shipmentMap.hasLayer(gpsPoiLayerGroup)) {
                shipmentMap.removeLayer(gpsPoiLayerGroup);
            }
            txt.innerText = 'OFF';
            txt.className = 'text-slate-400';
            btn.className = 'px-2.5 py-1 rounded-lg text-[11px] font-sans font-semibold bg-slate-900 text-slate-400 border border-slate-700 hover:bg-slate-800 transition flex items-center gap-1.5 shadow-sm';
        }
    }

    function setTileMode(mode) {
        const mapContainer = document.getElementById('shipmentMap');
        const btnDark = document.getElementById('btnTileDark');
        const btnSat = document.getElementById('btnTileSat');
        const btnStreet = document.getElementById('btnTileStreet');

        [btnDark, btnSat, btnStreet].forEach(b => {
            b.className = 'px-2.5 py-1 rounded-lg font-medium transition text-slate-600 hover:text-slate-900';
        });

        const tileOptions = {
            maxZoom: 18,
            minZoom: 2.2,
            noWrap: true,
            bounds: [[-85, -180], [85, 180]]
        };

        if (mode === 'dark') {
            btnDark.className = 'px-2.5 py-1 rounded-lg font-medium transition text-white bg-slate-800 shadow-sm';
            mapContainer.className = 'w-full h-[480px] sm:h-[520px] z-10 map-dark-mode';
            if (currentTileLayer) shipmentMap.removeLayer(currentTileLayer);
            currentTileLayer = L.tileLayer(osmUrl, Object.assign(tileOptions, { attribution: '&copy; OpenStreetMap' })).addTo(shipmentMap);
        } else if (mode === 'satellite') {
            btnSat.className = 'px-2.5 py-1 rounded-lg font-medium transition text-white bg-slate-800 shadow-sm';
            mapContainer.className = 'w-full h-[480px] sm:h-[520px] z-10';
            if (currentTileLayer) shipmentMap.removeLayer(currentTileLayer);
            currentTileLayer = L.tileLayer(satUrl, Object.assign(tileOptions, { attribution: 'Tiles &copy; Esri' })).addTo(shipmentMap);
        } else {
            btnStreet.className = 'px-2.5 py-1 rounded-lg font-medium transition text-white bg-slate-800 shadow-sm';
            mapContainer.className = 'w-full h-[480px] sm:h-[520px] z-10';
            if (currentTileLayer) shipmentMap.removeLayer(currentTileLayer);
            currentTileLayer = L.tileLayer(osmUrl, Object.assign(tileOptions, { attribution: '&copy; OpenStreetMap' })).addTo(shipmentMap);
        }
    }

    function toggleShipmentTouchpadZoom() {
        isShipmentTouchpadZoomActive = !isShipmentTouchpadZoomActive;
        const btn = document.getElementById('shipBtnScrollZoom');
        if (isShipmentTouchpadZoomActive) {
            shipmentMap.scrollWheelZoom.enable();
            btn.innerHTML = '<i class="fa-solid fa-unlock text-emerald-400"></i> <span class="hidden sm:inline">Zoom Touchpad: Aktif</span>';
            btn.className = 'px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-emerald-900/80 text-emerald-300 border border-emerald-500/50 shadow transition flex items-center gap-1.5';
        } else {
            shipmentMap.scrollWheelZoom.disable();
            btn.innerHTML = '<i class="fa-solid fa-lock text-slate-400"></i> <span class="hidden sm:inline">Scroll: Halaman</span>';
            btn.className = 'px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition flex items-center gap-1.5';
        }
    }

    function zoomInShipmentMap() {
        if (shipmentMap) shipmentMap.zoomIn();
    }

    function zoomOutShipmentMap() {
        if (shipmentMap) shipmentMap.zoomOut();
    }

    function focusOnShip() {
        if (vesselMarker) {
            shipmentMap.flyTo(vesselMarker.getLatLng(), 8, { duration: 1.5 });
            vesselMarker.openPopup();
        }
    }

    function focusOnOrigin() {
        if (originMarker) {
            shipmentMap.flyTo(originMarker.getLatLng(), 11, { duration: 1.5 });
            originMarker.openPopup();
        }
    }

    function focusOnDestination() {
        if (destMarker) {
            shipmentMap.flyTo(destMarker.getLatLng(), 11, { duration: 1.5 });
            destMarker.openPopup();
        }
    }

    function fitVoyageRoute() {
        if (fullVoyageBounds) {
            shipmentMap.fitBounds(fullVoyageBounds, { padding: [50, 50], maxZoom: 8 });
        }
    }

    function toggleMapFullscreen() {
        const container = document.getElementById('shipmentMap').parentElement;
        if (!document.fullscreenElement) {
            container.requestFullscreen?.() || container.webkitRequestFullscreen?.();
        } else {
            document.exitFullscreen?.() || document.webkitExitFullscreen?.();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const origin = {
            id: {{ $shipment->origin_id }},
            code: "{{ $shipment->origin->code }}",
            name: "{{ $shipment->origin->name }}",
            city: "{{ $shipment->origin->city }}",
            country: "{{ $shipment->origin->country }}",
            lat: {{ $shipment->origin->latitude }},
            lng: {{ $shipment->origin->longitude }}
        };

        const destination = {
            id: {{ $shipment->destination_id }},
            code: "{{ $shipment->destination->code }}",
            name: "{{ $shipment->destination->name }}",
            city: "{{ $shipment->destination->city }}",
            country: "{{ $shipment->destination->country }}",
            lat: {{ $shipment->destination->latitude }},
            lng: {{ $shipment->destination->longitude }}
        };

        shipmentMap = L.map('shipmentMap', {
            zoomControl: false,
            scrollWheelZoom: false, // Touchpad page scrolling remains natural and smooth!
            doubleClickZoom: true,
            touchZoom: true,
            dragging: true,
            inertia: true,
            inertiaDeceleration: 3000,
            minZoom: 2.2,
            maxZoom: 18,
            worldCopyJump: false,
            maxBounds: [[-85, -180], [85, 180]],
            maxBoundsViscosity: 1.0
        }).setView([origin.lat, origin.lng], 4);

        // Update live GPS coordinates on mousemove across chart
        shipmentMap.on('mousemove', function(e) {
            const gpsEl = document.getElementById('gpsLiveCoords');
            if (gpsEl) {
                gpsEl.innerText = formatGpsCoords(e.latlng.lat, e.latlng.lng);
            }
        });

        // Default: Dark Mode ECDIS Tile
        currentTileLayer = L.tileLayer(osmUrl, {
            maxZoom: 18,
            minZoom: 2.2,
            noWrap: true,
            bounds: [[-85, -180], [85, 180]],
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(shipmentMap);

        const latLngs = [];

        // 1. Origin Marker (Emerald Pulse Radar)
        const originIcon = L.divIcon({
            className: 'custom-map-icon',
            html: `
                <div class="relative flex items-center justify-center cursor-pointer group" onclick="openRegionDrawer(${origin.id})">
                    <div class="absolute w-8 h-8 rounded-full bg-emerald-400 sonar-pulse"></div>
                    <div class="relative w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold shadow-xl border-2 border-white group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-anchor text-xs"></i>
                    </div>
                </div>
            `,
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });

        originMarker = L.marker([origin.lat, origin.lng], { icon: originIcon }).addTo(shipmentMap);
        originMarker.bindPopup(`
            <div class="p-3 text-slate-800 text-xs min-w-[210px]">
                <div class="flex items-center gap-1.5 font-bold text-emerald-700 uppercase mb-1">
                    <i class="fa-solid fa-anchor"></i> Pelabuhan Asal
                </div>
                <div class="font-bold text-sm text-slate-900">${origin.name}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">${origin.city}, ${origin.country} [${origin.code}]</div>
                <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[10px] text-slate-400">Keberangkatan: {{ $shipment->expected_departure->format('M d, Y') }}</span>
                    <button onclick="openRegionDrawer(${origin.id})" class="text-[10px] font-bold text-blue-600 hover:underline">Eksplorasi &rarr;</button>
                </div>
            </div>
        `);
        latLngs.push([origin.lat, origin.lng]);

        // 2. Waypoints from tracking events
        let latestEventCoords = null;
        @foreach($timeline['all'] as $ev)
            @if($ev->latitude && $ev->longitude)
                @php
                    $isLiverpoolShipment = $shipment->destination->code === 'GBLIV';
                @endphp
                
                @if($loop->last && $shipment->current_status === 'IN_TRANSIT')
                    latestEventCoords = [{{ $ev->latitude }}, {{ $ev->longitude }}];
                    // Vessel Position Icon (Pulsing Cargo Ship)
                    const vesselIcon = L.divIcon({
                        className: 'custom-map-icon',
                        html: `
                            <div class="relative flex items-center justify-center cursor-pointer group">
                                <div class="absolute w-12 h-12 rounded-full bg-amber-400 sonar-pulse"></div>
                                <div class="relative w-10 h-10 rounded-2xl bg-slate-950 border-2 border-amber-400 text-amber-400 flex items-center justify-center font-bold shadow-2xl group-hover:scale-110 transition-transform">
                                    <i class="fa-solid fa-ship text-sm"></i>
                                </div>
                            </div>
                        `,
                        iconSize: [40, 40],
                        iconAnchor: [20, 20]
                    });

                    vesselMarker = L.marker([{{ $ev->latitude }}, {{ $ev->longitude }}], { icon: vesselIcon }).addTo(shipmentMap);
                    vesselMarker.bindPopup(`
                        <div class="p-3 text-slate-800 text-xs min-w-[220px]">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="font-bold text-amber-600 uppercase flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span> Posisi Kapal Live
                                </span>
                                <span class="text-[10px] font-mono text-slate-400">{{ $shipment->carrier->name }}</span>
                            </div>
                            <div class="font-bold text-sm text-slate-900">{{ $ev->location_name ?? 'Alur Pelayaran Samudra' }}</div>
                            <div class="text-[11px] text-slate-600 mt-1 leading-snug">{{ $ev->description }}</div>
                            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px] text-slate-400">
                                <span>Kecepatan: 18.5 Knots</span>
                                <span>{{ $ev->occurred_at->format('M d, H:i') }}</span>
                            </div>
                        </div>
                    `);
                @else
                    const wpIcon_{{ $ev->id }} = L.divIcon({
                        className: 'custom-map-icon',
                        html: `
                            <div class="relative flex items-center justify-center cursor-pointer">
                                @if($ev->is_exception)
                                <div class="absolute w-6 h-6 rounded-full bg-rose-500 sonar-pulse"></div>
                                <div class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-[9px] shadow border border-white">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                </div>
                                @else
                                <div class="w-3.5 h-3.5 rounded-full bg-blue-500 border-2 border-white shadow hover:scale-125 transition-transform"></div>
                                @endif
                            </div>
                        `,
                        iconSize: [{{ $ev->is_exception ? '20, 20' : '14, 14' }}],
                        iconAnchor: [{{ $ev->is_exception ? '10, 10' : '7, 7' }}]
                    });

                    const wp_{{ $ev->id }} = L.marker([{{ $ev->latitude }}, {{ $ev->longitude }}], { icon: wpIcon_{{ $ev->id }} }).addTo(shipmentMap);
                    wp_{{ $ev->id }}.bindPopup(`
                        <div class="p-2.5 text-slate-800 text-xs min-w-[200px]">
                            <div class="flex items-center gap-1.5 font-bold {{ $ev->is_exception ? 'text-rose-600' : 'text-blue-600' }} uppercase text-[10px]">
                                {{ $ev->status }}
                            </div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $ev->location_name ?? 'Waypoint Navigasi' }}</div>
                            <div class="text-[11px] text-slate-600 mt-1 leading-snug">{{ $ev->description }}</div>
                            <div class="mt-1 text-[10px] text-slate-400">{{ $ev->occurred_at->format('M d, H:i') }}</div>
                        </div>
                    `);
                @endif
                latLngs.push([{{ $ev->latitude }}, {{ $ev->longitude }}]);
            @endif
        @endforeach

        // 3. Destination Marker (Royal Indigo / Liverpool UK Special Badge)
        const isLiverpool = destination.code === 'GBLIV';
        const destIcon = L.divIcon({
            className: 'custom-map-icon',
            html: `
                <div class="relative flex items-center justify-center cursor-pointer group" onclick="openRegionDrawer(${destination.id})">
                    <div class="absolute w-8 h-8 rounded-full ${isLiverpool ? 'bg-amber-400' : 'bg-blue-400'} sonar-pulse"></div>
                    <div class="relative w-8 h-8 rounded-full ${isLiverpool ? 'bg-indigo-900 border-2 border-amber-300' : 'bg-blue-700 border-2 border-white'} text-white flex items-center justify-center font-bold shadow-xl group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-flag-checkered text-xs ${isLiverpool ? 'text-amber-300' : ''}"></i>
                    </div>
                </div>
            `,
            iconSize: [32, 32],
            iconAnchor: [16, 16]
        });

        destMarker = L.marker([destination.lat, destination.lng], { icon: destIcon }).addTo(shipmentMap);
        destMarker.bindPopup(`
            <div class="p-3 text-slate-800 text-xs min-w-[210px]">
                <div class="flex items-center gap-1.5 font-bold ${isLiverpool ? 'text-amber-600' : 'text-blue-700'} uppercase mb-1">
                    <i class="fa-solid fa-flag-checkered"></i> Pelabuhan Tujuan ${isLiverpool ? '(UK Hub)' : ''}
                </div>
                <div class="font-bold text-sm text-slate-900">${destination.name}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">${destination.city}, ${destination.country} [${destination.code}]</div>
                <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[10px] text-slate-400">Estimasi Tiba: {{ $shipment->expected_arrival->format('M d, Y') }}</span>
                    <button onclick="openRegionDrawer(${destination.id})" class="text-[10px] font-bold text-blue-600 hover:underline">Eksplorasi &rarr;</button>
                </div>
            </div>
        `);
        latLngs.push([destination.lat, destination.lng]);

        // 4. Directional Polyline
        if (latLngs.length > 1) {
            L.polyline(latLngs, {
                color: isLiverpool ? '#fbbf24' : '#38bdf8',
                weight: 5,
                opacity: 0.35,
                lineCap: 'round'
            }).addTo(shipmentMap);

            const mainPolyline = L.polyline(latLngs, {
                color: isLiverpool ? '#f59e0b' : '#2563eb',
                weight: 3,
                opacity: 0.9,
                dashArray: '7, 5',
                lineCap: 'round'
            }).addTo(shipmentMap);

            fullVoyageBounds = mainPolyline.getBounds();
            shipmentMap.fitBounds(fullVoyageBounds, { padding: [50, 50] });
        }

        // ==========================================
        // 5. GPS REGIONAL POINTS OF INTEREST (POIs) LAYER
        // ==========================================
        const regionalPois = [
            // --- PELABUHAN BELAWAN (MEDAN) ---
            {
                port_code: 'IDBLW',
                name: 'Belawan International Container Terminal (BICT)',
                category: 'TERMINAL',
                categoryLabel: 'Dermaga Petikemas',
                icon: 'fa-warehouse',
                color: '#6366f1',
                lat: 3.7865,
                lng: 98.6870,
                desc: 'Terminal petikemas laut dalam 11m dengan gantry crane khusus ekspor kopi Mandheling & hortikultura Sumatera.',
                spec: 'Panjang 550m • Reefer plugs: 240 unit • Alur Selat Malaka'
            },
            {
                port_code: 'IDBLW',
                name: 'Balai Besar Karantina Pertanian Belawan',
                category: 'QUARANTINE',
                categoryLabel: 'Karantina & Biosecurity',
                icon: 'fa-shield-halved',
                color: '#10b981',
                lat: 3.7800,
                lng: 98.6795,
                desc: 'Pusat karantina dan sertifikasi fitosanitari ekspor produk agro nusantara bebas hama & residu kimia.',
                spec: 'Lab Pengujian Residu Pangan • Akreditasi ISPM-15 Internasional'
            },
            {
                port_code: 'IDBLW',
                name: 'Silo & Tangki Curah Pangan Ujung Baru Belawan',
                category: 'SILO',
                categoryLabel: 'Silo Hasil Bumi',
                icon: 'fa-wheat-awn',
                color: '#f59e0b',
                lat: 3.7915,
                lng: 98.6910,
                desc: 'Fasilitas penampungan curah pangan, biji-bijian, dan minyak nabati food-grade sebelum loading kapal tanker.',
                spec: 'Kapasitas 85.000 Ton • Pipa loading otomatis 800 ton/jam'
            },
            {
                port_code: 'IDBLW',
                name: 'Menara Mercusuar & VTS Selat Malaka Belawan',
                category: 'BEACON',
                categoryLabel: 'Radar Navigasi & VTS',
                icon: 'fa-tower-observation',
                color: '#0284c7',
                lat: 3.7950,
                lng: 98.6780,
                desc: 'Stasiun radar navigasi dan pandu alur laut dalam Selat Malaka untuk keselamatan kapal logistik.',
                spec: 'Jangkauan radar 30 NM • Saluran VHF Maritim Ch 16/12'
            },

            // --- PELABUHAN KRUENG GEUKUEH (ACEH UTARA / LHOKSEUMAWE) ---
            {
                port_code: 'IDKRG',
                name: 'Dermaga Curah Kering & Petikemas Krueng Geukueh',
                category: 'TERMINAL',
                categoryLabel: 'Dermaga Agro KEK Arun',
                icon: 'fa-warehouse',
                color: '#6366f1',
                lat: 5.2465,
                lng: 97.0245,
                desc: 'Dermaga strategis pesisir utara Aceh untuk sandar kapal curah agro dan petikemas ekspor hasil bumi.',
                spec: 'Panjang 268m • Kedalaman -10.5m LWS • Akses Selat Malaka'
            },
            {
                port_code: 'IDKRG',
                name: 'Gudang Hermetik Kopi Gayo & Pinang KEK Arun',
                category: 'SILO',
                categoryLabel: 'Gudang Hermetik Kopi Gayo',
                icon: 'fa-wheat-awn',
                color: '#f59e0b',
                lat: 5.2405,
                lng: 97.0185,
                desc: 'Sentra bagging berstandar GrainPro kedap udara untuk kopi Arabika Gayo Takengon dan pinang kering super.',
                spec: 'Kapasitas 15.000 Ton • Suhu stabil 18-22°C bebas kelembapan'
            },
            {
                port_code: 'IDKRG',
                name: 'Balai Karantina Pertanian Kelas II Lhokseumawe',
                category: 'QUARANTINE',
                categoryLabel: 'Karantina Pertanian Aceh',
                icon: 'fa-shield-halved',
                color: '#10b981',
                lat: 5.2480,
                lng: 97.0270,
                desc: 'Penerbitan Phytosanitary Certificate ekspor komoditas organik Aceh menuju Rotterdam & Eropa.',
                spec: 'Inspeksi Mikotoksin & Residu Pangan Standar Uni Eropa'
            },
            {
                port_code: 'IDKRG',
                name: 'Mercusuar Pemandu Selat Malaka Krueng Geukueh',
                category: 'BEACON',
                categoryLabel: 'Mercusuar Pemandu',
                icon: 'fa-tower-observation',
                color: '#0284c7',
                lat: 5.2505,
                lng: 97.0210,
                desc: 'Menara suar pemandu kapal kargo yang memasuki muara Krueng Geukueh dari Selat Malaka.',
                spec: 'Jarak tampak cahaya 18 NM • Karakter Fl W 5s'
            },

            // --- PORT OF LIVERPOOL (UK) ---
            {
                port_code: 'GBLIV',
                name: 'Liverpool2 Deepwater Container Terminal (Seaforth)',
                category: 'TERMINAL',
                categoryLabel: 'Dermaga Megaship UK',
                icon: 'fa-warehouse',
                color: '#6366f1',
                lat: 53.4685,
                lng: -3.0235,
                desc: 'Terminal kontainer laut dalam modern mampu melayani kapal megaship hingga 20.000 TEU langsung di mulut Mersey.',
                spec: 'Draft 16.5m • 8 unit STS Cranes • Terminal Kargo Otomatis'
            },
            {
                port_code: 'GBLIV',
                name: 'Seaforth Bulk Grain & Foodstuff Silo Complex',
                category: 'SILO',
                categoryLabel: 'Silo Pangan Royal Seaforth',
                icon: 'fa-wheat-awn',
                color: '#f59e0b',
                lat: 53.4625,
                lng: -3.0135,
                desc: 'Kompleks silo pangan curah terbesar di pantai barat Inggris untuk biji kopi, beras, dan serealia.',
                spec: 'Kapasitas 100.000 Ton • Automated Temperature & Pest Control'
            },
            {
                port_code: 'GBLIV',
                name: 'DEFRA & Mersey Port Health Border Control Post',
                category: 'QUARANTINE',
                categoryLabel: 'Biosecurity & DEFRA Inspection',
                icon: 'fa-shield-halved',
                color: '#10b981',
                lat: 53.4605,
                lng: -3.0165,
                desc: 'Stasiun resmi verifikasi biosecurity dan mutu pangan organik impor Kerajaan Inggris (UK).',
                spec: 'Inspeksi Organoleptik & Lab Residu Organik UK Gov'
            },
            {
                port_code: 'GBLIV',
                name: 'Mersey Bar Navigational Beacon & Light Vessel',
                category: 'BEACON',
                categoryLabel: 'Radar Alur Teluk Liverpool',
                icon: 'fa-tower-observation',
                color: '#0284c7',
                lat: 53.5120,
                lng: -3.2050,
                desc: 'Stasiun radar maritim pemandu kapal kargo alur masuk Teluk Liverpool dan Muara Sungai Mersey.',
                spec: 'VTS Channel 12 VHF • DGPS Differential Correction Station'
            },

            // --- PORT OF TANJUNG PRIOK (JAKARTA) ---
            {
                port_code: 'IDJKT',
                name: 'Jakarta International Container Terminal (JICT 1)',
                category: 'TERMINAL',
                categoryLabel: 'Terminal Petikemas Utama',
                icon: 'fa-warehouse',
                color: '#6366f1',
                lat: -6.1035,
                lng: 106.8860,
                desc: 'Terminal kontainer terbesar di Laut Jawa melayani rute pelayaran maritim internasional.',
                spec: 'Draught 14m • 16 Super Post Panamax Cranes'
            },
            {
                port_code: 'IDJKT',
                name: 'Balai Besar Karantina Pertanian Tanjung Priok',
                category: 'QUARANTINE',
                categoryLabel: 'Karantina Pertanian Kalibesar',
                icon: 'fa-shield-halved',
                color: '#10b981',
                lat: -6.1075,
                lng: 106.8820,
                desc: 'Pos pemeriksaan phytosanitary sertifikasi ekspor hasil bumi, rempah, dan beras organik nusantara.',
                spec: 'Sistem e-Cert Global • Lab PCR Hama Terakreditasi'
            },
            {
                port_code: 'IDJKT',
                name: 'Integrated Food-Grade Cold Storage Pelindo',
                category: 'COLD',
                categoryLabel: 'Cold Storage Rantai Dingin',
                icon: 'fa-snowflake',
                color: '#06b6d4',
                lat: -6.1055,
                lng: 106.8910,
                desc: 'Depot rantai dingin khusus produk hortikultura dan hasil laut pangan.',
                spec: 'Suhu -25°C s/d +4°C • Kapasitas 12.000 Ton'
            },

            // --- PORT OF ROTTERDAM (NETHERLANDS) ---
            {
                port_code: 'NLRTM',
                name: 'Maasvlakte 2 Automated Megaship Berths',
                category: 'TERMINAL',
                categoryLabel: 'Dermaga Otomatis Maasvlakte',
                icon: 'fa-warehouse',
                color: '#6366f1',
                lat: 51.9560,
                lng: 4.0220,
                desc: 'Megaterminal laut dalam terotomatisasi penuh tanpa emisi karbon di muara Sungai Rhine.',
                spec: 'Kedalaman 20m • Fully Automated Guided Vehicles (AGV)'
            },
            {
                port_code: 'NLRTM',
                name: 'Rotterdam Cool Port Agro Distribution Hub',
                category: 'COLD',
                categoryLabel: 'Pusat Logistik Rantai Dingin EU',
                icon: 'fa-snowflake',
                color: '#06b6d4',
                lat: 51.8890,
                lng: 4.3920,
                desc: 'Hub distribusi suhu terkontrol terbesar Uni Eropa untuk hasil bumi dan buah tropis nusantara.',
                spec: 'Kapasitas 40.000 Palet • Cross-docking 24/7'
            },
            {
                port_code: 'NLRTM',
                name: 'NVWA European Food Safety Border Gate',
                category: 'QUARANTINE',
                categoryLabel: 'Inspeksi Pangan Uni Eropa',
                icon: 'fa-shield-halved',
                color: '#10b981',
                lat: 51.9310,
                lng: 4.1220,
                desc: 'Otoritas inspeksi resmi pangan Belanda dan Uni Eropa untuk clearance karantina produk pertanian impor.',
                spec: 'EU Phytosanitary Rapid Assessment Station'
            },

            // --- PORT OF SINGAPORE ---
            {
                port_code: 'SGSIN',
                name: 'PSA Tuas Mega Automated Container Terminal',
                category: 'TERMINAL',
                categoryLabel: 'Megaport Otomatis Tuas',
                icon: 'fa-warehouse',
                color: '#6366f1',
                lat: 1.2220,
                lng: 103.6420,
                desc: 'Hub transshipment kargo pangan tercanggih di Selat Malaka melayani 65 juta TEU per tahun.',
                spec: 'Draft 21m • AI-Driven Yard Cranes • Zero Carbon'
            },
            {
                port_code: 'SGSIN',
                name: 'Singapore Food Agency (SFA) Gateway',
                category: 'QUARANTINE',
                categoryLabel: 'SFA Biosecurity Gate',
                icon: 'fa-shield-halved',
                color: '#10b981',
                lat: 1.2760,
                lng: 103.8060,
                desc: 'Stasiun pengujian mutu makanan segar dan reefer container transit internasional.',
                spec: 'Food Safety Accreditation & Fast-track Transshipment'
            }
        ];

        // Create POI Marker Layer Group
        gpsPoiLayerGroup = L.layerGroup();

        regionalPois.forEach(poi => {
            const poiIcon = L.divIcon({
                className: 'custom-map-icon',
                html: `
                    <div class="relative flex items-center justify-center cursor-pointer group" title="${poi.name}">
                        <div class="w-6 h-6 rounded-xl bg-slate-950 border border-slate-700 shadow-lg flex items-center justify-center text-[10px] transform group-hover:scale-125 transition-transform" style="color: ${poi.color}">
                            <i class="fa-solid ${poi.icon}"></i>
                        </div>
                    </div>
                `,
                iconSize: [24, 24],
                iconAnchor: [12, 12]
            });

            const m = L.marker([poi.lat, poi.lng], { icon: poiIcon });
            m.bindPopup(`
                <div class="p-3 text-slate-800 text-xs min-w-[230px]">
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
                            ${poi.categoryLabel}
                        </span>
                        <span class="text-[10px] font-mono text-emerald-600 font-bold flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> GPS POI
                        </span>
                    </div>
                    <div class="font-bold text-sm text-slate-900 mt-1">${poi.name}</div>
                    <div class="text-[11px] text-slate-600 mt-1 leading-snug">${poi.desc}</div>
                    <div class="mt-2 p-2 bg-slate-50 rounded-lg border border-slate-200/80 text-[10px] text-slate-600 space-y-0.5">
                        <div><strong class="text-slate-800">Spesifikasi:</strong> ${poi.spec}</div>
                        <div><strong class="text-slate-800">Status Operasi:</strong> <span class="text-emerald-700 font-semibold">Aktif 24/7 Food-Grade</span></div>
                    </div>
                    <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[9px] font-mono text-slate-400">${formatGpsCoords(poi.lat, poi.lng)}</span>
                        <button onclick="openRegionDrawer('${poi.port_code}')" class="text-[10px] font-bold text-blue-600 hover:underline flex items-center gap-1">
                            <i class="fa-solid fa-satellite-dish"></i> Info Wilayah &rarr;
                        </button>
                    </div>
                </div>
            `);

            gpsPoiLayerGroup.addLayer(m);
        });

        // Add POIs to map by default
        gpsPoiLayerGroup.addTo(shipmentMap);
    });
</script>
@endpush

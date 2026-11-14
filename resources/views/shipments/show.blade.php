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
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col">
            <div class="flex items-center justify-between mb-3 px-1">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-map-location-dot text-blue-600"></i> Interactive Route &amp; Waypoint Map
                    </h3>
                    <p class="text-xs text-slate-500">Leaflet.js + OpenStreetMap Maritime Corridor Coordinates</p>
                </div>
                <div class="text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Origin</span>
                    <span class="inline-flex items-center gap-1 ml-2"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Destination</span>
                    <span class="inline-flex items-center gap-1 ml-2"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Waypoints</span>
                </div>
            </div>

            <!-- Map Container -->
            <div id="shipmentMap" class="w-full h-80 sm:h-96 rounded-xl border border-slate-200 z-10"></div>

            <div class="mt-2 text-[11px] text-slate-400 text-right">
                Map data &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" class="underline">OpenStreetMap</a> contributors &bull; CargoTrace GIS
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

    // Leaflet.js Map Initialization (Slide 9)
    document.addEventListener('DOMContentLoaded', function () {
        const origin = {
            name: "{{ $shipment->origin->name }}",
            lat: {{ $shipment->origin->latitude }},
            lng: {{ $shipment->origin->longitude }}
        };

        const destination = {
            name: "{{ $shipment->destination->name }}",
            lat: {{ $shipment->destination->latitude }},
            lng: {{ $shipment->destination->longitude }}
        };

        const map = L.map('shipmentMap').setView([origin.lat, origin.lng], 4);

        // OpenStreetMap Tile Layer with attribution
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        const latLngs = [];

        // Origin Marker (Green)
        const originMarker = L.circleMarker([origin.lat, origin.lng], {
            radius: 8,
            fillColor: '#10b981',
            color: '#ffffff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.9
        }).addTo(map);
        originMarker.bindPopup(`<strong>Origin Port:</strong><br>${origin.name}<br>Departure: {{ $shipment->expected_departure->format('M d, Y') }}`);
        latLngs.push([origin.lat, origin.lng]);

        // Waypoints from tracking events
        @foreach($timeline['all'] as $ev)
            @if($ev->latitude && $ev->longitude)
                const wp_{{ $ev->id }} = L.circleMarker([{{ $ev->latitude }}, {{ $ev->longitude }}], {
                    radius: {{ $ev->is_exception ? 7 : 5 }},
                    fillColor: '{{ $ev->is_exception ? "#f59e0b" : "#3b82f6" }}',
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.8
                }).addTo(map);
                wp_{{ $ev->id }}.bindPopup(`<strong>{{ $ev->status }}</strong><br>{{ $ev->description }}<br><small>{{ $ev->occurred_at->format('M d, H:i') }}</small>`);
                latLngs.push([{{ $ev->latitude }}, {{ $ev->longitude }}]);
            @endif
        @endforeach

        // Destination Marker (Blue)
        const destMarker = L.circleMarker([destination.lat, destination.lng], {
            radius: 8,
            fillColor: '#2563eb',
            color: '#ffffff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.9
        }).addTo(map);
        destMarker.bindPopup(`<strong>Destination:</strong><br>${destination.name}<br>Arrival: {{ $shipment->expected_arrival->format('M d, Y') }}`);
        latLngs.push([destination.lat, destination.lng]);

        // Draw Route Polyline
        if (latLngs.length > 1) {
            const polyline = L.polyline(latLngs, {
                color: '#3b82f6',
                weight: 3,
                opacity: 0.7,
                dashArray: '6, 6'
            }).addTo(map);

            map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
        }
    });
</script>
@endpush

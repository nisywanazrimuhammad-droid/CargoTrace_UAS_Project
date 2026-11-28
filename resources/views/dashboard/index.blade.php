@extends('layouts.app')

@section('title', 'Operational Dashboard')

@section('content')
<div class="space-y-6">

    <!-- Group Scenario Unified Control Bar (Slide 23) -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 border border-indigo-500/30 rounded-2xl p-5 text-white shadow-xl relative overflow-hidden">
        <div class="absolute -right-8 -bottom-8 w-44 h-44 bg-blue-500/10 rounded-full blur-2xl"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-blue-500/20 text-blue-300 border border-blue-400/30">
                        <i class="fa-solid fa-layer-group mr-1"></i> Unified Group Scenario System
                    </span>
                    <span class="text-xs text-slate-400">Slide 23 UAS Specification</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">
                    @if($selectedScenario === 'GROUP_A')
                        Group A &bull; Southeast Asia &rarr; Europe
                    @elseif($selectedScenario === 'GROUP_B')
                        Group B &bull; Asia &rarr; North America
                    @elseif($selectedScenario === 'GROUP_C')
                        Group C &bull; Southeast Asia &rarr; Australia
                    @else
                        All Combined Group Scenarios &amp; Global Overview
                    @endif
                </h1>
                <p class="text-xs text-slate-300 mt-1 max-w-2xl">
                    Active delay threshold: <span class="font-bold text-amber-300">{{ $currentThreshold }} Hours</span> &bull; 
                    Primary target KPI: 
                    <span class="font-semibold text-emerald-300">
                        @if($selectedScenario === 'GROUP_A') On-Time Delivery Rate
                        @elseif($selectedScenario === 'GROUP_B') Average Delay Duration
                        @elseif($selectedScenario === 'GROUP_C') Exception Resolution Time
                        @else Multi-scenario Matrix
                        @endif
                    </span>
                </p>
            </div>

            <!-- Switcher Tabs -->
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-800/80 p-1.5 rounded-xl border border-slate-700/60">
                <a href="{{ route('dashboard', ['scenario' => 'ALL']) }}" 
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $selectedScenario === 'ALL' ? 'bg-blue-600 text-white shadow' : 'text-slate-300 hover:text-white hover:bg-slate-700' }}">
                    All Routes
                </a>
                <a href="{{ route('dashboard', ['scenario' => 'GROUP_A']) }}" 
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $selectedScenario === 'GROUP_A' ? 'bg-blue-600 text-white shadow' : 'text-slate-300 hover:text-white hover:bg-slate-700' }}">
                    Group A (12h)
                </a>
                <a href="{{ route('dashboard', ['scenario' => 'GROUP_B']) }}" 
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $selectedScenario === 'GROUP_B' ? 'bg-blue-600 text-white shadow' : 'text-slate-300 hover:text-white hover:bg-slate-700' }}">
                    Group B (18h)
                </a>
                <a href="{{ route('dashboard', ['scenario' => 'GROUP_C']) }}" 
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $selectedScenario === 'GROUP_C' ? 'bg-blue-600 text-white shadow' : 'text-slate-300 hover:text-white hover:bg-slate-700' }}">
                    Group C (24h)
                </a>
            </div>
        </div>
    </div>

    <!-- KPI Metric Cards Grid with Modern Gradient Accents & Hover Elevation -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <!-- Total Shipments -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-slate-500 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Armada</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs shadow-sm">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-slate-900 tracking-tight">{{ $metrics['total_shipments'] }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Active records
                </div>
            </div>
        </div>

        <!-- In Transit -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-blue-500 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-700 uppercase tracking-wider">In Transit</span>
                <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xs shadow-sm">
                    <i class="fa-solid fa-ship"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-blue-600 tracking-tight">{{ $metrics['in_transit'] }}</div>
                <div class="text-[11px] text-blue-600/90 mt-0.5 flex items-center gap-1 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-ping"></span> Sedang berlayar
                </div>
            </div>
        </div>

        <!-- Delivered -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-emerald-500 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Delivered</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs shadow-sm">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-emerald-600 tracking-tight">{{ $metrics['delivered'] }}</div>
                <div class="text-[11px] text-emerald-600/90 mt-0.5 flex items-center gap-1 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Terminal state
                </div>
            </div>
        </div>

        <!-- Delayed -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-rose-500 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Delayed</span>
                <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xs shadow-sm">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-rose-600 tracking-tight">{{ $metrics['delayed'] }}</div>
                <div class="text-[11px] text-rose-600/90 mt-0.5 flex items-center gap-1 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span> Melebihi target ETA
                </div>
            </div>
        </div>

        <!-- Open Exceptions -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-amber-500 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Exceptions</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs shadow-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-amber-600 tracking-tight">{{ $metrics['open_exceptions'] }}</div>
                <div class="text-[11px] text-amber-600/90 mt-0.5 flex items-center gap-1 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Investigasi aktif
                </div>
            </div>
        </div>

        <!-- On-Time Rate (Group A KPI Highlight) -->
        <div class="bg-gradient-to-br from-indigo-50 via-white to-blue-50 rounded-2xl p-4 border border-indigo-200 border-t-4 border-t-indigo-600 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black text-indigo-700 uppercase tracking-wider">On-Time Rate</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-xs shadow-md shadow-indigo-500/30">
                    <i class="fa-solid fa-chart-line"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl font-black text-indigo-900 tracking-tight">{{ $metrics['on_time_delivery_rate'] }}%</div>
                <div class="text-[11px] text-indigo-600 font-bold mt-0.5 flex items-center gap-1">
                    <i class="fa-solid fa-award text-[10px]"></i> Group A KPI Target
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary KPI Band (Slide 23 Group B & C metrics with threshold comparisons) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Group B: Average Delay Duration -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-lg border border-amber-500/20">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded bg-amber-100 text-amber-800">
                                Group B KPI
                            </span>
                            <span class="text-[11px] text-slate-400">Asia &rarr; North America</span>
                        </div>
                        <div class="text-sm font-bold text-slate-900 mt-1">Average Delay Duration</div>
                        <div class="text-xs text-slate-500">Rata-rata durasi keterlambatan voyage aktif</div>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-black text-amber-600 tracking-tight">{{ $metrics['average_delay_duration'] }} <span class="text-sm font-bold text-slate-600">Jam</span></div>
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold text-slate-600 bg-slate-100 rounded-md mt-0.5">Threshold: 18h</span>
                </div>
            </div>
            <!-- Visual Threshold Ratio Bar -->
            <div class="mt-4 pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1">
                    <span>Rasio terhadap ambang batas:</span>
                    <span class="font-bold {{ $metrics['average_delay_duration'] > 18 ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $metrics['average_delay_duration'] }}h / 18h
                    </span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    @php
                        $pctB = min(100, round(($metrics['average_delay_duration'] / 18) * 100));
                    @endphp
                    <div class="h-full rounded-full transition-all duration-500 {{ $pctB > 100 ? 'bg-rose-500' : ($pctB > 75 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $pctB }}%"></div>
                </div>
            </div>
        </div>

        <!-- Group C: Exception Resolution Time -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm flex flex-col justify-between card-hover-lift">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-lg border border-emerald-500/20">
                        <i class="fa-solid fa-screwdriver-wrench"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">
                                Group C KPI
                            </span>
                            <span class="text-[11px] text-slate-400">SE Asia &rarr; Australia</span>
                        </div>
                        <div class="text-sm font-bold text-slate-900 mt-1">Exception Resolution Time</div>
                        <div class="text-xs text-slate-500">Rata-rata waktu penyelesaian kendala operasional</div>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-black text-emerald-600 tracking-tight">{{ $metrics['average_resolution_hours'] }} <span class="text-sm font-bold text-slate-600">Jam</span></div>
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold text-slate-600 bg-slate-100 rounded-md mt-0.5">Threshold: 24h</span>
                </div>
            </div>
            <!-- Visual Threshold Ratio Bar -->
            <div class="mt-4 pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1">
                    <span>Rasio terhadap ambang batas:</span>
                    <span class="font-bold {{ $metrics['average_resolution_hours'] > 24 ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $metrics['average_resolution_hours'] }}h / 24h
                    </span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    @php
                        $pctC = min(100, round(($metrics['average_resolution_hours'] / 24) * 100));
                    @endphp
                    <div class="h-full rounded-full transition-all duration-500 {{ $pctC > 100 ? 'bg-rose-500' : ($pctC > 75 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $pctC }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Status Doughnut Chart -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-chart-pie text-blue-600"></i> Shipment Status Distribution
                </h3>
                <span class="text-xs text-slate-400 font-medium">Lifecycle Stages</span>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Exception Types Bar Chart -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-chart-simple text-amber-600"></i> Exception &amp; Incident Breakdown
                </h3>
                <span class="text-xs text-slate-400 font-medium">By Category</span>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="exceptionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Shipments & Operational Feed -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Shipments Table (2 Cols) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Recent Shipments</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Live tracking status and route milestones</p>
                </div>
                <div class="flex items-center gap-2">
                    @if(!auth()->user()->isCustomer())
                    <a href="{{ route('shipments.create') }}" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> New Shipment
                    </a>
                    @endif
                    <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                        View All &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-100">
                            <th class="py-3 px-4">Shipment &bull; Komoditas</th>
                            <th class="py-3 px-4">Carrier / Koridor Rute</th>
                            <th class="py-3 px-4">Status Siklus</th>
                            <th class="py-3 px-4">Jadwal &bull; Delay</th>
                            <th class="py-3 px-4 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentShipments as $shipment)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800">
                                <a href="{{ route('shipments.show', $shipment->id) }}" class="text-blue-600 hover:text-blue-800 hover:underline flex items-center gap-1.5 font-bold">
                                    <span>{{ $shipment->shipment_number }}</span>
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-blue-400"></i>
                                </a>
                                @php
                                    $cargoType = $shipment->cargo_type;
                                    $commodityIcon = match(true) {
                                        str_contains($cargoType, 'KOPI') => '☕',
                                        str_contains($cargoType, 'BERAS') || str_contains($cargoType, 'PADI') => '🌾',
                                        str_contains($cargoType, 'JAGUNG') => '🌽',
                                        str_contains($cargoType, 'SAWIT') || str_contains($cargoType, 'CPO') => '🌴',
                                        str_contains($cargoType, 'GANDUM') => '🌾',
                                        str_contains($cargoType, 'KEDELAI') => '🫘',
                                        default => '📦'
                                    };
                                @endphp
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-sans font-medium bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        <span>{{ $commodityIcon }}</span>
                                        <span>{{ str_replace('_', ' ', $shipment->cargo_type) }}</span>
                                    </span>
                                    @if($shipment->group_scenario)
                                    <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-sans font-black bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase">
                                        {{ str_replace('_', ' ', $shipment->group_scenario) }}
                                    </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-ship text-slate-400 text-[10px]"></i>
                                    <span>{{ $shipment->carrier->name }}</span>
                                </div>
                                <div class="text-[11px] text-slate-600 mt-1 flex items-center gap-1 font-medium">
                                    <span class="text-emerald-700 font-bold">{{ $shipment->origin->city }}</span>
                                    <i class="fa-solid fa-arrow-right text-[9px] text-slate-400"></i>
                                    <span class="text-blue-700 font-bold">{{ $shipment->destination->city }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $statusColors = [
                                        'CREATED' => 'bg-slate-100 text-slate-700 border-slate-300',
                                        'BOOKED' => 'bg-cyan-50 text-cyan-800 border-cyan-300',
                                        'PICKED_UP' => 'bg-amber-50 text-amber-800 border-amber-300',
                                        'IN_TRANSIT' => 'bg-blue-50 text-blue-800 border-blue-300 ring-1 ring-blue-400/30',
                                        'DELIVERED' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                                    ];
                                @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black border shadow-sm {{ $statusColors[$shipment->current_status] ?? 'bg-slate-100 text-slate-700' }}">
                                    @if($shipment->current_status === 'IN_TRANSIT')
                                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-ping"></span>
                                    @elseif($shipment->current_status === 'DELIVERED')
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    @endif
                                    {{ $shipment->current_status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($shipment->is_delayed)
                                    <div class="flex items-center text-rose-600 font-black">
                                        <i class="fa-solid fa-circle-exclamation mr-1 text-[11px] animate-pulse"></i>
                                        +{{ $shipment->delay_hours }} Jam Delay
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 font-medium">ETA: {{ $shipment->estimated_arrival?->format('d M, H:i') ?? '-' }}</div>
                                @else
                                    <div class="text-emerald-600 font-black flex items-center">
                                        <i class="fa-solid fa-check mr-1 text-[10px]"></i> On Schedule
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 font-medium">ETA: {{ $shipment->expected_arrival->format('d M, H:i') }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="{{ route('shipments.show', $shipment->id) }}" class="p-2 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition inline-block border border-transparent hover:border-blue-200" title="Inspect Voyage">
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">No shipments found for this scenario view.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Open Exceptions Panel (1 Col) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Active Incidents
                    </h3>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                        {{ $recentExceptions->count() }} Pending
                    </span>
                </div>
                <p class="text-xs text-slate-500 mb-4">Operational exceptions requiring resolution</p>

                <div class="space-y-3">
                    @forelse($recentExceptions as $exception)
                    <div class="p-3 rounded-xl border border-amber-200/80 bg-amber-50/40">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-bold text-slate-900">
                                <a href="{{ route('shipments.show', $exception->shipment_id) }}" class="text-blue-600 hover:underline">
                                    {{ $exception->shipment->shipment_number }}
                                </a>
                            </span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $exception->severity === 'HIGH' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $exception->severity }}
                            </span>
                        </div>
                        <div class="font-semibold text-xs text-slate-800 mt-1">
                            {{ str_replace('_', ' ', $exception->exception_type) }}
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-2">
                            {{ $exception->description }}
                        </p>
                        <div class="mt-2 flex items-center justify-between text-[10px] text-slate-400">
                            <span>Reported {{ $exception->reported_at->diffForHumans() }}</span>
                            <a href="{{ route('shipments.show', $exception->shipment_id) }}" class="text-amber-700 font-bold hover:underline">
                                Resolve &rarr;
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="p-6 text-center text-slate-400 text-xs">
                        <i class="fa-solid fa-circle-check text-emerald-400 text-2xl mb-2"></i>
                        <p>No open incidents! All operations smooth.</p>
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Quick Scenario Switcher Link -->
            <div class="mt-4 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                <span>Threshold: <strong class="text-slate-800">{{ $currentThreshold }} Hours</strong></span> &bull;
                <a href="{{ route('shipments.index') }}" class="text-blue-600 font-semibold hover:underline">Full Search &rarr;</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Status Doughnut Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusData = @json($metrics['status_breakdown']);
        
        const statusLabels = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        const statusCounts = statusLabels.map(s => statusData[s] || 0);

        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusCounts,
                    backgroundColor: [
                        '#94a3b8', // CREATED
                        '#06b6d4', // BOOKED
                        '#f59e0b', // PICKED_UP
                        '#3b82f6', // IN_TRANSIT
                        '#10b981', // DELIVERED
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                },
                cutout: '65%'
            }
        });

        // Exception Types Bar Chart
        const exceptionCtx = document.getElementById('exceptionChart').getContext('2d');
        const exceptionData = @json($metrics['exceptions_by_type']);
        const excLabels = Object.keys(exceptionData);
        const excCounts = Object.values(exceptionData);

        new Chart(exceptionCtx, {
            type: 'bar',
            data: {
                labels: excLabels.length ? excLabels.map(l => l.replace(/_/g, ' ')) : ['No Exceptions'],
                datasets: [{
                    label: 'Reported Incidents',
                    data: excCounts.length ? excCounts : [0],
                    backgroundColor: '#f59e0b',
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, precision: 0 }
                    },
                    x: {
                        ticks: { font: { size: 10 } }
                    }
                }
            }
        });
    });
</script>
@endpush

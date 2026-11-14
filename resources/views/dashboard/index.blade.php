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

    <!-- KPI Metric Cards Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <!-- Total Shipments -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-bold text-slate-900">{{ $metrics['total_shipments'] }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Active records</div>
            </div>
        </div>

        <!-- In Transit -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">In Transit</span>
                <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-ship"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-bold text-blue-600">{{ $metrics['in_transit'] }}</div>
                <div class="text-[11px] text-blue-500/80 mt-0.5">Currently voyaging</div>
            </div>
        </div>

        <!-- Delivered -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Delivered</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-bold text-emerald-600">{{ $metrics['delivered'] }}</div>
                <div class="text-[11px] text-emerald-600/80 mt-0.5">Terminal state</div>
            </div>
        </div>

        <!-- Delayed -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Delayed</span>
                <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-bold text-rose-600">{{ $metrics['delayed'] }}</div>
                <div class="text-[11px] text-rose-500/80 mt-0.5">Past expected ETA</div>
            </div>
        </div>

        <!-- Open Exceptions -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Exceptions</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-bold text-amber-600">{{ $metrics['open_exceptions'] }}</div>
                <div class="text-[11px] text-amber-600/80 mt-0.5">Open &amp; Investigating</div>
            </div>
        </div>

        <!-- On-Time Rate (Group A KPI Highlight) -->
        <div class="bg-gradient-to-br from-indigo-50 to-blue-50 rounded-2xl p-4 border border-indigo-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-indigo-700 uppercase tracking-wider">On-Time Rate</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm">
                    <i class="fa-solid fa-chart-line"></i>
                </span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-bold text-indigo-900">{{ $metrics['on_time_delivery_rate'] }}%</div>
                <div class="text-[11px] text-indigo-600 font-medium mt-0.5">Group A Metric</div>
            </div>
        </div>
    </div>

    <!-- Secondary KPI Band (Slide 23 Group B & C metrics) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div>
                    <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Group B Key Metric</div>
                    <div class="text-sm font-bold text-slate-800">Average Delay Duration</div>
                    <div class="text-xs text-slate-500">Calculated across delayed voyages</div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-2xl font-black text-amber-600">{{ $metrics['average_delay_duration'] }} <span class="text-sm font-semibold">Hours</span></div>
                <span class="text-[10px] text-slate-400">Threshold: 18h</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>
                <div>
                    <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Group C Key Metric</div>
                    <div class="text-sm font-bold text-slate-800">Exception Resolution Time</div>
                    <div class="text-xs text-slate-500">Average duration to resolve incidents</div>
                </div>
            </div>
            <div class="text-right">
                <div class="text-2xl font-black text-emerald-600">{{ $metrics['average_resolution_hours'] }} <span class="text-sm font-semibold">Hours</span></div>
                <span class="text-[10px] text-slate-400">Threshold: 24h</span>
            </div>
        </div>
    </div>

    <!-- Global Fleet & Regional Maritime GIS Explorer Map -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-6 flex flex-col">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 border border-blue-200">
                        <i class="fa-solid fa-earth-americas mr-1"></i> Global GIS Intelligence
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-emerald-400 border border-slate-700">
                        <i class="fa-solid fa-ship text-amber-400 mr-1"></i> {{ count($fleetShipments) }} Kapal Aktif &bull; {{ count($allLocations) }} Hub Dunia
                    </span>
                </div>
                <h2 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-map-location-dot text-blue-600"></i> Global Maritime Fleet &amp; Regional Hub Explorer
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Klik pelabuhan manapun (seperti <strong class="text-blue-600">Port of Liverpool (UK)</strong>, Rotterdam, Hamburg, Los Angeles, Sydney) untuk mengeksplorasi fasilitas, komoditas &amp; cuaca live wilayah tersebut.
                </p>
            </div>

            <!-- Basemap & Quick Navigation Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="bg-slate-100 p-1 rounded-xl flex items-center gap-1 border border-slate-200 text-xs">
                    <button type="button" onclick="setDashboardTileMode('dark')" id="dbBtnTileDark"
                        class="px-2.5 py-1 rounded-lg font-medium transition text-white bg-slate-800 shadow-sm">
                        <i class="fa-solid fa-moon mr-1"></i> Dark Ops
                    </button>
                    <button type="button" onclick="setDashboardTileMode('satellite')" id="dbBtnTileSat"
                        class="px-2.5 py-1 rounded-lg font-medium transition text-slate-600 hover:text-slate-900">
                        <i class="fa-solid fa-satellite mr-1"></i> Satelit
                    </button>
                    <button type="button" onclick="setDashboardTileMode('street')" id="dbBtnTileStreet"
                        class="px-2.5 py-1 rounded-lg font-medium transition text-slate-600 hover:text-slate-900">
                        <i class="fa-solid fa-map mr-1"></i> Street
                    </button>
                </div>

                <button type="button" onclick="focusOnLiverpool()" 
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition flex items-center gap-1.5 shadow-sm">
                    <i class="fa-solid fa-anchor text-amber-500"></i> Fokus Liverpool (UK)
                </button>

                <button type="button" onclick="fitAllFleet()" 
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-300 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-globe"></i> Reset Tampilan
                </button>
            </div>
        </div>

        <!-- Map Canvas (Clean & Unobstructed, No Floating Card Covering Map) -->
        <div class="relative w-full rounded-2xl border border-slate-200/90 overflow-hidden shadow-inner group">
            <div id="globalFleetMap" class="w-full h-[480px] sm:h-[540px] z-10 map-dark-mode"></div>

            <!-- Touchpad-Friendly Zoom & Navigation Floating Bar -->
            <div class="absolute top-4 right-4 z-20 bg-slate-900/90 backdrop-blur-md border border-slate-700/80 rounded-2xl p-1.5 flex items-center gap-1 text-white shadow-xl pointer-events-auto">
                <button type="button" onclick="zoomInMap()" title="Perbesar (Zoom In)" 
                    class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition text-sm flex items-center justify-center">
                    <i class="fa-solid fa-plus"></i>
                </button>
                <button type="button" onclick="zoomOutMap()" title="Perkecil (Zoom Out)" 
                    class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition text-sm flex items-center justify-center">
                    <i class="fa-solid fa-minus"></i>
                </button>
                <div class="w-px h-5 bg-slate-700 mx-0.5"></div>
                <button type="button" onclick="fitAllFleet()" title="Reset Tampilan Peta" 
                    class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 hover:text-white transition flex items-center gap-1">
                    <i class="fa-solid fa-expand text-[11px]"></i> <span class="hidden sm:inline">Reset</span>
                </button>
                <button type="button" onclick="toggleTouchpadZoom()" id="dbBtnScrollZoom" title="Kunci / Buka Zoom Scroll Touchpad" 
                    class="px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-lock text-slate-400"></i> <span class="hidden sm:inline">Scroll: Halaman</span>
                </button>
            </div>

            <!-- Bottom Left Quick Focus Bar -->
            <div class="absolute bottom-4 left-4 z-20 bg-slate-900/90 backdrop-blur-md border border-slate-700/80 rounded-2xl p-2 text-white shadow-xl pointer-events-auto flex items-center gap-2">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider hidden sm:inline">Navigasi Cepat:</span>
                <button type="button" onclick="focusOnLiverpool()" 
                    class="px-2.5 py-1 rounded-lg bg-indigo-950 hover:bg-indigo-900 text-amber-300 border border-amber-400/40 text-xs font-bold transition flex items-center gap-1">
                    <i class="fa-solid fa-anchor text-[10px]"></i> Liverpool (UK)
                </button>
                <button type="button" onclick="focusOnPort('IDJKT')" 
                    class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-300 text-xs font-medium transition">
                    Jakarta
                </button>
                <button type="button" onclick="focusOnPort('NLRTM')" 
                    class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-300 text-xs font-medium transition">
                    Rotterdam
                </button>
            </div>
        </div>

        <!-- Legend -->
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500 px-1">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3 h-3 rounded-full bg-emerald-500 border border-white shadow-sm"></span> Pelabuhan Asal
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3.5 h-3.5 rounded-full bg-indigo-900 border-2 border-amber-300 shadow-sm"></span> Port of Liverpool (UK Hub)
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3 h-3 rounded-full bg-blue-600 border border-white shadow-sm"></span> Pelabuhan Tujuan Dunia
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3 h-3 rounded-full bg-amber-400 border border-white shadow-sm animate-pulse"></span> Kapal Kargo Dalam Pelayaran
                </span>
            </div>
            <div class="text-[11px] text-slate-400">
                Leaflet GIS Maritime &bull; CargoTrace Engine
            </div>
        </div>
    </div>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3 h-3 rounded-full bg-emerald-500 border border-white shadow-sm"></span> Pelabuhan Asal
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3.5 h-3.5 rounded-full bg-indigo-900 border-2 border-amber-300 shadow-sm"></span> Port of Liverpool (UK Hub)
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3 h-3 rounded-full bg-blue-600 border border-white shadow-sm"></span> Pelabuhan Tujuan Dunia
                </span>
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <span class="w-3 h-3 rounded-full bg-amber-400 border border-white shadow-sm animate-pulse"></span> Kapal Kargo Dalam Pelayaran
                </span>
            </div>
            <div class="text-[11px] text-slate-400">
                Leaflet GIS Maritime &bull; CargoTrace Engine
            </div>
        </div>
    </div>

    <!-- Dashboard Regional Intelligence Modal -->
    <div id="dbRegionModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all max-h-[90vh] flex flex-col">
            <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-5 sm:p-6 relative overflow-hidden flex-shrink-0">
                <div class="absolute -right-8 -bottom-8 w-36 h-36 bg-blue-500/20 rounded-full blur-2xl"></div>
                <div class="flex items-start justify-between relative z-10">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-500/20 border border-indigo-400/40 text-amber-300 flex items-center justify-center text-xl shadow-inner">
                            <i class="fa-solid fa-anchor"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span id="dbRegionCodeBadge" class="px-2 py-0.5 rounded font-mono font-bold text-xs bg-indigo-500/30 text-indigo-200 border border-indigo-400/30">
                                    LOC
                                </span>
                                <span id="dbRegionCountryBadge" class="text-xs text-slate-300">
                                    Country
                                </span>
                            </div>
                            <h3 id="dbRegionTitle" class="text-lg sm:text-xl font-black text-white mt-0.5">
                                Port &amp; Regional Maritime Hub
                            </h3>
                        </div>
                    </div>
                    <button type="button" onclick="closeDashboardRegionDrawer()" class="text-slate-400 hover:text-white text-2xl leading-none p-1">
                        &times;
                    </button>
                </div>
            </div>

            <div class="p-6 overflow-y-auto space-y-5 text-slate-800">
                <div id="dbRegionLoading" class="py-12 text-center text-slate-400 space-y-3">
                    <i class="fa-solid fa-compass fa-spin text-3xl text-blue-600"></i>
                    <p class="text-xs font-semibold">Mengambil Data Maritim, Fasilitas &amp; Cuaca Wilayah...</p>
                </div>

                <div id="dbRegionContent" class="hidden space-y-5">
                    <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80 text-xs text-slate-700 leading-relaxed" id="dbRegionDesc">
                    </div>

                    <!-- Live Weather -->
                    <div class="bg-gradient-to-br from-sky-900 to-indigo-950 text-white rounded-2xl p-4 border border-sky-700/50 relative overflow-hidden shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-300 flex items-center gap-1.5">
                                <i class="fa-solid fa-satellite-dish"></i> Live Weather &amp; Sea Conditions (Open-Meteo)
                            </span>
                            <span id="dbWeatherSourceBadge" class="text-[10px] font-mono text-sky-200 bg-sky-800/80 px-2 py-0.5 rounded">
                                Live API
                            </span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center pt-1">
                            <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                                <span class="text-[10px] text-sky-300 block">Suhu Udara</span>
                                <div class="text-xl font-black text-white" id="dbWeatherTemp">--&deg;C</div>
                            </div>
                            <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                                <span class="text-[10px] text-sky-300 block">Kondisi Cuaca</span>
                                <div class="text-xs font-bold text-sky-100 truncate mt-1" id="dbWeatherCond">Clear</div>
                            </div>
                            <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                                <span class="text-[10px] text-sky-300 block">Kecepatan Angin</span>
                                <div class="text-sm font-bold text-white mt-1" id="dbWeatherWind">-- km/h</div>
                            </div>
                            <div class="bg-sky-950/50 p-2.5 rounded-xl border border-sky-800/40">
                                <span class="text-[10px] text-sky-300 block">Kelembapan</span>
                                <div class="text-sm font-bold text-white mt-1" id="dbWeatherHum">--%</div>
                            </div>
                        </div>
                    </div>

                    <!-- Facilities -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-warehouse text-blue-600"></i> Fasilitas Pelabuhan &amp; Infrastruktur Logistik
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs" id="dbRegionFacilitiesList">
                        </div>
                    </div>

                    <!-- Commodities -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-wheat-awn text-amber-500"></i> Spesialisasi Komoditas Pangan &amp; Hasil Bumi
                        </h4>
                        <div class="flex flex-wrap gap-1.5" id="dbRegionCommoditiesList">
                        </div>
                    </div>

                    <!-- Shipments -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                            <i class="fa-solid fa-ship text-indigo-600"></i> Pengiriman Aktif di Wilayah Ini
                        </h4>
                        <div class="space-y-2" id="dbRegionShipmentsList">
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500 flex-shrink-0">
                <span>Eksplorasi Pelabuhan Maritim &bull; CargoTrace</span>
                <button type="button" onclick="closeDashboardRegionDrawer()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl transition">
                    Tutup Info Wilayah
                </button>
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
                        <tr class="bg-slate-50/80 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                            <th class="py-3 px-4">Shipment #</th>
                            <th class="py-3 px-4">Carrier / Route</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Delay &bull; ETA</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentShipments as $shipment)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800">
                                <a href="{{ route('shipments.show', $shipment->id) }}" class="text-blue-600 hover:underline">
                                    {{ $shipment->shipment_number }}
                                </a>
                                @if($shipment->group_scenario)
                                <div class="mt-0.5">
                                    <span class="inline-block px-1.5 py-0.2 rounded text-[10px] font-sans font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        {{ str_replace('_', ' ', $shipment->group_scenario) }}
                                    </span>
                                </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-slate-800">{{ $shipment->carrier->name }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $shipment->origin->city }} &rarr; {{ $shipment->destination->city }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $statusColors = [
                                        'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
                                        'BOOKED' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                                        'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200 animate-pulse',
                                        'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    ];
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $statusColors[$shipment->current_status] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $shipment->current_status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($shipment->is_delayed)
                                    <div class="flex items-center text-rose-600 font-bold">
                                        <i class="fa-solid fa-circle-exclamation mr-1 text-[10px]"></i>
                                        +{{ $shipment->delay_hours }}h Delay
                                    </div>
                                    <span class="text-[10px] text-slate-400">ETA: {{ $shipment->estimated_arrival?->format('M d, H:i') ?? '-' }}</span>
                                @else
                                    <div class="text-emerald-600 font-semibold flex items-center">
                                        <i class="fa-solid fa-check mr-1 text-[10px]"></i> On Schedule
                                    </div>
                                    <span class="text-[10px] text-slate-400">ETA: {{ $shipment->expected_arrival->format('M d, H:i') }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="{{ route('shipments.show', $shipment->id) }}" class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition inline-block" title="Inspect">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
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
    // Dashboard Regional Intelligence Drawer Functions
    function openDashboardRegionDrawer(locationId) {
        const modal = document.getElementById('dbRegionModal');
        const loading = document.getElementById('dbRegionLoading');
        const content = document.getElementById('dbRegionContent');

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

                    document.getElementById('dbRegionCodeBadge').innerText = loc.code;
                    document.getElementById('dbRegionCountryBadge').innerText = loc.city + ', ' + loc.country;
                    document.getElementById('dbRegionTitle').innerText = loc.name;
                    document.getElementById('dbRegionDesc').innerText = loc.description || 'Fasilitas pelabuhan maritim internasional.';

                    // Weather
                    document.getElementById('dbWeatherTemp').innerHTML = (weather.temperature ?? 20) + '&deg;C';
                    document.getElementById('dbWeatherCond').innerText = weather.condition ?? 'Normal Maritime Weather';
                    document.getElementById('dbWeatherWind').innerText = (weather.wind_speed ?? 15) + ' ' + (weather.wind_unit ?? 'km/h');
                    document.getElementById('dbWeatherHum').innerText = (weather.humidity ?? 70) + '%';
                    document.getElementById('dbWeatherSourceBadge').innerText = weather.source ?? 'Open-Meteo';

                    // Facilities
                    const facList = document.getElementById('dbRegionFacilitiesList');
                    facList.innerHTML = '';
                    (loc.facilities || []).forEach(fac => {
                        const item = document.createElement('div');
                        item.className = 'flex items-center gap-2 p-2 bg-slate-50 border border-slate-200/80 rounded-xl text-slate-700';
                        item.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-600 text-xs flex-shrink-0"></i> <span class="truncate">' + fac + '</span>';
                        facList.appendChild(item);
                    });

                    // Commodities
                    const comList = document.getElementById('dbRegionCommoditiesList');
                    comList.innerHTML = '';
                    (loc.commodities || []).forEach(com => {
                        const tag = document.createElement('span');
                        tag.className = 'px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 text-amber-900 border border-amber-200/80 flex items-center gap-1';
                        tag.innerHTML = '<i class="fa-solid fa-leaf text-amber-600 text-[10px]"></i> ' + com;
                        comList.appendChild(tag);
                    });

                    // Shipments
                    const shipList = document.getElementById('dbRegionShipmentsList');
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

    function closeDashboardRegionDrawer() {
        document.getElementById('dbRegionModal').classList.add('hidden');
    }

    // Global Fleet Map GIS Controller
    let globalFleetMap = null;
    let dbCurrentTileLayer = null;
    let liverpoolMarkerRef = null;
    let portMarkersMap = {};
    let fleetBounds = null;
    let isTouchpadZoomActive = false;

    const dbOsmUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    const dbSatUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';

    function setDashboardTileMode(mode) {
        const mapContainer = document.getElementById('globalFleetMap');
        const btnDark = document.getElementById('dbBtnTileDark');
        const btnSat = document.getElementById('dbBtnTileSat');
        const btnStreet = document.getElementById('dbBtnTileStreet');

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
            mapContainer.className = 'w-full h-[480px] sm:h-[540px] z-10 map-dark-mode';
            if (dbCurrentTileLayer) globalFleetMap.removeLayer(dbCurrentTileLayer);
            dbCurrentTileLayer = L.tileLayer(dbOsmUrl, Object.assign(tileOptions, { attribution: '&copy; OpenStreetMap' })).addTo(globalFleetMap);
        } else if (mode === 'satellite') {
            btnSat.className = 'px-2.5 py-1 rounded-lg font-medium transition text-white bg-slate-800 shadow-sm';
            mapContainer.className = 'w-full h-[480px] sm:h-[540px] z-10';
            if (dbCurrentTileLayer) globalFleetMap.removeLayer(dbCurrentTileLayer);
            dbCurrentTileLayer = L.tileLayer(dbSatUrl, Object.assign(tileOptions, { attribution: 'Tiles &copy; Esri' })).addTo(globalFleetMap);
        } else {
            btnStreet.className = 'px-2.5 py-1 rounded-lg font-medium transition text-white bg-slate-800 shadow-sm';
            mapContainer.className = 'w-full h-[480px] sm:h-[540px] z-10';
            if (dbCurrentTileLayer) globalFleetMap.removeLayer(dbCurrentTileLayer);
            dbCurrentTileLayer = L.tileLayer(dbOsmUrl, Object.assign(tileOptions, { attribution: '&copy; OpenStreetMap' })).addTo(globalFleetMap);
        }
    }

    function toggleTouchpadZoom() {
        isTouchpadZoomActive = !isTouchpadZoomActive;
        const btn = document.getElementById('dbBtnScrollZoom');
        if (isTouchpadZoomActive) {
            globalFleetMap.scrollWheelZoom.enable();
            btn.innerHTML = '<i class="fa-solid fa-unlock text-emerald-400"></i> <span class="hidden sm:inline">Zoom Touchpad: Aktif</span>';
            btn.className = 'px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-emerald-900/80 text-emerald-300 border border-emerald-500/50 shadow transition flex items-center gap-1.5';
        } else {
            globalFleetMap.scrollWheelZoom.disable();
            btn.innerHTML = '<i class="fa-solid fa-lock text-slate-400"></i> <span class="hidden sm:inline">Scroll: Halaman</span>';
            btn.className = 'px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition flex items-center gap-1.5';
        }
    }

    function zoomInMap() {
        if (globalFleetMap) globalFleetMap.zoomIn();
    }

    function zoomOutMap() {
        if (globalFleetMap) globalFleetMap.zoomOut();
    }

    function focusOnLiverpool() {
        if (globalFleetMap) {
            globalFleetMap.flyTo([53.465, -3.018], 7, { duration: 1.5 });
            if (liverpoolMarkerRef) {
                liverpoolMarkerRef.openPopup();
            }
        }
    }

    function focusOnPort(code) {
        if (globalFleetMap && portMarkersMap[code]) {
            const marker = portMarkersMap[code];
            globalFleetMap.flyTo(marker.getLatLng(), 7, { duration: 1.5 });
            marker.openPopup();
        }
    }

    function fitAllFleet() {
        if (globalFleetMap && fleetBounds) {
            globalFleetMap.fitBounds(fleetBounds, { padding: [40, 40], maxZoom: 5 });
        } else if (globalFleetMap) {
            globalFleetMap.setView([25, 20], 2.4);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Global Map (Touchpad-friendly: no scroll capture, smooth gestures, no repeated world)
        globalFleetMap = L.map('globalFleetMap', {
            zoomControl: false, // We use prominent custom buttons
            scrollWheelZoom: false, // Prevents touchpad scroll hijacking! Touchpad scrolls page smoothly!
            doubleClickZoom: true,
            touchZoom: true, // Native pinch-to-zoom on touchpads
            dragging: true,
            inertia: true,
            inertiaDeceleration: 3000,
            minZoom: 2.2,
            maxZoom: 18,
            worldCopyJump: false,
            maxBounds: [[-85, -180], [85, 180]],
            maxBoundsViscosity: 1.0
        }).setView([25, 20], 2.4);

        dbCurrentTileLayer = L.tileLayer(dbOsmUrl, {
            maxZoom: 18,
            minZoom: 2.2,
            noWrap: true, // Stops repeating world multiple times horizontally
            bounds: [[-85, -180], [85, 180]],
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(globalFleetMap);

        const allLatLngs = [];
        const rawLocations = @json($allLocations);
        const rawShipments = @json($fleetShipments);

        // 1. Plot Global Ports & Regional Hubs
        rawLocations.forEach(loc => {
            const isLiverpool = loc.code === 'GBLIV';
            const isOrigin = loc.code === 'IDJKT' || loc.code === 'SGSIN' || loc.code === 'CNSHA';

            const portIcon = L.divIcon({
                className: 'custom-map-icon',
                html: `
                    <div class="relative flex items-center justify-center cursor-pointer group" onclick="openDashboardRegionDrawer(${loc.id})">
                        <div class="absolute w-8 h-8 rounded-full ${isLiverpool ? 'bg-amber-400' : (isOrigin ? 'bg-emerald-400' : 'bg-blue-400')} sonar-pulse"></div>
                        <div class="relative w-8 h-8 rounded-full ${isLiverpool ? 'bg-indigo-950 border-2 border-amber-300' : (isOrigin ? 'bg-emerald-600 border-2 border-white' : 'bg-blue-600 border-2 border-white')} text-white flex items-center justify-center font-bold shadow-xl group-hover:scale-125 transition-transform">
                            <i class="fa-solid ${isLiverpool ? 'fa-anchor text-amber-300' : (isOrigin ? 'fa-warehouse' : 'fa-flag-checkered')} text-xs"></i>
                        </div>
                    </div>
                `,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });

            const marker = L.marker([loc.latitude, loc.longitude], { icon: portIcon }).addTo(globalFleetMap);
            marker.bindPopup(`
                <div class="p-3 text-slate-800 text-xs">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="font-bold ${isLiverpool ? 'text-amber-600' : 'text-blue-600'} uppercase text-[10px]">
                            ${isLiverpool ? 'UK Maritime Hub (Liverpool)' : 'Pelabuhan Maritim'}
                        </span>
                        <span class="font-mono text-[10px] bg-slate-100 px-1.5 py-0.5 rounded font-bold">${loc.code}</span>
                    </div>
                    <div class="font-bold text-sm text-slate-900">${loc.name}</div>
                    <div class="text-[11px] text-slate-500 mt-0.5">${loc.city}, ${loc.country}</div>
                    <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[10px] text-slate-400">Koordinat: ${loc.latitude.toFixed(2)}, ${loc.longitude.toFixed(2)}</span>
                        <button onclick="openDashboardRegionDrawer(${loc.id})" class="text-[10px] font-bold text-blue-600 hover:underline">Eksplorasi Wilayah &rarr;</button>
                    </div>
                </div>
            `);

            if (isLiverpool) {
                liverpoolMarkerRef = marker;
            }
            portMarkersMap[loc.code] = marker;

            allLatLngs.push([loc.latitude, loc.longitude]);
        });

        // 2. Plot Active Shipments & Voyage Corridors
        rawShipments.forEach(s => {
            if (s.origin && s.destination) {
                const isLiverpoolShipment = s.destination.code === 'GBLIV';
                const voyageCoords = [[s.origin.latitude, s.origin.longitude]];

                // If shipment has latest tracking event coords
                if (s.latest_tracking_event && s.latest_tracking_event.latitude && s.latest_tracking_event.longitude) {
                    voyageCoords.push([s.latest_tracking_event.latitude, s.latest_tracking_event.longitude]);

                    // Add live vessel pin
                    if (s.current_status === 'IN_TRANSIT') {
                        const shipIcon = L.divIcon({
                            className: 'custom-map-icon',
                            html: `
                                <div class="relative flex items-center justify-center cursor-pointer group">
                                    <div class="absolute w-10 h-10 rounded-full bg-amber-400 sonar-pulse"></div>
                                    <div class="relative w-8 h-8 rounded-xl bg-slate-950 border-2 border-amber-400 text-amber-400 flex items-center justify-center font-bold shadow-2xl group-hover:scale-125 transition-transform">
                                        <i class="fa-solid fa-ship text-xs"></i>
                                    </div>
                                </div>
                            `,
                            iconSize: [32, 32],
                            iconAnchor: [16, 16]
                        });

                        const vesselM = L.marker([s.latest_tracking_event.latitude, s.latest_tracking_event.longitude], { icon: shipIcon }).addTo(globalFleetMap);
                        vesselM.bindPopup(`
                            <div class="p-3 text-slate-800 text-xs">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <span class="font-bold text-amber-600 uppercase flex items-center gap-1">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span> Live Pelayaran
                                    </span>
                                    <span class="font-mono font-bold text-blue-600">${s.shipment_number}</span>
                                </div>
                                <div class="font-bold text-sm text-slate-900">${s.origin.city} &rarr; ${s.destination.city}</div>
                                <div class="text-[11px] text-slate-600 mt-1 truncate">Komoditas: ${(s.cargo_type || '').replace(/_/g, ' ')}</div>
                                <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[10px]">
                                    <span class="text-slate-400">${s.carrier ? s.carrier.name : '-'}</span>
                                    <a href="/shipments/${s.id}" class="font-bold text-blue-600 hover:underline">Detail Pelayaran &rarr;</a>
                                </div>
                            </div>
                        `);
                    }
                }

                voyageCoords.push([s.destination.latitude, s.destination.longitude]);

                // Draw Corridor Polyline
                L.polyline(voyageCoords, {
                    color: isLiverpoolShipment ? '#fbbf24' : '#38bdf8',
                    weight: isLiverpoolShipment ? 3.5 : 2,
                    opacity: isLiverpoolShipment ? 0.9 : 0.6,
                    dashArray: '6, 4'
                }).addTo(globalFleetMap);
            }
        });

        if (allLatLngs.length > 0) {
            fleetBounds = L.latLngBounds(allLatLngs);
        }

        // ==========================================
        // Chart.js Status & Exception Charts
        // ==========================================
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

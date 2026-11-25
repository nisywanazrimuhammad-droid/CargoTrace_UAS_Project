<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CargoTrace') }} - @yield('title', 'Shipment Visibility System')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">

    <!-- Tailwind CSS CDN for instant, zero-build execution -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        },
                        navy: {
                            800: '#0f172a',
                            900: '#020617',
                        }
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- Leaflet Maps CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <style>
        [x-cloak] { display: none !important; }
        .timeline-line::before {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            left: 1.25rem;
            width: 2px;
            background-color: #e2e8f0;
        }

        /* High-Definition Map & Nautical GIS Styling */
        .map-dark-mode .leaflet-tile-pane {
            filter: invert(100%) hue-rotate(180deg) brightness(92%) contrast(92%);
        }
        .leaflet-popup-content-wrapper {
            border-radius: 1rem !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.2) !important;
            padding: 0 !important;
            overflow: hidden !important;
            border: 1px solid rgba(226, 232, 240, 0.8) !important;
        }
        .leaflet-popup-content {
            margin: 0 !important;
            line-height: 1.4 !important;
        }
        .leaflet-popup-tip {
            box-shadow: none !important;
        }
        @keyframes sonarWave {
            0% { transform: scale(0.9); opacity: 1; }
            100% { transform: scale(2.4); opacity: 0; }
        }
        .sonar-pulse {
            animation: sonarWave 2s cubic-bezier(0, 0.2, 0.8, 1) infinite;
        }
    </style>
    @stack('styles')
</head>
<body class="h-full flex flex-col font-sans text-slate-800 antialiased">
    <div class="min-h-full flex flex-col">
        <!-- Top Navigation Bar -->
        <nav class="bg-slate-900 border-b border-slate-800 text-white sticky top-0 z-40 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex items-center space-x-6">
                        <!-- Brand -->
                        <a href="{{ route('dashboard') }}" class="flex items-center group">
                            <x-application-logo size="md" :withText="true" textColor="text-white" />
                        </a>

                        <!-- Navigation Links -->
                        <div class="hidden md:flex space-x-1 pl-4">
                            <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fa-solid fa-gauge-high mr-1.5 text-xs"></i> Dashboard
                            </a>
                            <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('shipments.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fa-solid fa-boxes-stacked mr-1.5 text-xs"></i> Shipments
                            </a>
                            <a href="{{ route('tracking.map') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('tracking.map') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fa-solid fa-earth-americas mr-1.5 text-xs text-sky-400"></i> Global Map
                            </a>

                            @if(auth()->user()->isAdmin())
                            <a href="{{ route('carriers.index') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('carriers.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fa-solid fa-truck-moving mr-1.5 text-xs"></i> Carriers
                            </a>
                            <a href="{{ route('locations.index') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('locations.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fa-solid fa-location-dot mr-1.5 text-xs"></i> Ports & Hubs
                            </a>
                            <a href="{{ route('audit-logs.index') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('audit-logs.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <i class="fa-solid fa-clipboard-list mr-1.5 text-xs"></i> Audit Logs
                            </a>
                            @endif
                        </div>
                    </div>

                    <!-- Right Top Bar Actions -->
                    <div class="flex items-center space-x-3">
                        <!-- Scenario Quick Indicator -->
                        @php
                            $activeScenario = \App\Models\SystemSetting::get('active_scenario', 'ALL');
                            $unreadCount = auth()->user()->userNotifications()->where('is_read', false)->count();
                        @endphp

                        @if(!auth()->user()->isCustomer())
                        <div class="hidden lg:flex items-center bg-slate-800 border border-slate-700/80 rounded-lg px-2.5 py-1 text-xs">
                            <span class="text-slate-400 mr-2"><i class="fa-solid fa-sliders text-blue-400"></i> Mode:</span>
                            <form action="{{ route('settings.scenario') }}" method="POST" class="inline">
                                @csrf
                                <select name="scenario" onchange="this.form.submit()" class="bg-transparent text-white font-medium text-xs focus:outline-none cursor-pointer">
                                    <option value="ALL" class="bg-slate-900" {{ $activeScenario === 'ALL' ? 'selected' : '' }}>All Scenarios</option>
                                    <option value="GROUP_A" class="bg-slate-900" {{ $activeScenario === 'GROUP_A' ? 'selected' : '' }}>Group A (SE Asia → EU | 12h)</option>
                                    <option value="GROUP_B" class="bg-slate-900" {{ $activeScenario === 'GROUP_B' ? 'selected' : '' }}>Group B (Asia → US | 18h)</option>
                                    <option value="GROUP_C" class="bg-slate-900" {{ $activeScenario === 'GROUP_C' ? 'selected' : '' }}>Group C (SE Asia → AU | 24h)</option>
                                </select>
                            </form>
                        </div>
                        @endif

                        <!-- In-app Notifications Bell -->
                        <a href="{{ route('notifications.index') }}" class="relative p-2 text-slate-300 hover:text-white hover:bg-slate-800 rounded-lg transition" title="Notifications">
                            <i class="fa-regular fa-bell text-base"></i>
                            @if($unreadCount > 0)
                            <span class="absolute top-1 right-1 w-4 h-4 bg-red-500 text-[10px] font-bold text-white rounded-full flex items-center justify-center animate-pulse">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                            @endif
                        </a>

                        <!-- User Profile Pill -->
                        <div class="flex items-center pl-2 space-x-3 border-l border-slate-800">
                            <div class="flex flex-col text-right hidden sm:block">
                                <span class="text-xs font-semibold text-white leading-tight">{{ auth()->user()->name }}</span>
                                <span class="text-[10px] uppercase font-bold tracking-wider {{ auth()->user()->isAdmin() ? 'text-amber-400' : (auth()->user()->isOperator() ? 'text-blue-400' : 'text-emerald-400') }}">
                                    {{ auth()->user()->role }}
                                </span>
                            </div>
                            
                            <!-- Role avatar -->
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white {{ auth()->user()->isAdmin() ? 'bg-amber-600' : (auth()->user()->isOperator() ? 'bg-blue-600' : 'bg-emerald-600') }}">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </div>

                            <!-- Logout form -->
                            <form action="{{ route('logout') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="p-2 text-slate-400 hover:text-red-400 hover:bg-slate-800 rounded-lg transition" title="Logout">
                                    <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Flash Notifications -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            @if(session('success'))
            <div class="flex items-center p-4 mb-4 text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl shadow-sm">
                <i class="fa-solid fa-circle-check text-emerald-500 mr-3 text-lg"></i>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
            @endif

            @if(session('warning'))
            <div class="flex items-center p-4 mb-4 text-amber-800 bg-amber-50 border border-amber-200 rounded-xl shadow-sm">
                <i class="fa-solid fa-triangle-exclamation text-amber-500 mr-3 text-lg"></i>
                <div class="text-sm font-medium">{{ session('warning') }}</div>
            </div>
            @endif

            @if(session('error'))
            <div class="flex items-center p-4 mb-4 text-rose-800 bg-rose-50 border border-rose-200 rounded-xl shadow-sm">
                <i class="fa-solid fa-circle-exclamation text-rose-500 mr-3 text-lg"></i>
                <div class="text-sm font-medium">{{ session('error') }}</div>
            </div>
            @endif

            @if($errors->any())
            <div class="p-4 mb-4 text-rose-800 bg-rose-50 border border-rose-200 rounded-xl shadow-sm">
                <div class="flex items-center font-semibold text-sm mb-1">
                    <i class="fa-solid fa-circle-xmark text-rose-500 mr-2 text-base"></i> Please fix the following errors:
                </div>
                <ul class="list-disc list-inside text-xs pl-2 space-y-1">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <!-- Main Body Content -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-4 mt-auto">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500 gap-2">
                <div class="flex items-center space-x-2">
                    <span class="font-semibold text-slate-700">CargoTrace</span>
                    <span>&bull; UAS Final Project (Web Programming 2)</span>
                    <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700 font-mono text-[10px]">Laravel v{{ app()->version() }}</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-mono text-[10px]">PHP v{{ PHP_VERSION }}</span>
                </div>
                <div>
                    Enterprise Shipment Visibility &amp; Tracking Platform
                </div>
            </div>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>

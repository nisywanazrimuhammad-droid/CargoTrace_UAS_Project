@props([
    'size' => 'md', // 'sm', 'md', 'lg', 'xl'
    'withText' => false,
    'textColor' => 'text-white'
])

@php
    $dimensions = match($size) {
        'sm' => 'w-7 h-7',
        'md' => 'w-10 h-10',
        'lg' => 'w-14 h-14',
        'xl' => 'w-20 h-20',
        default => 'w-10 h-10',
    };
@endphp

<div class="inline-flex items-center gap-3">
    <!-- Custom Vector Logo Mark -->
    <div class="{{ $dimensions }} relative flex-shrink-0 group">
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full drop-shadow-lg transform transition-transform duration-300 group-hover:scale-105">
            <defs>
                <!-- Outer Squircle Badge Gradient -->
                <linearGradient id="ctBadgeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#0f172a" />
                    <stop offset="50%" stop-color="#1e1b4b" />
                    <stop offset="100%" stop-color="#020617" />
                </linearGradient>

                <!-- Container Top Face Gradient -->
                <linearGradient id="ctTopFace" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#38bdf8" />
                    <stop offset="100%" stop-color="#0284c7" />
                </linearGradient>

                <!-- Container Left Face Gradient -->
                <linearGradient id="ctLeftFace" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#1d4ed8" />
                    <stop offset="100%" stop-color="#1e3a8a" />
                </linearGradient>

                <!-- Container Right Face Gradient -->
                <linearGradient id="ctRightFace" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#2563eb" />
                    <stop offset="100%" stop-color="#1d4ed8" />
                </linearGradient>

                <!-- Orbit Trace Gradient -->
                <linearGradient id="ctTraceGrad" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#06b6d4" stop-opacity="0.2" />
                    <stop offset="50%" stop-color="#38bdf8" stop-opacity="0.8" />
                    <stop offset="100%" stop-color="#60a5fa" stop-opacity="1" />
                </linearGradient>

                <!-- Beacon Glow -->
                <radialGradient id="ctBeaconGlow" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#34d399" stop-opacity="1" />
                    <stop offset="40%" stop-color="#10b981" stop-opacity="0.8" />
                    <stop offset="100%" stop-color="#059669" stop-opacity="0" />
                </radialGradient>

                <!-- Border Stroke Glow -->
                <linearGradient id="ctBorderGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#38bdf8" stop-opacity="0.6" />
                    <stop offset="50%" stop-color="#6366f1" stop-opacity="0.4" />
                    <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.2" />
                </linearGradient>
            </defs>

            <!-- Outer Rounded Squircle Badge -->
            <rect x="4" y="4" width="112" height="112" rx="28" fill="url(#ctBadgeGrad)" stroke="url(#ctBorderGrad)" stroke-width="2.5" />

            <!-- Subtle Radar / Latitude Grid Arcs -->
            <circle cx="60" cy="60" r="44" stroke="#38bdf8" stroke-opacity="0.12" stroke-width="1.5" stroke-dasharray="3 3" />
            <circle cx="60" cy="60" r="32" stroke="#38bdf8" stroke-opacity="0.15" stroke-width="1" />

            <!-- Isometric 3D Cargo Container Box -->
            <!-- Top Face -->
            <path d="M60 27L84 39L60 51L36 39L60 27Z" fill="url(#ctTopFace)" />
            <!-- Container Top Corrugation Lines -->
            <path d="M48 33L72 45M54 30L78 42M42 36L66 48" stroke="#bae6fd" stroke-width="1" stroke-linecap="round" stroke-opacity="0.6" />

            <!-- Left Face -->
            <path d="M36 39L60 51V79L36 67V39Z" fill="url(#ctLeftFace)" />
            <!-- Left Face Corrugation Grooves -->
            <path d="M42 45V70M48 48V73M54 51V76" stroke="#172554" stroke-width="1.5" stroke-linecap="round" stroke-opacity="0.5" />

            <!-- Right Face -->
            <path d="M60 51L84 39V67L60 79V51Z" fill="url(#ctRightFace)" />
            <!-- Right Face Corrugation Grooves -->
            <path d="M66 51V76M72 48V73M78 45V70" stroke="#1e3a8a" stroke-width="1.5" stroke-linecap="round" stroke-opacity="0.5" />

            <!-- Box Edge Highlights -->
            <path d="M60 27L84 39M60 27L36 39M60 51V79" stroke="#ffffff" stroke-width="1.2" stroke-opacity="0.4" />

            <!-- Orbital Global Trace Arc (Encircling Vector) -->
            <path d="M22 68C18 78 26 89 44 93C68 98 94 92 98 76C101 64 94 51 86 42" 
                stroke="url(#ctTraceGrad)" stroke-width="3" stroke-linecap="round" stroke-dasharray="4 2" />
            
            <!-- Secondary Forward Trace Line -->
            <path d="M30 78C45 92 78 94 96 74" stroke="#38bdf8" stroke-width="2" stroke-linecap="round" />

            <!-- Pulse Radar Wave at Beacon -->
            <circle cx="86" cy="42" r="10" fill="url(#ctBeaconGlow)" />
            
            <!-- Active GPS Waypoint Pin (Luminous Emerald & White) -->
            <circle cx="86" cy="42" r="5" fill="#10b981" stroke="#ffffff" stroke-width="2" />
            <circle cx="86" cy="42" r="2" fill="#ffffff" />

            <!-- Crosshair Target Ring around Beacon -->
            <path d="M86 33V36M86 48V51M77 42H80M92 42H95" stroke="#34d399" stroke-width="1.5" stroke-linecap="round" />
        </svg>
    </div>

    <!-- Optional Brand Typography -->
    @if($withText)
    <div class="flex flex-col">
        <div class="flex items-center gap-1.5 leading-none">
            <span class="font-black text-xl tracking-tight {{ $textColor }} font-sans uppercase">
                Cargo<span class="bg-gradient-to-r from-cyan-400 via-sky-300 to-blue-400 bg-clip-text text-transparent">Trace</span>
            </span>
            <span class="text-[10px] px-1.5 py-0.5 rounded-md font-mono font-bold bg-cyan-500/10 text-cyan-300 border border-cyan-500/30">
                PRO
            </span>
        </div>
        <span class="text-[10px] text-slate-400 font-medium tracking-wide uppercase mt-1">
            Global Visibility &bull; ETA Matrix
        </span>
    </div>
    @endif
</div>

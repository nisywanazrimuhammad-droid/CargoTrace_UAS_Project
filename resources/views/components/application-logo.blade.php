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
    <!-- Custom Agro-Food Logistics Vector Logo Mark -->
    <div class="{{ $dimensions }} relative flex-shrink-0 group">
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full drop-shadow-xl transform transition-transform duration-300 group-hover:scale-105">
            <defs>
                <!-- Outer Badge: Deep Agro-Navy Gradient -->
                <linearGradient id="agroBadgeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#062e24" />
                    <stop offset="50%" stop-color="#0f2537" />
                    <stop offset="100%" stop-color="#021410" />
                </linearGradient>

                <!-- Border Glow: Emerald & Gold -->
                <linearGradient id="agroBorderGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#34d399" stop-opacity="0.8" />
                    <stop offset="50%" stop-color="#fbbf24" stop-opacity="0.6" />
                    <stop offset="100%" stop-color="#059669" stop-opacity="0.3" />
                </linearGradient>

                <!-- Golden Grain Ear Gradient -->
                <linearGradient id="goldenGrain" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#d97706" />
                    <stop offset="50%" stop-color="#f59e0b" />
                    <stop offset="100%" stop-color="#fef08a" />
                </linearGradient>

                <!-- Fresh Produce Leaf Gradient -->
                <linearGradient id="freshLeaf" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#6ee7b7" />
                    <stop offset="50%" stop-color="#10b981" />
                    <stop offset="100%" stop-color="#047857" />
                </linearGradient>

                <!-- Food Cargo Container Top Face -->
                <linearGradient id="cargoTopAgro" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#34d399" />
                    <stop offset="100%" stop-color="#059669" />
                </linearGradient>

                <!-- Food Cargo Container Left Face -->
                <linearGradient id="cargoLeftAgro" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#064e3b" />
                    <stop offset="100%" stop-color="#022c22" />
                </linearGradient>

                <!-- Food Cargo Container Right Face -->
                <linearGradient id="cargoRightAgro" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#047857" />
                    <stop offset="100%" stop-color="#065f46" />
                </linearGradient>

                <!-- Tracking Orbit Vector Gradient -->
                <linearGradient id="agroTraceGrad" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#10b981" stop-opacity="0.2" />
                    <stop offset="50%" stop-color="#fbbf24" stop-opacity="0.8" />
                    <stop offset="100%" stop-color="#fef08a" stop-opacity="1" />
                </linearGradient>

                <!-- Harvest Sun / Beacon Glow -->
                <radialGradient id="harvestGlow" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#fbbf24" stop-opacity="1" />
                    <stop offset="50%" stop-color="#f59e0b" stop-opacity="0.8" />
                    <stop offset="100%" stop-color="#b45309" stop-opacity="0" />
                </radialGradient>
            </defs>

            <!-- Outer Rounded Squircle Badge -->
            <rect x="4" y="4" width="112" height="112" rx="28" fill="url(#agroBadgeGrad)" stroke="url(#agroBorderGrad)" stroke-width="2.5" />

            <!-- Circular Lat/Long Globe Grid -->
            <circle cx="60" cy="60" r="45" stroke="#34d399" stroke-opacity="0.1" stroke-width="1.2" stroke-dasharray="3 3" />
            <circle cx="60" cy="60" r="32" stroke="#fbbf24" stroke-opacity="0.12" stroke-width="1" />

            <!-- Left Arc: Golden Ear of Rice / Grain Bulir Padi -->
            <!-- Stem -->
            <path d="M24 88C28 72 34 52 46 36" stroke="url(#goldenGrain)" stroke-width="2.2" stroke-linecap="round" />
            <!-- Grain Grains (Bulir Padi Mas Hasil Bumi) -->
            <path d="M27 82C23 78 26 73 31 75C34 76 34 81 27 82Z" fill="url(#goldenGrain)" />
            <path d="M30 72C25 68 28 62 34 64C37 66 37 71 30 72Z" fill="url(#goldenGrain)" />
            <path d="M34 61C29 57 32 51 38 53C41 55 41 60 34 61Z" fill="url(#goldenGrain)" />
            <path d="M40 50C36 45 39 39 45 42C48 43 47 49 40 50Z" fill="url(#goldenGrain)" />
            <path d="M46 39C43 33 48 29 52 32C55 35 53 40 46 39Z" fill="url(#goldenGrain)" />

            <!-- Fresh Food Sprout Leaf (Daun Tunas Hijau Segar) -->
            <path d="M25 86C20 82 18 72 24 66C29 62 35 68 31 77C29 81 26 84 25 86Z" fill="url(#freshLeaf)" opacity="0.9" />

            <!-- Center: 3D Food Cargo Container (Kontainer Pangan Rantai Dingin / Lumbung) -->
            <!-- Top Face -->
            <path d="M64 34L88 46L64 58L40 46L64 34Z" fill="url(#cargoTopAgro)" />
            <!-- Container Rib Highlights -->
            <path d="M52 40L76 52M58 37L82 49M46 43L70 55" stroke="#d1fae5" stroke-width="1.2" stroke-linecap="round" stroke-opacity="0.7" />

            <!-- Left Face -->
            <path d="M40 46L64 58V85L40 73V46Z" fill="url(#cargoLeftAgro)" />
            <!-- Left Face Grooves -->
            <path d="M46 51V76M52 54V79M58 57V82" stroke="#022c22" stroke-width="1.6" stroke-linecap="round" />

            <!-- Right Face -->
            <path d="M64 58L88 46V73L64 85V58Z" fill="url(#cargoRightAgro)" />
            <!-- Right Face Grooves -->
            <path d="M70 57V82M76 54V79M82 51V76" stroke="#064e3b" stroke-width="1.6" stroke-linecap="round" />

            <!-- Container Edge Highlights -->
            <path d="M64 34L88 46M64 34L40 46M64 58V85" stroke="#a7f3d0" stroke-width="1.2" stroke-opacity="0.5" />

            <!-- Dynamic Global Agro-Trace Line (Lintasan Distribusi Pangan) -->
            <path d="M26 82C32 94 56 100 78 95C96 90 102 78 100 64C98 52 92 42 86 36" 
                stroke="url(#agroTraceGrad)" stroke-width="3.2" stroke-linecap="round" stroke-dasharray="4 2" />

            <!-- Secondary Flow Arc -->
            <path d="M38 88C52 96 74 96 90 85" stroke="#34d399" stroke-width="2" stroke-linecap="round" />

            <!-- Golden Beacon Sun Glow (Titik Koordinat Pangan) -->
            <circle cx="86" cy="36" r="11" fill="url(#harvestGlow)" />
            
            <!-- Luminous Waypoint Pin (Pusat Pelacakan Panen) -->
            <circle cx="86" cy="36" r="5.5" fill="#f59e0b" stroke="#ffffff" stroke-width="2" />
            <circle cx="86" cy="36" r="2" fill="#ffffff" />

            <!-- Target Crosshair on Beacon -->
            <path d="M86 26V30M86 42V46M76 36H80M92 36H96" stroke="#fef08a" stroke-width="1.6" stroke-linecap="round" />
        </svg>
    </div>

    <!-- Brand Typography: Agro-Food Logistics Theme -->
    @if($withText)
    <div class="flex flex-col">
        <div class="flex items-center gap-1.5 leading-none">
            <span class="font-black text-xl tracking-tight {{ $textColor }} font-sans uppercase">
                Cargo<span class="bg-gradient-to-r from-emerald-400 via-teal-300 to-amber-300 bg-clip-text text-transparent">Trace</span>
            </span>
            <span class="text-[9px] px-1.5 py-0.5 rounded-md font-mono font-bold bg-emerald-500/10 text-emerald-300 border border-emerald-500/30">
                AGRO
            </span>
        </div>
        <span class="text-[10px] text-emerald-400/90 font-medium tracking-wide uppercase mt-1 flex items-center gap-1">
            <i class="fa-solid fa-wheat-awn text-[10px] text-amber-400"></i> Logistik Pangan &bull; Hasil Bumi
        </span>
    </div>
    @endif
</div>

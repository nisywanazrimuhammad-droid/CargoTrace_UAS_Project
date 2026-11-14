@props([
    'size' => 'md', // 'sm', 'md', 'lg', 'xl', '2xl'
    'withText' => false,
    'textColor' => 'text-white'
])

@php
    $dimensions = match($size) {
        'sm' => 'w-8 h-8',
        'md' => 'w-11 h-11',
        'lg' => 'w-16 h-16',
        'xl' => 'w-24 h-24',
        '2xl' => 'w-32 h-32 sm:w-36 sm:h-36',
        default => 'w-11 h-11',
    };
@endphp

<div class="inline-flex items-center gap-3">
    <!-- Open & High-Definition Agro-Food Logistics Vector Logo Mark -->
    <div class="{{ $dimensions }} relative flex-shrink-0 group">
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full filter drop-shadow-[0_8px_24px_rgba(16,185,129,0.35)] transform transition-transform duration-300 group-hover:scale-105">
            <defs>
                <!-- Luminous Ambient Halo Backdrop (Transparent edges, never cut off or boxed in) -->
                <radialGradient id="agroAuraGlow" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#10b981" stop-opacity="0.28" />
                    <stop offset="45%" stop-color="#059669" stop-opacity="0.12" />
                    <stop offset="85%" stop-color="#047857" stop-opacity="0.04" />
                    <stop offset="100%" stop-color="#047857" stop-opacity="0" />
                </radialGradient>

                <!-- Golden Grain Ear Gradient (Rich, Vivid Harvest Gold) -->
                <linearGradient id="padiGold" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#b45309" />
                    <stop offset="30%" stop-color="#d97706" />
                    <stop offset="60%" stop-color="#f59e0b" />
                    <stop offset="85%" stop-color="#fbbf24" />
                    <stop offset="100%" stop-color="#fef08a" />
                </linearGradient>

                <!-- Fresh Produce Leaf Gradient (Emerald to Mint) -->
                <linearGradient id="leafGreen" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#047857" />
                    <stop offset="40%" stop-color="#10b981" />
                    <stop offset="80%" stop-color="#34d399" />
                    <stop offset="100%" stop-color="#a7f3d0" />
                </linearGradient>

                <!-- 3D Cold-Chain Food Container Top Face -->
                <linearGradient id="containerTop" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#a7f3d0" />
                    <stop offset="40%" stop-color="#34d399" />
                    <stop offset="100%" stop-color="#10b981" />
                </linearGradient>

                <!-- 3D Container Left Face (Deep Emerald) -->
                <linearGradient id="containerLeft" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#059669" />
                    <stop offset="100%" stop-color="#064e3b" />
                </linearGradient>

                <!-- 3D Container Right Face (Vibrant Emerald) -->
                <linearGradient id="containerRight" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#10b981" />
                    <stop offset="100%" stop-color="#047857" />
                </linearGradient>

                <!-- Global Logistics Orbit Trail -->
                <linearGradient id="orbitGrad" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#34d399" stop-opacity="0.3" />
                    <stop offset="40%" stop-color="#fbbf24" stop-opacity="0.8" />
                    <stop offset="80%" stop-color="#fef08a" stop-opacity="1" />
                    <stop offset="100%" stop-color="#ffffff" stop-opacity="1" />
                </linearGradient>

                <!-- Beacon Sun Glow -->
                <radialGradient id="beaconGlow" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#fef08a" stop-opacity="1" />
                    <stop offset="35%" stop-color="#fbbf24" stop-opacity="0.85" />
                    <stop offset="70%" stop-color="#f59e0b" stop-opacity="0.4" />
                    <stop offset="100%" stop-color="#d97706" stop-opacity="0" />
                </radialGradient>

                <filter id="glowFilter" x="-20%" y="-20%" width="140%" height="140%">
                    <feDropShadow dx="0" dy="2" stdDeviation="2.5" flood-color="#fbbf24" flood-opacity="0.55"/>
                </filter>
            </defs>

            <!-- Soft Ambient Backlight Sphere -->
            <circle cx="60" cy="60" r="54" fill="url(#agroAuraGlow)" />

            <!-- Latitude / Longitude Navigation Rings -->
            <ellipse cx="60" cy="60" rx="48" ry="46" stroke="#34d399" stroke-opacity="0.25" stroke-width="1.2" stroke-dasharray="3 3" />
            <ellipse cx="60" cy="62" rx="42" ry="24" stroke="#fbbf24" stroke-opacity="0.2" stroke-width="1.2" />

            <!-- ============================================== -->
            <!-- 3D FOOD & AGRO CARGO CONTAINER (CENTER) -->
            <!-- ============================================== -->
            <g id="agroContainer">
                <!-- Top Roof Face -->
                <path d="M62 30L90 44L62 58L34 44L62 30Z" fill="url(#containerTop)" stroke="#ffffff" stroke-width="1.5" stroke-linejoin="round" />
                <!-- Top Roof Corrugation Lines -->
                <path d="M48 37L76 51M55 33.5L83 47.5M41 40.5L69 54.5" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" stroke-opacity="0.85" />

                <!-- Left Face (Shadowed) -->
                <path d="M34 44L62 58V86L34 72V44Z" fill="url(#containerLeft)" stroke="#34d399" stroke-width="1" stroke-opacity="0.5" stroke-linejoin="round" />
                <!-- Left Vertical Corrugation Ribs -->
                <path d="M41 49V75M48 52.5V78.5M55 56V82" stroke="#022c22" stroke-width="2.4" stroke-linecap="round" />
                <path d="M42 49.5V75.5M49 53V79M56 56.5V82.5" stroke="#34d399" stroke-width="1" stroke-linecap="round" stroke-opacity="0.6" />

                <!-- Right Face (Illuminated) -->
                <path d="M62 58L90 44V72L62 86V58Z" fill="url(#containerRight)" stroke="#6ee7b7" stroke-width="1" stroke-opacity="0.6" stroke-linejoin="round" />
                <!-- Right Vertical Corrugation Ribs -->
                <path d="M69 56V82M76 52.5V78.5M83 49V75" stroke="#064e3b" stroke-width="2.4" stroke-linecap="round" />
                <path d="M70 56V82M77 52.5V78.5M84 49V75" stroke="#a7f3d0" stroke-width="1" stroke-linecap="round" stroke-opacity="0.75" />

                <!-- Container 3D Corner Highlight Edges -->
                <path d="M62 30L90 44M62 30L34 44M62 58V86" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-opacity="0.95" />
            </g>

            <!-- ============================================== -->
            <!-- BULIR PADI EMAS / GOLDEN EAR OF RICE (LEFT) -->
            <!-- ============================================== -->
            <g id="bulirPadi" filter="url(#glowFilter)">
                <!-- Rice Plant Arching Stem -->
                <path d="M20 90C23 75 30 52 48 30" stroke="url(#padiGold)" stroke-width="3" stroke-linecap="round" />

                <!-- Individual Plump Golden Grains (Bulir Padi Bernas) -->
                <!-- Grain 1 (Bottom) -->
                <path d="M22 84C17 78 21 72 27 74C32 76 31 83 22 84Z" fill="url(#padiGold)" stroke="#fffbeb" stroke-width="0.8" />
                <path d="M27 74L31 71" stroke="#fef08a" stroke-width="1" stroke-linecap="round" />

                <!-- Grain 2 -->
                <path d="M25 72C19 66 24 59 31 61C36 63 35 71 25 72Z" fill="url(#padiGold)" stroke="#fffbeb" stroke-width="0.8" />
                <path d="M31 61L36 57" stroke="#fef08a" stroke-width="1" stroke-linecap="round" />

                <!-- Grain 3 -->
                <path d="M30 60C24 54 29 47 37 50C42 52 41 60 30 60Z" fill="url(#padiGold)" stroke="#fffbeb" stroke-width="0.8" />
                <path d="M37 50L43 45" stroke="#fef08a" stroke-width="1" stroke-linecap="round" />

                <!-- Grain 4 -->
                <path d="M37 48C31 42 37 35 44 38C49 40 48 48 37 48Z" fill="url(#padiGold)" stroke="#fffbeb" stroke-width="0.8" />
                <path d="M44 38L50 33" stroke="#fef08a" stroke-width="1" stroke-linecap="round" />

                <!-- Grain 5 (Top Arch) -->
                <path d="M45 37C41 30 48 24 54 28C59 31 56 39 45 37Z" fill="url(#padiGold)" stroke="#fffbeb" stroke-width="0.8" />
                <path d="M54 28L60 22" stroke="#fef08a" stroke-width="1.2" stroke-linecap="round" />
            </g>

            <!-- ============================================== -->
            <!-- DAUN TUNAS HIJAU SEGAR / FRESH SPROUT LEAF -->
            <!-- ============================================== -->
            <g id="freshLeaf">
                <path d="M21 90C14 84 12 70 20 62C27 57 35 65 30 78C28 84 23 88 21 90Z" fill="url(#leafGreen)" stroke="#ffffff" stroke-width="1.2" />
                <!-- Leaf Central Vein (Tulang Daun) -->
                <path d="M21 89C23 80 25 72 26 66" stroke="#ffffff" stroke-width="1.2" stroke-linecap="round" stroke-opacity="0.9" />
            </g>

            <!-- ============================================== -->
            <!-- GLOBAL LOGISTICS ORBIT & TRACKING BEACON -->
            <!-- ============================================== -->
            <g id="globalTracking">
                <!-- Sweeping Logistics Orbit -->
                <path d="M24 78C28 94 54 104 80 97C98 91 106 77 101 60C97 46 92 38 86 32" 
                    stroke="url(#orbitGrad)" stroke-width="3.6" stroke-linecap="round" stroke-dasharray="5 2.5" filter="url(#glowFilter)" />
                <path d="M36 88C52 98 76 98 92 85" stroke="#34d399" stroke-width="2" stroke-linecap="round" stroke-opacity="0.8" />

                <!-- Glowing Harvest Waypoint Pin (Beacon Emas) -->
                <circle cx="86" cy="32" r="14" fill="url(#beaconGlow)" />
                <circle cx="86" cy="32" r="6" fill="#fbbf24" stroke="#ffffff" stroke-width="2.5" />
                <circle cx="86" cy="32" r="2.2" fill="#ffffff" />
                <!-- Beacon Crosshair Target Reticle -->
                <path d="M86 20V25M86 39V44M74 32H79M93 32H98" stroke="#ffffff" stroke-width="2" stroke-linecap="round" />
            </g>
        </svg>
    </div>

    <!-- Brand Typography: Agro-Food Logistics Theme -->
    @if($withText)
    <div class="flex flex-col">
        <div class="flex items-center gap-1.5 leading-none">
            <span class="font-black text-xl tracking-tight {{ $textColor }} font-sans uppercase">
                Cargo<span class="bg-gradient-to-r from-emerald-400 via-teal-300 to-amber-300 bg-clip-text text-transparent">Trace</span>
            </span>
            <span class="text-[9px] px-1.5 py-0.5 rounded-md font-mono font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 shadow-sm">
                AGRO
            </span>
        </div>
        <span class="text-[10px] text-emerald-300/90 font-medium tracking-wide uppercase mt-1 flex items-center gap-1.5">
            <i class="fa-solid fa-wheat-awn text-[10px] text-amber-300"></i> Logistik Pangan &bull; Hasil Bumi
        </span>
    </div>
    @endif
</div>

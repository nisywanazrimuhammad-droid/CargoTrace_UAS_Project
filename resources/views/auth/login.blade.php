<!DOCTYPE html>
<html lang="en" class="min-h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CargoTrace - Sign In</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
</head>
<body class="min-h-screen flex flex-col items-center justify-center py-10 sm:py-14 px-4 sm:px-6 antialiased bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-slate-900 via-slate-950 to-black text-slate-100">
    <div class="max-w-md w-full my-auto">
        <!-- Logo & Title -->
        <div class="text-center mb-6">
            <!-- Open, Prominent & Unconfined Showcase for Logo -->
            <div class="relative flex justify-center mb-4">
                <!-- Soft Backlight Ambient Aura -->
                <div class="absolute -inset-6 bg-gradient-to-tr from-emerald-500/35 via-amber-400/25 to-teal-400/35 rounded-full blur-2xl opacity-90 pointer-events-none"></div>
                <!-- Clean Floating Logo (No dark bounding box) -->
                <div class="relative p-2 transform hover:scale-105 transition-all duration-300">
                    <x-application-logo size="2xl" :withText="false" />
                </div>
            </div>

            <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight uppercase">
                Cargo<span class="bg-gradient-to-r from-emerald-400 via-teal-300 to-amber-300 bg-clip-text text-transparent">Trace</span>
            </h1>
            <p class="text-xs text-emerald-300/85 mt-1.5 font-medium flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-wheat-awn text-amber-400 text-xs"></i> Bahan Pokok Pangan &amp; Hasil Bumi &bull; Shipment Visibility Platform
            </p>
        </div>

        <!-- Card -->
        <div class="bg-slate-800 border border-slate-700/80 rounded-2xl p-6 sm:p-8 shadow-2xl backdrop-blur-sm">
            @if(session('success'))
            <div class="mb-4 p-3 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs rounded-lg">
                {{ session('success') }}
            </div>
            @endif

            @if(session('error'))
            <div class="mb-4 p-3 bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs rounded-lg">
                {{ session('error') }}
            </div>
            @endif

            @if($errors->any())
            <div class="mb-4 p-3 bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs rounded-lg">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <i class="fa-regular fa-envelope text-sm"></i>
                        </span>
                        <input type="email" id="email" name="email" value="{{ old('email', 'admin@cargotrace.com') }}" required 
                            class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-9 pr-3 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition" 
                            placeholder="name@company.com">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">Password</label>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" id="password" name="password" value="password123" required 
                            class="w-full bg-slate-900 border border-slate-700 rounded-xl pl-9 pr-3 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center text-xs text-slate-400 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded bg-slate-900 border-slate-700 text-blue-600 focus:ring-0 mr-2">
                        Remember me
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-semibold rounded-xl text-sm shadow-lg shadow-blue-500/25 transition">
                    Sign In
                </button>
            </form>

            <!-- Quick Demo Login Presets (For UAS Interview/Examiner) -->
            <div class="mt-6 pt-5 border-t border-slate-700/60">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5 text-center">
                    ⚡ Quick Demo Login (One-Click)
                </span>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" onclick="setRole('admin@cargotrace.com')" class="px-2 py-1.5 text-xs bg-slate-900 hover:bg-slate-700/70 border border-amber-500/40 text-amber-300 rounded-lg font-medium transition text-center">
                        <i class="fa-solid fa-shield-halved mr-1 text-[10px]"></i> Admin
                    </button>
                    <button type="button" onclick="setRole('operator@cargotrace.com')" class="px-2 py-1.5 text-xs bg-slate-900 hover:bg-slate-700/70 border border-blue-500/40 text-blue-300 rounded-lg font-medium transition text-center">
                        <i class="fa-solid fa-headset mr-1 text-[10px]"></i> Operator
                    </button>
                    <button type="button" onclick="setRole('customer@cargotrace.com')" class="px-2 py-1.5 text-xs bg-slate-900 hover:bg-slate-700/70 border border-emerald-500/40 text-emerald-300 rounded-lg font-medium transition text-center">
                        <i class="fa-solid fa-user mr-1 text-[10px]"></i> Customer
                    </button>
                </div>
            </div>

            <div class="mt-4 text-center">
                <a href="{{ route('register') }}" class="text-xs text-blue-400 hover:text-blue-300 transition">
                    Don't have an account? Register as Customer &rarr;
                </a>
            </div>
        </div>
    </div>

    <script>
        function setRole(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password123';
        }
    </script>
</body>
</html>

@extends('layouts.app')

@section('title', 'Ports & Strategic Hubs')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ports &amp; Strategic Hubs</h1>
            <p class="text-xs text-slate-500 mt-1">Global maritime seaports, air cargo hubs, and inland container depots</p>
        </div>
        @if(auth()->user()->isAdmin())
        <button onclick="document.getElementById('locationModal').classList.remove('hidden')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
            <i class="fa-solid fa-plus mr-1"></i> Add Port / Hub
        </button>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3 px-4">UN/LOCODE</th>
                    <th class="py-3 px-4">Name</th>
                    <th class="py-3 px-4">City / Country</th>
                    <th class="py-3 px-4">Type</th>
                    <th class="py-3 px-4">Coordinates (Lat, Lng)</th>
                    <th class="py-3 px-4">Voyages (Orig / Dest)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($locations as $loc)
                <tr class="hover:bg-slate-50/50">
                    <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $loc->code }}</td>
                    <td class="py-3 px-4 font-semibold text-slate-800">{{ $loc->name }}</td>
                    <td class="py-3 px-4 text-slate-600">{{ $loc->city }}, {{ $loc->country }}</td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                            {{ $loc->type }}
                        </span>
                    </td>
                    <td class="py-3 px-4 font-mono text-[11px] text-slate-500">
                        {{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}
                    </td>
                    <td class="py-3 px-4 text-slate-600 font-semibold">
                        {{ $loc->origin_shipments_count ?? 0 }} / {{ $loc->destination_shipments_count ?? 0 }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-8 text-center text-slate-400">No locations configured yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($locations->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $locations->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Add Location Modal -->
<div id="locationModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-base">Add Port or Logistics Hub</h3>
            <button onclick="document.getElementById('locationModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form action="{{ route('locations.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">UN/LOCODE (e.g. IDJKT, SGSIN, NLRTM)</label>
                <input type="text" name="code" required maxlength="20" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Facility Name</label>
                <input type="text" name="name" required placeholder="Port of Tanjung Priok" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">City</label>
                    <input type="text" name="city" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Country</label>
                    <input type="text" name="country" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Facility Type</label>
                <select name="type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    <option value="PORT">PORT (Maritime Seaport)</option>
                    <option value="AIRPORT">AIRPORT (Air Cargo Terminal)</option>
                    <option value="WAREHOUSE">WAREHOUSE (Distribution Center)</option>
                    <option value="HUB">HUB (Inland Container Depot)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Latitude</label>
                    <input type="number" step="0.000001" name="latitude" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Longitude</label>
                    <input type="number" step="0.000001" name="longitude" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('locationModal').classList.add('hidden')" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-xs font-semibold">Save Location</button>
            </div>
        </form>
    </div>
</div>
@endsection

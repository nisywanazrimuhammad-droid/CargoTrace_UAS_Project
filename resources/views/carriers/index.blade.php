@extends('layouts.app')

@section('title', 'Logistics Carriers')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Logistics Carriers</h1>
            <p class="text-xs text-slate-500 mt-1">Manage global shipping lines, air cargo operators, and freight forwarders</p>
        </div>
        @if(auth()->user()->isAdmin())
        <button onclick="document.getElementById('carrierModal').classList.remove('hidden')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
            <i class="fa-solid fa-plus mr-1"></i> Add Carrier
        </button>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3 px-4">Code</th>
                    <th class="py-3 px-4">Carrier Name</th>
                    <th class="py-3 px-4">Contact</th>
                    <th class="py-3 px-4">Active Voyages</th>
                    <th class="py-3 px-4">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($carriers as $carrier)
                <tr class="hover:bg-slate-50/50">
                    <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ $carrier->code }}</td>
                    <td class="py-3 px-4 font-semibold text-slate-800">{{ $carrier->name }}</td>
                    <td class="py-3 px-4 text-slate-500">
                        {{ $carrier->email ?? '-' }} &bull; {{ $carrier->phone ?? '-' }}
                    </td>
                    <td class="py-3 px-4 font-semibold text-slate-700">{{ $carrier->shipments_count ?? 0 }}</td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $carrier->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $carrier->is_active ? 'ACTIVE' : 'INACTIVE' }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-slate-400">No carriers registered yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($carriers->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $carriers->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Add Carrier Modal -->
<div id="carrierModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-base">Register Logistics Carrier</h3>
            <button onclick="document.getElementById('carrierModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form action="{{ route('carriers.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Carrier Code (e.g. MSK, CMA, ONE)</label>
                <input type="text" name="code" required maxlength="20" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Carrier Full Name</label>
                <input type="text" name="name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Email</label>
                <input type="email" name="email" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Phone</label>
                <input type="text" name="phone" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('carrierModal').classList.add('hidden')" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-xs font-semibold">Save Carrier</button>
            </div>
        </form>
    </div>
</div>
@endsection

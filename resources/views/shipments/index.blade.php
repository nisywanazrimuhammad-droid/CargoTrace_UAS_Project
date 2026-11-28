@extends('layouts.app')

@section('title', 'Shipments Directory')

@section('content')
<div class="space-y-6">
    <!-- Header with Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Shipments Directory</h1>
            <p class="text-xs text-slate-500 mt-1">Search, monitor and manage active and historical freight voyages</p>
        </div>
        @if(!auth()->user()->isCustomer())
        <a href="{{ route('shipments.create') }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
            <i class="fa-solid fa-plus mr-2"></i> Create Shipment
        </a>
        @endif
    </div>

    <!-- Filter & Search Panel -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 sm:p-5">
        <form action="{{ route('shipments.index') }}" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                <!-- Search -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Search Keyword</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Shipment #, Customer, Carrier..." 
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
                    <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">All Statuses</option>
                        @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $st)
                        <option value="{{ $st }}" {{ ($filters['status'] ?? '') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Group Scenario Filter -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Group Scenario</label>
                    <select name="group_scenario" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">All Groups</option>
                        <option value="GROUP_A" {{ ($filters['group_scenario'] ?? '') === 'GROUP_A' ? 'selected' : '' }}>Group A (SE Asia → EU | 12h)</option>
                        <option value="GROUP_B" {{ ($filters['group_scenario'] ?? '') === 'GROUP_B' ? 'selected' : '' }}>Group B (Asia → US | 18h)</option>
                        <option value="GROUP_C" {{ ($filters['group_scenario'] ?? '') === 'GROUP_C' ? 'selected' : '' }}>Group C (SE Asia → AU | 24h)</option>
                    </select>
                </div>

                <!-- Carrier Filter -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Carrier</label>
                    <select name="carrier_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">All Carriers</option>
                        @foreach($carriers as $c)
                        <option value="{{ $c->id }}" {{ ($filters['carrier_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->code }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Delay Filter -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Delay State</label>
                    <select name="is_delayed" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">All Schedules</option>
                        <option value="1" {{ ($filters['is_delayed'] ?? '') === '1' ? 'selected' : '' }}>Delayed Only</option>
                        <option value="0" {{ ($filters['is_delayed'] ?? '') === '0' ? 'selected' : '' }}>On-Time Only</option>
                    </select>
                </div>

                <!-- Origin Port -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Origin Port</label>
                    <select name="origin_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">Any Origin</option>
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ ($filters['origin_id'] ?? '') == $loc->id ? 'selected' : '' }}>{{ $loc->city }} ({{ $loc->code }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Destination Port -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Destination Port</label>
                    <select name="destination_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">Any Destination</option>
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ ($filters['destination_id'] ?? '') == $loc->id ? 'selected' : '' }}>{{ $loc->city }} ({{ $loc->code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <a href="{{ route('shipments.index') }}" class="text-xs text-slate-500 hover:text-slate-800 font-semibold transition">
                    Reset Filters
                </a>
                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                    <i class="fa-solid fa-filter mr-1"></i> Apply Filters
                </button>
            </div>
        </form>
    </div>

    <!-- Shipments Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                        <th class="py-3.5 px-4">Shipment #</th>
                        <th class="py-3.5 px-4">Customer</th>
                        <th class="py-3.5 px-4">Carrier &amp; Cargo</th>
                        <th class="py-3.5 px-4">Route (Origin &rarr; Dest)</th>
                        <th class="py-3.5 px-4">Departure &bull; Arrival</th>
                        <th class="py-3.5 px-4">Status &bull; Delay</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $shipment)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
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
                            <div class="font-medium text-slate-800">{{ $shipment->customer->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $shipment->customer->company_name ?? 'Individual' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800 flex items-center gap-1">
                                <i class="fa-solid fa-ship text-slate-400 text-[10px]"></i>
                                <span>{{ $shipment->carrier->name }}</span>
                            </div>
                            @php
                                $cargo = $shipment->cargo_type;
                                $cIcon = match(true) {
                                    str_contains($cargo, 'KOPI') => '☕',
                                    str_contains($cargo, 'BERAS') || str_contains($cargo, 'PADI') => '🌾',
                                    str_contains($cargo, 'JAGUNG') => '🌽',
                                    str_contains($cargo, 'SAWIT') || str_contains($cargo, 'CPO') => '🌴',
                                    str_contains($cargo, 'GANDUM') => '🌾',
                                    str_contains($cargo, 'KEDELAI') => '🫘',
                                    default => '📦'
                                };
                            @endphp
                            <div class="mt-1 flex items-center gap-1">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-sans font-medium bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <span>{{ $cIcon }}</span>
                                    <span>{{ str_replace('_', ' ', $shipment->cargo_type) }}</span>
                                </span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-0.5">
                                {{ number_format($shipment->weight, 0) }} kg &bull; {{ $shipment->volume }} cbm
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-medium text-slate-800 flex items-center gap-1.5">
                                <span>{{ $shipment->origin->city }}</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                <span>{{ $shipment->destination->city }}</span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-0.5">
                                {{ $shipment->origin->code }} &bull; {{ $shipment->destination->code }}
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-[11px]">
                            <div><span class="text-slate-400">Dep:</span> {{ $shipment->expected_departure->format('Y-m-d') }}</div>
                            <div><span class="text-slate-400">Arr:</span> {{ $shipment->expected_arrival->format('Y-m-d') }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            @php
                                $statusColors = [
                                    'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
                                    'BOOKED' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                                    'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                ];
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $statusColors[$shipment->current_status] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $shipment->current_status }}
                            </span>
                            @if($shipment->is_delayed)
                                <div class="text-[10px] font-bold text-rose-600 mt-1 flex items-center">
                                    <i class="fa-solid fa-circle-exclamation mr-1"></i> +{{ $shipment->delay_hours }}h Delay ({{ $shipment->delay_severity }})
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="flex items-center justify-end space-x-1">
                                <a href="{{ route('shipments.show', $shipment->id) }}" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Inspect & Track">
                                    <i class="fa-solid fa-eye text-sm"></i>
                                </a>

                                @if(!auth()->user()->isCustomer() && $shipment->current_status !== 'DELIVERED')
                                <a href="{{ route('shipments.edit', $shipment->id) }}" class="p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition" title="Edit">
                                    <i class="fa-solid fa-pen-to-square text-sm"></i>
                                </a>
                                @endif

                                @if(auth()->user()->isAdmin())
                                <form action="{{ route('shipments.destroy', $shipment->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete shipment {{ $shipment->shipment_number }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition" title="Delete">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-2xl mb-2 text-slate-300"></i>
                            <p class="font-medium">No shipments match your search criteria.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($shipments->hasPages())
        <div class="p-4 border-t border-slate-100 bg-slate-50/50">
            {{ $shipments->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

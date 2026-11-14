@extends('layouts.app')

@section('title', 'Create New Shipment')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Create Shipment Booking</h1>
            <p class="text-xs text-slate-500 mt-1">Initialize voyage with automated ETA calculations and group scenario rules</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            &larr; Back to List
        </a>
    </div>

    <form action="{{ route('shipments.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        @csrf

        <!-- Section 1: Customer & Logistics Partner -->
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">1. Voyage Stakeholders</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer / Shipper *</label>
                    <select name="customer_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">Select Customer</option>
                        @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                            {{ $cust->name }} ({{ $cust->company_name ?? 'Individual' }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Logistics Carrier *</label>
                    <select name="carrier_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">Select Carrier</option>
                        @foreach($carriers as $car)
                        <option value="{{ $car->id }}" {{ old('carrier_id') == $car->id ? 'selected' : '' }}>
                            {{ $car->name }} ({{ $car->code }})
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Section 2: Origin, Destination & Scenario -->
        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">2. Route &amp; Group Scenario (Slide 23)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Origin Port *</label>
                    <select name="origin_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">Select Origin</option>
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('origin_id') == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Destination Port *</label>
                    <select name="destination_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">Select Destination</option>
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ old('destination_id') == $loc->id ? 'selected' : '' }}>
                            {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Group Scenario</label>
                    <select name="group_scenario" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="">Standard (No preset)</option>
                        <option value="GROUP_A" {{ old('group_scenario') === 'GROUP_A' ? 'selected' : '' }}>Group A (SE Asia → EU | 12h threshold)</option>
                        <option value="GROUP_B" {{ old('group_scenario') === 'GROUP_B' ? 'selected' : '' }}>Group B (Asia → US | 18h threshold)</option>
                        <option value="GROUP_C" {{ old('group_scenario') === 'GROUP_C' ? 'selected' : '' }}>Group C (SE Asia → AU | 24h threshold)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Section 3: Cargo Details & Specifications -->
        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">3. Cargo Specifications</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Type *</label>
                    <select name="cargo_type" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="BIJI_KOPI_ARABIKA">BIJI KOPI ARABIKA &amp; ROBUSTA</option>
                        <option value="REMPAH_REMPAH">REMPAH-REMPAH (PALA, LADA, CENGKEH)</option>
                        <option value="BERAS_ORGANIK">BERAS &amp; SEREAL PANGAN POKOK</option>
                        <option value="HASIL_LAUT_BEKU">HASIL LAUT &amp; IKAN BEKU (COLD CHAIN REEFER)</option>
                        <option value="BUAH_TROPIS_SEGAR">BUAH TROPIS &amp; SAYUR SEGAR (CA REEFER)</option>
                        <option value="MINYAK_NABATI">MINYAK KELAPA SAWIT / NABATI PANGAN</option>
                        <option value="KAKAO_COKLAT">BIJI KAKAO / COKELAT FERMENTASI</option>
                        <option value="GULA_TEBU">GULA PASIR &amp; GULA TEBU KRISTAL</option>
                        <option value="KOMODITAS_PANGAN">KOMODITAS PANGAN LAINNYA</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Total Weight (KG) *</label>
                    <input type="number" step="0.1" name="weight" value="{{ old('weight', 12500) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Total Volume (CBM) *</label>
                    <input type="number" step="0.01" name="volume" value="{{ old('volume', 32.5) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
            </div>
        </div>

        <!-- Section 4: Schedule Dates -->
        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">4. Schedule &amp; ETA</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Departure *</label>
                    <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', now()->format('Y-m-d\TH:i')) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Arrival *</label>
                    <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', now()->addDays(14)->format('Y-m-d\TH:i')) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Estimated Arrival (ETA)</label>
                    <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', now()->addDays(14)->format('Y-m-d\TH:i')) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
            </div>
        </div>

        <!-- Section 5: Manifest Items -->
        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">5. Initial Manifest Item</h3>
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Description</label>
                    <input type="text" name="items[0][description]" value="{{ old('items.0.description', 'Biji Kopi Arabika Organik Grade 1 (Hermetic Bags)') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Quantity (Karung/Peti)</label>
                    <input type="number" name="items[0][quantity]" value="{{ old('items.0.quantity', 400) }}" min="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">HS Code</label>
                    <input type="text" name="items[0][hs_code]" value="{{ old('items.0.hs_code', '0901.11') }}" placeholder="0901.11" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
            </div>
        </div>

        <!-- Section 6: Notes -->
        <div class="pt-4 border-t border-slate-100">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Voyage Notes &amp; Handling Instructions</label>
            <textarea name="notes" rows="2" placeholder="Special handling, customs instructions, reefer temperature..." class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800">{{ old('notes') }}</textarea>
        </div>

        <!-- Submit Button -->
        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
            <a href="{{ route('shipments.index') }}" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                Cancel
            </a>
            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                Create &amp; Initialize Shipment
            </button>
        </div>
    </form>
</div>
@endsection

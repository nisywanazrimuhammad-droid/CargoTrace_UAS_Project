@extends('layouts.app')

@section('title', 'Edit Shipment ' . $shipment->shipment_number)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Shipment {{ $shipment->shipment_number }}</h1>
            <p class="text-xs text-slate-500 mt-1">Update operational parameters, schedule estimates, or route</p>
        </div>
        <a href="{{ route('shipments.show', $shipment->id) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            &larr; Back to Shipment
        </a>
    </div>

    <form action="{{ route('shipments.update', $shipment->id) }}" method="POST" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Carrier</label>
                <select name="carrier_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    @foreach($carriers as $car)
                    <option value="{{ $car->id }}" {{ $shipment->carrier_id == $car->id ? 'selected' : '' }}>{{ $car->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Group Scenario</label>
                <select name="group_scenario" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    <option value="">None</option>
                    <option value="GROUP_A" {{ $shipment->group_scenario === 'GROUP_A' ? 'selected' : '' }}>Group A (SE Asia → EU | 12h)</option>
                    <option value="GROUP_B" {{ $shipment->group_scenario === 'GROUP_B' ? 'selected' : '' }}>Group B (Asia → US | 18h)</option>
                    <option value="GROUP_C" {{ $shipment->group_scenario === 'GROUP_C' ? 'selected' : '' }}>Group C (SE Asia → AU | 24h)</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Type</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Weight (KG)</label>
                <input type="number" step="0.1" name="weight" value="{{ old('weight', $shipment->weight) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Volume (CBM)</label>
                <input type="number" step="0.01" name="volume" value="{{ old('volume', $shipment->volume) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Departure</label>
                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $shipment->expected_departure->format('Y-m-d\TH:i')) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Arrival</label>
                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $shipment->expected_arrival->format('Y-m-d\TH:i')) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Estimated Arrival (ETA)</label>
                <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Voyage Notes</label>
            <textarea name="notes" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs text-slate-800">{{ old('notes', $shipment->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-slate-100">
            <a href="{{ route('shipments.show', $shipment->id) }}" class="px-4 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">Cancel</a>
            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold shadow-sm">Save Changes</button>
        </div>
    </form>
</div>
@endsection

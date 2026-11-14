<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::withCount(['originShipments', 'destinationShipments'])->orderBy('name')->paginate(15);
        return view('locations.index', compact('locations'));
    }

    /**
     * Regional intelligence and facility details with live maritime weather.
     */
    public function details(int|string $id, \App\Services\ExternalApiService $weatherService): \Illuminate\Http\JsonResponse
    {
        $location = Location::where('id', $id)->orWhere('code', $id)->firstOrFail();

        // Get live weather via Open-Meteo
        $weather = $weatherService->getWeather($location->latitude, $location->longitude);

        // Get active shipments connected to this location
        $activeShipments = \App\Models\Shipment::with(['carrier', 'origin', 'destination'])
            ->where(function($q) use ($location) {
                $q->where('origin_id', $location->id)
                  ->orWhere('destination_id', $location->id)
                  ->orWhere('current_location_id', $location->id);
            })
            ->latest()
            ->take(5)
            ->get(['id', 'shipment_number', 'cargo_type', 'current_status', 'origin_id', 'destination_id', 'carrier_id', 'expected_arrival']);

        return response()->json([
            'status' => 'success',
            'location' => [
                'id' => $location->id,
                'code' => $location->code,
                'name' => $location->name,
                'city' => $location->city,
                'country' => $location->country,
                'country_code' => $location->country_code,
                'type' => $location->type,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'facilities' => $location->facilities,
                'commodities' => $location->commodities,
                'description' => $location->regional_description,
            ],
            'weather' => $weather,
            'active_shipments' => $activeShipments,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'type' => ['required', 'in:PORT,AIRPORT,WAREHOUSE,HUB'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $location = Location::create($validated);
        AuditService::log('CREATE_LOCATION', $location, null, $location->toArray(), Auth::user());

        return redirect()->route('locations.index')->with('success', "Location '{$location->name}' added successfully.");
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(): JsonResponse
    {
        $locations = Location::orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $locations,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only administrators can create locations.',
            ], 403);
        }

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
        AuditService::log('CREATE_LOCATION', $location, null, $location->toArray(), $user);

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }

    public function show(int|string $id, \App\Services\ExternalApiService $weatherService): JsonResponse
    {
        $location = Location::where('id', $id)->orWhere('code', $id)->firstOrFail();
        $weather = $weatherService->getWeather($location->latitude, $location->longitude);

        return response()->json([
            'success' => true,
            'data' => [
                'location' => $location,
                'facilities' => $location->facilities,
                'commodities' => $location->commodities,
                'regional_description' => $location->regional_description,
                'weather' => $weather,
            ],
        ], 200);
    }
}

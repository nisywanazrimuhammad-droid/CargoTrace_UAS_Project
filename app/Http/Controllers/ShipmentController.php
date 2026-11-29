<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\TransitionStatusRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExternalApiService;
use App\Services\MaritimeRoutingService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected ExternalApiService $externalApiService,
        protected MaritimeRoutingService $maritimeRoutingService
    ) {}

    /**
     * Display shipments listing with filters & pagination.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $filters = $request->only([
            'search', 'status', 'carrier_id', 'origin_id', 'destination_id',
            'is_delayed', 'group_scenario', 'date_from', 'date_to', 'sort_by', 'sort_direction'
        ]);

        $shipments = $this->shipmentService->getFilteredShipments($filters, $user, 10);
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations', 'filters'));
    }

    /**
     * Show form to create a new shipment.
     */
    public function create(): View
    {
        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations'));
    }

    /**
     * Store new shipment.
     */
    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), Auth::user());

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Shipment {$shipment->shipment_number} has been successfully created!");
    }

    /**
     * Show single shipment with map, timeline, and weather.
     */
    public function show(int $id): View
    {
        $user = Auth::user();
        $shipment = Shipment::with([
            'customer',
            'carrier',
            'origin',
            'destination',
            'currentLocation',
            'items',
            'trackingEvents.location',
            'trackingEvents.user',
            'exceptions.reporter',
            'exceptions.resolver',
        ])->findOrFail($id);

        // Authorization check for customer
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'Unauthorized: You may only view your own shipments.');
        }

        $timeline = $this->trackingService->getTimeline($shipment);

        // Get coordinates for live weather check (current position or origin)
        $weatherLat = $timeline['current_location']['latitude'] ?? $shipment->origin->latitude;
        $weatherLng = $timeline['current_location']['longitude'] ?? $shipment->origin->longitude;
        $weather = $this->externalApiService->getWeather($weatherLat, $weatherLng);

        $locations = Location::orderBy('name')->get();
        $maritimePolyline = $this->maritimeRoutingService->getShipmentPolyline($shipment);
        $isTransPacific = $this->maritimeRoutingService->isMultiSegmentPolyline($maritimePolyline)
            || $this->maritimeRoutingService->isTransPacificRoute($shipment->origin?->code, $shipment->destination?->code);

        return view('shipments.show', compact('shipment', 'timeline', 'weather', 'locations', 'maritimePolyline', 'isTransPacific'));
    }

    /**
     * Get JSON coordinate data for single shipment map route.
     * Enforces Customer ownership authorization (HTTP 403).
     */
    public function routeData(int $id): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();
        $shipment = Shipment::with([
            'customer',
            'carrier',
            'origin',
            'destination',
            'trackingEvents' => fn($q) => $q->orderBy('occurred_at', 'asc'),
        ])->findOrFail($id);

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Forbidden: You do not have access to view this shipment route.',
            ], 403);
        }

        $points = [];

        // 1. Origin
        if ($shipment->origin && is_numeric($shipment->origin->latitude) && is_numeric($shipment->origin->longitude)) {
            $points[] = [
                'type' => 'ORIGIN',
                'name' => $shipment->origin->name,
                'location_name' => "{$shipment->origin->name} ({$shipment->origin->city}, {$shipment->origin->country})",
                'latitude' => (float) $shipment->origin->latitude,
                'longitude' => (float) $shipment->origin->longitude,
                'status' => 'ORIGIN',
                'occurred_at' => $shipment->expected_departure?->toIso8601String(),
                'description' => "Pelabuhan Asal: {$shipment->origin->name}",
                'is_exception' => false,
            ];
        }

        // 2. Chronological Tracking Events
        foreach ($shipment->trackingEvents as $ev) {
            if (is_numeric($ev->latitude) && is_numeric($ev->longitude) &&
                $ev->latitude >= -90 && $ev->latitude <= 90 &&
                $ev->longitude >= -180 && $ev->longitude <= 180) {
                $points[] = [
                    'id' => $ev->id,
                    'type' => $ev->is_exception ? 'EXCEPTION' : 'TRACKING_EVENT',
                    'name' => $ev->location_name ?? 'Checkpoint Navigasi',
                    'location_name' => $ev->location_name ?? 'Checkpoint Navigasi',
                    'latitude' => (float) $ev->latitude,
                    'longitude' => (float) $ev->longitude,
                    'status' => $ev->status,
                    'occurred_at' => $ev->occurred_at?->toIso8601String(),
                    'description' => $ev->description,
                    'is_exception' => (bool) $ev->is_exception,
                ];
            }
        }

        // 3. Destination
        if ($shipment->destination && is_numeric($shipment->destination->latitude) && is_numeric($shipment->destination->longitude)) {
            $points[] = [
                'type' => 'DESTINATION',
                'name' => $shipment->destination->name,
                'location_name' => "{$shipment->destination->name} ({$shipment->destination->city}, {$shipment->destination->country})",
                'latitude' => (float) $shipment->destination->latitude,
                'longitude' => (float) $shipment->destination->longitude,
                'status' => 'DESTINATION',
                'occurred_at' => $shipment->expected_arrival?->toIso8601String(),
                'description' => "Pelabuhan Tujuan: {$shipment->destination->name}",
                'is_exception' => false,
            ];
        }

        // 4. Generate 100% water-bound maritime polyline via MaritimeRoutingService
        $polyline = $this->maritimeRoutingService->getShipmentPolyline($shipment);
        $isTransPacific = $this->maritimeRoutingService->isMultiSegmentPolyline($polyline)
            || $this->maritimeRoutingService->isTransPacificRoute($shipment->origin?->code, $shipment->destination?->code);

        return response()->json([
            'status' => 'success',
            'is_trans_pacific' => $isTransPacific,
            'shipment' => [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->current_status,
                'cargo_type' => str_replace('_', ' ', $shipment->cargo_type),
                'carrier_name' => $shipment->carrier?->name ?? 'Unassigned',
                'group_scenario' => $shipment->group_scenario,
            ],
            'origin' => [
                'id' => $shipment->origin?->id,
                'name' => $shipment->origin?->name,
                'latitude' => (float) $shipment->origin?->latitude,
                'longitude' => (float) $shipment->origin?->longitude,
            ],
            'destination' => [
                'id' => $shipment->destination?->id,
                'name' => $shipment->destination?->name,
                'latitude' => (float) $shipment->destination?->latitude,
                'longitude' => (float) $shipment->destination?->longitude,
            ],
            'coordinates' => $polyline,
            'waypoints' => $points,
            'points' => $points,
            'polyline' => $polyline,
        ], 200);
    }

    /**
     * Show edit form.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $shipment = Shipment::with('items')->findOrFail($id);

        if ($shipment->current_status === Shipment::STATUS_DELIVERED) {
            return redirect()->route('shipments.show', $id)
                ->with('error', 'Delivered shipments are in terminal state and cannot be modified.');
        }

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.edit', compact('shipment', 'carriers', 'locations'));
    }

    /**
     * Update shipment.
     */
    public function update(UpdateShipmentRequest $request, int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);
        $this->shipmentService->updateShipment($shipment, $request->validated(), Auth::user());

        return redirect()->route('shipments.show', $id)
            ->with('success', 'Shipment details successfully updated.');
    }

    /**
     * Execute status lifecycle transition.
     */
    public function transition(TransitionStatusRequest $request, int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);

        try {
            $this->shipmentService->transitionStatus(
                $shipment,
                $request->status,
                $request->validated(),
                Auth::user()
            );

            return redirect()->route('shipments.show', $id)
                ->with('success', "Shipment status successfully transitioned to {$request->status}!");
        } catch (InvalidStatusTransitionException $e) {
            return redirect()->route('shipments.show', $id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Delete shipment (admin only).
     */
    public function destroy(int $id): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isAdmin()) {
            abort(403, 'Forbidden: Only administrators can delete shipments.');
        }

        $shipment = Shipment::findOrFail($id);
        $this->shipmentService->deleteShipment($shipment, $user);

        return redirect()->route('shipments.index')
            ->with('success', "Shipment {$shipment->shipment_number} was deleted successfully.");
    }
}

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
        protected ExternalApiService $externalApiService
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

        return view('shipments.show', compact('shipment', 'timeline', 'weather', 'locations'));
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

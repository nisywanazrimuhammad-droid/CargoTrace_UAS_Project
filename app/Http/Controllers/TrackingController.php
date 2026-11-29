<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\MaritimeRoutingService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService,
        protected MaritimeRoutingService $maritimeRoutingService
    ) {}

    /**
     * Add tracking event to a shipment.
     */
    public function store(StoreTrackingEventRequest $request, int $shipmentId): RedirectResponse
    {
        $shipment = Shipment::findOrFail($shipmentId);

        $this->trackingService->addEvent(
            $shipment,
            $request->validated(),
            Auth::user()
        );

        return redirect()->route('shipments.show', $shipmentId)
            ->with('success', 'Tracking event successfully added to timeline.');
    }

    /**
     * Display Global Fleet & Shipment Tracking Map (Pure Leaflet GIS).
     */
    public function globalMap(Request $request): View
    {
        $user = Auth::user();

        // Query accessible shipments scoped by role
        $query = Shipment::with(['origin', 'destination', 'carrier'])
            ->orderByDesc('updated_at');

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $shipments = $query->get();

        // Optional specific initial shipment focus
        $focusedShipmentId = $request->query('shipment_id');
        if ($focusedShipmentId && $user->isCustomer()) {
            $isOwned = $shipments->contains('id', (int) $focusedShipmentId);
            if (!$isOwned) {
                abort(403, 'Forbidden: You do not have access to view this shipment route.');
            }
        }

        return view('tracking.map', compact('shipments', 'focusedShipmentId'));
    }

    /**
     * JSON API providing map points and routes for the global map.
     * Strictly enforced with role-based authorization (Customer isolation).
     */
    public function globalMapData(Request $request): JsonResponse
    {
        $user = Auth::user();

        if ($request->filled('shipment_id')) {
            $shipmentId = (int) $request->query('shipment_id');
            $shipment = Shipment::with(['origin', 'destination', 'carrier', 'trackingEvents'])->findOrFail($shipmentId);

            if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Forbidden: You do not own this shipment.',
                ], 403);
            }

            $shipments = collect([$shipment]);
        } else {
            $query = Shipment::with(['origin', 'destination', 'carrier', 'trackingEvents'])
                ->orderByDesc('updated_at');

            if ($user->isCustomer()) {
                $query->where('customer_id', $user->id);
            }

            $shipments = $query->get();
        }

        $features = $shipments->map(function (Shipment $s) {
            $points = [];

            // 1. Origin
            if ($s->origin && is_numeric($s->origin->latitude) && is_numeric($s->origin->longitude)) {
                $points[] = [
                    'type' => 'ORIGIN',
                    'name' => $s->origin->name,
                    'city' => $s->origin->city,
                    'country' => $s->origin->country,
                    'latitude' => (float) $s->origin->latitude,
                    'longitude' => (float) $s->origin->longitude,
                    'status' => 'ORIGIN',
                    'occurred_at' => $s->expected_departure?->toIso8601String(),
                    'description' => "Pelabuhan Asal: {$s->origin->name} ({$s->origin->city}, {$s->origin->country})",
                    'is_exception' => false,
                ];
            }

            // 2. Tracking Events (ordered chronologically)
            foreach ($s->trackingEvents()->orderBy('occurred_at', 'asc')->get() as $ev) {
                if (is_numeric($ev->latitude) && is_numeric($ev->longitude) &&
                    $ev->latitude >= -90 && $ev->latitude <= 90 &&
                    $ev->longitude >= -180 && $ev->longitude <= 180) {
                    $points[] = [
                        'id' => $ev->id,
                        'type' => $ev->is_exception ? 'EXCEPTION' : 'TRACKING_EVENT',
                        'name' => $ev->location_name ?? 'Checkpoint Navigasi',
                        'city' => null,
                        'country' => null,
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
            if ($s->destination && is_numeric($s->destination->latitude) && is_numeric($s->destination->longitude)) {
                $points[] = [
                    'type' => 'DESTINATION',
                    'name' => $s->destination->name,
                    'city' => $s->destination->city,
                    'country' => $s->destination->country,
                    'latitude' => (float) $s->destination->latitude,
                    'longitude' => (float) $s->destination->longitude,
                    'status' => 'DESTINATION',
                    'occurred_at' => $s->expected_arrival?->toIso8601String(),
                    'description' => "Pelabuhan Tujuan: {$s->destination->name} ({$s->destination->city}, {$s->destination->country})",
                    'is_exception' => false,
                ];
            }

            // 4. Generate 100% water-bound maritime polyline via MaritimeRoutingService
            $polyline = $this->maritimeRoutingService->getShipmentPolyline($s);
            $isTransPacific = $this->maritimeRoutingService->isMultiSegmentPolyline($polyline)
                || $this->maritimeRoutingService->isTransPacificRoute($s->origin?->code, $s->destination?->code);

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'current_status' => $s->current_status,
                'cargo_type' => str_replace('_', ' ', $s->cargo_type),
                'carrier_name' => $s->carrier?->name ?? 'Unassigned',
                'group_scenario' => $s->group_scenario,
                'is_trans_pacific' => $isTransPacific,
                'points' => $points,
                'polyline' => $polyline,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $features,
        ], 200);
    }
}

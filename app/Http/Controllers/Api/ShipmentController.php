<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\TransitionStatusRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * List shipments with filters, search, and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $filters = $request->only([
            'search', 'status', 'carrier_id', 'origin_id', 'destination_id',
            'is_delayed', 'group_scenario', 'date_from', 'date_to', 'sort_by', 'sort_direction'
        ]);

        $perPage = (int)$request->query('per_page', 15);
        $shipments = $this->shipmentService->getFilteredShipments($filters, $user, $perPage);

        return response()->json([
            'success' => true,
            'data' => $shipments->items(),
            'meta' => [
                'current_page' => $shipments->currentPage(),
                'per_page' => $shipments->perPage(),
                'total' => $shipments->total(),
                'last_page' => $shipments->lastPage(),
            ],
        ], 200);
    }

    /**
     * Store new shipment.
     */
    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $user = $request->user();
        $shipment = $this->shipmentService->createShipment($request->validated(), $user);

        return response()->json([
            'success' => true,
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
        ], 201);
    }

    /**
     * Get shipment details with full relation graph.
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        $shipment = is_numeric($id) 
            ? Shipment::find($id) 
            : Shipment::where('shipment_number', $id)->first();

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment '{$id}' not found.",
            ], 404);
        }

        // Authorization check
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: You do not own this shipment.',
            ], 403);
        }

        $shipment->load([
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
        ]);

        return response()->json([
            'success' => true,
            'data' => $shipment,
        ], 200);
    }

    /**
     * Update shipment.
     */
    public function update(UpdateShipmentRequest $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment not found.",
            ], 404);
        }

        $updated = $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ], 200);
    }

    /**
     * Transition shipment status through lifecycle rules.
     */
    public function transition(TransitionStatusRequest $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment not found.",
            ], 404);
        }

        $user = $request->user();
        $validated = $request->validated();

        $shipment = $this->shipmentService->transitionStatus(
            $shipment,
            $validated['status'],
            $validated,
            $user
        );

        return response()->json([
            'success' => true,
            'message' => "Shipment status successfully transitioned to {$shipment->current_status}.",
            'data' => $shipment,
        ], 200);
    }

    /**
     * Delete shipment.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only administrators can delete shipments.',
            ], 403);
        }

        $shipment = Shipment::find($id);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => "Shipment not found.",
            ], 404);
        }

        $this->shipmentService->deleteShipment($shipment, $user);

        return response()->json([
            'success' => true,
            'message' => "Shipment deleted successfully.",
        ], 200);
    }
}

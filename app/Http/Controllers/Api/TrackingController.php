<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

    /**
     * Get tracking history and timeline for a shipment.
     */
    public function index(Request $request, int|string $id): JsonResponse
    {
        $user = $request->user();
        $shipment = is_numeric($id) 
            ? Shipment::find($id) 
            : Shipment::where('shipment_number', $id)->first();

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: You do not own this shipment.',
            ], 403);
        }

        $timeline = $this->trackingService->getTimeline($shipment);

        return response()->json([
            'success' => true,
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'data' => $timeline,
        ], 200);
    }

    /**
     * Add tracking event.
     */
    public function store(StoreTrackingEventRequest $request, int|string $id): JsonResponse
    {
        $shipment = is_numeric($id) 
            ? Shipment::find($id) 
            : Shipment::where('shipment_number', $id)->first();

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Tracking event recorded successfully.',
            'data' => $event,
        ], 201);
    }
}

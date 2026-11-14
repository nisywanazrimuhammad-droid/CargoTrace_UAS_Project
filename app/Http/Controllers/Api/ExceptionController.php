<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentExceptionRequest;
use App\Http\Requests\UpdateShipmentExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    /**
     * Get all exceptions for a shipment.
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
                'message' => 'Forbidden.',
            ], 403);
        }

        $exceptions = $shipment->exceptions()->with('reporter', 'resolver')->get();

        return response()->json([
            'success' => true,
            'shipment_number' => $shipment->shipment_number,
            'data' => $exceptions,
        ], 200);
    }

    /**
     * Report a new exception.
     */
    public function store(StoreShipmentExceptionRequest $request, int|string $id): JsonResponse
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
                'message' => 'Forbidden: You can only report incidents on your own shipments.',
            ], 403);
        }

        $exception = $this->exceptionService->reportException($shipment, $request->validated(), $user);

        return response()->json([
            'success' => true,
            'message' => 'Shipment incident/exception reported successfully.',
            'data' => $exception,
        ], 201);
    }

    /**
     * Update exception status (INVESTIGATING, RESOLVED).
     */
    public function update(UpdateShipmentExceptionRequest $request, int $id): JsonResponse
    {
        $exception = ShipmentException::find($id);

        if (!$exception) {
            return response()->json([
                'success' => false,
                'message' => 'Exception record not found.',
            ], 404);
        }

        $user = $request->user();
        $validated = $request->validated();

        $updated = $this->exceptionService->updateStatus(
            $exception,
            $validated['status'],
            $validated['resolution_notes'] ?? null,
            $user
        );

        return response()->json([
            'success' => true,
            'message' => "Exception status changed to {$updated->status}.",
            'data' => $updated,
        ], 200);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentExceptionRequest;
use App\Http\Requests\UpdateShipmentExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function store(StoreShipmentExceptionRequest $request, int $shipmentId): RedirectResponse
    {
        $user = Auth::user();
        $shipment = Shipment::findOrFail($shipmentId);

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'Forbidden.');
        }

        $this->exceptionService->reportException(
            $shipment,
            $request->validated(),
            $user
        );

        return redirect()->route('shipments.show', $shipmentId)
            ->with('warning', 'Shipment incident/exception reported and logged to timeline.');
    }

    public function update(UpdateShipmentExceptionRequest $request, int $id): RedirectResponse
    {
        $exception = ShipmentException::with('shipment')->findOrFail($id);
        $validated = $request->validated();

        $this->exceptionService->updateStatus(
            $exception,
            $validated['status'],
            $validated['resolution_notes'] ?? null,
            Auth::user()
        );

        return redirect()->route('shipments.show', $exception->shipment_id)
            ->with('success', "Exception status updated to {$validated['status']}.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class TrackingController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService
    ) {}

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
}

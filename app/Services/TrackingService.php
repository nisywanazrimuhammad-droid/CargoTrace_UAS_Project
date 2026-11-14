<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TrackingService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Add a historical tracking event to a shipment.
     */
    public function addEvent(Shipment $shipment, array $data, ?User $actor = null): TrackingEvent
    {
        $occurredAt = isset($data['occurred_at']) 
            ? Carbon::parse($data['occurred_at']) 
            : Carbon::now();

        $isException = (bool)($data['is_exception'] ?? false);

        $event = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'user_id' => $actor?->id,
            'location_id' => $data['location_id'] ?? null,
            'event_type' => $data['event_type'] ?? 'STATUS_UPDATE',
            'status' => $data['status'] ?? $shipment->current_status,
            'location_name' => $data['location_name'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'description' => $data['description'],
            'occurred_at' => $occurredAt,
            'is_exception' => $isException,
        ]);

        // If location is given, update shipment's current_location_id
        if (!empty($data['location_id'])) {
            $shipment->update(['current_location_id' => $data['location_id']]);
        }

        // Record audit
        AuditService::log('ADD_TRACKING_EVENT', $event, null, $event->toArray(), $actor);

        // Notify customer if it is an exception or milestone
        if ($isException) {
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Incident on Shipment {$shipment->shipment_number}",
                'message' => "An exception event occurred: {$event->description}",
                'type' => 'EXCEPTION_OPENED',
            ]);
        }

        return $event;
    }

    /**
     * Get chronologically ordered timeline split into standard events and exceptions.
     */
    public function getTimeline(Shipment $shipment): array
    {
        $allEvents = $shipment->trackingEvents()->with('user', 'location')->orderBy('occurred_at', 'asc')->get();

        $normalEvents = $allEvents->where('is_exception', false)->values();
        $exceptionEvents = $allEvents->where('is_exception', true)->values();

        $latestEvent = $allEvents->last();

        return [
            'all' => $allEvents,
            'milestones' => $normalEvents,
            'exceptions' => $exceptionEvents,
            'latest' => $latestEvent,
            'current_location' => [
                'name' => $latestEvent?->location_name ?? $shipment->currentLocation?->name ?? $shipment->origin?->name,
                'latitude' => $latestEvent?->latitude ?? $shipment->currentLocation?->latitude ?? $shipment->origin?->latitude,
                'longitude' => $latestEvent?->longitude ?? $shipment->currentLocation?->longitude ?? $shipment->origin?->longitude,
                'updated_at' => $latestEvent?->occurred_at ?? $shipment->created_at,
            ],
        ];
    }
}

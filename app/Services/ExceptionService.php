<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        protected EtaService $etaService,
        protected TrackingService $trackingService
    ) {}

    /**
     * Report a new shipment exception/incident.
     */
    public function reportException(Shipment $shipment, array $data, ?User $actor = null): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $reportedAt = !empty($data['reported_at']) 
                ? Carbon::parse($data['reported_at']) 
                : Carbon::now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'reported_by' => $actor?->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'description' => $data['description'],
                'reported_at' => $reportedAt,
            ]);

            // If additional delay hours are introduced by this incident
            if (!empty($data['delay_impact_hours']) && is_numeric($data['delay_impact_hours'])) {
                $additionalHours = (float)$data['delay_impact_hours'];
                $currentEta = $shipment->estimated_arrival ?? $shipment->expected_arrival;
                $newEta = Carbon::parse($currentEta)->addHours($additionalHours);
                $this->etaService->updateEta($shipment, $newEta, "Delay due to {$exception->exception_type}: {$exception->description}");
            }

            // Create tracking event marked as exception
            $this->trackingService->addEvent($shipment, [
                'event_type' => 'EXCEPTION',
                'status' => $shipment->current_status,
                'location_id' => $shipment->current_location_id,
                'location_name' => $data['location_name'] ?? $shipment->currentLocation?->name ?? 'En Route',
                'latitude' => $data['latitude'] ?? $shipment->currentLocation?->latitude,
                'longitude' => $data['longitude'] ?? $shipment->currentLocation?->longitude,
                'description' => "[{$exception->severity} EXCEPTION] {$exception->exception_type}: {$exception->description}",
                'occurred_at' => $reportedAt,
                'is_exception' => true,
            ], $actor);

            // Audit
            AuditService::log('REPORT_EXCEPTION', $exception, null, $exception->toArray(), $actor);

            return $exception->fresh(['reporter', 'shipment']);
        });
    }

    /**
     * Update exception status (OPEN -> INVESTIGATING -> RESOLVED).
     */
    public function updateStatus(
        ShipmentException $exception,
        string $newStatus,
        ?string $resolutionNotes = null,
        ?User $actor = null
    ): ShipmentException {
        return DB::transaction(function () use ($exception, $newStatus, $resolutionNotes, $actor) {
            $oldValues = $exception->toArray();

            $exception->status = $newStatus;

            if ($resolutionNotes) {
                $exception->resolution_notes = $resolutionNotes;
            }

            if ($newStatus === ShipmentException::STATUS_RESOLVED) {
                $exception->resolved_at = Carbon::now();
                $exception->resolved_by = $actor?->id;
            }

            $exception->save();

            // Create milestone event noting resolution
            $shipment = $exception->shipment;
            if ($newStatus === ShipmentException::STATUS_RESOLVED) {
                $this->trackingService->addEvent($shipment, [
                    'event_type' => 'CHECKPOINT',
                    'status' => $shipment->current_status,
                    'description' => "Incident Resolved ({$exception->exception_type}): {$resolutionNotes}",
                    'occurred_at' => Carbon::now(),
                    'is_exception' => false,
                ], $actor);

                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'title' => "Incident Resolved: {$shipment->shipment_number}",
                    'message' => "The exception ({$exception->exception_type}) has been resolved: {$resolutionNotes}",
                    'type' => 'EXCEPTION_RESOLVED',
                ]);
            }

            // Audit
            AuditService::log('UPDATE_EXCEPTION_STATUS', $exception, $oldValues, $exception->toArray(), $actor);

            return $exception->fresh(['reporter', 'resolver', 'shipment']);
        });
    }
}

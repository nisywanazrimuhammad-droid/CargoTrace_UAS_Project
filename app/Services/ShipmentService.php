<?php

namespace App\Services;

use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    public function __construct(
        protected EtaService $etaService,
        protected TrackingService $trackingService
    ) {}

    /**
     * Generate unique sequential shipment number (e.g. CT-2026-0001).
     */
    public function generateShipmentNumber(): string
    {
        $year = date('Y');
        $prefix = "CT-{$year}-";

        $last = Shipment::where('shipment_number', 'LIKE', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($last) {
            $lastNumber = (int)str_replace($prefix, '', $last->shipment_number);
            $next = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $next = '0001';
        }

        return "{$prefix}{$next}";
    }

    /**
     * Query shipments with filters and pagination.
     */
    public function getFilteredShipments(array $filters, User $user, int $perPage = 10): LengthAwarePaginator
    {
        $query = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'currentLocation', 'latestTrackingEvent', 'openExceptions'])
            ->forUser($user);

        // Search by shipment number
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('shipment_number', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', fn($c) => $c->where('name', 'LIKE', "%{$search}%"))
                  ->orWhereHas('carrier', fn($c) => $c->where('name', 'LIKE', "%{$search}%"));
            });
        }

        // Status filter
        if (!empty($filters['status'])) {
            $query->where('current_status', $filters['status']);
        }

        // Carrier filter
        if (!empty($filters['carrier_id'])) {
            $query->where('carrier_id', $filters['carrier_id']);
        }

        // Origin filter
        if (!empty($filters['origin_id'])) {
            $query->where('origin_id', $filters['origin_id']);
        }

        // Destination filter
        if (!empty($filters['destination_id'])) {
            $query->where('destination_id', $filters['destination_id']);
        }

        // Delay status filter
        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '') {
            $query->where('is_delayed', (bool)$filters['is_delayed']);
        }

        // Scenario filter
        if (!empty($filters['group_scenario'])) {
            $query->where('group_scenario', $filters['group_scenario']);
        }

        // Date range filter (expected departure or created_at)
        if (!empty($filters['date_from'])) {
            $query->whereDate('expected_departure', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('expected_departure', '<=', $filters['date_to']);
        }

        // Sorting
        $sortColumn = $filters['sort_by'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $allowedSorts = ['id', 'shipment_number', 'created_at', 'expected_departure', 'expected_arrival', 'current_status', 'delay_hours'];
        if (in_array($sortColumn, $allowedSorts, true)) {
            $query->orderBy($sortColumn, $sortDirection === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest();
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Create a new shipment.
     */
    public function createShipment(array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $shipmentNumber = $data['shipment_number'] ?? $this->generateShipmentNumber();

            $expectedDeparture = Carbon::parse($data['expected_departure']);
            $expectedArrival = Carbon::parse($data['expected_arrival']);
            $estimatedArrival = !empty($data['estimated_arrival']) 
                ? Carbon::parse($data['estimated_arrival']) 
                : $expectedArrival;

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_id' => $data['origin_id'],
                'destination_id' => $data['destination_id'],
                'current_location_id' => $data['origin_id'],
                'cargo_type' => $data['cargo_type'] ?? 'GENERAL_CARGO',
                'weight' => $data['weight'],
                'volume' => $data['volume'],
                'expected_departure' => $expectedDeparture,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'current_status' => Shipment::STATUS_CREATED,
                'group_scenario' => $data['group_scenario'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // Add cargo items if present
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (!empty($item['description'])) {
                        ShipmentItem::create([
                            'shipment_id' => $shipment->id,
                            'description' => $item['description'],
                            'quantity' => $item['quantity'] ?? 1,
                            'weight' => $item['weight'] ?? 0,
                            'volume' => $item['volume'] ?? 0,
                            'hs_code' => $item['hs_code'] ?? null,
                        ]);
                    }
                }
            }

            // Evaluate ETA & delay metrics
            $this->etaService->evaluateDelay($shipment);

            // Create initial milestone tracking event
            $this->trackingService->addEvent($shipment, [
                'event_type' => 'MILESTONE',
                'status' => Shipment::STATUS_CREATED,
                'location_id' => $shipment->origin_id,
                'location_name' => $shipment->origin?->name ?? 'Origin Port',
                'latitude' => $shipment->origin?->latitude,
                'longitude' => $shipment->origin?->longitude,
                'description' => 'Shipment booking created in CargoTrace system.',
                'occurred_at' => Carbon::now(),
                'is_exception' => false,
            ], $actor);

            // In-app notification
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Shipment {$shipment->shipment_number} Created",
                'message' => "Your shipment from {$shipment->origin?->name} to {$shipment->destination?->name} has been created.",
                'type' => 'STATUS_CHANGE',
            ]);

            // Audit
            AuditService::log('CREATE_SHIPMENT', $shipment, null, $shipment->toArray(), $actor);

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    /**
     * Strict lifecycle status transition.
     * Transitions allowed:
     * CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
     */
    public function transitionStatus(
        Shipment $shipment,
        string $newStatus,
        array $eventDetails = [],
        ?User $actor = null
    ): Shipment {
        $currentStatus = $shipment->current_status;

        // Terminal status check: DELIVERED cannot go backward
        if ($currentStatus === Shipment::STATUS_DELIVERED) {
            throw new InvalidStatusTransitionException(
                $currentStatus,
                $newStatus,
                "Shipment {$shipment->shipment_number} has already been DELIVERED (Terminal State). It cannot be modified or transitioned backward."
            );
        }

        // Allowed transitions validation
        if (!$shipment->canTransitionTo($newStatus)) {
            $allowed = implode(', ', Shipment::ALLOWED_TRANSITIONS[$currentStatus] ?? ['None']);
            throw new InvalidStatusTransitionException(
                $currentStatus,
                $newStatus,
                "Invalid status transition from '{$currentStatus}' to '{$newStatus}'. Allowed next status: [{$allowed}]."
            );
        }

        return DB::transaction(function () use ($shipment, $currentStatus, $newStatus, $eventDetails, $actor) {
            $oldValues = $shipment->toArray();

            $shipment->current_status = $newStatus;

            // Handle timestamps for operational statuses
            if ($newStatus === Shipment::STATUS_IN_TRANSIT && !$shipment->actual_departure) {
                $shipment->actual_departure = Carbon::now();
            }

            if ($newStatus === Shipment::STATUS_DELIVERED) {
                $shipment->actual_arrival = Carbon::now();
                $shipment->current_location_id = $shipment->destination_id;
            }

            if (!empty($eventDetails['location_id'])) {
                $shipment->current_location_id = $eventDetails['location_id'];
            }

            $shipment->save();

            // Auto-create tracking milestone
            $description = $eventDetails['description'] ?? "Shipment status updated to {$newStatus}.";
            $this->trackingService->addEvent($shipment, [
                'event_type' => 'STATUS_UPDATE',
                'status' => $newStatus,
                'location_id' => $eventDetails['location_id'] ?? $shipment->current_location_id,
                'location_name' => $eventDetails['location_name'] ?? null,
                'latitude' => $eventDetails['latitude'] ?? null,
                'longitude' => $eventDetails['longitude'] ?? null,
                'description' => $description,
                'occurred_at' => $eventDetails['occurred_at'] ?? Carbon::now(),
                'is_exception' => false,
            ], $actor);

            // Re-evaluate delay status
            $this->etaService->evaluateDelay($shipment);

            // In-app notification
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'title' => "Status Update: {$shipment->shipment_number}",
                'message' => "Shipment is now {$newStatus}. {$description}",
                'type' => 'STATUS_CHANGE',
            ]);

            // Audit
            AuditService::log('TRANSITION_STATUS', $shipment, $oldValues, $shipment->toArray(), $actor);

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'currentLocation', 'latestTrackingEvent']);
        });
    }

    /**
     * Update non-status shipment details.
     */
    public function updateShipment(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $oldValues = $shipment->toArray();

            $shipment->fill(array_diff_key($data, array_flip(['current_status', 'shipment_number'])));
            $shipment->save();

            if (!empty($data['estimated_arrival'])) {
                $this->etaService->updateEta($shipment, $data['estimated_arrival']);
            }

            AuditService::log('UPDATE_SHIPMENT', $shipment, $oldValues, $shipment->toArray(), $actor);

            return $shipment->fresh();
        });
    }

    /**
     * Delete shipment with role validation.
     */
    public function deleteShipment(Shipment $shipment, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($shipment, $actor) {
            $oldValues = $shipment->toArray();
            $deleted = $shipment->delete();
            AuditService::log('DELETE_SHIPMENT', $shipment, $oldValues, null, $actor);
            return $deleted;
        });
    }
}

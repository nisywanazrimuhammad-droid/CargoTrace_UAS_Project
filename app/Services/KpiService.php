<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class KpiService
{
    /**
     * Get comprehensive operational KPI metrics.
     */
    public function getMetrics(?User $user = null, ?string $scenario = null): array
    {
        $shipmentQuery = Shipment::query()->byScenario($scenario);
        if ($user && $user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $shipmentQuery)->count();
        $inTransitShipments = (clone $shipmentQuery)->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();
        $deliveredShipments = (clone $shipmentQuery)->where('current_status', Shipment::STATUS_DELIVERED)->count();
        $delayedShipments = (clone $shipmentQuery)->where('is_delayed', true)->count();
        
        // On-Time Delivery Rate (Delivered on time / Total delivered * 100)
        $deliveredOnTime = (clone $shipmentQuery)
            ->where('current_status', Shipment::STATUS_DELIVERED)
            ->where('delay_hours', '<=', 0)
            ->count();

        $onTimeDeliveryRate = $deliveredShipments > 0 
            ? round(($deliveredOnTime / $deliveredShipments) * 100, 1) 
            : 100.0;

        // Average Delay Duration across delayed shipments
        $avgDelayDuration = (clone $shipmentQuery)
            ->where('is_delayed', true)
            ->avg('delay_hours') ?? 0.0;

        // Exception metrics
        $exceptionQuery = ShipmentException::query();
        if ($scenario) {
            $exceptionQuery->whereHas('shipment', fn($s) => $s->where('group_scenario', $scenario));
        }
        if ($user && $user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', fn($s) => $s->where('customer_id', $user->id));
        }

        $openExceptions = (clone $exceptionQuery)->where('status', '!=', ShipmentException::STATUS_RESOLVED)->count();
        $resolvedExceptions = (clone $exceptionQuery)->where('status', ShipmentException::STATUS_RESOLVED)->count();

        // Average Exception Resolution Time in hours
        $resolvedItems = (clone $exceptionQuery)
            ->where('status', ShipmentException::STATUS_RESOLVED)
            ->whereNotNull('resolved_at')
            ->get();

        $totalResolutionHours = 0;
        foreach ($resolvedItems as $res) {
            $rep = Carbon::parse($res->reported_at);
            $done = Carbon::parse($res->resolved_at);
            $totalResolutionHours += $rep->diffInMinutes($done) / 60;
        }

        $avgResolutionHours = count($resolvedItems) > 0 
            ? round($totalResolutionHours / count($resolvedItems), 1) 
            : 0.0;

        // Status breakdown
        $statusBreakdown = (clone $shipmentQuery)
            ->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
            ->toArray();

        // Exceptions by type
        $exceptionsByType = (clone $exceptionQuery)
            ->select('exception_type', DB::raw('count(*) as count'))
            ->groupBy('exception_type')
            ->pluck('count', 'exception_type')
            ->toArray();

        // Shipments by scenario
        $scenarioBreakdown = (clone $shipmentQuery)
            ->select('group_scenario', DB::raw('count(*) as count'))
            ->groupBy('group_scenario')
            ->pluck('count', 'group_scenario')
            ->toArray();

        return [
            'total_shipments' => $totalShipments,
            'in_transit' => $inTransitShipments,
            'delivered' => $deliveredShipments,
            'delayed' => $delayedShipments,
            'open_exceptions' => $openExceptions,
            'resolved_exceptions' => $resolvedExceptions,
            // Slide 23 Group KPIs
            'on_time_delivery_rate' => $onTimeDeliveryRate, // Group A primary KPI
            'average_delay_duration' => round($avgDelayDuration, 1), // Group B primary KPI
            'average_resolution_hours' => $avgResolutionHours, // Group C primary KPI
            'status_breakdown' => $statusBreakdown,
            'exceptions_by_type' => $exceptionsByType,
            'scenario_breakdown' => $scenarioBreakdown,
        ];
    }
}

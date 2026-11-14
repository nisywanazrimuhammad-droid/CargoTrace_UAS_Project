<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use Carbon\Carbon;

class EtaService
{
    public const DEFAULT_THRESHOLDS = [
        'GROUP_A' => 12.0, // Southeast Asia -> Europe (12 hours)
        'GROUP_B' => 18.0, // Asia -> North America (18 hours)
        'GROUP_C' => 24.0, // Southeast Asia -> Australia (24 hours)
    ];

    /**
     * Get delay threshold for a shipment or scenario.
     */
    public function getThreshold(?string $scenario = null): float
    {
        // 1. Check custom threshold override in system settings
        $globalThreshold = SystemSetting::get('global_delay_threshold', null);
        if ($globalThreshold !== null && is_numeric($globalThreshold)) {
            return (float)$globalThreshold;
        }

        // 2. Scenario specific threshold
        if ($scenario && isset(self::DEFAULT_THRESHOLDS[$scenario])) {
            return self::DEFAULT_THRESHOLDS[$scenario];
        }

        // Default standard threshold
        return 12.0;
    }

    /**
     * Calculate delay hours between estimated arrival and expected arrival.
     */
    public function calculateDelayHours(Carbon|string $expectedArrival, Carbon|string|null $estimatedArrival): float
    {
        if (!$estimatedArrival) {
            return 0.0;
        }

        $expected = Carbon::parse($expectedArrival);
        $estimated = Carbon::parse($estimatedArrival);

        if ($estimated->gt($expected)) {
            $diffInMinutes = $expected->diffInMinutes($estimated);
            return round($diffInMinutes / 60, 2);
        }

        return 0.0;
    }

    /**
     * Determine delay severity based on slide 8 rules:
     * 0-6 hours: LOW
     * >6-24 hours: MEDIUM
     * >24 hours: HIGH
     */
    public function determineSeverity(float $delayHours): ?string
    {
        if ($delayHours <= 0) {
            return null;
        }

        if ($delayHours <= 6.0) {
            return 'LOW';
        }

        if ($delayHours <= 24.0) {
            return 'MEDIUM';
        }

        return 'HIGH';
    }

    /**
     * Evaluate and update delay fields on a shipment.
     */
    public function evaluateDelay(Shipment $shipment, ?string $reason = null): Shipment
    {
        $expected = $shipment->expected_arrival;
        $effectiveEstimated = $shipment->estimated_arrival ?? $expected;

        $delayHours = $this->calculateDelayHours($expected, $effectiveEstimated);
        $threshold = $this->getThreshold($shipment->group_scenario);

        $isDelayed = $delayHours > 0;
        $severity = $this->determineSeverity($delayHours);

        $shipment->delay_hours = $delayHours;
        $shipment->is_delayed = $isDelayed;
        $shipment->delay_severity = $severity;

        if ($reason) {
            $shipment->delay_reason = $reason;
        } elseif ($isDelayed && !$shipment->delay_reason) {
            $shipment->delay_reason = "ETA exceeds expected schedule by {$delayHours}h (Group Threshold: {$threshold}h)";
        } elseif (!$isDelayed) {
            $shipment->delay_reason = null;
        }

        $shipment->save();

        return $shipment;
    }

    /**
     * Update estimated arrival and re-evaluate delay.
     */
    public function updateEta(Shipment $shipment, Carbon|string $newEstimatedArrival, ?string $reason = null): Shipment
    {
        $shipment->estimated_arrival = Carbon::parse($newEstimatedArrival);
        return $this->evaluateDelay($shipment, $reason);
    }
}

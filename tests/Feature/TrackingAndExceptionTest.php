<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customer;
    protected Shipment $shipment;
    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->customer = User::factory()->create(['role' => 'customer']);

        $carrier = Carrier::create(['code' => 'ONE', 'name' => 'Ocean Network Express']);
        $origin = Location::create([
            'code' => 'CNSHA', 'name' => 'Shanghai', 'city' => 'Shanghai', 'country' => 'China',
            'type' => 'PORT', 'latitude' => 31.23, 'longitude' => 121.47,
        ]);
        $dest = Location::create([
            'code' => 'USLAX', 'name' => 'Los Angeles', 'city' => 'Los Angeles', 'country' => 'USA',
            'type' => 'PORT', 'latitude' => 33.74, 'longitude' => -118.26,
        ]);

        $this->location = $origin;

        $this->shipment = Shipment::create([
            'shipment_number' => 'CT-TRACK-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 10000,
            'volume' => 30,
            'expected_departure' => Carbon::now()->subDays(2),
            'expected_arrival' => Carbon::now()->addDays(8),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);
    }

    public function test_can_add_tracking_event_and_retrieve_timeline(): void
    {
        Sanctum::actingAs($this->operator);

        $response = $this->postJson("/api/shipments/{$this->shipment->id}/tracking", [
            'event_type' => 'CHECKPOINT',
            'status' => 'IN_TRANSIT',
            'location_name' => 'Pacific Ocean Waypoint Bravo',
            'latitude' => 34.2000,
            'longitude' => 170.5000,
            'description' => 'Normal maritime transit checkpoint reached.',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $this->shipment->id,
            'location_name' => 'Pacific Ocean Waypoint Bravo',
        ]);

        // Verify retrieval via timeline
        $timelineRes = $this->getJson("/api/shipments/{$this->shipment->id}/tracking");
        $timelineRes->assertStatus(200);
        $this->assertNotEmpty($timelineRes->json('data.all'));
    }

    public function test_can_report_and_resolve_exception(): void
    {
        Sanctum::actingAs($this->operator);

        // 1. Report WEATHER_DELAY
        $reportRes = $this->postJson("/api/shipments/{$this->shipment->id}/exceptions", [
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'HIGH',
            'description' => 'Tropical cyclone warning forcing route detour.',
            'delay_impact_hours' => 20,
        ]);

        $reportRes->assertStatus(201);
        $exceptionId = $reportRes->json('data.id');

        $this->assertDatabaseHas('shipment_exceptions', [
            'id' => $exceptionId,
            'status' => 'OPEN',
            'exception_type' => 'WEATHER_DELAY',
        ]);

        // Shipment should now be delayed
        $this->assertTrue($this->shipment->fresh()->is_delayed);
        $this->assertEquals(20.0, (float)$this->shipment->fresh()->delay_hours);

        // 2. Resolve Exception
        $resolveRes = $this->patchJson("/api/exceptions/{$exceptionId}", [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Storm bypassed safely; vessel resumed full cruising speed.',
        ]);

        $resolveRes->assertStatus(200);
        $this->assertDatabaseHas('shipment_exceptions', [
            'id' => $exceptionId,
            'status' => 'RESOLVED',
        ]);
        $this->assertNotNull($resolveRes->json('data.resolved_at'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->carrier = Carrier::create(['code' => 'MSK', 'name' => 'Maersk Line']);
        $this->origin = Location::create([
            'code' => 'IDJKT',
            'name' => 'Tanjung Priok',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'type' => 'PORT',
            'latitude' => -6.10,
            'longitude' => 106.88,
        ]);
        $this->destination = Location::create([
            'code' => 'NLRTM',
            'name' => 'Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'type' => 'PORT',
            'latitude' => 51.90,
            'longitude' => 4.46,
        ]);
    }

    public function test_valid_linear_lifecycle_transitions_succeed(): void
    {
        Sanctum::actingAs($this->operator);

        // 1. Create shipment (starts at CREATED)
        $shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-0001',
            'customer_id' => $this->operator->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 5000,
            'volume' => 15,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(10),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        $this->assertEquals(Shipment::STATUS_CREATED, $shipment->current_status);

        // 2. CREATED -> BOOKED
        $res1 = $this->postJson("/api/shipments/{$shipment->id}/transition", [
            'status' => Shipment::STATUS_BOOKED,
            'description' => 'Slot confirmed aboard vessel.',
        ]);
        $res1->assertStatus(200);
        $this->assertEquals(Shipment::STATUS_BOOKED, $shipment->fresh()->current_status);

        // 3. BOOKED -> PICKED_UP
        $res2 = $this->postJson("/api/shipments/{$shipment->id}/transition", [
            'status' => Shipment::STATUS_PICKED_UP,
            'description' => 'Container collected at yard.',
        ]);
        $res2->assertStatus(200);
        $this->assertEquals(Shipment::STATUS_PICKED_UP, $shipment->fresh()->current_status);

        // 4. PICKED_UP -> IN_TRANSIT
        $res3 = $this->postJson("/api/shipments/{$shipment->id}/transition", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'description' => 'Vessel has sailed.',
        ]);
        $res3->assertStatus(200);
        $this->assertEquals(Shipment::STATUS_IN_TRANSIT, $shipment->fresh()->current_status);

        // 5. IN_TRANSIT -> DELIVERED (Terminal State)
        $res4 = $this->postJson("/api/shipments/{$shipment->id}/transition", [
            'status' => Shipment::STATUS_DELIVERED,
            'description' => 'Cargo discharged and received at destination port.',
        ]);
        $res4->assertStatus(200);
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->fresh()->current_status);
        $this->assertNotNull($shipment->fresh()->actual_arrival);
    }

    public function test_skipping_stages_is_rejected_with_422(): void
    {
        Sanctum::actingAs($this->operator);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-0002',
            'customer_id' => $this->operator->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 5000,
            'volume' => 15,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(10),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        // Attempting to jump directly from CREATED to IN_TRANSIT
        $response = $this->postJson("/api/shipments/{$shipment->id}/transition", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'description' => 'Trying to skip BOOKED and PICKED_UP stages',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'error' => 'INVALID_STATUS_TRANSITION',
            'from_status' => 'CREATED',
            'to_status' => 'IN_TRANSIT',
        ]);
    }

    public function test_delivered_terminal_status_cannot_transition_backward(): void
    {
        Sanctum::actingAs($this->operator);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-0003',
            'customer_id' => $this->operator->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 5000,
            'volume' => 15,
            'expected_departure' => Carbon::now()->subDays(5),
            'expected_arrival' => Carbon::now()->subDays(1),
            'actual_arrival' => Carbon::now()->subDays(1),
            'current_status' => Shipment::STATUS_DELIVERED,
        ]);

        // Attempting to move backward from DELIVERED to IN_TRANSIT
        $response = $this->postJson("/api/shipments/{$shipment->id}/transition", [
            'status' => Shipment::STATUS_IN_TRANSIT,
            'description' => 'Attempting backward transition',
        ]);

        $response->assertStatus(422);
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->fresh()->current_status);
    }
}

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

class ShipmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer1;
    protected User $customer2;
    protected User $operator;
    protected User $admin;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer1 = User::factory()->create(['role' => 'customer']);
        $this->customer2 = User::factory()->create(['role' => 'customer']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->admin = User::factory()->create(['role' => 'admin']);

        $this->carrier = Carrier::create(['code' => 'CMA', 'name' => 'CMA CGM']);
        $this->origin = Location::create([
            'code' => 'SGSIN', 'name' => 'Singapore', 'city' => 'Singapore', 'country' => 'Singapore',
            'type' => 'PORT', 'latitude' => 1.26, 'longitude' => 103.84,
        ]);
        $this->destination = Location::create([
            'code' => 'DEHAM', 'name' => 'Hamburg', 'city' => 'Hamburg', 'country' => 'Germany',
            'type' => 'PORT', 'latitude' => 53.53, 'longitude' => 9.98,
        ]);
    }

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        $shipmentCustomer2 = Shipment::create([
            'shipment_number' => 'CT-SECRET-001',
            'customer_id' => $this->customer2->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 1000,
            'volume' => 5,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(5),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        // Acting as Customer 1
        Sanctum::actingAs($this->customer1);

        $response = $this->getJson("/api/shipments/{$shipmentCustomer2->id}");
        $response->assertStatus(403);
    }

    public function test_customer_can_view_their_own_shipment(): void
    {
        $shipmentCustomer1 = Shipment::create([
            'shipment_number' => 'CT-OWN-001',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 1000,
            'volume' => 5,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(5),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        Sanctum::actingAs($this->customer1);

        $response = $this->getJson("/api/shipments/{$shipmentCustomer1->id}");
        $response->assertStatus(200);
        $response->assertJsonPath('data.shipment_number', 'CT-OWN-001');
    }

    public function test_customer_cannot_create_shipments(): void
    {
        Sanctum::actingAs($this->customer1);

        $response = $this->postJson('/api/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 2000,
            'volume' => 10,
            'expected_departure' => Carbon::now()->toIso8601String(),
            'expected_arrival' => Carbon::now()->addDays(10)->toIso8601String(),
        ]);

        $response->assertStatus(403);
    }

    public function test_operator_can_create_shipments(): void
    {
        Sanctum::actingAs($this->operator);

        $response = $this->postJson('/api/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'ELECTRONICS',
            'weight' => 3500,
            'volume' => 12,
            'expected_departure' => Carbon::now()->toIso8601String(),
            'expected_arrival' => Carbon::now()->addDays(12)->toIso8601String(),
        ]);

        $response->assertStatus(201);
        $this->assertTrue($response->json('success'));
    }

    public function test_only_admin_can_delete_shipments(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CT-DELETE-001',
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'GENERAL_CARGO',
            'weight' => 1000,
            'volume' => 5,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(5),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        // Operator attempt should fail (403)
        Sanctum::actingAs($this->operator);
        $resOperator = $this->deleteJson("/api/shipments/{$shipment->id}");
        $resOperator->assertStatus(403);

        // Admin attempt should succeed (200)
        Sanctum::actingAs($this->admin);
        $resAdmin = $this->deleteJson("/api/shipments/{$shipment->id}");
        $resAdmin->assertStatus(200);
        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }
}

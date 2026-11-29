<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\MaritimeRoutingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaritimeRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected MaritimeRoutingService $routingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->routingService = app(MaritimeRoutingService::class);
    }

    public function test_all_eight_seeded_shipments_have_valid_polylines(): void
    {
        $shipments = Shipment::with(['origin', 'destination'])->orderBy('shipment_number')->get();
        $this->assertCount(8, $shipments);

        foreach ($shipments as $shipment) {
            $poly = $this->routingService->getShipmentPolyline($shipment);
            $this->assertNotEmpty($poly, "Polyline empty for {$shipment->shipment_number}");

            if ($this->routingService->isTransPacificRoute($shipment->origin?->code, $shipment->destination?->code)) {
                $this->assertTrue($this->routingService->isMultiSegmentPolyline($poly));
                $this->assertCount(2, $poly);
                $this->assertGreaterThan(10, count($poly[0]));
                $this->assertGreaterThan(10, count($poly[1]));
            } else {
                $this->assertGreaterThan(15, count($poly), "Too few points for {$shipment->shipment_number}");
            }
        }
    }

    public function test_all_110_directed_known_port_pairs_resolve_corridors(): void
    {
        $locations = Location::all();
        $this->assertCount(11, $locations);

        foreach ($locations as $orig) {
            foreach ($locations as $dest) {
                if ($orig->id === $dest->id) {
                    continue;
                }
                $corridor = $this->routingService->getCorridorBetweenPorts($orig->code, $dest->code, $orig, $dest);
                $this->assertGreaterThan(5, count($corridor), "Missing corridor {$orig->code} -> {$dest->code}");

                $first = $corridor[0];
                $last = end($corridor);
                $this->assertEqualsWithDelta($orig->latitude, $first[0], 0.05);
                $this->assertEqualsWithDelta($orig->longitude, $first[1], 0.05);
                $this->assertEqualsWithDelta($dest->latitude, $last[0], 0.05);
                $this->assertEqualsWithDelta($dest->longitude, $last[1], 0.05);
            }
        }
    }

    public function test_new_shipment_with_custom_ports_generates_automatic_maritime_route(): void
    {
        $operator = User::where('role', 'operator')->first();
        $customer = User::where('role', 'customer')->first();
        $carrier = Carrier::first();

        $surabaya = Location::create([
            'code' => 'IDSUB',
            'name' => 'Port of Tanjung Perak',
            'city' => 'Surabaya',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'type' => 'PORT',
            'latitude' => -7.2000,
            'longitude' => 112.7330,
        ]);

        $rotterdam = Location::where('code', 'NLRTM')->first();

        $response = $this->actingAs($operator)->post('/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $surabaya->id,
            'destination_id' => $rotterdam->id,
            'cargo_type' => 'BIJI_KOPI_ARABIKA',
            'weight' => 15000,
            'volume' => 40,
            'expected_departure' => now()->format('Y-m-d\TH:i'),
            'expected_arrival' => now()->addDays(22)->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect();
        $newShipment = Shipment::where('origin_id', $surabaya->id)->first();
        $this->assertNotNull($newShipment);

        $routeResp = $this->actingAs($operator)->getJson("/shipments/{$newShipment->id}/route-data");
        $routeResp->assertStatus(200);
        $polyline = $routeResp->json('polyline');
        $this->assertGreaterThan(50, count($polyline), 'Custom port automatic route must follow sea-lane graph, not straight line');
    }

    public function test_reverse_trans_pacific_route_splits_cleanly_at_antimeridian(): void
    {
        $shanghai = Location::where('code', 'CNSHA')->first();
        $la = Location::where('code', 'USLAX')->first();

        $corridor = $this->routingService->getCorridorBetweenPorts('USLAX', 'CNSHA', $la, $shanghai);
        $formatted = $this->routingService->formatTransPacificPolyline($corridor);

        $this->assertTrue($this->routingService->isMultiSegmentPolyline($formatted));
        $this->assertCount(2, $formatted);
        $seg1End = end($formatted[0]);
        $seg2Start = $formatted[1][0];
        $this->assertEquals(-180.0, $seg1End[1]);
        $this->assertEquals(180.0, $seg2Start[1]);
        $this->assertEqualsWithDelta($seg1End[0], $seg2Start[0], 0.01);
    }
}

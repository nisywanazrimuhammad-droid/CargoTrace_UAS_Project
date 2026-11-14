<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionalMapAndLiverpoolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_port_of_liverpool_is_seeded_with_regional_facilities(): void
    {
        $liverpool = Location::where('code', 'GBLIV')->first();

        $this->assertNotNull($liverpool);
        $this->assertEquals('Port of Liverpool (Royal Seaforth)', $liverpool->name);
        $this->assertEquals('Liverpool', $liverpool->city);
        $this->assertEquals('United Kingdom', $liverpool->country);
        $this->assertEquals('GB', $liverpool->country_code);
        $this->assertEquals(53.465, $liverpool->latitude);
        $this->assertEquals(-3.018, $liverpool->longitude);

        // Verify facilities and commodities accessors
        $this->assertNotEmpty($liverpool->facilities);
        $this->assertStringContainsString('Liverpool2', $liverpool->facilities[0]);
        $this->assertNotEmpty($liverpool->commodities);
        $this->assertNotEmpty($liverpool->regional_description);
    }

    public function test_shipment_to_liverpool_is_seeded_in_group_a(): void
    {
        $shipment = Shipment::where('shipment_number', 'CT-2026-0006')->with(['destination', 'trackingEvents'])->first();

        $this->assertNotNull($shipment);
        $this->assertEquals('GROUP_A', $shipment->group_scenario);
        $this->assertEquals('GBLIV', $shipment->destination->code);
        $this->assertEquals('KOPI_DAN_KAKAO_ORGANIK', $shipment->cargo_type);
        $this->assertGreaterThan(5, $shipment->trackingEvents->count());
    }

    public function test_regional_details_endpoint_returns_json_with_weather_and_facilities(): void
    {
        $user = User::where('role', 'admin')->first();
        $liverpool = Location::where('code', 'GBLIV')->first();

        $response = $this->actingAs($user)->getJson("/locations/{$liverpool->id}/details");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'location' => [
                'id',
                'code',
                'name',
                'city',
                'country',
                'facilities',
                'commodities',
                'description',
            ],
            'weather',
            'active_shipments',
        ]);
        $this->assertEquals('GBLIV', $response->json('location.code'));
    }

    public function test_dashboard_renders_with_global_fleet_map_and_liverpool(): void
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Global Maritime Fleet &amp; Regional Hub Explorer', false);
        $response->assertSee('Port of Liverpool', false);
        $response->assertSee('globalFleetMap', false);
    }
}

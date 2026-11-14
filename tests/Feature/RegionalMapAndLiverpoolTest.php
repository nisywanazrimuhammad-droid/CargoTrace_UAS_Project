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

    public function test_indonesian_ports_belawan_and_krueng_geukueh_are_seeded(): void
    {
        // 1. Pelabuhan Belawan (Medan)
        $belawan = Location::where('code', 'IDBLW')->first();
        $this->assertNotNull($belawan);
        $this->assertEquals('Pelabuhan Belawan', $belawan->name);
        $this->assertEquals('Medan', $belawan->city);
        $this->assertEquals('Indonesia', $belawan->country);
        $this->assertNotEmpty($belawan->facilities);
        $this->assertStringContainsString('BICT', $belawan->facilities[0]);
        $this->assertNotEmpty($belawan->commodities);
        $this->assertStringContainsString('Mandheling', $belawan->commodities[0]);

        // 2. Pelabuhan Krueng Geukueh (Aceh Utara / Lhokseumawe)
        $krueng = Location::where('code', 'IDKRG')->first();
        $this->assertNotNull($krueng);
        $this->assertEquals('Pelabuhan Krueng Geukueh', $krueng->name);
        $this->assertStringContainsString('Lhokseumawe', $krueng->city);
        $this->assertEquals('Indonesia', $krueng->country);
        $this->assertNotEmpty($krueng->facilities);
        $this->assertStringContainsString('Krueng Geukueh', $krueng->facilities[0]);
        $this->assertNotEmpty($krueng->commodities);
        $this->assertStringContainsString('Gayo', $krueng->commodities[0]);
    }

    public function test_shipments_from_sumatra_and_aceh_are_seeded(): void
    {
        // Belawan to Liverpool
        $s6 = Shipment::where('shipment_number', 'CT-2026-0006')->with(['origin', 'destination', 'trackingEvents'])->first();
        $this->assertNotNull($s6);
        $this->assertEquals('IDBLW', $s6->origin->code);
        $this->assertEquals('GBLIV', $s6->destination->code);
        $this->assertGreaterThan(5, $s6->trackingEvents->count());

        // Krueng Geukueh to Rotterdam
        $s7 = Shipment::where('shipment_number', 'CT-2026-0007')->with(['origin', 'destination', 'trackingEvents'])->first();
        $this->assertNotNull($s7);
        $this->assertEquals('IDKRG', $s7->origin->code);
        $this->assertEquals('NLRTM', $s7->destination->code);
        $this->assertGreaterThan(5, $s7->trackingEvents->count());
    }

    public function test_regional_details_endpoint_returns_json_with_weather_and_facilities(): void
    {
        $user = User::where('role', 'admin')->first();
        $belawan = Location::where('code', 'IDBLW')->first();

        $response = $this->actingAs($user)->getJson("/locations/{$belawan->id}/details");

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
        $this->assertEquals('IDBLW', $response->json('location.code'));
    }

    public function test_dashboard_does_not_contain_map_and_reverts_to_clean_overview(): void
    {
        $user = User::where('role', 'admin')->first();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        // Map is removed from dashboard
        $response->assertDontSee('globalFleetMap');
        $response->assertDontSee('Global Maritime Fleet &amp; Regional Hub Explorer', false);
        // Reverts to original clean KPI and Charts layout
        $response->assertSee('Operational Dashboard');
        $response->assertSee('statusChart');
        $response->assertSee('exceptionChart');
    }

    public function test_shipment_details_page_contains_interactive_shipment_map(): void
    {
        $user = User::where('role', 'admin')->first();
        $s6 = Shipment::where('shipment_number', 'CT-2026-0006')->first();

        $response = $this->actingAs($user)->get("/shipments/{$s6->id}");

        $response->assertStatus(200);
        $response->assertSee('shipmentMap');
        $response->assertSee('Pelabuhan Belawan');
        $response->assertSee('Port of Liverpool');
    }
}

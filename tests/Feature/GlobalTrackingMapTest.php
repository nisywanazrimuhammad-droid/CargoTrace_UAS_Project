<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GlobalTrackingMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_user_cannot_access_global_map(): void
    {
        $response = $this->get('/tracking/map');
        $response->assertRedirect('/login');

        $dataResponse = $this->getJson('/tracking/map/data');
        $dataResponse->assertStatus(401);
    }

    public function test_authenticated_admin_and_operator_can_view_global_map(): void
    {
        $admin = User::where('role', 'admin')->first();
        $operator = User::where('role', 'operator')->first();

        $responseAdmin = $this->actingAs($admin)->get('/tracking/map');
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Peta Pelacakan Global');
        $responseAdmin->assertSee('leaflet');
        $responseAdmin->assertSee('World_Imagery');
        $responseAdmin->assertSee('World_Boundaries_and_Places');
        $responseAdmin->assertSee('OpenStreetMap');

        $responseOperator = $this->actingAs($operator)->get('/tracking/map');
        $responseOperator->assertStatus(200);
    }

    public function test_customer_can_view_global_map_page(): void
    {
        $customer = User::where('role', 'customer')->first();

        $response = $this->actingAs($customer)->get('/tracking/map');
        $response->assertStatus(200);
        $response->assertSee('Peta Pelacakan Global');
    }

    public function test_global_map_data_endpoint_enforces_customer_rbac_isolation(): void
    {
        $customer1 = User::where('email', 'customer@cargotrace.com')->first();
        $customer2 = User::where('email', 'shipper@acme.com')->first();
        $admin = User::where('role', 'admin')->first();

        // 1. Admin gets all shipments
        $adminResp = $this->actingAs($admin)->getJson('/tracking/map/data');
        $adminResp->assertStatus(200);
        $allShipmentsCount = Shipment::count();
        $this->assertCount($allShipmentsCount, $adminResp->json('data'));

        // 2. Customer 1 only gets customer 1's shipments
        $c1Resp = $this->actingAs($customer1)->getJson('/tracking/map/data');
        $c1Resp->assertStatus(200);
        $c1Shipments = $c1Resp->json('data');
        $this->assertNotEmpty($c1Shipments);
        foreach ($c1Shipments as $s) {
            $shipmentModel = Shipment::find($s['id']);
            $this->assertEquals($customer1->id, $shipmentModel->customer_id);
        }

        // 3. Customer 2 only gets customer 2's shipments
        $c2Resp = $this->actingAs($customer2)->getJson('/tracking/map/data');
        $c2Resp->assertStatus(200);
        $c2Shipments = $c2Resp->json('data');
        $this->assertNotEmpty($c2Shipments);
        foreach ($c2Shipments as $s) {
            $shipmentModel = Shipment::find($s['id']);
            $this->assertEquals($customer2->id, $shipmentModel->customer_id);
        }
    }

    public function test_shipment_route_data_endpoint_returns_valid_structure_and_forbids_other_customers(): void
    {
        $customer1 = User::where('email', 'customer@cargotrace.com')->first();
        $customer2 = User::where('email', 'shipper@acme.com')->first();
        $admin = User::where('role', 'admin')->first();

        // Shipment 1 belongs to customer 1
        $shipment1 = Shipment::where('customer_id', $customer1->id)->first();
        $this->assertNotNull($shipment1);

        // Shipment 2 belongs to customer 2
        $shipment2 = Shipment::where('customer_id', $customer2->id)->first();
        $this->assertNotNull($shipment2);

        // 1. Customer 1 can access own shipment route data
        $c1OwnResp = $this->actingAs($customer1)->getJson("/shipments/{$shipment1->id}/route-data");
        $c1OwnResp->assertStatus(200);
        $c1OwnResp->assertJsonStructure([
            'status',
            'shipment' => ['id', 'shipment_number', 'current_status'],
            'origin' => ['id', 'name', 'latitude', 'longitude'],
            'destination' => ['id', 'name', 'latitude', 'longitude'],
            'coordinates',
            'waypoints'
        ]);

        // 2. Customer 1 accessing Customer 2's shipment is FORBIDDEN (HTTP 403)
        $c1OtherResp = $this->actingAs($customer1)->getJson("/shipments/{$shipment2->id}/route-data");
        $c1OtherResp->assertStatus(403);

        // 3. Admin can access any shipment route data
        $adminResp1 = $this->actingAs($admin)->getJson("/shipments/{$shipment1->id}/route-data");
        $adminResp1->assertStatus(200);
        $adminResp2 = $this->actingAs($admin)->getJson("/shipments/{$shipment2->id}/route-data");
        $adminResp2->assertStatus(200);
    }

    public function test_weather_service_returns_safe_fallback_on_api_failure(): void
    {
        // Mock HTTP to simulate connection timeout or server error
        Http::fake([
            'api.open-meteo.com/*' => Http::response(null, 500),
            'api.openweathermap.org/*' => Http::response(null, 500),
        ]);

        $weatherService = app(WeatherService::class);
        $weather = $weatherService->getCurrentWeather(3.7865, 98.6870, 'Belawan');

        $this->assertIsArray($weather);
        $this->assertArrayHasKey('temperature', $weather);
        $this->assertArrayHasKey('condition', $weather);
        $this->assertArrayHasKey('wind_speed', $weather);
        $this->assertArrayHasKey('humidity', $weather);
        $this->assertArrayHasKey('source', $weather);
        $this->assertNotNull($weather['temperature']);
    }

    public function test_geocoding_service_returns_safe_fallback_on_api_failure(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response(null, 500),
        ]);

        $geocodingService = app(GeocodingService::class);

        // Forward geocode fallback
        $result = $geocodingService->geocode('Rotterdam');
        $this->assertIsArray($result);
        $this->assertArrayHasKey('latitude', $result);
        $this->assertArrayHasKey('longitude', $result);

        // Reverse geocode fallback
        $reverse = $geocodingService->reverseGeocode(51.9244, 4.4777);
        $this->assertIsArray($reverse);
        $this->assertArrayHasKey('display_name', $reverse);
    }

    public function test_all_seeded_locations_and_tracking_events_have_valid_decimal_coordinates(): void
    {
        $locations = Location::all();
        $this->assertNotEmpty($locations);

        foreach ($locations as $loc) {
            $this->assertNotNull($loc->latitude, "Location {$loc->code} latitude is null");
            $this->assertNotNull($loc->longitude, "Location {$loc->code} longitude is null");
            $this->assertGreaterThanOrEqual(-90, $loc->latitude);
            $this->assertLessThanOrEqual(90, $loc->latitude);
            $this->assertGreaterThanOrEqual(-180, $loc->longitude);
            $this->assertLessThanOrEqual(180, $loc->longitude);
        }

        // Verify intercontinental scenarios exist (Southeast Asia -> Europe, Asia -> North America, etc.)
        $liverpool = Location::where('code', 'GBLIV')->first();
        $rotterdam = Location::where('code', 'NLRTM')->first();
        $singapore = Location::where('code', 'SGSIN')->first();
        $belawan = Location::where('code', 'IDBLW')->first();
        $krueng = Location::where('code', 'IDKRG')->first();

        $this->assertNotNull($liverpool);
        $this->assertNotNull($rotterdam);
        $this->assertNotNull($singapore);
        $this->assertNotNull($belawan);
        $this->assertNotNull($krueng);
    }
}

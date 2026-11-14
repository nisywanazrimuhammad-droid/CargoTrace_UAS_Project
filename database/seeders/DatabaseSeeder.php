<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $etaService = app(EtaService::class);

        // 1. System Settings (Group default configuration)
        SystemSetting::set('active_scenario', 'ALL', 'Unified default scenario view');
        SystemSetting::set('app_version', '1.0.0-UAS', 'CargoTrace UAS Version');

        // 2. Users (Admin, Operator, Customer)
        $admin = User::firstOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'phone' => '+62 811 0000 001',
                'company_name' => 'CargoTrace Central HQ',
            ]
        );

        $operator = User::firstOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Logistics Dispatcher',
                'password' => Hash::make('password123'),
                'role' => 'operator',
                'phone' => '+62 811 0000 002',
                'company_name' => 'Global Marine Operations',
            ]
        );

        $customer1 = User::firstOrCreate(
            ['email' => 'customer@cargotrace.com'],
            [
                'name' => 'John Doe',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'phone' => '+62 812 3456 789',
                'company_name' => 'Pacific Tech Components Ltd',
            ]
        );

        $customer2 = User::firstOrCreate(
            ['email' => 'shipper@acme.com'],
            [
                'name' => 'Sarah Connor',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'phone' => '+62 813 9876 543',
                'company_name' => 'Acme International Trade',
            ]
        );

        // 3. Logistics Carriers
        $carriersData = [
            ['code' => 'MSK', 'name' => 'Maersk Line', 'email' => 'operations@maersk.com', 'phone' => '+45 3363 3363', 'tracking_url_template' => 'https://www.maersk.com/tracking/{number}'],
            ['code' => 'CMA', 'name' => 'CMA CGM Group', 'email' => 'support@cma-cgm.com', 'phone' => '+33 4 88 91 90 00', 'tracking_url_template' => 'https://www.cma-cgm.com/ebusiness/tracking/search?SearchBy=BL&SearchValue={number}'],
            ['code' => 'ONE', 'name' => 'Ocean Network Express', 'email' => 'cs@one-line.com', 'phone' => '+65 6835 0001', 'tracking_url_template' => 'https://ecomm.one-line.com/one-ecom/manage-shipment/cargo-tracking?ctrac-field={number}'],
            ['code' => 'HLC', 'name' => 'Hapag-Lloyd', 'email' => 'info@hlag.com', 'phone' => '+49 40 3001 0', 'tracking_url_template' => 'https://www.hapag-lloyd.com/en/online-business/track/track-by-booking-solution.html?blno={number}'],
            ['code' => 'MSC', 'name' => 'Mediterranean Shipping Company', 'email' => 'contact@msc.com', 'phone' => '+41 22 703 8888', 'tracking_url_template' => 'https://www.msc.com/track-a-shipment?query={number}'],
        ];

        $carriers = [];
        foreach ($carriersData as $c) {
            $carriers[$c['code']] = Carrier::updateOrCreate(['code' => $c['code']], $c);
        }

        // 4. Seaports & Air Hub Locations
        $locationsData = [
            ['code' => 'IDJKT', 'name' => 'Port of Tanjung Priok', 'city' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'type' => 'PORT', 'latitude' => -6.1018000, 'longitude' => 106.8837000],
            ['code' => 'SGSIN', 'name' => 'Port of Singapore', 'city' => 'Singapore', 'country' => 'Singapore', 'country_code' => 'SG', 'type' => 'PORT', 'latitude' => 1.2644000, 'longitude' => 103.8400000],
            ['code' => 'NLRTM', 'name' => 'Port of Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'country_code' => 'NL', 'type' => 'PORT', 'latitude' => 51.9054000, 'longitude' => 4.4666000],
            ['code' => 'DEHAM', 'name' => 'Port of Hamburg', 'city' => 'Hamburg', 'country' => 'Germany', 'country_code' => 'DE', 'type' => 'PORT', 'latitude' => 53.5320000, 'longitude' => 9.9800000],
            ['code' => 'CNSHA', 'name' => 'Port of Shanghai', 'city' => 'Shanghai', 'country' => 'China', 'country_code' => 'CN', 'type' => 'PORT', 'latitude' => 31.2304000, 'longitude' => 121.4737000],
            ['code' => 'USLAX', 'name' => 'Port of Los Angeles', 'city' => 'Los Angeles', 'country' => 'United States', 'country_code' => 'US', 'type' => 'PORT', 'latitude' => 33.7432000, 'longitude' => -118.2673000],
            ['code' => 'AUBNE', 'name' => 'Port of Brisbane', 'city' => 'Brisbane', 'country' => 'Australia', 'country_code' => 'AU', 'type' => 'PORT', 'latitude' => -27.3833000, 'longitude' => 153.1667000],
            ['code' => 'AUSYD', 'name' => 'Port of Botany / Sydney', 'city' => 'Sydney', 'country' => 'Australia', 'country_code' => 'AU', 'type' => 'PORT', 'latitude' => -33.9800000, 'longitude' => 151.2167000],
        ];

        $locations = [];
        foreach ($locationsData as $loc) {
            $locations[$loc['code']] = Location::updateOrCreate(['code' => $loc['code']], $loc);
        }

        // ==========================================
        // 5. SHIPMENTS: GROUP A (SE Asia -> Europe | Threshold: 12h | Main Exception: CUSTOMS_HOLD | KPI: On-Time Rate)
        // ==========================================

        // Shipment 1: Group A - Delayed by Customs Hold (>12h threshold)
        $s1ExpDep = Carbon::now()->subDays(10);
        $s1ExpArr = Carbon::now()->addDays(12);
        $s1EstArr = Carbon::now()->addDays(12)->addHours(14); // 14 hours delayed (> 12h threshold)

        $s1 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0001'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['MSK']->id,
                'origin_id' => $locations['IDJKT']->id,
                'destination_id' => $locations['NLRTM']->id,
                'current_location_id' => $locations['SGSIN']->id,
                'cargo_type' => 'ELECTRONICS',
                'weight' => 24500.00,
                'volume' => 68.40,
                'expected_departure' => $s1ExpDep,
                'expected_arrival' => $s1ExpArr,
                'estimated_arrival' => $s1EstArr,
                'actual_departure' => $s1ExpDep->copy()->addHours(2),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_A',
                'notes' => 'High-value semiconductor cargo requiring continuous GPS and temperature tracking.',
            ]
        );
        $etaService->evaluateDelay($s1, '14h delay incurred due to port customs inspection (exceeds Group A 12h threshold)');

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s1->id,
            'description' => 'Automotive Microcontroller Units (MCU)',
            'quantity' => 12000,
            'weight' => 14000.00,
            'volume' => 38.00,
            'hs_code' => '8542.31',
        ]);

        // Tracking events for S1
        TrackingEvent::firstOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'CREATED',
            'description' => 'Shipment booking created in CargoTrace system.',
            'location_id' => $locations['IDJKT']->id,
            'location_name' => 'Port of Tanjung Priok, Jakarta',
            'latitude' => -6.1018,
            'longitude' => 106.8837,
            'occurred_at' => $s1ExpDep->copy()->subDays(2),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::firstOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'PICKED_UP',
            'description' => 'Container loaded aboard vessel Maersk Mc-Kinney Moller.',
            'location_id' => $locations['IDJKT']->id,
            'location_name' => 'Tanjung Priok Container Terminal 1',
            'latitude' => -6.1018,
            'longitude' => 106.8837,
            'occurred_at' => $s1ExpDep,
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::firstOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Vessel transiting the Strait of Malacca towards Singapore hub.',
            'location_name' => 'Strait of Malacca Maritime Corridor',
            'latitude' => 2.1500,
            'longitude' => 102.1000,
            'occurred_at' => $s1ExpDep->copy()->addDays(2),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        // Main Exception: CUSTOMS_HOLD (Slide 23)
        $exc1 = ShipmentException::firstOrCreate([
            'shipment_id' => $s1->id,
            'exception_type' => 'CUSTOMS_HOLD',
        ], [
            'reported_by' => $operator->id,
            'severity' => 'MEDIUM',
            'status' => 'OPEN',
            'description' => 'Customs hold at transshipment inspection point. Regulatory verification of dual-use semiconductor documentation.',
            'reported_at' => Carbon::now()->subHours(6),
        ]);

        TrackingEvent::firstOrCreate([
            'shipment_id' => $s1->id,
            'description' => '[MEDIUM EXCEPTION] CUSTOMS_HOLD: Documentation hold at transshipment hub.',
            'status' => 'IN_TRANSIT',
            'location_id' => $locations['SGSIN']->id,
            'location_name' => 'Port of Singapore Customs Berth',
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'occurred_at' => Carbon::now()->subHours(6),
            'is_exception' => true,
            'user_id' => $operator->id,
        ]);

        // Shipment 2: Group A - Delivered perfectly on time (Contributes to 100% on-time metric)
        $s2ExpDep = Carbon::now()->subDays(30);
        $s2ExpArr = Carbon::now()->subDays(4);

        $s2 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0002'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['HLC']->id,
                'origin_id' => $locations['SGSIN']->id,
                'destination_id' => $locations['DEHAM']->id,
                'current_location_id' => $locations['DEHAM']->id,
                'cargo_type' => 'GENERAL_CARGO',
                'weight' => 18200.00,
                'volume' => 45.00,
                'expected_departure' => $s2ExpDep,
                'expected_arrival' => $s2ExpArr,
                'estimated_arrival' => $s2ExpArr,
                'actual_departure' => $s2ExpDep,
                'actual_arrival' => $s2ExpArr,
                'current_status' => Shipment::STATUS_DELIVERED,
                'group_scenario' => 'GROUP_A',
                'notes' => 'Direct port-to-port voyage via Suez Canal delivered on schedule.',
            ]
        );
        $etaService->evaluateDelay($s2);

        // ==========================================
        // 6. SHIPMENTS: GROUP B (Asia -> North America | Threshold: 18h | Main Exception: WEATHER_DELAY | KPI: Avg Delay Duration)
        // ==========================================

        // Shipment 3: Group B - Delayed by Severe Typhoon (22h delay > 18h threshold)
        $s3ExpDep = Carbon::now()->subDays(6);
        $s3ExpArr = Carbon::now()->addDays(8);
        $s3EstArr = Carbon::now()->addDays(8)->addHours(22); // 22 hours delay

        $s3 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0003'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['ONE']->id,
                'origin_id' => $locations['CNSHA']->id,
                'destination_id' => $locations['USLAX']->id,
                'current_location_id' => null,
                'cargo_type' => 'TEXTILES',
                'weight' => 31000.00,
                'volume' => 88.00,
                'expected_departure' => $s3ExpDep,
                'expected_arrival' => $s3ExpArr,
                'estimated_arrival' => $s3EstArr,
                'actual_departure' => $s3ExpDep,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_B',
                'notes' => 'Trans-Pacific eastbound crossing.',
            ]
        );
        $etaService->evaluateDelay($s3, '22h maritime delay due to North Pacific severe weather system (exceeds Group B 18h threshold)');

        // Tracking events for S3
        TrackingEvent::firstOrCreate([
            'shipment_id' => $s3->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Vessel navigating North Pacific great circle route.',
            'location_name' => 'Mid-Pacific Ocean Waypoint',
            'latitude' => 35.5000,
            'longitude' => 165.0000,
            'occurred_at' => Carbon::now()->subDays(2),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        // Main Exception: WEATHER_DELAY (Slide 23)
        ShipmentException::firstOrCreate([
            'shipment_id' => $s3->id,
            'exception_type' => 'WEATHER_DELAY',
        ], [
            'reported_by' => $operator->id,
            'severity' => 'HIGH',
            'status' => 'OPEN',
            'description' => 'Vessel reduced cruising speed to 8 knots to navigate safely around a severe storm cell in the North Pacific.',
            'reported_at' => Carbon::now()->subHours(12),
        ]);

        TrackingEvent::firstOrCreate([
            'shipment_id' => $s3->id,
            'description' => '[HIGH EXCEPTION] WEATHER_DELAY: Reduced speed due to storm gale force 9.',
            'status' => 'IN_TRANSIT',
            'location_name' => 'North Pacific Storm Corridor',
            'latitude' => 36.2000,
            'longitude' => 172.5000,
            'occurred_at' => Carbon::now()->subHours(12),
            'is_exception' => true,
            'user_id' => $operator->id,
        ]);

        // ==========================================
        // 7. SHIPMENTS: GROUP C (SE Asia -> Australia | Threshold: 24h | Main Exception: DOCUMENTATION_ISSUE | KPI: Exception Resolution Time)
        // ==========================================

        // Shipment 4: Group C - Documentation Issue, successfully resolved in 5 hours!
        $s4ExpDep = Carbon::now()->subDays(4);
        $s4ExpArr = Carbon::now()->addDays(6);

        $s4 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0004'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['MSC']->id,
                'origin_id' => $locations['IDJKT']->id,
                'destination_id' => $locations['AUBNE']->id,
                'current_location_id' => null,
                'cargo_type' => 'PERISHABLES',
                'weight' => 19500.00,
                'volume' => 42.00,
                'expected_departure' => $s4ExpDep,
                'expected_arrival' => $s4ExpArr,
                'estimated_arrival' => $s4ExpArr,
                'actual_departure' => $s4ExpDep,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_C',
                'notes' => 'Reefer cargo containing tropical fruit preserves for Australian retail chain.',
            ]
        );
        $etaService->evaluateDelay($s4);

        TrackingEvent::firstOrCreate([
            'shipment_id' => $s4->id,
            'status' => 'IN_TRANSIT',
            'description' => 'Vessel south of Java heading towards Coral Sea corridor.',
            'location_name' => 'Timor Sea Transit Route',
            'latitude' => -10.5000,
            'longitude' => 125.2000,
            'occurred_at' => Carbon::now()->subDays(1),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        // Main Exception: DOCUMENTATION_ISSUE - Resolved (Slide 23)
        $exc4 = ShipmentException::firstOrCreate([
            'shipment_id' => $s4->id,
            'exception_type' => 'DOCUMENTATION_ISSUE',
        ], [
            'reported_by' => $operator->id,
            'resolved_by' => $operator->id,
            'severity' => 'MEDIUM',
            'status' => 'RESOLVED',
            'description' => 'Australian Biosecurity Phytosanitary export certificate missing digital signature.',
            'resolution_notes' => 'Revised electronic certificate uploaded and pre-cleared with Australian Department of Agriculture.',
            'reported_at' => Carbon::now()->subHours(10),
            'resolved_at' => Carbon::now()->subHours(5), // 5 hours resolution time
        ]);

        // Additional Shipment 5: Booked stage
        Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0005'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['CMA']->id,
                'origin_id' => $locations['SGSIN']->id,
                'destination_id' => $locations['AUSYD']->id,
                'current_location_id' => $locations['SGSIN']->id,
                'cargo_type' => 'MACHINERY',
                'weight' => 28000.00,
                'volume' => 54.00,
                'expected_departure' => Carbon::now()->addDays(2),
                'expected_arrival' => Carbon::now()->addDays(16),
                'estimated_arrival' => Carbon::now()->addDays(16),
                'current_status' => Shipment::STATUS_BOOKED,
                'group_scenario' => 'GROUP_C',
                'notes' => 'Heavy mining equipment export.',
            ]
        );

        // 8. Notifications
        Notification::firstOrCreate([
            'user_id' => $customer1->id,
            'shipment_id' => $s1->id,
            'title' => 'Shipment Incident Alert: CT-2026-0001',
            'message' => 'Customs hold has been registered on your shipment in Singapore. Operations team is processing clearance.',
            'type' => 'EXCEPTION_OPENED',
            'is_read' => false,
        ]);

        Notification::firstOrCreate([
            'user_id' => $customer2->id,
            'shipment_id' => $s4->id,
            'title' => 'Incident Resolved: CT-2026-0004',
            'message' => 'The documentation issue has been successfully resolved. Voyage proceeding on schedule.',
            'type' => 'EXCEPTION_RESOLVED',
            'is_read' => true,
            'read_at' => Carbon::now()->subHours(4),
        ]);

        // 9. Audit Logs
        AuditLog::firstOrCreate([
            'action' => 'SYSTEM_INIT',
            'entity_type' => 'SystemSetting',
        ], [
            'user_id' => $admin->id,
            'entity_id' => 1,
            'old_values' => null,
            'new_values' => ['status' => 'CargoTrace Initialized for UAS Grading'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'UAS-Seeder/1.0',
        ]);

        AuditLog::firstOrCreate([
            'action' => 'TRANSITION_STATUS',
            'entity_type' => 'Shipment',
            'entity_id' => $s1->id,
        ], [
            'user_id' => $operator->id,
            'old_values' => ['current_status' => 'PICKED_UP'],
            'new_values' => ['current_status' => 'IN_TRANSIT'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        ]);
    }
}

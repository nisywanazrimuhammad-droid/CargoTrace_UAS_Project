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

        // 2. Users (Admin, Operator, Customer) - Perusahaan Pangan & Komoditas Hasil Bumi
        $admin = User::firstOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'phone' => '+62 811 0000 001',
                'company_name' => 'CargoTrace Agro-Logistics Central HQ',
            ]
        );

        $operator = User::firstOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Budi Santoso (Logistics Dispatcher)',
                'password' => Hash::make('password123'),
                'role' => 'operator',
                'phone' => '+62 811 0000 002',
                'company_name' => 'Biro Distribusi Pangan & Maritim',
            ]
        );

        $customer1 = User::firstOrCreate(
            ['email' => 'customer@cargotrace.com'],
            [
                'name' => 'Hendra Pratama',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'phone' => '+62 812 3456 789',
                'company_name' => 'PT Nusantara Agro Mandiri',
            ]
        );

        $customer2 = User::firstOrCreate(
            ['email' => 'shipper@acme.com'],
            [
                'name' => 'Siti Nurhaliza',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'phone' => '+62 813 9876 543',
                'company_name' => 'CV Sumatra Pangan Makmur',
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
            ['code' => 'IDBLW', 'name' => 'Pelabuhan Belawan', 'city' => 'Medan', 'country' => 'Indonesia', 'country_code' => 'ID', 'type' => 'PORT', 'latitude' => 3.7833000, 'longitude' => 98.6833000],
            ['code' => 'IDKRG', 'name' => 'Pelabuhan Krueng Geukueh', 'city' => 'Aceh Utara / Lhokseumawe', 'country' => 'Indonesia', 'country_code' => 'ID', 'type' => 'PORT', 'latitude' => 5.2442000, 'longitude' => 97.0225000],
            ['code' => 'SGSIN', 'name' => 'Port of Singapore', 'city' => 'Singapore', 'country' => 'Singapore', 'country_code' => 'SG', 'type' => 'PORT', 'latitude' => 1.2644000, 'longitude' => 103.8400000],
            ['code' => 'NLRTM', 'name' => 'Port of Rotterdam', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'country_code' => 'NL', 'type' => 'PORT', 'latitude' => 51.9054000, 'longitude' => 4.4666000],
            ['code' => 'DEHAM', 'name' => 'Port of Hamburg', 'city' => 'Hamburg', 'country' => 'Germany', 'country_code' => 'DE', 'type' => 'PORT', 'latitude' => 53.5320000, 'longitude' => 9.9800000],
            ['code' => 'CNSHA', 'name' => 'Port of Shanghai', 'city' => 'Shanghai', 'country' => 'China', 'country_code' => 'CN', 'type' => 'PORT', 'latitude' => 31.2304000, 'longitude' => 121.4737000],
            ['code' => 'USLAX', 'name' => 'Port of Los Angeles', 'city' => 'Los Angeles', 'country' => 'United States', 'country_code' => 'US', 'type' => 'PORT', 'latitude' => 33.7432000, 'longitude' => -118.2673000],
            ['code' => 'AUBNE', 'name' => 'Port of Brisbane', 'city' => 'Brisbane', 'country' => 'Australia', 'country_code' => 'AU', 'type' => 'PORT', 'latitude' => -27.3833000, 'longitude' => 153.1667000],
            ['code' => 'AUSYD', 'name' => 'Port of Botany / Sydney', 'city' => 'Sydney', 'country' => 'Australia', 'country_code' => 'AU', 'type' => 'PORT', 'latitude' => -33.9800000, 'longitude' => 151.2167000],
            ['code' => 'GBLIV', 'name' => 'Port of Liverpool (Royal Seaforth)', 'city' => 'Liverpool', 'country' => 'United Kingdom', 'country_code' => 'GB', 'type' => 'PORT', 'latitude' => 53.4650000, 'longitude' => -3.0180000],
        ];

        $locations = [];
        foreach ($locationsData as $loc) {
            $locations[$loc['code']] = Location::updateOrCreate(['code' => $loc['code']], $loc);
        }

        // ==========================================
        // 5. SHIPMENTS: GROUP A (SE Asia -> Europe | Threshold: 12h | Main Exception: CUSTOMS_HOLD | KPI: On-Time Rate)
        // ==========================================

        // Shipment 1: Group A - Biji Kopi Arabika Hasil Bumi (Customs Phytosanitary Hold > 12h)
        $s1ExpDep = Carbon::now()->subDays(10);
        $s1ExpArr = Carbon::now()->addDays(12);
        $s1EstArr = Carbon::now()->addDays(12)->addHours(14); // 14 jam delay (> 12h threshold)

        $s1 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0001'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['MSK']->id,
                'origin_id' => $locations['IDJKT']->id,
                'destination_id' => $locations['NLRTM']->id,
                'current_location_id' => $locations['SGSIN']->id,
                'cargo_type' => 'BIJI_KOPI_ARABIKA',
                'weight' => 24500.00,
                'volume' => 64.00,
                'expected_departure' => $s1ExpDep,
                'expected_arrival' => $s1ExpArr,
                'estimated_arrival' => $s1EstArr,
                'actual_departure' => $s1ExpDep->copy()->addHours(2),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_A',
                'notes' => 'Komoditas pangan hasil bumi: Biji Kopi Arabika Gayo & Toraja Organik dalam karung goni hermetik (bebas kelembapan).',
            ]
        );
        $etaService->evaluateDelay($s1, '14h delay akibat pemeriksaan karantina phytosanitary & residu organik EU di pelabuhan transit (melebihi threshold Group A: 12h)');

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s1->id,
            'description' => 'Biji Kopi Arabika Gayo Single Origin Grade 1 (Green Beans)',
            'quantity' => 380,
            'weight' => 22800.00,
            'volume' => 58.00,
            'hs_code' => '0901.11',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s1->id,
            'description' => 'Biji Kopi Toraja Peaberry Pilihan Ekspor',
            'quantity' => 30,
            'weight' => 1700.00,
            'volume' => 6.00,
            'hs_code' => '0901.11',
        ]);

        // Tracking events for S1 (Jakarta -> Singapore -> Rotterdam, 100% NE-10m water-bound)
        TrackingEvent::updateOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'CREATED',
            'location_name' => 'Port of Tanjung Priok, Jakarta',
        ], [
            'description' => 'Booking pengiriman komoditas biji kopi terdaftar di sistem CargoTrace.',
            'location_id' => $locations['IDJKT']->id,
            'latitude' => -6.1018,
            'longitude' => 106.8837,
            'occurred_at' => $s1ExpDep->copy()->subDays(2),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'PICKED_UP',
            'location_name' => 'Terminal Petikemas Tanjung Priok 1',
        ], [
            'description' => 'Kontainer food-grade dimuat ke kapal kargo Maersk Mc-Kinney Moller di Dermaga Ekspor.',
            'location_id' => $locations['IDJKT']->id,
            'latitude' => -6.1018,
            'longitude' => 106.8837,
            'occurred_at' => $s1ExpDep,
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'IN_TRANSIT',
            'location_name' => 'Laut Jawa Barat Corridor',
        ], [
            'description' => 'Kapal berlayar di alur laut bebas Laut Jawa Barat menuju Selat Karimata.',
            'latitude' => -5.2000,
            'longitude' => 106.8000,
            'occurred_at' => $s1ExpDep->copy()->addDays(1),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'IN_TRANSIT',
            'location_name' => 'Selat Durian / Pendekatan Selat Singapura',
        ], [
            'description' => 'Kapal melintasi Selat Durian dan alur perairan selatan Selat Singapura mendekati pelabuhan hub.',
            'latitude' => 0.73881,
            'longitude' => 103.623047,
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
            'description' => 'Pemeriksaan kepabeanan & karantina Uni Eropa (Phytosanitary inspection). Verifikasi sertifikasi bebas pestisida untuk bahan makanan hasil bumi.',
            'reported_at' => Carbon::now()->subHours(6),
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s1->id,
            'status' => 'IN_TRANSIT',
            'location_name' => 'Dermaga Karantina Port of Singapore',
        ], [
            'description' => '[MEDIUM EXCEPTION] CUSTOMS_HOLD: Pemeriksaan karantina pangan dan sertifikat organik di pelabuhan hub.',
            'location_id' => $locations['SGSIN']->id,
            'latitude' => 1.2644,
            'longitude' => 103.8400,
            'occurred_at' => Carbon::now()->subHours(6),
            'is_exception' => true,
            'user_id' => $operator->id,
        ]);

        // Shipment 2: Group A - Rempah-rempah Hasil Bumi (Delivered On-Time)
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
                'cargo_type' => 'REMPAH_REMPAH',
                'weight' => 18200.00,
                'volume' => 45.00,
                'expected_departure' => $s2ExpDep,
                'expected_arrival' => $s2ExpArr,
                'estimated_arrival' => $s2ExpArr,
                'actual_departure' => $s2ExpDep,
                'actual_arrival' => $s2ExpArr,
                'current_status' => Shipment::STATUS_DELIVERED,
                'group_scenario' => 'GROUP_A',
                'notes' => 'Rempah hasil bumi ekspor: Lada Hitam Lampung Kering & Biji Pala Banda Utuh terkirim tepat waktu ke Pelabuhan Hamburg.',
            ]
        );
        $etaService->evaluateDelay($s2);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s2->id,
            'description' => 'Lada Hitam Lampung Butir Kering Kualitas Ekspor',
            'quantity' => 300,
            'weight' => 15000.00,
            'volume' => 36.00,
            'hs_code' => '0904.11',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s2->id,
            'description' => 'Biji Pala Banda Utuh (Nutmeg)',
            'quantity' => 70,
            'weight' => 3200.00,
            'volume' => 9.00,
            'hs_code' => '0908.11',
        ]);

        // Maritime Waypoints for Shipment 2 (Singapore -> Hamburg, 100% NE-10m Water-Bound)
        $waypointsS2 = [
            ['status' => 'CREATED', 'desc' => 'Booking kargo ekspor rempah-rempah terdaftar di PSA Singapore.', 'loc' => 'Pasir Panjang Terminal, Singapore', 'lat' => 1.2644, 'lng' => 103.8400, 'days' => 30],
            ['status' => 'PICKED_UP', 'desc' => 'Pemuatan 370 karung rempah food-grade ke kapal Hapag-Lloyd di Dermaga Pasir Panjang.', 'loc' => 'Terminal Petikemas PSA Singapore', 'lat' => 1.2644, 'lng' => 103.8400, 'days' => 29],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran menyusuri Selat Malaka barat menuju pintu keluar Samudra Hindia.', 'loc' => 'Selat Malaka Barat (Lepas Pantai Sabang)', 'lat' => 6.157121, 'lng' => 94.326449, 'days' => 27],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Samudra Hindia bagian selatan Sri Lanka (Dondra Head).', 'loc' => 'Samudra Hindia (South Sri Lanka)', 'lat' => 5.8000, 'lng' => 80.1000, 'days' => 24],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki Laut Arab & koridor aman navigasi Teluk Aden.', 'loc' => 'Laut Arab & Teluk Aden', 'lat' => 12.0000, 'lng' => 45.0000, 'days' => 20],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Bab-el-Mandeb masuk alur tengah Laut Merah.', 'loc' => 'Selat Bab-el-Mandeb & Laut Merah', 'lat' => 12.40439, 'lng' => 43.746586, 'days' => 17],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melewati Terusan Suez menuju Laut Mediterania.', 'loc' => 'Terusan Suez / Port Said Gate', 'lat' => 31.3450, 'lng' => 32.3300, 'days' => 13],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Sisilia di Laut Mediterania tengah.', 'loc' => 'Selat Sisilia (Mediterranean Corridor)', 'lat' => 37.5000, 'lng' => 11.0000, 'days' => 10],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Gibraltar menuju perairan Samudra Atlantik.', 'loc' => 'Selat Gibraltar (Europa Point)', 'lat' => 35.9500, 'lng' => -5.7500, 'days' => 8],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memutar barat Portugal (Tanjung St. Vincent) menuju Samudra Atlantik Utara.', 'loc' => 'Lepas Pantai Tanjung St. Vincent (Portugal)', 'lat' => 36.8000, 'lng' => -9.2500, 'days' => 7],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memutar barat laut Spanyol (Tanjung Finisterre, Galicia).', 'loc' => 'Lepas Pantai Finisterre (NW Spain)', 'lat' => 43.0000, 'lng' => -9.5000, 'days' => 6],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Teluk Biscay dan Selat Inggris (English Channel).', 'loc' => 'Selat Dover (English Channel)', 'lat' => 50.8000, 'lng' => 1.3000, 'days' => 5],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki perairan Teluk Jerman (German Bight) dan muara Sungai Elbe.', 'loc' => 'Muara Sungai Elbe (German Bight)', 'lat' => 53.9400, 'lng' => 8.8400, 'days' => 4],
            ['status' => 'DELIVERED', 'desc' => 'Kapal sandar sempurna dan kargo rempah diserahterimakan di Container Terminal Altenwerder (CTA), Port of Hamburg.', 'loc' => 'Container Terminal Altenwerder (CTA), Hamburg', 'lat' => 53.5320, 'lng' => 9.9800, 'days' => 4],
        ];

        foreach ($waypointsS2 as $wp) {
            TrackingEvent::updateOrCreate([
                'shipment_id' => $s2->id,
                'status' => $wp['status'],
                'location_name' => $wp['loc'],
            ], [
                'description' => $wp['desc'],
                'latitude' => $wp['lat'],
                'longitude' => $wp['lng'],
                'occurred_at' => $s2ExpDep->copy()->addDays(30 - $wp['days']),
                'is_exception' => false,
                'user_id' => $operator->id,
            ]);
        }

        // ==========================================
        // 6. SHIPMENTS: GROUP B (Asia -> North America | Threshold: 18h | Main Exception: WEATHER_DELAY | KPI: Avg Delay Duration)
        // ==========================================

        // Shipment 3: Group B - Hasil Laut & Pangan Beku (Reefer Cold Chain) Terkena Badai Pasifik (Delay 22h > 18h threshold)
        $s3ExpDep = Carbon::now()->subDays(6);
        $s3ExpArr = Carbon::now()->addDays(8);
        $s3EstArr = Carbon::now()->addDays(8)->addHours(22); // 22 jam delay (> 18h threshold)

        $s3 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0003'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['ONE']->id,
                'origin_id' => $locations['CNSHA']->id,
                'destination_id' => $locations['USLAX']->id,
                'current_location_id' => null,
                'cargo_type' => 'HASIL_LAUT_BEKU',
                'weight' => 31000.00,
                'volume' => 84.00,
                'expected_departure' => $s3ExpDep,
                'expected_arrival' => $s3ExpArr,
                'estimated_arrival' => $s3EstArr,
                'actual_departure' => $s3ExpDep,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_B',
                'notes' => 'Bahan makanan hasil laut: Udang Vaname & Tuna Sashimi Beku dalam kontainer reefer suhu -25°C.',
            ]
        );
        $etaService->evaluateDelay($s3, '22h delay pelayaran akibat badai siklon Pasifik Utara (melebihi threshold Group B: 18h)');

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s3->id,
            'description' => 'Udang Vaname Kupas Beku IQF (Grade Ekspor Premium)',
            'quantity' => 1200,
            'weight' => 18000.00,
            'volume' => 50.00,
            'hs_code' => '0306.17',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s3->id,
            'description' => 'Tuna Yellowfin Loin Beku Sashimi Grade (-25°C)',
            'quantity' => 850,
            'weight' => 13000.00,
            'volume' => 34.00,
            'hs_code' => '0303.42',
        ]);

        // Maritime Waypoints for Shipment 3 (Shanghai -> Los Angeles, 100% NE-10m Water-Bound)
        TrackingEvent::updateOrCreate([
            'shipment_id' => $s3->id,
            'status' => 'CREATED',
            'location_name' => 'Port of Shanghai (Yangshan Phase 4)',
        ], [
            'description' => 'Booking kargo ekspor hasil laut beku terdaftar di Yangshan Port, Shanghai.',
            'latitude' => 31.2304,
            'longitude' => 121.4737,
            'occurred_at' => $s3ExpDep->copy()->subDays(1),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s3->id,
            'status' => 'PICKED_UP',
            'location_name' => 'Muara Sungai Yangtze (South Channel)',
        ], [
            'description' => 'Pemuatan kontainer reefer suhu -25°C ke armada ONE melintasi alur keluar Muara Yangtze.',
            'latitude' => 31.2200,
            'longitude' => 122.0200,
            'occurred_at' => $s3ExpDep,
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s3->id,
            'status' => 'IN_TRANSIT',
            'location_name' => 'Selat Korea & Laut Jepang Selatan',
        ], [
            'description' => 'Kapal melintasi Selat Korea (selatan Semenanjung Korea) menuju perairan Laut Jepang.',
            'latitude' => 34.024548,
            'longitude' => 129.734877,
            'occurred_at' => $s3ExpDep->copy()->addDays(2),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s3->id,
            'status' => 'IN_TRANSIT',
            'location_name' => 'Selat Tsugaru (North Japan Passage)',
        ], [
            'description' => 'Kapal kontainer keluar melalui Selat Tsugaru (utara Jepang) memasuki rute Great Circle Pasifik Utara; suhu reefer stabil -25°C.',
            'latitude' => 41.259182,
            'longitude' => 139.744224,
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
            'description' => 'Peringatan badai siklon Pasifik Utara. Nakhoda mengurangi kecepatan pelayaran ke 8 knot guna menjaga keselamatan muatan rantai dingin bahan makanan.',
            'reported_at' => Carbon::now()->subHours(12),
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s3->id,
            'status' => 'IN_TRANSIT',
            'location_name' => 'Koridor Badai Pasifik Utara',
        ], [
            'description' => '[HIGH EXCEPTION] WEATHER_DELAY: Kecepatan diturunkan akibat cuaca ekstrem ombak 7 meter di Samudra Pasifik.',
            'latitude' => 48.324829,
            'longitude' => 160.925037,
            'occurred_at' => Carbon::now()->subHours(12),
            'is_exception' => true,
            'user_id' => $operator->id,
        ]);

        TrackingEvent::updateOrCreate([
            'shipment_id' => $s3->id,
            'status' => 'IN_TRANSIT',
            'location_name' => 'Samudra Pasifik Utara (Approach 180° Meridian)',
        ], [
            'description' => '[POSISI TERKINI] Kapal berlayar di jalur Great Circle Pasifik Utara mendekati meridian 180° menuju Los Angeles.',
            'latitude' => 50.687849,
            'longitude' => 174.140093,
            'occurred_at' => Carbon::now()->subHours(1),
            'is_exception' => false,
            'user_id' => $operator->id,
        ]);

        // ==========================================
        // 7. SHIPMENTS: GROUP C (SE Asia -> Australia | Threshold: 24h | Main Exception: DOCUMENTATION_ISSUE | KPI: Exception Resolution Time)
        // ==========================================

        // Shipment 4: Group C - Buah Tropis Segar Hasil Bumi (Manggis & Buah Naga, resolved in 5h)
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
                'cargo_type' => 'BUAH_TROPIS_SEGAR',
                'weight' => 19500.00,
                'volume' => 46.00,
                'expected_departure' => $s4ExpDep,
                'expected_arrival' => $s4ExpArr,
                'estimated_arrival' => $s4ExpArr,
                'actual_departure' => $s4ExpDep,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_C',
                'notes' => 'Bahan pangan segar hasil bumi: Manggis Pilihan & Buah Naga Segar dalam kontainer CA (Controlled Atmosphere).',
            ]
        );
        $etaService->evaluateDelay($s4);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s4->id,
            'description' => 'Buah Manggis Segar Grade Super Ekspor (Fresh Mangosteen)',
            'quantity' => 800,
            'weight' => 12000.00,
            'volume' => 28.00,
            'hs_code' => '0804.50',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s4->id,
            'description' => 'Buah Naga Merah Segar Organik (Red Dragonfruit)',
            'quantity' => 500,
            'weight' => 7500.00,
            'volume' => 18.00,
            'hs_code' => '0810.90',
        ]);

        // Maritime Waypoints for Shipment 4 (Jakarta -> Brisbane, 100% NE-10m Water-Bound)
        $waypointsS4 = [
            ['status' => 'CREATED', 'desc' => 'Pendaftaran kargo ekspor buah manggis & buah naga di Tanjung Priok.', 'loc' => 'Tanjung Priok Container Terminal', 'lat' => -6.1018, 'lng' => 106.8837, 'days' => 4],
            ['status' => 'PICKED_UP', 'desc' => 'Pemuatan kontainer atmosfer terkontrol (CA) di Dermaga Ekspor Tanjung Priok.', 'loc' => 'Dermaga Petikemas Tanjung Priok 1', 'lat' => -6.1018, 'lng' => 106.8837, 'days' => 3],
            ['status' => 'IN_TRANSIT', 'desc' => 'Kapal berlayar di alur laut bebas Laut Jawa Tengah ke arah timur.', 'loc' => 'Laut Jawa Tengah Corridor', 'lat' => -5.63684, 'lng' => 111.762484, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Laut Flores sebelah utara Kepulauan Nusa Tenggara menuju perairan timur.', 'loc' => 'Laut Flores Corridor', 'lat' => -7.493125, 'lng' => 116.121303, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran di perairan Laut Banda Selatan / Selat Wetar menuju Laut Arafura.', 'loc' => 'Selat Wetar & Laut Timor Utara', 'lat' => -7.970308, 'lng' => 125.296168, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi perairan Laut Arafura pada kecepatan jelajah 18 knot.', 'loc' => 'Laut Arafura Corridor', 'lat' => -9.738213, 'lng' => 137.147643, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => '[POSISI TERKINI] Kapal melintasi Selat Torres (antara Papua & Semenanjung Cape York) menuju Laut Koral.', 'loc' => 'Selat Torres Maritime Passage', 'lat' => -10.449856, 'lng' => 143.019818, 'days' => 0],
        ];

        foreach ($waypointsS4 as $wp) {
            TrackingEvent::updateOrCreate([
                'shipment_id' => $s4->id,
                'status' => $wp['status'],
                'location_name' => $wp['loc'],
            ], [
                'description' => $wp['desc'],
                'latitude' => $wp['lat'],
                'longitude' => $wp['lng'],
                'occurred_at' => $s4ExpDep->copy()->addDays(4 - $wp['days']),
                'is_exception' => false,
                'user_id' => $operator->id,
            ]);
        }

        // Main Exception: DOCUMENTATION_ISSUE - Resolved (Slide 23)
        $exc4 = ShipmentException::firstOrCreate([
            'shipment_id' => $s4->id,
            'exception_type' => 'DOCUMENTATION_ISSUE',
        ], [
            'reported_by' => $operator->id,
            'resolved_by' => $operator->id,
            'severity' => 'MEDIUM',
            'status' => 'RESOLVED',
            'description' => 'Karantina Pertanian Australia (DAFF) meminta verifikasi sertifikasi fumigasi dan bebas lalat buah untuk impor komoditas segar.',
            'resolution_notes' => 'E-Phytosanitary certificate digital terverifikasi dan lolos pra-pemeriksaan karantina biosecurity Australia.',
            'reported_at' => Carbon::now()->subHours(10),
            'resolved_at' => Carbon::now()->subHours(5), // 5 hours resolution time
        ]);

        // Additional Shipment 5: Beras Pandan Wangi & Beras Merah Organik (Singapore -> Sydney, 100% Water-Bound)
        $s5 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0005'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['CMA']->id,
                'origin_id' => $locations['SGSIN']->id,
                'destination_id' => $locations['AUSYD']->id,
                'current_location_id' => null,
                'cargo_type' => 'BERAS_ORGANIK',
                'weight' => 28000.00,
                'volume' => 54.00,
                'expected_departure' => Carbon::now()->subDays(6),
                'expected_arrival' => Carbon::now()->addDays(8),
                'estimated_arrival' => Carbon::now()->addDays(8),
                'actual_departure' => Carbon::now()->subDays(6),
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_C',
                'notes' => 'Bahan pokok pangan: Beras Pandan Wangi & Beras Merah Organik kemasan vacuum 5kg untuk jaringan supermarket Sydney.',
            ]
        );
        $etaService->evaluateDelay($s5);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s5->id,
            'description' => 'Beras Pandan Wangi Premium Kemasan Kedap Udara 5kg',
            'quantity' => 3600,
            'weight' => 18000.00,
            'volume' => 34.00,
            'hs_code' => '1006.30',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s5->id,
            'description' => 'Beras Merah & Beras Hitam Organik Nutrisi Tinggi',
            'quantity' => 2000,
            'weight' => 10000.00,
            'volume' => 20.00,
            'hs_code' => '1006.40',
        ]);

        // Maritime Waypoints for Shipment 5 (Singapore -> Sydney, 100% NE-10m Water-Bound)
        $waypointsS5 = [
            ['status' => 'CREATED', 'desc' => 'Pendaftaran kargo ekspor beras organik di Port of Singapore.', 'loc' => 'Pasir Panjang Terminal, Singapore', 'lat' => 1.2644, 'lng' => 103.8400, 'days' => 6],
            ['status' => 'PICKED_UP', 'desc' => 'Pemuatan kontainer beras hermetik di dermaga CMA CGM Singapore.', 'loc' => 'Dermaga Petikemas Singapore', 'lat' => 1.2644, 'lng' => 103.8400, 'days' => 5],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Karimata menuju perairan terbuka Laut Jawa.', 'loc' => 'Selat Karimata Corridor', 'lat' => -1.540824, 'lng' => 107.656412, 'days' => 4],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran menyusuri Laut Jawa & Laut Flores selatan Sulawesi.', 'loc' => 'Laut Flores Barat (South Sulawesi)', 'lat' => -5.878999, 'lng' => 119.105494, 'days' => 3],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Laut Banda Selatan / Selat Wetar menuju Laut Arafura.', 'loc' => 'Selat Wetar & Laut Arafura', 'lat' => -7.970308, 'lng' => 125.296168, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Torres menuju perairan Laut Koral lepas pantai Queensland.', 'loc' => 'Selat Torres & Laut Koral', 'lat' => -10.449856, 'lng' => 143.019818, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => '[POSISI TERKINI] Kapal berlayar di Laut Tasman / Pantai NSW menuju Port of Botany, Sydney.', 'loc' => 'Laut Tasman / Pantai NSW (Sydney Approach)', 'lat' => -32.481963, 'lng' => 152.748413, 'days' => 0],
        ];

        foreach ($waypointsS5 as $wp) {
            TrackingEvent::updateOrCreate([
                'shipment_id' => $s5->id,
                'status' => $wp['status'],
                'location_name' => $wp['loc'],
            ], [
                'description' => $wp['desc'],
                'latitude' => $wp['lat'],
                'longitude' => $wp['lng'],
                'occurred_at' => Carbon::now()->subDays($wp['days']),
                'is_exception' => false,
                'user_id' => $operator->id,
            ]);
        }

        // ==========================================
        // 7b. SHIPMENT 6: GROUP A (Southeast Asia -> Liverpool, UK | Threshold: 12h | On-Time High-Profile Voyage)
        // ==========================================
        $s6ExpDep = Carbon::now()->subDays(16);
        $s6ExpArr = Carbon::now()->addDays(2);
        $s6EstArr = Carbon::now()->addDays(2); // On-time voyage

        $s6 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0006'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['MSK']->id,
                'origin_id' => $locations['IDBLW']->id,
                'destination_id' => $locations['GBLIV']->id,
                'current_location_id' => null,
                'cargo_type' => 'KOPI_DAN_KAKAO_ORGANIK',
                'weight' => 26000.00,
                'volume' => 68.00,
                'expected_departure' => $s6ExpDep,
                'expected_arrival' => $s6ExpArr,
                'estimated_arrival' => $s6EstArr,
                'actual_departure' => $s6ExpDep,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_A',
                'notes' => 'Komoditas pangan hasil bumi ekspor: Kopi Mandheling & Kakao Deli Serdang dari Pelabuhan Belawan (Medan) tujuan Royal Seaforth Container Terminal, Port of Liverpool (UK).',
            ]
        );
        $etaService->evaluateDelay($s6);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s6->id,
            'description' => 'Biji Kopi Arabika Mandheling Single Origin Grade 1 (Green Beans)',
            'quantity' => 400,
            'weight' => 20000.00,
            'volume' => 52.00,
            'hs_code' => '0901.11',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s6->id,
            'description' => 'Biji Kakao Fermentasi Organik Single Origin Deli Serdang',
            'quantity' => 100,
            'weight' => 6000.00,
            'volume' => 16.00,
            'hs_code' => '1801.00',
        ]);

        // Maritime Waypoints leading from Belawan (Medan) to Liverpool (UK)
        // 100% NE-10m WATER-BOUND: Navigates Malacca, Sri Lanka South, Red Sea, Suez, Gibraltar, West Portugal, West Spain, Outer Anglesey & Mersey Bay
        $waypointsS6 = [
            ['status' => 'CREATED', 'desc' => 'Booking kargo ekspor biji kopi Mandheling & kakao terdaftar di Belawan International Container Terminal (BICT).', 'loc' => 'Pelabuhan Belawan, Medan (BICT)', 'lat' => 3.7833, 'lng' => 98.6833, 'days' => 16],
            ['status' => 'PICKED_UP', 'desc' => 'Kontainer food-grade kedap udara dimuat ke kapal Maersk di Dermaga Petikemas BICT Belawan.', 'loc' => 'Terminal Petikemas Belawan 1', 'lat' => 3.7833, 'lng' => 98.6833, 'days' => 15],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran menyusuri alur laut luar Belawan menuju Selat Malaka barat laut.', 'loc' => 'Alur Laut Luar Belawan (Fairway)', 'lat' => 3.9800, 'lng' => 98.8200, 'days' => 15],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Malaka barat laut melewati lepas pantai Sumatera Utara.', 'loc' => 'Selat Malaka Barat Laut', 'lat' => 4.6000, 'lng' => 98.7000, 'days' => 14],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran alur tengah Selat Malaka menuju pintu keluar Laut Andaman.', 'loc' => 'Alur Tengah Selat Malaka', 'lat' => 5.811729, 'lng' => 98.128129, 'days' => 13],
            ['status' => 'IN_TRANSIT', 'desc' => 'Keluar Selat Malaka melewati lepas pantai utara Sabang / Pulau Weh menuju Samudra Hindia.', 'loc' => 'Lepas Pantai Sabang / Pulau Weh', 'lat' => 6.157121, 'lng' => 94.326449, 'days' => 12],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran perairan dalam Samudra Hindia bagian selatan Sri Lanka (Dondra Head) pada 19 knot.', 'loc' => 'Samudra Hindia (Selatan Sri Lanka)', 'lat' => 5.8000, 'lng' => 80.1000, 'days' => 10],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki Laut Arab menuju koridor maritim aman internasional Teluk Aden.', 'loc' => 'Laut Arab & Koridor Teluk Aden', 'lat' => 12.0000, 'lng' => 45.0000, 'days' => 8],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Bab-el-Mandeb dan memasuki alur tengah Laut Merah.', 'loc' => 'Selat Bab-el-Mandeb & Laut Merah', 'lat' => 12.40439, 'lng' => 43.746586, 'days' => 6],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran di alur tengah Laut Merah bebas rintangan pesisir (lepas pantai Jeddah).', 'loc' => 'Alur Tengah Laut Merah (Deep Channel)', 'lat' => 22.210682, 'lng' => 37.786499, 'days' => 5],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki Teluk Suez dan transit konvoi Terusan Suez menuju Laut Mediterania.', 'loc' => 'Terusan Suez / Port Said Gate', 'lat' => 31.3450, 'lng' => 32.3300, 'days' => 4],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Sisilia di Laut Mediterania tengah; suhu kontainer kopi terpantau stabil pada 20°C.', 'loc' => 'Selat Sisilia (Laut Mediterania)', 'lat' => 37.215493, 'lng' => 12.086301, 'days' => 3],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Gibraltar menuju perairan lepas Samudra Atlantik Utara.', 'loc' => 'Selat Gibraltar (Europa Point)', 'lat' => 35.9500, 'lng' => -5.7500, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memutar barat daya Portugal (Tanjung St. Vincent) menjaga jarak aman dari daratan.', 'loc' => 'Lepas Pantai Tanjung St. Vincent (Portugal)', 'lat' => 36.8000, 'lng' => -9.2500, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran di perairan Atlantik barat Portugal melewati lepas pantai Lisbon (Cabo da Roca).', 'loc' => 'Samudra Atlantik Barat Lisbon', 'lat' => 38.5000, 'lng' => -9.6000, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memutar barat laut Spanyol (Tanjung Finisterre, Galicia) menuju Teluk Biscay.', 'loc' => 'Lepas Pantai Tanjung Finisterre (NW Spain)', 'lat' => 43.0000, 'lng' => -9.5000, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi perairan dalam Teluk Biscay menuju Laut Keltik.', 'loc' => 'Teluk Biscay (Perairan Dalam Atlantik)', 'lat' => 48.561136, 'lng' => -6.61351, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki Laut Keltik (Celtic Sea) bagian selatan Irlandia.', 'loc' => 'Laut Keltik (Celtic Sea)', 'lat' => 49.997799, 'lng' => -5.783648, 'days' => 0],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki Saluran St. George (antara pesisir Irlandia dan Wales).', 'loc' => 'Saluran St. George (Irish Sea Channel)', 'lat' => 52.783932, 'lng' => -5.081903, 'days' => 0],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran di perairan dalam Laut Irlandia memutari bagian luar barat laut Anglesey.', 'loc' => 'Alur Tengah Laut Irlandia (Outer Anglesey)', 'lat' => 53.4500, 'lng' => -4.7000, 'days' => 0],
            ['status' => 'IN_TRANSIT', 'desc' => '[POSISI TERKINI] Kapal berlayar di alur masuk Teluk Liverpool / Muara Sungai Mersey mendekati Terminal Liverpool2.', 'loc' => 'Alur Masuk Teluk Liverpool / Mersey Approach', 'lat' => 53.5000, 'lng' => -3.2200, 'days' => 0],
        ];

        foreach ($waypointsS6 as $idx => $wp) {
            TrackingEvent::updateOrCreate([
                'shipment_id' => $s6->id,
                'status' => $wp['status'],
                'location_name' => $wp['loc'],
            ], [
                'description' => $wp['desc'],
                'latitude' => $wp['lat'],
                'longitude' => $wp['lng'],
                'occurred_at' => $wp['days'] > 0 ? Carbon::now()->subDays($wp['days']) : Carbon::now()->subHours(2),
                'is_exception' => false,
                'user_id' => $operator->id,
            ]);
        }

        // Shipment 7: Group A - Pelabuhan Krueng Geukueh (Aceh Utara / Lhokseumawe) -> Port of Rotterdam (Netherlands)
        $s7ExpDep = Carbon::now()->subDays(12);
        $s7ExpArr = Carbon::now()->addDays(6);
        $s7EstArr = Carbon::now()->addDays(6); // On-time

        $s7 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0007'],
            [
                'customer_id' => $customer1->id,
                'carrier_id' => $carriers['CMA']->id,
                'origin_id' => $locations['IDKRG']->id,
                'destination_id' => $locations['NLRTM']->id,
                'current_location_id' => null,
                'cargo_type' => 'BIJI_KOPI_GAYO_ORGANIK',
                'weight' => 22000.00,
                'volume' => 58.00,
                'expected_departure' => $s7ExpDep,
                'expected_arrival' => $s7ExpArr,
                'estimated_arrival' => $s7EstArr,
                'actual_departure' => $s7ExpDep,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_A',
                'notes' => 'Komoditas pangan hasil bumi ekspor: Kopi Arabika Gayo Takengon & Pinang Kering Super dari Pelabuhan Krueng Geukueh (Aceh Utara / Lhokseumawe) tujuan Maasvlakte Rotterdam.',
            ]
        );
        $etaService->evaluateDelay($s7);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s7->id,
            'description' => 'Biji Kopi Arabika Gayo Specialty Organic (Bener Meriah / Takengon)',
            'quantity' => 350,
            'weight' => 17500.00,
            'volume' => 45.00,
            'hs_code' => '0901.11',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s7->id,
            'description' => 'Biji Pinang Belah Kering Grade Super Ekspor Aceh',
            'quantity' => 90,
            'weight' => 4500.00,
            'volume' => 13.00,
            'hs_code' => '0802.80',
        ]);

        // Maritime Waypoints leading from Krueng Geukueh (Aceh Utara / Lhokseumawe) to Rotterdam
        // 100% NE-10m WATER-BOUND: Navigates Malacca, Sri Lanka South, Red Sea, Suez, Gibraltar, West Portugal, West Spain, Dover & Rotterdam Fairway
        $waypointsS7 = [
            ['status' => 'CREATED', 'desc' => 'Pendaftaran kargo ekspor kopi Arabika Gayo Organik di Pelabuhan Krueng Geukueh, Aceh Utara.', 'loc' => 'Pelabuhan Krueng Geukueh, Aceh Utara', 'lat' => 5.2442, 'lng' => 97.0225, 'days' => 12],
            ['status' => 'PICKED_UP', 'desc' => 'Pemuatan 350 karung hermetik GrainPro kopi Gayo ke armada kontainer CMA CGM di dermaga KEK Arun.', 'loc' => 'Dermaga Curah Kering Krueng Geukueh', 'lat' => 5.2442, 'lng' => 97.0225, 'days' => 11],
            ['status' => 'IN_TRANSIT', 'desc' => 'Kapal melintasi alur laut luar Krueng Geukueh menuju Selat Malaka barat.', 'loc' => 'Alur Laut Luar Krueng Geukueh', 'lat' => 5.3500, 'lng' => 97.1000, 'days' => 10],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Malaka barat melewati lepas pantai utara Aceh / Sabang menuju Samudra Hindia.', 'loc' => 'Lepas Pantai Sabang / Selat Malaka Barat', 'lat' => 6.0500, 'lng' => 95.3000, 'days' => 9],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran di perairan bebas Samudra Hindia selatan Teluk Benggala pada kecepatan 20 knot.', 'loc' => 'Samudra Hindia (Teluk Benggala Selatan)', 'lat' => 6.1983, 'lng' => 85.9479, 'days' => 8],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Samudra Hindia bagian selatan Sri Lanka (Dondra Head).', 'loc' => 'Samudra Hindia (South Sri Lanka)', 'lat' => 5.8000, 'lng' => 80.1000, 'days' => 7],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki Laut Arab menuju koridor aman Teluk Aden.', 'loc' => 'Laut Arab & Teluk Aden', 'lat' => 12.0000, 'lng' => 45.0000, 'days' => 5],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Bab-el-Mandeb dan alur tengah Laut Merah.', 'loc' => 'Selat Bab-el-Mandeb & Laut Merah', 'lat' => 12.40439, 'lng' => 43.746586, 'days' => 4],
            ['status' => 'IN_TRANSIT', 'desc' => 'Clearance konvoi maritim di Terusan Suez Port Said menuju Laut Mediterania.', 'loc' => 'Terusan Suez / Port Said Gate', 'lat' => 31.3450, 'lng' => 32.3300, 'days' => 3],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Sisilia di Laut Mediterania tengah.', 'loc' => 'Selat Sisilia (Mediterranean Corridor)', 'lat' => 37.215493, 'lng' => 12.086301, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Gibraltar menuju perairan Samudra Atlantik.', 'loc' => 'Selat Gibraltar (Europa Point)', 'lat' => 35.9500, 'lng' => -5.7500, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memutar barat Portugal (Tanjung St. Vincent) menuju Samudra Atlantik Utara.', 'loc' => 'Lepas Pantai Tanjung St. Vincent (Portugal)', 'lat' => 36.8000, 'lng' => -9.2500, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memutar barat laut Spanyol (Tanjung Finisterre, Galicia).', 'loc' => 'Lepas Pantai Tanjung Finisterre (NW Spain)', 'lat' => 43.0000, 'lng' => -9.5000, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi perairan Teluk Biscay menuju Selat Inggris.', 'loc' => 'Teluk Biscay (Perairan Dalam Atlantik)', 'lat' => 47.340067, 'lng' => -6.698867, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Memasuki Selat Inggris bagian barat (Western English Channel).', 'loc' => 'Selat Inggris Barat (English Channel)', 'lat' => 49.738559, 'lng' => -1.992006, 'days' => 0],
            ['status' => 'IN_TRANSIT', 'desc' => '[POSISI TERKINI] Kapal berada di Selat Dover (English Channel) mendekati alur Maasvlakte Port of Rotterdam.', 'loc' => 'Selat Dover (English Channel)', 'lat' => 50.8000, 'lng' => 1.3000, 'days' => 0],
        ];

        foreach ($waypointsS7 as $idx => $wp) {
            TrackingEvent::updateOrCreate([
                'shipment_id' => $s7->id,
                'status' => $wp['status'],
                'location_name' => $wp['loc'],
            ], [
                'description' => $wp['desc'],
                'latitude' => $wp['lat'],
                'longitude' => $wp['lng'],
                'occurred_at' => $wp['days'] > 0 ? Carbon::now()->subDays($wp['days']) : Carbon::now()->subHours(1),
                'is_exception' => false,
                'user_id' => $operator->id,
            ]);
        }

        // Shipment 8: Group C - Port of Brisbane (Australia) -> Pelabuhan Krueng Geukueh (Aceh Utara)
        $s8ExpDep = Carbon::now()->subDays(5);
        $s8ExpArr = Carbon::now()->addDays(5);
        $s8EstArr = Carbon::now()->addDays(5); // On-time

        $s8 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-0008'],
            [
                'customer_id' => $customer2->id,
                'carrier_id' => $carriers['ONE']->id,
                'origin_id' => $locations['AUBNE']->id,
                'destination_id' => $locations['IDKRG']->id,
                'current_location_id' => null,
                'cargo_type' => 'GANDUM_ORGANIK',
                'weight' => 26500.00,
                'volume' => 62.00,
                'expected_departure' => $s8ExpDep,
                'expected_arrival' => $s8ExpArr,
                'estimated_arrival' => $s8EstArr,
                'actual_departure' => $s8ExpDep,
                'current_status' => Shipment::STATUS_IN_TRANSIT,
                'group_scenario' => 'GROUP_C',
                'notes' => 'Impor bahan pangan hasil bumi: Biji Gandum Organik Australian Prime Hard & Jeruk Segar Queensland dari Port of Brisbane menuju Pelabuhan Krueng Geukueh (Aceh Utara).',
            ]
        );
        $etaService->evaluateDelay($s8);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s8->id,
            'description' => 'Biji Gandum Organik Australian Prime Hard (Food-Grade Bulk Bags)',
            'quantity' => 500,
            'weight' => 20000.00,
            'volume' => 46.00,
            'hs_code' => '1001.99',
        ]);

        ShipmentItem::firstOrCreate([
            'shipment_id' => $s8->id,
            'description' => 'Jeruk Navel Segar Queensland Cold-Chain Reefer',
            'quantity' => 250,
            'weight' => 6500.00,
            'volume' => 16.00,
            'hs_code' => '0805.10',
        ]);

        // Maritime Waypoints for Shipment 8 (Brisbane -> Krueng Geukueh, 100% NE-10m Water-Bound)
        $waypointsS8 = [
            ['status' => 'CREATED', 'desc' => 'Booking kargo ekspor biji gandum & jeruk Queensland terdaftar di Port of Brisbane.', 'loc' => 'Fisherman Islands Terminal, Brisbane', 'lat' => -27.3833, 'lng' => 153.1667, 'days' => 5],
            ['status' => 'PICKED_UP', 'desc' => 'Pemuatan kontainer pangan berstandar biosecurity Australia ke armada ONE di Brisbane.', 'loc' => 'Port of Brisbane Container Berth', 'lat' => -27.3833, 'lng' => 153.1667, 'days' => 5],
            ['status' => 'IN_TRANSIT', 'desc' => 'Kapal menyusuri perairan lepas Laut Koral bagian selatan.', 'loc' => 'Laut Koral Selatan (Queensland Offshore)', 'lat' => -23.63446, 'lng' => 151.820068, 'days' => 4],
            ['status' => 'IN_TRANSIT', 'desc' => 'Pelayaran melintasi koridor Laut Koral utara menuju Selat Torres.', 'loc' => 'Laut Koral Utara (Great Barrier Outer)', 'lat' => -18.7000, 'lng' => 147.1000, 'days' => 3],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Selat Torres menuju perairan Laut Arafura.', 'loc' => 'Selat Torres Maritime Passage', 'lat' => -10.449856, 'lng' => 143.019818, 'days' => 3],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi Laut Banda Selatan / Selat Wetar menuju Laut Flores.', 'loc' => 'Selat Wetar & Laut Banda Selatan', 'lat' => -7.970308, 'lng' => 125.296168, 'days' => 2],
            ['status' => 'IN_TRANSIT', 'desc' => 'Berlayar di perairan bebas Laut Jawa Tengah menuju Selat Karimata.', 'loc' => 'Laut Jawa Tengah Corridor', 'lat' => -3.724486, 'lng' => 110.154419, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => 'Melintasi alur utama Selat Singapura menuju Selat Malaka.', 'loc' => 'Selat Singapura Timur (Main Strait)', 'lat' => 1.249295, 'lng' => 104.145848, 'days' => 1],
            ['status' => 'IN_TRANSIT', 'desc' => '[POSISI TERKINI] Kapal berlayar di Selat Malaka Barat Laut mendekati Pelabuhan Krueng Geukueh, Aceh Utara.', 'loc' => 'Selat Malaka Barat Laut (Approach Aceh Utara)', 'lat' => 4.084523, 'lng' => 99.763807, 'days' => 0],
        ];

        foreach ($waypointsS8 as $wp) {
            TrackingEvent::updateOrCreate([
                'shipment_id' => $s8->id,
                'status' => $wp['status'],
                'location_name' => $wp['loc'],
            ], [
                'description' => $wp['desc'],
                'latitude' => $wp['lat'],
                'longitude' => $wp['lng'],
                'occurred_at' => $wp['days'] > 0 ? Carbon::now()->subDays($wp['days']) : Carbon::now()->subHours(2),
                'is_exception' => false,
                'user_id' => $operator->id,
            ]);
        }

        // 8. Notifications
        Notification::firstOrCreate([
            'user_id' => $customer1->id,
            'shipment_id' => $s1->id,
            'title' => 'Inspeksi Karantina Pangan: CT-2026-0001',
            'message' => 'Pemeriksaan kepabeanan karantina ekspor Uni Eropa sedang berlangsung untuk muatan biji kopi di Singapura.',
            'type' => 'EXCEPTION_OPENED',
            'is_read' => false,
        ]);

        Notification::firstOrCreate([
            'user_id' => $customer2->id,
            'shipment_id' => $s4->id,
            'title' => 'Karantina Selesai: CT-2026-0004',
            'message' => 'Dokumen biosecurity buah tropis telah disetujui karantina Australia. Pengiriman berlanjut sesuai jadwal.',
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
            'new_values' => ['status' => 'CargoTrace Agro-Logistics Initialized for UAS Grading'],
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

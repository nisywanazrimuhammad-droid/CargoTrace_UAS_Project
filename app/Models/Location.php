<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'city',
        'country',
        'country_code',
        'type',
        'latitude',
        'longitude',
    ];

    protected $appends = [
        'facilities',
        'commodities',
        'regional_description',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function originShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'origin_id');
    }

    public function destinationShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'destination_id');
    }

    public function currentShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'current_location_id');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'location_id');
    }

    /**
     * Regional facilities available at this port/hub.
     */
    public function getFacilitiesAttribute(): array
    {
        $map = [
            'GBLIV' => [
                'Liverpool2 Deep-water Container Terminal (Draught 16.5m)',
                'Seaforth Bulk Grain Silos & Agri-bulk Terminal (Kapasitas 100.000 ton)',
                'DEFRA Biosecurity & Organic Food Import Inspection Post',
                'Cold-Chain Temperature Controlled Storage (-25°C s/d +15°C)',
                'Direct Intermodal Rail Freight Interchange (Liverpool - Manchester - London)',
            ],
            'IDJKT' => [
                'Jakarta International Container Terminal (JICT 1 & 2)',
                'Karantina Pertanian & Uji Residu Pangan Tanjung Priok',
                'Integrated Food-Grade Cold Storage & Reefer Plugs Hub',
                'Dermaga Khusus Ekspor Biji-bijian & Komoditas Hasil Bumi',
                'Direct Highway Access to Java Agricultural Hinterlands',
            ],
            'IDKRG' => [
                'Dermaga Curah Kering & Petikemas Krueng Geukueh (Aceh Utara)',
                'Terminal Logistik Komoditas Agro KEK Arun Lhokseumawe',
                'Balai Karantina Pertanian & Sertifikasi Mutu Ekspor Pangan Lhokseumawe',
                'Pergudangan Ekspor Biji Kopi Gayo Organik & Pinang Kering',
                'Akses Langsung Jalur Pelayaran Internasional Selat Malaka',
            ],
            'IDBLW' => [
                'Belawan International Container Terminal (BICT Medan)',
                'Terminal Curah & Komoditas Hasil Bumi Ujung Baru Belawan',
                'Balai Besar Karantina Pertanian Belawan (Phytosanitary & Food Safety)',
                'Integrated Cold Storage & Reefer Yard Komoditas Pangan Sumatera',
                'Jalur Kereta Api Barang Logistik Belawan - Kawasan Agro Sumatera Utara',
            ],
            'SGSIN' => [
                'PSA Tuas Mega Automated Container Terminal',
                'International Food Transshipment & Reefer Hub',
                'Singapore Food Agency (SFA) Phytosanitary Clearance Station',
                'Deep-water Bunkering & Maritime Navigation Control Tower',
            ],
            'NLRTM' => [
                'Maasvlakte 2 Automated Megaship Container Terminals',
                'Rotterdam Cool Port (Cold Chain Perishables Hub)',
                'NVWA European Food Safety & Biosecurity Border Inspection Post',
                'European Inland Barge & Direct Rail Cargo Network',
            ],
            'DEHAM' => [
                'HHLA Container Terminal Altenwerder (CTA) Green Berths',
                'Fasilitas Pergudangan Kopi & Rempah Bersejarah Speicherstadt',
                'Federal German Phytosanitary & Organic Food Customs Gate',
                'Central European Trans-National Freight Rail Terminal',
            ],
            'CNSHA' => [
                'Yangshan Deep-Water Automated Port Terminal',
                'Shanghai Cold-Chain Reefer & Perishables Inspection Hub',
                'China Customs Food Safety Quarantine Station',
                'Yangtze River Delta Intermodal Feeder System',
            ],
            'USLAX' => [
                'Pier 400 APM Terminals (Deep-water Berths 17m)',
                'Pacific Coast Food-grade Reefer Distribution Park',
                'USDA APHIS & US-FDA Food Import Inspection Station',
                'Alameda Corridor Dedicated Freight Rail Expressway',
            ],
            'AUBNE' => [
                'Fisherman Islands Dedicated Container Berths',
                'Queensland Cold-Chain & Perishable Agricultural Logistics Park',
                'Australian DAFF Biosecurity & Quarantine Inspection Station',
                'Dual-Gauge Dedicated Rail Freight Terminal',
            ],
            'AUSYD' => [
                'Port Botany Patrick & DP World Container Terminals',
                'Sydney Metropolitan Food & Reefer Logistics Hub',
                'Australian Biosecurity Import Inspection Gate',
                'Enfield Intermodal Direct Rail Freight Terminal',
            ],
        ];

        return $map[$this->code] ?? [
            'Container Handling Berths',
            'Cargo Inspection Station',
            'Logistics Warehouse Facility',
        ];
    }

    /**
     * Primary agricultural produce & food commodities processed at this location.
     */
    public function getCommoditiesAttribute(): array
    {
        $map = [
            'GBLIV' => [
                'Biji Kopi Arabika Mandheling & Gayo',
                'Biji Kakao Fermentasi Organik Bali',
                'Gula Tebu Alami & Sirup Organik',
                'Minyak Nabati Food-Grade & Lemak Nabati',
                'Bahan Pangan Kering & Biji-bijian Olahan',
            ],
            'IDJKT' => [
                'Biji Kopi Arabika Gayo & Toraja Organik',
                'Lada Hitam Lampung Butir Kering',
                'Biji Pala Banda Utuh (Nutmeg)',
                'Beras Pandan Wangi & Beras Merah',
                'Buah Manggis & Buah Naga Segar',
            ],
            'IDKRG' => [
                'Biji Kopi Arabika Gayo Organik (Takengon & Bener Meriah)',
                'Biji Pinang Kering Super (Betel Nuts)',
                'Minyak Atsiri Nilam Murni Aceh (Patchouli)',
                'Biji Kakao Fermentasi Pidie & Aceh Utara',
                'Pisang Barangan & Rempah Kering Tradisional',
            ],
            'IDBLW' => [
                'Biji Kopi Arabika Mandheling & Sidikalang Grade 1',
                'Biji Kakao Fermentasi Ekspor Deli Serdang',
                'Minyak Nabati Sawit Pangan & Minyak Goreng Higienis',
                'Sayuran Segar Dataran Tinggi Berastagi (Karo)',
                'Rempah-rempah & Jahe Gajah Sumatera',
            ],
            'SGSIN' => [
                'Transshipment Komoditas Pangan Asia Pasifik',
                'Hasil Laut & Seafood Beku (Reefer Cold-chain)',
                'Kopi Hijau & Teh Pilihan Ekspor',
                'Rempah Nusantara Kering',
            ],
            'NLRTM' => [
                'Biji Kopi Arabika Hijau (Green Beans)',
                'Buah-buahan Tropis Segar Impor',
                'Biji Kakao & Rempah Ekspor',
                'Bahan Pangan Segar Rantai Dingin',
            ],
            'DEHAM' => [
                'Kopi Arabika Single Origin Spesialisasi',
                'Lada Hitam Lampung & Biji Pala Banda',
                'Teh Hijau & Teh Hitam Organik',
                'Kacang-kacangan & Pangan Kering Ekspor',
            ],
            'CNSHA' => [
                'Udang Vaname Beku IQF & Ikan Laut Segar',
                'Tuna Yellowfin Loin Beku Sashimi Grade',
                'Biji-bijian Pangan & Gandum',
                'Buah-buahan Subtropis & Tropis Segar',
            ],
            'USLAX' => [
                'Udang Vaname Kupas Beku Grade Ekspor',
                'Tuna Sashimi Rantai Dingin (-25°C)',
                'Beras Organik Kemasan Ritel Vacuum',
                'Kopi Arabika & Kakao Spesialti',
            ],
            'AUBNE' => [
                'Buah Manggis Segar Grade Super Ekspor',
                'Buah Naga Merah Segar Organik',
                'Sayuran & Hortikultura Controlled Atmosphere',
                'Bahan Makanan Segar Rantai Dingin',
            ],
            'AUSYD' => [
                'Beras Pandan Wangi Premium Kemasan Kedap Udara',
                'Beras Merah Organik Nutrisi Tinggi',
                'Bumbu Masak & Rempah Tradisional Indonesia',
                'Kopi Biji Sangrai & Biji Mentah',
            ],
        ];

        return $map[$this->code] ?? [
            'Komoditas Pangan Umum',
            'Produk Pertanian & Hasil Bumi',
        ];
    }

    /**
     * Regional overview and strategic maritime role.
     */
    public function getRegionalDescriptionAttribute(): string
    {
        $map = [
            'GBLIV' => 'Gerbang logistik maritim utama pantai barat Britania Raya (UK), pelabuhan strategis impor komoditas kopi, kakao, dan pangan olahan ke pasar Inggris Raya dan Irlandia.',
            'IDJKT' => 'Pelabuhan kontainer utama Republik Indonesia di Laut Jawa, sentra ekspor komoditas hasil bumi nusantara, kopi single-origin, rempah-rempah, dan beras organik.',
            'IDKRG' => 'Pelabuhan laut strategis di pesisir utara Aceh (Kabupaten Aceh Utara / Kota Lhokseumawe), gerbang utama ekspor kopi Arabika Gayo dan komoditas agro Kawasan Ekonomi Khusus (KEK) Arun menuju Selat Malaka dan pasar dunia.',
            'IDBLW' => 'Pelabuhan ekspor tersibuk dan terbesar di Pulau Sumatera yang berpusat di Kota Medan, hub maritim Selat Malaka untuk ekspor kopi Mandheling, kakao, dan komoditas pangan dataran tinggi Sumatera Utara ke Eropa dan Asia.',
            'SGSIN' => 'Hub transshipment tersibuk di Selat Malaka, pusat konsolidasi logistik maritim hasil bumi Asia Tenggara menuju jaringan distribusi global.',
            'NLRTM' => 'Pelabuhan laut terbesar di benua Eropa, gerbang utama distribusi pangan rantai dingin dan hasil bumi untuk pasar Uni Eropa.',
            'DEHAM' => 'Pusat perdagangan kopi dan rempah bersejarah di Eropa Tengah, terhubung dengan jalur kereta kargo langsung ke Jerman, Austria, dan Eropa Timur.',
            'CNSHA' => 'Pelabuhan kontainer volume terbesar di dunia, gerbang utama produk perikanan laut dan rantai dingin Asia Pasifik.',
            'USLAX' => 'Gerbang logistik maritim terbesar di Pantai Barat Amerika Serikat, melayani distribusi rantai dingin hasil laut dan komoditas pangan Pasifik.',
            'AUBNE' => 'Pusat maritim terkemuka di Queensland Australia, spesialisasi dalam logistik pangan segar atmosfer terkontrol dan biosecurity pertanian.',
            'AUSYD' => 'Pelabuhan kontainer utama New South Wales melayani pasar metropolitan Sydney dan pusat distribusi bahan makanan pokok kemasan vacuum.',
        ];

        return $map[$this->code] ?? 'Fasilitas pelabuhan laut internasional untuk transit dan distribusi kargo logistik pangan hasil bumi.';
    }
}

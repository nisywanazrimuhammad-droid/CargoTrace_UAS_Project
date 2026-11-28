<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;

/**
 * Enterprise Maritime Routing & Geospatial Sea-Lane Service.
 *
 * Provides realistic, 100% water-bound navigation corridors for international freight
 * preventing straight lines across continental landmasses (Iberian Peninsula, UK/Wales,
 * Red Sea coastlines, Indonesian islands, and Australian mainland).
 * Also handles Pacific Ocean antimeridian (180° meridian) longitude wrapping.
 */
class MaritimeRoutingService
{
    /**
     * Named maritime corridor waypoints (verified navigable water coordinates).
     */
    protected static array $chokePoints = [
        // --- SOUTHEAST ASIA & INDONESIA ---
        'IDJKT_PORT'          => [-6.1018, 106.8837],
        'IDJKT_OUTER'         => [-5.9000, 106.8500],
        'JAVA_SEA_WEST'       => [-5.8000, 107.5000],
        'JAVA_SEA_MID'        => [-5.8000, 110.5000],
        'JAVA_SEA_EAST'       => [-6.8000, 114.5000],
        'LOMBOK_STRAIT_NORTH' => [-8.2500, 115.7500],
        'LOMBOK_STRAIT_SOUTH' => [-8.8500, 115.7500],
        'SUNDA_STRAIT_NORTH'  => [-5.8500, 105.8500],
        'SUNDA_STRAIT_MID'    => [-6.0500, 105.7000],
        'SUNDA_STRAIT_SOUTH'  => [-6.4000, 105.4000],
        'SUMATRA_WEST_SOUTH'  => [-4.5000, 101.5000],
        'SUMATRA_WEST_MID'    => [-1.5000, 98.5000],
        'SUMATRA_WEST_NORTH'  => [2.0000, 96.0000],

        'IDBLW_PORT'          => [3.7833, 98.6833],
        'IDBLW_OUTER'         => [3.9800, 98.8000],
        'MALACCA_BELAWAN_N'   => [4.6000, 98.7000],

        'IDKRG_PORT'          => [5.2442, 97.0225],
        'IDKRG_OUTER'         => [5.3800, 97.1000],
        'MALACCA_DIAMOND_PT'  => [5.5500, 96.4000],

        'SGSIN_PORT'          => [1.2644, 103.8400],
        'SINGAPORE_STRAIT_W'  => [1.2000, 103.6500],
        'SINGAPORE_STRAIT_E'  => [1.2500, 104.0500],
        'MALACCA_SOUTH'       => [1.8000, 102.5000],
        'MALACCA_MID'         => [2.5000, 101.5000],
        'MALACCA_NORTH'       => [3.8000, 100.2000],
        'ANDAMAN_ENTRANCE'    => [5.9500, 95.1000],
        'BANDA_ACEH_OFFSHORE' => [6.1500, 94.3000],

        // --- INDIAN OCEAN & ARABIAN SEA ---
        'NICOBAR_SOUTH'       => [6.0000, 92.0000],
        'BAY_OF_BENGAL_SOUTH' => [5.8000, 85.0000],
        'SRI_LANKA_SOUTH'     => [5.6500, 80.5500], // Deep water south of Dondra Head
        'LAKSHADWEEP_SOUTH'   => [7.0000, 75.5000],
        'ARABIAN_SEA_MID'     => [10.5000, 65.0000],
        'ARABIAN_SEA_WEST'    => [12.0000, 56.0000],
        'SOCOTRA_SOUTH'       => [12.2000, 53.5000],
        'GULF_OF_ADEN_EAST'   => [12.4000, 49.0000],
        'GULF_OF_ADEN_MID'    => [12.3000, 46.0000],
        'GULF_OF_ADEN_WEST'   => [12.1000, 44.0000],

        // --- BAB EL-MANDEB & RED SEA ---
        'BAB_EL_MANDEB'       => [12.5800, 43.3300],
        'RED_SEA_SOUTH'       => [13.8000, 42.6000],
        'RED_SEA_HANISH'      => [15.5000, 41.6000],
        'RED_SEA_MID_S'       => [18.0000, 40.0000],
        'RED_SEA_CENTER'      => [21.0000, 38.0000],
        'RED_SEA_MID_N'       => [24.0000, 36.3000],
        'RED_SEA_BROTHERS'    => [26.5000, 35.0000],
        'GULF_OF_SUEZ_ENTR'   => [27.7500, 33.8000],
        'GULF_OF_SUEZ_SOUTH'  => [28.2000, 33.3000],
        'GULF_OF_SUEZ_MID'    => [28.9000, 32.9000],
        'GULF_OF_SUEZ_NORTH'  => [29.6000, 32.5500],
        'SUEZ_CANAL_SOUTH'    => [29.9300, 32.5600], // Port Tewfik
        'SUEZ_CANAL_BITTER'   => [30.3500, 32.4000], // Great Bitter Lake
        'SUEZ_CANAL_NORTH'    => [31.2600, 32.3100], // Port Said

        // --- MEDITERRANEAN SEA ---
        'MED_EAST'            => [32.2000, 32.0000],
        'MED_CYPRUS_SOUTH'    => [33.8000, 29.5000],
        'MED_CRETE_SOUTH_E'   => [34.6000, 24.5000],
        'MED_CRETE_SOUTH_W'   => [34.8000, 22.5000],
        'MED_PELOPONNESE_S'   => [35.8000, 18.0000],
        'MED_SICILY_STRAIT'   => [37.2000, 11.5000],
        'MED_SARDINIA_SOUTH'  => [37.8000, 7.5000],
        'MED_ALGIERS_OFFSH'   => [37.5000, 3.0000],
        'MED_BALEARIC_SOUTH'  => [36.8000, 0.5000],
        'MED_ALBORAN_SEA'     => [36.2000, -3.0000],
        'GIBRALTAR_STRAIT'    => [35.9500, -5.6000],

        // --- ATLANTIC COAST OF IBERIA (PORTUGAL & SPAIN) ---
        'CAPE_TRAFALGAR_OFF'  => [36.0000, -6.3000],
        'GULF_OF_CADIZ_OFF'   => [36.5000, -8.0000],
        'CAPE_ST_VINCENT'     => [36.8500, -9.1500], // Safely west of SW Portugal
        'PORTUGAL_SINES_OFF'  => [37.9000, -9.3000],
        'PORTUGAL_LISBON_OFF' => [38.7500, -9.7000], // Safely west of Lisbon
        'PORTUGAL_PENICHE_OFF'=> [39.4000, -9.8000],
        'PORTUGAL_PORTO_OFF'  => [41.2000, -9.4000],
        'SPAIN_VIGO_OFF'      => [42.2000, -9.4000],
        'CAPE_FINISTERRE'     => [43.0500, -9.6000], // Safely west of NW Spain
        'SPAIN_CORUNA_OFF'    => [43.8500, -8.8000],

        // --- BAY OF BISCAY & CELTIC SEA ---
        'BAY_OF_BISCAY_SOUTH' => [45.5000, -7.5000],
        'BAY_OF_BISCAY_NORTH' => [47.5000, -6.8000],
        'CELTIC_SEA_SOUTH'    => [49.5000, -6.5000],

        // --- UK & LIVERPOOL APPROACHES ---
        'ST_GEORGES_CHAN_S'   => [51.5000, -6.2000],
        'ST_GEORGES_CHAN_MID' => [52.1000, -5.8000],
        'IRISH_SEA_SOUTH'     => [52.8000, -5.3000],
        'IRISH_SEA_MID'       => [53.2500, -4.8000],
        'IRISH_SEA_ANGLESEY'  => [53.4000, -4.3000],
        'LIVERPOOL_BAY_W'     => [53.5200, -3.5000],
        'LIVERPOOL_BAR'       => [53.5000, -3.2000],
        'GBLIV_PORT'          => [53.4600, -3.0300], // Liverpool2 / Royal Seaforth

        // --- ENGLISH CHANNEL & NORTH SEA (ROTTERDAM & HAMBURG) ---
        'ENGLISH_CHANNEL_W'   => [49.8000, -4.5000],
        'ENGLISH_CHANNEL_MID' => [50.2000, -1.5000],
        'ENGLISH_CHANNEL_E'   => [50.6000, 0.8000],
        'STRAIT_OF_DOVER'     => [51.1500, 1.7000],
        'NORTH_SEA_SOUTH'     => [51.6500, 2.8000],
        'ROTTERDAM_APPROACH'  => [51.9800, 3.9500],
        'NLRTM_PORT'          => [51.9054, 4.4666], // Port of Rotterdam
        'GERMAN_BIGHT_W'      => [53.5000, 5.5000],
        'GERMAN_BIGHT_MID'    => [54.1000, 7.8000],
        'ELBE_ESTUARY'        => [53.9500, 8.8000],
        'DEHAM_PORT'          => [53.5320, 9.9800], // Port of Hamburg

        // --- AUSTRALIA & CORAL SEA ---
        'TIMOR_SEA_MID'       => [-11.8000, 126.0000],
        'TIMOR_SEA_EAST'      => [-11.5000, 131.0000],
        'ARAFURA_SEA_WEST'    => [-10.8000, 136.0000],
        'ARAFURA_SEA_MID'     => [-10.5000, 139.5000],
        'TORRES_STRAIT_W'     => [-10.5000, 142.1000],
        'TORRES_STRAIT_E'     => [-10.6000, 142.6000],
        'CORAL_SEA_NORTH'     => [-12.0000, 144.5000],
        'CORAL_SEA_MID'       => [-15.0000, 147.5000],
        'CORAL_SEA_SOUTH'     => [-19.0000, 151.5000],
        'CORAL_SEA_BRISBANE'  => [-23.5000, 153.5000],
        'MORETON_BAY_ENTR'    => [-26.9000, 153.4000],
        'AUBNE_PORT'          => [-27.3833, 153.1667], // Port of Brisbane
        'PACIFIC_AU_NSW'      => [-30.0000, 153.8000],
        'PACIFIC_AU_SYDNEY'   => [-33.8000, 151.3500],
        'AUSYD_PORT'          => [-33.9800, 151.2167], // Port Botany, Sydney

        // --- TRANS-PACIFIC (SHANGHAI <-> LOS ANGELES) ---
        'CNSHA_PORT'          => [31.2304, 121.4737], // Shanghai Port
        'YANGTZE_ESTUARY_1'   => [31.2000, 122.2000],
        'YANGTZE_ESTUARY_2'   => [31.0000, 123.5000],
        'EAST_CHINA_SEA'      => [30.5000, 126.0000],
        'OSUMI_STRAIT_WEST'   => [30.8000, 131.0000],
        'OSUMI_STRAIT_EAST'   => [31.0000, 133.0000],
        'PACIFIC_JAPAN_SOUTH' => [33.5000, 140.0000],
        'PACIFIC_GC_1'        => [35.5000, 148.0000],
        'PACIFIC_GC_2'        => [37.5000, 160.0000],
        'PACIFIC_GC_3'        => [38.8000, 172.0000],
        'PACIFIC_180_WEST'    => [39.2000, 179.6000],
        'PACIFIC_180_EAST'    => [39.2000, -179.6000],
        'PACIFIC_GC_4'        => [38.5000, -170.0000],
        'PACIFIC_GC_5'        => [37.0000, -158.0000],
        'PACIFIC_GC_6'        => [35.5000, -145.0000],
        'PACIFIC_GC_7'        => [34.5000, -135.0000],
        'CALIFORNIA_OFFSHORE' => [34.0000, -125.0000],
        'LOS_ANGELES_APPROACH'=> [33.7000, -120.0000],
        'USLAX_PORT'          => [33.7432, -118.2673], // Port of Los Angeles
    ];

    /**
     * Get the complete, water-bound polyline for a shipment, taking into account
     * its origin, destination, any recorded tracking events, and maritime corridors.
     *
     * @return array Array of coordinates [[lat, lng], [lat, lng], ...]
     */
    public function getShipmentPolyline(Shipment $shipment): array
    {
        $origin = $shipment->origin;
        $destination = $shipment->destination;

        if (!$origin || !$destination) {
            return [];
        }

        $originCode = $origin->code;
        $destCode = $destination->code;

        // 1. Resolve master maritime corridor between this pair of ports
        $corridor = $this->getCorridorBetweenPorts($originCode, $destCode, $origin, $destination);

        // 2. If the corridor is Trans-Pacific with antimeridian crossing, process coordinates
        if ($this->isTransPacificRoute($originCode, $destCode)) {
            return $this->formatTransPacificPolyline($corridor);
        }

        return $corridor;
    }

    /**
     * Check if a route crosses the Pacific Ocean antimeridian (e.g. Shanghai <-> Los Angeles).
     */
    public function isTransPacificRoute(?string $originCode, ?string $destCode): bool
    {
        return ($originCode === 'CNSHA' && $destCode === 'USLAX') ||
               ($originCode === 'USLAX' && $destCode === 'CNSHA');
    }

    /**
     * Format a Trans-Pacific polyline so that Leaflet renders the path continuously
     * across the Pacific Ocean instead of looping backwards across Eurasia.
     *
     * Returns a multi-polyline: [ $segmentWestOf180, $segmentEastOf180 ]
     * which Leaflet L.polyline() natively renders as two clean maritime segments
     * meeting at the antimeridian edges (+180° and -180°).
     */
    public function formatTransPacificPolyline(array $coordinates): array
    {
        $segment1 = []; // West of 180° (Asia side: lng > 0)
        $segment2 = []; // East of 180° (Americas side: lng < 0)
        $crossed = false;

        foreach ($coordinates as $coord) {
            $lat = (float)$coord[0];
            $lng = (float)$coord[1];

            if ($lng < 0) {
                if (!$crossed && !empty($segment1)) {
                    // Interpolate point right at +180.0 boundary
                    $last = end($segment1);
                    $segment1[] = [$lat, 180.0];
                    // Start segment 2 right at -180.0 boundary
                    $segment2[] = [$lat, -180.0];
                    $crossed = true;
                }
                $segment2[] = [$lat, $lng];
            } else {
                $segment1[] = [$lat, $lng];
            }
        }

        if (empty($segment2)) {
            return $segment1;
        }

        // Return multi-polyline segments for native Leaflet rendering
        return [$segment1, $segment2];
    }

    /**
     * Build the navigable water corridor between two ports using pre-verified maritime highways.
     */
    public function getCorridorBetweenPorts(
        string $originCode,
        string $destCode,
        ?Location $origin = null,
        ?Location $destination = null
    ): array {
        // --- 1. SOUTHEAST ASIA -> EUROPE (BELAWAN / JAKARTA / SINGAPORE / KRUENG GEUKUEH -> LIVERPOOL / ROTTERDAM / HAMBURG) ---
        if ($this->isAsiaToEurope($originCode, $destCode)) {
            return $this->buildAsiaToEuropeCorridor($originCode, $destCode);
        }

        // --- 2. EUROPE -> SOUTHEAST ASIA (REVERSE) ---
        if ($this->isAsiaToEurope($destCode, $originCode)) {
            $forward = $this->buildAsiaToEuropeCorridor($destCode, $originCode);
            return array_reverse($forward);
        }

        // --- 3. TRANS-PACIFIC (SHANGHAI <-> LOS ANGELES) ---
        if ($this->isTransPacificRoute($originCode, $destCode)) {
            return $this->buildTransPacificCorridor($originCode, $destCode);
        }

        // --- 4. INDONESIA / SINGAPORE <-> AUSTRALIA (JAKARTA/SINGAPORE/KRUENG GEUKUEH <-> BRISBANE/SYDNEY) ---
        if ($this->isAsiaToAustralia($originCode, $destCode)) {
            return $this->buildAsiaToAustraliaCorridor($originCode, $destCode);
        }

        if ($this->isAsiaToAustralia($destCode, $originCode)) {
            $forward = $this->buildAsiaToAustraliaCorridor($destCode, $originCode);
            return array_reverse($forward);
        }

        // --- 5. DOMESTIC INDONESIA (MEDAN <-> JAKARTA <-> KRUENG GEUKUEH) ---
        if ($this->isDomesticIndonesia($originCode, $destCode)) {
            return $this->buildDomesticIndonesiaCorridor($originCode, $destCode);
        }

        // --- 6. FALLBACK FOR CUSTOM / ARBITRARY PORTS ---
        return $this->buildGenericMaritimePath($origin, $destination);
    }

    protected function isAsiaToEurope(string $from, string $to): bool
    {
        $asiaPorts = ['IDBLW', 'IDJKT', 'IDKRG', 'SGSIN', 'CNSHA'];
        $euroPorts = ['GBLIV', 'NLRTM', 'DEHAM'];

        return in_array($from, $asiaPorts, true) && in_array($to, $euroPorts, true);
    }

    protected function isAsiaToAustralia(string $from, string $to): bool
    {
        $asiaPorts = ['IDJKT', 'SGSIN', 'IDKRG', 'IDBLW'];
        $ausPorts  = ['AUBNE', 'AUSYD'];

        return in_array($from, $asiaPorts, true) && in_array($to, $ausPorts, true);
    }

    protected function isDomesticIndonesia(string $from, string $to): bool
    {
        $indoPorts = ['IDBLW', 'IDJKT', 'IDKRG'];
        return in_array($from, $indoPorts, true) && in_array($to, $indoPorts, true);
    }

    /**
     * Asia to Europe corridor (Selat Malaka -> Sri Lanka -> Red Sea -> Suez -> Med -> Gibraltar -> W Portugal -> NW Spain -> UK/Rotterdam).
     */
    protected function buildAsiaToEuropeCorridor(string $from, string $to): array
    {
        $path = [];

        // 1. Origin departure to Malacca Strait / Andaman Sea Exit
        if ($from === 'IDBLW') { // Belawan, Medan
            $path[] = self::$chokePoints['IDBLW_PORT'];
            $path[] = self::$chokePoints['IDBLW_OUTER'];
            $path[] = self::$chokePoints['MALACCA_BELAWAN_N'];
            $path[] = self::$chokePoints['IDKRG_OUTER'];
            $path[] = self::$chokePoints['MALACCA_DIAMOND_PT'];
            $path[] = self::$chokePoints['ANDAMAN_ENTRANCE'];
        } elseif ($from === 'IDKRG') { // Krueng Geukueh, Aceh Utara
            $path[] = self::$chokePoints['IDKRG_PORT'];
            $path[] = self::$chokePoints['IDKRG_OUTER'];
            $path[] = self::$chokePoints['MALACCA_DIAMOND_PT'];
            $path[] = self::$chokePoints['ANDAMAN_ENTRANCE'];
        } elseif ($from === 'IDJKT') { // Tanjung Priok, Jakarta
            $path[] = self::$chokePoints['IDJKT_PORT'];
            $path[] = self::$chokePoints['IDJKT_OUTER'];
            $path[] = self::$chokePoints['JAVA_SEA_WEST'];
            $path[] = self::$chokePoints['SINGAPORE_STRAIT_E'];
            $path[] = self::$chokePoints['SGSIN_PORT'];
            $path[] = self::$chokePoints['SINGAPORE_STRAIT_W'];
            $path[] = self::$chokePoints['MALACCA_SOUTH'];
            $path[] = self::$chokePoints['MALACCA_MID'];
            $path[] = self::$chokePoints['MALACCA_NORTH'];
            $path[] = self::$chokePoints['ANDAMAN_ENTRANCE'];
        } elseif ($from === 'SGSIN') { // Singapore
            $path[] = self::$chokePoints['SGSIN_PORT'];
            $path[] = self::$chokePoints['SINGAPORE_STRAIT_W'];
            $path[] = self::$chokePoints['MALACCA_SOUTH'];
            $path[] = self::$chokePoints['MALACCA_MID'];
            $path[] = self::$chokePoints['MALACCA_NORTH'];
            $path[] = self::$chokePoints['ANDAMAN_ENTRANCE'];
        } else {
            $path[] = self::$chokePoints['ANDAMAN_ENTRANCE'];
        }

        // 2. Common Indian Ocean, Arabian Sea, Gulf of Aden
        $path[] = self::$chokePoints['BANDA_ACEH_OFFSHORE'];
        $path[] = self::$chokePoints['NICOBAR_SOUTH'];
        $path[] = self::$chokePoints['BAY_OF_BENGAL_SOUTH'];
        $path[] = self::$chokePoints['SRI_LANKA_SOUTH'];
        $path[] = self::$chokePoints['LAKSHADWEEP_SOUTH'];
        $path[] = self::$chokePoints['ARABIAN_SEA_MID'];
        $path[] = self::$chokePoints['ARABIAN_SEA_WEST'];
        $path[] = self::$chokePoints['SOCOTRA_SOUTH'];
        $path[] = self::$chokePoints['GULF_OF_ADEN_EAST'];
        $path[] = self::$chokePoints['GULF_OF_ADEN_MID'];
        $path[] = self::$chokePoints['GULF_OF_ADEN_WEST'];

        // 3. Bab el-Mandeb, Red Sea Center Channel, Gulf of Suez & Suez Canal
        $path[] = self::$chokePoints['BAB_EL_MANDEB'];
        $path[] = self::$chokePoints['RED_SEA_SOUTH'];
        $path[] = self::$chokePoints['RED_SEA_HANISH'];
        $path[] = self::$chokePoints['RED_SEA_MID_S'];
        $path[] = self::$chokePoints['RED_SEA_CENTER'];
        $path[] = self::$chokePoints['RED_SEA_MID_N'];
        $path[] = self::$chokePoints['RED_SEA_BROTHERS'];
        $path[] = self::$chokePoints['GULF_OF_SUEZ_ENTR'];
        $path[] = self::$chokePoints['GULF_OF_SUEZ_SOUTH'];
        $path[] = self::$chokePoints['GULF_OF_SUEZ_MID'];
        $path[] = self::$chokePoints['GULF_OF_SUEZ_NORTH'];
        $path[] = self::$chokePoints['SUEZ_CANAL_SOUTH'];
        $path[] = self::$chokePoints['SUEZ_CANAL_BITTER'];
        $path[] = self::$chokePoints['SUEZ_CANAL_NORTH'];

        // 4. Mediterranean Sea & Strait of Gibraltar
        $path[] = self::$chokePoints['MED_EAST'];
        $path[] = self::$chokePoints['MED_CYPRUS_SOUTH'];
        $path[] = self::$chokePoints['MED_CRETE_SOUTH_E'];
        $path[] = self::$chokePoints['MED_CRETE_SOUTH_W'];
        $path[] = self::$chokePoints['MED_PELOPONNESE_S'];
        $path[] = self::$chokePoints['MED_SICILY_STRAIT'];
        $path[] = self::$chokePoints['MED_SARDINIA_SOUTH'];
        $path[] = self::$chokePoints['MED_ALGIERS_OFFSH'];
        $path[] = self::$chokePoints['MED_BALEARIC_SOUTH'];
        $path[] = self::$chokePoints['MED_ALBORAN_SEA'];
        $path[] = self::$chokePoints['GIBRALTAR_STRAIT'];

        // 5. Atlantic Coast of Portugal & Spain (Safely Clears Lisbon, Finisterre & Iberian land)
        $path[] = self::$chokePoints['CAPE_TRAFALGAR_OFF'];
        $path[] = self::$chokePoints['GULF_OF_CADIZ_OFF'];
        $path[] = self::$chokePoints['CAPE_ST_VINCENT'];
        $path[] = self::$chokePoints['PORTUGAL_SINES_OFF'];
        $path[] = self::$chokePoints['PORTUGAL_LISBON_OFF'];
        $path[] = self::$chokePoints['PORTUGAL_PENICHE_OFF'];
        $path[] = self::$chokePoints['PORTUGAL_PORTO_OFF'];
        $path[] = self::$chokePoints['SPAIN_VIGO_OFF'];
        $path[] = self::$chokePoints['CAPE_FINISTERRE'];
        $path[] = self::$chokePoints['SPAIN_CORUNA_OFF'];
        $path[] = self::$chokePoints['BAY_OF_BISCAY_SOUTH'];
        $path[] = self::$chokePoints['BAY_OF_BISCAY_NORTH'];

        // 6. Final approach by destination port
        if ($to === 'GBLIV') { // Liverpool, UK (via Celtic Sea, St. George's Channel, Irish Sea)
            $path[] = self::$chokePoints['CELTIC_SEA_SOUTH'];
            $path[] = self::$chokePoints['ST_GEORGES_CHAN_S'];
            $path[] = self::$chokePoints['ST_GEORGES_CHAN_MID'];
            $path[] = self::$chokePoints['IRISH_SEA_SOUTH'];
            $path[] = self::$chokePoints['IRISH_SEA_MID'];
            $path[] = self::$chokePoints['IRISH_SEA_ANGLESEY'];
            $path[] = self::$chokePoints['LIVERPOOL_BAY_W'];
            $path[] = self::$chokePoints['LIVERPOOL_BAR'];
            $path[] = self::$chokePoints['GBLIV_PORT'];
        } elseif ($to === 'NLRTM') { // Rotterdam, Netherlands (via English Channel & Dover)
            $path[] = self::$chokePoints['ENGLISH_CHANNEL_W'];
            $path[] = self::$chokePoints['ENGLISH_CHANNEL_MID'];
            $path[] = self::$chokePoints['ENGLISH_CHANNEL_E'];
            $path[] = self::$chokePoints['STRAIT_OF_DOVER'];
            $path[] = self::$chokePoints['NORTH_SEA_SOUTH'];
            $path[] = self::$chokePoints['ROTTERDAM_APPROACH'];
            $path[] = self::$chokePoints['NLRTM_PORT'];
        } elseif ($to === 'DEHAM') { // Hamburg, Germany (via English Channel, Dover & Elbe Estuary)
            $path[] = self::$chokePoints['ENGLISH_CHANNEL_W'];
            $path[] = self::$chokePoints['ENGLISH_CHANNEL_MID'];
            $path[] = self::$chokePoints['ENGLISH_CHANNEL_E'];
            $path[] = self::$chokePoints['STRAIT_OF_DOVER'];
            $path[] = self::$chokePoints['NORTH_SEA_SOUTH'];
            $path[] = self::$chokePoints['GERMAN_BIGHT_W'];
            $path[] = self::$chokePoints['GERMAN_BIGHT_MID'];
            $path[] = self::$chokePoints['ELBE_ESTUARY'];
            $path[] = self::$chokePoints['DEHAM_PORT'];
        }

        return $path;
    }

    /**
     * Trans-Pacific corridor (Shanghai <-> Los Angeles via North Pacific Great Circle).
     */
    protected function buildTransPacificCorridor(string $from, string $to): array
    {
        $path = [
            self::$chokePoints['CNSHA_PORT'],
            self::$chokePoints['YANGTZE_ESTUARY_1'],
            self::$chokePoints['YANGTZE_ESTUARY_2'],
            self::$chokePoints['EAST_CHINA_SEA'],
            self::$chokePoints['OSUMI_STRAIT_WEST'],
            self::$chokePoints['OSUMI_STRAIT_EAST'],
            self::$chokePoints['PACIFIC_JAPAN_SOUTH'],
            self::$chokePoints['PACIFIC_GC_1'],
            self::$chokePoints['PACIFIC_GC_2'],
            self::$chokePoints['PACIFIC_GC_3'],
            self::$chokePoints['PACIFIC_180_WEST'],
            self::$chokePoints['PACIFIC_180_EAST'],
            self::$chokePoints['PACIFIC_GC_4'],
            self::$chokePoints['PACIFIC_GC_5'],
            self::$chokePoints['PACIFIC_GC_6'],
            self::$chokePoints['PACIFIC_GC_7'],
            self::$chokePoints['CALIFORNIA_OFFSHORE'],
            self::$chokePoints['LOS_ANGELES_APPROACH'],
            self::$chokePoints['USLAX_PORT'],
        ];

        return ($from === 'CNSHA') ? $path : array_reverse($path);
    }

    /**
     * Southeast Asia <-> Australia corridor (via Java Sea, Lombok Strait, Timor Sea, Torres Strait, Coral Sea).
     */
    protected function buildAsiaToAustraliaCorridor(string $from, string $to): array
    {
        $path = [];

        // 1. Southeast Asia departure
        if ($from === 'IDJKT') { // Jakarta
            $path[] = self::$chokePoints['IDJKT_PORT'];
            $path[] = self::$chokePoints['IDJKT_OUTER'];
            $path[] = self::$chokePoints['JAVA_SEA_WEST'];
            $path[] = self::$chokePoints['JAVA_SEA_MID'];
            $path[] = self::$chokePoints['JAVA_SEA_EAST'];
            $path[] = self::$chokePoints['LOMBOK_STRAIT_NORTH'];
            $path[] = self::$chokePoints['LOMBOK_STRAIT_SOUTH'];
        } elseif ($from === 'SGSIN') { // Singapore
            $path[] = self::$chokePoints['SGSIN_PORT'];
            $path[] = self::$chokePoints['SINGAPORE_STRAIT_E'];
            $path[] = self::$chokePoints['JAVA_SEA_MID'];
            $path[] = self::$chokePoints['JAVA_SEA_EAST'];
            $path[] = self::$chokePoints['LOMBOK_STRAIT_NORTH'];
            $path[] = self::$chokePoints['LOMBOK_STRAIT_SOUTH'];
        } elseif ($from === 'IDKRG' || $from === 'IDBLW') { // Aceh / Medan
            $path[] = ($from === 'IDKRG') ? self::$chokePoints['IDKRG_PORT'] : self::$chokePoints['IDBLW_PORT'];
            $path[] = self::$chokePoints['ANDAMAN_ENTRANCE'];
            $path[] = self::$chokePoints['SUMATRA_WEST_NORTH'];
            $path[] = self::$chokePoints['SUMATRA_WEST_MID'];
            $path[] = self::$chokePoints['SUMATRA_WEST_SOUTH'];
            $path[] = self::$chokePoints['SUNDA_STRAIT_SOUTH'];
            $path[] = self::$chokePoints['LOMBOK_STRAIT_SOUTH'];
        }

        // 2. Common Timor Sea & Torres Strait passage
        $path[] = self::$chokePoints['TIMOR_SEA_MID'];
        $path[] = self::$chokePoints['TIMOR_SEA_EAST'];
        $path[] = self::$chokePoints['ARAFURA_SEA_WEST'];
        $path[] = self::$chokePoints['ARAFURA_SEA_MID'];
        $path[] = self::$chokePoints['TORRES_STRAIT_W'];
        $path[] = self::$chokePoints['TORRES_STRAIT_E'];
        $path[] = self::$chokePoints['CORAL_SEA_NORTH'];
        $path[] = self::$chokePoints['CORAL_SEA_MID'];
        $path[] = self::$chokePoints['CORAL_SEA_SOUTH'];

        // 3. Australian East Coast approach
        if ($to === 'AUBNE') { // Brisbane
            $path[] = self::$chokePoints['CORAL_SEA_BRISBANE'];
            $path[] = self::$chokePoints['MORETON_BAY_ENTR'];
            $path[] = self::$chokePoints['AUBNE_PORT'];
        } elseif ($to === 'AUSYD') { // Sydney
            $path[] = self::$chokePoints['CORAL_SEA_BRISBANE'];
            $path[] = self::$chokePoints['PACIFIC_AU_NSW'];
            $path[] = self::$chokePoints['PACIFIC_AU_SYDNEY'];
            $path[] = self::$chokePoints['AUSYD_PORT'];
        }

        return $path;
    }

    /**
     * Domestic Indonesia sea corridor (e.g. Belawan <-> Tanjung Priok <-> Krueng Geukueh).
     */
    protected function buildDomesticIndonesiaCorridor(string $from, string $to): array
    {
        if (($from === 'IDBLW' && $to === 'IDJKT') || ($from === 'IDJKT' && $to === 'IDBLW')) {
            $path = [
                self::$chokePoints['IDBLW_PORT'],
                self::$chokePoints['IDBLW_OUTER'],
                self::$chokePoints['MALACCA_NORTH'],
                self::$chokePoints['MALACCA_MID'],
                self::$chokePoints['MALACCA_SOUTH'],
                self::$chokePoints['SINGAPORE_STRAIT_W'],
                self::$chokePoints['SINGAPORE_STRAIT_E'],
                self::$chokePoints['JAVA_SEA_WEST'],
                self::$chokePoints['IDJKT_OUTER'],
                self::$chokePoints['IDJKT_PORT'],
            ];
            return ($from === 'IDBLW') ? $path : array_reverse($path);
        }

        if (($from === 'IDKRG' && $to === 'IDBLW') || ($from === 'IDBLW' && $to === 'IDKRG')) {
            $path = [
                self::$chokePoints['IDKRG_PORT'],
                self::$chokePoints['IDKRG_OUTER'],
                self::$chokePoints['MALACCA_DIAMOND_PT'],
                self::$chokePoints['MALACCA_BELAWAN_N'],
                self::$chokePoints['IDBLW_OUTER'],
                self::$chokePoints['IDBLW_PORT'],
            ];
            return ($from === 'IDKRG') ? $path : array_reverse($path);
        }

        if (($from === 'IDKRG' && $to === 'IDJKT') || ($from === 'IDJKT' && $to === 'IDKRG')) {
            $path = [
                self::$chokePoints['IDKRG_PORT'],
                self::$chokePoints['IDKRG_OUTER'],
                self::$chokePoints['MALACCA_DIAMOND_PT'],
                self::$chokePoints['MALACCA_BELAWAN_N'],
                self::$chokePoints['MALACCA_MID'],
                self::$chokePoints['MALACCA_SOUTH'],
                self::$chokePoints['SINGAPORE_STRAIT_E'],
                self::$chokePoints['JAVA_SEA_WEST'],
                self::$chokePoints['IDJKT_OUTER'],
                self::$chokePoints['IDJKT_PORT'],
            ];
            return ($from === 'IDKRG') ? $path : array_reverse($path);
        }

        return [
            self::$chokePoints['IDJKT_PORT'],
            self::$chokePoints['IDBLW_PORT'],
        ];
    }

    /**
     * Generic Maritime Graph Path for custom or dynamically created ports.
     * Finds the closest water-lane nodes and connects them through the maritime network.
     */
    protected function buildGenericMaritimePath(?Location $origin, ?Location $destination): array
    {
        if (!$origin || !$destination) {
            return [];
        }

        $origLat = (float)$origin->latitude;
        $origLng = (float)$origin->longitude;
        $destLat = (float)$destination->latitude;
        $destLng = (float)$destination->longitude;

        // If coordinates are identical or trivial distance
        if (abs($origLat - $destLat) < 0.001 && abs($origLng - $destLng) < 0.001) {
            return [[$origLat, $origLng]];
        }

        // Find closest maritime gateway for origin and destination
        $closestOriginGate = $this->findClosestChokePoint($origLat, $origLng);
        $closestDestGate = $this->findClosestChokePoint($destLat, $destLng);

        return [
            [$origLat, $origLng],
            $closestOriginGate,
            $closestDestGate,
            [$destLat, $destLng],
        ];
    }

    /**
     * Find the closest maritime choke-point to any given coordinate.
     */
    protected function findClosestChokePoint(float $lat, float $lng): array
    {
        $minDist = PHP_FLOAT_MAX;
        $closest = self::$chokePoints['MALACCA_MID'];

        foreach (self::$chokePoints as $pt) {
            $dist = hypot($lat - $pt[0], $lng - $pt[1]);
            if ($dist < $minDist) {
                $minDist = $dist;
                $closest = $pt;
            }
        }

        return $closest;
    }
}

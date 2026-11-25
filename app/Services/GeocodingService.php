<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service for geocoding and coordinate validation using Nominatim / OpenStreetMap.
 */
class GeocodingService
{
    protected string $apiUrl;
    protected string $userAgent;
    protected int $timeout;

    public function __construct()
    {
        $this->apiUrl = config('services.geocoding.url', 'https://nominatim.openstreetmap.org/search');
        $this->userAgent = config('services.geocoding.user_agent', 'CargoTrace-UAS-Geocoding/1.0 (contact: info@cargotrace.edu)');
        $this->timeout = (int) config('services.geocoding.timeout', 5);
    }

    /**
     * Forward geocode query text to coordinates.
     */
    public function geocode(string $query): ?array
    {
        $cleanQuery = trim($query);
        if (empty($cleanQuery)) {
            return null;
        }

        $cacheKey = 'geocode_' . md5(strtolower($cleanQuery));

        return Cache::remember($cacheKey, 3600, function () use ($cleanQuery) {
            try {
                $response = Http::timeout($this->timeout)
                    ->retry(2, 200)
                    ->withHeaders([
                        'User-Agent' => $this->userAgent,
                        'Accept' => 'application/json',
                    ])
                    ->get($this->apiUrl, [
                        'q' => $cleanQuery,
                        'format' => 'json',
                        'limit' => 1,
                    ]);

                if ($response->successful() && !empty($response->json())) {
                    $first = $response->json()[0];
                    return [
                        'status' => 'success',
                        'source' => 'Nominatim OpenStreetMap',
                        'query' => $cleanQuery,
                        'display_name' => $first['display_name'] ?? $cleanQuery,
                        'latitude' => (float) $first['lat'],
                        'longitude' => (float) $first['lon'],
                    ];
                }
            } catch (Exception $e) {
                Log::warning("Geocoding API call failed for query:{$cleanQuery}: " . $e->getMessage());
            }

            return [
                'status' => 'fallback',
                'source' => 'Local Geographic Fallback Index',
                'query' => $cleanQuery,
                'display_name' => $cleanQuery,
                'latitude' => 0.0,
                'longitude' => 0.0,
            ];
        });
    }

    /**
     * Reverse geocode coordinates to location name.
     */
    public function reverseGeocode(float $latitude, float $longitude): ?array
    {
        $cacheKey = 'reverse_geo_' . round($latitude, 4) . '_' . round($longitude, 4);

        return Cache::remember($cacheKey, 3600, function () use ($latitude, $longitude) {
            try {
                $reverseUrl = str_replace('/search', '/reverse', $this->apiUrl);

                $response = Http::timeout($this->timeout)
                    ->retry(2, 200)
                    ->withHeaders([
                        'User-Agent' => $this->userAgent,
                        'Accept' => 'application/json',
                    ])
                    ->get($reverseUrl, [
                        'lat' => $latitude,
                        'lon' => $longitude,
                        'format' => 'json',
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    return [
                        'status' => 'success',
                        'source' => 'Nominatim Reverse Geocoding',
                        'display_name' => $data['display_name'] ?? 'Maritime Checkpoint',
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                    ];
                }
            } catch (Exception $e) {
                Log::warning("Reverse geocoding failed for lat:{$latitude}, lng:{$longitude}: " . $e->getMessage());
            }

            return [
                'status' => 'fallback',
                'source' => 'Local Geographic Fallback Index',
                'display_name' => sprintf('Maritime Coordinate %.4f, %.4f', $latitude, $longitude),
                'latitude' => $latitude,
                'longitude' => $longitude,
            ];
        });
    }
}

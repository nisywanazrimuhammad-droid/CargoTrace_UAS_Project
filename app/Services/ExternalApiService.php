<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExternalApiService
{
    /**
     * Fetch real-time weather conditions for geographic coordinates using Open-Meteo API.
     * Handled via Laravel HTTP Client with timeout, retries, and fallback.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $cacheKey = "weather_{$latitude}_{$longitude}";

        return Cache::remember($cacheKey, 600, function () use ($latitude, $longitude) {
            try {
                $response = Http::timeout(5)
                    ->retry(2, 200)
                    ->withHeaders([
                        'User-Agent' => 'CargoTrace-UAS-App/1.0',
                    ])
                    ->get('https://api.open-meteo.com/v1/forecast', [
                        'latitude' => round($latitude, 4),
                        'longitude' => round($longitude, 4),
                        'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $current = $data['current'] ?? [];

                    return [
                        'status' => 'success',
                        'source' => 'Open-Meteo API',
                        'temperature' => $current['temperature_2m'] ?? null,
                        'unit' => '°C',
                        'wind_speed' => $current['wind_speed_10m'] ?? null,
                        'wind_unit' => 'km/h',
                        'humidity' => $current['relative_humidity_2m'] ?? null,
                        'weather_code' => $current['weather_code'] ?? 0,
                        'condition' => $this->mapWeatherCode($current['weather_code'] ?? 0),
                        'retrieved_at' => now()->toIso8601String(),
                    ];
                }
            } catch (Exception $e) {
                Log::warning("Weather API call failed for lat:{$latitude}, lng:{$longitude}. Fallback used: " . $e->getMessage());
            }

            // Graceful fallback simulation
            return [
                'status' => 'fallback',
                'source' => 'Local Weather Station Model',
                'temperature' => 28.5,
                'unit' => '°C',
                'wind_speed' => 14.2,
                'wind_unit' => 'km/h',
                'humidity' => 75,
                'weather_code' => 1,
                'condition' => 'Mainly clear maritime conditions',
                'retrieved_at' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * Geocode an address/city/port name using Nominatim OpenStreetMap API.
     */
    public function geocode(string $query): ?array
    {
        $cacheKey = 'geocode_' . md5(strtolower(trim($query)));

        return Cache::remember($cacheKey, 3600, function () use ($query) {
            try {
                $response = Http::timeout(5)
                    ->retry(2, 200)
                    ->withHeaders([
                        'User-Agent' => 'CargoTrace-UAS-Geocoding/1.0 (contact: info@cargotrace.edu)',
                    ])
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $query,
                        'format' => 'json',
                        'limit' => 1,
                    ]);

                if ($response->successful() && !empty($response->json())) {
                    $first = $response->json()[0];
                    return [
                        'status' => 'success',
                        'source' => 'Nominatim OpenStreetMap',
                        'display_name' => $first['display_name'] ?? $query,
                        'latitude' => (float)$first['lat'],
                        'longitude' => (float)$first['lon'],
                    ];
                }
            } catch (Exception $e) {
                Log::warning("Geocoding API call failed for query:{$query}. Fallback used: " . $e->getMessage());
            }

            return null;
        });
    }

    /**
     * WMO Weather interpretation codes (WW)
     */
    protected function mapWeatherCode(int $code): string
    {
        return match ($code) {
            0 => 'Clear sky',
            1, 2, 3 => 'Mainly clear, partly cloudy',
            45, 48 => 'Fog and depositing rime fog',
            51, 53, 55 => 'Drizzle (Light to Dense)',
            61, 63, 65 => 'Rain (Slight to Heavy)',
            71, 73, 75 => 'Snow fall',
            80, 81, 82 => 'Rain showers',
            95 => 'Thunderstorm',
            96, 99 => 'Thunderstorm with heavy hail',
            default => 'Moderate conditions',
        };
    }
}

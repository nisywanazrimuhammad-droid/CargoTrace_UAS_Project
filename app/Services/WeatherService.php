<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service for fetching live maritime and port weather observations.
 * 
 * Note: Weather information provides situational operational awareness only
 * and must NOT be interpreted as automatic deterministic proof of delay causality.
 */
class WeatherService
{
    protected string $apiUrl;
    protected int $timeout;
    protected ?string $apiKey;

    public function __construct()
    {
        $this->apiUrl = config('services.weather.url', 'https://api.open-meteo.com/v1/forecast');
        $this->timeout = (int) config('services.weather.timeout', 5);
        $this->apiKey = config('services.weather.key');
    }

    /**
     * Retrieve current weather condition for given coordinates.
     * Uses Laravel HTTP Client with timeouts, retries, caching, and graceful fallback.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $cacheKey = "weather_" . round($latitude, 3) . "_" . round($longitude, 3);

        return Cache::remember($cacheKey, 600, function () use ($latitude, $longitude) {
            try {
                $params = [
                    'latitude' => round($latitude, 4),
                    'longitude' => round($longitude, 4),
                    'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                ];

                if (!empty($this->apiKey)) {
                    $params['apikey'] = $this->apiKey;
                }

                $response = Http::timeout($this->timeout)
                    ->retry(2, 200)
                    ->withHeaders([
                        'User-Agent' => 'CargoTrace-UAS-Weather/1.0 (contact: info@cargotrace.edu)',
                        'Accept' => 'application/json',
                    ])
                    ->get($this->apiUrl, $params);

                if ($response->successful()) {
                    $data = $response->json();
                    $current = $data['current'] ?? [];

                    return [
                        'status' => 'success',
                        'source' => 'Open-Meteo Maritime Weather API',
                        'temperature' => $current['temperature_2m'] ?? null,
                        'unit' => '°C',
                        'wind_speed' => $current['wind_speed_10m'] ?? null,
                        'wind_unit' => 'km/h',
                        'humidity' => $current['relative_humidity_2m'] ?? null,
                        'weather_code' => $current['weather_code'] ?? 0,
                        'condition' => $this->mapWeatherCode($current['weather_code'] ?? 0),
                        'retrieved_at' => now()->toIso8601String(),
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                    ];
                }

                Log::warning("Weather API returned non-success HTTP status {$response->status()} for lat:{$latitude}, lng:{$longitude}");
            } catch (Exception $e) {
                Log::warning("Weather API call failed for lat:{$latitude}, lng:{$longitude}: " . $e->getMessage());
            }

            // Safe fallback simulation if external service is unreachable or rate-limited
            return $this->fallbackWeather($latitude, $longitude);
        });
    }

    /**
     * Graceful fallback weather data model.
     */
    public function fallbackWeather(float $latitude, float $longitude): array
    {
        return [
            'status' => 'fallback',
            'source' => 'Simulated Maritime Weather Model',
            'temperature' => 26.5,
            'unit' => '°C',
            'wind_speed' => 12.0,
            'wind_unit' => 'km/h',
            'humidity' => 78,
            'weather_code' => 1,
            'condition' => 'Mainly clear maritime conditions',
            'retrieved_at' => now()->toIso8601String(),
            'latitude' => $latitude,
            'longitude' => $longitude,
        ];
    }

    /**
     * Alias for getWeather() for consistency with callers and automated tests.
     */
    public function getCurrentWeather(float $latitude, float $longitude, ?string $locationName = null): array
    {
        return $this->getWeather($latitude, $longitude);
    }

    /**
     * Map WMO weather codes to human-readable text.
     */
    public function mapWeatherCode(int $code): string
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
            96, 99 => 'Thunderstorm with slight to heavy hail',
            default => 'Clear maritime conditions',
        };
    }
}

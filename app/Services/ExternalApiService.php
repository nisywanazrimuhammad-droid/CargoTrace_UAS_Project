<?php

namespace App\Services;

/**
 * Unified bridge service for external APIs in CargoTrace.
 * Delegates to dedicated WeatherService and GeocodingService in the Service Layer.
 */
class ExternalApiService
{
    public function __construct(
        protected WeatherService $weatherService,
        protected GeocodingService $geocodingService
    ) {}

    /**
     * Fetch real-time weather conditions for geographic coordinates using Open-Meteo API.
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        return $this->weatherService->getWeather($latitude, $longitude);
    }

    /**
     * Geocode an address/city/port name using Nominatim OpenStreetMap API.
     */
    public function geocode(string $query): ?array
    {
        return $this->geocodingService->geocode($query);
    }

    /**
     * Reverse geocode geographic coordinates to a place name.
     */
    public function reverseGeocode(float $latitude, float $longitude): ?array
    {
        return $this->geocodingService->reverseGeocode($latitude, $longitude);
    }
}

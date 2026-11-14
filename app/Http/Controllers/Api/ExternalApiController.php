<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalApiController extends Controller
{
    public function __construct(
        protected ExternalApiService $externalApiService
    ) {}

    public function weather(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $weather = $this->externalApiService->getWeather(
            (float)$request->latitude,
            (float)$request->longitude
        );

        return response()->json([
            'success' => true,
            'data' => $weather,
        ], 200);
    }

    public function geocode(Request $request): JsonResponse
    {
        $request->validate([
            'query' => ['required', 'string', 'min:2'],
        ]);

        $result = $this->externalApiService->geocode($request->query('query'));

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'No location found for this query.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ], 200);
    }
}

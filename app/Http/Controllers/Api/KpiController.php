<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KpiController extends Controller
{
    public function __construct(
        protected KpiService $kpiService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $scenario = $request->query('scenario');

        $metrics = $this->kpiService->getMetrics($user, $scenario);

        return response()->json([
            'success' => true,
            'data' => $metrics,
        ], 200);
    }
}

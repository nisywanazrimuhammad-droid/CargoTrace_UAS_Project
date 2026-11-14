<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = SystemSetting::all()->pluck('value', 'key');
        return response()->json([
            'success' => true,
            'data' => $settings,
        ], 200);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: Only administrators can update system settings.',
            ], 403);
        }

        $validated = $request->validate([
            'active_scenario' => ['nullable', 'in:ALL,GROUP_A,GROUP_B,GROUP_C'],
            'global_delay_threshold' => ['nullable', 'numeric', 'min:1', 'max:168'],
        ]);

        foreach ($validated as $key => $val) {
            SystemSetting::set($key, $val, "Config parameter for {$key}");
        }

        AuditService::log('UPDATE_SETTINGS', null, null, $validated, $user);

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully.',
            'data' => SystemSetting::all()->pluck('value', 'key'),
        ], 200);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingController extends Controller
{
    public function updateScenario(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scenario' => ['required', 'in:ALL,GROUP_A,GROUP_B,GROUP_C'],
        ]);

        SystemSetting::set('active_scenario', $validated['scenario'], 'Active evaluation scenario for UAS demonstration');
        AuditService::log('SWITCH_SCENARIO', null, null, ['active_scenario' => $validated['scenario']], Auth::user());

        return back()->with('success', "Active group scenario switched to {$validated['scenario']}.");
    }

    public function updateThreshold(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'global_delay_threshold' => ['nullable', 'numeric', 'min:1', 'max:168'],
        ]);

        if (empty($validated['global_delay_threshold'])) {
            SystemSetting::where('key', 'global_delay_threshold')->delete();
            $msg = 'Global threshold reset to group defaults.';
        } else {
            SystemSetting::set('global_delay_threshold', $validated['global_delay_threshold'], 'Manual global delay threshold override');
            $msg = "Global delay threshold set to {$validated['global_delay_threshold']} hours.";
        }

        AuditService::log('UPDATE_THRESHOLD', null, null, $validated, Auth::user());

        return back()->with('success', $msg);
    }
}

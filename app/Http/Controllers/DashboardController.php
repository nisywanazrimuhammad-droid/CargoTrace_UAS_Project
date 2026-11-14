<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use App\Services\EtaService;
use App\Services\KpiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected KpiService $kpiService,
        protected EtaService $etaService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        
        // Scenario filter from query or system settings
        $selectedScenario = $request->query('scenario');
        if (!$selectedScenario) {
            $selectedScenario = SystemSetting::get('active_scenario', 'ALL');
        }
        $scenarioParam = ($selectedScenario === 'ALL') ? null : $selectedScenario;

        // KPI metrics
        $metrics = $this->kpiService->getMetrics($user, $scenarioParam);

        // Threshold info
        $currentThreshold = $this->etaService->getThreshold($scenarioParam);

        // Recent shipments
        $recentShipmentsQuery = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'openExceptions'])
            ->forUser($user)
            ->byScenario($scenarioParam)
            ->latest()
            ->take(8);

        $recentShipments = $recentShipmentsQuery->get();

        // Recent open exceptions
        $openExceptionsQuery = ShipmentException::with(['shipment.carrier', 'shipment.customer', 'reporter'])
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
            ->latest('reported_at')
            ->take(5);

        if ($user->isCustomer()) {
            $openExceptionsQuery->whereHas('shipment', fn($s) => $s->where('customer_id', $user->id));
        }

        $recentExceptions = $openExceptionsQuery->get();

        // Global Fleet Shipments for the interactive maritime explorer map
        $fleetShipments = Shipment::with(['origin', 'destination', 'carrier', 'latestTrackingEvent', 'items'])
            ->forUser($user)
            ->byScenario($scenarioParam)
            ->get();

        // All global port hubs for regional inspection
        $allLocations = \App\Models\Location::withCount(['originShipments', 'destinationShipments'])->get();

        return view('dashboard.index', compact(
            'user',
            'metrics',
            'selectedScenario',
            'currentThreshold',
            'recentShipments',
            'recentExceptions',
            'fleetShipments',
            'allLocations'
        ));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->paginate(15);
        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'tracking_url_template' => ['nullable', 'string', 'max:255'],
        ]);

        $carrier = Carrier::create($validated);
        AuditService::log('CREATE_CARRIER', $carrier, null, $carrier->toArray(), Auth::user());

        return redirect()->route('carriers.index')->with('success', "Carrier '{$carrier->name}' created successfully.");
    }
}

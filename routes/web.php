<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - CargoTrace Web Application
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // In-app Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Operational Shipment Management (Admin & Operator - Must be registered before /shipments/{id})
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{id}/edit', [ShipmentController::class, 'edit'])->whereNumber('id')->name('shipments.edit');
        Route::put('/shipments/{id}', [ShipmentController::class, 'update'])->whereNumber('id')->name('shipments.update');
        Route::post('/shipments/{id}/transition', [ShipmentController::class, 'transition'])->whereNumber('id')->name('shipments.transition');
        Route::post('/shipments/{id}/tracking', [TrackingController::class, 'store'])->whereNumber('id')->name('tracking.store');
        Route::patch('/exceptions/{id}', [ExceptionController::class, 'update'])->whereNumber('id')->name('exceptions.update');
        Route::post('/settings/scenario', [SettingController::class, 'updateScenario'])->name('settings.scenario');
    });

    // Shipments (All roles can view, scoped by policy / query)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->whereNumber('id')->name('shipments.show');
    Route::get('/shipments/{id}/route-data', [ShipmentController::class, 'routeData'])->whereNumber('id')->name('shipments.route-data');

    // Global Tracking Map (Pure Leaflet Satelit & OSM GIS)
    Route::get('/tracking/map', [TrackingController::class, 'globalMap'])->name('tracking.map');
    Route::get('/tracking/map/data', [TrackingController::class, 'globalMapData'])->name('tracking.map.data');

    // Regional Port & Hub Intelligence (Inspect facilities, commodities & live weather)
    Route::get('/locations/{id}/details', [LocationController::class, 'details'])->name('locations.details');

    // Exceptions reporting (Customer can report on own shipment, Admin & Operator on any)
    Route::post('/shipments/{id}/exceptions', [ExceptionController::class, 'store'])->name('exceptions.store');

    // Administrator Only Routes
    Route::middleware('role:admin')->group(function () {
        Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::post('/settings/threshold', [SettingController::class, 'updateThreshold'])->name('settings.threshold');
    });
});

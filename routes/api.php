<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ExternalApiController;
use App\Http\Controllers\Api\KpiController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes
|--------------------------------------------------------------------------
| Structured according to UAS Web Programming 2 Specifications (Slide 12).
| Standard JSON responses: 200, 201, 401, 403, 404, 422.
*/

// Public Authentication Endpoints
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Authenticated API Routes (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Auth & Profile
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Shipments CRUD & Operations
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store']);
    Route::get('/shipments/{id}', [ShipmentController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy']);
    Route::post('/shipments/{id}/transition', [ShipmentController::class, 'transition']);

    // Tracking Events & Timeline
    Route::get('/shipments/{id}/tracking', [TrackingController::class, 'index']);
    Route::post('/shipments/{id}/tracking', [TrackingController::class, 'store']);

    // Shipment Exceptions & Incidents
    Route::get('/shipments/{id}/exceptions', [ExceptionController::class, 'index']);
    Route::post('/shipments/{id}/exceptions', [ExceptionController::class, 'store']);
    Route::patch('/exceptions/{id}', [ExceptionController::class, 'update']);

    // Logistics Carriers & Locations
    Route::get('/carriers', [CarrierController::class, 'index']);
    Route::post('/carriers', [CarrierController::class, 'store']);
    Route::get('/locations', [LocationController::class, 'index']);
    Route::get('/locations/{id}', [LocationController::class, 'show']);
    Route::post('/locations', [LocationController::class, 'store']);

    // Operational Analytics, Weather & External APIs
    Route::get('/kpi', [KpiController::class, 'index']);
    Route::get('/weather', [ExternalApiController::class, 'weather']);
    Route::get('/geocode', [ExternalApiController::class, 'geocode']);

    // Dynamic Group Configuration & Delay Thresholds
    Route::get('/settings', [SettingController::class, 'index']);
    Route::post('/settings', [SettingController::class, 'update']);
});

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AiAssistantController;

/*
|--------------------------------------------------------------------------
| Public Routes (Customer-facing)
|--------------------------------------------------------------------------
*/
// Authentication
Route::post('/login', [AuthController::class, 'login']);

// Vehicle Catalog (Read-Only)
Route::get('/vehicles', [VehicleController::class, 'index']);
Route::get('/vehicles/{id}', [VehicleController::class, 'show']);

// Public Lead Ingestion (Contact & Vehicle Details inquiry submissions)
Route::post('/inquiries', [InquiryController::class, 'store']);


/*
|--------------------------------------------------------------------------
| Protected Admin Routes (Requires Bearer Token via Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Auth Session
    Route::post('/logout', [AuthController::class, 'logout']);

    // Media & File Uploads
    Route::post('/upload', [MediaController::class, 'upload']);

    // Vehicle Management (Mutations)
    Route::post('/vehicles', [VehicleController::class, 'store']);
    Route::match(['put', 'patch'], '/vehicles/{id}', [VehicleController::class, 'update']);
    Route::delete('/vehicles/{id}', [VehicleController::class, 'destroy']);

    // Inquiries Desk Management
    Route::get('/inquiries', [InquiryController::class, 'index']); // Only admins should list all customer leads
    Route::patch('/inquiries/{id}/status', [InquiryController::class, 'updateStatus']);
});

Route::post('/ai/chat', [AiAssistantController::class, 'chat']);


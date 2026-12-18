<?php

use App\Http\Controllers\Api\AiAssistantController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PayHereController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Customer-facing)
|--------------------------------------------------------------------------
*/
// Authentication
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login'); // Staff
Route::post('/auth/google', [GoogleAuthController::class, 'store'])->middleware('throttle:10,1,google');
Route::post('/auth/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1,register');
Route::post('/auth/login', [CustomerAuthController::class, 'login'])->middleware('throttle:login');
Route::post('/auth/forgot-password', [CustomerAuthController::class, 'forgotPassword'])->middleware('throttle:5,1,forgot');
Route::post('/auth/reset-password', [CustomerAuthController::class, 'resetPassword'])->middleware('throttle:10,1,reset');

// Vehicle Catalog (Read-Only)
Route::get('/vehicles', [VehicleController::class, 'index']);
Route::get('/vehicles/{id}', [VehicleController::class, 'show']);

// Public Lead Ingestion (Contact & Vehicle Details inquiry submissions)
Route::post('/inquiries', [InquiryController::class, 'store']);

// Card checkout (PayHere)
Route::get('/orders/{orderId}', [OrderController::class, 'show'])->middleware('throttle:60,1,order-status');
Route::post('/payhere/notify', [PayHereController::class, 'notify'])->name('payhere.notify');
Route::post('/payhere/test/complete', [PayHereController::class, 'completeTest']); // 404 unless PAYHERE_FAKE=true

/*
|--------------------------------------------------------------------------
| Signed-in Routes (Customers and staff)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1,checkout');
});

/*
|--------------------------------------------------------------------------
| Protected Admin Routes (Staff roles only, Bearer Token via Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'can:access-staff-area'])->group(function () {
    // Media & File Uploads
    Route::post('/upload', [MediaController::class, 'upload']);

    // Vehicle Management (Mutations)
    Route::post('/vehicles', [VehicleController::class, 'store']);
    Route::match(['put', 'patch'], '/vehicles/{id}', [VehicleController::class, 'update']);
    Route::delete('/vehicles/{id}', [VehicleController::class, 'destroy']);

    // Card Orders
    Route::get('/orders', [OrderController::class, 'index']);

    // Inquiries Desk Management
    Route::get('/inquiries', [InquiryController::class, 'index']); // Only admins should list all customer leads
    Route::patch('/inquiries/{id}/status', [InquiryController::class, 'updateStatus']);
});

Route::post('/ai/chat', [AiAssistantController::class, 'chat'])->middleware('throttle:30,1,ai-chat');

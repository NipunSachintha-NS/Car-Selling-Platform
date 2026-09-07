<?php

use App\Http\Controllers\Api\InquiryController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\VehicleController;


Route::post('/inquiries', [InquiryController::class, 'store']);


Route::get('/vehicles', [VehicleController::class, 'index']);
Route::get('/vehicles/{id}', [VehicleController::class, 'show']);

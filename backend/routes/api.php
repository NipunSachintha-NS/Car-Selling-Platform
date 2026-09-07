<?php

use App\Http\Controllers\Api\InquiryController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\VehicleController;


Route::post('/inquiries', [InquiryController::class, 'store']);


Route::get('/vehicles', [VehicleController::class, 'index']);
Route::get('/vehicles/{id}', [VehicleController::class, 'show']);

Route::get('/inquiries', [InquiryController::class, 'index']);
Route::post('/inquiries', [InquiryController::class, 'store']);
Route::patch('/inquiries/{id}/status', [InquiryController::class, 'updateStatus']);

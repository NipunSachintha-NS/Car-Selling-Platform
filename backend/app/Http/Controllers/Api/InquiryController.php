<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehicleInquiry;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class InquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id'    => 'required|exists:vehicles,id',
            'customer_name' => 'required|string|max:100',
            'phone_number'  => 'required|string|max:20',
            'email'         => 'nullable|email|max:100',
            'message'       => 'required|string|max:1000',
        ]);

        $inquiry = VehicleInquiry::create($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Your inquiry has been submitted. The seller will contact you shortly.',
            'data'    => $inquiry,
        ], 201);
    }
}

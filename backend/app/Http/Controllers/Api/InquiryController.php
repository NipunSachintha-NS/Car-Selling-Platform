<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VehicleInquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    // GET /api/inquiries (List with vehicle relation)
    public function index()
    {
        $inquiries = VehicleInquiry::with(['vehicle:id,title,brand,model,price'])
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $inquiries,
        ]);
    }

    // POST /api/inquiries (Create lead)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'customer_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'message' => 'required|string',
        ]);

        $inquiry = VehicleInquiry::create([
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'customer_name' => $validated['customer_name'],
            'phone_number' => $validated['phone_number'],
            'email' => $validated['email'] ?? null,
            'message' => $validated['message'],
            'status' => 'New',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Inquiry registered successfully.',
            'data' => $inquiry,
        ], 201);
    }

    // PATCH /api/inquiries/{id}/status (Update status)
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:New,Contacted,Closed',
        ]);

        $inquiry = VehicleInquiry::find($id);

        if (!$inquiry) {
            return response()->json([
                'status' => 'error',
                'message' => 'Inquiry not found.',
            ], 404);
        }

        $inquiry->update(['status' => $validated['status']]);

        return response()->json([
            'status' => 'success',
            'message' => 'Status updated.',
            'data' => $inquiry,
        ]);
    }
}

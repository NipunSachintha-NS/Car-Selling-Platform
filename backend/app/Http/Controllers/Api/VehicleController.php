<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    // GET /api/vehicles
    public function index(Request $request)
    {
        $query = Vehicle::query()->where('status', 'Available');

        // Search by keyword in title, brand, or model
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%");
            });
        }

        // Filter by Brand
        if ($request->filled('brand')) {
            $query->where('brand', $request->input('brand'));
        }

        // Filter by Fuel Type
        if ($request->filled('fuel_type')) {
            $query->where('fuel_type', $request->input('fuel_type'));
        }

        // Filter by Transmission
        if ($request->filled('transmission')) {
            $query->where('transmission', $request->input('transmission'));
        }

        // Filter by Max Price
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        $vehicles = $query->latest()->get();

        return response()->json([
            'status' => 'success',
            'count' => $vehicles->count(),
            'data' => $vehicles,
        ]);
    }

    // GET /api/vehicles/{id}
    public function show($id)
    {
        $vehicle = Vehicle::find($id);

        if (!$vehicle) {
            return response()->json([
                'status' => 'error',
                'message' => 'Vehicle not found',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $vehicle,
        ]);
    }
}

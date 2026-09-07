<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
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

        if (! $vehicle) {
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

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'manufacture_year' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'price' => ['required', 'numeric', 'min:0'],
            'mileage' => ['required', 'integer', 'min:0'],
            'fuel_type' => ['required', 'string', 'max:50'],
            'transmission' => ['required', 'string', 'max:50'],
            'engine_capacity_cc' => ['nullable', 'integer', 'min:0'],
            'body_type' => ['nullable', 'string', 'max:100'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:100'],
            'primary_image_url' => ['required', 'url', 'max:2048'],
            'status' => ['required', 'in:Available,Reserved,Sold'],
        ]);

        $vehicle = Vehicle::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Vehicle published successfully.',
            'data' => $vehicle,
        ], 201);
    }

    // PUT/PATCH /api/vehicles/{id} (Update vehicle details or price)
    public function update(Request $request, $id)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $vehicle = Vehicle::find($id);

        if (! $vehicle) {
            return response()->json([
                'status' => 'error',
                'message' => 'Vehicle record not found.',
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'brand' => 'sometimes|string|max:100',
            'model' => 'sometimes|string|max:100',
            'manufacture_year' => 'sometimes|integer',
            'price' => 'sometimes|numeric',
            'mileage' => 'sometimes|integer',
            'fuel_type' => 'sometimes|string',
            'transmission' => 'sometimes|string',
            'engine_capacity_cc' => 'nullable|integer',
            'body_type' => 'nullable|string',
            'location' => 'sometimes|string',
            'description' => 'nullable|string',
            'features' => 'nullable|array',
            'primary_image_url' => 'sometimes|url',
            'status' => 'sometimes|in:Available,Reserved,Sold',
        ]);

        $vehicle->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Vehicle updated successfully.',
            'data' => $vehicle,
        ]);
    }

    // DELETE /api/vehicles/{id} (Delist / remove from inventory)
    public function destroy(Request $request, $id)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $vehicle = Vehicle::find($id);

        if (! $vehicle) {
            return response()->json([
                'status' => 'error',
                'message' => 'Vehicle not found.',
            ], 404);
        }

        $vehicle->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Vehicle delisted successfully.',
        ]);
    }
}

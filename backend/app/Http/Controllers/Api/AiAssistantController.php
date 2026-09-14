<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $userMsg = strtolower($validated['message']);

        // 1. Keyword & Spec Detection
        $query = Vehicle::query()->where('status', 'Available');

        if (str_contains($userMsg, 'toyota')) {
            $query->where('brand', 'Toyota');
        } elseif (str_contains($userMsg, 'honda')) {
            $query->where('brand', 'Honda');
        } elseif (str_contains($userMsg, 'suzuki')) {
            $query->where('brand', 'Suzuki');
        }

        if (str_contains($userMsg, 'hybrid')) {
            $query->where('fuel_type', 'Hybrid');
        } elseif (str_contains($userMsg, 'petrol')) {
            $query->where('fuel_type', 'Petrol');
        } elseif (str_contains($userMsg, 'electric')) {
            $query->where('fuel_type', 'Electric');
        }

        if (str_contains($userMsg, 'suv')) {
            $query->where('body_type', 'SUV');
        } elseif (str_contains($userMsg, 'sedan')) {
            $query->where('body_type', 'Sedan');
        } elseif (str_contains($userMsg, 'hatchback')) {
            $query->where('body_type', 'Hatchback');
        }

        // Budget detection (e.g., "150 lakhs" or "100 lakhs")
        if (preg_match('/(\d+)\s*(lakhs?|lkr)/i', $userMsg, $matches)) {
            $maxPrice = (int)$matches[1] * 100000;
            $query->where('price', '<=', $maxPrice);
        }

        $matchedVehicles = $query->latest()->take(3)->get();

        // 2. Synthesize Contextual Bot Reply
        if ($matchedVehicles->isNotEmpty()) {
            $reply = "I found " . $matchedVehicles->count() . " verified vehicles in our Colombo & regional showrooms matching your criteria:";
        } elseif (str_contains($userMsg, 'hi') || str_contains($userMsg, 'hello') || str_contains($userMsg, 'help')) {
            $reply = "Hello! I am AutoMart's AI Showroom Assistant. You can ask me to find vehicles by budget, make, or fuel type (e.g., 'Show me hybrid SUVs under 150 Lakhs').";
        } elseif (str_contains($userMsg, 'inspection') || str_contains($userMsg, 'warranty')) {
            $reply = "All AutoMart fleet vehicles undergo our 150-point diagnostic inspection and include clear RMV title verification. Would you like to schedule an inspection booking?";
        } else {
            $reply = "I couldn't find an exact match for that combination in stock right now, but here are our newest arrivals currently available for immediate dispatch:";
            $matchedVehicles = Vehicle::where('status', 'Available')->latest()->take(2)->get();
        }

        return response()->json([
            'status' => 'success',
            'reply' => $reply,
            'vehicles' => $matchedVehicles,
        ]);
    }
}

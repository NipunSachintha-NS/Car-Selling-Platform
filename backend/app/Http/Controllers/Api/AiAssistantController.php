<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShowroomAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function chat(Request $request, ShowroomAssistant $assistant): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'context_vehicle_ids' => 'sometimes|array|max:10',
            'context_vehicle_ids.*' => 'integer',
            'list_vehicle_ids' => 'sometimes|array|max:10',
            'list_vehicle_ids.*' => 'integer',
            'search_context' => 'sometimes|nullable|string|max:1000',
        ]);

        $answer = $assistant->reply(
            $validated['message'],
            array_map('intval', $validated['context_vehicle_ids'] ?? []),
            array_map('intval', $validated['list_vehicle_ids'] ?? []),
            $validated['search_context'] ?? null,
        );

        return response()->json([
            'status' => 'success',
            'reply' => $answer['reply'],
            'vehicles' => $answer['vehicles'],
            'search' => $answer['search'],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    // POST /api/upload
    public function upload(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120', // 5MB limit
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

            // Store under storage/app/public/vehicles
            $path = $file->storeAs('vehicles', $filename, 'public');

            // Returns full URL: http://127.0.0.1:8000/storage/vehicles/uuid.jpg
            $url = asset('storage/' . $path);

            return response()->json([
                'status' => 'success',
                'message' => 'Image uploaded successfully.',
                'url' => $url,
                'path' => $path,
            ], 201);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'No image file received.',
        ], 400);
    }
}

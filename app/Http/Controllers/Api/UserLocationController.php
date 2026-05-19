<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserLocation;
use Illuminate\Support\Facades\Validator;

class UserLocationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    // Get authenticated user via Sanctum
    $userId = auth('sanctum')->id();

    if (!$userId) {
        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    $validated = $request->validate([
        'data' => 'required|array',
        'data.*.latitude'  => 'required|numeric|between:-90,90',
        'data.*.longitude' => 'required|numeric|between:-180,180',

        // Matches format: Jan 19, 2025, 8:00 PM
        'data.*.time' => 'required|date_format:"M d, Y, g:i A"',

        'data.*.battery_percentage' => 'required|integer|min:0|max:100',
    ]);

    foreach ($validated['data'] as $entry) {
        UserLocation::create([
            'user_id'            => $userId,
            'latitude'           => $entry['latitude'],
            'longitude'          => $entry['longitude'],
            'time'               => $entry['time'], // stored as varchar as per your table
            'battery_percentage' => $entry['battery_percentage'],
        ]);
    }

    return response()->json([
        'message' => 'Multiple location entries saved successfully',
    ], 201);
}

    /**
     * Display the specified resource.
     */
	public function show($user_id)
    {
        try {
            // Validate user_id exists in users table
            $validator = Validator::make(['user_id' => $user_id], [
                'user_id' => 'required|exists:users,id',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors()], 422);
            }

            $locations = UserLocation::where('user_id', $user_id)->get();

            if ($locations->isEmpty()) {
                return response()->json([
                    'message' => 'No locations found for this user.'
                ], 404);
            }

            return response()->json([
                'user_id' => $user_id,
                'locations' => $locations
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Something went wrong.',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($user_id)
    {
        try {
        // Optional: Check if the user has any locations
        $count = UserLocation::where('user_id', $user_id)->count();

        if ($count === 0) {
            return response()->json([
                'message' => 'No locations found for the given user.'
            ], 404);
        }

        // Delete all records for the user
        UserLocation::where('user_id', $user_id)->delete();

        return response()->json([
            'message' => 'All locations deleted for user ID ' . $user_id
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to delete user locations.',
            'message' => $e->getMessage()
        ], 500);
    }
    }
}

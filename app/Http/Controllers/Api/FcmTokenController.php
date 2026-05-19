<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FcmToken;

class FcmTokenController extends Controller
{
    /**
     * Update or create FCM token for the authenticated user.
     */
    public function updateToken(Request $request)
    {
        $user = auth('sanctum')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please log in first.'
            ], 401);
        }

        // Merge fcm-token into token if present (to support both key names)
        if ($request->has('fcm-token')) {
            $request->merge(['token' => $request->input('fcm-token')]);
        }

        $validated = $request->validate([
            'token' => 'required|string',
        ]);

        // Update or create the token entry for the logged-in user
        $fcmToken = FcmToken::updateOrCreate(
            ['user_id' => $user->id],
            ['token' => $validated['token']]
        );

        return response()->json([
            'success' => true,
            'message' => 'FCM token updated successfully.',
            'data' => $fcmToken,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FcmToken;
use App\Services\FirebaseService;
use Illuminate\Http\Request;

class FcmNotificationController extends Controller
{
    public function sendNotification(Request $request, FirebaseService $fcm)
    {
        $validated = $request->validate([
            'user_ids' => 'required|array|min:1',
            'title'    => 'required|string|max:191',
            'body'     => 'required|string|max:1000',
            'data'     => 'sometimes|array',
        ]);

        $tokens = FcmToken::whereIn('user_id', $validated['user_ids'])
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($tokens)) {
            return response()->json(['success' => false, 'message' => 'No device tokens found.'], 404);
        }

        $payloadData = collect($validated['data'] ?? [])
            ->map(fn($v) => is_scalar($v) ? (string)$v : json_encode($v))
            ->all();

        $results = [];
        foreach ($tokens as $token) {
            $results[$token] = $fcm->send([
                'token' => $token,
                'notification' => [
                    'title' => $validated['title'],
                    'body'  => $validated['body'],
                ],
                'data' => $payloadData,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifications sent successfully.',
            'results' => $results,
        ]);
    }
}

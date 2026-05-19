<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendAdminNotificationJob;
use App\Models\AdminNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminNotificationController extends Controller
{
    public function store(Request $request)
    {
        $auth = auth('sanctum')->user();
        if (!$auth) return response()->json(['success'=>false,'message'=>'Unauthorized'], 401);

        if (!in_array($auth->role, ['admin','administrator'], true)) {
            return response()->json(['success'=>false,'message'=>'Forbidden'], 403);
        }

        $data = $request->validate([
            'title' => ['required','string','max:255'],
            'body_template' => ['required','string'],

            'target_type' => ['required', Rule::in(['all','team','individual'])],
            'team_manager_id' => ['nullable','integer'],
            'user_ids' => ['nullable','array'],
            'user_ids.*' => ['integer'],

            'send_immediately' => ['sometimes','boolean'],
            'scheduled_at' => ['nullable','date'],

            'send_once' => ['sometimes','boolean'],
            'recurring_daily' => ['sometimes','boolean'],
            'recurring_time' => ['nullable','regex:/^\d{2}:\d{2}(:\d{2})?$/'],
        ]);

        if ($data['target_type'] === 'team' && empty($data['team_manager_id'])) {
            return response()->json(['success'=>false,'message'=>'team_manager_id required for team'], 422);
        }
        if ($data['target_type'] === 'individual' && empty($data['user_ids'])) {
            return response()->json(['success'=>false,'message'=>'user_ids required for individual'], 422);
        }

        $sendImmediately = (bool)($data['send_immediately'] ?? false);
        $recurringDaily  = (bool)($data['recurring_daily'] ?? false);
        $sendOnce        = $recurringDaily ? false : (bool)($data['send_once'] ?? true);

        $scheduledAt = $data['scheduled_at'] ?? null;
        if ($sendImmediately) $scheduledAt = now();

        // normalize recurring_time to HH:MM:SS
        $recTime = $data['recurring_time'] ?? null;
        if ($recTime && strlen($recTime) === 5) $recTime .= ':00';

        $n = AdminNotification::create([
            'target_type'      => $data['target_type'],
            'team_manager_id'  => $data['team_manager_id'] ?? null,
            'user_ids'         => $data['user_ids'] ?? null,

            'title'            => $data['title'],
            'body_template'    => $data['body_template'],

            'send_immediately' => $sendImmediately,
            'scheduled_at'     => $scheduledAt,

            'send_once'        => $sendOnce,
            'recurring_daily'  => $recurringDaily,
            'recurring_time'   => $recTime,

            'status'           => 'scheduled',
            'created_by'       => $auth->id,
        ]);

        // If immediate or already due, dispatch now
        if ($sendImmediately || ($sendOnce && $scheduledAt && $scheduledAt->lte(now()))) {
            SendAdminNotificationJob::dispatch($n->id);
        }

        return response()->json(['success'=>true,'message'=>'Created','data'=>$n]);
    }
}

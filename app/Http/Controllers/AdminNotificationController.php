<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminNotificationController extends Controller
{
    public function index()
    {
        return view('notifications.index');
    }

    public function data(Request $request)
    {
        try {
            $draw   = (int) $request->input('draw', 1);
            $start  = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);

            $q = AdminNotification::query()->latest();

            $recordsTotal = (clone $q)->count();

            if ($search = trim((string) $request->input('search.value', ''))) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('body_template', 'like', "%{$search}%")
                        ->orWhere('target_type', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%");
                });
            }

            $recordsFiltered = (clone $q)->count();

            $rows = (clone $q)->skip($start)->take($length)->get();

            $data = $rows->map(function ($n) {
                return [
                    'id' => $n->id,
                    'title' => e($n->title),
                    'target_type' => e($n->target_type),
                    'status' => e($n->status),
                    'send_once' => $n->send_once ? 'Yes' : 'No',
                    'scheduled_at' => $n->scheduled_at ? $n->scheduled_at->format('Y-m-d H:i') : '',
                    'recurring_time' => $n->recurring_daily ? ($n->recurring_time ?? '') : '',
                    'created_at' => optional($n->created_at)->format('Y-m-d H:i:s'),
                ];
            })->all();

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('notifications.data failed', ['msg' => $e->getMessage()]);
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function create()
    {
        // Managers = users that appear as reporting_to for someone
        $managers = User::query()
            ->whereIn('id', User::query()->select('reporting_to')->whereNotNull('reporting_to'))
            ->orderBy('name')
            ->get(['id','name']);

        $users = User::query()->orderBy('name')->get(['id','name']);

        return view('notifications.create', compact('managers', 'users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'target_type' => 'required|in:all,team,individual',
            'team_manager_id' => 'nullable|integer',
            'user_ids' => 'nullable|array',

            'title' => 'required|string|max:191',
            'body_template' => 'required|string|max:5000',

            'send_immediately' => 'nullable|boolean',
            'scheduled_at' => 'nullable|date',

            'send_once' => 'nullable|boolean',
            'recurring_daily' => 'nullable|boolean',
            'recurring_time' => 'nullable|date_format:H:i',
        ]);

        // normalize booleans
        $data['send_immediately'] = (bool)($request->input('send_immediately', false));
        $data['send_once']        = (bool)($request->input('send_once', true));
        $data['recurring_daily']  = (bool)($request->input('recurring_daily', false));

        $data['created_by'] = auth()->id();

        // Validation rules based on target_type
        if ($data['target_type'] === 'team' && empty($data['team_manager_id'])) {
            return back()->withErrors(['team_manager_id' => 'Please select a team manager.'])->withInput();
        }
        if ($data['target_type'] === 'individual' && empty($data['user_ids'])) {
            return back()->withErrors(['user_ids' => 'Please select at least one user.'])->withInput();
        }

        // Scheduling rules
        if ($data['recurring_daily']) {
            // recurring: must have recurring_time
            if (empty($data['recurring_time'])) {
                return back()->withErrors(['recurring_time' => 'Recurring time is required.'])->withInput();
            }
            $data['send_once'] = false;
            $data['status'] = 'scheduled';
            $data['scheduled_at'] = null;
        } else {
            // one-time
            if ($data['send_immediately']) {
                $data['scheduled_at'] = now();
                $data['status'] = 'scheduled';
            } else {
                $data['status'] = !empty($data['scheduled_at']) ? 'scheduled' : 'draft';
            }
        }

        AdminNotification::create($data);

        return redirect()->route('notifications.index')->with('success', 'Notification saved.');
    }

    public function show(AdminNotification $notification)
    {
        return view('notifications.show', compact('notification'));
    }

    public function edit(AdminNotification $notification)
    {
        $managers = User::query()
            ->whereIn('id', User::query()->select('reporting_to')->whereNotNull('reporting_to'))
            ->orderBy('name')
            ->get(['id','name']);

        $users = User::query()->orderBy('name')->get(['id','name']);

        return view('notifications.edit', compact('notification', 'managers', 'users'));
    }

    public function update(Request $request, AdminNotification $notification)
    {
        $data = $request->validate([
            'target_type' => 'required|in:all,team,individual',
            'team_manager_id' => 'nullable|integer',
            'user_ids' => 'nullable|array',

            'title' => 'required|string|max:191',
            'body_template' => 'required|string|max:5000',

            'send_immediately' => 'nullable|boolean',
            'scheduled_at' => 'nullable|date',

            'send_once' => 'nullable|boolean',
            'recurring_daily' => 'nullable|boolean',
            'recurring_time' => 'nullable|date_format:H:i',

            'status' => 'nullable|in:draft,scheduled,sent,paused',
        ]);

        $data['send_immediately'] = (bool)($request->input('send_immediately', false));
        $data['send_once']        = (bool)($request->input('send_once', true));
        $data['recurring_daily']  = (bool)($request->input('recurring_daily', false));

        // Validation rules based on target_type
        if ($data['target_type'] === 'team' && empty($data['team_manager_id'])) {
            return back()->withErrors(['team_manager_id' => 'Please select a team manager.'])->withInput();
        }
        if ($data['target_type'] === 'individual' && empty($data['user_ids'])) {
            return back()->withErrors(['user_ids' => 'Please select at least one user.'])->withInput();
        }

        // Scheduling rules
        if ($data['recurring_daily']) {
            if (empty($data['recurring_time'])) {
                return back()->withErrors(['recurring_time' => 'Recurring time is required.'])->withInput();
            }
            $data['send_once'] = false;
            $data['status'] = 'scheduled';
            $data['scheduled_at'] = null;
        } else {
            if ($data['send_immediately']) {
                $data['scheduled_at'] = now();
                $data['status'] = 'scheduled';
            } else {
                // If user removed scheduled_at and not immediate -> draft
                if (empty($data['scheduled_at'])) {
                    $data['status'] = 'draft';
                } else {
                    $data['status'] = 'scheduled';
                }
            }
        }

        $notification->update($data);

        return redirect()->route('notifications.index')->with('success', 'Notification updated.');
    }

    public function destroy(AdminNotification $notification)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $notification->delete();

        return redirect()->route('notifications.index')->with('success', 'Notification deleted.');
    }
}

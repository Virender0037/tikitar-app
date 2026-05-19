<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MeetingResource;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MeetingController extends Controller
{
    public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'client_id'             => 'required|exists:clients,id',
        'contact_person_email'  => 'required|string|max:255',
        'contact_person_mobile' => 'required|string|max:255',
        'comments'              => 'nullable|string',
        'latitude'              => 'required|numeric',
        'longitude'             => 'required|numeric',
        'meeting_date'          => 'nullable|date',
        'timezone'              => 'nullable|timezone',
        'notes'                 => 'nullable|string',
        'visited'               => 'required|in:Site,Office',
        'visiting_card'         => 'nullable|file|mimes:jpeg,png,jpg|max:2048',

        // battery
        'battery_percentage'    => 'nullable|integer|min:0|max:100',

        // ✅ NEW (Option 2: CSV manager ids in with_manager_id column)
        'meeting_type'          => 'nullable|in:solo,with_manager',
        'with_manager_id'       => 'nullable|string', // comma separated ids
        'follow_up_needed'      => 'nullable|boolean',
        'follow_up_date'        => 'nullable|date',
        'follow_up_time'        => 'nullable|date_format:H:i',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Validation failed',
            'errors'  => $validator->errors(),
        ], 422);
    }

    $user = Auth::user();

    // ✅ Normalize new fields
    $meetingType = $request->input('meeting_type', 'solo');

    $withManagerIdsCsv = null;
    if ($meetingType === 'with_manager') {

        if (!$request->filled('with_manager_id')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'with_manager_id is required when meeting_type is with_manager',
                'errors'  => ['with_manager_id' => ['with_manager_id is required when meeting_type is with_manager']],
            ], 422);
        }

        // Accept "18,24,77" OR ["18","24"] (just in case)
        $rawManagers = $request->with_manager_id;

        $ids = collect(is_array($rawManagers) ? $rawManagers : explode(',', (string) $rawManagers))
            ->map(fn($id) => trim((string) $id))
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'with_manager_id is required when meeting_type is with_manager',
                'errors'  => ['with_manager_id' => ['with_manager_id is required when meeting_type is with_manager']],
            ], 422);
        }

        // Validate user ids exist
        $validIds = \App\Models\User::whereIn('id', $ids)->pluck('id')->map(fn($v) => (string) $v)->values();

        if ($validIds->count() !== $ids->count()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'One or more manager IDs are invalid',
                'errors'  => ['with_manager_id' => ['One or more manager IDs are invalid']],
            ], 422);
        }

        // Store as CSV
        $withManagerIdsCsv = $validIds->implode(',');
    }

    $followUpNeeded = (bool) $request->boolean('follow_up_needed');
    $followUpDate   = $followUpNeeded ? $request->follow_up_date : null;
    $followUpTime   = $followUpNeeded ? $request->follow_up_time : null;

    $windowSpec = config('services.meetings.time_restrict_window'); // null = no restriction

    if ($windowSpec) {
        try {
            if (is_numeric($windowSpec)) {
                $interval = \Carbon\CarbonInterval::minutes((int) $windowSpec);
            } else {
                $interval = \Carbon\CarbonInterval::createFromDateString($windowSpec);
            }

            $cutoff = now('UTC')->sub($interval);

            $recent = Meeting::with('clientcontact')
                ->where('client_id', $request->client_id)
                ->where('contact_person_email', $request->contact_person_email)
                ->where('meeting_date', '>=', $cutoff)
                ->latest('meeting_date')
                ->first();

            if ($recent) {
                $recentName = optional($recent->clientcontact)->contact_person;

                $currentContact = \App\Models\ClientContact::where('client_id', $request->client_id)
                    ->where('contact_email', $request->contact_person_email)
                    ->first();

                $currentName = optional($currentContact)->contact_person;

                if (
                    $recentName &&
                    $currentName &&
                    mb_strtolower($recentName) === mb_strtolower($currentName)
                ) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => "A meeting for this client and contact person '{$currentName}' already exists in the last " . $interval->forHumans(),
                    ], 422);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('MEETING_TIME_RESTRICT_WINDOW parse or query failed, ignoring restriction', [
                'raw'   => $windowSpec,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // --- Time normalization & server-side fallback ---
    $raw = $request->input('meeting_date');
    $meetingDate = null;

    try {
        $tz = $request->input('timezone', $user->timezone ?? 'Asia/Kolkata');

        if (blank($raw)) {
            $meetingDate = now($tz)->format('Y-m-d H:i:s');
        } else {
            $isDateOnly = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1;

            $local = \Carbon\Carbon::parse($raw, $tz);

            if ($isDateOnly) {
                $local->setTimeFromTimeString(now($tz)->format('H:i:s'));
            }

            // save local IST time, not UTC
            $meetingDate = $local->format('Y-m-d H:i:s');
        }
    } catch (\Throwable $e) {
        \Log::warning('meeting_date parse failed, using IST time', [
            'raw' => $raw,
            'error' => $e->getMessage()
        ]);

        $meetingDate = now('Asia/Kolkata')->format('Y-m-d H:i:s');
    }

    // File upload
    $visitingCardPath = null;
    if ($request->hasFile('visiting_card')) {
        $visitingCardPath = $request->file('visiting_card')->store('visiting_cards', 'public');
    }

    // Create meeting (stored in UTC)
    $meeting = Meeting::create([
        'user_id'               => $user->id,
        'client_id'             => $request->client_id,
        'contact_person_email'  => $request->contact_person_email,
        'contact_person_mobile' => $request->contact_person_mobile,
        'comments'              => $request->comments,
        'latitude'              => $request->latitude,
        'longitude'             => $request->longitude,
        'meeting_date'          => $meetingDate,
        'notes'                 => $request->notes,
        'visited'               => $request->visited,
        'visiting_card'         => $visitingCardPath,

        'battery_percentage'    => $request->battery_percentage,

        // ✅ NEW fields
        'meeting_type'          => $meetingType,
        'with_manager_id'       => $withManagerIdsCsv, // CSV or null
        'follow_up_needed'      => $followUpNeeded,
        'follow_up_date'        => $followUpDate,
        'follow_up_time'        => $followUpTime,
    ]);

    $client = Client::findOrFail($request->client_id);
    $clientName = $client->name;

    try {
        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode(config('services.interakt.api_key') . ':' ),
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
        ])->post(config('services.interakt.endpoint', 'https://api.interakt.ai/v1/public/message/'), [
            "countryCode"  => "+91",
            "phoneNumber"  => $request->contact_person_mobile,
            "callbackData" => "meeting_id_" . $meeting->id,
            "type"         => "Template",
            "template"     => [
                "name"         => config('services.interakt.template_name', 'trackify_customer_message'),
                "languageCode" => config('services.interakt.language_code', 'en_GB'),
                "bodyValues"   => [
                    $clientName,
                    $user->name
                ],
            ]
        ]);

        Log::info('Interakt WhatsApp API response', [
            'status' => $response->status(),
            'body'   => $response->body(),
        ]);
    } catch (\Exception $e) {
        Log::error('Interakt API failed', ['error' => $e->getMessage()]);
    }

    return response()->json([
        'status'  => 'success',
        'message' => 'Meeting created successfully',
        'data'    => new MeetingResource($meeting),
    ], 201);
}



    /**
     * Get all meetings created by the authenticated user
     */
    public function userMeetings()
    {
        $id = Auth::id();
        $meetings = Meeting::with('client')
        ->where(function ($q) use ($id) {
            $q->where('user_id', $id)
              ->orWhere(function ($q2) use ($id) {
                  $q2->where('meeting_type', 'with_manager')
                     ->whereNotNull('with_manager_id')
                     ->whereRaw("FIND_IN_SET(?, with_manager_id)", [$id]);
              });
        })
        ->latest()
        ->get();

        return response()->json([
            'status' => true,
            'data' => [
                'meetings' => MeetingResource::collection($meetings)
            ]
        ]);
    }

    /**
     * Get all clients associated with the authenticated user through meetings
     */
    public function userClients()
    {
        $user = Auth::user();
        
        $clients = Client::whereHas('meetings', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->with(['category'])
        ->latest()
        ->paginate(10);

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_clients' => $clients->total(),
                'clients' => ClientResource::collection($clients),
                'pagination' => [
                    'current_page' => $clients->currentPage(),
                    'last_page' => $clients->lastPage(),
                    'per_page' => $clients->perPage(),
                    'total' => $clients->total(),
                ]
            ]
        ]);
    }

    /**
     * Download the visiting card file for a meeting
     */
    public function downloadVisitingCard(Meeting $meeting)
    {    
        // Check if user has access to this meeting
        if ($meeting->user_id !== auth()->id() && !in_array(auth()->user()->role, ['admin', 'account'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        // Check if meeting has a visiting card
        if (!$meeting->visiting_card) {
            return response()->json(['message' => 'No visiting card found'], 404);
        }

        // Get the file path
        $path = storage_path('app/public/' . $meeting->visiting_card);

        // Check if file exists
        if (!file_exists($path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        // Return the file
        return response()->download($path);
    }

    public function getusermeetings($id){
       $meetings = Meeting::with('client')
        ->where(function ($q) use ($id) {
            $q->where('user_id', $id)
              ->orWhere(function ($q2) use ($id) {
                  $q2->where('meeting_type', 'with_manager')
                     ->whereNotNull('with_manager_id')
                     ->whereRaw("FIND_IN_SET(?, with_manager_id)", [$id]);
              });
        })
        ->latest()
        ->get();
        if ($meetings->isEmpty()) {
            return response()->json([
                'status' => true,
                'message' => 'No meetings found for this user.',
                'data' => null
            ]);
        }
        return response()->json([
            'status' => true,
            'total_meetings' => $meetings->count(),
            'data' => $meetings
        ]);
    }


    public function currentmonthmeetings(Request $request)
    {
        $authUser = Auth::user();
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();
        $workingDays = [];
        $saturdayCount = 0;
        for ($date = $start->copy(); $date <= $end; $date->addDay()) {
            if ($date->isSunday()) {
                continue;
            }

        if ($date->isSaturday()) {
            $saturdayCount++;
            if ($saturdayCount % 2 == 0) {
                continue;
            }
        }
        $workingDays[] = $date->toDateString();
    }
        $totalWorkingDays = count($workingDays);
        $subordinateIds = User::where('reporting_to', $authUser->id)->pluck('id')->toArray();
        $userIds = array_merge([$authUser->id], $subordinateIds);
        $meetings = Meeting::whereIn('user_id', $userIds)
        ->whereBetween('created_at', [$start, $end]) 
        ->with(['client', 'user:id,id,name,meeting_target'])
        ->latest()
        ->paginate(10);
        $meetingTargets = User::whereIn('id', $userIds)->sum('meeting_target') * $totalWorkingDays;
		   try {
		$totalMeetings = $meetings?->total() ?? 0;
		$target = $meetingTargets ?? 0;

		if ($totalMeetings > 0 && $target > 0) {
			return response()->json([
				'status' => true,
				'message' => 'Meeting target fetched successfully',
				'data' => [
					'total_meetings' => $totalMeetings,
					'meeting_target' => $target
				]
			], 200);
		}

		return response()->json([
			'status' => true,
			'message' => 'No meetings or targets found',
			'data' => [
				'total_meetings' => $totalMeetings,
				'meeting_target' => $target
			]
		], 200);

	} 
		catch (\Throwable $e) {
		return response()->json([
			'status' => false,
			'message' => 'An error occurred: ' . $e->getMessage(),
			'data' => null
		], 500);
	}
    }

    public function mypersonaltarget(Request $request)
    {
        $authUser = Auth::user();
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();
        $workingDays = [];
        $saturdayCount = 0;
        for ($date = $start->copy(); $date <= $end; $date->addDay()) {
            if ($date->isSunday()) {
                continue;
            }

        if ($date->isSaturday()) {
            $saturdayCount++;
            if ($saturdayCount % 2 == 0) {
                continue;
            }
        }
        $workingDays[] = $date->toDateString();
        }
        $totalWorkingDays = count($workingDays);
        $meetings = Meeting::where('user_id', $authUser->id)
        ->whereBetween('created_at', [$start, $end]) 
        ->with(['client', 'user:id,id,name,meeting_target'])
        ->latest()
        ->paginate(10);
        $meetingTarget = $authUser->meeting_target ?? 0;
        $totalMeetingTarget = $meetingTarget * $totalWorkingDays;
        try {
			//if ($meetings->total() > 0 || $totalMeetingTarget > 0) {
				return response()->json([
					'status' => true,
					'message' => 'Personal meeting target fetched successfully.',
					'data' => [
						'total_meetings' => $meetings->total(),
						'meeting_target' => $totalMeetingTarget
					]
				], 200);
			//}

			// No data found scenario
			throw new \Exception('No meetings or meeting targets found.', 404);

		} catch (\Exception $e) {
			return response()->json([
				'status' => false,
				'message' => $e->getMessage(),
				'data' => [
					'total_meetings' => 0,
					'meeting_target' => 0
				]
			], $e->getCode() === 404 ? 404 : 500);
		}
    }

    public function bonusmetric(Request $request)
    {
        $authUser = Auth::user();
        $targetcompletion = $authUser->target_completion ?? 0;;
        try {
			//if ($targetcompletion > 0) {
				return response()->json([
					'status' => true,
					'message' => 'Bonus target fetched successfully.',
					'data' => [
						'target_completion' => $targetcompletion
					]
				], 200);
			//}

			// Throw exception if no target completion found
			throw new \Exception('No bonus targets found.', 404);

		} catch (\Exception $e) {
			return response()->json([
				'status' => false,
				'message' => $e->getMessage(),
				'data' => [
					'target_completion' => 0
				]
			], $e->getCode() === 404 ? 404 : 500);
		}
    }

    public function currentmonthtarget(Request $request)
    {
        $authUser = Auth::user();
        $start = Carbon::now()->startOfMonth();
        $end = Carbon::now()->endOfMonth();
        $workingDays = [];
        $saturdayCount = 0;
        for ($date = $start->copy(); $date <= $end; $date->addDay()) {
            if ($date->isSunday()) {
                continue;
            }

        if ($date->isSaturday()) {
            $saturdayCount++;
            if ($saturdayCount % 2 == 0) {
                continue;
            }
        }
        $workingDays[] = $date->toDateString();
        }
        $totalWorkingDays = count($workingDays);
        $subordinateIds = User::where('reporting_to', $authUser->id)->pluck('id')->toArray();
        $userIds = array_merge([$authUser->id], $subordinateIds);
        $teamcount = count($userIds);
        $meetings = Meeting::where('user_id', $authUser->id)
        ->whereBetween('created_at', [$start, $end]) 
        ->with(['client', 'user:id,id,name,meeting_target'])
        ->latest();
        $totalMeetings = Meeting::whereIn('user_id', $userIds)
        ->whereBetween('created_at', [$start, $end])
        ->count();
        $averageMeetings = $teamcount > 0 ? round($totalMeetings / $teamcount) : 0;
			try {
			//if ($averageMeetings > 0) {
				return response()->json([
					'status' => true,
					'message' => 'Current meeting target fetched successfully.',
					'data' => [
						'average_meetings' => $averageMeetings,
					]
				], 200);
			//}

			// No data condition — throw an exception
			//throw new \Exception('No current meetings or meeting targets found.', 404);

		} catch (\Exception $e) {
			return response()->json([
				'status' => false,
				'message' => $e->getMessage(),
				'data' => [
					'average_meetings' => $averageMeetings ?? 0,
				]
			], $e->getCode() === 404 ? 404 : 500);
		}
    }
    
} 
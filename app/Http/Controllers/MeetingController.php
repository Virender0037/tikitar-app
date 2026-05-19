<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Models\Client;
use App\Models\UserLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MeetingController extends Controller
{
    /** List page (DataTables will load rows via /meetings/data). */
    public function index()
    {
        // Keep previous restriction feel on the page itself
        // (real filtering happens in data()).
        return view('meetings.index');
    }

    /** DataTables server-side endpoint. */
    public function data(Request $request)
    {
        try {
            $draw   = (int) $request->input('draw', 1);
            $start  = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);

            // columns map (for order index); we ultimately sort by created_at for stability
            $columnsMap = [
                0 => 'client',
                1 => 'contact_name',
                2 => 'email',
                3 => 'date',
                4 => 'comments',
                5 => 'attachment',
                6 => 'location',
                7 => 'created_at',
            ];

            $startDate = $request->input('start_date'); // YYYY-MM-DD
            $endDate   = $request->input('end_date');   // YYYY-MM-DD

            $q = Meeting::query()
                ->with(['client', 'user', 'clientcontact', 'clientcontactify']);

            if ($request->filled('employee_id')) {
            $q->where('user_id', (int) $request->input('employee_id'));
            } 
            // Otherwise, keep the old restriction (accounts see only their own)
            elseif (auth()->user()->role === 'account') {
                $q->where('user_id', auth()->id());
            }

            // previous restriction: account sees only own meetings
            if (auth()->user()->role === 'account') {
                $q->where('user_id', auth()->id());
            }

            // date range: prefer meeting_date; fallback to created_at when meeting_date is null
            if ($startDate && $endDate) {
                $q->where(function ($sub) use ($startDate, $endDate) {
                    $sub->whereBetween('meeting_date', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
                        ->orWhere(function ($alt) use ($startDate, $endDate) {
                            $alt->whereNull('meeting_date')
                                ->whereBetween('created_at', [$startDate.' 00:00:00', $endDate.' 23:59:59']);
                        });
                });
            }

            $recordsTotal = (clone $q)->count();

            // global search on client name, contact person, email, comments
            if ($search = trim((string) $request->input('search.value', ''))) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('contact_person_email', 'like', "%{$search}%")
                       ->orWhere('comments', 'like', "%{$search}%")
                       ->orWhereHas('client', function ($cq) use ($search) {
                           $cq->where('name', 'like', "%{$search}%");
                       })
                       ->orWhereHas('clientcontact', function ($ccq) use ($search) {
                           $ccq->where('contact_person', 'like', "%{$search}%");
                       });
                });
            }

            $recordsFiltered = (clone $q)->count();

            // ordering: keep stable by created_at
            $orderIndex = (int) $request->input('order.0.column', 7);
            $orderDir   = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            $q->orderBy('created_at', $orderDir);

            $rows = (clone $q)->skip($start)->take($length)->get();

            $data = [];
            foreach ($rows as $m) {
                $clientName   = optional($m->client)->name ?: 'Unknown';
                $contactName  = optional($m->clientcontactify)->contact_person ?: 'Unknown';
                $email        = $m->contact_person_email ?? '';

                // show meeting_date if present/valid; otherwise created_at
                $displayDate = $m->meeting_date
                    ? \Carbon\Carbon::parse($m->meeting_date)->format('M d, Y')
                    : optional($m->created_at)->format('M d, Y');

                $hasComments = !empty($m->comments);
                $attachment  = '';
                if (!empty($m->visiting_card)) {
                    $attachment = asset('storage/' . ltrim((string)$m->visiting_card, '/'));
                }

                $hasLocation = !empty($m->latitude) && !empty($m->longitude);
                $locationUrl = $hasLocation ? route('meetings.location', $m->id) : '';

                $data[] = [
                    'client'       => e($clientName),
                    'contact_name' => e($contactName),
                    'email'        => e($email),
                    'date'         => e($displayDate ?: ''),
                    'has_comments' => (bool)$hasComments,
                    'comments'     => $hasComments ? (string)$m->comments : '',
                    'attachment'   => $attachment,
                    'has_location' => (bool)$hasLocation,
                    'location_url' => $locationUrl,
                    'created_at'   => optional($m->created_at)->format('Y-m-d H:i:s'),
                ];
            }

            return response()->json([
                'draw'            => $draw,
                'recordsTotal'    => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data'            => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('meetings.data failed', [
                'user_id' => optional(auth()->user())->id,
                'msg'     => $e->getMessage(),
            ]);
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /** CSV export with the same filters as data(). */
    public function export(Request $request): StreamedResponse
{
    $start = $request->input('start_date');
    $end   = $request->input('end_date');

    $q = Meeting::query()->with(['client', 'clientcontact']);

    // 🔒 original restriction: accounts see only their own meetings
    if (auth()->user()->role === 'account') {
        $q->where('user_id', auth()->id());
    }

    // 👤 filter by employee when provided (from the DataTables page)
    if ($request->filled('employee_id')) {
        $q->where('user_id', (int) $request->input('employee_id'));
    }

    // 📅 date range on meeting_date (Y-m-d from your UI)
    if ($start && $end) {
        try {
            $from = Carbon::createFromFormat('Y-m-d', $start)->startOfDay();
            $to   = Carbon::createFromFormat('Y-m-d', $end)->endOfDay();
            $q->whereBetween('meeting_date', [$from, $to]);
        } catch (\Throwable $e) {
            // ignore bad dates -> no date filter
        }
    }

    $q->orderBy('meeting_date', 'desc')->orderBy('created_at', 'desc');

    $filename = 'meetings-'.now()->format('Ymd-His').'.csv';
    $headers = [
        'Content-Type'        => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];

    $columns = [
        'Client',
        'Contact Person',
        'Email',
        'Mobile',
        'Meeting Date',
        'Comments',
        'Attachment',
        'Latitude',
        'Longitude',
        'User ID',
        'Meeting ID',
        'Created At',
    ];

    return response()->stream(function () use ($q, $columns) {
        $out = fopen('php://output', 'w');
        // UTF-8 BOM
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, $columns);

        $q->chunk(500, function ($rows) use ($out) {
            foreach ($rows as $m) {
                fputcsv($out, [
                    optional($m->client)->name,
                    optional($m->clientcontact)->contact_person,
                    $m->contact_person_email,
                    $m->contact_person_mobile,
                    optional($m->meeting_date)->format('Y-m-d H:i:s'),
                    $m->comments,
                    $m->visiting_card ? asset('storage/'.$m->visiting_card) : '',
                    $m->latitude,
                    $m->longitude,
                    $m->user_id,
                    $m->id,
                    optional($m->created_at)->format('Y-m-d H:i:s'),
                ]);
            }
        });

        fclose($out);
    }, 200, $headers);
}
    /** Create form */
    public function create()
    {
        $clients = Client::orderBy('name')->get();
        return view('meetings.create', compact('clients'));
    }

    /** Store meeting */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id'             => 'required|exists:clients,id',
            'contact_person_email'  => 'required|email',
            'contact_person_mobile' => 'required',
            'comments'              => 'nullable|string',
            'latitude'              => 'required|numeric',
            'longitude'             => 'required|numeric',
        ]);

        $validated['user_id'] = auth()->id();

        Meeting::create($validated);

        return redirect()->route('meetings.index')
            ->with('success', 'Meeting created successfully.');
    }

    /** Show */
    public function show(Meeting $meeting)
    {
        $this->authorize('view', $meeting);
        return view('meetings.show', compact('meeting'));
    }

    /** Location page (non-conflicting route path recommended) */

 public function locations(Request $request)
{
    $employeeId = $request->input('employee_id');

    $startDate = $request->filled('start_date')
        ? Carbon::parse($request->start_date)->startOfDay()
        : null;

    $endDate = $request->filled('end_date')
        ? Carbon::parse($request->end_date)->endOfDay()
        : null;

    // ================= MEETINGS =================
    $meetingsQuery = Meeting::query()->with('client');

    if ($employeeId) {
        $meetingsQuery->where('user_id', (int) $employeeId);
    }

    if ($startDate) {
        $meetingsQuery->where('meeting_date', '>=', $startDate);
    }

    if ($endDate) {
        $meetingsQuery->where('meeting_date', '<=', $endDate);
    }

    $meetings = $meetingsQuery->get()
        ->filter(fn ($m) => filled($m->latitude) && filled($m->longitude))
        ->map(fn ($m) => [
            'id'       => $m->id,
            'lat'      => (float) $m->latitude,
            'lng'      => (float) $m->longitude,
            'title'    => $m->client?->name ?? "Meeting #{$m->id}",
            'type'     => 'meeting',
            'battery'  => $m->battery_percentage,
            'datetime' => $m->meeting_date
                ? Carbon::parse($m->meeting_date, 'Asia/Kolkata')->format('d M y h:i A')
                : '',
            'url'      => route('meetings.show', $m->id),
        ]);

    // ================= PERIODIC =================
    $periodicQuery = UserLocation::query();

    if ($employeeId) {
        $periodicQuery->where('user_id', (int) $employeeId);
    }

    $periodic = $periodicQuery->get()
        ->filter(function ($p) use ($startDate, $endDate) {
            if (!filled($p->latitude) || !filled($p->longitude) || !filled($p->time)) {
                return false;
            }

            try {
                $time = Carbon::parse($p->time, 'Asia/Kolkata');
            } catch (\Exception $e) {
                return false;
            }

            if ($startDate && $time->lt($startDate)) {
                return false;
            }

            if ($endDate && $time->gt($endDate)) {
                return false;
            }

            return true;
        })
        ->map(fn ($p) => [
            'id'       => $p->id,
            'lat'      => (float) $p->latitude,
            'lng'      => (float) $p->longitude,
            'title'    => 'Periodic Location',
            'type'     => 'periodic',
            'battery'  => $p->battery_percentage,
            'datetime' => $p->time
                ? Carbon::parse($p->time, 'Asia/Kolkata')->format('d M Y h:i A')
                : '',
            'url'      => null,
        ]);

    // ================= MERGE =================
    $data = $meetings->concat($periodic)->values();

    return response()->json($data);
}
	
	public function location($id)
{   
    $meetings = Meeting::with(['client', 'user'])->findOrFail($id);
    $hasLocation = !empty($meetings->latitude) && !empty($meetings->longitude);
    return view('meetings.location', compact('meetings', 'hasLocation'));
}

    /** Edit */
    public function edit(Meeting $meeting)
    {
        $this->authorize('update', $meeting);
        $clients = Client::orderBy('name')->get();
        return view('meetings.edit', compact('meeting', 'clients'));
    }

    /** Update */
    public function update(Request $request, Meeting $meeting)
    {
        $this->authorize('update', $meeting);

        $validated = $request->validate([
            'client_id'             => 'required|exists:clients,id',
            'contact_person_email'  => 'required|email',
            'contact_person_mobile' => 'required',
            'comments'              => 'nullable|string',
            'latitude'              => 'required|numeric',
            'longitude'             => 'required|numeric',
        ]);

        $meeting->update($validated);

        return redirect()->route('meetings.index')
            ->with('success', 'Meeting updated successfully.');
    }

    /** Destroy */
    public function destroy(Meeting $meeting)
    {
        $this->authorize('delete', $meeting);
        $meeting->delete();

        return redirect()->route('meetings.index')
            ->with('success', 'Meeting deleted successfully.');
    }
	}

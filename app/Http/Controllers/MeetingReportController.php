<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MeetingReportController extends Controller
{
    /**
     * DAILY REPORT (single day)
     */
    public function show(Meeting $meeting)
    {
        $viewer  = Auth::user();
        $ownerId = $meeting->user_id;

        if (!$this->canViewUserReport($viewer, $ownerId)) {
            abort(403, 'You are not allowed to view this report.');
        }

        $tz = 'Asia/Kolkata';

        $dateIst = Carbon::parse($meeting->meeting_date, 'UTC')
            ->setTimezone($tz)
            ->toDateString();

        $meetings = Meeting::where('user_id', $ownerId)
            ->whereDate('meeting_date', $dateIst)
            ->with(['client', 'clientcontact', 'clientcontactify', 'user'])
            ->orderBy('meeting_date')
            ->get();

        return $this->renderReport($meeting->user, $meetings, $tz, $dateIst, $dateIst, 'Daily');
    }

    public function range(Request $request)
    {
        $userId = (int) $request->query('user');
        $start  = $request->query('start');
        $end    = $request->query('end');
        $label  = $request->query('label', 'Report');

        if (!$userId || !$start || !$end) {
            abort(400, 'Missing required parameters: user, start, end');
        }

        $viewer = Auth::user();

        if (!$this->canViewUserReport($viewer, $userId)) {
            abort(403, "You are not allowed to view this report.");
        }

        $tz = 'Asia/Kolkata';

        // Convert incoming IST dates to UTC filters
        $startUtc = Carbon::parse($start, $tz)->setTimezone('UTC')->startOfDay();
        $endUtc   = Carbon::parse($end, $tz)->setTimezone('UTC')->endOfDay();

        $meetings = Meeting::query()
            ->where('user_id', $userId)
            ->whereBetween('meeting_date', [$startUtc, $endUtc])
            ->with(['client', 'clientcontact', 'clientcontactify', 'user'])
            ->orderBy('meeting_date')
            ->get();

        $user = User::findOrFail($userId);

        return $this->renderReport($user, $meetings, $tz, $start, $end, $label);
    }


    /**
     * SHARED REPORT RENDER LOGIC
     */
    private function renderReport($user, $meetings, $tz, $start, $end, $label)
    {
        $dateLabel = ($start === $end)
            ? Carbon::parse($start)->format('d M Y')
            : Carbon::parse($start)->format('d M Y') . ' - ' . Carbon::parse($end)->format('d M Y');

        return view('meetings.report', [
            'user'          => $user,
            'meetings'      => $meetings,
            'tz'            => $tz,
            'dateLabel'     => $dateLabel,
            'totalMeetings' => $meetings->count(),
        ]);
    }


    /**
     * PERMISSION CHECK
     * - Owner
     * - Manager chain (direct or indirect)
     * - Admin role (optional)
     */
    protected function canViewUserReport(User $viewer, int $ownerId): bool
    {
        if ($viewer->id === $ownerId) return true;

        if (method_exists($viewer, 'hasRole') && $viewer->hasRole('Admin')) {
            return true;
        }

        $current = User::find($ownerId);

        while ($current && $current->reporting_to) {
            if ((int) $current->reporting_to === (int) $viewer->id) {
                return true;
            }

            $current = $current->reportingTo;
        }

        return false;
    }
	
	public function publicShow(Meeting $meeting, Request $request)
{
    // decrypt viewer
    try {
        $viewerId = decrypt($request->query('viewer'), false);
    } catch (\Throwable $e) {
        abort(403, 'Invalid viewer key.');
    }

    $viewer = User::find($viewerId);

    if (!$viewer) {
        abort(403, 'Invalid viewer.');
    }

    // hierarchy check (same rules as logged in)
    if (!$this->canViewUserReport($viewer, $meeting->user_id)) {
        abort(403, 'You are not allowed to view this report.');
    }

    // SAME LOGIC AS show(), but without Auth
    $tz = 'Asia/Kolkata';

    $dateIst = Carbon::parse($meeting->meeting_date, 'UTC')
        ->setTimezone($tz)
        ->toDateString();

    $meetings = Meeting::where('user_id', $meeting->user_id)
        ->whereDate('meeting_date', $dateIst)
        ->with(['client', 'clientcontact', 'clientcontactify', 'user'])
        ->orderBy('meeting_date')
        ->get();

    return $this->renderReport(
        $meeting->user,
        $meetings,
        $tz,
        $dateIst,
        $dateIst,
        'Daily'
    );
}

}

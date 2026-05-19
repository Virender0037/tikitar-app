<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<title>Daily Report — Team Schedule</title>
<style>
 body { font-family: Arial, sans-serif; }
 table { width:100%; border-collapse: collapse; }
 th, td { border:1px solid #e0e0e0; padding:8px; text-align:left; }
 th { background:#f2f2f2; }
</style>
</head>
<body>
<h3>Daily Report — Team Schedule ({{ $manager->name }})</h3>
<p>Date: {{ $start->timezone($tz)->toFormattedDateString() }}</p>

<table>
<thead>
<tr>
    <th>Sales Person</th>
    <th>Meeting Count</th>
    <th>Time</th>
</tr>
</thead>
<tbody>
@php
    $groupedMeetings = $meetings->groupBy('user_id');
	$teamMembers = collect($teamMembers ?? []);
@endphp

@forelse($teamMembers as $member)
    @php
        $userMeetings = $groupedMeetings->get($member->id, collect());
        $meetingCount = $userMeetings->count();

        $timeList = $userMeetings->map(function($m) use ($tz) {
            $time = \Illuminate\Support\Carbon::parse($m->meeting_date)->timezone($tz)->format('h:i A');
            $client = $m->client?->name ?? 'N/A';
            return "{$time} ({$client})";
        })->implode(', ');
    @endphp
    <tr>
        <td>{{ $member->name }}</td>
        <td>{{ $meetingCount }}</td>
        <td>{{ $meetingCount > 0 ? $timeList : '-' }}</td>
    </tr>
@empty
<tr><td colspan="3">No team members found.</td></tr>
@endforelse
</tbody>
</table>
</body>
</html>

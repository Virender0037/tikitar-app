<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<title>Daily Report — Team Created</title>
<style>
 body { font-family: Arial, sans-serif; }
 table { width:100%; border-collapse: collapse; }
 th, td { border:1px solid #e0e0e0; padding:8px; text-align:left; }
 th { background:#f2f2f2; }
</style>
</head>
<body>
<h3>Daily Report — Created by Team</h3>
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
    // Meetings here are "created today by DIRECTS"
    $groupedByUser = $meetings->groupBy('user_id');

    // We expect $teamMembers to be the manager's DIRECT reports.
    // If it's not set, fall back to just the users present in $meetings (but then zero-rows won't show).
    $teamList = collect($teamMembers ?? [])
        ->when(empty($teamMembers), function ($c) use ($meetings) {
            return $c->merge(
                $meetings->pluck('user')->filter()->unique('id')->values()
            );
        });
@endphp

@forelse($teamList as $member)
    @php
        $userMeetings = $groupedByUser->get($member->id, collect());
        $count = $userMeetings->count();

        // "Created At (Client)" for each meeting
        $timeList = $userMeetings->map(function($m) use ($tz) {
            $time = optional($m->created_at)->timezone($tz)?->format('h:i A');
            $client = $m->client?->name ?? 'N/A';
            return "{$time} ({$client})";
        })->implode(', ');
    @endphp

    <tr>
        <td>{{ $member->name }}</td>
        <td>{{ $count }}</td>
        <td>{{ $count > 0 ? $timeList : '-' }}</td>
    </tr>
@empty
<tr><td colspan="3">No team members found.</td></tr>
@endforelse

@php $total = $meetings->count(); @endphp
<tr>
    <th style="text-align:right;">Team Total</th>
    <th>{{ $total }}</th>
    <th></th>
</tr>
</tbody>
</table>
</body>
</html>

<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<title>Your Meetings</title>
<style>
  body {
    font-family: Arial, sans-serif;
    background: #f6f6f6;
    margin: 0;
    padding: 20px;
  }

  .card {
    max-width: 760px;
    margin: 0 auto;
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.06);
    padding: 24px;
  }

  h3 {
    margin: 0 0 10px;
    font-size: 18px;
    font-weight: 700;
    color: #111;
  }

  p {
    margin: 0 0 14px;
    color: #666;
    font-size: 13px;
    line-height: 1.6;
  }

  /* ✅ Full grid borders (clean like your screenshot) */
  table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border: 1px solid #e6e6e6;
  }

  th, td {
    border: 1px solid #e6e6e6;
    padding: 10px 12px;
    text-align: left;
    vertical-align: top;
    font-size: 13px;
    color: #333;
  }

  th {
    background: #f8f8f8;
    font-weight: 700;
    white-space: nowrap;
  }

  .muted {
    color: #999;
    font-size: 13px;
  }

  td:last-child {
    word-break: break-word;
  }
</style>
</head>
<body>

@php
  /**
   *  $user (\App\Models\User)
   *  $meetings (Collection<App\Models\Meeting>)
   *  $start (\Carbon\Carbon)  // IST
   *  $end   (\Carbon\Carbon)  // IST
   *  $tz (string)
   *  $label (Daily|Weekly|Monthly)
   */
  use Illuminate\Support\Carbon;

  $tz    = $tz ?? 'Asia/Kolkata';
  $label = $label ?? 'Daily';

  $totalMeetings = $meetings->count();
  $average = null;
  if ($label === 'Weekly') {
      $average = round($totalMeetings / 6, 2);   // 6 working days
  } elseif ($label === 'Monthly') {
      $average = round($totalMeetings / 26, 2);  // ~26 working days
  }

  $fmtTime = function($m) use ($tz) {
      return Carbon::parse($m->meeting_date, 'UTC')
          ->setTimezone($tz)
          ->format('d M Y, h:i A');
  };

  $mapsUrl = function($m) {
      $clientName = $m->client?->name ?? 'N/A';
      $lat = $m->latitude ?? null;
      $lng = $m->longitude ?? null;

      if (!empty($lat) && !empty($lng)) {
          return "https://www.google.com/maps?q={$lat},{$lng}";
      }
      return "https://www.google.com/maps/search/" . urlencode($clientName);
  };

  $formUrl = function($m) use ($user, $start, $end, $label) {

    // If daily → open single-day report
    if ($label === 'Daily') {
        return route('meetings.report.show', ['meeting' => $m->id]);
    }

    // Weekly / Monthly → open RANGE PAGE
    return route('meetings.report.range', [
        'user'  => $user->id,
        'start' => $start->toDateString(),
        'end'   => $end->toDateString(),
        'label' => $label,
    ]);
  };
@endphp

<div class="card">
  <h3>{{ $label }} Report — Your Meetings ({{ $user->name }})</h3>

  <p>
    <strong>Period:</strong>
    {{ $start->timezone($tz)->toFormattedDateString() }}
    @if($start->ne($end)) – {{ $end->timezone($tz)->toFormattedDateString() }} @endif
    <br>
    <strong>Company:</strong> {{ $user->company?->name ?? '—' }}
    <br>
    <strong>Total Meetingse:</strong> {{ $totalMeetings }}
    @if(!is_null($average))
        <br><strong>Average Meetings per Day:</strong> {{ $average }}
    @endif
  </p>

  <table>
    <thead>
      <tr>
        <th>Client</th>
        <th>Time</th>
        <th>Comments</th>
      </tr>
    </thead>
    <tbody>
      @forelse($meetings as $m)
      <tr>
        {{-- Client --}}
        <td>
          {{ $m->client?->name ?? 'N/A' }}
        </td>

        {{-- Time --}}
        <td>
          {{ $fmtTime($m) }}
        </td>

        <td>{{ $m->comments }}</td>
      </tr>
      @empty
      <tr>
        <td colspan="3" class="muted">No meetings in this period.</td>
      </tr>
      @endforelse
    </tbody>
  </table>
</div>

</body>
</html>

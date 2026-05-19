<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<title>Report — Team Schedule</title>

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

  /* ✅ UI FIX: Full grid borders like your screenshot */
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

  a {
    color: #1a73e8;
    text-decoration: underline;
  }

  .muted {
    color: #999;
    font-size: 13px;
  }

  .section td {
    background: #fcfcfc;
    font-weight: 700;
  }

  .subheader td {
    background: #fafafa;
    font-weight: 700;
  }

  .total-row td {
    background: #f5f5f5;
    font-weight: 700;
    font-style: italic;
  }

  .num {
    text-align: center;
    white-space: nowrap;
  }
</style>

</head>
<body>

<div class="card">

@php
  /**
   *  $manager (\App\Models\User)
   *  $teamMembers (Collection<User>)
   *  $meetings (Collection<Meeting>)
   *  $start (\Carbon\Carbon) // IST
   *  $end   (\Carbon\Carbon) // IST
   *  $tz (string)
   *  $label (Daily|Weekly|Monthly)
   */

  use Illuminate\Support\Carbon;
  use Illuminate\Support\Facades\URL;
  use Illuminate\Support\Facades\Crypt;

  $tz    = $tz ?? 'Asia/Kolkata';
  $label = $label ?? 'Daily';

  $showAvg = in_array($label, ['Weekly','Monthly']);

  $grouped   = $meetings->groupBy('user_id');
  $users     = collect($teamMembers ?? [])->unique('id')->values();
  $leaderId  = $manager->id ?? null;

  $byId     = $users->keyBy('id');
  $children = $users->groupBy('reporting_to'); // parent_id => [children]

  // recursive subtree
  $descendants = function($rootId) use (&$descendants, $children) {
      $ids = collect([$rootId]);
      foreach (($children->get($rootId) ?? collect()) as $child) {
          $ids = $ids->merge($descendants($child->id));
      }
      return $ids;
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

  // 🔐 PUBLIC SECURE REPORT LINK (no login)
  $formUrl = function($m) use ($manager) {
      $viewerEncrypted = Crypt::encrypt($manager->id, false);

      return URL::signedRoute('meetings.report.public', [
          'meeting' => $m->id,
          'viewer'  => $viewerEncrypted,
      ]);
  };

  // Client -> report, Time -> maps
  $fmtTimes = function($items) use ($tz, $mapsUrl, $formUrl) {
      return $items->sortBy('meeting_date')->map(function($m) use ($tz, $mapsUrl, $formUrl) {
          $t = Carbon::parse($m->meeting_date, 'UTC')
              ->setTimezone($tz)
              ->format('d M Y, h:i A');

          $clientName = $m->client?->name ?? 'N/A';
          $safeClient = e($clientName);

          $mapLink  = $mapsUrl($m);
          $formLink = $formUrl($m);

          return '<a href="'.$formLink.'" target="_blank" rel="noopener noreferrer">'.$safeClient.'</a>'
              . ' — '
              . '<a href="'.$mapLink.'" target="_blank" rel="noopener noreferrer">'.$t.'</a>';
      })->implode('<br>');
  };

  $countFor = fn($uid) => ($grouped->get($uid, collect()))->count();

  // ✅ No meetings row display
  $timesFor = fn($uid) => ($grouped->has($uid) && $grouped->get($uid)->count() > 0)
      ? $fmtTimes($grouped->get($uid))
      : '<span class="muted">No meetings</span>';

  // ✅ Avg / Day per user
  $avgFor = function($uid) use ($countFor, $label) {
      $count = $countFor($uid);

      if ($label === 'Weekly') {
          return round($count / 6, 2);
      }

      if ($label === 'Monthly') {
          return round($count / 24, 2);
      }

      return null;
  };

  // manager's direct reports
  $directs = ($children->get($leaderId) ?? collect())
      ->sortBy(fn($u) => mb_strtolower($u->name ?? ''));

  $leaderDirects = $directs->filter(fn($u) => ($children->get($u->id)?->isNotEmpty()));
  $leafDirects   = $directs->reject(fn($u) => ($children->get($u->id)?->isNotEmpty()));

  // totals
  $managerSubtreeIds = $descendants($leaderId);
  $managerTotal      = $managerSubtreeIds->sum(fn($id) => $countFor($id));
  $totalMeetings     = $meetings->count();
@endphp

<h3>{{ $label }} Report - Team Schedule ({{ $manager->name }})</h3>

<p>
  <strong>Period:</strong>
  {{ $start->timezone($tz)->toFormattedDateString() }}
  @if($start->ne($end)) – {{ $end->timezone($tz)->toFormattedDateString() }} @endif
  <br>
  <strong>Company:</strong> {{ $manager->company?->name ?? '—' }}
  <br>
  <strong>Total Meetings:</strong> {{ $totalMeetings }}
</p>

<table>
  <thead>
    <tr>
      <th>Sales Person</th>
      <th class="num">Meetings</th>

      @if($showAvg)
        <th class="num">Avg / Day</th>
      @endif

      <th>Client / Time</th>
    </tr>
  </thead>

  <tbody>

  {{-- Manager row --}}
  <tr class="section">
    <td>👑 {{ $byId->get($leaderId)?->name ?? 'Unknown' }}</td>
    <td class="num">{{ $countFor($leaderId) }}</td>

    @if($showAvg)
      <td class="num">{{ $avgFor($leaderId) }}</td>
    @endif

    <td>{!! $timesFor($leaderId) !!}</td>
  </tr>

  {{-- Direct ICs --}}
  @foreach($leafDirects as $ic)
    <tr>
      <td>{{ $ic->name }}</td>
      <td class="num">{{ $countFor($ic->id) }}</td>

      @if($showAvg)
        <td class="num">{{ $avgFor($ic->id) }}</td>
      @endif

      <td>{!! $timesFor($ic->id) !!}</td>
    </tr>
  @endforeach

  {{-- Each direct leader section --}}
  @foreach($leaderDirects as $dr)
    @php
      $subtreeIds   = $descendants($dr->id)->values();
      $subtreeUsers = $subtreeIds->map(fn($id) => $byId->get($id))->filter()->values();

      $leaderFirst = $subtreeUsers
          ->sortBy(fn($u) => mb_strtolower($u->name ?? ''))
          ->sortBy(fn($u) => $u->id === $dr->id ? 0 : 1)
          ->values();

      $subtreeTotal = $subtreeIds->sum(fn($id) => $countFor($id));
    @endphp

    <tr class="subheader">
      <td>👑 {{ $dr->name }}</td>
      <td class="num">{{ $countFor($dr->id) }}</td>

      @if($showAvg)
        <td class="num">{{ $avgFor($dr->id) }}</td>
      @endif

      <td>{!! $timesFor($dr->id) !!}</td>
    </tr>

    @foreach($leaderFirst as $member)
      @continue($member->id === $dr->id)
      <tr>
        <td>{{ $member->name }}</td>
        <td class="num">{{ $countFor($member->id) }}</td>

        @if($showAvg)
          <td class="num">{{ $avgFor($member->id) }}</td>
        @endif

        <td>{!! $timesFor($member->id) !!}</td>
      </tr>
    @endforeach

    <tr class="total-row">
      <td colspan="{{ $showAvg ? 4 : 3 }}">
        👥 Total Meetings for {{ $dr->name }}’s Team: {{ $subtreeTotal }}
      </td>
    </tr>
  @endforeach

  <tr class="total-row">
    <td colspan="{{ $showAvg ? 4 : 3 }}">
      👥 Total Meetings for {{ $byId->get($leaderId)?->name }}’s Team: {{ $managerTotal }}
    </td>
  </tr>

  </tbody>
</table>

</div>

</body>
</html>

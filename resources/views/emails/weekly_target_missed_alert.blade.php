<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<title>Weekly Target Missed</title>
<style>
  body { font-family: Arial, sans-serif; background:#f6f6f6; margin:0; padding:20px; }
  .card { max-width:760px; margin:0 auto; background:#fff; border-radius:14px; padding:24px; box-shadow:0 4px 14px rgba(0,0,0,0.06); }
  h3 { margin:0 0 10px; font-size:18px; font-weight:700; color:#111; }
  p { margin:0 0 12px; color:#555; font-size:13px; line-height:1.6; }
  table { width:100%; border-collapse:collapse; border:1px solid #e6e6e6; background:#fff; }
  th, td { border:1px solid #e6e6e6; padding:10px 12px; font-size:13px; text-align:left; }
  th { background:#f8f8f8; font-weight:700; }
  .danger { color:#b00020; font-weight:700; }
</style>
</head>
<body>
<div class="card">
  <h3>Weekly Target Missed — {{ $user->name }}</h3>

  <p>
    <strong>Company:</strong> {{ $user->company?->name ?? '—' }}<br>
    <strong>Period:</strong>
    {{ $start->timezone($tz)->toFormattedDateString() }}
    –
    {{ $end->timezone($tz)->toFormattedDateString() }}
  </p>

  <p class="danger">
    Your meeting target is less than weekly target. Please improve next week.
  </p>

  <table>
    <thead>
      <tr>
        <th>Weekly Target</th>
        <th>Your Meetings</th>
        <th>Short By</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>{{ $weeklyTarget }}</td>
        <td>{{ $actualMeetings }}</td>
        <td>{{ $shortBy }}</td>
      </tr>
    </tbody>
  </table>
</div>
</body>
</html>
